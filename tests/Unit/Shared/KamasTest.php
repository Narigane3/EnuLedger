<?php

namespace Tests\Unit\Shared;

use App\Domain\Shared\Kamas;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class KamasTest extends TestCase
{
    /** @return array<string, array{mixed, int|null}> */
    public static function cases(): array
    {
        return [
            'spreadsheet unit' => ['90 000 K', 90000],
            'spreadsheet millions' => ['1 295 000 K', 1295000],
            'k suffix is thousands' => ['90k', 90000],
            'decimal m' => ['1,2m', 1200000],
            'zero' => ['0 K', 0],
            'plain integer string' => ['12000', 12000],
            'int passthrough' => [12000, 12000],
            'empty' => ['', null],
            'blank' => ['   ', null],
            'garbage' => ['abc', null],
            'non string' => [[], null],
        ];
    }

    #[DataProvider('cases')]
    public function test_parse(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, Kamas::parse($input));
    }
}
