# Phase 16: Ticket Data Model & Service Layer - Research

**Researched:** 2026-03-16
**Domain:** Laravel Eloquent models, services, PHP enums, polymorphic relationships, pluggable SMS abstraction
**Confidence:** HIGH

## Summary

This phase builds the complete backend data layer for ticketing: database schema (3 migrations for `tickets`, `ticket_status_history`, and `sms_logs`), Eloquent models (`Ticket`, `TicketStatusHistory`, `SmsLog`), PHP backed enums (`TicketStatus`, `TicketSourceType`), services (`TicketService`, `TrackingNumberService`, `SmsService`), a driver interface (`SmsDriverInterface`) with `LogSmsDriver`, and comprehensive Pest feature tests. No controllers or UI work.

The codebase has well-established patterns for every concern in this phase: service classes with constructor injection (`IncidentService`, `DocumentNumberService`), PHP backed string enums (`CctvRequestStatus`, `ViolationOutcome`), activity logging via `spatie/laravel-activitylog` (`LogsActivity` trait on all models), `DB::transaction` for multi-model writes, factories with meaningful states, and Pest feature tests using `RefreshDatabase`. The Ticket model introduces the project's first polymorphic `morphTo` relationship and its first custom driver interface pattern, but both are standard Laravel features well-documented in official docs.

**Primary recommendation:** Follow existing codebase patterns exactly. Use PHP 8.1+ backed string enums for status and source type (matching `CctvRequestStatus` pattern), `string` columns in migrations (not MySQL `ENUM`), polymorphic `morphTo` with a morph map registered in `AppServiceProvider`, and bind `SmsDriverInterface` to `LogSmsDriver` via config-driven resolution in `AppServiceProvider::register()`.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- **Tracking Number Format**: `NVT-XXXXXX` -- hardcoded "NVT" prefix + hyphen + 6 alphanumeric characters (A-Z 0-9 excluding I, O, 0, 1). Retry loop (up to 5 attempts) with DB unique constraint fallback. ~2 billion combinations.
- **Status Transitions**: Strict state machine, forward-only: Open -> Assigned -> In Progress -> Resolved -> Closed. No backward transitions, no admin override. Assigning department auto-transitions Open -> Assigned. Resolving requires mandatory resolution notes.
- **Ticket Model Fields**: Polymorphic morph (`ticketable_type` + `ticketable_id`), reporter info (`reporter_name` nullable, `reporter_phone` varchar(20) nullable, `source_type` enum required), no priority field, denormalized timestamps (`assigned_at`, `resolved_at`, `closed_at`), `resolution_notes` text nullable, `department_id` FK nullable, `tracking_number` unique indexed, `status` enum column.
- **Status History**: Separate `ticket_status_history` table with ticket_id FK, from_status, to_status, note text nullable, changed_by user_id FK, created_at. Also logged via spatie/laravel-activitylog.
- **SMS Driver Interface**: Custom `SmsService` with `SmsDriverInterface` -- not Laravel Notifications. `LogSmsDriver` logs via Log facade. Bound in `AppServiceProvider`, driver selected via `config/sms.php` + `SMS_DRIVER` env var. Database `sms_logs` table for send history. Synchronous sends for now.

### Claude's Discretion
- Exact SmsResult value object design
- TicketService method signatures and internal organization
- Migration column ordering and index strategy
- Factory state definitions for testing scenarios
- Enum implementation (PHP 8.1 backed enum vs string constants)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| TKTC-02 | System generates a unique tracking number when an incident becomes a ticket | TrackingNumberService with NVT-XXXXXX format, retry loop, DB unique constraint. Patterns from DocumentNumberService for service registration; different generation approach (random token vs sequential). |
| TKTC-03 | Ticket progresses through lifecycle: Open -> Assigned -> In Progress -> Resolved -> Closed | TicketStatus backed enum with `transitionsTo()` method defining allowed transitions. TicketService enforces via state machine check, returns 422 on invalid. Existing enum pattern from CctvRequestStatus. |
| TKTC-04 | All ticket status changes are logged in the audit trail with user, timestamp, and notes | TicketStatusHistory model + LogsActivity trait on Ticket model provides dual logging. Existing activity log patterns from AuditLogTest.php and all models. |
| NOTF-02 | SMS system uses pluggable driver interface (NullDriver for dev, real provider swapped at deploy) | SmsDriverInterface + LogSmsDriver bound in AppServiceProvider via config. SmsService creates SmsLog record + delegates to driver. First interface pattern in codebase but follows standard Laravel service container binding. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| laravel/framework | v12 | Eloquent ORM, migrations, service container, Log facade | Application framework -- all models, services, config follow Laravel conventions |
| spatie/laravel-activitylog | (installed) | Audit trail logging for ticket and status history models | Already used on every model in the codebase via LogsActivity trait |
| pestphp/pest | v4 | Feature tests for TicketService, TrackingNumberService, SmsService | Project test framework -- all tests use Pest syntax |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| PHP native enums | 8.4 | TicketStatus, TicketSourceType backed string enums | For all status/type columns -- matches existing CctvRequestStatus, ViolationOutcome pattern |
| Illuminate\Support\Str | (built-in) | Random string generation for tracking numbers | `Str::upper(Str::random())` as base, filtered for ambiguous chars |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Custom SmsDriverInterface | Laravel Notifications | LOCKED DECISION: Custom interface chosen for simplicity; Notifications adds channel abstraction overhead unnecessary for single-channel SMS |
| PHP backed enum | String constants array | Enum provides type safety, IDE support, exhaustive match -- CLAUDE DISCRETION decided enum |
| Morph map aliases | Full class names in DB | Morph map preferred -- decouples DB values from class names, easier refactoring |

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Contracts/
│   └── SmsDriverInterface.php       # NEW directory -- first interface in codebase
├── Enums/
│   ├── TicketStatus.php             # Open, Assigned, InProgress, Resolved, Closed
│   └── TicketSourceType.php         # Cctv, Public, Responder, Barangay
├── Models/
│   ├── Ticket.php                   # Polymorphic ticketable, belongs to department
│   ├── TicketStatusHistory.php      # Belongs to ticket, tracks transitions
│   └── SmsLog.php                   # Belongs to ticket, tracks SMS sends
├── Services/
│   ├── TicketService.php            # Core business logic: create, transition, assign
│   ├── TrackingNumberService.php    # NVT-XXXXXX generation with retry
│   └── SmsService.php              # Delegates to driver, creates SmsLog
└── Sms/
    └── LogSmsDriver.php             # Logs messages via Log facade
config/
└── sms.php                          # SMS_DRIVER env config
database/
├── migrations/
│   ├── xxxx_create_tickets_table.php
│   ├── xxxx_create_ticket_status_history_table.php
│   └── xxxx_create_sms_logs_table.php
└── factories/
    ├── TicketFactory.php
    ├── TicketStatusHistoryFactory.php
    └── SmsLogFactory.php
tests/Feature/
├── TicketServiceTest.php
├── TrackingNumberServiceTest.php
└── SmsServiceTest.php
```

### Pattern 1: PHP Backed String Enum with Transition Logic
**What:** Define status values as a backed enum with a method that returns allowed next statuses.
**When to use:** For the TicketStatus enum where valid transitions must be enforced.
**Example:**
```php
// Follows existing pattern from app/Enums/CctvRequestStatus.php
enum TicketStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /**
     * Get the statuses this status can transition to.
     *
     * @return list<self>
     */
    public function transitionsTo(): array
    {
        return match ($this) {
            self::Open => [self::Assigned],
            self::Assigned => [self::InProgress],
            self::InProgress => [self::Resolved],
            self::Resolved => [self::Closed],
            self::Closed => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->transitionsTo());
    }
}
```

### Pattern 2: Polymorphic MorphTo with Morph Map
**What:** Register short aliases for morph types instead of storing full class names in DB.
**When to use:** For the ticketable relationship. The project currently has NO morph map -- this phase introduces it.
**Example:**
```php
// In AppServiceProvider::boot()
use Illuminate\Database\Eloquent\Relations\Relation;

Relation::enforceMorphMap([
    'cctv_request' => \App\Models\CctvRequest::class,
    'violation' => \App\Models\Violation::class,
    'accident' => \App\Models\Accident::class,
    'apprehension' => \App\Models\Apprehension::class,
    'waste_disposal' => \App\Models\WasteDisposal::class,
    'electrical_incident' => \App\Models\ElectricalIncident::class,
]);
```

### Pattern 3: Service with Constructor Injection
**What:** Services are plain PHP classes injected via the service container.
**When to use:** All services follow this pattern. TicketService depends on TrackingNumberService.
**Example:**
```php
// Follows existing pattern from app/Services/IncidentService.php
class TicketService
{
    public function __construct(
        protected TrackingNumberService $trackingNumberService,
        protected SmsService $smsService,
    ) {}
}
```

### Pattern 4: Interface Binding via Config
**What:** Bind an interface to a concrete driver based on config value.
**When to use:** For SmsDriverInterface -- first interface in the codebase.
**Example:**
```php
// In AppServiceProvider::register()
$this->app->bind(SmsDriverInterface::class, function ($app) {
    $driver = config('sms.driver', 'log');

    return match ($driver) {
        'log' => new \App\Sms\LogSmsDriver(),
        default => throw new \InvalidArgumentException("Unsupported SMS driver: {$driver}"),
    };
});
```

### Pattern 5: Activity Logging on Models
**What:** All models use LogsActivity trait with consistent configuration.
**When to use:** Ticket, TicketStatusHistory, SmsLog models.
**Example:**
```php
// Follows existing pattern from app/Models/Department.php
public function getActivitylogOptions(): LogOptions
{
    return LogOptions::defaults()
        ->logFillable()
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs()
        ->useLogName('ticket');
}

public function tapActivity(Activity $activity, string $eventName): void
{
    $activity->properties = $activity->properties->put('ip', request()?->ip());
}
```

### Anti-Patterns to Avoid
- **Storing full class names in ticketable_type:** Use `Relation::enforceMorphMap()` to decouple DB values from class names. Full class names are brittle and break on refactoring.
- **Using MySQL ENUM column type:** Use `string` column with PHP enum casting -- the existing project convention. MySQL ENUM columns cannot be easily modified.
- **Putting transition logic in the controller:** Keep state machine in TicketService. Controllers should call service methods, not implement business logic.
- **Using DB::raw or raw queries:** Project convention is Eloquent-first. Use `Model::query()`, never `DB::`.
- **Skipping the DB unique constraint on tracking_number:** The retry loop is the primary uniqueness mechanism, but the DB constraint is the safety net for race conditions.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Activity/audit logging | Custom audit trail table | spatie/laravel-activitylog `LogsActivity` trait | Already installed, used on all models, handles old/new values, causer tracking, IP logging |
| Random string generation | Custom random char function | `Str::random()` filtered for ambiguous chars | Framework utility, cryptographically secure, well-tested |
| Service container binding | Static factory or singleton pattern | Laravel service container `$this->app->bind()` | Framework convention, testable, configurable |
| Database transactions | Manual try/catch/rollback | `DB::transaction()` closure | Framework convention, automatic rollback on exception |

**Key insight:** The project already has established patterns for every infrastructure concern. The only genuinely new patterns are the `SmsDriverInterface` (first interface/contract) and `Relation::enforceMorphMap()` (first polymorphic relationship).

## Common Pitfalls

### Pitfall 1: Forgetting to Register Morph Map
**What goes wrong:** Without `Relation::enforceMorphMap()`, Laravel stores `App\Models\Violation` in `ticketable_type`. If classes are renamed/moved, all morph relationships break.
**Why it happens:** Developers add the morphTo relationship but forget the morph map in the service provider.
**How to avoid:** Register the morph map in `AppServiceProvider::boot()` before creating any tickets. Use `enforceMorphMap()` (not just `morphMap()`) so Laravel throws an exception if an unmapped class is used.
**Warning signs:** Full class names appearing in the `ticketable_type` column during testing.

### Pitfall 2: Tracking Number Collision Without Retry
**What goes wrong:** With 6 characters from a 32-char alphabet, birthday paradox means collisions appear earlier than intuition suggests. Without retry logic, ticket creation fails.
**Why it happens:** Developers assume random generation is unique enough and skip the retry loop.
**How to avoid:** Implement retry loop (up to 5 attempts) with DB unique constraint as the ultimate safety net. The retry catches application-level duplicates; the unique index catches race conditions.
**Warning signs:** `QueryException` with unique constraint violation in logs.

### Pitfall 3: Status Transition Without History Record
**What goes wrong:** Status changes occur but no history entry is created, violating TKTC-04 audit trail requirement.
**Why it happens:** Developers update the ticket status directly (`$ticket->update(['status' => 'assigned'])`) instead of going through TicketService.
**How to avoid:** All status transitions MUST go through `TicketService::transition()`. Never update the status column directly. The service method atomically updates status AND creates history in a `DB::transaction`.
**Warning signs:** Tickets with status changes but no corresponding `ticket_status_history` records.

### Pitfall 4: SmsLog Created but Driver Not Called (or Vice Versa)
**What goes wrong:** SmsLog record and actual driver send get out of sync -- log says "sent" but driver failed, or driver succeeded but no log.
**Why it happens:** Not wrapping both operations in a transaction, or not handling driver exceptions.
**How to avoid:** SmsService should: (1) create SmsLog with status "queued", (2) call driver, (3) update SmsLog to "sent" or "failed" based on result. Use try/catch, not transaction, since the external driver call is not transactional.
**Warning signs:** SmsLog records stuck in "queued" status, or missing entirely after sends.

### Pitfall 5: Missing Factory States for Testing Scenarios
**What goes wrong:** Tests become verbose and fragile, creating tickets with long setup code.
**Why it happens:** Factory created with only default state, no states for "assigned", "resolved", etc.
**How to avoid:** Create factory states: `assigned()`, `inProgress()`, `resolved()`, `closed()` -- each setting the status AND the corresponding denormalized timestamp. Also create `withDepartment()` and `withReporter()` states.
**Warning signs:** Tests with 10+ lines of setup before the actual assertion.

### Pitfall 6: Enum Casts Not Matching Migration Column Type
**What goes wrong:** Enum cast on model expects string values that don't match what's stored in DB.
**Why it happens:** Using `$table->enum()` in migration but PHP backed enum with different case values.
**How to avoid:** Use `$table->string('status')` in migration (not `$table->enum()`). Cast with PHP backed enum in the model's `casts()` method. This is the existing project convention (see `CctvRequestStatus`).
**Warning signs:** `ValueError` when Eloquent tries to cast a DB value to the enum.

## Code Examples

### Tracking Number Generation
```php
// TrackingNumberService -- intentionally different from DocumentNumberService
// DocumentNumberService uses sequential DB counters; this uses random tokens
class TrackingNumberService
{
    /**
     * Character set excluding ambiguous characters (I, O, 0, 1).
     */
    protected const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected const LENGTH = 6;

    protected const PREFIX = 'NVT';

    protected const MAX_ATTEMPTS = 5;

    public function generate(): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::CHARSET[random_int(0, strlen(self::CHARSET) - 1)];
            }

            $trackingNumber = self::PREFIX . '-' . $code;

            if (! Ticket::where('tracking_number', $trackingNumber)->exists()) {
                return $trackingNumber;
            }
        }

        throw new \RuntimeException('Unable to generate unique tracking number after ' . self::MAX_ATTEMPTS . ' attempts');
    }
}
```

### TicketService Core Methods
```php
// Follows IncidentService pattern for constructor injection and DB::transaction
class TicketService
{
    public function __construct(
        protected TrackingNumberService $trackingNumberService,
    ) {}

    /**
     * Create a ticket linked to an incident model.
     */
    public function create(Model $incident, array $data, User $actor): Ticket
    {
        return DB::transaction(function () use ($incident, $data, $actor) {
            $ticket = Ticket::create([
                'tracking_number' => $this->trackingNumberService->generate(),
                'ticketable_type' => $incident->getMorphClass(),
                'ticketable_id' => $incident->getKey(),
                'reporter_name' => $data['reporter_name'] ?? null,
                'reporter_phone' => $data['reporter_phone'] ?? null,
                'source_type' => $data['source_type'],
                'status' => TicketStatus::Open,
                'created_by' => $actor->id,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => TicketStatus::Open->value,
                'note' => 'Ticket created',
                'changed_by' => $actor->id,
            ]);

            return $ticket;
        });
    }

    /**
     * Transition a ticket to a new status with validation.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function transition(Ticket $ticket, TicketStatus $newStatus, User $actor, ?string $note = null): Ticket
    {
        if (! $ticket->status->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition from {$ticket->status->value} to {$newStatus->value}.",
            ]);
        }

        if ($newStatus === TicketStatus::Resolved && empty($note)) {
            throw ValidationException::withMessages([
                'note' => 'Resolution notes are required when resolving a ticket.',
            ]);
        }

        return DB::transaction(function () use ($ticket, $newStatus, $actor, $note) {
            $oldStatus = $ticket->status;

            $updateData = ['status' => $newStatus];

            // Set denormalized timestamps
            match ($newStatus) {
                TicketStatus::Assigned => $updateData['assigned_at'] = now(),
                TicketStatus::Resolved => $updateData += ['resolved_at' => now(), 'resolution_notes' => $note],
                TicketStatus::Closed => $updateData['closed_at'] = now(),
                default => null,
            };

            $ticket->update($updateData);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => $oldStatus->value,
                'to_status' => $newStatus->value,
                'note' => $note,
                'changed_by' => $actor->id,
            ]);

            return $ticket->fresh();
        });
    }

    /**
     * Assign a ticket to a department (auto-transitions Open -> Assigned).
     */
    public function assignDepartment(Ticket $ticket, Department $department, User $actor): Ticket
    {
        $ticket->update(['department_id' => $department->id]);

        if ($ticket->status === TicketStatus::Open) {
            return $this->transition($ticket, TicketStatus::Assigned, $actor, 'Assigned to ' . $department->name);
        }

        return $ticket->fresh();
    }
}
```

### SMS Driver Interface and LogSmsDriver
```php
// app/Contracts/SmsDriverInterface.php
interface SmsDriverInterface
{
    public function send(string $phone, string $message): SmsResult;
}

// app/Sms/LogSmsDriver.php -- development driver
class LogSmsDriver implements SmsDriverInterface
{
    public function send(string $phone, string $message): SmsResult
    {
        Log::info('SMS sent', ['phone' => $phone, 'message' => $message]);

        return new SmsResult(success: true);
    }
}

// SmsResult value object
class SmsResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $errorMessage = null,
    ) {}
}
```

### Config File
```php
// config/sms.php
return [
    'driver' => env('SMS_DRIVER', 'log'),
];
```

### Migration: tickets table
```php
Schema::create('tickets', function (Blueprint $table) {
    $table->id();
    $table->string('tracking_number', 10)->unique();
    $table->morphs('ticketable');
    $table->string('status', 20)->default('open');
    $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
    $table->string('reporter_name')->nullable();
    $table->string('reporter_phone', 20)->nullable();
    $table->string('source_type', 20);
    $table->text('resolution_notes')->nullable();
    $table->timestamp('assigned_at')->nullable();
    $table->timestamp('resolved_at')->nullable();
    $table->timestamp('closed_at')->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
    $table->softDeletes();

    $table->index('status');
    $table->index('source_type');
    $table->index('created_at');
});
```

### Pest Test Pattern
```php
// Follows existing tests/Feature/IncidentTest.php and tests/Unit/DocumentNumberServiceTest.php patterns
test('TicketService creates ticket with tracking number and initial history', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user);

    $violation = Violation::factory()->create();

    $service = app(TicketService::class);
    $ticket = $service->create($violation, [
        'source_type' => 'cctv',
    ], $user);

    expect($ticket->tracking_number)->toMatch('/^NVT-[A-HJ-NP-Z2-9]{6}$/')
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->ticketable_id)->toBe($violation->id)
        ->and($ticket->ticketable_type)->toBe('violation');

    expect(TicketStatusHistory::where('ticket_id', $ticket->id)->count())->toBe(1);
});

test('TicketService rejects invalid status transition with 422', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $service = app(TicketService::class);

    expect(fn () => $service->transition($ticket, TicketStatus::Resolved, $user))
        ->toThrow(ValidationException::class);
});
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| `$casts` property | `casts()` method | Laravel 11 | All models in this project use `casts()` method -- follow this |
| `$table->enum()` in migration | `$table->string()` + PHP enum cast | Laravel community convention | Avoids MySQL ENUM column issues; project already uses this |
| No morph map | `Relation::enforceMorphMap()` | Laravel recommended practice | This phase introduces the first morph map to the project |
| Interface in app/Contracts/ | Interface in app/Contracts/ | Standard | This is the first interface in the codebase -- `app/Contracts/` directory must be created |

**Deprecated/outdated:**
- `$casts` property: Use `casts()` method (project convention)
- `$table->enum()`: Use `$table->string()` with PHP enum casting
- Full class names in morph columns: Use morph map aliases

## Open Questions

1. **SmsLog status tracking granularity**
   - What we know: SmsLog should track queued/sent/failed status
   - What's unclear: Whether SmsService should update the SmsLog in-place or create a new record on retry
   - Recommendation: Update in-place (simpler, matches single synchronous send). Add `attempts` column if retry support is needed later.

2. **Morph map scope: enforce globally or just register?**
   - What we know: `enforceMorphMap()` throws exceptions for unmapped models; `morphMap()` is permissive
   - What's unclear: Whether existing models (that don't yet use morph relationships) would be affected by enforcement
   - Recommendation: Use `enforceMorphMap()`. If it causes issues with spatie/laravel-activitylog's `subject_type` column, fall back to `morphMap()`. The activity log stores full class names by default and has its own morph handling -- test this carefully.

3. **Should TicketStatusHistory also log via spatie/laravel-activitylog?**
   - What we know: CONTEXT.md says "Also logged via spatie/laravel-activitylog for consistency." The TicketStatusHistory model itself has `LogsActivity` trait.
   - What's unclear: Whether the Ticket model's status changes (which are logged by LogsActivity via `logOnlyDirty`) plus the dedicated `ticket_status_history` table is redundant
   - Recommendation: Both. The `ticket_status_history` table is the queryable, structured history for the ticket timeline UI (Phase 18). The activity log provides the general audit trail consistent with every other model. Different consumers, different purposes.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 with PHPUnit v12 |
| Config file | `tests/Pest.php` (exists -- `RefreshDatabase` applied to Feature tests) |
| Quick run command | `php artisan test --compact --filter=TicketService` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| TKTC-02 | Tracking number generated on ticket creation | feature | `php artisan test --compact tests/Feature/TrackingNumberServiceTest.php -x` | Wave 0 |
| TKTC-02 | Tracking number format NVT-XXXXXX | feature | `php artisan test --compact tests/Feature/TrackingNumberServiceTest.php -x` | Wave 0 |
| TKTC-02 | Tracking number uniqueness with retry | feature | `php artisan test --compact tests/Feature/TrackingNumberServiceTest.php -x` | Wave 0 |
| TKTC-03 | Valid forward transitions succeed | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| TKTC-03 | Invalid transitions return 422 | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| TKTC-03 | Department assignment auto-transitions Open->Assigned | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| TKTC-03 | Resolving requires resolution notes | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| TKTC-04 | Status change creates history record | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| TKTC-04 | Status change logged in activity log | feature | `php artisan test --compact tests/Feature/TicketServiceTest.php -x` | Wave 0 |
| NOTF-02 | LogSmsDriver logs to Log facade | feature | `php artisan test --compact tests/Feature/SmsServiceTest.php -x` | Wave 0 |
| NOTF-02 | SmsService creates SmsLog record | feature | `php artisan test --compact tests/Feature/SmsServiceTest.php -x` | Wave 0 |
| NOTF-02 | SMS driver resolved from config | feature | `php artisan test --compact tests/Feature/SmsServiceTest.php -x` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/TicketServiceTest.php tests/Feature/TrackingNumberServiceTest.php tests/Feature/SmsServiceTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/TicketServiceTest.php` -- covers TKTC-03, TKTC-04
- [ ] `tests/Feature/TrackingNumberServiceTest.php` -- covers TKTC-02
- [ ] `tests/Feature/SmsServiceTest.php` -- covers NOTF-02
- [ ] `database/factories/TicketFactory.php` -- needed by all ticket tests
- [ ] `database/factories/TicketStatusHistoryFactory.php` -- needed by history tests
- [ ] `database/factories/SmsLogFactory.php` -- needed by SMS tests

## Sources

### Primary (HIGH confidence)
- **Existing codebase analysis** -- `app/Services/IncidentService.php`, `app/Services/DocumentNumberService.php`, `app/Models/Department.php`, `app/Models/Violation.php`, `app/Enums/CctvRequestStatus.php`, `app/Enums/ViolationOutcome.php` -- established patterns for services, models, enums, activity logging
- **Existing test patterns** -- `tests/Feature/IncidentTest.php`, `tests/Unit/DocumentNumberServiceTest.php`, `tests/Feature/AuditLogTest.php` -- Pest test conventions, factory usage, assertion style
- **Existing project conventions** -- `.planning/codebase/CONVENTIONS.md`, `.planning/codebase/ARCHITECTURE.md` -- naming, structure, import order, code style
- [Laravel 12.x Eloquent Relationships](https://laravel.com/docs/12.x/eloquent-relationships) -- morphTo, morphMap, enforceMorphMap documentation
- [Laravel 12.x Migrations](https://laravel.com/docs/12.x/migrations) -- migration column types, foreign keys, indexes

### Secondary (MEDIUM confidence)
- [Using PHP Enums in Laravel 12](https://medium.com/@zulfikarditya/using-php-enums-in-laravel-12-a-comprehensive-guide-af75689f88e8) -- PHP enum + Laravel string column pattern verification
- Phase 16 CONTEXT.md locked decisions -- all architectural decisions verified against codebase feasibility

### Tertiary (LOW confidence)
- None -- all findings verified against existing codebase patterns or official documentation

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all tools already installed and used in the codebase
- Architecture: HIGH -- follows established patterns exactly; new patterns (interface, morph map) are standard Laravel
- Pitfalls: HIGH -- derived from concrete codebase analysis and known Laravel gotchas
- Enums: HIGH -- existing enum pattern in codebase confirms approach
- SMS driver: MEDIUM -- first interface pattern in codebase, but standard Laravel service container binding

**Research date:** 2026-03-16
**Valid until:** 2026-04-16 (stable domain, no fast-moving dependencies)
