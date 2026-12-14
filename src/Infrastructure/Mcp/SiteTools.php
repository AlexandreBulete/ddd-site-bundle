<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Mcp;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddMcpBundle\Tool\Locales;
use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;
use AlexandreBulete\DddMcpBundle\Tool\UseCases;
use AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteIdentity\ChangeSiteIdentityCommand;
use AlexandreBulete\DddSiteBundle\Application\Command\RewriteSiteTexts\RewriteSiteTextsCommand;
use AlexandreBulete\DddSiteBundle\Application\Command\TranslateSiteTexts\TranslateSiteTextsCommand;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings\FindSiteSettingsQuery;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslation\FindSiteTranslationQuery;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

/**
 * The site's own words (tagline, texts around the content), as the assistant
 * sees them: through the site's use cases. Name, logo and fields stay in the
 * back office. Which texts there are is the site's schema (`ddd_site.texts`).
 */
final readonly class SiteTools implements ToolsInstructions
{
    public function __construct(
        private UseCases $useCases,
        private Locales $locales,
        private LocalesInterface $siteLocales,
        private ConfiguredSiteSchema $schema,
    ) {
    }

    public static function instructions(): string
    {
        return 'Site texts (get_site_texts, write_site_texts): the tagline and the texts printed around the content, per language, plain text (not Markdown), live as soon as written. get_site_texts says what each text is for.';
    }

    /**
     * Reads the site's words in one language: its tagline and the texts printed around the content, with what each text is for ("about").
     * In another language than the site's default, "written" is false until they are translated: the pages then show no tagline or texts of their own.
     * Also gives the site's name and fields, which are the same in every language.
     *
     * @param string|null $locale an enabled language code; the site's default language when left out
     *
     * @return array{locale: string, default: bool, written: bool, name: string, fields: array<string, string>, tagline: string, texts: array<string, string>, about: array<string, string>}
     */
    #[McpTool(name: 'get_site_texts', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function get(?string $locale = null): array
    {
        $settings = $this->useCases->ask(new FindSiteSettingsQuery());
        $locale = null !== $locale && '' !== $locale ? $this->locales->enabled($locale) : $this->siteLocales->default();
        $default = $locale->equals($this->siteLocales->default());
        $translation = $default ? null : $this->useCases->ask(new FindSiteTranslationQuery($locale));
        $written = $default ? $settings->texts : ($translation->texts ?? new SiteTexts());

        $texts = [];
        $about = [];
        foreach ($this->schema->texts() as $name => $text) {
            $texts[$name] = $written->get($name);
            $about[$name] = ($text['about'] ?? $text['label']) . sprintf(' (%d characters at most)', $text['max']);
        }

        return [
            'locale' => $locale->value(),
            'default' => $default,
            'written' => $default || null !== $translation,
            'name' => $settings->identity->name,
            'fields' => $settings->fields->toArray(),
            'tagline' => $default ? $settings->identity->tagline : ($translation->tagline ?? ''),
            'texts' => $texts,
            'about' => $about,
        ];
    }

    /**
     * Writes the site's tagline and/or texts in one language. These words are live as soon as written: there is no draft.
     * A text left out keeps its current value; an empty string empties its spot. Plain text, no markup. The texts' names are those of get_site_texts.
     *
     * @param string|null                $locale  an enabled language code; the site's default language when left out
     * @param string|null                $tagline the line under the site's name
     * @param array<string, string>|null $texts   text name => new text
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'write_site_texts', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function write(
        ?string $locale = null,
        ?string $tagline = null,
        #[Schema(type: 'object', description: 'text name => new text', additionalProperties: ['type' => 'string'])]
        ?array $texts = null,
    ): array
    {
        $texts ??= [];
        if ([] === $texts && null === $tagline) {
            throw new ToolCallException('Nothing to write: give a tagline, texts, or both.');
        }
        $current = $this->get($locale);

        $this->useCases->attempt(function () use ($current, $tagline, $texts): bool {
            $siteTexts = new SiteTexts([...$current['texts'], ...$texts]);
            if ($current['default']) {
                if (null !== $tagline) {
                    $settings = $this->useCases->ask(new FindSiteSettingsQuery());
                    $this->useCases->dispatch(new ChangeSiteIdentityCommand(new SiteIdentity($settings->identity->name, $tagline), $settings->fields));
                }
                if ([] !== $texts) {
                    $this->useCases->dispatch(new RewriteSiteTextsCommand($siteTexts));
                }
            } else {
                $this->useCases->dispatch(new TranslateSiteTextsCommand($this->locales->enabled($current['locale']), $tagline ?? $current['tagline'], $siteTexts));
            }

            return true;
        });

        return $this->get($current['locale']);
    }
}
