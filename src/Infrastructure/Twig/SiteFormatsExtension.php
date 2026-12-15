<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Twig;

use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Excerpt;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The small formats public pages share, in the language of the page being
 * rendered: a date, a number, an excerpt. And `site_feature()`: whether a
 * package the default theme can show is installed (blog, menu, seo…).
 */
final class SiteFormatsExtension extends AbstractExtension
{
    /**
     * @param array<string, bool> $features
     */
    public function __construct(
        private readonly LocaleSwitcher $locale,
        private readonly ?string $timezone = null,
        private readonly array $features = [],
    ) {
    }

    public function getFilters(): array
    {
        return [
            // "21 août 2026"
            new TwigFilter('long_date', $this->longDate(...)),
            // 12345 → "12 345" (in French)
            new TwigFilter('number', fn (int|float $number, int $decimals = 0): string => $this->number($number, $decimals)),
            // Cut on a word, flattened to one line: a teaser, a description.
            new TwigFilter('excerpt', static fn (?string $text, int $length = 160): string => Excerpt::of($text, $length)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('site_feature', fn (string $name): bool => $this->features[$name] ?? false),
        ];
    }

    public function longDate(?\DateTimeInterface $date): string
    {
        if (null === $date) {
            return '';
        }

        $formatter = new \IntlDateFormatter($this->locale->getLocale(), \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, $this->timezone ?? date_default_timezone_get());
        $formatted = $formatter->format($date);

        return false === $formatted ? $date->format('Y-m-d') : $formatted;
    }

    public function number(int|float $number, int $maxDecimals = 0): string
    {
        $formatter = new \NumberFormatter($this->locale->getLocale(), \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $maxDecimals);
        $formatted = $formatter->format($number);

        return false === $formatted ? (string) $number : $formatted;
    }
}
