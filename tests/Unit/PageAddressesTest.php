<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Placement;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\PublicPage;
use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Excerpt;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class PageAddressesTest extends TestCase
{
    #[Test]
    public function aPageLivesAtThePageRoute(): void
    {
        self::assertSame('/en/p/legal', self::addresses()->of(self::page('legal', null), 'en'));
    }

    #[Test]
    public function aPlacedPageLivesAtItsOwnRoute(): void
    {
        $addresses = self::addresses();
        $page = self::page('who-am-i', 'about');

        self::assertTrue($addresses->isPlaced($page));
        self::assertSame('/en/about', $addresses->of($page, 'en'));
    }

    #[Test]
    public function aPlacementWithoutARouteIsAPlainPage(): void
    {
        self::assertFalse(self::addresses()->isPlaced(self::page('legal', 'footer')));
    }

    #[Test]
    public function anExcerptCutsOnAWord(): void
    {
        self::assertSame('Read slowly, and…', Excerpt::of("Read  slowly,\nand then again", 17));
        self::assertSame('Short', Excerpt::of(' Short '));
    }

    private static function addresses(): PageAddresses
    {
        $urls = self::createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(static function (string $route, array $parameters): string {
            $locale = $parameters['_locale'] ?? 'fr';
            self::assertIsString($locale);
            $slug = $parameters['slug'] ?? null;

            return '/' . $locale . ('page' === $route && is_string($slug) ? '/p/' . $slug : '/' . $route);
        });
        $locales = new ConfiguredLocales(['fr', 'en'], 'fr');

        return new PageAddresses(new PublicPage($urls, $locales, 'page'), new LocalizedUrls($urls, $locales), ['about' => 'about']);
    }

    private static function page(string $slug, ?string $placement): Page
    {
        $page = Page::create(PageId::generate(), 'A page', Slug::fromString($slug), 'Text.', new \DateTimeImmutable(), LocaleVO::fromString('en'));
        $page->place(null === $placement ? null : Placement::fromString($placement));

        return $page;
    }
}
