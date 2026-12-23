<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksQuery;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\PublishedContentInterface;

/**
 * "works", for the fixed pages that list them.
 */
final readonly class PublishedWorks implements PublishedContentInterface
{
    public const string KIND = 'works';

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
        return [] !== $this->queryBus->ask(new FindPublishedWorksQuery(locale: $locale, limit: 1));
    }
}
