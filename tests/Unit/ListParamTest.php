<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ListParams;
use PHPUnit\Framework\TestCase;

class ListParamsTest extends TestCase
{
    private const SORTS = ['date' => 'visit_date', 'total' => 'total'];

    public function testUnknownSortFallsBackToDefault(): void
    {
        $s = ListParams::sort(['sort' => 'id;DROP TABLE orders'], self::SORTS, 'date', 'desc');

        $this->assertSame('date', $s['sort']);
        $this->assertSame('visit_date DESC', $s['orderBy']);
    }

    public function testDirIsAscOrDesc(): void
    {
        $this->assertSame('total ASC', ListParams::sort(['sort' => 'total', 'dir' => 'ASC'], self::SORTS, 'date')['orderBy']);
        $this->assertSame('desc', ListParams::sort(['dir' => 'xyz'], self::SORTS, 'date', 'desc')['dir']);
    }

    public function testPageIsPositiveInteger(): void
    {
        foreach (['-5', 'abc', '2.5', '0', ['x']] as $page) {
            $this->assertSame(1, ListParams::page(['page' => $page]));
        }
        $this->assertSame(3, ListParams::page(['page' => '3']));
    }

    public function testInvalidDateIsEmpty(): void
    {
        $this->assertSame('', ListParams::date(['d' => '2026-13-45'], 'd'));
        $this->assertSame('', ListParams::date(['d' => 'hier'], 'd'));
        $this->assertSame('2026-02-28', ListParams::date(['d' => '2026-02-28'], 'd'));
    }

    public function testOneOfRejectsUnknown(): void
    {
        $this->assertSame('', ListParams::oneOf(['s' => 'autre'], 's', ['open', 'done']));
        $this->assertSame('done', ListParams::oneOf(['s' => 'done'], 's', ['open', 'done']));
    }

    public function testTextIgnoresArrays(): void
    {
        $this->assertSame('', ListParams::text(['q' => ['x']], 'q'));
        $this->assertSame('Rakoto', ListParams::text(['q' => '  Rakoto '], 'q'));
    }

    public function testLikeEscapesWildcards(): void
    {
        $this->assertSame('%50\%%', ListParams::like('50%'));
        $this->assertSame('%a\_b%', ListParams::like('a_b'));
    }
}