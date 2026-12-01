<?php

namespace Zan\DoctrineRestBundle\ORM;

use Doctrine\ORM\Mapping\ClassMetadata;
use ReflectionProperty;

/** @internal */
final class MappedProperty
{
    public static function reflect(ClassMetadata $metadata, string $fieldName): ?ReflectionProperty
    {
        if (method_exists($metadata, 'getPropertyAccessor')) {
            return $metadata->getPropertyAccessor($fieldName)?->getUnderlyingReflector();
        }

        return $metadata->getReflectionProperty($fieldName);
    }
}
