# Phase 17: Incident Form Extension - Research

**Researched:** 2026-03-16
**Domain:** Laravel + Inertia/Vue form extension, conditional ticket creation
**Confidence:** HIGH

## Summary

Phase 17 extends the existing 5-step unified incident form to optionally capture reporter information (source type, name, phone) and create a linked ticket on submission. The scope is narrow and well-defined: add 3 fields to Step 2 (SharedFields), display them in Step 5 (FormReview), extend backend validation and service logic to conditionally call `TicketService::create()`, and enhance the flash message with the tracking number.

All infrastructure is in place from Phase 16. `TicketService::create()` accepts a polymorphic incident model, reporter data array, and actor -- ready to call. The form already uses `useForm()` from Inertia with typed `IncidentFormData`. The existing pattern of conditional validation per incident type in `StoreIncidentRequest` provides a clear template for adding conditional reporter field validation. The only missing piece is a `label()` method on `TicketSourceType` enum (CONTEXT.md assumed it exists but it does not).

**Primary recommendation:** Implement as a single plan with 3 tasks: (1) backend changes (validation + service + controller), (2) frontend form extension (SharedFields + FormReview + types), (3) feature tests.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Add reporter fields inside Step 2 (Shared Fields), below existing fields (after Notes)
- Always visible -- no toggle or collapsible section
- Visual separator: labeled divider heading "Reporter Information (Optional)" with horizontal rule
- Field order: Source Type (dropdown), Reporter Name (text), Reporter Phone (text)
- Only shown to operators and admins -- enforcers do NOT see reporter fields (they log incidents in the field but don't handle ticketing)
- Source type is the trigger -- if source_type is selected, a ticket is created
- Reporter name and phone are optional extras (nullable on Ticket model)
- If name or phone is filled but source_type is blank, validation requires source_type (prevents orphaned reporter data)
- All 7 incident types support ticket creation (polymorphic morph already set up)
- When no reporter fields are filled, incident saves normally with no ticket -- existing behavior unchanged
- Standard dropdown select for source type (consistent with barangay/operator selects in the form)
- Full descriptive labels: "CCTV Monitoring", "Public Report", "Responder Report", "Barangay Report"
- Maps to enum values: cctv, public, responder, barangay
- Enhanced flash message when ticket is created: "Incident logged successfully. Ticket NVT-XXXXXX created."
- No link to ticket detail (page doesn't exist until Phase 18) -- plain text tracking number
- When no ticket created: keep existing "Incident logged successfully." message unchanged -- no mention of tickets
- Step 5 (Review) includes a "Reporter & Ticket" section showing filled reporter fields
- If no reporter info provided, show "No reporter -- no ticket will be created"

### Claude's Discretion
- Exact field widths and responsive layout within Step 2
- Phone input formatting/mask (if any)
- FormRequest validation rule implementation details
- How IncidentService integrates TicketService call (inline vs separate method)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| TKTC-01 | Operator can capture reporter info (name, phone, source type) when creating an incident | Full form extension pattern documented: SharedFields.vue gets 3 new fields, IncidentFormData type extended, StoreIncidentRequest gets conditional validation, IncidentService.store() calls TicketService::create() when source_type present, flash message enhanced with tracking number |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project foundation |
| Inertia.js | v2 | SPA bridge | useForm() manages form state |
| Vue 3 | v3 | Frontend framework | Composition API with `<script setup>` |
| Pest | v4 | Testing | Project test framework |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| FormField component | local | Text input wrapper | Reporter name, reporter phone fields |
| FormSelect component | local | Dropdown wrapper | Source type dropdown |
| Tailwind CSS | v4 | Styling | Divider heading, field layout |

### No New Dependencies Required
This phase uses only existing project components and services. No new packages needed.

## Architecture Patterns

### Recommended Change Map
```
Backend:
  app/Enums/TicketSourceType.php         # Add label() method
  app/Http/Requests/Incident/StoreIncidentRequest.php  # Add reporter validation rules
  app/Services/IncidentService.php       # Inject TicketService, call create() conditionally
  app/Http/Controllers/IncidentController.php  # Pass source_type_options prop, enhance flash

Frontend:
  resources/js/components/IncidentForm/types.ts          # Add 3 fields to IncidentFormData
  resources/js/components/IncidentForm/IncidentForm.vue  # Add fields to useForm(), pass isEnforcer to SharedFields
  resources/js/components/IncidentForm/SharedFields.vue  # Add reporter section (conditional on role)
  resources/js/components/IncidentForm/FormReview.vue    # Add reporter review section

Tests:
  tests/Feature/IncidentTest.php  # Extend with ticket creation tests
```

### Pattern 1: Conditional Ticket Creation in IncidentService
**What:** After creating the incident model in the DB transaction, check if `source_type` is present in data. If so, call `TicketService::create()` and return both the record and ticket.
**When to use:** This phase -- integrating ticket creation into the existing incident store flow.
**Example:**
```php
// In IncidentService::store()
return DB::transaction(function () use ($modelClass, $payload, $type, $data, $user) {
    $record = $modelClass::create($payload);
    $this->handlePhotos($record, $type, $data);

    $ticket = null;
    if (!empty($data['source_type'])) {
        $ticket = $this->ticketService->create($record, [
            'source_type' => $data['source_type'],
            'reporter_name' => $data['reporter_name'] ?? null,
            'reporter_phone' => $data['reporter_phone'] ?? null,
        ], $user);
    }

    return [$record, $ticket];
});
```

**Key design decision:** `IncidentService::store()` currently returns `Model`. With ticket creation, it needs to return both the record and the optional ticket (for the tracking number). Options:
1. Return an array/tuple `[$record, $ticket]` -- simple, minimal change to controller
2. Return a DTO -- over-engineered for this case
3. Return the record and look up the ticket after -- extra query

**Recommendation:** Return array `[$record, $ticket]`. The controller destructures it.

### Pattern 2: Conditional Validation with `required_with`
**What:** Use Laravel's `required_with` validation rule so `source_type` is required when reporter_name or reporter_phone is filled.
**When to use:** Preventing orphaned reporter data.
**Example:**
```php
// In StoreIncidentRequest::sharedRules()
'source_type' => ['nullable', 'string', 'in:cctv,public,responder,barangay',
    'required_with:reporter_name,reporter_phone'],  // Note: required_with uses OR logic
'reporter_name' => ['nullable', 'string', 'max:100'],
'reporter_phone' => ['nullable', 'string', 'max:20'],
```
**Important:** `required_with:reporter_name,reporter_phone` means "required if reporter_name OR reporter_phone is present" -- this is the correct behavior per the user decision.

### Pattern 3: Role-Based Field Visibility in Vue
**What:** SharedFields receives a prop indicating whether to show reporter fields. The parent (IncidentForm.vue) already computes `isEnforcer` from `usePage().props.auth.roles`.
**When to use:** Hiding reporter fields from enforcers.
**Example:**
```vue
<!-- In SharedFields.vue template -->
<div v-if="!isEnforcer" class="mt-6 border-t pt-4">
    <h4 class="text-sm font-medium text-muted-foreground">Reporter Information (Optional)</h4>
    <!-- source_type, reporter_name, reporter_phone fields -->
</div>
```
**Note:** Pass `isEnforcer` as a prop from IncidentForm.vue to SharedFields.vue.

### Pattern 4: Source Type Options from Backend
**What:** Pass source type dropdown options from the controller to the frontend. Use the TicketSourceType enum to generate options.
**When to use:** Keeping the source of truth for enum values on the backend.
**Example:**
```php
// In IncidentController::create()
'sourceTypeOptions' => collect(TicketSourceType::cases())->map(fn ($case) => [
    'value' => $case->value,
    'label' => $case->label(),
])->all(),
```
**Requires:** Adding a `label()` method to `TicketSourceType` enum.

### Anti-Patterns to Avoid
- **Hardcoding source type options in Vue:** Keep enum as single source of truth on backend, pass as prop.
- **Creating a new form step for reporter fields:** Decision is to add to Step 2, not create Step 6.
- **Making reporter fields visible to enforcers:** Enforcers do NOT see these fields per decision.
- **Using a toggle/collapsible section:** Decision is always visible.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Tracking number generation | Custom generator | `TrackingNumberService` (already exists) | Handles uniqueness, collision retry |
| Ticket creation + audit trail | Manual insert + history | `TicketService::create()` | Creates ticket + status history in transaction |
| Form state management | Custom reactive state | `useForm()` from Inertia | Already manages form, errors, processing state |
| Dropdown component | Raw `<select>` | `FormSelect` component | Consistent styling, error handling |
| Input with label/error | Raw `<input>` | `FormField` component | Consistent pattern across form |
| Validation rules | Inline in controller | `StoreIncidentRequest` | Project convention, reusable |

## Common Pitfalls

### Pitfall 1: IncidentService::store() Return Type Change
**What goes wrong:** `store()` currently returns `Model`. Changing it to return `[$record, $ticket]` breaks the controller and any tests that expect a Model return.
**Why it happens:** Tight coupling between service return type and controller usage.
**How to avoid:** Update both `IncidentService::store()` and `IncidentController::store()` together. Update existing tests that call the service or controller. The controller currently does `$record = $this->service->store(...)` then uses `$record->id` for the highlight flash.
**Warning signs:** Existing tests failing on `IncidentTest.php` after service change.

### Pitfall 2: Form Data Not Cleared on Type Switch
**What goes wrong:** Reporter fields retain values when user switches incident type in Step 1.
**Why it happens:** `clearTypeFields()` in IncidentForm.vue doesn't clear the new reporter fields.
**How to avoid:** Add `source_type`, `reporter_name`, `reporter_phone` to `clearTypeFields()`.

### Pitfall 3: Validation Rule `required_with` vs `required_with_all`
**What goes wrong:** Using `required_with_all` would require source_type only when BOTH name AND phone are filled. User decision says source_type required if EITHER is filled.
**Why it happens:** Confusing Laravel's `required_with` (OR logic) with `required_with_all` (AND logic).
**How to avoid:** Use `required_with:reporter_name,reporter_phone` (OR logic -- correct).

### Pitfall 4: Enforcer Submitting Reporter Data
**What goes wrong:** Even though fields are hidden for enforcers, a crafted request could include reporter data.
**Why it happens:** Frontend-only validation is insufficient.
**How to avoid:** The backend validation rules should be in `sharedRules()` and accept the fields as nullable. Since enforcers won't fill them, no ticket is created. The validation doesn't need role-checking -- empty fields simply mean no ticket.

### Pitfall 5: TicketSourceType Missing label() Method
**What goes wrong:** CONTEXT.md states "TicketSourceType enum: Has label() method for display" but the enum has NO label() method.
**Why it happens:** Assumption in context gathering that doesn't match actual code.
**How to avoid:** Add a `label()` method to `TicketSourceType` before using it for dropdown options.

### Pitfall 6: FormSelect Expects String modelValue
**What goes wrong:** FormSelect component uses `modelValue?: string` type. If source_type is initialized as `null`, it may cause type issues.
**Why it happens:** Vue/TypeScript type mismatch between `string | null` and `string | undefined`.
**How to avoid:** Use the same pattern as `barangay_id`: `:model-value="form.source_type ?? undefined"`.

### Pitfall 7: DB Transaction Nesting
**What goes wrong:** `IncidentService::store()` runs in a DB::transaction. `TicketService::create()` also uses DB::transaction. Nested transactions in Laravel use savepoints by default, which is correct behavior, but if the inner transaction fails, it rolls back only to the savepoint.
**Why it happens:** Both services independently wrap their operations in transactions.
**How to avoid:** This is actually fine in Laravel -- nested DB::transaction() calls use savepoints. If `TicketService::create()` fails, the entire outer transaction rolls back because the exception propagates. No special handling needed.

## Code Examples

### Example 1: Extended IncidentFormData Type
```typescript
// resources/js/components/IncidentForm/types.ts
export type IncidentFormData = {
    // ... existing fields ...
    notes: string;
    // Reporter fields (new)
    source_type: string | null;
    reporter_name: string | null;
    reporter_phone: string | null;
    // ... remaining fields ...
};
```

### Example 2: SharedFields Reporter Section
```vue
<!-- After the Notes FormTextarea, inside SharedFields.vue -->
<div v-if="!isEnforcer" class="mt-6 border-t pt-4">
    <h4 class="mb-3 text-sm font-medium text-muted-foreground">
        Reporter Information (Optional)
    </h4>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <FormSelect
            id="source_type"
            label="Source Type"
            placeholder="Select source"
            :options="sourceTypeOptions"
            :model-value="form.source_type ?? undefined"
            :error="errors?.source_type"
            @update:model-value="form.source_type = $event"
        />
        <FormField
            id="reporter_name"
            label="Reporter Name"
            placeholder="Full name"
            maxlength="100"
            :model-value="form.reporter_name ?? ''"
            :error="errors?.reporter_name"
            @update:model-value="form.reporter_name = $event"
        />
        <FormField
            id="reporter_phone"
            label="Reporter Phone"
            placeholder="09XXXXXXXXX"
            maxlength="20"
            :model-value="form.reporter_phone ?? ''"
            :error="errors?.reporter_phone"
            @update:model-value="form.reporter_phone = $event"
        />
    </div>
</div>
```

### Example 3: Controller Flash Message Enhancement
```php
// In IncidentController::store()
public function store(StoreIncidentRequest $request): RedirectResponse
{
    [$record, $ticket] = $this->service->store(
        $request->validated(),
        $request->user(),
    );

    $message = 'Incident logged successfully.';
    if ($ticket) {
        $message .= " Ticket {$ticket->tracking_number} created.";
    }

    return redirect()
        ->route($this->service->redirectRoute($request->incident_type))
        ->with('highlight', $record->id)
        ->with('success', $message);
}
```

### Example 4: Validation Rules for Reporter Fields
```php
// Added to StoreIncidentRequest::sharedRules()
'source_type' => ['nullable', 'string', 'in:cctv,public,responder,barangay',
    'required_with:reporter_name,reporter_phone'],
'reporter_name' => ['nullable', 'string', 'max:100'],
'reporter_phone' => ['nullable', 'string', 'max:20'],
```

### Example 5: TicketSourceType label() Method
```php
// app/Enums/TicketSourceType.php
enum TicketSourceType: string
{
    case Cctv = 'cctv';
    case Public = 'public';
    case Responder = 'responder';
    case Barangay = 'barangay';

    public function label(): string
    {
        return match ($this) {
            self::Cctv => 'CCTV Monitoring',
            self::Public => 'Public Report',
            self::Responder => 'Responder Report',
            self::Barangay => 'Barangay Report',
        };
    }
}
```

### Example 6: FormReview Reporter Section
```vue
<!-- New Card in FormReview.vue, after Basic Information card -->
<Card v-if="!isEnforcer">
    <CardHeader class="flex flex-row items-center justify-between pb-2">
        <CardTitle class="text-sm font-semibold">Reporter & Ticket</CardTitle>
        <Button variant="ghost" size="sm" @click="emit('edit', 2)">
            <Pencil class="mr-1 size-3.5" /> Edit
        </Button>
    </CardHeader>
    <CardContent>
        <template v-if="form.source_type">
            <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">Source Type</dt>
                    <dd class="font-medium">{{ sourceTypeLabel }}</dd>
                </div>
                <div v-if="form.reporter_name">
                    <dt class="text-muted-foreground">Reporter Name</dt>
                    <dd class="font-medium">{{ form.reporter_name }}</dd>
                </div>
                <div v-if="form.reporter_phone">
                    <dt class="text-muted-foreground">Reporter Phone</dt>
                    <dd class="font-medium">{{ form.reporter_phone }}</dd>
                </div>
            </dl>
        </template>
        <p v-else class="text-sm text-muted-foreground">
            No reporter -- no ticket will be created
        </p>
    </CardContent>
</Card>
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| No ticketing | Ticket linked via polymorphic morph | Phase 16 (2026-03-16) | Incident models can now have tickets |
| Single flash message | Conditional flash with tracking number | This phase | Users see ticket confirmation |

**Completed in Phase 16:**
- Ticket model with polymorphic `ticketable` morph
- TicketService with `create()` and `transition()` methods
- TrackingNumberService generating NVT-XXXXXX format
- TicketStatusHistory audit trail
- TicketFactory with `withReporter()` state

## Open Questions

1. **Should source_type options be passed as a prop or hardcoded in Vue?**
   - What we know: The project pattern for dropdowns (barangays, operators, case types) is to pass options from the controller as props.
   - What's clear: Backend should be the source of truth for enum values.
   - Recommendation: Pass `sourceTypeOptions` from `IncidentController::create()` using `TicketSourceType::cases()` with a label method. This follows the established pattern.

2. **Phone formatting/mask?**
   - What we know: No existing phone mask in the project. Reporter phone is stored as plain string (max 20 chars).
   - Recommendation: No mask. Use `placeholder="09XXXXXXXXX"` as a hint. Keep it simple -- this matches the "Claude's discretion" area and avoids adding dependencies.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=IncidentTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| TKTC-01a | Incident with source_type creates linked ticket | feature | `php artisan test --compact --filter="creates a ticket when source_type"` | No -- Wave 0 |
| TKTC-01b | Incident without source_type creates no ticket | feature | `php artisan test --compact --filter="no ticket when reporter fields empty"` | No -- Wave 0 |
| TKTC-01c | Flash message includes tracking number when ticket created | feature | `php artisan test --compact --filter="flash message includes tracking number"` | No -- Wave 0 |
| TKTC-01d | Flash message unchanged when no ticket | feature | `php artisan test --compact --filter="flash message unchanged"` | No -- Wave 0 |
| TKTC-01e | Validation requires source_type when name/phone filled | feature | `php artisan test --compact --filter="requires source_type"` | No -- Wave 0 |
| TKTC-01f | Enforcer cannot see/submit reporter fields (403 or ignored) | feature | `php artisan test --compact --filter="enforcer"` | Partial -- existing role test |
| TKTC-01g | Existing incident tests still pass (regression) | feature | `php artisan test --compact --filter=IncidentTest` | Yes |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=IncidentTest`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] New test cases in `tests/Feature/IncidentTest.php` -- covers TKTC-01a through TKTC-01f
- No new test files needed -- extend existing `IncidentTest.php`
- No framework install needed -- Pest already configured

## Sources

### Primary (HIGH confidence)
- Direct code inspection of all canonical files listed in CONTEXT.md
- `app/Services/TicketService.php` -- verified `create()` method signature and behavior
- `app/Services/IncidentService.php` -- verified `store()` method, transaction pattern, and return type
- `app/Http/Requests/Incident/StoreIncidentRequest.php` -- verified rule structure and `sharedRules()` pattern
- `app/Enums/TicketSourceType.php` -- verified NO `label()` method exists (gap vs CONTEXT.md assumption)
- `resources/js/components/IncidentForm/SharedFields.vue` -- verified component structure and prop pattern
- `resources/js/components/IncidentForm/FormReview.vue` -- verified Card-based review sections
- `resources/js/components/FormField.vue` and `FormSelect.vue` -- verified component APIs
- `tests/Feature/IncidentTest.php` -- verified existing test patterns and `validIncidentData()` helper
- `tests/Feature/TicketServiceTest.php` -- verified TicketService test patterns

### Secondary (MEDIUM confidence)
- Laravel `required_with` validation rule behavior -- well-documented Laravel core feature

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all components exist and are verified by code inspection
- Architecture: HIGH - patterns directly follow existing codebase conventions
- Pitfalls: HIGH - identified through code analysis of actual integration points

**Research date:** 2026-03-16
**Valid until:** 2026-04-16 (stable -- extending existing form, no external dependencies)
