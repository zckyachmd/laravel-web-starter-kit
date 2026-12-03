# ChatGPT + Codex collaboration

## Roles
User: product owner, scope and material decision approval, release authority. ChatGPT: specification/design owner, issue/acceptance designer, independent PR reviewer, cross-module security/UX/architecture/performance audit, evidence and backlog reconciliation. Codex: repo/runtime investigation, dependency verification, implementation, migrations, tests, browser and load testing, recovery drills in disposable targets, PR creation and documentation updates. Neither agent may represent unexecuted verification as success. ChatGPT cannot run Codex sessions autonomously from this chat; owner initiates sessions with the handoff prompts and supplies/links evidence where unavailable. GitHub is shared source of truth, not chat memory.

## Proposed Git workflow
Proposed private repo `zckyachmd/laravel-web-starter-kit`; main protected release branch, develop integration branch if owner adopts it; implementation branches `feat/m01-02-...` or `fix/...` off develop (or main if using simpler trunk workflow). Start with docs commit on main, then choose branch policy before first code. No need for multiple permanent branches if single maintainer prefers trunk; this is a proposed workflow, not an already configured branch protection. One issue/PR per bounded work package. No unreviewed merge, destructive data action, unrelated cleanup or dependency upgrades. PR title includes stable backlog key and link to actual GitHub issue. Link dependencies, acceptance, tests, evidence and docs. User or authorized maintainer merges after review. ChatGPT records review findings with severity, reproducible evidence, file/line, expected vs observed, fix/test criteria. Codex addresses findings in same PR or scoped follow-up; re-review. Close issue only when acceptance verified. Keep next milestone blocked until predecessor accepted. Release branch/template only after signoff.

## Session cycle
1. ChatGPT: read current repo/PR/issue state; prepare next bounded goal based on ROADMAP, clarify acceptance and blockers, do not restate full PRD in prompt.
2. Codex: read AGENTS and specified docs; verify branch/base and dependencies; plan and implement assigned issue; execute tests and collect evidence; update docs; open PR with verification report. Stop on scope/compatibility/security blocker and explain.
3. ChatGPT: independent review of diff, tests, UX screenshots, CI and benchmark evidence; identify gaps and create actionable review comments/issues only when useful; no blanket approval.
4. Codex: repair with regression tests, update evidence. ChatGPT rechecks. User approves merge or delegates explicit authorized merge.
5. Reconcile issue state and roadmap, then start next session. Avoid one giant Codex goal or parallel overlapping migrations/design tokens/catalogs. Independent non-overlapping tasks may run concurrently only with clearly stable contracts.

## Handoff format (PR or issue comment)
- Backlog key and actual issue/PR links; base/head commit, scope and dependencies.
- Relevant decisions/docs and implementation summary; changed files; migrations/config changes.
- Commands and actual outcomes (pass/fail/skip plus reason), test cases and fixture data.
- Browser screenshots/recordings, locale/theme/viewport and failure cases where relevant.
- Security and performance impact; benchmarks with environment, recovery evidence in isolated target if relevant.
- Deviations, blockers, residual risks, and exact next step. No claims of work done if not executed.

## Codex goal — first implementation session (M01-01 only)
> Read README.md, AGENTS.md, docs/PRD.md, docs/TECHNICAL.md, docs/DECISIONS.md, docs/ROADMAP.md and docs/VERIFICATION.md. Execute M01-01 compatibility/runtime assessment only after M00 is accepted. Verify current official Laravel 13, PHP, Fortify/passkeys, Spatie Permission/Activitylog/Backup, restore options, OpenSpout, and frontend/test tooling. Confirm actual APIs, requirements and supported database/restore path; document exact versions/candidates, licenses, constraints, conflicts, evidence links, security and resource tradeoffs. Preserve the general-purpose public/internal/hybrid product positioning and the default protected workspace. Do not implement the application, public domain features, Docker, Redis, object storage or multi-node infrastructure. Do not silently change approved scope. Update DECISIONS and relevant specs, prepare a focused PR with findings and unresolved blockers. Stop after M01-01 for independent review.

## Codex goal template — subsequent bounded issue
> Work only on backlog key <KEY> / GitHub issue <URL>. Read AGENTS.md, DESIGN.md for UI, relevant specs and latest accepted decisions. Verify dependencies are merged, inspect current code, implement the issue end-to-end with enabled/disabled and adverse paths, keep Laravel-native conventions and V1 infrastructure boundary. Execute relevant tests, security checks, browser/locale/responsive and performance verification as applicable. Update accurate documentation and guides. Open one scoped PR containing actual evidence, deviations, blockers and acceptance mapping. Do not self-approve, merge, close the gate or begin the next issue.

## ChatGPT review goal template
> Review PR <URL> against <KEY>, approved requirements and prior decisions. Inspect diff and actual CI/test evidence, data integrity, authorization, UX states, tokens/responsiveness, localization, observability, performance, portability boundaries and docs as applicable. Return severity-ranked actionable findings with evidence and regression criteria, distinguish verified from unverified, and recommend accept/rework/block. Do not claim tests ran unless executed or supported by evidence. Track follow-up in GitHub and do not expand scope.
