<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;
use AlexandreBulete\DddMediaBundle\Infrastructure\Sylius\Resource\MediaResourceFactory;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings\FindSiteSettingsQuery;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteSettingsResource;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

/**
 * Whatever the id in the URL: there is one set of settings.
 */
final readonly class SiteSettingsItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private MediaUrls $media,
    ) {
    }

    public function provide(Operation $operation, Context $context): SiteSettingsResource
    {
        return $this->resource();
    }

    public function resource(): SiteSettingsResource
    {
        /** @var SiteSettings $settings */
        $settings = $this->queryBus->ask(new FindSiteSettingsQuery());

        return SiteSettingsResource::fromModel($settings, $this->media->url($settings->logo, MediaResourceFactory::THUMBNAIL_FILTER));
    }
}
