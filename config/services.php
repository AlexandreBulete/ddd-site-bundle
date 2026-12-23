<?php

declare(strict_types=1);

use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteTranslationRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\SiteSchemaInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteSettingsRepository;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteTranslationRepository;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\ImmediateEventPublisher;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddSiteBundle\\', $src . '/')
        ->exclude([
            // Aggregates and value objects are never services.
            $src . '/Domain',
            $src . '/DddSiteBundle.php',
            // Doctrine instantiates types itself.
            $src . '/Infrastructure/Doctrine/Type',
            $src . '/Infrastructure/Doctrine/Mapping',
            // Conditional: services_migrations.php, services_admin.php, services_mcp.php.
            $src . '/Infrastructure/Doctrine/Migrations',
            $src . '/Infrastructure/Sylius',
            $src . '/Infrastructure/Symfony',
            $src . '/Infrastructure/Mcp',
            $src . '/Infrastructure/Seo',
            $src . '/Infrastructure/Page',
            $src . '/Infrastructure/Menu',
            $src . '/Infrastructure/Blog',
            $src . '/Infrastructure/Portfolio',
            $src . '/Infrastructure/Testimonial',
            // An interface, not a service.
            $src . '/Infrastructure/Languages/PublishedContentInterface.php',
        ]);

    // ── Ports → adapters ────────────────────────────────────────────────────
    $services->alias(SiteSettingsRepositoryInterface::class, DoctrineSiteSettingsRepository::class);
    $services->alias(SiteTranslationRepositoryInterface::class, DoctrineSiteTranslationRepository::class);
    $services->alias(DomainEventPublisherInterface::class, ImmediateEventPublisher::class);
    $services->alias(SiteSchemaInterface::class, ConfiguredSiteSchema::class);
};
