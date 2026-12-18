<?php

namespace Tests\Support;

use App\Models\Device;
use App\Models\Node;
use Illuminate\Support\Facades\DB;

/** Фикстуры: узлы и показания для разных приборов (65 ТВ7, 31 ВКТ-7, 10 ТСРВ-030, 78 ТСРВ-042, 33 ТСРВ-24М). */
trait MakesNodes
{
    private static int $nodeSeq = 1000;

    protected function makeNode(int $deviceId = 65, array $attributes = []): Node
    {
        Device::firstOrCreate(['id' => $deviceId], ['name' => "Прибор $deviceId"]);

        return Node::create($attributes + [
            'mark_hash' => ++self::$nodeSeq,
            'device_id' => $deviceId,
            'name' => 'Узел '.self::$nodeSeq,
            'kod_edinic' => 3,
            'mark' => 'M'.self::$nodeSeq,
            'fail' => 0,
            'fail_last' => 0,
            'date_reading' => 0,
            'message_reading' => 'Данные получены',
        ]);
    }

    /** Все ключи, которые читает код, с числовыми значениями; $override меняет отдельные. */
    protected function readingData(string $date, array $override = [], int $seed = 0): array
    {
        $keys = ['M1', 'M11', 'M12', 'M1_Тв1', 'M1_Тв1_итог', 'M2', 'M2_Тв1', 'M2_Тв1_итог', 'Qг_ТВ1', 'Qг_ТВ1_итог',
            'Qг_Тв1', 'Qг_Тв1_итог', 'Qо_Тв1', 'Qо_Тв1_итог', 'Qтв_ТВ1', 'Qтв_ТВ1_итог', 'Tнар', 'Tнар1', 'Tпр', 'W6',
            'Wгв1', 'Wтс1', 'Qсо_ТС1', 'Tраб_со_ТС1', 'Tпр_со_отк_ТС1', 'M3', 'dM_ТВ1', 'dt_ТВ1', 'dt_Тв1', 'm1', 'm2', 'm3', 't1', 't11', 't12', 't1_Тв1', 't2', 't2_Тв1',
            't3', 'tх_ТВ1', 'ВНР_ТВ1', 'ВНР_Тв1', 'ВНР_Тв1_итог', 'ВОС_ТВ1_итог', 'ВОС_Тв1', 'ВОС_Тв1_итог', 'НС_Тв1'];
        $data = array_fill_keys($keys, '                      '.(100 + $seed).'.00000000');
        $data['ДатаВремя'] = $date;
        $data['ВНР_ТВ1'] = '24.00';
        $data['ВНР_Тв1'] = '24';
        $data['НС_Тв1'] = '32';
        $data['t1'] = '70.5';
        $data['t2'] = '50.5';
        $data['dt_ТВ1'] = '20.0';

        return $override + $data;
    }

    protected function makeReading(Node $node, string $table, int $timestamp, array $override = [], int $ignore = 0): void
    {
        DB::table($table)->insert([
            'date_reading' => $timestamp,
            'mark_hash' => $node->mark_hash,
            'data_reading' => json_encode($this->readingData(date('Y-m-d H:i:s', $timestamp), $override, intdiv($timestamp, 86400) % 50), JSON_UNESCAPED_UNICODE),
            'ignore_fail' => $ignore,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Пять суточных показаний подряд, заканчивающихся вчера. */
    protected function makeDailyReadings(Node $node, int $days = 5, array $override = []): void
    {
        for ($i = $days; $i >= 1; $i--) {
            $this->makeReading($node, 'day_readings', strtotime('today') - $i * 86400, $override);
        }
    }

    protected function makeHourlyReadings(Node $node, int $hours = 6): void
    {
        for ($i = $hours; $i >= 1; $i--) {
            $this->makeReading($node, 'hour_readings', strtotime(date('Y-m-d H:00:00')) - $i * 3600);
        }
    }
}
