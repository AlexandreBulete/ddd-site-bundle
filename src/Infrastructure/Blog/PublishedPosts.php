<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Blog;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\PublishedContentInterface;

/**
 * "posts", for the fixed pages that list them.
 */
final readonly class PublishedPosts implements PublishedContentInterface
{
    public const string KIND = 'posts';

    public function __construct(
        private QueryBusInterface $queryBus,
    ) {
    }

    public function kind(): string
    {
        return self::KIND;
    }

    public function hasPublishedIn(LocaleVO $locale): bool
    {
        return \count($this->queryBus->ask(new FindPublishedPostsQuery(itemsPerPage: 1, locale: $locale))) > 0;
    }
}
