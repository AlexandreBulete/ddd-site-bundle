<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPost\FindPostQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\PostStatus;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoContentInterface;

/**
 * Posts as a kind of content whose SEO the MCP tools edit: online once
 * published.
 */
final readonly class PostSeoContent implements SeoContentInterface
{
    public const string KIND = 'post';

    public function __construct(
        private QueryBusInterface $queryBus,
    ) {
    }

    public function seoKind(): string
    {
        return self::KIND;
    }

    public function reference(string $id): string
    {
        return PostId::fromString($id)->toRfc4122();
    }

    public function isLive(string $reference): bool
    {
        return PostStatus::Published === $this->queryBus->ask(new FindPostQuery(PostId::fromString($reference)))->status;
    }

    public function publishPermission(): string
    {
        return 'blog.publish_post';
    }
}
