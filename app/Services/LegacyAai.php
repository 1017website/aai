<?php

namespace App\Services;

use App\Models\Membership;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LegacyAai
{
    private const ACTIVATABLE_STATUSES = ['approved', 'awaiting_admin_review'];

    public function members(): Builder
    {
        return DB::table('aaion_all_fields')->whereNotExists(fn (Builder $query) => $query
            ->from('deleted_legacy_members')->whereColumn('legacy_id', 'aaion_all_fields.ID'));
    }

    public function lockMember(int $id): ?object
    {
        // Serialize changes to this archive row, including activation and deletion.
        $record = DB::table('aaion_all_fields')->where('ID', $id)->lockForUpdate()->first();
        $deleted = DB::table('deleted_legacy_members')->where('legacy_id', $id)->lockForUpdate()->first();

        return $deleted ? null : $record;
    }

    public function deleteMember(int $id): void
    {
        DB::table('deleted_legacy_members')->insert(['legacy_id' => $id, 'deleted_at' => now()]);
    }

    public function approved(): Builder
    {
        return $this->members()->where('account_status', 'approved');
    }

    public function activatable(): Builder
    {
        return $this->members()->whereIn('account_status', self::ACTIVATABLE_STATUSES);
    }

    public function canActivate(object $record): bool
    {
        return in_array($record->account_status, self::ACTIVATABLE_STATUSES, true);
    }

    public function withEmailLock(string $email, Closure $operation): mixed
    {
        // Registration and archive updates both claim email addresses.
        try {
            return Cache::lock('aai-member-email:'.hash('sha256', $email), 30)->block(3, $operation);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['email' => 'Email sedang diproses. Silakan coba lagi.']);
        }
    }

    public function numberMatches(string $number): Builder
    {
        $exact = strtoupper(bin2hex($number));

        return $this->members()->where(function (Builder $query) use ($exact) {
            $query->whereRaw('HEX(UPPER(TRIM(user_member_id))) = ?', [$exact])
                ->orWhereRaw('HEX(UPPER(TRIM(_user_member_id))) = ?', [$exact]);
        });
    }

    public function number(object $record): ?string
    {
        foreach ([$record->_user_member_id, $record->user_member_id] as $value) {
            $number = self::normalize((string) $value);
            if ($number && preg_match('/[0-9]/', $number) && mb_strlen($number) <= 80
                && ! $this->numberMatches($number)->where('ID', '<>', $record->ID)->exists()) {
                return $number;
            }
        }

        return null;
    }

    public static function normalize(string $value): string
    {
        return mb_strtoupper(trim($value));
    }

    public function name(object $record): string
    {
        foreach ([$record->user_card_name, $record->full_name, $record->display_name] as $value) {
            if (trim((string) $value) !== '') {
                return trim($value);
            }
        }

        return 'Anggota AAI';
    }

    public function expiry(object $record): ?Carbon
    {
        $value = trim((string) $record->user_expiry_date);

        return preg_match('/^\d{10,12}$/D', $value)
            ? Carbon::createFromTimestamp((int) $value, 'Asia/Jakarta')->startOfDay()
            : null;
    }

    public function verified(object $record): bool
    {
        return $record->account_status === 'approved' && $record->_um_verified === 'verified';
    }

    public function saveExpiry(int $id, string $expiry): void
    {
        $date = Carbon::createFromFormat('!Y-m-d', $expiry, 'Asia/Jakarta');
        $this->members()->where('ID', $id)->update(['user_expiry_date' => (string) $date->timestamp]);
    }

    public function hidden(object $record): bool
    {
        return ! in_array($record->hide_in_members, [null, '', 'a:0:{}'], true);
    }

    public function cityNames(): Collection
    {
        return DB::table('city_code')->distinct()->orderBy('city')->pluck('city')
            ->map(fn ($city) => $this->cityLabel([], $city))->filter()->unique()->values();
    }

    public function cityLabels(): array
    {
        $labels = [];
        foreach (DB::table('city_code')->get(['city', 'city_code']) as $city) {
            $name = $this->cityLabel([], $city->city);
            if ($name === null) {
                continue;
            }

            $labels[self::normalize($name)] = $name;
            $code = Str::squish((string) $city->city_code);
            if (preg_match('/\A([0-9]{2})[., -]?([0-9]{2})\z/', $code, $parts)) {
                foreach (['.', '', ',', ' ', '-'] as $separator) {
                    $labels[$parts[1].$separator.$parts[2]] = $name;
                }
            } elseif ($code !== '') {
                $labels[self::normalize($code)] = $name;
            }
        }

        return $labels;
    }

    public function matchingCityKeys(array $labels, string $query): array
    {
        return array_map('strval', array_keys(array_filter($labels, fn (string $label) => mb_stripos($label, $query) !== false)));
    }

    public function cityLabel(array $labels, ?string ...$values): ?string
    {
        foreach ($values as $value) {
            $value = Str::squish($value ?? '');
            $label = $labels[self::normalize($value)] ?? null;
            if ($value !== '' && $label !== null) {
                return $label;
            }
            if (! is_numeric($value) && preg_match('/\p{L}/u', $value)) {
                return $value;
            }
        }

        return null;
    }

    public function programs(): Collection
    {
        return DB::table('ppa')
            ->select('ppa_id', 'ppa_title', 'ppa_year', 'ppa_city', 'ppa_university', 'ppa_time', 'ppa_description')
            ->orderByDesc('ppa_year')->orderByDesc('ppa_id')->get();
    }

    public function hasProfilePhoto(Membership $member): bool
    {
        if (filled($member->photo)) {
            return true;
        }

        $path = $member->legacy_id ? $this->photo($member->legacy_id) : null;

        return $path && in_array(mime_content_type($path), ['image/jpeg', 'image/png', 'image/webp'], true);
    }

    public function photo(int $id, ?string $name = null, bool $thumbnail = false): ?string
    {
        $name ??= $this->members()->where('ID', $id)->value('profile_photo');
        if (! $name || ! preg_match('/\Aprofile_photo(?:-[A-Za-z0-9_.-]+)?\.(?:jpe?g|png|webp)\z/i', $name)) {
            return null;
        }

        $original = $this->archiveFile($id, $name);
        if (! $thumbnail || ! $original) {
            return $original;
        }

        $variant = pathinfo($name, PATHINFO_FILENAME).'-80x80.'.pathinfo($name, PATHINFO_EXTENSION);

        return $this->archiveFile($id, $variant) ?? $original;
    }

    public function archiveFile(int $id, ?string $name): ?string
    {
        $configured = config('aai.legacy_photos');
        $root = $configured ? realpath($configured) : false;
        if (! $root || ! $name || ! preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9_. -]*\.(?:jpe?g|png|webp|pdf)\z/i', $name)) {
            return null;
        }

        $directory = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$id;
        if (realpath($directory) !== $directory) {
            return null;
        }

        $path = realpath($directory.DIRECTORY_SEPARATOR.$name);

        return $path && dirname($path) === $directory && is_file($path) ? $path : null;
    }
}
