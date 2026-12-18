<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Modem;
use App\Models\ImeiCode;
use App\Models\Node;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\MakesNodes;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use MakesNodes, RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_non_admin_cannot_open_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertRedirect('/');
        $this->actingAs(User::factory()->create())->get('/admin/nodes')->assertRedirect('/');
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->admin();
        $node = $this->makeNode(10);
        $employee = Employee::create(['name' => 'Иванов']);

        foreach (['/admin', '/admin/users', '/admin/users/create', "/admin/users/{$admin->id}", "/admin/users/{$admin->id}/log",
            '/admin/employees', '/admin/employees/create', "/admin/employees/{$employee->id}", "/admin/employees/{$employee->id}/edit",
            '/admin/nodes', "/admin/nodes/{$node->mark_hash}", "/admin/nodes/{$node->mark_hash}/edit", '/admin/modems'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_user_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Клиент', 'email' => 'c@example.com', 'password' => 'secret1', 'password_confirmation' => 'secret1',
            'contract_date' => '05.03.2026', 'is_admin' => '0',
        ])->assertRedirect();

        $user = User::where('email', 'c@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret1', $user->password));
        $this->assertSame('2026-03-05', $user->profile->contract_date);

        // Повторный email — ошибка валидации, а не 500
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Дубль', 'email' => 'c@example.com', 'password' => 'secret1', 'password_confirmation' => 'secret1', 'contract_date' => '05.03.2026',
        ])->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'c@example.com')->count());

        // Правка с заглушкой «password» не меняет пароль
        $hash = $user->password;
        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Клиент 2', 'email' => 'c@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'contract_date' => '06.03.2026', 'is_admin' => '1',
        ])->assertRedirect('/admin/users');
        $user->refresh();
        $this->assertSame($hash, $user->password);
        $this->assertSame('Клиент 2', $user->name);
        $this->assertTrue($user->is_admin);

        // Новый пароль
        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Клиент 2', 'email' => 'c@example.com', 'password' => 'brandnew', 'password_confirmation' => 'brandnew', 'contract_date' => '06.03.2026',
        ]);
        $this->assertTrue(Hash::check('brandnew', $user->fresh()->password));

        $this->actingAs($admin)->delete("/admin/users/{$user->id}")->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_employee_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/employees', ['name' => 'Петров'])->assertRedirect();
        $employee = Employee::firstOrFail();
        $this->actingAs($admin)->post('/admin/employees', ['name' => 'Петров'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->put("/admin/employees/{$employee->id}", ['name' => 'Петров П.'])->assertRedirect('/admin/employees');
        $this->assertSame('Петров П.', $employee->fresh()->name);

        $node = $this->makeNode();
        $this->actingAs($admin)->post("/admin/employees/{$employee->id}/nodes", ['mark_hash' => $node->mark_hash]);
        $this->assertSame($employee->id, $node->fresh()->employee_id);
        $this->actingAs($admin)->get("/admin/nodes/{$node->mark_hash}")->assertOk()->assertSee('Петров П.');
        $this->actingAs($admin)->delete("/admin/employees/{$employee->id}/nodes/{$node->mark_hash}");
        $this->assertNull($node->fresh()->employee_id);

        $this->actingAs($admin)->delete("/admin/employees/{$employee->id}")->assertRedirect('/admin/employees');
        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    public function test_attach_and_detach_nodes_both_directions(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();
        $a = $this->makeNode();
        $b = $this->makeNode();

        $this->actingAs($admin)->post("/admin/users/{$client->id}/nodes", ['mark_hash' => $a->mark_hash])->assertRedirect();
        $this->actingAs($admin)->post("/admin/nodes/{$b->mark_hash}/users", ['user_id' => $client->id])->assertRedirect();
        // повторная привязка не создаёт дубль
        $this->actingAs($admin)->post("/admin/users/{$client->id}/nodes", ['mark_hash' => $a->mark_hash]);
        $this->assertSame(2, $client->nodes()->count());

        $this->actingAs($admin)->delete("/admin/users/{$client->id}/nodes/{$a->mark_hash}");
        $this->actingAs($admin)->delete("/admin/nodes/{$b->mark_hash}/users/{$client->id}");
        $this->assertSame(0, $client->nodes()->count());

        $this->actingAs($admin)->post("/admin/users/{$client->id}/nodes", ['mark_hash' => 99999999])->assertSessionHasErrors('mark_hash');
    }

    public function test_node_update_and_destroy(): void
    {
        $admin = $this->admin();
        $node = $this->makeNode();

        $this->actingAs($admin)->put("/admin/nodes/{$node->mark_hash}", ['name' => 'Новое имя', 'address' => 'ул. Тестовая'])->assertRedirect('/admin/nodes');
        $this->assertSame('Новое имя', $node->fresh()->name);

        $this->actingAs($admin)->delete("/admin/nodes/{$node->mark_hash}")->assertRedirect('/admin/nodes');
        $this->assertNull(Node::find($node->mark_hash));
    }

    public function test_modems_list_shows_node_and_imei(): void
    {
        $node = $this->makeNode();
        $modem = Modem::create(['ip_hash' => 174337549, 'mark_hash' => $node->mark_hash, 'ip_address' => '10.100.111.13', 'port' => 1024]);
        ImeiCode::create(['imei' => 358678061996741, 'ip_hash' => $modem->ip_hash]);

        $this->assertSame($node->mark_hash, $modem->node->mark_hash);
        $this->actingAs($this->admin())->get('/admin/modems')->assertOk()
            ->assertSee('358678061996741')->assertSee($node->name)->assertDontSee('/admin/modems/');
    }

    public function test_ignore_fail_toggle(): void
    {
        $node = $this->makeNode(65);
        $this->makeReading($node, 'day_readings', 1700000000);

        $this->actingAs($this->admin())->post('/admin/reading/ignore', ['date' => 1700000000, 'mark' => $node->mark_hash, 'ignore' => 'true'])
            ->assertOk()->assertJson(['error' => false, 'affected' => 1]);
        $this->assertDatabaseHas('day_readings', ['mark_hash' => $node->mark_hash, 'ignore_fail' => 1]);
    }
}
