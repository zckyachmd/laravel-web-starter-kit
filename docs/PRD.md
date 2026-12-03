# Product requirements — V1

Status: approved product scope; technical implementation pending. IDs below are traceable requirements, not issue numbers.

## Purpose and principles
Reusable foundation for public-facing web applications with administration, internal business applications (including finance, monitoring and reporting), and hybrid products combining public and authenticated experiences. Public and protected surfaces are first-class architectural boundaries, not separate products. V1 ships a replaceable protected dashboard and reusable public layout/metadata foundation; the default root redirects to login or dashboard, while derivative projects define their own public pages and business capabilities. End-user first, workflow first, component first, Laravel-native first, configuration first, security by design, observable by default, localization first, resource-conscious and documentation-driven. A small menu does not imply a small capability set. No native apps, offline sync or mandatory PWA. Ship as source template, not a Composer module platform.

## Requirements
| ID | Capability | Acceptance summary |
|---|---|---|
| P01 | Framework and delivery | Laravel 13, PHP version per verified constraints, traditional single-node deployment; GitHub template after approval; minimal native architecture. |
| P02 | Authentication | Fortify username/email login, logout, remember me, rate limiting, registration, verification, password reset/change/confirmation, profile update, full TOTP/recovery codes and passkey registration/login/list/name/remove; complete configurable flows, including errors and disabled routes. |
| P03 | Personal account | Identity, profile/avatar and account preferences separated; self-service account/security/preferences; locale, timezone and appearance persistent; device density/sidebar local; no persistent page size. |
| P04 | User administration | List/search/filter/sort/page, create/view/edit, enable/disable, role assignment, secure reset/setup, last successful login, related activity; no default user deletion. |
| P05 | Access | Spatie Permission without teams; code-owned grouped permission catalog, protected default roles and secure initial admin; configurable custom role create/edit/delete and permission assignment, read-only mode; no separate permissions menu. Explain access impact, sensitive capabilities and multiple-role effective access. |
| P06 | Navigation | All registered groups/items listed in management, including hidden; show/hide only controls sidebar; preserve ordering and group preferences; command palette always includes eligible entries, regardless of visibility; no unauthorized payload. |
| P07 | Application settings | Authorized runtime general, branding, localization, support, footer, basic public metadata/indexing settings; typed and audited. Infrastructure secrets and feature switches stay in config. |
| P08 | UI foundation | Neutral shadcn-inspired / Linear-refined design, complete reusable tokens/components down to primitives, polished micro-interactions, light/dark/system, compact/comfortable density, responsive from mobile to wide desktop, WCAG 2.2 AA target. Actual component dashboard showcase with clearly labeled fixture data and charts. |
| P09 | Application surfaces | Admin shell with topbar/sidebar/footer, account menu, auth/public layouts, standalone error/maintenance pages, branded localized HTML/plain-text emails, print basics, browser metadata. Root redirects guest to login, authenticated to dashboard. Public layout and shared components are first-class; no bundled public domain content or CMS. |
| P10 | Data listings | GET query state for all search/filter/sort/page/page size/date range/data views; share via native address bar only; preserve context and export scope; backend validation and bounded queries. |
| P11 | Locale and guidance | EN/ID for all user-facing content, validation, navigation, permission metadata, activity, emails, spreadsheets and Guides; contextual help; user guide respects eligibility. |
| P12 | Data identifiers and lifecycle | Integer internal keys, selective external UUID v7, slug only where public content warrants; selective native soft deletion with explicit restore/purge policies; no blanket soft deletes. |
| P13 | File handling | Local logical disks, private by default where appropriate; authorized avatars/documents/downloads, signatures when warranted; bounded uploads, safe responses, provider-neutral keys; external storage readiness only. |
| P14 | Spreadsheet | Lightweight OpenSpout XLSX/CSV import/export, template, headers/row validation, bounded preview and confirm, result/error report, filtered export, safe temporary files, audit, queued option for heavier workloads; benchmark. |
| P15 | Observability | Request/correlation context and response ID, structured diagnostic logs, unified activity/audit UI with localized events, security events, redaction and retention, job propagation; no custom APM/request dashboard. |
| P16 | Security | OWASP Top 10:2025 control mapping, safe defaults, authorization/invariants, dependency security, uploads, tests, operational responsibilities. |
| P17 | Backup and recovery | Manual/scheduled local database and configurable local file backup, listing, verification, authorized download, retention, actual tested database/file restore via controlled CLI, recovery guide; no scheduled production restore. |
| P18 | Operations | Native queue/scheduler/mail, cleanup, failed jobs, minimal health endpoint and protected diagnostic info; no queue/scheduler dashboards. |
| P19 | Performance | Measured budgets, efficient SQL/rendering/assets/logging, bounded imports/exports/backup, realistic fixtures, regression checks; release blocker. |
| P20 | DX | Reproducible setup, secure provisioning, idempotent catalog sync, CI, factories, extension guide/reference, English developer/agent docs, bilingual user guide, release notes. |
| P21 | Future infrastructure | Docker, Redis, S3-compatible storage, multiple nodes/load balancing, distributed worker topology and remote backups documented as readiness only; no implementation, provisioning or integration tests in V1. |

## Proposed initial configuration
EN default and fallback; ID supported; 2FA available (not compulsory), registration/email verification/passkeys off by default, password/reset/profile features on; role mutations disabled by default, role assignment separately configurable. Every feature in scope implemented and tested in enabled/disabled modes as applicable. Defaults can be refined with owner approval; no UI for deployment configuration. Public indexing off. Default roles super-admin/admin/user; default account secure provisioning, no hardcoded password. Initial app name placeholder Workspace, configurable brand. See technical and workflow specs for enforcement.

## Scope exclusions
Multi-tenancy/teams, SPA/AJAX CRUD, generic workflow/settings/CRUD engine, dynamic permission creation, theme/CMS/translation builders, notification center, SSO/LDAP/webhook platform, universal file manager, request/queue/scheduler dashboard, SIEM/APM, distributed tracing, arbitrary CLI through web, advanced spreadsheet formula evaluation/mapping, mandatory PWA, infrastructure implementation listed in P21. New scope requires explicit approval.
