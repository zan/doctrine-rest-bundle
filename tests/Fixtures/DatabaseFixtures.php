<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\Item;

trait DatabaseFixtures
{
    private function resetDatabase(EntityManagerInterface $em): void
    {
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema = new SchemaTool($em);
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        foreach ([['Alpha', 10], ['Bravo', 20], ['Charlie', 30], ['Hidden', 40, false]] as $values) {
            $em->persist(new Item(...$values));
        }
        $em->flush();
        $em->clear();
    }
}
