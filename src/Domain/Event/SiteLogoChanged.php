<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

final readonly class SiteLogoChanged implements DomainEvent
{
    public function __construct(
        public ?string $logo,
        public ?string $previousLogo,
    ) {
    }
}
