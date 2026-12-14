<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddSeoBundle\Application\Command\AddRedirect\AddRedirectCommand;
use AlexandreBulete\DddSeoBundle\Domain\ValueObject\RedirectSource;
use AlexandreBulete\DddSeoBundle\Domain\ValueObject\RedirectTarget;

/**
 * A content changes address: its old one keeps answering, by a permanent
 * redirect to the new one. Called from a slug-change listener, within the
 * content's use case, so it runs as the system, whoever renamed the content.
 * The application calls it for its own contents.
 */
final readonly class AddressRedirects
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {
    }

    /**
     * Both addresses in the content's language: the same slug may be taken in
     * each one. Nothing without both, or when they are the same.
     */
    public function move(?string $from, ?string $to): void
    {
        if (null === $from || null === $to || $from === $to) {
            return;
        }

        $this->commandBus->dispatch(new AddRedirectCommand(new RedirectSource($from), new RedirectTarget($to), automatic: true));
    }
}
