<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddSiteBundle\Domain\Event\SiteRenamed;
use AlexandreBulete\DddSiteBundle\Domain\Event\SiteTextsRewritten;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SiteSettingsTest extends TestCase
{
    #[Test]
    public function aSiteStartsWithItsDefaultNameAndNothingElse(): void
    {
        $settings = SiteSettings::defaults('My site');

        self::assertSame('My site', $settings->identity->name);
        self::assertSame('', $settings->identity->tagline);
        self::assertSame([], $settings->fields->toArray());
        self::assertSame([], $settings->texts->toArray());
    }

    #[Test]
    public function changingAFieldAloneIsARename(): void
    {
        $settings = SiteSettings::defaults('My site');
        $settings->releaseEvents();

        $settings->rename(new SiteIdentity('My site'), new SiteFields(['since' => '2019']), new \DateTimeImmutable());

        self::assertSame('2019', $settings->fields->get('since'));
        self::assertEquals([new SiteRenamed()], $settings->releaseEvents());
    }

    #[Test]
    public function nothingChangedRecordsNothing(): void
    {
        $settings = SiteSettings::defaults('My site');
        $settings->releaseEvents();

        $settings->rename(new SiteIdentity(' My site '), new SiteFields(), new \DateTimeImmutable());
        $settings->rewrite(new SiteTexts(['heroTitle' => '  ']), new \DateTimeImmutable());

        self::assertSame([], $settings->releaseEvents());
    }

    #[Test]
    public function rewritingTheTextsKeepsThemTrimmed(): void
    {
        $settings = SiteSettings::defaults('My site');
        $settings->rewrite(new SiteTexts(['heroTitle' => ' Welcome ']), new \DateTimeImmutable());

        self::assertSame('Welcome', $settings->texts->get('heroTitle'));
        self::assertSame('', $settings->texts->get('heroLead'));
        self::assertContainsOnlyInstancesOf(SiteTextsRewritten::class, array_slice($settings->releaseEvents(), -1));
    }

    #[Test]
    public function aNameIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SiteIdentity('  ');
    }
}
