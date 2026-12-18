<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Эталоны по правилам PHP 7, по которым работал старый код. */
class CalculationTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'пустая строка' => ['', 0],
            'null' => [null, 0],
            'запятая' => ['24,00', 24],
            'точка' => ['24.50', 24.5],
            'пробелы в начале' => ['                      9.32061000', 9.32061],
            'тысячи через пробел' => ['1 234.5', 1],
            'нечисловая строка' => ['E39 таймаут', 0],
            'отрицательное' => ['-0.5', -0.5],
            'экспонента' => ['1e3', 1000.0],
            'int' => [7, 7],
            'float' => [1.5, 1.5],
            'true' => [true, 1],
            'массив' => [[1], 0],
        ];
    }

    #[DataProvider('numbers')]
    public function test_legacy_num(mixed $input, int|float $expected): void
    {
        $this->assertEquals($expected, legacy_num($input));
    }

    public function test_num_format_survives_empty_values(): void
    {
        $this->assertSame('0.00', num_format('', 2, '.', ' '));
        $this->assertSame('24,00', num_format('24,00', 2, ',', ' '));
        $this->assertSame('1 234,50', num_format('1234.5', 2, ',', ' '));
    }

    public static function parameters(): array
    {
        //            t1,        t2,   dt,    vnr,       m1,    m2,    dm,   ожидаемое сообщение
        return [
            'норма' => ['85.5', '60', '25.5', '24', '1', '1', '0', ''],
            'ВНР с запятой равна 24' => ['85,5', '60', '25', '24,00', '1', '1', '0', ''],
            't1 с запятой больше 90' => ['100,50', '60', '25', '24', '1', '1', '0', 'Параметр t1 > 90.'],
            't2 > 90' => ['80', '91', '25', '24', '1', '1', '0', 'Параметр t2 > 90.'],
            'dt < 0' => ['60', '70', '-1', '24', '1', '1', '0', 'Параметр dt < 0.'],
            'ВНР меньше 8' => ['80', '60', '20', '7', '1', '1', '0', 'ВНР меньше 8.'],
            'ВНР пустая' => ['80', '60', '20', '', '1', '1', '0', 'ВНР меньше 8.'],
            'ВНР больше 24' => ['80', '60', '20', '24.5', '1', '1', '0', 'ВНР больше 24.'],
            'нет m1 и m2' => ['80', '60', '20', '24', '', '', '0', 'Отсутствуют m1 и m2.'],
            'нет m2' => ['80', '60', '20', '24', '1', '', '', 'Отсутствует m2.'],
            'нет m1' => ['80', '60', '20', '24', '0', '1', '', 'Отсутствует m1.'],
            'dm велик' => ['80', '60', '20', '24', '1', '1', '0.5', 'Значение abs($dm) превышает ($m1 + $m2) * 0.005.'],
        ];
    }

    #[DataProvider('parameters')]
    public function test_check_parameters(string $t1, string $t2, string $dt, string $vnr, string $m1, string $m2, string $dm, string $message): void
    {
        $result = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);

        $this->assertSame($message, $result['fail_message']);
        $this->assertSame($message !== '', (bool) $result['fail']);
    }

    public function test_russian_month(): void
    {
        $this->assertSame('март', russianMonth(3));
        $this->assertSame('декабрь', russianMonth(12));
    }
}
