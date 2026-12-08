# Agent instructions

## Mission and status
Build a maintainable, general-purpose Laravel 13 web application starter kit for public-facing, internal and hybrid applications, not a framework on top of Laravel. Treat public and protected surfaces as first-class architectural boundaries; the default root redirect is a bootstrap behavior, not a product limitation. Do not add public business features or a CMS to V1. This repository contains approved specifications and the Laravel engineering foundation. Read README, ROADMAP and DECISIONS before coding; consult the relevant specification for each issue. User-approved decisions take precedence over speculative improvements. Do not broaden scope without owner approval.

## Repository boundary

`api/` owns Laravel, Composer, and the Blade asset build. `web/` owns React and contract tooling; its build, typecheck, tests and mock conformance must pass with `docs/contracts/` and without `api/`. Each app owns its npm manifest, lockfile, and install directory. Install with `npm ci --prefix api` and `npm ci --prefix web` as needed. The Laravel asset adapter consumes the React entry, so the integrated build requires both installs. Keep application dependencies and generated files out of the repository root. Run Artisan and Composer from `api/`; shared docs, API contracts, and GitHub automation stay at repository level.

## Non-negotiable constraints
- Web only. For existing Blade routes, keep native forms, GET listings and progressive enhancement until replaced. Under [#72](https://github.com/zckyachmd/laravel-web-starter-kit/issues/72), migrate browser UI to React by module. Put portable data contracts in `docs/contracts/` and generate React types from OpenAPI; do not transfer business data through Blade mount attributes. Preserve server-side authorization, SSR/SEO and a tested rollback until each replacement is verified. Do not remove Blade views that still serve public pages, emails, errors or unmigrated flows.
- Laravel-native conventions; avoid generic repositories, base models/controllers, workflow engines or unnecessary packages. Keep route files minimal. Separate public/admin presentation and access, not shared business logic.
- Implement configurable features completely, including disabled-state routes, backend checks, UI, docs and tests. Do not implement Docker/Redis/S3/multi-node infrastructure in V1; document readiness only.
- Stable permission/catalog keys, no Spatie teams. Sidebar visibility NEVER changes command palette eligibility or authorization. Resolve permissions server-side. Protect last super-admin and account lifecycle across all login methods.
- Use design tokens and actual reusable components; read DESIGN.md before UI edits. EN/ID parity, accessibility, responsive states and micro-interactions are mandatory, including public/auth/error/email surfaces. Do not add fake loading or misleading success states.
- Follow [frontend ownership and translation rules](docs/FRONTEND-STRUCTURE.md): layout, page, shared component, and asset code must keep clear ownership and EN/ID parity.
- For design-system work, read `docs/design-system/components.json`, `rules.json` and `decision-map.json`. Update component source, its contract, focused tests and the realistic local specimen together. Run `php api/scripts/design-system-check.php`; do not weaken its fixtures or coverage. Use semantic variants and layout utilities; record exceptions in `docs/design-system/exceptions.json` with owner, scope, reason, evidence and review/expiry or promotion path. Automated checks do not approve visual quality. Keep visual candidates provisional until independent review and explicit owner approval are recorded in `docs/DESIGN-SYSTEM-VISUAL-REVIEW.md`.
- All data-listing search/filter/sort/pagination state lives in validated URL parameters; no share-URL UI. Never expose secrets in URLs or logs.
- Use bounded queries, eager loading, deterministic ordering, constraints and transactions; never collect unbounded data. Prefer native filesystem logical disks, resource-level authorization and short-lived signatures where justified. Do not expose arbitrary paths.
- Preserve request correlation in application logs, audit and jobs. Never log credentials, recovery codes or sensitive payloads. Audit critical mutations consistently with the transaction.
- Restore must actually work; test in isolated disposable targets, never against live data. Production restore is controlled CLI only.
- Update tests, docs and guides alongside changes. No unverified claims. Preserve unrelated user changes. Do not push secrets or generated fixtures with personal data.

## Execution
1. Read assigned issue and dependencies, inspect repository state; confirm prior milestone is accepted.
2. Validate assumptions against official package/framework documentation and runtime. Record material decisions; stop on scope/security blockers rather than silently substitute.
3. Implement bounded vertical slices; run focused tests then applicable regression checks. Add evidence for disabled features, adverse paths and resource use.
4. Report changed files, commands/results, test coverage, screenshots where relevant, deviations, limitations and next dependencies in the PR. Do not self-approve, merge or close a gated issue before review.

## Verification commands
Actual commands become canonical in README and CI during M01 (Composer install, npm ci/build, Artisan tests, Pint, Larastan, Playwright). Do not invent passing results or assume tools are installed. See docs/VERIFICATION.md. All new code is subject to the six quality gates: correctness, workflow UX, design consistency, security/privacy, performance/observability, developer/agent documentation.

Codex project skills live in `.agents/skills/<name>/SKILL.md`. At the start of each task, check the available skill descriptions and proactively read and apply the relevant project skills, even when the user does not name them. When a skill refers to another skill or asks for a separate Skill tool, read the named local skill file and follow it; do not assume that a separate Skill tool is available. Explicit user instructions and these project instructions take precedence over skill guidance. Skills are task aids and do not replace the project's approved workflow.

For UI, theme, accessibility, HTML, CSS and browser-side JavaScript work, consult [Modern Web Guidance](.agents/skills/modern-web-guidance/SKILL.md) before choosing the implementation. Search for the web-platform capability rather than project-specific identifiers. Follow the project browser and fallback policy; do not add the guidance CLI to application dependencies or CI. If the CLI cannot run in the current environment, use the [documented official-source fallback](.agents/skills/modern-web-guidance/README.md).


### UI baseline: activate skills before implementation or review

- **Platform and accessibility:** start with [Modern Web Guidance](.agents/skills/modern-web-guidance/SKILL.md) and the official-source fallback when required. Identify the native behavior and fallback before introducing enhancements.
- **Interaction and visual design:** use the checked-in [Interaction Design](.agents/skills/interaction-design/SKILL.md) AUDIT/GUIDE rubric and state references for flows, feedback and recovery. Respect the skill's invocation metadata. Use [Impeccable](.agents/skills/impeccable/SKILL.md) in Operate mode for hierarchy, readability and coherent real states, not decorative effects. Use [Tailwind CSS](.agents/skills/tailwindcss-development/SKILL.md) when changing utilities or responsive templates.
- **Proactive interface audit:** load [Better Interface](.agents/skills/better-interface/SKILL.md) for a new or substantially revised screen/flow and for broad UI audit or polish requests. It coordinates the installed accessibility, layout, writing, typography, color, UI polish and motion skills into one evidence-ranked review. For a narrow change, use only its relevant domain skill. Keep `AGENTS.md`, `DESIGN.md`, approved component contracts, design tokens and EN/ID requirements authoritative; keep the audit read-only unless implementation is requested. Use [Code Review](.agents/skills/code-review/SKILL.md) for commit, branch or PR diff reviews.
- **Motion and polish:** consult [Emil Design Engineering](.agents/skills/emil-design-eng/SKILL.md) and [Review Animations](.agents/skills/review-animations/SKILL.md) when an interaction changes. Use [Animate](.agents/skills/animate/SKILL.md) only when motion has a purpose; use [Animation Performance](.agents/skills/animation-performance/SKILL.md) for expensive or stuttering effects. Frequent press feedback should be immediate and must not move its target or neighbors. Preserve keyboard focus, reduced motion, forced colors and touch; use shared motion tokens rather than per-screen timings.
- **Evidence before reuse:** for each changed control, record relevant states, input methods, focus and disabled/loading behavior, plus a before/after render or interaction test. Use [Break UI](.agents/skills/break-ui/SKILL.md) for realistic long/missing/translated content and [Code Review](.agents/skills/code-review/SKILL.md) for the standards/spec checks. In the PR, name the skills actually consulted, the decisions they changed and any checks or invocation that could not run. Do not claim a skill or automation replaced independent review or physical assistive-technology testing.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.6. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm --prefix api run build` or `npm --prefix api run dev` for Blade assets; use `npm --prefix web run build` for the standalone React preview.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
