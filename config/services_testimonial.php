<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * With ddd-testimonial-bundle: the testimonials the home page shows.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(AlexandreBulete\DddSiteBundle\Infrastructure\Testimonial\TestimonialQuotes::class);
};
