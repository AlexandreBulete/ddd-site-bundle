<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\TranslateSiteTexts;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * Writes the site's words in another of its languages: the tagline and the
 * texts around the content.
 *
 * @implements CommandInterface<SiteTranslation>
 */
final readonly class TranslateSiteTextsCommand implements CommandInterface
{
    public function __construct(
        public LocaleVO $locale,
        public string $tagline,
        public SiteTexts $texts,
    ) {
    }
}
