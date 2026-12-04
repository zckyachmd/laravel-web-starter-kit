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

## URL and component boundaries

Search, filters, sorting and page size are in the GET query so a listing URL can be reopened or shared directly; there is no extra share control. Accepted parameters: `q` (100 chars), `status`, `view`, `from`, `to`, `sort`, `dir`, `per_page` (5/10 here), `page`. Use validated and bounded values, a stable ID tie-break, and only approved query fields in pagination and redirects. Applying filters or changing page size resets page one; pagination preserves state. Selection does not cross pages or become part of the URL. `mode` and `row` are sample action context, not filters.

[shadcn/ui Data Table](https://ui.shadcn.com/docs/components/base/data-table) remains the visual and anatomy reference. We adapt it to Blade without React/TanStack. [Carbon pagination anatomy](https://carbondesignsystem.com/components/pagination/usage/) places page size before the result range and navigation. [Carbon Data Table](https://carbondesignsystem.com/components/data-table/usage/) separates batch actions in the toolbar from paging. We adopt that separation, not Carbon's visual styling. Use [APG sort semantics](https://www.w3.org/WAI/ARIA/apg/patterns/table/examples/sortable-table/) and native checkbox indeterminate state. No new dependencies, production mutations, column pinning, custom dialog sizes or media viewers in this table revision.

## Verification

- `php scripts/design-system-check.php`: validates both namespaces, including nested Blade paths and invalid nested tags, without removing primitive or composite fixtures.
- `php artisan test --filter=DevListingTest`: bounded URL state, read-only controls, no writes from preview actions and route isolation.
- `node tests/browser/design-system-listing.cjs`: desktop/mobile layout and fixed widths, filter sharing and reset, current-page selection including disabled rows, automatic page size, keyboard menu/tooltip/overlay feedback and native no-JS flows. Start local EN/ID preview servers (defaults: 8175/8176). Physical devices and assistive technology are separate from automated emulation. The [DataTables child-row example](https://datatables.net/examples/core/server_side/row_details.html) informs the inline detail presentation; this Blade pattern does not import DataTables or fetch hidden details from a separate endpoint. The no-JS fallback uses validated GET, exposes the selected row on its matching page, and can close without losing filters. The [APG disclosure pattern](https://www.w3.org/WAI/ARIA/apg/patterns/disclosure/) informs the native button and expanded state. The centered empty state adapts [shadcn/ui Empty](https://ui.shadcn.com/docs/components/base/empty); its recovery action and toolbar reset both use the shared Button icon contract. The specimen uses the shared Date Picker range while single date, local date/time, and opt-in searchable Select samples live in the same showcase.


Row chevrons point down when collapsed and up when expanded. The content fades at the shared short motion duration; no height animation or movement of the target. Rapid toggles cancel the previous fade, and reduced-motion preference skips the animation. At the start of collapse, the child row is no longer exposed to focus or assistive technology, even while it is visually fading out.

The single Date/DateTime fields and the listing range share a whole-field calendar launcher. `tests/browser/design-system-date-picker.cjs` covers month navigation, keyboard draft/cancel, local time, real range submission, 320px with 200% text scaling, and native no-JS operation.
