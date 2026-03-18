# Phase 24: Dynamic Incident Form - Research

**Researched:** 2026-03-18
**Domain:** Schema-driven dynamic form rendering (Vue 3 + Inertia v2 + Laravel 12)
**Confidence:** HIGH

## Summary

Phase 24 replaces the hardcoded 5-step incident form (7 TypeField components, hardcoded TypeSelector, fixed photo slots, match-statement validation) with a schema-driven dynamic form that reads field definitions from the `field_schema` JSON stored on `IncidentType`. The existing codebase provides a strong foundation: the Incident model, IncidentType/IncidentCategory models, FieldSchemaValidator, DocumentNumberService, and all reusable form input components (FormField, FormSelect, FormCombobox, FormTextarea, FormDateInput, PhotoUpload, Checkbox) are already built. The 7 existing incident types are seeded with complete field_schema definitions.

The primary work is: (1) a new DynamicTypeSelector component with category grouping, (2) a DynamicFieldRenderer that maps field_schema types to existing form components, (3) a new FormRequest that generates Laravel validation rules from field_schema at runtime, (4) a new controller method and service method to store incidents in the unified `incidents` table with `custom_fields` JSON, and (5) adapting the stepper, photo step, and review step to work dynamically. The existing IncidentForm.vue is replaced entirely, not refactored.

**Primary recommendation:** Build 4 new Vue components (DynamicTypeSelector, DynamicFields, DynamicFieldRenderer, DynamicFormReview), one new FormRequest (StoreDynamicIncidentRequest), one new service method on a new DynamicIncidentService, and modify the existing IncidentController to serve the dynamic form. Reuse all existing form input components without modification.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Type Selector: Grouped cards layout with category headers (icon + name + color accent), type cards nested below, 3-column grid desktop, collapsible accordion mobile
- Category headers get border-l-4 and bg-50 tint using admin-configured Tailwind color; type card icons use category color
- Selected type card uses standard blue border + ring (not category color)
- 4-step wizard: Type -> Info -> Details -> Submit (with step skip logic)
- Step 2 (Info): Same SharedFields.vue structure (date, time, location, barangay, operator, notes, reporter info)
- Step 3 (Details): Dynamic custom fields from field_schema (non-photo only), skipped if zero non-photo fields
- Step 4 (Submit): Photo uploads (photo-type fields from schema) + review summary + submit button
- Smart 2-column grid for fields: textarea spans full width, short fields in 2-col grid
- Client-side validation reads required flag from field_schema, same error banner pattern
- Phase 24 replaces existing incident form entirely at /incidents/create
- New form stores to unified Incident model (incidents table with custom_fields JSON)
- Old listing pages remain functional for historical data; old sidebar links stay until Phase 25
- After submit, redirect to Dashboard with success toast
- Ticket creation preserved: reporter info section stays, tickets morph to Incident model
- Controller passes categories with nested active types (including field_schema), operators, barangays, sourceTypeOptions
- No hardcoded reference data lists -- all options come from field_schema
- Document number generated via DocumentNumberService.generateForType(IncidentType) on backend
- Enforcer auto-fill via explicit `auto_fill_enforcer: true` flag in field_schema
- Review step: "Incident Info" + "[Type Name] Details" sections with Edit buttons

### Claude's Discretion
- Dynamic field renderer component architecture (single component vs per-type renderers)
- Server-side validation rule generation from field_schema
- Backend service structure for storing to Incident model
- FormRequest class design for dynamic validation
- How to handle document number pre-generation for dynamic types
- Photo upload component adaptation for dynamic slots
- Exact error message wording for validation failures
- Test strategy and coverage scope

### Deferred Ideas (OUT OF SCOPE)
- Dynamic sidebar navigation from database categories -- Phase 25
- Dynamic listing pages for unified incidents -- Phase 25
- Dashboard analytics adaptation for unified Incident model -- Phase 26
- Report export adaptation for dynamic fields -- Phase 26
- Data migration from 7 tables to unified table -- Phase 27
- Old form/controller/service cleanup -- Phase 27
- Conditional field visibility (depends_on) -- Future Requirement FIELD-06
- Field-level help text and placeholders -- Future Requirement FIELD-08
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| FORM-01 | Incident form renders fields dynamically from type's field schema instead of hardcoded components | DynamicFieldRenderer maps 8 schema types to existing form components; DynamicFields orchestrates layout in 2-col grid |
| FORM-02 | Server-side validation rules are generated dynamically from field schema definitions | StoreDynamicIncidentRequest loads IncidentType from DB, iterates field_schema to build Laravel validation rules per field type |
| FORM-03 | Type selector displays categories and types from database with icons and colors | DynamicTypeSelector receives categories with nested types from controller, uses DynamicIcon + colorClasses/iconColorClasses maps |
| FORM-04 | Photo upload slots are configurable per incident type via field schema | Photo fields extracted from field_schema (type === 'photo'), passed to existing PhotoUpload component as dynamic slots |
</phase_requirements>

## Standard Stack

### Core (Already Installed)
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Vue 3 | v3 | Frontend framework | Project standard |
| @inertiajs/vue3 | v2 | SPA bridge (useForm, router) | Project standard |
| Laravel | v12 | Backend framework | Project standard |
| Tailwind CSS | v4 | Styling | Project standard |
| lucide-vue-next | installed | Icons (via DynamicIcon.vue) | Project standard |
| reka-ui | installed | Checkbox, Collapsible primitives (via shadcn-vue) | Project standard |
| Spatie MediaLibrary | installed | Photo uploads on Incident model | Project standard |
| Spatie ActivityLog | installed | Audit logging on Incident model | Project standard |

### Supporting (Already Available)
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| vue-sonner | installed | Toast notifications | Success toast after redirect |
| @vueuse/core | installed | Reactive utilities | reactiveOmit in Checkbox |

### No New Dependencies Required
This phase requires zero new npm or composer packages. Everything needed is already installed.

## Architecture Patterns

### Recommended Component Structure
```
resources/js/components/IncidentForm/
  IncidentForm.vue          # REPLACE: New 4-step dynamic wizard (entry point)
  FormStepper.vue           # MODIFY: Accept dynamic steps array instead of fixed 5
  SharedFields.vue          # REUSE: Unchanged
  DynamicTypeSelector.vue   # NEW: Category-grouped type cards
  DynamicFields.vue         # NEW: Renders non-photo fields from schema in 2-col grid
  DynamicFieldRenderer.vue  # NEW: Single field -> component switch
  DynamicFormReview.vue     # NEW: Schema-driven review display
  PhotoStep.vue             # MODIFY: Accept dynamic photo slots from schema
  types.ts                  # REPLACE: New type definitions for dynamic form
```

### Pattern 1: Dynamic Field Renderer (Single Switch Component)
**What:** One `DynamicFieldRenderer.vue` component that receives a single field_schema entry and renders the correct form input component.
**When to use:** Every custom field in step 3.
**Recommendation:** Use a single switch component, NOT per-type renderer components. The 8 field types map cleanly to existing components with minimal branching.

```typescript
// DynamicFieldRenderer.vue - maps schema type to component
// Field schema entry interface:
interface FieldSchemaEntry {
  key: string;
  type: 'text' | 'textarea' | 'number' | 'select' | 'combobox' | 'date' | 'checkbox' | 'photo';
  label: string;
  required: boolean;
  sort_order: number;
  options?: string[];
  allow_custom?: boolean;
  auto_fill_enforcer?: boolean;
}

// Component mapping:
// text     -> FormField (type="text")
// number   -> FormField (type="number")
// textarea -> FormTextarea
// select   -> FormSelect (options mapped to {value, label} format)
// combobox -> FormCombobox (options as string[], allow_custom)
// date     -> FormDateInput
// checkbox -> Checkbox + Label (reka-ui pattern: :model-value / @update:model-value)
// photo    -> NOT rendered here (extracted to photo step)
```

### Pattern 2: Dynamic Validation Rule Generation (Server-Side)
**What:** A FormRequest that loads the IncidentType from the database, iterates its field_schema, and builds Laravel validation rules dynamically.
**When to use:** POST /incidents store endpoint.

```php
// StoreDynamicIncidentRequest.php
// Step 1: Validate incident_type_id exists and is active
// Step 2: Load IncidentType with field_schema
// Step 3: Build rules from schema:
//   text     -> ['nullable|required', 'string', 'max:500']
//   textarea -> ['nullable|required', 'string', 'max:5000']
//   number   -> ['nullable|required', 'numeric']
//   select   -> ['nullable|required', 'string', 'in:option1,option2,...']
//   combobox -> ['nullable|required', 'string', 'max:200'] (allow_custom means no 'in' rule)
//   date     -> ['nullable|required', 'date']
//   checkbox -> ['nullable', 'boolean']
//   photo    -> ['nullable|required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']
```

### Pattern 3: useForm with Dynamic custom_fields
**What:** The Inertia useForm manages a flat object where custom fields are keyed as `custom_fields.{key}` and photos as `photos.{key}`.
**When to use:** Form state management in the new IncidentForm.vue.

```typescript
// Form data shape for dynamic form:
interface DynamicIncidentFormData {
  incident_type_id: number | null;
  doc_number: string | null;
  // Shared fields (columns on incidents table)
  date: string;
  time: string;
  location: string;
  barangay_id: string | null;
  operator_id: string | null;
  notes: string;
  // Reporter fields
  source_type: string | null;
  reporter_name: string | null;
  reporter_phone: string | null;
  // Dynamic custom fields (keyed by field schema key)
  custom_fields: Record<string, string | boolean | null>;
  // Dynamic photo fields (keyed by field schema key)
  photos: Record<string, File | null>;
}
```

### Pattern 4: Authorization Gate Update
**What:** The existing `create-incident` gate checks hardcoded type slugs. It needs to be updated to check `allowed_roles` from the database IncidentType model.
**When to use:** Both the controller `create()` (for filtering visible types) and the FormRequest `authorize()`.

```php
// Current gate (hardcoded):
Gate::define('create-incident', function (User $user, string $type) { ... });

// New gate approach:
// Option A: Load IncidentType by ID, check allowed_roles
// Option B: Keep gate but accept IncidentType model or ID
Gate::define('create-incident', function (User $user, IncidentType $type) {
    if ($user->hasRole('viewer')) return false;
    $userRoles = $user->getRoleNames()->toArray();
    return count(array_intersect($userRoles, $type->allowed_roles ?? [])) > 0;
});
```

### Pattern 5: Document Number Generation (On Submit, Not Pre-Generation)
**What:** The current form pre-generates doc numbers for all types on page load (wastes numbers for unselected types). The dynamic form should generate the doc number at submit time, not pre-generation.
**When to use:** The new store flow.

```php
// Current approach (wasteful -- pre-generates for ALL types):
'docNumbers' => $this->service->preGenerateDocNumbers($allowedTypes)

// New approach (generate at submit time):
// In the service/controller store method:
$docNumber = $documentNumberService->generateForType($incidentType);
// No doc number passed to frontend; generated server-side atomically
// Frontend can show "Auto-generated" in the doc number display field
```

**Alternative:** If the user expects to see the doc number in the review step before submit, generate it via an AJAX call when the type is selected (lazy, one at a time). The CONTEXT.md says "Controller passes ... categories with nested active types" but does NOT mention pre-generating doc numbers for all types. Given the dynamic nature (potentially dozens of types), server-side generation at submit time is cleaner.

### Pattern 6: Storing to Unified Incident Model
**What:** A new service method that creates an Incident record with shared columns + custom_fields JSON, then handles photos via MediaLibrary.

```php
// DynamicIncidentService.php (or method on existing IncidentService)
public function store(array $validated, IncidentType $type, User $user): array
{
    return DB::transaction(function () use ($validated, $type, $user) {
        $docNumber = $this->documentNumberService->generateForType($type);

        $incident = Incident::create([
            'incident_type_id' => $type->id,
            'doc_number' => $docNumber,
            'date' => $validated['date'],
            'time' => $validated['time'] ?? null,
            'location' => $validated['location'],
            'barangay_id' => $validated['barangay_id'] ?? null,
            'operator_id' => $validated['operator_id'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => $user->id,
            'custom_fields' => $validated['custom_fields'] ?? [],
        ]);

        // Handle photos: iterate photo-type fields from schema
        $photoFields = collect($type->field_schema)
            ->filter(fn ($f) => $f['type'] === 'photo');

        foreach ($photoFields as $field) {
            if (isset($validated['photos'][$field['key']])) {
                $incident->addMedia($validated['photos'][$field['key']])
                    ->withCustomProperties(['slot' => $field['key']])
                    ->toMediaCollection('photos');
            }
        }

        // Handle ticket creation if reporter info present
        $ticket = null;
        if (!empty($validated['source_type'])) {
            $ticket = $this->ticketService->create($incident, [
                'source_type' => $validated['source_type'],
                'reporter_name' => $validated['reporter_name'] ?? null,
                'reporter_phone' => $validated['reporter_phone'] ?? null,
            ], $user);
        }

        return [$incident, $ticket];
    });
}
```

### Anti-Patterns to Avoid
- **Hardcoded type checks in the new form:** The entire point is to eliminate `if (type === 'request')` branches. The only exception is the `auto_fill_enforcer` flag which is schema-driven.
- **Pre-generating doc numbers for all types:** With dynamic types, this wastes numbers. Generate at submit time.
- **Building a mini form-builder DSL:** The field_schema format is already defined (Phase 21). Do not invent new meta-properties beyond what exists.
- **Dynamic CSS class generation:** Use static class maps for Tailwind v4 JIT (established Phase 22 pattern). Never interpolate color names in class strings.
- **Modifying existing form components:** FormField, FormSelect, FormCombobox, FormTextarea, FormDateInput, PhotoUpload all work as-is. Do NOT modify them.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Searchable dropdown | Custom autocomplete | FormCombobox.vue | Already handles search, selection, custom input |
| File upload with preview | Custom uploader | PhotoUpload.vue | Already handles drag-drop, preview, validation, multiple slots |
| Collapsible sections | Custom accordion | shadcn-vue Collapsible (reka-ui) | Already installed, handles aria-expanded |
| Dynamic Lucide icons | Manual icon imports | DynamicIcon.vue | Already resolves icon names from lucide-vue-next star import |
| Form state management | Custom reactive state | Inertia useForm | Handles processing, errors, isDirty, forceFormData |
| Schema validation | Custom JSON validator | FieldSchemaValidator service | Already validates all 8 field types |

**Key insight:** The existing component library maps 1:1 to field_schema types. No new form input components are needed.

## Common Pitfalls

### Pitfall 1: Tailwind v4 JIT Dynamic Class Names
**What goes wrong:** Interpolating color names like `` text-${color}-600 `` produces classes Tailwind never scans, so they're missing from the build output.
**Why it happens:** Tailwind v4 JIT generates CSS at build time by scanning for complete class strings in source code.
**How to avoid:** Use static class maps (established pattern from Phase 22 ColorPicker):
```typescript
const iconColorClasses: Record<string, string> = {
    red: 'text-red-600',
    orange: 'text-orange-600',
    // ... all 12 colors
};
```
**Warning signs:** Colors appearing correct in dev (HMR) but missing in production build.

### Pitfall 2: FormSelect Options Format Mismatch
**What goes wrong:** field_schema stores options as a flat string array `['Option1', 'Option2']`, but FormSelect expects `{value: string, label: string}[]`.
**Why it happens:** The schema format was designed for simplicity; the component expects richer objects.
**How to avoid:** Map in DynamicFieldRenderer: `field.options.map(o => ({ value: o, label: o }))`.
**Warning signs:** Empty dropdown or "undefined" displayed in select options.

### Pitfall 3: useForm forceFormData with Nested Objects
**What goes wrong:** Inertia's `forceFormData: true` converts nested objects to FormData format. The keys become `custom_fields[key]` and `photos[key]` which need proper server-side handling.
**Why it happens:** FormData doesn't natively support nested JSON objects. Inertia flattens them.
**How to avoid:** On the Laravel side, the request will receive `custom_fields` as an associative array (Laravel automatically handles dot-notation FormData keys). Test this early to confirm the data shape.
**Warning signs:** `custom_fields` arriving as `null` or malformed on the server.

### Pitfall 4: Checkbox Value Type Mismatch
**What goes wrong:** The reka-ui Checkbox component emits `true`/`false` as `CheckedState` type (which can be `boolean | 'indeterminate'`), but the form stores it and the server expects a plain boolean.
**Why it happens:** reka-ui's Checkbox extends the HTML spec to support indeterminate state.
**How to avoid:** In DynamicFieldRenderer, cast to boolean: `@update:model-value="val => emit('update', field.key, Boolean(val))"`. On the server, the validation rule `'boolean'` handles `true`, `false`, `1`, `0`.
**Warning signs:** Checkbox value being `"on"` or `"indeterminate"` instead of `true`/`false`.

### Pitfall 5: Step Skip Logic Complexity
**What goes wrong:** The dynamic step count (3 or 4 steps) means step numbers are not static. Clicking "Edit" in the review step needs to navigate to the correct logical step, not a hardcoded number.
**Why it happens:** The current form uses hardcoded step numbers (1-5). The dynamic form has variable step count.
**How to avoid:** Use a computed `steps` array and reference logical step IDs (e.g., 'type', 'info', 'details', 'submit') instead of numeric positions. The stepper maps IDs to sequential numbers.
**Warning signs:** "Edit" buttons in review navigating to wrong step, stepper showing wrong number of steps.

### Pitfall 6: Authorization Gate Signature Change
**What goes wrong:** The existing `create-incident` gate expects a string type slug. Changing it to accept an IncidentType model breaks existing tests and the old form (which runs in parallel briefly).
**Why it happens:** Old form still exists until Phase 27 cleanup.
**How to avoid:** Create a new gate (e.g., `create-dynamic-incident`) that accepts an IncidentType model, OR make the existing gate accept both string and IncidentType. The old gate can remain for backward compatibility.
**Warning signs:** 403 errors when submitting the new form, or old form tests breaking.

### Pitfall 7: Spatie MediaLibrary Single Collection with Slot Metadata
**What goes wrong:** The Incident model registers a single 'photos' collection. Without the `slot` custom property, there's no way to distinguish photo_before from photo_scene.
**Why it happens:** Decision from Phase 21 to use a single collection with custom properties.
**How to avoid:** Always set `->withCustomProperties(['slot' => $field['key']])` when adding media. The photo step extracts slot info from field_schema keys.
**Warning signs:** Photos all appearing as generic "photo" without slot identification.

## Code Examples

### Field Type to Component Mapping
```typescript
// DynamicFieldRenderer.vue - core switch logic
// Source: Derived from existing form components analysis

// Props: field (FieldSchemaEntry), modelValue, error
// Emits: update:modelValue

// Template uses v-if chain:
// field.type === 'text'     -> <FormField :id="field.key" :label="field.label" :required="field.required" type="text" />
// field.type === 'number'   -> <FormField :id="field.key" :label="field.label" :required="field.required" type="number" />
// field.type === 'textarea' -> <FormTextarea :id="field.key" :label="field.label" :required="field.required" />
// field.type === 'select'   -> <FormSelect :id="field.key" :label="field.label" :required="field.required" :options="mappedOptions" />
// field.type === 'combobox' -> <FormCombobox :id="field.key" :label="field.label" :required="field.required" :options="field.options" />
// field.type === 'date'     -> <FormDateInput :id="field.key" :label="field.label" :required="field.required" />
// field.type === 'checkbox' -> <div class="flex items-center gap-2"><Checkbox ... /><Label>{{ field.label }}</Label></div>
```

### Dynamic Validation Rules Generation
```php
// Source: Pattern derived from existing StoreIncidentRequest + FieldSchemaValidator

// In StoreDynamicIncidentRequest::rules()
protected function buildCustomFieldRules(IncidentType $type): array
{
    $rules = [];

    foreach ($type->field_schema as $field) {
        $fieldKey = $field['key'];
        $isRequired = $field['required'] ?? false;
        $prefix = $isRequired ? 'required' : 'nullable';

        if ($field['type'] === 'photo') {
            $rules["photos.{$fieldKey}"] = [$prefix, 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
            continue;
        }

        $fieldRules = match ($field['type']) {
            'text' => [$prefix, 'string', 'max:500'],
            'textarea' => [$prefix, 'string', 'max:5000'],
            'number' => [$prefix, 'numeric'],
            'select' => [$prefix, 'string', 'in:' . implode(',', $field['options'] ?? [])],
            'combobox' => ($field['allow_custom'] ?? false)
                ? [$prefix, 'string', 'max:200']
                : [$prefix, 'string', 'in:' . implode(',', $field['options'] ?? [])],
            'date' => [$prefix, 'date'],
            'checkbox' => ['nullable', 'boolean'],
            default => ['nullable', 'string'],
        };

        $rules["custom_fields.{$fieldKey}"] = $fieldRules;
    }

    return $rules;
}
```

### Category Color Classes (Static Map for JIT)
```typescript
// Source: Phase 22 established pattern from admin/incident-types/Index.vue

const colorClasses: Record<string, { bg50: string; border500: string }> = {
    red: { bg50: 'bg-red-50', border500: 'border-red-500' },
    orange: { bg50: 'bg-orange-50', border500: 'border-orange-500' },
    amber: { bg50: 'bg-amber-50', border500: 'border-amber-500' },
    yellow: { bg50: 'bg-yellow-50', border500: 'border-yellow-500' },
    green: { bg50: 'bg-green-50', border500: 'border-green-500' },
    emerald: { bg50: 'bg-emerald-50', border500: 'border-emerald-500' },
    sky: { bg50: 'bg-sky-50', border500: 'border-sky-500' },
    blue: { bg50: 'bg-blue-50', border500: 'border-blue-500' },
    purple: { bg50: 'bg-purple-50', border500: 'border-purple-500' },
    rose: { bg50: 'bg-rose-50', border500: 'border-rose-500' },
    slate: { bg50: 'bg-slate-50', border500: 'border-slate-500' },
    gray: { bg50: 'bg-gray-50', border500: 'border-gray-500' },
};

const iconColorClasses: Record<string, string> = {
    red: 'text-red-600',
    orange: 'text-orange-600',
    amber: 'text-amber-600',
    yellow: 'text-yellow-600',
    green: 'text-green-600',
    emerald: 'text-emerald-600',
    sky: 'text-sky-600',
    blue: 'text-blue-600',
    purple: 'text-purple-600',
    rose: 'text-rose-600',
    slate: 'text-slate-600',
    gray: 'text-gray-600',
};
```

### Controller Data Preparation
```php
// New IncidentController::create() approach

public function create(): Response
{
    $user = auth()->user();

    $categories = IncidentCategory::query()
        ->ordered()
        ->withActiveTypes()
        ->get()
        ->map(function (IncidentCategory $category) use ($user) {
            // Filter types by user's roles
            $category->setRelation(
                'incidentTypes',
                $category->incidentTypes->filter(function (IncidentType $type) use ($user) {
                    $allowedRoles = $type->allowed_roles ?? [];
                    return count(array_intersect($user->getRoleNames()->toArray(), $allowedRoles)) > 0;
                })->values()
            );
            return $category;
        })
        ->filter(fn ($cat) => $cat->incidentTypes->isNotEmpty()); // Hide empty categories

    return Inertia::render('incidents/Create', [
        'categories' => $categories,
        'operators' => Operator::query()->where('is_active', true)->select(['id', 'name', 'team'])->orderBy('name')->get(),
        'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'sourceTypeOptions' => collect(TicketSourceType::cases())->map(fn ($case) => ['value' => $case->value, 'label' => $case->label()])->all(),
    ]);
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 7 hardcoded TypeField components | Single DynamicFieldRenderer + field_schema | Phase 24 | Eliminates all type-specific Vue components |
| Hardcoded TypeSelector with role filtering | DynamicTypeSelector reading DB categories/types | Phase 24 | New types appear without code changes |
| match-statement validation rules | Runtime rule generation from field_schema | Phase 24 | Validation adapts to admin-configured fields |
| Pre-generated doc numbers for all types | Server-side generation at submit time | Phase 24 | No wasted document numbers |
| 7-model store routing (typeMap) | Single Incident model with custom_fields JSON | Phase 24 | Unified storage |
| Hardcoded photo slot mapping | Schema-driven photo slots with MediaLibrary custom properties | Phase 24 | Admin-configurable photos per type |

## Open Questions

1. **Document Number Display in Review Step**
   - What we know: CONTEXT.md says doc number is generated by DocumentNumberService.generateForType() on backend. Current form shows doc number in SharedFields step.
   - What's unclear: Should the review step show the actual doc number, or just "Auto-generated on submit"? The doc number won't exist until the form is submitted.
   - Recommendation: Generate doc number server-side at submit time. Show "Will be auto-generated" in the form's doc number display field. The success toast or redirect can include the actual number. This avoids wasting numbers when forms are abandoned.

2. **Old Gate Backward Compatibility**
   - What we know: The existing `create-incident` gate accepts a string slug. The new form will work with IncidentType model IDs.
   - What's unclear: Whether the old form's route/controller still needs to function during the transition period (Phase 24-27).
   - Recommendation: The old form IS being replaced in Phase 24 (CONTEXT says "Phase 24 replaces the existing incident form entirely"). So the old gate can be replaced. However, old tests reference the string-based gate. Update the gate to accept either string or IncidentType, or update tests alongside.

3. **TicketService syncIncidentStatus for Unified Model**
   - What we know: TicketService.syncIncidentStatus() has hardcoded checks for CctvRequest and Violation models. The new Incident model won't match these instanceof checks.
   - What's unclear: Whether ticket status sync needs adaptation in Phase 24 or can wait until Phase 27.
   - Recommendation: Defer to Phase 27 (data migration). The sync logic will need to be reworked when all data is in the Incident model. For Phase 24, new incidents stored as Incident model will get tickets created but status sync won't auto-update incident fields (acceptable for transition).

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` (standard Laravel) |
| Quick run command | `php artisan test --compact --filter=DynamicIncident` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| FORM-01 | Dynamic form renders and stores custom fields | feature | `php artisan test --compact tests/Feature/DynamicIncidentTest.php` | Wave 0 |
| FORM-02 | Server-side validation rejects invalid custom fields | feature | `php artisan test --compact tests/Feature/DynamicIncidentTest.php --filter=validation` | Wave 0 |
| FORM-03 | GET /incidents/create returns categories with nested types | feature | `php artisan test --compact tests/Feature/DynamicIncidentTest.php --filter=create` | Wave 0 |
| FORM-04 | Photo upload stores media with slot custom property | feature | `php artisan test --compact tests/Feature/DynamicIncidentTest.php --filter=photo` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/DynamicIncidentTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/DynamicIncidentTest.php` -- covers FORM-01 through FORM-04 (new test file)
- [ ] Incident factory already exists with `custom_fields` support
- [ ] IncidentType factory already exists with `field_schema` support
- [ ] IncidentCategory factory already exists
- [ ] No framework install needed -- Pest v4 is configured

## Sources

### Primary (HIGH confidence)
- **Codebase analysis** -- Direct reading of all canonical files listed in CONTEXT.md:
  - `app/Models/Incident.php` -- Unified model with custom_fields JSON cast, 'photos' media collection
  - `app/Models/IncidentType.php` -- field_schema JSON cast, allowed_roles, scopes
  - `app/Models/IncidentCategory.php` -- withActiveTypes scope, ordered scope
  - `app/Services/FieldSchemaValidator.php` -- 8 valid types, validation rules
  - `app/Services/DocumentNumberService.php` -- generateForType() method
  - `app/Http/Controllers/IncidentController.php` -- Current create/store flow
  - `app/Http/Requests/Incident/StoreIncidentRequest.php` -- sharedRules/typeRules pattern
  - `app/Services/IncidentService.php` -- typeMap, mapPayload, handlePhotos
  - `database/seeders/IncidentTypeSeeder.php` -- Complete field_schema examples for all 7 types
  - All existing form components (FormField, FormSelect, FormCombobox, FormTextarea, FormDateInput, PhotoUpload, Checkbox)
  - All existing IncidentForm/* components (current implementation being replaced)

### Secondary (MEDIUM confidence)
- **UI-SPEC** (`.planning/phases/24-dynamic-incident-form/24-UI-SPEC.md`) -- Component inventory, layout contracts, interaction contracts, step skip logic
- **Phase 21-23 CONTEXT files** -- Foundation decisions on field_schema format, photo handling, category model

### Tertiary (LOW confidence)
- None -- all findings verified against codebase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all libraries already installed and used in project
- Architecture: HIGH - patterns directly derived from existing codebase analysis
- Pitfalls: HIGH - identified from actual code patterns and established project conventions
- Validation: HIGH - test framework already configured, factories already exist

**Research date:** 2026-03-18
**Valid until:** 2026-04-18 (stable internal project, no external dependency changes)
