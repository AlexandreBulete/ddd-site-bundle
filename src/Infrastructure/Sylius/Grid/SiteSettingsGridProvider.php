<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteSettingsResource;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider\SiteSettingsItemProvider;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

final readonly class SiteSettingsGridProvider implements DataProviderInterface
{
    public function __construct(
        private SiteSettingsItemProvider $provider,
    ) {
    }

    /**
     * @return PagerfantaInterface<SiteSettingsResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        return new Pagerfanta(new FixedAdapter(1, [$this->provider->resource()]));
    }
}
