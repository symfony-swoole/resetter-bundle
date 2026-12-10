<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    // DoctrineBundle 2.x (PHP 8.3 with Symfony 7.4) still has the controller resolver's auto mapping on by default,
    // and it does not know the schema editor option; 3.x only accepts the former turned off and deprecates it.
    $isDoctrineBundle3 = version_compare(
        (string) InstalledVersions::getVersion('doctrine/doctrine-bundle'),
        '3.0.0',
        '>=',
    );
    $controllerResolver = $isDoctrineBundle3 ? [] : ['controller_resolver' => ['auto_mapping' => false]];
    $entityManagerDefaults = $isDoctrineBundle3 ? ['use_schema_editor_api' => true] : [];

    $containerConfigurator->extension('doctrine', [
        'dbal' => [
            'default_connection' => 'default',
            'connections' => [
                'default' => [
                    'driver' => 'pdo_sqlite',
                    'charset' => 'utf8',
                    'path' => '%kernel.project_dir%/data/sqlite_default.db',
                    'logging' => true,
                ],
                'excluded' => [
                    'driver' => 'pdo_sqlite',
                    'charset' => 'utf8',
                    'path' => '%kernel.project_dir%/data/sqlite_excluded.db',
                    'logging' => true,
                ],
            ],
        ],
        'orm' => [
            'default_entity_manager' => 'default',
            ...$controllerResolver,
            'entity_managers' => [
                'default' => [
                    ...$entityManagerDefaults,
                    'connection' => 'default',
                    'auto_mapping' => true,
                    'mappings' => [
                        'Entity' => [
                            'is_bundle' => false,
                            'type' => 'attribute',
                            'dir' => '%kernel.project_dir%/HttpRequestLifecycleTest/Entity',
                            'prefix' => 'SwooleBundle\ResetterBundle\Tests\Functional\app\HttpRequestLifecycleTest\Entity', // phpcs:ignore
                        ],
                    ],
                ],
                'excluded' => [
                    ...$entityManagerDefaults,
                    'connection' => 'excluded',
                    'mappings' => [
                        'ExcludedEntity' => [
                            'is_bundle' => false,
                            'type' => 'attribute',
                            'dir' => '%kernel.project_dir%/HttpRequestLifecycleTest/ExcludedEntity',
                            'prefix' => 'SwooleBundle\ResetterBundle\Tests\Functional\app\HttpRequestLifecycleTest\ExcludedEntity', // phpcs:ignore
                        ],
                    ],
                ],
            ],
        ],
    ]);
};
