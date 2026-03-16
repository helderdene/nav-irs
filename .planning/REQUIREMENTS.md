# Requirements: CCTV-MES v2.0 Incident Ticketing & Processing

**Defined:** 2026-03-16
**Core Value:** Incident reports become actionable tickets tracked from report to resolution, with SMS notifications and public tracking.

## v2.0 Requirements

Requirements for v2.0 milestone. Each maps to roadmap phases.

### Ticket Core

- [x] **TKTC-01**: Operator can capture reporter info (name, phone, source type) when creating an incident
- [x] **TKTC-02**: System generates a unique tracking number when an incident becomes a ticket
- [x] **TKTC-03**: Ticket progresses through lifecycle: Open → Assigned → In Progress → Resolved → Closed
- [x] **TKTC-04**: All ticket status changes are logged in the audit trail with user, timestamp, and notes

### Assignment & Resolution

- [x] **ASGN-01**: Admin can create, edit, activate/deactivate departments via CRUD interface
- [x] **ASGN-02**: Operator can assign a ticket to a department from dropdown
- [x] **ASGN-03**: Assigned responder can update ticket status to In Progress
- [x] **ASGN-04**: Assigned responder can resolve a ticket with required resolution notes
- [x] **ASGN-05**: Admin can view department performance (tickets assigned/resolved, avg resolution time)

### Ticket UI

- [x] **TKUI-01**: Operator can view ticket list with filtering by status, department, date range, and incident type
- [x] **TKUI-02**: Operator can view ticket detail page with full info and status change timeline
- [x] **TKUI-03**: Operator can export filtered ticket list to Excel
- [x] **TKUI-04**: Dashboard shows ticket summary widget (open/assigned/in-progress counts, avg resolution time)

### Public Portal

- [x] **PRTL-01**: Reporter can check ticket status on public page by entering tracking number (no login required)
- [x] **PRTL-02**: Public portal shows only safe info (incident type, date, status, last updated) — no PII or internal data

### Notifications

- [x] **NOTF-01**: Operator can send SMS to reporter from ticket detail page (manual trigger)
- [x] **NOTF-02**: SMS system uses pluggable driver interface (NullDriver for dev, real provider swapped at deploy)

## Future Requirements

Deferred to future release. Tracked but not in current roadmap.

### Analytics

- **ANLY-01**: Source type breakdown in dashboard (CCTV vs public vs responder vs barangay)

### Automation

- **AUTO-01**: Auto-triggered SMS on status transitions (after manual SMS proves useful)
- **AUTO-02**: Department routing rules for auto-assignment (if ticket volume justifies)

### Public Intake

- **PINT-01**: Public complaint submission form (if Division Head opens a public intake channel)

### SLA

- **SLA-01**: Ticket age alerting (flag overdue tickets based on configurable thresholds)

## Out of Scope

| Feature | Reason |
|---------|--------|
| Citizen account creation | Anonymous tracking via number is sufficient; registration adds friction for one-time reporters |
| Automatic SMS on every status change | SMS floods, no consent mechanism, per-message cost — operator-triggered is safer |
| Auto-assignment routing rules | 14-operator single-division context; manual assignment is faster and more accountable |
| Canned response templates | Government records require specific documentation, not boilerplate |
| Real-time WebSocket push | Responders in low-connectivity areas; SMS + polling sufficient |
| Multi-department assignment | Complicates lifecycle (who resolves?); single primary dept with internal notes |
| Public complaint submission | No workflow to triage anonymous reports; intake stays operator-driven |

## Traceability

Which phases cover which requirements. Updated during roadmap creation.

| Requirement | Phase | Status |
|-------------|-------|--------|
| TKTC-01 | Phase 17 | Complete |
| TKTC-02 | Phase 16 | Complete |
| TKTC-03 | Phase 16 | Complete |
| TKTC-04 | Phase 16 | Complete |
| ASGN-01 | Phase 15 | Complete |
| ASGN-02 | Phase 18 | Complete |
| ASGN-03 | Phase 18 | Complete |
| ASGN-04 | Phase 18 | Complete |
| ASGN-05 | Phase 18 | Complete |
| TKUI-01 | Phase 18 | Complete |
| TKUI-02 | Phase 18 | Complete |
| TKUI-03 | Phase 18 | Complete |
| TKUI-04 | Phase 18 | Complete |
| PRTL-01 | Phase 19 | Complete |
| PRTL-02 | Phase 19 | Complete |
| NOTF-01 | Phase 20 | Complete |
| NOTF-02 | Phase 16 | Complete |

**Coverage:**
- v2.0 requirements: 17 total
- Mapped to phases: 17
- Unmapped: 0

---
*Requirements defined: 2026-03-16*
*Last updated: 2026-03-16 after roadmap creation (traceability populated)*
