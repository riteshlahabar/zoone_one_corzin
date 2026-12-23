<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Support\CsvCell;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CsvCellSmokeTest extends TestCase
{
    /** @return iterable<string, array{0: string, 1: string}> */
    public static function cells(): iterable
    {
        yield 'formula' => ['=HYPERLINK("http://x.test","Open")', "'=HYPERLINK(\"http://x.test\",\"Open\")"];
        yield 'plus formula' => ['+1+cmd|x', "'+1+cmd|x"];
        yield 'minus formula' => ['-2+3', "'-2+3"];
        yield 'at' => ['@SUM(A1)', "'@SUM(A1)"];
        yield 'after a tab' => ["\t=1+1", "'\t=1+1"];
        yield 'signed amount' => ['-₹1,250.00', '-₹1,250.00'];
        yield 'phone' => ['+91 98765 43210', '+91 98765 43210'];
        yield 'plain text' => ['Good service = happy', 'Good service = happy'];
        yield 'dash' => ['—', '—'];
        yield 'empty' => ['', ''];
    }

    #[DataProvider('cells')]
    public function test_an_exported_cell_never_runs_as_a_formula(string $value, string $written): void
    {
        $this->assertSame($written, CsvCell::safe($value));
        $this->assertSame($value, CsvCell::raw($written));
    }

    public function test_an_apostrophe_typed_by_a_person_stays(): void
    {
        $this->assertSame("'tis", CsvCell::raw("'tis"));
        $this->assertSame("'", CsvCell::raw("'"));
    }
}
