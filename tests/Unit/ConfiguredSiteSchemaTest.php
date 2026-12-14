<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConfiguredSiteSchemaTest extends TestCase
{
    #[Test]
    public function aDeclaredTextWithinItsLengthPasses(): void
    {
        $this->expectNotToPerformAssertions();
        self::schema()->assertTexts(new SiteTexts(['heroTitle' => 'Welcome']));
    }

    #[Test]
    public function anUndeclaredTextIsRefused(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('"footer"');
        self::schema()->assertTexts(new SiteTexts(['footer' => 'Bye']));
    }

    #[Test]
    public function aTextLongerThanDeclaredIsRefused(): void
    {
        $this->expectException(\DomainException::class);
        self::schema()->assertTexts(new SiteTexts(['heroTitle' => str_repeat('a', 21)]));
    }

    #[Test]
    public function fieldsAreNormalizedByType(): void
    {
        $fields = self::schema()->normalizeFields(new SiteFields([
            'since' => ' 2019 ',
            'instagram' => 'https://www.instagram.com/some.account/',
            'website' => 'https://example.com',
        ]));

        self::assertSame(['instagram' => 'some.account', 'since' => '2019', 'website' => 'https://example.com'], $fields->toArray());
        self::assertSame('some.account', self::schema()->normalizeFields(new SiteFields(['instagram' => '@some.account']))->get('instagram'));
    }

    #[Test]
    public function anEmptyFieldIsAbsent(): void
    {
        self::assertSame([], self::schema()->normalizeFields(new SiteFields(['since' => '', 'instagram' => null]))->toArray());
    }

    #[Test]
    public function aNumberOutOfItsRangeIsRefused(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('from 1900 to 2100');
        self::schema()->normalizeFields(new SiteFields(['since' => '1850']));
    }

    #[Test]
    public function aHandleOfAnotherNetworkIsRefused(): void
    {
        $this->expectException(\DomainException::class);
        self::schema()->normalizeFields(new SiteFields(['instagram' => 'https://example.com/some.account']));
    }

    #[Test]
    public function anUndeclaredFieldIsRefused(): void
    {
        $this->expectException(\DomainException::class);
        self::schema()->normalizeFields(new SiteFields(['phone' => '0102030405']));
    }

    private static function schema(): ConfiguredSiteSchema
    {
        return new ConfiguredSiteSchema(
            texts: ['heroTitle' => ['label' => 'Headline', 'help' => null, 'about' => null, 'section' => 'home', 'rows' => 1, 'max' => 20]],
            fields: [
                'since' => ['label' => 'Since', 'help' => null, 'section' => 'identity', 'type' => 'integer', 'min' => 1900, 'max' => 2100, 'host' => null],
                'instagram' => ['label' => 'Instagram', 'help' => null, 'section' => 'identity', 'type' => 'handle', 'min' => null, 'max' => null, 'host' => 'instagram.com'],
                'website' => ['label' => 'Website', 'help' => null, 'section' => 'identity', 'type' => 'url', 'min' => null, 'max' => null, 'host' => null],
            ],
        );
    }
}
