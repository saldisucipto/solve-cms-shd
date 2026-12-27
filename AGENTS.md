# Solve CMS SHD — Agent Rules

Laravel 13 modular monolith CMS for Apache/LiteSpeed shared hosting. Blade + jQuery + Tailwind CSS 3.4, compiled with Vite. Production does not need Node.js, Redis, Docker, Supervisor, or Octane.

## Hard rules

- Do not change the approved architecture without explicit approval.
- No SPA framework, no microservices, no Redis or queue workers as mandatory dependencies.
- Do not introduce packages unless necessary.
- Modules live in `app/Modules/<Name>/` under the `App\Modules\<Name>\` namespace. Register every module provider explicitly in `bootstrap/providers.php`. No dynamic discovery or activation.
- Keep controllers thin. Validation goes in Form Requests, authorization in Gate/Policy, business logic in Services.
- Admin and frontend assets/layouts stay separated. Admin views: `resources/views/admin/`. Frontend themes: `resources/views/themes/<theme>/`, selected by `CMS_ACTIVE_THEME`.
- Use the Laravel Filesystem API for uploads. Never trust client filenames. Private files never go on the public disk.
- `.env`, `vendor`, `storage`, and source code must never be reachable through the browser.
- Deployment must stay non-destructive: copy public assets only, never move source into `public_html`, never run migrations automatically, never delete unmanaged files, uploads, or storage.
- Run `php artisan test` and `vendor/bin/pint --test` before declaring work done.
- Update documentation when architecture or behavior changes.

## Deployment engine

- Command: `php artisan deploy` with `--dry-run`, `--force`, `--no-symlink`.
- Services: `app/Services/Deployment/` (manager, validator, public sync, index generator, storage link manager).
- Config: `config/deploy.php` + `DEPLOY_*` environment variables.
- Index generator writes `public_html/index.php` with the absolute project path, validated with `php -l`, replaced atomically.
- Storage symlink: `public_html/{DEPLOY_SYMLINK_NAME}` -> `<project>/storage/app/public`. Existing real directories are never removed; deployment stops with a clear error.
- Deployment logs go to `storage/logs/deploy.log`. Never log secrets or `.env` contents.

## Workflow

- Follow the roadmap phase by phase. A phase must be tested and declared finished before the next one starts. Do not build the whole CMS at once.
- Development: `composer install`, `npm install`, `npm run dev`.
- Build: `npm run build` (required before deployment).
- Database: `php artisan migrate`, `php artisan db:seed`.
- Optimization: `php artisan optimize`.
- Production migration is explicit: `php artisan migrate --force`.

## Phase status

- Phase 1 — Foundation & Deployment Engine: complete.
- Phase 2 — Administration: complete. Session auth, users, roles, permissions, admin theme, dashboard.
- Phase 3 — CMS Core: complete. Posts, pages, categories, tags, media library, navigation menus, settings.
- Phase 4 — Frontend: complete. Theme resolver with `default` fallback, homepage, blog, post detail, category listing, dynamic pages via route fallback, SEO metadata.
- Phase 5 — Stabilization: complete. Global security headers, custom 404/500 views, singleton `SettingsService`, `posts (status, published_at)` index, hosting contract tests, production checklist.
- MVP definition of done: met. Next: no further roadmap phases; keep architecture stable.
- Narayana Consulting theme package: `theme-packages/narayana-consulting/` + `NarayanaContentSeeder` + frontend theme routes (services detail, contact form, SEO-owned sitemap); active locally.
- SEO Engine: CMS core module `app/Modules/SEO/` (metadata, admin panel/analyzer, JSON-LD, sitemap, robots, redirects, settings, media SEO) complete. `public/robots.txt` is dynamic via route; do not recreate static file.
- Dynamic Theme Management: Phases 1–6 complete (theme engine foundation + theme manager + customization schema engine + customizer UI + draft/preview/publish/runtime helpers + hardening).
