# Implementation roadmap and issue-ready backlog

Status: [M03-04](M03-04.md) documents the next frontend architecture decision. Existing account QA/bugfixes and backend provisioning retain their original gates. New Users UI (#14) and dashboard UI (#59) wait for the pilot go/no-go. IDs are stable backlog keys, not GitHub issue numbers. Keep one coherent issue/PR per work session; merge accepted predecessors before dependent work. No parallel changes to shared schema, tokens or catalogs unless explicitly coordinated. M00 specification acceptance required before M01. Each issue inherits AGENTS.md, relevant docs and six quality gates. Owner approval required for scope changes and release.

| Milestone | Objective | Exit gate |
|---|---|---|
| M00 | Specifications and repo setup | Docs committed, remote created, owner accepts, GitHub backlog registered |
| M01 | Engineering foundation | Reproducible app, verified versions/DB, locale/context/security/storage/CI baselines |
| M02 | Design system and shell | Real shared components, showcase, responsive/motion/error/email foundations |
| M03 | Authentication and personal account | Config matrix incl TOTP/passkeys and account revocation verified |
| M04 | Users and access | Catalog, protected roles, admin workflows and authorization verified |
| M05 | Application administration | Navigation, palette, settings, public layout/SEO boundary and guides verified |
| M06 | Audit and observability | Context, event integration, retention and UI verified |
| M07 | Spreadsheet | Bounded XLSX/CSV flows, secure files, benchmarks |
| M08 | Recovery and operations | Actual local backup/restore, health, scheduler and runbook evidence |
| M09 | Release verification | Cross-feature E2E, security, UX, performance, DX and owner sign-off |

## Issue backlog (ordered)
Each row is an issue candidate; scope, dependencies, acceptance and requirement mapping are provided. For each GitHub issue include links to specs, explicit exclusions and evidence required. Split only if a task is too large; preserve parent traceability. Do not create an issue for every tiny component. Implementation is led by Codex; ChatGPT independently reviews each phase and high-risk PR.

| Key | Title / scope | Depends on | Acceptance / evidence | PRD |
|---|---|---|---|---|
| M00-01 | Publish specification repository and backlog | — | Initial docs commit, verified remote, issues mapped to keys, owner scope signoff; no app code | All |
| M01-01 | Compatibility and runtime assessment | M00-01 | Verify Laravel/PHP/Fortify/passkey, Spatie, OpenSpout, restore and frontend candidates; choose DB/restore path and test tools; cite official docs, resolve blockers and update DECISIONS | P01,P02,P14,P17 |
| M01-02 | Initialize Laravel and reproducible DX/CI | M01-01 | Clean install, env example, native DB/session/cache/queue, migrations/provisioning plan, factories, build/test/static analysis/format/audit CI; baseline commands | P01,P20,P21 |
| M01-03 | Cross-cutting contracts | M01-02 | Locale EN/ID, request context/header early middleware, security defaults, identifier/lifecycle/listing conventions, local logical disks, first-class public/admin boundary, configuration fallback; tests incl direct auth errors and redaction; future readiness doc only | P09–P13,P15,P16,P21 |
| M01-04 | Benchmark baseline and acceptance plan | M01-03 | Record reference host, fixtures, budgets and reproducible measurement commands; no unmeasured claims | P19,P20 |
| M02-01 | Tokens and primitive components | M01-04 | Neutral theme and semantic tokens; contract registry and deterministic coverage checks; variants/states and accessible controls; density/appearance/motion, recolor and reduced-motion evidence; local production-primitive specimen; VD-001–VD-009 visual review and owner-approval gate before canonical baseline | P08 |
| M02-02 | Composite components and listing patterns | M02-01 | Tables/forms/filters/dialogs/drawers/dropdowns/feedback, URL-driven pattern, keyboard and mobile evidence | P08,P10 |
| M02-03 | Shell and dashboard showcase | M02-02 | Topbar/sidebar/footer, responsive/collapsed/drawer, all actual components and fixture charts, command palette UI foundation; avoid global heavy bundles | P06,P08,P09 |
| M02-04 | Auth/public/error/mail visual surfaces | M02-03 | Dedicated layouts, standalone localized error/maintenance fallback with correct status, HTML/plain mail components, print/meta foundation; simulated outages and responsive checks | P08,P09,P11 |
| M03-01 | Fortify password flows and account lifecycle | M02-04 | Configurable registration/verification/reset/update/confirmation, username/email, remember me, rate limits, disable/session revocation tests, mail templates | P02,P03,P16 |
| M03-02 | TOTP and passkeys end-to-end | M03-01 | Complete enrollment/challenge/recovery and passkey ceremony/manage, enabled/disabled direct endpoint tests, 2FA interaction and failure/cancel behavior, HTTPS/RP docs | P02,P16 |
| M03-03 | Profiles, preferences and secure avatars | M03-02 | 1:1 models, self-service, account vs browser preferences, fallback/replacement/authorization/storage cleanup, EN/ID, no flicker | P03,P13 |
| M03-04 | Opt-in React Users pilot and application modes | M02-02, M02-03 (accepted baseline) | Document the boundary, prove the deployment-mode matrix and portable contract, and record owner go/no-go before new UI | P01,P04,P08,P09,P16,P20 |
| M04-01 | Access catalog and secure provisioning | M03-03 | Spatie no teams, default roles/permissions/admin, stable keys, idempotent sync, protected role rules and cache behavior | P04,P05 |
| M04-02 | Users administration | M04-01; M03-04 decision (new UI only) | URL list, create/view/edit/disable/enable/reset/assign roles, protected last admin and privilege checks incl concurrency, secure provisioning UX | P04,P10,P16 |
| M04-03 | Roles administration | M04-02 | Grouped localized permission labels/descriptions, read-only/configurable mutations, impact/diff, effective access caveat, conflict and audit contracts | P05,P16 |
| M05-01 | Navigation catalog and visibility | M04-03 | All registered entries managed; show/hide group/item only; stable order, no gaps, group restores child state, palette all eligible regardless of hide, unauthorized entries absent, sync preserves overrides | P06,P08 |
| M05-02 | Runtime application settings and public SEO | M05-01 | Typed singleton, allowed fields/UI, audited cache invalidation, branding/email/fallback, contrast, replaceable public landing, public metadata and guest/protected isolation, protected noindex, public indexing default off | P07,P09,P16 |
| M05-03 | Bilingual Guides and contextual help | M05-02 | EN/ID guide structure and current module articles, feature/permission-aware access, system info entry; update later articles alongside M06–M08 | P11,P18 |
| M06-01 | Complete correlation and security logging | M05-03 | Request/context/jobs/exceptions and safe metadata, duration/config, redaction, auth/security events and alerts; no per-request DB logging | P15,P16 |
| M06-02 | Activity/audit persistence and viewer | M06-01 | Explicit events across existing modules (retrofit only missing hooks), transactional mutation audit, localized diff, indexed filters, retention/cleanup, correlation investigation | P15,P16,P19 |
| M07-01 | Bounded spreadsheet processing foundation | M06-02 | OpenSpout adapter only if useful, XLSX/CSV read/write, limits/streaming, private staged artifacts, formula/ZIP safety, queue and cleanup contracts | P13,P14,P19 |
| M07-02 | Import and export reference workflows | M07-01 | Template/preview/confirm/revalidate/result/error report, nonprivileged import and filter-aware Users export, authorized downloads, audit, benchmark small/large | P10,P14,P19 |
| M08-01 | Local backup management | M07-02 | Manual/scheduled DB and configurable local files, manifests/integrity/retention, protected UI/download, truthful statuses and notifications, resource bounds | P17,P18 |
| M08-02 | Controlled restore and recovery verification | M08-01 | CLI preflight/safety/confirmation/restore/postchecks, DB and local files actually restored in disposable target, invalid backup failure, operational logs outside DB, guide | P17 |
| M08-03 | Basic operations and deployment runbook | M08-02 | Health/protected diagnostics, native worker/scheduler/failed jobs/cleanup, traditional deployment smoke test, future infra documented only | P18,P21 |
| M09-01 | Independent security and data-integrity audit | M08-03 | OWASP mapping and regression evidence; remediate critical/high findings, document residual risks | P16,P15,P17 |
| M09-02 | End-to-end UX, design, accessibility and locale audit | M09-01 | Full workflows, all surfaces, browsers, widths, touch/keyboard, themes/contrast/motion, EN/ID parity; fix findings | P02–P11 |
| M09-03 | Performance and resource regression audit | M09-02 | Comparable measured baseline and workloads, no N+1, asset/resource budgets, backup under traffic, explain deviations | P19 |
| M09-04 | Fresh installation, extension and docs verification | M09-03 | New instance + nonprivileged module using documented contracts, guides/docs accurate, no unnecessary abstractions or unverified infra claims | P01,P20,P21 |
| M09-05 | Release candidate and template approval | M09-04 | Requirement-to-evidence matrix, no unaccepted blockers, release notes, independent review and user approval; template conversion only after approval | All |

## Dependencies and cross-cutting work
Request context, locale, data identifiers, storage and security baseline in M01; design primitives before screens. Authentication/admin mutations must emit audit events as implemented (M06 completes central viewer/retention and verifies coverage, not postpones critical audit). Minimal supporting audit integration may be introduced early without full viewer. Guides updated with each module. Restore feasibility checked early (M01-01) so M08 cannot discover a fatal incompatibility too late. Benchmark baseline established early, measure at each relevant issue. No Docker/Redis/S3/multi-node implementation tasks. If a blocker changes a prior decision, open a decision issue and stop affected implementation until reviewed.
