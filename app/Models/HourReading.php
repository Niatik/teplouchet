<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Первичный ключ составной (date_reading, mark_hash): save() не используем, только запросы и upsert. */
class HourReading extends Model
{
    public $incrementing = false;

    protected $guarded = [];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'mark_hash');
    }
}
