# M02-02 composite patterns

The [M02-01 foundation](DESIGN-SYSTEM.md) owns tokens and primitive controls. #7 remains the reusable baseline for tables, forms, filters, dialogs/drawers, action menus and workflow feedback. This refinement is table-focused. The full component catalog and app-wide Command Palette stay in #8. The table specimen is an integrated section of the local `/__dev/design-system#listing-preview` showcase, not a separate listings page. It uses fictional data; all actions demonstrate the UI, validation and feedback without changing it.

| Pattern | Implementation | Contract |
|---|---|---|
| Search and filters | `x-composite.tables.toolbar` | Separate Search, Select filters, and visible secondary fields in one GET form. The toolbar footer renders separate optional `actions` (bulk) and `filterActions` slots. It never nests the bulk form in the GET form. Clear is hidden until a search/filter applies; it clears criteria and page, not sort/page size. |
| Listing | `x-composite.tables.table`, `x-composite.tables.sort-header` | Native caption/table, fixed column layout, compact selection/action columns and module-set widths on header cells. The empty slot preserves the header. Sort URLs and which columns to show are module-owned; only the active header has `aria-sort`. |
| Row and bulk actions | `x-composite.tables.action-menu`, `x-composite.tables.toolbar` actions slot | Named ellipsis and ordinary links; popover enhanced, inline fallback. Native select-all covers enabled rows on the current page only, with unchecked/mixed/checked states. Bulk form, permissions, IDs and action policies belong to the module. |
| Pagination | `x-composite.tables.footer`, `x-composite.tables.page-size` | Items per page at inline start, range/total next, navigation at inline end. The compact page size that submits on committed selection and resets page one. Without JavaScript the native select has a submit button. |
| Form and overlays | `x-composite.card`, `x-composite.dialog` | Native forms with validation; detail drawer and alert confirmation use native dialog enhancement and return focus to the invoking row. Without JavaScript the panels render inline. |
| Feedback | `x-composite.state`, `x-composite.toast`, `x-ui.tooltip` | Empty results, read-only, validation, pending and a truthful no-write preview acknowledgment. The supplemental tooltip is a standalone primitive, not table-specific. |

## URL and component boundaries

Search, filters, sorting and page size are in the GET query so a listing URL can be reopened or shared directly; there is no extra share control. Accepted parameters: `q` (100 chars), `status`, `view`, `from`, `to`, `sort`, `dir`, `per_page` (5/10 here), `page`. Use validated and bounded values, a stable ID tie-break, and only approved query fields in pagination and redirects. Applying filters or changing page size resets page one; pagination preserves state. Selection does not cross pages or become part of the URL. `mode` and `row` are sample action context, not filters.

[shadcn/ui Data Table](https://ui.shadcn.com/docs/components/base/data-table) remains the visual and anatomy reference. We adapt it to Blade without React/TanStack. [Carbon pagination anatomy](https://carbondesignsystem.com/components/pagination/usage/) places page size before the result range and navigation. [Carbon Data Table](https://carbondesignsystem.com/components/data-table/usage/) separates batch actions in the toolbar from paging. We adopt that separation, not Carbon's visual styling. Use [APG sort semantics](https://www.w3.org/WAI/ARIA/apg/patterns/table/examples/sortable-table/) and native checkbox indeterminate state. No new dependencies, production mutations, column pinning, custom dialog sizes or media viewers in this table revision.

## Verification

- `php scripts/design-system-check.php`: validates both namespaces, including nested Blade paths and invalid nested tags, without removing primitive or composite fixtures.
- `php artisan test --filter=DevListingTest`: bounded URL state, read-only controls, no writes from preview actions and route isolation.
- `node tests/browser/design-system-listing.cjs`: desktop/mobile layout and fixed widths, filter sharing and reset, current-page selection including disabled rows, automatic page size, keyboard menu/tooltip/overlay feedback and native no-JS flows. Start local EN/ID preview servers (defaults: 8175/8176). Physical devices and assistive technology are separate from automated emulation.
