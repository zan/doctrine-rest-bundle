<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zan\DoctrineRestBundle\Collection\UniqueEntityCollection;
use Zan\DoctrineRestBundle\EntityResultSet\GenericEntityResultSet;
use Zan\DoctrineRestBundle\EntityResultSet\ResultSetFilterCollection;
use Zan\DoctrineRestBundle\EntitySerializer\MinimalEntitySerializer;
use Zan\DoctrineRestBundle\ExcelImport\EntityColumn;
use Zan\DoctrineRestBundle\ExcelImport\EntityExcelImportTemplate;
use Zan\DoctrineRestBundle\ExcelImport\ExcelImportContext;
use Zan\DoctrineRestBundle\ExcelImport\MultiEntityColumn;
use Zan\DoctrineRestBundle\Loader\ApiEntityLoader;
use Zan\DoctrineRestBundle\Loader\EntityPropertyMetadata;
use Zan\DoctrineRestBundle\ORM\ResolvedProperty;
use Zan\DoctrineRestBundle\ORM\ZanQueryBuilder;
use Zan\DoctrineRestBundle\Permissions\AlwaysAllowsPermissionsCalculator;
use Zan\DoctrineRestBundle\Permissions\EntityPropertyEditabilityMap;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\CatalogGroup;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\CatalogItem;

final class AssociationTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->em))->createSchema([
            $this->em->getClassMetadata(CatalogGroup::class),
            $this->em->getClassMetadata(CatalogItem::class),
        ]);
    }

    public function testFiltersAndSortsAcrossAnAssociation(): void
    {
        $alpha = new CatalogGroup('Alpha');
        $bravo = new CatalogGroup('Bravo');
        $charlie = new CatalogGroup('Charlie');
        $this->em->persist($alpha);
        $this->em->persist($bravo);
        $this->em->persist($charlie);
        $this->em->persist(new CatalogItem('First', $alpha));
        $this->em->persist(new CatalogItem('Second', $bravo));
        $this->em->persist(new CatalogItem('Excluded', $charlie));
        $this->em->flush();

        $resultSet = new GenericEntityResultSet(CatalogItem::class, $this->em);
        $resultSet->setDataFilterCollection(ResultSetFilterCollection::buildFromArray([
            ['property' => 'category.label', 'value' => ['Alpha', 'Bravo']],
        ]));
        $resultSet->addOrderBy('category.label', 'DESC');
        $resultSet->setMaxNumResults(1);
        $page = $resultSet->getPagedResult();
        self::assertCount(2, $page);
        self::assertSame(['Second'], array_map(static fn (CatalogItem $item) => $item->title, iterator_to_array($page)));

        $groups = new GenericEntityResultSet(CatalogGroup::class, $this->em);
        $groups->addOrderBy('label', 'DESC');
        self::assertSame(['Charlie', 'Bravo', 'Alpha'], array_map(static fn (CatalogGroup $group) => $group->label, $groups->getResults()));
    }

    public function testTargetFieldIsAvailableWhenBuildingJoinAliases(): void
    {
        $builder = new class($this->em) extends ZanQueryBuilder {
            public ?\ReflectionProperty $reflectionDuringJoin = null;

            protected function buildJoinAlias(string $entityNamespace, string $property, ?ResolvedProperty $resolvedProperty = null): string
            {
                $this->reflectionDuringJoin = $resolvedProperty?->getReflectionProperty();
                return parent::buildJoinAlias($entityNamespace, $property, $resolvedProperty);
            }
        };
        $builder->select('e')->from(CatalogItem::class, 'e');

        $resolved = $builder->resolveProperty('category.label');

        self::assertSame($resolved->getReflectionProperty(), $builder->reflectionDuringJoin);
        self::assertCount(1, $resolved->getJoinedAliases());
        self::assertSame($resolved->getJoinedAliases()[0] . '.label', $resolved->getQueryAlias());
        self::assertSame(CatalogGroup::class, $resolved->getReflectionProperty()->getDeclaringClass()->getName());
        self::assertSame('label', $resolved->getReflectionProperty()->getName());
        self::assertSame('string', $resolved->getFieldType());
        self::assertFalse($resolved->isEligibleForNaturalSort());
    }

    public function testDuplicateLeftJoinsKeepTheBuilderFluent(): void
    {
        $builder = new ZanQueryBuilder($this->em);
        $builder->select('e')->from(CatalogItem::class, 'e')->leftJoin('e.category', 'category');

        self::assertSame($builder, $builder->leftJoin('e.category', 'category'));
        self::assertSame(1, substr_count($builder->getDQL(), 'JOIN e.category category'));
    }

    public function testWritesAndSerializesSingleAndCollectionAssociations(): void
    {
        $alpha = new CatalogGroup('Alpha');
        $bravo = new CatalogGroup('Bravo');
        $item = new CatalogItem('Example', $alpha);
        $this->em->persist($alpha);
        $this->em->persist($bravo);
        $this->em->persist($item);
        $this->em->flush();

        $payload = ['category' => ['id' => $bravo->getId()], 'tags' => [$alpha->getId(), $bravo->getId()]];
        self::getContainer()->get(ApiEntityLoader::class)->load($item, $payload);
        $this->em->flush();
        $itemId = $item->id;
        $this->em->clear();

        $loaded = $this->em->find(CatalogItem::class, $itemId);
        $serializer = self::getContainer()->get(MinimalEntitySerializer::class);
        $compact = $serializer->serialize($loaded);
        self::assertSame($bravo->getId(), $compact['category']);
        self::assertArrayNotHasKey('tags', $compact);

        $expanded = $serializer->serialize($loaded, ['category', 'tags']);
        self::assertSame(['id' => $bravo->getId(), 'label' => 'Bravo'], $expanded['category']);
        self::assertEqualsCanonicalizing([
            ['id' => $alpha->getId(), 'label' => 'Alpha'],
            ['id' => $bravo->getId(), 'label' => 'Bravo'],
        ], $expanded['tags']);
    }

    public function testAssociationAppearsInPropertyEditabilityMetadata(): void
    {
        $calculator = new class extends AlwaysAllowsPermissionsCalculator {
            public function canEditEntityProperty($entity, $property, $actingUser): bool
            {
                return $property !== 'tags';
            }
        };
        $editability = new EntityPropertyEditabilityMap($this->em, $calculator, null);
        $editability->processEntity(new CatalogItem('Example', new CatalogGroup('Alpha')));

        self::assertSame(['default' => true, 'exceptions' => ['tags']], $editability->getCompressedMap());
    }

    public function testAssociationMetadataExposesJoinTableColumnsAsArrays(): void
    {
        $tags = new EntityPropertyMetadata($this->em->getClassMetadata(CatalogItem::class), 'tags');
        self::assertTrue($tags->isToManyAssociation());
        self::assertSame('id', $tags->doctrineMetadata['joinTable']['joinColumns'][0]['referencedColumnName']);
        self::assertSame('id', $tags->doctrineMetadata['joinTable']['inverseJoinColumns'][0]['referencedColumnName']);
        self::assertIsArray($tags->doctrineMetadata['joinTable']['joinColumns'][0]);
        self::assertIsArray($tags->doctrineMetadata['joinTable']['inverseJoinColumns'][0]);
    }

    public function testUniqueEntityCollectionRejectsDuplicateEntityIds(): void
    {
        $group = new CatalogGroup('Alpha');
        $this->em->persist($group);
        $this->em->flush();

        $collection = new UniqueEntityCollection();
        $collection->add($group);
        $collection->add(clone $group);

        self::assertSame([$group], $collection->toArray());
    }

    public function testExcelColumnsUseRelationshipTypeAndNullability(): void
    {
        $template = new class($this->em) extends EntityExcelImportTemplate {
            public function getDownloadFilename(): string
            {
                return 'catalog.xlsx';
            }

            public function getEntityClassName(): string
            {
                return CatalogItem::class;
            }

            public function getImportableProperties(): array
            {
                return ['title', 'description', 'category', 'tags'];
            }

            public function createNewEntity(array $rawValues, ExcelImportContext $importContext): object
            {
                throw new \LogicException('This test only builds the columns.');
            }
        };

        $columns = $template->getColumns();
        self::assertTrue($columns->get('title')->cannotBeBlank());
        self::assertTrue($columns->get('description')->canBeBlank());
        self::assertInstanceOf(EntityColumn::class, $columns->get('category'));
        self::assertTrue($columns->get('category')->cannotBeBlank());
        self::assertInstanceOf(MultiEntityColumn::class, $columns->get('tags'));
    }
}
