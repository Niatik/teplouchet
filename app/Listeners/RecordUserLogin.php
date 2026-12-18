<?php

namespace App\Listeners;

use App\Models\User;
use App\Models\UserLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

class RecordUserLogin
{
    public function __construct(private Request $request) {}

    /** Запись входа в user_logs и обновление последнего входа в профиле. */
    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $ip = $this->request->ip() ?? '';

        UserLog::create(['user_id' => $user->id, 'ip' => $ip, 'date_login' => now()]);

        $user->profile?->update(['last_login' => now(), 'last_ip' => $ip]);
    }
}
