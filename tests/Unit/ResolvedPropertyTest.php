<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zan\DoctrineRestBundle\Annotation\Sorter;
use Zan\DoctrineRestBundle\ORM\ResolvedProperty;

final class ResolvedPropertyTest extends TestCase
{
    #[Sorter]
    private string $label;

    public function testCannotConstructWithoutAReflectionProperty(): void
    {
        $this->expectException(\TypeError::class);
        new ResolvedProperty('e.label', null);
    }

    public function testReflectionPropertyCannotBeCleared(): void
    {
        $resolved = new ResolvedProperty('e.label', new \ReflectionProperty(self::class, 'label'));
        self::assertTrue($resolved->isEligibleForNaturalSort());

        $this->expectException(\TypeError::class);
        $resolved->setReflectionProperty(null);
    }
}
