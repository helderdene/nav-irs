# Phase 20: SMS Notifications - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Operators can send SMS notifications to reporters from the ticket detail page using Semaphore as the real SMS provider. SMS is queued (non-blocking), send history is visible in the ticket detail page, and failures are logged without affecting ticket operations. Auto-triggered SMS on status changes is out of scope (deferred to future per REQUIREMENTS.md).

</domain>

<decisions>
## Implementation Decisions

### SMS Provider
- Provider: Semaphore (Philippine-focused SMS API, pay-per-message, no monthly fees)
- Message type: Priority (faster delivery, higher reliability — government notifications should arrive promptly)
- HTTP client: Laravel Http facade (already available, testable with Http::fake())
- New driver class: `SemaphoreSmsDriver` implementing existing `SmsDriverInterface`
- Config: Add `SEMAPHORE_API_KEY` and `SEMAPHORE_SENDER_NAME` to config/sms.php
- Default: Keep SMS_DRIVER=log until deploy — just swap to SMS_DRIVER=semaphore + provide API key in .env

### Message Content
- Pre-composed template message — operator does NOT type custom text
- Template: "Your report {tracking_number} has been updated to: {status}. Track your report at: cctv.navotas.gov.ph/track — Navotas CCTV Division"
- Message is shown in confirmation dialog before sending so operator can review

### Send UI
- "Send SMS" button on ticket detail page, visible to operators and admins only
- Button hidden when reporter_phone is null — show muted hint: "No phone number available for SMS"
- Clicking button opens confirmation dialog showing: recipient phone number, pre-composed message text
- Confirm → dispatches queued job → dialog closes → flash message: "SMS notification queued"
- Enforcers and viewers cannot see or use the send button

### SMS History Display
- Separate "SMS History" card section below the TicketTimeline on ticket detail page
- Visible to operators and admins only (same roles who can send)
- Each entry shows: status indicator (sent/failed), timestamp, truncated message preview (~50 chars)
- Failed entries show error message
- Newest first (reverse chronological)

### Queuing & Failure Handling
- Optimistic UX: click Send → immediate "SMS queued" flash → dialog closes. Job runs in background.
- Use Laravel's default queue driver (QUEUE_CONNECTION from .env — sync in dev, database/redis in prod)
- Job retries up to 3 times with backoff (10s, 30s, 60s) for transient failures
- After 3 failures: mark as failed in sms_logs with error message
- Failed sends appear in SMS History section only — no push notification or separate alert system
- SmsService refactored from synchronous to dispatching a queued job (SendSmsJob)

### Claude's Discretion
- SendSmsJob class design and retry backoff implementation
- SemaphoreSmsDriver internal implementation (API endpoint, request format, response parsing)
- SMS History component styling and layout details
- Confirmation dialog exact layout and button placement
- How to handle the SmsService refactor (synchronous → async dispatch) without breaking existing tests
- Config key naming for Semaphore credentials

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### SMS infrastructure (Phase 16 output)
- `app/Services/SmsService.php` — Current synchronous send with SmsLog creation. Must be refactored to dispatch queued job.
- `app/Contracts/SmsDriverInterface.php` — Interface that SemaphoreSmsDriver must implement: `send(string $phone, string $message): SmsResult`
- `app/Sms/LogSmsDriver.php` — Existing log driver for dev. SemaphoreSmsDriver follows same pattern.
- `app/Sms/SmsResult.php` — Value object: `success: bool`, `errorMessage: ?string`
- `app/Models/SmsLog.php` — Existing model with ticket_id, phone, message, status, error_message, sent_at
- `config/sms.php` — Current config with `driver` key. Add Semaphore credentials here.
- `app/Providers/AppServiceProvider.php` — Driver binding via match expression on config('sms.driver')
- `tests/Feature/SmsServiceTest.php` — Existing tests for SmsService (must stay green after refactor)

### Ticket detail page (UI integration point)
- `resources/js/pages/tickets/Show.vue` — Ticket detail page where Send SMS button and SMS History go
- `resources/js/components/TicketTimeline.vue` — Existing timeline component (SMS History section goes below this)
- `app/Http/Controllers/TicketController.php` — Show method needs to include sms_logs in props

### Existing patterns
- `resources/js/components/ConfirmDialog.vue` — Reuse for SMS send confirmation dialog
- `app/Http/Controllers/TicketController.php` — Existing assign/transition patterns for adding sendSms action

### Requirements
- `.planning/REQUIREMENTS.md` — NOTF-01 (operator triggers SMS from ticket detail, manual send)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `SmsService`: Already handles SmsLog creation + driver delegation. Refactor to dispatch job instead of calling driver synchronously.
- `SmsDriverInterface`: SemaphoreSmsDriver implements this — no new interface needed.
- `SmsLog` model: Already has all needed fields (status, error_message, sent_at). No migration needed.
- `ConfirmDialog` component: Reuse for SMS send confirmation — same pattern as ticket lifecycle controls.
- `TicketTimeline` component: Reference for styling the SMS History section (similar card layout).

### Established Patterns
- Ticket detail page uses Dialog components for assignment and lifecycle actions
- `useForm` + Wayfinder routes for form submissions
- Flash messages via `back()->with('success', ...)`
- Service + Job pattern: SmsService creates the log, dispatches SendSmsJob, job calls the driver
- `config/sms.php` already uses match expression for driver selection in AppServiceProvider

### Integration Points
- `TicketController::show()`: Add smsLogs relationship to ticket props (with role gate)
- `TicketController`: Add new `sendSms()` method for POST /tickets/{ticket}/send-sms
- `routes/web.php`: Add send-sms route in the ticket routes section
- `AppServiceProvider`: Add 'semaphore' case to driver match expression
- `config/sms.php`: Add semaphore API key, sender name, base URL config keys
- `.env.example`: Add SMS_DRIVER, SEMAPHORE_API_KEY, SEMAPHORE_SENDER_NAME entries
- `Show.vue`: Add Send SMS button, confirmation dialog, and SMS History section

</code_context>

<specifics>
## Specific Ideas

- The SmsService refactor is the trickiest part — current code is synchronous (SmsService->send() calls driver directly). Phase 20 needs it to dispatch a queued job instead. The SmsLog should be created immediately (status: queued) so the operator gets instant feedback, then the job updates it to sent/failed.
- Semaphore API is simple REST: POST to https://api.semaphore.co/api/v4/priority with apikey, number, message, sendername params.
- The Send SMS button should only appear when the ticket has a reporter_phone — this is the same role-gating pattern used for canSeePhone in the existing Show.vue props.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 20-sms-notifications*
*Context gathered: 2026-03-16*
