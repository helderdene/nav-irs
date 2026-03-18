# Phase 23: Custom Field Builder - Research

**Researched:** 2026-03-18
**Domain:** Admin field schema builder UI (Laravel + Inertia + Vue 3)
**Confidence:** HIGH

## Summary

Phase 23 implements a visual field builder page where admin users can define, order, and configure custom fields per incident type. The phase is entirely scoped to managing the `field_schema` JSON on the `IncidentType` model -- it does NOT render actual incident forms (Phase 24). The existing codebase provides excellent foundations: the `FieldSchemaValidator` service already validates all 8 field types, the `IncidentTypeController::update()` method already accepts `field_schema` in its payload, and `vuedraggable` is already installed and battle-tested in Phase 22's category/type reordering.

The technical challenge is moderate: a new Inertia page component (`Fields.vue`), a new controller method to serve it, a route, and local state management for the dialog-based add/edit workflow. The auto-save pattern (PATCH full schema on each action) is already proven in Phase 22. The key architectural decision is that the field builder PATCHes the full `field_schema` array each time -- not individual fields -- which keeps the API surface minimal and lets `FieldSchemaValidator` handle all validation in one pass.

**Primary recommendation:** Use the existing `IncidentTypeController` (add `fields()` show method) with a new dedicated `UpdateFieldSchemaRequest` Form Request. The `Fields.vue` page manages local state with `ref()`, uses `router.patch()` for auto-save, and reuses existing Dialog/FormField/FormSelect/Switch/vuedraggable components.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Dedicated full page at `/admin/incident-types/{id}/fields` -- not a slide-over or embedded in the type editor
- The existing "Configure Fields" button in the type slide-over becomes an Inertia visit link to this page
- Page header shows category breadcrumb with type's icon, name, and subtitle
- Compact single-line field rows: drag handle, field label, type badge, required badge, edit + delete buttons
- Empty state with centered message and "+ Add First Field" button
- No live form preview panel -- builder focuses on field management only
- Auto-save on each action (add, edit, delete, reorder) -- PATCH immediately, toast confirmation
- Dialog form for both add and edit -- click "+ Add Field" or edit icon opens a dialog
- Key auto-generated as snake_case from label (editable during creation, locked after creation)
- Field type is changeable when editing, with warning if switching types that lose data
- Real-time validation prevents duplicate field keys within the same type
- Inline dropdown options editor within the add/edit dialog
- Drag-and-drop reordering of options via vuedraggable
- At least 1 option required for select/combobox fields
- Combobox fields show "Allow custom values" checkbox toggle
- Simple dropdown selector listing all 8 types with descriptive labels
- Color-coded type badges in field list rows
- Select/combobox rows show option count next to type badge
- Delete field requires confirmation dialog
- 8 supported field types: Text, Text Area, Number, Dropdown (Select), Searchable Dropdown (Combobox), Date, Checkbox, Photo Upload

### Claude's Discretion
- Controller structure and route naming
- Exact badge color mapping per field type
- Dialog animation implementation
- Form Request validation rule details
- Test strategy and coverage scope
- Responsive behavior of the builder page

### Deferred Ideas (OUT OF SCOPE)
- Conditional field visibility (depends_on rules) -- Future Requirement FIELD-06
- Field grouping/sections within a type's form -- Future Requirement FIELD-07
- Field-level help text and placeholder customization -- Future Requirement FIELD-08
- Live form preview in the builder -- Phase 24 handles actual form rendering
- Shared dropdown option sets across types -- potential future enhancement
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| FIELD-01 | Admin can define custom fields per incident type (text, number, dropdown, date, checkbox, file upload) | FieldSchemaValidator already supports all 8 types. Dialog with type selector dropdown, FormField for label/key, Switch for required. PATCH field_schema on IncidentType via update endpoint. |
| FIELD-02 | Admin can mark each custom field as required or optional | Switch component in dialog maps to `required: boolean` in field schema entry. FieldSchemaValidator enforces boolean type. |
| FIELD-03 | Admin can set display order of custom fields within a type | `sort_order` integer in each field schema entry. Auto-assigned on add (max + 1). Updated on reorder. |
| FIELD-04 | Admin can drag-and-drop to reorder custom fields visually | vuedraggable v4.1.0 already installed. Same pattern as Phase 22 category/type reorder: local state update + PATCH + toast. |
| FIELD-05 | Admin can define dropdown options for dropdown-type fields | Inline options editor in dialog. Options are string array in schema entry. Drag-and-drop reorder via vuedraggable. At least 1 option required validation. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project standard |
| Inertia.js | v2 | Server-driven SPA | Project standard |
| Vue 3 | v3.5 | Frontend framework | Project standard |
| vuedraggable | v4.1.0 | Drag-and-drop reordering | Already installed, used in Phase 22 |
| Reka UI (via shadcn-vue) | - | Dialog, Switch, Checkbox components | Project's component library |
| vue-sonner | v2.0.9 | Toast notifications | Already installed, used for auto-save feedback |
| Tailwind CSS | v4 | Styling | Project standard |
| Wayfinder | v0 | Type-safe route functions | Project standard for frontend->backend routing |
| Pest | v4 | Testing | Project standard |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| lucide-vue-next | - | Icons (GripVertical, Pencil, Trash2, Plus, ArrowLeft, Settings) | All icon usage in builder UI |
| @vueuse/core | - | Utility composables | Already available if needed (e.g., `useDebounceFn`) |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Full schema PATCH | Individual field CRUD endpoints | More API surface, more complex; full PATCH is simpler and FieldSchemaValidator handles it all at once |
| Separate FieldSchemaController | Extend IncidentTypeController | New controller is cleaner separation; both are valid |

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/Admin/
      IncidentTypeController.php       # Add fields() show method
    Requests/Admin/
      UpdateFieldSchemaRequest.php     # NEW: Validates field_schema array via FieldSchemaValidator
resources/js/
  pages/admin/incident-types/
    Index.vue                          # MODIFY: "Configure Fields" button becomes Inertia visit link
    Fields.vue                         # NEW: Field builder page
routes/
  web.php                             # ADD: GET + PATCH routes for field builder
```

### Pattern 1: Auto-Save on Action (Established Phase 22 Pattern)
**What:** Each user action (add, edit, delete, reorder) immediately PATCHes the full `field_schema` to the server. No explicit "Save All" button.
**When to use:** Every field mutation in the builder.
**Example:**
```typescript
// Source: Phase 22 Index.vue onTypeDragEnd pattern
function saveSchema(updatedSchema: FieldSchemaEntry[], successMessage: string): void {
    router.patch(
        updateFieldSchema(props.incidentType.id).url,
        { field_schema: updatedSchema },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => toast.success(successMessage),
            onError: () => {
                // Revert to server state
                localFields.value = [...props.incidentType.field_schema];
                toast.error('Failed to save changes. Please try again.');
            },
        },
    );
}
```

### Pattern 2: Dialog-Based Form (Established Phase 22 Pattern)
**What:** Add/edit operations use a Dialog component with reactive form state. Form resets on open, pre-fills on edit.
**When to use:** Field add and field edit flows.
**Example:**
```typescript
// Local dialog state (not useForm -- no form submission, just local state)
const showFieldDialog = ref(false);
const editingField = ref<FieldSchemaEntry | null>(null);
const fieldForm = reactive({
    type: 'text' as string,
    label: '',
    key: '',
    required: false,
    options: [] as string[],
    allow_custom: false,
});

function openAddDialog(): void {
    editingField.value = null;
    Object.assign(fieldForm, { type: 'text', label: '', key: '', required: false, options: [], allow_custom: false });
    showFieldDialog.value = true;
}

function openEditDialog(field: FieldSchemaEntry): void {
    editingField.value = field;
    Object.assign(fieldForm, {
        type: field.type,
        label: field.label,
        key: field.key,
        required: field.required,
        options: field.options ? [...field.options] : [],
        allow_custom: field.allow_custom ?? false,
    });
    showFieldDialog.value = true;
}
```

### Pattern 3: Label-to-Key Auto-Generation
**What:** When typing a label in add mode, auto-generate a snake_case key. Key is editable in add mode, locked (disabled input) in edit mode.
**When to use:** Field creation dialog.
**Example:**
```typescript
import { Str } from '@/lib/utils'; // or inline
function toSnakeCase(str: string): string {
    return str.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
}

// Watch label changes in add mode only
watch(() => fieldForm.label, (newLabel) => {
    if (!editingField.value) {
        fieldForm.key = toSnakeCase(newLabel);
    }
});
```

### Pattern 4: Server-Side Schema Validation via Form Request
**What:** A dedicated `UpdateFieldSchemaRequest` validates the incoming `field_schema` array using the existing `FieldSchemaValidator` service. This keeps validation centralized and reusable.
**When to use:** The PATCH endpoint for field schema updates.
**Example:**
```php
// app/Http/Requests/Admin/UpdateFieldSchemaRequest.php
class UpdateFieldSchemaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route is already behind role:admin middleware
    }

    public function rules(): array
    {
        return [
            'field_schema' => ['required', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $schemaValidator = new FieldSchemaValidator;
            $errors = $schemaValidator->validate($this->input('field_schema', []));
            foreach ($errors as $error) {
                $validator->errors()->add('field_schema', $error);
            }
        });
    }
}
```

### Anti-Patterns to Avoid
- **Individual field CRUD endpoints:** The schema is a single JSON column. PATCHing the full array is simpler, atomic, and lets FieldSchemaValidator validate the entire schema at once (including duplicate key detection).
- **Using `useForm()` for the field dialog:** The dialog doesn't submit a traditional form to a route. It modifies local state and then calls `router.patch()`. Using `reactive()` or `ref()` for dialog state is more appropriate.
- **Hand-rolling drag-and-drop:** vuedraggable is already installed and proven in Phase 22. Do not use raw HTML5 drag API or other libraries.
- **Mutating props directly:** Always copy `props.incidentType.field_schema` into a local `ref()` and operate on the copy.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Drag-and-drop reordering | Custom HTML5 drag API | `vuedraggable` v4.1.0 | Already installed, handles edge cases (touch, accessibility, ghost element) |
| Field schema validation | Inline validation rules | `FieldSchemaValidator` service | Already exists with comprehensive validation for all 8 types, duplicate keys, options requirements |
| Toast notifications | Custom notification system | `vue-sonner` | Already installed and used throughout the app |
| Dialog/modal | Custom modal component | Reka UI `Dialog` via shadcn-vue | Focus trapping, overlay, animation all handled |
| Delete confirmation | Inline confirm/cancel | `ConfirmDialog` component | Already exists with destructive variant support |
| Form input with error display | Custom input wrapper | `FormField` component | Already exists with label, error display, and styling |
| Select dropdown | Custom dropdown | `FormSelect` component | Already exists with label, options, and error display |
| Required toggle | Checkbox | `Switch` component | Clearer UX for boolean on/off, already used in Phase 22 |

**Key insight:** This phase is almost entirely composed of existing UI components. The only new file is `Fields.vue` (the page) and `UpdateFieldSchemaRequest.php` (the Form Request). No new shared components are needed.

## Common Pitfalls

### Pitfall 1: Mutating Props Directly
**What goes wrong:** Vue 3 warns against direct prop mutation. Modifying `props.incidentType.field_schema` directly causes unexpected behavior and Inertia state conflicts.
**Why it happens:** It's tempting to push/splice directly on the prop array.
**How to avoid:** Copy the schema into a `ref()` on mount and after each server response. Only modify the local copy.
**Warning signs:** Vue console warnings about prop mutation.

### Pitfall 2: Stale Local State After Failed PATCH
**What goes wrong:** Local state shows the user's changes, but the server rejected the PATCH. User sees inconsistent state.
**Why it happens:** Optimistic UI update without proper revert on error.
**How to avoid:** On error callback, revert local state to the last known server state (`props.incidentType.field_schema`). Phase 22's `onCategoryDragEnd` already demonstrates this pattern.
**Warning signs:** Field list shows changes that the server doesn't have.

### Pitfall 3: Forgetting sort_order on New Fields
**What goes wrong:** New fields are appended without a sort_order value, causing `FieldSchemaValidator` to reject the schema.
**Why it happens:** sort_order is a required field but easy to forget when constructing a new field entry.
**How to avoid:** Auto-calculate sort_order as `Math.max(...existingFields.map(f => f.sort_order), 0) + 1` when adding a field.
**Warning signs:** Server returns validation error about missing sort_order.

### Pitfall 4: Key Collisions When Creating Fields
**What goes wrong:** Two fields with the same auto-generated key (e.g., both labeled "Notes" generate key "notes").
**Why it happens:** Label-to-key conversion produces duplicates.
**How to avoid:** Client-side duplicate key check before submitting. FieldSchemaValidator also catches this server-side as a safety net.
**Warning signs:** Validation error about duplicate keys after save attempt.

### Pitfall 5: Options Lost When Switching Field Type
**What goes wrong:** User changes a select field to text, losing all dropdown options. When they switch back to select, options are gone.
**Why it happens:** Dialog resets type-specific fields when type changes.
**How to avoid:** Show a warning when switching from a type that has options (select/combobox) to one that doesn't. Keep the options in local state during the dialog session so switching back restores them.
**Warning signs:** User reports lost options after type change.

### Pitfall 6: Empty Options Array for Select/Combobox
**What goes wrong:** User creates a select field but doesn't add any options. FieldSchemaValidator requires at least the `options` key to be an array, but doesn't enforce minimum count. However, the UI spec requires at least 1 option.
**Why it happens:** FieldSchemaValidator only checks `options` exists as array, not that it's non-empty.
**How to avoid:** Add client-side validation requiring at least 1 option for select/combobox types before submitting.
**Warning signs:** Select field saved with empty options array.

### Pitfall 7: Tailwind v4 JIT and Dynamic Classes
**What goes wrong:** Dynamic class strings like `` `bg-${color}-100` `` are not detected by Tailwind v4 JIT.
**Why it happens:** Tailwind v4 scans static source for class names.
**How to avoid:** Use a static class map object (same pattern as Phase 22's `colorClasses`). The UI spec already defines the field type badge color map.
**Warning signs:** Badge colors don't appear in production build.

## Code Examples

Verified patterns from the existing codebase:

### Controller Show Method for Field Builder Page
```php
// Source: IncidentCategoryController::index() pattern
public function fields(IncidentType $incidentType): Response
{
    $incidentType->load('category');

    return Inertia::render('admin/incident-types/Fields', [
        'incidentType' => $incidentType,
    ]);
}
```

### Update Field Schema Endpoint
```php
// Source: IncidentTypeController::update() pattern
public function updateFieldSchema(UpdateFieldSchemaRequest $request, IncidentType $incidentType): RedirectResponse
{
    $incidentType->update(['field_schema' => $request->validated()['field_schema']]);

    return back()->with('success', 'Field schema updated.');
}
```

### Route Registration
```php
// Source: routes/web.php admin middleware group pattern
Route::get('admin/incident-types/{incidentType}/fields', [Admin\IncidentTypeController::class, 'fields'])
    ->name('admin.incident-types.fields');
Route::patch('admin/incident-types/{incidentType}/field-schema', [Admin\IncidentTypeController::class, 'updateFieldSchema'])
    ->name('admin.incident-types.update-field-schema');
```

### Modifying Phase 22 "Configure Fields" Button
```vue
<!-- Source: Index.vue lines 722-739 replacement -->
<Button
    v-if="editingType"
    variant="outline"
    class="w-full"
    as="a"
    :href="fieldsRoute(editingType.id).url"
    @click.prevent="router.visit(fieldsRoute(editingType.id).url)"
>
    <Settings class="mr-2 size-4" />
    Configure Fields
</Button>
```

### Field Type Badge Static Class Map
```typescript
// Source: UI-SPEC badge color specification (Tailwind v4 JIT safe)
const fieldTypeBadgeClasses: Record<string, { bg: string; text: string; label: string }> = {
    text: { bg: 'bg-gray-100', text: 'text-gray-700', label: 'Text' },
    textarea: { bg: 'bg-gray-100', text: 'text-gray-600', label: 'Text Area' },
    number: { bg: 'bg-green-100', text: 'text-green-700', label: 'Number' },
    select: { bg: 'bg-blue-100', text: 'text-blue-700', label: 'Dropdown' },
    combobox: { bg: 'bg-indigo-100', text: 'text-indigo-700', label: 'Searchable' },
    date: { bg: 'bg-amber-100', text: 'text-amber-700', label: 'Date' },
    checkbox: { bg: 'bg-purple-100', text: 'text-purple-700', label: 'Checkbox' },
    photo: { bg: 'bg-rose-100', text: 'text-rose-700', label: 'Photo' },
};
```

### vuedraggable Usage for Field Reorder
```vue
<!-- Source: Phase 22 Index.vue draggable pattern -->
<draggable
    v-model="localFields"
    item-key="key"
    handle=".field-drag-handle"
    ghost-class="opacity-50"
    @end="onFieldDragEnd"
>
    <template #item="{ element: field }">
        <!-- field row markup -->
    </template>
</draggable>
```

### snake_case Key Generation Utility
```typescript
function toSnakeCase(str: string): string {
    return str
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9\s]/g, '')
        .replace(/\s+/g, '_')
        .replace(/^_+|_+$/g, '');
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Hardcoded incident type forms (7 Vue components) | Dynamic field_schema JSON | Phase 21 (v3.0) | All field types are now configurable |
| Disabled "Configure Fields" button | Active link to field builder page | This phase (23) | Admins can visually manage fields |
| field_schema only editable via seeder/API | Visual drag-and-drop builder | This phase (23) | No developer intervention needed for field changes |

**Deprecated/outdated:**
- The individual `TypeFields/*Fields.vue` components (e.g., `ViolationOvrFields.vue`) will eventually be replaced by dynamic form rendering in Phase 24, but remain in use for now.
- The `UpdateIncidentTypeRequest` can still accept `field_schema` but the dedicated `UpdateFieldSchemaRequest` should be used for the builder's PATCH endpoint for stricter validation.

## Open Questions

1. **Should `UpdateFieldSchemaRequest` enforce non-empty options for select/combobox?**
   - What we know: `FieldSchemaValidator` requires `options` to be an array but doesn't enforce min count. UI spec says at least 1 option required.
   - What's unclear: Should this enforcement live in the validator service (reusable) or only in the Form Request (API-specific)?
   - Recommendation: Add client-side validation for at least 1 option. Optionally add to `FieldSchemaValidator` for consistency, but this is a minor decision the implementer can make.

2. **How should the "Configure Fields" button transition work in the type slide-over?**
   - What we know: Currently a disabled button with tooltip "Field builder coming in Phase 23". It needs to become an Inertia visit link.
   - What's unclear: Should clicking it close the slide-over first, or navigate immediately?
   - Recommendation: Use `router.visit()` directly -- Inertia will handle the navigation and the slide-over's page will be replaced. No need to explicitly close it.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=FieldBuilder` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| FIELD-01 | Admin can add fields of all 8 types | feature | `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php --filter=add` | Wave 0 |
| FIELD-02 | Required/optional toggle persists | feature | `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php --filter=required` | Wave 0 |
| FIELD-03 | Display order (sort_order) persists | feature | `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php --filter=sort` | Wave 0 |
| FIELD-04 | Drag-and-drop reorder updates sort_order | feature | `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php --filter=reorder` | Wave 0 |
| FIELD-05 | Dropdown options saved for select/combobox | feature | `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php --filter=options` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/Admin/FieldBuilderTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Admin/FieldBuilderTest.php` -- covers FIELD-01 through FIELD-05
- [ ] No additional framework setup needed -- Pest v4 + existing test infrastructure is sufficient

## Sources

### Primary (HIGH confidence)
- `app/Services/FieldSchemaValidator.php` -- Validated field types, required keys, conditional requirements (direct code inspection)
- `app/Http/Controllers/Admin/IncidentTypeController.php` -- Existing CRUD methods, update pattern (direct code inspection)
- `app/Models/IncidentType.php` -- Model schema, casts, relationships (direct code inspection)
- `resources/js/pages/admin/incident-types/Index.vue` -- Phase 22 patterns: draggable, auto-save, dialog, form state (direct code inspection)
- `resources/js/types/admin.ts` -- TypeScript interfaces for AdminIncidentType, FieldSchemaEntry (direct code inspection)
- `database/seeders/IncidentTypeSeeder.php` -- Real field_schema examples for all 7 types (direct code inspection)
- `tests/Feature/Admin/IncidentTypeManagementTest.php` -- Existing test patterns with Pest (direct code inspection)
- `tests/Unit/FieldSchemaValidatorTest.php` -- Existing validator test coverage (direct code inspection)
- `.planning/phases/23-custom-field-builder/23-CONTEXT.md` -- User decisions and canonical references
- `.planning/phases/23-custom-field-builder/23-UI-SPEC.md` -- Visual and interaction contracts

### Secondary (MEDIUM confidence)
- `vuedraggable` v4.1.0 npm registry -- Confirmed installed version via package.json
- `vue-sonner` v2.0.9 npm registry -- Confirmed installed version via package.json

### Tertiary (LOW confidence)
- None -- all findings verified through direct code inspection

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already installed and proven in Phase 22
- Architecture: HIGH -- patterns directly extracted from Phase 22 codebase, minimal new architecture
- Pitfalls: HIGH -- identified from direct codebase analysis and field_schema format inspection

**Research date:** 2026-03-18
**Valid until:** 2026-04-18 (stable -- no external dependencies changing)
