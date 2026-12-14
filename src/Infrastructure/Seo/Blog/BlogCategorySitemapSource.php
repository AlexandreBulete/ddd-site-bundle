<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SitemapVersions;

/**
 * The blog categories with a published post, in every language.
 */
final readonly class BlogCategorySitemapSource implements SitemapSourceInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalizedUrls $urls,
        private PublicPages $publicPages,
    ) {
    }

    public function kind(): string
    {
        return BlogCategorySeoSubject::KIND;
    }

    public function entries(): iterable
    {
        $versions = new SitemapVersions();
        foreach ($this->urls->locales() as $locale) {
            /** @var list<PublishedCategory> $categories */
            $categories = $this->queryBus->ask(new FindPublishedCategoriesQuery($locale));
            foreach ($categories as $published) {
                $category = $published->category;
                $url = $this->publicPages->url('category', (string) $category->slug, $locale->value());
                if (null !== $url) {
                    $versions->add((string) $category->originalId(), $locale->value(), (string) $category->id, $url, $category->updatedAt);
                }
            }
        }

        return $versions->entries();
    }
}
