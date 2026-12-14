<?php

declare(strict_types=1);

use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog\BlogCategorySeoSubject;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Seo\\Blog\\', dirname(__DIR__) . '/src/Infrastructure/Seo/Blog/');

    $services->get(BlogCategorySeoSubject::class)->arg('$fallbackTexts', '%ddd_site.category_description_texts%');
};
