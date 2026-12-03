<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function verify(Request $request, LegacyAai $legacy)
    {
        $data = $request->validate(['nia' => ['required', 'string', 'max:80', 'regex:/[0-9]/']]);
        $nia = LegacyAai::normalize($data['nia']);
        $member = Membership::with('user')->where('nia', $nia)->first();
        $matches = $legacy->numberMatches($nia)->limit(2)->get([
            'ID', '_um_verified', 'account_status', 'hide_in_members', 'user_expiry_date',
            'user_card_name', 'full_name', 'display_name',
        ]);
        $result = null;

        if ($matches->count() === 1 && (! $member || (int) $member->legacy_id === (int) $matches->first()->ID)) {
            $record = $matches->first();
            $member ??= Membership::with('user')->where('legacy_id', $record->ID)->first();

            if ($member) {
                $result = $this->published($member);
            } elseif ($record->account_status === 'approved' && $record->_um_verified === 'verified' && ! $legacy->hidden($record)) {
                $result = $this->result($legacy->name($record), $legacy->expiry($record));
            }
        } elseif ($matches->isEmpty() && $member) {
            $result = $this->published($member);
        }

        return view('portal.verify', ['searched' => true, 'result' => $result]);
    }

    public function token(string $token)
    {
        $member = Membership::with('user')->where('card_token', $token)->first();

        return view('portal.verify', ['searched' => true, 'result' => $member ? $this->published($member) : null]);
    }

    public function print(Request $request, Membership $member)
    {
        abort_unless($request->user()->staff || $member->user_id === $request->user()->id, 404);
        abort_unless($member->hasIssuedCard(), 404);

        $staff = $request->user()->staff;
        $backUrl = route('anggota');
        if ($staff) {
            $source = $request->query('dari');
            $backUrl = match ($source) {
                'arsip' => $member->legacy_id ? route('staff.members.legacy.show', $member->legacy_id)
                    : route('staff.show', ['member' => $member, 'dari' => 'anggota']),
                'anggota', 'iuran' => route('staff.show', ['member' => $member, 'dari' => $source]),
                default => route('staff.show', $member),
            };
        }

        return view('portal.card', compact('member', 'staff', 'backUrl'));
    }

    private function published(Membership $member): ?array
    {
        return $member->stage === 'verified' && $member->directory_visible
            ? $this->result($member->user->name, $member->expires_on)
            : null;
    }

    private function result(string $name, mixed $expires): array
    {
        return [
            'name' => $name,
            'status' => $expires === null ? 'Terverifikasi, masa berlaku belum tercatat'
                : ($expires->isBefore(today()) ? 'Masa berlaku berakhir' : 'Aktif'),
        ];
    }
}
