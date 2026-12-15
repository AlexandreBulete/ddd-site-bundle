<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Blog;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;

/**
 * A post as listed: with its main category, which the post only knows by id.
 */
final readonly class PostCard
{
    public function __construct(
        public Post $post,
        public ?Category $category,
    ) {
    }
}
