<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Routing;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The address of a page in a given language, whatever the request's. On a
 * site with one language the routes are not localized: the language is left
 * out, or it would end up in the query string.
 */
final readonly class LocalizedUrls
{
    public function __construct(
        private UrlGeneratorInterface $urls,
        private LocalesInterface $locales,
    ) {
    }

    /**
     * @param array<string, string> $parameters
     */
    public function generate(string $route, array $parameters, ?string $locale): string
    {
        if (null !== $locale && $this->locales->isMultilingual()) {
            $parameters['_locale'] = $locale;
        }

        return $this->urls->generate($route, $parameters);
    }

    /**
     * @return list<LocaleVO> the default one first
     */
    public function locales(): array
    {
        return $this->locales->enabled();
    }
}
