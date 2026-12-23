<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle;

use AlexandreBulete\DddSiteBundle\Infrastructure\Blog\PublishedPosts;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\PortfolioSections;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\PublishedWorks;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteSettingsRepository;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LogoIdType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteFieldsType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteTextsType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\FixedPageLanguages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\PublishedContentInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Routing\PublicRoutes;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\BlogController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\PortfolioController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\ContactController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\HomeController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller\PageController;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\SiteFormatsExtension;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Component\AssetMapper\AssetMapper;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

/**
 * What a site says about itself: its name, tagline and logo, the fields it
 * declares (a starting year, an account on a network…) and the texts printed
 * around its content, written per language in a Sylius back office, printed
 * from the Twig global `site`, and handed to Claude through MCP tools.
 *
 * @phpstan-import-type TextRule from ConfiguredSiteSchema
 * @phpstan-import-type FieldRule from ConfiguredSiteSchema
 * @phpstan-import-type SectionRule from ConfiguredSiteSchema
 *
 * @phpstan-type PublicConfig array{enabled: bool, home: bool, pages: bool, blog: bool, portfolio: bool, contact: bool, testimonials: bool, posts_per_page: int, paths: array{blog: string, category: string, contact: string, portfolio: string}, portfolio_sections: array<string, array{categories: list<string>}>}
 * @phpstan-type SiteConfig array{admin: array{enabled: bool}, public: PublicConfig, timezone: ?string, default_name: string, placement_routes: array<string, string>, fixed_pages: array<string, list<string>>, category_description_texts: list<string>, twig_global: string|false, sections: array<string, SectionRule>, fields: array<string, FieldRule>, texts: array<string, TextRule>}
 */
final class DddSiteBundle extends AbstractBundle
{
    protected string $extensionAlias = 'ddd_site';

    /**
     * The image sizes of the default theme (ddd-media-bundle), twice the
     * displayed size for sharp screens, never enlarged.
     */
    private const array IMAGE_SIZES = [
        // The logo in the header: 48 px high.
        'site_logo' => ['quality' => 90, 'filters' => ['relative_resize' => ['heighten' => 96]]],
        // Post visuals, cropped to the frame of each place.
        'visual_card' => ['quality' => 82, 'filters' => ['thumbnail' => ['size' => [720, 405], 'mode' => 'outbound']]],
        'visual_featured' => ['quality' => 82, 'filters' => ['thumbnail' => ['size' => [1600, 450], 'mode' => 'outbound']]],
        'visual_post' => ['quality' => 85, 'filters' => ['thumbnail' => ['size' => [1600, 686], 'mode' => 'outbound']]],
        // The author of a testimonial, in a 64 px circle.
        'testimonial_photo' => ['quality' => 82, 'filters' => ['thumbnail' => ['size' => [128, 128], 'mode' => 'outbound']]],
        // Works: a cover in a list, uncropped; a picture on the work's page.
        'work_card' => ['quality' => 82, 'filters' => ['relative_resize' => ['widen' => 800]]],
        'work_large' => ['quality' => 86, 'filters' => ['thumbnail' => ['size' => [2000, 2000], 'mode' => 'inset']]],
    ];

    public function configure(DefinitionConfigurator $definition): void
    {
        $children = $definition->rootNode()->children();
        $children
            ->arrayNode('admin')
                ->addDefaultsIfNotSet()
                ->children()
                    ->booleanNode('enabled')
                        ->defaultTrue()
                        ->info('Sylius back-office screens. Turn off for a headless deployment.')
                    ->end()
                ->end()
            ->end()
            ->scalarNode('default_name')
                ->defaultValue('Site')
                ->cannotBeEmpty()
                ->info('The site\'s name until someone saves its settings.')
            ->end()
            ->arrayNode('placement_routes')
                ->info('With ddd-page-bundle: a page placed here lives at this route of the site, not at the page route (sitemap, menus, SEO checks): placement => route.')
                ->example(['about' => 'about'])
                ->useAttributeAsKey('placement')
                ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
            ->arrayNode('fixed_pages')
                ->info('The fixed pages (routes without a slug) offered in a language only once something they show is published in it: route => kinds of content (posts, or the application\'s own PublishedContentInterface). The default language is always offered.')
                ->example(['home' => ['posts'], 'blog' => ['posts']])
                ->useAttributeAsKey('route')
                ->arrayPrototype()->scalarPrototype()->cannotBeEmpty()->end()->end()
            ->end()
            ->arrayNode('category_description_texts')
                ->info('With ddd-blog-bundle and ddd-seo-bundle: the site texts a blog category without a description of its own is described by, the first written one.')
                ->example(['blogLead', 'metaDescription'])
                ->scalarPrototype()->cannotBeEmpty()->end()
            ->end()
            ->scalarNode('twig_global')
                ->defaultValue('site')
                ->info('The name of the Twig global (site.name, site.texts.x…); false for none.')
            ->end()
            ->arrayNode('sections')
                ->info('The back-office sections the fields and texts go into, in this order: name => label (or {label, help, column: main|side}). "identity" and "logo" are built in.')
                ->example(['home' => 'Home page', 'seo' => ['label' => 'Search engines', 'column' => 'side']])
                ->useAttributeAsKey('name')
                ->arrayPrototype()
                    ->beforeNormalization()
                        ->ifString()
                        ->then(static fn (string $label): array => ['label' => $label])
                    ->end()
                    ->children()
                        ->scalarNode('label')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('help')->defaultNull()->end()
                        ->enumNode('column')->values(['main', 'side'])->defaultValue('main')->end()
                    ->end()
                ->end()
            ->end();
        $children
            ->append(self::publicNode())
            ->scalarNode('timezone')
                ->defaultNull()
                ->info('The time zone of the dates the pages print (long_date); null: PHP\'s default.')
            ->end()
            ->append(self::fieldsNode())
            ->append(self::textsNode())
        ->end();
    }

    private static function publicNode(): ArrayNodeDefinition
    {
        $segment = static fn (string $name, string $default): NodeDefinition => (new TreeBuilder($name, 'scalar'))->getRootNode()
            ->defaultValue($default)
            ->validate()
                ->ifTrue(static fn (mixed $value): bool => !is_string($value) || 1 !== preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value))
                ->thenInvalid('An address segment is lowercase letters, digits and dashes: %s')
            ->end();
        $public = (new TreeBuilder('public'))->getRootNode();
        $public
                ->info('A public site out of the box: the routes and templates of a default theme (@DddSite/theme/…), each template to override in the application. Import the routes with `{resource: ., type: ddd_site}`.')
                ->canBeEnabled()
                ->children()
                    ->booleanNode('home')->defaultTrue()->info('The home page, at /.')->end()
                    ->booleanNode('pages')->defaultTrue()->info('With ddd-page-bundle: the pages at /{slug}, last of all routes.')->end()
                    ->booleanNode('blog')->defaultTrue()->info('With ddd-blog-bundle: the blog, its categories and its posts.')->end()
                    ->booleanNode('portfolio')->defaultTrue()->info('With ddd-portfolio-bundle: the portfolio, its categories and its works, and the featured works on the home page.')->end()
                    ->booleanNode('contact')->defaultTrue()->info('With ddd-contact-bundle: a contact page.')->end()
                    ->booleanNode('testimonials')->defaultTrue()->info('With ddd-testimonial-bundle: the testimonials online on the home page, three at most.')->end()
                    ->integerNode('posts_per_page')->defaultValue(9)->min(1)->end()
                    ->arrayNode('paths')
                        ->info('The words of the addresses: /blog, /blog/category/{slug}, /portfolio, /portfolio/category/{slug}, /contact.')
                        ->addDefaultsIfNotSet()
                        ->children()
                            ->append($segment('blog', 'blog'))
                            ->append($segment('category', 'category'))
                            ->append($segment('portfolio', 'portfolio'))
                            ->append($segment('contact', 'contact'))
                        ->end()
                    ->end()
                    ->arrayNode('portfolio_sections')
                        ->info('With the portfolio: categories shown at their own address, apart from it (a sketchbook beside the professional work). Keyed by the address word (/sketchbook); each lists its categories by their address in the default language. Its title is the `portfolio.sections.<name>` translation (domain ddd_site_theme), its lead the site text `<name>Lead`, if declared.')
                        ->useAttributeAsKey('name')
                        ->validate()
                            ->ifTrue(static fn (mixed $sections): bool => is_array($sections) && [] !== array_filter(array_keys($sections), static fn (int|string $name): bool => 1 !== preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $name)))
                            ->thenInvalid('A portfolio section is named by an address segment: lowercase letters, digits and dashes.')
                        ->end()
                        ->arrayPrototype()
                            ->children()
                                ->arrayNode('categories')
                                    ->isRequired()
                                    ->requiresAtLeastOneElement()
                                    ->scalarPrototype()->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end();

        return $public;
    }

    private static function fieldsNode(): ArrayNodeDefinition
    {
        $fields = (new TreeBuilder('fields'))->getRootNode();
        $fields
                ->info('What else the site says about itself, the same in every language: name => {label, type, …}. Printed as site.fields.<name>.')
                ->example(['since' => ['label' => 'Started in', 'type' => 'integer', 'min' => 1900, 'max' => 2100], 'instagram' => ['label' => 'Instagram', 'type' => 'handle', 'host' => 'instagram.com']])
                ->useAttributeAsKey('name')
                ->validate()
                    ->ifTrue(static fn (array $fields): bool => [] !== array_filter(array_keys($fields), static fn (int|string $name): bool => 1 !== preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $name)))
                    ->thenInvalid('A field name is letters, digits and "_", starting with a letter: %s')
                ->end()
                ->arrayPrototype()
                    ->beforeNormalization()
                        ->ifString()
                        ->then(static fn (string $label): array => ['label' => $label])
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $field): bool => ConfiguredSiteSchema::HANDLE === $field['type'] && null === $field['host'])
                        ->thenInvalid('A "handle" field names the network\'s host (instagram.com…): %s')
                    ->end()
                    ->children()
                        ->scalarNode('label')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('help')->defaultNull()->end()
                        ->scalarNode('section')->defaultValue('identity')->cannotBeEmpty()->end()
                        ->enumNode('type')
                            ->values([ConfiguredSiteSchema::TEXT, ConfiguredSiteSchema::INTEGER, ConfiguredSiteSchema::URL, ConfiguredSiteSchema::HANDLE])
                            ->defaultValue(ConfiguredSiteSchema::TEXT)
                        ->end()
                        ->integerNode('min')->defaultNull()->info('integer: the smallest value.')->end()
                        ->integerNode('max')->defaultNull()->info('integer: the largest value; text: the longest.')->end()
                        ->scalarNode('host')->defaultNull()->info('handle: the network\'s host, for its profile addresses.')->end()
                    ->end()
                ->end();

        return $fields;
    }

    private static function textsNode(): ArrayNodeDefinition
    {
        $texts = (new TreeBuilder('texts'))->getRootNode();
        $texts
                ->info('The texts printed around the content, written per language: name => {label, section, …}. Printed as site.texts.<name>.')
                ->example(['heroTitle' => ['label' => 'Home headline', 'about' => "the home page's headline", 'section' => 'home'], 'metaDescription' => ['label' => 'Description', 'section' => 'seo', 'max' => 300]])
                ->useAttributeAsKey('name')
                ->validate()
                    ->ifTrue(static fn (array $texts): bool => [] !== array_filter(array_keys($texts), static fn (int|string $name): bool => 1 !== preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $name)))
                    ->thenInvalid('A text name is letters, digits and "_", starting with a letter: %s')
                ->end()
                ->arrayPrototype()
                    ->beforeNormalization()
                        ->ifString()
                        ->then(static fn (string $label): array => ['label' => $label])
                    ->end()
                    ->children()
                        ->scalarNode('label')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('help')->defaultNull()->info('Shown under the field, in the back office.')->end()
                        ->scalarNode('about')->defaultNull()->info('What the text is for and where it shows, for Claude (get_site_texts). The label when left out.')->end()
                        ->scalarNode('section')->defaultValue('texts')->cannotBeEmpty()->end()
                        ->integerNode('rows')->defaultValue(2)->min(1)->info('1: a line; more: a box of that many rows.')->end()
                        ->integerNode('max')->defaultValue(600)->min(1)->max(2000)->end()
                    ->end()
                ->end();

        return $texts;
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var SiteConfig $config */
        $container->import($this->getPath() . '/config/services.php');
        $services = $container->services();
        $sections = $config['sections'];
        // A text without a section of its own goes to a default one.
        foreach ($config['texts'] as $text) {
            if ('texts' === $text['section'] && !isset($sections['texts'])) {
                $sections['texts'] = ['label' => 'ddd_site.section.texts', 'help' => null, 'column' => 'main'];
            }
        }
        $services->get(ConfiguredSiteSchema::class)
            ->arg('$texts', $config['texts'])
            ->arg('$fields', $config['fields'])
            ->arg('$sections', $sections);
        $services->get(DoctrineSiteSettingsRepository::class)->arg('$defaultName', $config['default_name']);
        $fixedPages = $config['fixed_pages'];

        // The glue with the other content packages, each only when installed.
        $page = self::hasBundle($builder, 'AlexandreBulete\\DddPageBundle\\DddPageBundle');
        $blog = self::hasBundle($builder, 'AlexandreBulete\\DddBlogBundle\\DddBlogBundle');
        $seo = self::hasBundle($builder, 'AlexandreBulete\\DddSeoBundle\\DddSeoBundle');
        $menu = self::hasBundle($builder, 'AlexandreBulete\\DddMenuBundle\\DddMenuBundle');
        $contact = self::hasBundle($builder, 'AlexandreBulete\\DddContactBundle\\DddContactBundle');
        $testimonial = self::hasBundle($builder, 'AlexandreBulete\\DddTestimonialBundle\\DddTestimonialBundle');
        $portfolio = self::hasBundle($builder, 'AlexandreBulete\\DddPortfolioBundle\\DddPortfolioBundle');

        $public = $config['public'];
        $routes = [
            'home' => $public['enabled'] && $public['home'],
            'pages' => $public['enabled'] && $public['pages'] && $page,
            'blog' => $public['enabled'] && $public['blog'] && $blog,
            'portfolio' => $public['enabled'] && $public['portfolio'] && $portfolio,
            'contact' => $public['enabled'] && $public['contact'] && $contact,
        ];
        $portfolioSections = $routes['portfolio'] ? array_map(static fn (array $section): array => $section['categories'], $public['portfolio_sections']) : [];
        $services->get(PublicRoutes::class)
            ->tag('routing.loader')
            ->arg('$enabled', $routes)
            ->arg('$paths', $public['paths'])
            ->arg('$portfolioSections', array_map('strval', array_keys($portfolioSections)));
        $services->get(SiteFormatsExtension::class)
            ->arg('$timezone', $config['timezone'])
            ->arg('$features', [
                'blog' => $blog,
                'portfolio' => $routes['portfolio'],
                'pages' => $page,
                'menu' => $menu,
                'seo' => $seo,
                'contact' => $routes['contact'],
                'testimonials' => $routes['home'] && $config['public']['testimonials'] && $testimonial,
                'antispam' => self::hasBundle($builder, 'AlexandreBulete\\DddAntispamBundle\\DddAntispamBundle'),
            ]);
        self::publicControllers($container, $routes, $public['posts_per_page']);
        // The blog of the default site is offered in a language once a post
        // is published in it.
        if ($routes['blog'] && !isset($fixedPages['site_blog'])) {
            $fixedPages['site_blog'] = [PublishedPosts::KIND];
        }
        if ($routes['portfolio'] && !isset($fixedPages['site_portfolio'])) {
            $fixedPages['site_portfolio'] = [PublishedWorks::KIND];
        }
        foreach (array_keys($portfolioSections) as $name) {
            $fixedPages[PortfolioSections::routes($name)['index']] ??= [PublishedWorks::KIND];
        }
        $services->get(FixedPageLanguages::class)
            ->arg('$fixedPages', $fixedPages)
            ->arg('$contents', tagged_iterator('ddd_site.published_content'));

        $container->parameters()
            ->set('ddd_site.placement_routes', $config['placement_routes'])
            ->set('ddd_site.category_description_texts', $config['category_description_texts']);

        if ($config['admin']['enabled']) {
            $container->import($this->getPath() . '/config/services_admin.php');
        }
        if ($page) {
            $container->import($this->getPath() . '/config/services_page.php');
        }
        if ($blog) {
            $container->import($this->getPath() . '/config/services_blog.php');
        }
        if ($portfolio && $routes['portfolio']) {
            $container->import($this->getPath() . '/config/services_portfolio.php');
            $services->get(PortfolioSections::class)->arg('$sections', $portfolioSections);
        }
        if ($testimonial && $routes['home'] && $config['public']['testimonials']) {
            $container->import($this->getPath() . '/config/services_testimonial.php');
        }
        if ($seo) {
            $container->import($this->getPath() . '/config/services_seo.php');
        }
        if ($seo && $page) {
            $container->import($this->getPath() . '/config/services_seo_page.php');
        }
        if ($seo && $blog) {
            $container->import($this->getPath() . '/config/services_seo_blog.php');
        }
        if ($seo && $portfolio && $routes['portfolio']) {
            $container->import($this->getPath() . '/config/services_seo_portfolio.php');
        }
        if ($page && $menu) {
            $container->import($this->getPath() . '/config/services_menu.php');
        }
        if (self::hasBundle($builder, DoctrineMigrationsBundle::class)) {
            $container->import($this->getPath() . '/config/services_migrations.php');
        }
        if (self::hasBundle($builder, 'AlexandreBulete\\DddMcpBundle\\DddMcpBundle')) {
            $container->import($this->getPath() . '/config/services_mcp.php');
        }
    }

    /**
     * The controllers of the routes switched on, and only them: each needs
     * its package's services.
     *
     * @param array{home: bool, pages: bool, blog: bool, portfolio: bool, contact: bool} $routes
     */
    private static function publicControllers(ContainerConfigurator $container, array $routes, int $postsPerPage): void
    {
        $controllers = array_filter([
            HomeController::class => $routes['home'],
            PageController::class => $routes['pages'],
            BlogController::class => $routes['blog'],
            PortfolioController::class => $routes['portfolio'],
            ContactController::class => $routes['contact'],
        ]);
        foreach (array_keys($controllers) as $class) {
            $controller = $container->services()->set($class)
                ->autowire()
                ->autoconfigure()
                ->tag('controller.service_arguments');
            if (BlogController::class === $class) {
                $controller->arg('$postsPerPage', $postsPerPage);
            }
        }
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(PublishedContentInterface::class)
            ->addTag('ddd_site.published_content');
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('doctrine', [
            'dbal' => ['types' => [
                LogoIdType::NAME => LogoIdType::class,
                LocaleType::NAME => LocaleType::class,
                SiteFieldsType::NAME => SiteFieldsType::class,
                SiteTextsType::NAME => SiteTextsType::class,
            ]],
            'orm' => [
                'mappings' => [
                    'DddSite' => [
                        'type' => 'xml',
                        'is_bundle' => false,
                        'dir' => $this->getPath() . '/src/Infrastructure/Doctrine/Mapping/Model',
                        'prefix' => 'AlexandreBulete\\DddSiteBundle\\Domain\\Model',
                        'alias' => 'DddSite',
                    ],
                    'DddSiteValueObject' => [
                        'type' => 'xml',
                        'is_bundle' => false,
                        'dir' => $this->getPath() . '/src/Infrastructure/Doctrine/Mapping/ValueObject',
                        'prefix' => 'AlexandreBulete\\DddSiteBundle\\Domain\\ValueObject',
                        'alias' => 'DddSiteValueObject',
                    ],
                ],
            ],
        ]);
        if (self::hasBundle($builder, DoctrineMigrationsBundle::class)) {
            $builder->prependExtensionConfig('doctrine_migrations', ['enable_service_migrations' => true]);
        }
        $builder->prependExtensionConfig('framework', [
            'translator' => ['paths' => [$this->getPath() . '/translations']],
        ]);

        $global = self::rawSetting($builder, 'twig_global', 'site');
        if (is_string($global) && '' !== $global) {
            $builder->prependExtensionConfig('twig', ['globals' => [$global => '@' . CurrentSite::class]]);
        }

        $page = self::hasBundle($builder, 'AlexandreBulete\\DddPageBundle\\DddPageBundle');
        $blog = self::hasBundle($builder, 'AlexandreBulete\\DddBlogBundle\\DddBlogBundle');
        $portfolio = self::hasBundle($builder, 'AlexandreBulete\\DddPortfolioBundle\\DddPortfolioBundle');
        // The default theme's stylesheet: asset('ddd-site/theme.css').
        if (class_exists(AssetMapper::class)) {
            $builder->prependExtensionConfig('framework', [
                'asset_mapper' => ['paths' => [$this->getPath() . '/assets' => 'ddd-site']],
            ]);
        }
        // The image sizes the default theme prints, the application's own
        // definitions winning.
        if (self::hasBundle($builder, 'Liip\\ImagineBundle\\LiipImagineBundle')) {
            $builder->prependExtensionConfig('liip_imagine', ['filter_sets' => self::IMAGE_SIZES]);
        }
        if (true === self::rawSetting($builder, 'public.enabled', false)) {
            // The back office links contents to their public address.
            if ($page) {
                $builder->prependExtensionConfig('page', ['public_route' => 'site_page']);
            }
            if ($blog && true === self::rawSetting($builder, 'public.blog', true)) {
                $builder->prependExtensionConfig('blog', ['public_routes' => ['post' => 'site_post', 'category' => 'site_blog_category']]);
            }
            if ($portfolio && true === self::rawSetting($builder, 'public.portfolio', true)) {
                $builder->prependExtensionConfig('portfolio', ['public_routes' => ['work' => 'site_portfolio_work', 'category' => 'site_portfolio_category']]);
            }
            // The menus the default theme prints, and its own pages as
            // destinations of a link, labelled in each language.
            if (self::hasBundle($builder, 'AlexandreBulete\\DddMenuBundle\\DddMenuBundle')) {
                $builder->prependExtensionConfig('menu', self::menuDefaults($blog, self::hasBundle($builder, 'AlexandreBulete\\DddContactBundle\\DddContactBundle'), $builder));
            }
        }
        if (self::hasBundle($builder, 'AlexandreBulete\\DddSeoBundle\\DddSeoBundle')) {
            $builder->prependExtensionConfig('seo', self::seoDefaults($page, $blog, $portfolio && true === self::rawSetting($builder, 'public.portfolio', true), self::portfolioSectionNames($builder)));
        }

        if (true === self::rawSetting($builder, 'admin.enabled', true)) {
            // DddSyliusBundle only globs the application's own resources.
            $builder->prependExtensionConfig('sylius_resource', [
                'mapping' => ['paths' => [$this->getPath() . '/src/Infrastructure/Sylius/Resource']],
            ]);
        }
    }

    /**
     * The zones the default theme prints (`main`, `footer`), and the routes
     * of the public site that are on.
     *
     * @return array{zones: array<string, array{label: string, single?: bool}>, routes: array<string, string>}
     */
    private static function menuDefaults(bool $blog, bool $contact, ContainerBuilder $builder): array
    {
        $routes = [];
        if (true === self::rawSetting($builder, 'public.home', true)) {
            $routes['site_home'] = 'ddd_site.menu.route.home';
        }
        if ($blog && true === self::rawSetting($builder, 'public.blog', true)) {
            $routes['site_blog'] = 'ddd_site.menu.route.blog';
        }
        if (self::hasBundle($builder, 'AlexandreBulete\\DddPortfolioBundle\\DddPortfolioBundle') && true === self::rawSetting($builder, 'public.portfolio', true)) {
            $routes['site_portfolio'] = 'ddd_site.menu.route.portfolio';
            foreach (self::portfolioSectionNames($builder) as $name) {
                $routes[PortfolioSections::routes($name)['index']] = $name;
            }
        }
        if ($contact && true === self::rawSetting($builder, 'public.contact', true)) {
            $routes['site_contact'] = 'ddd_site.menu.route.contact';
        }

        return [
            'zones' => [
                'main' => ['label' => 'ddd_site.menu.zone.main', 'single' => true],
                'footer' => ['label' => 'ddd_site.menu.zone.footer'],
            ],
            'routes' => $routes,
        ];
    }

    /**
     * What the SEO screens edit for the pages, posts and categories, and the
     * forms that get a SEO block. The application may add to each kind or
     * declare its own.
     *
     * @param list<string> $sections the portfolio's sections
     *
     * @return array<string, mixed>
     */
    private static function seoDefaults(bool $page, bool $blog, bool $portfolio, array $sections = []): array
    {
        $config = ['kinds' => [], 'forms' => [], 'routes' => ['site_home' => 'ddd_site.seo.route.home']];
        if ($page) {
            $config['kinds']['page'] = [
                'label' => 'ddd_site.seo.kind.page',
                'variables' => ['title' => 'ddd_site.seo.variable.page_title', 'site' => 'ddd_site.seo.variable.site'],
                'preview' => ['title' => ['title'], 'description' => ['body']],
            ];
            $config['forms']['AlexandreBulete\\DddPageBundle\\Infrastructure\\Symfony\\Form\\PageType'] = 'page';
        }
        if ($blog) {
            $config['kinds']['post'] = [
                'label' => 'ddd_site.seo.kind.post',
                'type' => 'article',
                'variables' => ['title' => 'ddd_site.seo.variable.post_title', 'category' => 'ddd_site.seo.variable.category', 'site' => 'ddd_site.seo.variable.site'],
                'preview' => ['title' => ['title'], 'description' => ['excerpt', 'body']],
            ];
            $config['kinds']['blog_category'] = [
                'label' => 'ddd_site.seo.kind.blog_category',
                'variables' => ['title' => 'ddd_site.seo.variable.category_name', 'site' => 'ddd_site.seo.variable.site'],
                'preview' => ['title' => ['name'], 'description' => ['description']],
            ];
            $config['forms']['AlexandreBulete\\DddBlogBundle\\Infrastructure\\Symfony\\Form\\Type\\PostType'] = 'post';
            $config['forms']['AlexandreBulete\\DddBlogBundle\\Infrastructure\\Symfony\\Form\\Type\\CategoryType'] = 'blog_category';
            $config['routes']['site_blog'] = 'ddd_site.seo.route.blog';
        }
        // The works and categories are SEO kinds of ddd-portfolio-bundle; the
        // portfolio's own page is the site's.
        if ($portfolio) {
            $config['routes']['site_portfolio'] = 'ddd_site.seo.route.portfolio';
            foreach ($sections as $name) {
                $config['routes'][PortfolioSections::routes($name)['index']] = $name;
            }
        }

        return $config;
    }

    /**
     * The portfolio's sections, before the config tree is processed: the
     * names given in any of the application's configs.
     *
     * @return list<string>
     */
    private static function portfolioSectionNames(ContainerBuilder $builder): array
    {
        $names = [];
        foreach ($builder->getExtensionConfig('ddd_site') as $config) {
            $public = is_array($config) ? ($config['public'] ?? null) : null;
            $sections = is_array($public) ? ($public['portfolio_sections'] ?? null) : null;
            if (is_array($sections)) {
                foreach (array_keys($sections) as $name) {
                    $names[(string) $name] = true;
                }
            }
        }

        return array_keys($names);
    }

    /**
     * A setting before the config tree is processed: the last one given, or
     * the default.
     */
    private static function rawSetting(ContainerBuilder $builder, string $path, mixed $default): mixed
    {
        $value = $default;
        foreach ($builder->getExtensionConfig('ddd_site') as $config) {
            $node = $config;
            foreach (explode('.', $path) as $key) {
                if (!is_array($node) || !array_key_exists($key, $node)) {
                    continue 2;
                }
                $node = $node[$key];
            }
            $value = $node;
        }

        return $value;
    }

    private static function hasBundle(ContainerBuilder $builder, string $class): bool
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return in_array($class, $bundles, true);
    }
}
