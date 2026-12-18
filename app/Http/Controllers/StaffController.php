<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Payment;
use App\Services\LegacyAai;
use App\Services\PrivateDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function index(Request $request, LegacyAai $legacy)
    {
        if ($request->hasAny(['q', 'stage'])) {
            return to_route('staff.applications', $request->only('q', 'stage', 'page'));
        }

        $counts = Membership::query()->selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');
        $memberCount = $legacy->members()->count()
            + Membership::whereNull('legacy_id')->where('stage', 'verified')->count();
        $recent = Membership::with('user')->whereIn('stage', ['screen', 'review'])->latest('id')->limit(5)->get();
        $cityLabels = $legacy->cityLabels();
        $citiesByMember = $recent->mapWithKeys(fn (Membership $member) => [$member->id => $legacy->cityLabel($cityLabels, $member->city)]);

        return view('portal.staff', compact('counts', 'memberCount', 'recent', 'citiesByMember'));
    }

    public function applications(Request $request, LegacyAai $legacy)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', Rule::in(array_keys(config('aai.stages')))],
        ]);
        $query = $data['q'] ?? '';
        $stage = $data['stage'] ?? '';
        $cityLabels = $legacy->cityLabels();
        $members = Membership::with('user');
        if ($query !== '') {
            $this->searchMembers($members, $query, $legacy->matchingCityKeys($cityLabels, $query));
        }
        if ($stage !== '') {
            $members->where('stage', $stage);
        }
        $members = $members->latest('id')->paginate(20)->withQueryString();
        $citiesByMember = $members->getCollection()->mapWithKeys(fn (Membership $member) => [$member->id => $legacy->cityLabel($cityLabels, $member->city)]);

        return view('portal.staff-applications', compact('members', 'query', 'stage', 'citiesByMember'));
    }

    private function searchMembers(Builder $members, string $query, array $cityKeys): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
        $members->where(fn ($q) => $q->whereRaw("nia LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("city LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereIn(DB::raw('UPPER(TRIM(city))'), $cityKeys)
            ->orWhereHas('user', fn ($u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
    }

    public function show(Membership $member, LegacyAai $legacy)
    {
        $member->load('user');

        $record = $member->legacy_id ? $legacy->activatable()->where('ID', $member->legacy_id)
            ->first(['ID', '_user_member_id', 'user_member_id', 'profile_photo', 'user_address_office_city', 'user_address_home_city']) : null;

        return view('portal.review', [
            'member' => $member,
            'city' => $legacy->cityLabel($legacy->cityLabels(), $member->city, $record?->user_address_office_city, $record?->user_address_home_city),
            'hasLegacyPhoto' => $record?->profile_photo && $legacy->photo($record->ID, $record->profile_photo),
            'suggestedNia' => $record ? $legacy->number($record) : null,
        ]);
    }

    public function update(Request $request, LegacyAai $legacy, Membership $member)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'revise', 'issue'])],
            'note' => ['nullable', 'required_if:decision,reject,revise', 'string', 'max:1000'],
            'nia' => ['nullable', 'required_if:decision,issue', 'string', 'max:80', 'regex:/[0-9]/'],
            'starts_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
        ]);

        DB::transaction(function () use ($member, $data, $legacy) {
            $member = Membership::lockForUpdate()->findOrFail($member->id);
            $decision = $data['decision'];
            $next = match ($decision) {
                'approve' => $member->stage === 'screen' ? 'profile' : null,
                'reject' => $member->stage === 'screen' ? 'declined' : null,
                'revise' => $member->stage === 'review' ? 'revise' : null,
                'issue' => $member->stage === 'review' ? 'verified' : null,
            };
            abort_unless($next, 409, 'Status pengajuan telah berubah.');

            $changes = ['stage' => $next, 'note' => $data['note'] ?? null];
            if ($decision === 'issue') {
                if (! $member->complete($legacy->hasProfilePhoto($member))) {
                    throw ValidationException::withMessages(['decision' => 'Lengkapi profil dan berkas sebelum menerbitkan kartu.']);
                }

                $nia = LegacyAai::normalize($data['nia']);
                $numbers = $legacy->numberMatches($nia)->pluck('ID');
                if ($numbers->contains(fn ($id) => (int) $id !== (int) $member->legacy_id)
                    || Membership::withTrashed()->where('nia', $nia)->whereKeyNot($member->id)->exists()) {
                    throw ValidationException::withMessages(['nia' => 'NIA sudah digunakan anggota lain atau tercatat ganda.']);
                }

                $startsOn = isset($data['starts_on']) ? Carbon::parse($data['starts_on']) : today();
                $expiresOn = isset($data['expires_on'])
                    ? Carbon::parse($data['expires_on']) : $startsOn->copy()->addYearsNoOverflow(config('aai.membership_validity_years'));
                if ($expiresOn->isBefore(today())) {
                    throw ValidationException::withMessages(['expires_on' => 'Tanggal berlaku sampai harus hari ini atau sesudahnya.']);
                }

                $changes += [
                    'nia' => $nia,
                    'starts_on' => $startsOn,
                    'expires_on' => $expiresOn,
                    'card_token' => (string) Str::uuid(),
                ];
            }
            $member->update($changes);
        });

        return back()->with('status', 'Status pengajuan diperbarui.');
    }

    public function updateCardStart(Request $request, Membership $member)
    {
        $data = $request->validate([
            'card_starts_on' => ['present', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [], ['card_starts_on' => 'tanggal mulai berlaku']);

        DB::transaction(function () use ($member, $data) {
            $member = Membership::lockForUpdate()->findOrFail($member->id);
            abort_unless($member->hasIssuedCard(), 409, 'Kartu belum diterbitkan.');
            $startsOn = $data['card_starts_on'];
            if ($startsOn && $member->expires_on && Carbon::parse($startsOn)->isAfter($member->expires_on)) {
                throw ValidationException::withMessages(['card_starts_on' => 'Tanggal mulai harus pada atau sebelum tanggal berakhir.']);
            }

            $member->update(['starts_on' => $startsOn]);
        });

        return back()->with('status', 'Tanggal mulai keanggotaan telah disimpan.');
    }

    public function proof(Request $request, PrivateDocument $preview, Payment $payment)
    {
        $member = $payment->membership()->firstOrFail();
        abort_unless($request->user()->staff || $member->user_id === $request->user()->id, 404);

        return $preview->open($request, Storage::disk('local')->path($payment->proof), 'Bukti iuran',
            'bukti-iuran.'.pathinfo($payment->proof, PATHINFO_EXTENSION),
            $request->user()->staff ? route('staff.show', $member) : route('anggota'));
    }
}
