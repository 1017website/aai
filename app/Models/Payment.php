<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['registration_payment' => 'boolean'];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }
}
