<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUG = 'agenda-rapat-dan-pelantikan-dpp-aai-2026';

    public function up(): void
    {
        $sections = [
            [
                '',
                <<<'TEXT'
                Asosiasi Advokat Indonesia (AAI) akan menyelenggarakan Rapat Dewan Pimpinan Pusat Tahun 2026 sekaligus Pelantikan Pengurus Dewan Pimpinan Pusat AAI Masa Bakti 2026–2031.

                Melalui kegiatan ini, AAI ingin memperkuat konsolidasi dan koordinasi antarpengurus agar organisasi semakin solid, profesional, dan berintegritas.

                Dengan tema “Berdaya dalam Profesi Advokat, Berdampak bagi Keadilan”, AAI ingin memperkuat kontribusi advokat dalam penegakan hukum dan mewujudkan keadilan bagi masyarakat.
                TEXT,
            ],
            [
                'Jadwal dan tempat',
                <<<'TEXT'
                Jumat, 4 Desember 2026
                Ballroom Four Seasons Hotel
                TEXT,
            ],
            [
                '',
                'AAI berharap seluruh jajaran pengurus dapat mengemban amanah dan menjalankan tanggung jawab organisasi.',
            ],
        ];

        $now = now();
        DB::table('publications')->insert([
            'slug' => self::SLUG,
            'title' => 'Rapat DPP AAI 2026 dan Pelantikan Pengurus Masa Bakti 2026–2031',
            'category' => 'Agenda',
            'image' => 'agenda-rapat-dpp-aai-2026',
            'alt' => 'Poster Rapat DPP AAI Tahun 2026, Jumat, 4 Desember 2026, di Ballroom Four Seasons Hotel.',
            'summary' => 'Rapat DPP AAI dan pelantikan pengurus dijadwalkan pada Jumat, 4 Desember 2026, di Ballroom Four Seasons Hotel.',
            'body' => implode("\n\n", array_column($sections, 1)),
            'sections' => json_encode($sections, JSON_THROW_ON_ERROR),
            'gallery' => json_encode([[
                'image' => 'poster-pelantikan-dpp-aai-2026-2031',
                'alt' => 'Poster pelantikan pengurus DPP AAI masa bakti 2026–2031.',
                'caption' => 'Pelantikan Pengurus DPP AAI Masa Bakti 2026–2031, Jumat, 4 Desember 2026.',
            ]], JSON_THROW_ON_ERROR),
            'is_published' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('publications')->where('slug', self::SLUG)->delete();
    }
};
