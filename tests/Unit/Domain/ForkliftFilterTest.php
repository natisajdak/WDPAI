<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Enum\ForkliftStatus;
use App\Domain\Enum\FuelType;
use App\Domain\Query\ForkliftFilter;
use App\Domain\Query\InvalidFilterException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ForkliftFilterTest extends TestCase
{
    public function testEmptyQueryGivesDefaults(): void
    {
        $filter = ForkliftFilter::fromQuery([]);

        self::assertNull($filter->status);
        self::assertSame('code', $filter->sort);
        self::assertSame(1, $filter->page);
        self::assertFalse($filter->isFiltered());
    }

    public function testParsesAllParameters(): void
    {
        $filter = ForkliftFilter::fromQuery([
            'status' => 'AVAILABLE',
            'warehouse' => '2',
            'fuel' => 'LPG',
            'min_load' => '2000',
            'q' => '  linde  ',
            'sort' => 'load',
            'page' => '3',
        ]);

        self::assertSame(ForkliftStatus::Available, $filter->status);
        self::assertSame(2, $filter->warehouseId);
        self::assertSame(FuelType::Lpg, $filter->fuelType);
        self::assertSame(2000, $filter->minLoadKg);
        self::assertSame('linde', $filter->search);
        self::assertSame('load', $filter->sort);
        self::assertSame(3, $filter->page);
        self::assertTrue($filter->isFiltered());
    }

    public function testEmptyStringsAreTreatedAsMissing(): void
    {
        $filter = ForkliftFilter::fromQuery(['status' => '', 'warehouse' => ' ', 'q' => '']);

        self::assertNull($filter->status);
        self::assertNull($filter->warehouseId);
        self::assertNull($filter->search);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'nieznany status' => [['status' => 'BROKEN'], 'status'];
        yield 'status małymi literami' => [['status' => 'available'], 'status'];
        yield 'magazyn ujemny' => [['warehouse' => '-1'], 'warehouse'];
        yield 'magazyn tekst' => [['warehouse' => 'A'], 'warehouse'];
        yield 'nieznany napęd' => [['fuel' => 'WATER'], 'fuel'];
        yield 'udźwig poza zakresem' => [['min_load' => '1000000'], 'min_load'];
        yield 'strona zero' => [['page' => '0'], 'page'];
        yield 'strona tekst' => [['page' => 'abc'], 'page'];
        yield 'sortowanie spoza listy' => [['sort' => 'id; DROP TABLE forklifts'], 'sort'];
    }

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('invalidQueries')]
    public function testRejectsInvalidValues(array $query, string $parameter): void
    {
        try {
            ForkliftFilter::fromQuery($query);
            self::fail('Oczekiwano InvalidFilterException.');
        } catch (InvalidFilterException $e) {
            self::assertSame($parameter, $e->parameter);
        }
    }

    public function testSearchPatternEscapesWildcards(): void
    {
        self::assertSame('%50\%\_off%', ForkliftFilter::fromQuery(['q' => '50%_off'])->searchPattern());
        self::assertNull(ForkliftFilter::fromQuery([])->searchPattern());
    }

    public function testSearchIsTruncated(): void
    {
        $filter = ForkliftFilter::fromQuery(['q' => str_repeat('ż', 80)]);

        self::assertSame(50, mb_strlen((string) $filter->search));
    }

    public function testToQueryKeepsFiltersWithoutPageAndDefaultSort(): void
    {
        $filter = ForkliftFilter::fromQuery(['fuel' => 'ELECTRIC', 'page' => '2', 'sort' => 'code']);

        self::assertSame(
            ['status' => null, 'warehouse' => null, 'fuel' => 'ELECTRIC', 'min_load' => null, 'q' => null, 'sort' => null],
            $filter->toQuery(),
        );
    }
}
