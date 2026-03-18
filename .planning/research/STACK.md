# Technology Stack

**Project:** CCTV-MES v3.0 -- Dynamic Incident Types & Custom Field Builder
**Researched:** 2026-03-18
**Confidence:** HIGH

## Stack Philosophy

v3.0 introduces zero new dependencies. The existing stack (Laravel 12, Vue 3, Inertia.js 2, MySQL 8, Tailwind CSS v4) already provides everything needed for a schema-driven dynamic form system. This is intentional: adding packages for form building would create maintenance burden disproportionate to the complexity of what's needed (8 field types, admin schema editor, dynamic rendering).

## Existing Stack (No Changes)

### Core Framework
| Technology | Version | Purpose | v3.0 Role |
|------------|---------|---------|-----------|
| Laravel 12 | v12 | Backend framework | JSON casting, dynamic validation rules, migration commands |
| Vue 3 | v3 | Frontend framework | Dynamic component rendering via Composition API |
| Inertia.js 2 | v2 | SPA bridge | Passes field_schema from server to frontend as props |
| MySQL 8 | 8.0+ | Database | JSON column type, JSON_EXTRACT for queries |
| Tailwind CSS | v4 | Styling | Unchanged -- existing form component styles apply |
| PHP | 8.4 | Runtime | Match expressions, named arguments in dynamic rule generation |

### Supporting Libraries (Unchanged)
| Library | Version | Purpose | v3.0 Impact |
|---------|---------|---------|-------------|
| spatie/laravel-medialibrary | current | Photo uploads | Dynamic collection registration from photo_slots |
| spatie/laravel-activitylog | current | Audit trail | Single 'incident' log name replaces 6 module-specific names |
| spatie/laravel-permission | current | RBAC | Unchanged -- allowed_roles on IncidentType uses gate checks |
| TanStack Table | current | Data tables | Unified incident listing with dynamic columns |
| Chart.js | current | Dashboard charts | Grouping by dynamic incident type names |
| PhpSpreadsheet | current | Excel exports | Export from unified incidents table with dynamic columns |
| DomPDF | current | PDF reports | Same -- report data comes from unified query |

## What v3.0 Uses from Existing Stack

### MySQL 8 JSON Features
| Feature | How Used | Confidence |
|---------|----------|------------|
| `JSON` column type | `incident_types.field_schema`, `incident_types.photo_slots`, `incident_types.allowed_roles`, `incidents.custom_fields` | HIGH |
| `->` operator in WHERE | `Incident::where('custom_fields->violation_type', $value)` for filtering | HIGH |
| `JSON_EXTRACT` | Dashboard/report queries grouping by custom field values | HIGH |
| Generated columns | NOT used initially -- only if performance requires indexing specific custom fields | HIGH |

### Laravel JSON Casting
| Feature | How Used | Confidence |
|---------|----------|------------|
| `'array'` cast | `custom_fields` on Incident, `field_schema`/`photo_slots`/`allowed_roles` on IncidentType | HIGH |
| Dot notation in validation | `'custom_fields.violation_type' => ['required', 'string']` | HIGH |
| `->where('json_col->key', val)` | Eloquent JSON where clauses for filtering | HIGH |

### Vue 3 Dynamic Rendering
| Feature | How Used | Confidence |
|---------|----------|------------|
| `v-for` over field schema | DynamicFieldRenderer iterates field definitions | HIGH |
| Dynamic `<component :is="">` | Map field type to existing form components | HIGH |
| Composition API `computed` | Dynamic validation, field visibility | HIGH |
| `defineProps` generics | Typed field schema props | HIGH |

## Alternatives Considered

| Category | Recommended | Alternative | Why Not |
|----------|-------------|-------------|---------|
| Custom field storage | JSON column | EAV table | 3-4x slower queries, unnecessary complexity at this scale |
| Custom field storage | JSON column | Nullable columns on incidents table | Requires migrations for new types, defeats dynamic purpose |
| Form builder package | Build custom | Laraform / SurveyJS | External dependency for 8 field types is overkill; existing FormField/FormSelect components already exist |
| Schema validation | Laravel rules + custom generation | JSON Schema (ajv) | Extra dependency; Laravel validation already covers all cases |
| Frontend form lib | Custom DynamicFieldRenderer | vue-form-json-schema | Adds dependency; existing form components match the UI; schema format differs from what we need |

## Installation

No new packages required. The only changes are database migrations and application code.

```bash
# No new dependencies -- v3.0 uses existing stack

# Run migrations for new tables
php artisan migrate

# Seed default incident types (migrating from hardcoded types)
php artisan db:seed --class=IncidentTypeSeeder

# Run data migration for historical records
php artisan app:migrate-incident-data
```

## Sources

- Existing codebase `composer.json` and `package.json` (HIGH confidence)
- [Laravel Custom Fields: JSON, EAV, or Same Table](https://laraveldaily.com/post/laravel-custom-fields-json-eav-model-same-table) -- performance comparison
- [MySQL JSON in Laravel](https://blog.fortrabbit.com/mysql-json-column-with-laravel/) -- JSON column patterns
