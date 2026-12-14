<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteLogo;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ChangeSiteLogoHandler
{
    public function __construct(
        private SiteSettingsRepositoryInterface $settings,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(ChangeSiteLogoCommand $command): SiteSettings
    {
        $settings = $this->settings->get();
        $settings->changeLogo($command->logo, $this->clock->now());
        $this->settings->save($settings);

        return $settings;
    }
}
