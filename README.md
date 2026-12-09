# Laravel Web Starter Kit

**Status:** M01-03 accepted and merged. M01-04 benchmark baseline and verification plan are prepared for independent review.

An opinionated, security-first, performance-conscious starter kit for Laravel web applications: public-facing websites with a protected administration workspace, internal business applications, or hybrid applications serving both audiences. Server-rendered Blade, a reusable design system across public and authenticated surfaces, configurable identity and access, integrated audit/observability, lightweight spreadsheets, and local backup/recovery are the V1 targets. The root is a small replaceable public landing page. Its sign-in action uses the named `login` route when the authentication feature provides one. Until then, it shows an honest unavailable state without accepting credentials. No CMS or public business features are bundled by default.

## Run locally: new installation

Laravel lives in `api/`. Install Node dependencies in each app with `--prefix` or from that app directory; run Artisan from `api/`. For a clean checkout, start here; you do not need files from the old root layout.

Use PHP 8.4+ with PDO MySQL, Composer 2, Node 26/npm, and MySQL 8.4 LTS. Create an empty database and a dedicated database account; set its credentials in `api/.env`, never in version control.

```sh
composer --working-dir=api setup
npm ci --prefix api
npm ci --prefix web
npm --prefix api run build

# Edit api/.env: set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
cd api
php artisan app:install
php artisan serve
```

Open [localhost:8000](http://localhost:8000/). `composer setup` creates `api/.env` and generates an application key only when that file is missing. `app:install` runs migrations, syncs the access catalog, and prompts for the first admin in hybrid/internal mode. It prompts for the password without displaying it or accepting it as a CLI argument. Public mode does not create an admin. On MySQL, installers against the same existing database serialize migrations and catalog setup; the lock is released before prompting. If another setup holds the lock for 30 seconds, wait for it to finish and retry. For a custom web server, use `api/public` as its document root.

<details>
<summary>Already have a Laravel installation from before the folder move?</summary>

Skip this for a fresh setup. If you want to keep old accounts or uploads, stop the old app and workers and back up the original `.env`, database, and `storage/app/`. Reuse the original `APP_KEY` and database connection in `api/.env`; do not overwrite an existing file or database. For SQLite, use a consistent backup and point `DB_DATABASE` at the preserved file. Rebuild dependencies and assets rather than copying old caches. If an older checkout still has a root `node_modules/` or `vendor/`, those folders are no longer used. Keep or move them out of the repo after stopping old dev servers; this upgrade does not remove local files. If a pull reports a file collision, back up the named file before retrying; don't force the checkout.

</details>

## Customize the public surfaces

- Review the nine localized auth screens at `/__dev/auth/index` in local/testing environments. The catalog separates public access and password recovery from focused security checks (email verification, password confirmation, 2FA and recovery code). Navigation follows each flow and keeps the preview locale and theme. These local pages do not accept POST or send credentials. Google and Apple return local unavailable feedback only; there are no provider integrations. Auth layout lives in `api/resources/views/layouts/auth.blade.php`; the screen view and reusable field and provider partials are in `api/resources/views/pages/auth`. Password authentication uses Fortify at `/login`, with registration, verification and password resets configurable in `api/.env.example`. OAuth, TOTP enrollment, and recovery-code management remain separate.

- Edit the root page in `api/resources/views/pages/public/home/index.blade.php` or replace its route. The public and auth layouts live in `api/resources/views/layouts`. Use `APP_NAME`, `APP_BRAND_LOGO`, and `APP_BRAND_ICON` for the public header; the offline error views use the static app name only.
- Extend `api/resources/views/errors/<status>.blade.php` and `api/lang/{en,id}/errors.php` for error copy. Keep error views independent from Vite, browser JS, network fonts, sessions and service-backed settings. Run the `php artisan down` and `up` commands from `api/`; the generated HTML does not switch language per request.
- Use `App\Mail\AccountNotice` for reusable transactional notices. It renders `mail.account-notice` through Laravel Markdown as HTML and plain text. Pass translated subject, heading, body and an optional action label with a trusted application-generated URL. Set the recipient locale using `->locale($recipientLocale)`. The class does not generate login/reset links or register a sending workflow. Email prefers Plus Jakarta Sans only when installed in the rendering client and otherwise uses system fonts; it does not load Google Fonts.

## React and Blade fallback

React is the default for migrated screens (`APP_REACT_WORKSPACE=true`). Use the canonical routes, not preview URLs:

| `APP_MODE` | Canonical entry points |
| --- | --- |
| `public` | `/` serves the Laravel-rendered landing with a React intro. Account, login, and admin routes are not registered. |
| `internal` | `/` redirects to `/login` for guests or `/dashboard` for signed-in users. |
| `hybrid` (default) | Both the landing and the signed-in workspace are available. |

In internal/hybrid mode, the migrated workspace includes `/dashboard`, `/dashboard/help`, `/admin/users`, and the canonical account pages. Laravel still owns authorization, sessions, Fortify requests, and the versioned HTTP APIs. Public HTML, email, and standalone error pages still use Laravel templates.

To compare with Blade or roll back the presentation, set `APP_REACT_WORKSPACE=false` in `api/.env` and use the same URLs. If the deployment caches configuration/routes, rebuild both from `api/` with `php artisan config:cache && php artisan route:cache`. Disabling JavaScript is not the same as switching renderers. Keep comparison flags (`APP_*_PILOT`) off for a clean rollback; they can intentionally enable separate previews. The Node-only preview uses synthetic data and does not replace testing through Laravel.

**Optional Login body SSR pilot (review only):** This is not part of a normal build or deployment. To try it on a disposable installation, build the integrated assets first with `npm --prefix api run build`, then run `npm --prefix web run build:login-ssr-pilot` from the same checkout. The second command writes only static, credential-free markup to `api/storage/app/private/login-ssr-pilot.json` (or the same `LARAVEL_STORAGE_PATH` used by Laravel). Keep this file outside the web root and writable only by trusted build/deploy tooling. With both `APP_AUTH_PRESENTATION_PILOT=true` and `APP_REACT_WORKSPACE=true`, canonical `GET /login` can use this body while keeping the Blade document and Fortify form/session/CSRF. Existing auth-intro pilot behavior is unchanged. Missing, stale, or invalid artifacts, Vite hot mode, unsupported validation states and unavailable PHP DOM support use the original Blade body. Roll back by removing just the artifact (keeps the auth-intro pilot setting) or turning off `APP_AUTH_PRESENTATION_PILOT` and refreshing the config cache. No Node process is needed at request time.

See [#72](https://github.com/zckyachmd/laravel-web-starter-kit/issues/72) for migration and verification, and [M03-04](docs/M03-04.md) for the `web/` and `api/` boundaries.

## Repository layout and orchestration

| Location | Owns |
| --- | --- |
| `api/` | Laravel, Blade, the integrated asset build (`api/vite.config.js`), and PHP/browser tests. |
| `web/` | React source, tests, Vite/TypeScript configuration, and contract tooling. |
| `docs/` | Project documentation; `docs/contracts/` contains shared OpenAPI specs and synthetic fixtures. |
| Repository root and `.github/` | Project entry docs, shared developer settings, and CI. There is no root npm package or install. |

Each app has its own `package.json`, lockfile, and `node_modules/`. Laravel still serves the same URLs and loads compiled assets from `api/public/build`; this integrated build imports the React entry from `web/` and therefore needs both installs.

For React-only work from the repository root: `npm ci --prefix web`, `npm --prefix web run build`, `npm --prefix web run typecheck`, `npm --prefix web run test`, and `npm --prefix web run api:validate:mock`. These commands do not import PHP or read Laravel source. Run Laravel work with `composer --working-dir=api setup`, then `cd api` for Artisan, PHPUnit, Pint, PHPStan and Composer checks. The shared Blade build is `npm --prefix api run build` from the root. For local development, run `npm --prefix api run dev` at the root and `php artisan serve` inside `api/` in separate terminals. For a standalone React preview with synthetic data, run `npm --prefix web run build && npm --prefix web run preview` at the root. On that loopback preview, open `/__preview/auth/login` or `/__preview/auth/register` (add `?lang=id` for Indonesian). These read-only specimens show the shared React fields; they do not submit, authenticate, or create accounts.

## Start here

- [Product scope and requirements](docs/PRD.md) — approved V1 scope and exclusions.
- [Technical specification](docs/TECHNICAL.md) — architecture, data, configuration, storage, access and security contracts.
- [Design specification](DESIGN.md) — mandatory visual, interaction and component contracts.
- [Design system implementation](docs/DESIGN-SYSTEM.md) — semantic tokens, Blade primitive APIs and the local-only preview.
- [Workflow specification](docs/WORKFLOWS.md) — end-user behavior and recovery paths.
- [Security and observability](docs/SECURITY-OBSERVABILITY.md) — controls and evidence.
- [Operations and recovery](docs/OPERATIONS.md) — local deployment and future infrastructure boundaries.
- [Verification and performance](docs/VERIFICATION.md) — acceptance gates and benchmark plan.
- [Implementation roadmap](docs/ROADMAP.md) — ordered milestone and issue backlog.
- [ChatGPT/Codex collaboration](docs/COLLABORATION.md) — review handoffs and session goals.
- [Decision register](docs/DECISIONS.md) — approved choices vs open technical assessments.
- [Documentation plan](docs/DOCUMENTATION.md) — implementation-time documentation and bilingual guides.
- [AGENTS.md](AGENTS.md) — coding-agent entry point.

The starter kit includes Blade design primitives and composites, the dashboard shell, and Fortify authentication. Backup/restore and application-specific workflows remain outside this baseline. Foundation assessment evidence is recorded in [M01-01](docs/M01-01.md); production release gates remain open. No Docker, Redis, object storage or multi-node implementation in V1. The repository is intended to become a GitHub template after release approval, not before.

## Deployment mode

Set `APP_MODE` in `api/.env` before installation: `hybrid` (default) serves both areas, `public` serves the public site without account routes, and `internal` serves the signed-in product without a public landing page. Public-only installation runs migrations and syncs the access catalog but does not ask for or create an administrator. The mode never replaces auth feature flags or permissions. Run the Artisan cache commands from `api/`; no account data is removed.

## Verification

Provision a **separate disposable** MySQL 8.4 database named `starter_kit_test` and a dedicated account restricted to it. Tests recreate tables in that database; never point the test connection at real data. Export `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` (and `DB_SOCKET` if applicable), then run:

```sh
cd api
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress
composer check-platform-reqs
composer audit --locked
cd ..
npm --prefix web run api:check
npm --prefix web run api:validate:mock
npm --prefix web run typecheck
npm --prefix web run test
npm --prefix web run build
npm --prefix api run build
npm audit --prefix api
npm audit --prefix web
```

Tests refuse cached configuration and require the resolved connection to use MySQL and `starter_kit_test`. Clear cached configuration explicitly with `php artisan config:clear` before testing. PHPUnit forces MySQL and the `starter_kit_test` database. The integration test checks MySQL 8.4, InnoDB, factories and the native database drivers. CI additionally runs migrations, frontend build and secret scanning. SQLite is optional smoke tooling only and does not replace these tests. See [verification](docs/VERIFICATION.md) for later browser, security and release gates.

## Working agreement

Composer installs GrumPHP's Git hooks for development installs. If hooks were skipped, run `vendor/bin/grumphp git:init` after reviewing any existing hooks. Before a commit, GrumPHP runs Pint in check mode when PHP files are staged and checks the commit message. Write Conventional Commit subjects that describe the change, such as `feat(auth): add password reset` or `fix!: change access policy`. Accepted types are `build`, `chore`, `ci`, `docs`, `feat`, `fix`, `perf`, `refactor`, `revert`, `style`, and `test`; an optional scope uses lowercase letters, digits, `.`, `_`, `/` or `-`. The description must be at least 10 characters, the complete subject at most 100 characters, with no trailing period. Use `!` for a breaking change and explain its impact in the body; separate the body from the subject with a blank line. These messages provide changelog input, but do not generate a changelog automatically. Git merge commits are exempt. Pint checks the working tree, so stage all relevant PHP changes before committing. Hooks are local and can be bypassed; CI remains responsible for its existing checks. Run the full verification commands above before review.

Laravel Boost is installed as a development dependency with its MCP server configured for Codex. Boost runs in the local environment; restart Codex after installation to load the server.

Scope changes require an explicit decision update and owner approval. Implement one bounded issue at a time, with tests, evidence, and documentation. Do not mark a milestone complete solely because pages render or commands exit successfully.
