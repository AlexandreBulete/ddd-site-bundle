<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-blog-bundle: "posts", for the fixed pages that list them, and the
 * posts as listed (PostCards).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Blog\\', dirname(__DIR__) . '/src/Infrastructure/Blog/')
        ->exclude(dirname(__DIR__) . '/src/Infrastructure/Blog/PostCard.php');
};
