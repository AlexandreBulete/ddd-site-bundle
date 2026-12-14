<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslation;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteTranslationRepositoryInterface;

#[AsQueryHandler]
final readonly class FindSiteTranslationHandler
{
    public function __construct(
        private SiteTranslationRepositoryInterface $translations,
    ) {
    }

    public function __invoke(FindSiteTranslationQuery $query): ?SiteTranslation
    {
        return $this->translations->find($query->locale);
    }
}
