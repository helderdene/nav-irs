# Milestones

## v3.0 Dynamic Incident Types & Categories (Shipped: 2026-03-19)

**Phases completed:** 8 phases, 18 plans
**Timeline:** 2 days (2026-03-18 → 2026-03-19)
**Stats:** 281 files changed, +32,072 / -17,012 lines, ~107 commits

**Key accomplishments:**
- Dynamic incident type system replacing 7 hardcoded types with admin-configurable categories, types, and custom field schemas
- Visual field builder with drag-and-drop field configuration supporting 8 field types (text, textarea, number, select, combobox, date, checkbox, photo)
- Schema-driven dynamic forms rendering incident fields from database instead of hardcoded Vue components
- Unified `incidents` table with JSON `custom_fields` replacing 7 separate incident tables
- Dashboard analytics, report exports (Excel/PDF), and ticketing system adapted to work with any dynamically-created incident type
- Legacy code removal: 60+ obsolete files deleted (6 models, 6 controllers, 6 policies, 12 exports, 7 Vue TypeFields, 6 Vue pages, 4 enums)

---

## v2.0 Incident Ticketing & Processing (Shipped: 2026-03-16)

**Phases completed:** 6 phases, 15 plans, 0 tasks

**Key accomplishments:**
- (none recorded)

---

## v1.0 MVP (Shipped: 2026-03-08)

**Phases completed:** 14 phases, 33 plans, 3 tasks

**Key accomplishments:**
- Full auth system with username login, 4-role RBAC (admin/operator/enforcer/viewer), 2FA, and audit trail
- Unified 5-step incident entry form for all 7 monitoring categories with role-based type filtering
- 7 module index pages with data tables, server-side filtering/sorting, photo evidence, and Excel exports
- Analytics dashboard with charts (bar, doughnut), summary cards, barangay/operator tables, activity feed
- 8 styled report types (Excel + PDF) including cross-module Monthly Accommodation and Annual Summary
- Mobile card views for field enforcers with touch-friendly navigation and three-dot action menus
- Branded dark navy login page matching approved HTML prototype
- 54,895 LOC (22,506 PHP / 17,870 Vue / 14,519 TypeScript) across 663 files in 200 commits

---

