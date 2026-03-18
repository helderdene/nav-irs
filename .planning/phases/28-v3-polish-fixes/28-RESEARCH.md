# Phase 28: v3.0 Polish & Fixes - Research

**Researched:** 2026-03-19
**Domain:** Bug fixes, type corrections, dead code removal, test fixes
**Confidence:** HIGH

## Summary

Phase 28 is a gap closure phase addressing 9 tech debt items identified by the v3.0 milestone audit. Every issue has been investigated by reading the actual code -- all problems are straightforward, well-scoped, and require no external library research or architectural decisions. The fixes span three categories: (1) integration gaps where frontend code references missing backend features or incorrect types, (2) dead code left over from the migration to dynamic incident types, and (3) pre-existing test failures.

The AuditLogTest failures are caused by the enforced morph map in `AppServiceProvider` -- tests assert `User::class` (the FQCN) but `Relation::enforceMorphMap` stores the alias `'user'` instead. The ReportExportTest OOM is a cumulative memory issue when running the full suite at PHP's default 128M limit -- individual test files pass fine. The fix is to set `memory_limit` in phpunit.xml.

**Primary recommendation:** Group fixes into two waves -- (1) code fixes for INT-01 through INT-03 plus dead code removal, (2) test fixes. All items are independent and can be addressed in any order.

## Standard Stack

No new dependencies required. All fixes use existing project tools:

| Library | Version | Purpose |
|---------|---------|---------|
| Laravel | v12 | Backend framework (morph map, gates, validation) |
| Vue 3 | v3 | Frontend (TypeIndex.vue, Fields.vue) |
| Inertia | v2 | Page rendering |
| Pest | v4 | Test framework |
| Wayfinder | v0 | Route-to-TypeScript generation |

**No packages to install.**

## Architecture Patterns

This phase does not introduce new architecture. It cleans up existing patterns.

### Fix Pattern 1: Remove UI Affordance for Unimplemented Feature (INT-01)

**What:** The Edit Incident button in `TypeIndex.vue` calls `navigateToEdit()` which visits `/incidents/{id}/edit`, a route that does not exist. No edit route, no edit controller method, no edit page.

**Decision:** Remove the Edit button and `navigateToEdit()` function entirely. Incident editing is not a v3.0 requirement. The button was carried forward from Phase 25 as a UI affordance for a future feature.

**Affected locations:**
- `resources/js/pages/incidents/TypeIndex.vue` lines 239-248 (table action button render function using `h()`)
- `resources/js/pages/incidents/TypeIndex.vue` lines 350-352 (`navigateToEdit` function)
- `resources/js/pages/incidents/TypeIndex.vue` lines 466-472 (card view `CardActionMenu` `@edit` handler)
- `resources/js/pages/incidents/TypeIndex.vue` lines 756-765 (view modal footer Edit button)
- `canEdit()` function (lines 41-52) can also be removed since it only gates the edit action

### Fix Pattern 2: Add Missing Field to TypeScript Type (INT-02)

**What:** Backend sends `ticket_info.id` (IncidentListingController line 62 selects `['id', 'tracking_number', 'status', 'department_id']`), but `IncidentRow.ticket_info` type in `resources/js/types/incident.ts` does not include `id`. The `TypeIndex.vue` template accesses `ticket_info.id` on line 731 for the "View Ticket" link.

**Fix:** Add `id: number` to the `ticket_info` type in `resources/js/types/incident.ts`:
```typescript
ticket_info: {
    id: number;           // <-- add this
    tracking_number: string;
    status: string;
    department_id: number | null;
} | null;
```

### Fix Pattern 3: Preserve `auto_fill_enforcer` Through Admin Save (INT-03)

**What:** The `auto_fill_enforcer` boolean flag exists in:
- `resources/js/components/IncidentForm/types.ts` (FieldSchemaEntry -- form-side type)
- `resources/js/components/IncidentForm/IncidentForm.vue` (used at line 138 to auto-populate enforcer name)

But is MISSING from:
- `resources/js/types/admin.ts` (FieldSchemaEntry -- admin-side type, line 69-78)
- `resources/js/pages/admin/incident-types/Fields.vue` (field builder UI -- does not preserve the flag)
- `app/Services/FieldSchemaValidator.php` (backend validator -- does not validate it)

When admin saves field schema through the builder UI, the `saveField()` function (Fields.vue line 199-237) constructs a new `FieldSchemaEntry` object from `fieldForm` properties. The `fieldForm` reactive object (line 79-86) does NOT include `auto_fill_enforcer`, so any existing field with this flag will have it stripped on save.

**Fix (3 parts):**
1. Add `auto_fill_enforcer?: boolean` to `FieldSchemaEntry` in `resources/js/types/admin.ts`
2. Add `auto_fill_enforcer` to `fieldForm` reactive state in `Fields.vue`, carry it through `openEditDialog()` and `saveField()`
3. Optionally add a checkbox in the field dialog UI for combobox/text fields (or at minimum preserve the flag silently through save round-trips)

Backend note: The `FieldSchemaValidator` does NOT need to validate `auto_fill_enforcer` because it is an optional boolean that the validator ignores (extra keys pass through). The field_schema is stored as JSON and any extra keys are preserved by `$incidentType->update(['field_schema' => ...])`. The issue is purely frontend -- the admin UI reconstructs the object without the flag.

### Fix Pattern 4: Remove Dead Code

**Dead `enforcerNames` prop (IncidentController.php lines 29-47, 60):**
- Queries 3 tables (users with enforcer role, incidents with enforcer_name, incidents with ctpmo_name)
- Passes result as `enforcerNames` prop to `incidents/Create` page
- Frontend `Create.vue` does NOT use this prop (the dynamic form auto-fills enforcer name from auth user)
- **Fix:** Remove lines 29-47 and the `'enforcerNames' => $enforcerNames` line 60

**Dead `create-dynamic-incident` gate (AppServiceProvider.php lines 68-79):**
- Defined but never called anywhere in the codebase
- Authorization is handled by `StoreDynamicIncidentRequest::authorize()` which does the same role intersection check inline
- **Fix:** Remove the `registerGates()` method and its call in `boot()`. Remove unused imports (`Gate`, `IncidentType`).

**Stale Wayfinder action files (6 files):**
Controllers were deleted in Phase 27 but Wayfinder-generated TypeScript files remain:
- `resources/js/actions/App/Http/Controllers/AccidentController.ts`
- `resources/js/actions/App/Http/Controllers/ApprehensionController.ts`
- `resources/js/actions/App/Http/Controllers/CctvRequestController.ts`
- `resources/js/actions/App/Http/Controllers/ElectricalIncidentController.ts`
- `resources/js/actions/App/Http/Controllers/ViolationController.ts`
- `resources/js/actions/App/Http/Controllers/WasteDisposalController.ts`

The `index.ts` barrel file at `resources/js/actions/App/Http/Controllers/index.ts` still imports and re-exports all 6 deleted controllers.

**Fix:** Delete the 6 `.ts` files. Then run `php artisan wayfinder:generate` to regenerate the index files (or manually update the index.ts to remove the 6 imports and object entries).

### Fix Pattern 5: Fix AuditLogTest Failures

**Root cause:** `Relation::enforceMorphMap()` in `AppServiceProvider` maps `'user' => User::class` and `'barangay' => Barangay::class`. This means Eloquent stores morph aliases (`user`, `barangay`) instead of fully-qualified class names in the database.

**Failing assertions:**
- `tests/Feature/AuditLogTest.php:21` -- asserts `$activity->causer_type` equals `User::class` but gets `'user'`
- `tests/Feature/AuditLogTest.php:61` -- asserts `$activity->subject_type` equals `Barangay::class` but gets `'barangay'`

**Fix:** Change assertions to use morph aliases:
```php
// Line 21: change User::class to 'user'
->and($activity->causer_type)->toBe('user')
// Line 23: change Barangay::class to 'barangay'
->and($activity->subject_type)->toBe('barangay')
// Line 61: change Barangay::class to 'barangay'
->and($activity->subject_type)->toBe('barangay');
```

### Fix Pattern 6: Fix ReportExportTest OOM

**Root cause:** PHP default `memory_limit` is 128M. When running the full test suite (374 tests), cumulative memory from export tests (ZipStream-PHP for Excel generation) exceeds 128M. Individual test files pass fine.

**Fix:** Add `memory_limit` to `phpunit.xml`:
```xml
<php>
    <ini name="memory_limit" value="256M"/>
    <!-- existing env vars -->
</php>
```

Alternative: Add `ini_set('memory_limit', '256M')` in the specific export test files' `beforeEach`.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Wayfinder file cleanup | Manual index.ts editing | `php artisan wayfinder:generate` | Wayfinder regenerates barrel files correctly |
| Morph type resolution | Custom helper to resolve aliases | Morph alias strings directly in assertions | `enforceMorphMap` is the system of record |

## Common Pitfalls

### Pitfall 1: Wayfinder Index Drift
**What goes wrong:** Deleting Wayfinder .ts files without regenerating index files leaves broken imports that cause build failures.
**Why it happens:** Wayfinder generates barrel index.ts files that re-export all controllers.
**How to avoid:** After deleting stale action files, run `php artisan wayfinder:generate` to regenerate all index files.
**Warning signs:** `npm run build` fails with import resolution errors.

### Pitfall 2: Auto-Fill Enforcer Flag Silently Lost
**What goes wrong:** Admin edits an unrelated property (like label or required) on a field that has `auto_fill_enforcer: true`, and the flag disappears.
**Why it happens:** The `saveField()` function constructs a fresh object from `fieldForm` state, which does not include `auto_fill_enforcer`.
**How to avoid:** Carry all existing field properties through the edit/save cycle. Use spread operator to preserve unknown/extra properties.
**Warning signs:** Enforcer auto-fill stops working after admin edits any field on the affected type.

### Pitfall 3: Memory Limit Only Manifests in Full Suite
**What goes wrong:** Individual test files pass but the full suite OOMs.
**Why it happens:** PHP default 128M is insufficient when many export tests accumulate ZipStream buffers in a single process.
**How to avoid:** Set `memory_limit` in phpunit.xml.
**Warning signs:** CI passes individual test runs but fails on full suite.

### Pitfall 4: Edit Button Removal Must Be Complete
**What goes wrong:** Removing the edit button from one view mode but not the other (table vs. card vs. modal).
**Why it happens:** TypeIndex.vue has 3 places where edit is triggered: table row action (h() render function), card `CardActionMenu`, and modal footer button.
**How to avoid:** Search for ALL occurrences of `navigateToEdit`, `canEdit`, and edit-related UI in the component.

## Code Examples

### AuditLogTest Fix (verified against AppServiceProvider morph map)
```php
// Before (fails):
->and($activity->causer_type)->toBe(User::class)
->and($activity->subject_type)->toBe(Barangay::class)

// After (matches enforced morph map aliases):
->and($activity->causer_type)->toBe('user')
->and($activity->subject_type)->toBe('barangay')
```

### IncidentRow Type Fix
```typescript
// resources/js/types/incident.ts
ticket_info: {
    id: number;
    tracking_number: string;
    status: string;
    department_id: number | null;
} | null;
```

### Admin FieldSchemaEntry Type Fix
```typescript
// resources/js/types/admin.ts
export interface FieldSchemaEntry {
    key: string;
    type: string;
    label: string;
    required: boolean;
    sort_order: number;
    options?: string[];
    allow_custom?: boolean;
    auto_fill_enforcer?: boolean;  // <-- add
    placeholder?: string;
}
```

### phpunit.xml Memory Fix
```xml
<php>
    <ini name="memory_limit" value="256M"/>
    <env name="APP_ENV" value="testing"/>
    <!-- ... rest of existing env vars -->
</php>
```

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | phpunit.xml |
| Quick run command | `php artisan test --compact --filter=TestName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Audit ID | Behavior | Test Type | Automated Command | File Exists? |
|----------|----------|-----------|-------------------|-------------|
| INT-01 | Edit button removed (no 404) | manual | Visual inspection | N/A |
| INT-02 | `ticket_info.id` in TS type | manual | TypeScript compilation (`npm run build`) | N/A |
| INT-03 | `auto_fill_enforcer` preserved on save | feature | `php artisan test --compact --filter=FieldSchemaTest` | Needs check |
| TD-01 | AuditLogTest passes | unit | `php artisan test --compact tests/Feature/AuditLogTest.php` | Exists |
| TD-02 | ReportExportTest passes (no OOM) | feature | `php artisan test --compact` | Exists |
| TD-03 | Dead enforcerNames code removed | manual | Grep for `enforcerNames` | N/A |
| TD-04 | Dead gate removed | manual | Grep for `create-dynamic-incident` | N/A |
| TD-05 | Stale Wayfinder files removed | manual | `npm run build` (no import errors) | N/A |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=AuditLogTest` + `npm run build`
- **Per wave merge:** `php artisan test --compact` (full suite, verifies OOM fix)
- **Phase gate:** Full suite green with 0 failures

### Wave 0 Gaps
None -- existing test infrastructure covers all phase requirements. The AuditLogTest and ReportExportTest files already exist and just need fixes to pass.

## Open Questions

1. **Should the Edit button be hidden or replaced with a "coming soon" tooltip?**
   - What we know: No edit route exists. No v3.0 requirement covers editing. The button causes a 404.
   - Recommendation: Remove entirely. A "coming soon" tooltip would be confusing. If editing is added later, a new phase will implement it properly.

2. **Should `auto_fill_enforcer` have an admin UI checkbox or just be silently preserved?**
   - What we know: Currently only set via seeder data. No admin UI to configure it.
   - Recommendation: At minimum preserve the flag through save round-trips. Adding a UI checkbox is low effort and would be the complete fix, but the immediate priority is preventing data loss on save.

## Sources

### Primary (HIGH confidence)
- Direct code inspection of all affected files (verified via Read/Grep tools)
- Test suite execution (`php artisan test --compact`) confirming exact failure messages
- `php -d memory_limit=512M vendor/bin/pest --compact` confirming 2 failures + OOM is memory-only

### Verification Evidence
- AuditLogTest failures: `causer_type` returns `'user'` not `'App\Models\User'` (morph map enforced)
- ReportExportTest OOM: ZipStream-PHP at 128M limit, passes at 512M (374 tests, 1830 assertions)
- All 6 deleted controllers confirmed missing from `app/Http/Controllers/`
- `enforcerNames` confirmed not referenced in any frontend file
- `create-dynamic-incident` gate confirmed not called anywhere in codebase

## Metadata

**Confidence breakdown:**
- Integration fixes (INT-01/02/03): HIGH - direct code inspection, root causes identified
- Dead code removal: HIGH - grep confirms no references
- Test fixes: HIGH - ran tests, exact failure messages captured
- Memory fix: HIGH - verified 512M resolves OOM

**Research date:** 2026-03-19
**Valid until:** Indefinite (fixes are against current codebase state, not evolving APIs)
