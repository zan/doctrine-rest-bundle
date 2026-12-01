<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zan\DoctrineRestBundle\Entity\GeneratedPublicIdStateEntry;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\GeneratedIdItem;

final class GeneratedPublicIdListenerTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->em))->createSchema([
            $this->em->getClassMetadata(GeneratedIdItem::class),
            $this->em->getClassMetadata(GeneratedPublicIdStateEntry::class),
        ]);
    }

    public function testGeneratedIdsAndStatePersistAcrossBatchAndLaterFlush(): void
    {
        $this->em->persist(new GeneratedIdItem());
        $this->em->persist(new GeneratedIdItem());
        $this->em->flush();
        $this->em->clear();

        $this->em->persist(new GeneratedIdItem());
        $this->em->flush();
        $this->em->clear();

        $items = $this->em->getRepository(GeneratedIdItem::class)->findBy([], ['id' => 'ASC']);
        self::assertSame(['ITEM-1', 'ITEM-2', 'ITEM-3'], array_map(static fn (GeneratedIdItem $item) => $item->getPublicId(), $items));
        $state = $this->em->getRepository(GeneratedPublicIdStateEntry::class)->findOneBy(['entityKey' => GeneratedIdItem::class]);
        self::assertSame(['last' => 3], $state->getState());
    }

    public function testRollbackDiscardsTheItemAndGeneratedState(): void
    {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        try {
            $item = new GeneratedIdItem();
            $this->em->persist($item);
            $this->em->flush();
            self::assertSame('ITEM-1', $item->getPublicId());
        } finally {
            $connection->rollBack();
            $this->em->clear();
        }

        self::assertSame(0, $this->em->getRepository(GeneratedIdItem::class)->count([]));
        self::assertSame(0, $this->em->getRepository(GeneratedPublicIdStateEntry::class)->count([]));
        $newItem = new GeneratedIdItem();
        $this->em->persist($newItem);
        $this->em->flush();
        self::assertSame('ITEM-1', $newItem->getPublicId());
    }
}
