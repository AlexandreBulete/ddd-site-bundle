<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings;

use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;

#[AsQueryHandler]
final readonly class FindSiteSettingsHandler
{
    public function __construct(
        private SiteSettingsRepositoryInterface $settings,
    ) {
    }

    public function __invoke(FindSiteSettingsQuery $query): SiteSettings
    {
        return $this->settings->get();
    }
}
