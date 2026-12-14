<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Page;

use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\PublicPage;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;

/**
 * Where a page lives on the site: a page placed where the site has a route
 * of its own (`ddd_site.placement_routes`, "about" => the about page) lives
 * there; the others at the page bundle's public route.
 */
final readonly class PageAddresses
{
    /**
     * @param array<string, string> $placementRoutes placement => route
     */
    public function __construct(
        private PublicPage $publicPage,
        private LocalizedUrls $urls,
        private array $placementRoutes = [],
    ) {
    }

    public function isPlaced(Page $page): bool
    {
        return null !== $this->placementRoute($page);
    }

    /**
     * @param string|null $locale the page's language; the request's when null
     */
    public function of(Page $page, ?string $locale = null): ?string
    {
        $route = $this->placementRoute($page);

        return null !== $route
            ? $this->urls->generate($route, [], $locale)
            : $this->publicPage->url($page->slug->value(), $locale);
    }

    private function placementRoute(Page $page): ?string
    {
        $placement = $page->placement?->value();

        return null === $placement ? null : ($this->placementRoutes[$placement] ?? null);
    }
}
