# Agent instructions

## Mission and status
Build a maintainable, general-purpose Laravel 13 web application starter kit for public-facing, internal and hybrid applications, not a framework on top of Laravel. Treat public and protected surfaces as first-class architectural boundaries; the default root redirect is a bootstrap behavior, not a product limitation. Do not add public business features or a CMS to V1. This repository contains approved specifications and the Laravel engineering foundation. Read README, ROADMAP and DECISIONS before coding; consult the relevant specification for each issue. User-approved decisions take precedence over speculative improvements. Do not broaden scope without owner approval.

## Non-negotiable constraints
- Web only; Blade SSR, Tailwind, Alpine/vanilla JS. No SPA, AJAX CRUD, Livewire or client router. WebAuthn is a narrowly scoped protocol exception. Use native forms, GET listings, PRG and progressive enhancement.
- Laravel-native conventions; avoid generic repositories, base models/controllers, workflow engines or unnecessary packages. Keep route files minimal. Separate public/admin presentation and access, not shared business logic.
- Implement configurable features completely, including disabled-state routes, backend checks, UI, docs and tests. Do not implement Docker/Redis/S3/multi-node infrastructure in V1; document readiness only.
- Stable permission/catalog keys, no Spatie teams. Sidebar visibility NEVER changes command palette eligibility or authorization. Resolve permissions server-side. Protect last super-admin and account lifecycle across all login methods.
- Use design tokens and actual reusable components; read DESIGN.md before UI edits. EN/ID parity, accessibility, responsive states and micro-interactions are mandatory, including public/auth/error/email surfaces. Do not add fake loading or misleading success states.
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
