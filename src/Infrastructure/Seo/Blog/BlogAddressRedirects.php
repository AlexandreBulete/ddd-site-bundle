<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Domain\Event\CategorySlugChanged;
use AlexandreBulete\DddBlogBundle\Domain\Event\PostSlugChanged;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\AddressRedirects;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * A post's or a category's new slug: its old address redirects to the new
 * one.
 */
final readonly class BlogAddressRedirects
{
    public function __construct(
        private AddressRedirects $redirects,
        private PublicPages $publicPages,
    ) {
    }

    #[AsEventListener]
    public function onPost(PostSlugChanged $event): void
    {
        $this->move('post', $event->previousSlug, $event->slug, $event->locale);
    }

    #[AsEventListener]
    public function onCategory(CategorySlugChanged $event): void
    {
        $this->move('category', $event->previousSlug, $event->slug, $event->locale);
    }

    private function move(string $kind, string $from, string $to, ?string $locale): void
    {
        $this->redirects->move($this->publicPages->url($kind, $from, $locale), $this->publicPages->url($kind, $to, $locale));
    }
}
