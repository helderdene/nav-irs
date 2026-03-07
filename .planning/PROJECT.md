# CCTV Monitoring & Enforcement System (CCTV-MES)

## What This Is

A unified web application for the Navotas City CCTV Division that replaces manual Excel-based tracking of CCTV operations. It covers 7 monitoring categories — footage requests, traffic violations (with/without OVR), vehicular accidents, formal apprehensions, illegal waste disposal, and electrical incidents — with role-based access, automated document numbering, photo evidence management, analytics dashboards, and report exports. Built on Laravel 12 + Vue 3 + Inertia.js with a dark sidebar / light content UI matching the approved HTML prototype.

## Core Value

CCTV operators can accurately log, track, and retrieve incident records across all 7 monitoring categories faster than the current Excel workflow, with enforced data consistency and automated document numbering.

## Requirements

### Validated

- Existing Laravel 12 project scaffolded with Breeze + Inertia + Vue 3
- Fortify authentication with 2FA, email verification, password confirmation
- Settings pages (profile, password, appearance, 2FA)
- Tailwind CSS + shadcn-vue component library installed
- Wayfinder for TypeScript route generation
- Vite build tooling configured
- Database session driver configured

### Active

- [ ] Role-based access control (admin, operator, enforcer) via spatie/laravel-permission
- [ ] CCTV Footage Requests module with approval workflow and document numbering
- [ ] Traffic Violations with OVR module (photo upload, OVR/citation tracking)
- [ ] Traffic Violations without OVR module (action tracking, outcome status)
- [ ] Vehicular/Emergency Accidents module
- [ ] Formal Apprehensions module (CTPMO integration)
- [ ] Illegal Waste Disposal module (before/after photos, cleanup tracking)
- [ ] Electrical Incidents module
- [ ] Analytics Dashboard with charts, summary cards, and filters
- [ ] Reports & Exports (Excel via PhpSpreadsheet, Word via PhpWord)
- [ ] Operator management (teams, shifts, badge numbers)
- [ ] Barangay reference data (18 barangays seeded)
- [ ] User management (admin only)
- [ ] Audit trail via spatie/laravel-activitylog
- [ ] App layout matching prototype (dark sidebar, light content, responsive)
- [ ] DataTable component with sorting, filtering, pagination (TanStack Table)
- [ ] Photo upload with preview and evidence rules (non-deletable after submission)
- [ ] Document number auto-generation service (MMDDYY-#### with module suffixes)
- [ ] Unified Incident Entry Form (single 5-step form for all 7 types, role-filtered)
- [ ] Mobile-responsive views for field enforcers

### Out of Scope

- Data migration from existing Excel spreadsheets — deferred to post-launch phase
- Real-time notifications / WebSocket push — not in v1 spec
- External API integrations (PNP systems, etc.) — manual processes for now
- Mobile native app — responsive web is sufficient for v1
- Video footage storage/playback — system tracks metadata only, not video files

## Context

- **Current state:** CCTV operations tracked via Excel with multiple tabs per incident type. 14+ operators across 4 rotating teams. Manual document numbering is error-prone.
- **Users:** CCTV Division Head (admin), 14+ CCTV Operators (primary users), CTPMO Enforcers (field users accessing on mobile), City IT Department (maintainers).
- **Existing codebase:** Fresh Laravel 12 project with Breeze/Fortify auth scaffolding, shadcn-vue components, Wayfinder route generation. No application-specific models, controllers, or migrations yet.
- **Prototype:** Comprehensive HTML prototype (`docs/cctv_prototype_4.html`) defines the exact UI — dark navy sidebar, Outfit + IBM Plex Mono fonts, blue accent color system, data table patterns, form layouts, dashboard widgets. This is the design reference.
- **Dev spec:** Full specification at `docs/CCTV_MES_Dev_Spec.md` covering database schema, API routes, business logic, security requirements, and deployment.
- **Unified form spec:** Detailed implementation spec at `docs/unified_entry_form_spec.md` — single entry point for all 7 incident types with 5-step wizard, role-based filtering, and auto-routing to correct module table.
- **Deployment target:** Ubuntu 22.04 LTS, Nginx, PHP 8.3+, MySQL 8.0+, accessed at `cctv.navotas.gov.ph`.

## Constraints

- **Tech stack:** Laravel 12, Vue 3 (Composition API), Inertia.js 2, MySQL 8, Tailwind CSS — non-negotiable per spec
- **Auth:** Keep existing Fortify setup (2FA, email verification) plus add spatie/laravel-permission for roles
- **Design:** Must match approved HTML prototype closely — colors, layout, typography, component patterns
- **Devices:** Desktop-first for control center operators, mobile-responsive for field enforcers
- **Data integrity:** All form inputs validated via Laravel FormRequest classes; photos non-deletable after submission; audit trail on all CRUD operations
- **Security:** Session-based auth, CSRF protection, server-side authorization via policies, no client-side role enforcement

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| Keep Fortify auth features | Already scaffolded, adds 2FA and email verification beyond spec minimum | -- Pending |
| Use spatie/laravel-permission | Spec requires it; provides flexible role/permission management | -- Pending |
| Match prototype UI exactly | Approved design reference with polished look; consistency matters for government app | -- Pending |
| Desktop + mobile responsive | Operators at control center (desktop), enforcers in field (mobile) | -- Pending |
| Data migration deferred | Get app working first, migrate historical Excel data in a later phase | -- Pending |
| All 7 modules in v1 | Full system needed for CCTV team to switch from Excel completely | -- Pending |
| Unified Incident Entry Form | Single creation path reduces cognitive load vs navigating to each module page | -- Pending |

---
*Last updated: 2026-03-08 after adding Unified Incident Entry Form to roadmap*
