# M02-02 composite patterns

The [M02-01 foundation](DESIGN-SYSTEM.md) owns tokens and primitive controls. #7 remains the reusable baseline for tables, forms, filters, dialogs/drawers, action menus and workflow feedback. This refinement is table-focused. The full component catalog and app-wide Command Palette stay in #8. The table specimen is an integrated section of the local `/__dev/design-system#listing-preview` showcase, not a separate listings page. It uses fictional data; all actions demonstrate the UI, validation and feedback without changing it.

| Pattern | Implementation | Contract |
|---|---|---|
| Shared listing | `x-composite.tables.table` | One component owns the optional GET toolbar, table and pagination. Modules pass a paginator, validated query and row markup, then supply search/filter/empty/bulk slots only as needed. Clear appears only with applied criteria; Apply submits its own GET form. |
| Column headings | `x-composite.tables.sort-header` (optional) | Native caption/table with fixed column widths, quiet sort affordance and one active `aria-sort`. The empty slot preserves the header. |
| Row and bulk actions | `x-composite.tables.action-menu` (optional), table `actions` slot | Optional named Detail sits next to the ellipsis and toggles the adjacent child row, not a modal. The module owns the authorized detail content. Bulk controls render in the toolbar footer, not the pagination footer. Native select-all covers enabled rows on the current page only. |
| Pagination | Built into `x-composite.tables.table` | Page size at inline start, range/total next, then navigation. A committed change resets to page one; without JavaScript use the native submit fallback. |
| Form and overlays | `x-composite.card`, `x-composite.dialog` | Native forms with validation; alert confirmation uses the native dialog and returns focus to the invoking action menu on cancellation. Without JavaScript the panels render inline. |
| Feedback | `x-composite.state`, `x-composite.toast`, `x-ui.tooltip` | Empty results, read-only, validation, pending and a truthful no-write preview acknowledgment. The supplemental tooltip is a standalone primitive, not table-specific. |

The sortable header uses its column label as the single disclosure when the optional `filter` slot is present. Name combines the shared Searchable Select with a labeled sort action beside Apply. Each heading has one glyph; an applied filter is also identified by the control outline and accessible text. Status demonstrates filtering alone and Updated demonstrates direct sorting. Toolbar filters with short option lists use plain Select; search remains available in the column filter and catalog specimens. Omit the sort URL and sort actions for a filter-only header. Headers without a filter retain direct sort links. The specimen derives searchable Name and Status choices from the complete bounded fixture before sorting or pagination. On supporting browsers, a native popover keeps the filter out of the table flow. A disclosure exposes the same GET form as a fallback. Applying a choice uses a GET form, retains the other criteria and sort direction, and restarts at page one. For database-backed modules, supply bounded options from the authorized dataset.

## URL and component boundaries

Search, filters, sorting and page size are in the GET query so a listing URL can be reopened or shared directly; there is no extra share control. Accepted parameters: `q` (100 chars), `status`, `name_filter` (header exact match), `view`, `from`, `to`, `sort`, `dir`, `per_page` (5/10 here), `page`. The local specimen also accepts the bounded exact-date `updated_filter` for compatible deep links; it has no separate control because the visible range already filters Updated. Production modules own which query keys they support. Use validated and bounded values, a stable ID tie-break, and only approved query fields in pagination and redirects. Applying filters or changing page size resets page one; pagination preserves state. Selection does not cross pages or become part of the URL. `mode` and `row` are sample action context, not filters.

[shadcn/ui Data Table](https://ui.shadcn.com/docs/components/base/data-table) remains the visual and anatomy reference. We adapt it to Blade without React/TanStack. [Carbon pagination anatomy](https://carbondesignsystem.com/components/pagination/usage/) places page size before the result range and navigation. [Carbon Data Table](https://carbondesignsystem.com/components/data-table/usage/) separates batch actions in the toolbar from paging. We adopt that separation, not Carbon's visual styling. Use [APG sort semantics](https://www.w3.org/WAI/ARIA/apg/patterns/table/examples/sortable-table/) and native checkbox indeterminate state. No new dependencies, production mutations, column pinning, custom dialog sizes or media viewers in this table revision.

## Verification

- `php scripts/design-system-check.php`: validates both namespaces, including nested Blade paths and invalid nested tags, without removing primitive or composite fixtures.
- `php artisan test --filter=DevListingTest`: bounded URL state, read-only controls, no writes from preview actions and route isolation.
- `node tests/browser/design-system/design-system-listing.cjs`: desktop/mobile layout and fixed widths, filter sharing and reset, current-page selection including disabled rows, automatic page size, keyboard menu/tooltip/overlay feedback and native no-JS flows. Start local EN/ID preview servers (defaults: 8175/8176). Physical devices and assistive technology are separate from automated emulation. The [DataTables child-row example](https://datatables.net/examples/core/server_side/row_details.html) informs the inline detail presentation; this Blade pattern does not import DataTables or fetch hidden details from a separate endpoint. The no-JS fallback uses validated GET, exposes the selected row on its matching page, and can close without losing filters. The [APG disclosure pattern](https://www.w3.org/WAI/ARIA/apg/patterns/disclosure/) informs the native button and expanded state. The centered empty state adapts [shadcn/ui Empty](https://ui.shadcn.com/docs/components/base/empty); its recovery action and toolbar reset both use the shared Button icon contract. The specimen uses the shared Date Picker range while single date, local date/time, and opt-in searchable Select samples live in the same showcase. The calendar opens beside its field as a non-modal popup, with internal scrolling when available height is limited. It supports keyboard navigation, adjacent-month dates, outside dismissal and explicit Apply for date ranges and date/time. The dialog specimen validates a workspace name through the existing preview form, and the drawer shows workspace details with a link into the edit flow.


Row chevrons point down when collapsed and up when expanded. The content fades at the shared short motion duration; no height animation or movement of the target. Rapid toggles cancel the previous fade, and reduced-motion preference skips the animation. At the start of collapse, the child row is no longer exposed to focus or assistive technology, even while it is visually fading out.

The single Date/DateTime fields and the listing range share a whole-field calendar launcher. `tests/browser/design-system/design-system-date-picker.cjs` covers month navigation, keyboard draft/cancel, local time, real range submission, 320px with 200% text scaling, and native no-JS operation.

## Popup positioning and dismissal

| Component | Placement and dismissal |
| --- | --- |
| Column filters, row action menus and Time Input | Native popovers stay near the trigger. They flip above when that gives more usable room, fit within the visible viewport and close if the anchor is clipped. |
| Select and Searchable Select | The list follows the trigger width, scrolls internally and stays inside the containing dialog or popover layer. Escape closes the list before the containing filter. |
| Tooltip | The requested side is used when it fits, with collision fallback and bounds based on the visual viewport. The bubble stays open while hovered and dismisses with Escape. |
| Date Picker | The calendar follows the field when it fits. A centered modal keeps the calendar usable when the space next to the field is too short. |
| Dialog, drawer and Alert Dialog | These are viewport overlays. Native close and Escape dismiss them. Showcase triggers regain focus on close. |

## Local component reference

The showcase is a reference, not a product screen. The page groups real visual specimens and does not render the technical registry. Props, slots, and usage rules remain in the repository registries. Dates include valid, constrained, disabled and invalid states. The local GET demo displays the received date/time and IANA zone separately; the zone is not a conversion. Toast, separators, avatar and empty/error/forbidden states have independent specimens.

The example modal preserves the bounded size when server validation fails, re-renders its field error, and focuses the field when JS is present; the same field and error are rendered inline without JS. No fixture data is written. Heading level is configurable separately from visual size. Column pinning is not provided by this baseline; add it only when a consumer has a concrete pinned-column requirement.

### Shared, with intentional customization

| Surface | Built-in baseline | Consumer extension point |
| --- | --- | --- |
| Select / Searchable Select | Keyboard, typed filtering where enabled, disabled/options behavior, placement and native form fallback | `id`, `name`, options/optgroups, size, required/disabled, `searchable` only for longer option sets |
| DatePicker / TimePicker | Calendar/clock editing, focus restoration, bounded overflow, locale and native value | Date versus DateTime, single/range, min/max/step, labels and field names. Consuming forms compose any zone field using Select, and own conversion and server validation |
| Tooltip / Dialog / Card | Escape, native disclosure/modality, hierarchy and shared surface tokens | Supplemental text and preferred tooltip side; dialog variant, size, heading level, footer slot; card title, level, and body |
| Table / Row actions | Sort semantics, scroll boundary, native table/URL flow, optional bulk/paging rules | Column widths and row data; named toolbar/filter/empty/action slots; listing module owns URL contract, permissions and state |

A reusable component neither hard-codes a feature workflow nor accepts arbitrary overrides of its focus, animation, portal, and contrast. Open the registry entry before composing; use the layout wrapper for product-specific spacing. Introduce a shared variant only with a concrete use case and a focused test.

Date/time usability is exercised with actual controls at 1440 EN and 320/390 ID, including the DateTime Apply action, changing and cancelling a draft, and the submitted payload. DateTime uses the centered layout earlier than Date-only so a constrained anchored layout does not hide the extra clock controls. Actions remain reachable while the calendar body scrolls.

At narrow widths with enlarged text, the calendar actions sit in the ordinary scroll flow instead of covering the date grid. Browser tests select a day and commit it even at 320 px with the root text size doubled.

The four short toolbar controls and the Status column picker use the shared enhanced Select popup; the searchable Name column keeps its text filter. Native selects still submit the values and remain available without enhancement. The optional `native` prop is reserved for consumers that deliberately want an OS picker. Date uses Today; Time and DateTime use Now to set a local-time draft. Apply commits that draft. Clear is optional and only rendered as an active action when the field already has a committed value. When constraints exclude the current value, the quick action remains visible but disabled.

## Temporal and feedback previews

The 12-hour clock shows zero-padded hours, minutes and seconds followed by AM/PM when seconds are enabled. The DateTime example keeps a separate zone field; the standalone Local Time example sends only the clock. The shared pickers do not own time zone fields; the showcase composes a normal searchable Select for DateTime. Use `x-ui.time-picker` for standalone wall-clock inputs. Standard visual widths keep the DateTime field value on one line. Month, year and clock options use the shared bounded listbox, not a full-screen native options sheet. Native Date/Time inputs remain the fallback if enhancement is not available. Picker actions group the optional shortcuts apart from Cancel and Apply.

Toast examples cover four positions, semantic colors, icon, persistent or timed display, close button and a native action slot. Dismissible feedback never steals focus; auto-close can pause during reading or interaction. The example action reports only a local preview outcome. Forms still redirect and do not change fixture data.

The hour, minute, second and AM/PM controls share the bounded searchable Select. In 12-hour mode the period is independent and comes after the second, or minute when seconds are omitted. Committed data remains a 24-hour wall-clock value. Toast stacking is inspired by [shadcn Sonner](https://ui.shadcn.com/docs/components/radix/sonner), adapted without a dependency. The preview shows a shared-corner stack and timed feedback.

### Post-audit interaction regressions

A collapsed Toast stack shows limited card edges behind the front notice without a count or toggle. The bounded expanded deck scrolls across eight showcase notices and releases when the pointer, focus or touch leaves. Card positions animate across expand and collapse without replaying the leading card’s entrance. The default duration is 12 seconds, including in the stack demo; progress is opt-in and duration=0 stays until dismissed. Timed notices pause while being read and resume after exit. Avatar initials are readable before a lazy image loads and remain available on failure or without JavaScript. The table action disclosure suppresses WebKit's native marker so the shared kebab supplies the only visible glyph. Regression evidence lives in the design-system browser checks; physical Safari and VoiceOver follow-up remains in #27.

The preview topbar keeps its brand, inline section links and preferences actions in one sticky row. At narrower widths, a named Sections button opens native navigation links without growing the topbar. Appearance opens the preview settings without changing the scroll position. Language offers normal named links for each locale, and jump links leave room under the header. This does not introduce an application shell dependency. The display-name specimen carries the field-help tooltip; the compact Tooltip section demonstrates only placement. The collapsible card specimen opens initially without changing the shared default.

Prefer `<x-ui.input type="file" … />` and `<x-ui.input type="password" reveal … />` instead of separate file and password aliases. Use `<x-ui.button icon="globe" label="Change language" … />` for a standard icon-only action. SVG Icon can stand alone and Button Group groups controls without changing their semantics. There are no legacy wrappers: use the canonical Input, Button and Time Picker APIs. The same password interaction module enhances the reveal variant; file uses native browser behavior and icon-only buttons use the same shared press logic.

### Motion review

| Family | Motion decision |
| --- | --- |
| Input, checkbox, radio, switch, button and icon action | Keep direct focus, input changes and press feedback. Button geometry remains stable; only the switch thumb and short color transitions represent state changes. |
| Select and Tooltip | A short opacity/position entrance follows the actual side of the anchor. Keyboard and pointer dismissal stays immediate. |
| Date/Time, column filters, row menu, and header panels | Short entrance without translating the containing panel, so nested popups and scroll coordinates stay stable. |
| Modal and drawer | Preserve the existing short position/opacity transition and return focus on dismissal. |
| Card and table detail | Fade revealed content without animating whole card heights or table geometry. Cancel in-flight row motion if Reduce Motion is enabled. |
| Toast | Animate surviving cards into the gap when a card in the expanded stack closes and retain keyboard focus and scroll position. |
| Spinner and skeleton | Loading status remains visible without motion; the skeleton uses opacity instead of animating background geometry. |
| Text, labels, icons, alerts, badges, avatar, separator, status and pagination | No decorative entrance, movement, or fake loading. |

The browser motion regression checks normal and reduced motion; the physical device and assistive technology follow-up remains #27.

The page owns action arrangements: use its own flex or grid wrapper, adding a named `role="group"` only when controls represent a real named group. For example, the two clock-format toggles share the visible format label; spacing itself is not a component API.
