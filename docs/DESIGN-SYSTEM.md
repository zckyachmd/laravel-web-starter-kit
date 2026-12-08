# Design system foundations — M02-01

The source of truth for tokens is [`resources/css/base/tokens.css`](../resources/css/base/tokens.css). Tailwind utilities map to the same custom properties. This milestone provides reusable primitives only. Composite components, menus, dialogs, drawers, shells and the final dashboard showcase belong to later roadmap items.

## Tokens and appearance

The shadcn-source swatches, with Zinc as the default accent, supply semantic page/surface/foreground, primary/secondary/accent, decorative border, interactive control boundary, input, focus ring, status, sidebar/topbar, chart, typography, spacing, radius, shadow and motion tokens. `--border` is for decorative separation; `--control-boundary` is for enabled interactive controls. Focus indicators use the semantic ring token. Controls retain a visible boundary when disabled, with reduced emphasis and a not-allowed cursor.

Set `data-theme="light|dark|system"`, `data-density="comfortable|compact"`, and `data-accent="zinc|blue|violet|green|amber"` on `<html>`. System appearance follows `prefers-color-scheme`. Density reduces desktop text-control and button height from 40px to 36px; at narrow widths those controls retain at least 44px height. Checkbox/radio visuals are 24×24px; the switch is 40×24px on desktop and 44×28px on narrow screens. Pair small controls with visible labels to provide a larger practical click target. Accent presets change primary and focus tokens; status colors remain semantic. These preview presets are verification fixtures, not a runtime theme builder or the later account preference UI.

Nonessential transitions, skeleton movement and spinner rotation are reduced under `prefers-reduced-motion: reduce`. Theme and density changes do not animate layout. Status colors and text contrast do not depend on the accent choice.

## Contract and extension workflow

Use the [component registry](design-system/components.json) for public APIs, slots, attributes, states and usage decisions. Start with the [decision map](design-system/decision-map.json) and check the [rule IDs](design-system/rules.json) before extending a primitive. Prefer registered variants and use layout utilities for placement and spacing. A justified exception requires an owner, precise scope, reason, evidence, review date and expiry or promotion path in [exceptions.json](design-system/exceptions.json). Add focused tests and an actual specimen when extending a public contract.

Run `php scripts/design-system-check.php` locally. The same command runs in the existing CI quality job. It checks registry coverage and static enum usages, CSS token references and literal overrides. It reports dynamic Blade enum bindings for source and test review. Dynamic classes and accessibility semantics still require review.

## Blade primitives

Anonymous components live in `resources/views/components/ui`. They use native semantic HTML, forward the attribute bag, merge caller classes and render slots. Components do not query application data.

| Component | Contract |
|---|---|
| `x-ui.heading` | Native `h1`–`h6`; `level` 1–6; forwards attributes and slot. |
| `x-ui.text` | Paragraph; `size` `xs`, `sm`, `base`, `lg`; `tone` `default`, `muted`, `strong`; long text wraps. |
| `x-ui.icon` | Small allowlisted inline SVG set; decorative by default or named with `label`; `size` `sm`, `md`, `lg`. |
| `x-ui.label` | Native clickable `label`; accepts `for` and `required`. |
| `x-ui.button` | Native button; `variant` `primary`, `secondary`, `outline`, `ghost`, `destructive`, `link`; `size` `sm`, `md`, `lg`, `icon`; accepts `type`, `disabled`, and `loading`. Use `icon` with an accessible `label` for a square icon-only action. Loading and `aria-disabled="true"` both produce native `disabled`; loading also sets `aria-busy="true"`. |
| `x-ui.input` | Native input; forwards `type`, `name`, autocomplete, disabled and validation attributes; renders values except for file and password; `size` `sm`, `md`, `lg`; optional `error` connects the field error by ID. |
| `x-ui.textarea` | Native textarea with the same size and validation behavior as input. |
| `x-ui.select` | Native single-select fallback enhanced to a select-only combobox/listbox when JavaScript loads; `size` `sm`, `md`, `lg`; supports option and optgroup slots and `error`. `multiple` is rejected. |
| `x-ui.date-picker` | Single or range date/local datetime; retains native form fields and no-JS fallback. |
| `x-ui.time-picker` | Standalone local time; supports optional seconds and retains a native time field for forms and no-JS fallback. |
| `x-ui.checkbox`, `x-ui.radio` | Native checkable inputs; use a stable `id`/`name` and pair with a visible `<label>` so its full target is clickable. |
| `x-ui.switch` | Native checkbox with `role="switch"`; pair with a visible label. Browser keyboard and form behavior are retained. |
| `x-ui.badge` | Inline status/metadata; variants `default`, `outline`, `success`, `warning`, `danger`, `info`. |
| `x-ui.avatar` | Image with descriptive alt text or a fallback with a required accessible `name`; size `sm`, `md`, `lg`. |
| `x-ui.separator` | Native horizontal rule or vertical `role="separator"`; `orientation` `horizontal` or `vertical`. |
| `x-ui.field-error` | Field error paragraph with ID `<for>-error`; connect with `aria-describedby`. |
| `x-ui.alert` | Inline message; variants `info`, `success`, `warning`, `danger`; status messages are polite, danger is alertive by default. |
| `x-ui.spinner` | Accessible status by default; pass `decorative` when a nearby label describes the pending state. |
| `x-ui.skeleton` | Presentational placeholder with `aria-hidden`; use only while real content is pending. |

Buttons default to `type="button"`; specify `type="submit"` in forms. Icon buttons preserve caller attributes and have equal width and height. Checkbox, radio and switch controls retain native click, keyboard and form submission behavior. All controls expose the caller's validation description and state to the enhanced trigger or native control.

### Select usage

Use a native label and the single option slot. Laravel errors can be connected with the `error` prop and the corresponding field-error component:

```blade
<x-ui.label for="workspace_type" required>Workspace type</x-ui.label>
<x-ui.select id="workspace_type" name="workspace_type" required :error="$errors->first('workspace_type')">
    <option value="">Choose a workspace type</option>
    <option value="internal">Internal workspace</option>
    <option value="public">Public-facing application</option>
    <optgroup label="Other">
        <option value="archived" disabled>Unavailable</option>
    </optgroup>
</x-ui.select>
<x-ui.field-error for="workspace_type">{{ $errors->first('workspace_type') }}</x-ui.field-error>
```

The native `<select>` is the only named/value-bearing control, so required validation, selected values, disabled options, `FormData`, GET/POST submission and form reset continue to use browser form semantics. Without JavaScript the native select stays visible and functional. After enhancement it is visually clipped and hidden from accessibility APIs; one custom trigger exposes `role="combobox"`, an associated listbox, selected value and validation state, avoiding duplicate accessible controls or submitted values. Selection updates the native value and dispatches `input` and `change` events.

The custom list supports arrow keys, Home/End, Enter/Space, Escape and typeahead; disabled options are skipped. While open, focus stays on the trigger and `aria-activedescendant` tracks the previewed option. Enter/Space or choosing an option commits it. Tab, Escape, or an outside pointer interaction dismisses the popup without committing the highlighted option; Tab still moves normal focus. The popup is fixed to the trigger, chooses the side with more viewport room, and is capped at 320px with internal scrolling. It uses the same semantic surface, border, elevation, focus, density, accent and reduced-motion tokens as other controls. Search, multi-select, async options and remote data are out of scope.

## Basic file and password inputs

- `<x-ui.input type="file">` stays native, including keyboard and no-JS use. It forwards `accept` and `multiple`; these are picker hints, not upload validation or storage. Do not populate a file field from prior input.
- `<x-ui.input type="password" reveal>` starts masked and does not render a value. A localized eye toggle is enhanced only when JavaScript is available; it uses a separate slot that cannot overlay the native field, leaving room for password-manager affordances. The eye follows the password field in the Tab order, shows a focus ring, and supports native Enter and Space activation. F2 remains available from the field without moving focus, with a screen-reader shortcut hint. The toggle uses icon color only on hover/press and preserves the field's value and autocomplete. Use a visible field label and pass the appropriate `current-password` or `new-password` token. Never repopulate a password from old input.
- The shared button uses its rounded inset press cue for touch and pen as well as pointer/keyboard. It disables the browser's rectangular highlight only after enhancement has initialized; native activation and scrolling stay unchanged. Touch cancel/release clears the cue.

## JavaScript entry and preview isolation

`resources/js/app.js` is the only application JavaScript entry in `vite.config.js`. It checks for DOM markers and dynamically imports the select UI component from `resources/js/components/select.js` only on pages with `[data-ui-select]`; page-specific behavior such as `resources/js/pages/design-system/index.js` loads only on the local preview with `[data-design-showcase]`. The rounded touch feedback and password toggle are also conditionally loaded from reusable components. Components hold reusable UI behavior; a page owns its route-specific behavior under `resources/js/pages/<page>/`. The page entry stays a generated dynamic chunk, not another Vite entry or an eager dependency. No Alpine, React, Vue, UI framework or global application state is introduced.

The local preview's small inline head resolver runs before the stylesheet to apply allowlisted, device-local appearance, density and accent values for first paint. It catches unavailable storage. The dynamically loaded preview module synchronizes its native settings selects and persists changes; it does not duplicate initial preference resolution. CSP and other security headers are unchanged.

The `/__dev/design-system` route is registered only for local/testing environments and checks the runtime environment as well. A stale locally cached route therefore returns 404 in staging and production. The preview is `noindex`; its GET example accepts only `category=one|two` and contains no saved fixture data. Do not expose it in product navigation or production.

Use `@vite(['resources/css/app.css', 'resources/js/app.js'])` in an application layout. Load page-specific showcase assets only from the showcase. See [frontend ownership](FRONTEND-STRUCTURE.md) for layout and module entries.

## Verification evidence

The component suite passed 8 tests and 68 assertions, including zero SQL queries during preview rendering, validation associations, routing guards and native disabled markup. The contract checker passed with 20/20 primitives, four fixtures, zero checked overrides or recorded exceptions, and two reported dynamic enum bindings. Vite build, Pint, Larastan with a 512 MiB process limit, Composer audit and npm audit passed locally. See the PR for full regression and CI results. An isolated route cache built in local mode served the preview with HTTP 200 in local mode and returned HTTP 404 in staging and production. Uncached staging and production also returned HTTP 404.

### Performance against M01-04

The comparison uses the accepted [D20 measurement protocol](VERIFICATION.md#d20-performance-budgets--approved-2026-12-03) and Node zlib gzip level 6. Reproduce with the asset command in [VERIFICATION.md](VERIFICATION.md#reproduce-the-measured-baseline).

| Asset | Raw bytes | Gzip bytes |
|---|---:|---:|
| Application CSS | 45,127 | 9,462 |
| Application JS | 2,110 | 1,033 |
| Select dynamic module | 7,184 | 2,566 |
| Preview dynamic module | 564 | 355 |
| Total preview assets | 54,985 | 13,416 |

Before syncing with main, Chromium Resource Timing recorded zero Vite requests on `/` and four on the preview. The entry has no static JS imports. In the preview, the two dynamic imports are requested after the entry loads. The measured page requires 3,954 compressed JS bytes and 9,462 compressed CSS bytes, within the D20 initial budgets of 50,000 JS bytes, 35,000 CSS bytes and 200,000 total bytes. The loopback server did not apply gzip transfer encoding. The table measures the synchronized build after the listbox scroll fix. This check covers assets and query count. It makes no production PHP-FPM or field Web Vitals claim.

### Browser evidence

The grid below is historical (before the external font delivery and later keyboard/mobile verification). See the [baseline handoff](DESIGN-SYSTEM-BASELINE-HANDOFF.md), [later Firefox and 400% Chromium zoom](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47252568209), and [later successful WebKit](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47254872886). Those runs predate the external font and latest press feedback and do not certify either change.

| Browser | Observed coverage |
|---|---|
| Chromium 158 (Chrome desktop 158.0.8127.91) | Actual route asset requests, rendered font metrics, computed contrast, accessibility tree and select keyboard, selection, reset and label interaction. On the synchronized build the browser passed 32 viewport/language/density combinations, native submit with and without JavaScript, touch emulation, upward popup placement, persisted preferences visible at first paint and reduced motion. No page errors were recorded in the final Chromium state capture. |
| Safari 27.2 (22625.2.8.11.9) | Native Safari rendered the styled select and its selected option. Pointer and ArrowUp/Return selection, outside dismissal and reset were observed. |
| Playwright WebKit 27.2 build 2388 | Passed 32 viewport/language/density combinations, keyboard select, popup bounds and actual form submission with and without JavaScript. |
| Playwright Firefox 159.0 | Launch failed with a missing profile folder before loading the page. |

Both automated browser runs covered 320, 375, 390, 430, 768, 1024, 1440 and 2560 CSS px in EN/ID, using both density settings. Each run checked page width, 24px checkbox width and a 44px minimum submit target at mobile widths. Full browser zoom and physical touch were not covered in those runs.

Chromium measured 1,230 computed color pairs across 30 runs covering explicit light/dark and system appearance, each system color preference and all five accent presets. The minimum sampled enabled non-text pair was **4.39:1** for the interactive boundary against the light muted surface, including the unchecked switch track. Active option focus measured at least **5.74:1**. Sampled normal text, including composited placeholder text, measured at least **4.87:1**. Disabled controls were excluded from the non-text result. The Chromium accessibility tree exposed one combobox per enhanced field.

The [visual review record](DESIGN-SYSTEM-VISUAL-REVIEW.md) lists screenshots, capture settings and outstanding verification. The candidate still requires independent visual review and explicit owner approval.

### Reproduce the long-list select regression

With a local preview listening on port 8175, make Playwright and its Chromium and WebKit binaries available separately from the app, then run `node tests/browser/design-system/select-overflow.cjs`. Set `NODE_PATH` to the separate installation's `node_modules` directory if needed. `SELECT_CHROMIUM_PATH` optionally points at installed Chrome. Set `SELECT_SCREENSHOT_DIR` to save the open-state comparisons. Routine CI does not run this browser check.

The fixture uses the real Blade markup and supplies 40 option labels before enhancement. It opens on a late preselected option, tests inside an overflow-hidden parent, skips the disabled final option on End, commits with Enter, and confirms closing one instance by opening another. The active row must start within the scroll viewport and the popup must stay within its 320 CSS px height cap.

### Disabled-state contract refinement

The select enhancement observes the native select and its existing ancestor fieldsets for disabled-attribute changes. Disabling closes the popup and prevents committing a choice, including before the observer delivers its notification. Re-enabling restores the trigger. The option list and ancestor structure remain static for the SSR page lifetime; dynamic options and DOM reparenting are not supported by this primitive. The long-list browser regression also exercises both disabled transitions and verifies unchanged native value, no input/change events and omitted FormData. Browser execution on the revised commit must be recorded separately; earlier screenshots and measurements do not verify this change.



## shadcn reference mapping

The goal is a recognizable visual and component language without a shadcn/React dependency. The swatch names come from [shadcn/ui Colors](https://ui.shadcn.com/colors); the exact OKLCH inputs are pinned to [Tailwind CSS v4.3.5](https://github.com/tailwindlabs/tailwindcss/blob/v4.3.5/packages/tailwindcss/theme.css), the version in the lockfile at this change. The copy is scoped to swatches in use. Treat a future swatch refresh as a visual change, not an incidental dependency upgrade. Edit preset role mappings for customization, never rewrite a named swatch to make a page match.

| Semantic role | Neutral Light | Neutral Dark | Warm White Light | Warm White Dark |
|---|---|---|---|---|
| Canvas, panel, popover | slate-100, slate-50, white | slate-950, slate-900, slate-800 | neutral-100/amber-50 (70/30), white/amber-50 (70/30), white | neutral-950/stone-950 (80/20), neutral-900/stone-900 (80/20), neutral-800/stone-800 (75/25) |
| Foreground, muted foreground | slate-900, slate-600 | slate-50, slate-300 | neutral-900, neutral-600 | neutral-50, neutral-300 |
| Decorative border, enabled control boundary | slate-300, slate-500 | slate-700, slate-400 | stone-200, neutral-500 | neutral-700, neutral-400 |

[Theming](https://ui.shadcn.com/docs/theming) uses semantic pairs. In Blade, `surface/surface-foreground` maps to card, `elevated` maps to popover and inherits the current foreground, `danger` maps to destructive, and `ring` maps to keyboard focus. `border` is decorative and `input` aliases the stronger `control-boundary`. The default primary is Zinc; Blue/Violet/Green/Amber affect primary and ring only. Red/Green/Amber/Blue severity roles stay independent. White is shared by the two light popovers on purpose. Warm White uses OKLab mixtures of pinned swatches; the small Amber-50 tint lifts light mode without beige/brown panels. Dark has only 20–25% Stone in its three surfaces and neutral controls/text. The displayed name is Warm White / Putih hangat; the existing `sand` key still opens this preset. A keyboard outline and selected indicator are separate signals.

| Gap found in the previous candidate | Change or reason to retain | Reference |
|---|---|---|
| Hand-tuned hex colors had no reproducible source mapping. | Adopt named ramps, map surfaces and status roles separately, and test contrast on the computed render. Do not copy subtle divider colors to enabled control borders. | [Colors](https://ui.shadcn.com/colors), [Theming](https://ui.shadcn.com/docs/theming) |
| Page frame used repeated utilities; form grouping mixed literal and semantic gaps. | Use the shared workspace width, reading measure and responsive gutter; use field/group/section/action roles. Keep a single task surface and a clear footer, with a separate disclosure for preview preferences. | [Field](https://ui.shadcn.com/docs/components/base/field), [Card](https://ui.shadcn.com/docs/components/base/card) |
| Disclosure text bypassed typography roles, and the source did not say what to inherit. | Use the label font size, weight, leading and tracking for disclosure; retain the existing display/body/label/help hierarchy and Plus Jakarta Sans instead of copying example headings or swapping fonts. | [Typeset](https://ui.shadcn.com/docs/typeset) |
| Visual similarity alone could be mistaken for API or behavior parity. | Use button variants/sizes and field/label/description/error anatomy as references. Blade keeps native form ownership, reset, validation, no-JS select, visible focus and mobile control sizes. Match functions intentionally, not prop spellings. Searchable comboboxes/tables are #7; sidebar/shell and production Appearance are #8; auth/public are #9; preference persistence is #12. | [Button](https://ui.shadcn.com/docs/components/base/button), [Select](https://ui.shadcn.com/docs/components/base/select) |

For a new component, record its upstream pattern, Blade part or behavior used, intentional deviations, applicable states and a browser/accessibility test. Do not add React, shadcn-generated JS, component-specific font requests, or one-off raw swatches to Blade. For current typography measurements and page layout contracts see [DESIGN.md](../DESIGN.md#foundations).

## Recoloring surfaces

Change the `--palette-light-*` and `--palette-dark-*` role mappings together in [resources/css/app.css](../resources/css/app.css). Keep the named `--ref-*` reference swatches unchanged. For example, edit `--palette-light-background`, `--palette-light-surface` and `--palette-light-elevated` to set the canvas/panel/overlay hierarchy, then edit their `--palette-dark-*` counterparts and check text, border and interactive-boundary pairs against those surfaces. The `data-palette="sand"` block shows a complete alternate input pair. The root's Light/Dark/System selection resolves the mode, while `data-palette` resolves the surface preset; the existing accent selector and status tokens still own primary/focus and severity respectively. Do not override consumer Blade classes or duplicate the semantic token source.

In the local-only preview, expand **Preview preferences**, choose **Surface palette**, switch between Light, Dark and System, and open the workspace listbox. Confirm the canvas, panel and overlay remain distinct. Change Accent separately and reload to confirm the preview remembers valid values. Unregistered palette keys fall back to Neutral. This demonstrates token behavior only; production UI and account persistence are tracked by #8 and #12.

Implementation references: [Modern Web Guidance dark mode](https://github.com/GoogleChrome/modern-web-guidance/blob/9eb7c2884b645e85d6da1731fcaa96f5146f01a6/skills/modern-web-guidance/guides/visual-design/dark-mode.md). The repository preserves explicit mode resolution and does not add a runtime package for these palettes.

### Optional searchable Select

Use `<x-ui.select searchable>` for a bounded, already-rendered single-selection list. It exposes an editable combobox and filters option labels locally (case- and accent-insensitive). Query text is never submitted. Arrow keys highlight; Enter or pointer activation commits a matching enabled option; Escape and Tab close and restore the committed label. An optional empty option can clear the committed value. Without JavaScript, the original native Select is shown and submits normally. Use the standard Select for short lists and do not use this for remote fetches, multi-select, or free-text entry. The interaction follows [WAI-ARIA APG editable combobox guidance](https://www.w3.org/WAI/ARIA/apg/patterns/combobox/examples/combobox-autocomplete-list/) and the design direction follows [shadcn/ui Combobox](https://ui.shadcn.com/docs/components/base/combobox); no package is added.


### Date and local date/time inputs

Use `x-ui.date-picker` for a single field or a labeled `variant="range"` with two native names. `mode="datetime-local"` preserves local wall time without a timezone. The [shadcn/ui Date Picker](https://ui.shadcn.com/docs/components/base/date-picker) informs the whole-field trigger and localized month grid. The decorative calendar icon never creates a separate action. A native dialog anchors near the field when space allows and centers within narrow viewports. DateTime adds a local time control. Apply commits the draft; Escape or Cancel preserves the value and restores focus. The [APG date-picker dialog](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/examples/datepicker-dialog/) informs roving day focus and date navigation. Without JavaScript the original named native inputs remain visible and valid. Resolve timezone and validate range order in the consuming form.


### Buttons with icons

Use `x-ui.button` with `leading-icon` or `trailing-icon` when an icon supports an action with visible text; no wrapper or CSS override is needed. Both icons are decorative and scale with the button text. When loading, the spinner replaces the leading icon. Use `x-ui.button icon="plus" label="Add item"` for compact icon-only actions, and choose `size="sm"` or `size="lg"` when the default `md` does not fit. Pass `href` for navigation so the same appearance retains native link semantics.

Page entry views live under `resources/views/pages/<page>/`; non-shared Blade pieces live under that page’s `components/` directory. Shared UI and composites stay in `resources/views/components/`. The catalog resolves through `pages.design-system.index` at the existing local-only URL. The shared `partials.head.appearance` include reads first-paint preferences before styles load to avoid a theme flash.

### Keyboard shortcuts

Use `<x-ui.kbd :keys="['mod', 'K']" />` for passive keyboard hints. It defaults to Ctrl and Enter without JavaScript, and adapts the modifier and Return legend on Apple platforms. The shortcut itself is owned by the calling feature; use the native button/link for activation. Mark keycaps decorative only when another accessible name or shortcut supplies their meaning.

### App shell showcase (M02-03)

The shell and catalog use the same Google Fonts head partial for Plus Jakarta Sans, with a system fallback. The directory opts into the shared table toolbar's mobile filter disclosure and compact pagination. Desktop keeps Search, Status, Access, Updated and Apply in one group. Updated discloses the date range, sorting, and managed-record view in the same GET form. The preview's New workspace form validates a sample submission and exercises the existing flash feedback without saving records. Search stays visible, including its applied value, and submits the existing GET form with Enter. The Filter button opens the same fields and Apply/Clear controls used on desktop. Its active marker reflects the server-applied query, and Escape returns focus to the button. Without scripting, all fields and actions remain available. On phones, the row menu includes the existing GET detail action so Status, Actions, and the workspace name fit together.

- **Main entry:** `/dashboard` is the authenticated workspace for normal use. It renders the same page and layout components as the preview, but does not expose specimen links or sample values. Until workspace data exists, it uses an honest empty state and a real `/dashboard/help` page. The public root, existing `/admin` gate and account authentication flow are unchanged.
- **Local entry:** `/__dev/workspace` is the dashboard specimen; its directory reuses the existing GET/POST listing workflow and composite table at `/__dev/workspace/listings`. The existing `/__dev/design-system` is still the component workbench. The local handlers fail closed even with stale route caches outside local/unit testing. Production `/admin` authorization and the future account features are unchanged.
- **Composition:** Blade `x-layouts::admin` takes the page title, brand, home/help URLs, grouped navigation data, a separately server-filtered command array, and optional account display. The page supplies main content. `utilities` appends topbar actions; `contextSwitcher` optionally fills the sidebar footer and mobile drawer. Pass a localized `label`, active context `current`, optional `icon`, and authorized `options` (each with `label`, `url`, and optional `current` flag). It and its sidebar separator are absent with fewer than two options; the developer preview offers two clearly marked dummy contexts that do not change permissions, sessions, or records. Keep tenant/team/role policy and mutations outside the shell. A link shown in navigation does not confer permission or decide command eligibility. `x-pages::workspace.components.admin-shell` adapts the authenticated workspace or deliberate local fixture mode, not app authorization.
- **Visual baseline:** [approved inset shell and footer](https://github.com/zckyachmd/laravel-web-starter-kit/blob/fe34e29cee4dc32e4569add42c05623da6bd8f92/docs/design-system/references/issue-8/README.md). Sidebar is directly on the canvas; only the work area is a rounded inset panel. Top and bottom rules align on wide screens. The footer reads copyright from app name/date, Help is a real link, and the displayed version comes from `APP_VERSION` (defaults to `dev`; deployment sets its release version).
- **Interactions:** Desktop navigation interpolates between the full sidebar and labelled icon rail in 220 ms, or switches instantly with reduced motion. Mobile reveals the drawer in place without moving the page horizontally. It keeps a viewport-sized native drawer with a separately scrollable navigation list and an anchored, viewport-bounded switcher. In-flow links remain the no-script fallback. The neutral Command Palette groups server-supplied links and the device appearance action, hides empty groups, and keeps its search header and footer outside the scrollable results. It supports Ctrl/⌘+K, arrows, Enter, Escape and backdrop dismissal, and restores focus on close. Preview workspace results use the existing filtered directory; unavailable settings do not appear as commands. The direct appearance button switches light/dark using the existing device-local storage key, with a click-origin circular reveal when View Transitions and motion preferences allow. System remains the initial appearance, and the separate catalog still offers System/reset. The Language disclosure dismisses on outside click or focus and restores focus to its trigger on Escape. Chart data is a text table disclosure, and the decorative SVG differentiates series by line style.
- **Brand mark:** the desktop sidebar, mobile topbar, and drawer use the same square mark. Place a transparent PNG in `public/images` and set `APP_BRAND_LOGO=images/brand.png`. Without a loaded PNG, the mark uses `APP_BRAND_ICON` (a registered UI icon, `layers` by default). The accessible name remains the app name.
- **Topbar account and notifications:** the preview has local Account/Security panels, a scrollable notification specimen with optional metadata, read state, and real preview detail links, with bulk mark-as-read state stored only in the current browser, and a confirmation that explicitly does not end a session. An app can supply its real authorized account links, notification destinations, and a CSRF-protected POST logout URL. Without those integrations, the production shell only shows real available actions and the empty notification state.
- **Verification:** run `php artisan test --filter=WorkspaceShellTest` and the existing design-system checks. `tests/browser/workspace/design-system-shell.cjs` runs under the checked-in Chromium preview workflow on 1440px, 390px, and 320px, captures matched Light/Dark specimens, and checks dialog, focus, width, listing and fallback behaviors. Review captured PNGs against the approved reference; these are provisional candidate captures, not a pixel-diff acceptance baseline. Independent visual review, Firefox/WebKit and physical touch/AT remain separate gates.
- **Guidance:** consulted project Interaction Design, Impeccable, Tailwind CSS, Emil Design Engineering, Review Animations and UI/UX Pro Max guidance for hierarchy, touch target sizing, bounded motion, no fake controls, and localized layout. The Modern Web Guidance CLI registry is blocked in this environment; fallback references are [native dialog](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/dialog) and [reduced motion](https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-motion). Keep inline icon/buttons aligned and respect the reduced-motion preference without translating the drawer.
