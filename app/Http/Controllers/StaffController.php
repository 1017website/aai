<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Payment;
use App\Services\LegacyAai;
use App\Services\MembershipRenewal;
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
        $pendingPayments = Payment::has('membership')->where('status', 'pending')->count();
        $memberCount = $legacy->members()->count()
            + Membership::whereNull('legacy_id')->where('stage', 'verified')->count();
        $recent = Membership::with('user')->whereIn('stage', ['screen', 'review'])->latest('id')->limit(5)->get();

        return view('portal.staff', compact('counts', 'pendingPayments', 'memberCount', 'recent'));
    }

    public function applications(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stage' => ['nullable', Rule::in(array_keys(config('aai.stages')))],
        ]);
        $query = $data['q'] ?? '';
        $stage = $data['stage'] ?? '';
        $members = Membership::with(['user', 'latestPayment']);
        if ($query !== '') {
            $this->searchMembers($members, $query);
        }
        if ($stage !== '') {
            $members->where('stage', $stage);
        }
        $members = $members->latest('id')->paginate(20)->withQueryString();

        return view('portal.staff-applications', compact('members', 'query', 'stage'));
    }

    public function dues(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(config('aai.payments')))],
        ]);
        $query = $data['q'] ?? '';
        $status = $request->has('status') ? ($data['status'] ?? '') : 'pending';
        $payments = Payment::with('membership.user')->whereHas('membership', function (Builder $members) use ($query) {
            if ($query !== '') {
                $this->searchMembers($members, $query);
            }
        });
        if ($status !== '') {
            $payments->where('status', $status);
        }
        $payments = $payments->latest('id')->paginate(20)->withQueryString();

        return view('portal.staff-dues', compact('payments', 'query', 'status'));
    }

    private function searchMembers(Builder $members, string $query): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
        $members->where(fn ($q) => $q->whereRaw("nia LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("city LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereHas('user', fn ($u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
    }

    public function show(Membership $member, LegacyAai $legacy)
    {
        $member->load(['user', 'payments' => fn ($query) => $query->latest('id')]);

        $record = $member->legacy_id ? $legacy->activatable()->where('ID', $member->legacy_id)
            ->first(['ID', '_user_member_id', 'user_member_id', 'profile_photo']) : null;

        return view('portal.review', [
            'member' => $member,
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

                // Preserve pending registration receipts without turning them into renewals after issuance.
                $member->payments()->where('status', 'pending')->update(['registration_payment' => true]);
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

    public function payment(Request $request, Membership $member, Payment $payment)
    {
        abort_unless((int) $payment->membership_id === $member->id, 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['paid', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($request, $member, $payment, $data) {
            $member = Membership::lockForUpdate()->findOrFail($member->id);
            $payment = $member->payments()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($payment->status === 'pending', 409, 'Pembayaran sudah ditinjau.');

            $expiry = null;
            if ($data['decision'] === 'paid' && $member->stage === 'verified' && ! $payment->registration_payment) {
                $expiry = $data['expires_on'] ?? null;
                MembershipRenewal::validateDate($expiry, $member->expires_on, 'expires_on');
                $member->update(['expires_on' => $expiry]);
            }

            $payment->update(['status' => $data['decision'], 'note' => $data['note'] ?? null,
                'reviewed_by' => $request->user()->id, 'expires_on' => $expiry]);
        });

        return back()->with('status', 'Peninjauan iuran disimpan.');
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
