<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Integration;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zan\DoctrineRestBundle\Entity\GeneratedPublicIdStateEntry;

final class GeneratedPublicIdStateEntryTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->em->getClassMetadata(GeneratedPublicIdStateEntry::class);
        (new SchemaTool($this->em))->createSchema([$metadata]);
    }

    public function testStateCanBeReadAndUpdatedUsingTheExistingTableAndColumns(): void
    {
        $connection = $this->em->getConnection();
        $connection->insert('zan_drest_generatedPublicIdState', [
            'id' => 12,
            'entityNamespace' => 'Example\\Entity',
            'entityKey' => 'legacy',
            'state' => '{"lastId":27}',
        ]);

        $repository = $this->em->getRepository(GeneratedPublicIdStateEntry::class);
        $entry = $repository->findOneBy(['entityKey' => 'legacy']);
        self::assertInstanceOf(GeneratedPublicIdStateEntry::class, $entry);
        self::assertSame(12, $entry->getId());
        self::assertSame('Example\\Entity', $entry->getEntityNamespace());
        self::assertSame(['lastId' => 27], $entry->getState());

        $entry->setState(['lastId' => 28]);
        $newEntry = new GeneratedPublicIdStateEntry('Example\\Entity', 'new');
        $this->em->persist($newEntry);
        $this->em->flush();
        self::assertIsInt($newEntry->getId());
        $this->em->clear();

        self::assertSame(['lastId' => 28], $repository->find(12)->getState());
        self::assertNull($repository->find($newEntry->getId())->getState());
    }

    public function testEntityKeyMustBeUniqueAcrossNamespaces(): void
    {
        $this->em->persist(new GeneratedPublicIdStateEntry('Example\\First', 'duplicate'));
        $this->em->flush();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->persist(new GeneratedPublicIdStateEntry('Example\\Second', 'duplicate'));
        $this->em->flush();
    }
}
