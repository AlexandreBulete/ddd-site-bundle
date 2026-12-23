<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Portfolio;

use AlexandreBulete\DddPortfolioBundle\Domain\Event\CategorySlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Event\WorkSlugChanged;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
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
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
    ) {
    }

    #[AsEventListener]
    public function onWork(WorkSlugChanged $event): void
    {
        try {
            $category = ($this->works->findByIds([WorkId::fromString($event->workId)])[0] ?? null)?->category;
        } catch (\InvalidArgumentException) {
            $category = null;
        }
        $this->move(PublicPages::WORK, $event->previousSlug, $event->slug, $event->locale, $category);
    }

    #[AsEventListener]
    public function onCategory(CategorySlugChanged $event): void
    {
        try {
            $original = ($this->categories->findByIds([CategoryId::fromString($event->categoryId)])[0] ?? null)?->originalId();
        } catch (\InvalidArgumentException) {
            $original = null;
        }
        $this->move(PublicPages::CATEGORY, $event->previousSlug, $event->slug, $event->locale, $original);
    }

    /**
     * @param PublicPages::WORK|PublicPages::CATEGORY $kind
     */
    private function move(string $kind, string $from, string $to, string $locale, ?CategoryId $category): void
    {
        $this->redirects->move($this->publicPages->url($kind, $from, $locale, category: $category), $this->publicPages->url($kind, $to, $locale, category: $category));
    }
}
