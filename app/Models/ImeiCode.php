<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImeiCode extends Model
{
    protected $primaryKey = 'imei';

    public $incrementing = false;

    protected $guarded = [];

    public function modem(): BelongsTo
    {
        return $this->belongsTo(Modem::class, 'ip_hash');
    }
}
