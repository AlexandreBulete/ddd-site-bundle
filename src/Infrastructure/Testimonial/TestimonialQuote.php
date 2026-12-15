<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Testimonial;

/**
 * A testimonial as the default theme prints it: its photo already resolved.
 */
final readonly class TestimonialQuote
{
    public function __construct(
        public string $author,
        public ?string $context,
        public string $text,
        public ?int $rating,
        public ?string $photoUrl,
    ) {
    }
}
