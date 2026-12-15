<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Blog;

use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoriesByIds\FindCategoriesByIdsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;

/**
 * Turns posts into cards, loading the main categories and the visuals of the
 * whole list in one query each.
 */
final readonly class PostCards
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private MediaUrls $media,
    ) {
    }

    /**
     * @param iterable<Post> $posts
     *
     * @return list<PostCard>
     */
    public function of(iterable $posts): array
    {
        $posts = iterator_to_array($posts, false);
        $this->media->preload(array_map(static fn (Post $post) => $post->visual, $posts));
        $ids = [];
        foreach ($posts as $post) {
            if ([] !== $post->categoryIds) {
                $ids[(string) $post->categoryIds[0]] = $post->categoryIds[0];
            }
        }

        $categories = [];
        if ([] !== $ids) {
            /** @var list<Category> $found */
            $found = $this->queryBus->ask(new FindCategoriesByIdsQuery(array_values($ids)));
            foreach ($found as $category) {
                $categories[(string) $category->id] = $category;
            }
        }

        return array_map(
            static fn (Post $post): PostCard => new PostCard($post, [] === $post->categoryIds ? null : ($categories[(string) $post->categoryIds[0]] ?? null)),
            $posts,
        );
    }
}
