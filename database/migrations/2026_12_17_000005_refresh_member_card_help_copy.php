<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldDefaults = [
            'isi_halaman_5' => 'Sekretariat meninjau permohonan terlebih dahulu. Setelah disetujui, anggota melengkapi profil dan berkas pendukung.',
            'isi_halaman_6' => 'Kapan kartu anggota bisa dilihat?',
            'isi_halaman_7' => 'Pratinjau kartu tersedia setelah sekretariat menyetujui verifikasi akhir. Pendaftaran hingga penerbitan kartu awal tidak dipungut biaya.',
            'isi_halaman_9' => 'Halaman verifikasi menampilkan identitas profesi yang diizinkan untuk dibagikan. Nomor KTP, alamat rumah, dokumen, dan bukti pembayaran termasuk data terbatas.',
        ];

        DB::transaction(function () use ($oldDefaults) {
            $page = DB::table('site_contents')->where('key', 'page:bantuan');
            $entry = $page->lockForUpdate()->first();
            if (! $entry) {
                return;
            }

            $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
            $obsolete = array_intersect_assoc(array_intersect_key($data, $oldDefaults), $oldDefaults);
            if ($obsolete !== []) {
                $page->update(['data' => json_encode((object) array_diff_key($data, $obsolete), JSON_THROW_ON_ERROR)]);
            }
        });
    }
};
