<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Service;

use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * The texts and fields a site has, as the application declares them: a
 * name it does not know, or a value it refuses, is a domain error.
 */
interface SiteSchemaInterface
{
    /**
     * @throws \DomainException naming the text and the rule
     */
    public function assertTexts(SiteTexts $texts): void;

    /**
     * The fields as stored (a handle out of a profile address…).
     *
     * @throws \DomainException naming the field and the rule
     */
    public function normalizeFields(SiteFields $fields): SiteFields;
}
