<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures;

use Zan\DoctrineRestBundle\ORM\ZanQueryBuilder;
use Zan\DoctrineRestBundle\Permissions\AlwaysAllowsPermissionsCalculator;

final class ItemPermissionsCalculator extends AlwaysAllowsPermissionsCalculator
{
    public function filterQueryBuilder(ZanQueryBuilder $qb, $actingUser): void
    {
        $qb->andWhere('e.visible = :visible')->setParameter('visible', true);
    }
}
