# Laravel Web Starter Kit

**Status:** V1 scope approved; specification baseline; implementation not started.

An opinionated, security-first, performance-conscious starter kit for Laravel web applications: public-facing websites with a protected administration workspace, internal business applications, or hybrid applications serving both audiences. Server-rendered Blade, a reusable design system across public and authenticated surfaces, configurable identity and access, integrated audit/observability, lightweight spreadsheets, and local backup/recovery are the V1 targets. The default installation provides a protected workspace and redirects the root to login or dashboard; public domain pages can be added without restructuring the application. No CMS or public business features are bundled by default.

## Start here

- [Product scope and requirements](docs/PRD.md) — approved V1 scope and exclusions.
- [Technical specification](docs/TECHNICAL.md) — architecture, data, configuration, storage, access and security contracts.
- [Design specification](DESIGN.md) — mandatory visual, interaction and component contracts.
- [Workflow specification](docs/WORKFLOWS.md) — end-user behavior and recovery paths.
- [Security and observability](docs/SECURITY-OBSERVABILITY.md) — controls and evidence.
- [Operations and recovery](docs/OPERATIONS.md) — local deployment and future infrastructure boundaries.
- [Verification and performance](docs/VERIFICATION.md) — acceptance gates and benchmark plan.
- [Implementation roadmap](docs/ROADMAP.md) — ordered milestone and issue backlog.
- [ChatGPT/Codex collaboration](docs/COLLABORATION.md) — review handoffs and session goals.
- [Decision register](docs/DECISIONS.md) — approved choices vs open technical assessments.
- [Documentation plan](docs/DOCUMENTATION.md) — implementation-time documentation and bilingual guides.
- [AGENTS.md](AGENTS.md) — coding-agent entry point.

No application source, dependencies, CI runs, benchmark results or recovery test evidence exist yet. Do not treat requirements as implemented features. Initial dependency feasibility and supported DB selection are blocking tasks for M01. No Docker, Redis, object storage or multi-node implementation in V1. The repository is intended to become a GitHub template after release approval, not before.

## Working agreement

Scope changes require an explicit decision update and owner approval. Implement one bounded issue at a time, with tests, evidence, and documentation. Do not mark a milestone complete solely because pages render or commands exit successfully.
