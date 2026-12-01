<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Zan\DoctrineRestBundle\Annotation\ApiEnabled;
use Zan\DoctrineRestBundle\Annotation\ApiPermissions;
use Zan\DoctrineRestBundle\Tests\Fixtures\ItemPermissionsCalculator;

#[ORM\Entity]
#[ApiPermissions(class: ItemPermissionsCalculator::class)]
class Item
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer'), ApiEnabled]
    public ?int $id = null;

    #[ORM\Column, ApiEnabled]
    public string $name;

    #[ORM\Column(type: 'integer'), ApiEnabled]
    public int $rank;

    #[ORM\Column(type: 'boolean')]
    public bool $visible;

    #[ORM\Column]
    public string $secret = 'not exposed';

    public function __construct(string $name, int $rank, bool $visible = true)
    {
        $this->name = $name;
        $this->rank = $rank;
        $this->visible = $visible;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
