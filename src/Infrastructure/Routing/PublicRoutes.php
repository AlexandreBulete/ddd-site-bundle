<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Routing;

use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\BlogController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\ContactController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\HomeController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\PageController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\PortfolioController;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * The routes of the default public site (`ddd_site.public`), those switched
 * on and whose package is installed. Imported by the application:
 * `{resource: ., type: ddd_site}`. Marked for the site's languages: the
 * default one at the root, the others prefixed (/en/blog).
 */
final class PublicRoutes extends Loader
{
    public const string TYPE = 'ddd_site';
    public const string SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /**
     * @param array{home: bool, pages: bool, blog: bool, contact: bool, portfolio?: bool}  $enabled
     * @param array{blog: string, category: string, contact: string, portfolio?: string} $paths
     */
    public function __construct(
        private readonly array $enabled,
        private readonly array $paths,
    ) {
        parent::__construct();
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return self::TYPE === $type;
    }

    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $routes = new RouteCollection();
        if ($this->enabled['home']) {
            $routes->add('site_home', self::route('/', HomeController::class));
        }
        if ($this->enabled['blog']) {
            $blog = '/' . $this->paths['blog'];
            $routes->add('site_blog', self::route($blog, BlogController::class . '::index'));
            $routes->add('site_blog_category', self::route($blog . '/' . $this->paths['category'] . '/{slug}', BlogController::class . '::category', ['slug' => self::SLUG]));
            $routes->add('site_post', self::route($blog . '/{slug}', BlogController::class . '::show', ['slug' => self::SLUG]));
        }
        if ($this->enabled['portfolio'] ?? false) {
            $portfolio = '/' . ($this->paths['portfolio'] ?? 'portfolio');
            $routes->add('site_portfolio', self::route($portfolio, PortfolioController::class . '::index'));
            $routes->add('site_portfolio_category', self::route($portfolio . '/' . $this->paths['category'] . '/{slug}', PortfolioController::class . '::category', ['slug' => self::SLUG]));
            $routes->add('site_portfolio_work', self::route($portfolio . '/{slug}', PortfolioController::class . '::show', ['slug' => self::SLUG]));
        }
        if ($this->enabled['contact']) {
            $routes->add('site_contact', self::route('/' . $this->paths['contact'], ContactController::class, methods: ['GET', 'POST']));
        }
        if ($this->enabled['pages']) {
            // Last of all routes: an explicit route always wins over a page
            // with the same address.
            $routes->add('site_page', self::route('/{slug}', PageController::class, ['slug' => self::SLUG]), -100);
        }

        return $routes;
    }

    /**
     * @param array<string, string> $requirements
     * @param list<string>          $methods
     */
    private static function route(string $path, string $controller, array $requirements = [], array $methods = ['GET']): Route
    {
        return new Route($path, ['_controller' => $controller], $requirements, ['ddd_localized' => true], methods: $methods);
    }
}
