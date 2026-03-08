# Phase 14: Convert table rows to mobile card view for enforcers - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Replace the DataTable's table layout with a card-based layout on mobile screens (below md/768px) across all 6 module index pages. Cards show key fields per module with a tap-to-view-detail interaction. Desktop table view remains unchanged.

</domain>

<decisions>
## Implementation Decisions

### Which pages get cards
- All 6 module index pages get the card view: CCTV Requests, Violations, Accidents, Apprehensions, Waste Disposal, Electrical Incidents
- Card view triggers based on screen size only (below md/768px), NOT role-based
- Dashboard tables are out of scope -- module index pages only
- Filter bar stays as-is on mobile (no collapsing behind a button)

### Card content & layout
- Key fields only on each card -- tap to see full details via the existing View modal
- Per-module key fields: each module shows its most relevant 3-4 fields (e.g., Violations show type+vehicle, CCTV Requests show case type+result, Waste shows cleanup status)
- Prominent StatusBadge on each card (reuse existing StatusBadge component with colored pills)
- Single column stack -- full-width cards stacked vertically, no multi-column grid

### Card interactions
- Tapping a card opens the existing detail/view modal (same as the eye icon on desktop)
- Three-dot menu (⋮) in card corner for Edit/Delete actions (role-permissioned as before)
- Sort dropdown above the card list replaces column header sorting ("Sort by: Date / Doc # / Type")
- Existing pagination stays the same below the card list
- "Showing X-Y of Z records" text and rows-per-page selector both appear on mobile

### Breakpoint & implementation
- Switch from table to cards below Tailwind md breakpoint (768px)
- Implemented in the shared DataTable component -- accepts a card slot/template, each page provides its card layout
- One responsive switch in DataTable, six card templates in the module pages

### Claude's Discretion
- Card visual styling (shadows, borders, spacing, typography)
- Sort dropdown component design
- How to structure the card slot API in DataTable
- Three-dot menu component (use existing DropdownMenu or simpler approach)
- Exact key fields per module type
- Loading/skeleton state for cards

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DataTable.vue`: TanStack Table wrapper with sorting, loading skeleton, empty state -- will be extended with card view slot
- `DataTablePagination.vue`: Pagination component -- reused as-is below card list
- `StatusBadge.vue`: Color-coded status pills -- reused on cards
- `FilterBar.vue`: Filter component -- unchanged on mobile
- `ConfirmDialog.vue`: Delete confirmation -- reused from card three-dot menu
- `useTableFilters.ts`: Composable for filter/sort state -- reused for sort dropdown
- shadcn-vue `DropdownMenu`: Can power the three-dot action menu on cards

### Established Patterns
- All 6 module Index.vue pages share identical structure: DataTable + FilterBar + View/Edit modals + role-based action visibility
- `canEdit()` and `canDelete()` functions already exist in every Index.vue -- reused for card action menu visibility
- `isViewer`/`isAdmin`/`isEnforcer` computed properties already in every Index.vue
- Server-side sorting via `useTableFilters` composable with `SortingState`

### Integration Points
- `DataTable.vue` template section: Add responsive slot for card view
- Each module `Index.vue`: Provide card template via slot with module-specific key fields
- Sort dropdown: Integrate with existing `useTableFilters` sorting state
- View modal triggers: Existing `openViewModal(record)` functions called from card tap

</code_context>

<specifics>
## Specific Ideas

- Card layout reference from screenshot: current table is unreadable on mobile -- columns get cut off, user has to scroll horizontally
- Cards should feel clean and scannable -- doc number prominent at top, key info in the middle, action affordance at bottom
- The user specifically mentioned enforcers as the primary mobile users, but decision is to make it screen-size-based for all roles

</specifics>

<deferred>
## Deferred Ideas

None -- discussion stayed within phase scope

</deferred>

---

*Phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers*
*Context gathered: 2026-03-08*
