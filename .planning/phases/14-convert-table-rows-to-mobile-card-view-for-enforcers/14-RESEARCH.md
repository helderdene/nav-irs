# Phase 14: Convert Table Rows to Mobile Card View for Enforcers - Research

**Researched:** 2026-03-08
**Domain:** Vue 3 responsive UI / Tailwind CSS v4 mobile-first card layouts
**Confidence:** HIGH

## Summary

This phase is a pure frontend refactor. The DataTable component currently renders an HTML `<table>` that becomes unusable on mobile screens (columns get cut off, horizontal scroll required). The fix is to add a responsive card view that activates below the Tailwind `md` breakpoint (768px), while keeping the desktop table view unchanged.

The existing codebase provides all the building blocks needed: `DataTable.vue` (shared TanStack Table wrapper), `StatusBadge.vue` (colored pills), `DropdownMenu` (shadcn-vue, already used in NavUser), `useTableFilters` composable (sorting state management), and identical patterns across all 6 module Index.vue pages. The approach is to extend DataTable with a named slot for card templates, add a sort dropdown for mobile, and implement 6 module-specific card templates.

**Primary recommendation:** Extend DataTable.vue with a `#card` scoped slot that receives each row's data. Use Tailwind `md:hidden` / `hidden md:block` to toggle between card and table views. Each module Index.vue provides its card template via the slot. Use existing shadcn-vue DropdownMenu for the three-dot action menu on cards.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- All 6 module index pages get the card view: CCTV Requests, Violations, Accidents, Apprehensions, Waste Disposal, Electrical Incidents
- Card view triggers based on screen size only (below md/768px), NOT role-based
- Dashboard tables are out of scope -- module index pages only
- Filter bar stays as-is on mobile (no collapsing behind a button)
- Key fields only on each card -- tap to see full details via the existing View modal
- Per-module key fields: each module shows its most relevant 3-4 fields
- Prominent StatusBadge on each card (reuse existing StatusBadge component with colored pills)
- Single column stack -- full-width cards stacked vertically, no multi-column grid
- Tapping a card opens the existing detail/view modal (same as the eye icon on desktop)
- Three-dot menu in card corner for Edit/Delete actions (role-permissioned as before)
- Sort dropdown above the card list replaces column header sorting
- Existing pagination stays the same below the card list
- "Showing X-Y of Z records" text and rows-per-page selector both appear on mobile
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

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Vue 3 | v3 | Component framework | Already in use |
| Tailwind CSS | v4 | Responsive utilities (`md:hidden`, `hidden md:block`) | Already in use, native breakpoint system |
| shadcn-vue | -- | DropdownMenu component for three-dot action menu | Already installed and used in NavUser |
| @tanstack/vue-table | -- | Table data model (rows still available for card rendering) | Already in use in DataTable |
| lucide-vue-next | -- | Icons (MoreVertical for three-dot, Eye, Pencil, Trash2) | Already in use |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| class-variance-authority (CVA) | -- | Variant-based styling | Already used in StatusBadge for status variants |
| @vueuse/core | -- | `useMediaQuery` if needed for JS-level breakpoint detection | Already installed, use only if CSS-only approach insufficient |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Named slot for card template | Render function prop | Slots are more natural in Vue SFC templates, better DX |
| CSS-only responsive toggle | `useMediaQuery` JS toggle | CSS-only is simpler and avoids flash; prefer CSS |
| Custom three-dot menu | Headless popover | DropdownMenu already exists, no reason to hand-roll |

**Installation:**
No new dependencies needed. All libraries are already installed.

## Architecture Patterns

### Component Modification Strategy
```
resources/js/
├── components/
│   ├── DataTable.vue           # MODIFY: Add #card slot, sort dropdown, responsive toggle
│   └── DataTablePagination.vue # NO CHANGE: Already works on mobile
├── pages/modules/
│   ├── cctv-requests/Index.vue       # MODIFY: Add card template via slot
│   ├── violations/Index.vue          # MODIFY: Add card template via slot
│   ├── accidents/Index.vue           # MODIFY: Add card template via slot
│   ├── apprehensions/Index.vue       # MODIFY: Add card template via slot
│   ├── waste-disposals/Index.vue     # MODIFY: Add card template via slot
│   └── electrical-incidents/Index.vue # MODIFY: Add card template via slot
```

### Pattern 1: DataTable Card Slot API

**What:** DataTable accepts a `#card` scoped slot. When the slot is provided, DataTable renders both the table (hidden on mobile) and a card list (hidden on desktop). When the slot is not provided (e.g., admin pages), DataTable behaves exactly as before.

**When to use:** Every module Index.vue page provides a card template.

**Example:**
```vue
<!-- In DataTable.vue -->
<template>
    <!-- Desktop: Table view -->
    <div :class="[$slots.card ? 'hidden md:block' : '']" class="w-full overflow-hidden rounded-[10px] border bg-white">
        <Table>
            <!-- existing table markup unchanged -->
        </Table>
    </div>

    <!-- Mobile: Card view (only rendered when slot is provided) -->
    <div v-if="$slots.card" class="flex flex-col gap-3 md:hidden">
        <!-- Sort dropdown -->
        <div v-if="sortOptions.length > 0" class="flex items-center gap-2">
            <span class="text-xs text-muted-foreground">Sort by:</span>
            <select ...>
                <option v-for="opt in sortOptions" ...>{{ opt.label }}</option>
            </select>
        </div>

        <!-- Loading skeleton -->
        <template v-if="loading">
            <div v-for="i in SKELETON_ROWS" :key="i" class="rounded-[10px] border bg-white p-4">
                <Skeleton class="mb-2 h-4 w-2/3" />
                <Skeleton class="mb-2 h-3 w-1/2" />
                <Skeleton class="h-3 w-1/3" />
            </div>
        </template>

        <!-- Empty state -->
        <div v-else-if="data.length === 0" class="flex flex-col items-center gap-2 py-12">
            <Inbox class="size-8 text-muted-foreground opacity-50" />
            <span class="text-sm text-muted-foreground">No records found</span>
        </div>

        <!-- Card list -->
        <template v-else>
            <div
                v-for="(item, index) in data"
                :key="(item as any).id ?? index"
                :id="(item as any).id ? `row-${(item as any).id}` : undefined"
            >
                <slot name="card" :item="item" />
            </div>
        </template>
    </div>
</template>
```

### Pattern 2: Module Card Template

**What:** Each Index.vue provides a card template with module-specific fields, a status badge, tap-to-view, and a three-dot action menu.

**Example (CCTV Requests):**
```vue
<DataTable
    :columns="columns"
    :data="props.requests.data"
    :sorting="sorting"
    :sort-options="sortOptions"
    @update:sorting="handleSortingChange"
>
    <template #card="{ item }">
        <div
            class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
            @click="openViewModal(item as CctvRequestData)"
        >
            <div class="flex items-start justify-between">
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-sm font-semibold">
                        {{ (item as CctvRequestData).doc_number }}
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ formatDate((item as CctvRequestData).request_date) }}
                    </p>
                </div>
                <CardActionMenu
                    :can-edit="canEdit(item as CctvRequestData)"
                    :can-delete="canDeleteRecord()"
                    @edit="openEditModal(item as CctvRequestData)"
                    @delete="openDeleteDialog(item as CctvRequestData)"
                />
            </div>
            <p class="mt-2 truncate text-sm">
                {{ (item as CctvRequestData).case_type }}
            </p>
            <div class="mt-2 flex items-center gap-2">
                <StatusBadge :status="(item as CctvRequestData).result.toLowerCase()" />
                <StatusBadge :status="(item as CctvRequestData).status" />
            </div>
        </div>
    </template>
</DataTable>
```

### Pattern 3: Card Action Menu (Three-Dot)

**What:** A small reusable component wrapping shadcn-vue DropdownMenu with a MoreVertical trigger button. Receives permission booleans and emits action events.

**Example:**
```vue
<!-- components/CardActionMenu.vue -->
<script setup lang="ts">
import { MoreVertical, Pencil, Trash2, Eye } from 'lucide-vue-next';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

defineProps<{
    canEdit?: boolean;
    canDelete?: boolean;
    showView?: boolean;
}>();

defineEmits<{
    view: [];
    edit: [];
    delete: [];
}>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                class="rounded p-1 text-muted-foreground transition-colors hover:bg-muted"
                @click.stop
            >
                <MoreVertical class="size-4" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuItem v-if="showView" @click.stop="$emit('view')">
                <Eye class="mr-2 size-4" />
                View
            </DropdownMenuItem>
            <DropdownMenuItem v-if="canEdit" @click.stop="$emit('edit')">
                <Pencil class="mr-2 size-4" />
                Edit
            </DropdownMenuItem>
            <DropdownMenuItem
                v-if="canDelete"
                class="text-destructive"
                @click.stop="$emit('delete')"
            >
                <Trash2 class="mr-2 size-4" />
                Delete
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
```

### Pattern 4: Sort Dropdown for Mobile

**What:** A new prop `sortOptions` on DataTable defines which columns can be sorted. On mobile, a `<select>` element renders above the card list. Selecting a sort option emits the same `update:sorting` event that column headers use.

**Example:**
```typescript
// SortOption type
interface SortOption {
    id: string;      // matches column accessorKey
    label: string;   // human-readable label
}

// In each Index.vue
const sortOptions: SortOption[] = [
    { id: 'doc_number', label: 'Doc #' },
    { id: 'request_date', label: 'Date' },
    { id: 'case_type', label: 'Case Type' },
    { id: 'result', label: 'Result' },
];
```

### Anti-Patterns to Avoid
- **Duplicating data rendering logic:** Card templates must use the same `data` array prop, not re-fetch. The data is already paginated and sorted server-side.
- **Creating separate mobile page components:** One Index.vue file with responsive template, not two pages.
- **Using `v-if` instead of CSS for responsive toggle:** CSS `hidden md:block` / `md:hidden` is more performant than JS `v-if` with `useMediaQuery`. The DOM is present but hidden, avoiding layout thrash on resize.
- **Card click handler conflicts with three-dot menu:** Must use `@click.stop` on the three-dot menu trigger and items to prevent card click from firing.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Three-dot dropdown menu | Custom popover with positioning | shadcn-vue `DropdownMenu` | Already installed, handles positioning, keyboard nav, focus management |
| Responsive breakpoint detection | Custom resize observer | Tailwind `md:hidden` / `hidden md:block` | CSS-only, no JS overhead, no flash of wrong layout |
| Status badge variants | Inline color logic | Existing `StatusBadge.vue` with CVA | Already handles 15+ status variants with dot + pill pattern |
| Card skeleton loading | Custom animated divs | Existing `Skeleton` component | Consistent with table loading state |

**Key insight:** This phase adds zero new libraries. Every building block already exists in the project. The work is composition, not invention.

## Common Pitfalls

### Pitfall 1: Card Click vs. Dropdown Menu Event Bubbling
**What goes wrong:** Tapping the three-dot menu or its items also triggers the card's `@click` handler, opening the view modal unexpectedly.
**Why it happens:** Event bubbling from child elements to parent click handler.
**How to avoid:** Use `@click.stop` on the DropdownMenuTrigger button and on each DropdownMenuItem. This prevents the card click from firing when interacting with the action menu.
**Warning signs:** View modal opens when tapping Edit or Delete in the action menu.

### Pitfall 2: Highlight Pulse on Cards
**What goes wrong:** The `onMounted` highlight-pulse logic uses `document.getElementById('row-${highlightId}')` which currently targets `<tr>` elements. Card view needs the same IDs on card wrapper divs.
**Why it happens:** The ID is on the `TableRow` in desktop view; must also be on the card wrapper in mobile view.
**How to avoid:** Apply `id="row-${item.id}"` on the card wrapper div in DataTable's mobile card rendering loop. The existing `onMounted` highlight logic will then work for both views.
**Warning signs:** Newly created records don't get highlighted after redirect on mobile.

### Pitfall 3: Sort State Drift Between Views
**What goes wrong:** Sort state in the mobile dropdown and desktop column headers get out of sync.
**Why it happens:** Two separate UI controls managing the same sorting state.
**How to avoid:** Both controls read from and write to the same `sorting` ref via the existing `handleSortingChange` function. The mobile dropdown emits `update:sorting` with the same `SortingState` format.
**Warning signs:** Sorting on mobile, then resizing to desktop shows wrong column header sort indicator.

### Pitfall 4: Violations Tab State on Mobile
**What goes wrong:** The Violations page has With OVR / Without OVR tabs. Card templates differ per tab.
**Why it happens:** Violations is the only module with tabs, requiring conditional card rendering.
**How to avoid:** Use `currentTab` computed to conditionally render the right card template (with OVR shows enforcer + OVR #; without OVR shows outcome + action taken).
**Warning signs:** Wrong fields appear on violation cards when switching tabs.

### Pitfall 5: CCTV Requests Extra Actions
**What goes wrong:** CCTV Requests has unique actions beyond Edit/Delete (Submit for Approval, Approve, Close). The generic CardActionMenu component may not cover these.
**Why it happens:** CCTV Requests has a more complex approval workflow than other modules.
**How to avoid:** Make CardActionMenu accept an optional default slot or extra menu items for module-specific actions. Alternatively, CCTV Requests provides a custom action menu via its card template instead of using the generic component.
**Warning signs:** Mobile users cannot submit requests for approval or approve them.

## Code Examples

### Card Layout Structure (Verified Pattern from Existing Code)

All 6 module Index.vue pages share identical structure. The card template follows this consistent pattern:

```vue
<!-- Card wrapper: full-width, rounded, white bg, tappable -->
<div
    class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
    @click="openViewModal(item)"
>
    <!-- Row 1: Doc number + date + action menu -->
    <div class="flex items-start justify-between">
        <div class="min-w-0 flex-1">
            <p class="font-mono text-sm font-semibold">{{ item.doc_number }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground">{{ formatDate(item.date_field) }}</p>
        </div>
        <!-- Three-dot menu (only if user has edit/delete permissions) -->
        <CardActionMenu ... @click.stop />
    </div>

    <!-- Row 2: Module-specific key fields (2-3 fields) -->
    <p class="mt-2 truncate text-sm">{{ item.primary_descriptor }}</p>
    <p v-if="item.secondary_descriptor" class="mt-1 truncate text-xs text-muted-foreground">
        {{ item.secondary_descriptor }}
    </p>

    <!-- Row 3: Status badge(s) -->
    <div class="mt-2 flex items-center gap-2">
        <StatusBadge :status="..." />
    </div>
</div>
```

### Per-Module Key Fields

Based on analysis of existing column definitions and data types:

| Module | Field 1 (Primary) | Field 2 | Field 3 | Status Badge |
|--------|--------------------|---------|---------|--------------|
| CCTV Requests | `case_type` | `requesting_party` | -- | `result` + `status` |
| Violations (with OVR) | `violation_type` | `plate_number` | `enforcer_name` | -- |
| Violations (no OVR) | `violation_type` | `plate_number` | -- | `outcome` |
| Accidents | `party_type` (badge) | `vehicles_involved` | `location` | `party_type` |
| Apprehensions | `violation_type` | `plate_number` | `ovr_number` | -- |
| Waste Disposal | `location` | `action_taken` (truncated) | -- | `cleanup_at` (cleaned/pending) |
| Electrical | `location` | `action_taken` (truncated) | -- | -- |

### Responsive Toggle in DataTable

```vue
<!-- DataTable.vue template structure -->
<template>
    <!-- Sort dropdown: mobile only, only when card slot and sortOptions provided -->
    <div v-if="$slots.card && sortOptions.length > 0" class="flex items-center gap-2 md:hidden">
        <span class="text-xs text-muted-foreground">Sort by:</span>
        <select
            :value="currentSortValue"
            class="h-[30px] rounded-[7px] border border-input bg-muted/30 px-2 text-[13px] outline-none focus:border-cctv-blue2 focus:bg-white"
            @change="handleMobileSortChange"
        >
            <option value="">Default</option>
            <option v-for="opt in sortOptions" :key="opt.id" :value="`${opt.id}-asc`">
                {{ opt.label }} (A-Z)
            </option>
            <option v-for="opt in sortOptions" :key="`${opt.id}-desc`" :value="`${opt.id}-desc`">
                {{ opt.label }} (Z-A)
            </option>
        </select>
    </div>

    <!-- Desktop table: hidden on mobile when card slot exists -->
    <div :class="[$slots.card ? 'hidden md:block' : '']" class="w-full overflow-hidden rounded-[10px] border bg-white">
        <!-- ... existing Table markup ... -->
    </div>

    <!-- Mobile cards: shown only on mobile when card slot exists -->
    <div v-if="$slots.card" class="flex flex-col gap-3 md:hidden">
        <!-- ... loading/empty/card rendering ... -->
    </div>
</template>
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Responsive tables with horizontal scroll | Card views on mobile, table on desktop | Industry standard ~2020+ | Much better mobile usability |
| `display: none` media queries | Tailwind v4 `md:hidden` utility | Tailwind v4 | Same concept, cleaner syntax |
| Custom dropdown menus | shadcn-vue DropdownMenu (reka-ui) | Already in project | Accessible, keyboard-navigable |

**Nothing deprecated or outdated** applies to this phase. All patterns use current Tailwind v4 and Vue 3 conventions.

## Open Questions

1. **Sort dropdown ascending/descending UX**
   - What we know: Desktop uses clickable column headers that toggle asc/desc. Mobile needs a dropdown.
   - What's unclear: Should the mobile dropdown offer both asc and desc per field, or just sort by field with a toggle?
   - Recommendation: Use `Field (A-Z)` / `Field (Z-A)` options in the select. Simple and explicit. A separate asc/desc toggle button adds complexity for minimal gain.

2. **CCTV Requests workflow actions on mobile**
   - What we know: CCTV has Submit for Approval, Approve, Close actions beyond standard Edit/Delete.
   - What's unclear: Should these appear in the three-dot menu or only in the view modal?
   - Recommendation: Include Submit/Approve/Close in the three-dot menu for CCTV cards (extend CardActionMenu with extra items via slot). The view modal also has these, but mobile users should not need extra taps for common actions.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=TestName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map

This phase has no formal requirement IDs (it is an enhancement, not a tracked v1 requirement). However, the changes should be validated:

| Behavior | Test Type | Automated Command | Notes |
|----------|-----------|-------------------|-------|
| DataTable renders card slot when provided | manual-only | N/A | Frontend-only visual behavior; Pest tests verify Inertia responses, not Vue template rendering |
| Card view hidden on desktop (md+) | manual-only | N/A | CSS responsive behavior, cannot test in Pest |
| Table view hidden on mobile (< md) | manual-only | N/A | CSS responsive behavior |
| Three-dot menu respects role permissions | integration | `php artisan test --compact --filter=ViewerAccessTest` | Existing test validates role-based visibility server-side |
| Sort dropdown triggers server-side sort | integration | `php artisan test --compact --filter=CctvRequestTest` | Existing tests verify sort params are processed correctly |
| Existing module pages still render correctly | integration | `php artisan test --compact` | Full suite regression |

### Sampling Rate
- **Per task commit:** `php artisan test --compact` (full suite, catches regressions)
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green + manual mobile browser check

### Wave 0 Gaps
None -- existing test infrastructure covers all server-side behavior. This phase is purely frontend. Manual verification required:
- Open each module page in mobile viewport (Chrome DevTools, 375px width)
- Verify cards render, table is hidden
- Verify card tap opens view modal
- Verify three-dot menu shows correct actions per role
- Verify sort dropdown triggers server-side sort
- Resize to desktop width, verify table appears and cards are hidden

## Sources

### Primary (HIGH confidence)
- Codebase analysis: `resources/js/components/DataTable.vue` - current table implementation
- Codebase analysis: All 6 module `Index.vue` files - identical patterns confirmed
- Codebase analysis: `resources/js/components/ui/dropdown-menu/` - shadcn-vue DropdownMenu available
- Codebase analysis: `resources/js/components/StatusBadge.vue` - 15+ status variants with CVA
- Codebase analysis: `resources/js/composables/useTableFilters.ts` - sorting state management
- Codebase analysis: `resources/css/app.css` - Tailwind v4 theme inline configuration

### Secondary (MEDIUM confidence)
- Tailwind v4 responsive design: `md:` breakpoint = 768px (standard default)

### Tertiary (LOW confidence)
None -- all findings verified from codebase.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all libraries already in project, no new dependencies
- Architecture: HIGH - slot-based composition is standard Vue 3 pattern, verified against existing codebase
- Pitfalls: HIGH - identified from actual code analysis (event bubbling, highlight IDs, tab state)

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- no external dependency changes expected)
