<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SitemapVersions;

/**
 * The published posts, in every language.
 */
final readonly class PostSitemapSource implements SitemapSourceInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalizedUrls $urls,
        private PublicPages $publicPages,
    ) {
    }

    public function kind(): string
    {
        return PostSeoContent::KIND;
    }

    public function entries(): iterable
    {
        $versions = new SitemapVersions();
        foreach ($this->urls->locales() as $locale) {
            /** @var iterable<Post> $posts */
            $posts = $this->queryBus->ask(new FindPublishedPostsQuery(itemsPerPage: 50000, locale: $locale));
            foreach ($posts as $post) {
                $url = $this->publicPages->url('post', (string) $post->slug, $locale->value());
                if (null !== $url) {
                    $versions->add((string) $post->originalId(), $locale->value(), (string) $post->id, $url, $post->updatedAt ?? $post->publishedAt);
                }
            }
        }

        return $versions->entries();
    }
}
