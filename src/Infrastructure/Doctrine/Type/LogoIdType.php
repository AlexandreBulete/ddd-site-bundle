<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddDoctrineBridge\Type\GuidType;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;

final class LogoIdType extends GuidType
{
    public const string NAME = 'site_logo_id';

    protected string $name = self::NAME;
    protected string $voClass = LogoId::class;
}
