<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/auth/login');
        $this->get('/admin')->assertRedirect('/auth/login');
        $this->get('/profile')->assertRedirect('/auth/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/auth/login')->assertOk()->assertSee('Забыли Ваш Пароль?');
    }

    public function test_user_can_login_and_login_is_logged(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);
        $user->profile()->save(new Profile(['contract_date' => '2026-01-01']));

        $this->post('/auth/login', ['email' => 'a@example.com', 'password' => 'password'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('user_logs', ['user_id' => $user->id, 'ip' => '127.0.0.1']);
        $this->assertNotNull($user->profile->fresh()->last_login);
        $this->assertSame('127.0.0.1', $user->profile->fresh()->last_ip);
    }

    public function test_login_with_legacy_bcrypt_hash_works(): void
    {
        // Хеш из старой базы: $2y$10$..., создан Laravel 5.0
        $hash = '$2y$10$'.substr(password_hash('secret1', PASSWORD_BCRYPT, ['cost' => 10]), 7);
        User::factory()->create(['email' => 'old@example.com']);
        \DB::table('users')->where('email', 'old@example.com')->update(['password' => $hash]);

        $this->post('/auth/login', ['email' => 'old@example.com', 'password' => 'secret1'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->from('/auth/login')->post('/auth/login', ['email' => 'a@example.com', 'password' => 'nope'])
            ->assertRedirect('/auth/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logged_in_user_is_redirected_from_login_to_root(): void
    {
        $this->actingAs(User::factory()->create())->get('/auth/login')->assertRedirect('/');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->get('/auth/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_registration_stays_open(): void
    {
        $this->get('/auth/register')->assertOk();
        $this->post('/auth/register', ['name' => 'Новый', 'email' => 'n@example.com', 'password' => 'secret1', 'password_confirmation' => 'secret1'])
            ->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'n@example.com', 'is_admin' => 0]);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@example.com']);

        $this->get('/password/email')->assertOk();
        $this->post('/password/email', ['email' => 'a@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->assertDatabaseHas('password_resets', ['email' => 'a@example.com']);

        $this->get('/password/reset/'.$token)->assertOk()->assertSee($token);
        $this->post('/password/reset', ['token' => $token, 'email' => 'a@example.com', 'password' => 'newsecret', 'password_confirmation' => 'newsecret'])
            ->assertRedirect('/');

        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_reset_link_url_points_to_legacy_path(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@example.com']);
        $this->post('/password/email', ['email' => 'a@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $url = $n->toMail($user)->actionUrl;

            return str_contains($url, '/password/reset/'.$n->token) && str_contains($url, 'email=a%40example.com');
        });
    }
}
