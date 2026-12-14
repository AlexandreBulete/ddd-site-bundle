<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Config;

use AlexandreBulete\DddSiteBundle\Domain\Service\SiteSchemaInterface;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * The texts and fields the application declares (`ddd_site.texts`,
 * `ddd_site.fields`), and the rules each one follows.
 *
 * @phpstan-type TextRule array{label: string, help: ?string, about: ?string, section: string, rows: int<1, max>, max: int<1, max>}
 * @phpstan-type FieldRule array{label: string, help: ?string, section: string, type: string, min: ?int, max: ?int, host: ?string}
 * @phpstan-type SectionRule array{label: string, help: ?string, column: string}
 */
final readonly class ConfiguredSiteSchema implements SiteSchemaInterface
{
    public const string TEXT = 'text';
    public const string INTEGER = 'integer';
    public const string URL = 'url';
    /** An account on a network: "@name", "name" or the profile's address, kept as "name". */
    public const string HANDLE = 'handle';

    /**
     * @param array<string, TextRule>    $texts
     * @param array<string, FieldRule>   $fields
     * @param array<string, SectionRule> $sections
     */
    public function __construct(
        private array $texts = [],
        private array $fields = [],
        private array $sections = [],
    ) {
    }

    /**
     * @return array<string, TextRule>
     */
    public function texts(): array
    {
        return $this->texts;
    }

    /**
     * @return array<string, FieldRule>
     */
    public function fields(): array
    {
        return $this->fields;
    }

    /**
     * @return array<string, SectionRule>
     */
    public function sections(): array
    {
        return $this->sections;
    }

    public function assertTexts(SiteTexts $texts): void
    {
        foreach ($texts->toArray() as $name => $text) {
            $rule = $this->texts[$name] ?? null;
            if (null === $rule) {
                throw new \DomainException(sprintf('The site has no text "%s". Texts: %s.', $name, implode(', ', array_keys($this->texts))));
            }
            if (mb_strlen($text) > $rule['max']) {
                throw new \DomainException(sprintf('The text "%s" has %d characters at most.', $name, $rule['max']));
            }
        }
    }

    public function normalizeFields(SiteFields $fields): SiteFields
    {
        $normalized = [];
        foreach ($fields->toArray() as $name => $value) {
            $rule = $this->fields[$name] ?? null;
            if (null === $rule) {
                throw new \DomainException(sprintf('The site has no field "%s". Fields: %s.', $name, implode(', ', array_keys($this->fields))));
            }
            $normalized[$name] = self::normalize($name, $value, $rule);
        }

        return new SiteFields($normalized);
    }

    /**
     * @param FieldRule $rule
     */
    private static function normalize(string $name, string $value, array $rule): string
    {
        switch ($rule['type']) {
            case self::INTEGER:
                if (1 !== preg_match('/^-?\d+$/', $value) || (null !== $rule['min'] && (int) $value < $rule['min']) || (null !== $rule['max'] && (int) $value > $rule['max'])) {
                    throw new \DomainException(sprintf('The field "%s" takes a whole number%s.', $name, null !== $rule['min'] && null !== $rule['max'] ? sprintf(' from %d to %d', $rule['min'], $rule['max']) : ''));
                }

                return (string) (int) $value;
            case self::URL:
                if (false === filter_var($value, \FILTER_VALIDATE_URL) || 1 !== preg_match('~^https?://~i', $value)) {
                    throw new \DomainException(sprintf('The field "%s" takes an address (https://…).', $name));
                }

                return $value;
            case self::HANDLE:
                $host = preg_quote((string) $rule['host'], '~');
                if (1 !== preg_match('~^(?:(?:https?://)?(?:www\.)?' . $host . '/)?@?([A-Za-z0-9._-]{1,50})/?$~i', $value, $match)) {
                    throw new \DomainException(sprintf('The field "%s" takes an account name ("@name") or its address.', $name));
                }

                return $match[1];
            default:
                if (null !== $rule['max'] && mb_strlen($value) > $rule['max']) {
                    throw new \DomainException(sprintf('The field "%s" has %d characters at most.', $name, $rule['max']));
                }

                return $value;
        }
    }
}
