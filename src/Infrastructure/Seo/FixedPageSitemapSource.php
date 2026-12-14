<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\RouteSitemapSource;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapEntry;
use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapSourceInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\FixedPageLanguages;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * The fixed pages in the sitemap, as the site offers them
 * ({@see FixedPageLanguages}): a language with nothing published yet is
 * neither listed nor pointed to.
 */
#[AsDecorator(RouteSitemapSource::class)]
final readonly class FixedPageSitemapSource implements SitemapSourceInterface
{
    public function __construct(
        #[AutowireDecorated]
        private SitemapSourceInterface $inner,
        private FixedPageLanguages $languages,
    ) {
    }

    public function kind(): string
    {
        return $this->inner->kind();
    }

    public function entries(): iterable
    {
        foreach ($this->inner->entries() as $entry) {
            if (!$this->languages->covers($entry->reference) || [] === $entry->alternates) {
                yield $entry;

                continue;
            }
            $alternates = array_filter(
                $entry->alternates,
                fn (string $locale): bool => $this->languages->isOffered($entry->reference, LocaleVO::fromString($locale)),
                \ARRAY_FILTER_USE_KEY,
            );
            if (!\in_array($entry->url, $alternates, true)) {
                continue;
            }

            yield new SitemapEntry($entry->reference, $entry->url, $entry->lastModified, \count($alternates) > 1 ? $alternates : []);
        }
    }
}
