# Phase 20: SMS Notifications - Research

**Researched:** 2026-03-17
**Domain:** SMS integration (Semaphore API), Laravel queued jobs, Inertia Vue UI
**Confidence:** HIGH

## Summary

Phase 20 completes the final v2.0 requirement (NOTF-01) by enabling operators to send SMS notifications to reporters from the ticket detail page. The existing infrastructure from Phase 16 (SmsDriverInterface, SmsService, SmsLog model, config/sms.php) provides a solid foundation. The work involves: (1) creating a SemaphoreSmsDriver that calls the Semaphore Priority API, (2) refactoring SmsService from synchronous driver calls to dispatching a queued SendSmsJob, (3) adding a sendSms controller action with Form Request, (4) building the frontend Send SMS button + confirmation dialog + SMS History card on the ticket detail page.

The Semaphore API is straightforward (single POST endpoint, four parameters, JSON response) and the Laravel queue system provides built-in retry/backoff support. The main complexity is the SmsService refactor -- changing from synchronous to async while keeping existing tests green and maintaining the same SmsLog creation flow.

**Primary recommendation:** Implement in three waves: (1) backend infrastructure (SemaphoreSmsDriver + SendSmsJob + SmsService refactor), (2) controller endpoint + route + Form Request, (3) frontend UI (button, dialog, history card). All three are testable independently.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Provider: Semaphore (Philippine-focused SMS API, pay-per-message, no monthly fees)
- Message type: Priority (faster delivery, higher reliability -- government notifications should arrive promptly)
- HTTP client: Laravel Http facade (already available, testable with Http::fake())
- New driver class: `SemaphoreSmsDriver` implementing existing `SmsDriverInterface`
- Config: Add `SEMAPHORE_API_KEY` and `SEMAPHORE_SENDER_NAME` to config/sms.php
- Default: Keep SMS_DRIVER=log until deploy -- just swap to SMS_DRIVER=semaphore + provide API key in .env
- Pre-composed template message -- operator does NOT type custom text
- Template: "Your report {tracking_number} has been updated to: {status}. Track your report at: cctv.navotas.gov.ph/track -- Navotas CCTV Division"
- Message is shown in confirmation dialog before sending so operator can review
- "Send SMS" button on ticket detail page, visible to operators and admins only
- Button hidden when reporter_phone is null -- show muted hint: "No phone number available for SMS"
- Confirmation dialog showing: recipient phone number, pre-composed message text
- Confirm dispatches queued job, dialog closes, flash message: "SMS notification queued"
- Enforcers and viewers cannot see or use the send button
- Separate "SMS History" card section below TicketTimeline
- Visible to operators and admins only
- Each entry shows: status indicator (sent/failed), timestamp, truncated message preview (~50 chars)
- Failed entries show error message
- Newest first (reverse chronological)
- Optimistic UX: click Send -> immediate "SMS queued" flash -> dialog closes
- Use Laravel's default queue driver (QUEUE_CONNECTION from .env -- sync in dev, database/redis in prod)
- Job retries up to 3 times with backoff (10s, 30s, 60s) for transient failures
- After 3 failures: mark as failed in sms_logs with error message
- Failed sends appear in SMS History section only -- no push notification or separate alert system
- SmsService refactored from synchronous to dispatching a queued job (SendSmsJob)

### Claude's Discretion
- SendSmsJob class design and retry backoff implementation
- SemaphoreSmsDriver internal implementation (API endpoint, request format, response parsing)
- SMS History component styling and layout details
- Confirmation dialog exact layout and button placement
- How to handle the SmsService refactor (synchronous -> async dispatch) without breaking existing tests
- Config key naming for Semaphore credentials

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| NOTF-01 | Operator can send SMS to reporter from ticket detail page (manual trigger) | Full coverage: SemaphoreSmsDriver for real SMS delivery, SendSmsJob for async processing, TicketController::sendSms endpoint, Show.vue Send SMS button + confirmation dialog + SMS History card |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel Http facade | v12 | HTTP client for Semaphore API calls | Built-in, testable with Http::fake(), no external dependency |
| Laravel Queues | v12 | Async job processing for SMS sends | Built-in ShouldQueue + Queueable trait, backoff array support |
| Inertia.js + Vue 3 | v2 / v3 | Frontend UI for send button, dialog, history | Already used throughout project |
| Wayfinder | v0 | Type-safe route generation for sendSms endpoint | Already used for all ticket actions (assign, transition) |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Pest | v4 | Testing jobs, driver, controller | All new code must have tests |
| class-variance-authority | existing | StatusBadge variant additions (sent/failed/queued) | Adding SMS status variants to existing badge component |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Http facade | Guzzle directly | Http facade wraps Guzzle with cleaner API + Http::fake() for testing |
| Custom job | Laravel Notifications | Notifications add unnecessary abstraction for single-channel SMS; SmsService already exists |

**Installation:**
No new packages needed. All dependencies are already installed.

## Architecture Patterns

### Recommended Structure
```
app/
├── Contracts/SmsDriverInterface.php        # EXISTING - no changes
├── Sms/
│   ├── LogSmsDriver.php                    # EXISTING - no changes
│   └── SemaphoreSmsDriver.php              # NEW - implements SmsDriverInterface
├── Services/SmsService.php                 # MODIFY - dispatch job instead of sync call
├── Jobs/SendSmsJob.php                     # NEW - queued job, calls driver, updates SmsLog
├── Http/
│   ├── Controllers/TicketController.php    # MODIFY - add sendSms() method
│   └── Requests/Ticket/SendSmsRequest.php  # NEW - authorization + validation
├── Models/SmsLog.php                       # EXISTING - no changes
config/sms.php                              # MODIFY - add semaphore config keys
resources/js/
├── components/SmsHistoryCard.vue           # NEW - SMS history display
├── components/StatusBadge.vue              # MODIFY - add sent/failed/queued variants
├── pages/tickets/Show.vue                  # MODIFY - add button, dialog, history
└── types/ticket.ts                         # MODIFY - add SmsLogEntry type
```

### Pattern 1: SmsService Refactor (Synchronous to Async)

**What:** SmsService::send() currently calls the driver synchronously. Refactor it to create an SmsLog with status "queued" and dispatch SendSmsJob. The job itself calls the driver and updates the log.

**When to use:** This is the core architectural change for Phase 20.

**Current flow (Phase 16):**
```
SmsService::send() → creates SmsLog(queued) → driver->send() → updates SmsLog(sent/failed)
```

**New flow (Phase 20):**
```
SmsService::send() → creates SmsLog(queued) → dispatches SendSmsJob(smsLogId)
SendSmsJob::handle() → resolves driver → driver->send() → updates SmsLog(sent/failed)
```

**Key insight:** The SmsLog is still created immediately in SmsService so the operator sees instant feedback. Only the driver call moves to the job.

**Test impact:** Existing SmsServiceTest tests the full synchronous flow. After refactor:
- SmsServiceTest should verify: log created with status "queued", job dispatched (Queue::fake())
- New SendSmsJobTest should verify: driver called, log updated to sent/failed, retry behavior

### Pattern 2: SendSmsJob with Backoff

**What:** Queued job with `$tries = 3` and `backoff()` returning `[10, 30, 60]`.

**Key details from Laravel 12 docs:**
```php
class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $smsLogId,
    ) {}

    /** @return array<int> */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(SmsDriverInterface $driver): void
    {
        $log = SmsLog::findOrFail($this->smsLogId);
        $result = $driver->send($log->phone, $log->message);

        if ($result->success) {
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } else {
            // Will be retried if tries remain
            throw new \RuntimeException($result->errorMessage ?? 'SMS send failed');
        }
    }

    public function failed(\Throwable $exception): void
    {
        $log = SmsLog::find($this->smsLogId);
        $log?->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
```

**Source:** [Laravel 12 Queues Documentation](https://laravel.com/docs/12.x/queues)

**Design decision:** The job receives `smsLogId` (not the full SmsLog model) to keep the serialized payload small. The `failed()` method handles the final failure after all retries are exhausted.

**Important:** When the driver returns `SmsResult(success: false)`, the job should throw an exception so Laravel's queue retry mechanism kicks in. If we just update the log to "failed" without throwing, the job won't retry.

### Pattern 3: SemaphoreSmsDriver

**What:** HTTP driver that calls Semaphore Priority API.

**API endpoint:** `POST https://api.semaphore.co/api/v4/priority`

**Request parameters:**
| Parameter | Required | Source |
|-----------|----------|--------|
| apikey | Yes | config('sms.semaphore.api_key') |
| number | Yes | Method parameter $phone |
| message | Yes | Method parameter $message |
| sendername | No | config('sms.semaphore.sender_name') |

**Response:** JSON array with message objects containing `message_id`, `status`, `recipient`, etc.

**Important gotcha:** Messages starting with "TEST" are silently ignored by Semaphore and not delivered. The template message starts with "Your report..." so this is not an issue, but tests should be aware.

**Source:** [Semaphore API Documentation](https://semaphore.co/docs)

```php
class SemaphoreSmsDriver implements SmsDriverInterface
{
    public function send(string $phone, string $message): SmsResult
    {
        $response = Http::asForm()->post('https://api.semaphore.co/api/v4/priority', [
            'apikey' => config('sms.semaphore.api_key'),
            'number' => $phone,
            'message' => $message,
            'sendername' => config('sms.semaphore.sender_name', 'SEMAPHORE'),
        ]);

        if ($response->failed()) {
            return new SmsResult(
                success: false,
                errorMessage: "Semaphore API error: {$response->status()}"
            );
        }

        return new SmsResult(success: true);
    }
}
```

### Pattern 4: Controller Endpoint with Form Request

**What:** POST /tickets/{ticket}/send-sms with authorization via Form Request.

**Follows existing pattern:** Same as AssignTicketRequest -- authorize() checks role, rules() can be empty (no user input needed since message is pre-composed).

```php
// SendSmsRequest.php
public function authorize(): bool
{
    return $this->user()->hasAnyRole(['admin', 'operator']);
}

public function rules(): array
{
    return [];
}
```

**Controller method:** Composes the template message, calls SmsService::send(), returns redirect with flash.

### Anti-Patterns to Avoid
- **Calling driver directly in controller:** Always go through SmsService -- it handles SmsLog creation and job dispatch.
- **Passing full Eloquent model to job:** Pass smsLogId integer -- models in job payloads can cause serialization issues and stale data.
- **Returning SmsResult from async SmsService::send():** After refactor, send() dispatches a job and cannot know the result. Return void or the SmsLog instead.
- **Testing with real API calls:** Always use Http::fake() for SemaphoreSmsDriver tests and Queue::fake() for controller/service tests.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Job retry with backoff | Custom retry loops | Laravel $tries + backoff() method | Built-in, battle-tested, handles edge cases (process crashes, timeouts) |
| HTTP client | cURL/Guzzle directly | Laravel Http facade | Http::fake() for testing, automatic JSON parsing, retry middleware |
| Role authorization | Manual if/else in controller | Form Request authorize() | Consistent with existing AssignTicketRequest, TransitionTicketRequest patterns |
| Flash messages | Custom response data | back()->with('success', ...) | Inertia flash integration already works throughout the app |

**Key insight:** The project already has all infrastructure patterns established in Phase 16-18. Phase 20 adds a real driver and moves to async -- no new patterns needed.

## Common Pitfalls

### Pitfall 1: SmsService Refactor Breaks Existing Tests
**What goes wrong:** Existing SmsServiceTest asserts SmsLog status is "sent" after calling send(). After refactor, send() only creates a "queued" log and dispatches a job -- the log is never updated to "sent" in the same call.
**Why it happens:** Tests were written for synchronous flow.
**How to avoid:** Update existing tests to assert: (1) SmsLog created with status "queued", (2) SendSmsJob dispatched via Queue::fake(). Create new SendSmsJobTest for the actual driver call + log update assertions.
**Warning signs:** Tests asserting `$log->status === 'sent'` after `$service->send()` will fail.

### Pitfall 2: Job Doesn't Retry on Driver Failure
**What goes wrong:** If the job catches the driver failure and updates the log to "failed" without throwing, Laravel's queue won't retry it.
**Why it happens:** Conflating "handle failure gracefully" with "don't throw exceptions."
**How to avoid:** In SendSmsJob::handle(), throw an exception when the driver returns failure. Use the failed() method (called after all retries exhausted) to mark the log as permanently failed.
**Warning signs:** Jobs marked as failed in sms_logs after first attempt, never retried.

### Pitfall 3: SmsService Return Type Change
**What goes wrong:** Current SmsService::send() returns SmsResult. After refactor, the result isn't known yet (it's async). Callers expecting SmsResult will break.
**Why it happens:** The only caller is the controller (being added in this phase), but the method signature changes.
**How to avoid:** Change return type to SmsLog (the newly created log record). The controller only needs to know the send was queued, not the result.

### Pitfall 4: Semaphore "TEST" Message Prefix
**What goes wrong:** Messages starting with "TEST" are silently ignored by Semaphore API -- they appear to succeed but are never delivered.
**Why it happens:** Semaphore's test message filtering.
**How to avoid:** The template starts with "Your report..." so production messages are safe. But during development, don't test with messages like "TEST message" via the real API.
**Warning signs:** API returns success but SMS never arrives. Only relevant if SMS_DRIVER=semaphore during development.

### Pitfall 5: Queue Worker Not Running
**What goes wrong:** SMS jobs are queued but never processed. SmsLog stays "queued" indefinitely.
**Why it happens:** Database queue driver requires `php artisan queue:work` to be running.
**How to avoid:** Document in deployment notes. For local dev with QUEUE_CONNECTION=sync, jobs process immediately. For database driver, need a queue worker process.
**Warning signs:** All sms_logs stuck at "queued" status, no jobs being processed.

### Pitfall 6: Missing config values cause cryptic errors
**What goes wrong:** SemaphoreSmsDriver called without SEMAPHORE_API_KEY set -- sends request with null API key, gets 401 from Semaphore.
**How to avoid:** Validate config values in the driver constructor or at send time. Return meaningful error message in SmsResult.

## Code Examples

### SMS Template Composition (Controller)
```php
// Source: CONTEXT.md locked decision
$status = ucwords(str_replace('_', ' ', $ticket->status->value));
$message = "Your report {$ticket->tracking_number} has been updated to: {$status}. Track your report at: cctv.navotas.gov.ph/track — Navotas CCTV Division";
```

### Config Structure
```php
// config/sms.php
return [
    'driver' => env('SMS_DRIVER', 'log'),

    'semaphore' => [
        'api_key' => env('SEMAPHORE_API_KEY'),
        'sender_name' => env('SEMAPHORE_SENDER_NAME', 'SEMAPHORE'),
    ],
];
```

### AppServiceProvider Driver Binding
```php
// Add 'semaphore' case to existing match expression
return match ($driver) {
    'log' => new LogSmsDriver,
    'semaphore' => new SemaphoreSmsDriver,
    default => throw new \InvalidArgumentException("Unsupported SMS driver: {$driver}"),
};
```

### Frontend Send SMS Flow (Vue + Wayfinder)
```typescript
// Source: Existing pattern from Show.vue ticket actions
import { sendSms as ticketSendSms } from '@/actions/App/Http/Controllers/TicketController';

const smsForm = useForm({});
const showSmsDialog = ref(false);

function submitSendSms(): void {
    smsForm.post(ticketSendSms(props.ticket.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showSmsDialog.value = false;
        },
    });
}
```

### Queue::fake() Testing Pattern
```php
// Source: Laravel 12 docs
use Illuminate\Support\Facades\Queue;

test('sendSms dispatches SendSmsJob', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create(['reporter_phone' => '09171234567']);
    $user = User::factory()->create();
    $user->assignRole('operator');

    actingAs($user)
        ->post(route('tickets.send-sms', $ticket))
        ->assertRedirect();

    Queue::assertPushed(SendSmsJob::class);
});
```

### Http::fake() Testing Pattern for SemaphoreSmsDriver
```php
// Source: Laravel 12 docs
use Illuminate\Support\Facades\Http;

test('SemaphoreSmsDriver sends via priority endpoint', function () {
    Http::fake([
        'api.semaphore.co/api/v4/priority' => Http::response([
            ['message_id' => 123, 'status' => 'Queued'],
        ]),
    ]);

    config(['sms.semaphore.api_key' => 'test-key']);
    config(['sms.semaphore.sender_name' => 'NAVOTAS']);

    $driver = new SemaphoreSmsDriver;
    $result = $driver->send('09171234567', 'Test message');

    expect($result->success)->toBeTrue();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.semaphore.co/api/v4/priority'
            && $request['apikey'] === 'test-key'
            && $request['number'] === '09171234567';
    });
});
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Sync SMS in SmsService (Phase 16) | Async via SendSmsJob (Phase 20) | Phase 20 | SmsLog created immediately, driver call in background |
| LogSmsDriver only | LogSmsDriver + SemaphoreSmsDriver | Phase 20 | Real SMS delivery possible via config swap |

**Still valid from Phase 16:**
- SmsDriverInterface contract (no changes needed)
- SmsLog model and migration (no changes needed)
- SmsResult value object (no changes needed)

## Open Questions

1. **StatusBadge variant mapping for SMS statuses**
   - What we know: UI spec says add `sent`, `failed`, `queued` variants. `sent` maps to green, `failed` to red, `queued` to yellow.
   - What's unclear: The existing badge already has `resolved` (green) and `pending` (yellow) with identical colors. Should SMS statuses reuse those or get distinct entries?
   - Recommendation: Add distinct `sent`, `failed`, `queued` entries for clarity. The color overlap with ticket statuses is fine since they're used in different contexts (SMS History vs Ticket Status).

2. **SmsService::send() return type after refactor**
   - What we know: Currently returns SmsResult. After refactor, result isn't known synchronously.
   - What's unclear: Should it return SmsLog (the created record) or void?
   - Recommendation: Return SmsLog -- the controller can use it if needed and it's the most informative return value for a "queued" operation.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | phpunit.xml (exists) |
| Quick run command | `php artisan test --compact --filter=SmsServiceTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| NOTF-01a | SemaphoreSmsDriver calls priority API correctly | unit | `php artisan test --compact --filter=SemaphoreSmsDriverTest` | No -- Wave 0 |
| NOTF-01b | SemaphoreSmsDriver handles API errors gracefully | unit | `php artisan test --compact --filter=SemaphoreSmsDriverTest` | No -- Wave 0 |
| NOTF-01c | SendSmsJob calls driver and updates SmsLog on success | unit | `php artisan test --compact --filter=SendSmsJobTest` | No -- Wave 0 |
| NOTF-01d | SendSmsJob failed() marks SmsLog as failed after retries | unit | `php artisan test --compact --filter=SendSmsJobTest` | No -- Wave 0 |
| NOTF-01e | SmsService creates SmsLog and dispatches SendSmsJob | feature | `php artisan test --compact --filter=SmsServiceTest` | Yes -- needs update |
| NOTF-01f | POST /tickets/{ticket}/send-sms queues SMS for operators | feature | `php artisan test --compact --filter=SendSmsTest` | No -- Wave 0 |
| NOTF-01g | POST /tickets/{ticket}/send-sms rejected for enforcers | feature | `php artisan test --compact --filter=SendSmsTest` | No -- Wave 0 |
| NOTF-01h | Ticket show page includes smsLogs and canSendSms props | feature | `php artisan test --compact --filter=TicketControllerTest` | Partial -- show test exists, needs SMS prop assertions |
| NOTF-01i | AppServiceProvider resolves SemaphoreSmsDriver for 'semaphore' config | feature | `php artisan test --compact --filter=SmsServiceTest` | Partial -- unsupported driver test exists |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Sms`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/SemaphoreSmsDriverTest.php` -- covers NOTF-01a, NOTF-01b
- [ ] `tests/Feature/SendSmsJobTest.php` -- covers NOTF-01c, NOTF-01d
- [ ] `tests/Feature/SendSmsTest.php` -- covers NOTF-01f, NOTF-01g (controller endpoint tests)
- [ ] Update `tests/Feature/SmsServiceTest.php` -- covers NOTF-01e (refactor from sync to async assertions)

## Sources

### Primary (HIGH confidence)
- [Semaphore API Documentation](https://semaphore.co/docs) -- v4 API endpoints, parameters, response format, rate limits
- [Laravel 12 Queues Documentation](https://laravel.com/docs/12.x/queues) -- ShouldQueue, backoff(), $tries, failed(), Queue::fake()
- Existing codebase: SmsService.php, SmsDriverInterface.php, LogSmsDriver.php, SmsResult.php, SmsLog.php, config/sms.php, TicketController.php, Show.vue

### Secondary (MEDIUM confidence)
- [Semaphore Blog - SMS API Philippines Guide](https://blog.semaphore.co/2026/01/08/sms-api-philippines-practical-guide-seamless-business-communication/) -- confirmed priority endpoint pricing (2 credits per 160 chars)

### Tertiary (LOW confidence)
- None -- all findings verified with primary sources

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already in use, no new dependencies
- Architecture: HIGH -- patterns directly follow existing Phase 16 infrastructure and Laravel queue conventions
- Pitfalls: HIGH -- identified from direct codebase analysis (existing tests, SmsService flow) and official docs
- Semaphore API: HIGH -- verified from official docs at semaphore.co/docs

**Research date:** 2026-03-17
**Valid until:** 2026-04-17 (stable domain, all libraries are established)
