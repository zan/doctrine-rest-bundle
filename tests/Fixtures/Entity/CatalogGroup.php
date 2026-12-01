<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Zan\DoctrineRestBundle\Annotation\ApiEnabled;

#[ORM\Entity]
class CatalogGroup
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer'), ApiEnabled]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'group_label'), ApiEnabled]
        public string $label,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
