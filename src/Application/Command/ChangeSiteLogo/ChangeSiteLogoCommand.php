<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteLogo;

use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;

/**
 * Puts a picture of the media library as the logo, or takes it off (null):
 * the name is then set in type.
 *
 * @implements CommandInterface<SiteSettings>
 */
final readonly class ChangeSiteLogoCommand implements CommandInterface
{
    public function __construct(
        public ?LogoId $logo,
    ) {
    }
}
