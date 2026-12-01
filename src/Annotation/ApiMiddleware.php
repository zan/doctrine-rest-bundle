<?php

namespace Zan\DoctrineRestBundle\Annotation;

/**
 * Specifies an array of middleware to call (in the specified order) when interacting with this entity through the API
 */
#[\Attribute]
class ApiMiddleware
{
    /** @var string[] */
    private $middlewares;

    /**
     * @param string[]|string $args
     */
    public function __construct($args)
    {
        // Also accept the middleware list under the 'value' key for existing callers.
        $values = $args['value'] ?? $args;

        if (!is_array($values)) $values = [ $values ];

        $this->middlewares = $values;
    }

    public function getMiddlewares()
    {
        return $this->middlewares;
    }
}
