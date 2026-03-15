# Domain Pitfalls

**Domain:** Government CCTV Monitoring & Enforcement System — v2.0 Incident Ticketing & Processing
**Researched:** 2026-03-16 (updated from 2026-03-07 v1.0 base)
**Confidence:** HIGH (codebase inspected directly; v2.0 pitfalls derived from actual code structure and domain research)

---

## v2.0 Critical Pitfalls

Pitfalls specific to adding incident ticketing, SMS notifications, and the public tracking portal to the existing system.

### Pitfall T1: Ticket Table Coupled to One Incident Type Instead of Being Polymorphic

**What goes wrong:**
A `tickets` table is created with a direct foreign key to a single module — e.g., `violation_id` — then the design collapses when tickets must attach to all 7 incident types. The table gets refactored mid-milestone with nullable columns (`violation_id`, `accident_id`, `cctv_request_id`, …) which creates a structurally broken schema where 6 of 7 FK columns are always NULL.

**Why it happens:**
The first prototype naturally uses the most common incident type. The refactor to "just add nullable columns" is the path of least resistance and feels faster than a polymorphic approach.

**How to avoid:**
Design `tickets` with Laravel's polymorphic columns from day one:
- `ticketable_type` (string, e.g. `App\Models\Violation`)
- `ticketable_id` (unsignedBigInteger)

This matches the pattern already used by `spatie/laravel-activitylog` and `spatie/laravel-medialibrary` in this codebase. The `Ticket` model gets a `ticketable()` morphTo relationship; each of the 7 incident models gets a `ticket()` morphOne.

**Warning signs:**
- Migration adds more than one nullable `_id` column to the tickets table
- `IncidentService::store()` is modified to conditionally set `$ticket->violation_id` vs `$ticket->accident_id`
- A switch/match block in ticket creation grows to 7+ branches each setting a different FK

**Phase to address:**
Ticket data model phase — define polymorphic schema before writing any ticket logic.

---

### Pitfall T2: Extending the Unified Incident Form Before the Ticket Model Exists

**What goes wrong:**
The 5-step form (`IncidentForm.vue` + `IncidentService`) is modified to collect reporter info and generate a tracking number before the `tickets` table and `Ticket` model are in place. The form changes are committed, then the ticket model is built to fit what the form already sends, producing a schema shaped by the UI rather than by the domain.

**Why it happens:**
The form is the most visible thing to demo and the most satisfying to change. Backend schema decisions get deferred.

**How to avoid:**
Build in strict dependency order:
1. `tickets` migration + `Ticket` model + relationships
2. `IncidentService::store()` updated to create a ticket after creating the incident record (inside the existing DB transaction)
3. Then and only then extend `StoreIncidentRequest` and `IncidentForm.vue` with reporter fields

The existing `DB::transaction()` in `IncidentService::store()` is already the correct insertion point for ticket creation — extend it, do not replace it.

**Warning signs:**
- `IncidentForm.vue` has `reporter_name`, `reporter_phone`, `source_type` fields but no `tickets` table migration exists yet
- `StoreIncidentRequest` has reporter validation rules but `IncidentService` has no ticket creation code
- Frontend shows a tracking number in the review step but the backend returns the incident's `doc_number` as a substitute

**Phase to address:**
Ticket data model phase — must land before form extension phase.

---

### Pitfall T3: Sequential Tracking Number Enabling Public Enumeration

**What goes wrong:**
Tracking numbers are generated as `TKT-2026-0001`, `TKT-2026-0002`, etc. The public tracking portal (`/track/{number}`) becomes an enumeration surface: anyone can iterate through all tracking numbers and read the reporter's name, phone number, incident description, and current status for every ticket in the system. This is an IDOR vulnerability exposing PII of all reporters to the public.

**Why it happens:**
The existing `DocumentNumberService` uses sequential human-readable numbers which is correct for internal doc numbers (operators need them for radio communication). The same pattern gets reused for tracking numbers because it is already there and working.

**How to avoid:**
Tracking numbers must be non-sequential and non-guessable. Use one of:
- `Str::uuid()` stored as the `tracking_number` column (UUID v4, 36 chars, not enumerable)
- A short token: 8-character base-58 random string (unambiguous chars, collision-resistant at this scale)

The tracking number is not for radio communication — it is for the public portal only. It does not need to be human-memorable beyond "copy and paste." Do NOT use the same `DocumentNumberService` for tracking numbers.

**Warning signs:**
- `Ticket::generateTrackingNumber()` calls `DocumentNumberService` or follows the same `MMDDYY-####` pattern
- The tracking portal URL looks like `/track/TKT-20260316-0042`
- No unique index on `tracking_number` column in the migration

**Phase to address:**
Ticket data model phase — tracking number format decided and enforced at schema creation time.

---

### Pitfall T4: SMS Sender ID Not Registered Before Development Ends

**What goes wrong:**
SMS sends succeed in development using a test API key. The feature ships. In production, messages are silently blocked by Globe/Smart because the Alphanumeric Sender ID was never registered with the carrier through the Philippine SMS provider. Registration takes 2–4 weeks. Operators cannot notify reporters at go-live.

**Why it happens:**
Sender ID registration is a business process, not a code change. Developers finish the code and consider it done. The carrier registration step is invisible in the development environment.

**How to avoid:**
Start the Sender ID registration process the moment the SMS provider account is created — not when SMS code is complete. Under DICT/NTC carrier rules enforced since Q1 2025, Alphanumeric Sender IDs must be pre-registered. The name (e.g., `NAVOTAS`) must be submitted via the SMS provider's dashboard for carrier approval.

Additionally, Semaphore silently drops messages starting with the word "TEST" — ensure notification templates never use that word.

**Warning signs:**
- SMS provider account created but Sender ID field is still the provider's default (e.g., "SEMAPHORE")
- Carrier registration form not submitted 3+ weeks before target go-live
- SMS sending works in staging but uses the provider's shared sender name

**Phase to address:**
SMS infrastructure phase — registration must be initiated on day one of that phase, not at the end.

---

### Pitfall T5: Public Tracking Portal Leaking Sensitive Incident Details

**What goes wrong:**
The public tracking portal returns the full ticket object including internal fields: the assigned officer's name, internal status notes, resolution details entered by the responder, and the original incident description (e.g., "identified suspect is a neighbor, description: …"). Reporters see more than intended; internal operational details become public.

**Why it happens:**
The Inertia controller returns `$ticket->load(['incident', 'assignedDepartment'])` and passes the result directly as props to the public Vue page with no field allow-list applied.

**How to avoid:**
The public tracking portal must only expose a curated status response:
- Tracking number (confirmed match)
- Incident type (category label only, e.g., "Traffic Violation")
- Date reported
- Current status label (e.g., "In Progress")

Never expose: assigned officer name, internal notes, resolution text, reporter phone number, full incident address.

Use a dedicated `PublicTicketResource` (Eloquent API Resource or Inertia prop transformer) rather than passing the full model.

**Warning signs:**
- The public tracking Inertia controller passes `$ticket->toArray()` or `$ticket->load(...)` directly as a prop
- The public page displays the "Resolution Notes" field
- The public page displays the name of the assigned officer or department

**Phase to address:**
Public tracking portal phase — design the response schema before writing any frontend code.

---

### Pitfall T6: Ticket Status Transitions Not Enforced on the Backend

**What goes wrong:**
The status lifecycle (`Open → Assigned → In Progress → Resolved → Closed`) is enforced only in the UI — buttons appear or disappear based on the current status. A direct PATCH request allows skipping states: a ticket jumps from `open` directly to `resolved`, bypassing assignment entirely. The audit trail shows a gap and response-time reports are corrupted.

**Why it happens:**
The PATCH route for status updates uses `$ticket->update(['status' => $request->status])`. The current status is never checked server-side.

**How to avoid:**
Enforce allowed transitions in the controller or a dedicated service:

```php
$allowed = [
    'open'        => ['assigned'],
    'assigned'    => ['in_progress', 'open'],
    'in_progress' => ['resolved'],
    'resolved'    => ['closed'],
];

if (!in_array($newStatus, $allowed[$ticket->status] ?? [])) {
    abort(422, 'Invalid status transition.');
}
```

Pair this with a `TicketStatusChanged` event logged to `spatie/laravel-activitylog` (already installed) so the full transition history is queryable.

**Warning signs:**
- Status update controller does `$ticket->update(['status' => $request->status])` with no current-status check
- `StoreTicketStatusRequest` only validates that `status` is one of the 5 values, not that the transition from the current state is allowed
- No transition history stored beyond the current status column

**Phase to address:**
Ticket lifecycle phase — enforce transitions server-side from the first implementation.

---

### Pitfall T7: Reporter Phone Number Accessible to All Roles

**What goes wrong:**
The reporter's phone number is stored in plain text in the `tickets` table. All authenticated roles (admin, operator, enforcer, viewer) can query it. Enforcers using the mobile card view can see every reporter's phone number even though they have no operational reason to contact reporters directly. This conflicts with Philippine data privacy standards (RA 10173).

**Why it happens:**
The phone number is a column like any other. No policy check specific to phone number access is added because it is bundled with other ticket fields that all roles legitimately need.

**How to avoid:**
Enforce at the policy level: only `admin` and `operator` roles can see `reporter_phone`. In Inertia controllers, conditionally include the phone number based on role:

```php
'reporter_phone' => $user->hasRole(['admin', 'operator'])
    ? $ticket->reporter_phone
    : null,
```

Never include `reporter_phone` in any public-facing response (tracking portal). The enforcer mobile card component must never receive the phone number as a prop.

**Warning signs:**
- Ticket controller or resource includes `reporter_phone` unconditionally
- The enforcer dashboard or mobile card component receives the phone number as a prop
- No test asserts that the enforcer role cannot see `reporter_phone`

**Phase to address:**
Ticket data model phase (field definition) and ticket UI phase (role-filtered props).

---

## v2.0 Technical Debt Patterns

| Shortcut | Immediate Benefit | Long-term Cost | When Acceptable |
|----------|-------------------|----------------|-----------------|
| Inlining ticket creation in IncidentController instead of IncidentService | Faster first pass | Ticket logic splits across two places; IncidentService becomes inconsistent | Never — IncidentService already owns this flow |
| Using doc_number as the tracking number | No new generation logic needed | Sequential, enumerable, exposes internal volume metrics to the public | Never — different purpose, different requirements |
| Skipping SMS queueing and sending synchronously | Simpler first pass | Any carrier timeout (common on Philippine networks) freezes the HTTP request for the operator | Never in production — use Laravel queues from day one |
| Returning full ticket model to public tracking portal | Fastest implementation | PII leak, internal data exposure | Never |
| SMS provider hardcoded in config instead of a driver interface | Faster initial build | Swapping providers requires code changes, not just config | Acceptable only if provider is permanently confirmed — unlikely given "TBD" status |

---

## v2.0 Integration Gotchas

| Integration | Common Mistake | Correct Approach |
|-------------|----------------|------------------|
| Semaphore SMS API | Sending messages starting with "TEST" — silently dropped by Semaphore | Use realistic templates; use a config flag for test mode instead of the word "TEST" in content |
| Semaphore SMS API | Forgetting carrier Sender ID registration (2–4 week delay, Q1 2025 enforcement) | Register alphanumeric Sender ID on account creation day, not after code is done |
| Semaphore SMS API | Calling the API synchronously in the HTTP request cycle | Dispatch a queued `SendSmsNotification` job — carrier round-trip can take seconds |
| Semaphore SMS API | Rate limit: 120 calls/minute on standard endpoint | For batch notification resends, spread over time using job delays |
| spatie/laravel-activitylog (existing) | Not logging ticket status transitions — only model CRUD is auto-logged | Manually dispatch `activity()->on($ticket)->log("Status changed to {$status}")` for each transition |
| Public tracking portal (unauthenticated) | Inertia form submissions require CSRF token absent on public routes | Use GET-only for public tracking lookups; no POST/PATCH from the public portal |

---

## v2.0 Performance Traps

| Trap | Symptoms | Prevention | When It Breaks |
|------|----------|------------|----------------|
| Eager loading the full ticketable morph on every ticket list page | N+1 queries — one query per ticket to fetch the associated incident | `$tickets->load('ticketable')` with `morphWith` in the controller index method | 50+ tickets per page |
| Loading ticket + reporter + assignee + ticketable + media on the public tracking page | Slow response on a route that gets more public traffic than any authenticated route | Query only the columns needed for the public response; never load media on this route | Any meaningful public usage |
| Checking ticket counts for dashboard without caching | Dashboard re-queries all tickets on every page hit for all operators simultaneously | Cache counts with `Cache::remember()` keyed by date; invalidate on status change | 10+ concurrent operators on dashboard |

---

## v2.0 Security Mistakes

| Mistake | Risk | Prevention |
|---------|------|------------|
| Sequential tracking numbers on public portal | IDOR — full dataset enumeration, PII exposure for all reporters | Use random non-sequential tokens (UUID or random base-58 string) |
| Unauthenticated route returning barangay + date + incident type | Aggregate data reveals patrol patterns and incident hotspots publicly | Return only status label + category — no location below barangay level, no timestamps beyond "date reported" |
| Missing authorization check on ticket status update | Any authenticated user (enforcer, viewer) can change ticket status | Policy: only `admin` and `operator` can transition status; `assigned responder` can move to `in_progress` and `resolved` only |
| SMS content includes full incident address or suspect description | If SMS is intercepted or forwarded, sensitive operational data is exposed | SMS content: tracking number + status label + portal URL only — no address, no names, no descriptions |

---

## v2.0 "Looks Done But Isn't" Checklist

- [ ] **SMS carrier delivery:** Code sends messages via API — verify a physical Globe or Smart SIM receives the message, not just API logs showing success
- [ ] **Sender ID registration:** Alphanumeric Sender ID approved by carrier — not just configured in the provider dashboard
- [ ] **Ticket in transaction:** `Ticket::create()` is inside the same `DB::transaction()` as the incident record in `IncidentService::store()` — verify rollback if ticket insert fails
- [ ] **Public portal CSRF:** The `/track` route works without CSRF token (GET-only, no POST) — verify in an incognito browser with no session
- [ ] **Tracking number uniqueness:** `tracking_number` column has a `UNIQUE` index — verify migration includes it
- [ ] **Activity log on transitions:** Status transition history is queryable per ticket — verify `activity_log` entries have correct `subject_type` and `subject_id`
- [ ] **Role-gated phone in props:** Inertia controller for ticket detail passes `reporter_phone` only to admin/operator — verify enforcer receives `null` for that prop
- [ ] **Wayfinder regenerated:** After adding `TicketController` and `PublicTrackingController`, run `npm run build` to regenerate `@/actions/` files before testing frontend routes

---

## v2.0 Pitfall-to-Phase Mapping

| Pitfall | Prevention Phase | Verification |
|---------|------------------|--------------|
| Non-polymorphic ticket schema (T1) | Ticket data model (first v2.0 phase) | Migration reviewed before `php artisan migrate`; `ticketable()` morphTo on Ticket model |
| Form extended before model exists (T2) | Ticket data model must precede form extension | `tickets` table with seed data exists before `IncidentForm.vue` is touched |
| Sequential tracking numbers (T3) | Ticket data model (first v2.0 phase) | `tracking_number` is UUID or random token; unique index present; no calls to DocumentNumberService |
| SMS Sender ID not registered (T4) | SMS infrastructure phase — day one action | Carrier registration form submitted; confirmation email from provider received |
| Public portal leaking fields (T5) | Public tracking portal phase | `PublicTicketResource` reviewed; test asserts public route cannot return `reporter_phone` or resolution notes |
| Status transitions not enforced (T6) | Ticket lifecycle phase | Feature test covers invalid transitions (e.g., Open → Resolved directly) and expects 422 |
| Reporter phone PII exposure (T7) | Ticket data model + ticket UI phases | Feature test asserts enforcer role receives `null` for `reporter_phone` in Inertia props |

---

---

## v1.0 Critical Pitfalls (retained)

Pitfalls from the original system that remain relevant during v2.0 development.

### Pitfall 1: Document Number Race Conditions (MMDDYY-#### Generation)

**What goes wrong:** Two operators submit incidents at the same moment on the same day. Both read the current count as, say, 5. Both generate `030726-0006`. The second insert fails with a unique constraint violation -- or worse, if there is no unique constraint, duplicate document numbers enter the system and corrupt official government records.

**Why it happens:** The dev spec's `DocumentNumberService` example uses `CctvRequest::whereDate('received_date', $date)->count()` to determine the next sequence number. This is a classic read-then-write race condition. The count can be stale by the time the insert executes. With 14+ operators on 4 rotating teams all logging incidents simultaneously, this will happen within the first week of production use.

**Consequences:**
- Duplicate official document numbers issued to citizens or law enforcement
- Legal and compliance issues -- these document numbers appear on OVRs, CSP certificates, and formal citations
- Data integrity failures that undermine trust in the system
- Manual corrections required, defeating the purpose of replacing Excel

**Prevention:**
1. Use a dedicated `document_counters` table with columns `(module, date, last_sequence)` and a composite unique key on `(module, date)`
2. Wrap number generation in a database transaction with `lockForUpdate()`:
   ```php
   DB::transaction(function () use ($module, $date) {
       $counter = DocumentCounter::lockForUpdate()
           ->firstOrCreate(
               ['module' => $module, 'date' => $date],
               ['last_sequence' => 0]
           );
       $counter->increment('last_sequence');
       return sprintf('%s-%04d%s', $date->format('mdY'), $counter->last_sequence, $suffix);
   });
   ```
3. Add a unique database constraint on `doc_number` for every module table as a safety net
4. Write a stress test that fires 20 concurrent requests to verify no duplicates

**Detection:** Run a scheduled query checking for duplicate `doc_number` values across all module tables. Alert immediately if any are found.

**Phase relevance:** Solved in v1.0 Phase 1. Already implemented — `DocumentNumberCounter` model and `lockForUpdate()` are in place.

**Confidence:** HIGH

---

### Pitfall 2: Photo Evidence Immutability Not Enforced at Storage Level

**What goes wrong:** The spec says "photos are NOT deletable after submission (audit trail)" but only enforces this at the application layer (controller/policy level). A database record update, direct filesystem access, or a future developer's mistake can delete or overwrite evidence photos. In a government enforcement system, tampered evidence can invalidate legal proceedings.

**Prevention:**
1. Store photo paths in a separate `evidence_photos` table with a `locked_at` timestamp set on creation. Never allow UPDATE or DELETE on rows where `locked_at` is not null.
2. Use an Eloquent Observer or model event to prevent any model update that would change photo path columns after initial creation.
3. Configure filesystem permissions so the web server user can write to evidence directories but cannot delete files.
4. Log all file operations via `spatie/laravel-activitylog`.

**Detection:** Weekly integrity check comparing stored file hashes against actual files on disk. Alert on any mismatch.

**Phase relevance:** v1.0 — already addressed. Spatie MediaLibrary handles immutability; direct deletion is blocked by policy.

**Confidence:** HIGH

---

### Pitfall 3: Session Expiry Causes Data Loss on Long Forms

**What goes wrong:** An operator spends 10-15 minutes filling out a complex incident form. They click Submit. Laravel returns a 419 Page Expired error because the CSRF token expired with the session. All entered data is lost.

**Prevention:**
1. Use Inertia's `useForm()` composable which preserves form state across page navigations
2. Implement client-side autosave to `localStorage` for all form data (excluding files)
3. Add a session keepalive ping every 5 minutes using Inertia v2 polling

**Phase relevance:** v1.0 — form autosave deferred to nice-to-have. Session lifetime is 8 hours. Monitor 419 frequency.

**Confidence:** HIGH

---

### Pitfall 4: N+1 Query Explosion on Dashboard and Index Pages

**What goes wrong:** Index pages load records with barangay names, operator names, and created_by user names. Without eager loading, a page showing 25 violations triggers 75+ extra queries per page load.

**Prevention:**
1. `Model::preventLazyLoading(! $this->app->isProduction())` in AppServiceProvider
2. Use `DashboardStatsService` with raw aggregate queries for dashboard widgets
3. Use Inertia v2 deferred props for non-critical dashboard widgets

**Phase relevance:** v1.0 — already addressed. Enforce the same pattern on all v2.0 ticket-related pages.

**Confidence:** HIGH

---

### Pitfall 5: Export Memory Exhaustion on Large Datasets

**What goes wrong:** PhpSpreadsheet loads entire datasets into memory. After 6-12 months, a "export all violations for the year" request with 5,000+ rows causes PHP to hit its memory limit.

**Prevention:** Chunked queries, queued export jobs for large datasets, CSV as default for large exports.

**Phase relevance:** v1.0 — addressed in reports phase. Ticket exports (if added) follow the same pattern.

**Confidence:** HIGH

---

### Pitfall 6: Spatie Activity Log Table Bloat

**What goes wrong:** `spatie/laravel-activitylog` logs everything by default. With 7 module tables and 14+ operators, the `activity_log` table grows by hundreds of rows per day and becomes slow to query after a year.

**Prevention:** Configure `$logOnlyDirty = true`, schedule archival of logs older than 13 months, add indexes on `created_at` and `subject_type`.

**Note for v2.0:** Ticket status transitions will generate significant activity log volume — budget for this in the cleanup schedule.

**Phase relevance:** v1.0 — configured. Review volume with ticket transitions added.

**Confidence:** MEDIUM

---

### Pitfall 7: TanStack Table Client-Side Filtering on Growing Datasets

**What goes wrong:** TanStack Table set up with client-side filtering works fine with 50 records but sends all 2,000+ records as Inertia props after 3 months.

**Prevention:** Server-side pagination, sorting, and filtering from day one. `manualPagination: true`, `manualSorting: true`, `manualFiltering: true` on all tables.

**Phase relevance:** v1.0 — addressed. Apply same pattern to the Tickets index page in v2.0.

**Confidence:** HIGH

---

### Pitfall 8: Role/Permission Cache Stale After Changes

**What goes wrong:** Admin changes a user's role. The user continues to see the old interface until they log out or the cache is cleared.

**Prevention:** Call `$user->forgetCachedPermissions()` and invalidate sessions after role changes.

**Phase relevance:** v1.0 — addressed. No new roles are added in v2.0.

**Confidence:** HIGH

---

### Pitfall 9: File Storage Symlink Breaks on Deployment

**What goes wrong:** The `public/storage` symlink breaks after deployment. All photo evidence becomes inaccessible — broken image thumbnails across the entire system.

**Prevention:** Include `php artisan storage:link` in the deploy script. Serve evidence through an authenticated controller route rather than direct symlink access.

**Phase relevance:** v1.0 — addressed in deployment configuration.

**Confidence:** HIGH

---

## Phase-Specific Warnings

| Phase Topic | Likely Pitfall | Mitigation |
|-------------|---------------|------------|
| Ticket data model | Non-polymorphic schema (T1) | Use `ticketable_type` / `ticketable_id` morph columns; validate before any other ticket code |
| Ticket data model | Form extension before model exists (T2) | Complete migrations and model before touching IncidentForm.vue |
| Ticket data model | Sequential tracking numbers (T3) | Use UUID or random token; never call DocumentNumberService for tracking numbers |
| SMS infrastructure | Sender ID registration (T4) | Register alphanumeric Sender ID on provider account creation day |
| Ticket lifecycle | Status transition bypass (T6) | Enforce allowed transition map server-side in the status update controller |
| Public tracking portal | Sensitive data leaking (T5) | Create `PublicTicketResource` allow-list before any frontend work |
| All ticket UI | Reporter phone PII exposure (T7) | Role-gate phone in every Inertia controller that returns ticket data |
| Tickets index page | N+1 from polymorphic loads (T — performance) | `->load('ticketable')` with morph eager loading; measure queries with Telescope |
| Ticket exports (if added) | Export memory exhaustion (v1.0 #5) | Same chunked query pattern as existing exports |

---

## Sources

**v2.0 sources:**
- Direct inspection of `/app/Services/IncidentService.php`, `/app/Http/Controllers/IncidentController.php`, `/resources/js/components/IncidentForm/` — HIGH confidence
- Semaphore SMS API documentation (semaphore.co/docs) — rate limits, sender ID requirements, TEST message suppression — HIGH confidence
- Vonage Philippines SMS restrictions documentation — Globe/Smart carrier rules — MEDIUM confidence
- IDOR and enumeration attack patterns (PortSwigger Web Security Academy, MDN Web Docs) — HIGH confidence
- Philippine carrier Alphanumeric Sender ID registration enforcement (Q1 2025, multiple provider sources agree) — MEDIUM confidence
- Chicago 311 "black hole" failure pattern (Chicago Sun-Times 2026) — MEDIUM confidence, corroborates government ticketing domain pattern

**v1.0 sources:**
- [Backpack for Laravel: 4 Ways to Prevent Race Conditions](https://backpackforlaravel.com/articles/tutorials/4-ways-to-prevent-race-conditions-in-laravel)
- [Twilio: Prevent Race Conditions in Laravel with Atomic Locks](https://www.twilio.com/en-us/blog/developers/tutorials/prevent-race-conditions-laravel-atomic-locks)
- [PhpSpreadsheet Memory Saving Documentation](https://phpspreadsheet.readthedocs.io/en/latest/topics/memory_saving/)
- [Spatie Activity Log GitHub Issue #639: Performance Impact](https://github.com/spatie/laravel-activitylog/issues/639)
- [Spatie Laravel Permission Documentation v7](https://spatie.be/docs/laravel-permission/v7/introduction)
- [Inertia.js v2 Deferred Props Documentation](https://inertiajs.com/deferred-props)
- [TanStack Table Pagination Guide](https://tanstack.com/table/v8/docs/guide/pagination)
- [Brookings: Challenges and Solutions to Government IT Projects](https://www.brookings.edu/articles/doomed-challenges-and-solutions-to-government-it-projects/)

---

*Pitfalls research for: Government incident ticketing & processing (v2.0 addition to CCTV-MES)*
*Researched: 2026-03-16*
