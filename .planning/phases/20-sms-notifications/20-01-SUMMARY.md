---
phase: 20-sms-notifications
plan: 01
subsystem: sms
tags: [semaphore, sms, queue, jobs, async, http-facade]

# Dependency graph
requires:
  - phase: 16-ticketing-core
    provides: SmsDriverInterface, LogSmsDriver, SmsLog model, SmsService (sync)
provides:
  - SemaphoreSmsDriver (real Semaphore Priority API integration)
  - SendSmsJob (async SMS delivery with retry/backoff)
  - SmsService refactored to async dispatch pattern
  - POST /tickets/{ticket}/send-sms endpoint
  - SendSmsRequest form request (admin/operator authorization)
  - Ticket show() SMS props (canSendSms, smsLogs, smsMessagePreview)
affects: [20-02-PLAN (frontend SMS UI), production deployment (SEMAPHORE env vars)]

# Tech tracking
tech-stack:
  added: [Semaphore SMS API via Http facade]
  patterns: [async job dispatch for external API calls, TDD red-green for all new code]

key-files:
  created:
    - app/Sms/SemaphoreSmsDriver.php
    - app/Jobs/SendSmsJob.php
    - app/Http/Requests/Ticket/SendSmsRequest.php
    - tests/Feature/SemaphoreSmsDriverTest.php
    - tests/Feature/SendSmsJobTest.php
    - tests/Feature/SendSmsTest.php
  modified:
    - app/Services/SmsService.php
    - app/Http/Controllers/TicketController.php
    - app/Providers/AppServiceProvider.php
    - config/sms.php
    - .env.example
    - routes/web.php
    - tests/Feature/SmsServiceTest.php
    - tests/Feature/TicketControllerTest.php

key-decisions:
  - "SmsService refactored from sync driver call to async SendSmsJob::dispatch -- job resolves driver from container"
  - "SendSmsJob constructor takes smsLogId (int) not full model for queue serialization safety"
  - "SMS message template composed server-side in controller, not configurable by user"

patterns-established:
  - "Async job pattern: Service creates log record, dispatches job with record ID, job resolves dependencies from container"
  - "Failed job handler: failed() method on job class updates log status, separate from retry logic"

requirements-completed: [NOTF-01]

# Metrics
duration: 5min
completed: 2026-03-16
---

# Phase 20 Plan 01: SMS Backend Infrastructure Summary

**Semaphore Priority API driver, async SendSmsJob with 3-retry backoff, SmsService refactored to queue dispatch, and POST send-sms endpoint with role-based authorization**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-16T17:08:01Z
- **Completed:** 2026-03-16T17:13:01Z
- **Tasks:** 2
- **Files modified:** 14

## Accomplishments
- SemaphoreSmsDriver calls Semaphore Priority API via Http facade with configurable api_key and sender_name
- SendSmsJob processes SMS async with 3 retries and [10, 30, 60] second backoff, updates SmsLog on success/failure
- SmsService refactored from synchronous driver call to async job dispatch (creates queued log, dispatches job, returns SmsLog)
- POST /tickets/{ticket}/send-sms endpoint with admin/operator authorization, composes template message with tracking number and status
- Ticket show() returns canSendSms, smsLogs, and smsMessagePreview props (role-gated)
- 24 SMS-related tests passing, 23 TicketController tests passing

## Task Commits

Each task was committed atomically (TDD red-green):

1. **Task 1: SemaphoreSmsDriver, SendSmsJob, SmsService refactor** - `c4af3ea` (test: RED) + `26aa668` (feat: GREEN)
2. **Task 2: SendSms controller endpoint, route, form request, show() props** - `e5d75bf` (test: RED) + `61acd1c` (feat: GREEN)

## Files Created/Modified
- `app/Sms/SemaphoreSmsDriver.php` - Real SMS driver calling Semaphore Priority API
- `app/Jobs/SendSmsJob.php` - Queued job with retry/backoff for async SMS delivery
- `app/Services/SmsService.php` - Refactored from sync to async dispatch pattern
- `app/Http/Requests/Ticket/SendSmsRequest.php` - Admin/operator authorization form request
- `app/Http/Controllers/TicketController.php` - Added sendSms() method and SMS props to show()
- `app/Providers/AppServiceProvider.php` - Registered semaphore driver in match expression
- `config/sms.php` - Added semaphore configuration block
- `.env.example` - Added SMS_DRIVER, SEMAPHORE_API_KEY, SEMAPHORE_SENDER_NAME
- `routes/web.php` - Added POST tickets/{ticket}/send-sms route
- `tests/Feature/SemaphoreSmsDriverTest.php` - 4 tests for API calls and config usage
- `tests/Feature/SendSmsJobTest.php` - 3 tests for job execution and failure handling
- `tests/Feature/SmsServiceTest.php` - Updated 5 tests to async pattern, added 1 new test
- `tests/Feature/SendSmsTest.php` - 6 tests for endpoint authorization and behavior
- `tests/Feature/TicketControllerTest.php` - Added 2 tests for SMS props in show()

## Decisions Made
- SmsService refactored from sync driver call to async SendSmsJob::dispatch -- job resolves driver from container
- SendSmsJob constructor takes smsLogId (int) not full model for queue serialization safety
- SMS message template composed server-side in controller, not configurable by user

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required for development (SMS_DRIVER defaults to "log"). Production deployment requires setting SEMAPHORE_API_KEY and SMS_DRIVER=semaphore in environment.

## Next Phase Readiness
- Backend infrastructure complete, ready for Phase 20 Plan 02 (frontend SMS UI)
- Ticket show() already returns all props needed for the send-SMS dialog
- SmsLogs are returned for display in the ticket detail page

## Self-Check: PASSED

All 7 files verified present. All 4 commits verified in git log.

---
*Phase: 20-sms-notifications*
*Completed: 2026-03-16*
