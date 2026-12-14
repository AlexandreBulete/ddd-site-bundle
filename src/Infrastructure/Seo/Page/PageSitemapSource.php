<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Page;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPages\FindPublishedPagesQuery;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SitemapVersions;

/**
 * The published pages, in every language, but those placed on a route of
 * the site's own: that page is listed by the site's fixed pages.
 */
final readonly class PageSitemapSource implements SitemapSourceInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalizedUrls $urls,
        private PageAddresses $addresses,
    ) {
    }

    public function kind(): string
    {
        return PageSeoContent::KIND;
    }

    public function entries(): iterable
    {
        $versions = new SitemapVersions();
        foreach ($this->urls->locales() as $locale) {
            /** @var list<Page> $pages */
            $pages = $this->queryBus->ask(new FindPublishedPagesQuery(locale: $locale));
            foreach ($pages as $page) {
                $url = $this->addresses->isPlaced($page) ? null : $this->addresses->of($page, $locale->value());
                if (null !== $url) {
                    $versions->add((string) $page->originalId(), $locale->value(), (string) $page->id, $url, $page->updatedAt);
                }
            }
        }

        return $versions->entries();
    }
}
