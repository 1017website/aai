<?php

namespace App\Services;

use App\Models\SiteContentEntry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SiteContent
{
    public const IMAGES = [
        'hero.webp' => 'Patung Themis',
        'court.webp' => 'Arsitektur pengadilan',
        'library.webp' => 'Perpustakaan',
        'desk.webp' => 'Dokumen',
        'aai-logo.svg' => 'Logo AAI',
    ];

    public const PROGRAM_FIELDS = [
        'ppa_title' => ['Nama angkatan', 255],
        'ppa_year' => ['Tahun', 20],
        'ppa_city' => ['Kota', 100],
        'ppa_university' => ['Perguruan tinggi', 255],
        'ppa_time' => ['Jadwal', 100],
        'ppa_description' => ['Deskripsi', 4000],
    ];

    private ?array $pages = null;

    private array $loaded = [];

    public function pages(): array
    {
        return $this->pages ??= json_decode(file_get_contents(resource_path('data/aai-pages.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function definition(string $slug): ?array
    {
        if ($slug !== 'tampilan-umum') {
            return $this->pages()[$slug] ?? null;
        }

        $shared = config('aai_shared');
        $fields = [];
        foreach ($shared['groups'] as $group => $items) {
            foreach ($items as $key => $item) {
                $fields[$key] = ['label' => $item[0], 'default' => $item[1], 'type' => $item[2] ?? 'text', 'group' => $group];
            }
        }

        return ['label' => $shared['label'], 'fields' => $fields];
    }

    public function page(string $slug): array
    {
        $fields = $this->definition($slug)['fields'] ?? [];
        $defaults = array_map(fn ($field) => $field['default'], $fields);

        return array_replace($defaults, array_intersect_key($this->data('page:'.$slug), $defaults));
    }

    public function menu(): array
    {
        $stored = $this->data('navigation');
        $menu = [];
        foreach (config('aai_site.navigation') as $route => $name) {
            $menu[$route] = $stored[$route] ?? ['label' => $name, 'position' => count($menu) + 1, 'visible' => true];
        }
        uasort($menu, fn ($left, $right) => $left['position'] <=> $right['position']);

        return $menu;
    }

    public function navigation(): array
    {
        return array_map(fn ($item) => $item['label'], array_filter($this->menu(), fn ($item) => $item['visible']));
    }

    public function paymentInstructions(): string
    {
        return $this->data('membership:payments')['instructions'] ?? (string) config('aai.payment_instructions');
    }

    public function programs(LegacyAai $legacy): Collection
    {
        $overrides = SiteContentEntry::query()->where('key', 'like', 'ppa:%')->get()->keyBy('key');

        return $legacy->programs()->map(fn ($record) => (object) array_replace((array) $record, $overrides->get('ppa:'.$record->ppa_id)?->data ?? []))
            ->sortByDesc('ppa_year')->values();
    }

    public function store(string $key, array $data): void
    {
        SiteContentEntry::updateOrCreate(['key' => $key], ['data' => $data]);
        $this->loaded[$key] = $data;
    }

    public function storeProgram(int $id, array $data): void
    {
        $this->store('ppa:'.$id, $data);
    }

    public function saveImage(UploadedFile $image): string
    {
        $path = Storage::disk('local')->putFile('cms-images', $image);
        abort_unless($path, 503, 'Gambar tidak dapat disimpan.');

        return basename($path);
    }

    public function image(string $file): string
    {
        return isset(self::IMAGES[$file])
            ? asset('aai/assets/'.$file)
            : route('site.image', ['filename' => $file]);
    }

    private function data(string $key): array
    {
        return $this->loaded[$key] ??= SiteContentEntry::find($key)?->data ?? [];
    }
}
