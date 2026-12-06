<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldDefault = 'Kenali Asosiasi Advokat Indonesia Officium Nobile. Jelajahi organisasi, pendidikan profesi, dan layanan keanggotaan AAI.';
        $pages = ['organisasi', 'keanggotaan', 'pendidikan', 'klinik', 'publikasi', 'kontak', 'bantuan', 'privasi'];
        $keys = array_map(fn (string $page) => 'page:'.$page, $pages);

        DB::transaction(function () use ($keys, $oldDefault) {
            foreach (DB::table('site_contents')->whereIn('key', $keys)->lockForUpdate()->get() as $entry) {
                $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
                if (($data['meta_description'] ?? null) !== $oldDefault) {
                    continue;
                }

                unset($data['meta_description']);
                DB::table('site_contents')->where('key', $entry->key)
                    ->update(['data' => json_encode((object) $data, JSON_THROW_ON_ERROR)]);
            }
        });
    }
};
