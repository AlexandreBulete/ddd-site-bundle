<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Media;

use AlexandreBulete\DddMediaBundle\Domain\Service\MediaUsageInterface;
use AlexandreBulete\DddMediaBundle\Domain\ValueObject\MediaId;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Keeps the media library from deleting the picture used as the logo.
 */
final readonly class SiteLogoUsage implements MediaUsageInterface
{
    public function __construct(
        private SiteSettingsRepositoryInterface $settings,
        private TranslatorInterface $translator,
    ) {
    }

    public function usagesOf(MediaId $id): array
    {
        $logo = $this->settings->get()->logo;

        return null !== $logo && (string) $logo === (string) $id ? [$this->translator->trans('site.settings.logo_usage')] : [];
    }
}
