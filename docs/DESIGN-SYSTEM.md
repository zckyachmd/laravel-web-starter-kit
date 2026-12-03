# Design system foundations — M02-01

The source of truth for component tokens is [`resources/css/app.css`](../resources/css/app.css). Tailwind utilities map to the same CSS custom properties. This slice provides primitives only; tables, dialogs, drawers, menus, page shells and the final dashboard showcase remain in later M02 issues.

## Tokens

The token groups cover page and surface colors, foregrounds, primary/secondary/accent colors, borders, inputs, focus rings, semantic status colors, sidebar/topbar surfaces, chart series, typography, 4px-based spacing, control/panel radii, overlay shadow, and instant-to-slow motion/easing.

The default palette is neutral zinc. Light and dark values use the approved starting direction in [`DESIGN.md`](../DESIGN.md); `system` follows `prefers-color-scheme`. The accent selector in the local preview offers neutral, blue, violet, green and amber presets. Each preset uses separate light/dark foreground pairs; semantic status colors never change with the accent. These presets are for visual verification, not a general theme builder or the future runtime branding settings UI.

Set `data-theme="light|dark|system"`, `data-density="comfortable|compact"`, and `data-accent="zinc|blue|violet|green|amber"` on the document root. Density reduces desktop control height from 40px to 36px; narrow screens retain at least 44px controls for touch. Accent and focus colors use shared tokens. Nonessential transitions and spinner/skeleton movement are disabled under `prefers-reduced-motion: reduce`.

Contrast was calculated from the CSS sRGB foreground/background pairs. All tested normal-text pairs meet WCAG AA's 4.5:1 threshold: the primary accent presets range from 6.70:1 to 19.06:1 across light/dark themes; muted text ranges from 7.03:1 to 11.99:1 on its light/dark surfaces; solid status foregrounds range from 5.02:1 to 8.97:1; status alert text on subtle backgrounds ranges from 8.70:1 to 12.30:1. Hover colors move away from their paired foreground to preserve contrast.

The local showcase keeps its three preview choices in namespaced `localStorage` keys. They are visual device preferences only; no credentials or account preferences are stored. Future account appearance preferences belong to M03, and runtime brand configuration belongs to M05.

## Blade primitives

All components are anonymous Blade components under `resources/views/components/ui`. They forward the attribute bag, merge component classes, render slots, and use semantic HTML. Controls remain native and work without Alpine; only the showcase settings panel uses Alpine.

| Component | Contract |
|---|---|
| `x-ui.heading` | Native `h1`–`h6`; `level` 1–6; extra attributes and slot forwarded. |
| `x-ui.text` | Paragraph; `size` `xs`, `sm`, `base`, `lg`; `tone` `default`, `muted`, `strong`. |
| `x-ui.icon` | Small allowlisted inline SVG set; decorative by default or named with `label`; `size` `sm`, `md`, `lg`. |
| `x-ui.label` | Native `label`; accepts `for` and `required`. |
| `x-ui.button` | Native `button`; `variant` `primary`, `secondary`, `outline`, `ghost`, `destructive`, `link`; `size` `sm`, `md`, `lg`, `icon`; accepts `type`, `disabled`, and `loading`. |
| `x-ui.icon-button` | Button wrapper requiring a visible or screen-reader accessible `label`; supports button variants and sizes. |
| `x-ui.button-group` | Slot wrapper with `role="group"`; optional accessible `label`. |
| `x-ui.input` | Native input; forwards `type`, `name`, autocomplete, value, disabled and validation attributes; `size` `sm`, `md`, `lg`; optional `error` connects the field error by ID. |
| `x-ui.textarea` | Native textarea with the same size and validation behavior as input. |
| `x-ui.select` | Native select with options in its slot and the same size and validation behavior. Searchable select is a later composite. |
| `x-ui.checkbox`, `x-ui.radio` | Native checkable inputs; pair each with a `label` and stable `id`/`name`. |
| `x-ui.switch` | Native checkbox with `role="switch"`; pair with a visible label. Keyboard toggling and checked state are browser native. |
| `x-ui.badge` | Inline status/metadata; variants `default`, `outline`, `success`, `warning`, `danger`, `info`. |
| `x-ui.avatar` | Image with descriptive alt text or a fallback with a required accessible `name`; size `sm`, `md`, `lg`. |
| `x-ui.separator` | Native horizontal rule or vertical `role="separator"`; `orientation` `horizontal` or `vertical`. |
| `x-ui.field-error` | Field error paragraph with ID `<for>-error`; connect with `aria-describedby`. |
| `x-ui.alert` | Inline message; variants `info`, `success`, `warning`, `danger`; status messages are polite, danger is alertive by default. |
| `x-ui.spinner` | Accessible status by default; pass `decorative` when a nearby label describes the pending state. |
| `x-ui.skeleton` | Presentational placeholder with `aria-hidden`; use only while real content is pending. |

Labels, disabled states, error descriptions and keyboard behavior are shown in the local preview. Buttons do not submit forms unless `type="submit"` is explicit. No component reads application data or performs a database query.

## Local preview and verification

Run the app in the local environment and open `/__dev/design-system`. The route is registered only for local/testing environments and also checks the runtime environment so a route cache created locally does not expose it in production. The page is marked `noindex` and contains no persisted fixture data.

The preview checks theme, density, accent, primitive states, long English and Indonesian labels, and responsive wrapping. Use keyboard navigation and reduced-motion emulation as part of browser verification. Performance comparison against the accepted budgets remains blocked until M01-04 completes; capture compressed asset sizes from the M02-01 build, then repeat after synchronizing with the accepted baseline.

Captured Chromium screenshots: [light](screenshots/design-system-light.png), [dark](screenshots/design-system-dark.png), and [320px mobile](screenshots/design-system-mobile.png). The verified build snapshot is CSS 31.98 kB minified / 7.36 kB gzip, app JavaScript 0.00 kB / 0.02 kB gzip, and local-showcase JavaScript 55.20 kB / 19.45 kB gzip. The Alpine entry is loaded only by the preview route. These values are implementation evidence, not the pending M01-04 comparison.

Install dependencies from the committed lockfile with `npm ci`. Alpine 3.17.6 is a development dependency because it is explicitly used only for the showcase controls; it is a separate Vite entry and is not loaded by ordinary application pages.
