# Decision register

Approved = owner accepted; partially approved = only the explicitly named subsection is accepted; proposed = awaiting validation/owner choice; pending = requires assessment/owner choice. No entry is implementation evidence.

| ID | Status | Decision and rationale |
|---|---|---|
| D01 | Approved | Laravel 13 target, Blade/Tailwind/Alpine or vanilla SSR web-only. Traditional GET/forms; WebAuthn narrowly scoped browser calls. No SPA/AJAX CRUD. |
| D02 | Approved | Fortify configurable features fully implemented incl TOTP/recovery and passkeys; Spatie Permission no teams; default access catalog and secure initial account. |
| D03 | Approved | One Roles menu with understandable permission impact; configurable role mutations; code-owned permissions; protected last super-admin. No role activation engine. |
| D04 | Approved | Identity/profile/preferences separate; locale/timezone/appearance in DB, device state browser, pagination config/URL. |
| D05 | Approved | Navigation catalog all registered items, show/hide only sidebar, command palette all eligible, permission/feature/route checks, stable layout, group override preservation. Supersedes prior enabled/searchable flags and arbitrary ordering UI. |
| D06 | Approved | Neutral shadcn-inspired, Linear refinement; tokens through primitives; workflow-first, full surfaces, actual showcase, micro-interactions, responsive mandatory, footer, EN/ID, Guides under Others. |
| D07 | Approved | Runtime basic app settings UI; typed settings, no environment editor; public/admin presentation boundaries, replaceable public landing, SEO-ready, protected noindex. |
| D08 | Approved | Selective external UUID v7, internal bigint, slug only public when relevant, selective soft delete, user disable not delete. |
| D09 | Approved | URL query listing state, no share URL UI, server-side validated queries and same export scope. |
| D10 | Approved | Native filesystem local logical disks, resource-based authorization and signed links where necessary; portable keys, minimal helpers. |
| D11 | Approved | Request tracking integrated into logs/activity/audit, OWASP Top 10:2025 baseline, no standalone request dashboard. |
| D12 | Approved | Lightweight spreadsheet import/export with streaming, resource bounds, preview/confirm/result and reference implementation. OpenSpout preferred pending compatibility. |
| D13 | Approved | Actual local DB and included file backup/restore; scheduled backups configurable, restore CLI, no automatic production restore. |
| D14 | Approved | Docker, Redis, external object storage, remote backups, multi-node readiness only; no V1 provisioning, SDK integration, Dockerfile/compose or topology tests. No unverified support claims. |
| D15 | Approved | Performance release blocker; complete docs for users/developers/agents, CI and E2E, independent review. |
| D16 | Proposed | Private repo name laravel-web-starter-kit; main plus optional develop, owner approves branch workflow and template conversion at release. |
| D17 | Partially approved | Owner approved opt-in registration and email verification on 2026-12-05, with authentication flags editable in `.env`, including forgot/reset password (existing default on, can be disabled). M03-01 covers these flags only; locale, TOTP/passkeys and role-mutation defaults remain outside this approval. |
| D18 | Approved | PHP 8.4, Laravel 13, MySQL 8.4 LTS/InnoDB as the sole production reference with native CLI restore; SQLite optional for isolated development/smoke checks only. Fortify with official passkeys requiring server-validated user verification: a verified passkey is an alternative to password plus enrolled TOTP; password login still requires TOTP when enrolled. Enforce account eligibility before session establishment, revocation and recent reauthentication as specified. OpenSpout, Chart.js/static Lucide and PHPUnit. See [M01-01](M01-01.md) for tested candidates, evidence, security invariants and limitations. |
| D19 | Proposed | Typed singleton schema, logical disk names, narrow UUID/file helpers, profile optional field list; validate implementation in relevant milestones, avoid collecting unnecessary personal data. |
| D20 | Partially approved | Performance subsection approved 2026-12-03: single Linux VM reference profile, existing numeric budgets, workload fixtures, comparison methods and pass/fail rules in [VERIFICATION.md](VERIFICATION.md). Visual token values and the browser matrix remain unaccepted until their separate evidence and review gates complete. No budget is reduced. |
| D21 | Pending | Licensing and repository release policy; no license assigned without owner choice. |
| D22 | Approved | General-purpose Laravel web application starter kit for public-facing, internal and hybrid products. Supersedes internal-first product framing; public and protected presentation/access boundaries are first-class. Existing V1 scope, replaceable public landing, admin workspace, public layout/SEO readiness, no CMS and future-infrastructure-only boundaries remain unchanged. Repository name updated in proposed D16; remote not created. |
| D23 | Approved | M02 design system is contract-driven: `resources/css/app.css` is the sole semantic token source; every public Blade primitive has a machine-readable contract, stable rule IDs and deterministic registry checks in existing CI. Exceptions require a recorded owner, reason, scope, evidence and review/expiry or promotion path. |
| D24 | Approved gate; candidate pending | Visual Design Baseline and UX Acceptance Gate VD-001–VD-009 is mandatory. Screenshots/checks are evidence, not approval. The candidate becomes canonical only after independent visual review and explicit owner approval are recorded. Current candidate approval remains pending. |
| D25 | Approved pilot direction; implementation and rollout pending | [M03-04](M03-04.md) permits a flag-gated React directory over a portable HTTP contract in one repo/origin/deployment. This was the first React exception to D01; D26 authorizes the staged migration. Use `public/` and `protected/` ownership; deployment modes are planned as `public`, `internal`, and default `hybrid`. Preserve Blade and existing auth. Owner go/no-go is required before broader adoption. |

## Change record format
Date, decision ID, proposed change, motivation, affected requirements/dependencies, alternatives/tradeoffs, security/UX/performance consequences, evidence, owner approval and updated docs/issue links. Never silently overwrite scope in a PR.

## D18 acceptance record — 2026-12-03

The owner directed ChatGPT to complete the D18 acceptance and close the M01-01 prerequisite gate in the current conversation, after the independent technical re-review. This records delegated owner acceptance of the recommended runtime/database and authentication decisions above; it is not a separate GitHub owner review or release approval.

- [PR #31](https://github.com/zckyachmd/laravel-web-starter-kit/pull/31) merged into `main` at `ad508126b7a49e374cfab8b906b9d1e83f7688c0`. Independent re-review accepted assessment head `c093e054b3ab8171606662a778e567a1707efbde`; the assessment on main has the identical reviewed blob. Both earlier blocking findings are resolved for assessment scope.
- MySQL 8.4 LTS/InnoDB is preferred over SQLite-only production because of concurrent application writes and future scaling needs. Use MySQL in database integration tests and CI; SQLite smoke checks cannot substitute. Native and Spatie db-dumper SQL restore probes passed; full Laravel Backup archive/database-file recovery remains M08.
- A passkey alternative is permitted only with mandatory server-validated WebAuthn user verification and all account eligibility, challenge/origin/RP, revocation and reauthentication invariants from the assessment. Password-plus-TOTP and single-use recovery remain intact. Physical ceremonies and negative integration tests remain M03.
- Exact locked runtime dependencies, clean installation and Linux CI remain M01-02; concurrency/performance remains M01-04 and M07/M09. The OpenSpout synthetic PHP allocator peak is not process RSS or application performance evidence. No implementation or release gates are waived.
- D14 remains unchanged: Docker, Redis, external object storage and multi-node are readiness only. D21 remains pending. This acceptance supersedes proposal-status language in the historical [assessment](M01-01.md); no historical experiment results are altered.
- Gate: [M01-01 / issue #2](https://github.com/zckyachmd/laravel-web-starter-kit/issues/2). Next eligible task after closure: [M01-02 / issue #3](https://github.com/zckyachmd/laravel-web-starter-kit/issues/3).

## D20 performance subsection proposal — 2026-12-03

- **Proposed change:** make the existing 2-vCPU/2-GiB Linux reference host a single VM with PHP 8.4-FPM/OPcache, MySQL 8.4 LTS/InnoDB, database-backed session/cache/queue and local logical disks. Hold runtime, worker, proxy and MySQL settings fixed for comparisons.
- **Motivation and scope:** define reproducible P19 workload, fixtures, metrics and pass/fail rules for [M01-04 / issue #5](https://github.com/zckyachmd/laravel-web-starter-kit/issues/5), without provisioning infrastructure or adding application features.
- **Alternatives/tradeoffs:** the measured MacBook Pro / PHP 8.6 / built-in-server baseline is immediately reproducible but is not representative of the proposed Linux/FPM/MySQL host. A future isolated reference host is required for deployment-level claims.
- **Security, UX and performance:** only synthetic data in disposable targets; no application database writes. Existing latency, asset and memory thresholds are retained unchanged and remain proposals. No Redis, Docker, external storage, multi-node, APM, dependencies or CI jobs are introduced.
- **Evidence:** [verification benchmark record](VERIFICATION.md#m01-04-measured-foundation-baseline--2026-12-03) records actual host/tool versions, HTTP results, PHP allocator/query metrics, asset sizes and MySQL limitations. `api/scripts/benchmark-foundation-http.sh` and `api/scripts/benchmark-foundation-request.php` reproduce the local measurements with fail-closed isolation checks.
- **Owner approval at proposal time:** pending; this record captured the proposed performance subsection only. The separate design-token and browser-matrix proposals were outside this scope.

## D20 performance subsection acceptance — 2026-12-03

- **Owner approval:** the owner approved the recommended D20 performance subsection in conversation and directed this record. It covers the reference profile, numeric performance budgets, workload fixtures, measurement methods and pass/fail criteria in [VERIFICATION.md](VERIFICATION.md#d20-performance-budgets--approved-2026-12-03). This records conversation approval, not a separate GitHub review.
- **Accepted reference profile:** one Linux VM, 2 vCPU / 2 GiB RAM, PHP 8.4-FPM with OPcache, MySQL 8.4 LTS/InnoDB on the same VM, database-backed sessions/cache/queue, local logical disks, `APP_ENV=production` and `APP_DEBUG=false`. Hold PHP-FPM pool/worker limits, OPcache, MySQL buffer pool, reverse proxy and queue-worker count constant for comparisons.
- **Accepted budgets:** the existing values are approved unchanged: field p75 LCP <=2.5s, INP <=200ms, CLS <=0.1; FPM server-side p95 <=200ms for a basic authenticated page, <=300ms for a standard listing and <=500ms for an ordinary mutation; JS <=50,000 bytes, CSS <=35,000 bytes, initial compressed non-image assets <=200,000 bytes; PHP allocated peak <=67,108,864 bytes per ordinary request and <=134,217,728 bytes per spreadsheet worker; zero unexpected failures at defined normal load. No absolute throughput or database-query-time target is approved.
- **Scope boundary:** this approval does not accept numeric design tokens or the browser matrix. MySQL concurrency and production PHP-FPM verification remain future measured work under applicable feature workloads and M09-03; no production performance result is implied.
- **Evidence and safety:** retain the M01-04 measured foundation results and limitations unchanged. Use deterministic synthetic data in isolated disposable targets; do not touch application data or create benchmark infrastructure. No Docker, Redis, external storage, multi-node, APM, dependencies or additional CI jobs are authorized.
- **Follow-up:** [M01-04 / issue #5](https://github.com/zckyachmd/laravel-web-starter-kit/issues/5) was accepted and closed after its independent review and CI follow-up. M02-01 may now verify the accepted limits; this does not approve design tokens or the visual baseline.

## D23 design-system governance acceptance — 2026-12-03

- **Owner approval:** the owner approved the contract-driven, AI-readable, automatically governed design-system approach and revised issue #6 acceptance criteria.
- **Implementation boundary:** keep one semantic token source, register each public primitive contract, reference stable rule IDs, check registry/source/view usage and token integrity deterministically, and run passing plus intentionally failing fixtures in the existing CI job. Do not add a CI job or runtime dependency.
- **Extensions:** use a semantic public component/variant where possible. A necessary exception must identify its owner, scope, reason, evidence, review-by date and expiry or promotion path in `docs/design-system/exceptions.json`.
- **Scope:** this governs M02-01 primitives. Composite components, shell/dashboard and auth/public/error/mail surfaces remain downstream milestones.

## D24 visual baseline acceptance gate — 2026-12-03

- **Gate approval:** VD-001–VD-009 are mandatory acceptance conditions; the candidate baseline itself is not accepted by this decision.
- **Required evidence:** realistic specimens using production primitives, paired annotated screenshots and metadata, responsive/state evidence, and an independent visual review recording findings, severity, remediation and risk.
- **Canonical status:** pending independent visual review and explicit owner approval. Automated accessibility, contract or CI checks cannot substitute for either approval.
| D26 | Approved direction; migration in progress | [#72](https://github.com/zckyachmd/laravel-web-starter-kit/issues/72) moves browser UI ownership to React and makes versioned HTTP contracts the boundary with Laravel. Generate React types from OpenAPI; do not pass business data in Blade mount attributes. Keep same-origin sessions and server-side authorization. Promote routes only after visual/behavior parity, deployment-mode checks and rollback are proven; remove Blade after the equivalent public SEO/SSR, error and email paths exist. |
