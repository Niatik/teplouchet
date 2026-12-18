<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Node extends Model
{
    protected $primaryKey = 'mark_hash';

    public $incrementing = false;

    protected $guarded = [];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'node_user', 'mark_hash', 'user_id')->withTimestamps();
    }

    public function daily_readings(): HasMany
    {
        return $this->hasMany(DayReading::class, 'mark_hash');
    }

    public function hourly_readings(): HasMany
    {
        return $this->hasMany(HourReading::class, 'mark_hash');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function modem(): HasOne
    {
        return $this->hasOne(Modem::class, 'mark_hash');
    }
}
