# Phase 15: Department Admin CRUD - Research

**Researched:** 2026-03-16
**Domain:** Laravel Admin CRUD (Barangay pattern clone)
**Confidence:** HIGH

---

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- **name** (required) — full department name (e.g., "Philippine National Police - Navotas")
- **abbreviation** (required) — short code, 3-10 chars (e.g., "PNP", "BFP", "CDRRMO")
- **phone** (optional) — contact phone number for the department
- **head_name** (optional) — name of the department head/contact person
- **description** (optional) — text description of responsibilities
- **is_active** (boolean, default true) — active departments appear in assignment dropdowns; inactive ones are hidden but preserved
- Add "Departments" under the existing Admin section in the sidebar, alongside Barangays, Operators, Users, and Audit Log
- No delete functionality — deactivate only (toggle active/inactive via edit form or inline toggle)
- Inactive departments are hidden from assignment dropdowns but preserved in DB for ticket history integrity
- Follow the established Barangay CRUD pattern exactly (Dialog modals, DataTable, FilterBar, FormField components)

### Claude's Discretion
- Exact DataTable column layout and sort defaults
- Form field ordering in the Dialog modal
- Whether abbreviation is auto-uppercased or free-text
- Filter bar configuration (search + active/inactive filter)

### Deferred Ideas (OUT OF SCOPE)
None — discussion stayed within phase scope
</user_constraints>

---

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| ASGN-01 | Admin can create, edit, activate/deactivate departments via CRUD interface | Fully covered by Barangay clone pattern — controller, FormRequests, Vue page, routes, sidebar, TypeScript type |
</phase_requirements>

---

## Summary

This phase is a direct structural clone of the existing Barangay CRUD, adapted for departments with a different field set. The codebase already has every building block: `BarangayController`, `StoreBarangayRequest`, `UpdateBarangayRequest`, `admin/barangays/Index.vue`, a factory, a Pest test suite, and a Spatie Activity Log integration. The planner should treat this as a "clone and adapt" task, not a from-scratch build.

The one meaningful difference from Barangay is that departments have no `destroy` action (deactivate only). The Vue page should omit the delete button and `ConfirmDialog` entirely. The `description` field is the only multi-line field in the project so far — it uses the existing `Textarea` UI component (`resources/js/components/ui/textarea/Textarea.vue`) inline in the Dialog rather than through `FormField` (which only wraps `Input`).

**Primary recommendation:** Clone `BarangayController` → `DepartmentController`, clone `StoreBarangayRequest` → `StoreDepartmentRequest`, clone `UpdateBarangayRequest` → `UpdateDepartmentRequest`, clone `admin/barangays/Index.vue` → `admin/departments/Index.vue`. Add four entries to `routes/web.php` (index, store, update — skip destroy), one item to `AppSidebar.vue`, and one interface to `resources/js/types/admin.ts`.

---

## Standard Stack

### Core (all already installed)
| Library | Purpose | Source |
|---------|---------|--------|
| Laravel 12 Eloquent | Model + DB interaction | Existing project |
| Inertia Laravel v2 | Server-side rendering to Vue | Existing project |
| `@inertiajs/vue3` v2 | `useForm`, `router`, `Head` | Existing project |
| Spatie Activity Log | Audit trail on model changes | Existing Barangay model |
| TanStack Vue Table | DataTable column sort | Existing DataTable component |
| Tailwind CSS v4 | Styling | Existing project |
| Lucide Vue Next | Icons | Existing sidebar imports |
| Pest v4 | Feature tests | Existing test suite |

### No new dependencies required
All libraries are already present. No `npm install` or `composer require` needed.

---

## Architecture Patterns

### Recommended File Structure
```
app/
  Http/
    Controllers/Admin/
      DepartmentController.php        ← clone of BarangayController
    Requests/Admin/
      StoreDepartmentRequest.php      ← clone of StoreBarangayRequest
      UpdateDepartmentRequest.php     ← clone of UpdateBarangayRequest
  Models/
    Department.php                    ← new model

database/
  migrations/
    YYYY_MM_DD_create_departments_table.php
  factories/
    DepartmentFactory.php

resources/js/
  pages/admin/departments/
    Index.vue                         ← clone of admin/barangays/Index.vue
  types/admin.ts                      ← add AdminDepartment interface

tests/Feature/Admin/
  DepartmentManagementTest.php        ← clone of BarangayManagementTest.php
```

### Pattern: Controller with SORTABLE_COLUMNS
Follow `BarangayController` exactly. Three actions: `index`, `store`, `update`. No `destroy`.

```php
// Source: app/Http/Controllers/Admin/BarangayController.php (verified)
private const SORTABLE_COLUMNS = [
    'name',
    'abbreviation',
    'is_active',
    'created_at',
];

public function index(Request $request): Response
{
    $filters = $request->only(['search', 'status']);

    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort')
        : 'name';

    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
    $perPage = min((int) $request->input('per_page', 25), 100);

    $departments = Department::query()
        ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")
            ->orWhere('abbreviation', 'like', "%{$s}%"))
        ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('is_active', $v === 'active'))
        ->orderBy($sort, $direction)
        ->paginate($perPage)
        ->withQueryString();

    return Inertia::render('admin/departments/Index', [
        'departments' => $departments,
        'filters' => $filters,
    ]);
}
```

### Pattern: FormRequest Validation
Store requires `name` unique, `abbreviation` unique and length-constrained. Update uses ignore-self unique rule.

```php
// Source: app/Http/Requests/Admin/StoreBarangayRequest.php (verified)

// StoreDepartmentRequest
'name'         => ['required', 'string', 'max:255', 'unique:departments'],
'abbreviation' => ['required', 'string', 'min:3', 'max:10', 'unique:departments'],
'phone'        => ['nullable', 'string', 'max:50'],
'head_name'    => ['nullable', 'string', 'max:255'],
'description'  => ['nullable', 'string', 'max:1000'],

// UpdateDepartmentRequest (ignore self on unique)
'name'         => ['required', 'string', 'max:255', 'unique:departments,name,'.$departmentId],
'abbreviation' => ['required', 'string', 'min:3', 'max:10', 'unique:departments,abbreviation,'.$departmentId],
'phone'        => ['nullable', 'string', 'max:50'],
'head_name'    => ['nullable', 'string', 'max:255'],
'description'  => ['nullable', 'string', 'max:1000'],
'is_active'    => ['boolean'],
```

### Pattern: Model with Activity Log
Clone Barangay model. Include `HasFactory`, `LogsActivity`, `SoftDeletes`. No `HasMany` relations needed yet (tickets come in Phase 18).

```php
// Source: app/Models/Barangay.php (verified)
protected $fillable = [
    'name', 'abbreviation', 'phone', 'head_name', 'description', 'is_active',
];

protected function casts(): array
{
    return ['is_active' => 'boolean'];
}

public function getActivitylogOptions(): LogOptions
{
    return LogOptions::defaults()
        ->logFillable()
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs()
        ->useLogName('department');
}
```

### Pattern: Route Registration
Add under `role:admin` middleware group in `routes/web.php`, following the barangays block.

```php
// Source: routes/web.php (verified)
Route::get('admin/departments', [Admin\DepartmentController::class, 'index'])->name('admin.departments.index');
Route::post('admin/departments', [Admin\DepartmentController::class, 'store'])->name('admin.departments.store');
Route::put('admin/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('admin.departments.update');
// NO destroy route — deactivate only
```

### Pattern: Sidebar Item
Insert before "Audit Log" in the Admin section of `AppSidebar.vue`. Import a suitable icon from `lucide-vue-next` (e.g., `Building2` for departments).

```typescript
// Source: resources/js/components/AppSidebar.vue (verified)
{
    title: 'Departments',
    href: '/admin/departments',
    icon: Building2,
    permissions: ['admin'],
},
```

### Pattern: TypeScript Type
Add to `resources/js/types/admin.ts` following the `AdminBarangay` interface pattern.

```typescript
// Source: resources/js/types/admin.ts (verified)
export interface AdminDepartment {
    id: number;
    name: string;
    abbreviation: string;
    phone: string | null;
    head_name: string | null;
    description: string | null;
    is_active: boolean;
    created_at: string;
}
```

### Pattern: Vue Page — Key Differences from Barangay
1. **No delete**: Remove `Trash2` import, `destroy` Wayfinder import, `showDeleteDialog` ref, `openDeleteDialog`, `handleDelete`, and `<ConfirmDialog>` from template.
2. **Status filter**: The FilterBar for departments should include a `select` filter for `status` (All / Active / Inactive) in addition to search, since departments are few and filtering by active state is important.
3. **Description textarea**: `FormField` only wraps `<Input>`. For the `description` field, use `<Textarea>` from `@/components/ui/textarea` directly with a `<Label>` and `<InputError>`, following the inline pattern from the codebase.
4. **Columns**: Recommended — name (sortable), abbreviation (sortable), head_name (nullable, "-"), status badge (sortable on `is_active`), created_at (sortable), actions (edit only).

### Pattern: Filter Bar with Status Filter

```typescript
// Source: resources/js/types/components.ts FilterConfig (verified)
const filterConfigs: FilterConfig[] = [
    { key: 'search', type: 'search', label: 'Search', placeholder: 'Search by name or abbreviation...' },
    {
        key: 'status',
        type: 'select',
        label: 'Status',
        placeholder: 'All',
        options: [
            { value: 'active', label: 'Active' },
            { value: 'inactive', label: 'Inactive' },
        ],
    },
];
```

### Pattern: Migration Schema
Follow the Barangay migration exactly. Use `string` for short fields, `text` for description.

```php
// Source: database/migrations/0001_01_01_000006_create_barangays_table.php (verified)
Schema::create('departments', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('abbreviation', 10)->unique();
    $table->string('phone', 50)->nullable();
    $table->string('head_name')->nullable();
    $table->text('description')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

Note: `softDeletes()` is required because the Barangay model uses `SoftDeletes` and this pattern should be consistent — soft deletes also protect against accidental data loss on future ticket history.

### Anti-Patterns to Avoid
- **Adding a destroy route**: The user explicitly locked "no delete." Do not add `Route::delete` or a `destroy` method.
- **Separate edit page**: Admin CRUD uses Dialog modals only — no `Edit.vue` pages.
- **Raw `DB::` queries**: Use `Department::query()` with Eloquent.
- **`env()` in code**: Already handled by config; no new config values needed for this phase.
- **Hand-rolling textarea**: Use the existing `@/components/ui/textarea/Textarea.vue` component.

---

## Don't Hand-Roll

| Problem | Don't Build | Use Instead |
|---------|-------------|-------------|
| Pagination | Custom pagination | `->paginate()->withQueryString()` + `DataTablePagination` component |
| Sort/filter state | Custom URL state | `useTableFilters` composable |
| Form validation errors | Manual error display | `FormField` (wraps `InputError`) or `InputError` component directly |
| Status display | Custom badge CSS | `StatusBadge` component with `active`/`inactive` variants |
| Audit logging | Manual log writes | `LogsActivity` trait on model |
| Route type safety | String URLs | Wayfinder-generated functions from `@/actions/App/Http/Controllers/Admin/DepartmentController` |

---

## Common Pitfalls

### Pitfall 1: Using FormField for Textarea
**What goes wrong:** `FormField` renders an `<Input>` element; passing `type="textarea"` will not produce a multi-line field.
**Why it happens:** `FormField` is a thin wrapper specifically over `<Input>`.
**How to avoid:** For `description`, compose manually: `<Label>`, `<Textarea v-model="...">`, `<InputError>`. The `Textarea` component lives at `@/components/ui/textarea`.
**Warning signs:** Single-line field where multi-line is expected.

### Pitfall 2: Forgetting SoftDeletes in Migration
**What goes wrong:** The `Department` model uses `SoftDeletes` but the migration has no `$table->softDeletes()`, causing an SQL error on any soft-delete operation.
**Why it happens:** Forgetting to mirror the Barangay migration's `SoftDeletes` trait use.
**How to avoid:** Always include `$table->softDeletes()` when the model uses the `SoftDeletes` trait.

### Pitfall 3: Unique Constraint Breaks on Self-Update
**What goes wrong:** Updating a department name to the same value fails validation because `unique:departments` finds the existing row.
**Why it happens:** The `Store` request rule is reused without modification in `Update`.
**How to avoid:** `UpdateDepartmentRequest` must use `'unique:departments,name,'.$departmentId` (ignore self pattern), matching `UpdateBarangayRequest`.

### Pitfall 4: Wayfinder Not Generated After Route Registration
**What goes wrong:** Importing from `@/actions/App/Http/Controllers/Admin/DepartmentController` fails at compile time because Wayfinder has not regenerated.
**Why it happens:** Wayfinder generates TypeScript files from routes; new routes need a rebuild.
**How to avoid:** After adding routes to `web.php`, run `php artisan wayfinder:generate` (or `npm run build`) before writing Vue code that imports from `@/actions`.
**Warning signs:** TypeScript import errors for the new controller path.

### Pitfall 5: Status Filter Not Applied Server-Side
**What goes wrong:** Status filter UI appears but all records still show because the controller query doesn't handle the `status` parameter.
**Why it happens:** Adding filter UI without wiring the `when()` clause in the controller.
**How to avoid:** Controller `index` must handle `$filters['status']` with `->when($filters['status'] ?? null, fn ($q, $v) => $q->where('is_active', $v === 'active'))`.

---

## Code Examples

### Factory

```php
// Pattern source: database/factories/BarangayFactory.php (verified)
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->company(),
            'abbreviation'=> strtoupper(fake()->unique()->lexify('???')),
            'phone'       => fake()->optional()->phoneNumber(),
            'head_name'   => fake()->optional()->name(),
            'description' => fake()->optional()->sentence(),
            'is_active'   => true,
        ];
    }
}
```

### Pest Test Structure

```php
// Pattern source: tests/Feature/Admin/BarangayManagementTest.php (verified)
it('rejects non-admin from accessing admin departments', function () { ... });
it('allows admin to list departments', function () { ... });
it('allows admin to create department', function () { ... });
it('allows admin to update department', function () { ... });
it('allows admin to deactivate department via update', function () { ... });
it('rejects duplicate department name on create', function () { ... });
it('rejects duplicate abbreviation on create', function () { ... });
// No delete test — deactivate only
```

---

## State of the Art

| Old Approach | Current Approach | Impact |
|--------------|------------------|--------|
| Separate create/edit pages | Dialog modals on index page | Already established — follow it |
| `$casts` property | `casts()` method | Use `casts()` method on model |
| Manual activity logging | Spatie `LogsActivity` trait | Already on Barangay — clone it |

---

## Open Questions

1. **Abbreviation casing — auto-uppercase or free-text?**
   - What we know: Left to Claude's discretion
   - Recommendation: Auto-uppercase on the frontend (transform input to uppercase on `input` event) and add `strtoupper()` in the controller or model mutator to guarantee DB consistency. This is simpler than a custom validation rule and matches common government system conventions.

2. **Textarea in Dialog height**
   - What we know: `description` is the first `text` column in admin Dialogs; no existing precedent.
   - Recommendation: Use `rows="3"` attribute on the `<Textarea>` component. The Dialog is `max-w-lg` so this fits without scroll.

---

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=DepartmentManagement` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements → Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| ASGN-01 | Non-admin rejected from department CRUD | Feature | `php artisan test --compact --filter="rejects non-admin from accessing admin departments"` | Wave 0 |
| ASGN-01 | Admin can list departments | Feature | `php artisan test --compact --filter="allows admin to list departments"` | Wave 0 |
| ASGN-01 | Admin can create department | Feature | `php artisan test --compact --filter="allows admin to create department"` | Wave 0 |
| ASGN-01 | Admin can edit department | Feature | `php artisan test --compact --filter="allows admin to update department"` | Wave 0 |
| ASGN-01 | Admin can deactivate department | Feature | `php artisan test --compact --filter="allows admin to deactivate department"` | Wave 0 |
| ASGN-01 | Duplicate name rejected | Feature | `php artisan test --compact --filter="rejects duplicate department name"` | Wave 0 |
| ASGN-01 | Duplicate abbreviation rejected | Feature | `php artisan test --compact --filter="rejects duplicate abbreviation"` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=DepartmentManagement`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Admin/DepartmentManagementTest.php` — covers all ASGN-01 scenarios above (clone of `BarangayManagementTest.php`)

---

## Sources

### Primary (HIGH confidence)
- `app/Http/Controllers/Admin/BarangayController.php` — exact controller pattern to clone
- `app/Http/Requests/Admin/StoreBarangayRequest.php` — FormRequest validation pattern
- `app/Http/Requests/Admin/UpdateBarangayRequest.php` — ignore-self unique pattern
- `app/Models/Barangay.php` — model structure with Spatie Activity Log
- `resources/js/pages/admin/barangays/Index.vue` — full Vue CRUD page pattern
- `resources/js/components/AppSidebar.vue` — Admin section structure for sidebar insertion
- `resources/js/types/admin.ts` — TypeScript interface pattern
- `resources/js/types/components.ts` — `FilterConfig` type with `select` option structure
- `resources/js/components/FilterBar.vue` — search + select filter rendering
- `resources/js/components/FormField.vue` — Input-only wrapper (Textarea must be composed manually)
- `resources/js/components/StatusBadge.vue` — `active`/`inactive` variants confirmed present
- `resources/js/components/ui/textarea/Textarea.vue` — Textarea component confirmed present
- `routes/web.php` — Admin route group pattern
- `tests/Feature/Admin/BarangayManagementTest.php` — test structure to clone
- `.planning/config.json` — `nyquist_validation: true` confirmed

---

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH — all libraries already in the project, patterns verified by reading source files
- Architecture: HIGH — direct clone of an existing, working feature; no new patterns required
- Pitfalls: HIGH — identified by diff-ing department fields against barangay fields and examining component internals

**Research date:** 2026-03-16
**Valid until:** 2026-04-16 (stable internal codebase, not dependent on external package releases)
