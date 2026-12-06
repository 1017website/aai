<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MembershipRenewal
{
    public static function earliestDate(?CarbonInterface $current): CarbonInterface
    {
        $today = today();

        return $current?->greaterThanOrEqualTo($today) ? $current->copy()->addDay() : $today;
    }

    public static function validateDate(?string $expiry, ?CarbonInterface $current, string $field): void
    {
        if (! $expiry || Carbon::parse($expiry)->isBefore(self::earliestDate($current))) {
            throw ValidationException::withMessages([$field => 'Masukkan tanggal berlaku baru setelah masa berlaku yang tercatat.']);
        }
    }
}
