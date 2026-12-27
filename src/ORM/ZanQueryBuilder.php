<?php

namespace Zan\DoctrineRestBundle\ORM;

use Doctrine\ORM\QueryBuilder;
use Zan\CommonBundle\Util\ZanString;

/**
 * QueryBuilder with additional features:
 *  - Tracks joined entities to prevent duplicate joins
 */
class ZanQueryBuilder extends QueryBuilder
{
    /**
     * @var array Map of left join hashes that have already been added (see overridden leftJoin())
     */
    private array $leftJoinHashes = [];

    private int $uniqueParamCounter = 1;

    private int $nextResolvedAliasId = 1;

    /**
     * Resolves a dot-separated property path into a series of joins and returns the join alias to use when comparing
     * against the field
     *
     * For example, "defaultGroup.label" would result in a join of the "defaultGroup" relationship and would then
     * return an alias like "DefaultGroup.label" that could be used to compare against the label value
     */
    public function resolveProperty($propertyPath): ResolvedProperty
    {
        $entity = $this->getRootEntityNamespace();
        $metadata = $this->getEntityManager()->getClassMetadata($entity);
        $path = explode('.', $propertyPath);
        $property = array_pop($path);

        // Resolve the target before passing the property to buildJoinAlias().
        $joins = [];
        foreach ($path as $association) {
            if (!$metadata->hasAssociation($association)) {
                throw new \ErrorException("Invalid field: could not find $association on $entity");
            }
            $joins[] = [$entity, $association];
            $entity = $metadata->getAssociationTargetClass($association);
            $metadata = $this->getEntityManager()->getClassMetadata($entity);
        }

        $isField = $metadata->hasField($property);
        if (!$isField) {
            if (!$joins) {
                throw new \InvalidArgumentException($entity . ' does not have property "' . $property . '"');
            }
            if (!$metadata->hasAssociation($property)) {
                throw new \ErrorException("Invalid field: could not find $property on $entity");
            }
            $joins[] = [$entity, $property];
        }

        $reflection = MappedProperty::reflect($metadata, $property)
            ?? throw new \LogicException("Cannot reflect mapped property $property on $entity");
        $resolvedProperty = new ResolvedProperty(null, $reflection, $metadata->getTypeOfField($property));

        $alias = $this->getRootAlias();
        foreach ($joins as [$owner, $association]) {
            $joinAlias = $this->buildJoinAlias($owner, $association, $resolvedProperty);
            $this->leftJoin($alias . '.' . $association, $joinAlias);
            $alias = $joinAlias;
        }
        $resolvedProperty->setQueryAlias($isField ? $alias . '.' . $property : $alias);

        return $resolvedProperty;
    }

    protected function buildJoinAlias(string $entityNamespace, string $property, ?ResolvedProperty $resolvedProperty = null): string
    {
        // Remove App\Entity\ prefix to clean things up
        $entityNamespace = ZanString::removePrefix($entityNamespace, '\\');
        $entityNamespace = ZanString::removePrefix($entityNamespace, 'App\Entity\\');

        // Replace any remaining slashes with underscores
        $entityNamespace = str_replace('\\', '_', $entityNamespace);

        // The alias is the namespace, a unique ID, and property
        // Something like: Department1_supervisor
        $joinAlias = sprintf(
            '%s%s_%s',
            $entityNamespace,
            $this->nextResolvedAliasId,
            $property
        );
        $this->nextResolvedAliasId++;

        // If there's a $resolvedProperty update it with this join alias
        if ($resolvedProperty) $resolvedProperty->addJoinAlias($joinAlias);

        return $joinAlias;
    }

    /**
     * Returns a unique parameter name that can be bound in the query without conflicting with other parameters
     */
    public function generateUniqueParameterName($prefix = null): string
    {
        $prefix = $prefix ?? 'value';

        // Replace invalid characters in prefix with an underscore
        $prefix = str_replace('.', '_', $prefix);

        return $prefix . $this->uniqueParamCounter++;
    }

    /**
     * Ensures $name is a unique parameter within the query builder
     *
     * Returns the generated unique $name for use in DQL
     */
    public function setParameterUnique($name, $value): string
    {
        $uniqueName = $this->generateUniqueParameterName($name);
        $this->setParameter($uniqueName, $value);

        return $uniqueName;
    }

    public function getRootEntityNamespace(): string
    {
        $rootEntities = $this->getRootEntities();
        if (count($rootEntities) !== 1) {
            throw new \ErrorException('getRootEntity called on a queryBuilder with ' . count($rootEntities) . ' root entities');
        }

        return $rootEntities[0];
    }

    public function getRootAlias(): string
    {
        $rootAliases = $this->getRootAliases();
        if (count($rootAliases) !== 1) {
            throw new \ErrorException('getRootAlias called on a queryBuilder with ' . count($rootAliases) . ' root aliases');
        }

        return $rootAliases[0];
    }

    /**
     * OVERRIDDEN to prevent duplicate joins
     *
     * Creates and adds a left join over an entity association to the query.
     *
     * The entities in the joined association will be fetched as part of the query
     * result if the alias used for the joined association is placed in the select
     * expressions.
     *
     * <code>
     *     $qb = $em->createQueryBuilder()
     *         ->select('u')
     *         ->from('User', 'u')
     *         ->leftJoin('u.Phonenumbers', 'p', Expr\Join::WITH, 'p.is_primary = 1');
     * </code>
     *
     * @param string                                     $join          The relationship to join.
     * @param string                                     $alias         The alias of the join.
     * @param string|null                                $conditionType The condition type constant. Either ON or WITH.
     * @param string|Expr\Comparison|Expr\Composite|null $condition     The condition for the join.
     * @param string|null                                $indexBy       The index for the join.
     *
     * @return $this
     */
    public function leftJoin($join, $alias, $conditionType = null, $condition = null, $indexBy = null): static
    {
        $joinHash = $join . '-' . $alias;

        if ($this->hasLeftJoin($joinHash)) return $this;

        $this->leftJoinHashes[$joinHash] = true;
        return parent::leftJoin($join, $alias, $conditionType, $condition, $indexBy);
    }

    protected function hasLeftJoin($joinHash)
    {
        return array_key_exists($joinHash, $this->leftJoinHashes);
    }
}
