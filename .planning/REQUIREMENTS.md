# Requirements: CCTV-MES

**Defined:** 2026-03-07
**Core Value:** CCTV operators can accurately log, track, and retrieve incident records across all 7 monitoring categories faster than Excel, with enforced data consistency and automated document numbering.

## v1 Requirements

Requirements for initial release. Each maps to roadmap phases.

### Foundation

- [x] **FOUN-01**: User can log in with username and password (not email)
- [x] **FOUN-02**: User session persists across browser refresh (8-hour timeout)
- [x] **FOUN-03**: User can enable/disable two-factor authentication
- [x] **FOUN-04**: Failed login throttled after 5 attempts (1-minute lockout)
- [x] **FOUN-05**: System enforces 3 roles: admin, operator, enforcer via spatie/laravel-permission
- [x] **FOUN-06**: Admin can assign roles to users
- [x] **FOUN-07**: All routes enforce server-side role/permission checks via middleware and policies
- [x] **FOUN-08**: 18 Navotas barangays seeded as reference data
- [x] **FOUN-09**: Operator records seeded with team, badge number, shift schedule
- [x] **FOUN-10**: Document number service generates MMDDYY-#### format with module-specific suffixes using DB-level locking
- [x] **FOUN-11**: All create/update/delete operations logged via spatie/laravel-activitylog with user, action, changed fields, IP, timestamp
- [x] **FOUN-12**: Database migrations for all tables (barangays, operators, users, cctv_requests, violations, accidents, apprehensions, waste_disposals, electrical_incidents)

### Layout & UI

- [x] **LAYO-01**: App layout with fixed dark sidebar (240px) matching prototype (navy background, Outfit + IBM Plex Mono fonts)
- [x] **LAYO-02**: Sidebar navigation with module links, badge counts, and active state highlighting
- [x] **LAYO-03**: Top bar with breadcrumb, current user display, and logout
- [x] **LAYO-04**: Sidebar collapses to hamburger menu on mobile
- [x] **LAYO-05**: Flash messages (success/error/warning) auto-dismiss after 5 seconds
- [x] **LAYO-06**: Color palette matches prototype: navy primary, blue accent, green/red/orange status colors

### Shared Components

- [x] **COMP-01**: DataTable component with server-side sorting, filtering, and pagination (25/50/100 per page)
- [x] **COMP-02**: Filter bar component with date range picker, dropdown filters (barangay, type, operator, status)
- [x] **COMP-03**: Photo upload component with immediate thumbnail preview, max 10MB, JPG/PNG/WEBP
- [x] **COMP-04**: Photos are non-deletable after record submission (audit trail requirement)
- [x] **COMP-05**: Form inputs: text, select, date, time, textarea with real-time validation feedback
- [x] **COMP-06**: Modal component for confirmations and detail views
- [x] **COMP-07**: Status badge component with color-coded pills (POSITIVE/green, NEGATIVE/red, PENDING/orange)
- [x] **COMP-08**: Pagination component with Inertia-aware navigation

### CCTV Footage Requests

- [x] **RQST-01**: Operator can create new footage request with auto-generated doc_number (MMDDYY-####)
- [x] **RQST-02**: Operator can select case type from predefined dropdown (18 types) with free-text fallback
- [x] **RQST-03**: Operator can assign an active operator to the request
- [x] **RQST-04**: Operator can set result: POSITIVE / NEGATIVE / PENDING with remarks
- [x] **RQST-05**: Request follows approval workflow: open -> for_approval -> approved -> closed
- [x] **RQST-06**: NEGATIVE results go directly from open to closed
- [x] **RQST-07**: Admin can approve request and issue CSP number
- [x] **RQST-08**: User can filter requests by date range, result, case type, barangay, operator
- [x] **RQST-09**: User can sort requests by any column
- [x] **RQST-10**: Paginated table displays 25 rows by default
- [x] **RQST-11**: User can export filtered results to Excel

### Unified Incident Entry Form

- [x] **UNIF-01**: User can open unified "Log Incident" form via floating action button on any authenticated page
- [x] **UNIF-02**: User can select from 7 incident type cards; type selector filtered by user role (enforcer sees only violations + apprehensions)
- [x] **UNIF-03**: Form progresses through 5 steps: Type Selection -> Shared Info -> Type Details -> Photos -> Review & Submit
- [x] **UNIF-04**: Shared fields (date, time, location, barangay, operator, notes) render once regardless of selected type
- [x] **UNIF-05**: Type-specific fields render dynamically per selected type (7 TypeFields sub-components)
- [x] **UNIF-06**: Photo upload slots adapt per type (1-3 slots with type-appropriate labels and required/optional rules)
- [x] **UNIF-07**: IncidentController and IncidentService route submission to the correct module table (cctv_requests, violations, accidents, apprehensions, waste_disposals, electrical_incidents)
- [x] **UNIF-08**: IncidentFormRequest validates shared rules plus type-specific rules in a single request
- [x] **UNIF-09**: Document number pre-generated server-side per type with correct suffix and displayed read-only
- [x] **UNIF-10**: After save, user redirected to module index page with new record highlighted via pulse animation
- [x] **UNIF-11**: Changing incident type preserves shared fields, clears type-specific fields, and regenerates doc number
- [x] **UNIF-12**: Keyboard shortcut Ctrl/Cmd+N opens form from any page
- [x] **UNIF-13**: Step-level and field-level inline validation with error summaries on step advancement

### Traffic Violations with OVR

- [x] **VOVR-01**: Operator can log violation with type, vehicle type, plate number, location, barangay
- [x] **VOVR-02**: Operator can assign CTPMO enforcer name and CCTV operator
- [x] **VOVR-03**: Operator can upload before/after photos and OVR photo
- [x] **VOVR-04**: Doc number auto-generated with -A suffix (MMDDYY-####-A)
- [x] **VOVR-05**: Operator can enter OVR/NV-series citation number
- [x] **VOVR-06**: User can filter by violation type, date range, barangay
- [x] **VOVR-07**: User can export filtered results to Excel

### Traffic Violations without OVR

- [x] **VNOV-01**: Operator can log violation with same fields as with-OVR (minus OVR number)
- [x] **VNOV-02**: Operator can record action_taken as free text
- [x] **VNOV-03**: Operator can set outcome: Resolved (Napaalis) / Unresolved / Pending
- [x] **VNOV-04**: User can filter and export same as with-OVR module

### Vehicular / Emergency Accidents

- [x] **ACCD-01**: Operator can log accident with doc number format MMDDYY-####-MA
- [x] **ACCD-02**: Operator can select party type: Individual / Pedestrian / Passenger
- [x] **ACCD-03**: Operator can record vehicles involved (free text)
- [x] **ACCD-04**: Operator can upload photo and OVR photo
- [x] **ACCD-05**: User can filter by date range, barangay, party type
- [x] **ACCD-06**: User can export filtered results to Excel

### Formal Apprehensions

- [x] **APPR-01**: Operator can log apprehension with doc number format MMDDYY-####-R
- [x] **APPR-02**: Operator can select violation type from dropdown
- [x] **APPR-03**: Operator can enter plate number with auto-format
- [x] **APPR-04**: Operator can enter NV-series OVR number (NV-XXXXXXX)
- [x] **APPR-05**: Operator can assign CTPMO name and CCTV operator
- [x] **APPR-06**: Operator can upload apprehension photo and OVR photo
- [x] **APPR-07**: User can filter by date range, violation type, barangay
- [x] **APPR-08**: User can export filtered results to Excel

### Waste Disposal

- [x] **WAST-01**: Operator can log waste disposal incident with ticket number (MMDDYY-####)
- [x] **WAST-02**: Operator can record location and assign barangay
- [x] **WAST-03**: Operator can upload before/after photos
- [x] **WAST-04**: Operator can record action taken and CENRO coordination notes
- [x] **WAST-05**: Operator can log cleanup timestamp (when garbage truck arrived)
- [x] **WAST-06**: User can filter by date range, barangay
- [x] **WAST-07**: User can export filtered results to Excel

### Electrical Incidents

- [x] **ELEC-01**: Operator can log electrical incident with doc number (MMDDYY-####)
- [x] **ELEC-02**: Operator can record location and assign barangay
- [x] **ELEC-03**: Operator can record action taken
- [x] **ELEC-04**: Operator can upload photo
- [x] **ELEC-05**: User can filter by date range, barangay
- [x] **ELEC-06**: User can export filtered results to Excel

### Analytics Dashboard

- [x] **DASH-01**: Dashboard displays summary cards with total counts per module for current month and year
- [x] **DASH-02**: Bar chart shows CCTV requests by month (full year trend)
- [x] **DASH-03**: Doughnut chart shows result breakdown (POSITIVE vs NEGATIVE)
- [x] **DASH-04**: Horizontal bar chart shows top 10 case types
- [x] **DASH-05**: Bar chart shows violations by type
- [x] **DASH-06**: Sortable table shows incidents per barangay
- [x] **DASH-07**: Table shows requests handled per operator
- [x] **DASH-08**: Activity feed shows last 20 records across all modules
- [x] **DASH-09**: Dashboard filters by year, month (optional), and barangay

### Reports & Exports

- [x] **REPT-01**: User can generate CCTV Requests Summary report (Excel/Word) for date range
- [x] **REPT-02**: User can generate Monthly Accommodation Report (Word, formatted with city logo)
- [x] **REPT-03**: User can generate Violations Report (Excel) for date range
- [x] **REPT-04**: User can generate Apprehensions Report (Excel) for date range
- [x] **REPT-05**: User can generate Waste Disposal Log (Excel) for date range
- [x] **REPT-06**: User can generate Annual Summary Report (Word) for full year
- [x] **REPT-07**: All exports respect active filter set (date range, barangay, case type)
- [x] **REPT-08**: Reports page with export controls and filter options

### Admin & Management

- [x] **ADMN-01**: Admin can create, edit, deactivate user accounts
- [x] **ADMN-02**: Admin can assign roles (admin, operator, enforcer) to users
- [x] **ADMN-03**: Admin can create, edit, deactivate operators (name, badge number, team, shift)
- [x] **ADMN-04**: Admin can manage barangay records (name, captain, zone)
- [x] **ADMN-05**: Admin can view audit log (read-only, filterable by user, action, date)
- [x] **ADMN-06**: Operator can edit only their own records; admin can edit any record
- [x] **ADMN-07**: Only admin can delete records; delete requires confirmation dialog

### Viewer Role

- [x] **VIEW-01**: Viewer can access all 7 module index pages
- [x] **VIEW-02**: Viewer can access dashboard (full admin dashboard, not enforcer)
- [x] **VIEW-03**: Viewer can access reports page
- [x] **VIEW-04**: Viewer can access export routes (module exports and report exports)
- [x] **VIEW-05**: Viewer cannot create incidents (gate denies, route middleware rejects)
- [x] **VIEW-06**: Viewer cannot update records (all 6 policies deny)
- [x] **VIEW-07**: Viewer cannot delete records (admin-only routes reject)
- [x] **VIEW-08**: Viewer cannot access admin pages (users, operators, barangays)
- [x] **VIEW-09**: Viewer cannot access audit log (admin-only)
- [x] **VIEW-10**: Admin can create user with viewer role
- [x] **VIEW-11**: Existing admin/operator/enforcer roles still work correctly (no regression)

### Mobile Card View

- [x] **MOBILE-CARD-01**: DataTable component supports responsive card slot and sort dropdown for mobile screens below 768px
- [ ] **MOBILE-CARD-02**: All 6 module index pages render card views on mobile with module-specific key fields, tap-to-view, and three-dot action menus

## v2 Requirements

Deferred to future release. Tracked but not in current roadmap.

### Search & Discovery

- **SRCH-01**: User can search across all modules by doc_number, plate_number, or location
- **SRCH-02**: Search results grouped by module with links to detail views

### Notifications

- **NOTF-01**: Dashboard auto-refreshes via Inertia polling (30-60 second interval)
- **NOTF-02**: Operator receives notification when admin approves/rejects their CCTV request

### Mobile Enhancement

- **MOBL-01**: PWA manifest for add-to-home-screen on mobile devices

### Data Migration

- **MIGR-01**: Import historical CCTV request records from Excel
- **MIGR-02**: Import historical violation records from Excel

## Out of Scope

Explicitly excluded. Documented to prevent scope creep.

| Feature | Reason |
|---------|--------|
| Real-time video feed integration | System tracks incident metadata, not video. Video stays on existing NVR/VMS hardware |
| Video footage storage/playback | Storage costs prohibitive; existing NVR handles this |
| Automated license plate recognition (ALPR) | Requires ML infrastructure; manual entry sufficient for v1 |
| External API integrations (PNP, LTO, MMDA) | No public APIs available; requires inter-agency agreements |
| Mobile native app | Responsive web sufficient; avoids separate codebase |
| Complex configurable workflow engine | Only CCTV Requests needs approval flow; hard-code it |
| Day-one Excel data migration | Data requires extensive cleaning; defer to post-launch |
| PDF report generation | Word export covers formal documents; users can save as PDF |
| Multi-language support | UI stays in English matching existing Excel terminology |
| Custom report builder | Pre-built templates cover defined reports; Excel export for custom analysis |
| Real-time WebSocket notifications | Polling sufficient for v1; operators communicate verbally |
| Draft save/restore via localStorage | Nice-to-have UX; defer unless time allows |

## Traceability

Which phases cover which requirements. Updated during roadmap creation.

| Requirement | Phase | Status |
|-------------|-------|--------|
| FOUN-01 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-02 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-03 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-04 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-05 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-06 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-07 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-08 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-09 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-10 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-11 | Phase 1: Foundation & Data Layer | Complete |
| FOUN-12 | Phase 1: Foundation & Data Layer | Complete |
| LAYO-01 | Phase 2: App Layout & Shell | Complete |
| LAYO-02 | Phase 2: App Layout & Shell | Complete |
| LAYO-03 | Phase 2: App Layout & Shell | Complete |
| LAYO-04 | Phase 2: App Layout & Shell | Complete |
| LAYO-05 | Phase 2: App Layout & Shell | Complete |
| LAYO-06 | Phase 2: App Layout & Shell | Complete |
| COMP-01 | Phase 3: Shared Components | Complete |
| COMP-02 | Phase 3: Shared Components | Complete |
| COMP-03 | Phase 3: Shared Components | Complete |
| COMP-04 | Phase 3: Shared Components | Complete |
| COMP-05 | Phase 3: Shared Components | Complete |
| COMP-06 | Phase 3: Shared Components | Complete |
| COMP-07 | Phase 3: Shared Components | Complete |
| COMP-08 | Phase 3: Shared Components | Complete |
| RQST-01 | Phase 4: CCTV Footage Requests | Complete |
| RQST-02 | Phase 4: CCTV Footage Requests | Complete |
| RQST-03 | Phase 4: CCTV Footage Requests | Complete |
| RQST-04 | Phase 4: CCTV Footage Requests | Complete |
| RQST-05 | Phase 4: CCTV Footage Requests | Complete |
| RQST-06 | Phase 4: CCTV Footage Requests | Complete |
| RQST-07 | Phase 4: CCTV Footage Requests | Complete |
| RQST-08 | Phase 4: CCTV Footage Requests | Complete |
| RQST-09 | Phase 4: CCTV Footage Requests | Complete |
| RQST-10 | Phase 4: CCTV Footage Requests | Complete |
| RQST-11 | Phase 4: CCTV Footage Requests | Complete |
| UNIF-01 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-02 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-03 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-04 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-05 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-06 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-07 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-08 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-09 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-10 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-11 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-12 | Phase 5: Unified Incident Entry Form | Complete |
| UNIF-13 | Phase 5: Unified Incident Entry Form | Complete |
| VOVR-01 | Phase 6: Traffic Violations | Complete |
| VOVR-02 | Phase 6: Traffic Violations | Complete |
| VOVR-03 | Phase 6: Traffic Violations | Complete |
| VOVR-04 | Phase 6: Traffic Violations | Complete |
| VOVR-05 | Phase 6: Traffic Violations | Complete |
| VOVR-06 | Phase 6: Traffic Violations | Complete |
| VOVR-07 | Phase 6: Traffic Violations | Complete |
| VNOV-01 | Phase 6: Traffic Violations | Complete |
| VNOV-02 | Phase 6: Traffic Violations | Complete |
| VNOV-03 | Phase 6: Traffic Violations | Complete |
| VNOV-04 | Phase 6: Traffic Violations | Complete |
| APPR-01 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-02 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-03 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-04 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-05 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-06 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-07 | Phase 7: Apprehensions & Accidents | Complete |
| APPR-08 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-01 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-02 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-03 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-04 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-05 | Phase 7: Apprehensions & Accidents | Complete |
| ACCD-06 | Phase 7: Apprehensions & Accidents | Complete |
| WAST-01 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-02 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-03 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-04 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-05 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-06 | Phase 8: Waste & Electrical Incidents | Complete |
| WAST-07 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-01 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-02 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-03 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-04 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-05 | Phase 8: Waste & Electrical Incidents | Complete |
| ELEC-06 | Phase 8: Waste & Electrical Incidents | Complete |
| DASH-01 | Phase 9: Analytics Dashboard | Complete |
| DASH-02 | Phase 9: Analytics Dashboard | Complete |
| DASH-03 | Phase 9: Analytics Dashboard | Complete |
| DASH-04 | Phase 9: Analytics Dashboard | Complete |
| DASH-05 | Phase 9: Analytics Dashboard | Complete |
| DASH-06 | Phase 9: Analytics Dashboard | Complete |
| DASH-07 | Phase 9: Analytics Dashboard | Complete |
| DASH-08 | Phase 9: Analytics Dashboard | Complete |
| DASH-09 | Phase 9: Analytics Dashboard | Complete |
| REPT-01 | Phase 10: Reports & Exports | Complete |
| REPT-02 | Phase 10: Reports & Exports | Complete |
| REPT-03 | Phase 10: Reports & Exports | Complete |
| REPT-04 | Phase 10: Reports & Exports | Complete |
| REPT-05 | Phase 10: Reports & Exports | Complete |
| REPT-06 | Phase 10: Reports & Exports | Complete |
| REPT-07 | Phase 10: Reports & Exports | Complete |
| REPT-08 | Phase 10: Reports & Exports | Complete |
| ADMN-01 | Phase 11: Admin & Management | Complete |
| ADMN-02 | Phase 11: Admin & Management | Complete |
| ADMN-03 | Phase 11: Admin & Management | Complete |
| ADMN-04 | Phase 11: Admin & Management | Complete |
| ADMN-05 | Phase 11: Admin & Management | Complete |
| ADMN-06 | Phase 11: Admin & Management | Complete |
| ADMN-07 | Phase 11: Admin & Management | Complete |
| VIEW-01 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-02 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-03 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-04 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-05 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-06 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-07 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-08 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-09 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-10 | Phase 13: Add viewer role for LGU administrative users | Complete |
| VIEW-11 | Phase 13: Add viewer role for LGU administrative users | Complete |
| MOBILE-CARD-01 | Phase 14: Convert table rows to mobile card view | Complete |
| MOBILE-CARD-02 | Phase 14: Convert table rows to mobile card view | Planned |

**Coverage:**
- v1 requirements: 125 total
- Mapped to phases: 125
- Unmapped: 0

---
*Requirements defined: 2026-03-07*
*Last updated: 2026-03-08 after adding Mobile Card View (Phase 14)*
