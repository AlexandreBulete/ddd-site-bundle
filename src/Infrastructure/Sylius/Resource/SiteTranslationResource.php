<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddSyliusBundle\Admin\View\AdminRecordInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\StatusBadge;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid\SiteTranslationGrid;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Processor\TranslateSiteTextsProcessor;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider\SiteTranslationItemProvider;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Form\SiteTranslationType;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The site's words in one of its other languages, under the language code:
 * one screen per language, listed whether written yet or not.
 */
#[AsResource(
    alias: 'site.site_translation',
    section: 'admin',
    formType: SiteTranslationType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    name: 'site_translation',
    pluralName: 'site_translations',
    driver: false,
    operations: [
        new Update(provider: SiteTranslationItemProvider::class, processor: TranslateSiteTextsProcessor::class),
        new Index(grid: SiteTranslationGrid::NAME),
    ],
)]
final class SiteTranslationResource implements ResourceInterface, AdminRecordInterface
{
    /**
     * @param array<string, string|null> $texts by name, as the site declares them
     */
    public function __construct(
        public string $id = '',
        #[Assert\Length(max: SiteIdentity::TAGLINE_MAX_LENGTH)]
        public ?string $tagline = null,
        public array $texts = [],
        public ?\DateTimeImmutable $updatedAt = null,
        /** The language code as shown ("EN"), for the list and the title. */
        public string $language = '',
        /** How many of the texts are written, the tagline included ("7 / 12"), for the list. */
        public string $written = '',
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * A language without its words yet: every field empty.
     *
     * @param list<string> $names the texts the site declares
     */
    public static function of(string $locale, ?SiteTranslation $translation, array $names): self
    {
        $texts = null === $translation ? [] : $translation->texts->toArray();
        $tagline = null === $translation ? '' : $translation->tagline;
        $written = '' !== $tagline ? 1 : 0;
        foreach ($names as $name) {
            $written += '' !== ($texts[$name] ?? '') ? 1 : 0;
        }

        return new self(
            id: $locale,
            tagline: $tagline,
            texts: $texts,
            updatedAt: $translation?->updatedAt,
            language: strtoupper(str_replace('_', '-', $locale)),
            written: \sprintf('%d / %d', $written, \count($names) + 1),
        );
    }

    public function siteTexts(): SiteTexts
    {
        return new SiteTexts($this->texts);
    }

    public function adminLabel(): string
    {
        return $this->language;
    }

    public function adminStatus(): ?StatusBadge
    {
        return null;
    }

    public function adminPublicUrl(): ?string
    {
        return null;
    }
}
