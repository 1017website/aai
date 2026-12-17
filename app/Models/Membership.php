<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Membership extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'starts_on' => 'date',
        'expires_on' => 'date',
        'oath_on' => 'date',
        'directory_visible' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function editable(): bool
    {
        return in_array($this->stage, ['profile', 'revise'], true);
    }

    public function hasIssuedCard(): bool
    {
        return $this->stage === 'verified' && (bool) $this->card_token;
    }

    public function cardValidityYears(): ?int
    {
        if (! $this->starts_on || ! $this->expires_on) {
            return null;
        }

        $years = $this->expires_on->year - $this->starts_on->year;

        return $years > 0 && $this->starts_on->copy()->addYearsNoOverflow($years)->isSameDay($this->expires_on)
            ? $years : null;
    }

    public function complete(bool $hasProfilePhoto): bool
    {
        // Profiles submitted before the latest diploma was required included a separate oath document.
        $hasAdditionalDocument = filled($this->latest_diploma)
            || ($this->stage === 'review' && filled($this->oath_document));
        $hasDpcNames = filled($this->dpc_one) && filled($this->dpc_two)
            && mb_strtolower($this->dpc_one) !== mb_strtolower($this->dpc_two);
        $hasPreviousReferences = $this->stage === 'review' && blank($this->dpc_one) && blank($this->dpc_two)
            && filled($this->reference_one) && filled($this->reference_two)
            && mb_strtolower($this->reference_one) !== mb_strtolower($this->reference_two);

        return $hasProfilePhoto && $this->oath_on && filled($this->city) && filled($this->oath_location)
            && filled($this->office) && filled($this->identity) && filled($this->diploma)
            && $hasAdditionalDocument && filled($this->bas_document)
            && ($hasDpcNames || $hasPreviousReferences);
    }
}
