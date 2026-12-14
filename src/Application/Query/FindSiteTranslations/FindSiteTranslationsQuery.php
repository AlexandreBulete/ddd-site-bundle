<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslations;

use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;

/**
 * Every language the site's words were written in, for the back office.
 *
 * @implements QueryInterface<list<SiteTranslation>>
 */
final readonly class FindSiteTranslationsQuery implements QueryInterface
{
}
