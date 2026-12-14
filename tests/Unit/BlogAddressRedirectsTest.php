<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddBlogBundle\Domain\Event\PostSlugChanged;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddSeoBundle\Application\Command\AddRedirect\AddRedirectCommand;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\AddressRedirects;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog\BlogAddressRedirects;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A content that changes address is redirected within its own language.
 */
final class BlogAddressRedirectsTest extends TestCase
{
    #[Test]
    public function anEnglishPostIsRedirectedInEnglish(): void
    {
        $redirect = self::redirectFor(['fr', 'en'], new PostSlugChanged('id', 'reading', 'read', 'en'));

        self::assertSame('/en/blog/read', $redirect->source->path);
        self::assertSame('/en/blog/reading', $redirect->target->url);
    }

    #[Test]
    public function aSiteInOneLanguageKeepsItsAddressesBare(): void
    {
        $redirect = self::redirectFor(['fr'], new PostSlugChanged('id', 'lire-lentement', 'lire', 'fr'));

        self::assertSame('/blog/lire', $redirect->source->path);
        self::assertSame('/blog/lire-lentement', $redirect->target->url);
    }

    /**
     * @param list<string> $enabled
     */
    private static function redirectFor(array $enabled, PostSlugChanged $event): AddRedirectCommand
    {
        // Localized routes prefix the other languages; on a site in one language, routes are plain and would take "_locale" as a query.
        $urls = self::createStub(UrlGeneratorInterface::class);
        $localized = \count($enabled) > 1;
        $urls->method('generate')->willReturnCallback(static function (string $route, array $parameters) use ($localized): string {
            $slug = $parameters['slug'] ?? null;
            $locale = $parameters['_locale'] ?? null;
            self::assertIsString($slug);
            if (null === $locale) {
                return '/blog/' . $slug;
            }
            self::assertIsString($locale);
            if (!$localized) {
                return '/blog/' . $slug . '?_locale=' . $locale;
            }

            return ('fr' === $locale ? '' : '/' . $locale).'/blog/' . $slug;
        });

        $dispatched = [];
        $bus = self::createStub(CommandBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static function (CommandInterface $command) use (&$dispatched): null {
            $dispatched[] = $command;

            return null;
        });

        (new BlogAddressRedirects(new AddressRedirects($bus), new PublicPages($urls, ['post' => 'post'], new ConfiguredLocales($enabled, 'fr'))))->onPost($event);

        self::assertCount(1, $dispatched);
        self::assertInstanceOf(AddRedirectCommand::class, $dispatched[0]);

        return $dispatched[0];
    }

    #[Test]
    public function anUnchangedAddressIsNotRedirected(): void
    {
        $bus = self::createMock(CommandBusInterface::class);
        $bus->expects(self::never())->method('dispatch');

        (new AddressRedirects($bus))->move('/blog/read', '/blog/read');
        (new AddressRedirects($bus))->move(null, '/blog/read');
    }
}
