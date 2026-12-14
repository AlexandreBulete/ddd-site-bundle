<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Twig;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings\FindSiteSettingsQuery;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslation\FindSiteTranslationQuery;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The Twig global `site`: `site.name`, `site.tagline`, `site.logo`,
 * `site.fields.<name>`, `site.texts.<name>`… The settings are
 * asked once per request, and forgotten between two (worker mode).
 *
 * The tagline and the texts are those of the request's language: in another
 * language than the default one, the words written for it, empty until
 * written (no French text on an English page).
 */
final class CurrentSite implements ResetInterface
{
    private ?SiteSettings $settings = null;
    /** @var array<string, SiteTranslation|null> by language */
    private array $translations = [];

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly LocalesInterface $locales,
        private readonly RequestStack $requests,
        private readonly ConfiguredSiteSchema $schema,
    ) {
    }

    public function name(): string
    {
        return $this->settings()->identity->name;
    }

    public function tagline(): string
    {
        $locale = $this->otherLocale();

        return null === $locale ? $this->settings()->identity->tagline : (null === ($translation = $this->translation($locale)) ? '' : $translation->tagline);
    }

    /**
     * Every field the site declares, null when left empty: `site.fields.x`.
     *
     * @return array<string, string|null>
     */
    public function fields(): array
    {
        $fields = $this->settings()->fields;
        $values = [];
        foreach (array_keys($this->schema->fields()) as $name) {
            $values[$name] = $fields->get($name);
        }

        return $values;
    }

    public function logo(): ?LogoId
    {
        return $this->settings()->logo;
    }

    /**
     * Every text the site declares, in the request's language, empty when
     * not written: `site.texts.x`.
     *
     * @return array<string, string>
     */
    public function texts(): array
    {
        $locale = $this->otherLocale();
        $texts = null === $locale ? $this->settings()->texts : (null === ($translation = $this->translation($locale)) ? new SiteTexts() : $translation->texts);
        $values = [];
        foreach (array_keys($this->schema->texts()) as $name) {
            $values[$name] = $texts->get($name);
        }

        return $values;
    }

    /**
     * One text in the request's language, empty when not written.
     */
    public function text(string $name): string
    {
        return $this->texts()[$name] ?? '';
    }

    public function reset(): void
    {
        $this->settings = null;
        $this->translations = [];
    }

    /**
     * The request's language when it is one of the site's but not its
     * default one; null otherwise (the default language, a console command).
     */
    private function otherLocale(): ?LocaleVO
    {
        $asked = $this->requests->getCurrentRequest()?->getLocale();
        if (null === $asked || !$this->locales->isMultilingual()) {
            return null;
        }
        try {
            $locale = LocaleVO::fromString($asked);
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $this->locales->isEnabled($locale) && !$locale->equals($this->locales->default()) ? $locale : null;
    }

    private function translation(LocaleVO $locale): ?SiteTranslation
    {
        if (!\array_key_exists($locale->value(), $this->translations)) {
            /** @var SiteTranslation|null $translation */
            $translation = $this->queryBus->ask(new FindSiteTranslationQuery($locale));
            $this->translations[$locale->value()] = $translation;
        }

        return $this->translations[$locale->value()];
    }

    private function settings(): SiteSettings
    {
        if (null === $this->settings) {
            /** @var SiteSettings $settings */
            $settings = $this->queryBus->ask(new FindSiteSettingsQuery());
            $this->settings = $settings;
        }

        return $this->settings;
    }
}
