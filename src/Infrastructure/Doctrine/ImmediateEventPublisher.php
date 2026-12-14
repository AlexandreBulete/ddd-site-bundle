<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddFoundation\Application\Event\EventDispatcherInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\DomainEventPublisherInterface;

/**
 * Hands the events to the application dispatcher, inside the repository's
 * transaction: fine for in-process subscribers. Delivery outside the process
 * would go through an outbox instead.
 */
final readonly class ImmediateEventPublisher implements DomainEventPublisherInterface
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    public function publishAll(iterable $events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
