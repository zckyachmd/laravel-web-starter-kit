# Design specification — Neutral Workspace

**Status:** the neutral direction is approved. The numeric token palette, component styling and candidate screenshots are provisional until VD-001–VD-009 receive independent visual review and explicit owner approval. See [the visual review record](docs/DESIGN-SYSTEM-VISUAL-REVIEW.md) and [implementation evidence](docs/DESIGN-SYSTEM.md). This is a Blade design contract, not a React dependency or a screenshot-only target.

## Direction and references
Use shadcn/ui neutral styling as the primary visual language, Linear for hierarchy, density and refined interactions, Radix Themes for component anatomy and states, GitHub Primer for administrative forms, WAI-ARIA APG for interactive behavior and WCAG 2.2 AA as accessibility target. Reference links: https://ui.shadcn.com/docs/theming ; https://linear.app/ ; https://www.radix-ui.com/themes/docs/theme/overview ; https://primer.style/ ; https://www.w3.org/WAI/ARIA/apg/patterns/ ; https://www.w3.org/TR/WCAG22/ . These are design references, not runtime dependencies. Avoid glassmorphism, excessive gradients, inflated whitespace/headings, nested cards, excessive rounding, decorative motion. Compact does not mean inaccessible. Information hierarchy and workflow completion are primary.

## Foundations

The runtime token source is [`resources/css/app.css`](resources/css/app.css); this candidate is not a second approved color specification. It uses a quiet neutral canvas, white/light and charcoal/dark surfaces, readable foregrounds, a separate decorative border and stronger interactive-control boundary, restrained semantic status colors, and one selected accent for primary actions and focus. The available accent fixtures are zinc, blue, violet, green and amber. Status meaning never depends on the selected accent.

| Role | Candidate choice |
|---|---|
| Typeface | Native sans stack: `ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`. No remote or self-hosted font; platform fallback is the performance and language-coverage choice. |
| Typography | Body 14px / 1.55; support 13px / 1.5; caption 12px / 1.45. Display 30–36px / 1.12, title 24px / 1.22, section 18px / 1.35, subsection 16px / 1.4, label 14px / 1.4. Headings use moderate semibold weights and tight tracking; HTML level remains separate from visual role. |
| Spacing | 4px base unit; specimen composition uses 8, 12, 16, 20, 28 and 36px relationships. Prefer one clear page canvas, a single primary form surface and dividers for internal groups; avoid stacked cards and inflated empty space. |
| Surface | Background and foreground are semantic. Light uses a cool near-white canvas and white surface; dark uses a deep blue-neutral canvas with charcoal surfaces. Elevated surfaces are reserved for overlays such as the select listbox. Borders used only for decoration use `--border`; enabled interactive boundaries use `--control-boundary`. |
| Controls | 8px radius; 40px comfortable and 36px compact control height on wider layouts, at least 44px on narrow layouts. Checkbox/radio visuals are 24px; switches are 40×24px on desktop and 44×28px on narrow layouts. Labels, helper/error text, value/placeholder, chevron/check and focus boundary have consistent alignment. |
| Density and accent | Comfortable and compact adjust control height/spacing only where readability and target size remain intact. Light, dark and system appearance; accent fixtures recolor primary/focus only. |
| Motion | Shared 100/160/220/280ms fast/normal/moderate/slow durations; use transform/opacity for transient select motion. Do not animate layout. Reduced motion removes nonessential transitions and loading movement. |

Contrast claims and actual computed values belong in the verification record. The candidate has not been accepted as a canonical baseline. Adoption from the references: restrained neutral surfaces, clear hierarchy, compact form anatomy, semantic variants, predictable focus and state cues. Avoid: glass, gradients, nested cards, oversized headings, gratuitous rounding, decorative motion and product screens built only to display components. These references inform decisions; they are not runtime dependencies.

## Components and implementation
Every reusable component: semantic anatomy, props/slots, variants/sizes, applicable default/hover/pressed/focus-visible/selected/disabled/error/loading states, token dependencies, keyboard/focus behavior, touch and responsive behavior, locale/RTL not required beyond EN/ID, motion and accessible names, examples and tests. Native HTML first. Use Blade components and attribute merging; no client router or custom JS framework. `resources/js/app.js` is the canonical application entry. Keep behavior in focused modules and dynamically import each only when its DOM marker is present; showcase preferences load only on the local preview. Preserve native form behavior when JavaScript is unavailable, first-paint appearance, and the existing CSP. Utility classes for layout are fine; no duplicate primitive styling. Don't wrap every HTML element unnecessarily.

| Category | Required catalog |
|---|---|
| Foundation | Tokens, typography, icons, labels, separator, focus styles |
| Controls | Button/icon button/group; input/password/search, native-enhanced single select (M02-01), searchable select (later composite), textarea, checkbox, radio, switch, date picker, file input, avatar uploader, input groups |
| Data | Table, card, avatar/fallback, badge, description list, statistic, filters/sort/search/pagination |
| Feedback | Alert, banner, flash/toast, field and summary errors, empty/no-results/error states, spinner, skeleton, submitting state |
| Overlay | Modal, confirmation, drawer, dropdown, popover, tooltip |
| Navigation | Breadcrumbs, tabs, sidebar groups/items, command palette, account menu, theme/language controls |
| Visualization | Line/area/bar/doughnut, sparkline, progress, accessible legends/data alternatives |
| Utility | Accordion/collapsible, clipboard feedback |
| Layout | App shell, topbar, sidebar, footer, container, page header, public/auth/error layouts |

Dashboard is a living showcase using the exact production components and static fixture data labeled demo. Sections for foundations, components, forms, data, charts, states, motion and page patterns; avoid loading every heavy asset on ordinary pages. Showcase replaceable/configurable. Include soft-delete patterns without implementing universal trash. Full component coverage demonstrated, including errors and mail via safe previews. No mandatory Storybook.

M02-01's isolated local specimen is only an acceptance aid and does not implement the M02-03 dashboard showcase. Component contracts live in [`docs/design-system/components.json`](docs/design-system/components.json); stable rule IDs, decision mapping and extension exceptions live beside it. Automated conformance cannot accept the visual baseline.

## Information architecture
Sidebar: Workspace > Dashboard; Administration > Users, Roles, Navigation, Settings; Others > Activity Logs, Backups, Guides. Default item/group ordering stable, catalog controls show/hide only; all eligible items remain searchable in command palette. Empty groups removed; no gaps/placeholder; restored items keep order. Topbar: app identity, sidebar toggle, global command search, contextual help, language, appearance, avatar/account menu. Account menu: profile, security, preferences, logout. Page header: title, description, primary action. Toolbar: search/filter/sort/export; row actions contextual; no visible share-URL widget. System info via Guides/contextual protected view. Footer present (copyright/support/guide/optional version), sticky footer layout not fixed overlay. Public/auth have dedicated branded headers/footers. Never render unauthorized navigation or palette entries.

## Interaction and page patterns
- Use full pages for create/edit and permission editors, dialogs for brief confirmations, drawer for supporting details, dropdown for contextual actions, tabs for related sections, bounded step flow for 2FA/import/recovery prep. Dialog traps/restores focus, Escape dismisses when safe; menu keyboard navigation; icon-only buttons labeled. Use native dialog or accessible Alpine behavior as appropriate.
- Clear state feedback: field-level errors plus summary, retain safe inputs, specific verbs and explanation of impact, cancellation and unsaved-change behavior, read-only/disabled feature explanation, no silent mutation. Pending state follows actual HTTP navigation/submit; prevent duplicate submissions while backend maintains correctness. Preserve safe list context via URL and PRG. Avoid automatic replay on expired form/error.
- Subtle hover/press/focus, switches and checks, sidebar/drawer, dropdown/popover, dialog, accordion, tabs, toast entrance/dismiss, clipboard feedback, selected files, charts. Native cross-document View Transitions optional progressive enhancement with reduced-motion fallback. No AJAX CRUD or fake progress; status pages/refresh for asynchronous jobs. No polling required.

## Responsive and accessibility
Mandatory per component and critical workflow. Test 320, 375, 390, 430, 768, 1024, 1280, 1440, 1920, 2560 CSS px representative widths; landscape, zoom/reflow, keyboard/touch, long EN/ID labels and dynamic viewport. Desktop expanded/collapsed sidebar, tablet adaptive, mobile off-canvas drawer. Topbar priority + overflow, command palette adaptive dialog, forms single column on narrow screens, charts stacked, filters expandable, dialogs adaptive, footer wraps. Tables priority columns or bounded horizontal scroll (no page overflow; accessible row actions); do not force all tables into cards. Target WCAG 2.2 AA: contrast, focus visible/not obscured, target size, meaningful labels, semantic landmarks, live region for relevant feedback, keyboard operation, reduced motion. Test Chromium/Firefox/WebKit; real devices for mobile/passkey behavior as needed. No hover-only essential actions.

## All surfaces
Admin, public, auth, error (401/403/404/419/429/500/503), maintenance, email, print, metadata share branding and semantics. Error/maintenance standalone, minimal fallback CSS/static assets, no DB/cache/auth/storage dependency, proper status, localized safe recovery and request reference where available; no POST replay. Email separate compatible inline CSS and plain text using native Laravel mail components, header/footer/button/panel/alert/table/text/subcopy; responsive, recipient locale, no reliance on JS/CSS variables/external images, dark-client legibility; verify rendered mail. Public and protected layouts reuse the same primitive components, semantic tokens, accessibility and responsive contracts. V1 provides the reusable public layout without a mandatory marketing site; root redirect remains the default and can be replaced in derivative projects. Static branding fallback for failures.

## Design acceptance
Actual implementation matches shared token values and component contracts across screens; no duplicated primitives. Verify light/dark/recolor, density, all states, keyboard/focus, contrast, translations, mobile widths and motion/reduced-motion, page workflow success/failure/cancellation. Browser screenshots and test results attached to PR; visual review independent of backend correctness. Performance budgets from docs/VERIFICATION.md apply. Changes to core tokens require visual regression review across all surfaces.
