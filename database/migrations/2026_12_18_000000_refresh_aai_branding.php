<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $pages = DB::table('site_contents')
                ->where('key', 'like', 'page:%')
                ->orWhereIn('key', ['navigation', 'popup', 'membership:payments'])
                ->lockForUpdate()->get();

            foreach ($pages as $entry) {
                $data = json_decode($entry->data, true, flags: JSON_THROW_ON_ERROR);
                if (! is_array($data)) {
                    continue;
                }

                $cleaned = $this->cleanFields($data);
                if ($cleaned !== $data) {
                    if (str_starts_with($entry->key, 'page:')) {
                        $cleaned = array_filter($cleaned, fn ($value, $key) => $value !== '' || $data[$key] === '', ARRAY_FILTER_USE_BOTH);
                    }
                    DB::table('site_contents')->where('key', $entry->key)
                        ->update(['data' => json_encode((object) $cleaned, JSON_THROW_ON_ERROR)]);
                }
            }
        });

        DB::table('publications')->select('id', 'title', 'summary', 'body', 'alt', 'sections', 'gallery')
            ->chunkById(100, function ($articles) {
                foreach ($articles as $article) {
                    $updates = [];
                    foreach (['title', 'summary', 'body', 'alt', 'sections', 'gallery'] as $field) {
                        $value = $article->$field;
                        if ($value === null) {
                            continue;
                        }

                        if (in_array($field, ['sections', 'gallery'], true)) {
                            $structured = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
                            if (! is_array($structured)) {
                                continue;
                            }

                            $cleaned = $this->cleanFields($structured);
                            if ($cleaned !== $structured) {
                                $updates[$field] = json_encode($cleaned, JSON_THROW_ON_ERROR);
                            }
                        } elseif (($cleaned = $this->cleanText($value)) !== $value) {
                            $updates[$field] = $cleaned;
                        }
                    }

                    if ($updates !== []) {
                        DB::table('publications')->where('id', $article->id)->update($updates);
                    }
                }
            });
    }

    private function cleanFields(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = $this->cleanText($value);
            }
        });

        return $data;
    }

    private function cleanText(string $text): string
    {
        $cleaned = str_ireplace('mengingatkan makna officium nobile, yaitu profesi yang mulia',
            'mengingatkan bahwa advokat menjalankan profesi yang mulia', $text);
        $cleaned = preg_replace('/\h*\bof{1,2}icium[\p{Z}\s]+nobile\b/iu', '', $cleaned);

        return $cleaned === $text ? $text : preg_replace('/^[·–—]\h*/u', '', trim($cleaned));
    }
};
