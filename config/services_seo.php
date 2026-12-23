<?php

declare(strict_types=1);

use AlexandreBulete\DddSeoBundle\Infrastructure\Symfony\Form\SeoPreviewVariablesInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SiteSeoPreviewVariables;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-seo-bundle: the redirects after a change of address, the site's
 * name in the search preview.
 */
return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src/Infrastructure/Seo';
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\Infrastructure\\Seo\\', $src . '/')
        ->exclude([
            // Gathered per sitemap, or static: not services.
            $src . '/SitemapVersions.php',
            $src . '/SubjectIds.php',
            $src . '/Excerpt.php',
            // Conditional: services_seo_page.php, services_seo_blog.php,
            // services_seo_portfolio.php.
            $src . '/Page',
            $src . '/Blog',
            $src . '/Portfolio',
        ]);

    $services->alias(SeoPreviewVariablesInterface::class, SiteSeoPreviewVariables::class);
};
