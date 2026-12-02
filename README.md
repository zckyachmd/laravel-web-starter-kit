# Laravel Internal Starter Kit

**Status:** V1 scope approved; specification baseline; implementation not started.

An opinionated, security-first, performance-conscious Laravel web application foundation for internal systems. Server-rendered Blade, a complete reusable design system, configurable identity and access, integrated audit/observability, lightweight spreadsheets, and verified local recovery. Public-ready without a CMS.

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
