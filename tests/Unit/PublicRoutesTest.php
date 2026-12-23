<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\PublicRoutes;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\RouteCollection;

/**
 * The default public site's routes: those switched on, at the configured addresses.
 */
final class PublicRoutesTest extends TestCase
{
    #[Test]
    public function onlyTheRoutesSwitchedOnAreLoaded(): void
    {
        $routes = $this->load(['home' => true, 'pages' => false, 'blog' => true, 'contact' => false]);

        self::assertSame(['site_home', 'site_blog', 'site_blog_category', 'site_post'], array_keys($routes->all()));
    }

    #[Test]
    public function theAddressesUseTheConfiguredWords(): void
    {
        $routes = $this->load(['home' => false, 'pages' => false, 'blog' => true, 'contact' => true], ['blog' => 'journal', 'category' => 'theme', 'contact' => 'ecrire']);

        self::assertSame('/journal', $routes->get('site_blog')?->getPath());
        self::assertSame('/journal/theme/{slug}', $routes->get('site_blog_category')?->getPath());
        self::assertSame('/journal/{slug}', $routes->get('site_post')?->getPath());
        self::assertSame('/ecrire', $routes->get('site_contact')?->getPath());
        self::assertSame(['GET', 'POST'], $routes->get('site_contact')->getMethods());
    }

    #[Test]
    public function thePortfolioHasItsListItsCategoriesAndItsWorks(): void
    {
        $routes = $this->load(['home' => false, 'pages' => false, 'blog' => false, 'contact' => false, 'portfolio' => true], ['blog' => 'blog', 'category' => 'categorie', 'contact' => 'contact', 'portfolio' => 'creations']);

        self::assertSame('/creations', $routes->get('site_portfolio')?->getPath());
        self::assertSame('/creations/categorie/{slug}', $routes->get('site_portfolio_category')?->getPath());
        self::assertSame('/creations/{slug}', $routes->get('site_portfolio_work')?->getPath());
    }

    #[Test]
    public function aPortfolioSectionHasItsOwnPages(): void
    {
        $loader = new PublicRoutes(['home' => false, 'pages' => false, 'blog' => false, 'contact' => false, 'portfolio' => true], ['blog' => 'blog', 'category' => 'categorie', 'contact' => 'contact', 'portfolio' => 'realisations'], ['sketch-book']);
        $routes = $loader->load('.');

        self::assertSame('/realisations', $routes->get('site_portfolio')?->getPath());
        self::assertSame('/sketch-book', $routes->get('site_portfolio_sketch_book')?->getPath());
        self::assertSame('/sketch-book/categorie/{slug}', $routes->get('site_portfolio_sketch_book_category')?->getPath());
        self::assertSame('/sketch-book/{slug}', $routes->get('site_portfolio_sketch_book_work')?->getPath());
        self::assertSame('sketch-book', $routes->get('site_portfolio_sketch_book_work')->getDefault('section'));
        self::assertNull($routes->get('site_portfolio_work')?->getDefault('section'));
    }

    #[Test]
    public function thePagesComeLastAndEveryRouteIsMarkedForTheLanguages(): void
    {
        $routes = $this->load(['home' => true, 'pages' => true, 'blog' => true, 'contact' => true, 'portfolio' => true]);

        $names = array_keys($routes->all());
        self::assertSame('site_page', end($names));
        foreach ($routes->all() as $route) {
            self::assertTrue($route->getOption('ddd_localized'));
        }
    }

    /**
     * @param array{home: bool, pages: bool, blog: bool, contact: bool, portfolio?: bool}  $enabled
     * @param array{blog: string, category: string, contact: string, portfolio?: string} $paths
     */
    private function load(array $enabled, array $paths = ['blog' => 'blog', 'category' => 'category', 'contact' => 'contact']): RouteCollection
    {
        $loader = new PublicRoutes($enabled, $paths);
        self::assertTrue($loader->supports('.', PublicRoutes::TYPE));

        return $loader->load('.', PublicRoutes::TYPE);
    }
}
