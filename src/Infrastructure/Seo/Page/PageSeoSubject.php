<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Page;

use AlexandreBulete\DddPageBundle\Application\Check\PageChecker;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubject;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubjectInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Excerpt;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SubjectIds;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;

/**
 * A page's SEO variables, for the back office's checks: title, description
 * (the start of its text), site, and its address. A page template gives
 * seo_head the same ones.
 */
final readonly class PageSeoSubject implements SeoSubjectInterface
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAddresses $addresses,
        private CurrentSite $site,
    ) {
    }

    public function checkKind(): string
    {
        return PageChecker::KIND;
    }

    public function seoKind(): string
    {
        return PageSeoContent::KIND;
    }

    public function subjects(array $ids): array
    {
        $asGiven = SubjectIds::parse($ids, PageId::fromString(...));

        $subjects = [];
        foreach ($this->pages->findByIds(array_values($asGiven)) as $page) {
            $subjects[SubjectIds::given($asGiven, $page->id)] = new SeoSubject($page->id->toRfc4122(), [
                'title' => $page->title,
                'description' => Excerpt::of($page->body),
                'site' => $this->site->name(),
                'url' => $this->addresses->of($page, $page->locale->value()),
            ]);
        }

        return $subjects;
    }
}
