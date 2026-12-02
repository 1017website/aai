<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class LegacyMemberArchive
{
    public const DOCUMENTS = [
        'sumpah' => ['user_oath_doc', 'Dokumen sumpah advokat'],
        'ijazah' => ['user_title_doc', 'Ijazah'],
        'ijazah-tambahan' => ['user_title_doc_ext', 'Ijazah lanjutan'],
        'ijazah-s2' => ['user_title_doc_s2', 'Ijazah S2'],
        'ijazah-s2-tambahan' => ['user_title_doc_s2_ext', 'Ijazah S2 lanjutan'],
        'ijazah-s3' => ['user_title_doc_s3', 'Ijazah S3'],
        'ijazah-s3-tambahan' => ['user_title_doc_s3_ext', 'Ijazah S3 lanjutan'],
        'ijazah-lain' => ['user_title_doc_other', 'Dokumen pendidikan lainnya'],
        'iuran' => ['user_payment_proof', 'Bukti pembayaran iuran'],
        'perpanjangan' => ['user_payment_proof_ext', 'Bukti pembayaran perpanjangan'],
    ];

    public function sections(object $record, LegacyAai $legacy): array
    {
        $groups = [
            'Identitas dan kontak' => [
                'Nama lengkap' => $record->full_name, 'Nama pada kartu' => $record->user_card_name,
                'NIK' => $record->user_nik, 'Jenis kelamin' => $record->gender,
                'Tanggal lahir' => $this->date($record->birth_date),
                'Email' => $record->user_email, 'Ponsel' => $record->mobile_number,
                'Telepon' => $record->phone_number, 'WhatsApp' => $record->whatsapp,
                'Tentang anggota' => $record->description,
            ],
            'Keanggotaan' => [
                'NIA pada arsip' => $record->_user_member_id, 'NIA alternatif' => $record->user_member_id,
                'Status' => $this->status($record), 'Jenis anggota' => $record->user_member_type,
                'Pengurus / DPC' => $record->user_board, 'Wilayah' => $record->user_board_area,
                'Jabatan' => $record->user_management_position,
                'Tanggal pendaftaran' => $this->date($record->user_registered),
                'Tanggal verifikasi' => $this->date($record->_um_verified_date),
                'Masa berlaku' => $legacy->expiry($record)?->format('d/m/Y'),
                'Visibilitas arsip' => $legacy->hidden($record) ? 'Disembunyikan' : 'Tidak ditandai tersembunyi',
            ],
            'Alamat domisili' => $this->address($record, 'home'),
            'Kantor' => ['Nama kantor' => $record->user_address_office_name]
                + $this->address($record, 'office') + [
                    'Email kantor' => $record->user_address_office_email,
                    'Telepon kantor' => $record->user_address_office_phone,
                    'Faks' => $record->user_address_office_fax,
                ],
            'Profesi dan pendidikan' => [
                'Pengadilan pengambilan sumpah' => $record->user_oath_court,
                'Tanggal sumpah' => $this->date($record->user_oath_date),
            ],
            'Referensi anggota' => [
                'Referensi 1' => $record->user_reference_name_1, 'Ponsel referensi 1' => $record->user_reference_mobile_1,
                'Konfirmasi referensi 1' => $record->user_reference_confirm_1,
                'Referensi 2' => $record->user_reference_name_2, 'Ponsel referensi 2' => $record->user_reference_mobile_2,
                'Konfirmasi referensi 2' => $record->user_reference_confirm_2,
            ],
            'Iuran' => [
                'Kode pembayaran' => $record->user_payment_code, 'Status iuran' => $record->user_payment_done,
                'Tanggal pembayaran' => $this->date($record->user_payment_date),
                'Status perpanjangan' => $record->user_payment_done_ext,
                'Tanggal perpanjangan' => $this->date($record->user_payment_date_ext),
            ],
        ];

        foreach (['' => 'pendidikan utama', '_ext' => 'pendidikan tambahan', '_s2' => 'S2',
            '_s2_ext' => 'S2 tambahan', '_s3' => 'S3', '_s3_ext' => 'S3 tambahan', '_other' => 'pendidikan lainnya'] as $suffix => $label) {
            $groups['Profesi dan pendidikan']['Gelar '.$label] = $record->{'user_title'.$suffix};
            $groups['Profesi dan pendidikan']['Perguruan tinggi '.$label] = $record->{'user_title_university'.$suffix};
            $groups['Profesi dan pendidikan']['Tahun lulus '.$label] = $record->{'user_title_year'.$suffix};
        }

        foreach ($groups as $title => $fields) {
            $values = array_map($this->text(...), $fields);
            $groups[$title] = array_filter($values, fn ($value) => $value !== null);
        }

        return $groups;
    }

    public function documents(object $record, LegacyAai $legacy): array
    {
        $documents = [];
        foreach (self::DOCUMENTS as $key => [$column, $label]) {
            if ($this->text($record->$column) !== null) {
                $documents[$key] = [
                    'label' => $label,
                    'available' => $legacy->archiveFile($record->ID, $record->$column) !== null,
                ];
            }
        }

        return $documents;
    }

    public function status(object $record): string
    {
        return match ($record->account_status) {
            'approved' => $record->_um_verified === 'verified' ? 'Terverifikasi' : 'Belum terverifikasi',
            'awaiting_admin_review' => 'Menunggu peninjauan',
            default => 'Status belum tercatat',
        };
    }

    private function address(object $record, string $kind): array
    {
        $prefix = 'user_address_'.$kind;

        return [
            'Alamat' => $record->$prefix, 'Kelurahan' => $record->{$prefix.'_urban'},
            'Kecamatan' => $record->{$prefix.'_district'}, 'Kota / kabupaten' => $record->{$prefix.'_city'},
            'Provinsi' => $record->{$prefix.'_province'}, 'Kode pos' => $record->{$prefix.'_postcode'},
        ];
    }

    private function date(?string $raw): ?string
    {
        $value = trim((string) $raw);
        if (preg_match('/^-?\d{6,10}$/D', $value)) {
            return Carbon::createFromTimestamp((int) $value, 'Asia/Jakarta')->format('d/m/Y');
        }

        if (preg_match('~^(\d{4})[-/](\d{2})[-/](\d{2})(?:$| )~', $value, $date)
            && checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            return $date[3].'/'.$date[2].'/'.$date[1];
        }

        return $value !== '' && ! str_starts_with($value, '0000-00-00') && $value !== '0' ? $value : null;
    }

    private function text(?string $raw): ?string
    {
        $value = trim((string) $raw);
        if (preg_match('/^[as]:\d+:/', $value)) {
            $decoded = @unserialize($value, ['allowed_classes' => false, 'max_depth' => 4]);
            $parts = is_array($decoded) ? $decoded : [$decoded];
            $value = implode(', ', array_filter($parts, fn ($part) => is_string($part) && trim($part) !== ''));
        }

        return trim($value) !== '' ? trim($value) : null;
    }
}
