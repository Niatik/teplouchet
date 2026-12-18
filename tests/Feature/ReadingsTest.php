<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MakesNodes;
use Tests\TestCase;

class ReadingsTest extends TestCase
{
    use MakesNodes, RefreshDatabase;

    private function client(Node ...$nodes): User
    {
        $user = User::factory()->create();
        $user->nodes()->attach(array_map(fn ($n) => $n->mark_hash, $nodes));

        return $user;
    }

    public static function devices(): array
    {
        return ['ТВ7' => [65], 'ВКТ-7' => [31], 'ТСРВ' => [10], 'ТСРВ-24М' => [33]];
    }

    public function test_index_lists_only_own_nodes_with_status_text(): void
    {
        $mine = $this->makeNode(65, ['name' => 'Мой узел']);
        $other = $this->makeNode(65, ['name' => 'Чужой узел']);

        $response = $this->actingAs($this->client($mine))->get('/')->assertOk();

        $response->assertSee('Мой узел')->assertDontSee('Чужой узел')->assertSee('Данные получены');
        $response->assertDontSee('>0<', false);
    }

    public function test_index_node_without_readings_and_without_employee(): void
    {
        $node = $this->makeNode(10, ['fail_last' => 5]);

        $this->actingAs($this->client($node))->get('/')->assertOk();
        $this->actingAs($this->client($node))->get("/nodes/{$node->mark_hash}")->assertOk();
        $this->assertSame(['fail' => 0, 'fail_message' => ''], calc_fail_node($node));
    }

    public function test_admin_index_with_nodes_without_readings(): void
    {
        $this->makeNode(31);
        $this->makeNode(78);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/nodes')->assertOk();
    }

    public function test_node_page_is_reachable_by_direct_link_for_any_user(): void
    {
        $node = $this->makeNode();

        $this->actingAs(User::factory()->create())->get("/nodes/{$node->mark_hash}")->assertOk();
    }

    /** @dataProvider devices */
    #[\PHPUnit\Framework\Attributes\DataProvider('devices')]
    public function test_daily_and_hourly_pages_render(int $device): void
    {
        $node = $this->makeNode($device);
        $this->makeDailyReadings($node);
        $this->makeHourlyReadings($node);
        $user = $this->client($node);

        $this->actingAs($user)->get("/nodes/{$node->mark_hash}/dailyreadings")->assertOk()->assertSee('°C')->assertSee('ВНР, ч');
        $this->actingAs($user)->get("/nodes/{$node->mark_hash}/hourlyreadings")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/admin/nodes/{$node->mark_hash}/dailyreadings")->assertOk();
    }

    public function test_readings_with_empty_and_missing_fields_do_not_crash(): void
    {
        foreach ([65, 31, 10, 33] as $device) {
            $node = $this->makeNode($device);
            $this->makeReading($node, 'day_readings', strtotime('today') - 4 * 86400);
            $this->makeReading($node, 'day_readings', strtotime('today') - 3 * 86400, ['t1' => '', 'M1' => '', 'm1' => '', 'Tнар' => '', 'ВНР_ТВ1' => '', 'M1_Тв1' => '', 'M2_Тв1' => '', 'Qо_Тв1' => '']);
            $this->makeReading($node, 'day_readings', strtotime('today') - 2 * 86400, ['t1' => '100,50', 'ВНР_ТВ1' => '24,00']);
            // показание без большинства полей
            \DB::table('day_readings')->insert(['date_reading' => strtotime('today') - 86400, 'mark_hash' => $node->mark_hash, 'data_reading' => '{"ДатаВремя":"2026-01-01 00:00:00"}', 'ignore_fail' => 0]);

            $user = $this->client($node);
            $this->actingAs($user)->get("/nodes/{$node->mark_hash}/dailyreadings")->assertOk();
            $this->actingAs($user)->get('/')->assertOk();
            $this->assertIsArray(calc_fail_node($node));
        }
    }

    public function test_fail_detected_for_comma_decimal_above_threshold(): void
    {
        $node = $this->makeNode(65);
        $this->makeReading($node, 'day_readings', strtotime('today') - 3 * 86400);
        $this->makeReading($node, 'day_readings', strtotime('today') - 2 * 86400, ['t1' => '100,50']);

        $fail = calc_fail_node($node);

        $this->assertTrue((bool) $fail['fail']);
        $this->assertSame('Параметр t1 > 90.', $fail['fail_message']);
    }

    public function test_ignore_fail_silences_fail(): void
    {
        $node = $this->makeNode(65);
        $this->makeReading($node, 'day_readings', strtotime('today') - 3 * 86400);
        $this->makeReading($node, 'day_readings', strtotime('today') - 2 * 86400, ['t1' => '100']);
        \DB::table('day_readings')->where('mark_hash', $node->mark_hash)->update(['ignore_fail' => 1]);

        $this->assertFalse((bool) calc_fail_node($node)['fail']);
    }

    public function test_range_redirect_and_validation(): void
    {
        $node = $this->makeNode(65);
        $user = $this->client($node);

        $response = $this->actingAs($user)->post("/nodes/{$node->mark_hash}/dailyreadings", ['date_from' => '01.11.2026', 'date_to' => '10.11.2026']);
        $response->assertRedirect("/nodes/{$node->mark_hash}/dailyreadings?from=".mktime(0, 0, 0, 11, 1, 2026).'&to='.mktime(0, 0, 0, 11, 10, 2026));

        $this->actingAs($user)->post("/nodes/{$node->mark_hash}/hourlyreadings", ['date_from' => '01.11.2026', 'date_to' => '10.11.2026'])
            ->assertRedirect("/nodes/{$node->mark_hash}/hourlyreadings?from=".mktime(0, 0, 0, 11, 1, 2026).'&to='.mktime(23, 59, 59, 11, 10, 2026));

        $this->actingAs($user)->post("/nodes/{$node->mark_hash}/dailyreadings", ['date_from' => 'вчера', 'date_to' => ''])->assertSessionHasErrors(['date_from', 'date_to']);
        $this->actingAs($user)->get("/nodes/{$node->mark_hash}/dailyreadings?from=abc")->assertSessionHasErrors('from');
    }

    /** @dataProvider devices */
    #[\PHPUnit\Framework\Attributes\DataProvider('devices')]
    public function test_pdf_report(int $device): void
    {
        $node = $this->makeNode($device);
        $this->makeDailyReadings($node, 8);
        $this->makeHourlyReadings($node, 6);
        $user = $this->client($node);
        $from = date('d.m.Y', strtotime('-10 days'));
        $to = date('d.m.Y');

        foreach (['daily', 'hourly'] as $type) {
            $response = $this->actingAs($user)->post("/nodes/{$node->mark_hash}/{$type}report", ['date_from' => $from, 'date_to' => $to]);
            $response->assertOk();
            $this->assertStringStartsWith('application/pdf', $response->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_pdf_report_rejects_bad_dates(): void
    {
        $node = $this->makeNode(65);

        $this->actingAs($this->client($node))->post("/nodes/{$node->mark_hash}/dailyreport", ['date_from' => '2026-11-01', 'date_to' => 'x'])
            ->assertSessionHasErrors(['date_from', 'date_to']);
    }
}
