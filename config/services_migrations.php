<?php

declare(strict_types=1);

use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Migrations\Version20261214100000;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->tag('doctrine_migrations.migration');

    $services->set(Version20261214100000::class);
};
