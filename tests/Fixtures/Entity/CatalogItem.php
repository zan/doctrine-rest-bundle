<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Zan\DoctrineRestBundle\Annotation\ApiEnabled;
use Zan\DoctrineRestBundle\Annotation\ApiPermissions;
use Zan\DoctrineRestBundle\Permissions\AlwaysAllowsPermissionsCalculator;

#[ORM\Entity]
#[ApiPermissions(class: AlwaysAllowsPermissionsCalculator::class)]
class CatalogItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer'), ApiEnabled]
    public ?int $id = null;

    #[ORM\Column(nullable: true), ApiEnabled]
    public ?string $description = null;

    #[ORM\ManyToMany(targetEntity: CatalogGroup::class), ApiEnabled]
    public Collection $tags;

    public function __construct(
        #[ORM\Column, ApiEnabled]
        public string $title,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), ApiEnabled]
        public CatalogGroup $category,
    ) {
        $this->tags = new ArrayCollection();
    }

    public function setCategory(CatalogGroup $category): void
    {
        $this->category = $category;
    }

    /** @param list<CatalogGroup> $tags */
    public function setTags(array $tags): void
    {
        $this->tags->clear();
        foreach ($tags as $tag) {
            $this->tags->add($tag);
        }
    }
}
