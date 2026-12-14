<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslation;

use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;

/**
 * The site's words in a language other than its default one, null until
 * written: the pages of that language print them.
 *
 * @implements QueryInterface<SiteTranslation|null>
 */
#[PublicAccess]
final readonly class FindSiteTranslationQuery implements QueryInterface
{
    public function __construct(
        public LocaleVO $locale,
    ) {
    }
}
