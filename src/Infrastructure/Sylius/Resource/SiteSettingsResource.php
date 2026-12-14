<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid\SiteSettingsGrid;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Processor\UpdateSiteSettingsProcessor;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider\SiteSettingsItemProvider;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Form\SiteSettingsType;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The site settings: one row, on one screen. The fields and texts the site
 * declares in, one command per section that changed out
 * (UpdateSiteSettingsProcessor).
 */
#[AsResource(
    alias: 'site.site_settings',
    section: 'admin',
    formType: SiteSettingsType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    name: 'site_settings',
    pluralName: 'site_settings',
    driver: false,
    operations: [
        new Update(provider: SiteSettingsItemProvider::class, processor: UpdateSiteSettingsProcessor::class),
        new Index(grid: SiteSettingsGrid::NAME),
    ],
)]
final class SiteSettingsResource implements ResourceInterface
{
    /**
     * @param array<string, string|null> $fields by name, as the site declares them
     * @param array<string, string|null> $texts  by name, as the site declares them
     */
    public function __construct(
        public string $id = SiteSettings::KEY,
        #[Assert\NotBlank]
        #[Assert\Length(max: SiteIdentity::NAME_MAX_LENGTH)]
        public ?string $name = null,
        #[Assert\Length(max: SiteIdentity::TAGLINE_MAX_LENGTH)]
        public ?string $tagline = null,
        public array $fields = [],
        public array $texts = [],
        public ?UploadedFile $logoFile = null,
        public bool $removeLogo = false,
        public ?string $logoUrl = null,
        public ?\DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public static function fromModel(SiteSettings $settings, ?string $logoUrl = null): self
    {
        return new self(
            id: $settings->key,
            name: $settings->identity->name,
            tagline: $settings->identity->tagline,
            fields: $settings->fields->toArray(),
            texts: $settings->texts->toArray(),
            logoUrl: $logoUrl,
            updatedAt: $settings->updatedAt,
        );
    }

    public function identity(): SiteIdentity
    {
        return new SiteIdentity((string) $this->name, $this->tagline);
    }

    public function siteFields(): SiteFields
    {
        return new SiteFields($this->fields);
    }

    public function siteTexts(): SiteTexts
    {
        return new SiteTexts($this->texts);
    }
}
