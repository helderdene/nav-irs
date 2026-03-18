# Phase 22: Category & Type Admin - Research

**Researched:** 2026-03-18
**Domain:** Admin CRUD with tree view, drag-and-drop reordering, slide-over forms, icon/color pickers
**Confidence:** HIGH

## Summary

Phase 22 builds an admin interface for managing incident categories and types as a single tree page at `/admin/incident-types`. The Phase 21 data models (IncidentCategory, IncidentType) already exist with factories, migrations, and seeders. The project has well-established admin CRUD patterns (UserController, BarangayController) using Inertia + Vue 3 + shadcn-vue components, which this phase extends.

The primary technical challenges are: (1) drag-and-drop reordering requiring a new npm dependency, (2) a reusable IconPicker component with curated + searchable Lucide icons, (3) a ColorPicker component with Tailwind preset swatches, and (4) using the existing Sheet (slide-over) component instead of the Dialog (modal) pattern used by existing admin pages. The Switch shadcn component needs to be installed for inline active/inactive toggles.

**Primary recommendation:** Follow existing admin controller patterns (SORTABLE_COLUMNS, FormRequest validation, `back()->with('success', ...)`) but replace the DataTable+Dialog layout with a custom tree view + Sheet slide-over. Use `vuedraggable@next` (v4.1.0) for drag-and-drop. Build IconPicker as a custom Popover-like dropdown (install shadcn `popover` component) with curated icons bundled and dynamic `import()` for full Lucide search.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Single combined tree page at `/admin/incident-types` showing categories as collapsible sections with types nested inside
- All categories expanded by default (only 3 categories, ~7 types -- fits on one screen)
- Single sidebar link "Incident Types" under Admin section (not separate Categories + Types links)
- No usage counts displayed per category/type -- clean tree without numbers
- Deactivated types appear grayed out with "Inactive" badge in the tree (visible but dimmed, not hidden from admin)
- Slide-over panel (right side) for create/edit forms -- keeps tree visible for context
- Category slide-over: name, icon picker, color picker (no description field per Phase 21 decision)
- Type slide-over: name, description, icon picker, category dropdown, roles checkboxes, doc_number_suffix, doc_number_module, read-only field schema preview
- Read-only field schema preview at bottom of type slide-over showing field key, type, and required status
- Disabled "Configure Fields" button with "Field builder coming soon" tooltip (placeholder for Phase 23)
- Three inline actions per type row: Edit (opens slide-over), Clone (creates copy), Toggle active/inactive (switch)
- Category row actions: Edit (opens slide-over), Delete (with guard)
- Delete guard on categories: block deletion if category has types, show message "Cannot delete -- move or remove types first" (FK restrict enforced at DB level)
- Drag-and-drop for both categories and types (drag handles always visible, no toggle mode)
- Categories: drag entire category blocks to reorder among other categories
- Types: drag within category only (move between categories via Edit slide-over category dropdown)
- Auto-save on drop -- PATCH immediately, toast confirmation
- Separate endpoints: `PATCH /admin/categories/reorder` and `PATCH /admin/incident-types/reorder`, each receiving ordered array of IDs
- Optimistic UI with revert on API failure + error toast
- Shared reusable `IconPicker.vue` component used by both category and type forms
- Searchable grid dropdown: ~20 curated suggested icons at top, search loads dynamically from full Lucide set
- Curated icons relevant to government/incident types (20 specified icons)
- Preset palette swatches grid (~10-12 Tailwind color keys)
- Live preview showing how selected color looks as a category header/badge
- Stored as Tailwind key string (e.g. 'blue') per Phase 21 decision
- Types inherit color from parent category -- no separate color field on types
- Clone button on each type row (including deactivated types)
- One-click clone with no confirmation dialog
- Clone creates copy immediately in same category, then opens slide-over pre-filled for admin to rename
- Cloned fields: name ("Copy of [Original]"), description, icon, allowed_roles, field_schema (deep copy), category (same), is_active=true
- Not cloned: slug (auto-generated from new name), doc_number_suffix (blank), doc_number_module (blank), sort_order (appended at end)

### Claude's Discretion
- Controller structure and route naming conventions
- Form Request validation rule details
- Drag-and-drop library choice (vuedraggable vs alternatives)
- Toast notification implementation
- Slide-over animation and responsive behavior
- Icon grid layout and spacing
- Policy class structure for authorization
- Test strategy and coverage scope

### Deferred Ideas (OUT OF SCOPE)
- Visual Field Builder for editing field_schema -- Phase 23 (placeholder button added in Phase 22)
- Listing column display configuration -- Phase 25
- Dynamic sidebar navigation from database categories -- Phase 25
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| CAT-01 | Admin can create incident categories with name, description, icon, and color | Category slide-over form with FormField + IconPicker + ColorPicker components; StoreIncidentCategoryRequest validation; note: no description field per Phase 21 decision |
| CAT-02 | Admin can edit and delete incident categories | Edit via slide-over (same form, pre-filled); Delete with FK guard (restrict if types exist); ConfirmDialog for delete confirmation |
| CAT-03 | Admin can set display order of categories in sidebar and type selector | Drag-and-drop reorder using vuedraggable; PATCH `/admin/categories/reorder` endpoint; optimistic UI with rollback |
| TYPE-01 | Admin can create incident types within a category with name, description, and icon | Type slide-over form with all fields; StoreIncidentTypeRequest validation; auto-slug generation from model boot |
| TYPE-02 | Admin can edit incident type details and reassign to different category | Edit slide-over with category FormSelect dropdown; UpdateIncidentTypeRequest validation |
| TYPE-03 | Admin can deactivate/reactivate incident types (soft-disable preserves history) | Inline Switch toggle on type rows; PATCH endpoint for is_active; optimistic UI; StatusBadge for inactive state |
| TYPE-04 | Admin can configure which roles can see and create each incident type | Checkbox group in type slide-over for allowed_roles (admin, operator, enforcer, viewer) |
| TYPE-05 | Admin can clone an existing type's field configuration as a new type | Clone POST endpoint; deep copy of field_schema + allowed_roles; opens slide-over pre-filled with "Copy of [Name]" |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| vuedraggable | 4.1.0 (`@next`) | Drag-and-drop reordering for categories and types | Most mature Vue 3 DnD wrapper over SortableJS; handles nested list scenarios well; 4.1.0 supports Vue 3 Composition API |
| sortablejs | 1.15.7 | Peer dependency of vuedraggable | Underlying DnD engine; auto-installed as vuedraggable dependency |
| lucide-vue-next | 0.468.0 (installed) | Icon library for icon picker and tree view | Already in project; provides tree-shakeable icon imports |
| vue-sonner | (installed) | Toast notifications for DnD, toggle, clone feedback | Already in project via `useFlashMessages` composable |

### Supporting (Already Installed)
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| @inertiajs/vue3 | v2 | Page rendering, useForm, router | All form submissions and page data |
| reka-ui | (installed) | Underlying primitives for shadcn-vue Sheet, Dialog | Sheet slide-over panel |
| @vueuse/core | (installed) | Reactive utilities | `reactiveOmit`, potential composables |

### shadcn Components to Install
| Component | Command | Why |
|-----------|---------|-----|
| `switch` | `npx shadcn-vue@latest add switch` | Inline active/inactive toggle on type rows |
| `popover` | `npx shadcn-vue@latest add popover` | Icon picker dropdown container |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| vuedraggable@next | vue-draggable-plus (0.6.1) | vue-draggable-plus is newer with more features but less community adoption; vuedraggable is more battle-tested |
| vuedraggable@next | sortablejs-vue3 (1.3.0) | Thinner wrapper but less Vue integration; vuedraggable has better template slot support |
| Popover (icon picker) | DropdownMenu (installed) | DropdownMenu doesn't support search input well; Popover is the correct pattern for searchable pickers |

**Installation:**
```bash
npm install vuedraggable@next
npx shadcn-vue@latest add switch
npx shadcn-vue@latest add popover
```

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/Admin/
      IncidentCategoryController.php    # CRUD + reorder for categories
      IncidentTypeController.php        # CRUD + reorder + toggle + clone for types
    Requests/Admin/
      StoreIncidentCategoryRequest.php  # Validation for category create
      UpdateIncidentCategoryRequest.php # Validation for category update
      StoreIncidentTypeRequest.php      # Validation for type create
      UpdateIncidentTypeRequest.php     # Validation for type update
      ReorderRequest.php                # Shared validation for reorder endpoints (array of IDs)
  Policies/
    IncidentCategoryPolicy.php          # Authorization (optional -- admin role check may suffice)
    IncidentTypePolicy.php              # Authorization (optional)
resources/js/
  pages/admin/incident-types/
    Index.vue                           # Main tree page
  components/
    IconPicker.vue                      # Reusable icon picker (curated + search)
    ColorPicker.vue                     # Reusable color preset swatch picker
tests/Feature/Admin/
  IncidentCategoryManagementTest.php    # Category CRUD + reorder tests
  IncidentTypeManagementTest.php        # Type CRUD + reorder + toggle + clone tests
```

### Pattern 1: Controller Structure (following existing admin patterns)

**What:** Two separate controllers (IncidentCategoryController, IncidentTypeController) rather than one combined controller.
**When to use:** Always -- matches existing project pattern where each model has its own controller.
**Example:**
```php
// Source: Existing BarangayController.php pattern
class IncidentCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = IncidentCategory::query()
            ->ordered()
            ->with(['incidentTypes' => fn (HasMany $q) => $q->ordered()])
            ->get();

        return Inertia::render('admin/incident-types/Index', [
            'categories' => $categories,
            'roles' => ['admin', 'operator', 'enforcer', 'viewer'],
        ]);
    }

    public function store(StoreIncidentCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['sort_order'] = IncidentCategory::query()->max('sort_order') + 1;
        IncidentCategory::query()->create($validated);

        return back()->with('success', 'Category created successfully.');
    }

    public function update(UpdateIncidentCategoryRequest $request, IncidentCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(IncidentCategory $category): RedirectResponse
    {
        if ($category->incidentTypes()->exists()) {
            return back()->with('error', 'Cannot delete -- move or remove types first.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'exists:incident_categories,id'],
        ]);

        foreach ($validated['ids'] as $index => $id) {
            IncidentCategory::where('id', $id)->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Order saved.');
    }
}
```

### Pattern 2: Single Page with Two Controllers

**What:** Both controllers render the same Inertia page (`admin/incident-types/Index`). The index action lives on IncidentCategoryController (primary data loader). Type operations (store, update, toggle, clone) redirect back to the same page.
**When to use:** When multiple models are managed on a single page.
**Why:** Matches the CONTEXT.md decision of a single combined tree page.

### Pattern 3: Reorder Endpoint Pattern

**What:** Dedicated `reorder` method receiving an ordered array of IDs.
**When to use:** For drag-and-drop sort persistence.
**Example:**
```php
// Route: PATCH /admin/categories/reorder
// Route: PATCH /admin/incident-types/reorder
public function reorder(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'ids' => ['required', 'array'],
        'ids.*' => ['required', 'integer', 'exists:incident_types,id'],
    ]);

    foreach ($validated['ids'] as $index => $id) {
        IncidentType::where('id', $id)->update(['sort_order' => $index]);
    }

    return back()->with('success', 'Order saved.');
}
```

### Pattern 4: Clone Endpoint Pattern

**What:** A dedicated `clone` POST method on IncidentTypeController.
**When to use:** For the type cloning feature.
**Example:**
```php
public function clone(IncidentType $incidentType): RedirectResponse
{
    $maxSortOrder = IncidentType::where('incident_category_id', $incidentType->incident_category_id)
        ->max('sort_order');

    IncidentType::query()->create([
        'name' => "Copy of {$incidentType->name}",
        'description' => $incidentType->description,
        'icon' => $incidentType->icon,
        'incident_category_id' => $incidentType->incident_category_id,
        'sort_order' => $maxSortOrder + 1,
        'is_active' => true,
        'allowed_roles' => $incidentType->allowed_roles,
        'field_schema' => $incidentType->field_schema,
        'doc_number_suffix' => null,
        'doc_number_module' => null,
    ]);

    return back()->with('success', 'Type cloned successfully.');
}
```

### Pattern 5: Toggle Active/Inactive via PATCH

**What:** Dedicated `toggleActive` PATCH method for switching is_active status.
**When to use:** For the inline Switch toggle on type rows.
**Example:**
```php
public function toggleActive(IncidentType $incidentType): RedirectResponse
{
    $incidentType->update(['is_active' => !$incidentType->is_active]);

    $status = $incidentType->is_active ? 'activated' : 'deactivated';

    return back()->with('success', "\"{$incidentType->name}\" {$status}.");
}
```

### Pattern 6: Dynamic Icon Rendering in Tree View

**What:** Render Lucide icons dynamically by name string from the database.
**When to use:** Tree view needs to display icons stored as string names (e.g., 'Shield', 'Car').
**Example:**
```vue
<script setup lang="ts">
import * as icons from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ name: string; size?: number }>();

const iconComponent = computed(() => {
    return (icons as Record<string, any>)[props.name] ?? icons.HelpCircle;
});
</script>

<template>
    <component :is="iconComponent" :size="size ?? 16" />
</template>
```

**Important caveat:** Importing `* as icons` from lucide-vue-next pulls in ALL icons (~1500+). This is acceptable for an admin-only page that isn't performance-critical. For the IconPicker component, this import is already needed for the search functionality. Use a single shared import map.

### Pattern 7: Slide-over Form with Sheet Component

**What:** Use the existing Sheet component (shadcn-vue) for slide-over forms instead of Dialog modals.
**When to use:** This phase's create/edit forms.
**Example:**
```vue
<Sheet v-model:open="showCategoryForm">
    <SheetContent side="right" class="sm:max-w-md overflow-y-auto">
        <SheetHeader>
            <SheetTitle>{{ editingCategory ? 'Edit Category' : 'New Category' }}</SheetTitle>
            <SheetDescription>
                {{ editingCategory ? 'Update category details.' : 'Create a new incident category.' }}
            </SheetDescription>
        </SheetHeader>
        <form class="space-y-4 py-4" @submit.prevent="submitCategory">
            <!-- Form fields -->
            <SheetFooter>
                <Button type="button" variant="outline" @click="showCategoryForm = false">
                    Discard
                </Button>
                <Button type="submit" :disabled="categoryForm.processing">
                    {{ editingCategory ? 'Save Changes' : 'Create Category' }}
                </Button>
            </SheetFooter>
        </form>
    </SheetContent>
</Sheet>
```

### Anti-Patterns to Avoid
- **Single monolithic controller:** Don't combine category and type operations into one controller. Two separate controllers aligns with existing project conventions.
- **Inline validation in controllers:** Always use FormRequest classes. This is a project convention enforced in CLAUDE.md.
- **Custom sortable implementation:** Don't hand-roll drag-and-drop. vuedraggable@next handles all the complexity.
- **Full page reload after DnD:** Use `router.patch()` with `preserveState` and `preserveScroll` for seamless reorder persistence.
- **Blocking DnD UI during save:** Use optimistic UI (update local state immediately, revert on failure).

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Drag-and-drop reordering | Custom mouse event handlers, touch handlers | vuedraggable@next (4.1.0) | Handles touch, keyboard a11y, animation, placeholder, scroll during drag |
| Icon search/filter | Custom icon registry | lucide-vue-next `* as icons` import with Object.keys filter | Icons already catalogued; dynamic import pattern well-documented |
| Toast notifications | Custom notification system | vue-sonner (already installed) + `useFlashMessages` composable | Project already uses this pattern; flash messages from Laravel backend auto-trigger toasts |
| Form state management | Custom reactive forms | `useForm` from @inertiajs/vue3 | Handles processing state, errors, reset, and submission seamlessly |
| Slide-over panel | Custom overlay/drawer | Sheet from shadcn-vue (already installed) | Handles focus trap, animations, overlay, keyboard dismiss |
| Delete confirmation | Custom modal | ConfirmDialog component (already exists) | Reusable pattern used across all admin pages |

**Key insight:** The project already has all the UI primitives needed except Switch, Popover, and a DnD library. The implementation is primarily composition of existing components into a new page layout pattern (tree view instead of DataTable).

## Common Pitfalls

### Pitfall 1: vuedraggable v-model Reactivity
**What goes wrong:** vuedraggable mutates the array in place, which can conflict with Inertia's prop reactivity.
**Why it happens:** Inertia props are readonly. Dragging on an Inertia prop array causes warnings or failures.
**How to avoid:** Copy the Inertia prop data into a local `ref` using `ref(props.categories.map(...))` and work with that local copy. Sync back to server via PATCH, then let Inertia refresh the page data on success.
**Warning signs:** Vue warnings about mutating props; drag operations appearing to work but reverting on next render.

### Pitfall 2: Category Delete with FK Restrict
**What goes wrong:** Attempting to delete a category with types throws a database exception (QueryException with SQLSTATE 23000 integrity constraint violation).
**Why it happens:** `incident_types.incident_category_id` has `restrictOnDelete()` in the migration.
**How to avoid:** Check `$category->incidentTypes()->exists()` before attempting delete. Return error flash message if types exist. Disable delete button on frontend when category has types.
**Warning signs:** 500 errors on category delete; unhandled QueryException.

### Pitfall 3: Race Condition on Reorder
**What goes wrong:** Rapid drag-and-drops can send multiple PATCH requests that arrive out of order.
**Why it happens:** User drags quickly before previous reorder completes.
**How to avoid:** Debounce reorder PATCH calls (300-500ms) or disable drag during pending request. Use the final order state when sending, not incremental updates.
**Warning signs:** Sort orders becoming inconsistent; items jumping back after drag.

### Pitfall 4: Clone Slug Collision
**What goes wrong:** Cloning a type creates "Copy of X" but the auto-generated slug may collide if cloned multiple times.
**Why it happens:** `Str::slug("Copy of X")` generates the same slug each time.
**How to avoid:** The IncidentType model's `booted()` method auto-generates slugs on creation. Ensure uniqueness by checking for existing slugs and appending a counter (e.g., `copy-of-x-2`). Or simply let the unique constraint throw and handle it with a retry.
**Warning signs:** QueryException on slug unique constraint during clone.

### Pitfall 5: Dynamic Icon Import Bundle Size
**What goes wrong:** `import * as icons from 'lucide-vue-next'` imports ALL ~1500 icons, significantly increasing the admin page bundle.
**Why it happens:** Tree-shaking cannot eliminate dynamically accessed exports.
**How to avoid:** This is acceptable for admin pages (low traffic, not performance-critical). Consider code-splitting the admin routes so the icon bundle only loads for admin users. Alternatively, create a static map of icon names to components for the curated set and lazy-load the full set only on search.
**Warning signs:** Large bundle size warnings during `npm run build`; slow page load on admin pages.

### Pitfall 6: Sheet (Slide-over) Width Override
**What goes wrong:** Default shadcn Sheet has `sm:max-w-sm` which is too narrow for forms with multiple fields.
**Why it happens:** SheetContent.vue has hardcoded max-width classes.
**How to avoid:** Pass custom class to override: `<SheetContent class="sm:max-w-md">`. The Sheet component accepts a `class` prop that gets merged via `cn()`.
**Warning signs:** Form fields truncated or cramped in slide-over.

## Code Examples

Verified patterns from project codebase:

### Route Registration (following existing admin pattern)
```php
// Source: routes/web.php existing admin routes pattern
Route::middleware(['role:admin'])->group(function () {
    // ... existing routes ...

    // Category routes
    Route::get('admin/incident-types', [Admin\IncidentCategoryController::class, 'index'])
        ->name('admin.incident-types.index');
    Route::post('admin/categories', [Admin\IncidentCategoryController::class, 'store'])
        ->name('admin.categories.store');
    Route::put('admin/categories/{category}', [Admin\IncidentCategoryController::class, 'update'])
        ->name('admin.categories.update');
    Route::delete('admin/categories/{category}', [Admin\IncidentCategoryController::class, 'destroy'])
        ->name('admin.categories.destroy');
    Route::patch('admin/categories/reorder', [Admin\IncidentCategoryController::class, 'reorder'])
        ->name('admin.categories.reorder');

    // Type routes
    Route::post('admin/incident-types', [Admin\IncidentTypeController::class, 'store'])
        ->name('admin.incident-types.store');
    Route::put('admin/incident-types/{incidentType}', [Admin\IncidentTypeController::class, 'update'])
        ->name('admin.incident-types.update');
    Route::patch('admin/incident-types/{incidentType}/toggle-active', [Admin\IncidentTypeController::class, 'toggleActive'])
        ->name('admin.incident-types.toggle-active');
    Route::post('admin/incident-types/{incidentType}/clone', [Admin\IncidentTypeController::class, 'clone'])
        ->name('admin.incident-types.clone');
    Route::patch('admin/incident-types/reorder', [Admin\IncidentTypeController::class, 'reorder'])
        ->name('admin.incident-types.reorder');
});
```

### FormRequest Validation (following array-based rules pattern)
```php
// Source: StoreBarangayRequest.php pattern
class StoreIncidentCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Admin role enforced via middleware
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:incident_categories'],
            'icon' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:20', Rule::in([
                'red', 'orange', 'amber', 'yellow', 'green',
                'emerald', 'sky', 'blue', 'purple', 'rose', 'slate', 'gray',
            ])],
        ];
    }
}
```

### vuedraggable Usage for Categories
```vue
<!-- Source: vuedraggable documentation + project conventions -->
<script setup lang="ts">
import draggable from 'vuedraggable';
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { reorder as reorderCategories } from '@/actions/App/Http/Controllers/Admin/IncidentCategoryController';

const props = defineProps<{ categories: Category[] }>();
const localCategories = ref([...props.categories]);

// Sync with props when Inertia refreshes data
watch(() => props.categories, (newVal) => {
    localCategories.value = [...newVal];
});

function onCategoryDragEnd() {
    const ids = localCategories.value.map(c => c.id);
    router.patch(reorderCategories().url, { ids }, {
        preserveState: true,
        preserveScroll: true,
        onError: () => {
            // Revert on failure
            localCategories.value = [...props.categories];
        },
    });
}
</script>

<template>
    <draggable
        v-model="localCategories"
        item-key="id"
        handle=".drag-handle"
        ghost-class="opacity-50"
        @end="onCategoryDragEnd"
    >
        <template #item="{ element: category }">
            <div class="category-block">
                <!-- Category header + nested types -->
            </div>
        </template>
    </draggable>
</template>
```

### Sidebar Navigation Entry
```typescript
// Source: AppSidebar.vue existing pattern
// Add to Admin section items array:
{
    title: 'Incident Types',
    href: '/admin/incident-types',
    icon: Shield, // or appropriate icon
    permissions: ['admin'],
},
```

### Wayfinder Action Imports (following existing pattern)
```typescript
// Source: users/Index.vue existing pattern
import {
    index as incidentTypesIndex,
} from '@/actions/App/Http/Controllers/Admin/IncidentCategoryController';
import {
    store as storeCategory,
    update as updateCategory,
    destroy as destroyCategory,
    reorder as reorderCategories,
} from '@/actions/App/Http/Controllers/Admin/IncidentCategoryController';
import {
    store as storeType,
    update as updateType,
    toggleActive,
    clone as cloneType,
    reorder as reorderTypes,
} from '@/actions/App/Http/Controllers/Admin/IncidentTypeController';
```

### Flash Messages + Toast (existing pattern)
```php
// Backend: return back()->with('success', 'Category created successfully.');
// Frontend: useFlashMessages() composable auto-handles via vue-sonner
```

For optimistic UI actions (reorder, toggle) that need immediate toast feedback without page navigation:
```typescript
import { toast } from 'vue-sonner';

// Direct toast for optimistic operations
toast.success('Order saved');
toast.error('Failed to save order');
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| vuedraggable v2 (Vue 2) | vuedraggable@next v4 (Vue 3) | 2022+ | New API with `item-key` prop, `<template #item>` slot syntax |
| Dialog modals for admin CRUD | Sheet slide-over for this phase | Phase 22 | First use of Sheet for admin forms; tree view stays visible |
| Separate admin pages per entity | Combined tree page | Phase 22 | Categories + types on one page (small dataset, ~3 categories, ~7 types) |

**Deprecated/outdated:**
- `vuedraggable` v2.x: Vue 2 only. Must use `vuedraggable@next` (4.x) for Vue 3.
- `vue.draggable.next` npm package name: The correct Vue 3 package is installed via `vuedraggable@next`, not `vue-draggable-next` (which is a different community package).

## Open Questions

1. **Slug uniqueness on repeated clones**
   - What we know: IncidentType model auto-generates slug from name via `Str::slug()`. Database has unique constraint on `slug`.
   - What's unclear: When cloning "Copy of X" which already exists, `Str::slug("Copy of X")` produces the same slug.
   - Recommendation: Add slug uniqueness logic in the `booted()` creating hook: check if slug exists, append `-2`, `-3` etc. Or handle in the clone controller method by generating a unique slug before creation.

2. **Popover component installation**
   - What we know: The project has DropdownMenu but not Popover from shadcn-vue. The IconPicker needs a searchable dropdown.
   - What's unclear: Whether to install Popover or use a custom dropdown approach like FormCombobox.vue.
   - Recommendation: Install Popover (`npx shadcn-vue@latest add popover`) for the IconPicker. It provides better positioning and accessibility than a custom div. The existing FormCombobox pattern could also work but Popover is more semantically correct.

3. **Reorder route ordering conflict**
   - What we know: `PATCH /admin/categories/reorder` could conflict with `PUT /admin/categories/{category}` if Laravel resolves `reorder` as a route parameter.
   - What's unclear: Whether route registration order will cause issues.
   - Recommendation: Register the `reorder` route BEFORE the `{category}` route to ensure it takes precedence. Or use a different URL pattern like `PATCH /admin/categories-reorder`.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=IncidentCategory` |
| Full suite command | `php artisan test --compact tests/Feature/Admin/IncidentCategoryManagementTest.php tests/Feature/Admin/IncidentTypeManagementTest.php` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| CAT-01 | Admin can create category with name, icon, color | feature | `php artisan test --compact --filter="allows admin to create category"` | Wave 0 |
| CAT-02 | Admin can edit category; admin can delete empty category; delete blocked when types exist | feature | `php artisan test --compact --filter="category"` | Wave 0 |
| CAT-03 | Admin can reorder categories via PATCH | feature | `php artisan test --compact --filter="reorder categories"` | Wave 0 |
| TYPE-01 | Admin can create type within category | feature | `php artisan test --compact --filter="allows admin to create type"` | Wave 0 |
| TYPE-02 | Admin can edit type and reassign category | feature | `php artisan test --compact --filter="allows admin to update type"` | Wave 0 |
| TYPE-03 | Admin can toggle type active/inactive | feature | `php artisan test --compact --filter="toggle"` | Wave 0 |
| TYPE-04 | Admin can set allowed_roles on type | feature | `php artisan test --compact --filter="allowed_roles"` | Wave 0 |
| TYPE-05 | Admin can clone type with deep copy | feature | `php artisan test --compact --filter="clone"` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/Admin/IncidentCategoryManagementTest.php tests/Feature/Admin/IncidentTypeManagementTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Admin/IncidentCategoryManagementTest.php` -- covers CAT-01, CAT-02, CAT-03
- [ ] `tests/Feature/Admin/IncidentTypeManagementTest.php` -- covers TYPE-01, TYPE-02, TYPE-03, TYPE-04, TYPE-05

## Sources

### Primary (HIGH confidence)
- Project codebase: `app/Models/IncidentCategory.php`, `app/Models/IncidentType.php` -- verified models exist with correct fields, relationships, scopes
- Project codebase: `app/Http/Controllers/Admin/BarangayController.php`, `UserController.php` -- verified admin CRUD patterns
- Project codebase: `resources/js/components/ui/sheet/` -- verified Sheet component exists with side prop and class override
- Project codebase: `database/migrations/` -- verified FK restrict, unique constraints, column types
- Project codebase: `database/factories/` -- verified factories exist with useful states
- Project codebase: `package.json` -- verified installed dependencies
- Project codebase: `tests/Feature/Admin/BarangayManagementTest.php` -- verified test patterns

### Secondary (MEDIUM confidence)
- [lucide.dev/guide/packages/lucide-vue-next](https://lucide.dev/guide/packages/lucide-vue-next) -- dynamic icon rendering patterns; `Icon` component with `iconNode` prop
- [npm registry](https://www.npmjs.com/package/vuedraggable) -- vuedraggable@next v4.1.0 verified current
- [sortablejs.github.io/vue.draggable.next](https://sortablejs.github.io/vue.draggable.next/) -- vuedraggable Vue 3 API documentation

### Tertiary (LOW confidence)
- [vue-draggable-plus](https://vue-draggable-plus.pages.dev/en/) -- alternative DnD library, not recommended for this project

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all libraries verified against npm registry and project package.json
- Architecture: HIGH - follows verified existing project patterns closely
- Pitfalls: HIGH - identified from real project code analysis (FK restrict, slug uniqueness, Sheet width)
- Drag-and-drop: MEDIUM - vuedraggable@next is well-documented but integration with Inertia's prop system needs care

**Research date:** 2026-03-18
**Valid until:** 2026-04-18 (30 days -- stable domain, no fast-moving dependencies)
