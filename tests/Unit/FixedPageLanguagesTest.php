<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\FixedPageLanguages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\PublishedContentInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class FixedPageLanguagesTest extends TestCase
{
    #[Test]
    public function aLanguageIsOfferedOnceSomethingItShowsIsPublished(): void
    {
        $languages = self::languages(['posts' => ['fr', 'en'], 'reviews' => ['fr']]);

        self::assertSame(['fr', 'en'], $languages->of('home'));
        self::assertSame(['fr'], $languages->of('reviews'));
        self::assertSame(['fr' => '/fr/home', 'en' => '/en/home'], $languages->alternates('home'));
        self::assertSame([], $languages->alternates('reviews'));
    }

    #[Test]
    public function anUndeclaredRouteIsOfferedInEveryLanguage(): void
    {
        $languages = self::languages(['posts' => [], 'reviews' => []]);

        self::assertFalse($languages->covers('contact'));
        self::assertTrue($languages->isOffered('contact', LocaleVO::fromString('es')));
        self::assertSame(['fr'], $languages->of('home'));
    }

    #[Test]
    public function anUnknownKindIsAConfigurationError(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"posts"');
        self::languages(['reviews' => []])->of('home');
    }

    /**
     * @param array<string, list<string>> $published kind => the languages something is published in
     */
    private static function languages(array $published): FixedPageLanguages
    {
        $contents = [];
        foreach ($published as $kind => $locales) {
            $contents[] = new class($kind, $locales) implements PublishedContentInterface {
                /**
                 * @param list<string> $locales
                 */
                public function __construct(private string $kind, private array $locales)
                {
                }

                public function kind(): string
                {
                    return $this->kind;
                }

                public function hasPublishedIn(LocaleVO $locale): bool
                {
                    return \in_array($locale->value(), $this->locales, true);
                }
            };
        }
        $urls = self::createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(static fn (string $route, array $parameters): string => '/' . (is_string($parameters['_locale'] ?? null) ? $parameters['_locale'] : '') . '/' . $route);
        $locales = new ConfiguredLocales(['fr', 'en', 'es'], 'fr');

        return new FixedPageLanguages(['home' => ['reviews', 'posts'], 'reviews' => ['reviews']], $contents, new LocalizedUrls($urls, $locales), $locales);
    }
}
