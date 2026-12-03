<?php

namespace App\Http\Controllers;

use App\Services\LegacyAai;
use App\Services\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class SiteCmsController extends Controller
{
    public function index(SiteContent $content)
    {
        return view('portal.cms.index', ['pages' => $content->pages()]);
    }

    public function edit(SiteContent $content, LegacyAai $legacy, string $page)
    {
        $definition = $content->definition($page);
        abort_unless($definition, 404);

        return view('portal.cms.page', [
            'page' => $page,
            'definition' => $definition,
            'values' => $content->page($page),
            'programs' => $page === 'pendidikan' ? $content->programs($legacy) : collect(),
        ]);
    }

    public function update(Request $request, SiteContent $content, string $page)
    {
        $definition = $content->definition($page);
        abort_unless($definition, 404);
        $fields = $definition['fields'];
        $current = $content->page($page);
        $rules = ['copy' => ['required', 'array:'.implode(',', array_keys($fields))]];
        $labels = [];
        $imageFields = [];
        foreach ($fields as $key => $field) {
            $labels['copy.'.$key] = $field['label'];
            $rules['copy.'.$key] = match ($field['type']) {
                'image' => ['required', Rule::in(['keep', ...array_keys(SiteContent::IMAGES)])],
                'url' => ['required', 'url:http,https', 'max:2048'],
                'link' => ['required', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail) {
                    if (! is_string($value)) {
                        return;
                    }

                    $local = str_starts_with($value, '/') && ! str_starts_with($value, '//')
                        && ! str_contains($value, chr(92)) && ! preg_match('/[[:space:][:cntrl:]]/u', $value);
                    if (! $local && Validator::make(['tautan' => $value], ['tautan' => 'url:http,https'])->fails()) {
                        $fail('Gunakan tautan HTTP/HTTPS atau path halaman situs yang diawali garis miring.');
                    }
                }],
                'email' => ['required', 'email', 'max:254'],
                'phone' => ['required', 'regex:/^\+?[0-9]{6,18}$/'],
                'textarea' => ['required', 'string', 'max:6000'],
                default => ['required', 'string', 'max:300'],
            };
            if ($field['type'] === 'image') {
                $imageFields[] = $key;
                $rules['uploads.'.$key] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
                $labels['uploads.'.$key] = 'Unggahan gambar';
            }
        }
        if ($imageFields) {
            $rules['uploads'] = ['sometimes', 'array:'.implode(',', $imageFields)];
        }
        $data = $request->validate($rules, [], $labels)['copy'];
        $uploaded = [];
        try {
            foreach ($imageFields as $key) {
                $data[$key] = $data[$key] === 'keep' ? $current[$key] : $data[$key];
                if ($request->hasFile('uploads.'.$key)) {
                    $uploaded[] = $data[$key] = $content->saveImage($request->file('uploads.'.$key));
                }
            }
            $content->store('page:'.$page, $data);
        } catch (Throwable $error) {
            Storage::disk('local')->delete(array_map(fn ($file) => 'cms-images/'.$file, $uploaded));
            throw $error;
        }

        return to_route('staff.cms.pages.edit', $page)->with('status', 'Perubahan sudah tampil di situs.');
    }

    public function navigation(SiteContent $content)
    {
        return view('portal.cms.navigation', ['menu' => $content->menu()]);
    }

    public function paymentSettings(SiteContent $content)
    {
        return view('portal.cms.payments', ['instructions' => $content->paymentInstructions()]);
    }

    public function savePaymentSettings(Request $request, SiteContent $content)
    {
        $data = $request->validate(['instructions' => ['present', 'nullable', 'string', 'max:6000']], [], [
            'instructions' => 'instruksi pembayaran',
        ]);
        $content->store('membership:payments', ['instructions' => $data['instructions'] ?? '']);

        return to_route('staff.cms.payments')->with('status', 'Instruksi pembayaran disimpan.');
    }

    public function saveNavigation(Request $request, SiteContent $content)
    {
        $routes = array_keys(config('aai_site.navigation'));
        $rules = ['items' => ['required', 'array:'.implode(',', $routes)]];
        $labels = [];
        foreach ($routes as $route) {
            $labels['items.'.$route.'.label'] = 'Nama menu '.config('aai_site.navigation.'.$route);
            $rules['items.'.$route] = ['required', 'array:label,position,visible'];
            $rules['items.'.$route.'.label'] = ['required', 'string', 'max:40'];
            $rules['items.'.$route.'.position'] = ['required', 'integer', 'min:1', 'max:'.count($routes), 'distinct'];
            $rules['items.'.$route.'.visible'] = ['required', 'boolean'];
        }
        $content->store('navigation', $request->validate($rules, ['items.*.position.distinct' => 'Setiap menu harus memiliki nomor urut yang berbeda.'], $labels)['items']);

        return to_route('staff.cms.navigation')->with('status', 'Navigasi situs sudah diperbarui.');
    }

    public function program(SiteContent $content, LegacyAai $legacy, int $id)
    {
        $program = $content->programs($legacy)->firstWhere('ppa_id', $id);
        abort_unless($program, 404);

        return view('portal.cms.program', ['program' => $program]);
    }

    public function updateProgram(Request $request, SiteContent $content, LegacyAai $legacy, int $id)
    {
        abort_unless($legacy->programs()->contains('ppa_id', $id), 404);
        $rules = $labels = [];
        foreach (SiteContent::PROGRAM_FIELDS as $field => [$label, $limit]) {
            $labels[$field] = $label;
            $rules[$field] = ['required', 'string', 'max:'.$limit];
        }
        $content->storeProgram($id, $request->validate($rules, [], $labels));

        return to_route('staff.cms.pages.edit', 'pendidikan')->with('status', 'Informasi angkatan sudah diperbarui.');
    }
}
