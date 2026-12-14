<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;

/**
 * The settings every public page is rendered with.
 *
 * @implements QueryInterface<SiteSettings>
 */
#[PublicAccess]
final readonly class FindSiteSettingsQuery implements QueryInterface
{
}
