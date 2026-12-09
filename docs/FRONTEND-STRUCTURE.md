# Frontend ownership

Laravel source paths in this document are relative to `api/`; React source paths are relative to the repository root under `web/`.

## React ownership

Blade rules below remain active. See the [M03-04 ADR](M03-04.md) for the React tree and deployment boundaries. Root files compose the app, `web/public/<module>/` is reserved for public React pages, and `web/protected/<module>/` contains signed-in product modules. Do not create empty area folders. Keep feature files and tests together; prefer `area/module/file` over type-heavy or deeply nested trees. `shared/` contains only real cross-module UI/contracts/transport and cannot depend on an area. Neither area may import the other. These names are not URL or permission checks.

For React, first reuse the owned components in `web/shared/ui/`. If a suitable primitive is missing, prefer the shadcn/ui Base UI variant over a custom implementation when it preserves the design and removes code or interaction complexity. Keep native HTML for simple links and form controls when an adapter adds no value. Do not add a parallel primitive or migrate Blade just to adopt a component.

Adopt [shadcn/ui Select (Base UI)](https://ui.shadcn.com/docs/components/base/select) as an owned React primitive in `web/shared/ui/`. Keep colors, typography, corners and focus aligned with project semantic tokens. Reuse the locally owned [Button](https://ui.shadcn.com/docs/components/base/button) and [Badge](https://ui.shadcn.com/docs/components/base/badge) for actions and statuses rather than repeating the variant markup. Navigation remains a real link. Prefer these primitives for matching React controls; do not pull in a second primitive family or replace the Blade theme. Standalone previews can use token fallbacks and do not depend on Laravel source. Mount the [shadcn Sonner adapter](https://github.com/shadcn-ui/ui/blob/main/apps/v4/registry/new-york-v4/ui/sonner.tsx) once per React application for short action feedback; keep errors and instructions in the relevant page, and do not emit the same feedback into the Blade toaster.


The React workspace handles unexpected route render, loader, and chunk failures without displaying internal diagnostics. Its recovery actions make native requests, so server routing, authorization, and direct HTTP error statuses still apply. Expected API states remain page-owned.

The public landing at `/` keeps Laravel-rendered HTML in `public` and `hybrid`. With `APP_REACT_WORKSPACE=true`, React hydrates the localized hero body and its native sign-in link in place. Laravel still supplies the initial HTML, metadata, artwork, and a single sign-in destination shared by the hero and document header. Disabling the flag rolls the canonical route back to Blade-only, and disabling JavaScript still leaves the complete page. `APP_LANDING_PILOT=true` separately enables the noindex comparison URL `/landing/pilot` in modes with public pages. Use it with `APP_REACT_WORKSPACE=false` to verify React hydration without enabling it on the canonical URL. The pilot is disabled by default and is never available in internal mode. This slice does not enable search indexing or change internal-mode redirects.

Run `node web/scripts/check-landing-hero-ssr.mjs` to prove the same React hero can render at build time without Laravel. With the disposable landing browser fixture running, also pass its `LANDING_HYBRID`, `LANDING_PUBLIC`, and `LANDING_INTERNAL` loopback URLs to verify the real presenter's markup and mode/noindex fences. For the optional browser comparison, set `LANDING_SSR_TEST_DOCS` to the same empty temporary directory for this check and `api/tests/browser/public-surface/landing-hydration.cjs`. The fixture substitutes only the hero in the browser test. By default the initial HTML still uses Blade.

For the optional canonical hero pilot, run `npm --prefix api run build` and then `node web/scripts/build-landing-hero-pilot.mjs`. Deploy the private, generated `api/bootstrap/cache/landing-hero.v2.json` with the matching Vite build (do not check it in). Only canonical `/` in public/hybrid mode with **both** `APP_LANDING_PILOT=true` and `APP_REACT_WORKSPACE=true` can select it. The controller binds escaped localized view data and the same server-owned decorative logo/icon into the React-built landing section, with no request-time Node. Both the document shell and the default/fallback section remain Blade. The comparison route `/landing/pilot`, document shell and discovery policy are unchanged. A missing, stale or malformed hero artifact (or Vite development mode) uses the native Blade hero. The normal Vite assets/manifest are still required by the existing document shell. Disable either switch and rebuild config/route caches when used to roll back; next asset builds require a matching newly generated hero artifact only if the pilot is wanted.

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

Name files after the **owner**, not a route, partial, or individual button. Group related copy inside that file using `owner.section.key` (one named section is the default; add another only for a real subfeature). Do not mirror Blade folder nesting in `lang/`.

| Owner | Where it belongs |
| --- | --- |
| Laravel/Fortify and shared auth errors | Keep framework key names in `auth.php`, `passwords.php` and any Laravel-owned dictionaries. Account-notice email structure lives at `auth.mail.*`, not public landing copy. |
| Sign-in and challenge UI | `auth-screens.php` owns login/recovery screens and reusable passkey ceremony wording under `passkey`. Enrollment instructions belong to account security. |
| Account self-service | `account.php` owns profile, avatar and preferences. `account-security.php` owns device sessions, 2FA enrollment, passkey management and recovery as named groups. |
| Domain and layout | A stable feature such as `admin-users.php` owns its content; `workspace.php` owns production workspace navigation and headings. Public landing, errors and CLI installation keep their separate lifecycles. |
| Reusable components | `ui.php` owns neutral component wording grouped by component family, e.g. `ui.table.range`, `ui.select.no_matches`, and `ui.toast.dismiss`. Caller-supplied labels stay with the feature; similar English alone is not a reason to share a key. |
| Fixtures and catalog | `workspace-preview.php` and `design-system.php` own local sample data and explanations, grouped by example or family. Use these only inside preview paths or guarded preview branches. A shared component must not fall back to a preview dictionary. |

- **Avoid both extremes.** For a new or shrinking file with fewer than roughly 10 leaf keys, first try a named group in its nearest owner. Retain small files when a framework contract, distinct delivery surface, or explicit module boundary warrants it. Do not create a `common.php`, `app.php`, or alternate UI dictionary as a dumping ground.
- **Review, don't auto-split.** Around 180 substantive lines, 100 leaf keys, or three distinct owners triggers an ownership review, not a hard limit. First add readable groups. Split only at an independent feature or lifecycle boundary, as with account security and workspace fixtures. A large single-owner catalog can stay together with clear groups instead of a file per specimen.
- **Keep EN and ID paired.** Change both languages, preserving key and placeholder sets, plural alternatives, and translated copy where the intent is unchanged. Update literal and dynamically built keys together, then remove replaced keys. Run `FrontendLocaleTest` plus affected page/component tests; when changing namespace boundaries, compare the resolved text in both locales and smoke-test real and preview surfaces.

## Font delivery

The shared Blade head partial `partials.head.fonts` loads the [Google Fonts CSS API](https://developers.google.com/fonts/docs/css2) once per page for Plus Jakarta Sans (variable weights 200–800). Layouts and the catalog use it instead of bundling a second font or adding a CSS import. The browser can display the system fallback if Google Fonts is blocked or unavailable. Keep the family and fallback stack in `resources/css/base/tokens.css`.

## Frontend naming

- Use kebab-case for Blade, CSS, and JS file names. For routed features in `pages/<feature>/<page>/`, use `index.blade.php`; keep route-specific markup beside it if it needs extracting. Page entries in Vite use the same page name (for example, Workspace `listings`).
- Name by owner and responsibility: `layouts/admin/components/command-palette.blade.php` renders the layout's command palette; `pages/workspace/components/admin-shell.blade.php` supplies Workspace data to that layout. Neither is a shared UI primitive. `pages/workspace/listings-preview.js` remains owned by Workspace even when the component catalog imports it.
- Use `app-shell-*` for admin chrome, `workspace-*` for Workspace feature CSS, and the existing `ui-*` and `ds-*` contracts for shared primitives and composites. Avoid naming a shared override after whichever page happens to use it first. Keep shared CSS defaults independent of an entrypoint's import order, and verify internal component bounds as well as total document width.
