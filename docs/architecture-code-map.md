# Architecture and dependency map

## Runtime architecture

Zayan Hardware is an Arabic-first RTL PHP MVC application. The public document root is `public/`; the request path is `public/index.php` → Core bootstrap/router → route table → controller → service/model → PDO database → PHP view/JSON response.

- Routes: `config/routes.php`.
- Core infrastructure: `app/core/` (bootstrap, routing, request/response, CSRF, sessions, logging).
- Controllers: `app/controllers/`.
- Domain services: `app/services/`.
- Persistence: `app/models/` and MySQL/MariaDB.
- Views: `app/views/`; frontend assets: `public/js/` and `public/css/`.
- Private uploads and logs are outside `public/`.

## Post composer

The create flow is a single direct-publish composer:

1. `app/views/issues/create.php` renders the RTL composer.
2. `public/js/post-composer.js` manages type selection, optional device/steps sections, and multiple image previews.
3. `POST /issues/create` is handled by `IssueController` with authentication, CSRF, rate limiting, server-side validation, and the existing private-media pipeline.
4. `ContentWriteService` coordinates transactional issue creation and attachment persistence.
5. `Issue` persists the post and related discussion/repair lifecycle.

Help Request is the default type; Knowledge Sharing is the second type; Work Showcase is the image-first third type. Help/knowledge posts require a body, while Work Showcase requires at least one image and allows an optional caption. The server derives the internal title. Device, ordered steps, and images are optional for help/knowledge posts. Workshop entries are excluded from the general feed and appear in the profile “طاولتي” gallery with likes and the existing discussion comments. The composer does not save drafts, synchronize state, or record audio. Published-post audio playback remains a compatibility-only read path.

## Database lifecycle

`database/fresh_install.sql` is the only canonical schema source. The numbered incremental SQL directory, managed migration runner/ledger, and browser migration-file viewer are removed. A schema change updates the canonical SQL and disposable-database CI tests; import it only into a newly created empty database.

The CI workflow `.github/workflows/database-migrations.yml` retains its historical filename but tests the canonical fresh-install schema on disposable MySQL/MariaDB services. It does not replay incremental migrations.

## Security boundaries

- Mutations require authentication, CSRF, server-side validation, and rate limiting where appropriate.
- Object ownership and administrator status are checked server-side at the model/service boundary.
- Private media is served only after authorization, canonical path containment, MIME checks, and safe streaming headers.
- Database diagnostics in the admin terminal are read-only (`db status`, `db tables`, `db preflight`). No SQL or migration execution is exposed through HTTP.
- Technical posts, replies, diagnostics, repair outcomes, attachments, edit history, reputation, and audit history retain their physical-delete protections.

## Verification boundaries

Static source maps and GitHub CI do not prove the owner's XAMPP database, local `.env`, filesystem, browser behavior, or deployment. Record those states separately.