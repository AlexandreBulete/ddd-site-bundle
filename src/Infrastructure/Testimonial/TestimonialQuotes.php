<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Testimonial;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMediaBundle\Infrastructure\Imagine\MediaUrls;
use AlexandreBulete\DddTestimonialBundle\Application\Query\FindPublishedTestimonials\FindPublishedTestimonialsQuery;
use AlexandreBulete\DddTestimonialBundle\Domain\Model\Testimonial;

/**
 * The testimonials online in a language, in the site's order, their photos
 * loaded in one query. Defined only with ddd-testimonial-bundle: the home
 * page then shows them.
 */
final readonly class TestimonialQuotes
{
    public const string PHOTO_FILTER = 'testimonial_photo';

    public function __construct(
        private QueryBusInterface $queryBus,
        private MediaUrls $media,
    ) {
    }

    /**
     * @return list<TestimonialQuote>
     */
    public function of(LocaleVO $locale, int $limit): array
    {
        /** @var list<Testimonial> $testimonials */
        $testimonials = $this->queryBus->ask(new FindPublishedTestimonialsQuery($locale, $limit));
        $this->media->preload(array_map(static fn (Testimonial $testimonial) => $testimonial->photo, $testimonials));

        return array_map(
            fn (Testimonial $testimonial): TestimonialQuote => new TestimonialQuote(
                $testimonial->author,
                $testimonial->context,
                $testimonial->text,
                $testimonial->rating,
                $this->media->url($testimonial->photo, self::PHOTO_FILTER),
            ),
            $testimonials,
        );
    }
}
