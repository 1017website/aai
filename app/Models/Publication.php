<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publication extends Model
{
    use SoftDeletes;

    protected $fillable = ['slug', 'title', 'category', 'image', 'summary', 'body', 'alt', 'sections', 'is_published'];

    protected $casts = ['sections' => 'array', 'gallery' => 'array', 'is_published' => 'boolean'];

    public const CATEGORIES = ['Berita', 'Agenda', 'Panduan', 'Pendidikan', 'Organisasi'];

    public const IMAGE_DIRECTORY = 'publication-images';

    public const DEFAULT_IMAGE = 'desk';

    public const IMAGES = [
        'desk' => 'Dokumen',
        'library' => 'Perpustakaan',
        'court' => 'Arsitektur',
        'babinkum-ham-tni-51' => 'Poster HUT ke-51 Babinkum dan HAM TNI',
        'rapat-final-dpp-aai' => 'Rapat final DPP AAI',
        'agenda-rapat-dpp-aai-2026' => 'Poster Rapat DPP AAI 2026',
        'aai-fakultas-hukum-ubaya' => 'Foto bersama di Fakultas Hukum Ubaya',
    ];

    public function imageUrl(): string
    {
        return isset(self::IMAGES[$this->image])
            ? asset('aai/assets/'.$this->image.'.webp')
            : route('publication.image', ['article' => $this, 'filename' => $this->image]);
    }

    public function story(): array
    {
        return [
            ...$this->only('slug', 'title', 'category', 'image', 'summary'),
            'image_url' => $this->imageUrl(),
            'alt' => $this->alt ?? (isset(self::IMAGES[$this->image]) ? 'Ilustrasi publikasi' : ''),
            'sections' => $this->sections ?? [['', $this->body]],
            'gallery' => $this->gallery ?? [],
        ];
    }
}
