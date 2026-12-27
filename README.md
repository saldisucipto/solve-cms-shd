# Solve CMS SHD

Lightweight modular monolith CMS built on Laravel 13 for Apache/LiteSpeed shared hosting. Server-side rendering with Blade, jQuery for interactions, Tailwind CSS 3.4 compiled by Vite.

## Requirements

- PHP 8.3+
- Composer
- MySQL or MariaDB (SQLite is used locally by default)
- Node.js only for building frontend assets

Production hosting does not need Node.js, Redis, Docker, Supervisor, or Laravel Octane.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install
npm run build
```

`php artisan db:seed` creates the default roles, permissions, and the initial administrator from `CMS_ADMIN_EMAIL` and `CMS_ADMIN_PASSWORD` (defaults: `admin@example.com` / `password`). Change the password after the first login.

## Administration

- Login: `/admin/login`
- Dashboard: `/admin/dashboard`
- Appearance → Themes: `/admin/appearance/themes`
- Users: `/admin/users`
- Roles: `/admin/roles`
- Permissions: `/admin/permissions`
- Profile: `/admin/profile`

Authentication uses Laravel session authentication with login rate limiting, session regeneration, and deactivated-user blocking. Authorization uses Gate and Policy with `module.action` permissions (`users.view`, `posts.publish`, `settings.update`, ...). Permission catalog lives in `config/cms.php`; `AccessSeeder` syncs it into roles and permissions.

Admin icons use Font Awesome Free (`@fortawesome/fontawesome-free`, Solid and Regular webfonts) bundled locally through Vite. Sidebar navigation items carry icon classes in the central `$sections` configuration in `resources/views/admin/components/sidebar.blade.php`; views render icons through the `x-admin::icon` Blade component (`resources/views/admin/components/icon.blade.php`).

Default roles: Super Admin (all permissions), Administrator (CMS administration without access management), Editor (content, taxonomy, navigation view), Author (own posts, media upload, read-only taxonomy).

## Content management

- Posts: draft, published, and scheduled states; category; tags; excerpt; featured image; SEO fields. Authors manage their own drafts only and cannot publish. Publishing requires `posts.publish`.
- Pages: draft/published states, slug, template selection, SEO fields.
- Categories and tags: auto-generated unique slugs; deleting a category leaves posts uncategorised; deleting a tag detaches it from posts.
- Media library: public-disk uploads with server-side MIME and size validation, alt text, generated storage names, and an AJAX picker for featured images, logos, and favicons. Media in use by posts or settings cannot be deleted.
- Navigation: menus with ordered internal/external items and move up/down controls.
- Settings: site name, description, URL, logo, favicon, active theme, and SEO defaults (stored in the `settings` table).

## Frontend

- Routes: `/` homepage, `/blog` listing, `/blog/{slug}` post detail, `/category/{slug}` category listing, `/{slug}` dynamic page.
- Dynamic pages resolve through the route fallback controller, so they never shadow blog, category, admin, health, or storage routes. Only single-segment GET paths are treated as pages, and page slugs matching `config('cms.reserved_slugs')` (`admin`, `blog`, `category`, `storage`, `up`) are rejected on save.
- Only published content is public. Scheduled posts become visible once `published_at` is due; drafts never render.
- Theme engine: `ThemeResolver` selects the active theme from the `active_theme` setting, falls back to `CMS_ACTIVE_THEME`, then to the bundled `default` theme. Installed themes live in `storage/app/themes/<slug>/` and follow Solve Theme Package Specification (STPS) 1.1. The bundled `default` theme in `resources/views/themes/default/` remains the immutable recovery fallback and may use the legacy layout without a `views/` subdirectory. Unknown, invalid, or traversal-style slugs resolve to `default`.
- Theme views use the `theme::` Blade namespace. The bundled theme ships layout, homepage, blog listing, post detail, category listing, dynamic page, post card, and SEO partial.
- Theme assets are published by copy to `public/themes/<slug>/` (copied to `public_html/themes/<slug>/` on deployment); `theme_asset('css/theme.css')` returns the public URL with a manifest version query string, or an empty string when the file is not published.
- SEO: each page sets a title and description; the layout renders `<title>`, meta description, canonical URL, Open Graph, and Twitter card tags. Post/page meta fields override the defaults from settings.

## Theme engine (Dynamic Theme Management — Phases 1–5)

Theme source is stored outside the web root:

```text
storage/app/themes/<slug>/          installed themes (STPS 1.1)
public/themes/<slug>/               published theme assets (copied, not symlinked)
resources/views/themes/default/     bundled recovery theme
storage/app/theme-backups/<slug>/   reserved for versioned backups (Phase 2)
```

Minimal STPS 1.1 manifest, `theme.json`:

```json
{
    "name": "Corporate Business",
    "slug": "corporate-business",
    "version": "1.0.0",
    "spec_version": "1.1",
    "description": "A corporate theme.",
    "author": "Example",
    "requires": {
        "cms": ">=1.0.0",
        "php": ">=8.3"
    }
}
```

Rules enforced by the manifest loader:

- `theme.json` must be a JSON object no larger than 256 KB.
- `slug` must match the theme directory and use lowercase alphanumeric/hyphen format.
- `spec_version` must equal the supported STPS version (1.1).
- `version` must be semantic (`1.0.0`).
- `requires.cms` and `requires.php` accept simple constraints (`>=`, `>`, `<`, `<=`, `=`, `^`, `~`, space-separated AND).
- `views`, `assets`, `settings`, `homepage_sections`, and `screenshot` are optional relative paths; absolute paths, `..` segments, drive letters, and URL schemes are rejected.
- The theme must contain `views/layouts/app.blade.php` (or `layouts/app.blade.php` for a legacy bundled theme).

Runtime services live in `app/Modules/Themes/`:

- `ThemeManifestLoader` parses and validates `theme.json`.
- `ThemeRegistry` discovers installed and bundled themes, with installed themes taking precedence by slug.
- `ThemeViewResolver` replaces the `theme` Blade namespace and flushes the view finder cache per resolution.
- `ThemeAssetResolver` resolves published asset URLs; `theme_asset()` is available globally.
- `ThemeContext` holds the resolved theme and preview context for the current request; `ResetThemeContext` clears it at the start of every web request.
- `ThemeResolver` in `app/Services/Theme/` keeps the existing resolver API (`current`, `path`, `isValid`, `configured`, `view`) and adds `manifest()`, `context()`, `preview()`, and `viewFor()`.

### Theme manager (Phase 2)

Appearance → Themes is available at `/admin/appearance/themes`. Permissions live in the `Appearance` group in `config/cms.php`: `themes.view`, `themes.install`, `themes.preview`, `themes.activate`, `themes.update`, `themes.export`, `themes.delete`, `themes.restore`, `themes.customize`, `themes.publish`. The `Administrator` role receives all theme permissions; `Super Admin` receives them through the global Gate bypass. Existing installations must re-run `php artisan db:seed --force` to sync new permissions and role assignments.

Features:

- Install from ZIP. Extraction is staged in `storage/app/theme-staging/<random>/` before validation and move. New themes stay inactive.
- Secure ZIP extraction rejects path traversal, absolute paths, drive letters, backslashes, symlink/special entries, duplicate entries, oversized files, oversized total payload, too many entries, suspicious compression ratios, invalid archives, and invalid manifests. Limits are configured under `cms.themes.limits`.
- Activation validates the manifest and layout, publishes assets, and writes `active_theme`; failures leave the previous theme active. The bundled `default` theme remains the recovery fallback.
- Preview uses a signed URL with expiration (`cms.themes.limits.preview_ttl_minutes`, default 30) and requires authentication plus `themes.preview`. Preview renders the selected theme through `ThemeContext` without changing `active_theme`; public visitors stay on the active theme.
- Update validates the package slug, creates a backup, swaps the source through staging with rollback, republishes assets, and verifies the installed layout. Theme configuration is keyed by slug (Phase 3) so updates do not remove customization.
- Backups are stored in `storage/app/theme-backups/<slug>/<version>/` with at most `cms.themes.max_backups` (default 5) per theme. Restore validates the backup, preserves it during pruning, swaps atomically, and republishes assets.
- Export produces a re-importable ZIP of the installed theme and excludes `.env*`, `vendor`, `node_modules`, `.git`, `.svn`, `.hg`, `storage`, `theme-backups`, `database`, logs, SQL, SQLite, and `.bak` files. Customization values are not stored in theme source.
- Delete removes only installed theme directories managed by the system, never the bundled default and never the active theme. Published assets and theme backups for that slug are removed.
- Theme details show manifest metadata, update upload, backup list, create backup, restore, export, delete, and screenshot served only to authorized admin users.

### Customization schema engine (Phase 3)

Theme customization is declarative. Themes may ship `config/settings.json` and `config/homepage-sections.json`; the manifest declares them with `settings` and `homepage_sections`. Both files use `schema_version` and must match the engine major version configured by `cms.themes.schema_version` (default `1.0`). Themes without these files use an empty schema.

Settings schema shape:

```json
{
    "schema_version": "1.0",
    "groups": {
        "branding": {
            "label": "Branding",
            "fields": {
                "site_title": {
                    "type": "text",
                    "label": "Site title",
                    "default": "Solve CMS SHD",
                    "max_length": 120
                }
            }
        }
    }
}
```

Homepage sections schema shape:

```json
{
    "schema_version": "1.0",
    "sections": [
        {
            "key": "hero",
            "type": "hero",
            "label": "Hero",
            "enabled_by_default": true,
            "fields": {
                "heading": {
                    "type": "text",
                    "label": "Heading",
                    "default": "Welcome",
                    "required": true
                }
            }
        }
    ]
}
```

Field types: `text`, `textarea`, `number`, `boolean`, `select`, `color`, `image`, `url`, `email`, `repeater`. Supported constraints: `required`, `default`, `max_length`, `rows`, `min`/`max`, `options`, `min_items`/`max_items`. Repeater items contain ordinary fields; nested repeaters are rejected. Select options accept either a value-to-label object or a list of labels.

Rules:

- Settings field keys are lowercase snake_case, grouped; full paths use dots (`branding.site_title`).
- Homepage section keys and types use lowercase slug format (`hero`, `call-to-action`).
- Defaults are validated when the schema is loaded. Invalid types, options, bounds, defaults, duplicate section keys, unsupported schema majors, missing declared schema files, and invalid JSON fail with `ThemeSchemaException`.
- Content validation returns complete values: missing fields are filled with defaults, unknown fields and unknown sections are discarded, colors are lowercased, numbers and booleans are normalized, and repeaters are reindexed.
- Validation failures use Laravel `ValidationException` with path-based keys such as `settings.colors.primary`, `sections.hero.content.heading`, or `sections.services.content.items.0.title`.
- Schema compatibility is major-version based. `ThemeSchema::isCompatibleWith()` accepts `null`, `1.x`, and composite `1.0/1.0`, and rejects other majors or malformed versions.
- Installation, update, and activation load and validate the theme schema. A package with an invalid schema is rejected before replacement.

Database tables created in this phase:

- `theme_configurations`: unique `theme_slug`, `published_settings`, `draft_settings`, `schema_version`, timestamps.
- `theme_homepage_sections`: `theme_slug`, `section_key`, `section_type`, published/draft content, enabled, and order fields; unique `(theme_slug, section_key)`.

Models: `ThemeConfiguration` and `ThemeHomepageSection` with array/boolean/integer casts. The bundled default theme now ships example settings and homepage section schemas covering every field type.

### Customizer UI (Phase 4)

Appearance → Themes → Customize opens the customizer. Permission: `themes.customize`.

Routes:

- `GET /admin/appearance/themes/{theme}/customize` — Theme Settings.
- `PUT /admin/appearance/themes/{theme}/customize/settings` — save settings draft.
- `GET /admin/appearance/themes/{theme}/customize/sections` — Homepage Sections.
- `PUT /admin/appearance/themes/{theme}/customize/sections` — save sections draft.

Behavior:

- Forms are generated from the theme schema; no hardcoded per-theme fields.
- Theme Settings renders every settings group and field with type-appropriate controls: text, textarea, number, boolean, select, color picker with hex sync, image field with Media Library picker/preview, URL, email, and repeater.
- Homepage Sections shows enable/disable, order, up/down movement, section content, and repeater item add/remove controls (`resources/js/admin.js`).
- Repeater templates use `__INDEX__`, so new rows get unique input names and control IDs. Max items disable the add button; min items disable removal at the minimum.
- Section move buttons reorder cards and renumber order inputs.
- Values load from draft columns first, then published columns, then schema defaults. Unknown fields/sections are discarded by validation.
- Save writes only draft columns: `theme_configurations.draft_settings` and `theme_homepage_sections.draft_*`. Published columns are never modified by the customizer. Draft saves are transactional and store `schema_version`.
- Customizer works for bundled and installed themes. Themes without schemas show an empty-state message.

### Draft, preview, publish, and runtime helpers (Phase 5)

Routes (customizer):

- `POST /admin/appearance/themes/{theme}/customize/publish` — permission `themes.publish`.
- `POST /admin/appearance/themes/{theme}/customize/settings/reset` — permission `themes.customize`, resets settings draft to schema defaults.
- `POST /admin/appearance/themes/{theme}/customize/sections/reset` — permission `themes.customize`, resets section drafts to schema defaults.

Publish behavior:

- Validates the draft settings and draft sections against the theme schema before any write.
- Runs in a database transaction: writes `published_settings`, copies validated section values into `published_content`, `published_enabled`, `published_order`, and normalizes draft columns to the same validated values. Sections removed from the schema are deleted.
- Clears runtime cache for the theme slug (`themes.{slug}.settings`, `themes.{slug}.sections`). Cache is also flushed on theme update, restore, and delete.
- Validation failures change nothing.
- Reset buttons only reset drafts.

Runtime helpers (`app/Modules/Themes/helpers.php`):

```blade
{{ theme_setting('branding.site_title', 'Default title') }}
<link rel="stylesheet" href="{{ theme_asset('css/theme.css') }}">

@foreach (theme_sections() as $section)
    <section data-type="{{ $section['type'] }}">
        <h2>{{ $section['content']['heading'] ?? '' }}</h2>
    </section>
@endforeach
```

- `theme_setting($key, $default = null)` resolves dotted keys from merged published settings and schema defaults.
- `theme_sections()` returns enabled sections sorted by published order, each with `key`, `type`, `label`, `order`, and validated `content`.
- Both helpers use draft values during a signed preview request (`ThemeContext` preview + `ThemeResolver` preview manifest). Public requests always use published values and schema defaults.
- Published values are cached for 3600 seconds per theme slug; preview reads drafts directly without cache.
- Theme views decide how to render settings and sections; the bundled default theme schema is an example and does not itself call these helpers.

Phase 5 status: complete.

### Security hardening (Phase 6)

Additional protections and regression coverage:

- ZIP extraction rejects Unix special files (FIFO, device, socket) in addition to symlinks, enforces a maximum path depth of 20, and keeps existing file-count, size, ratio, duplicate, absolute-path, and traversal checks.
- Theme installation, update, activation, preview, export, delete, backup, restore, customize, and publish routes are covered by granular permission tests; a role with only `themes.view` cannot install, activate, export, delete, back up, restore, customize, publish, or preview, and a role with only `themes.preview` can preview but cannot open the manager.
- Deleting an installed theme removes its `theme_configurations` and `theme_homepage_sections` rows in a transaction, its installed source, published assets, and backups.
- A stored customization `schema_version` with a different major version is treated as incompatible: runtime helpers and the customizer fall back to schema defaults, and publishing is blocked until defaults are reset. This prevents publishing data shaped for a different schema generation.
- Asset publishing refuses to replace a symlinked public theme path; external symlink targets are left untouched and activation fails safely.
- Preview signatures are bound to the theme path; swapping the theme segment invalidates the signature.
- Installation errors never include project, storage, staging, or theme filesystem paths.
- Theme source, staging, and backups are asserted to live under `storage/` outside the public web root; published theme assets live under `public/themes/`.
- URL and image fields reject backslash paths in addition to control characters, unsupported schemes, and absolute URLs outside http/https.

Phase 6 status: complete.

## Narayana Consulting theme

The Narayana Consulting corporate theme lives in `theme-packages/narayana-consulting/` and is installable as `theme-packages/narayana-consulting.zip` (rebuild with `php scripts/build-narayana-theme.php`).

Install:

1. Open **Appearance → Themes** and install `theme-packages/narayana-consulting.zip`.
2. Open **Theme details → Customize** and review Branding, Colors, Header, Services, Industries, Approach, About, Contact, Footer, and CTA.
3. Publish the customization draft and activate the theme.
4. Run `php artisan db:seed --class=NarayanaContentSeeder --force` to create the `about`, `services`, `industries`, `contact`, `privacy-policy`, and `terms-conditions` pages, the `main` navigation menu, sample Insights posts/categories, and CMS site settings.

Theme package contents:

- `config/settings.json` and `config/homepage-sections.json` — full Theme Customizer schema with Indonesian default content, brand colors, services, industries, approach steps, values, FAQ, contact, footer, and CTA.
- `views/` — layout, home sections, about/services/industries/contact pages, service detail, Insights listing/detail, category listing, components, and SEO/structured-data partials.
- `assets/` — self-contained CSS, vanilla JS, locally bundled Manrope/Inter fonts, and brand-native SVG visuals. No CDN dependency.
- `screenshot.png` and `README.md`.

CMS integration added for this theme:

- `theme_setting()`, `theme_sections()`, and `theme_asset()` used throughout; customization is draft/publish managed through the existing theme manager.
- Navigation comes from the existing Navigation module menu (`header.menu_slug`, default `main`) through `FrontendComposer`.
- Insights listing supports search and category filtering; post detail includes related articles.
- Frontend routes: `GET /services/{slug}` (service detail from published theme settings), `POST /contact` (validated inquiry form + mail to configured contact email, throttled), and `GET /sitemap.xml`.
- Structured data: Organization (layout), BreadcrumbList, Article, and Service.
- Theme pages (`about`, `services`, `industries`, `contact`) are resolved through existing CMS Pages and specialized theme views; privacy and terms placeholders are CMS pages.

Placeholders and assets:

- The official Narayana Consulting logo file is not present in this workspace. The theme does not redraw the logo; upload it in **Customize → Branding → Logo** (or CMS Settings logo is used as fallback). Until then, a typographic wordmark is rendered.
- Contact details, map embed URL, and social links default to empty placeholders rather than invented data. The inquiry form requires a configured contact email before it can send.
- No stock photography is bundled; image fields accept Media Library images, with brand-native SVG visual fallbacks.
- Fonts: Manrope and Inter (SIL Open Font License), bundled under `assets/fonts/`.
## SEO Engine (CMS Core)

SEO is owned by the CMS core module `app/Modules/SEO/`, not by individual themes.

Module structure:

- `Models/` — polymorphic `SeoMetadata` (title, description, focus keyword, canonical, robots index/follow/directives, Open Graph, Twitter, structured data type, breadcrumb visibility, sitemap inclusion/priority/changefreq) and `Redirect` (source path, destination, 301/302, active state, hits, last hit).
- `Services/` — `SeoManager`, `MetaResolver`, `CanonicalResolver`, `OpenGraphGenerator`, `StructuredDataGenerator`, `BreadcrumbGenerator`, `SitemapGenerator`, `RobotsManager`, `RedirectManager`, `SeoAnalyzer`, and slug-change observer.
- `Runtime/` — `SeoContext`, `SeoMetadata`, `StructuredDataResolver`.
- `Resources/Views/` — centralized `seo::meta`, `seo::json-ld`, `seo::breadcrumbs`, admin settings/redirects, and reusable admin SEO panel.
- `Database/Migrations/` — `seo_metadata`, `redirects`, media SEO columns.

### Content integration

`Page`, `Post`, `Category`, and `Tag` use `HasSeoMetadata` (`seo()` relation). Generic content types can use `SeoManager::saveForSubject()` and `SeoManager::forView()`.

Admin SEO panel appears on page, post, category, and tag create/edit forms. It includes:

- General SEO: SEO title, meta description, focus keyword, canonical URL, indexing/following.
- Social sharing: Open Graph title/description/image/type, Twitter card/title/description/image, Media Library picker.
- Advanced: robots directives, structured data type, breadcrumb visibility, sitemap inclusion/priority/change frequency.
- Search preview and social preview simulations (clearly labeled as simulation).
- SEO analysis with Passed / Warning / Needs Improvement statuses and recommendations. Analysis is guidance only and never blocks saving.

Fallback order:

- Title: SEO record title → legacy `meta_title` → content title → homepage title override → default SEO title → site name.
- Description: SEO record description → legacy `meta_description` → excerpt/content summary → default SEO description → site description.
- Open Graph and Twitter metadata fall back to SEO title/description, featured image, default social image, and site logo.
- Canonical: custom canonical → current URL with trailing-slash normalization, query cleanup, optional preferred domain and protocol.
- Search result pages are `noindex, follow` and canonicalize to the listing URL.

### Structured data

JSON-LD is generated centrally and rendered once via `@include('seo::json-ld')`:

- Organization and WebSite on the homepage (only using configured organization data; no invented address/phone/ratings/reviews).
- WebPage / AboutPage / ContactPage / CollectionPage depending on context.
- Article / BlogPosting / NewsArticle for posts with actual author, dates, image, publisher, and main entity URL.
- Service / ProfessionalService for service contexts with provider and optional image.
- BreadcrumbList when breadcrumbs are visible and at least two levels exist.

Themes only render metadata; theme-specific meta tags and duplicate JSON-LD were removed from the bundled and Narayana themes.

### Sitemap and robots

- `GET /sitemap.xml` — cached XML sitemap; automatically switches to a sitemap index when more than 45,000 URLs (`/sitemap/{page}.xml` chunks).
- Includes homepage, published pages, published posts, categories/tags with published posts, and theme services when available. Drafts, noindex records, `sitemap_include=0`, and redirected source URLs are excluded.
- Respects `seo_sitemap_enabled`, `seo_sitemap_content_types`, per-content sitemap settings, priority, change frequency, and custom canonical URLs.
- Cache is flushed on content/SEO metadata/settings changes.
- `GET /robots.txt` — environment-aware: development/staging disallows crawling by default; production allows public crawling, disallows `/admin` and `/storage`, and declares the sitemap. Custom robots text is configurable and validated for basic syntax and accidental CSS/JS blocking. The route replaces the old static `public/robots.txt`; on existing deployments remove `public_html/robots.txt` once so the dynamic route is served.

### Redirects and slugs

- `RedirectManager` handles 301/302, active/inactive, hit counters, duplicate source detection, loop prevention, and chain rejection.
- Middleware `ResolveSeoRedirects` runs in the web group before content rendering; technical paths (`/admin`, `/storage`, `/sitemap`, `/robots`) are protected.
- Slug changes on published pages and posts (and categories/tags) create a 301 redirect from the old URL when the source is not used by other content.
- Admin UI: **Settings → SEO → Redirect Manager**.

### SEO settings

Admin route `/admin/settings/seo` (permissions `seo.view`, `seo.update`; Administrator gets both). Run `php artisan migrate --force` and `php artisan db:seed --force` on existing installations to add SEO tables and permissions. Settings stored through existing `SettingsService`:

- General: default title format (`{title} — {site_name}`), homepage title override, default description, preferred domain, canonical protocol, default Open Graph type, Twitter card, default social image.
- Organization: name, logo, description, email, phone, address, social profiles.
- Indexing: default index/follow, sitemap enabled, sitemap content types, robots directives.
- Technical: custom robots.txt with validation warnings.
- Theme content SEO page: `/admin/settings/seo/theme-content` lets administrators edit SEO metadata for theme-defined services and industries (stored as `theme-service` / `theme-industry` subjects).

### Media SEO

Media Library now stores `alt_text`, `title`, `caption`, and `description`. Alt text is used by SEO analysis and should describe the image purpose; filenames are not auto-used as alt text.

### Verification

`NarayanaContentSeeder` seeds the Narayana pages, navigation, sample Insights posts, and homepage SEO defaults. `tests/Feature/SEO/SeoEngineTest.php` covers metadata fallbacks, custom social metadata, article/category/tag/page metadata, noindex/sitemap exclusions, admin panel save, settings, redirects, slug-change 301s, robots environment behavior, analyzer, media fields, structured data, service context, and search noindex/canonical.

## Development

```bash
npm run dev
php artisan serve
```

## Build

```bash
npm run build
```

Compiled assets are written to `public/build` and must exist before deployment.

## Shared hosting deployment

The project directory stays outside `public_html`. Only public assets are copied.

```dotenv
DEPLOY_ENABLED=true
DEPLOY_PUBLIC_PATH=../public_html
DEPLOY_CREATE_SYMLINK=true
DEPLOY_SYMLINK_NAME=storage
```

```bash
php artisan deploy --dry-run   # show the plan, change nothing
php artisan deploy             # interactive confirmation
php artisan deploy --force     # skip confirmation, validations still run
php artisan deploy --no-symlink
```

Deployment behavior:

- Copies the whole `public` directory recursively, overwriting same-name files.
- Never deletes unmanaged destination files, uploads, or the storage directory.
- Generates `public_html/index.php` with the absolute project path, validated with `php -l` and replaced atomically.
- Creates `public_html/storage` as a symlink to `<project>/storage/app/public`.
- Stops with a clear error if the storage target already exists as a real directory or points elsewhere.
- Does not run migrations or destructive commands.
- Writes `storage/logs/deploy.log`; dry runs write nothing.

Migration in production is explicit:

```bash
php artisan migrate --force
```

## Production checklist

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, real database credentials.
- First deploy: `php artisan migrate --force`, then `php artisan db:seed --force` (creates roles, permissions, settings, admin user), then change the admin password. Run `php artisan db:seed --force` again after upgrading to sync new permissions (including the `themes.*` permission group).
- Build assets locally with `npm run build` before uploading; the server does not need Node.js.
- `php artisan optimize` caches config, routes, events, and views; `php artisan optimize:clear` reverts it.
- `storage/` and `bootstrap/cache/` must be writable by the web server user.
- `php artisan deploy --dry-run` first, then `php artisan deploy --force`; confirm `public_html/index.php` points at the project path and `public_html/storage` is a symlink.
- Security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) are applied to every response; HSTS is added on secure production requests.
- Custom 404 and 500 views never expose stack traces or exception details.
- Settings resolve once per request through a singleton `SettingsService`; `posts` has a composite `(status, published_at)` index for public listing queries.

## Testing

```bash
php artisan test
vendor/bin/pint --test
```

## Architecture

```text
app/
├── Core/
│   ├── Contracts/
│   ├── Exceptions/
│   └── Support/
├── Modules/            Dashboard, Users, Access, Content, Media, Taxonomy, Navigation, Settings, Themes
├── Providers/
└── Services/
    ├── Deployment/
    └── Theme/          ThemeResolver, FrontendComposer

resources/
├── css/                admin.css, frontend.css
├── js/                 admin.js, frontend.js, modules/
└── views/
    ├── admin/
    └── themes/default/

config/
├── cms.php             active frontend theme
└── deploy.php          deployment configuration
```

Every module provider is registered explicitly in `bootstrap/providers.php` and registers its own routes, views, and migrations. No dynamic module discovery.

Authorization uses Laravel Gate and Policy with `module.action` permission names. Admin and frontend layouts and assets are fully separated; frontend themes cannot alter the admin theme.

## Roadmap

1. Phase 1 — Foundation and deployment engine (complete)
2. Phase 2 — Administration: auth, users, roles, permissions, admin theme, dashboard (complete)
3. Phase 3 — CMS core: posts, pages, categories, tags, media, navigation, settings (complete)
4. Phase 4 — Frontend: theme resolver, homepage, blog, pages, SEO (complete)
5. Phase 5 — Stabilization: security headers, custom error pages, settings singleton, hosting contract tests, production checklist (complete)
6. Dynamic Theme Management Phase 1 — Theme engine foundation: manifest loader, registry, resolver, view/asset resolvers, runtime context (complete)
7. Dynamic Theme Management Phase 2 — Theme manager: install, secure ZIP extraction, listing, activation, preview, export, update, backup, restore, delete, admin UI (complete)
8. Dynamic Theme Management Phase 3 — Customization schema engine: field registry, settings/sections schemas, defaults, validation, repeaters, schema compatibility, configuration tables (complete)
9. Dynamic Theme Management Phase 4 — Customizer UI: schema-driven Theme Settings, Homepage Sections editor, ordering, enable/disable, repeaters, Media Library and color integration, draft saves (complete)
10. Dynamic Theme Management Phase 5 — Draft, preview, publish, reset defaults, cache invalidation, runtime helpers (complete)
11. Dynamic Theme Management Phase 6 — Testing and hardening: ZIP depth/special-file checks, permission matrix, schema mismatch handling, delete cleanup, symlink protection, path disclosure checks, hosting assertions (complete)
12. Advanced SEO Engine — CMS Core: polymorphic SEO metadata, admin SEO panel/analyzer, Open Graph/Twitter, JSON-LD, sitemap index, robots, canonical, redirects, slug-change redirects, SEO settings, media SEO (complete)
