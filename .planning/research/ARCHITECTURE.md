# Architecture Patterns: Dynamic Incident Types & Custom Field Builder

**Domain:** Schema-driven dynamic form system for government incident tracking
**Researched:** 2026-03-18
**Overall confidence:** HIGH (based on thorough code analysis + ecosystem research)

## Current Architecture Inventory

Before designing the new system, here is a precise map of every component that references hardcoded incident types. Each of these must be migrated or adapted.

### Backend (PHP/Laravel)

| Component | Location | Hardcoding | Impact |
|-----------|----------|------------|--------|
| **7 Eloquent models** | `app/Models/{CctvRequest,Violation,Accident,Apprehension,WasteDisposal,ElectricalIncident}.php` + ViolationNoOvr shares Violation model | Each has own table, fillable, casts, media collections, scoped filters | HIGH - core data layer |
| **IncidentService** | `app/Services/IncidentService.php` | `$typeMap` array mapping 7 types to models/modules/suffixes/routes; `mapPayload()` with 7-branch match; `handlePhotos()` with 7-branch slot map | HIGH - orchestration hub |
| **DocumentNumberService** | `app/Services/DocumentNumberService.php` | Module string + suffix passed from IncidentService | MEDIUM - needs dynamic module/suffix |
| **TicketService** | `app/Services/TicketService.php` | `syncIncidentStatus()` has instanceof checks for CctvRequest, Violation | MEDIUM - status sync logic |
| **DashboardService** | `app/Services/DashboardService.php` | 6 model references in `$modules`, per-model date columns, `INCIDENT_TYPE_LABELS` constant, per-model `withCount` on Barangay | HIGH - analytics pipeline |
| **ReportService** | `app/Services/ReportService.php` | `MODULES` constant mapping 6 models, `MODULE_LABELS` | MEDIUM - reporting |
| **StoreIncidentRequest** | `app/Http/Requests/Incident/StoreIncidentRequest.php` | `in:request,vio-ovr,...` validation; 7-branch `typeRules()` match | HIGH - validation layer |
| **IncidentController** | `app/Http/Controllers/IncidentController.php` | `getAllowedTypes()` hardcoded lists; passes `CctvRequest::CASE_TYPES` | MEDIUM - entry point |
| **6 Module Controllers** | `app/Http/Controllers/{CctvRequest,Violation,...}Controller.php` | Per-type index/update/destroy/export with model-specific queries | HIGH - CRUD endpoints |
| **AppServiceProvider** | `app/Providers/AppServiceProvider.php` | `enforceMorphMap` with 6 incident model entries; `create-incident` gate with hardcoded type lists | HIGH - morph + auth |
| **Barangay model** | `app/Models/Barangay.php` | 6 `HasMany` relationships, one per incident model | MEDIUM - relationship fan-out |

### Frontend (Vue 3/TypeScript)

| Component | Location | Hardcoding | Impact |
|-----------|----------|------------|--------|
| **IncidentForm.vue** | `resources/js/components/IncidentForm/IncidentForm.vue` | 7 imports for TypeField components; `typeConfig` object with 7 entries; `photoSlots` with 7 branches; `clearTypeFields()` resetting 20+ fields; `validateStep()` with type-specific rules | CRITICAL - main form orchestrator |
| **TypeSelector.vue** | `resources/js/components/IncidentForm/TypeSelector.vue` | `allTypes` array with 7 hardcoded card definitions (slug, icon, name, description) | HIGH - type picker |
| **7 TypeFields components** | `resources/js/components/IncidentForm/TypeFields/*.vue` | Each renders type-specific form fields with hardcoded options (violation types, vehicle types, etc.) | HIGH - type-specific forms |
| **FormReview.vue** | `resources/js/components/IncidentForm/FormReview.vue` | `typeSpecificFields` computed with 7 branches building review data | MEDIUM - review display |
| **types.ts** | `resources/js/components/IncidentForm/types.ts` | `IncidentFormData` type with union of all 20+ fields from all types | HIGH - type definitions |
| **7 Module Index pages** | `resources/js/pages/modules/*.vue` | Per-type table columns, filters, card views | HIGH - listing pages |
| **Dashboard components** | `resources/js/components/dashboard/*.vue` | Module-specific cards, charts, filters | MEDIUM - analytics UI |

## Recommended Architecture

### Design Principle: Unified Incident Model with JSON Custom Fields

Replace 7 separate models/tables with a single `Incident` model that stores shared fields as columns and type-specific fields in a JSON column. This is the right approach because:

1. **Scale fits JSON perfectly.** At 14 operators, the system handles hundreds to low thousands of records per month, not millions. JSON query overhead is negligible.
2. **Admin-configurable types require schema flexibility.** New types must work without migrations.
3. **MySQL 8 JSON is mature enough.** `->` operator, `JSON_EXTRACT`, generated columns for indexable fields.
4. **EAV is overkill.** The query complexity and join overhead of EAV tables are unjustified for this scale. JSON is 3-4x faster per benchmarks.
5. **Existing polymorphic ticket system simplifies.** One morph type instead of six.

### Database Schema

```
incident_categories
+-- id (PK)
+-- name (string, unique)
+-- slug (string, unique)
+-- description (text, nullable)
+-- icon (string, nullable) -- lucide icon name
+-- sort_order (int, default 0)
+-- is_active (bool, default true)
+-- timestamps
+-- soft_deletes

incident_types
+-- id (PK)
+-- category_id (FK -> incident_categories)
+-- name (string)
+-- slug (string, unique)
+-- description (text, nullable)
+-- icon (string, nullable)
+-- doc_number_module (string) -- for DocumentNumberService
+-- doc_number_suffix (string, default '')
+-- field_schema (JSON) -- array of field definitions
+-- photo_slots (JSON) -- array of photo collection definitions
+-- sort_order (int, default 0)
+-- is_active (bool, default true)
+-- allowed_roles (JSON, nullable) -- null = all roles
+-- timestamps
+-- soft_deletes

incidents
+-- id (PK)
+-- incident_type_id (FK -> incident_types)
+-- doc_number (string, indexed)
+-- incident_date (date, indexed) -- unified date column
+-- time (string, nullable)
+-- location (string)
+-- barangay_id (FK -> barangays, nullable)
+-- operator_id (FK -> operators)
+-- notes (text, nullable)
+-- custom_fields (JSON) -- stores type-specific values
+-- created_by (FK -> users)
+-- timestamps
+-- soft_deletes
```

### Field Schema Format

The `field_schema` JSON column on `incident_types` defines what fields appear for that type. Each field definition:

```json
[
    {
        "key": "violation_type",
        "type": "select",
        "label": "Violation Type",
        "required": true,
        "options": ["No Helmet", "Illegal Parking", "Counterflow", "Other"],
        "placeholder": "Select violation type",
        "grid_col": 1
    },
    {
        "key": "plate_number",
        "type": "text",
        "label": "Plate Number",
        "required": false,
        "max_length": 20,
        "placeholder": "ABC 1234",
        "transform": "uppercase",
        "grid_col": 2
    },
    {
        "key": "ovr_number",
        "type": "text",
        "label": "OVR / Citation Number",
        "required": true,
        "max_length": 30,
        "grid_col": 1
    },
    {
        "key": "cleanup_at",
        "type": "datetime",
        "label": "Cleanup Date/Time",
        "required": false,
        "grid_col": 2
    },
    {
        "key": "has_ovr",
        "type": "checkbox",
        "label": "Has OVR",
        "required": false,
        "default": false,
        "grid_col": 1
    }
]
```

**Supported field types:** `text`, `number`, `select`, `date`, `datetime`, `checkbox`, `textarea`, `combobox`

No `file` type in field_schema -- photo uploads are handled separately via `photo_slots` because Spatie MediaLibrary needs collection definitions, not JSON values.

### Photo Slots Format

The `photo_slots` JSON column on `incident_types`:

```json
[
    {
        "key": "photo_before",
        "label": "Photo Before",
        "collection": "photo_before",
        "required": true
    },
    {
        "key": "photo_after",
        "label": "Photo After",
        "collection": "photo_after",
        "required": false
    }
]
```

### Component Boundaries

| Component | Responsibility | Communicates With |
|-----------|---------------|-------------------|
| **IncidentCategory** (model) | Groups incident types | IncidentType (hasMany) |
| **IncidentType** (model) | Defines schema, doc numbering, photo slots, role access | IncidentCategory (belongsTo), Incident (hasMany) |
| **Incident** (model) | Stores incident data with shared columns + JSON custom_fields | IncidentType (belongsTo), Ticket (morphOne via ticketable), Barangay, Operator, User, MediaLibrary |
| **IncidentTypeService** (service) | CRUD for types/categories, schema validation | IncidentType, IncidentCategory |
| **IncidentService** (service, rewritten) | Create/update incidents using dynamic schema | Incident, IncidentType, DocumentNumberService, TicketService |
| **DynamicFieldRenderer.vue** (component) | Renders form fields from field_schema JSON | FormField, FormSelect, FormDateInput, FormTextarea, FormCombobox |
| **DynamicFieldReview.vue** (component) | Renders field values for review step | Receives field_schema + custom_fields |
| **FieldSchemaBuilder.vue** (component) | Admin UI for building field_schema | Used in admin IncidentType CRUD |

## Data Flow

### Incident Creation Flow (New)

```
1. User navigates to /incidents/create
2. IncidentController::create() loads:
   - Active IncidentTypes with categories (eager loaded)
   - Operators, barangays (unchanged)
   - Pre-generates doc numbers for allowed types
3. TypeSelector.vue renders cards from server-provided types (not hardcoded)
4. User selects type -> loads field_schema + photo_slots for that type
5. SharedFields.vue renders (unchanged -- date, time, location, etc.)
6. DynamicFieldRenderer.vue renders fields from field_schema
7. PhotoStep.vue renders slots from photo_slots (already dynamic via props)
8. DynamicFieldReview.vue renders review from field_schema + form values
9. Form submits to IncidentController::store()
10. StoreIncidentRequest validates shared rules + dynamic rules from field_schema
11. IncidentService creates Incident with custom_fields JSON
12. Photos attached via Spatie MediaLibrary (dynamic collections)
13. Ticket created if source_type provided (unchanged)
```

### Dynamic Validation Flow

```
Backend (StoreIncidentRequest):
1. Load IncidentType by incident_type_id from request
2. Validate shared fields (date, time, location, operator_id) -- static rules
3. Iterate field_schema from IncidentType:
   - For each field, generate Laravel validation rule:
     text     -> ['nullable|required', 'string', 'max:{max_length}']
     number   -> ['nullable|required', 'numeric']
     select   -> ['nullable|required', 'string', 'in:{options joined}']
     date     -> ['nullable|required', 'date']
     checkbox -> ['nullable', 'boolean']
   - Rules applied to custom_fields.{key}
4. Validate photo uploads against photo_slots (required/optional)

Frontend (IncidentForm.vue):
1. Client-side validation mirrors backend from field_schema
2. DynamicFieldRenderer emits validation errors per field
3. Required fields checked on step navigation (nextStep)
```

## Patterns to Follow

### Pattern 1: Schema-Driven Validation

Generate Laravel validation rules dynamically from the field_schema JSON. This keeps validation in sync with the admin-configured schema without code changes.

```php
class StoreIncidentRequest extends FormRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->sharedRules(),
            $this->dynamicFieldRules(),
            $this->photoRules(),
        );
    }

    protected function dynamicFieldRules(): array
    {
        $incidentType = IncidentType::findOrFail($this->incident_type_id);
        $rules = [];

        foreach ($incidentType->field_schema as $field) {
            $key = "custom_fields.{$field['key']}";
            $fieldRules = [];

            $fieldRules[] = $field['required'] ? 'required' : 'nullable';

            match ($field['type']) {
                'text', 'combobox' => $fieldRules[] = 'string|max:' . ($field['max_length'] ?? 255),
                'textarea' => $fieldRules[] = 'string|max:' . ($field['max_length'] ?? 2000),
                'number' => $fieldRules[] = 'numeric',
                'select' => $fieldRules[] = 'string|in:' . implode(',', $field['options'] ?? []),
                'date' => $fieldRules[] = 'date',
                'datetime' => $fieldRules[] = 'date',
                'checkbox' => $fieldRules[] = 'boolean',
            };

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }
}
```

### Pattern 2: Unified Incident Model with JSON Cast

Single model replaces 7. Uses Laravel's array cast for the JSON column.

```php
class Incident extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    protected $fillable = [
        'incident_type_id', 'doc_number', 'incident_date', 'time',
        'location', 'barangay_id', 'operator_id', 'notes',
        'custom_fields', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'custom_fields' => 'array',
        ];
    }

    public function incidentType(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class);
    }

    public function ticket(): MorphOne
    {
        return $this->morphOne(Ticket::class, 'ticketable');
    }

    /**
     * Dynamic media collections from incident type's photo_slots.
     */
    public function registerMediaCollections(): void
    {
        if ($this->incident_type_id && $type = $this->incidentType) {
            foreach ($type->photo_slots ?? [] as $slot) {
                $this->addMediaCollection($slot['collection'])->singleFile();
            }
        }
    }

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null,
                fn (Builder $q, string $d) => $q->where('incident_date', '>=', $d))
            ->when($filters['date_to'] ?? null,
                fn (Builder $q, string $d) => $q->where('incident_date', '<=', $d))
            ->when($filters['barangay_id'] ?? null,
                fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['operator_id'] ?? null,
                fn (Builder $q, int $id) => $q->where('operator_id', $id))
            ->when($filters['incident_type_id'] ?? null,
                fn (Builder $q, int $id) => $q->where('incident_type_id', $id));
    }
}
```

### Pattern 3: Dynamic Form Renderer (Vue 3)

A single component that replaces 7 TypeFields components by rendering from the field_schema.

```typescript
// DynamicFieldRenderer.vue concept
type FieldDef = {
    key: string;
    type: 'text' | 'number' | 'select' | 'date' | 'datetime'
        | 'checkbox' | 'textarea' | 'combobox';
    label: string;
    required: boolean;
    options?: string[];
    placeholder?: string;
    max_length?: number;
    transform?: 'uppercase';
    grid_col?: 1 | 2;  // 1 = full width in row, 2 = half width
    default?: string | number | boolean;
};

// Props: fieldSchema: FieldDef[], customFields: Record<string, any>,
//        errors: Record<string, string>
// Emits: update:customFields
```

The component iterates `fieldSchema` and renders the appropriate FormField/FormSelect/etc. based on `type`. This reuses the existing form components (FormField, FormSelect, FormDateInput, FormTextarea, FormCombobox) that are already in the codebase, just driven by data instead of hardcoded templates.

### Pattern 4: Migration Bridge for Historical Data

Keep old tables read-only during migration. Copy records into the new `incidents` table with proper type mapping and JSON custom_fields construction.

```
Migration approach for each old table:
1. Create the IncidentType record matching the old type
2. Copy rows: shared fields -> incident columns, type-specific fields -> custom_fields JSON
3. Update Ticket.ticketable_type from old morph alias to 'incident'
4. Update Ticket.ticketable_id to new incident ID
5. Transfer Spatie media from old model to new Incident model
6. Old tables become archive (not dropped) for safety
```

### Pattern 5: Backward-Compatible Morph Map Transition

The existing `enforceMorphMap` maps 6 incident types. During migration, both old and new morph aliases must coexist.

```php
// Phase 1: Add new morph alias alongside old ones
Relation::enforceMorphMap([
    // ... existing entries stay ...
    'incident' => \App\Models\Incident::class,
]);

// Phase 2: After data migration completes, remove old incident
// model entries but keep non-incident entries (user, barangay, etc.)
```

## Anti-Patterns to Avoid

### Anti-Pattern 1: EAV for Custom Fields
**What:** Storing each field value as a separate row in an entity-attribute-value table.
**Why bad:** At this project's scale (14 operators, hundreds of records/month), EAV adds query complexity with zero benefit. Benchmarks show EAV is 3-4x slower than JSON for filtering. Every "give me all fields for this incident" query becomes a pivot join nightmare.
**Instead:** Use a JSON `custom_fields` column on the `incidents` table.

### Anti-Pattern 2: Dynamic Model Generation
**What:** Creating actual Eloquent model files and database tables when admin adds a new incident type.
**Why bad:** Requires file system writes in production, `artisan migrate` in production, and cache clearing. Fragile, hard to test, impossible to rollback cleanly.
**Instead:** Single Incident model with field_schema-driven behavior.

### Anti-Pattern 3: Storing Field Schema in Frontend Code
**What:** Keeping field definitions in Vue components or TypeScript files.
**Why bad:** Admin changes require code deployment. Two sources of truth (frontend schema vs backend validation).
**Instead:** Schema lives in `incident_types.field_schema` in the database. Backend sends it to frontend via Inertia props. Both validation (backend) and rendering (frontend) consume the same schema.

### Anti-Pattern 4: Big-Bang Migration
**What:** Migrating all 7 types, updating all controllers, rewriting all Vue pages in one deployment.
**Why bad:** High risk of data loss, hard to test comprehensively, no rollback path. Production system with active users.
**Instead:** Phased approach: build new system alongside old, migrate one type at a time, verify, then decommission old code.

### Anti-Pattern 5: MySQL Virtual Generated Columns for All Custom Fields
**What:** Creating virtual generated columns for every custom field to enable indexing.
**Why bad:** New types/fields would require migrations for generated columns, defeating the purpose of dynamic schema. Virtual columns cause write issues -- Eloquent tries to include them in INSERT/UPDATE statements.
**Instead:** Only create generated columns if specific fields genuinely need indexing for performance (unlikely at this scale). Use `JSON_EXTRACT` via Laravel's `->where('custom_fields->key', value)` for occasional filtering.

## Integration Points with Existing Architecture

### Ticket System Integration

The polymorphic ticket system currently uses `ticketable_type` + `ticketable_id` pointing to 6 different models. After migration:

- `ticketable_type` becomes `'incident'` for all incident-related tickets
- `ticketable_id` points to the `incidents` table
- `TicketService::syncIncidentStatus()` simplifies: no more `instanceof` checks. Status/resolution fields can be stored in `custom_fields` or as a dedicated column on `incidents` if needed across all types
- Existing tickets for pre-migration incidents get their morph references updated in the data migration

### Document Numbering Integration

`DocumentNumberService::generate()` takes a `module` string and `suffix`. In the new system:

- `module` comes from `incident_types.doc_number_module`
- `suffix` comes from `incident_types.doc_number_suffix`
- No code change to DocumentNumberService itself -- only its callers change

### Spatie MediaLibrary Integration

Currently each model defines `registerMediaCollections()` with hardcoded collection names. The new Incident model registers collections dynamically from the incident type's `photo_slots` JSON. Key considerations:

- Spatie stores `model_type` in the `media` table -- this becomes `'incident'` for all
- Collection names from `photo_slots` must be unique per incident type (enforced in admin UI)
- Migration must transfer media records: update `model_type` and `model_id`

### Spatie Activity Log Integration

Currently each model uses `useLogName('violation')` etc. The new Incident model uses a single log name `'incident'` with the incident type name stored in activity properties for filtering.

### Dashboard & Reports Integration

`DashboardService` and `ReportService` currently iterate 6 model classes with per-model date columns. After migration:

- All queries go to `incidents` table with `incident_type_id` grouping
- Date column is unified as `incident_date` (no more `request_date`, `violation_date`, `accident_date`)
- `withCount` on Barangay simplifies from 6 relationships to 1
- Charts group by `incident_types.name` instead of hardcoded module labels

### Role-Based Access Integration

Currently `getAllowedTypes()` returns hardcoded slug arrays per role. After migration:

- `incident_types.allowed_roles` JSON column specifies which roles can create each type
- `null` means all roles can create it
- The `create-incident` gate checks `$incidentType->allowed_roles`

## New Components Required

### Backend (New)

| Component | Purpose |
|-----------|---------|
| `IncidentCategory` model | Groups types with name, slug, icon, sort_order |
| `IncidentType` model | Schema definition with field_schema, photo_slots, doc numbering config |
| `Incident` model | Unified incident record with JSON custom_fields |
| `IncidentTypeService` | CRUD for categories/types, schema validation |
| `IncidentService` (rewritten) | Dynamic incident creation/update from schema |
| `Admin\IncidentCategoryController` | Admin CRUD for categories |
| `Admin\IncidentTypeController` | Admin CRUD for types with field builder |
| `IncidentController` (rewritten) | Dynamic create/index using incident types |
| `StoreIncidentRequest` (rewritten) | Dynamic validation from field_schema |
| Data migration command | `MigrateIncidentData` artisan command |

### Frontend (New)

| Component | Purpose |
|-----------|---------|
| `DynamicFieldRenderer.vue` | Renders form fields from field_schema |
| `DynamicFieldReview.vue` | Renders field values in review step |
| `FieldSchemaBuilder.vue` | Admin drag-and-drop-like field builder |
| `admin/incident-categories/Index.vue` | Category management page |
| `admin/incident-types/Index.vue` | Type management page |
| `admin/incident-types/Create.vue` | Type creation with field builder |
| `admin/incident-types/Edit.vue` | Type editing with field builder |
| `modules/incidents/Index.vue` | Unified incident listing (replaces 7 index pages) |

### Backend (Modified)

| Component | Change |
|-----------|--------|
| `AppServiceProvider` | Add `'incident'` to morph map; update `create-incident` gate |
| `DocumentNumberService` | No change -- callers provide dynamic module/suffix |
| `TicketService` | Simplify `syncIncidentStatus()` -- remove instanceof checks |
| `DashboardService` | Rewrite to query `incidents` table with type grouping |
| `ReportService` | Rewrite to query `incidents` table with type grouping |
| `Barangay` model | Replace 6 HasMany with single `incidents()` HasMany |

### Frontend (Modified)

| Component | Change |
|-----------|--------|
| `IncidentForm.vue` | Replace hardcoded typeConfig/photoSlots with server-provided data; replace 7 TypeField imports with DynamicFieldRenderer |
| `TypeSelector.vue` | Render from server-provided incident types, not hardcoded `allTypes` array |
| `FormReview.vue` | Replace 7-branch `typeSpecificFields` with DynamicFieldReview |
| `types.ts` | Simplify IncidentFormData to shared fields + `custom_fields: Record<string, any>` |
| `Dashboard.vue` + dashboard components | Adapt to dynamic module labels from incident types |
| Sidebar navigation | Dynamic module links from incident types instead of hardcoded routes |

## Scalability Considerations

| Concern | At 14 operators (now) | At 50 operators | At 200 operators |
|---------|----------------------|-----------------|------------------|
| JSON query performance | Negligible -- sub-ms | Still fine | Add generated columns for hot filters |
| Custom field count per type | 3-10 fields, no issue | Same | Same |
| Number of incident types | 7 (migrated) + a few new | 15-20 types | Consider type archival |
| Record volume | ~500/month | ~2K/month | Index on incident_date + incident_type_id sufficient |
| Dashboard aggregation | Simple COUNT queries | Same | Consider materialized summary table |

## Suggested Build Order

Based on dependency analysis:

1. **Schema & Models** -- IncidentCategory, IncidentType, Incident models + migrations. No frontend yet. Foundation everything else depends on.
2. **Admin CRUD for Categories & Types** -- Admin can create/edit categories and types with the field builder. Required before dynamic forms work.
3. **Dynamic Form Rendering** -- DynamicFieldRenderer, rewrite IncidentForm to use server-provided schema. DynamicFieldReview. Dynamic validation in StoreIncidentRequest.
4. **Unified Incident Listing** -- Replace 7 module index pages with a single dynamic incident listing page that adapts columns/filters per type.
5. **Service Layer Rewrite** -- DashboardService, ReportService, TicketService adapted to unified Incident model.
6. **Data Migration** -- Migrate historical data from 7 tables into unified incidents table. Update ticket morph references. Transfer media.
7. **Cleanup** -- Remove old models, controllers, Vue components, routes. Update morph map.

## Sources

- Existing codebase analysis (HIGH confidence -- direct code reading)
- [Laravel Custom Fields: JSON, EAV, or Same Table](https://laraveldaily.com/post/laravel-custom-fields-json-eav-model-same-table) -- JSON vs EAV benchmarks
- [MySQL JSON Index with Generated Columns](https://emincanozcan.com/blog/mysql-json-index-and-laravel) -- indexing strategy
- [Virtual Generated Columns in Laravel](https://kirschbaumdevelopment.com/insights/leveraging-virtual-generated-columns) -- generated column patterns
- [Spatie MediaLibrary Docs](https://spatie.be/docs/laravel-medialibrary/v11/working-with-media-collections/defining-media-collections) -- dynamic collections
- [VeeValidate Dynamic Form Generator](https://vee-validate.logaretm.com/v4/tutorials/dynamic-form-generator/) -- Vue 3 form rendering patterns
- [Storing Dynamic Attributes](https://leapcell.io/blog/storing-dynamic-attributes-sparse-columns-eav-and-jsonb-explained) -- architectural comparison
