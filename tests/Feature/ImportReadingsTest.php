<?php

namespace Tests\Feature;

use App\Models\UserLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportReadingsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->dir = sys_get_temp_dir().'/import-'.uniqid();
        mkdir($this->dir);
        config(['readings.import_path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*'));
        rmdir($this->dir);
        parent::tearDown();
    }

    private function write(string $name, string $content, bool $gzip = true): void
    {
        $gzip ? file_put_contents("{$this->dir}/$name.csv.gz", gzencode($content)) : file_put_contents("{$this->dir}/$name.csv", $content);
    }

    private function fixtures(string $daily = null): void
    {
        $json = '{"ДатаВремя":"2026-12-01 00:00:00","t1":"60"}';
        $this->write('devices', "65;ТВ7\n10;ТСРВ\n");
        // name;connection;mark_hash;mark;device;address;kod;check;tps;tpsd;r1;r1d;r2;r2d;date_message;message;code
        $this->write('nodes', "\"Узел \"\"А\"\"\";4;1001;1001;65;ул. Тестовая;0;16.12.2017;;;;;;;1797499275;Данные получены;0\n"
            ."Узел Б;4;1002;1002;10;;0;;;;;;;;-62135596800;E39 таймаут;16711680\n"
            ."Узел В;4;1003;1003;999;;0;;;;;;;;1797499275;Данные получены;0\n");
        $this->write('modems', "1001;1024_174337549\n1002;1024\n");
        $this->write('imei', "358678061996741;10.100.46.13:1024\n353437069881149;10.0.0.1:1024\n");
        $this->write('day_readings', $daily ?? "1797465600;1001;\"".str_replace('"', '""', $json)."\"\n1797379200;1001;\"".str_replace('"', '""', $json)."\"\n1797379200;777;\"{}\"\n");
        $this->write('hour_readings', "1797465600;1001;\"".str_replace('"', '""', $json)."\"\n");
    }

    public function test_imports_everything_in_dependency_order(): void
    {
        $this->fixtures();

        $this->artisan('readings:import')->assertSuccessful();

        $this->assertSame(2, DB::table('devices')->count());
        $this->assertSame(2, DB::table('nodes')->count());           // узел с неизвестным прибором пропущен
        $this->assertDatabaseHas('nodes', ['mark_hash' => 1001, 'name' => 'Узел "А"', 'device_id' => 65, 'date_reading' => 1797499275]);
        $this->assertDatabaseHas('nodes', ['mark_hash' => 1002, 'date_reading' => -2147483648]); // значение вне диапазона обрезано
        $this->assertSame(1, DB::table('modems')->count());          // у второго модема нет адреса
        $this->assertDatabaseHas('modems', ['ip_hash' => 174337549, 'mark_hash' => 1001, 'ip_address' => '10.100.46.13', 'port' => 1024]);
        $this->assertSame(1, DB::table('imei_codes')->count());      // IMEI без известного модема пропущен
        $this->assertSame(2, DB::table('day_readings')->count());    // показания неизвестного узла пропущены
        $this->assertSame(1, DB::table('hour_readings')->count());
        $this->assertStringContainsString('"t1":"60"', DB::table('day_readings')->first()->data_reading);
    }

    public function test_reimport_has_no_duplicates_and_keeps_ignore_fail(): void
    {
        $this->fixtures();
        $this->artisan('readings:import')->assertSuccessful();
        DB::table('day_readings')->where('date_reading', 1797465600)->update(['ignore_fail' => 1]);

        $this->artisan('readings:import', ['--force' => true])->assertSuccessful();

        $this->assertSame(2, DB::table('day_readings')->count());
        $this->assertSame(1, DB::table('hour_readings')->count());
        $this->assertSame(2, DB::table('nodes')->count());
        $this->assertSame(1, DB::table('day_readings')->where('ignore_fail', 1)->count());
    }

    public function test_unchanged_files_are_skipped(): void
    {
        $this->fixtures();
        $this->artisan('readings:import')->assertSuccessful();

        $this->artisan('readings:import')->expectsOutputToContain('не изменились')->assertSuccessful();
    }

    public function test_new_node_gets_its_readings_in_the_same_run(): void
    {
        $this->fixtures("1797465600;1002;\"{}\"\n");

        $this->artisan('readings:import')->assertSuccessful();

        $this->assertSame(1, DB::table('day_readings')->where('mark_hash', 1002)->count());
    }

    public function test_fail_flag_is_recalculated_after_readings(): void
    {
        // code>0 и последнее суточное показание старше сообщения больше чем на 2 суток: fail=1.
        // Показание грузится в этом же запуске, поэтому флаг считается по свежим данным.
        $this->write('devices', "65;ТВ7\n");
        $this->write('nodes', "Сбойный;4;2001;2001;65;;0;;;;;;;;1797499275;E39 таймаут;16711680\n"
            ."Живой;4;2002;2002;65;;0;;;;;;;;1797499275;Данные получены;0\n"
            ."Свежий;4;2003;2003;65;;0;;;;;;;;1797499275;E39 таймаут;16711680\n");
        $this->write('day_readings', "1797000000;2001;\"{}\"\n1797000000;2002;\"{}\"\n1797400000;2003;\"{}\"\n");

        $this->artisan('readings:import')->assertSuccessful();

        $this->assertDatabaseHas('nodes', ['mark_hash' => 2001, 'fail' => 1]);
        $this->assertDatabaseHas('nodes', ['mark_hash' => 2002, 'fail' => 0]);
        $this->assertDatabaseHas('nodes', ['mark_hash' => 2003, 'fail' => 0]);
    }

    public function test_reads_plain_csv_when_no_gz(): void
    {
        $this->write('devices', "65;ТВ7\n", false);

        $this->artisan('readings:import')->assertSuccessful();

        $this->assertDatabaseHas('devices', ['id' => 65, 'name' => 'ТВ7']);
    }

    public function test_old_user_logs_are_pruned(): void
    {
        $user = User::factory()->create();
        UserLog::create(['user_id' => $user->id, 'ip' => '1.1.1.1', 'date_login' => now()->subDays(31)]);
        UserLog::create(['user_id' => $user->id, 'ip' => '1.1.1.1', 'date_login' => now()->subDays(5)]);

        $this->artisan('model:prune', ['--model' => [UserLog::class]])->assertSuccessful();

        $this->assertSame(1, UserLog::count());
    }
}
