<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use App\Services\LegacyMemberArchive;
use App\Services\MemberProfile;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class MemberPdfController extends Controller
{
    public function __construct(private LegacyAai $legacy, private LegacyMemberArchive $archive, private MemberProfile $profile) {}

    public function portal(Membership $member)
    {
        $record = $member->legacy_id ? $this->legacy->members()->where('ID', $member->legacy_id)->first() : null;

        return $this->download($record, $member);
    }

    public function archive(int $legacyId)
    {
        $record = $this->legacy->members()->where('ID', $legacyId)->first();
        abort_unless($record, 404);

        return $this->download($record, Membership::where('legacy_id', $legacyId)->first());
    }

    private function download(?object $record, ?Membership $member)
    {
        $member?->load(['user', 'payments' => fn ($query) => $query->latest('id')]);
        $name = $record ? $this->legacy->name($record) : $member->user->name;
        $nia = $member?->nia ?: ($record ? (trim((string) $record->_user_member_id) ?: trim((string) $record->user_member_id)) : null);
        $expiry = $member ? $member->expires_on : $this->legacy->expiry($record);
        $status = $member ? config('aai.stages.'.$member->stage) : $this->archive->status($record);
        $cities = $this->legacy->cityLabels();
        $sections = $record ? $this->archive->sections($record, $this->legacy, $cities) : [];
        if ($record) {
            if ($member && isset($sections['Keanggotaan']['Masa berlaku'])) {
                $sections['Keanggotaan']['Masa berlaku di arsip'] = $sections['Keanggotaan']['Masa berlaku'];
            }
            unset($sections['Keanggotaan']['Masa berlaku']);
        }
        if ($member) {
            $sections = ['Data portal' => $this->profile->portalFields($member, $cities)] + $sections;
        }

        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isFontSubsettingEnabled' => true,
        ]));
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('portal.member-pdf', [
            'name' => $name, 'nia' => $nia, 'status' => $status, 'expiry' => $expiry,
            'photo' => $this->profilePhoto($record, $member),
            'sections' => array_filter($sections), 'payments' => $member?->payments ?? collect(),
        ])->render(), 'UTF-8');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $canvas->page_text(45, 808, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.31, 0.36, 0.42]);

        $reference = $record ? 'arsip-'.$record->ID : 'portal-'.$member->id;

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="profil-anggota-'.$reference.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function profilePhoto(?object $record, ?Membership $member): ?string
    {
        if ($member?->photo) {
            $portalPhoto = $this->embeddedPhoto(Storage::disk('local')->path($member->photo));
            if ($portalPhoto !== null) {
                return $portalPhoto;
            }
        }

        return $record ? $this->embeddedPhoto($this->legacy->photo($record->ID, $record->profile_photo)) : null;
    }

    private function embeddedPhoto(?string $path): ?string
    {
        if (! $path || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $contents = @file_get_contents($path);
        $image = $contents !== false ? @getimagesizefromstring($contents) : false;
        if (! $image || ! in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$image['mime'].';base64,'.base64_encode($contents);
    }
}
