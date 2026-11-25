<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Query\Page;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    public function testCalculatesPagesAndNeighbours(): void
    {
        $page = new Page(['a', 'b'], total: 7, page: 2, perPage: 6);

        self::assertSame(2, $page->totalPages());
        self::assertTrue($page->hasPrevious());
        self::assertFalse($page->hasNext());
    }

    public function testEmptyResultHasOnePage(): void
    {
        $page = new Page([], total: 0, page: 1, perPage: 6);

        self::assertSame(1, $page->totalPages());
        self::assertTrue($page->isEmpty());
        self::assertFalse($page->hasNext());
    }

    public function testOffset(): void
    {
        self::assertSame(0, Page::offset(1, 6));
        self::assertSame(12, Page::offset(3, 6));
    }
}
