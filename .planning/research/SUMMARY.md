# Project Research Summary

**Project:** CCTV-MES v2.0 — Incident Ticketing & Processing
**Domain:** Government 311-style incident ticketing layered on an existing Laravel SPA
**Researched:** 2026-03-16
**Confidence:** HIGH

## Executive Summary

CCTV-MES v2.0 converts an existing incident logging system into an actionable ticketing platform. The research is grounded directly in the live v1.0 codebase and validated against reference implementations of government ticketing systems (Philadelphia 311, 8888 PH, Open311). The approach is strictly additive: extend existing services, reuse existing infrastructure, and avoid introducing new dependencies beyond a pluggable SMS notification channel. The existing Laravel 12 + Inertia 2 + Vue 3 stack is entirely sufficient — no frontend packages and at most one composer package (for the chosen SMS provider) are needed.

The recommended architecture builds a polymorphic `Ticket` model that attaches to any of the 7 incident types, with a strict status lifecycle enforced centrally in a `TicketService`, an append-only `TicketStatusHistory` table for audit, and a pluggable SMS driver pattern that lets the real provider be swapped without touching business logic. The public tracking portal is a no-auth Inertia page that exposes only a curated allow-list of fields. All SMS sends are queued — the database queue driver already exists in the project with zero new infrastructure required.

The two overriding risks are security-related: sequential tracking numbers on the public portal create an IDOR vulnerability that would expose PII for every reporter in the system, and the public tracking controller must never pass raw model data as Inertia props. Both risks are avoidable by enforcing a UUID-or-random-token tracking number at schema creation time and defining a `PublicTicketResource` allow-list before any frontend work begins. A third operational risk — Philippine carrier Sender ID registration taking 2–4 weeks — must be treated as a day-one business action the moment an SMS provider account is created, not as a late implementation detail.

---

## Key Findings

### Recommended Stack

The existing stack handles v2.0 without meaningful extension. The only additions are: (a) the composer package for whichever SMS provider is chosen — Semaphore requires no package (a 50-line custom Guzzle driver is cleaner than any available package); Vonage and Twilio have first-party or well-maintained channels — and (b) activating the `database` queue driver already present in the project. No NPM packages are needed. No Redis, Horizon, or WebSocket infrastructure.

**Core technologies:**
- Custom `SemaphoreDriver` (preferred for Philippines) — simple REST API, no viable composer package, build a 50-line Guzzle driver instead of importing a stagnant package
- `laravel/vonage-notification-channel ^3.3` — first-party Laravel SMS channel, Laravel 12 confirmed (v3.3.4, 2026-02-24), use if Vonage is chosen
- `laravel-notification-channels/twilio ^4.1` — 7.5M installs, Laravel 12 confirmed (v4.1.3, 2026-01-13), use if Twilio is chosen
- `database` queue driver — already migrated into the project, zero new infrastructure, sufficient for 14-operator scale
- `SmsDriverInterface` contract — pluggable pattern keeps business logic provider-agnostic regardless of which provider is selected
- UUID v4 or 8-character random base-58 token for tracking numbers — non-sequential, non-enumerable, correct security posture for a public-facing portal

**Do not add:** Redis, Horizon, Pusher/Reverb, any Semaphore composer package (all are abandoned or stagnant as of March 2026), Pinia, hashids/nanoid packages, sequential `DocumentNumberService`-style tracking numbers on the public portal.

### Expected Features

Research against Philadelphia 311, Open311, and 8888 PH confirms the following split. Full dependency graph is in `FEATURES.md`.

**Must have for v2.0 launch (P1):**
- Reporter information fields (name, phone, source type) added to unified incident entry form — entry point for all ticketing features
- Department CRUD (admin-managed, active/inactive) — assignment dropdown cannot be populated without this
- Ticket creation from incident form with auto-generated tracking number — core ticketing concept
- Ticket status lifecycle: Open → Assigned → In Progress → Resolved → Closed — must be complete before the system has operational value
- Ticket assignment by operator (department dropdown) — manual dispatch is correct for 14-operator single-division context
- Responder resolution with required notes (minimum 20 chars) — government accountability record
- Ticket list with server-side status/department/date filtering — operators cannot manage tickets without filtering
- Ticket detail view with status timeline — single source of truth per ticket
- Public tracking portal (unauthenticated, tracking number lookup) — citizen-facing accountability
- Audit trail on all ticket status changes — government compliance (activitylog already installed, no new infrastructure)

**Should have within v2.x (P2, add after v2.0 is proven):**
- Operator-triggered SMS notification at assignment and resolution — add when SMS provider is contracted; `LogSmsDriver` ships in v2.0
- Ticket dashboard widget (open/assigned counts, avg resolution time) — add after 2 weeks of real ticket data exists
- Ticket export (Excel) — add when Division Head requests reporting; follows existing ReportExportService pattern
- Source type breakdown in dashboard — add alongside dashboard widget
- In-progress status update by responder — low cost, high operational visibility

**Defer to v3+ (do not plan for v2.0):**
- Automatic SMS on every status change — operator-triggered is correct; automatic SMS floods are a documented risk
- SLA/deadline enforcement with alerts — requires Philippine holiday calendar logic and alert routing; scope explosion
- Department routing rules — manual assignment is appropriate at current scale
- Public complaint intake form — anonymous public intake creates spam and triage burden without governance controls

**Anti-features confirmed by research (do not build at any phase):**
- Citizen account creation for tracking — unnecessary friction; anonymous tracking number is the correct government model
- Multi-department assignment — complicates status lifecycle; single primary department is the industry norm
- Real-time WebSocket push notifications — unnecessary infrastructure for this deployment size and field-responder workflow

### Architecture Approach

The architecture extends existing services rather than replacing them. `IncidentService::store()` gains a conditional call to `TicketService::createFromIncident()` inside the existing `DB::transaction` — the transaction boundary is preserved, not forked. The `Ticket` model uses Eloquent polymorphic morph (`ticketable_type`/`ticketable_id`) to attach to any of the 7 incident types, matching the pattern already used by `spatie/laravel-medialibrary` and `spatie/laravel-activitylog` in the codebase. Status transitions are centralized in `TicketService::transition()` — controllers never touch `$ticket->status` directly. SMS sends are isolated behind `SmsDriverInterface` and never block ticket operations (all errors are caught, logged to `sms_logs`, and swallowed). The public tracking portal is defined in a separate route group outside all auth middleware.

**Major components:**
1. `Ticket` model + polymorphic morph — attaches to any incident type without schema duplication; owns status, reporter info, assignment, and resolution fields
2. `TicketService` — centralized ticket creation, tracking number generation, and status transition enforcement; calls `SmsNotificationService` after each transition
3. `SmsNotificationService` + `SmsDriverInterface` — pluggable SMS abstraction; `LogSmsDriver` in development, real provider in production; catches all errors, never re-throws
4. `TicketStatusHistory` — append-only, immutable log of every status transition with actor, timestamp, and optional note; feeds the public portal timeline
5. `DepartmentController` (Admin CRUD) — manages the assignment target list; must exist before any ticket assignment is possible
6. `TrackingController` (no-auth) — public read-only lookup; returns only `PublicTicketResource` allow-list fields; lives outside all auth middleware groups
7. `TicketPolicy` — authorizes view/assign/updateStatus/resolve/close per role; follows existing `CctvRequestPolicy` pattern exactly

**Build order is strict** (from ARCHITECTURE.md): Department model → tickets/history/sms_logs migrations + models → SMS driver interface + services → form extension (StoreIncidentRequest + IncidentForm.vue) → TicketController + tickets/Index.vue → TrackingController + public portal → real SMS provider driver.

### Critical Pitfalls

1. **Non-polymorphic ticket schema (T1)** — Design `tickets` with `ticketable_type`/`ticketable_id` morph columns from the first migration. Any nullable FK column pattern (`violation_id`, `accident_id`, etc.) collapses when tickets must attach to all 7 incident types and requires painful mid-milestone refactoring.

2. **Sequential tracking numbers as IDOR vulnerability (T3)** — Tracking numbers following a predictable sequence on the public portal allow anyone to enumerate all tickets and read PII for every reporter in the system. Use UUID v4 or an 8-character random base-58 token. Never reuse the `DocumentNumberService` pattern for tracking numbers — different purpose, different security requirements.

3. **Form extended before the ticket model exists (T2)** — Modifying `IncidentForm.vue` and `StoreIncidentRequest` before the `tickets` migration exists produces a UI that appears complete but has no backend. Build schema → services → form extension, in strict order.

4. **SMS Sender ID registration gap (T4)** — Philippine carriers require pre-registered Alphanumeric Sender IDs (enforcement since Q1 2025). Registration takes 2–4 weeks. Initiate registration on the same day the SMS provider account is created — not after SMS code is working.

5. **Public portal leaking sensitive fields (T5)** — Passing `$ticket->load(...)` or `$ticket->toArray()` directly as Inertia props on the public tracking page exposes reporter phone number, assigned officer name, resolution notes, and internal location data. Create a dedicated `PublicTicketResource` allow-list before writing any frontend tracking page code.

6. **Status transitions not enforced server-side (T6)** — UI button visibility is not sufficient. A direct PATCH request can bypass the lifecycle entirely. Enforce the allowed transition graph in `TicketService::transition()` and return 422 for invalid transitions.

7. **Reporter phone PII accessible to all roles (T7)** — `reporter_contact` must be conditionally included in Inertia props based on role. Enforcer and Viewer roles must receive `null` for this field in every controller that returns ticket data.

---

## Implications for Roadmap

Six phases are suggested for v2.0. The ordering is dictated by hard schema dependencies (department FK before ticket FK), the data-before-UI principle (migrations and services before form extension), and a security-first approach (allow-list defined before public portal frontend work begins).

### Phase 1: Department Admin CRUD

**Rationale:** The `departments` table has a hard foreign key from `tickets.department_id`. It must exist before any ticket migration can run. It is also the simplest discrete deliverable — admin CRUD for a single model — making it the right confidence-builder to open v2.0.
**Delivers:** Admin-managed list of assignable departments (name, contact number, active/inactive). Follows the standard admin CRUD DataTable pattern from v1.0.
**Addresses:** "Department/responder CRUD" (P1 from FEATURES.md)
**Avoids:** Schema dependency failures on the tickets migration
**Research flag:** Standard pattern — direct reuse of existing admin CRUD modules. No phase research needed.

### Phase 2: Ticket Data Model and Core Service Layer

**Rationale:** The entire ticketing feature set depends on the schema being correct. Build all new tables (`tickets`, `ticket_status_history`, `sms_logs`), all new models, the `TicketStatus` enum, the `SmsDriverInterface` + `LogSmsDriver`, and the `TicketService` (creation + transition logic) before touching any UI. This is the highest-risk phase — getting the polymorphic schema, the tracking number format, and the status transition graph correct here prevents cascading rework across every subsequent phase.
**Delivers:** Complete backend data layer. Ticket creation can be exercised via tests. Tracking numbers are random tokens with a unique index. Status transitions are enforced with a 422 on invalid transitions. SMS sends are logged via the log driver.
**Addresses:** T1 (polymorphic schema), T2 (model before form), T3 (secure tracking numbers), T6 (server-side transition enforcement)
**Avoids:** All three data-layer pitfalls (T1, T2, T3) — they must be addressed here or they become structural debt that affects all subsequent phases
**Research flag:** No phase research needed — architecture is fully specified in ARCHITECTURE.md with exact schema, patterns, and build order.

### Phase 3: Incident Form Extension (Reporter Fields)

**Rationale:** With the ticket model and `TicketService` proven, the form extension is a safe, isolated change. Adds optional step 5 (reporter name, phone, source type) to the existing 5-step wizard. `IncidentService::store()` gains the conditional `TicketService::createFromIncident()` call inside the existing transaction.
**Delivers:** Operators can create tickets at incident entry time. Tracking numbers appear in the success flash message. End-to-end incident-to-ticket creation is verified by feature tests.
**Addresses:** "Reporter information capture" and "Ticket creation from incident records" (P1 from FEATURES.md)
**Avoids:** T2 (form changed only after model exists and service is verified)
**Research flag:** No phase research needed — `StoreIncidentRequest` additions and `IncidentService` extension are fully specified in ARCHITECTURE.md.

### Phase 4: Ticket Management (Authenticated Operator UI)

**Rationale:** With tickets being created, operators need to manage them. This phase builds the ticket queue, assignment workflow, status progression, and resolution. The `TicketPolicy`, `TicketController`, and `tickets/Index.vue` plus the detail page are the core of the ticketing system's operational value.
**Delivers:** Operators can view the ticket queue with server-side filtering, assign to departments, update status, and resolve with required notes. Ticket detail view shows the full status timeline. Role-based access enforced. Reporter phone gated by role in all Inertia props.
**Addresses:** Ticket assignment, status lifecycle, responder resolution, ticket list filtering, ticket detail view, audit trail (all P1 from FEATURES.md)
**Avoids:** T6 (transition enforcement in service layer), T7 (reporter phone conditionally excluded from props for Enforcer and Viewer roles)
**Research flag:** No phase research needed — `TicketPolicy` pattern follows `CctvRequestPolicy` exactly; controller and DataTable patterns follow existing module conventions.

### Phase 5: Public Tracking Portal

**Rationale:** Built after the authenticated flow is proven so the data model is validated before exposing a public read-only surface. The `PublicTicketResource` allow-list must be designed before any Vue code is written for this phase.
**Delivers:** Unauthenticated `/track` page where reporters enter their tracking number and see: incident category, date reported, current status label, and last update date. No PII exposed. No sensitive operational data exposed. Accessible from an incognito browser with no session.
**Addresses:** "Public tracking portal" (P1 from FEATURES.md)
**Avoids:** T3 (random tracking numbers confirmed non-enumerable), T5 (PublicTicketResource allow-list enforced before any frontend code is written)
**Research flag:** No phase research needed — the allowed/excluded field list, route placement outside auth middleware, and GuestLayout reuse are all specified in ARCHITECTURE.md and PITFALLS.md.

### Phase 6: SMS Notification Infrastructure

**Rationale:** Built last because `LogSmsDriver` unblocks all prior phases — ticket operations work through phases 1–5 without a real SMS provider. The real driver swap is a single binding change in `AppServiceProvider`. Sender ID registration must be initiated the moment the provider is contracted, even if code work for this phase starts later.
**Delivers:** Operator-triggered SMS to reporter on assignment and resolution. `SmsLog` audit table in admin panel. Real provider driver (Semaphore, Vonage, or Twilio) active in production.
**Addresses:** "SMS notification to reporter" (P2 from FEATURES.md)
**Avoids:** T4 (Sender ID registration initiated on day one of this phase, not at the end)
**Research flag:** Needs lightweight research on carrier registration process for the specific provider chosen. Provider selection may not be finalized before planning begins — the `LogSmsDriver` pattern ensures this does not block phases 1–5.

### Phase Ordering Rationale

- Departments before tickets: hard FK constraint makes this a binary dependency, not a preference.
- Data layer before form extension: the data-before-UI principle is enforced by pitfall T2 and confirmed by ARCHITECTURE.md's explicit build order.
- Authenticated ticket UI before public portal: easier to verify the data model is correct with full admin control before exposing read-only public access.
- SMS last: `LogSmsDriver` unblocks everything; real provider is a config swap; Philippine carrier registration timeline is outside engineering control and must not gate other phases.

### Research Flags

Phases needing deeper research during planning:
- **Phase 6 (SMS):** Provider-specific carrier registration process and timeline for the Philippines. Semaphore sender ID registration flow differs from Vonage/Twilio. Research once provider is chosen — do not begin this phase without knowing which provider the city IT team will contract.

Phases with standard patterns (skip research-phase):
- **Phase 1 (Departments):** Direct reuse of existing admin CRUD pattern. No novel decisions.
- **Phase 2 (Data Model):** Schema and patterns fully specified in ARCHITECTURE.md. No unknowns.
- **Phase 3 (Form Extension):** Fully specified in ARCHITECTURE.md. StoreIncidentRequest and IncidentService patterns are established in v1.0.
- **Phase 4 (Ticket Management):** Direct application of existing Policy, Controller, and DataTable patterns.
- **Phase 5 (Public Portal):** Route isolation, GuestLayout reuse, and allow-list pattern are fully specified.

---

## Confidence Assessment

| Area | Confidence | Notes |
|------|------------|-------|
| Stack | HIGH | Based on direct codebase inspection and official Packagist/Laravel docs. Provider selection is TBD but the pluggable driver pattern means this does not affect confidence in the approach. |
| Features | HIGH | Core lifecycle features corroborated by Philadelphia 311, Open311 standard, and 8888 PH. Philippine government context informs anti-features. P1/P2/v3+ split is well-reasoned and matches domain norms. |
| Architecture | HIGH | Based on direct inspection of v1.0 codebase — actual controller, service, FormRequest, and migration files. No guesswork about existing patterns. The v2.0 additions extend established patterns rather than introducing new ones. |
| Pitfalls | HIGH | v2.0 pitfalls derived from codebase inspection and domain research. v1.0 pitfalls already resolved and retained for context. SMS Sender ID registration timeline sourced from multiple provider docs with medium-confidence on exact duration. |

**Overall confidence:** HIGH

### Gaps to Address

- **SMS provider selection:** Provider is marked TBD in PROJECT.md. The pluggable driver pattern means no code depends on this choice, but Sender ID registration (Phase 6) cannot start until the provider account exists. This is a non-engineering dependency to resolve before Phase 6 planning begins.
- **Semaphore Sender ID registration timeline:** Research indicates 2–4 weeks for carrier approval in the Philippines, but exact timelines vary by carrier load. If Phase 6 has a hard go-live date, the registration must be initiated at least 4 weeks before that date as a buffer.
- **Resolution notes minimum length:** Research recommends a minimum of 20 characters to prevent boilerplate submissions. Validate this threshold with the Division Head before implementation in Phase 4.
- **Ticket detail access for Enforcer role:** The policy table allows Enforcers to `view` tickets where they are `assigned_to`. It is unclear from PROJECT.md whether Enforcers should see all tickets in the queue or only their own assigned tickets. Clarify before Phase 4 implementation to avoid reopening the policy.

---

## Sources

### Primary (HIGH confidence)
- Direct codebase inspection: `app/Services/IncidentService.php`, `DocumentNumberService.php`, `app/Http/Controllers/IncidentController.php`, `app/Policies/CctvRequestPolicy.php`, `routes/web.php`, `database/migrations/`, `resources/js/components/IncidentForm/` — architecture patterns and integration points
- [laravel/vonage-notification-channel on Packagist](https://packagist.org/packages/laravel/vonage-notification-channel) — v3.3.4, Laravel 8–13, confirmed 2026-02-24
- [laravel-notification-channels/twilio on Packagist](https://packagist.org/packages/laravel-notification-channels/twilio) — v4.1.3, Laravel 11–12, 7.5M installs, confirmed 2026-01-13
- [Laravel 12.x Notifications docs](https://laravel.com/docs/12.x/notifications) — custom channel registration, ShouldQueue integration
- [Laravel 12.x Queues docs](https://laravel.com/docs/12.x/queues) — database queue driver, after_commit behavior
- [Semaphore API docs](https://semaphore.co/docs) — REST endpoint, Sender ID requirements, rate limits (120 req/min), TEST message suppression
- [Open311 GeoReport v2 Standard](https://wiki.open311.org/GeoReport_v2/) — status lifecycle standard (open, in_progress, closed)
- IDOR and enumeration attack patterns — PortSwigger Web Security Academy, MDN Web Docs

### Secondary (MEDIUM confidence)
- [Philadelphia 311 — Track a Service Request](https://www.phila.gov/services/property-lots-housing/track-a-service-request-with-311/) — public portal design and anonymous tracking reference
- [8888 Philippines Citizens' Complaint Center](https://www.opengovpartnership.org/members/philippines/commitments/PH0047/) — Philippine government complaint system context
- Philippine carrier Alphanumeric Sender ID registration enforcement (Q1 2025) — multiple provider sources agree on requirement; exact timelines vary
- [Vonage Philippines SMS restrictions documentation](https://developer.vonage.com/) — Globe/Smart carrier rules for alphanumeric sender IDs

### Tertiary (LOW confidence)
- Chicago 311 "black hole" failure pattern (Chicago Sun-Times 2026) — government ticketing anti-pattern; corroborates operator-triggered vs auto SMS recommendation

---

*Research completed: 2026-03-16*
*Ready for roadmap: yes*
