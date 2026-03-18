# Phase 21: Schema Foundation - Research

**Researched:** 2026-03-18
**Domain:** Laravel Eloquent models, migrations, JSON field schemas, database seeding
**Confidence:** HIGH

## Summary

Phase 21 creates the data infrastructure for dynamic incident types: three new models (IncidentCategory, IncidentType, Incident) with migrations, a validated field_schema JSON format, a seeder that represents all 7 existing hardcoded incident types as dynamic definitions, and a DocumentNumberService extension. The existing hardcoded models and code remain untouched -- both systems coexist until Phase 27.

The codebase already has well-established patterns for models (HasFactory, SoftDeletes, InteractsWithMedia, LogsActivity), migrations (FK constraints, indexes, soft deletes), factories, and seeders. All 7 existing incident types have been thoroughly analyzed: their fields, validation rules, media collections, enum values, and photo slot mappings are fully documented below. The field_schema JSON format must express every one of these type-specific field configurations.

**Primary recommendation:** Follow existing model patterns exactly (casts() method, LogsActivity with tapActivity, registerMediaCollections). Create three migrations in dependency order (incident_categories, incident_types, incidents). Build a comprehensive IncidentTypeSeeder that captures all field_schema definitions for the 7 types with exact option values matching current enums and constants. Add `generateForType(IncidentType $type)` to DocumentNumberService alongside the existing `generate()` method.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- 3 initial categories: **Traffic Enforcement** (Violation w/ OVR, Violation w/o OVR, Vehicular Accident, Apprehension), **Environmental** (Waste Disposal, Electrical Incident), **Services** (CCTV Footage Request)
- Categories are fully dynamic with: name, icon (Lucide icon name string), color (Tailwind preset palette key), sort_order. No description field.
- IncidentType fields: name, slug (auto-generated from name), description, icon (Lucide name), incident_category_id (FK), sort_order, is_active (boolean), allowed_roles (JSON array), field_schema (JSON), doc_number_suffix (string, nullable), doc_number_module (string, nullable)
- Shared Incident columns: incident_type_id (FK), doc_number (unique), date (date), time (time), location (string), barangay_id (FK nullable), operator_id (FK nullable), notes (text nullable), created_by (FK), custom_fields (JSON), timestamps, soft_deletes
- Date and time remain separate columns
- Everything type-specific goes in custom_fields JSON
- field_schema is a flat JSON array of field objects sorted by sort_order
- 8 supported field types: text, textarea, number, select, combobox, date, checkbox, photo
- Each field object has: key, type, label, required, sort_order. Select/combobox add: options (array of strings). Combobox adds: allow_custom (boolean). No placeholder, help_text, or default_value.
- Photo fields configure media collection slots via single 'photos' collection with 'slot' custom property
- PHP validator only for field_schema (no DB-level constraint)
- Document numbering: doc_number_suffix and doc_number_module on IncidentType. Per-type daily counters with shared namespace support.
- Violations w/ OVR and w/o OVR remain as two separate incident types
- Role permissions stored as JSON array on IncidentType
- Slug auto-generated from name, not admin-editable
- Dropdown options embedded directly in field_schema options array (no separate options table)
- FK restrict on incident_types.incident_category_id
- Soft deletes on all three models
- LogsActivity on Incident model, HasMedia on Incident model
- Incident morphMany Ticket wired now (not deferred)
- Single IncidentTypeSeeder creates 3 categories + 7 types
- Existing PHP enums kept until Phase 27
- TicketStatus and TicketSourceType remain as PHP enums permanently
- Seeded field_schema options match existing enum values exactly

### Claude's Discretion
- Exact migration column types and index strategy
- Factory implementation details for new models
- Internal structure of the PHP schema validator
- Test strategy and coverage scope

### Deferred Ideas (OUT OF SCOPE)
- Conditional field visibility (depends_on rules) -- Future Requirement FIELD-06
- Field grouping/sections within a type's form -- Future Requirement FIELD-07
- Listing column display configuration (show_in_list flag) -- Phase 25
- Shared dropdown option sets across types -- potential future enhancement
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| MIG-04 | Existing 7 incident types are seeded as dynamic type definitions with correct field schemas | Complete field-by-field analysis of all 7 types below (fields, options, validation rules, photo slots, doc number config). Seeder data fully documented. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel Framework | v12 | Eloquent ORM, migrations, JSON casts | Already installed, project foundation |
| Spatie MediaLibrary | (installed) | Photo/media handling for Incident model | Already used by all 7 existing incident models |
| Spatie ActivityLog | (installed) | Audit logging on Incident model | Already used by all existing models |
| Pest | v4 | Testing framework | Already configured, RefreshDatabase in Feature tests |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Str::slug() | Laravel built-in | Auto-generate slugs from type names | IncidentType model boot() or creating event |
| Illuminate\Support\Facades\Validator | Laravel built-in | field_schema validation | FieldSchemaValidator service |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| JSON column for custom_fields | EAV (Entity-Attribute-Value) | JSON is simpler, MySQL 8 supports JSON indexing, 14-operator scale does not need EAV complexity |
| Embedded options in field_schema | Separate options table | Options table adds joins and complexity; embedded is simpler for this scale |
| Database-level JSON schema validation | PHP-only validation | PHP validation is more flexible and matches project patterns |

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Models/
│   ├── IncidentCategory.php    # New - category grouping
│   ├── IncidentType.php        # New - type definitions with field_schema
│   └── Incident.php            # New - unified incident records
├── Services/
│   ├── DocumentNumberService.php  # Modified - add generateForType()
│   └── FieldSchemaValidator.php   # New - validates field_schema structure
├── Providers/
│   └── AppServiceProvider.php     # Modified - add morph map entries
database/
├── migrations/
│   ├── 2026_03_18_..._create_incident_categories_table.php
│   ├── 2026_03_18_..._create_incident_types_table.php
│   └── 2026_03_18_..._create_incidents_table.php
├── factories/
│   ├── IncidentCategoryFactory.php
│   ├── IncidentTypeFactory.php
│   └── IncidentFactory.php
├── seeders/
│   └── IncidentTypeSeeder.php    # Seeds 3 categories + 7 types
tests/
├── Unit/
│   └── FieldSchemaValidatorTest.php
├── Feature/
│   ├── IncidentTypeSeederTest.php
│   └── DocumentNumberServiceTest.php  # Extend existing
```

### Pattern 1: Model with JSON Cast (Existing Project Pattern)
**What:** Models use `casts()` method for type casting, including JSON columns
**When to use:** IncidentType (field_schema, allowed_roles), Incident (custom_fields)
**Example:**
```php
// Source: Existing Violation.php, CctvRequest.php patterns
protected function casts(): array
{
    return [
        'field_schema' => 'array',
        'allowed_roles' => 'array',
        'is_active' => 'boolean',
    ];
}
```

### Pattern 2: Activity Log + Media (Existing Project Pattern)
**What:** All incident-related models implement HasMedia + LogsActivity with tapActivity for IP logging
**When to use:** Incident model
**Example:**
```php
// Source: Existing Violation.php, Accident.php, etc.
class Incident extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('incident');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('ip', request()?->ip());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }
}
```

### Pattern 3: Morph Map Registration (Existing Project Pattern)
**What:** All models must be registered in AppServiceProvider's enforceMorphMap
**When to use:** After creating new models
**Example:**
```php
// Source: app/Providers/AppServiceProvider.php lines 50-64
Relation::enforceMorphMap([
    // ... existing entries ...
    'incident_category' => \App\Models\IncidentCategory::class,
    'incident_type' => \App\Models\IncidentType::class,
    'incident' => \App\Models\Incident::class,
]);
```

### Pattern 4: Slug Auto-Generation (Laravel Convention)
**What:** Auto-generate slug from name on model creation
**When to use:** IncidentType model
**Example:**
```php
// Use model boot() or creating event
protected static function booted(): void
{
    static::creating(function (IncidentType $type) {
        if (empty($type->slug)) {
            $type->slug = Str::slug($type->name);
        }
    });
}
```

### Anti-Patterns to Avoid
- **Do not use DB:: facade:** Project convention is `Model::query()`. Exception: DocumentNumberService already uses DB:: for the counter table (no model), which is acceptable.
- **Do not use $casts property:** Project uses `casts()` method on all models.
- **Do not create empty constructors:** Project rule prohibits empty __construct() methods with zero parameters.
- **Do not merge systems yet:** Old incident models, controllers, and routes must remain functional. Phase 21 only adds new tables/models alongside existing ones.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Slug generation | Custom slug logic | `Str::slug()` in model event | Battle-tested, handles unicode, special chars |
| JSON validation | Manual array checking | Laravel Validator with custom rules | Consistent error messages, reusable |
| Media collections | Custom file storage | Spatie MediaLibrary `addMediaCollection()` | Already used throughout; handles conversions, cleanup |
| Activity logging | Custom audit trail | Spatie LogsActivity trait | Already used on all models; consistent format |
| Morph map | Raw class names in DB | `Relation::enforceMorphMap()` | Already enforced; prevents FQCN in database |

## Common Pitfalls

### Pitfall 1: enforceMorphMap Breaks Without New Entries
**What goes wrong:** Creating new models without adding them to the morph map causes exceptions when Spatie ActivityLog or Ticket morphs try to resolve them
**Why it happens:** `Relation::enforceMorphMap()` (line 50 of AppServiceProvider) throws on unmapped models
**How to avoid:** Add all three new models to the morph map in AppServiceProvider BEFORE running any seeds or tests
**Warning signs:** "Class is not part of the morph map" exceptions

### Pitfall 2: field_schema Options Not Matching Existing Enum Values
**What goes wrong:** Seeded dropdown options differ from existing PHP enum values, causing data migration failures in Phase 27
**Why it happens:** Enum values have specific casing (e.g., 'POSITIVE' not 'Positive', 'Individual' not 'individual')
**How to avoid:** Use exact enum values from existing PHP enums and model constants. Complete value list documented below.
**Warning signs:** Dropdown value mismatch between old and new systems

### Pitfall 3: Migration Order Dependency
**What goes wrong:** incident_types migration references incident_categories table that doesn't exist yet
**Why it happens:** FK constraints require referenced table to exist first
**How to avoid:** Create migrations in strict order: categories -> types -> incidents. Use sequential timestamps.
**Warning signs:** "Base table or view not found" migration errors

### Pitfall 4: Shared Document Number Namespace Oversight
**What goes wrong:** Two violation types that should share a counter get independent counters
**Why it happens:** Not setting doc_number_module to the same value for violation w/OVR and w/o OVR
**How to avoid:** Both violation types must have `doc_number_module = 'violation'`. See type-specific config table below.
**Warning signs:** Document numbers restarting unexpectedly when switching between violation types on the same day

### Pitfall 5: Photo Collection Not Generic Enough
**What goes wrong:** Defining separate named media collections per type (like old models do) instead of a single 'photos' collection
**Why it happens:** Copying patterns from existing models which use separate collections (photo_before, photo_after, ovr_photo)
**How to avoid:** Use single `$this->addMediaCollection('photos')` and differentiate via custom property 'slot' on media items
**Warning signs:** Media collection not found errors when photo slots change dynamically

### Pitfall 6: FK Cascade vs Restrict Confusion
**What goes wrong:** Deleting a category cascades and deletes all its types and their incidents
**Why it happens:** Using `cascadeOnDelete()` instead of `restrictOnDelete()`
**How to avoid:** Use `restrictOnDelete()` on incident_types.incident_category_id per the CONTEXT.md decision
**Warning signs:** Orphaned data or unexpected deletion of entire type trees

## Code Examples

### Complete field_schema for Each Existing Type

These are the exact field_schema definitions that the seeder must produce. Each field object follows the format: `{key, type, label, required, sort_order}` with optional `options` array for select/combobox types and `allow_custom` for combobox.

#### 1. Violation w/ OVR (slug: `vio-ovr`)
```json
[
  {"key": "violation_type", "type": "select", "label": "Violation Type", "required": true, "sort_order": 1, "options": ["Back Ride No Helmet", "Substandard Helmet", "No Helmet", "No Helmet and No License", "DTS", "Illegal Parking", "Double Parking", "One Way Violation", "Counterflow", "Obstruction", "No Sticker", "Expired Sticker", "No License", "Illegal Truck Ban", "Illegal Passenger Boarding", "No Entry", "Trespassing", "Reckless Driving", "Unattended Vehicle", "Illegal Vendor", "Other"]},
  {"key": "vehicle_type", "type": "select", "label": "Vehicle Type", "required": false, "sort_order": 2, "options": ["Single Motor", "Private Vehicle (Car)", "Private Vehicle (SUV/Van)", "Tricycle", "E-Trike", "Pedicab", "L300/Multicab", "Truck", "PUV/Bus", "Bicycle", "E-Bike", "Other"]},
  {"key": "plate_number", "type": "text", "label": "Plate Number", "required": false, "sort_order": 3},
  {"key": "enforcer_name", "type": "combobox", "label": "CTPMO Enforcer", "required": false, "sort_order": 4, "options": [], "allow_custom": true},
  {"key": "ovr_number", "type": "text", "label": "OVR / Citation Number", "required": true, "sort_order": 5},
  {"key": "photo_before", "type": "photo", "label": "Photo Before", "required": false, "sort_order": 6},
  {"key": "photo_after", "type": "photo", "label": "Photo After", "required": false, "sort_order": 7},
  {"key": "photo_ovr", "type": "photo", "label": "OVR Photo", "required": false, "sort_order": 8}
]
```
**Note:** The frontend ViolationOvrFields.vue shows "Disregarding Traffic Sign (DTS)" in the UI but the Violation model VIOLATION_TYPES constant uses "DTS". The seeder should use the model constant values for data consistency. The frontend label discrepancy is a display concern for Phase 24.

#### 2. Violation w/o OVR (slug: `vio-no-ovr`)
```json
[
  {"key": "violation_type", "type": "select", "label": "Violation Type", "required": true, "sort_order": 1, "options": ["Back Ride No Helmet", "Substandard Helmet", "No Helmet", "No Helmet and No License", "DTS", "Illegal Parking", "Double Parking", "One Way Violation", "Counterflow", "Obstruction", "No Sticker", "Expired Sticker", "No License", "Illegal Truck Ban", "Illegal Passenger Boarding", "No Entry", "Trespassing", "Reckless Driving", "Unattended Vehicle", "Illegal Vendor", "Other"]},
  {"key": "vehicle_type", "type": "select", "label": "Vehicle Type", "required": false, "sort_order": 2, "options": ["Single Motor", "Private Vehicle (Car)", "Private Vehicle (SUV/Van)", "Tricycle", "E-Trike", "Pedicab", "L300/Multicab", "Truck", "PUV/Bus", "Bicycle", "E-Bike", "Other"]},
  {"key": "plate_number", "type": "text", "label": "Plate Number", "required": false, "sort_order": 3},
  {"key": "action_taken", "type": "textarea", "label": "Action Taken", "required": true, "sort_order": 4},
  {"key": "outcome", "type": "select", "label": "Outcome", "required": true, "sort_order": 5, "options": ["Resolved", "Unresolved", "Pending"]},
  {"key": "photo_before", "type": "photo", "label": "Photo Before", "required": false, "sort_order": 6},
  {"key": "photo_after", "type": "photo", "label": "Photo After", "required": false, "sort_order": 7}
]
```

#### 3. Vehicular Accident (slug: `accident`)
```json
[
  {"key": "party_type", "type": "select", "label": "Party Type", "required": true, "sort_order": 1, "options": ["Individual", "Pedestrian", "Passenger"]},
  {"key": "vehicles_involved", "type": "text", "label": "Vehicles Involved", "required": true, "sort_order": 2},
  {"key": "ovr_number", "type": "text", "label": "OVR Number", "required": false, "sort_order": 3},
  {"key": "photo_scene", "type": "photo", "label": "Scene Photo", "required": false, "sort_order": 4},
  {"key": "photo_ovr", "type": "photo", "label": "OVR Photo", "required": false, "sort_order": 5}
]
```
**Note:** Accident model has `ovr_number` column but the AccidentFields.vue does not render it. The column exists in the migration. Include it in field_schema for completeness -- admin can toggle required/visibility later.

#### 4. Apprehension (slug: `apprehension`)
```json
[
  {"key": "violation_type", "type": "select", "label": "Violation Type", "required": true, "sort_order": 1, "options": ["Back Ride No Helmet", "Substandard Helmet", "No Helmet", "No Helmet and No License", "DTS", "Illegal Parking", "Double Parking", "One Way Violation", "Counterflow", "Obstruction", "No Sticker", "Expired Sticker", "No License", "Illegal Truck Ban", "Illegal Passenger Boarding", "No Entry", "Trespassing", "Reckless Driving", "Unattended Vehicle", "Illegal Vendor", "Other"]},
  {"key": "vehicle_type", "type": "select", "label": "Vehicle Type", "required": false, "sort_order": 2, "options": ["Single Motor", "Private Vehicle (Car)", "Private Vehicle (SUV/Van)", "Tricycle", "E-Trike", "Pedicab", "L300/Multicab", "Truck", "PUV/Bus", "Bicycle", "E-Bike", "Other"]},
  {"key": "plate_number", "type": "text", "label": "Plate Number", "required": true, "sort_order": 3},
  {"key": "ctpmo_name", "type": "combobox", "label": "CTPMO / Apprehending Officer", "required": true, "sort_order": 4, "options": [], "allow_custom": true},
  {"key": "ovr_number", "type": "text", "label": "NV-Series OVR Number", "required": true, "sort_order": 5},
  {"key": "photo_scene", "type": "photo", "label": "Scene Photo", "required": false, "sort_order": 6},
  {"key": "photo_ovr", "type": "photo", "label": "OVR Photo", "required": false, "sort_order": 7}
]
```

#### 5. CCTV Footage Request (slug: `request`)
```json
[
  {"key": "case_type", "type": "select", "label": "Case Type", "required": true, "sort_order": 1, "options": ["Theft", "Robbery / Hold-up", "Physical Injury", "Vehicular Accident", "Hit and Run", "Missing / Lost Item", "Missing Person", "Missing Animal", "Damage to Property", "Malicious Mischief", "Estafa", "Carnapping", "Scandal", "Stabbing Incident", "Road Rage", "Criminal Case", "Illegal Parking / Obstruction", "Traffic Violation", "Other"]},
  {"key": "case_type_other", "type": "text", "label": "Case Type (Other)", "required": false, "sort_order": 2},
  {"key": "requesting_party", "type": "text", "label": "Received By (MO)", "required": false, "sort_order": 3},
  {"key": "result", "type": "select", "label": "Result", "required": false, "sort_order": 4, "options": ["POSITIVE", "NEGATIVE", "PENDING"]},
  {"key": "status", "type": "select", "label": "Status", "required": false, "sort_order": 5, "options": ["open", "for_approval", "approved", "closed"]},
  {"key": "csp_number", "type": "text", "label": "CSP Number", "required": false, "sort_order": 6},
  {"key": "approved_by", "type": "text", "label": "Approved By", "required": false, "sort_order": 7},
  {"key": "approved_at", "type": "date", "label": "Approved At", "required": false, "sort_order": 8},
  {"key": "photo_scene", "type": "photo", "label": "Scene Photo", "required": false, "sort_order": 9}
]
```
**Note:** status, result, csp_number, approved_by, approved_at are workflow fields. Per CONTEXT.md they go in custom_fields. The CCTV request result values are uppercase: POSITIVE, NEGATIVE, PENDING. Status values are lowercase: open, for_approval, approved, closed.

#### 6. Waste Disposal (slug: `waste`)
```json
[
  {"key": "action_taken", "type": "textarea", "label": "Action Taken", "required": true, "sort_order": 1},
  {"key": "cenro_notes", "type": "textarea", "label": "CENRO Notes", "required": false, "sort_order": 2},
  {"key": "cleanup_at", "type": "date", "label": "Cleanup Date/Time", "required": false, "sort_order": 3},
  {"key": "photo_before", "type": "photo", "label": "Photo Before", "required": true, "sort_order": 4},
  {"key": "photo_after", "type": "photo", "label": "Photo After", "required": true, "sort_order": 5}
]
```
**Note:** Photos are required for waste disposal (per IncidentForm.vue photoSlots definition). The WasteFields.vue also shows a `ticket_number` field -- this is the "CENRO Ticket No." which appears to be a separate field. However, reviewing the StoreIncidentRequest, there is no `ticket_number` validation rule for waste type (only action_taken, cleanup_datetime, cenro_notes). This field may not be stored currently. For the seeder, omit it since it's not in the model or validation rules -- it can be added by admin later.

#### 7. Electrical Incident (slug: `electrical`)
```json
[
  {"key": "action_taken", "type": "textarea", "label": "Action Taken / Response", "required": true, "sort_order": 1},
  {"key": "photo_scene", "type": "photo", "label": "Incident Photo", "required": false, "sort_order": 2}
]
```

### Type Configuration Reference Table

| Slug | Name | Category | Icon (Lucide) | doc_number_module | doc_number_suffix | allowed_roles |
|------|------|----------|---------------|-------------------|-------------------|---------------|
| `request` | CCTV Footage Request | Services | `FileSearch` | `cctv_request` | `''` | `['admin', 'operator']` |
| `vio-ovr` | Violation w/ OVR | Traffic Enforcement | `FileWarning` | `violation` | `-A` | `['admin', 'operator', 'enforcer']` |
| `vio-no-ovr` | Violation w/o OVR | Traffic Enforcement | `AlertTriangle` | `violation` | `''` | `['admin', 'operator', 'enforcer']` |
| `accident` | Vehicular Accident | Traffic Enforcement | `Car` | `accident` | `-MA` | `['admin', 'operator']` |
| `apprehension` | Apprehension | Traffic Enforcement | `ShieldAlert` | `apprehension` | `-R` | `['admin', 'operator', 'enforcer']` |
| `waste` | Waste Disposal | Environmental | `Trash2` | `waste_disposal` | `''` | `['admin', 'operator']` |
| `electrical` | Electrical Incident | Environmental | `Zap` | `electrical` | `-E` | `['admin', 'operator']` |

**Source:** IncidentService.php `$typeMap`, TypeSelector.vue `allTypes`, AppServiceProvider.php `registerGates()`.

### Category Configuration Reference Table

| Name | Icon (Lucide) | Color | sort_order |
|------|---------------|-------|------------|
| Traffic Enforcement | `Shield` | `blue` | 1 |
| Environmental | `Leaf` | `green` | 2 |
| Services | `Headset` | `purple` | 3 |

**Note:** Category icons are discretionary -- the ones above are reasonable defaults. The exact Lucide icon names should match what's available in lucide-vue-next.

### Photo Slot Mapping (Old -> New)

The old system uses separate media collections per model. The new system uses a single 'photos' collection with a 'slot' custom property.

| Type | Old Collection Name | New Slot Key | Source |
|------|--------------------|-----------|----|
| vio-ovr | `photo_before` | `photo_before` | Violation.php registerMediaCollections() |
| vio-ovr | `photo_after` | `photo_after` | Violation.php registerMediaCollections() |
| vio-ovr | `ovr_photo` | `photo_ovr` | Violation.php registerMediaCollections() |
| vio-no-ovr | `photo_before` | `photo_before` | Violation.php registerMediaCollections() |
| vio-no-ovr | `photo_after` | `photo_after` | Violation.php registerMediaCollections() |
| accident | `photo` | `photo_scene` | Accident.php registerMediaCollections() |
| accident | `ovr_photo` | `photo_ovr` | Accident.php registerMediaCollections() |
| apprehension | `apprehension_photo` | `photo_scene` | Apprehension.php registerMediaCollections() |
| apprehension | `ovr_photo` | `photo_ovr` | Apprehension.php registerMediaCollections() |
| waste | `photo_before` | `photo_before` | WasteDisposal.php registerMediaCollections() |
| waste | `photo_after` | `photo_after` | WasteDisposal.php registerMediaCollections() |
| electrical | `photo` | `photo_scene` | ElectricalIncident.php registerMediaCollections() |
| request | `scene_photo` | `photo_scene` | CctvRequest.php registerMediaCollections() |

**Important for Phase 27 (data migration):** The old collection names differ from the new slot keys. The mapping above will be critical during media migration.

### Migration Column Types (Claude's Discretion)

#### incident_categories
```php
Schema::create('incident_categories', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('icon', 50);          // Lucide icon name
    $table->string('color', 20);         // Tailwind color key
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->timestamps();
    $table->softDeletes();
});
```

#### incident_types
```php
Schema::create('incident_types', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->text('description')->nullable();
    $table->string('icon', 50);
    $table->foreignId('incident_category_id')
          ->constrained('incident_categories')
          ->restrictOnDelete();
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    $table->json('allowed_roles');       // e.g. ['admin','operator']
    $table->json('field_schema');        // array of field objects
    $table->string('doc_number_suffix', 10)->nullable();
    $table->string('doc_number_module', 30)->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->index('is_active');
    $table->index('sort_order');
});
```

#### incidents
```php
Schema::create('incidents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('incident_type_id')
          ->constrained('incident_types')
          ->restrictOnDelete();
    $table->string('doc_number', 30)->unique();
    $table->date('date');
    $table->string('time', 10)->nullable();
    $table->string('location', 300)->nullable();
    $table->foreignId('barangay_id')
          ->nullable()
          ->constrained('barangays')
          ->nullOnDelete();
    $table->foreignId('operator_id')
          ->nullable()
          ->constrained('operators')
          ->nullOnDelete();
    $table->text('notes')->nullable();
    $table->foreignId('created_by')
          ->constrained('users')
          ->cascadeOnDelete();
    $table->json('custom_fields')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->index('date');
    $table->index('created_at');
});
```

### DocumentNumberService Extension

```php
// Add alongside existing generate() method
public function generateForType(IncidentType $type, ?Carbon $date = null): string
{
    $date = $date ?? Carbon::now();
    $module = $type->doc_number_module ?? $type->slug;
    $suffix = $type->doc_number_suffix ?? '';

    return $this->generate($module, $date, $suffix);
}
```

### FieldSchemaValidator Service

```php
class FieldSchemaValidator
{
    private const VALID_TYPES = ['text', 'textarea', 'number', 'select', 'combobox', 'date', 'checkbox', 'photo'];

    /**
     * Validate a field_schema array structure.
     *
     * @param array<int, array<string, mixed>> $schema
     * @return array<string, string> Validation errors (empty if valid)
     */
    public function validate(array $schema): array
    {
        // Validate each field has required keys (key, type, label, required, sort_order)
        // Validate type is in VALID_TYPES
        // Validate keys are unique within the schema
        // Validate select/combobox have options array
        // Validate combobox has allow_custom boolean
    }
}
```

### Incident Model HasOneThrough Category

```php
// Convenience accessor on Incident model
public function category(): HasOneThrough
{
    return $this->hasOneThrough(
        IncidentCategory::class,
        IncidentType::class,
        'id',                    // incident_types.id
        'id',                    // incident_categories.id
        'incident_type_id',      // incidents.incident_type_id
        'incident_category_id'   // incident_types.incident_category_id
    );
}
```

**Note:** `hasOneThrough` traverses from Incident -> IncidentType -> IncidentCategory. The parameter order must match Laravel's convention. An alternative is a simple accessor method that loads `$this->incidentType->category`.

### Ticket Morph Relationship on Incident

```php
// On Incident model
public function tickets(): MorphMany
{
    return $this->morphMany(Ticket::class, 'ticketable');
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 7 separate model classes | Single Incident model with JSON custom_fields | v3.0 (this phase) | Unified data model, dynamic type creation |
| Hardcoded VIOLATION_TYPES constant | Embedded options in field_schema JSON | v3.0 (this phase) | Admin-configurable dropdown options |
| Separate media collections per model | Single 'photos' collection with slot tagging | v3.0 (this phase) | Dynamic photo slot configuration |
| Type-specific date columns (violation_date, etc.) | Unified 'date' column | v3.0 (this phase) | Consistent querying across types |
| IncidentService typeMap routing | IncidentType model with field_schema | v3.0 (this phase) | Database-driven type configuration |

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 with PHPUnit v12 |
| Config file | `phpunit.xml` (SQLite :memory:) |
| Quick run command | `php artisan test --compact --filter=ClassName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| MIG-04-a | IncidentCategory model + migration works | Feature | `php artisan test --compact --filter=IncidentCategoryTest` | Wave 0 |
| MIG-04-b | IncidentType model + migration works | Feature | `php artisan test --compact --filter=IncidentTypeTest` | Wave 0 |
| MIG-04-c | Incident model + migration + relationships work | Feature | `php artisan test --compact --filter=IncidentModelTest` | Wave 0 |
| MIG-04-d | field_schema validator rejects invalid schemas | Unit | `php artisan test --compact --filter=FieldSchemaValidatorTest` | Wave 0 |
| MIG-04-e | IncidentTypeSeeder creates 3 categories + 7 types with correct schemas | Feature | `php artisan test --compact --filter=IncidentTypeSeederTest` | Wave 0 |
| MIG-04-f | DocumentNumberService.generateForType() works | Unit | `php artisan test --compact --filter=DocumentNumberServiceTest` | Existing (extend) |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=<relevant_test>`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/IncidentCategoryTest.php` -- model CRUD, relationships
- [ ] `tests/Feature/IncidentTypeTest.php` -- model CRUD, slug auto-generation, relationships
- [ ] `tests/Feature/IncidentModelTest.php` -- model CRUD, custom_fields cast, relationships, morph
- [ ] `tests/Unit/FieldSchemaValidatorTest.php` -- schema validation rules
- [ ] `tests/Feature/Seeders/IncidentTypeSeederTest.php` -- seeder produces correct data
- [ ] Extend `tests/Unit/DocumentNumberServiceTest.php` -- add generateForType() tests

## Open Questions

1. **HasOneThrough vs Accessor for Category**
   - What we know: Laravel `hasOneThrough` works but the parameter mapping for this relationship direction (Incident -> IncidentType -> IncidentCategory) can be confusing
   - What's unclear: Whether `hasOneThrough` is the cleanest approach vs a simple `$this->incidentType->category` accessor
   - Recommendation: Implement `hasOneThrough` as a real relationship for eager loading benefits, but also add a simple `$this->incidentType->category` accessor. Test both to confirm the hasOneThrough parameter order is correct.

2. **Violation Type Options: DTS vs "Disregarding Traffic Sign (DTS)"**
   - What we know: The PHP model constant says "DTS", the Vue frontend says "Disregarding Traffic Sign (DTS)"
   - What's unclear: Which value is stored in the database currently
   - Recommendation: Use the model constant value ("DTS") in the seeder since that's what gets stored. The frontend display label is a Phase 24 concern. Verify by checking actual database records if available.

## Sources

### Primary (HIGH confidence)
- `app/Models/Violation.php` -- VIOLATION_TYPES (21 items), VEHICLE_TYPES (12 items), media collections, casts pattern
- `app/Models/Accident.php` -- AccidentPartyType enum, media collections
- `app/Models/Apprehension.php` -- fields, media collections
- `app/Models/WasteDisposal.php` -- cleanup_at, cenro_notes, media collections
- `app/Models/ElectricalIncident.php` -- minimal fields, media collection
- `app/Models/CctvRequest.php` -- CASE_TYPES (19 items), CctvRequestResult/Status enums, media collection
- `app/Models/Ticket.php` -- morphTo ticketable, existing morph pattern
- `app/Models/Department.php` -- is_active boolean pattern, soft deletes
- `app/Services/IncidentService.php` -- typeMap (module, suffix, route per type), handlePhotos slot mapping
- `app/Services/DocumentNumberService.php` -- generate() method, DB-level locking pattern
- `app/Http/Requests/Incident/StoreIncidentRequest.php` -- per-type validation rules
- `app/Providers/AppServiceProvider.php` -- enforceMorphMap, Gate definitions
- `app/Enums/AccidentPartyType.php` -- Individual, Pedestrian, Passenger
- `app/Enums/ViolationOutcome.php` -- Resolved, Unresolved, Pending
- `app/Enums/CctvRequestResult.php` -- POSITIVE, NEGATIVE, PENDING
- `app/Enums/CctvRequestStatus.php` -- open, for_approval, approved, closed
- `resources/js/components/IncidentForm/TypeSelector.vue` -- type slugs, icons, names, descriptions
- `resources/js/components/IncidentForm/IncidentForm.vue` -- photoSlots mapping, typeConfig
- `resources/js/components/IncidentForm/TypeFields/*.vue` -- all 7 type field components
- `database/migrations/` -- all existing migration patterns
- `database/factories/ViolationFactory.php`, `CctvRequestFactory.php` -- factory patterns
- `tests/Unit/DocumentNumberServiceTest.php` -- existing test patterns (8 tests, all passing)
- `tests/Pest.php` -- RefreshDatabase in Feature tests
- `phpunit.xml` -- SQLite :memory: for tests

### Secondary (MEDIUM confidence)
- Laravel 12 documentation patterns for JSON casts, HasOneThrough relationships, model events

### Tertiary (LOW confidence)
- None -- all findings verified against existing codebase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already installed and in use
- Architecture: HIGH -- follows established codebase patterns exactly
- Pitfalls: HIGH -- identified from real codebase analysis (morph map enforcement, enum value matching)
- field_schema definitions: HIGH -- derived directly from model constants, enums, migration columns, and Vue components

**Research date:** 2026-03-18
**Valid until:** Indefinite (based on stable codebase analysis, not external APIs)
