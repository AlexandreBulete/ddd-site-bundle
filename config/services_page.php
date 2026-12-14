<?php

declare(strict_types=1);

use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-page-bundle: where each page lives.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(PageAddresses::class)
        ->autowire()
        ->arg('$placementRoutes', '%ddd_site.placement_routes%');
};
