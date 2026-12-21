<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SellingUnits\UnitQuantity;
use App\Support\SellingUnits\UnitText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SellingUnitTextTest extends TestCase
{
    #[DataProvider('quantities')]
    public function test_a_quantity_is_read_without_trailing_zeros(string $typed, ?string $expected): void
    {
        $this->assertSame($expected, UnitQuantity::parse($typed));
    }

    /** @return list<array{0: string, 1: ?string}> */
    public static function quantities(): array
    {
        return [
            ['500', '500'], ['1.500', '1.5'], ['.5', '0.5'], ['007', '7'], ['10', '10'], ['99999.999', '99999.999'],
            ['0', null], ['0.000', null], ['', null], ['-1', null], ['1e3', null], ['100000', null], ['1.2345', null],
        ];
    }

    public function test_a_file_cell_is_taken_apart(): void
    {
        $this->assertSame(['quantity' => '1.5', 'word' => 'kg'], UnitText::split(' 1.50  KG '));
        $this->assertSame(['quantity' => '500', 'word' => 'g'], UnitText::split('500g'));
        $this->assertNull(UnitText::split('Half'));
        $this->assertNull(UnitText::split('0 kg'));
        $this->assertSame('litre', UnitText::meant('ltr'));
    }
}
