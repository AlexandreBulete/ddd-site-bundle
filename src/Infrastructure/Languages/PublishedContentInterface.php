<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Languages;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * A kind of content a fixed page shows ("posts", "reviews"…), and whether
 * something of it is published in a language. Autoconfigured: implement it
 * for a kind of the application's own.
 */
interface PublishedContentInterface
{
    public function kind(): string;

    public function hasPublishedIn(LocaleVO $locale): bool;
}
