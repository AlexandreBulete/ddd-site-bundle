<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;

/**
 * SiteFields as a JSON object, name => value.
 */
final class SiteFieldsType extends Type
{
    public const string NAME = 'site_fields';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!$value instanceof SiteFields) {
            throw new \InvalidArgumentException(sprintf('Expected %s, got %s.', SiteFields::class, get_debug_type($value)));
        }

        return json_encode((object) $value->toArray(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?SiteFields
    {
        if (null === $value) {
            return null;
        }
        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }
        if (!is_string($value)) {
            throw ValueNotConvertible::new($value, self::class, 'expected a JSON string');
        }
        try {
            $decoded = json_decode($value, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw ValueNotConvertible::new($value, self::class, $e->getMessage(), $e);
        }
        if (!is_array($decoded)) {
            throw ValueNotConvertible::new($value, self::class, 'expected a JSON object');
        }
        $values = [];
        foreach ($decoded as $name => $text) {
            if (is_string($name) && (is_string($text) || is_int($text))) {
                $values[$name] = (string) $text;
            }
        }

        return new SiteFields($values);
    }
}
