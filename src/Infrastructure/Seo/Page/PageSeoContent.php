<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Page;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddPageBundle\Application\Query\FindPage\FindPageQuery;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoContentInterface;

/**
 * Pages as a kind of content whose SEO the MCP tools edit: online once
 * published.
 */
final readonly class PageSeoContent implements SeoContentInterface
{
    public const string KIND = 'page';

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
        return PageId::fromString($id)->toRfc4122();
    }

    public function isLive(string $reference): bool
    {
        return $this->queryBus->ask(new FindPageQuery(PageId::fromString($reference)))->published;
    }

    public function publishPermission(): string
    {
        return 'page.publish_page';
    }
}
