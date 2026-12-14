<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubject;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubjectInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SubjectIds;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;

/**
 * A blog category's SEO variables, for the back office's checks: title,
 * description (its own, else the first site text written among
 * `ddd_site.category_description_texts`), site, and its address.
 */
final readonly class BlogCategorySeoSubject implements SeoSubjectInterface
{
    public const string KIND = 'blog_category';

    /**
     * @param list<string> $fallbackTexts site texts, the first written one wins
     */
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private PublicPages $publicPages,
        private CurrentSite $site,
        private array $fallbackTexts = [],
    ) {
    }

    public function checkKind(): string
    {
        return CategoryChecker::KIND;
    }

    public function seoKind(): string
    {
        return self::KIND;
    }

    public function subjects(array $ids): array
    {
        $asGiven = SubjectIds::parse($ids, CategoryId::fromString(...));
        $fallback = '';
        foreach ($this->fallbackTexts as $name) {
            if ('' !== $fallback = $this->site->text($name)) {
                break;
            }
        }

        $subjects = [];
        foreach ($this->categories->findByIds(array_values($asGiven)) as $category) {
            $subjects[SubjectIds::given($asGiven, $category->id)] = new SeoSubject($category->id->toRfc4122(), [
                'title' => $category->name,
                'description' => null !== $category->description && '' !== $category->description ? $category->description : $fallback,
                'site' => $this->site->name(),
                'url' => $this->publicPages->url('category', (string) $category->slug, $category->locale->value()),
            ]);
        }

        return $subjects;
    }
}
