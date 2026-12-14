<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle;

use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\DoctrineSiteSettingsRepository;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\LogoIdType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteFieldsType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine\Type\SiteTextsType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\FixedPageLanguages;
use AlexandreBulete\DddSiteBundle\Infrastructure\Languages\PublishedContentInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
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
 * @phpstan-type SiteConfig array{admin: array{enabled: bool}, default_name: string, placement_routes: array<string, string>, fixed_pages: array<string, list<string>>, category_description_texts: list<string>, twig_global: string|false, sections: array<string, SectionRule>, fields: array<string, FieldRule>, texts: array<string, TextRule>}
 */
final class DddSiteBundle extends AbstractBundle
{
    protected string $extensionAlias = 'ddd_site';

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
            ->append(self::fieldsNode())
            ->append(self::textsNode())
        ->end();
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
        $services->get(FixedPageLanguages::class)
            ->arg('$fixedPages', $config['fixed_pages'])
            ->arg('$contents', tagged_iterator('ddd_site.published_content'));

        $container->parameters()
            ->set('ddd_site.placement_routes', $config['placement_routes'])
            ->set('ddd_site.category_description_texts', $config['category_description_texts']);

        if ($config['admin']['enabled']) {
            $container->import($this->getPath() . '/config/services_admin.php');
        }
        // The glue with the other content packages, each only when installed.
        $page = self::hasBundle($builder, 'AlexandreBulete\\DddPageBundle\\DddPageBundle');
        $blog = self::hasBundle($builder, 'AlexandreBulete\\DddBlogBundle\\DddBlogBundle');
        $seo = self::hasBundle($builder, 'AlexandreBulete\\DddSeoBundle\\DddSeoBundle');
        if ($page) {
            $container->import($this->getPath() . '/config/services_page.php');
        }
        if ($blog) {
            $container->import($this->getPath() . '/config/services_blog.php');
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
        if ($page && self::hasBundle($builder, 'AlexandreBulete\\DddMenuBundle\\DddMenuBundle')) {
            $container->import($this->getPath() . '/config/services_menu.php');
        }
        if (self::hasBundle($builder, DoctrineMigrationsBundle::class)) {
            $container->import($this->getPath() . '/config/services_migrations.php');
        }
        if (self::hasBundle($builder, 'AlexandreBulete\\DddMcpBundle\\DddMcpBundle')) {
            $container->import($this->getPath() . '/config/services_mcp.php');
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

        if (true === self::rawSetting($builder, 'admin.enabled', true)) {
            // DddSyliusBundle only globs the application's own resources.
            $builder->prependExtensionConfig('sylius_resource', [
                'mapping' => ['paths' => [$this->getPath() . '/src/Infrastructure/Sylius/Resource']],
            ]);
        }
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
