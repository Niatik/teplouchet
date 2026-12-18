<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Ссылка сброса пароля ведёт на прежний адрес /password/reset/{token}.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url('/password/reset/'.$token).'?email='.urlencode($notifiable->getEmailForPasswordReset());

            return (new MailMessage)
                ->subject('Сброс пароля')
                ->line('Вы получили это письмо, потому что был запрошен сброс пароля для вашей учётной записи.')
                ->action('Сбросить пароль', $url)
                ->line('Если вы не запрашивали сброс пароля, ничего делать не нужно.');
        });
    }
}
