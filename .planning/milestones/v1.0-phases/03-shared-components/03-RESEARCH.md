# Phase 3: Shared Components - Research

**Researched:** 2026-03-07
**Domain:** Vue 3 component library (DataTable, photo upload, filter bar, form inputs, modals, status badges)
**Confidence:** HIGH

## Summary

Phase 3 builds a reusable component library for all 7 CCTV-MES modules. The stack centers on TanStack Table (headless) with shadcn-vue primitives (Table, Skeleton, Badge, Dialog, Input, Select, Label, Button) already installed. The project uses shadcn-vue new-york-v4 style, reka-ui primitives, class-variance-authority for variant management, and Tailwind CSS v4 with CSS-first configuration.

The DataTable component is the most complex piece -- it must wrap TanStack's `useVueTable` composable with server-side sorting, filtering, and pagination driven by Inertia router visits (not client-side state). The filter bar syncs state to URL query parameters via `router.get()` with `preserveState: true`. Photo upload uses spatie/laravel-medialibrary (already installed and configured at 10MB max) with client-side preview before upload. All form inputs wrap existing shadcn-vue primitives with label + error message patterns extending the existing `InputError` component.

**Primary recommendation:** Build the DataTable + FilterBar as a composable pair that drives server-side data fetching through Inertia, with column definitions and filter configs passed per-module. Install `@tanstack/vue-table` and the shadcn-vue `table`, `pagination`, and `textarea` primitives. All other components extend already-installed shadcn-vue primitives.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- **DataTable**: Server-side sorting, filtering, pagination via Laravel query params. TanStack Table (headless) for client-side rendering. Pagination: 25/50/100 rows per page. Inline icon buttons in Actions column (blue view, yellow edit). Skeleton rows as loading state. No column visibility toggling. Table styling: 13px font, uppercase 11px headers with letter-spacing, hover highlight, border-bottom.
- **Photo upload**: Drag-and-drop zone with dashed border. Click-to-browse fallback. 3-column thumbnail grid with labeled slots. Max 10MB, JPG/PNG/WEBP. Progress bar per photo. Remove (X) button before submission, disappears after submission. Backend via spatie/laravel-medialibrary.
- **Filter bar**: Inline horizontal bar above table, always visible. Search input + dropdown filters + date range, separated by vertical dividers. Filters apply immediately on change (no "Apply" button). Text search debounced ~300ms. State synced to URL via Inertia router. "Clear all filters" button when active. Date range: two separate date inputs (Date From / Date To), no calendar popup. Component accepts per-module filter config.
- **Form inputs**: Validation on blur + full on submit. useForm for submission. Error messages below input (red text, red border). 2-column grid on desktop, 1-column mobile. Forms open in modals (shadcn Dialog). Consistent set: text, select, date, time, textarea.
- **Status badges**: Color-coded pills with dot indicator. POSITIVE/green, NEGATIVE/red, PENDING/orange, OPEN/blue, CLOSED/grey, APPROVED/green, OVR/orange. IBM Plex Mono font, 11px, uppercase. Extend shadcn Badge.
- **Modal**: shadcn Dialog for all modals. Confirmation dialogs for destructive actions. 16px bold title, close X, footer with actions.

### Claude's Discretion
- TanStack Table column definition helper patterns
- Exact Tailwind classes for prototype color matching
- Empty state designs for tables with no data
- Pagination component implementation details
- Date input component choice (native HTML date vs lightweight picker)
- Modal size variants per use case
- Photo upload error handling UX (file too large, wrong format)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| COMP-01 | DataTable with server-side sorting, filtering, pagination (25/50/100) | TanStack vue-table `useVueTable` with manual pagination state + Inertia router. shadcn-vue Table primitives. |
| COMP-02 | Filter bar with date range, dropdown filters (barangay, type, operator, status) | Inertia `router.get()` with `preserveState: true` for URL sync. Debounced watchers. shadcn-vue Select. Native date inputs. |
| COMP-03 | Photo upload with thumbnail preview, max 10MB, JPG/PNG/WEBP | spatie/laravel-medialibrary (already at 10MB max config). FileReader API for client-side preview. Drag-and-drop HTML5 API. |
| COMP-04 | Photos non-deletable after record submission | Conditional rendering of remove button based on `isSubmitted` prop passed from parent. |
| COMP-05 | Form inputs (text, select, date, time, textarea) with real-time validation | Wrapper components around shadcn-vue Input, Select, Label with `@blur` validation. Inertia `useForm` for server errors. |
| COMP-06 | Modal component for confirmations and detail views | shadcn-vue Dialog (already installed) with size variants and confirmation dialog wrapper. |
| COMP-07 | Status badge with color-coded pills | Extend existing badgeVariants CVA with status-specific variants mapping to prototype colors. |
| COMP-08 | Pagination with Inertia-aware navigation | Custom pagination bar using Inertia router for page navigation. Per-page selector (25/50/100). |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| @tanstack/vue-table | ^8.21 | Headless table logic (sorting, filtering, pagination state) | Industry standard headless table for Vue 3. shadcn-vue officially recommends it for data tables. |
| shadcn-vue (table) | new-york-v4 | Table, TableHeader, TableBody, TableRow, TableHead, TableCell primitives | Already using shadcn-vue for all UI primitives in this project |
| shadcn-vue (pagination) | new-york-v4 | Pagination primitive components | Needed for COMP-08, not yet installed |
| shadcn-vue (textarea) | new-york-v4 | Textarea primitive | Needed for COMP-05, not yet installed |

### Already Installed (use directly)
| Library | Purpose | Location |
|---------|---------|----------|
| shadcn-vue Badge | Base for status badges (COMP-07) | `components/ui/badge/` |
| shadcn-vue Dialog | Base for modals (COMP-06) | `components/ui/dialog/` |
| shadcn-vue Input | Base for text/date/time inputs (COMP-05) | `components/ui/input/` |
| shadcn-vue Select | Base for dropdown filters and form selects (COMP-02, COMP-05) | `components/ui/select/` |
| shadcn-vue Skeleton | Loading states for DataTable (COMP-01) | `components/ui/skeleton/` |
| shadcn-vue Button | Action buttons, pagination buttons | `components/ui/button/` |
| shadcn-vue Label | Form labels | `components/ui/label/` |
| InputError | Error messages for form inputs | `components/InputError.vue` |
| class-variance-authority | Variant management (badges, buttons) | package.json |
| lucide-vue-next | Icons (sort arrows, upload, view, edit, X, search) | package.json |
| @vueuse/core | Utility composables (useVModel, reactiveOmit, useDebounceFn) | package.json |
| @inertiajs/vue3 | Router, useForm, usePage | package.json |
| spatie/laravel-medialibrary | Photo upload backend | composer.json (v11.21) |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Native HTML date input | v-calendar or flatpickr | Native inputs match prototype design (simple inline inputs, no popup calendar). Lighter weight. Decision: use native `<input type="date">`. |
| Custom pagination | shadcn-vue Pagination component | shadcn-vue Pagination uses numbered page buttons which matches prototype. Use it as base, customize styling. |
| Manual file upload | vue-filepond | Added dependency for a single use case. Native HTML5 drag-and-drop + FileReader covers requirements. Decision: no extra library. |

**Installation:**
```bash
# Frontend: Add new dependency + shadcn-vue primitives
npm install @tanstack/vue-table
npx shadcn-vue@latest add table
npx shadcn-vue@latest add pagination
npx shadcn-vue@latest add textarea
```

## Architecture Patterns

### Recommended Component Structure
```
resources/js/components/
  ui/
    badge/             # (exists) Extend with status variants
    button/            # (exists) No changes needed
    dialog/            # (exists) No changes needed
    input/             # (exists) No changes needed
    label/             # (exists) No changes needed
    select/            # (exists) No changes needed
    skeleton/          # (exists) No changes needed
    table/             # (NEW - from shadcn-vue add table)
    pagination/        # (NEW - from shadcn-vue add pagination)
    textarea/          # (NEW - from shadcn-vue add textarea)
  DataTable.vue        # Reusable TanStack-powered table wrapper
  DataTablePagination.vue  # Pagination bar with per-page selector
  FilterBar.vue        # Configurable filter bar with URL sync
  FormField.vue        # Label + input + error wrapper
  FormTextarea.vue     # Label + textarea + error wrapper
  FormSelect.vue       # Label + select + error wrapper
  FormDateInput.vue    # Label + date input + error wrapper
  FormTimeInput.vue    # Label + time input + error wrapper
  PhotoUpload.vue      # Drag-and-drop upload with preview grid
  StatusBadge.vue      # Color-coded status pill
  ConfirmDialog.vue    # Confirmation modal wrapper
  InputError.vue       # (exists) No changes needed
```

### Pattern 1: DataTable with Server-Side Data
**What:** DataTable receives data from Inertia page props (server-rendered), not from client-side fetching. Sorting, filtering, and pagination trigger new Inertia visits that return fresh page props.
**When to use:** Every module listing page.
**Example:**
```typescript
// Column definitions (per module, e.g., columns.ts)
import type { ColumnDef } from '@tanstack/vue-table'
import { h } from 'vue'
import StatusBadge from '@/components/StatusBadge.vue'

export const columns: ColumnDef<CctvRequest>[] = [
  {
    accessorKey: 'doc_number',
    header: 'Doc Number',
    enableSorting: true,
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => h(StatusBadge, { status: row.getValue('status') }),
  },
  // ... module-specific columns
]
```

```vue
<!-- DataTable.vue wrapper (simplified) -->
<script setup lang="ts" generic="TData, TValue">
import type { ColumnDef, SortingState } from '@tanstack/vue-table'
import { FlexRender, getCoreRowModel, useVueTable } from '@tanstack/vue-table'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Skeleton } from '@/components/ui/skeleton'

const props = defineProps<{
  columns: ColumnDef<TData, TValue>[]
  data: TData[]
  sorting?: SortingState
  loading?: boolean
}>()

const emit = defineEmits<{
  'update:sorting': [SortingState]
}>()

const table = useVueTable({
  get data() { return props.data },
  get columns() { return props.columns },
  getCoreRowModel: getCoreRowModel(),
  manualSorting: true,
  manualPagination: true,
  manualFiltering: true,
  state: {
    get sorting() { return props.sorting ?? [] },
  },
  onSortingChange: (updater) => {
    const newSorting = typeof updater === 'function'
      ? updater(props.sorting ?? [])
      : updater
    emit('update:sorting', newSorting)
  },
})
</script>
```

### Pattern 2: Filter Bar with URL Query Sync
**What:** FilterBar manages filter state as a reactive object, watches for changes, and triggers Inertia `router.get()` calls with `preserveState: true` to sync filters to URL query parameters. The server reads query params and returns filtered data.
**When to use:** Every module listing page, configured per-module.
**Example:**
```typescript
// Composable: useTableFilters.ts
import { router } from '@inertiajs/vue3'
import { useDebounceFn } from '@vueuse/core'
import { reactive, watch } from 'vue'

export function useTableFilters(baseUrl: string, initialFilters: Record<string, string | null>) {
  const filters = reactive({ ...initialFilters })

  const applyFilters = useDebounceFn(() => {
    const params = Object.fromEntries(
      Object.entries(filters).filter(([, v]) => v !== null && v !== '')
    )
    router.get(baseUrl, params, {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    })
  }, 300)

  // Watch all filter changes
  watch(filters, applyFilters)

  function clearFilters() {
    Object.keys(filters).forEach(key => { filters[key] = null })
  }

  return { filters, clearFilters }
}
```

### Pattern 3: Form Modal with useForm
**What:** Forms open inside shadcn Dialog, use Inertia `useForm` for submission and server-side validation error handling. On blur validation provides immediate feedback.
**When to use:** Create/edit operations across all modules.
**Example:**
```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog'

const form = useForm({
  violation_type: '',
  plate_number: '',
  location: '',
})

function submit() {
  form.post('/violations', {
    onSuccess: () => emit('close'),
  })
}
</script>
```

### Pattern 4: Photo Upload with Client-Side Preview
**What:** PhotoUpload component handles drag-and-drop, validates file type/size client-side, generates thumbnail previews using FileReader, and tracks upload progress. Files are submitted as part of the Inertia form data and processed by medialibrary on the backend.
**When to use:** Violations (before/after/OVR), accidents, waste disposal, apprehensions.
**Example:**
```typescript
// Client-side validation before upload
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp']
const MAX_FILE_SIZE = 10 * 1024 * 1024 // 10MB

function validateFile(file: File): string | null {
  if (!ACCEPTED_TYPES.includes(file.type)) {
    return 'Only JPG, PNG, and WEBP files are allowed'
  }
  if (file.size > MAX_FILE_SIZE) {
    return 'File must be smaller than 10MB'
  }
  return null
}
```

### Anti-Patterns to Avoid
- **Client-side pagination/sorting of server data:** All sorting, filtering, pagination MUST be server-side via Inertia router visits. TanStack Table is used only for rendering, not for data management. Use `manualSorting: true`, `manualPagination: true`, `manualFiltering: true`.
- **Direct Axios/fetch calls:** Never bypass Inertia router for data fetching. Always use `router.get()` which maintains Inertia's SPA behavior and shared data (auth, flash messages).
- **Duplicating component logic per module:** Components must be generic and configurable. Column definitions and filter configs are the only per-module code.
- **Storing filter state only in Vue refs:** Filter state must sync to URL query params so deep links and browser back/forward work correctly.
- **Using `getPaginationRowModel()` or `getSortedRowModel()`:** These are for client-side operations. With server-side data, use manual mode and let the server handle pagination/sorting.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Table rendering | Custom table HTML with manual column mapping | TanStack `useVueTable` + shadcn-vue Table | Column definitions, sorting indicators, cell rendering are handled correctly. Avoids re-implementing accessibility and keyboard navigation. |
| File upload drag-and-drop | Custom event handlers from scratch | HTML5 DragEvent API with `@dragover.prevent`, `@drop.prevent` | Standard browser API. The native events handle all edge cases (drag enter/leave counting, cross-browser compat). |
| Thumbnail generation | Canvas-based resizing | `URL.createObjectURL(file)` for preview, server does actual thumbnails | Client needs preview only. createObjectURL is instant and memory-efficient. |
| Debounced search | setTimeout/clearTimeout manually | `useDebounceFn` from @vueuse/core | Already installed. Handles cleanup and edge cases. |
| Form validation display | Custom error tracking | Inertia `useForm` errors + InputError component | Server returns validation errors automatically. useForm.errors maps them to fields. |
| URL query param serialization | Manual URLSearchParams construction | `router.get(url, params)` Inertia method | Inertia handles serialization, history state, and component re-rendering. |
| Modal overlay/focus trap | Custom z-index stacking and focus management | shadcn-vue Dialog (reka-ui DialogPortal) | Portal rendering, focus trap, escape key, click-outside are handled. |

**Key insight:** This phase is primarily about wrapping and composing existing primitives (shadcn-vue, TanStack, Inertia) into reusable higher-order components, not building anything from scratch.

## Common Pitfalls

### Pitfall 1: TanStack Table Reactivity with Vue
**What goes wrong:** Table does not update when data changes because `shallowRef` is used internally by TanStack vue-table.
**Why it happens:** TanStack vue-table uses `shallowRef` for performance. Passing data directly as `props.data` works because Inertia replaces the entire array on each visit, triggering the shallow comparison.
**How to avoid:** Use getter functions in table options: `get data() { return props.data }` not `data: props.data`. Never mutate data in-place.
**Warning signs:** Table shows stale data after Inertia navigation.

### Pitfall 2: Double Inertia Visits on Filter Change
**What goes wrong:** Each filter dropdown change triggers a separate Inertia visit, causing flickering and unnecessary server requests.
**Why it happens:** Individual watchers on each filter value, or missing debounce.
**How to avoid:** Use a single debounced watcher on the entire filters object, or debounce the router.get call. 300ms debounce on text input, immediate on dropdowns but batched via nextTick.
**Warning signs:** Multiple network requests when changing one filter.

### Pitfall 3: File Upload Memory Leaks
**What goes wrong:** Browser memory grows when uploading many photos because `URL.createObjectURL()` references are never revoked.
**Why it happens:** Forgetting to call `URL.revokeObjectURL()` when removing a preview or unmounting the component.
**How to avoid:** Always revoke object URLs in the remove handler and in `onUnmounted`. Track created URLs and clean them up.
**Warning signs:** Browser tab memory usage grows continuously during photo uploads.

### Pitfall 4: Lost Filter State on Back Button
**What goes wrong:** User applies filters, navigates to detail view, presses back, and filters are gone.
**Why it happens:** Filter state only in Vue refs, not synced to URL.
**How to avoid:** Initialize filter refs from `usePage().props` (which contains query params from the URL). The server should pass current filter values back as props.
**Warning signs:** Filters reset after any navigation.

### Pitfall 5: Dialog Form State Persisting After Close
**What goes wrong:** Opening a modal for a new record shows data from the previously edited record.
**Why it happens:** Form data not reset when dialog closes.
**How to avoid:** Call `form.reset()` in the dialog close handler. Use `form.clearErrors()` to also clear validation state. Consider initializing useForm inside the dialog component so it resets on mount.
**Warning signs:** Stale form data visible when opening create/edit dialogs.

### Pitfall 6: Badge CVA Variants Not Rendering Correctly
**What goes wrong:** Badge colors don't match prototype because Tailwind purges dynamic class names.
**Why it happens:** Dynamically constructing class names like `bg-${color}` means Tailwind can't detect them at build time.
**How to avoid:** Define all badge variant classes as complete strings in the CVA definition, never construct them dynamically. Every color combination must appear as a literal string.
**Warning signs:** Badges render with default styling instead of status-specific colors.

## Code Examples

### StatusBadge Component with CVA Extension
```typescript
// Source: Extending existing components/ui/badge/index.ts pattern
import { cva } from 'class-variance-authority'

export const statusBadgeVariants = cva(
  'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase whitespace-nowrap font-mono',
  {
    variants: {
      status: {
        positive: 'bg-green-100 text-green-700',
        negative: 'bg-red-100 text-red-700',
        pending: 'bg-yellow-100 text-yellow-700',
        open: 'bg-sky-100 text-blue-600',
        closed: 'bg-slate-100 text-slate-500',
        approved: 'bg-green-100 text-green-800',
        ovr: 'bg-orange-100 text-orange-700',
        for_approval: 'bg-yellow-100 text-yellow-700',
      },
    },
  },
)

// Dot color mapping (::before pseudo-element equivalent)
export const statusDotColors: Record<string, string> = {
  positive: 'bg-green-600',
  negative: 'bg-red-600',
  pending: 'bg-yellow-600',
  open: 'bg-blue-500',
  closed: 'bg-slate-500',
  approved: 'bg-green-600',
  ovr: 'bg-orange-600',
  for_approval: 'bg-yellow-600',
}
```

### DataTable Pagination Bar
```vue
<!-- DataTablePagination.vue -->
<script setup lang="ts">
import { Button } from '@/components/ui/button'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

defineProps<{
  currentPage: number
  lastPage: number
  perPage: number
  total: number
  from: number
  to: number
}>()

const emit = defineEmits<{
  'update:page': [number]
  'update:perPage': [number]
}>()

const perPageOptions = [25, 50, 100]
</script>
```

### Filter Bar Configuration Pattern
```typescript
// Per-module filter config type
export interface FilterConfig {
  key: string
  type: 'search' | 'select' | 'date'
  label: string
  placeholder?: string
  options?: { value: string; label: string }[]
}

// Example: CCTV Requests filter config
export const cctvRequestFilters: FilterConfig[] = [
  { key: 'search', type: 'search', label: 'Search', placeholder: 'Search doc number, location...' },
  { key: 'barangay_id', type: 'select', label: 'Barangay', options: [] }, // populated from props
  { key: 'result', type: 'select', label: 'Result', options: [
    { value: 'positive', label: 'Positive' },
    { value: 'negative', label: 'Negative' },
    { value: 'pending', label: 'Pending' },
  ]},
  { key: 'date_from', type: 'date', label: 'Date From' },
  { key: 'date_to', type: 'date', label: 'Date To' },
]
```

### Photo Upload Slot Pattern
```typescript
// Photo slot configuration type
export interface PhotoSlot {
  key: string        // media collection name (e.g., 'photo_before')
  label: string      // display label (e.g., 'Before')
}

// Example usage for violations:
const photoSlots: PhotoSlot[] = [
  { key: 'photo_before', label: 'Before' },
  { key: 'photo_after', label: 'After' },
  { key: 'ovr_photo', label: 'OVR Photo' },
]
```

### Table Styling Classes (Prototype Match)
```typescript
// Exact Tailwind classes to match prototype CSS
// Table header: 11px, uppercase, 600 weight, muted color, letter-spacing
const tableHeadClasses = 'text-[11px] font-semibold uppercase tracking-[0.07em] text-muted-foreground'

// Table cell: 13px body text, vertical middle align, bottom border
const tableCellClasses = 'text-[13px] align-middle'

// Table row hover: surface background on hover
const tableRowClasses = 'transition-colors hover:bg-muted/50'

// Action icon button: 28x28, rounded-md
const iconBtnBase = 'flex h-7 w-7 items-center justify-center rounded-md border-0 cursor-pointer transition-all'
const iconBtnView = `${iconBtnBase} bg-sky-100 text-blue-600 hover:bg-blue-200`
const iconBtnEdit = `${iconBtnBase} bg-yellow-100 text-yellow-700 hover:bg-yellow-200`
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Custom table components | TanStack Table (headless) + UI library | 2023+ | Industry standard for complex tables. Sorting, pagination, column resizing built in. |
| jQuery DataTables | Headless table libraries | 2020+ | Framework-agnostic, no DOM manipulation, better TypeScript support |
| Client-side file upload libraries (Dropzone.js) | Native HTML5 File/Drag API + framework integration | 2022+ | No extra dependency. Better integration with Inertia form submission. |
| Separate filter + table state | URL-synced filter state via router | Standard Inertia pattern | Deep-linkable, back-button friendly, SSR-compatible |

**Deprecated/outdated:**
- `@tanstack/vue-table` v7 (ag-grid style): v8 is the current major, headless-first
- `vue-good-table`: Abandoned, not compatible with Vue 3 composition API
- `element-plus el-table`: Opinionated UI that conflicts with shadcn-vue design system

## Open Questions

1. **Exact Tailwind color values vs CSS variables**
   - What we know: The prototype uses CSS custom properties (`--green`, `--sky`, etc.) mapped to specific hex values. The app.css already defines `--cctv-green`, `--cctv-red`, `--cctv-orange`, `--cctv-blue`, `--cctv-blue2`, `--cctv-navy`.
   - What's unclear: Whether to use the existing `--cctv-*` CSS variables via `var()` in Tailwind arbitrary values (e.g., `bg-[var(--cctv-green)]`) or define them as Tailwind theme colors.
   - Recommendation: Add them to the `@theme inline` block as proper Tailwind colors (e.g., `--color-cctv-green: var(--cctv-green)`) so they can be used as `bg-cctv-green`, `text-cctv-green`, etc. This is cleaner and consistent with the existing Tailwind v4 CSS-first configuration pattern in `app.css`.

2. **Photo upload timing (during form fill vs after record save)**
   - What we know: spatie/medialibrary associates media with a model. The CONTEXT says photos upload with progress bar during form fill.
   - What's unclear: Whether to upload immediately to a temporary location and associate on save, or include files in the form submission.
   - Recommendation: Include files in the Inertia `useForm` data as `File` objects. Inertia automatically handles multipart form data. The server stores them via medialibrary after the model is created/updated. This avoids orphaned uploads and keeps the flow simple. Progress tracking comes from Inertia's `progress` event.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest 4 (PHP) |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=testName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| COMP-01 | DataTable renders with server-side sort/filter/paginate | feature | `php artisan test --compact --filter=DataTableTest` | No - Wave 0 |
| COMP-02 | Filter bar syncs to URL, applies filters | feature | `php artisan test --compact --filter=FilterBarTest` | No - Wave 0 |
| COMP-03 | Photo upload validates size/type, shows preview | feature | `php artisan test --compact --filter=PhotoUploadTest` | No - Wave 0 |
| COMP-04 | Photos non-deletable after submission | feature | `php artisan test --compact --filter=PhotoUploadTest` | No - Wave 0 |
| COMP-05 | Form inputs show validation errors | feature | `php artisan test --compact --filter=FormInputTest` | No - Wave 0 |
| COMP-06 | Modal renders with confirmation dialog | feature | `php artisan test --compact --filter=ModalTest` | No - Wave 0 |
| COMP-07 | Status badge renders correct colors | feature | `php artisan test --compact --filter=StatusBadgeTest` | No - Wave 0 |
| COMP-08 | Pagination navigates via Inertia | feature | `php artisan test --compact --filter=PaginationTest` | No - Wave 0 |

**Note:** Since Phase 3 builds frontend components, testing strategy is primarily:
1. **Backend feature tests** for the test controller/page that demonstrates components (Inertia assertions on props)
2. **Backend tests** for filter query param handling and pagination on a demo endpoint
3. **Backend tests** for photo upload validation (file size, type, medialibrary integration)

Frontend-only components (StatusBadge, FormField wrappers) are verified visually via the demo/showcase page rendered during testing. Full end-to-end testing of UI components is deferred to module phases where they are used in real workflows.

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=SharedComponent`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/SharedComponentTest.php` -- test endpoint for rendering shared components with test data
- [ ] Demo controller and route for component showcase (backend test target)
- [ ] Photo upload test: file validation, medialibrary association

## Sources

### Primary (HIGH confidence)
- [shadcn-vue Data Table docs](https://v3.shadcn-vue.com/docs/components/data-table) -- DataTable setup with TanStack, Table primitives, column definitions
- [TanStack Table Vue docs](https://tanstack.com/table/v8/docs/framework/vue/vue-table) -- useVueTable API, FlexRender, manual mode for server-side
- [Inertia.js Manual Visits](https://inertiajs.com/docs/v2/the-basics/manual-visits) -- router.get() with preserveState for filter sync
- Project codebase: `components.json` (shadcn-vue new-york-v4 style), `package.json` (existing deps), `app.css` (CSS variables, font config)
- Prototype: `docs/cctv_prototype_4.html` -- exact CSS for table, badge, filter, modal, upload, pagination styling

### Secondary (MEDIUM confidence)
- [DeepWiki TanStack Table Vue](https://deepwiki.com/tanstack/table/5.2-vue) -- Vue-specific patterns, shallowRef behavior, state management
- [@tanstack/vue-table npm](https://www.npmjs.com/package/@tanstack/vue-table) -- v8.21 latest, confirmed Vue 3 compatible

### Tertiary (LOW confidence)
- None -- all findings verified against official sources or project codebase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries verified in project deps or official shadcn-vue recommendations
- Architecture: HIGH -- patterns derived from official docs (shadcn-vue data table guide, TanStack Table Vue examples, Inertia manual visits)
- Pitfalls: HIGH -- derived from known Vue reactivity issues with TanStack Table and standard Inertia patterns
- Styling: HIGH -- all CSS values extracted directly from project prototype HTML

**Research date:** 2026-03-07
**Valid until:** 2026-04-07 (stable libraries, no fast-moving changes expected)
