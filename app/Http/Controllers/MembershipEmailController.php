<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberListRequest;
use App\Models\Membership;
use App\Models\User;
use App\Services\LegacyAai;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MembershipEmailController extends Controller
{
    public function update(MemberListRequest $request, LegacyAai $legacy, Membership $member)
    {
        $data = $request->validate([
            'current_email' => ['required', 'string', 'max:255'],
            'recovery_email' => ['required', 'email', 'max:255', 'confirmed'],
            'recovery_nia' => ['required', 'string', 'max:80'],
            'recovery_verified' => ['accepted'],
        ], [
            'recovery_verified.accepted' => 'Cocokkan identitas dan NIA anggota sebelum mengganti email.',
            'recovery_email.confirmed' => 'Ulangi alamat email baru yang sama.',
        ], [
            'current_email' => 'email portal saat ini',
            'recovery_email' => 'email portal baru',
            'recovery_nia' => 'NIA lengkap',
        ]);
        $email = mb_strtolower($data['recovery_email']);

        $legacy->withEmailLock($email, fn () => DB::transaction(function () use ($legacy, $member, $data, $email) {
            $member = Membership::lockForUpdate()->findOrFail($member->id);
            $user = $member->user()->lockForUpdate()->firstOrFail();
            $member->setRelation('user', $user);
            abort_unless($member->canChangePortalEmail(), 403);

            if (LegacyAai::normalize($data['recovery_nia']) !== LegacyAai::normalize($member->nia)) {
                throw ValidationException::withMessages(['recovery_nia' => 'NIA tidak cocok dengan data anggota.']);
            }
            if ($data['current_email'] !== $user->email) {
                throw ValidationException::withMessages(['current_email' => 'Email portal sudah berubah. Periksa alamat saat ini sebelum menyimpan kembali.']);
            }
            if ($email === mb_strtolower($user->email)) {
                throw ValidationException::withMessages(['recovery_email' => 'Masukkan alamat email yang berbeda dari email portal saat ini.']);
            }

            $usedByArchive = $legacy->members()->when($member->legacy_id, fn ($records, $id) => $records->where('ID', '<>', $id))
                ->whereRaw('LOWER(TRIM(user_email)) = ?', [$email])->exists();
            if ($email === User::DEVELOPER_EMAIL || $usedByArchive
                || User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['recovery_email' => 'Email sudah digunakan. Gunakan alamat lain milik anggota.']);
            }

            Password::deleteToken($user);
            $user->forceFill([
                'email' => $email,
                'email_verified_at' => null,
                'remember_token' => Str::random(60),
                'portal_session_version' => (string) Str::uuid(),
            ])->save();
            Password::deleteToken($user);
        }, 3));

        Log::info('Sekretariat mengganti email portal setelah memeriksa identitas dan NIA.', [
            'membership_id' => $member->id,
            'staff_id' => $request->user()->id,
        ]);

        return to_route('staff.show', ['member' => $member, 'dari' => $request->query('dari')] + $request->validated())
            ->with('status', 'Email portal telah diganti. Minta anggota masuk dengan email baru dan konfirmasikan email dari portal.');
    }
}
