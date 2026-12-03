# Decision register

Approved = product scope from discussion; proposed = implementation detail to validate; pending = requires assessment/owner choice. No entry is implementation evidence.

| ID | Status | Decision and rationale |
|---|---|---|
| D01 | Approved | Laravel 13 target, Blade/Tailwind/Alpine or vanilla SSR web-only. Traditional GET/forms; WebAuthn narrowly scoped browser calls. No SPA/AJAX CRUD. |
| D02 | Approved | Fortify configurable features fully implemented incl TOTP/recovery and passkeys; Spatie Permission no teams; default access catalog and secure initial account. |
| D03 | Approved | One Roles menu with understandable permission impact; configurable role mutations; code-owned permissions; protected last super-admin. No role activation engine. |
| D04 | Approved | Identity/profile/preferences separate; locale/timezone/appearance in DB, device state browser, pagination config/URL. |
| D05 | Approved | Navigation catalog all registered items, show/hide only sidebar, command palette all eligible, permission/feature/route checks, stable layout, group override preservation. Supersedes prior enabled/searchable flags and arbitrary ordering UI. |
| D06 | Approved | Neutral shadcn-inspired, Linear refinement; tokens through primitives; workflow-first, full surfaces, actual showcase, micro-interactions, responsive mandatory, footer, EN/ID, Guides under Others. |
| D07 | Approved | Runtime basic app settings UI; typed settings, no environment editor; public/admin presentation boundaries, root redirect, SEO-ready, protected noindex. |
| D08 | Approved | Selective external UUID v7, internal bigint, slug only public when relevant, selective soft delete, user disable not delete. |
| D09 | Approved | URL query listing state, no share URL UI, server-side validated queries and same export scope. |
| D10 | Approved | Native filesystem local logical disks, resource-based authorization and signed links where necessary; portable keys, minimal helpers. |
| D11 | Approved | Request tracking integrated into logs/activity/audit, OWASP Top 10:2025 baseline, no standalone request dashboard. |
| D12 | Approved | Lightweight spreadsheet import/export with streaming, resource bounds, preview/confirm/result and reference implementation. OpenSpout preferred pending compatibility. |
| D13 | Approved | Actual local DB and included file backup/restore; scheduled backups configurable, restore CLI, no automatic production restore. |
| D14 | Approved | Docker, Redis, external object storage, remote backups, multi-node readiness only; no V1 provisioning, SDK integration, Dockerfile/compose or topology tests. No unverified support claims. |
| D15 | Approved | Performance release blocker; complete docs for users/developers/agents, CI and E2E, independent review. |
| D16 | Proposed | Private repo name laravel-web-starter-kit; main plus optional develop, owner approves branch workflow and template conversion at release. |
| D17 | Proposed | Default EN/fallback EN; TOTP available not enforced, registration/verification/passkeys off, role mutations off; exact flags and dependencies verified in M01. |
| D18 | Proposed for independent review | PHP 8.4, Laravel 13, MySQL 8.4/InnoDB with native CLI restore; SQLite optional for development smoke checks, Fortify with official passkeys requiring user verification, OpenSpout, Chart.js/static Lucide and PHPUnit. Versions, evidence, auth semantics and limitations in [M01-01](M01-01.md). |
| D19 | Proposed | Typed singleton schema, logical disk names, narrow UUID/file helpers, profile optional field list; validate implementation in relevant milestones, avoid collecting unnecessary personal data. |
| D20 | Proposed | Numeric design tokens, browser matrix and performance budgets/reference host; validate and calibrate with evidence, owner approves material deviation. |
| D21 | Pending | Licensing and repository release policy; no license assigned without owner choice. |
| D22 | Approved | General-purpose Laravel web application starter kit for public-facing, internal and hybrid products. Supersedes internal-first product framing; public and protected presentation/access boundaries are first-class. Existing V1 scope, default root redirect, admin workspace, public layout/SEO readiness, no CMS and future-infrastructure-only boundaries remain unchanged. Repository name updated in proposed D16; remote not created. |

## Change record format
Date, decision ID, proposed change, motivation, affected requirements/dependencies, alternatives/tradeoffs, security/UX/performance consequences, evidence, owner approval and updated docs/issue links. Never silently overwrite scope in a PR.
