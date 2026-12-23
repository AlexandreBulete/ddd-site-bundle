<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-portfolio-bundle: "works", for the fixed pages that list them,
 * and the works as listed (WorkCards).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Portfolio\\', dirname(__DIR__) . '/src/Infrastructure/Portfolio/')
        ->exclude(dirname(__DIR__) . '/src/Infrastructure/Portfolio/WorkCard.php');
};
