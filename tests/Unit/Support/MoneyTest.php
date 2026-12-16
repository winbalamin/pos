<?php

namespace Tests\Unit\Support;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /**
     * @return array<string, array{string|int|float|null, string}>
     */
    public static function formatCases(): array
    {
        return [
            'whole amount' => ['2400.00', '2,400'],
            'thousands separator' => ['1250000', '1,250,000'],
            'rounds half up' => ['2400.50', '2,401'],
            'rounds down below half' => ['2400.49', '2,400'],
            'zero' => [0, '0'],
            'null becomes zero' => [null, '0'],
        ];
    }

    #[DataProvider('formatCases')]
    public function test_format_always_renders_a_whole_number(string|int|float|null $value, string $expected): void
    {
        $this->assertSame($expected, Money::format($value));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function lineTotalCases(): array
    {
        return [
            'whole quantity times whole price' => ['5', '1200', '6000.00'],
            'fractional quantity with whole result' => ['0.50', '1000', '500.00'],
            'fractional quantity rounds half up' => ['0.50', '1001', '501.00'],
            'rounds down below half' => ['0.49', '1001', '490.00'],
            'large amount' => ['1000', '8500', '8500000.00'],
        ];
    }

    #[DataProvider('lineTotalCases')]
    public function test_line_total_is_rounded_to_whole_currency(string $quantity, string $unitPrice, string $expected): void
    {
        $this->assertSame($expected, Money::lineTotal($quantity, $unitPrice));
    }
}
