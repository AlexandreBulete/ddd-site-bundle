<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A new name, tagline, starting year or Instagram account.
 */
final readonly class SiteRenamed implements DomainEvent
{
}
