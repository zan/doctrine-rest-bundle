<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zan\DoctrineRestBundle\EntityMiddleware\EntityMiddlewareRegistry;
use Zan\DoctrineRestBundle\EntityResultSet\EntityResultSetFactory;
use Zan\DoctrineRestBundle\EntitySerializer\MinimalEntitySerializer;
use Zan\DoctrineRestBundle\Loader\ApiEntityLoader;
use Zan\DoctrineRestBundle\Permissions\PermissionsCalculatorFactory;
use Zan\DoctrineRestBundle\Permissions\PermissionsCalculatorRegistry;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\Item;
use Zan\DoctrineRestBundle\Tests\Fixtures\ItemPermissionsCalculator;

final class BundleTest extends KernelTestCase
{
    public function testKernelBootsAndPublicServicesResolve(): void
    {
        self::bootKernel();
        foreach ([EntityManagerInterface::class, ApiEntityLoader::class, MinimalEntitySerializer::class,
            PermissionsCalculatorFactory::class, PermissionsCalculatorRegistry::class,
            EntityMiddlewareRegistry::class, EntityResultSetFactory::class] as $class) {
            self::assertInstanceOf($class, self::getContainer()->get($class));
        }
        $calculator = self::getContainer()->get(PermissionsCalculatorFactory::class)->getPermissionsCalculator(Item::class);
        self::assertInstanceOf(ItemPermissionsCalculator::class, $calculator);
    }

    public function testRealBundleRoutesResolveToTheControllers(): void
    {
        self::bootKernel();
        $router = self::getContainer()->get('router');
        $route = $router->match('/zan/drest/entity/' . str_replace('\\', '.', Item::class));
        self::assertSame('Zan\\DoctrineRestBundle\\Controller\\EntityDataController::listEntities', $route['_controller']);
        self::assertSame('Zan\\DoctrineRestBundle\\Controller\\LoggedInUserController::getLoggedInUser',
            $router->match('/zan/drest/logged-in-user')['_controller']);
    }
}
