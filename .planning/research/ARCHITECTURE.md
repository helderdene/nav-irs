# Architecture Research

**Domain:** Incident Ticketing & Processing — integration layer on existing CCTV-MES (Laravel 12 + Inertia.js + Vue 3)
**Researched:** 2026-03-16
**Confidence:** HIGH — based on direct codebase inspection of v1.0 source

> This document replaces the v1.0 architecture research (2026-03-07). It focuses exclusively on v2.0 additions and how they integrate with the existing system. The v1.0 architectural patterns (module controllers, FormRequests, Policies, DataTable) remain unchanged and are referenced but not repeated.

---

## Standard Architecture

### System Overview

```
┌──────────────────────────────────────────────────────────────────────┐
│                         Browser / Mobile                              │
│  ┌────────────────────┐  ┌──────────────────┐  ┌──────────────────┐  │
│  │ Operator/Admin UI  │  │  Enforcer Cards  │  │  Public Portal   │  │
│  │  (authenticated)   │  │  (authenticated) │  │  (no-auth)       │  │
│  └─────────┬──────────┘  └────────┬─────────┘  └────────┬─────────┘  │
└────────────┼────────────────────── ┼─────────────────────┼───────────┘
             │  Inertia.js SSR       │                      │  Inertia
             ▼                       ▼                      ▼
┌──────────────────────────────────────────────────────────────────────┐
│                        Laravel 12 (web.php)                           │
│                                                                        │
│  ┌────────────────────────────────────────────────────────────────┐   │
│  │                  EXISTING — v1.0 (do not modify)               │   │
│  │  IncidentController   Module Controllers (x7)   Admin CRUD     │   │
│  │  IncidentService      DocumentNumberService      DashboardSvc  │   │
│  └────────────────────────────────────────────────────────────────┘   │
│                                ↑ extended, not replaced               │
│  ┌────────────────────────────────────────────────────────────────┐   │
│  │                    NEW — v2.0 additions                         │   │
│  │  TicketController     DepartmentController   TrackingController │   │
│  │  TicketService        SmsNotificationService                    │   │
│  └────────────────────────────────────────────────────────────────┘   │
│                                                                        │
│  ┌────────────────────────────────────────────────────────────────┐   │
│  │              Shared Infrastructure (unchanged)                  │   │
│  │  spatie/laravel-permission   spatie/laravel-activitylog         │   │
│  │  spatie/laravel-medialibrary  FormRequest validation            │   │
│  │  Eloquent Policies            DocumentNumberService             │   │
│  └────────────────────────────────────────────────────────────────┘   │
│                                                                        │
│  ┌────────────────────────────────────────────────────────────────┐   │
│  │                        MySQL 8 Database                         │   │
│  │  EXISTING TABLES                 NEW TABLES                    │   │
│  │  violations, accidents, etc.     tickets                       │   │
│  │  users, operators, barangays     departments                   │   │
│  │  document_number_counters        ticket_status_history         │   │
│  │  media, activity_log             sms_logs                      │   │
│  └────────────────────────────────────────────────────────────────┘   │
└──────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
             ┌────────────────────────────┐
             │    External SMS Provider    │
             │  (pluggable driver — TBD)   │
             └────────────────────────────┘
```

### Component Responsibilities

| Component | New/Modified | Responsibility | Communicates With |
|-----------|-------------|----------------|-------------------|
| `IncidentController` | Modified | Extended to pass department list for optional reporter step | `IncidentService` |
| `IncidentService` | Modified | Conditionally calls `TicketService` after incident creation inside existing transaction | `TicketService`, `DocumentNumberService` |
| `StoreIncidentRequest` | Modified | Adds nullable reporter field validation to `sharedRules()` | — |
| `IncidentForm.vue` | Modified | Adds optional step 5 (ReporterFields) to the existing 5-step wizard | `ReporterFields.vue` (new) |
| `Ticket` model | New | Central ticketing record; polymorphic morph to any incident model; owns status lifecycle | `Department`, `User`, `TicketStatusHistory` |
| `TicketController` | New | Index (queue), assign, status update, resolve, close; follows existing controller conventions | `Ticket`, `TicketPolicy`, `TicketService` |
| `TicketService` | New | Ticket creation from incident, tracking number generation, status transition logic, SMS dispatch | `Ticket`, `SmsNotificationService`, `DocumentNumberService` |
| `Department` model | New | Admin-managed list of assignable departments/units | `Ticket` |
| `DepartmentController` | New | Admin CRUD; lives in `Admin\` namespace alongside existing admin controllers | `Department` |
| `SmsNotificationService` | New | Pluggable driver abstraction; sends status-change SMS; logs to `sms_logs`; never throws | External provider, `SmsLog` |
| `TrackingController` | New | Public (no-auth) page; lookup by tracking number; returns limited read-only view | `Ticket` |
| `TicketPolicy` | New | Authorizes view/assign/updateStatus/resolve/close per role; follows existing Policy pattern | `User`, `Ticket` |
| `TicketStatus` enum | New | Backed enum: `Open`, `Assigned`, `InProgress`, `Resolved`, `Closed`; defines valid transitions | `Ticket`, `TicketService` |
| `TicketStatusHistory` model | New | Immutable append-only log of every status change with actor and optional note | `Ticket` |
| `SmsLog` model | New | Audit record of every outbound SMS attempt: status, provider response, error | `Ticket` |

---

## Data Model

### tickets table

```
tickets
├── id
├── tracking_number         UNIQUE — auto-generated via DocumentNumberService (module: 'ticket', suffix: '-T')
│                            e.g. 031626-0001-T
├── ticketable_type         polymorphic class string: App\Models\Violation, Accident, etc.
├── ticketable_id           FK to the source incident record (no DB FK — polymorphic constraint)
├── source_type             ENUM('cctv', 'public', 'responder', 'barangay')
├── reporter_name           nullable string — walk-in / call-in reporter
├── reporter_contact        nullable string — phone number for SMS notifications
├── reporter_address        nullable string
├── department_id           nullable FK → departments.id (set on assignment)
├── assigned_to             nullable FK → users.id (responder user, optional)
├── assigned_by             nullable FK → users.id (operator who assigned)
├── assigned_at             nullable timestamp
├── status                  ENUM('open','assigned','in_progress','resolved','closed') default 'open'
├── resolution_notes        nullable text — filled by responder/operator on resolve
├── resolved_at             nullable timestamp
├── closed_at               nullable timestamp
├── closed_by               nullable FK → users.id
├── created_by              FK → users.id
├── created_at / updated_at
```

### departments table

```
departments
├── id
├── name                    string — e.g. "CTPMO", "CENRO", "City Engineering Office"
├── contact_number          nullable string — displayed on public tracking portal
├── is_active               boolean default true
├── created_at / updated_at
```

### ticket_status_history table

```
ticket_status_history
├── id
├── ticket_id               FK → tickets.id (cascade delete)
├── from_status             nullable ENUM — null on initial open creation
├── to_status               ENUM
├── changed_by              FK → users.id
├── notes                   nullable text — operator assignment note or resolution note
├── created_at              (no updated_at — append-only)
```

### sms_logs table

```
sms_logs
├── id
├── ticket_id               FK → tickets.id
├── recipient               string — phone number
├── message                 text — full SMS body
├── provider                string — driver name ('log', 'semaphore', 'twilio')
├── status                  ENUM('sent', 'failed')
├── provider_response       nullable JSON — raw provider API response
├── sent_at                 nullable timestamp
├── created_at
```

---

## Recommended Project Structure (v2.0 additions only)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   └── DepartmentController.php       NEW — admin CRUD, Admin\ namespace
│   │   ├── IncidentController.php             MODIFIED — pass departments to create()
│   │   ├── TicketController.php               NEW — index, assign, status, resolve, close
│   │   └── TrackingController.php             NEW — unauthenticated public lookup
│   ├── Requests/
│   │   ├── Incident/
│   │   │   └── StoreIncidentRequest.php       MODIFIED — add reporter fields (nullable)
│   │   ├── Admin/
│   │   │   ├── StoreDepartmentRequest.php     NEW
│   │   │   └── UpdateDepartmentRequest.php    NEW
│   │   └── Ticket/
│   │       ├── AssignTicketRequest.php        NEW
│   │       └── ResolveTicketRequest.php       NEW
├── Models/
│   ├── Ticket.php                             NEW — polymorphic, status enum cast
│   ├── Department.php                         NEW
│   ├── TicketStatusHistory.php                NEW — no UpdatedAt, append-only
│   └── SmsLog.php                             NEW
├── Policies/
│   └── TicketPolicy.php                       NEW — follows CctvRequestPolicy pattern
├── Services/
│   ├── IncidentService.php                    MODIFIED — conditionally calls TicketService
│   ├── TicketService.php                      NEW — creation, transitions, tracking number
│   └── SmsNotificationService.php             NEW — pluggable driver abstraction
├── Enums/
│   └── TicketStatus.php                       NEW — Open|Assigned|InProgress|Resolved|Closed
├── Drivers/
│   ├── Sms/
│   │   ├── SmsDriverInterface.php             NEW — send(string $to, string $message): bool
│   │   ├── LogSmsDriver.php                   NEW — writes to Laravel log (dev default)
│   │   └── SemaphoreSmsDriver.php             NEW (or TwilioSmsDriver) — real provider

resources/js/
├── pages/
│   ├── tickets/
│   │   └── Index.vue                          NEW — operator ticket queue with DataTable
│   ├── admin/
│   │   └── departments/
│   │       └── Index.vue                      NEW — admin department CRUD
│   └── tracking/
│       └── Show.vue                           NEW — public portal (no-auth layout)
├── components/
│   └── IncidentForm/
│       ├── IncidentForm.vue                   MODIFIED — add optional step 5
│       └── ReporterFields.vue                 NEW — step component for reporter info

database/
├── migrations/
│   ├── xxxx_create_departments_table.php
│   ├── xxxx_create_tickets_table.php
│   ├── xxxx_create_ticket_status_history_table.php
│   └── xxxx_create_sms_logs_table.php
├── factories/
│   ├── TicketFactory.php
│   └── DepartmentFactory.php
└── seeders/
    └── DepartmentSeeder.php                   seed standard city departments
```

---

## Data Flow

### Flow 1: Incident Creation with Ticket

```
Operator/Enforcer fills IncidentForm (Create.vue — 5 steps + optional step 6)
    │
    │  Step 1:  incident type (unchanged)
    │  Step 2:  shared fields — date, location, operator (unchanged)
    │  Step 3:  type-specific fields (unchanged)
    │  Step 4:  photos (unchanged)
    │  Step 5:  reporter info — name, contact, source_type (NEW, optional)
    │
    ▼
POST /incidents  →  StoreIncidentRequest::rules()
    │  sharedRules() now includes reporter fields (nullable)
    │  typeRules() unchanged
    ▼
IncidentController::store()  →  IncidentService::store()
    │
    ▼
DB::transaction (existing boundary extended, not replaced)
    ├── $record = $modelClass::create($payload)    (unchanged)
    ├── handlePhotos($record, $type, $data)         (unchanged)
    └── if reporter_name or reporter_contact present:
            TicketService::createFromIncident($record, $data, $user)
                ├── DocumentNumberService::generate('ticket', now(), '-T')
                ├── Ticket::create([ticketable = $record, tracking_number, ...])
                └── TicketStatusHistory::create([from: null, to: open])
    │
    ▼
Redirect to module index + flash "Ticket TKT-031626-0001-T created"
```

### Flow 2: Ticket Assignment

```
Operator views tickets/Index.vue (ticket queue)
    │
    ▼
GET /tickets  →  TicketController::index()
    │  Returns paginated tickets with:
    │  eager-loaded ticketable, department, assignedTo, statusHistory
    │
Operator opens AssignDialog on a ticket row
    │
    ▼
PATCH /tickets/{ticket}/assign  →  TicketController::assign()
    │
    ├── AssignTicketRequest: department_id required, assigned_to nullable, notes nullable
    ├── authorize via TicketPolicy::assign() — admin or operator only
    ├── TicketService::transition($ticket, TicketStatus::Assigned, $user, $data)
    │       ├── validate: current status must be 'open'
    │       ├── DB::transaction
    │       │   ├── Ticket::update(department_id, assigned_to, assigned_by, assigned_at, status)
    │       │   └── TicketStatusHistory::create(from: open, to: assigned, notes)
    │       └── SmsNotificationService::sendStatusChange($ticket, 'assigned')
    │               └── try: send SMS  →  SmsLog::create(status: sent|failed)
    │               └── catch: SmsLog::create(status: failed) — never throws
    │
    ▼
back()->with('success', 'Ticket assigned.')
```

### Flow 3: Status Progression and Resolution

```
Assigned user (or operator) updates status
    │
    ▼
PATCH /tickets/{ticket}/status  →  TicketController::updateStatus()
    │  Handles: open→assigned, assigned→in_progress transitions
    │
    or
    │
    ▼
PATCH /tickets/{ticket}/resolve  →  TicketController::resolve()
    │
    ├── ResolveTicketRequest: resolution_notes required
    ├── authorize via TicketPolicy::resolve()
    ├── TicketService::transition($ticket, TicketStatus::Resolved, $user, $notes)
    │       ├── validate: current status must be 'in_progress' or 'assigned'
    │       ├── DB::transaction
    │       │   ├── Ticket::update(status: resolved, resolution_notes, resolved_at)
    │       │   └── TicketStatusHistory::create(from: in_progress, to: resolved)
    │       └── SmsNotificationService::sendStatusChange($ticket, 'resolved')
    │
    ▼
Response with updated ticket
```

### Flow 4: Public Tracking Portal

```
Public user visits https://cctv.navotas.gov.ph/track
    │  No auth middleware — separate route, no sidebar layout
    │
    ▼
GET /track  →  TrackingController::index()  (form page)

User enters tracking number, submits

GET /track/{trackingNumber}  →  TrackingController::show()
    ├── Ticket::where('tracking_number', $trackingNumber)
    │       ->with(['statusHistory', 'department:id,name,contact_number'])
    │       ->firstOrFail()
    │
    └── Inertia::render('tracking/Show', [
            'ticket' => [
                'tracking_number', 'status', 'source_type', 'created_at',
                'resolved_at', 'department.name', 'department.contact_number',
                'statusHistory' => [['to_status', 'created_at']]
                // reporter_name, reporter_contact EXCLUDED for privacy
                // resolution_notes EXCLUDED for operational security
            ]
        ])
    │
    ▼
Read-only status timeline (no-auth layout component, no sidebar)
```

### Flow 5: SMS Notification

```
TicketService calls SmsNotificationService::sendStatusChange(Ticket $ticket, string $event)
    │
    ├── Guard: if $ticket->reporter_contact is null → return false (no-op)
    ├── Build message from $event:
    │       'assigned'  → "Your report [TRK] has been assigned to [Dept]. Track: /track/[TRK]"
    │       'resolved'  → "Your report [TRK] has been resolved. Track: /track/[TRK]"
    │       'closed'    → "Your report [TRK] has been closed."
    ├── Resolve $driver = app(SmsDriverInterface::class)
    │       config('sms.driver') → 'log' (dev) | 'semaphore' | 'twilio'
    ├── try:
    │       $result = $driver->send($ticket->reporter_contact, $message)
    │       SmsLog::create([..., status: 'sent', sent_at: now()])
    │       return true
    └── catch (Throwable):
            SmsLog::create([..., status: 'failed', provider_response: error])
            return false  // SMS failure NEVER propagates; ticket operation completes
```

---

## Architectural Patterns

### Pattern 1: Polymorphic Ticket (ticketable morph)

**What:** `Ticket` uses Eloquent polymorphic morph (`ticketable_type` / `ticketable_id`) to reference any of the 7 incident model types without 7 separate nullable foreign key columns.

**When to use:** Any time a concept (ticket) needs to attach to heterogeneous parent types. Spatie MediaLibrary already uses this same pattern in the existing app (`media` table with `model_type`/`model_id`), so there is existing precedent and team familiarity.

**Trade-offs:** No DB-level referential integrity on `ticketable_id`. Acceptable because ticket creation is always inside the same transaction as incident creation. Cross-ticket reporting queries on `ticketable_type` + `ticketable_id` require per-type eager loading or union queries.

```php
// Ticket model
public function ticketable(): MorphTo
{
    return $this->morphTo();
}

// On any incident model (e.g., Violation, Accident, ...)
public function ticket(): MorphOne
{
    return $this->morphOne(Ticket::class, 'ticketable');
}
```

### Pattern 2: Service-Orchestrated Ticket Creation (extending the existing transaction)

**What:** `IncidentService::store()` is extended to optionally call `TicketService::createFromIncident()` inside the existing `DB::transaction`. The existing code path (incident creation without reporter info) is entirely unchanged.

**When to use:** When adding a new cross-cutting side-effect to an existing operation without restructuring the controller or forking the transaction.

**Trade-offs:** `IncidentService` gains a dependency on `TicketService`. This is preferable to placing ticket creation in the controller, which would split the transaction boundary and risk partial writes. The service-to-service dependency is straightforward and matches the existing pattern (`IncidentService` already depends on `DocumentNumberService`).

```php
// IncidentService::store() — modified section only
return DB::transaction(function () use ($modelClass, $payload, $type, $data, $user) {
    $record = $modelClass::create($payload);       // unchanged
    $this->handlePhotos($record, $type, $data);    // unchanged

    // new: conditional ticket creation
    if (! empty($data['reporter_contact']) || ! empty($data['reporter_name'])) {
        $this->ticketService->createFromIncident($record, $data, $user);
    }

    return $record;
});
```

### Pattern 3: Pluggable SMS Driver (config-driven interface binding)

**What:** `SmsNotificationService` resolves a driver implementing `SmsDriverInterface` from the container. `config('sms.driver')` selects the driver. `LogSmsDriver` is the default (writes to Laravel log). A real provider driver is bound in production config.

**When to use:** When the external provider is not yet decided, or when the provider must be swappable without touching business logic. Also makes testing straightforward — swap in a `FakeSmsDriver` for test assertions.

**Trade-offs:** One abstraction layer over a simple API call. Worth it because the provider is explicitly TBD in the project spec and SMS testing requires a fake driver anyway.

```php
// app/Providers/AppServiceProvider.php
$this->app->bind(SmsDriverInterface::class, function () {
    return match (config('sms.driver')) {
        'semaphore' => new SemaphoreSmsDriver(config('sms.semaphore_key')),
        'twilio'    => new TwilioSmsDriver(...config('sms.twilio')),
        default     => new LogSmsDriver(),
    };
});
```

### Pattern 4: Append-Only Status History

**What:** Every status change writes an immutable `TicketStatusHistory` row. Status transitions are centralized in `TicketService::transition()`, which validates the allowed transition graph and writes the history. No status mutation happens directly on the `Ticket` model outside this service method.

**When to use:** Any workflow with auditable state changes. The existing app uses `spatie/laravel-activitylog` for general audit, but ticket status changes need structured, queryable history (for the public portal timeline and future reporting).

**Trade-offs:** History table grows with every transition. At Navotas scale (tens to hundreds of tickets per month) this is negligible. The audit discipline is worth the row count.

**Allowed transition graph:**
```
open → assigned
assigned → in_progress
assigned → resolved   (skip in_progress if resolved immediately)
in_progress → resolved
resolved → closed
```

---

## Integration Points with Existing Code

### IncidentController::create()

**Change required:** Pass departments list as a new Inertia prop so the form can populate the source_type field (and optionally show department context). The reporter fields themselves need no department FK — departments are only selected at the assignment stage.

Actually: no prop change needed. `source_type` is a static enum, not a department lookup. The reporter step only needs the `source_type` options. No controller change for `create()`.

**IncidentController::store():** No change — calls `IncidentService::store()` as before; the service handles the new ticket creation logic.

### StoreIncidentRequest

**Add to `sharedRules()`:**
```php
'source_type'      => ['nullable', 'in:cctv,public,responder,barangay'],
'reporter_name'    => ['nullable', 'string', 'max:100'],
'reporter_contact' => ['nullable', 'string', 'max:20'],
'reporter_address' => ['nullable', 'string', 'max:255'],
```

All nullable — creating an incident without reporter info continues to work. No `typeRules()` changes needed.

### IncidentService

**Add constructor injection of `TicketService`** — the existing `DocumentNumberService` is already injected, so the pattern is established.

**Extend `store()` with conditional call** — the only change is the `if` block shown in Pattern 2 above.

### DocumentNumberService

**No change required.** `TicketService::createFromIncident()` calls it with `module: 'ticket'`, `suffix: '-T'`. The service is stateless and generic.

### DashboardService / ReportService

**No change in v2.0 foundations.** Ticket counts and resolution metrics can be added to the dashboard in a later phase without changing the ticket data model.

### Policies

**New `TicketPolicy`** follows the exact pattern of `CctvRequestPolicy`:

| Action | Admin | Operator | Enforcer | Viewer |
|--------|-------|----------|----------|--------|
| `viewAny` | yes | yes | yes | yes |
| `view` | yes | yes | yes | yes |
| `assign` | yes | yes | no | no |
| `updateStatus` | yes | yes | no | no |
| `resolve` | yes | yes | if assigned_to === user | no |
| `close` | yes | no | no | no |

### Routes (web.php additions)

```php
// Authenticated routes — operator/admin can manage tickets
Route::middleware(['auth', 'verified'])->group(function () {

    // Ticket management (operator + admin)
    Route::middleware(['role:admin|operator'])->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::patch('tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
        Route::patch('tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::patch('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->name('tickets.resolve');
        Route::patch('tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    });

    // Department admin CRUD (admin only — inside existing admin group)
    Route::middleware(['role:admin'])->group(function () {
        // ... existing admin routes ...
        Route::get('admin/departments', [Admin\DepartmentController::class, 'index'])->name('admin.departments.index');
        Route::post('admin/departments', [Admin\DepartmentController::class, 'store'])->name('admin.departments.store');
        Route::put('admin/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('admin.departments.update');
        Route::delete('admin/departments/{department}', [Admin\DepartmentController::class, 'destroy'])->name('admin.departments.destroy');
    });
});

// Public tracking portal — NO auth middleware, separate group
Route::get('track', [TrackingController::class, 'index'])->name('tracking.index');
Route::get('track/{trackingNumber}', [TrackingController::class, 'show'])->name('tracking.show');
```

---

## Build Order (Phase Dependencies)

The components have explicit dependencies. Build in this order:

```
Step 1: Department model + migration + admin CRUD
        (tickets FK depends on departments; build first)
        │
        ▼
Step 2: tickets, ticket_status_history, sms_logs migrations
        Ticket model (polymorphic, TicketStatus cast)
        TicketStatusHistory model (no timestamps->updated_at)
        SmsLog model
        TicketStatus enum
        (data layer complete before service layer)
        │
        ▼
Step 3: SmsDriverInterface + LogSmsDriver (dev driver)
        SmsNotificationService (calls driver, writes SmsLog)
        TicketService (createFromIncident, transition, tracking number)
        (service layer before form extension — avoid orphan UI changes)
        │
        ▼
Step 4: StoreIncidentRequest — add nullable reporter field rules
        IncidentService — add TicketService injection + conditional call
        IncidentForm.vue — add optional ReporterFields step
        (reporter step tested end-to-end: incident + ticket both created)
        │
        ▼
Step 5: TicketPolicy
        TicketController (index, assign, status, resolve, close)
        tickets/Index.vue (operator ticket queue)
        (authenticated ticket management UI)
        │
        ▼
Step 6: TrackingController (no-auth lookup)
        tracking/Show.vue (public portal, no-auth layout)
        (public portal after authenticated flow is verified)
        │
        ▼
Step 7: Real SMS provider driver (SemaphoreSmsDriver or TwilioSmsDriver)
        SmsLog admin view (read-only audit table in admin panel)
        (SMS wiring is isolated — swap LogSmsDriver → real driver)
```

**Why this order:**
- Departments before tickets: hard FK constraint in the tickets table.
- Data layer before services: services depend on models existing.
- Services before form changes: the reporter step has no value without the backend able to create tickets.
- Authenticated ticket UI before public portal: easier to verify the data model works with full control before exposing read-only public access.
- Real SMS provider last: `LogSmsDriver` unblocks all prior phases; the real provider swap is a single binding change in `AppServiceProvider`.

---

## Anti-Patterns

### Anti-Pattern 1: Duplicating Incident Data into the Ticket

**What people do:** Copy location, date, incident type into the `tickets` table so the ticket is self-contained for display.

**Why it's wrong:** The 7 incident models are the authoritative source of truth. Duplication creates drift. If an incident is updated (e.g., location corrected by admin), the ticket shows stale data.

**Do this instead:** Store only the polymorphic reference in `tickets`. Eager-load `ticket->ticketable` for display. Accept that ticket list queries require a join or per-type eager loading — this is the correct trade-off.

### Anti-Pattern 2: Auth Middleware on the Public Tracking Route

**What people do:** Accidentally place `Route::get('track', ...)` inside the existing `auth` middleware group because it is near other routes.

**Why it's wrong:** Reporters checking ticket status do not have system accounts. The auth middleware redirects unauthenticated users to the login page, making the portal inaccessible to its intended users.

**Do this instead:** Define tracking routes outside all auth middleware groups. Use a minimal layout for the tracking pages (no sidebar, no authenticated navigation).

### Anti-Pattern 3: Blocking Ticket Operations on SMS Failure

**What people do:** `SmsNotificationService::send()` throws on provider error, rolling back the DB transaction or returning a 500 to the operator.

**Why it's wrong:** SMS delivery is best-effort. A provider outage, quota limit, or bad phone number must not prevent ticket assignment or status transitions.

**Do this instead:** `SmsNotificationService` catches all `Throwable`, writes a `failed` `SmsLog` record, and returns `false`. It never re-throws. The caller (`TicketService`) treats the bool return as informational only.

### Anti-Pattern 4: Status Transition Logic in the Controller

**What people do:** Inline `if ($ticket->status === 'open') { $ticket->update(['status' => 'assigned']); }` in `TicketController::assign()`, `resolve()`, and `close()` separately.

**Why it's wrong:** The allowed transition graph (open→assigned, assigned→in_progress, in_progress→resolved, etc.) is duplicated across multiple controller methods with no single enforcement point. Bypassing transitions becomes easy.

**Do this instead:** Centralize all transitions in `TicketService::transition(Ticket $ticket, TicketStatus $to, User $actor, ?string $note)`. The method validates the current→target transition is allowed, writes history, and updates the ticket. Controllers call the service; they do not touch `$ticket->status` directly.

### Anti-Pattern 5: Skipping the TicketStatus Enum for Status Strings

**What people do:** Store and compare status as raw strings: `$ticket->status === 'in_progress'`.

**Why it's wrong:** Typos in status strings are not caught at compile time. The transition graph has no central definition. Adding a new status requires grep-and-replace across the codebase.

**Do this instead:** Use a PHP 8.1 backed enum `TicketStatus`. Cast the `status` column on the `Ticket` model. All comparisons, transitions, and history writes use enum values, not strings.

---

## Scaling Considerations

| Scale | Architecture Notes |
|-------|--------------------|
| Current (14 operators, est. 50-200 tickets/month) | Synchronous SMS (no queue needed). Single process. No indexing concerns. |
| ~1K tickets/month | Dispatch SMS in a queued job (`jobs` table already in migration baseline). Failures become retryable without operator action. Add index on `tickets.status`, `tickets.department_id`. |
| 10K+ tickets/month | Inertia polling on `tickets/Index.vue` for live queue updates. Consider Redis for session storage if MySQL session lock contention appears. |

---

## Sources

- Direct inspection: `app/Http/Controllers/IncidentController.php`
- Direct inspection: `app/Services/IncidentService.php`, `DocumentNumberService.php`, `DashboardService.php`
- Direct inspection: `app/Http/Requests/Incident/StoreIncidentRequest.php`
- Direct inspection: `app/Policies/CctvRequestPolicy.php` (Policy pattern reference)
- Direct inspection: `routes/web.php` (existing route structure and middleware groups)
- Direct inspection: `resources/js/components/IncidentForm/IncidentForm.vue` (form step pattern)
- Direct inspection: `database/migrations/` (schema baseline, existing table structure)
- `.planning/PROJECT.md` — v2.0 feature requirements and constraints

---

*Architecture research for: CCTV-MES v2.0 Incident Ticketing & Processing integration*
*Researched: 2026-03-16*
