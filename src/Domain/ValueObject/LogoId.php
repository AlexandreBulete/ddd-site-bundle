<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\ValueObject;

use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;

/**
 * The site's logo, by its id in the media library. Site knows nothing else
 * of the library: no file, no URL.
 */
final readonly class LogoId extends IdentifierVO
{
}
