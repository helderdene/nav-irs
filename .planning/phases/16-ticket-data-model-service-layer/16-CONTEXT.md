# Phase 16: Ticket Data Model & Service Layer - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Complete backend data layer for ticketing — schema, models, TicketService, TrackingNumberService, pluggable SmsService with LogSmsDriver, and status history — all verified by feature tests. No UI work in this phase.

</domain>

<decisions>
## Implementation Decisions

### Tracking Number Format
- Format: `NVT-XXXXXX` — hardcoded "NVT" prefix + hyphen + 6 alphanumeric characters
- Character set: A-Z 0-9, excluding ambiguous characters (I, O, 0, 1)
- Prefix is hardcoded, not configurable — single-city system
- Uniqueness: retry loop (up to 5 attempts) with DB unique constraint as fallback
- ~2 billion combinations — more than sufficient for ticket volume

### Status Transition Rules
- Strict state machine — TicketService enforces allowed transitions, returns 422 for invalid ones
- Allowed forward transitions only:
  - Open → Assigned
  - Assigned → In Progress
  - In Progress → Resolved
  - Resolved → Closed
- No backward transitions (no reopen, no unassign)
- No admin override — everyone follows the same rules
- Assigning a department auto-transitions status from Open → Assigned (single action for operators)
- Resolving requires resolution notes (mandatory, not optional) — government accountability

### Ticket Model Fields
- Polymorphic morph: `ticketable_type` + `ticketable_id` linking to any of the 7 incident models
- Reporter info: `reporter_name` (varchar, nullable), `reporter_phone` (varchar(20), nullable), `source_type` (enum: cctv, public, responder, barangay — required)
- No priority field — operators triage by status and date at this scale
- Denormalized timestamps: `assigned_at`, `resolved_at`, `closed_at` (all datetime nullable) for dashboard metrics without joins
- `resolution_notes` (text, nullable) on the ticket itself for quick access — also captured in status history entry
- `department_id` FK to departments table (nullable, set on assignment)
- `tracking_number` unique indexed column
- `status` enum column

### Status History
- Separate `ticket_status_history` table with: ticket_id FK, from_status, to_status, note (text nullable), changed_by (user_id FK), created_at
- Every transition recorded — satisfies TKTC-04 audit trail requirement
- Also logged via spatie/laravel-activitylog for consistency with existing audit patterns

### SMS Driver Interface
- Custom `SmsService` with `SmsDriverInterface` — not Laravel Notifications
- `LogSmsDriver` for development — logs via Log facade
- Bound in `AppServiceProvider`, driver selected via `config/sms.php` + `SMS_DRIVER` env var
- Database `sms_logs` table for send history: ticket_id FK, phone, message, status (queued/sent/failed), error_message (nullable), sent_at (nullable), created_at
- Synchronous sends for now — refactor to queued job in Phase 20 when real provider is added
- SmsService creates SmsLog record and delegates to driver

### Claude's Discretion
- Exact SmsResult value object design
- TicketService method signatures and internal organization
- Migration column ordering and index strategy
- Factory state definitions for testing scenarios
- Enum implementation (PHP 8.1 backed enum vs string constants)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing service patterns
- `app/Services/IncidentService.php` — Established service pattern with typeMap, DB::transaction, and model creation. TicketService should follow similar conventions.
- `app/Services/DocumentNumberService.php` — Number generation pattern (TrackingNumberService is intentionally different — random token, not sequential)

### Existing model patterns
- `app/Models/Department.php` — Recently created model with SoftDeletes, LogsActivity, HasFactory. Reference for trait usage and activity logging.
- `app/Models/Violation.php` — Example of an incident model that tickets will morph to

### Architecture
- `.planning/codebase/ARCHITECTURE.md` — System architecture, data flow, key abstractions
- `.planning/codebase/CONVENTIONS.md` — Code conventions, naming patterns, testing patterns

### Requirements
- `.planning/REQUIREMENTS.md` — TKTC-02 (tracking number), TKTC-03 (lifecycle), TKTC-04 (audit trail), NOTF-02 (pluggable SMS driver)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `IncidentService`: Service pattern with typeMap for 7 incident types — TicketService will follow similar structure
- `DocumentNumberService`: Number generation pattern (different approach for tracking numbers, but same service registration pattern)
- `spatie/laravel-activitylog`: Already used on all models via `LogsActivity` trait — ticket and status history should use it too
- `Department` model: FK target for ticket assignment, already has `is_active` scope

### Established Patterns
- Services registered in AppServiceProvider with constructor injection
- Models use `HasFactory`, `SoftDeletes`, `LogsActivity` traits
- Form Requests for all controller validation
- Feature tests using Pest with factory states
- Enums: No existing PHP enum usage in codebase — Claude decides implementation

### Integration Points
- `IncidentService::store()` — Phase 17 will modify this to optionally create a ticket after incident creation
- `departments` table — tickets.department_id FK references this table (Phase 15 output)
- All 7 incident models — ticketable morph targets (CctvRequest, Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident)

</code_context>

<specifics>
## Specific Ideas

No specific requirements — follow existing service and model patterns in the codebase.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 16-ticket-data-model-service-layer*
*Context gathered: 2026-03-16*
