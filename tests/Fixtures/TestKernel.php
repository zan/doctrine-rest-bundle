<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Fixtures;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Zan\DoctrineRestBundle\Permissions\AlwaysAllowsPermissionsCalculator;
use Zan\DoctrineRestBundle\ZanDoctrineRestBundle;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new DoctrineBundle();
        yield new ZanDoctrineRestBundle();
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 2);
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'bundle-test-secret',
            'test' => true,
            'router' => ['utf8' => true],
            'http_method_override' => false,
            'handle_all_throwables' => true,
        ]);
        $container->extension('security', [
            'providers' => ['users' => ['memory' => null]],
            'firewalls' => ['main' => ['pattern' => '^/', 'provider' => 'users']],
        ]);
        $container->extension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
            'orm' => [
                'auto_generate_proxy_classes' => true,
                'mappings' => [
                    'ZanDoctrineRestBundle' => ['type' => 'attribute', 'is_bundle' => true],
                    'Fixtures' => [
                        'type' => 'attribute',
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => __NAMESPACE__ . '\\Entity',
                        'is_bundle' => false,
                    ],
                ],
            ],
        ]);
        $container->services()->set(ItemPermissionsCalculator::class)
            ->tag('zan.permissions_calculator');
        $container->services()->set(AlwaysAllowsPermissionsCalculator::class)
            ->tag('zan.permissions_calculator');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@ZanDoctrineRestBundle/Resources/config/routing.yaml');
    }
}
