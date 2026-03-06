# Feature Research

**Domain:** Government CCTV Incident Monitoring & Enforcement (Excel-to-Web Replacement)
**Researched:** 2026-03-07
**Confidence:** HIGH

## Feature Landscape

### Table Stakes (Users Expect These)

Features users assume exist. Missing these means operators go back to Excel.

| Feature | Why Expected | Complexity | Notes |
|---------|--------------|------------|-------|
| **Incident CRUD per module (all 7 categories)** | Direct replacement for Excel tabs; if any module is missing, operators still use Excel for that category | HIGH (cumulative) | 7 modules total: CCTV Requests, Violations w/ OVR, Violations w/o OVR, Accidents, Apprehensions, Waste Disposal, Electrical. Each has unique fields but shares patterns |
| **Auto-generated document numbers** | Operators currently number manually and make errors; this is the #1 pain point | MEDIUM | Format: `MMDDYY-####` with module-specific suffixes (`-A`, `-MA`, `-R`). Requires DB-level locking to prevent race conditions on concurrent inserts |
| **Role-based access control** | Government systems require strict access segregation; admin/operator/enforcer have fundamentally different workflows | MEDIUM | 3 roles: admin (full control + approvals), operator (log incidents + view), enforcer (view assigned + field entry). Use spatie/laravel-permission |
| **Photo upload with preview** | Photos are the primary evidence; operators currently attach them in Excel comments or separate folders | MEDIUM | JPG/PNG/WEBP, max 10MB. Before/after photos for waste disposal, OVR photos for violations. Thumbnail generation on upload |
| **Non-deletable photo evidence** | Government audit requirements; evidence cannot be tampered with after submission | LOW | Soft-delete only at DB level; photos remain on disk. No UI delete button post-submission. Audit log captures all access |
| **Data tables with sort, filter, pagination** | Operators are used to Excel filtering; losing this capability is a dealbreaker | MEDIUM | TanStack Table with server-side pagination (25/50/100 per page), column sorting, filter bar with date range + dropdowns for barangay/type/operator/status |
| **Date range filtering** | Most common Excel operation is filtering by date to find specific incidents | LOW | Every module index page needs date range picker. Server-side filtering via Eloquent scopes |
| **Export to Excel** | Operators currently work in Excel; supervisors expect Excel reports for upward reporting to city hall | MEDIUM | PhpSpreadsheet with styled headers, alternating row colors, auto-width columns. Must respect active filters. Every module needs export |
| **CCTV Request approval workflow** | Formal process: operator logs request, reviews footage, admin approves and issues CSP number | MEDIUM | State machine: `open -> for_approval -> approved -> closed`. Negative results skip to closed. Admin-only approval action |
| **Barangay dropdown (18 barangays)** | Every incident is geo-tagged to a barangay; this is the primary geographic dimension for all reports | LOW | Seeded reference data. Used across all 7 modules. Barangay filter on dashboard and reports |
| **Operator assignment** | Every record must track which operator handled it; used for performance tracking and accountability | LOW | Dropdown populated from active operators table. Linked to user account via `operator_id` |
| **Login via username (not email)** | Government operators have work usernames, not individual emails; matches existing IT practices | LOW | Already scaffolded with Fortify. Username-based auth instead of email-based |
| **Audit trail on all CRUD operations** | Government compliance requirement; all changes must be traceable to a user with timestamp | MEDIUM | spatie/laravel-activitylog captures who/what/when/changed-fields/IP. Read-only audit log viewable by admin |
| **Session-based authentication with CSRF** | Standard government security requirement; prevents unauthorized access | LOW | Already provided by Laravel + Inertia. 8-hour session timeout, login throttling |
| **Mobile-responsive views** | CTPMO enforcers access from the field on phones; operators occasionally check from tablets | MEDIUM | Desktop-first for control center, but forms and tables must work on mobile. Sidebar collapses to hamburger menu |

### Differentiators (Competitive Advantage Over Excel)

Features that make the system significantly better than the Excel workflow it replaces.

| Feature | Value Proposition | Complexity | Notes |
|---------|-------------------|------------|-------|
| **Analytics dashboard with charts** | Excel requires manual chart creation per report; system provides instant visual overview of all operations | HIGH | Summary cards (total per module), bar chart (monthly trends), doughnut (POSITIVE/NEGATIVE split), top case types, violations by type, barangay incident table, operator performance table, recent activity feed |
| **Cross-module search** | In Excel, operators search one tab at a time; unified search across all 7 modules finds any incident instantly | MEDIUM | Global search bar in top nav. Searches doc_number, plate_number, location across all modules. Returns results grouped by module |
| **Word/formatted report export** | Monthly Accommodation Report currently assembled manually from Excel; auto-generation saves hours | HIGH | PhpWord with city logo, summary tables per module, breakdown tables matching existing format. Template-based generation |
| **Real-time validation and error prevention** | Excel allows any data in any cell; web forms enforce valid dates, required fields, format constraints | LOW | Laravel FormRequest validation rules. Inertia returns errors inline. Prevents the data quality issues that plague the Excel workflow |
| **Concurrent multi-user access** | Excel file locking means only one operator can edit at a time; web app supports all 14+ operators simultaneously | LOW | Inherent to web architecture. No extra work needed, but a massive workflow improvement |
| **Operator performance metrics** | Currently impossible to track without manual counting in Excel; system counts automatically | MEDIUM | Dashboard widget showing records per operator per time period. Filterable by date range. Useful for shift supervisor oversight |
| **Barangay incident heatmap** | Identifies hotspot barangays for resource allocation; impossible to aggregate quickly from Excel | MEDIUM | Sortable table showing incident counts per barangay, broken down by module. Admin uses this for resource deployment decisions |
| **Activity feed (recent 20 records)** | Shift handover currently verbal; feed shows what happened across all modules during a shift | LOW | Dashboard widget listing last 20 records across all modules with timestamp, operator, module, and action |
| **Predefined dropdown values** | Standardizes violation types, case types, vehicle types across all operators; eliminates spelling variations and free-text chaos | LOW | Seeded reference data for violation types (12+ predefined), case types, party types. Free-text fallback where needed |
| **Status badges and visual indicators** | Instant visual scanning of record status (POSITIVE/NEGATIVE/PENDING, open/approved/closed) | LOW | Color-coded pills: green for POSITIVE/approved, red for NEGATIVE, orange for PENDING. Applied consistently across all modules |

### Anti-Features (Commonly Requested, Often Problematic)

Features that seem good but create problems for this specific context.

| Feature | Why Requested | Why Problematic | Alternative |
|---------|---------------|-----------------|-------------|
| **Real-time video feed integration** | "We're a CCTV system, shouldn't we show live feeds?" | This system tracks *metadata about incidents*, not video. Adding video streaming requires completely different infrastructure (NVR/VMS integration, massive bandwidth, specialized codecs). Scope explosion | Keep system as incident metadata tracker. Video stays on existing NVR/VMS hardware. Link to camera location name in records for cross-reference |
| **Video footage storage/playback** | Operators want to attach actual footage clips to records | Video files are enormous (GB per clip). Storage costs explode. Requires transcoding, streaming server, retention policies. Existing NVR handles this already | Store incident timestamps and camera locations so operators can find footage on existing NVR. Photo evidence captures key frames |
| **Real-time push notifications (WebSocket)** | "Alert me when a new request comes in" | 14 operators in a control room; they communicate verbally. WebSocket infrastructure adds complexity (Redis, Pusher/Soketi) for minimal value in v1. Operators are already watching the system | Use polling via Inertia v2 `poll` feature for dashboard auto-refresh (30-60 second interval). Add WebSocket notifications in v2 if demand emerges |
| **Mobile native app** | Enforcers want an app icon on their phone | Responsive web works fine for the limited enforcer workflow (view assigned violations, log apprehension outcomes). Native app requires separate codebase, app store deployment, update cycles | Mobile-responsive web views. Add to home screen via PWA manifest for app-like experience without native build |
| **Automated license plate recognition (ALPR)** | "AI should read plate numbers from photos" | Requires ML model training, GPU infrastructure, accuracy validation, PH plate format handling. Massive complexity for uncertain accuracy | Manual plate number entry. Operators verify visually from CCTV footage. ALPR can be a v3 feature when the data foundation is solid |
| **External API integrations (PNP, LTO, MMDA)** | "Pull violation history from LTO" or "sync with PNP records" | These government systems have no public APIs. Integration requires inter-agency agreements, data sharing MOUs, and custom connectors that may take months to negotiate | Manual data entry with structured fields that match external system formats. Export capability lets operators send data to other agencies in their preferred format |
| **Complex workflow engine** | "Every module should have configurable approval workflows" | Only CCTV Requests has a multi-step approval flow. Other modules are simple log-and-done. Building a generic workflow engine is over-engineering | Hard-coded state machine for CCTV Requests. Simple status fields for other modules. Add workflow complexity per-module only when specific need arises |
| **Data migration from Excel on day one** | "Import all historical data before launch" | Excel data is inconsistent: varying date formats, free-text fields with typos, missing required fields, no referential integrity. Migration requires extensive data cleaning | Launch with clean data. Run parallel entry for 2 weeks (both Excel and web). Migrate historical data as a post-launch project with data cleaning scripts |
| **PDF report generation** | "Generate official PDF documents" | PhpWord already handles formal Word documents. Adding PDF requires additional library (DomPDF/wkhtmltopdf), styling duplication, and page-break complexity | Export to Word (which users can print/save as PDF). Word format matches existing government document templates |
| **Multi-language support** | "Support Filipino and English" | Operators all speak both; the Excel sheets are in English. i18n adds translation maintenance burden and doubles all string management | Keep UI in English (matching existing Excel terminology). Use Filipino for user-facing status labels only where operators have explicitly requested it |
| **Custom report builder** | "Let users design their own reports" | Massive UI complexity for drag-and-drop report design. Most users want the same 5-6 reports. Custom reports create support burden | Pre-built report templates covering the 6 defined reports. Add new report templates when specific needs arise. Excel export lets power users do custom analysis |

## Feature Dependencies

```
[Authentication & RBAC]
    |-- requires --> [User Management]
    |-- requires --> [Operator Management]
    |
    +-- enables --> [All 7 Incident Modules]
                        |-- requires --> [Barangay Reference Data]
                        |-- requires --> [Document Number Service]
                        |-- requires --> [DataTable Component]
                        |-- requires --> [Photo Upload Component]
                        |
                        +-- enables --> [Analytics Dashboard]
                        |                   |-- requires --> [Chart Components]
                        |
                        +-- enables --> [Reports & Exports]
                                            |-- requires --> [PhpSpreadsheet]
                                            |-- requires --> [PhpWord]

[App Layout (Sidebar + Content)]
    |-- requires --> [Responsive Design]
    |-- enables --> [All Page Components]

[CCTV Request Module]
    |-- unique --> [Approval Workflow]
    |-- unique --> [CSP Number Issuance]

[Violations with OVR Module]
    |-- shares model --> [Violations without OVR Module]
    |-- related --> [Apprehensions Module] (both reference CTPMO enforcers)

[Waste Disposal Module]
    |-- unique --> [Before/After Photo Pair] (cleanup verification)

[Audit Trail]
    |-- enhances --> [All 7 Incident Modules]
    |-- requires --> [spatie/laravel-activitylog]
```

### Dependency Notes

- **All modules require Auth + RBAC:** No module can be built or tested without authentication and role checks in place. This is the foundation.
- **All modules require Barangay + Operator reference data:** Every incident form has barangay and operator dropdowns. Seed data must exist before any module can function.
- **Document Number Service is shared infrastructure:** All 7 modules depend on the auto-numbering service. Build it once, test thoroughly (especially race conditions), then every module uses it.
- **DataTable + Photo Upload are shared UI components:** Build these generic components first; all 7 modules reuse them. Avoids duplicate work.
- **Dashboard depends on all modules existing:** Aggregate statistics require data from every module. Dashboard should be built last or built incrementally as modules are added.
- **Reports depend on module data:** Export logic references module-specific fields. Build reports after the modules they export from.
- **Violations and Apprehensions share patterns:** Both reference CTPMO enforcers, violation types, plate numbers, and OVR numbers. Build these together to share components and reference data.

## MVP Definition

### Launch With (v1.0)

Minimum set to fully replace Excel. All 7 modules are required because operators cannot partially switch -- if even one module is missing, they keep the Excel file open.

- [x] Authentication with RBAC (admin, operator, enforcer roles)
- [x] User management (admin only)
- [x] Operator management (teams, badge numbers, shifts)
- [x] Barangay reference data (18 barangays seeded)
- [x] Document number auto-generation service
- [x] CCTV Footage Requests module with approval workflow
- [x] Traffic Violations with OVR module
- [x] Traffic Violations without OVR module
- [x] Vehicular/Emergency Accidents module
- [x] Formal Apprehensions module
- [x] Illegal Waste Disposal module (before/after photos)
- [x] Electrical Incidents module
- [x] Photo upload with preview and non-deletable evidence rule
- [x] DataTable with sorting, filtering, pagination on every module
- [x] Excel export for every module
- [x] Audit trail on all CRUD operations
- [x] App layout matching prototype (dark sidebar, light content)
- [x] Mobile-responsive views for field enforcers

### Add After Validation (v1.x)

Features to add once core modules are stable and operators have transitioned off Excel.

- [ ] Analytics Dashboard with charts -- add once real data is flowing (operators need 2-4 weeks of data to find the dashboard useful)
- [ ] Word export for Monthly Accommodation Report -- add after Excel exports prove stable
- [ ] Annual Summary Report generation -- add before first year-end reporting cycle
- [ ] Cross-module global search -- add when operators request faster record lookup
- [ ] Operator performance metrics -- add when admin requests performance visibility
- [ ] Barangay incident heatmap -- add when city officials request geographic analysis
- [ ] Historical Excel data migration -- add after data cleaning is complete

### Future Consideration (v2+)

Features to defer until the system is the established source of truth.

- [ ] Real-time notifications (Inertia polling or WebSocket) -- defer until operators articulate specific notification needs
- [ ] Dashboard auto-refresh -- defer until dashboard is built and users want live updates
- [ ] PWA manifest for mobile home screen icon -- defer until enforcers request it
- [ ] Additional report templates based on user feedback
- [ ] Bulk operations (mass update, batch close) -- defer until volume justifies it
- [ ] Data archival and retention policies -- defer until storage approaches limits

## Feature Prioritization Matrix

| Feature | User Value | Implementation Cost | Priority |
|---------|------------|---------------------|----------|
| Auth + RBAC + User/Operator Management | HIGH | MEDIUM | P1 |
| Barangay seeder + reference data | HIGH | LOW | P1 |
| Document number service | HIGH | MEDIUM | P1 |
| App layout (sidebar + responsive) | HIGH | MEDIUM | P1 |
| DataTable component (reusable) | HIGH | MEDIUM | P1 |
| Photo upload component (reusable) | HIGH | MEDIUM | P1 |
| CCTV Requests module (most complex) | HIGH | HIGH | P1 |
| Traffic Violations w/ OVR module | HIGH | MEDIUM | P1 |
| Traffic Violations w/o OVR module | HIGH | LOW | P1 |
| Vehicular Accidents module | HIGH | MEDIUM | P1 |
| Formal Apprehensions module | HIGH | MEDIUM | P1 |
| Waste Disposal module | HIGH | MEDIUM | P1 |
| Electrical Incidents module | HIGH | LOW | P1 |
| Excel export per module | HIGH | MEDIUM | P1 |
| Audit trail (spatie/activitylog) | HIGH | LOW | P1 |
| Analytics Dashboard | MEDIUM | HIGH | P2 |
| Word export (Monthly Report) | MEDIUM | HIGH | P2 |
| Cross-module search | MEDIUM | MEDIUM | P2 |
| Operator performance metrics | MEDIUM | MEDIUM | P2 |
| Barangay heatmap | MEDIUM | LOW | P2 |
| Annual Summary Report | LOW | MEDIUM | P3 |
| Historical data migration | MEDIUM | HIGH | P3 |
| Real-time notifications | LOW | HIGH | P3 |
| PWA manifest | LOW | LOW | P3 |

**Priority key:**
- P1: Must have for launch -- operators cannot switch from Excel without these
- P2: Should have within first month -- significantly improves value over Excel
- P3: Nice to have, add based on user demand

## Competitor Feature Analysis

This is not a commercial product competing in a market. It replaces an internal Excel workflow. The relevant comparison is against the Excel baseline and against similar Philippine LGU systems.

| Feature | Excel (Current) | eGovPH / MMDA Systems | CCTV-MES (Our Approach) |
|---------|----------------|----------------------|------------------------|
| Incident logging | Manual entry in cells; no validation | API-driven; not accessible to LGUs directly | Structured forms with validation, dropdowns, auto-numbering |
| Photo evidence | Attached in comments or separate folders | Photo capture in mobile apps | Inline upload with preview, non-deletable after submission, organized by module/year/month |
| Document numbering | Manual; error-prone; duplicates occur | System-generated UOVRs | Auto-generated with DB-level locking; module-specific suffixes |
| Multi-user access | File locking; one editor at a time | Multi-tenant web platform | Concurrent access for 14+ operators via session-based auth |
| Reporting | Manual chart creation; copy-paste between sheets | Automated reports via central platform | Pre-built Excel/Word exports respecting active filters |
| Role-based access | No access control; anyone with the file can edit | Role-based with department segregation | 3 roles with granular permission matrix; policies on every model |
| Audit trail | None; changes are untraceable | System-level logging | Per-field change tracking via spatie/activitylog; IP + timestamp + user |
| Search and filter | Excel filter/find (limited to one tab) | Cross-system search (limited to connected systems) | Server-side filtering by date, type, barangay, operator, status across all modules |
| Mobile access | Not practical on mobile | Mobile-first apps | Desktop-first with responsive mobile views for field enforcers |
| Analytics | Manual chart creation | Centralized dashboards | Auto-generated dashboard with summary cards, charts, and trend analysis |

## Sources

- [Navotas CCTV-MES Dev Spec](/docs/CCTV_MES_Dev_Spec.md) -- PRIMARY source for all module definitions, schema, and business rules
- [Navotas CCTV-MES PROJECT.md](/.planning/PROJECT.md) -- Project context, constraints, and key decisions
- [CivicPlus Code Enforcement Software](https://www.civicplus.com/community-development/code-enforcement-software/) -- Municipal violation tracking feature patterns
- [GovPilot Code Enforcement](https://www.govpilot.com/code-enforcement-software/) -- Government enforcement workflow patterns
- [Axon Digital Evidence Management Guide](https://www.axon.com/resources/digital-evidence-management-guide) -- Photo evidence chain of custody best practices
- [Police1 - 16 DEMS Features](https://www.police1.com/chiefs-sheriffs/articles/16-features-to-look-for-in-a-digital-evidence-management-system-dems-34OPR6vui29EJx2z/) -- Evidence management system feature expectations
- [Philippine eGovPH Traffic Violations](https://pco.gov.ph/news_releases/motorists-can-check-traffic-violations-via-egovph-dict/) -- Philippine government traffic violation system context
- [No Contact Apprehension Policy - Wikipedia](https://en.wikipedia.org/wiki/No_Contact_Apprehension_Policy) -- Philippine NCAP enforcement context
- [Caspio Excel to Web Migration](https://www.caspio.com/blog/excel-to-web-data-migration-best-practices/) -- Excel-to-web transition best practices
- [InScope Audit Trail Requirements](https://www.inscopehq.com/post/audit-trail-requirements-guidelines-for-compliance-and-best-practices) -- Government audit trail compliance patterns

---
*Feature research for: Government CCTV Incident Monitoring & Enforcement (Excel-to-Web Replacement)*
*Researched: 2026-03-07*
