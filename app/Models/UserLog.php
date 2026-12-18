<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLog extends Model
{
    use Prunable;

    protected $guarded = [];

    /** Записи входа старше 30 дней удаляются (раньше это делал clear_user_logs.php). */
    public function prunable()
    {
        return static::where('date_login', '<', now()->subDays(30));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
