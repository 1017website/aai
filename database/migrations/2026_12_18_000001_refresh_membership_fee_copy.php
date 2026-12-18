<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $page = DB::table('site_contents')->where('key', 'page:bantuan');
            $entry = $page->lockForUpdate()->first();
            if (! $entry) {
                return;
            }

            $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
            if (($data['isi_halaman_5'] ?? null) === 'Sekretariat meninjau permohonan terlebih dahulu. Setelah disetujui, anggota melengkapi profil dan berkas pendukung. Pendaftaran hingga penerbitan kartu awal tidak dipungut biaya.') {
                unset($data['isi_halaman_5']);
                $page->update(['data' => json_encode((object) $data, JSON_THROW_ON_ERROR)]);
            }
        });
    }
};
