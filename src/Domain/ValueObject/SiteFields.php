<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\ValueObject;

/**
 * What else the site says about itself, the same in every language (the
 * year it started, an account on a network…), by name: which names a site
 * has is its schema (SiteSchemaInterface). A field left empty is absent.
 */
final readonly class SiteFields
{
    public const int MAX_LENGTH = 255;

    /** @var array<string, string> */
    private array $fields;

    /**
     * @param array<string, string|int|null> $fields
     */
    public function __construct(array $fields = [])
    {
        $clean = [];
        foreach ($fields as $name => $value) {
            if (1 !== preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException(sprintf('"%s" is not a field name.', $name));
            }
            $value = trim((string) $value);
            if ('' === $value) {
                continue;
            }
            if (mb_strlen($value) > self::MAX_LENGTH) {
                throw new \InvalidArgumentException(sprintf('The field "%s" is longer than %d characters.', $name, self::MAX_LENGTH));
            }
            $clean[$name] = $value;
        }
        ksort($clean);
        $this->fields = $clean;
    }

    public function get(string $name): ?string
    {
        return $this->fields[$name] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->fields;
    }

    public function equals(self $other): bool
    {
        return $this->fields === $other->fields;
    }
}
