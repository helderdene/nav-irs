# Feature Research

**Domain:** Government Incident Ticketing & Processing (311-style, appended to CCTV-MES)
**Researched:** 2026-03-16
**Confidence:** HIGH (core lifecycle/workflow), MEDIUM (SMS/public portal specifics)

---

## Context: What Already Exists

v1.0 delivered all 7 incident monitoring modules, unified incident entry form, analytics dashboard,
4-role RBAC, and mobile card views. This research covers ONLY the new ticketing layer added in v2.0:
converting incident records into trackable tickets, assigning them to departments, managing lifecycle,
notifying reporters via SMS, and exposing a public lookup portal.

---

## Feature Landscape

### Table Stakes (Users Expect These)

Features that any credible government ticketing system must have. Missing these makes the system feel
incomplete compared to systems like Philadelphia 311, Open311-compliant platforms, and even basic
help desk tools.

| Feature | Why Expected | Complexity | Notes |
|---------|--------------|------------|-------|
| **Ticket creation from incident records** | Every government ticketing system converts a report into a tracked item with a unique reference. Without this, incidents remain unactionable records. | MEDIUM | Extend existing incident records. A ticket is not a separate entity -- it is a set of fields added to an incident: source, reporter info, tracking number, status, assignee, timestamps. Avoid a separate `tickets` table if a join table or added columns achieve the same result cleanly. |
| **Unique tracking number per ticket** | Citizens and operators alike expect a reference number to look up any specific report. Standard in every 311 and help desk system. | LOW | Auto-generated on ticket creation. Format: `TKT-YYYYMMDD-NNNN` or similar. Must be human-readable and short enough to communicate verbally or via SMS. Store in DB with unique constraint. |
| **Ticket status lifecycle** | The core value of a ticketing system is moving a report through defined states to resolution. Open-ended records with no status are just logs. | MEDIUM | States: Open → Assigned → In Progress → Resolved → Closed. Each transition must be authorized (operator assigns, responder resolves, operator or admin closes). Record timestamps for each transition. Status must be visually distinct (color-coded badges matching existing design system). |
| **Department/responder CRUD** | Tickets must be assignable to a defined set of departments. Without a managed list, operators invent ad-hoc names and reporting becomes inconsistent. | LOW | Admin-only CRUD. Departments are the assignment targets (e.g., Barangay Tanod, CTPMO, City Engineering). A department has a name, optional contact info, and active/inactive status. Active departments appear in assignment dropdowns; inactive ones are hidden but preserved for historical records. |
| **Ticket assignment by operator** | In every government ticketing system, a dispatcher (operator) decides who handles the report. Auto-assignment without operator judgment is unsuitable for the CCTV Division's workflow -- operators know responder availability. | LOW | Operator selects department from dropdown on ticket detail page. Assignment triggers status change from Open → Assigned. Only operators and admins can assign. |
| **Responder resolution with notes** | Assigned personnel must be able to close their end of a ticket with documented outcome. Resolution notes are the audit record of what was done. | MEDIUM | Assigned department/responder updates status to Resolved with a required resolution note (text, min 20 chars). Optionally attaches a follow-up photo. Status transitions: In Progress → Resolved → (operator reviews) → Closed. |
| **Reporter information capture** | To notify reporters and enable public tracking, reporter details must be collected at ticket creation. This is missing from the current 7-module entry form. | MEDIUM | Extend the unified incident entry form (or add a separate optional "ticket" step) to collect: reporter name, phone number, source type (CCTV operator, public complaint, responder report, barangay personnel). Phone number is required only when SMS notification is desired. |
| **Ticket detail view** | Operators and responders need a single page showing all ticket information, timeline of status changes, assignment history, and resolution notes. | MEDIUM | Standard ticketing pattern. Timeline component showing each status transition with user, timestamp, and optional note. Reuse existing card/panel design patterns from v1.0. |
| **Ticket list with filtering** | Operators manage many tickets simultaneously and need to filter by status, assigned department, date range, incident type. Missing filtering = operators cannot find their tickets. | MEDIUM | Extend existing DataTable component (TanStack Table, already built). Filter bar needs: status dropdown, department dropdown, date range, incident type dropdown. Server-side filtering via Eloquent scopes. |
| **Ticket history / audit trail** | Government accountability requires a full record of who changed what and when on every ticket. | LOW | spatie/laravel-activitylog already installed. Register Ticket model (or incident ticketing fields) for activity logging. No extra infrastructure needed. |

### Differentiators (Competitive Advantage)

Features that distinguish this system from a basic manual workflow or a generic help desk.
Not required on day one, but high value for Navotas specifically.

| Feature | Value Proposition | Complexity | Notes |
|---------|-------------------|------------|-------|
| **SMS notification to reporter** | Most Philippine government ticketing systems rely on callbacks or in-person follow-up. Automated SMS on status change closes the feedback loop with citizens instantly — a significant trust-builder. | HIGH | Pluggable driver pattern: define an `SmsDriver` interface with a `send(string $to, string $message): bool` method. Implement at minimum: a `NullDriver` (logs only, for dev/test) and one real provider (Semaphore, Vonage, or Globe Labs -- all have Philippine coverage). Operator manually triggers SMS from the ticket detail page; system does not send automatically on every transition (avoids accidental SMS floods). |
| **Public tracking portal (no auth)** | Citizens who report issues can check status without creating an account. This is the standard in Philadelphia 311, NYC 311, and 8888 PH. Missing this means reporters must call the CCTV Division to check status — wasted staff time. | MEDIUM | Unauthenticated page at `/track` (or `/public/track`). Visitor enters tracking number, system shows: incident type, date reported, current status, last updated date. Does NOT show sensitive details (operator name, internal notes, barangay-level data beyond what reporter already provided). No personal data exposed. |
| **Source type classification** | Tracking whether tickets originate from CCTV footage, public reports, responder calls, or barangay personnel enables the Division Head to understand the complaint intake mix and adjust staffing. | LOW | Add `source_type` enum: `cctv_operator`, `public_complaint`, `responder_report`, `barangay_personnel`. Captured at ticket creation, shown in filters and dashboard. Low complexity, high analytical value. |
| **Ticket dashboard widget** | The existing analytics dashboard shows incident counts but nothing about resolution performance. A ticket summary widget (open/assigned/in-progress counts, average resolution time) gives the Division Head operational visibility. | MEDIUM | Extend DashboardController with ticket aggregate queries. Widget cards: total open, total assigned, avg time to assign (hours), avg time to resolve (days). Keep it simple — avoid complex SLA calculations in v2.0. |
| **Department performance view** | If multiple departments handle tickets, comparing resolution rates and times reveals bottlenecks. Useful for the Division Head in inter-department coordination meetings. | MEDIUM | Admin-only table: department name, tickets assigned, tickets resolved, avg resolution time. Calculated on-demand (no caching needed at current scale). |
| **Ticket export (Excel)** | Division Head reports upward to city hall. A filtered Excel export of tickets (with status, department, resolution notes) enables the same reporting workflow already established for incidents in v1.0. | LOW | Reuse ReportExportService pattern. Add a TicketExport class using PhpSpreadsheet. Respects active filters. |
| **In-progress status update by responder** | Allowing responders to mark a ticket "In Progress" (without yet resolving it) provides operators real-time visibility into active work. Avoids the assumption that Assigned = being worked on right now. | LOW | Optional status transition: Assigned → In Progress (responder action, no note required). Cheap to add alongside the Resolved transition. |

### Anti-Features (Commonly Requested, Often Problematic)

Features that government stakeholders frequently request but which create more problems than they solve
in this specific context.

| Feature | Why Requested | Why Problematic | Alternative |
|---------|---------------|-----------------|-------------|
| **Automatic SMS on every status change** | "Reporters should be notified automatically at every step." | Automatic SMS floods reporters with low-value updates (e.g., "ticket assigned" before any work begins). Philippine SMS costs are per-message. No consent mechanism exists for unsolicited government SMS. Risk: frustrated citizens, carrier blocks. | Operator-triggered SMS from ticket detail page. Operator reviews the status, composes or selects a message template, and sends manually. This keeps humans accountable for outbound communications. |
| **Citizen account creation for tracking** | "Reporters should have an account to track all their tickets." | Account creation adds registration friction, password management, email verification, and account recovery -- all for a user who may only ever submit one ticket. Government systems (Philadelphia 311, 8888 PH) explicitly avoid mandatory accounts. | Anonymous tracking via unique tracking number entered on a public portal. No account required. Tracking number communicated via SMS or printed on acknowledgment. |
| **Auto-assignment routing by rules** | "Assign tickets automatically based on incident type." | The CCTV Division has 7 incident types, each potentially routable to different departments. Building routing rules requires a rules engine, maintenance by admin users who may not be technical, and edge case handling (what if the target department is inactive?). For 14 operators in a single division, manual assignment is faster and more accountable. | Manual assignment by operator. Simple department dropdown. Operators know who to call. Add routing rules in v3 only if ticket volume justifies it. |
| **Ticket templates / canned responses** | "Pre-fill common resolution notes." | Canned responses reduce the quality and specificity of resolution documentation. Government records require specific documentation of actual actions taken, not templated phrases. Risk: audit/legal exposure if resolution notes are clearly boilerplate. | Provide placeholder hint text in the resolution note field that prompts specific documentation (e.g., "Describe the action taken, time of response, and outcome"). |
| **SLA / deadline enforcement with alerts** | "Flag tickets that haven't been resolved within X hours." | SLA enforcement requires configuring time thresholds per department and incident type, sending alert notifications (to whom? via what channel?), and handling exceptions (weekends, public holidays, force majeure). Philippine LGU holiday calendars are complex. For v2.0, this is scope explosion. | Show ticket age prominently in the ticket list (e.g., "3 days old" in red if over 48h). Operators see urgency at a glance. Add formal SLA enforcement in v3 if demanded by city management. |
| **Public complaint submission form** | "Let citizens submit new complaints through the portal." | A public submission form creates an anonymous intake channel that the CCTV Division must triage, validate, and assign without knowing if the report is legitimate. Risk: spam, duplicate reports, reports outside the Division's jurisdiction. Current intake is through defined channels (CCTV operators, responders, barangay). | Keep intake operator-driven (logged by operators through the existing unified form, with source type = "public complaint"). Operators receive complaints via phone/in-person/barangay relay and log them. No anonymous web submission in v2.0. |
| **Real-time push notifications (WebSocket)** | "Notify responders instantly when a ticket is assigned to them." | Responders (CTPMO enforcers) are field personnel who may be in low-connectivity areas. WebSocket infrastructure (Redis + Soketi/Pusher) adds complexity to the stack. Responder notification is already handled by the operator calling them directly in the CCTV Division workflow. | SMS notification to responder on assignment (same SMS driver used for reporter notification). Optional, manual, operator-triggered. No WebSocket infrastructure needed. |
| **Multi-department assignment (CC/BCC)** | "Some tickets need multiple departments." | Multi-department assignment complicates the status lifecycle (who marks it resolved? all departments? any?). Tracking partial resolutions creates ambiguity in reporting. Most 311-style systems assign to exactly one primary department. | Single primary department assignment. Operator adds internal notes for coordination if multiple departments are involved. |

---

## Feature Dependencies

```
[Reporter Information Fields]
    └──required by──> [Ticket Creation]
                          └──required by──> [Tracking Number Generation]
                          └──required by──> [Public Tracking Portal]
                          └──required by──> [Ticket Status Lifecycle]
                                                └──required by──> [SMS Notification]
                                                └──required by──> [Ticket Assignment]
                                                                      └──required by──> [Department CRUD]
                                                └──required by──> [Responder Resolution]

[Ticket Status Lifecycle]
    └──enhances──> [Ticket History / Audit Trail] (already built via activitylog)

[Department CRUD]
    └──required by──> [Ticket Assignment]
    └──enhances──> [Department Performance View]

[SMS Notification]
    └──requires──> [SMS Driver Interface + at least one real provider]
    └──enhances──> [Public Tracking Portal] (tracking number delivered via SMS)

[Ticket Export]
    └──requires──> [Ticket Status Lifecycle] (data must exist before export is useful)
    └──extends──> [Existing ReportExportService]

[Ticket Dashboard Widget]
    └──requires──> [Ticket Status Lifecycle] (aggregates need live ticket data)
    └──extends──> [Existing DashboardController]
```

### Dependency Notes

- **Reporter info before ticket creation:** The unified incident entry form must capture reporter name, phone, and source type before a ticket can be created. This form extension is the entry point for the entire ticketing feature set.
- **Department CRUD before assignment:** The assignment dropdown cannot be populated without a managed department list. Department CRUD must be built first, even if just seeded initially.
- **Status lifecycle before everything else:** SMS, public portal, and export all depend on ticket status being meaningful. Build the lifecycle state machine first.
- **SMS driver interface before any provider:** Coding against an interface allows the NullDriver to be used in testing and development without a real SMS account. Real provider (Semaphore/Vonage) plugged in at deploy time.
- **Public portal is output-only:** The portal has no dependencies on SMS -- it reads tracking number + status. It can be built independently once tickets exist in the DB.

---

## MVP Definition

### Launch With (v2.0)

Minimum to convert the CCTV-MES from an incident log into an actionable ticketing system.

- [ ] Reporter info fields added to unified incident entry form (name, phone, source type) — entry point for all ticketing features
- [ ] Department CRUD (admin-managed, active/inactive) — required for assignment
- [ ] Ticket creation from incident form (tracking number generated, status = Open) — core ticketing concept
- [ ] Ticket status lifecycle: Open → Assigned → In Progress → Resolved → Closed — must be complete for system to be useful
- [ ] Ticket assignment by operator (department dropdown) — dispatcher workflow
- [ ] Responder resolution with required notes — accountability for outcome
- [ ] Ticket list with status/department/date filtering — operators cannot manage tickets without filtering
- [ ] Ticket detail view with status timeline — single source of truth per ticket
- [ ] Public tracking portal (unauthenticated, tracking number lookup) — citizen-facing accountability
- [ ] Audit trail on all ticket status changes — government compliance (already provided by activitylog)

### Add After Validation (v2.x)

Features to add once the core ticketing workflow is proven with real operators.

- [ ] SMS notification (operator-triggered, at assignment and resolution) — add when a real SMS provider is contracted; NullDriver ships in v2.0
- [ ] Ticket dashboard widget — add after 2 weeks of ticket data exists to show meaningful numbers
- [ ] Ticket export (Excel) — add when Division Head requests reporting
- [ ] Source type breakdown in dashboard — add alongside ticket dashboard widget
- [ ] Department performance view — add when Division Head needs inter-department reporting

### Future Consideration (v3+)

Features to defer until ticketing workflow is the established norm.

- [ ] SMS auto-triggers on status change — assess after manual SMS proves useful
- [ ] Ticket SLA / age alerting — add when city management formalizes response time requirements
- [ ] Department routing rules — add if ticket volume exceeds manual assignment practicality
- [ ] Public complaint intake form — add only if the Division Head decides to open a public intake channel

---

## Feature Prioritization Matrix

| Feature | User Value | Implementation Cost | Priority |
|---------|------------|---------------------|----------|
| Reporter info fields (form extension) | HIGH | MEDIUM | P1 |
| Department CRUD | HIGH | LOW | P1 |
| Ticket creation + tracking number | HIGH | MEDIUM | P1 |
| Ticket status lifecycle | HIGH | MEDIUM | P1 |
| Ticket assignment by operator | HIGH | LOW | P1 |
| Responder resolution with notes | HIGH | LOW | P1 |
| Ticket list with filtering | HIGH | MEDIUM | P1 |
| Ticket detail view + timeline | HIGH | MEDIUM | P1 |
| Public tracking portal | HIGH | MEDIUM | P1 |
| Audit trail on ticket changes | HIGH | LOW | P1 (activitylog already installed) |
| SMS notification (operator-triggered) | MEDIUM | HIGH | P2 |
| Ticket dashboard widget | MEDIUM | MEDIUM | P2 |
| Ticket export (Excel) | MEDIUM | LOW | P2 |
| Source type dashboard breakdown | LOW | LOW | P2 |
| Department performance view | LOW | MEDIUM | P3 |
| In-progress status update by responder | LOW | LOW | P2 |

**Priority key:**
- P1: Must have for v2.0 launch — ticketing system cannot function without these
- P2: Should have within v2.x — meaningfully improves operational value, add once P1 stable
- P3: Nice to have — add based on Division Head request

---

## Competitor Feature Analysis

The relevant comparisons are not commercial competitors but reference implementations of government
ticketing systems. These inform what operators and city officials will expect.

| Feature | Philadelphia 311 | 8888 PH Citizens' Complaint | Open311 Standard | CCTV-MES v2.0 Approach |
|---------|-------------------|---------------------------|-----------------|------------------------|
| Ticket creation | Web form, phone, app | Web form, phone, SMS, social media | API-driven from any channel | Operator-logged via existing incident form, source type recorded |
| Tracking number | System-generated reference | Confirmation number sent to reporter | Service request ID | Auto-generated `TKT-YYYYMMDD-NNNN`, communicated via SMS |
| Status lifecycle | Open → In Progress → Closed | Filed → Under Review → Resolved | Open → In Progress → Closed | Open → Assigned → In Progress → Resolved → Closed (adds explicit assignment step for operator accountability) |
| Assignment | Auto-routed by service type to department | Routed to relevant agency | Automatic or manual | Manual by operator — appropriate for CCTV Division's 14-operator single-division context |
| Public lookup | Tracking number + email lookup, no account required | Reference number lookup at 8888.gov.ph | Status endpoint in GeoReport v2 | Unauthenticated `/track` page, tracking number only |
| Reporter notification | Email on status change | SMS or email | Varies by implementation | Operator-triggered SMS (not automatic), avoids SMS floods |
| Citizen intake | Public web form, phone | Multiple channels | Multiple channels | Operator-logged only (no public intake form in v2.0) |
| Department routing | Automatic rule-based | Agency-level routing | Automatic | Manual assignment dropdown |
| Resolution notes | Internal only | Agency fills resolution | Varies | Required text field, minimum 20 chars, stored permanently |
| Audit trail | Internal system logs | Government audit requirements | Varies | spatie/laravel-activitylog, all transitions logged |

---

## Sources

- [Philadelphia 311 — Track a Service Request](https://www.phila.gov/services/property-lots-housing/track-a-service-request-with-311/) — public lookup portal design reference
- [Open311 GeoReport v2 Standard](https://wiki.open311.org/GeoReport_v2/) — service request lifecycle standard (open, in_progress, closed)
- [8888 Philippines Citizens' Complaint Center](https://www.opengovpartnership.org/members/philippines/commitments/PH0047/) — Philippine government complaint system context
- [my311.ph](https://my311.ph/) — local Philippine 311 implementation patterns
- [OpenGov 311 Request Management](https://opengov.com/products/government-app-library/311-request-management/) — department routing and tracking features
- [Citizenserve 311 Request Tracking](https://www.citizenserve.com/request-tracking-software/311-request-tracking/) — public lookup and tracking number patterns
- [GOGov Mass Citizen Notifications](https://www.gogovapps.com/notifications) — government SMS notification patterns
- [Atlassian Incident Management Lifecycle](https://www.atlassian.com/incident-management) — status lifecycle and resolution note best practices
- [Invgate Ticketing System Guide](https://blog.invgate.com/ticketing-system) — table stakes feature baseline for 2026
- [GovPilot Complaint Management](https://www.govpilot.com/blog/complaint-management-software-guide-how-to-improve-citizen-engagement) — why citizen tracking fails without proper software
- [Navotas CCTV-MES PROJECT.md](.planning/PROJECT.md) — validated requirements for v2.0 milestone

---
*Feature research for: Government Incident Ticketing & Processing (v2.0 milestone)*
*Researched: 2026-03-16*
