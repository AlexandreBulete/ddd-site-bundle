<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Integration;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteSettingsRepository;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteTranslationRepository;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SiteRepositoriesTest extends TestCase
{
    #[Test]
    public function theMigratedSchemaIsTheMappedSchema(): void
    {
        $em = SiteDatabase::migrated();

        self::assertSame([], (new SchemaTool($em))->getUpdateSchemaSql($em->getMetadataFactory()->getAllMetadata()));
        $em->getConnection()->close();
    }

    #[Test]
    public function theSettingsComeBackAsSaved(): void
    {
        $em = SiteDatabase::migrated();
        $repository = new DoctrineSiteSettingsRepository($em, self::publisher(), 'Fresh site');

        $settings = $repository->get();
        self::assertSame('Fresh site', $settings->identity->name);

        $at = new \DateTimeImmutable('2026-12-14 10:00:00');
        $settings->rename(new SiteIdentity('Renamed', 'A tagline'), new SiteFields(['since' => '2019', 'instagram' => 'some.account']), $at);
        $settings->rewrite(new SiteTexts(['heroTitle' => 'Bienvenue « ici »', 'footerText' => '']), $at);
        $settings->changeLogo(LogoId::fromString('0193c0de-0000-7000-8000-000000000001'), $at);
        $repository->save($settings);
        $em->clear();

        $saved = $repository->get();
        self::assertSame('Renamed', $saved->identity->name);
        self::assertSame('A tagline', $saved->identity->tagline);
        self::assertSame(['instagram' => 'some.account', 'since' => '2019'], $saved->fields->toArray());
        self::assertSame('Bienvenue « ici »', $saved->texts->get('heroTitle'));
        self::assertSame('0193c0de-0000-7000-8000-000000000001', (string) $saved->logo);
        $em->getConnection()->close();
    }

    #[Test]
    public function aTranslationComesBackAsSaved(): void
    {
        $em = SiteDatabase::migrated();
        $repository = new DoctrineSiteTranslationRepository($em, self::publisher());
        $en = LocaleVO::fromString('en');

        self::assertNull($repository->find($en));
        $repository->save(SiteTranslation::write($en, 'A tagline', new SiteTexts(['heroTitle' => 'Welcome']), new \DateTimeImmutable()));
        $em->clear();

        $saved = $repository->find($en);
        self::assertNotNull($saved);
        self::assertSame('A tagline', $saved->tagline);
        self::assertSame('Welcome', $saved->texts->get('heroTitle'));
        self::assertCount(1, $repository->all());
        $em->getConnection()->close();
    }

    private static function publisher(): DomainEventPublisherInterface
    {
        return new class implements DomainEventPublisherInterface {
            public function publishAll(iterable $events): void
            {
            }
        };
    }
}
