<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\RewriteSiteTexts;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * Rewrites the texts the pages print around their content.
 *
 * @implements CommandInterface<SiteSettings>
 */
final readonly class RewriteSiteTextsCommand implements CommandInterface
{
    public function __construct(
        public SiteTexts $texts,
    ) {
    }
}
