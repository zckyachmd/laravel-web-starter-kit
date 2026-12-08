# Frontend ownership

## React pilot ownership

Blade rules below remain active. See the [M03-04 ADR](M03-04.md) for the proposed React tree and deployment boundaries. For the pilot, root files compose the app, `public/<module>/` is reserved for public React pages, and `protected/<module>/` contains signed-in product modules. Do not create empty area folders. Keep feature files and tests together; prefer `area/module/file` over type-heavy or deeply nested trees. `shared/` contains only real cross-module UI/contracts/transport and cannot depend on an area. Neither area may import the other. These names are not URL or permission checks.

## Blade

| What owns it? | Where it lives |
| --- | --- |
| Document and persistent application chrome | `resources/views/layouts/admin.blade.php`. Public document chrome lives in `public.blade.php` and auth composition in `auth.blade.php`. Native standalone errors live in `resources/views/errors/`, outside public and protected layouts. |
| Admin-only navigation, brand, account, or notifications | `resources/views/layouts/admin/components/`. Use the registered `x-layouts::admin.components.*` namespace. |
| Reusable semantic controls or workflow building blocks | `resources/views/components/ui/` and `resources/views/components/composite/`. A primitive must not depend on a page, preview, or layout. Internal includes live in `resources/views/partials/`, mirroring their owner, so they are not mistaken for public components in the registry. |
| Feature-owned page or widget | `resources/views/pages/<feature>/`. Keep page-only pieces under that page’s `components/`; move them to the feature’s shared `components/` only when another page actually reuses them. |

The workspace adapter supplies navigation and context to the admin layout. The Dashboard page is usable independently of dev fixtures; the local preview supplies sample content through its page-owned preview view. The Workspace listing specimen belongs to Workspace, even when the catalog embeds it. Only the design-system catalog validates its overlay, date/time, and toast specimen parameters. Directory requests ignore those foreign keys without resetting the shared listing query or forwarding them in follow-up URLs. Layout chrome is not an authorization boundary; server routes and policies remain responsible for access.

## CSS and JavaScript

- `resources/css/app.css` is a shared import entry: Tailwind, tokens, base and shared component styles. Add global tokens only to `base/tokens.css`. Keep component-only hooks or custom properties in their owner’s file.
- `resources/css/layouts/admin.css` imports only admin layout styles from `layouts/admin/`. Workspace Dashboard/Directory and the component catalog load their own CSS entries. The layout accepts only internal, page-supplied Vite entry paths.
- `resources/js/app.js` is the shared progressive-enhancement loader. Its exported readiness promise lets pages enhance already-initialized controls. Layout code belongs in `js/layouts/`, and page logic in `js/pages/<feature>/`. Page helpers stay with their feature owner even when another page embeds that feature. Do not add preview-only selectors or runtime to the shared entry.
- Do not add JS for native disclosure, navigation, or a purely visual change. Split by what changes together and verify the actual Vite entries; do not create one file per selector.
- At about **250 substantive lines or three unrelated responsibilities**, review a stylesheet/script for a split. A cohesive module can remain larger when splitting would obscure behavior. An entrypoint should mostly compose imports or initialize its own surface.

## Translation ownership

- `lang/{locale}/ui.php`: reusable wording for shared primitives and shell controls. Group related keys such as `keyboard`, `date`, and `shell` inside this file. Do not create a file for every component. Keep a string here only when it describes reusable behavior, not merely because its wording matches another feature.
- `lang/{locale}/<feature>.php`: one file per feature with nested groups when needed, for example `workspace.listings`. Keep labels, validation, and messages that change with a business feature together. Shared components accept a caller-supplied label for feature wording.
- `lang/{locale}/design-system.php`: catalog-only copy and specimen explanations. If a string is also used by a real feature or shared control, move it to that owner and reference it there.
- At about **180 substantive lines, 100 leaf keys, or three separate owners**, review for a split. First use named groups; split only along an independent feature or layout boundary, not into many tiny files. Review new features against the rule rather than moving strings just to meet a line count.
- Update EN and ID together. Keep the same file/key shape and named placeholders in both locales. Remove old keys after migrating call sites; the parity test guards key drift.

## Font delivery

The shared Blade head partial `partials.head.fonts` loads the [Google Fonts CSS API](https://developers.google.com/fonts/docs/css2) once per page for Plus Jakarta Sans (variable weights 200–800). Layouts and the catalog use it instead of bundling a second font or adding a CSS import. The browser can display the system fallback if Google Fonts is blocked or unavailable. Keep the family and fallback stack in `resources/css/base/tokens.css`.

## Frontend naming

- Use kebab-case for Blade, CSS, and JS file names. For routed features in `pages/<feature>/<page>/`, use `index.blade.php`; keep route-specific markup beside it if it needs extracting. Page entries in Vite use the same page name (for example, Workspace `listings`).
- Name by owner and responsibility: `layouts/admin/components/command-palette.blade.php` renders the layout's command palette; `pages/workspace/components/admin-shell.blade.php` supplies Workspace data to that layout. Neither is a shared UI primitive. `pages/workspace/listings-preview.js` remains owned by Workspace even when the component catalog imports it.
- Use `app-shell-*` for admin chrome, `workspace-*` for Workspace feature CSS, and the existing `ui-*` and `ds-*` contracts for shared primitives and composites. Avoid naming a shared override after whichever page happens to use it first. Keep shared CSS defaults independent of an entrypoint's import order, and verify internal component bounds as well as total document width.
