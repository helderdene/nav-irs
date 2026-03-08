# Phase 5: Unified Incident Entry Form - Research

**Researched:** 2026-03-08
**Domain:** Multi-step wizard form with polymorphic backend routing (Laravel 12 + Inertia v2 + Vue 3)
**Confidence:** HIGH

## Summary

This phase builds a 5-step wizard form that creates records across 6 different database tables through a single unified entry point. The primary complexity is in the backend service layer (routing form data to the correct model with correct field mapping) and the frontend component architecture (7 type-specific field sub-components with shared state management via Inertia `useForm`).

All 7 Eloquent models already exist with fillable attributes, casts, relationships, activity logging, and Spatie MediaLibrary collections. The `DocumentNumberService` already supports module-specific counters with DB-level locking. The existing form components (`FormField`, `FormSelect`, `FormDateInput`, `FormTimeInput`, `FormTextarea`, `PhotoUpload`) provide the building blocks. The key work is: (1) new `IncidentController` + `IncidentService` + `IncidentFormRequest`, (2) new Vue page with stepper and 7 TypeFields components, (3) FAB button + keyboard shortcut integration in the layout, (4) highlight-pulse on redirect.

**Primary recommendation:** Build backend first (controller, service, form request, tests), then frontend wizard, then layout integration (FAB, sidebar, shortcut). Handle spec-vs-schema mismatches by mapping to actual database columns, not the idealized spec fields.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Full dedicated page at `/incidents/create` inside AppLayout (not a modal or slide-over)
- FAB button is pill-shaped with + icon and "Log Incident" text label, fixed bottom-right on all authenticated pages
- FAB navigates to the form page via Inertia visit
- Ctrl/Cmd+N keyboard shortcut also navigates to `/incidents/create`
- "Log Incident" also appears as a top-level sidebar navigation item (above module links)
- Three entry points total: FAB button, sidebar nav item, keyboard shortcut
- Pressing Escape on the form page shows "Discard changes?" confirmation dialog if any fields are dirty; silent navigation back if form is untouched
- Cards show: lucide icon, type name, 1-line description
- Selected card gets blue border highlight
- "Select Incident Type" heading with subtitle "Choose the type of incident to log." above the card grid
- Desktop: 3-column responsive grid
- Mobile: full-width stacked list items (icon left, title + description right)
- Clicking a card auto-advances to Step 2 immediately (no separate Next button on Step 1)
- Stepper: horizontal numbered circles (1-5) connected by lines with labels below (Type, Info, Details, Photos, Review)
- Current step: filled blue circle with number; completed steps: checkmark icon; upcoming: grey outline
- Completed steps are clickable to jump back directly
- Forward-only via Next button (can't click ahead to uncompleted steps)
- Validation triggers on Next click: inline errors below fields + summary banner at top if errors exist; blocks advancement until fixed
- Subtle slide-fade transition (200ms) between steps

### Claude's Discretion
- Lucide icon choices for each of the 7 incident type cards
- Card description text for each type
- Stepper component styling details (circle sizes, connector line style)
- Back/Next button placement and styling
- Step 5 review card layout and section grouping
- Photo upload step layout (reuses existing PhotoUpload component)
- Redirect highlight-pulse animation timing and style
- Form field layout within each step (2-column grid on desktop, 1-column mobile as per Phase 4 pattern)
- Error summary banner design

### Deferred Ideas (OUT OF SCOPE)
- Draft save/restore via localStorage -- deferred from Phase 5; add as enhancement later
- Enter key to advance steps -- nice-to-have, defer unless trivial
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| UNIF-01 | FAB button on all authenticated pages | Layout integration: add FAB component to AppSidebarLayout.vue; route to `/incidents/create` |
| UNIF-02 | 7 incident type cards filtered by role | TypeSelector.vue component; `allowedTypes` prop from controller based on user role |
| UNIF-03 | 5-step wizard progression | FormStepper.vue + IncidentForm.vue with currentStep ref and step transition |
| UNIF-04 | Shared fields render once | SharedFields.vue component; fields map to different column names per model (see Schema Mapping) |
| UNIF-05 | Type-specific fields render dynamically | 7 TypeFields sub-components with v-if on selectedType |
| UNIF-06 | Photo upload slots adapt per type | Existing PhotoUpload.vue with computed photoSlots based on selectedType |
| UNIF-07 | IncidentController + IncidentService route to correct table | Service pattern with typeMap config; model-specific payload mapping |
| UNIF-08 | IncidentFormRequest validates shared + type rules | Single FormRequest with `match()` on incident_type for conditional rules |
| UNIF-09 | Doc number pre-generated server-side | Existing DocumentNumberService.generate() called per allowed type; passed as Inertia prop |
| UNIF-10 | Redirect to module index with highlight | Flash `highlight` ID; highlight-pulse CSS animation on CCTV requests Index; ComingSoon pages for others |
| UNIF-11 | Changing type preserves shared, clears type-specific | Vue watcher on selectedType; clearTypeFields() preserves shared useForm fields |
| UNIF-12 | Ctrl/Cmd+N keyboard shortcut | Event listener in AppSidebarLayout.vue or AppLayout.vue |
| UNIF-13 | Step-level + field-level inline validation | Client-side validation function per step; server errors via Inertia useForm errors |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel Framework | v12 | Backend routing, validation, Eloquent ORM | Project foundation |
| Inertia.js (Laravel) | v2 | Server-side rendering bridge | Project standard; `useForm` for form submission |
| @inertiajs/vue3 | v2 | Vue 3 Inertia adapter | `useForm`, `router.visit`, `usePage` |
| Vue 3 | v3 | Frontend framework | Composition API with `<script setup>` |
| Tailwind CSS | v4 | Styling | Project standard; utility-first |
| lucide-vue-next | (installed) | Icons | Used throughout project for nav, buttons |
| Spatie MediaLibrary | (installed) | Photo storage | Already integrated in Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident models |
| Spatie Permission | (installed) | Role-based access | `hasRole()` checks on User model |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| shadcn-vue (Card) | (installed) | Card component | Type selector cards in Step 1 |
| DocumentNumberService | existing | Doc number generation | Pre-generate numbers for all allowed types |
| Wayfinder | v0 | Type-safe route generation | Frontend route imports for form submission and navigation |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Single useForm with all fields | Separate useForm per step | Single form simpler; null fields ignored by backend per type |
| Gate-based authorization | Middleware-only | Gate::authorize() allows per-type checks; matches Phase 4 pattern |
| Custom stepper | Third-party wizard library | No dependency needed; stepper is simple numbered circles + lines |

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      IncidentController.php        # create() + store() methods
    Requests/
      Incident/
        StoreIncidentRequest.php     # Shared + type-conditional validation
  Services/
    IncidentService.php              # store(), mapPayload(), preGenerateDocNumbers()
    DocumentNumberService.php        # Already exists; no changes needed
  Policies/
    IncidentPolicy.php               # create(User, string $type) for role checks

resources/js/
  pages/
    incidents/
      Create.vue                     # Inertia page component
  components/
    IncidentForm/
      IncidentForm.vue               # Root wizard with 5-step logic
      FormStepper.vue                # Step indicator circles + lines
      TypeSelector.vue               # Step 1: type cards
      SharedFields.vue               # Step 2: date, time, location, etc.
      PhotoStep.vue                  # Step 4: wraps existing PhotoUpload
      FormReview.vue                 # Step 5: read-only summary
      TypeFields/
        RequestFields.vue            # CCTV Request specific
        ViolationOvrFields.vue       # Violation w/ OVR specific
        ViolationNoOvrFields.vue     # Violation w/o OVR specific
        AccidentFields.vue           # Accident specific
        ApprehensionFields.vue       # Apprehension specific
        WasteFields.vue              # Waste Disposal specific
        ElectricalFields.vue         # Electrical specific
    FloatingActionButton.vue         # FAB pill button component
```

### Pattern 1: Single useForm with Polymorphic Submit
**What:** One `useForm()` instance holds ALL fields (shared + all type-specific). Backend ignores irrelevant null fields per type.
**When to use:** Always for this wizard. Preserves state across steps and type changes.
**Example:**
```typescript
// Source: Existing Phase 4 pattern + spec architecture
const form = useForm({
  incident_type: null,
  doc_number: null,
  // Shared fields
  date: new Date().toISOString().slice(0, 10),
  time: '',
  location: '',
  barangay_id: null,
  operator_id: null,
  notes: '',
  // All type-specific fields as nullable
  case_type: null,
  violation_type: null,
  // ... etc
  // Photo files
  photos: {} as Record<string, File | null>,
});
```

### Pattern 2: Service Layer with Type Map
**What:** `IncidentService` uses a configuration map to route data to the correct model and build the correct payload.
**When to use:** For the store() method. Avoids a giant switch/case in the controller.
**Example:**
```php
// Source: Spec Section 8 adapted to actual schema
protected array $typeMap = [
    'request'      => ['model' => CctvRequest::class,       'module' => 'cctv_request', 'suffix' => '',    'route' => 'cctv-requests.index'],
    'vio-ovr'      => ['model' => Violation::class,          'module' => 'violation',    'suffix' => '-A',  'route' => 'violations.index'],
    'vio-no-ovr'   => ['model' => Violation::class,          'module' => 'violation',    'suffix' => '',    'route' => 'violations.index'],
    'accident'     => ['model' => Accident::class,           'module' => 'accident',     'suffix' => '-MA', 'route' => 'accidents.index'],
    'apprehension' => ['model' => Apprehension::class,       'module' => 'apprehension', 'suffix' => '-R',  'route' => 'apprehensions.index'],
    'waste'        => ['model' => WasteDisposal::class,      'module' => 'waste_disposal','suffix' => '',   'route' => 'waste-disposals.index'],
    'electrical'   => ['model' => ElectricalIncident::class, 'module' => 'electrical',   'suffix' => '-E',  'route' => 'electrical-incidents.index'],
];
```

### Pattern 3: Gate::authorize() for Per-Type Access Control
**What:** Use `Gate::authorize('create-incident', $type)` in the controller, backed by a registered gate (not a model-bound policy since there's no single model).
**When to use:** In `IncidentController@store` to enforce role-based type restrictions.
**Example:**
```php
// Gate registration in AppServiceProvider or AuthServiceProvider
Gate::define('create-incident', function (User $user, string $type) {
    $enforcerTypes = ['vio-ovr', 'vio-no-ovr', 'apprehension'];
    if ($user->hasRole('enforcer')) {
        return in_array($type, $enforcerTypes);
    }
    return $user->hasRole('admin') || $user->hasRole('operator');
});
```

### Anti-Patterns to Avoid
- **Separate forms per type:** Would require duplicating shared field components 7 times and lose state on type change.
- **Client-side role checking:** Always filter types server-side via `allowedTypes` prop. Client only renders what server says is allowed.
- **Direct DB::table() in controller:** Use the IncidentService layer. Keep the controller thin per Laravel convention.
- **Building doc numbers on form submit:** Pre-generate on page load per the spec. The displayed doc number should match what gets saved.

## Critical Schema-vs-Spec Mismatches

**Confidence: HIGH** -- verified directly against migration files and model fillable arrays.

These discrepancies between `docs/unified_entry_form_spec.md` and the actual database schema MUST be handled in implementation:

| Spec Field | Actual Schema | Resolution |
|------------|--------------|------------|
| `time` (shared) | **No column exists** on any table | Either: (a) add migrations to add `time` column to all 6 tables, or (b) drop `time` from the form. Recommendation: **add migrations** since spec explicitly requires it. |
| `notes` (shared) | **No column exists** except `remarks` on `cctv_requests` | Map `notes` -> `remarks` for CCTV, and **add `notes` text column** to violations, accidents, apprehensions, waste_disposals, electrical_incidents via migration. |
| `ctpmo_name` on violations | Actual column: `enforcer_name` | Map the form field `ctpmo_name` -> `enforcer_name` in the IncidentService payload for `vio-ovr` type. |
| `received_by` on cctv_requests | Actual column: `requesting_party` | The spec says "Received By (MO)" but cctv_requests has `requesting_party`. Map accordingly. |
| `received_date` on cctv_requests | Actual column: `request_date` | Map `date` -> `request_date` for CCTV type. |
| `vehicles` on accidents | Actual column: `vehicles_involved` | Map `vehicles` -> `vehicles_involved` in payload. |
| `vehicle_type` on apprehensions | **No column exists** | Spec says optional. Either add migration or drop field. Recommendation: **add migration** for consistency with violations. |
| `cleanup_datetime` on waste | Actual column: `cleanup_at` (timestamp) | Map `cleanup_datetime` -> `cleanup_at`. |
| `cenro_notes` on waste | Spec calls it `ticket_number` | Map `ticket_number` -> separate field or use `cenro_notes`. Verify with user intent. |
| `result_date` on cctv_requests | **No column exists** | The spec mentions it but the table has no such column. Skip or add migration. |
| `csp_number` on cctv_requests | Exists but admin-only | Set to null on create since CSP is issued on approval. |
| `outcome` on violations (no OVR) | Column exists: `enum('Resolved','Unresolved','Pending')` | Spec uses lowercase (`resolved`); actual enum is TitleCase. Use ViolationOutcome enum values. |

### Recommended Migrations

Add a new migration for Phase 5 that adds missing columns:

```php
// Add shared fields not yet in module tables
Schema::table('violations', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('violation_date'));
Schema::table('violations', fn (Blueprint $table) => $table->text('notes')->nullable()->after('outcome'));
Schema::table('accidents', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('accident_date'));
Schema::table('accidents', fn (Blueprint $table) => $table->text('notes')->nullable()->after('ovr_number'));
Schema::table('apprehensions', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('apprehension_date'));
Schema::table('apprehensions', fn (Blueprint $table) => $table->text('notes')->nullable()->after('ctpmo_name'));
Schema::table('apprehensions', fn (Blueprint $table) => $table->string('vehicle_type', 100)->nullable()->after('violation_type'));
Schema::table('waste_disposals', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('incident_date'));
Schema::table('waste_disposals', fn (Blueprint $table) => $table->text('notes')->nullable()->after('cenro_notes'));
Schema::table('electrical_incidents', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('incident_date'));
Schema::table('electrical_incidents', fn (Blueprint $table) => $table->text('notes')->nullable()->after('action_taken'));
Schema::table('cctv_requests', fn (Blueprint $table) => $table->string('time', 10)->nullable()->after('request_date'));
// cctv_requests already has 'remarks' which maps to 'notes'
```

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Document numbers | Custom counter logic | Existing `DocumentNumberService` | Already has DB-level locking, tested, handles race conditions |
| Photo upload UI | Custom file input + preview | Existing `PhotoUpload.vue` component | Already handles drag-drop, validation, thumbnails, slot-based uploads |
| Form validation display | Custom error rendering | Existing `FormField`, `FormSelect` etc. with `:error` prop | Already show inline errors with red border + message |
| Discard confirmation | Custom dialog | Existing `ConfirmDialog.vue` | Already tested, matches app styling |
| Role-based access | Manual if/else chains | Spatie Permission `hasRole()` | Already integrated in User model |
| Photo storage | Manual file system ops | Spatie MediaLibrary `addMedia()` | Already configured on all media-holding models with collections |

**Key insight:** Models already use Spatie MediaLibrary (`InteractsWithMedia` trait) with named collections (e.g., `photo_before`, `photo_after`, `ovr_photo`). Photos should be added via `$model->addMedia($file)->toMediaCollection('collection_name')`, NOT via direct `Storage::put()`. The spec's `handlePhotos` example using `Storage::disk('public')` is WRONG for this codebase.

## Common Pitfalls

### Pitfall 1: Doc Number Race Condition on Pre-generation
**What goes wrong:** Pre-generating doc numbers on page load reserves sequence numbers. If user abandons the form, that number is "wasted" (gap in sequence).
**Why it happens:** DocumentNumberService increments the counter on `generate()`, not on record save.
**How to avoid:** Accept gaps as inevitable (the spec explicitly calls for pre-generation). Alternatively, generate the doc number only at submit time -- but the spec says "displayed read-only" in the form, so pre-generation is required. Consider: pre-generate is a display-only preview, and the actual doc_number is generated at save time. This avoids gaps while showing the user what number to expect.
**Warning signs:** Sequence gaps in production doc numbers.

### Pitfall 2: Photo Upload with useForm POST
**What goes wrong:** `useForm.post()` with files requires `forceFormData: true` to send as multipart/form-data. Without it, files silently don't upload.
**Why it happens:** Inertia's useForm defaults to JSON encoding unless files are present and forceFormData is set.
**How to avoid:** When the form has File objects, Inertia automatically detects and uses FormData. However, if photos are nested in an object (e.g., `photos: { before: File }`), this detection may fail. Use flat keys like `photo_before`, `photo_after`, `photo_ovr` instead of nested objects. Or manually use `router.post()` with a FormData instance.
**Warning signs:** POST succeeds but no photos saved; empty media collections on the record.

### Pitfall 3: Spatie MediaLibrary Single File Collections
**What goes wrong:** Calling `addMedia()->toMediaCollection('photo_before')` on a `singleFile()` collection replaces the previous file. If testing, the second upload in the same test overwrites the first.
**Why it happens:** `singleFile()` is designed to keep only one file per collection.
**How to avoid:** This is actually correct behavior for this use case. Each photo slot maps to one MediaLibrary collection. Just be aware in tests.
**Warning signs:** Media count assertions failing.

### Pitfall 4: CctvRequest Has No MediaLibrary
**What goes wrong:** Attempting `$cctvRequest->addMedia()` throws because CctvRequest does NOT implement `HasMedia` or use `InteractsWithMedia`.
**Why it happens:** CctvRequest model was built before media support was decided. Only Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident have it.
**How to avoid:** For Phase 5, either: (a) add `HasMedia`/`InteractsWithMedia` to CctvRequest with a `scene_photo` collection, or (b) skip photo upload for CCTV Request type (spec says scene photo is optional). Recommendation: add MediaLibrary to CctvRequest for consistency.
**Warning signs:** `Call to undefined method addMedia()` exception.

### Pitfall 5: Violation enforcer_name vs ctpmo_name
**What goes wrong:** Using `ctpmo_name` key in the payload for violations causes a mass assignment error or the value is silently dropped.
**Why it happens:** The spec uses `ctpmo_name` but the violations table column and model fillable use `enforcer_name`.
**How to avoid:** The `IncidentService::mapPayload()` must map `ctpmo_name` from the form to `enforcer_name` for `vio-ovr` violations. Apprehensions correctly use `ctpmo_name`.
**Warning signs:** enforcer_name always null on violation records.

### Pitfall 6: Redirect Route Names Don't Exist Yet
**What goes wrong:** Redirecting to `violations.ovr.index` or sub-routes that don't exist throws `Route not found` exception.
**Why it happens:** Current routes use `violations.index` (generic), not separate OVR/no-OVR routes. Module index pages are Phases 6-8.
**How to avoid:** Use the actual registered route names from `routes/web.php`: `violations.index`, `accidents.index`, `apprehensions.index`, `waste-disposals.index`, `electrical-incidents.index`. All currently point to ComingSoon placeholder pages.
**Warning signs:** `Route [violations.ovr.index] not defined` exception.

### Pitfall 7: Outcome Enum Case Mismatch
**What goes wrong:** Form sends `resolved` (lowercase) but the database enum column is `Resolved` (TitleCase). Insert fails with constraint violation.
**Why it happens:** Spec uses lowercase but migration uses TitleCase enum values matching the `ViolationOutcome` PHP enum.
**How to avoid:** Use the `ViolationOutcome` enum values in validation rules and ensure the frontend sends TitleCase values matching the enum (`Resolved`, `Unresolved`, `Pending`).
**Warning signs:** Database constraint violation on insert.

## Code Examples

### IncidentController create() method
```php
// Adapted from spec Section 8 using actual project patterns
public function create(): Response
{
    $allowedTypes = $this->getAllowedTypes(auth()->user());

    return Inertia::render('incidents/Create', [
        'operators' => Operator::query()
            ->where('is_active', true)
            ->select(['id', 'name', 'team'])
            ->orderBy('name')
            ->get(),
        'barangays' => Barangay::query()
            ->where('is_active', true)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get(),
        'docNumbers' => $this->service->preGenerateDocNumbers($allowedTypes),
        'allowedTypes' => $allowedTypes,
        'caseTypes' => CctvRequest::CASE_TYPES,
    ]);
}
```

### Inertia page component pattern
```vue
<!-- Source: Phase 4 CctvRequest Index.vue pattern -->
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import IncidentForm from '@/components/IncidentForm/IncidentForm.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    docNumbers: Record<string, string>;
    allowedTypes: string[];
    caseTypes: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Log Incident', href: '/incidents/create' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Log Incident" />
        <div class="mx-auto max-w-4xl p-4">
            <IncidentForm v-bind="props" />
        </div>
    </AppLayout>
</template>
```

### MediaLibrary photo handling in service
```php
// Source: Existing model registerMediaCollections() patterns
private function handlePhotos(Model $record, string $type, array $photos): void
{
    $slotMap = [
        'request'      => ['scene' => 'scene_photo'],
        'vio-ovr'      => ['before' => 'photo_before', 'after' => 'photo_after', 'ovr' => 'ovr_photo'],
        'vio-no-ovr'   => ['before' => 'photo_before', 'after' => 'photo_after'],
        'accident'     => ['scene' => 'photo'],
        'apprehension' => ['scene' => 'apprehension_photo', 'ovr' => 'ovr_photo'],
        'waste'        => ['before' => 'photo_before', 'after' => 'photo_after'],
        'electrical'   => ['scene' => 'photo'],
    ];

    $collections = $slotMap[$type] ?? [];

    foreach ($photos as $slotKey => $file) {
        if ($file && isset($collections[$slotKey])) {
            $record->addMedia($file)->toMediaCollection($collections[$slotKey]);
        }
    }
}
```

### FAB Button Component
```vue
<!-- FloatingActionButton.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

function navigate() {
    router.visit('/incidents/create');
}
</script>

<template>
    <button
        class="fixed right-7 bottom-7 z-50 flex items-center gap-2 rounded-full bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg transition-all hover:bg-blue-700 hover:shadow-xl"
        @click="navigate"
    >
        <Plus class="size-5" />
        <span>Log Incident</span>
    </button>
</template>
```

### Keyboard shortcut in layout
```typescript
// In AppSidebarLayout.vue or AppLayout.vue setup
import { onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

function handleKeydown(e: KeyboardEvent) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'n') {
        e.preventDefault();
        router.visit('/incidents/create');
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
```

## Actual Model Field Mapping

**Confidence: HIGH** -- verified against migration files and model $fillable arrays.

This is the authoritative mapping from unified form fields to actual database columns per model:

### Shared Fields -> Model Columns

| Form Field | CctvRequest | Violation | Accident | Apprehension | WasteDisposal | ElectricalIncident |
|-----------|-------------|-----------|----------|--------------|---------------|-------------------|
| `date` | `request_date` | `violation_date` | `accident_date` | `apprehension_date` | `incident_date` | `incident_date` |
| `time` | `time` * | `time` * | `time` * | `time` * | `time` * | `time` * |
| `location` | `location` | `location` | `location` | `location` | `location` | `location` |
| `barangay_id` | `barangay_id` | `barangay_id` | `barangay_id` | `barangay_id` | `barangay_id` | `barangay_id` |
| `operator_id` | `operator_id` | `operator_id` | `operator_id` | `operator_id` | `operator_id` | `operator_id` |
| `notes` | `remarks` | `notes` * | `notes` * | `notes` * | `notes` * | `notes` * |

`*` = Requires new migration column

### Type-Specific Fields -> Model Columns

| Form Field | Target Model | Target Column | Notes |
|-----------|-------------|---------------|-------|
| `case_type` | CctvRequest | `case_type` | Direct map |
| `case_type_other` | CctvRequest | `case_type_other` | Direct map |
| `requesting_party` | CctvRequest | `requesting_party` | Spec calls this `received_by` but column is `requesting_party` |
| `result` | CctvRequest | `result` | Direct map; default PENDING |
| `result_remarks` | CctvRequest | `remarks` | Maps to same `remarks` column as `notes` -- or needs separate column |
| `violation_type` | Violation, Apprehension | `violation_type` | Direct map |
| `vehicle_type` | Violation | `vehicle_type` | Direct map; Apprehension needs migration |
| `plate_number` | Violation, Apprehension | `plate_number` | Direct map |
| `ctpmo_name` | Apprehension | `ctpmo_name` | Direct map |
| `ctpmo_name` (vio) | Violation | `enforcer_name` | MISMATCH: form `ctpmo_name` -> column `enforcer_name` |
| `has_ovr` | Violation | `has_ovr` | Boolean; set automatically per type |
| `ovr_number` | Violation, Apprehension | `ovr_number` | Direct map |
| `action_taken` | Violation (no OVR), WasteDisposal, ElectricalIncident | `action_taken` | Direct map |
| `outcome` | Violation (no OVR) | `outcome` | Use TitleCase: `Resolved`, `Unresolved`, `Pending` |
| `party_type` | Accident | `party_type` | Use TitleCase: `Individual`, `Pedestrian`, `Passenger` |
| `vehicles` | Accident | `vehicles_involved` | MISMATCH: form `vehicles` -> column `vehicles_involved` |
| `cleanup_datetime` | WasteDisposal | `cleanup_at` | MISMATCH: form key -> column name |
| `cenro_notes` | WasteDisposal | `cenro_notes` | Direct map |

### Photo Slot -> MediaLibrary Collection Mapping

| Type | Slot Key | Collection Name | Model |
|------|----------|----------------|-------|
| CCTV Request | `scene` | `scene_photo` * | CctvRequest * |
| Vio w/ OVR | `before` | `photo_before` | Violation |
| Vio w/ OVR | `after` | `photo_after` | Violation |
| Vio w/ OVR | `ovr` | `ovr_photo` | Violation |
| Vio w/o OVR | `before` | `photo_before` | Violation |
| Vio w/o OVR | `after` | `photo_after` | Violation |
| Accident | `scene` | `photo` | Accident |
| Accident | `ovr` | `ovr_photo` | Accident |
| Apprehension | `scene` | `apprehension_photo` | Apprehension |
| Apprehension | `ovr` | `ovr_photo` | Apprehension |
| Waste | `before` | `photo_before` | WasteDisposal |
| Waste | `after` | `photo_after` | WasteDisposal |
| Electrical | `scene` | `photo` | ElectricalIncident |

`*` = CctvRequest needs `HasMedia` + `InteractsWithMedia` + `registerMediaCollections()` added

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Separate create pages per module | Unified form with type router | Phase 5 (new) | Single entry point reduces cognitive load |
| `Storage::put()` for photos | Spatie MediaLibrary collections | Phase 1 | Use `addMedia()->toMediaCollection()` not raw storage |
| `$this->authorize()` | `Gate::authorize()` | Phase 4 (Laravel 12) | Base Controller lacks AuthorizesRequests trait |
| `$casts` property | `casts()` method | Laravel 11+ | All models use `casts()` method already |

## Route Names (Existing)

**Confidence: HIGH** -- verified from `routes/web.php`.

| Type | Redirect Route Name | URL | Page Status |
|------|-------------------|-----|-------------|
| request | `cctv-requests.index` | `/cctv-requests` | Functional (Phase 4) |
| vio-ovr | `violations.index` | `/violations` | ComingSoon placeholder |
| vio-no-ovr | `violations.index` | `/violations` | ComingSoon placeholder |
| accident | `accidents.index` | `/accidents` | ComingSoon placeholder |
| apprehension | `apprehensions.index` | `/apprehensions` | ComingSoon placeholder |
| waste | `waste-disposals.index` | `/waste-disposals` | ComingSoon placeholder |
| electrical | `electrical-incidents.index` | `/electrical-incidents` | ComingSoon placeholder |

Note: The highlight-pulse animation only needs to work on `cctv-requests/Index.vue` for now. Other module index pages are placeholder ComingSoon pages (Phases 6-8). The flash `highlight` data should still be sent so it works when those pages are built.

## Open Questions

1. **Time field: Add or skip?**
   - What we know: The spec lists `time` as a required shared field. No table has a `time` column.
   - What's unclear: Was `time` intentionally omitted from the original schema, or was it a gap?
   - Recommendation: Add `time` column to all tables via migration. The spec is explicit and it provides operational value (knowing when an incident occurred).

2. **Notes vs Remarks semantic overlap for CCTV Requests**
   - What we know: `cctv_requests` has `remarks` column. Spec has both `notes` (shared) and `result_remarks` (type-specific).
   - What's unclear: Should `notes` map to `remarks`? Should `result_remarks` be a separate column?
   - Recommendation: Map `notes` -> `remarks` for CCTV type. Skip `result_remarks` as a separate field in the unified form since CCTV result details are typically added during the approval workflow (Phase 4), not at initial creation.

3. **Doc number pre-generation vs generation at save**
   - What we know: Spec says pre-generate and show read-only. This causes sequence gaps if form is abandoned.
   - What's unclear: Are sequence gaps acceptable?
   - Recommendation: Pre-generate for display only (do NOT call `DocumentNumberService.generate()` at page load). Generate the actual permanent doc number at save time. Display a "preview" doc number that may differ slightly if another user creates a record between page load and save. Or accept gaps per the spec's explicit design.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=IncidentTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| UNIF-01 | FAB button renders on authenticated pages | feature | `php artisan test --compact --filter=IncidentFormTest` | Wave 0 |
| UNIF-02 | Type cards filtered by role | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-03 | 5-step form submission | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-04 | Shared fields saved correctly | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-05 | Type-specific fields render per type | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-06 | Photos saved to correct media collections | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-07 | Submit routes to correct table per type | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-08 | Validation rejects invalid data per type | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-09 | Doc number generated with correct suffix | unit | `php artisan test --compact --filter=DocumentNumberServiceTest` | Existing (extend) |
| UNIF-10 | Redirect to correct module page with highlight flash | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |
| UNIF-11 | Type change behavior | manual-only | N/A (frontend-only state management) | N/A |
| UNIF-12 | Ctrl/Cmd+N shortcut | manual-only | N/A (browser keyboard event) | N/A |
| UNIF-13 | Step-level validation | feature | `php artisan test --compact --filter=IncidentTest` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=IncidentTest`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/IncidentTest.php` -- covers UNIF-01 through UNIF-10, UNIF-13
- [ ] Migration for missing columns (`time`, `notes`, `vehicle_type` on apprehensions)
- [ ] Update model `$fillable` arrays with new columns
- [ ] Add `HasMedia`/`InteractsWithMedia` to CctvRequest model

## Sources

### Primary (HIGH confidence)
- Existing codebase: all models, migrations, controllers, components verified via direct file reads
- `docs/unified_entry_form_spec.md` -- comprehensive spec with field matrix, validation rules, component architecture
- `.planning/phases/05-unified-incident-entry-form/05-CONTEXT.md` -- user decisions and constraints

### Secondary (MEDIUM confidence)
- Spec code examples -- conceptually correct but use idealized field names that don't match actual schema

### Tertiary (LOW confidence)
- None

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all libraries already installed and in use
- Architecture: HIGH - follows established Phase 4 patterns; schema verified against actual migrations
- Pitfalls: HIGH - identified via direct codebase analysis, not hypothetical
- Schema mapping: HIGH - every column verified against migration files and model $fillable

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable; all dependencies are locked versions)
