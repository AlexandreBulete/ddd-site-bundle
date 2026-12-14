<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Migrations;

use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Site: its name, tagline, logo, fields and texts, and its words in its other languages.';
    }

    public function up(Schema $schema): void
    {
        $profile = $schema->createTable('site_profile');
        $profile->addColumn('settings_key', Types::STRING, ['length' => 30]);
        $profile->addColumn('name', Types::STRING, ['length' => 80]);
        $profile->addColumn('tagline', Types::STRING, ['length' => 120]);
        $profile->addColumn('fields', Types::JSON);
        $profile->addColumn('texts', Types::JSON);
        $profile->addColumn('logo_id', Types::GUID, ['notnull' => false]);
        $profile->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $profile->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('settings_key')->create());

        $translation = $schema->createTable('site_profile_translation');
        $translation->addColumn('locale', Types::STRING, ['length' => 12]);
        $translation->addColumn('tagline', Types::STRING, ['length' => 120]);
        $translation->addColumn('texts', Types::JSON);
        $translation->addColumn('updated_at', Types::DATETIME_IMMUTABLE);
        $translation->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('locale')->create());
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('site_profile_translation');
        $schema->dropTable('site_profile');
    }
}
