<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Portfolio;

use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategorySlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkSlugChanged;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\AddressRedirects;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * A work's or a portfolio category's new slug: its old address redirects to
 * the new one.
 */
final readonly class PortfolioAddressRedirects
{
    public function __construct(
        private AddressRedirects $redirects,
        private PublicPages $publicPages,
    ) {
    }

    #[AsEventListener]
    public function onWork(WorkSlugChanged $event): void
    {
        $this->move(PublicPages::WORK, $event->previousSlug, $event->slug, $event->locale);
    }

    #[AsEventListener]
    public function onCategory(CategorySlugChanged $event): void
    {
        $this->move(PublicPages::CATEGORY, $event->previousSlug, $event->slug, $event->locale);
    }

    /**
     * @param PublicPages::WORK|PublicPages::CATEGORY $kind
     */
    private function move(string $kind, string $from, string $to, string $locale): void
    {
        $this->redirects->move($this->publicPages->url($kind, $from, $locale), $this->publicPages->url($kind, $to, $locale));
    }
}
