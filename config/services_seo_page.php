<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Seo\\Page\\', dirname(__DIR__) . '/src/Infrastructure/Seo/Page/');
};
