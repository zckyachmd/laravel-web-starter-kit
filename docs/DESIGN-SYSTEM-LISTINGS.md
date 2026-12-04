# M02-02 composite patterns

The [M02-01 foundation](DESIGN-SYSTEM.md) owns typography, palettes, inputs and button behavior. This slice adds reusable Blade contracts around those controls. The single task specimen is `/__dev/design-system/listings`; it is local-only, uses fictional data in the current preview session, and never implements production Users admin, authentication, persistence or the full #8 component catalog.

| Pattern | Implementation | Contract |
|---|---|---|
| Card and filters | `x-composite.card`, `x-composite.table-toolbar` | The listing toolbar groups separate Search, Select filters, advanced and action slots in a native GET form. Secondary controls stay in a native disclosure. Applying filters keeps the selected page size and resets the page. |
| Listing / pagination | `x-composite.data-table`, `x-composite.pagination` | Semantic caption, headers and rows, labeled keyboard-scrollable region, explicit sort state. The page does not scroll horizontally. The shared footer always shows row range/total, can take a native GET page-size slot, and adds Previous/Next when there are multiple pages. Page-size changes keep validated filters and sort but reset the page. |
| Edit / row and bulk actions | Full SSR edit page, `x-composite.action-menu` | Native forms, GET for reads, CSRF POST and 303 PRG for mutations. Row actions are ordinary links in a disclosure, not ARIA menu items. Read-only actions are omitted and rejected by the server. Selectable bulk action submits bounded IDs and checks all before changing any. |
| Detail drawer and delete confirmation | `x-composite.dialog` | Render inline with a native link and form first. Supported JS promotes that panel to a native modal; safe initial action receives focus; Escape or Cancel returns to the invoking row. NoJS still reaches the panel and can submit. Real destructive workflows must replace the demo policy with their own resource authorization. |
| Feedback | `x-composite.state`, `x-composite.toast`, existing alerts | Persistent field/form errors, first-use empty vs no matching results, read-only explanation, true post-redirect success and dismiss; no fake pending. Pending status follows actual form submit. Mutation errors are not toast-only. |

## Table reference and reuse

[shadcn/ui Data Table](https://ui.shadcn.com/docs/components/base/data-table) is the primary anatomy reference: a quiet bordered table, visible sort affordances, vertically aligned cells, compact selection and ellipsis action columns, and a separate pagination footer. We keep Laravel GET links and native semantic table markup instead of copying the React/TanStack implementation. The active column is the only header that exposes `aria-sort`, per the [APG sortable table pattern](https://www.w3.org/WAI/ARIA/apg/patterns/table/examples/sortable-table/). Modules supply sort URLs, accessible names, content and actions.

The toolbar's Search, Select filters, advanced and actions slots are unchanged. Search uses a leading decorative icon; reset and advanced filters keep visible text and use quiet rounded feedback without positional motion. The action disclosure progressively opens a native top-layer popover so it is not clipped by a table scroll container. It keeps ordinary links and native tab order. Escape restores focus to the named trigger; without JavaScript links expand inline. Larger selection, column pinning and module-specific actions are separate from this visual pass.

## Tooltip and search boundaries

`x-composite.tooltip` is supplemental: a native, named icon button has a described-by relationship with its text. Hover/focus reveals the text, Escape and outside interaction dismiss it, and focus stays on the anchor. Touch activation is optional enhancement. Required labels, validation and actions remain visible without it. The tooltip contains no links or controls.

The table search is URL-driven and only filters that table. The separate app-wide Search/Command Palette belongs to #8; it must not share state with this GET toolbar. Optional accordion/card variants and carousel or media/file previews are not part of this slice.

## URL state and scope

Accepted GET parameters: `q` (100 chars), `status`, `view`, `from`, `to`, `sort`, `dir`, `per_page` (5/10), `page`. Dates use ISO day values. Reject malformed input server-side, bound pages and filters, use an ID tie-breaker for stable sort, and preserve only the allowlisted context in pagination and PRG. `mode` and `row` are preview interaction state, not listing filters. Do not put credentials or private form data in the URL. In a production export, pass the same validated filter/sort scope but not pagination; no export endpoint is added here.

## Evidence

- `php scripts/design-system-check.php` covers `x-ui.*` and `x-composite.*` separately, with valid, unregistered, invalid enum and raw-color coverage. No primitive check was removed.
- `php artisan test --filter=DevListingTest` covers query behavior, malformed input, denied mutations, validation, session-only PRG and state, and cached route isolation.
- Start two local Laravel preview servers with `APP_ENV=local`, `APP_LOCALE=en/id`, and a file/session store appropriate for local preview. Defaults for `node tests/browser/design-system-listing.cjs` are loopback 8175 (EN) and 8176 (ID); override using `DESIGN_LISTING_ORIGIN` and `DESIGN_LISTING_ID_ORIGIN`. The browser fixture checks actual filters, focus entry/return, keyboard containment, real save/delete, mobile ID and no-JS with Chromium.
- Device handling remains separate from emulation. #27 tracks physical touch and actual assistive technology. The branch requires independent review; #7 is not merged or accepted by automated checks alone.

## Skill decisions

Modern Web Guidance (platform-first and official-source fallback), Interaction Design (state/feedback), Impeccable Operate (one visible task, no nested card grid), Emil Design Engineering / Review Animations (no showy motion during frequent controls), Laravel conventions for validation/guard and PRG, and the Code Review standards/spec axes informed this slice. See [WAI-ARIA modal guidance](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/) and the [HTML dialog element](https://html.spec.whatwg.org/multipage/interactive-elements.html#the-dialog-element). No design or motion dependency was added.
