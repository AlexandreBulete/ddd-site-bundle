<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * The editorial texts changed.
 */
final readonly class SiteTextsRewritten implements DomainEvent
{
}
