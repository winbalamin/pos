<?php

namespace Tests\Unit\Support;

use App\Support\Quantity;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuantityTest extends TestCase
{
    public function test_normalize_rounds_to_two_decimal_places(): void
    {
        $this->assertSame('10.50', Quantity::normalize('10.5'));
        $this->assertSame('10.00', Quantity::normalize(10));
        $this->assertSame('-2.25', Quantity::normalize('-2.25'));
    }

    public function test_normalize_rejects_non_numeric_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Quantity must be numeric.');

        Quantity::normalize('ten');
    }

    public function test_add_and_subtract_avoid_floating_point_drift(): void
    {
        $this->assertSame('0.30', Quantity::add('0.10', '0.20'));
        $this->assertSame('6.67', Quantity::subtract('10.00', '3.33'));
        $this->assertSame('-1.50', Quantity::subtract('0.50', '2.00'));
    }

    public function test_compare_returns_expected_ordering(): void
    {
        $this->assertSame(0, Quantity::compare('10', '10.00'));
        $this->assertSame(1, Quantity::compare('10.01', '10.00'));
        $this->assertSame(-1, Quantity::compare('9.99', '10.00'));
    }

    /**
     * @return array<string, array{string|int|float|null, string}>
     */
    public static function formatCases(): array
    {
        return [
            'whole number' => ['10.00', '10'],
            'thousands separator' => ['1234567.50', '1,234,567.5'],
            'drops trailing zeros' => ['5.10', '5.1'],
            'negative value' => ['-2.50', '-2.5'],
            'null becomes zero' => [null, '0'],
        ];
    }

    #[DataProvider('formatCases')]
    public function test_format_renders_readable_quantities(string|int|float|null $value, string $expected): void
    {
        $this->assertSame($expected, Quantity::format($value));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function formatSignedCases(): array
    {
        return [
            'positive value' => ['3.00', '+3'],
            'negative value' => ['-2.00', '-2'],
            'zero value' => ['0.00', '0'],
        ];
    }

    #[DataProvider('formatSignedCases')]
    public function test_format_signed_shows_direction_of_adjustments(string $value, string $expected): void
    {
        $this->assertSame($expected, Quantity::formatSigned($value));
    }
}
