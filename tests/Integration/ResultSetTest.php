<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zan\DoctrineRestBundle\EntityResultSet\GenericEntityResultSet;
use Zan\DoctrineRestBundle\EntityResultSet\ResultSetFilter;
use Zan\DoctrineRestBundle\EntityResultSet\ResultSetFilterCollection;
use Zan\DoctrineRestBundle\EntitySerializer\MinimalEntitySerializer;
use Zan\DoctrineRestBundle\Permissions\PermissionsCalculatorFactory;
use Zan\DoctrineRestBundle\Tests\Fixtures\DatabaseFixtures;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\Item;

final class ResultSetTest extends KernelTestCase
{
    use DatabaseFixtures;

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->resetDatabase($this->em);
    }

    public function testFilteringPermissionsOrderingAndPaginationExecuteAgainstSqlite(): void
    {
        $resultSet = new GenericEntityResultSet(Item::class, $this->em);
        $resultSet->setDataFilterCollection(ResultSetFilterCollection::buildFromArray([
            ['property' => 'rank', 'operator' => '>=', 'value' => 20],
        ]));
        $calculator = self::getContainer()->get(PermissionsCalculatorFactory::class)->getPermissionsCalculator(Item::class);
        $resultSet->filterByPermissionsCalculator($calculator, null);
        $resultSet->addOrderBy('name', 'DESC');
        $resultSet->setFirstResultOffset(1);
        $resultSet->setMaxNumResults(1);
        $page = $resultSet->getPagedResult();
        self::assertCount(2, $page);
        self::assertSame(['Bravo'], array_map(fn (Item $item) => $item->name, iterator_to_array($page)));
    }

    public function testSerializerIncludesOnlyApiEnabledProperties(): void
    {
        $item = $this->em->getRepository(Item::class)->findOneBy(['name' => 'Alpha']);
        $serialized = self::getContainer()->get(MinimalEntitySerializer::class)->serialize($item);
        self::assertSame(['id' => $item->id, 'name' => 'Alpha', 'rank' => 10], $serialized);
    }

    public function testOrGroupsAreCombinedWithAndFilters(): void
    {
        $filters = ResultSetFilterCollection::buildFromArray([
            ['property' => 'rank', 'operator' => '>=', 'value' => 20],
        ]);
        $filters->addOrFilters([
            new ResultSetFilter('name', 'Alpha'),
            new ResultSetFilter('name', 'Charlie'),
        ]);
        $resultSet = new GenericEntityResultSet(Item::class, $this->em);
        $resultSet->setDataFilterCollection($filters);
        self::assertSame(['Charlie'], array_map(fn (Item $item) => $item->name, $resultSet->getResults()));
    }

    public function testArrayEqualityExecutesAsAnInFilter(): void
    {
        $resultSet = new GenericEntityResultSet(Item::class, $this->em);
        $resultSet->setDataFilterCollection(ResultSetFilterCollection::buildFromArray([
            ['property' => 'name', 'value' => ['Alpha', 'Charlie']],
        ]));
        $resultSet->addOrderBy('rank');
        self::assertSame(['Alpha', 'Charlie'], array_map(fn (Item $item) => $item->name, $resultSet->getResults()));
    }
}
