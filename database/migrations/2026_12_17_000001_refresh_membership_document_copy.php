<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldDefaults = [
            'isi_halaman_4' => 'Identitas, riwayat hidup, dan foto profil formal.',
            'isi_halaman_5' => 'Ijazah Sarjana Hukum serta dokumen pengangkatan dan sumpah advokat.',
        ];

        DB::transaction(function () use ($oldDefaults) {
            $page = DB::table('site_contents')->where('key', 'page:keanggotaan');
            $entry = $page->lockForUpdate()->first();
            if (! $entry) {
                return;
            }

            $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
            $obsoleteDefaults = array_intersect_assoc(array_intersect_key($data, $oldDefaults), $oldDefaults);
            if ($obsoleteDefaults !== []) {
                $page->update(['data' => json_encode((object) array_diff_key($data, $obsoleteDefaults), JSON_THROW_ON_ERROR)]);
            }
        });
    }
};
