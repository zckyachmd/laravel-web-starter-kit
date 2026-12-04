# Issue #8: approved visual reference

Approved 2026-12-04 for the Laravel Web Starter Kit shell and dashboard, [issue #8](https://github.com/zckyachmd/laravel-web-starter-kit/issues/8). These are static mockups using sample data, not screenshots of the implementation or proof that any acceptance checks passed.

| View | What to check |
|---|---|
| [Dashboard, light](dashboard.webp) | Unframed sidebar; main work area is the only inset rounded shell panel; top and bottom rules align across both. |
| [Workspace directory, dark](directory.webp) | Same shell; neutral controls and centered icon/label groups; existing table patterns, selection and inline details. |
| [Mobile](mobile.webp) | Drawer, one-line brand header, and main footer with copyright, Help and version. The account stays in the drawer footer. |

- Retain Warm White, neutral dark, and Plus Jakarta Sans; use the existing token and component contracts rather than importing React/shadcn.
- Footer: render the application name and current year, a working Help link, and a configured release version. **v0.1.0 is illustrative only**, not a release claim or a hardcoded requirement.
- Do not render an empty context switcher. It is opt-in per application and does not introduce teams, tenancy, or role switching.
- Preserve the accepted motion direction: 180 ms Command Palette; about 220 ms drawer and disclosure; no bounce. With reduced motion, avoid translation and rotation while preserving all actions.
- Refer to #8 for the production workbench gate, accessibility, pre-merge review, and test requirements.
