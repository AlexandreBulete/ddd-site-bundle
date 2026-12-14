<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\RewriteSiteTexts;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\SiteSchemaInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class RewriteSiteTextsHandler
{
    public function __construct(
        private SiteSettingsRepositoryInterface $settings,
        private ClockInterface $clock,
        private SiteSchemaInterface $schema,
    ) {
    }

    public function __invoke(RewriteSiteTextsCommand $command): SiteSettings
    {
        $settings = $this->settings->get();
        $this->schema->assertTexts($command->texts);
        $settings->rewrite($command->texts, $this->clock->now());
        $this->settings->save($settings);

        return $settings;
    }
}
