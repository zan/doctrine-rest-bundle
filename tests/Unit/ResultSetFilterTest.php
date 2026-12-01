<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zan\DoctrineRestBundle\EntityResultSet\ResultSetFilter;
use Zan\DoctrineRestBundle\EntityResultSet\ResultSetFilterCollection;

final class ResultSetFilterTest extends TestCase
{
    public function testConstructionUsesEqualityAndNullDefaults(): void
    {
        $filter = ResultSetFilter::buildFromArray(['property' => 'name']);
        self::assertSame('name', $filter->getProperty());
        self::assertSame('=', $filter->getOperator());
        self::assertNull($filter->getValue());
    }

    public function testCollectionPreservesFilterOrderAndOperators(): void
    {
        $filters = ResultSetFilterCollection::buildFromArray([
            ['property' => 'name', 'operator' => '!=', 'value' => 'Alpha'],
            ['property' => 'rank', 'operator' => '>=', 'value' => 20],
        ])->getItems();
        self::assertSame(['name', 'rank'], array_map(fn ($filter) => $filter->getProperty(), $filters));
        self::assertSame('!=', $filters[0]->getOperator());
        self::assertSame(20, $filters[1]->getValue());
    }

    public function testConstructorRejectsUnknownOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ResultSetFilter('name', 'Alpha', 'invalid');
    }

    public function testArrayInputRejectsUnknownOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ResultSetFilter::buildFromArray(['property' => 'name', 'operator' => 'invalid']);
    }

    public function testDatesAreNormalizedToTheServerTimezone(): void
    {
        self::assertSame('2026-01-02 10:30:00', (new ResultSetFilter('date', '2026-01-02T12:30:00+02:00'))->getValue());
        self::assertSame('2026-01-02 10:30:00', (new ResultSetFilter('date', '2026-01-02T12:30:00.123+02:00'))->getValue());
        self::assertSame('ordinary text', (new ResultSetFilter('name', 'ordinary text'))->getValue());
    }
}
