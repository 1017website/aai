<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldDefaults = [
            'page:keanggotaan' => [
                'isi_halaman_1' => 'Mendaftar melalui DPC',
                'isi_halaman_2' => 'Pilih DPC sesuai domisili atau cabang terdekat. Anggota lama dapat mencantumkan NIA yang telah dimiliki. Untuk calon anggota baru, siapkan dua referensi dari anggota AAI.',
                'isi_halaman_4' => 'Identitas dan foto profil formal.',
                'isi_halaman_5' => 'Ijazah Sarjana Hukum, ijazah pendidikan terakhir, dan BAS (Berita Acara Sumpah) terbaru dalam format PDF.',
                'isi_halaman_6' => 'Bukti pembayaran iuran sesuai petunjuk sekretariat.',
                'isi_halaman_8' => 'Setelah peninjauan awal, anggota melengkapi profil dan berkas. Verifikasi akhir memerlukan profil dan dokumen lengkap serta pemeriksaan pembayaran. Anggota yang terverifikasi dapat melihat kartu dan membagikan tautan profil profesinya.',
            ],
            'page:bantuan' => [
                'isi_halaman_3' => 'Anggota lama menyertakan NIA yang sudah dimiliki. Calon anggota baru memilih DPC setempat dan melengkapi dua referensi anggota AAI.',
                'isi_halaman_5' => 'Sekretariat meninjau permohonan terlebih dahulu. Setelah disetujui, anggota melengkapi profil, berkas pendukung, dan bukti pembayaran.',
                'isi_halaman_7' => 'Pratinjau kartu tersedia setelah sekretariat menyetujui verifikasi akhir. Pemeriksaan pembayaran merupakan bagian tersendiri dalam proses ini.',
            ],
        ];

        DB::transaction(function () use ($oldDefaults) {
            foreach (DB::table('site_contents')->whereIn('key', array_keys($oldDefaults))->lockForUpdate()->get() as $entry) {
                $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
                $defaults = $oldDefaults[$entry->key];
                $obsolete = array_intersect_assoc(array_intersect_key($data, $defaults), $defaults);
                if ($obsolete !== []) {
                    DB::table('site_contents')->where('key', $entry->key)
                        ->update(['data' => json_encode((object) array_diff_key($data, $obsolete), JSON_THROW_ON_ERROR)]);
                }
            }
        });
    }
};
