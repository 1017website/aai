<?php

namespace App\Services;

use App\Models\Membership;
use Illuminate\Support\LazyCollection;

class MemberReport
{
    public const UNKNOWN_CITY = 'Wilayah belum tercatat';

    public function __construct(private LegacyAai $legacy, private LegacyMemberArchive $archive) {}

    public function rows(?array $cities = null): LazyCollection
    {
        $cities ??= $this->legacy->cityLabels();

        $portal = Membership::with('user:id,name')
            ->whereNull('legacy_id')->where('stage', 'verified')->lazyById()
            ->map(fn (Membership $member) => [
                'name' => $member->user->name,
                'nia' => $member->nia,
                'city' => $this->legacy->cityLabel($cities, $member->city) ?? self::UNKNOWN_CITY,
                'status' => config('aai.stages.'.$member->stage),
                'source' => 'Portal',
                'membership_id' => $member->id,
                'legacy_id' => null,
            ]);

        $legacy = $this->legacy->members()
            ->leftJoin('memberships as member', fn ($join) => $join
                ->on('member.legacy_id', '=', 'aaion_all_fields.ID')->whereNull('member.deleted_at'))
            ->select([
                'aaion_all_fields.ID', 'user_card_name', 'full_name', 'display_name',
                '_user_member_id', 'user_member_id', 'account_status', '_um_verified',
                'user_address_office_city', 'user_address_home_city',
                'member.nia as portal_nia', 'member.city as portal_city', 'member.stage as portal_stage', 'member.id as portal_id',
            ])->lazyById(500, 'aaion_all_fields.ID', 'ID')
            ->map(fn (object $record) => [
                'name' => $this->legacy->name($record),
                'nia' => $record->portal_nia ?: (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)),
                'city' => $this->legacy->cityLabel($cities, $record->portal_city, $record->user_address_office_city, $record->user_address_home_city) ?? self::UNKNOWN_CITY,
                'status' => $record->portal_stage ? config('aai.stages.'.$record->portal_stage) : $this->archive->status($record),
                'source' => $record->portal_stage ? 'Arsip dan portal' : 'Arsip',
                'membership_id' => $record->portal_id,
                'legacy_id' => $record->ID,
            ]);

        return $portal->concat($legacy);
    }

    public function profiles(string $city, array $cities): LazyCollection
    {
        return $this->rows($cities)
            ->filter(fn (array $row) => $city === '' || $row['city'] === $city)
            ->chunk(250)->flatMap(function (LazyCollection $batch) {
                $rows = $batch->collect();
                $portal = Membership::with([
                    'user:id,name,email',
                    'payments' => fn ($query) => $query->select(['id', 'membership_id', 'created_at', 'status', 'expires_on', 'note'])->latest('id'),
                ])->whereIntegerInRaw('id', $rows->pluck('membership_id')->filter())->get()->keyBy('id');
                $archive = $this->legacy->members()->whereIntegerInRaw('ID', $rows->pluck('legacy_id')->filter())->get()->keyBy('ID');

                return $rows->map(fn (array $row) => $row + [
                    'archive' => $archive->get($row['legacy_id']),
                    'portal' => $portal->get($row['membership_id']),
                ])->filter(fn (array $row) => $row['legacy_id'] ? $row['archive'] !== null : $row['portal'] !== null);
            });
    }
}
