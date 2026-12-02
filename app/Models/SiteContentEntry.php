<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContentEntry extends Model
{
    protected $table = 'site_contents';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'data'];

    protected $casts = ['data' => 'array'];
}
