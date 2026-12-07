# Documentation and developer experience plan

This repository starts with consolidated specification files to avoid a forest of empty or repetitive docs. Split into task-oriented implementation docs only as real content is produced. Technical/agent docs English; in-app Guides EN/ID. Each implementation PR updates relevant docs and guide content, not a final-phase rewrite.

| Document area | Required content by release |
|---|---|
| README | Actual prerequisites, installation commands, env, provisioning, run/test/build, deployment links, current limitations |
| AGENTS.md | Source-of-truth map, constraints, repository conventions, real verification commands and completion rules |
| DESIGN.md | Theme/tokens/components, variants/states, responsive/interaction/accessibility/UX rules, actual showcase and usage examples |
| Product/architecture | Scope, acceptance, information architecture, data model/lifecycle/UUID, config/access/navigation/storage, decisions, public/protected architecture and SEO boundary, default root replacement and public page extension recipe, infrastructure readiness only |
| Features/workflows | Fortify config matrix incl passkeys/2FA, profile/preferences, user/role management, navigation and palette, settings, logs/audit, spreadsheets, local backup/restore; outcomes and failures |
| Development | Conventions, adding a module, permission, navigation item, component, translation, audit event, import/export; factories, testing, troubleshooting by request ID |
| Operations | Traditional deployment, mail/worker/scheduler, health, backup retention, recovery runbook, local storage, future Docker/Redis/S3/multi-node adoption and validation checklist (unimplemented) |
| Performance/testing | Commands, fixtures, budgets, baseline results and environment, regression methodology, browser/accessibility/security evidence |
| User guides | Getting started, account/security, users/roles, navigation/settings, activity/audit, spreadsheet, backup/recovery, troubleshooting; feature/permission-aware and contextual |
| Release | SECURITY.md (reporting/security boundary), CONTRIBUTING.md, CHANGELOG.md, release notes and remaining risks |

Use native Laravel commands and minimal custom install/catalog-sync/restore commands if needed. Reproducible `.env.example`, deterministic seeders/factories, code formatting, static analysis, CI and a reference module demonstrate DX. No hardcoded credentials. Avoid redundant agent personas and custom multi-agent orchestration. Keep AGENTS concise and link precise docs rather than duplicate. Record dependency/architecture changes as decisions. No empty placeholder folders. Do not label unimplemented capabilities as available in README or guide. User guide text must remain accessible and understandable, not package jargon.

## Configuration files

Keep `config/` in the style of Laravel's default files: named comment sections,
concise descriptions, and units or prerequisites where they matter. Preserve
upstream sections that still apply and explain starter-kit overrides next to
their values. Use the defaults from the version in `composer.lock` when
reconciling package config; do not republish over local settings.

Document the relevant environment variable, default and operational effect
for app-specific settings. Keep `.env.example` usable without real credentials
and avoid documenting inactive infrastructure as implemented. A documentation-only
change should preserve effective values, route names and middleware; when changing
runtime configuration, verify relevant enabled and disabled modes.

See [M03-01 password authentication](M03-01.md) for deployment flags, the account lifecycle contract and verification evidence. See [M03-03 account and security](M03-03.md) for profile, preferences, factors, and visual review.
