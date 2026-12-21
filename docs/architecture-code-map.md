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

1. `app/views/issues/create.php` renders the RTL composer: type, device, an auto-growing fault editor with integrated automatically visible first numbered step with a plus action on the last row, and image picker. The regular create heading is brand green and omits eyebrow/subtitle copy.
2. `public/js/post-composer.js` manages type selection, dynamic numbered step inputs, multiple image previews and actions, and the focused crop/back/save-crop dialog.
3. `POST /issues/create` is handled by `IssueController` with authentication, CSRF, rate limiting, server-side validation, and the existing private-media pipeline. Each non-empty line from `steps_text` is converted into one ordered step.
4. `ContentWriteService` coordinates transactional issue creation and attachment persistence.
5. `Issue` persists the post and related discussion/repair lifecycle.

Help Request is the default type and Knowledge Sharing is the second type; Work Showcase is reached separately from the profile “طاولتي” upload action. Help/knowledge posts require one details body; there is no user-facing title field. The legacy title column stores a neutral type label only, and the body is rendered once. Device and ordered steps are optional and visible on entry; images are optional for help/knowledge posts. Work Showcase requires at least one image and allows an optional caption. Workshop entries are excluded from the general feed and appear in the profile “طاولتي” gallery with likes and existing discussion comments. The composer does not save drafts, synchronize state, or record audio. Published-post audio playback remains a compatibility-only read path.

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