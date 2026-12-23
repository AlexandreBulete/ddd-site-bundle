<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategorySlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkSlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSeoBundle\Application\Command\AddRedirect\AddRedirectCommand;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\AddressRedirects;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Portfolio\PortfolioAddressRedirects;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A work or a portfolio category that changes address is redirected within
 * its own language.
 */
final class PortfolioAddressRedirectsTest extends TestCase
{
    #[Test]
    public function aSpanishWorkIsRedirectedInSpanish(): void
    {
        $redirects = self::redirects(static fn (PortfolioAddressRedirects $listener) => $listener->onWork(new WorkSlugChanged('id', 'la-tormenta', 'tormenta', 'es')));

        self::assertSame('/es/portfolio/tormenta', $redirects[0]->source->path);
        self::assertSame('/es/portfolio/la-tormenta', $redirects[0]->target->url);
    }

    #[Test]
    public function aCategoryIsRedirectedUnderItsOwnAddress(): void
    {
        $redirects = self::redirects(static fn (PortfolioAddressRedirects $listener) => $listener->onCategory(new CategorySlugChanged('id', 'peinture', 'peintures', 'fr')));

        self::assertSame('/portfolio/category/peintures', $redirects[0]->source->path);
        self::assertSame('/portfolio/category/peinture', $redirects[0]->target->url);
    }

    /**
     * @param \Closure(PortfolioAddressRedirects): void $act
     *
     * @return list<AddRedirectCommand>
     */
    private static function redirects(\Closure $act): array
    {
        $urls = self::createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(static function (string $route, array $parameters): string {
            $slug = $parameters['slug'] ?? null;
            $locale = $parameters['_locale'] ?? 'fr';
            self::assertIsString($slug);
            self::assertIsString($locale);

            return ('fr' === $locale ? '' : '/' . $locale) . ('category' === $route ? '/portfolio/category/' : '/portfolio/') . $slug;
        });

        $dispatched = [];
        $bus = self::createStub(CommandBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static function (CommandInterface $command) use (&$dispatched): null {
            $dispatched[] = $command;

            return null;
        });

        $act(new PortfolioAddressRedirects(new AddressRedirects($bus), new PublicPages($urls, new ConfiguredLocales(['fr', 'es'], 'fr'), ['work' => 'work', 'category' => 'category']), self::createStub(WorkRepositoryInterface::class), self::createStub(CategoryRepositoryInterface::class)));

        self::assertCount(1, $dispatched);
        self::assertContainsOnlyInstancesOf(AddRedirectCommand::class, $dispatched);

        /** @var list<AddRedirectCommand> $dispatched */
        return $dispatched;
    }
}
