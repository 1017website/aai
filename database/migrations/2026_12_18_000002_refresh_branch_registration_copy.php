<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldDefaults = [
            'page:keanggotaan' => [
                'isi_halaman_2' => 'Sebutkan nama DPC saat mendaftar. Anggota lama dapat mencantumkan NIA yang telah dimiliki. Untuk calon anggota baru, siapkan dua nama DPC.',
            ],
            'page:bantuan' => [
                'isi_halaman_3' => 'Anggota lama menyertakan NIA yang sudah dimiliki. Calon anggota baru menyiapkan dua nama DPC.',
            ],
        ];

        DB::transaction(function () use ($oldDefaults) {
            foreach (DB::table('site_contents')->whereIn('key', array_keys($oldDefaults))->lockForUpdate()->get() as $entry) {
                $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
                $obsolete = array_intersect_assoc(array_intersect_key($data, $oldDefaults[$entry->key]), $oldDefaults[$entry->key]);
                if ($obsolete !== []) {
                    DB::table('site_contents')->where('key', $entry->key)
                        ->update(['data' => json_encode((object) array_diff_key($data, $obsolete), JSON_THROW_ON_ERROR)]);
                }
            }
        });
    }
};
