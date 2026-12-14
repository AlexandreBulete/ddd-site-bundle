<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteIdentity;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\SiteSchemaInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ChangeSiteIdentityHandler
{
    public function __construct(
        private SiteSettingsRepositoryInterface $settings,
        private ClockInterface $clock,
        private SiteSchemaInterface $schema,
    ) {
    }

    public function __invoke(ChangeSiteIdentityCommand $command): SiteSettings
    {
        $settings = $this->settings->get();
        $settings->rename($command->identity, $this->schema->normalizeFields($command->fields), $this->clock->now());
        $this->settings->save($settings);

        return $settings;
    }
}
