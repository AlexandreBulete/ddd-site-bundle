<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Languages;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\LocalizedUrls;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The languages a fixed page (home, lists, about) is offered in. Such a page
 * answers in every language of the site, but a language is only offered once
 * something it shows is published in it (`ddd_site.fixed_pages`): an empty
 * list is not a page worth pointing a reader or a search engine to. The
 * default language is always offered; a route not declared, in every one.
 */
final class FixedPageLanguages implements ResetInterface
{
    /** @var array<string, PublishedContentInterface> by kind */
    private array $contents = [];

    /** @var array<string, bool> "kind locale" => something published, for one request */
    private array $published = [];

    /**
     * @param array<string, list<string>>         $fixedPages route => the kinds of content it shows
     * @param iterable<PublishedContentInterface> $contents
     */
    public function __construct(
        private readonly array $fixedPages,
        iterable $contents,
        private readonly LocalizedUrls $urls,
        private readonly LocalesInterface $locales,
    ) {
        foreach ($contents as $content) {
            $this->contents[$content->kind()] = $content;
        }
    }

    public function covers(string $route): bool
    {
        return \array_key_exists($route, $this->fixedPages);
    }

    /**
     * @return list<string> the languages the page is offered in, the default first
     */
    public function of(string $route): array
    {
        $offered = [];
        foreach ($this->locales->enabled() as $locale) {
            if ($this->isOffered($route, $locale)) {
                $offered[] = $locale->value();
            }
        }

        return $offered;
    }

    public function isOffered(string $route, LocaleVO $locale): bool
    {
        if (!$this->covers($route) || $locale->equals($this->locales->default())) {
            return true;
        }
        foreach ($this->fixedPages[$route] as $kind) {
            if ($this->hasPublished($kind, $locale)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The page in each language it is offered in, for the language switch and
     * the hreflang links.
     *
     * @return array<string, string> locale => path, empty when offered in one language only
     */
    public function alternates(string $route): array
    {
        $alternates = [];
        foreach ($this->of($route) as $locale) {
            $alternates[$locale] = $this->urls->generate($route, [], $locale);
        }

        return \count($alternates) > 1 ? $alternates : [];
    }

    public function reset(): void
    {
        $this->published = [];
    }

    private function hasPublished(string $kind, LocaleVO $locale): bool
    {
        $content = $this->contents[$kind] ?? throw new \LogicException(sprintf('No published content of kind "%s" (ddd_site.fixed_pages): kinds are %s.', $kind, [] === $this->contents ? 'none' : implode(', ', array_keys($this->contents))));

        return $this->published[$kind . ' ' . $locale->value()] ??= $content->hasPublishedIn($locale);
    }
}
