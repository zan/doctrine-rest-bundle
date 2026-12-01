<?php


namespace Zan\DoctrineRestBundle\EntitySerializer;


use Symfony\Component\HttpFoundation\Request;
use Zan\CommonBundle\Util\RequestUtils;
use Zan\CommonBundle\Util\ZanArray;
use Zan\CommonBundle\Util\ZanObject;
use Zan\CommonBundle\Util\ZanString;
use Zan\DoctrineRestBundle\Annotation\ApiEnabled;
use Zan\DoctrineRestBundle\EntitySerializer\FieldMap;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Zan\DoctrineRestBundle\ORM\MappedProperty;

class MinimalEntitySerializer
{
    /** @var EntityManager */
    protected $em;

    protected static $propertyAvailableForSerializationCache = [];

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function getSerializationMapFromRequest(Request $request): array
    {
        if ($request->query->has('responseFields')) {
            $params = RequestUtils::getParameters($request);
            return ZanArray::createFromString($params['responseFields']);
        }

        return [];
    }

    public function serialize($entities, array $serializationMap = []): array
    {
        // If true, this method was called with an array of entities and should return an array response
        // todo: separate method to serialize an array of entities?
        $isArrayCall = true;

        // Ensure we're always working with an array of entities to support one or more
        if (!is_array($entities)) {
            $entities = [ $entities ];
            $isArrayCall = false;
        }

        $serialized = [];
        foreach ($entities as $entity) {
            $fieldMap = new FieldMap($serializationMap);
            $metadata = $this->em->getClassMetadata(get_class($entity));

            $serialized[] = $this->recursiveSerialize($entity, $fieldMap, '', $metadata);
        }

        return $isArrayCall ? $serialized : $serialized[0];
    }

    protected function recursiveSerialize($entity, FieldMap $fieldMap, $parentPath, ClassMetadata $metadata)
    {
        $serialized = [];

        // Serialize properties first
        foreach ($metadata->getFieldNames() as $propertyName) {
            // If recursing, ignore fields that don't match the map
            if ($parentPath && !$fieldMap->contains($parentPath)) continue;

            // Ignore properties that aren't exposed to the serializer
            if (!$this->propertyAvailableForSerialization($entity, $propertyName)) continue;

            $value = $this->getSerializedPropertyValue($entity, $propertyName);

            // Do not send null values
            if (null === $value) continue;

            $serialized[$propertyName] = $value;
        }

        // Add relationships
        foreach ($metadata->getAssociationNames() as $propertyName) {
            // Ignore properties that aren't exposed to the serializer
            if (!$this->propertyAvailableForSerialization($entity, $propertyName)) continue;

            $checkPath = $parentPath . $propertyName;
            if ($metadata->isSingleValuedAssociation($propertyName) && !$fieldMap->contains($checkPath)) {
                $related = ZanObject::getPropertyValue($entity, $propertyName, true);
                if ($related !== null) {
                    $serialized[$propertyName] = $related->getId();
                }
                continue;
            }

            if (!$fieldMap->contains($checkPath)) continue;

            $associationMetadata = $this->em->getClassMetadata($metadata->getAssociationTargetClass($propertyName));
            $related = ZanObject::getPropertyValue($entity, $propertyName, true);
            if ($metadata->isCollectionValuedAssociation($propertyName)) {
                $serialized[$propertyName] = [];
                foreach ($related as $record) {
                    $serialized[$propertyName][] = $this->recursiveSerialize($record, $fieldMap, $checkPath . '.', $associationMetadata);
                }
            } elseif ($related !== null) {
                $serialized[$propertyName] = $this->recursiveSerialize($related, $fieldMap, $checkPath . '.', $associationMetadata);
            }
        }

        // virtual properties such as methods that expose data
        foreach (ZanObject::getMethods($entity) as $method) {
            // todo: support customizing this
            $propertyName = lcfirst(ZanString::removePrefix($method->getName(), 'get'));

            // todo: need to check if this is in the field map, should not include by default
            $checkPath = $parentPath . $propertyName;
            //dump("Checking for: ", $checkPath);
            if (!$fieldMap->contains($checkPath)) continue;

            if (!$this->isMethodExposed($method)) continue;

            $value = $this->getSerializedMethodValue($entity, $method);

            $serialized[$propertyName] = $value;
        }

        return $serialized;
    }

    /**
     * todo: enable caching
     */
    protected function isMethodExposed(\ReflectionMethod $method): bool
    {
        // Only consider public methods
        if (!$method->isPublic()) return false;

        // Check ApiEnabled attribute
        $apiEnabledAttributes = $method->getAttributes(ApiEnabled::class);
        if ($apiEnabledAttributes) return true;

        return false;
    }

    protected function getSerializedMethodValue($entity, \ReflectionMethod $method)
    {
        $value = $method->invoke($entity);

        return $this->getSerializedValue($value);
    }

    protected function getSerializedPropertyValue($entity, $property)
    {
        $value = ZanObject::getPropertyValue($entity, $property, true);

        return $this->getSerializedValue($value);
    }

    protected function getSerializedValue($rawValue)
    {
        if ($rawValue instanceof \DateTimeInterface) {
            return $rawValue->format(DATE_ATOM);
        }

        return $rawValue;
    }

    protected function propertyAvailableForSerialization($entity, $property): bool
    {
        $cacheKey = sprintf('%s::%s', get_class($entity), $property);

        if (array_key_exists($cacheKey, static::$propertyAvailableForSerializationCache)) {
            return static::$propertyAvailableForSerializationCache[$cacheKey];
        }

        $metadata = $this->em->getClassMetadata(get_class($entity));

        $reflection = MappedProperty::reflect($metadata, $property);
        return static::$propertyAvailableForSerializationCache[$cacheKey] = !empty($reflection?->getAttributes(ApiEnabled::class));
    }
}
