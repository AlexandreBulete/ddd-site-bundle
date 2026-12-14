<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\ValueObject;

/**
 * The texts printed around the content, in one language, by name: which
 * names a site has is its schema (SiteSchemaInterface). Plain text; an empty
 * one leaves its spot empty.
 */
final readonly class SiteTexts
{
    public const int MAX_LENGTH = 2000;

    /** @var array<string, string> */
    private array $texts;

    /**
     * @param array<string, string|null> $texts name => text, trimmed here
     */
    public function __construct(array $texts = [])
    {
        $clean = [];
        foreach ($texts as $name => $text) {
            if (1 !== preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) {
                throw new \InvalidArgumentException(sprintf('"%s" is not a text name.', $name));
            }
            $text = trim((string) $text);
            if (mb_strlen($text) > self::MAX_LENGTH) {
                throw new \InvalidArgumentException(sprintf('The text "%s" is longer than %d characters.', $name, self::MAX_LENGTH));
            }
            $clean[$name] = $text;
        }
        ksort($clean);
        $this->texts = $clean;
    }

    public function get(string $name): string
    {
        return $this->texts[$name] ?? '';
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->texts;
    }

    /**
     * These texts, with those given in place of theirs.
     *
     * @param array<string, string|null> $texts
     */
    public function with(array $texts): self
    {
        return new self([...$this->texts, ...$texts]);
    }

    public function equals(self $other): bool
    {
        return array_filter($this->texts, static fn (string $t): bool => '' !== $t) === array_filter($other->texts, static fn (string $t): bool => '' !== $t);
    }
}
