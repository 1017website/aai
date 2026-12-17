<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
            } elseif ($legacy->verified($record) && ! $legacy->hidden($record)) {
                $result = $this->result($legacy->name($record), $legacy->expiry($record));
            }
        } elseif ($matches->isEmpty() && $member) {
            $result = $this->published($member);
        }

        return view('portal.verify', ['searched' => true, 'result' => $result]);
    }

    public function token(string $token)
    {
        $member = Membership::where('card_token', $token)->first();
        $result = $member?->hasIssuedCard()
            ? $this->result($member->directory_visible ? $member->user->name : null, $member->expires_on)
            : null;

        if ($result) {
            $period = $this->cardPeriod();
            if (today()->isBefore($period['cardStartsOn'])) {
                $result = array_replace($result, ['active' => false, 'status' => 'Periode kartu belum dimulai']);
            } elseif (today()->isAfter($period['cardExpiresOn'])) {
                $result = array_replace($result, ['active' => false, 'status' => 'Masa berlaku kartu berakhir']);
            }
        }

        return response()->view('portal.verify-card', ['result' => $result], $result ? 200 : 404);
    }

    public function show(Request $request, Membership $member, LegacyAai $legacy)
    {
        if ($request->user()->staff) {
            return to_route('staff.members.card', ['member' => $member] + $request->only('dari'));
        }
        abort_unless($member->user_id === $request->user()->id && $member->hasIssuedCard(), 404);

        return $this->cardView($member, $legacy, false, route('anggota'));
    }

    public function print(Request $request, Membership $member, LegacyAai $legacy)
    {
        abort_unless($member->hasIssuedCard(), 404);

        $source = $request->query('dari');
        $backUrl = match ($source) {
            'arsip' => $member->legacy_id ? route('staff.members.legacy.show', $member->legacy_id)
                : route('staff.show', ['member' => $member, 'dari' => 'anggota']),
            'anggota', 'iuran' => route('staff.show', ['member' => $member, 'dari' => $source]),
            default => route('staff.show', $member),
        };

        return $this->cardView($member, $legacy, true, $backUrl);
    }

    private function cardView(Membership $member, LegacyAai $legacy, bool $staff, string $backUrl)
    {
        return view('portal.card', [
            'member' => $member,
            'staff' => $staff,
            'backUrl' => $backUrl,
            'hasPhoto' => $legacy->hasProfilePhoto($member),
            'city' => $legacy->cityLabel($legacy->cityLabels(), $member->city),
        ] + $this->cardPeriod());
    }

    private function cardPeriod(): array
    {
        return [
            'cardStartsOn' => Carbon::parse(config('aai.card_period.starts_on')),
            'cardExpiresOn' => Carbon::parse(config('aai.card_period.expires_on')),
        ];
    }

    private function published(Membership $member): ?array
    {
        return $member->stage === 'verified' && $member->directory_visible
            ? $this->result($member->user->name, $member->expires_on)
            : null;
    }

    private function result(?string $name, ?CarbonInterface $expires): array
    {
        $active = $expires !== null && ! $expires->isBefore(today());

        return [
            'name' => $name,
            'active' => $active,
            'status' => $expires === null ? 'Terverifikasi, masa berlaku belum tercatat'
                : ($active ? 'Aktif' : 'Masa berlaku berakhir'),
        ];
    }
}
