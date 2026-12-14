<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslations;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteTranslationRepositoryInterface;

#[AsQueryHandler]
final readonly class FindSiteTranslationsHandler
{
    public function __construct(
        private SiteTranslationRepositoryInterface $translations,
    ) {
    }

    /**
     * @return list<SiteTranslation>
     */
    public function __invoke(FindSiteTranslationsQuery $query): array
    {
        return $this->translations->all();
    }
}
