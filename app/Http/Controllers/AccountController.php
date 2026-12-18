<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\User;
use App\Services\LegacyAai;
use App\Services\LegacyActivation;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        $data['email'] = mb_strtolower($data['email']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        $request->session()->regenerate();
        $request->session()->put('portal_session_version', Auth::user()->portal_session_version);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('portal');
    }

    public function registration(LegacyAai $legacy)
    {
        return view('portal.register', ['cities' => $legacy->cityNames()]);
    }

    public function register(Request $request, LegacyAai $legacy)
    {
        $request->merge(['email' => mb_strtolower((string) $request->string('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'oath_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'oath_location' => ['required', 'string', 'max:150'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
            'password_confirmation' => ['required', 'string'],
        ], ['required' => 'Kolom :attribute wajib diisi.'], [
            'name' => 'nama lengkap dan gelar',
            'city' => 'kota atau kabupaten cabang',
            'oath_on' => 'tanggal sumpah advokat',
            'oath_location' => 'tempat pengambilan sumpah',
            'password' => 'kata sandi',
            'password_confirmation' => 'ulangi kata sandi',
        ]);

        if (! $legacy->cityNames()->containsStrict($data['city'])) {
            throw ValidationException::withMessages(['city' => 'Pilih kota atau kabupaten dari daftar.']);
        }

        $user = $legacy->withEmailLock($data['email'], function () use ($data, $legacy) {
            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan oleh akun portal.']);
            }
            if ($legacy->activatable()->whereRaw('LOWER(TRIM(user_email)) = ?', [$data['email']])->exists()) {
                throw ValidationException::withMessages(['email' => 'Gunakan aktivasi akun lama atau hubungi sekretariat jika pendaftaran belum bisa dilanjutkan.']);
            }

            return DB::transaction(function () use ($data) {
                $user = User::create(collect($data)->only(['name', 'email', 'password'])->all());
                $user->membership()->create(collect($data)->only(['city', 'oath_on', 'oath_location'])->all());

                return $user;
            });
        });

        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return to_route('verification.notice');
    }

    public function confirmEmail(EmailVerificationRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless(hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash')), 403);
            $request->setUserResolver(fn () => $user);
            $request->fulfill();

            return $user;
        });
        Auth::setUser($user);

        return to_route('dashboard');
    }

    public function resend(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Tautan verifikasi telah dikirim.');
    }

    public function requestActivation(Request $request, LegacyAai $legacy, LegacyActivation $activation)
    {
        $data = $request->validate(['nia' => ['required', 'string', 'max:80', 'regex:/[0-9]/']]);
        $matches = $legacy->numberMatches(LegacyAai::normalize($data['nia']))
            ->limit(2)->get(['ID', 'user_email', 'account_status']);
        $record = $matches->count() === 1 ? $matches->first() : null;

        if ($record && $legacy->canActivate($record)) {
            try {
                $activation->send($record);
            } catch (ValidationException) {
                // Keep the public response the same for missing email, existing accounts, and retries.
            }
        }

        return back()->with('status', 'Jika NIA dan email tercatat, tautan aktivasi akan dikirim ke email anggota.');
    }

    public function activationForm()
    {
        return view('portal.activate', ['signedUrl' => request()->fullUrl()]);
    }

    public function activate(Request $request, LegacyAai $legacy, LegacyActivation $activation, int $legacyId, string $emailHash)
    {
        $data = $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(10)]]);

        DB::transaction(function () use ($legacy, $activation, $legacyId, $emailHash, $data) {
            $record = $legacy->lockMember($legacyId);
            abort_unless($record && $legacy->canActivate($record), 404);
            $email = $activation->email($record);
            abort_unless($email && hash_equals($activation->emailHash($email), $emailHash), 403);

            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()
                || Membership::withTrashed()->where('legacy_id', $legacyId)->exists()) {
                throw ValidationException::withMessages(['password' => 'Email sudah memiliki akun. Masuk atau gunakan pemulihan kata sandi. Jika akun belum terhubung ke NIA, hubungi sekretariat.']);
            }

            $number = $legacy->number($record);
            $issued = $number && $legacy->verified($record) && ! Membership::withTrashed()->where('nia', $number)->exists();
            $stage = $issued ? 'verified' : ($record->account_status === 'approved' ? 'profile' : 'screen');
            $city = $legacy->cityLabel($legacy->cityLabels(), $record->user_address_office_city, $record->user_address_home_city);
            $user = User::create(['name' => Str::limit($legacy->name($record), 200, ''), 'email' => $email, 'password' => $data['password']]);
            $user->markEmailAsVerified();
            $user->membership()->create([
                'legacy_id' => $record->ID,
                'stage' => $stage,
                'nia' => $issued ? $number : null,
                'card_token' => $issued ? (string) Str::uuid() : null,
                'expires_on' => $issued ? $legacy->expiry($record) : null,
                'directory_visible' => ! $legacy->hidden($record),
                'city' => $city === null ? null : Str::limit($city, 100, ''),
                'office' => Str::limit((string) $record->user_address_office_name, 200, ''),
            ]);
        });

        return to_route('portal')->with('status', 'Akun lama sudah aktif. Silakan masuk.');
    }

    public function sendReset(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink(['email' => mb_strtolower($data['email'])]);

        return back()->with('status', 'Jika email terdaftar, tautan pemulihan akan dikirim.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ]);
        $data['email'] = mb_strtolower($data['email']);
        $status = DB::transaction(function () use ($data) {
            // Serialize token use with staff replacing the account's email.
            User::where('email', $data['email'])->lockForUpdate()->first(['id']);

            return Password::reset($data, function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            });
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
        }

        return to_route('portal')->with('status', 'Kata sandi telah diperbarui.');
    }
}
