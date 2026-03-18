# Feature Landscape

**Domain:** Dynamic incident type management with custom field builder
**Researched:** 2026-03-18
**Confidence:** HIGH

## Table Stakes

Features that are required for the dynamic system to replace the existing hardcoded one. Missing any of these means the migration cannot happen.

| Feature | Why Expected | Complexity | Notes |
|---------|--------------|------------|-------|
| Incident categories CRUD | Admins need to group types (Traffic, Environmental, etc.) | Low | Simple model with name, slug, icon, sort_order, is_active |
| Incident types CRUD | Admins need to create/edit/deactivate types | Medium | Includes field_schema, photo_slots, doc number config |
| Custom field builder UI | Admins must define type-specific fields without code | High | Drag-to-reorder field list with type/label/options/required config |
| Dynamic form rendering | Users must fill type-specific fields at incident creation | Medium | DynamicFieldRenderer.vue consuming field_schema from server |
| 8 field types | text, number, select, date, datetime, checkbox, textarea, combobox | Medium | Maps 1:1 to existing FormField/FormSelect/etc. components |
| Dynamic server validation | Type-specific validation rules without hardcoded match statements | Medium | Generate Laravel rules from field_schema at request time |
| Dynamic client validation | Required field checks before step navigation | Low | Mirror server rules from field_schema in Vue |
| Dynamic photo slots | Type-specific photo upload slots (scene, before/after, OVR) | Low | PhotoStep.vue already accepts dynamic slots via props |
| Dynamic doc numbering | Each type has configurable module name and suffix | Low | DocumentNumberService already accepts module/suffix params |
| Dynamic type selector | Type picker populated from database, not hardcoded | Low | TypeSelector.vue already renders from props |
| Unified incident listing | Single listing page that adapts columns per type | Medium | Replace 7 module index pages; dynamic column definitions |
| Historical data migration | All existing records moved to unified incidents table | High | 7 tables, media transfer, ticket morph updates |
| Ticket integration | Dynamic types work with existing ticket system | Low | Morph relationship from Incident model |
| Role-based type access | Some types restricted to certain roles (enforcer types) | Low | allowed_roles JSON on incident_types; gate check |
| Dashboard adaptation | Summary cards, charts work with dynamic types | Medium | DashboardService rewritten to query unified table |
| Report adaptation | Excel/PDF exports work with dynamic types | Medium | ReportService rewritten with dynamic columns |
| Review step adaptation | FormReview displays dynamic field values | Low | DynamicFieldReview.vue reads field_schema + custom_fields |

## Differentiators

Features that go beyond replacing existing functionality. Not required for MVP but add value.

| Feature | Value Proposition | Complexity | Notes |
|---------|-------------------|------------|-------|
| Field dependency/visibility rules | Show field B only when field A has value X (like case_type_other showing when case_type is "Other") | High | Requires conditional logic in schema; defer to post-MVP |
| Dropdown option management | Admin manages dropdown options separately (reusable across types) | Medium | Shared option lists for violation_type, vehicle_type etc. |
| Field templates/presets | Admin can start from a template when creating a new type | Low | Seed common field patterns |
| Type versioning | Track changes to field_schema over time | Medium | Could use activity log; useful for auditing schema changes |
| Bulk data export with custom fields | Export incidents with custom field columns in Excel | Medium | Dynamic column mapping in PhpSpreadsheet |
| Custom field search/filter | Filter incident listing by custom field values | Medium | MySQL JSON WHERE clauses; UI needs dynamic filter controls |
| Type cloning | Duplicate an existing type as starting point for a new one | Low | Copy field_schema, photo_slots, modify name/slug |
| Sidebar dynamic navigation | Module links in sidebar auto-update when types change | Low | Query incident_types for sidebar, cache result |

## Anti-Features

Features to explicitly NOT build in v3.0.

| Anti-Feature | Why Avoid | What to Do Instead |
|--------------|-----------|-------------------|
| Nested/repeatable field groups | Massive complexity for zero current use case; none of the 7 existing types use repeating groups | Keep fields flat; if needed later, add a "list" field type |
| Drag-and-drop form builder (visual canvas) | Overkill for 14 operators; admin adds 1-2 types per year at most | List-based field editor with add/remove/reorder is sufficient |
| Custom validation expressions | "Field X must be > Field Y" type rules; no current types need this | Stick to built-in validation (required, max_length, in:options) |
| Per-field permissions | "Only admins can see field X" -- no current use case | Use allowed_roles at the type level, not field level |
| File upload as custom field type | Complex interaction with MediaLibrary; photos already handled via photo_slots | Keep photo_slots separate from field_schema |
| Real-time schema preview | Live preview while editing field_schema in admin | Show preview after save; keep admin UI simple |
| Multi-language field labels | Navotas operates in English; no multilingual requirement | Hardcode English labels in field_schema |
| Custom CSS per field | Styling customization in schema | Use consistent grid layout; Tailwind classes suffice |

## Feature Dependencies

```
IncidentCategory model  -->  IncidentType model (type belongs to category)
IncidentType model      -->  field_schema format design (type stores schema)
field_schema format     -->  DynamicFieldRenderer.vue (frontend consumes schema)
field_schema format     -->  StoreIncidentRequest (backend validates from schema)
field_schema format     -->  FieldSchemaBuilder.vue (admin edits schema)
IncidentType model      -->  Incident model (incident belongs to type)
Incident model          -->  IncidentService rewrite (service creates incidents)
Incident model          -->  IncidentController rewrite (controller uses service)
Incident model          -->  Ticket morph update (tickets point to incidents)
Incident model          -->  DashboardService rewrite (analytics from incidents)
Incident model          -->  ReportService rewrite (reports from incidents)
DynamicFieldRenderer    -->  IncidentForm.vue rewrite (form uses renderer)
FieldSchemaBuilder      -->  Admin IncidentType CRUD pages
Historical data         -->  Incident model + IncidentType seeding (target must exist)
```

## MVP Recommendation

Prioritize in this order:

1. **Schema foundation** (IncidentCategory + IncidentType models, field_schema format, migrations)
2. **Admin type management** (CRUD pages with FieldSchemaBuilder for creating/editing types)
3. **Dynamic form** (DynamicFieldRenderer + rewritten IncidentForm + dynamic validation)
4. **Unified listing** (Single incident index page replacing 7 module pages)
5. **Service rewrites** (Dashboard, Reports, Tickets adapted to unified model)
6. **Data migration** (Historical records moved, ticket morph updated, media transferred)
7. **Cleanup** (Remove old models, controllers, components, routes)

**Defer to post-MVP:**
- Field dependency/visibility rules: Only 1 of 7 current types (CctvRequest case_type_other) has conditional visibility. Handle as a special case initially.
- Dropdown option management: Inline options in field_schema work fine for v3.0 scale.
- Type versioning: Activity log on IncidentType model already captures changes.
- Custom field search/filter: Basic date/barangay/operator filters cover 95% of use cases.

## Sources

- Existing codebase feature analysis (HIGH confidence -- all 7 type implementations reviewed)
- [Building Dynamic Forms with Laravel and Vue 3](https://dev.to/addwebsolutionpvtltd/creating-dynamic-forms-with-laravel-and-vue-3-4pdj)
- [Build a Dynamic Form Generator in Vue 3](https://www.djamware.com/post/68b8f94ecb0b880d6c324727/build-a-dynamic-form-generator-in-vue-3-with-validation)
