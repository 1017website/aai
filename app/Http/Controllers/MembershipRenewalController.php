<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use App\Services\MembershipRenewal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MembershipRenewalController extends Controller
{
    public function portal(Request $request, Membership $member)
    {
        $expiry = $this->requestedExpiry($request);
        $previous = DB::transaction(fn () => $this->extendPortalAccount(
            Membership::lockForUpdate()->findOrFail($member->id), $expiry,
        ));
        $this->logRenewal($request, ['membership_id' => $member->id], $previous, $expiry);

        return to_route('staff.show', ['member' => $member, 'dari' => $request->query('dari')])
            ->with('status', 'Masa berlaku diperpanjang sampai '.Carbon::parse($expiry)->format('d/m/Y').'.');
    }

    public function archive(Request $request, LegacyAai $legacy, int $legacyId)
    {
        $expiry = $this->requestedExpiry($request);
        $previous = DB::transaction(function () use ($legacy, $legacyId, $expiry) {
            $record = DB::table('aaion_all_fields')->where('ID', $legacyId)->lockForUpdate()->first();
            abort_unless($record, 404);

            $account = Membership::where('legacy_id', $legacyId)->lockForUpdate()->first();
            if ($account) {
                return $this->extendPortalAccount($account, $expiry);
            }

            abort_unless($legacy->verified($record), 409, 'Perpanjangan hanya tersedia untuk anggota terverifikasi.');
            $current = $legacy->expiry($record);
            MembershipRenewal::validateDate($expiry, $current, 'manual_expires_on');
            $legacy->saveExpiry($legacyId, $expiry);

            return $current?->toDateString();
        });
        $this->logRenewal($request, ['legacy_id' => $legacyId], $previous, $expiry);

        return to_route('staff.members.legacy.show', ['legacyId' => $legacyId] + $request->only('q', 'page'))
            ->with('status', 'Masa berlaku diperpanjang sampai '.Carbon::parse($expiry)->format('d/m/Y').'.');
    }

    private function requestedExpiry(Request $request): string
    {
        return $request->validate([
            'manual_expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [], ['manual_expires_on' => 'tanggal berlaku baru'])['manual_expires_on'];
    }

    private function extendPortalAccount(Membership $member, string $expiry): ?string
    {
        abort_unless($member->stage === 'verified', 409, 'Perpanjangan hanya tersedia untuk anggota terverifikasi.');
        $previous = $member->expires_on?->toDateString();
        MembershipRenewal::validateDate($expiry, $member->expires_on, 'manual_expires_on');
        $member->update(['expires_on' => $expiry]);

        return $previous;
    }

    private function logRenewal(Request $request, array $member, ?string $previous, string $expiry): void
    {
        Log::info('Sekretariat mencatat perpanjangan masa berlaku.', $member + [
            'staff_id' => $request->user()->id,
            'previous_expires_on' => $previous,
            'expires_on' => $expiry,
        ]);
    }
}
