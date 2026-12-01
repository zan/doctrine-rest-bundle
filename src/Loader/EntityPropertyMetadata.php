<?php


namespace Zan\DoctrineRestBundle\Loader;


use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\ClassMetadata;

class EntityPropertyMetadata
{
    /** @var bool True if the property was found on the entity */
    public $exists = false;

    /** @var string */
    public $name;

    /** @var bool Whether this is a field (as opposed to an association) */
    public $isField;

    /** @var string */
    public $targetEntityClass;

    /** @var array field or association metadata in array form */
    public $doctrineMetadata;

    /**
     * For fields, this is the data type as reported by doctrine
     *
     * todo: associations / arrays
     * @var string
     */
    public $dataType;

    public function __construct(ClassMetadata $entityMetadata, $property)
    {
        $this->name = $property;

        // Check direct entity properties
        if ($entityMetadata->hasField($property)) {
            $this->exists = true;
            $this->doctrineMetadata = (array) $entityMetadata->getFieldMapping($property);
            $this->doctrineMetadata['nullable'] ??= false;
            $this->dataType = $entityMetadata->getTypeOfField($property);
        }

        // Check associations
        if ($entityMetadata->hasAssociation($property)) {
            $this->exists = true;
            $mapping = $entityMetadata->getAssociationMapping($property);
            $this->doctrineMetadata = is_array($mapping) ? $mapping : self::associationToArray($mapping);
            $this->dataType = 'entity';
            $this->targetEntityClass = $entityMetadata->getAssociationTargetClass($property);
        }
    }

    private static function associationToArray(AssociationMapping $mapping): array
    {
        $metadata = $mapping->toArray();
        if (isset($metadata['joinColumns'])) {
            $metadata['joinColumns'] = array_map(static fn ($column) => (array) $column, $metadata['joinColumns']);
        }
        if (isset($metadata['joinTable'])) {
            $metadata['joinTable'] = (array) $metadata['joinTable'];
            foreach (['joinColumns', 'inverseJoinColumns'] as $key) {
                $metadata['joinTable'][$key] = array_map(
                    static fn ($column) => (array) $column,
                    $metadata['joinTable'][$key],
                );
            }
        }

        return $metadata;
    }

    /**
     * Returns true if this property is a "to many" association such as "one to many" or "many to many"
     */
    public function isToManyAssociation()
    {
        return in_array($this->doctrineMetadata['type'] ?? null, [ClassMetadata::ONE_TO_MANY, ClassMetadata::MANY_TO_MANY], true);
    }
}
