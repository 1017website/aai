<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publication extends Model
{
    use SoftDeletes;

    protected $fillable = ['slug', 'title', 'category', 'image', 'summary', 'body', 'alt', 'sections', 'is_published'];

    protected $casts = ['sections' => 'array', 'is_published' => 'boolean'];

    public const CATEGORIES = ['Berita', 'Agenda', 'Panduan', 'Pendidikan', 'Organisasi'];

    public function story(): array
    {
        return [
            ...$this->only('slug', 'title', 'category', 'image', 'summary'),
            'alt' => $this->alt ?? 'Ilustrasi publikasi',
            'sections' => $this->sections ?? [['', $this->body]],
        ];
    }
}
