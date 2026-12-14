<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * The site's words in a language were written or rewritten.
 */
final readonly class SiteTextsTranslated implements DomainEvent
{
    public function __construct(
        public string $locale,
    ) {
    }
}
