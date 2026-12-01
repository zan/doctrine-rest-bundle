<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Zan\DoctrineRestBundle\Entity\GeneratedPublicIdStateEntry;
use Zan\DoctrineRestBundle\GeneratedPublicId\GeneratedPublicIdInterface;
use Zan\DoctrineRestBundle\GeneratedPublicId\GeneratedPublicIdListener;

#[ORM\Entity]
#[ORM\EntityListeners([GeneratedPublicIdListener::class])]
class GeneratedIdItem implements GeneratedPublicIdInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(nullable: true, unique: true)]
    private ?string $publicId = null;

    public function getPublicIdStateKey(): string
    {
        return self::class;
    }

    public function getPublicId(): ?string
    {
        return $this->publicId;
    }

    public function applyGeneratedPublicIdState(GeneratedPublicIdStateEntry $publicIdState): void
    {
        $next = ($publicIdState->getState()['last'] ?? 0) + 1;
        $publicIdState->setState(['last' => $next]);
        $this->publicId = 'ITEM-' . $next;
    }
}
