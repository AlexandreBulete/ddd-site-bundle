<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio;

use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;

/**
 * A work as listed: with its category in the work's language, if it has one
 * online there.
 */
final readonly class WorkCard
{
    public function __construct(
        public Work $work,
        public ?Category $category,
    ) {
    }
}
