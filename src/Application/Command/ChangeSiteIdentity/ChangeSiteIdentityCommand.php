<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteIdentity;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;

/**
 * Renames the site, or changes its tagline, starting year or Instagram account.
 *
 * @implements CommandInterface<SiteSettings>
 */
final readonly class ChangeSiteIdentityCommand implements CommandInterface
{
    public function __construct(
        public SiteIdentity $identity,
        public SiteFields $fields = new SiteFields(),
    ) {
    }
}
