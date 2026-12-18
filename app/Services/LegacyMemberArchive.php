<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class LegacyMemberArchive
{
    // The archive uses Kemendagri codes, which differ from BPS codes for Papua.
    private const PROVINCES = [
        11 => 'Aceh',
        12 => 'Sumatera Utara',
        13 => 'Sumatera Barat',
        14 => 'Riau',
        15 => 'Jambi',
        16 => 'Sumatera Selatan',
        17 => 'Bengkulu',
        18 => 'Lampung',
        19 => 'Kepulauan Bangka Belitung',
        21 => 'Kepulauan Riau',
        31 => 'DKI Jakarta',
        32 => 'Jawa Barat',
        33 => 'Jawa Tengah',
        34 => 'DI Yogyakarta',
        35 => 'Jawa Timur',
        36 => 'Banten',
        51 => 'Bali',
        52 => 'Nusa Tenggara Barat',
        53 => 'Nusa Tenggara Timur',
        61 => 'Kalimantan Barat',
        62 => 'Kalimantan Tengah',
        63 => 'Kalimantan Selatan',
        64 => 'Kalimantan Timur',
        65 => 'Kalimantan Utara',
        71 => 'Sulawesi Utara',
        72 => 'Sulawesi Tengah',
        73 => 'Sulawesi Selatan',
        74 => 'Sulawesi Tenggara',
        75 => 'Gorontalo',
        76 => 'Sulawesi Barat',
        81 => 'Maluku',
        82 => 'Maluku Utara',
        91 => 'Papua',
        92 => 'Papua Barat',
        93 => 'Papua Selatan',
        94 => 'Papua Tengah',
        95 => 'Papua Pegunungan',
        96 => 'Papua Barat Daya',
    ];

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

    public function fields(): array
    {
        $groups = [
            'Identitas dan kontak' => [
                'Nama lengkap' => 'full_name', 'Nama pada kartu' => 'user_card_name',
                'NIK' => 'user_nik', 'Jenis kelamin' => 'gender', 'Tanggal lahir' => 'birth_date',
                'Email' => 'user_email', 'Ponsel' => 'mobile_number', 'Telepon' => 'phone_number',
                'WhatsApp' => 'whatsapp', 'Tentang anggota' => 'description',
            ],
            'Keanggotaan' => [
                'NIA pada arsip' => '_user_member_id', 'NIA alternatif' => 'user_member_id',
                'Status' => 'account_status', 'Jenis anggota' => 'user_member_type', 'Pengurus / DPC' => 'user_board',
                'Wilayah' => 'user_board_area', 'Jabatan' => 'user_management_position',
                'Tanggal pendaftaran' => 'user_registered', 'Tanggal verifikasi' => '_um_verified_date',
                'Masa berlaku' => 'user_expiry_date', 'Visibilitas arsip' => 'hide_in_members',
            ],
            'Alamat domisili' => $this->addressFields('home'),
            'Kantor' => ['Nama kantor' => 'user_address_office_name'] + $this->addressFields('office') + [
                'Email kantor' => 'user_address_office_email', 'Telepon kantor' => 'user_address_office_phone',
                'Faks' => 'user_address_office_fax',
            ],
            'Profesi dan pendidikan' => [
                'Pengadilan pengambilan sumpah' => 'user_oath_court', 'Tanggal sumpah' => 'user_oath_date',
            ],
            'Referensi anggota' => [
                'Referensi 1' => 'user_reference_name_1', 'Ponsel referensi 1' => 'user_reference_mobile_1',
                'Konfirmasi referensi 1' => 'user_reference_confirm_1',
                'Referensi 2' => 'user_reference_name_2', 'Ponsel referensi 2' => 'user_reference_mobile_2',
                'Konfirmasi referensi 2' => 'user_reference_confirm_2',
            ],
            'Iuran' => [
                'Kode pembayaran' => 'user_payment_code', 'Status iuran' => 'user_payment_done',
                'Tanggal pembayaran' => 'user_payment_date', 'Status perpanjangan' => 'user_payment_done_ext',
                'Tanggal perpanjangan' => 'user_payment_date_ext',
            ],
        ];

        foreach (['' => 'pendidikan utama', '_ext' => 'pendidikan tambahan', '_s2' => 'S2',
            '_s2_ext' => 'S2 tambahan', '_s3' => 'S3', '_s3_ext' => 'S3 tambahan', '_other' => 'pendidikan lainnya'] as $suffix => $label) {
            $groups['Profesi dan pendidikan']['Gelar '.$label] = 'user_title'.$suffix;
            $groups['Profesi dan pendidikan']['Perguruan tinggi '.$label] = 'user_title_university'.$suffix;
            $groups['Profesi dan pendidikan']['Tahun lulus '.$label] = 'user_title_year'.$suffix;
        }

        return $groups;
    }

    public function sections(object $record, LegacyAai $legacy, ?array $cities = null): array
    {
        $cities ??= $legacy->cityLabels();
        $sections = [];
        foreach ($this->fields() as $title => $fields) {
            $sections[$title] = [];
            foreach ($fields as $label => $column) {
                $raw = $record->$column ?? null;
                $value = match ($column) {
                    'birth_date', 'user_registered', '_um_verified_date', 'user_oath_date',
                    'user_payment_date', 'user_payment_date_ext' => $this->date($raw),
                    'account_status' => $this->status($record),
                    'user_board_area' => $legacy->cityLabel($cities + self::PROVINCES, $raw),
                    'user_expiry_date' => $legacy->expiry($record)?->format('d/m/Y'),
                    'hide_in_members' => $legacy->hidden($record) ? 'Disembunyikan' : 'Tidak ditandai tersembunyi',
                    'user_address_home_city', 'user_address_office_city' => $legacy->cityLabel($cities, $raw),
                    'user_address_home_province', 'user_address_office_province' => $legacy->cityLabel(self::PROVINCES, $raw),
                    'user_address_home_district', 'user_address_office_district',
                    'user_address_home_urban', 'user_address_office_urban' => $legacy->cityLabel([], $raw),
                    default => $raw,
                };
                $value = $this->text($value);
                if ($value !== null) {
                    $sections[$title][$label] = $value;
                }
            }
        }

        return $sections;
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

    private function addressFields(string $kind): array
    {
        $prefix = 'user_address_'.$kind;

        return [
            'Alamat' => $prefix, 'Kelurahan' => $prefix.'_urban', 'Kecamatan' => $prefix.'_district',
            'Kota / kabupaten' => $prefix.'_city', 'Provinsi' => $prefix.'_province', 'Kode pos' => $prefix.'_postcode',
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
