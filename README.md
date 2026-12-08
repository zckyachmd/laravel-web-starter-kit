# Laravel Web Starter Kit

**Status:** M01-03 accepted and merged. M01-04 benchmark baseline and verification plan are prepared for independent review.

An opinionated, security-first, performance-conscious starter kit for Laravel web applications: public-facing websites with a protected administration workspace, internal business applications, or hybrid applications serving both audiences. Server-rendered Blade, a reusable design system across public and authenticated surfaces, configurable identity and access, integrated audit/observability, lightweight spreadsheets, and local backup/recovery are the V1 targets. The root is a small replaceable public landing page. Its sign-in action uses the named `login` route when the authentication feature provides one. Until then, it shows an honest unavailable state without accepting credentials. No CMS or public business features are bundled by default.

## Customize the public surfaces

- Review the nine localized auth screens at `/__dev/auth/index` in local/testing environments. The catalog separates public access and password recovery from focused security checks (email verification, password confirmation, 2FA and recovery code). Navigation follows each flow and keeps the preview locale and theme. These local pages do not accept POST or send credentials. Google and Apple return local unavailable feedback only; there are no provider integrations. Auth layout lives in `resources/views/layouts/auth.blade.php`; the screen view and reusable field and provider partials are in `resources/views/pages/auth`. Password authentication uses Fortify at `/login`, with registration, verification and password resets configurable in `.env.example`. OAuth, TOTP enrollment, and recovery-code management remain separate.

- Edit the root page in `resources/views/pages/public/home/index.blade.php` or replace its route. The public and auth layouts live in `resources/views/layouts`. Use `APP_NAME`, `APP_BRAND_LOGO`, and `APP_BRAND_ICON` for the public header; the offline error views use the static app name only.
- Extend `resources/views/errors/<status>.blade.php` and `lang/{en,id}/errors.php` for error copy. Keep error views independent from Vite, browser JS, network fonts, sessions and service-backed settings. Use `php artisan down --render="errors::503"` to pre-render the configured deployment locale before application boot, and `php artisan up` to exit maintenance. The generated HTML does not switch language per request.
- Use `App\Mail\AccountNotice` for reusable transactional notices. It renders `mail.account-notice` through Laravel Markdown as HTML and plain text. Pass translated subject, heading, body and an optional action label with a trusted application-generated URL. Set the recipient locale using `->locale($recipientLocale)`. The class does not generate login/reset links or register a sending workflow. Email prefers Plus Jakarta Sans only when installed in the rendering client and otherwise uses system fonts; it does not load Google Fonts.

## Frontend pilot (planned)

The application still ships Blade. [M03-04](docs/M03-04.md) defines the opt-in React directory, the `public/` and `protected/` boundary, and the planned `APP_MODE` deployment profiles. The deployment profiles below are available independently of React. Pilot React routes and the versioned Users API are not available yet.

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

M02-01 implements the shared design tokens and primitive Blade components; composite components and the dashboard shell remain later roadmap work. Final M02-01 acceptance and merge are gated on the M01-04 performance baseline. The Laravel foundation does not yet implement authentication, backup/restore or business workflows. Assessment evidence is recorded in [M01-01](docs/M01-01.md); application and release gates remain open. No Docker, Redis, object storage or multi-node implementation in V1. The repository is intended to become a GitHub template after release approval, not before.

## Deployment mode

Set `APP_MODE` before installation: `hybrid` (default) serves both areas, `public` serves the public site without account routes, and `internal` serves the signed-in product without a public landing page. Public-only installation runs migrations and syncs the access catalog but does not ask for or create an administrator. The mode never replaces auth feature flags or permissions. On a mode change, clear cached config/routes (`php artisan config:clear`, `php artisan route:clear`) and rebuild them for deployments that use caching (`php artisan config:cache`, `php artisan route:cache`). No account data is removed.

## Local installation

After configuring the database and application key, run `php artisan app:install` in a trusted terminal. It runs outstanding migrations, registers the starter access catalog, and prompts for the first administrator's name, username, email, and password. The password is read through a hidden prompt and cannot be passed as a command-line option. The installer treats the locally supplied admin email as verified. This is a one-time bootstrap for the first super-admin, not a general user-management flow. For a production database, Laravel asks for confirmation unless the operator passed `--force`. This flag confirms migration only; it never replaces the password prompt.

The standard `php artisan db:seed` seeds roles and permissions only, without any user credentials. Use `php artisan app:sync access` after migrations to reconcile code-owned entries without changing accounts or removing custom grants. You can pass one or more catalog names; all names must be valid before changes are made. `access` is the only catalog currently supported. The three starter roles cannot be renamed, moved to another guard, or deleted through the `App\\Models\\Role` model; role workflows must not bypass Eloquent using a bulk query. Re-running the installer does not create another initial administrator, change an existing password, or promote a matching existing account. A noninteractive first run fails without creating an account. Use a disposable database and explicitly chosen test credentials when verifying a new installation.


Use PHP 8.4 with Laravel-required extensions including PDO MySQL, Composer 2, Node 26/npm and MySQL 8.4 LTS with InnoDB. See [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment) and [M01-01](docs/M01-01.md). Provision an empty MySQL database `starter_kit` and a dedicated least-privilege account; configure its credentials in `.env`, never in version control. Database creation and grants are operator responsibilities.

```sh
composer setup
# Edit DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.
php artisan migrate
php artisan serve
```

`composer setup` installs PHP and frontend dependencies, creates `.env` and its application key only when `.env` does not already exist, and builds frontend assets. If an existing `.env` has no application key, run `php artisan key:generate` after confirming no encrypted data depends on it. Database configuration and migrations remain explicit steps.

Preserve the application key after deployment: changing it invalidates encrypted data. Migrations create Laravel's users, session, cache and queue tables; they do not create an initial administrator. Secure account and catalog provisioning belongs to M04; no login workflow is available yet. Configure HTTPS, `APP_DEBUG=false` and secure credentials in production. Run migrations as an explicit deployment step using an appropriately privileged migration account; do not use destructive migration commands on existing data. Run a supervised `php artisan queue:work` process when queued jobs are introduced.

## Verification

Provision a **separate disposable** MySQL 8.4 database named `starter_kit_test` and a dedicated account restricted to it. Tests recreate tables in that database; never point the test connection at real data. Export `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` (and `DB_SOCKET` if applicable), then run:

```sh
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress
composer check-platform-reqs
composer audit --locked
npm audit
```

Tests refuse cached configuration and require the resolved connection to use MySQL and `starter_kit_test`. Clear cached configuration explicitly with `php artisan config:clear` before testing. PHPUnit forces MySQL and the `starter_kit_test` database. The integration test checks MySQL 8.4, InnoDB, factories and the native database drivers. CI additionally runs migrations, frontend build and secret scanning. SQLite is optional smoke tooling only and does not replace these tests. See [verification](docs/VERIFICATION.md) for later browser, security and release gates.

## Working agreement

Composer installs GrumPHP's Git hooks for development installs. If hooks were skipped, run `vendor/bin/grumphp git:init` after reviewing any existing hooks. Before a commit, GrumPHP runs Pint in check mode when PHP files are staged and checks the commit message. Write Conventional Commit subjects that describe the change, such as `feat(auth): add password reset` or `fix!: change access policy`. Accepted types are `build`, `chore`, `ci`, `docs`, `feat`, `fix`, `perf`, `refactor`, `revert`, `style`, and `test`; an optional scope uses lowercase letters, digits, `.`, `_`, `/` or `-`. The description must be at least 10 characters, the complete subject at most 100 characters, with no trailing period. Use `!` for a breaking change and explain its impact in the body; separate the body from the subject with a blank line. These messages provide changelog input, but do not generate a changelog automatically. Git merge commits are exempt. Pint checks the working tree, so stage all relevant PHP changes before committing. Hooks are local and can be bypassed; CI remains responsible for its existing checks. Run the full verification commands above before review.

Laravel Boost is installed as a development dependency with its MCP server configured for Codex. Boost runs in the local environment; restart Codex after installation to load the server.

Scope changes require an explicit decision update and owner approval. Implement one bounded issue at a time, with tests, evidence, and documentation. Do not mark a milestone complete solely because pages render or commands exit successfully.
