# Verification and performance

## Definition of done (per issue)
1. Functional correctness: happy/adverse paths, invariants, data integrity, config states; no silent failure or incomplete workflow.
2. UX: appropriate page patterns, clear feedback, cancellation/recovery, accessible and responsive controls; EN/ID parity.
3. Design: actual shared components/tokens, theme/recolor, keyboard/focus, motion/reduced motion, visual evidence where relevant.
4. Security/privacy: authentication, authorization, validation, redaction, abuse cases and OWASP mapping.
5. Performance/observability: bounded queries/assets/memory, no N+1, correlation and relevant audit, measured evidence for performance-sensitive work.
6. DX: maintainable native code, tests, accurate docs/guides, no unapproved dependencies or scope changes.

## Test strategy
Unit tests for domain rules; feature tests for routes, auth, config states, validation, listing URL state and audit; integration tests for DB, Fortify/passkeys, packages, local file access, queue context, cache invalidation, actual backup/restore; browser E2E with Playwright for user journeys including back/forward, cancellation, stale/error states and touch/keyboard; WCAG checks (automated plus manual), visual regression on critical layouts/components, EN/ID translation parity; fresh install and reference module extension. Test supported DB engines only and explicitly name them. Test Chromium/Firefox/WebKit, representative widths from DESIGN.md, real supported devices/browser ceremony for passkeys as necessary. Do not represent browser emulation as real hardware verification. Emails verify HTML/plain text, language, link validity, basic client rendering. For error pages simulate DB/cache/storage unavailable. CI: Pint, static analysis, tests, frontend build, dependency audit, secret scanning; browser and heavier benchmarks can be separate/manual release checks to keep routine CI economical. Actual commands and versions recorded in M01.

## Performance requirements
- SQL performs filtering/sorting/pagination; allowlisted bounded params, deterministic tie-breaker, indexes based on actual plans, relevant columns, eager loading, no query per row/component. Measure wildcard search and deep pagination; use cursor only when justified. Short transactions, concurrency constraints, batch log pruning.
- Resolve settings/preferences/catalog once per request, cache appropriate shared data and invalidate after commit; no stale authorization, no DB queries from primitive views. Avoid per-request diagnostics database writes. Audit critical writes reliably. Retention and resource budgets configurable.
- Assets page-specific; charts/passkeys only where needed, optimized CSS and versioned cacheable assets; system/self-hosted WOFF2, optimized thumbnails, no mandatory CDN; avoid layout shift and costly animation. SSR forms remain responsive; no unnecessary fetches.
- OpenSpout streaming with lazy queries, bounded rows/columns/ZIP expansion/file size, chunked persistence, time/memory/temp disk caps; avoid collecting full data. Queue heavy tasks, bound concurrency, stream files, image pixel limits. Verify backup peak disk/CPU/I/O and normal traffic impact. No unlimited memory/time as a fix.

## Proposed initial budgets (not measured)
Core Web Vitals field targets at p75: LCP <=2.5s, INP <=200ms, CLS <=0.1. Lab measurements and interaction tests are proxies, not field p75 claims. Server-side p95 basic authenticated page <=200ms, standard listing <=300ms, ordinary mutation <=500ms (exclude interactive WebAuthn/external transfers/background processing; report separately). Base compressed JS <=50KB, CSS <=35KB, initial compressed assets excluding images <=200KB; ordinary request peak PHP memory <=64 MiB, spreadsheet worker <=128 MiB; no N+1 growth, zero unhandled errors under defined normal load. Budget definitions, actual host and pass/fail thresholds finalized before M01 completion; report any adjustment and rationale to owner, never silently relax to pass.

Reference environment proposal: 2 vCPU, 2GB RAM, production PHP-FPM/OPcache, chosen DB, database cache/session/queue, local filesystem, no debug; if unavailable record actual resources and limitations. 10/25/50 virtual users as progressive scenarios, not capacity promises. Fixtures: users 100/10k/100k; activity 10k/100k/1m; spreadsheet 1k/10k/100k rows. Large values are stress probes, not mandatory sync workloads. Define realistic data distribution, warm/cold cache, durations, query plans, and concurrent background workload. Use k6/equivalent, Playwright/Lighthouse, EXPLAIN, PHP memory and host resource metrics. Report p50/p95/p99, throughput, errors, CPU/memory/peak disk, query count/plans, asset sizes; repeat comparable runs. Include login/dashboard, listings with filters, roles/cache changes, audit large lists, avatars/private access, import/export and backup concurrent with ordinary traffic. No Docker/Redis/S3/multi-node benchmark or integration test in V1; document future validation.

## Release acceptance
- Every P01–P21 in PRD has linked issue/PR/test evidence; no unresolved critical/high security, data loss, broken core workflow, accessibility blocker or performance regression relative to accepted budget. Any residual risk explicitly documented and approved, not silently ignored.
- Fresh installation with secure provisioning and enabled features works; disabled feature direct access fails; UI/guide states consistent. No secret defaults.
- Actual recovery in isolated DB and local file target restores representative records and files, passes smoke/auth checks; invalid archive safely rejected. No restore status claim without evidence.
- Reference extension (nonprivileged example business module) follows documented model/migration, policy, permission/navigation, Blade/tokens/locale, URL listing, audit, spreadsheet and tests without modifying foundation internals unnecessarily. Verify a test-only public route/view using the reusable public layout and metadata contract alongside protected admin routes; replacing the default root redirect must not compromise access control, noindex, or shared design contracts. No bundled public business module or business module platform.
- All design surfaces and critical flows usable on supported widths and browsers, EN/ID, light/dark/system, compact/comfortable, reduced motion; errors and emails verified. User guides and developer/agent docs current.
- Local traditional deployment and resource baselines verified. Future infra clearly marked unimplemented/unverified. User approves release; GitHub template enabled only then if desired.

## Evidence report template
Issue/PR, commit, environment and versions, commands and actual outcomes (including failures/skips), fixtures and resource limits, functional/security/UX cases, screenshots or recordings where relevant, benchmark comparison, documentation links, remaining risks, recommendation (accept/rework/block). Never fabricate or infer passing results. Review independent from implementation.

## M01-02 foundation commands

Follow the dedicated MySQL test database setup in [README](../README.md#verification); tests recreate its tables. CI runs locked Composer/npm installation, platform requirements, MySQL migrations and tests, Vite build, Pint, Larastan, dependency audits and secret scanning. Run results are evidence only when observed on the specific commit; a workflow definition is not a passing CI result. Browser, localization, design, performance, recovery and authentication gates remain assigned to later milestones.

Secret scanning checks the commits introduced by a PR (from its merge base) or a default-branch push (from the previous head), including side-branch commits and merge-resolution changes. It requires a full checkout and fails if either endpoint is unavailable; it does not silently fall back to scanning the whole repository. `tests/scripts/secret-scan-test.sh` exercises these ranges with synthetic markers and requires Gitleaks 8.24.3 on `PATH`. CI pins the binary and its SHA-256 in the workflow; update both from the official release together, and rerun the fixture and CI when upgrading. Dependabot maintains the separately pinned GitHub Actions.

### M01-03 foundation regression checks

The feature suite checks unsupported locale fallback, request context cleanup and ID spoofing resistance, redacted HTTP failure reports, protected surface access, and which local disk is exposed. The disposable MySQL integration also verifies that a persisted user has a bigint key and a UUID v7 route key. There are no browser workflows in this slice.
