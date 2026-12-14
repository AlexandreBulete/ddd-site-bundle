<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Integration;

use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Migrations\Version20261214100000;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LogoIdType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteFieldsType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteTextsType;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Doctrine\ORM\ORMSetup;
use Psr\Log\NullLogger;

/**
 * An entity manager on a database migrated by the bundle's own migrations:
 * SQLite in memory, or DDD_TEST_DATABASE_URL (PostgreSQL, MySQL in CI).
 */
final class SiteDatabase
{
    public static function migrated(): EntityManagerInterface
    {
        foreach ([LogoIdType::NAME => LogoIdType::class, LocaleType::NAME => LocaleType::class, SiteFieldsType::NAME => SiteFieldsType::class, SiteTextsType::NAME => SiteTextsType::class] as $name => $class) {
            if (!Type::hasType($name)) {
                Type::addType($name, $class);
            }
        }

        $mapping = dirname(__DIR__, 2) . '/src/Infrastructure/Doctrine/Mapping';
        $config = ORMSetup::createConfiguration(true);
        $config->setMetadataDriverImpl(new SimplifiedXmlDriver([
            $mapping . '/Model' => 'AlexandreBulete\DddSiteBundle\Domain\Model',
            $mapping . '/ValueObject' => 'AlexandreBulete\DddSiteBundle\Domain\ValueObject',
        ]));
        $config->enableNativeLazyObjects(true);
        $config->setSchemaAssetsFilter(static fn (string $asset): bool => str_starts_with($asset, 'site_profile'));

        $connection = self::connect($config);
        $schemaManager = $connection->createSchemaManager();
        foreach ($schemaManager->listTableNames() as $table) {
            $schemaManager->dropTable($table);
        }

        // What `doctrine:migrations:migrate` does for a Schema API migration.
        $from = $schemaManager->introspectSchema();
        $to = clone $from;
        (new Version20261214100000($connection, new NullLogger()))->up($to);
        foreach ($connection->getDatabasePlatform()->getAlterSchemaSQL($schemaManager->createComparator()->compareSchemas($from, $to)) as $sql) {
            $connection->executeStatement($sql);
        }

        return new EntityManager($connection, $config);
    }

    private static function connect(Configuration $config): Connection
    {
        $url = getenv('DDD_TEST_DATABASE_URL');
        $params = (new DsnParser([
            'pdo-sqlite' => 'pdo_sqlite',
            'postgresql' => 'pdo_pgsql',
            'mysql' => 'pdo_mysql',
        ]))->parse(is_string($url) && $url !== '' ? $url : 'pdo-sqlite:///:memory:');

        return DriverManager::getConnection($params, $config);
    }
}
