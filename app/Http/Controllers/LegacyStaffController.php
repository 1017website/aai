<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberListRequest;
use App\Models\Membership;
use App\Models\User;
use App\Services\LegacyAai;
use App\Services\LegacyActivation;
use App\Services\LegacyMemberArchive;
use App\Services\PrivateDocument;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LegacyStaffController extends Controller
{
    public function index(MemberListRequest $request, LegacyAai $legacy, LegacyMemberArchive $archive)
    {
        $data = $request->validated();
        $query = $data['q'] ?? '';
        $sort = $data['sort'] ?? '';
        $sortOptions = MemberListRequest::SORT_OPTIONS;
        $cityLabels = $legacy->cityLabels();
        $records = $legacy->members();
        $portal = Membership::with('user:id,name')->whereNull('legacy_id')->where('stage', 'verified');
        if ($query !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
            $number = strtoupper(bin2hex(LegacyAai::normalize($query)));
            $cityKeys = $legacy->matchingCityKeys($cityLabels, $query);
            $records->where(fn ($builder) => $builder->whereRaw("display_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("full_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("user_card_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("user_email LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("user_address_office_city LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("user_address_home_city LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereIn(DB::raw('UPPER(TRIM(user_address_office_city))'), $cityKeys)
                ->orWhereIn(DB::raw('UPPER(TRIM(user_address_home_city))'), $cityKeys)
                ->orWhereRaw('HEX(UPPER(TRIM(user_member_id))) = ?', [$number])
                ->orWhereRaw('HEX(UPPER(TRIM(_user_member_id))) = ?', [$number]));
            $portal->where(fn ($builder) => $builder->where('nia', LegacyAai::normalize($query))
                ->orWhereRaw("city LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereIn(DB::raw('UPPER(TRIM(city))'), $cityKeys)
                ->orWhereHas('user', fn ($users) => $users->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern])));
        }
        $perPage = 25;
        $portalCount = $portal->count();
        $total = $portalCount + $records->count();
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($total / $perPage)));
        $offset = ($page - 1) * $perPage;

        $portal->latest('id')->select(['id', 'user_id', 'nia', 'city', 'stage', 'photo', 'expires_on']);
        $records->orderBy('ID')->select([
            'ID', 'user_card_name', 'full_name', 'display_name', '_user_member_id',
            'user_member_id', 'account_status', '_um_verified', 'profile_photo', 'user_expiry_date',
            'user_address_home_city', 'user_address_office_city',
        ]);
        if ($sort === '') {
            $portalRows = $offset < $portalCount ? $portal->offset($offset)->limit($perPage)->get() : collect();
            $legacyLimit = $perPage - $portalRows->count();
            $legacyRows = $legacyLimit ? $records->offset(max(0, $offset - $portalCount))->limit($legacyLimit)->get() : collect();
        } else {
            $portalRows = $portal->get();
            $legacyRows = $records->get();
        }
        $accounts = Membership::whereIntegerInRaw('legacy_id', $legacyRows->pluck('ID'))
            ->get(['id', 'legacy_id', 'nia', 'city', 'stage', 'photo', 'expires_on'])->keyBy('legacy_id');

        $rows = $portalRows->toBase()->map(fn ($member) => [
            'legacy_id' => null, 'account_id' => $member->id, 'portal_photo' => $member->photo, 'archive_photo' => null,
            'name' => $member->user->name, 'nia' => $member->nia, 'city' => $legacy->cityLabel($cityLabels, $member->city),
            'status' => config('aai.stages.'.$member->stage), 'expiry' => $member->expires_on,
        ])->concat($legacyRows->map(function ($record) use ($legacy, $archive, $accounts, $cityLabels) {
            $account = $accounts->get($record->ID);

            return [
                'legacy_id' => $record->ID, 'account_id' => $account?->id, 'portal_photo' => $account?->photo, 'archive_photo' => $record->profile_photo,
                'name' => $legacy->name($record),
                'nia' => $account?->nia ?: (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)),
                'city' => $legacy->cityLabel($cityLabels, $account?->city, $record->user_address_office_city, $record->user_address_home_city),
                'status' => $account ? config('aai.stages.'.$account->stage) : $archive->status($record),
                'expiry' => $account ? $account->expires_on : $legacy->expiry($record),
            ];
        }));

        if ($sort !== '') {
            $rows = $this->sortedRows($rows, $sort)->slice($offset, $perPage);
        }
        $filters = ['q' => $data['q'] ?? null, 'sort' => $data['sort'] ?? null];
        $rowFilters = $filters + ['page' => $page > 1 ? $page : null];
        $rows = $rows->map(fn (array $row) => $row + $this->rowLinks($row, $rowFilters, $legacy));
        $members = (new LengthAwarePaginator($rows, $total, $perPage, $page, ['path' => $request->url()]))
            ->appends($filters);

        return view('portal.staff-members', compact('members', 'query', 'sort', 'sortOptions'));
    }

    private function sortedRows(Collection $rows, string $sort): Collection
    {
        [$column, $direction] = explode('_', $sort);
        $key = fn (array $row) => $column === 'expiry' ? $row['expiry']?->toDateString() : $row[$column];

        return $rows->sortBy([
            fn (array $first, array $second) => blank($key($first)) <=> blank($key($second)),
            fn (array $first, array $second) => strcmp(LegacyAai::normalize((string) $key($first)), LegacyAai::normalize((string) $key($second)))
                * ($direction === 'asc' ? 1 : -1),
        ]);
    }

    private function rowLinks(array $row, array $filters, LegacyAai $legacy): array
    {
        $portalUrl = $row['account_id'] ? route('staff.show', ['member' => $row['account_id'], 'dari' => 'anggota'] + $filters) : null;
        $legacyId = $row['legacy_id'];
        $photo = $row['portal_photo'] ? route('member.file', [$row['account_id'], 'photo']) : null;
        if (! $photo && $row['archive_photo'] && $legacy->photo($legacyId, $row['archive_photo'])) {
            $photo = route('staff.members.legacy.photo', ['legacyId' => $legacyId, 'mini' => 1]);
        }
        $prefix = $legacyId ? 'staff.members.legacy.' : 'staff.members.';
        $params = $legacyId ? ['legacyId' => $legacyId] : ['member' => $row['account_id']];

        return [
            'photo' => $photo,
            'detail' => $legacyId ? route($prefix.'show', $params + $filters) : $portalUrl,
            'account' => $legacyId ? $portalUrl : null,
            'active' => $row['account_id'] !== null,
            'delete' => route($prefix.'delete', $params + $filters),
            'pdf' => route($prefix.'pdf', $params),
        ];
    }

    public function show(MemberListRequest $request, LegacyAai $legacy, LegacyMemberArchive $archive, LegacyActivation $activation, int $legacyId)
    {
        $record = $legacy->members()->where('ID', $legacyId)->first();
        abort_unless($record, 404);
        $filters = $request->validated();
        $linkedMembership = Membership::withTrashed()->where('legacy_id', $legacyId)->first();
        $account = $linkedMembership?->trashed() ? null : $linkedMembership;
        $canRenew = $account ? $account->stage === 'verified' : $legacy->verified($record);
        $sections = $archive->sections($record, $legacy);
        if ($canRenew) {
            unset($sections['Keanggotaan']['Masa berlaku']);
        }

        return view('portal.legacy-detail', [
            'record' => $record,
            'name' => $legacy->name($record),
            'sections' => $sections,
            'documents' => $archive->documents($record, $legacy),
            'hasPhoto' => $record->profile_photo && $legacy->photo($legacyId, $record->profile_photo),
            'account' => $account,
            'canUpdateActivationEmail' => ! $linkedMembership && $legacy->canActivate($record),
            'activationEmail' => $activation->email($record),
            'canRenew' => $canRenew,
            'currentExpiry' => $account ? $account->expires_on : $legacy->expiry($record),
            'filters' => $filters,
        ]);
    }

    public function updateActivationEmail(MemberListRequest $request, LegacyAai $legacy, int $legacyId)
    {
        $email = mb_strtolower($request->validate([
            'email' => ['bail', 'required', 'email', 'max:100'],
        ], [
            'email.required' => 'Isi email aktivasi anggota.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email aktivasi maksimal 100 karakter.',
        ])['email']);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'Masukkan alamat email yang valid untuk aktivasi.']);
        }

        $changed = $legacy->withEmailLock($email, fn () => DB::transaction(function () use ($legacy, $legacyId, $email) {
            $record = $legacy->lockMember($legacyId);
            abort_unless($record, 404);

            if (! $legacy->canActivate($record) || Membership::withTrashed()->where('legacy_id', $legacyId)->exists()) {
                throw ValidationException::withMessages(['email' => 'Email aktivasi hanya dapat diubah untuk arsip yang dapat diaktivasi dan belum terhubung ke akun portal.']);
            }
            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()
                || $legacy->members()->where('ID', '<>', $legacyId)->whereRaw('LOWER(TRIM(user_email)) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan. Gunakan alamat email lain milik anggota.']);
            }

            if ($record->user_email === $email) {
                return false;
            }

            $legacy->members()->where('ID', $legacyId)->update(['user_email' => $email]);

            return true;
        }));

        if ($changed) {
            Log::info('Sekretariat memperbarui email aktivasi anggota lama.', [
                'legacy_id' => $legacyId,
                'staff_id' => $request->user()->id,
            ]);
        }

        return to_route('staff.members.legacy.show', ['legacyId' => $legacyId] + $request->validated())
            ->with('status', 'Email aktivasi disimpan. Klik Kirim tautan aktivasi untuk mengirim email kepada anggota.');
    }

    public function sendActivation(MemberListRequest $request, LegacyAai $legacy, LegacyActivation $activation, int $legacyId)
    {
        $record = $legacy->members()->where('ID', $legacyId)->first();
        abort_unless($record, 404);

        $email = $activation->email($record);
        if (! $email) {
            throw ValidationException::withMessages(['activation' => 'Simpan alamat email yang valid sebelum mengirim tautan.']);
        }
        if ($request->input('activation_email') !== $email) {
            throw ValidationException::withMessages(['activation' => 'Alamat email tercatat telah berubah. Periksa alamat tujuan sebelum mengirim.']);
        }
        if (! $legacy->canActivate($record) || ! $legacy->number($record)) {
            throw ValidationException::withMessages(['activation' => 'Periksa status arsip dan pastikan anggota memiliki NIA yang tercatat unik.']);
        }
        if ($legacy->members()->where('ID', '<>', $legacyId)->whereRaw('LOWER(TRIM(user_email)) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['activation' => 'Alamat ini tercatat pada arsip lain. Simpan alamat pribadi anggota sebelum mengirim.']);
        }

        $activation->send($record);
        Log::info('Sekretariat mengirim tautan aktivasi anggota lama.', [
            'legacy_id' => $legacyId,
            'staff_id' => $request->user()->id,
        ]);

        return to_route('staff.members.legacy.show', ['legacyId' => $legacyId] + $request->validated())
            ->with('status', 'Tautan aktivasi telah dikirim ke '.$email.'. Tautan berlaku selama 30 menit.');
    }

    public function photo(Request $request, LegacyAai $legacy, int $legacyId)
    {
        $path = $legacy->photo($legacyId, thumbnail: $request->boolean('mini'));
        abort_unless($path && in_array(mime_content_type($path), ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($path);
    }

    public function document(MemberListRequest $request, LegacyAai $legacy, PrivateDocument $preview, int $legacyId, string $kind)
    {
        $document = LegacyMemberArchive::DOCUMENTS[$kind] ?? null;
        abort_unless($document, 404);
        [$column, $title] = $document;
        $name = $legacy->members()->where('ID', $legacyId)->value($column);
        $path = $legacy->archiveFile($legacyId, $name);
        abort_unless($path, 404);
        $filters = $request->validated();

        return $preview->open($request, $path, $title, $kind.'.'.strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            route('staff.members.legacy.show', ['legacyId' => $legacyId] + $filters));
    }
}
