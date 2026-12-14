<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Page;

use AlexandreBulete\DddPageBundle\Domain\Event\PageSlugChanged;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\PublicPage;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\AddressRedirects;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * A page's new slug: its old address redirects to the new one.
 */
final readonly class PageAddressRedirects
{
    public function __construct(
        private AddressRedirects $redirects,
        private PublicPage $publicPage,
    ) {
    }

    #[AsEventListener]
    public function __invoke(PageSlugChanged $event): void
    {
        $this->redirects->move(
            $this->publicPage->url($event->previousSlug, $event->locale),
            $this->publicPage->url($event->slug, $event->locale),
        );
    }
}
