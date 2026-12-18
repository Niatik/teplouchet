<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Modem extends Model
{
    protected $primaryKey = 'ip_hash';

    public $incrementing = false;

    protected $guarded = [];

    /** Модем хранит mark_hash узла, поэтому связь «принадлежит», а не «имеет». */
    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'mark_hash', 'mark_hash');
    }

    public function imei(): HasOne
    {
        return $this->hasOne(ImeiCode::class, 'ip_hash');
    }
}
