<?php

declare(strict_types=1);

use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicRouteResolverInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\PortfolioSections;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-portfolio-bundle: "works", for the fixed pages that list them,
 * the works as listed (WorkCards), and the sections that send some
 * categories to their own address (PortfolioSections).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Portfolio\\', dirname(__DIR__) . '/src/Infrastructure/Portfolio/')
        ->exclude(dirname(__DIR__) . '/src/Infrastructure/Portfolio/WorkCard.php');
    $services->alias(PublicRouteResolverInterface::class, PortfolioSections::class);
};
