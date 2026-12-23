<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-portfolio-bundle and ddd-seo-bundle: the old address of a work or
 * a category redirects to its new one.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Seo\\Portfolio\\', dirname(__DIR__) . '/src/Infrastructure/Seo/Portfolio/');
};
