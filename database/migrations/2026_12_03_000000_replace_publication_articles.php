<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const REPLACED_SLUGS = [
        'sejarah-aai',
        'pendidikan-profesi-advokat',
        'panduan-keanggotaan',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $now = now();
            DB::table('publications')
                ->whereIn('slug', self::REPLACED_SLUGS)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now, 'updated_at' => $now]);

            foreach (array_reverse($this->articles()) as $article) {
                DB::table('publications')->insert(array_replace($article, [
                    'body' => implode("\n\n", array_column($article['sections'], 1)),
                    'sections' => json_encode($article['sections'], JSON_THROW_ON_ERROR),
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $slugs = array_column($this->articles(), 'slug');
            $published = DB::table('publications')->whereIn('slug', $slugs);
            $replacedAt = (clone $published)->value('created_at');

            if ($replacedAt !== null) {
                DB::table('publications')
                    ->whereIn('slug', self::REPLACED_SLUGS)
                    ->where('deleted_at', $replacedAt)
                    ->update(['deleted_at' => null, 'updated_at' => now()]);
            }

            $published->delete();
        });
    }

    private function articles(): array
    {
        return [
            [
                'slug' => 'rapat-final-pelantikan-dpp-aai-2026-2031',
                'title' => 'DPP AAI Gelar Rapat Final Pelantikan Pengurus Masa Bakti 2026–2031',
                'category' => 'Organisasi',
                'image' => 'desk',
                'alt' => 'Ilustrasi dokumen dan alat tulis di meja kerja',
                'summary' => 'Rapat final pada 2 Desember 2026 membahas persiapan pelantikan pengurus DPP AAI di Jakarta.',
                'sections' => [[
                    '',
                    <<<'TEXT'
                    Pada 2 Desember 2026, Ketua Umum DPP AAI Prof. Dr. KPHA. Tjandra Sridjaja Pradjonggo, S.H., M.H., bersama para anggota DPP AAI serta penyelenggara acara, menggelar rapat final di kantor DPP AAI yang baru.

                    Rapat tersebut membahas persiapan pelantikan pengurus Dewan Pimpinan Pusat Asosiasi Advokat Indonesia masa bakti 2026–2031. Pelantikan dijadwalkan berlangsung pada Jumat, 4 Desember 2026, di ballroom Four Seasons Hotel, Jakarta.
                    TEXT,
                ]],
            ],
            [
                'slug' => 'aai-gandeng-ubaya-dan-untar',
                'title' => 'AAI Gandeng Ubaya dan Untar untuk Cetak Advokat Tangguh, Berintegritas, dan Bermartabat',
                'category' => 'Pendidikan',
                'image' => 'library',
                'alt' => 'Ilustrasi koleksi buku di perpustakaan hukum',
                'summary' => 'Penandatanganan nota kesepahaman Pendidikan Profesi Advokat dijadwalkan bersamaan dengan pelantikan 150 pengurus DPP AAI pada 4 Desember 2026.',
                'sections' => [
                    [
                        '',
                        <<<'TEXT'
                        Surabaya (beritajatim.com) – Asosiasi Advokat Indonesia (AAI) sepakat menandatangani nota kesepahaman (MoU) Pendidikan Profesi Advokat (PPA) pada 4 Desember 2026 di Four Seasons Hotel, Jalan Gatot Subroto, Jakarta Selatan. Penandatanganan itu dijadwalkan bersamaan dengan pelantikan 150 pengurus DPP AAI di Jakarta.

                        Ketua Umum AAI, Prof. Dr. KPHA. Tjandra Sridjaja Pradjonggo, S.H., M.H., menegaskan AAI sudah sepakat bekerja sama dengan Universitas Surabaya (Ubaya) untuk melaksanakan pendidikan profesi tersebut.

                        “Pendidikan profesi ini akan dilakukan berbeda dengan organisasi lain. Mencetak advokat yang lebih tangguh berintegritas dan bermartabat,” kata Tjandra.

                        Menurut Tjandra, perbedaannya mencakup kurikulum pembinaan, praktik, dan biaya pendidikan. AAI menawarkan biaya pendidikan profesi yang lebih terjangkau bagi mereka yang sedang berjuang.

                        “Biaya pendidikan juga sengaja dibuat lebih ringan daripada organisasi Advokat yang lain,” ujarnya.

                        Selain bekerja sama dengan Ubaya, AAI juga menjalin kerja sama dengan Yayasan Universitas Tarumanagara untuk mendukung pendidikan dan pengembangan profesi advokat yang militan dan berintegritas.

                        Tjandra menegaskan, langkah itu sejalan dengan semangat perbaikan penegakan hukum yang digaungkan Presiden RI ke-8, Prabowo Subianto.

                        “Kesemuanya sesuai dengan Semangat Perbaikan Penegakan Hukum yang sedang digaungkan oleh Bapak Prabowo Subianto / Presiden RI ke 8,” kata Tjandra.

                        Ia mengingatkan bahwa sesuai undang-undang, advokat merupakan bagian dari aparat penegak hukum yang bebas dan mandiri.
                        TEXT,
                    ],
                    [
                        'Pulihkan Martabat Profesi',
                        <<<'TEXT'
                        Tjandra mengingatkan makna officium nobile, yaitu profesi yang mulia. Pengayoman mencakup para advokat yang sudah mapan dan terutama rekan-rekan yang sedang menghadapi masalah.

                        Ia menyoroti perlunya peningkatan kualitas sumber daya manusia advokat. Menurutnya, advokat yang belum memahami prosedur di ruang sidang dapat mencederai nama baik profesi.

                        “Kita tidak bisa sekadar menyesali keadaan; kita harus berjuang bersama-sama untuk merubah,” katanya.

                        Rektor Ubaya, Dr. Benny Lianto, mengatakan kerja sama antara Ubaya dan AAI menggunakan pendekatan yang berbeda agar peserta didik menjadi advokat yang andal dan berintegritas.

                        Ia menyebut pembentukan integritas dan karakter peserta didik sebagai perhatian utama Ubaya dan dasar kerja sama dengan AAI.

                        Ubaya juga akan terlibat dalam penentuan kelulusan. Kedua pihak akan menindaklanjuti kerja sama ini dengan merumuskan kurikulum bersama.

                        Benny menegaskan bahwa peserta yang dinilai belum kompeten tidak akan diluluskan.

                        “Kalau memang tidak mampu tidak akan kita pernah luluskan. Karena juga membawa nama Ubaya juga AAI sendiri,” tegasnya. [uci]
                        TEXT,
                    ],
                ],
            ],
            [
                'slug' => 'dirgahayu-babinkum-dan-ham-tni-ke-51',
                'title' => 'Dirgahayu Babinkum dan HAM TNI ke-51',
                'category' => 'Berita',
                'image' => 'babinkum-ham-tni-51',
                'alt' => 'Poster ucapan AAI untuk HUT ke-51 Babinkum dan HAM TNI, 3 Desember 1975–3 Desember 2026.',
                'summary' => '3 Desember 1975–3 Desember 2026',
                'sections' => [[
                    '',
                    'Ketua Umum DPP AAI Prof. Dr. KPHA. Tjandra Sridjaja Pradjonggo, S.H., M.H., mengucapkan selamat ulang tahun ke-51 kepada Babinkum dan HAM TNI. Semoga semangat pengabdian Babinkum dan HAM TNI terus mendukung penegakan hukum yang profesional, berkeadilan, dan bermartabat.',
                ]],
            ],
        ];
    }
};
