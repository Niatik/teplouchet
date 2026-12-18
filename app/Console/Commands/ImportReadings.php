<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Замена старого updatedata.php: загружает CSV-выгрузки в базу.
 *
 * Порядок важен из-за внешних ключей: приборы, узлы, модемы, IMEI, показания,
 * и только потом пересчёт признака nodes.fail (он зависит от свежих показаний).
 * Отметки day_readings.ignore_fail при повторном импорте не затираются.
 */
class ImportReadings extends Command
{
    protected $signature = 'readings:import {--force : Загрузить файлы, даже если они не изменились}';

    protected $description = 'Импорт приборов, узлов, модемов и показаний из CSV-файлов';

    private const CHUNK = 300;

    private string $now;

    public function handle(): int
    {
        $dir = $this->importDir();
        $this->now = now()->format('Y-m-d H:i:s');

        $files = [];
        foreach (['devices', 'nodes', 'modems', 'imei', 'day_readings', 'hour_readings'] as $name) {
            $path = $this->resolveFile($dir, $name);
            if ($path === null) {
                $this->warn("Файл $name.csv(.gz) не найден в $dir, пропускаю.");
            }
            $files[$name] = $path;
        }

        $changed = [];
        foreach ($files as $name => $path) {
            $changed[$name] = $path !== null && ($this->option('force') || $this->hasChanged($name, $path));
        }

        if (! in_array(true, $changed, true)) {
            $this->info('Файлы не изменились, импортировать нечего.');

            return self::SUCCESS;
        }

        // Если обновился любой файл, остальные тоже читаем: ключи зависят друг от друга.
        foreach ($files as $name => $path) {
            if ($path === null) {
                continue;
            }
            $count = match ($name) {
                'devices' => $this->importDevices($path),
                'nodes' => $this->importNodes($path),
                'modems' => $this->importModems($path),
                'imei' => $this->importImei($path),
                'day_readings' => $this->importReadings($path, 'day_readings'),
                'hour_readings' => $this->importReadings($path, 'hour_readings'),
            };
            $this->line(sprintf('%-14s %d', $name, $count));
        }

        $this->recalculateNodeFail();

        foreach ($files as $name => $path) {
            if ($path !== null) {
                Cache::forever($this->cacheKey($name), $this->fingerprint($path));
            }
        }

        $this->info('Импорт завершён.');

        return self::SUCCESS;
    }

    /** Колонки INT: значения вне диапазона (например, «пустая» дата 0001-01-01) обрезаем, как это делал старый MySQL. */
    private function int32(mixed $value): int
    {
        return max(-2147483648, min(2147483647, (int) $value));
    }

    private function importDir(): string
    {
        $dir = (string) config('readings.import_path');

        return str_starts_with($dir, '/') ? $dir : base_path($dir);
    }

    private function resolveFile(string $dir, string $name): ?string
    {
        foreach (["$dir/$name.csv.gz", "$dir/$name.csv"] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function fingerprint(string $path): string
    {
        return filesize($path).':'.filemtime($path);
    }

    private function cacheKey(string $name): string
    {
        return "readings-import:$name";
    }

    private function hasChanged(string $name, string $path): bool
    {
        return Cache::get($this->cacheKey($name)) !== $this->fingerprint($path);
    }

    /** @return \Generator<int, array<int, string>> */
    private function rows(string $path): \Generator
    {
        $handle = fopen(str_ends_with($path, '.gz') ? 'compress.zlib://'.$path : $path, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Не удалось открыть $path");
        }
        try {
            while (($row = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                yield $row;
            }
        } finally {
            fclose($handle);
        }
    }

    private function upsert(string $table, array $rows, array $keys, array $update): int
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->upsert($chunk, $keys, $update);
        }

        return count($rows);
    }

    private function importDevices(string $path): int
    {
        $rows = [];
        foreach ($this->rows($path) as $col) {
            if (! isset($col[0], $col[1]) || $col[0] === '') {
                continue;
            }
            $rows[(int) $col[0]] = ['id' => (int) $col[0], 'name' => $col[1], 'created_at' => $this->now, 'updated_at' => $this->now];
        }

        return $this->upsert('devices', array_values($rows), ['id'], ['name', 'updated_at']);
    }

    private function importNodes(string $path): int
    {
        $devices = DB::table('devices')->pluck('id')->flip();
        $rows = [];
        foreach ($this->rows($path) as $col) {
            $markHash = (int) ($col[2] ?? 0);
            $deviceId = (int) ($col[4] ?? 0);
            if ($markHash === 0 || ! isset($devices[$deviceId])) {
                $this->warn("Узел $markHash пропущен: неизвестный прибор $deviceId.");

                continue;
            }
            $rows[$markHash] = [
                'mark_hash' => $markHash,
                'device_id' => $deviceId,
                'connection_id' => ($col[1] ?? '') === '' ? null : (int) $col[1],
                'name' => $col[0] ?? '',
                'address' => $col[5] ?? '',
                'kod_edinic' => $this->int32($col[6] ?? 0),
                'mark' => $col[3] ?? '',
                'check_date' => $col[7] ?? '',
                'tps' => $col[8] ?? '',
                'tps_date' => $col[9] ?? '',
                'rashodomer1' => $col[10] ?? '',
                'rashodomer1_date' => $col[11] ?? '',
                'rashodomer2' => $col[12] ?? '',
                'rashodomer2_date' => $col[13] ?? '',
                'fail' => 0,
                'fail_last' => $this->int32($col[16] ?? 0),
                'date_reading' => $this->int32($col[14] ?? 0),
                'message_reading' => $col[15] ?? '',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }

        $update = array_values(array_diff(array_keys(reset($rows) ?: []), ['mark_hash', 'created_at', 'fail']));

        return DB::transaction(fn () => $this->upsert('nodes', array_values($rows), ['mark_hash'], $update));
    }

    private function importModems(string $path): int
    {
        $nodes = DB::table('nodes')->pluck('mark_hash')->flip();
        $rows = [];
        foreach ($this->rows($path) as $col) {
            $markHash = (int) ($col[0] ?? 0);
            $portHash = $col[1] ?? '';
            if (strlen($portHash) < 12 || ! isset($nodes[$markHash])) {
                continue;
            }
            // Формат «порт_числоIP»: 1024_174337549
            $port = (int) substr($portHash, 0, 4);
            $ipHash = (int) substr($portHash, 5);
            $rows[$ipHash] = [
                'ip_hash' => $ipHash,
                'mark_hash' => $markHash,
                'ip_address' => long2ip($ipHash),
                'port' => $port,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ];
        }

        return DB::transaction(fn () => $this->upsert('modems', array_values($rows), ['ip_hash'], ['mark_hash', 'ip_address', 'port', 'updated_at']));
    }

    private function importImei(string $path): int
    {
        $modems = DB::table('modems')->pluck('ip_hash')->flip();
        $rows = [];
        foreach ($this->rows($path) as $col) {
            $imei = $col[0] ?? '';
            // Формат «a.b.c.d:порт»
            $ip = ip2long(substr($col[1] ?? '', 0, -5));
            if ($imei === '' || $ip === false || ! isset($modems[$ip])) {
                continue;
            }
            $rows[$imei] = ['imei' => $imei, 'ip_hash' => $ip, 'created_at' => $this->now, 'updated_at' => $this->now];
        }

        return DB::transaction(fn () => $this->upsert('imei_codes', array_values($rows), ['imei'], ['ip_hash', 'updated_at']));
    }

    private function importReadings(string $path, string $table): int
    {
        $nodes = DB::table('nodes')->pluck('mark_hash')->flip();
        $count = 0;
        DB::transaction(function () use ($path, $table, $nodes, &$count) {
            $batch = [];
            foreach ($this->rows($path) as $col) {
                $markHash = (int) ($col[1] ?? 0);
                if (($col[0] ?? '') === '' || ! isset($nodes[$markHash])) {
                    continue;
                }
                $batch[] = [
                    'date_reading' => (int) $col[0],
                    'mark_hash' => $markHash,
                    'data_reading' => $col[2] ?? '',
                    'ignore_fail' => 0,
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ];
                if (count($batch) >= self::CHUNK) {
                    $count += $this->upsert($table, $batch, ['date_reading', 'mark_hash'], ['data_reading', 'updated_at']);
                    $batch = [];
                }
            }
            if ($batch) {
                $count += $this->upsert($table, $batch, ['date_reading', 'mark_hash'], ['data_reading', 'updated_at']);
            }
        });

        return $count;
    }

    /** Узел «не в порядке», если связь в плохом состоянии, а свежих суточных показаний нет больше двух суток. */
    private function recalculateNodeFail(): void
    {
        DB::update(<<<'SQL'
            update nodes
            left join (select mark_hash, max(date_reading) as last_reading from day_readings group by mark_hash) r
                on r.mark_hash = nodes.mark_hash
            set nodes.fail = ((nodes.date_reading - coalesce(r.last_reading, 0)) / 86400 > 2 and nodes.fail_last > 0)
        SQL);
    }
}
