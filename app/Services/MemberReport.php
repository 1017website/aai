<?php

namespace App\Services;

use App\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

class MemberReport
{
    public const UNKNOWN_CITY = 'Wilayah belum tercatat';

    public function __construct(private LegacyAai $legacy, private LegacyMemberArchive $archive) {}

    public function rows(): LazyCollection
    {
        $cities = [];
        foreach (DB::table('city_code')->get(['city', 'city_code']) as $city) {
            $cities[LegacyAai::normalize($city->city)] = $city->city;
            $cities[trim((string) $city->city_code)] = $city->city;
        }

        $portal = Membership::with('user:id,name')
            ->whereNull('legacy_id')->where('stage', 'verified')->lazyById()
            ->map(fn (Membership $member) => [
                'name' => $member->user->name,
                'nia' => $member->nia,
                'city' => $this->city($cities, $member->city),
                'status' => config('aai.stages.'.$member->stage),
                'source' => 'Portal',
            ]);

        $legacy = DB::table('aaion_all_fields as archive')
            ->leftJoin('memberships as member', 'member.legacy_id', '=', 'archive.ID')
            ->select([
                'archive.ID', 'archive.user_card_name', 'archive.full_name', 'archive.display_name',
                'archive._user_member_id', 'archive.user_member_id', 'archive.account_status', 'archive._um_verified',
                'archive.user_address_office_city', 'archive.user_address_home_city',
                'member.nia as portal_nia', 'member.city as portal_city', 'member.stage as portal_stage',
            ])->lazyById(500, 'archive.ID', 'ID')
            ->map(fn (object $record) => [
                'name' => $this->legacy->name($record),
                'nia' => $record->portal_nia ?: (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)),
                'city' => $this->city($cities, $record->portal_city, $record->user_address_office_city, $record->user_address_home_city),
                'status' => $record->portal_stage ? config('aai.stages.'.$record->portal_stage) : $this->archive->status($record),
                'source' => $record->portal_stage ? 'Arsip dan portal' : 'Arsip',
            ]);

        return $portal->concat($legacy);
    }

    private function city(array $cities, ?string ...$values): string
    {
        foreach ($values as $value) {
            $value = Str::squish($value ?? '');
            $label = $cities[LegacyAai::normalize($value)] ?? null;
            if ($value !== '' && $label !== null) {
                return $label;
            }
            if ($value !== '' && $value !== '-' && ! is_numeric($value)) {
                return $value;
            }
        }

        return self::UNKNOWN_CITY;
    }
}
