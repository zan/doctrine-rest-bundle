<?php


namespace Zan\DoctrineRestBundle\Annotation;


/**
 * Indicates that this field is a human-readable unique ID that is designed for public use
 *
 * This is in contrast to an integer ID used internally by the database
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
class PublicId
{

}
