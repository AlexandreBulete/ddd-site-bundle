<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo;

use AlexandreBulete\DddSeoBundle\Infrastructure\Symfony\Form\SeoPreviewVariablesInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;

/**
 * The site's name in the back office's search preview.
 */
final readonly class SiteSeoPreviewVariables implements SeoPreviewVariablesInterface
{
    public function __construct(
        private CurrentSite $site,
    ) {
    }

    public function variables(): array
    {
        return ['site' => $this->site->name()];
    }
}
