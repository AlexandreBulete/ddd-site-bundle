<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Languages;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * The languages of the fixed page being rendered ({@see FixedPageLanguages}):
 * `fixed_page_alternates()` for the language switch and hreflang links,
 * `fixed_page_offered()` to keep a language with nothing published out of
 * the engines.
 */
final class FixedPageLanguagesExtension extends AbstractExtension
{
    public function __construct(
        private readonly FixedPageLanguages $languages,
        private readonly RequestStack $requests,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('fixed_page_alternates', fn (): array => null === ($route = $this->route()) ? [] : $this->languages->alternates($route)),
            new TwigFunction('fixed_page_offered', $this->offered(...)),
        ];
    }

    private function offered(): bool
    {
        $request = $this->requests->getMainRequest();
        $route = $this->route();

        return null === $request || null === $route || $this->languages->isOffered($route, LocaleVO::fromString($request->getLocale()));
    }

    /**
     * The fixed page's route, whatever the language (a localized route is
     * named "home.en").
     */
    private function route(): ?string
    {
        $attributes = $this->requests->getMainRequest()?->attributes;
        $route = $attributes?->get('_canonical_route') ?? $attributes?->get('_route');

        return \is_string($route) && $this->languages->covers($route) ? $route : null;
    }
}
