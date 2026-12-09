<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberListRequest;
use App\Models\Membership;
use App\Services\LegacyAai;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MembershipDeletionController extends Controller
{
    public function confirmPortal(MemberListRequest $request, Membership $member)
    {
        $this->ensurePortalMember($member);
        $filters = $request->validated();

        return view('portal.delete-member', [
            'name' => $member->user->name,
            'nia' => $member->nia,
            'deleteUrl' => route('staff.members.destroy', ['member' => $member] + $filters),
            'filters' => $filters,
        ]);
    }

    public function confirmArchive(MemberListRequest $request, LegacyAai $legacy, int $legacyId)
    {
        $record = $legacy->members()->where('ID', $legacyId)->first();
        abort_unless($record, 404);
        $filters = $request->validated();
        $account = Membership::where('legacy_id', $legacyId)->first();

        return view('portal.delete-member', [
            'name' => $legacy->name($record),
            'nia' => $account?->nia ?: (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)),
            'deleteUrl' => route('staff.members.legacy.destroy', ['legacyId' => $legacyId] + $filters),
            'filters' => $filters,
        ]);
    }

    public function destroyPortal(MemberListRequest $request, Membership $member)
    {
        $filters = $request->validated();
        DB::transaction(function () use ($member) {
            $member = Membership::lockForUpdate()->findOrFail($member->id);
            $this->ensurePortalMember($member);
            $this->deletePortalAccount($member);
        }, 3);

        Log::info('Sekretariat menghapus anggota.', ['membership_id' => $member->id, 'staff_id' => $request->user()->id]);

        return to_route('staff.members', $filters)->with('status', 'Anggota berhasil dihapus.');
    }

    public function destroyArchive(MemberListRequest $request, LegacyAai $legacy, int $legacyId)
    {
        $filters = $request->validated();
        $membershipId = DB::transaction(function () use ($legacy, $legacyId) {
            abort_unless($legacy->lockMember($legacyId), 404);
            $account = Membership::where('legacy_id', $legacyId)->lockForUpdate()->first();
            if ($account) {
                $this->deletePortalAccount($account);
            }
            $legacy->deleteMember($legacyId);

            return $account?->id;
        }, 3);

        Log::info('Sekretariat menghapus anggota.', [
            'legacy_id' => $legacyId, 'membership_id' => $membershipId, 'staff_id' => $request->user()->id,
        ]);

        return to_route('staff.members', $filters)->with('status', 'Anggota berhasil dihapus.');
    }

    private function ensurePortalMember(Membership $member): void
    {
        abort_unless($member->legacy_id === null && $member->stage === 'verified', 404);
    }

    private function deletePortalAccount(Membership $member): void
    {
        $user = $member->user()->lockForUpdate()->firstOrFail();
        $member->delete();
        if (! $user->staff) {
            $user->delete();
        }
    }
}
