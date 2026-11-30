<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DoctrineMigrations;

use Doctrine\DBAL\Connection;
use Ibexa\Contracts\DoctrineSchema\Builder\SchemaBuilderInterface;
use Ibexa\Contracts\Test\Core\Schema\AbstractSchemaAlignmentTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Checks that the schema alignment test leaves out what the Ibexa migrations create on the Ibexa connection.
 */
final class SchemaAlignmentTest extends AbstractSchemaAlignmentTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        $this->migrate();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        restore_exception_handler();
    }

    protected function getDatabaseConnection(): Connection
    {
        $connection = self::getContainer()->get('test.ibexa.persistence.connection');
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }

    protected function getSchemaBuilder(): SchemaBuilderInterface
    {
        $schemaBuilder = self::getContainer()->get('test.' . SchemaBuilderInterface::class);
        self::assertInstanceOf(SchemaBuilderInterface::class, $schemaBuilder);

        return $schemaBuilder;
    }

    private function migrate(): void
    {
        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();

        $exitCode = $application->run(
            new ArrayInput(['command' => 'ibexa:doctrine:migrations:migrate', '--no-interaction' => true]),
            $output
        );

        self::assertSame(0, $exitCode, $output->fetch());
    }
}
