<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\LegacyAai;
use App\Services\PrivateDocument;
use App\Services\SiteContent;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MemberController extends Controller
{
    public function dashboard(Request $request)
    {
        return to_route($request->user()->staff ? 'sekretariat' : 'anggota');
    }

    public function show(Request $request, LegacyAai $legacy, SiteContent $content)
    {
        $member = $request->user()->membership()->firstOrFail();

        return view('portal.member', [
            'member' => $member,
            'cities' => $member->editable() ? $legacy->cityNames() : collect(),
            'payments' => $member->payments()->latest('id')->get(),
            'paymentInstructions' => $content->paymentInstructions(),
            'hasProfilePhoto' => $legacy->hasProfilePhoto($member),
        ]);
    }

    public function profile(Request $request, LegacyAai $legacy)
    {
        $member = $request->user()->membership()->firstOrFail();
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'oath_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'oath_location' => ['required', 'string', 'max:150'],
            'office' => ['required', 'string', 'max:200'],
            'dpc_one' => ['required', 'string', 'max:150'],
            'dpc_two' => ['bail', 'required', 'string', 'max:150', function ($attribute, $value, $fail) use ($request) {
                $firstDpc = $request->input('dpc_one');
                if (is_string($firstDpc) && mb_strtolower($value) === mb_strtolower($firstDpc)) {
                    $fail('Nama DPC 2 harus berbeda dari nama DPC 1.');
                }
            }],
            'photo' => [$legacy->hasProfilePhoto($member) ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'identity' => [blank($member->identity) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
            'diploma' => [blank($member->diploma) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
            'latest_diploma' => [blank($member->latest_diploma) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
            'bas_document' => [blank($member->bas_document) ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:8192'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'bas_document.mimes' => 'BAS (Berita Acara Sumpah) harus berupa berkas PDF.',
            'bas_document.max' => 'Ukuran BAS (Berita Acara Sumpah) maksimal 8 MB.',
        ], [
            'city' => 'kota atau kabupaten cabang',
            'oath_on' => 'tanggal sumpah advokat',
            'oath_location' => 'tempat pengambilan sumpah',
            'office' => 'nama kantor',
            'dpc_one' => 'nama DPC 1',
            'dpc_two' => 'nama DPC 2',
            'photo' => 'foto profil',
            'identity' => 'KTP',
            'diploma' => 'ijazah Sarjana Hukum',
            'latest_diploma' => 'ijazah pendidikan terakhir',
            'bas_document' => 'BAS (Berita Acara Sumpah) terbaru',
        ]);
        if (! $legacy->cityNames()->containsStrict($data['city'])) {
            throw ValidationException::withMessages(['city' => 'Pilih kota atau kabupaten dari daftar.']);
        }

        $fileFields = ['photo', 'identity', 'diploma', 'latest_diploma', 'bas_document'];
        $data = Arr::except($data, $fileFields);
        $this->withUploads($request, $fileFields, function (Membership $member, array $uploads) use ($data) {
            abort_unless($member->editable(), 409, 'Profil sedang ditinjau.');
            $previous = $member->only(array_keys($uploads));
            $member->update(array_replace($data, $uploads));

            return array_filter($previous);
        });

        return $this->memberFormSaved($request, 'Profil telah disimpan.');
    }

    public function proof(Request $request)
    {
        $request->validate(['proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192']]);

        $this->withUploads($request, ['proof'], function (Membership $member, array $uploads) {
            $latest = $member->payments()->latest('id')->first();
            if ($member->stage !== 'verified' || $latest?->status === 'pending') {
                throw ValidationException::withMessages(['proof' => 'Bukti belum dapat ditambahkan pada tahap ini.']);
            }

            $member->payments()->create(['proof' => $uploads['proof']]);

            return [];
        });

        return $this->memberFormSaved($request, 'Bukti pembayaran dikirim ke sekretariat.');
    }

    public function submit(Request $request, LegacyAai $legacy)
    {
        DB::transaction(function () use ($request, $legacy) {
            $member = $request->user()->membership()->lockForUpdate()->firstOrFail();
            abort_unless($member->editable(), 409, 'Pengajuan sudah diproses.');

            if (blank($member->bas_document)) {
                throw ValidationException::withMessages(['bas_document' => 'Unggah BAS (Berita Acara Sumpah) terbaru sebelum mengajukan verifikasi.']);
            }
            if (blank($member->latest_diploma)) {
                throw ValidationException::withMessages(['latest_diploma' => 'Unggah ijazah pendidikan terakhir sebelum mengajukan verifikasi.']);
            }

            if (! $member->complete($legacy->hasProfilePhoto($member))) {
                throw ValidationException::withMessages(['profile' => 'Lengkapi semua kolom profil sebelum mengajukan verifikasi.']);
            }

            $member->update(['stage' => 'review', 'note' => null]);
        });

        return $this->memberFormSaved($request, 'Pengajuan verifikasi dikirim.');
    }

    public function visibility(Request $request)
    {
        $member = $request->user()->membership()->firstOrFail();
        abort_unless($member->stage === 'verified', 403);
        $member->update(['directory_visible' => $request->boolean('directory_visible')]);

        return $this->memberFormSaved($request, 'Pengaturan direktori dan verifikasi telah disimpan.');
    }

    private function memberFormSaved(Request $request, string $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $request->session()->flash('status', $status);

            return response()->json(['redirect' => route('anggota', absolute: false)]);
        }

        return back()->with('status', $status);
    }

    public function file(Request $request, LegacyAai $legacy, PrivateDocument $preview, Membership $member, string $kind)
    {
        abort_unless($request->user()->staff || $member->user_id === $request->user()->id, 404);
        $labels = [
            'identity' => 'KTP',
            'diploma' => 'Ijazah Sarjana Hukum',
            'latest_diploma' => 'Ijazah pendidikan terakhir',
            'oath_document' => 'Dokumen sumpah',
            'bas_document' => 'BAS (Berita Acara Sumpah)',
        ];
        abort_unless($kind === 'photo' || isset($labels[$kind]), 404);
        $backUrl = $request->user()->staff ? route('staff.show', $member) : route('anggota');

        if ($kind === 'photo') {
            $path = $member->photo ? Storage::disk('local')->path($member->photo) : ($member->legacy_id ? $legacy->photo($member->legacy_id) : null);
            abort_unless($path && is_file($path) && in_array(mime_content_type($path), ['image/jpeg', 'image/png', 'image/webp'], true), 404);

            if ($request->boolean('pratinjau') || $request->boolean('unduh')) {
                return $preview->open($request, $path, 'Foto profil', 'foto-profil.'.pathinfo($path, PATHINFO_EXTENSION), $backUrl);
            }

            return response()->file($path);
        }

        $path = $member->getAttribute($kind);
        abort_unless($path, 404);

        return $preview->open($request, Storage::disk('local')->path($path), $labels[$kind],
            $kind.'.'.pathinfo($path, PATHINFO_EXTENSION), $backUrl);
    }

    public function directory(Request $request, LegacyAai $legacy)
    {
        $this->authorizeDirectory($request);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        $query = $data['q'] ?? '';
        $results = collect();

        if (mb_strlen($query) >= 3) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
            $cityLabels = $legacy->cityLabels();
            $cityKeys = $legacy->matchingCityKeys($cityLabels, $query);
            $members = $this->directoryPortal()
                ->where(fn ($builder) => $builder->whereRaw("city LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereIn(DB::raw('UPPER(TRIM(city))'), $cityKeys)
                    ->orWhereHas('user', fn ($users) => $users->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])))
                ->limit(25)->get();
            $results = $members->map(fn (Membership $member) => [
                'name' => $member->user->name,
                'city' => $legacy->cityLabel($cityLabels, $member->city),
                'url' => route('direktori.show', ['source' => 'portal', 'id' => $member->id, 'q' => $query]),
            ]);

            $records = $this->directoryArchive($legacy)
                ->where(fn ($builder) => $builder->whereRaw("display_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("full_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("user_card_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("user_address_office_city LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereIn(DB::raw('UPPER(TRIM(user_address_office_city))'), $cityKeys))
                ->limit(25)->get(['ID', 'user_card_name', 'full_name', 'display_name', 'user_address_office_city']);
            $results = $results->concat($records->map(fn ($record) => [
                'name' => $legacy->name($record),
                'city' => $legacy->cityLabel($cityLabels, $record->user_address_office_city),
                'url' => route('direktori.show', ['source' => 'arsip', 'id' => $record->ID, 'q' => $query]),
            ]))
                ->sortBy('name')->take(25);
        }

        return view('portal.directory', compact('query', 'results'));
    }

    public function directoryDetail(Request $request, LegacyAai $legacy, string $source, int $id)
    {
        $this->authorizeDirectory($request);
        $query = $request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? null;
        $staff = $request->user()->staff;

        if ($source === 'portal') {
            $member = $this->directoryPortal()->findOrFail($id);
            $name = $member->user->name;
            $city = $member->city;
            $staffUrl = $staff ? route('staff.show', ['member' => $member, 'dari' => 'anggota']) : null;
        } else {
            $record = $this->directoryArchive($legacy)->where('ID', $id)
                ->first(['ID', 'user_card_name', 'full_name', 'display_name', 'user_address_office_city']);
            abort_unless($record, 404);
            $name = $legacy->name($record);
            $city = $record->user_address_office_city;
            $staffUrl = $staff ? route('staff.members.legacy.show', $id) : null;
        }

        $city = $legacy->cityLabel($legacy->cityLabels(), $city);

        return view('portal.directory-detail', compact('name', 'city', 'query', 'staffUrl'));
    }

    private function authorizeDirectory(Request $request): void
    {
        $user = $request->user();
        abort_unless($user->staff || $user->membership?->stage === 'verified', 403, 'Direktori tersedia setelah keanggotaan terverifikasi.');
    }

    private function directoryPortal()
    {
        return Membership::select(['id', 'user_id', 'city'])->with('user:id,name')
            ->where('stage', 'verified')->where('directory_visible', true);
    }

    private function directoryArchive(LegacyAai $legacy)
    {
        return $legacy->approved()->where('_um_verified', 'verified')
            ->where(fn ($builder) => $builder->whereNull('hide_in_members')->orWhereIn('hide_in_members', ['', 'a:0:{}']))
            ->whereNotIn('ID', Membership::whereNotNull('legacy_id')->select('legacy_id')->toBase());
    }

    private function withUploads(Request $request, array $fields, Closure $operation): void
    {
        $uploads = [];
        $disk = Storage::disk('local');
        try {
            foreach ($fields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $path = $disk->putFile('members/'.$request->user()->id, $file);
                    abort_unless($path, 503, 'Berkas gagal disimpan.');
                    $uploads[$field] = $path;
                }
            }

            $previous = DB::transaction(function () use ($request, $operation, $uploads) {
                $member = $request->user()->membership()->lockForUpdate()->firstOrFail();

                return $operation($member, $uploads);
            });
        } catch (Throwable $error) {
            $disk->delete(array_values($uploads));
            throw $error;
        }

        $disk->delete(array_values($previous));
    }
}
