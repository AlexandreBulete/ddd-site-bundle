# ddd-site-bundle

What a site says about itself — its name, tagline and logo, the fields it
declares (a starting year, an account on a network…) and the texts printed
around its content — as a reusable DDD Bounded Context for Symfony: edited
per language in a Sylius back office, printed from Twig, handed to Claude
through MCP tools.

## Installation

```bash
composer require alexandrebulete/ddd-site-bundle
bin/console doctrine:migrations:migrate
```

The tables `site_profile` and `site_profile_translation` come with the
bundle's own migration. The back-office screens are Sylius resources
(`/admin/site-settings`, `/admin/site-translations`); the bundle needs
[ddd-media-bundle](https://github.com/AlexandreBulete/ddd-media-bundle) for
the logo.

## Model

- `SiteSettings` — one per site: a `SiteIdentity` (name, tagline), its
  `SiteFields`, its `SiteTexts` and a logo. Everything but the tagline and
  the texts is the same in every language.
- `SiteTranslation` — the tagline and texts of a language other than the
  default one, one per language. Unwritten, the pages of that language show
  none: never the default language's words on another language's page.

Which fields and texts exist is the application's: the domain asks a
`SiteSchemaInterface`, which refuses a name it does not know or a value out
of its rules.

## Configuration

```yaml
ddd_site:
    default_name: '%app.name%'     # until someone saves the settings
    sections:                      # the back-office cards, in this order
        home: { label: Home page }
        seo: { label: Search engines, column: side }
    fields:                        # the same in every language: site.fields.<name>
        since: { label: Started in, type: integer, min: 1900, max: 2100 }
        instagram: { label: Instagram, type: handle, host: instagram.com }
        website: { label: Website, type: url }
    texts:                         # per language: site.texts.<name>
        heroTitle: { label: Headline, about: "the home page's headline", section: home }
        metaDescription: { label: Description, about: 'the description for search engines', section: seo, max: 300 }
```

- Field types: `text` (`max`), `integer` (`min`, `max`), `url`, `handle`
  (an account on `host`: `@name`, `name` or the profile's address, kept as
  `name`). An empty field is absent.
- Texts: `rows` (1 for a line), `max` (600 by default, 2000 at most), `help`
  under the field in the back office, `about` for Claude (the label when
  left out). A text without a `section` goes to a "Texts" card.
- Labels and helps are translation keys or plain text. Identity and logo
  cards are built in; a field goes to `identity` unless told otherwise.
- `twig_global: site` names the Twig global (`false` for none);
  `admin.enabled: false` drops the back office.

## Printing

```twig
{{ site.name }} · {{ site.tagline }}
{% if site.fields.since %}since {{ site.fields.since }}{% endif %}
<h1>{{ site.texts.heroTitle }}</h1>
```

`site.texts` and `site.tagline` are those of the request's language. Every
declared name is there, empty (or `null` for a field) when not written, so a
template never fails on a missing key. In PHP, `CurrentSite::text('name')`.

## With the other content packages

Each part loads only when its packages are installed.

| With | What the site gets |
|---|---|
| ddd-seo-bundle | `AddressRedirects::move()` (a 301 from the old address, for the application's own contents), the site's name in the search preview |
| + ddd-page-bundle | pages' SEO checks (`page`), sitemap, redirects after a new slug, `page` as a SEO content for the MCP tools |
| + ddd-blog-bundle | the same for posts (`post`) and categories (`blog_category`) |
| + ddd-portfolio-bundle | redirects after a work's or a category's new slug (their SEO kinds and sitemap come with the portfolio bundle) |
| ddd-menu-bundle + ddd-page-bundle | the pages as menu destinations (offline ones left out, one link per language) |
| ddd-blog-bundle | `posts` as a published content for the fixed pages |
| ddd-portfolio-bundle | `works` as a published content for the fixed pages |

Addresses come from the page and blog bundles' public routes
(`page.public_route`, `blog.public_routes`).

```yaml
ddd_site:
    # A page placed here lives at this route of the site, not at the page
    # route: left out of the pages' sitemap, linked there from menus.
    placement_routes: { about: about }
    # A blog category without a description: the first of these texts written.
    category_description_texts: [blogLead, metaDescription]
    # A fixed page is offered in a language once something it shows is
    # published in it; the default language always.
    fixed_pages:
        home: [posts, reviews]
        blog: [posts]
```

A kind of content of the application's own (`reviews`) implements
`PublishedContentInterface`. Templates get `fixed_page_alternates()` (the
language switch, hreflang) and `fixed_page_offered()` (noindex a language
with nothing published); the routes' sitemap entries follow the same rule.

## The default public site

A site that works before it has a design of its own: home, pages, blog and
contact, in every language of the site, with a plain theme (system fonts,
light and dark, nothing fetched from another domain).

```yaml
# config/packages/ddd_site.yaml
ddd_site:
    public:
        enabled: true
        # Each part on by default, and only when its package is installed.
        home: true        # /
        pages: true       # /{slug}, ddd-page-bundle, last of all routes
        blog: true        # /blog, /blog/category/{slug}, /blog/{slug}, ddd-blog-bundle
        portfolio: true   # /portfolio, /portfolio/category/{slug}, /portfolio/{slug}, ddd-portfolio-bundle
        contact: true     # /contact, ddd-contact-bundle
        testimonials: true # three on the home page, ddd-testimonial-bundle
        paths: { blog: blog, category: category, portfolio: portfolio, contact: contact }
        posts_per_page: 9

# config/routes/ddd_site.yaml
ddd_site:
    resource: .
    type: ddd_site
```

The routes are `site_home`, `site_page`, `site_blog`, `site_blog_category`,
`site_post`, `site_portfolio`, `site_portfolio_category`,
`site_portfolio_work` and `site_contact`, prefixed by language on a site in several
(`/en/blog`). Turned on, the bundle also sets what the others would ask for:
`page.public_route`, `blog.public_routes`, `portfolio.public_routes`, the
`blog` and `portfolio` fixed pages (offered once a post, a work, is published
in the language), and with ddd-seo-bundle the
`page`, `post` and `blog_category` kinds and their forms. With ddd-menu-bundle, the menu zones the theme prints (`main`, a single
menu; `footer`, a column per menu) and its own pages as link destinations. With
ddd-media-bundle it declares the image sizes the theme prints (`site_logo`,
`visual_card`, `visual_featured`, `visual_post`, `testimonial_photo`,
`work_card`, `work_large`). The application's own
settings win over each.

**Restyling.** The templates live under `@DddSite/theme/` (`layout`, `home`,
`page`, `contact`, `blog/index`, `blog/show`, `portfolio/index`,
`portfolio/show`, and the pieces in `_/`). Give
the application a path for the `DddSite` namespace and override them one by
one, or change the colours through the custom properties of
`asset('ddd-site/theme.css')`:

```yaml
twig:
    paths:
        '%kernel.project_dir%/templates/ddd_site': DddSite   # templates/ddd_site/theme/page.html.twig…
```

The theme prints the site's texts when they are declared: `homeTitle`,
`homeIntro`, `blogLead`, `portfolioLead`, `contactLead`, `footerText`,
`metaDescription` (`portfolioLead` is labelled by the bundle, declare it in
`ddd_site.texts` to use it).
The Flex recipe declares them, labelled by the bundle's translations
(`ddd_site.theme.text.*`, `ddd_site.theme.section.*`).
With ddd-testimonial-bundle, the home page shows the three first testimonials
online in the page's language (`_/testimonial.html.twig`).
With ddd-portfolio-bundle, it shows six featured works (the first six when
none is featured), and the portfolio lists the works with their covers
uncropped, filtered by category; a work's page shows all its pictures, its
facts, its description and the other works of its category
(`_/work_card.html.twig`).
Some categories can live apart from the portfolio, at their own address (a
sketchbook beside the professional work): `portfolio_sections`, keyed by the
address word, each listing its categories by their slug in the default
language. A section has the same three pages (`site_portfolio_<name>`,
`…_category`, `…_work`, dashes turned into underscores), its own entry among
the menu and SEO routes, and its works everywhere a work's address is printed
(back office, sitemap, menus). The home page and the main portfolio leave
them out. A work or category asked under the wrong address is sent to the
right one. The section's title is the translation
`portfolio.sections.<name>` (domain `ddd_site_theme`), its lead the site text
`<name>Lead` when declared.

```yaml
ddd_site:
    public:
        paths: { portfolio: work }
        portfolio_sections:
            sketchbook: { categories: [drawing, painting] }
```
Twig filters for every template: `long_date`, `number`, `excerpt`
(`ddd_site.timezone` for the dates); `site_feature('blog')` tells whether a
package is there.

## Use cases

| Command / query | Permission |
|---|---|
| `ChangeSiteIdentityCommand` (name, tagline, fields) | `site.change_site_identity` |
| `RewriteSiteTextsCommand` | `site.rewrite_site_texts` |
| `TranslateSiteTextsCommand` | `site.translate_site_texts` |
| `ChangeSiteLogoCommand` | `site.change_site_logo` |
| `FindSiteSettingsQuery`, `FindSiteTranslationQuery`, `FindSiteTranslationsQuery` | — |

## MCP tools

An MCP client (Claude, through [ddd-mcp-bundle](https://github.com/AlexandreBulete/ddd-mcp-bundle))
reads and writes the site's words: `get_site_texts` (per language, with what
each text is for) and `write_site_texts` (`tagline`, `texts` as a map). The
words are live as soon as written. Name, logo and fields stay in the back
office. The tools load only when ddd-mcp-bundle is installed; they call the
use cases through the buses, so an agent can do exactly what its role may.

## Seams

| Port | Default | Rebind for |
|---|---|---|
| `DomainEventPublisherInterface` | `ImmediateEventPublisher` (in-process, in the transaction) | an outbox |
| `SiteSettingsRepositoryInterface`, `SiteTranslationRepositoryInterface` | Doctrine | another storage |
| `SiteSchemaInterface` | `ConfiguredSiteSchema` (`ddd_site.fields`, `ddd_site.texts`) | a schema stored elsewhere |

## Development

```bash
composer qa    # phpstan (max, strict) + deptrac + phpunit
```

Integration tests run on SQLite in memory, or on the database given by
`DDD_TEST_DATABASE_URL` (CI: PostgreSQL, MySQL, SQLite).

## License

MIT
