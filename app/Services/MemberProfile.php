<?php

namespace App\Services;

use App\Models\Membership;

class MemberProfile
{
    public function __construct(private LegacyAai $legacy) {}

    public function portalFields(?Membership $member, array $cities): array
    {
        return [
            'Nama akun' => $member?->user?->name,
            'Email' => $member?->user?->email,
            'Kota / kabupaten' => $this->legacy->cityLabel($cities, $member?->city),
            'Kantor' => $member?->office,
            'Tempat sumpah' => $member?->oath_location,
            'Tanggal sumpah' => $member?->oath_on?->format('d/m/Y'),
            'Nama DPC 1' => $member?->dpc_one,
            'Nama DPC 2' => $member?->dpc_two,
            'Referensi anggota 1' => $member?->reference_one,
            'Referensi anggota 2' => $member?->reference_two,
            'Tanggal pendaftaran portal' => $member?->created_at?->format('d/m/Y'),
            'Tampil di direktori' => $member ? ($member->directory_visible ? 'Ya' : 'Tidak') : null,
            'Catatan peninjauan' => $member?->note,
        ];
    }
}
