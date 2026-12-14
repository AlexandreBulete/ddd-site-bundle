<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Repository;

use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;

interface SiteSettingsRepositoryInterface
{
    /**
     * The saved settings, or the defaults when none were saved yet.
     */
    public function get(): SiteSettings;

    public function save(SiteSettings $settings): void;
}
