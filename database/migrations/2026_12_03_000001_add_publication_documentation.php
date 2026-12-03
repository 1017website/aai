<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->json('gallery')->nullable();
        });

        DB::transaction(function () {
            DB::table('publications')->where('slug', 'rapat-final-pelantikan-dpp-aai-2026-2031')->update([
                'image' => 'rapat-final-dpp-aai',
                'alt' => 'Peserta rapat persiapan pelantikan di kantor baru DPP AAI.',
                'gallery' => json_encode([
                    [
                        'image' => 'pengarahan-pelantikan-dpp-aai',
                        'alt' => 'Peserta mengelilingi meja rapat dengan laptop terbuka.',
                        'caption' => 'Anggota DPP AAI mendengarkan pengarahan dari penyelenggara acara di kantor baru DPP AAI menjelang pelantikan pada 4 Desember 2026.',
                    ],
                ], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

            DB::table('publications')->where('slug', 'aai-gandeng-ubaya-dan-untar')->update([
                'image' => 'aai-fakultas-hukum-ubaya',
                'alt' => 'Foto bersama di depan papan nama Fakultas Hukum Universitas Surabaya.',
                'gallery' => json_encode([
                    [
                        'image' => 'foto-bersama-fakultas-hukum-ubaya',
                        'alt' => 'Dua peserta berjabat tangan saat berfoto bersama di Fakultas Hukum Ubaya.',
                        'caption' => 'Foto bersama di Fakultas Hukum Universitas Surabaya.',
                    ],
                    [
                        'image' => 'sambutan-fakultas-hukum-ubaya',
                        'alt' => 'Poster menampilkan foto Ketua Umum AAI serta gedung kampus Universitas Surabaya.',
                        'caption' => 'Ucapan selamat datang dari Fakultas Hukum Ubaya untuk Ketua Umum AAI di Kampus B, Kali Rungkut, Surabaya.',
                    ],
                ], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('publications')
                ->where('slug', 'rapat-final-pelantikan-dpp-aai-2026-2031')
                ->where('image', 'rapat-final-dpp-aai')
                ->update(['image' => 'desk', 'alt' => 'Ilustrasi dokumen dan alat tulis di meja kerja', 'updated_at' => now()]);

            DB::table('publications')
                ->where('slug', 'aai-gandeng-ubaya-dan-untar')
                ->where('image', 'aai-fakultas-hukum-ubaya')
                ->update(['image' => 'library', 'alt' => 'Ilustrasi koleksi buku di perpustakaan hukum', 'updated_at' => now()]);
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn('gallery');
        });
    }
};
