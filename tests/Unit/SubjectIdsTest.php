<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SubjectIds;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

/**
 * The back office spells an id as a ULID, the domain as a UUID: the SEO checks answer under the id as asked.
 */
final class SubjectIdsTest extends TestCase
{
    #[Test]
    public function anIdIsAnsweredUnderItsSpellingAsAsked(): void
    {
        $id = PostId::generate();
        $asUlid = Ulid::fromString((string) $id)->toBase32();

        $asGiven = SubjectIds::parse([$asUlid, 'unknown'], PostId::fromString(...));

        self::assertSame([$asUlid], array_keys($asGiven));
        self::assertSame($asUlid, SubjectIds::given($asGiven, $id));
    }
}
