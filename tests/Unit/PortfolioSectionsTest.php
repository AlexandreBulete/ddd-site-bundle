<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Tests\Unit;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\PortfolioSections;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Some categories shown at their own address, the others in the main
 * portfolio.
 */
final class PortfolioSectionsTest extends TestCase
{
    #[Test]
    public function aCategoryBelongsToASectionByItsAddress(): void
    {
        $ink = self::category('ink');
        $code = self::category('code');
        $sections = self::sections([$ink, $code], ['sketch-book' => ['ink', 'watercolour']]);

        self::assertSame('sketch-book', $sections->of($ink->id));
        self::assertSame(PortfolioSections::MAIN, $sections->of($code->id));
        self::assertSame(PortfolioSections::MAIN, $sections->of(null));
        self::assertSame(PortfolioSections::MAIN, $sections->of(CategoryId::generate()));
    }

    #[Test]
    public function itSendsASectionsWorksAndCategoriesToItsRoutes(): void
    {
        $ink = self::category('ink');
        $code = self::category('code');
        $sections = self::sections([$ink, $code], ['sketch-book' => ['ink']]);

        self::assertSame('site_portfolio_sketch_book_work', $sections->route(PublicPages::WORK, $ink->id));
        self::assertSame('site_portfolio_sketch_book_category', $sections->route(PublicPages::CATEGORY, $ink->id));
        self::assertNull($sections->route(PublicPages::WORK, $code->id));
        self::assertSame(['index' => 'site_portfolio', 'category' => 'site_portfolio_category', 'work' => 'site_portfolio_work'], PortfolioSections::routes(PortfolioSections::MAIN));
    }

    #[Test]
    public function withoutSectionsNothingIsAsked(): void
    {
        $categories = $this->createMock(CategoryRepositoryInterface::class);
        $categories->expects(self::never())->method('findByIds');

        self::assertSame(PortfolioSections::MAIN, (new PortfolioSections($categories))->of(CategoryId::generate()));
    }

    /**
     * @param list<Category>              $known
     * @param array<string, list<string>> $config
     */
    private static function sections(array $known, array $config): PortfolioSections
    {
        $categories = self::createStub(CategoryRepositoryInterface::class);
        $categories->method('findByIds')->willReturnCallback(static fn (array $ids): array => array_values(array_filter(
            $known,
            static fn (Category $category): bool => [] !== array_filter($ids, static fn (mixed $id): bool => $id instanceof CategoryId && $id->equals($category->id)),
        )));

        return new PortfolioSections($categories, $config);
    }

    private static function category(string $slug): Category
    {
        return Category::create(CategoryId::generate(), ucfirst($slug), Slug::fromString($slug), null, LocaleVO::fromString('en'), 1, new \DateTimeImmutable());
    }
}
