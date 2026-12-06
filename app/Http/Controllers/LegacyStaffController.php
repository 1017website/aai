<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use App\Services\LegacyMemberArchive;
use App\Services\PrivateDocument;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LegacyStaffController extends Controller
{
    public function index(Request $request, LegacyAai $legacy, LegacyMemberArchive $archive)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = $data['q'] ?? '';
        $cityLabels = $legacy->cityLabels();
        $records = DB::table('aaion_all_fields');
        $portal = Membership::with('user')->whereNull('legacy_id')->where('stage', 'verified');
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
        $portalRows = $offset < $portalCount ? $portal->latest('id')->offset($offset)->limit($perPage)->get() : collect();
        $legacyRows = $portalRows->count() < $perPage
            ? $records->orderBy('ID')->offset(max(0, $offset - $portalCount))->limit($perPage - $portalRows->count())->get([
                'ID', 'user_card_name', 'full_name', 'display_name', '_user_member_id',
                'user_member_id', 'account_status', '_um_verified', 'profile_photo',
                'user_address_home_city', 'user_address_office_city',
            ])
            : collect();
        $accounts = Membership::whereIn('legacy_id', $legacyRows->pluck('ID'))->get()->keyBy('legacy_id');

        $rows = $portalRows->toBase()->map(fn ($member) => [
            'name' => $member->user->name, 'nia' => $member->nia, 'city' => $legacy->cityLabel($cityLabels, $member->city),
            'status' => config('aai.stages.'.$member->stage),
            'photo' => $member->photo ? route('member.file', [$member, 'photo']) : null,
            'detail' => route('staff.show', ['member' => $member, 'dari' => 'anggota']), 'account' => null, 'active' => true,
        ])->concat($legacyRows->map(function ($record) use ($legacy, $archive, $accounts, $cityLabels, $query, $page) {
            $account = $accounts->get($record->ID);

            return [
                'name' => $legacy->name($record),
                'nia' => $account?->nia ?: (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)),
                'city' => $legacy->cityLabel($cityLabels, $account?->city, $record->user_address_office_city, $record->user_address_home_city),
                'status' => $account ? config('aai.stages.'.$account->stage) : $archive->status($record),
                'photo' => $account?->photo
                    ? route('member.file', [$account, 'photo'])
                    : ($record->profile_photo && $legacy->photo($record->ID, $record->profile_photo)
                        ? route('staff.members.legacy.photo', ['legacyId' => $record->ID, 'mini' => 1]) : null),
                'detail' => route('staff.members.legacy.show', ['legacyId' => $record->ID, 'q' => $query ?: null, 'page' => $page > 1 ? $page : null]),
                'account' => $account ? route('staff.show', ['member' => $account, 'dari' => 'anggota']) : null, 'active' => $account !== null,
            ];
        }));
        $members = (new LengthAwarePaginator($rows, $total, $perPage, $page, ['path' => $request->url()]))
            ->appends(['q' => $query ?: null]);

        return view('portal.staff-members', compact('members', 'query'));
    }

    public function show(Request $request, LegacyAai $legacy, LegacyMemberArchive $archive, int $legacyId)
    {
        $record = DB::table('aaion_all_fields')->where('ID', $legacyId)->first();
        abort_unless($record, 404);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $account = Membership::where('legacy_id', $legacyId)->first();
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
            'canRenew' => $canRenew,
            'currentExpiry' => $account ? $account->expires_on : $legacy->expiry($record),
            'filters' => $filters,
        ]);
    }

    public function photo(Request $request, LegacyAai $legacy, int $legacyId)
    {
        $path = $legacy->photo($legacyId, thumbnail: $request->boolean('mini'));
        abort_unless($path && in_array(mime_content_type($path), ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($path);
    }

    public function document(Request $request, LegacyAai $legacy, PrivateDocument $preview, int $legacyId, string $kind)
    {
        $document = LegacyMemberArchive::DOCUMENTS[$kind] ?? null;
        abort_unless($document, 404);
        [$column, $title] = $document;
        $name = DB::table('aaion_all_fields')->where('ID', $legacyId)->value($column);
        $path = $legacy->archiveFile($legacyId, $name);
        abort_unless($path, 404);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);

        return $preview->open($request, $path, $title, $kind.'.'.strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            route('staff.members.legacy.show', ['legacyId' => $legacyId] + $filters));
    }
}
