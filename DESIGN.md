# Design specification — Neutral Workspace

**Status:** approved direction, proposed numeric tokens; implementation and visual validation pending. This is a design contract, not a React dependency or a screenshot-only target.

## Direction and references
Use shadcn/ui neutral styling as the primary visual language, Linear for hierarchy, density and refined interactions, Radix Themes for component anatomy and states, GitHub Primer for administrative forms, WAI-ARIA APG for interactive behavior and WCAG 2.2 AA as accessibility target. Reference links: https://ui.shadcn.com/docs/theming ; https://linear.app/ ; https://www.radix-ui.com/themes/docs/theme/overview ; https://primer.style/ ; https://www.w3.org/WAI/ARIA/apg/patterns/ ; https://www.w3.org/TR/WCAG22/ . These are design references, not runtime dependencies. Avoid glassmorphism, excessive gradients, inflated whitespace/headings, nested cards, excessive rounding, decorative motion. Compact does not mean inaccessible. Information hierarchy and workflow completion are primary.

## Foundations
- Neutral zinc-like palette, restrained accent; illustrative light background #fafafa, surface #ffffff, foreground #18181b; dark #09090b, surface #18181b, foreground #fafafa. Final contrast-verified values established in M02. Configurable brand accent with suitable foreground and derived hover/focus tokens; status colors remain semantic, charts share palette. No hardcoded semantic colors in feature views. No generic UI theme builder.
- CSS custom properties mapped into Tailwind: background/foreground, surface/elevated/muted, primary/secondary/accent and foreground counterparts, border/input/ring, danger/success/warning/info and foreground counterparts, sidebar/topbar, chart series. Use native Tailwind scales where appropriate, no token for every arbitrary value.
- Typography Inter (self-hosted optimized font) or system, base 14px proposed, line height 1.5, readable hierarchy. 4px spacing scale, radius 6–10px, subtle borders, overlay-focused elevation, consistent stroke icons. Sidebar 224–248px expanded/56–64px collapsed, topbar 52–56px, controls 36–40px desktop starting points, touch-friendly sizing on mobile. These are starting values, not fixed accessibility guarantees.
- Light/dark/system preference persisted account-level, guest/device cache for first paint. Comfortable/compact device density; respect system preference, no theme flash. Validate all themes and brand colors, don't sacrifice contrast.
- Motion tokens: instant 0ms, fast 100ms, normal 160ms, moderate 220ms, slow 280ms proposed. Standard/enter/exit easing; prioritize transform/opacity, avoid layout thrash, keep actions available immediately. Reduced motion must disable nonessential effects. No artificial delays or fake progress.

## Components and implementation
Every reusable component: semantic anatomy, props/slots, variants/sizes, applicable default/hover/pressed/focus-visible/selected/disabled/error/loading states, token dependencies, keyboard/focus behavior, touch and responsive behavior, locale/RTL not required beyond EN/ID, motion and accessible names, examples and tests. Native HTML first. Use Blade components and attribute merging; Alpine only for scoped interactions; no client router or custom JS framework. Utility classes for layout are fine; no duplicate primitive styling. Don't wrap every HTML element unnecessarily.

| Category | Required catalog |
|---|---|
| Foundation | Tokens, typography, icons, labels, separator, focus styles |
| Controls | Button/icon button/group; input/password/search, select/searchable select, textarea, checkbox, radio, switch, date picker, file input, avatar uploader, input groups |
| Data | Table, card, avatar/fallback, badge, description list, statistic, filters/sort/search/pagination |
| Feedback | Alert, banner, flash/toast, field and summary errors, empty/no-results/error states, spinner, skeleton, submitting state |
| Overlay | Modal, confirmation, drawer, dropdown, popover, tooltip |
| Navigation | Breadcrumbs, tabs, sidebar groups/items, command palette, account menu, theme/language controls |
| Visualization | Line/area/bar/doughnut, sparkline, progress, accessible legends/data alternatives |
| Utility | Accordion/collapsible, clipboard feedback |
| Layout | App shell, topbar, sidebar, footer, container, page header, public/auth/error layouts |

Dashboard is a living showcase using the exact production components and static fixture data labeled demo. Sections for foundations, components, forms, data, charts, states, motion and page patterns; avoid loading every heavy asset on ordinary pages. Showcase replaceable/configurable. Include soft-delete patterns without implementing universal trash. Full component coverage demonstrated, including errors and mail via safe previews. No mandatory Storybook.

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
