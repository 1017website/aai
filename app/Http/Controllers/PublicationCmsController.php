<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublicationCmsController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';
        $articles = Publication::query();
        if ($query !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
            $articles->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]);
        }

        return view('portal.cms.articles', ['articles' => $articles->latest('id')->paginate(20)->withQueryString(), 'query' => $query]);
    }

    public function create()
    {
        return view('portal.cms.article', ['article' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->articleData($request);
        $article = Publication::create($data + ['slug' => (Str::slug(Str::limit($data['title'], 105, '')) ?: 'publikasi').'-'.Str::lower(Str::random(10))]);

        return to_route('staff.cms.articles.edit', $article)->with('status', 'Artikel disimpan.');
    }

    public function edit(Publication $article)
    {
        return view('portal.cms.article', compact('article'));
    }

    public function update(Request $request, Publication $article)
    {
        $article->update($this->articleData($request));

        return to_route('staff.cms.articles.edit', $article)->with('status', 'Artikel diperbarui.');
    }

    public function confirmDelete(Publication $article)
    {
        return view('portal.cms.delete-article', compact('article'));
    }

    public function destroy(Publication $article)
    {
        $article->delete();

        return to_route('staff.cms.articles')->with('status', 'Artikel dihapus dari situs.');
    }

    private function articleData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:4', 'max:120'],
            'category' => ['required', Rule::in(Publication::CATEGORIES)],
            'image' => ['required', Rule::in(array_keys(Publication::IMAGES))],
            'alt' => ['nullable', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:240'],
            'is_published' => ['sometimes', 'boolean'],
            'body' => ['required_without:sections', 'nullable', 'string', 'max:12000'],
            'sections' => ['required_without:body', 'nullable', 'array', 'min:1', 'max:20'],
            'sections.*' => ['array:heading,body'],
            'sections.*.heading' => ['nullable', 'string', 'max:160'],
            'sections.*.body' => ['nullable', 'string', 'max:12000'],
        ]);

        if (! empty($data['sections'])) {
            $sections = [];
            foreach ($data['sections'] as $index => $part) {
                $heading = $part['heading'] ?? '';
                $body = $part['body'] ?? '';
                if ($body !== '') {
                    $sections[] = [$heading, $body];
                } elseif ($heading !== '') {
                    throw ValidationException::withMessages(['sections.'.$index.'.body' => 'Isi bagian yang memiliki subjudul.']);
                }
            }
            if ($sections === []) {
                throw ValidationException::withMessages(['sections' => 'Isi minimal satu bagian artikel.']);
            }
            $data['body'] = implode("\n\n", array_column($sections, 1));
            if (mb_strlen($data['body']) > 12000) {
                throw ValidationException::withMessages(['sections' => 'Panjang seluruh isi artikel maksimal 12.000 karakter.']);
            }
            $data['sections'] = $sections;
        } else {
            $data['sections'] = null;
        }
        $data['is_published'] ??= true;

        return $data;
    }
}
