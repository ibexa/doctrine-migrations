<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaMigrationTag;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaOnlyDependencyFactory;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaOnlyMigrationsRepository;
use Ibexa\Contracts\DoctrineSchema\Builder\SchemaBuilderInterface;
use Ibexa\Tests\Integration\DoctrineMigrations\Fixtures\IntegrationTestMigration;
use Ibexa\Tests\Integration\DoctrineMigrations\Fixtures\NothingToDoMigration;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set('doctrine.migrations.connection', Connection::class)
        ->factory([DriverManager::class, 'getConnection'])
        ->args([['driver' => 'pdo_sqlite', 'memory' => true]]);

    $services->set('ibexa.persistence.connection', Connection::class)
        ->factory([DriverManager::class, 'getConnection'])
        ->args([['driver' => 'pdo_sqlite', 'memory' => true]]);
    $services->alias(Connection::class, 'ibexa.persistence.connection');

    $services->set('doctrine.migrations.dependency_factory', DependencyFactory::class)
        ->factory([DependencyFactory::class, 'fromConnection'])
        ->args([
            inline_service(ConfigurationArray::class)->args([[]]),
            inline_service(ExistingConnection::class)->args([service('doctrine.migrations.connection')]),
        ]);

    $services->set('doctrine.migrations.logger', NullLogger::class);

    $services->set(IntegrationTestMigration::class)
        ->autowire()
        ->tag(IbexaMigrationTag::TAG);
    $services->set(NothingToDoMigration::class)
        ->autowire()
        ->tag(IbexaMigrationTag::TAG);

    $services->alias('test.' . IbexaOnlyMigrationsRepository::SERVICE_ID, IbexaOnlyMigrationsRepository::SERVICE_ID)
        ->public();
    $services->alias('test.' . IbexaOnlyDependencyFactory::SERVICE_ID, IbexaOnlyDependencyFactory::SERVICE_ID)
        ->public();
    $services->alias('test.ibexa.persistence.connection', 'ibexa.persistence.connection')
        ->public();
    $services->alias('test.' . SchemaBuilderInterface::class, SchemaBuilderInterface::class)
        ->public();
};
