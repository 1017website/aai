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

    public function complete(): bool
    {
        return $this->city && $this->oath_on && $this->oath_location
            && $this->identity && $this->diploma && $this->oath_document
            && ($this->legacy_id || ($this->reference_one && $this->reference_two
                && mb_strtolower($this->reference_one) !== mb_strtolower($this->reference_two)));
    }
}
