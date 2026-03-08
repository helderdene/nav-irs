# Phase 3: Shared Components - Context

**Gathered:** 2026-03-07
**Status:** Ready for planning

<domain>
## Phase Boundary

Reusable UI components exist for data tables, photo uploads, filters, form inputs, modals, and status badges so that all 7 modules can be built without duplication. No module-specific functionality is delivered — only the shared component library.

</domain>

<decisions>
## Implementation Decisions

### DataTable
- Server-side sorting, filtering, and pagination via Laravel query params — TanStack Table (headless) for client-side rendering
- Pagination options: 25/50/100 rows per page, matching prototype pagination pattern
- Inline icon buttons in Actions column: blue view button, yellow edit button — matching prototype's `.icon-btn-view` and `.icon-btn-edit` patterns
- Skeleton rows as loading state while fetching data (shadcn Skeleton component already installed)
- No column visibility toggling — each module page defines its fixed columns
- Table styling matches prototype: 13px font, uppercase 11px headers with letter-spacing, hover row highlight, border-bottom between rows

### Photo upload
- Drag-and-drop zone with dashed border, icon, and text — matching prototype's `.upload-zone` pattern
- Click zone to open file browser as fallback
- 3-column thumbnail grid with labeled slots (e.g., "Before", "After", "OVR Photo") — matching prototype's `.photo-grid` pattern
- Max 10MB per file, JPG/PNG/WEBP only — client-side validation before upload
- Progress bar per photo during upload (fills as file uploads, then shows actual thumbnail)
- Remove (X) button visible on thumbnails before submission; button disappears entirely after record is submitted (non-deletable rule)
- Upload via spatie/laravel-medialibrary on the backend

### Filter bar
- Inline horizontal bar above the table — always visible, matching prototype's `.filter-bar` pattern
- Search input, dropdown filters (barangay, type, operator, status), and date range — separated by vertical dividers
- Filters apply immediately on change (dropdown select, date change) — no "Apply" button
- Text search input debounced (standard ~300ms delay before triggering request)
- Filter state synced to URL query parameters via Inertia router
- "Clear all filters" button/link appears when at least one filter is active
- Date range: two separate date inputs ("Date From" and "Date To") — matching prototype's inline date inputs, no calendar popup library needed
- Component accepts filter configuration per module (which filters to show, dropdown options)

### Form inputs
- Validation on blur (per field) + full validation on submit — using Inertia useForm for submission and server-side error handling
- Error messages as red text directly below the input field, input border turns red — extends existing InputError component pattern
- 2-column grid layout on desktop, stacking to 1 column on mobile — textarea and photo upload sections span full width
- Forms open in modal dialogs (shadcn Dialog) for create/edit operations — keeps the data table visible behind
- Consistent component set: text input, select dropdown, date input, time input, textarea — all with label + error message pattern

### Status badges
- Color-coded pill badges matching prototype's `.badge` pattern with dot indicator
- POSITIVE/green, NEGATIVE/red, PENDING/orange, OPEN/blue, CLOSED/grey, APPROVED/green, OVR/orange
- IBM Plex Mono font, 11px, uppercase — matching prototype badge typography
- Extend existing shadcn Badge component with status-specific variants

### Modal (confirmation dialogs)
- shadcn Dialog component for all modals (create/edit forms, confirmations, detail views)
- Confirmation dialogs for destructive actions (delete) with cancel/confirm buttons
- Modal styling matches prototype: 16px bold title, close X button, footer with action buttons

### Claude's Discretion
- TanStack Table column definition helper patterns
- Exact Tailwind classes for prototype color matching
- Empty state designs for tables with no data
- Pagination component implementation details
- Date input component choice (native HTML date vs lightweight picker)
- Modal size variants per use case
- Photo upload error handling UX (file too large, wrong format)

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **shadcn-vue Badge** (`components/ui/badge/`): Base badge component with variant system — extend with status-specific variants (positive, negative, pending, open, closed, approved)
- **shadcn-vue Dialog** (`components/ui/dialog/`): Full dialog system (Dialog, DialogContent, DialogHeader, DialogFooter, DialogTitle, DialogClose) — use as base for all modals
- **shadcn-vue Input** (`components/ui/input/`): Base text input — wrap with label + error pattern
- **shadcn-vue Select** (`components/ui/select/`): Full select system — use for dropdown filters and form selects
- **shadcn-vue Skeleton** (`components/ui/skeleton/`): Skeleton loader — use for DataTable loading state
- **shadcn-vue Button** (`components/ui/button/`): Button with variants — use for form actions and table action buttons
- **InputError component** (`components/InputError.vue`): Existing error message component — integrate with form input wrappers
- **Existing composables**: `useFlashMessages`, `useCurrentUrl`, `useInitials` — patterns to follow for new composables

### Established Patterns
- **shadcn-vue component structure**: Each UI component in `components/ui/{name}/` with index barrel export — follow for new components
- **Prototype as design reference**: `docs/cctv_prototype_4.html` defines exact styling for tables, filters, badges, modals, upload zones, pagination
- **IBM Plex Mono + Outfit fonts**: Already loaded and configured in Phase 2 — use for badge text and labels
- **CSS variables**: Theme colors defined in `app.css` — `--navy`, `--blue`, `--green`, `--red`, `--orange` available

### Integration Points
- **`package.json`**: Install `@tanstack/vue-table` for DataTable headless UI
- **shadcn-vue CLI**: Add `table`, `pagination` components if needed as base primitives
- **`components/ui/`**: New shared components live here (data-table, photo-upload, filter-bar, form-field, status-badge)
- **spatie/laravel-medialibrary**: Backend integration for photo upload — controller handles file reception, model associates media

</code_context>

<specifics>
## Specific Ideas

- All table styling must match the prototype's table CSS: 13px body font, 11px uppercase headers with 0.07em letter-spacing, hover highlight, bottom borders
- Badge styling must match prototype exactly: pill shape with dot indicator, IBM Plex Mono font, specific color codes (green #16a34a, red from --red, orange from --orange, blue from --blue2)
- Filter bar uses vertical dividers (`.filter-sep`) between filter groups, matching prototype
- Photo grid slots are labeled ("Before", "After", "OVR Photo") and show placeholder icon when empty, matching prototype's `.photo-thumb` pattern
- Modal forms use 2-column grid layout consistent with module form designs

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 03-shared-components*
*Context gathered: 2026-03-07*
