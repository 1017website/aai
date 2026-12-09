<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberListRequest extends FormRequest
{
    public const SORT_OPTIONS = [
        'name_asc' => 'Nama A–Z',
        'name_desc' => 'Nama Z–A',
        'nia_asc' => 'NIA naik',
        'nia_desc' => 'NIA turun',
        'city_asc' => 'Kota A–Z',
        'city_desc' => 'Kota Z–A',
        'expiry_asc' => 'Berlaku sampai paling awal',
        'expiry_desc' => 'Berlaku sampai paling akhir',
    ];

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORT_OPTIONS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
