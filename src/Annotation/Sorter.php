<?php


namespace Zan\DoctrineRestBundle\Annotation;


/**
 * Allows configuring how this field is sorted when retrieved from the database
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
class Sorter
{
    const STRATEGY_DEFAULT  = 'DEFAULT';    // Default sort as implemented by the database
    const STRATEGY_NATURAL  = 'NATURAL';    // Natural sorting, ie. alphanumeric values will sort correctly

    private string $strategy;

    public function __construct($strategy = self::STRATEGY_NATURAL)
    {
        $this->strategy = $strategy;
    }

    public function getStrategy(): string
    {
        return $this->strategy;
    }
}
