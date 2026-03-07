# Phase 1: Foundation & Data Layer - Context

**Gathered:** 2026-03-07
**Status:** Ready for planning

<domain>
## Phase Boundary

Operators and admins can authenticate with username/password, the system enforces role-based access (admin, operator, enforcer), and all foundational data (barangays, operators, document numbering, audit trail) is in place. All database tables for the full system are created upfront. No UI beyond login is delivered in this phase.

</domain>

<decisions>
## Implementation Decisions

### Login & Account Creation
- Disable Fortify self-service registration — admin creates all accounts
- Login via `username` field (not email) — change Fortify config from `email` to `username`
- Email is required on user accounts (not nullable) — supports password reset
- Keep password reset (forgot password via email link) enabled
- Disable email verification — admin creates accounts with known emails, verification is unnecessary
- Keep 2FA support (already scaffolded via Fortify)
- Keep login throttling (5 attempts, 1-minute lockout — Fortify default)

### Migration Scope
- Create ALL database tables upfront in Phase 1 (barangays, operators, users, cctv_requests, violations, accidents, apprehensions, waste_disposals, electrical_incidents)
- Create ALL Eloquent models upfront with relationships, casts, and fillable attributes
- Use spatie/laravel-medialibrary for photo/file management instead of raw VARCHAR path columns — remove photo_before, photo_after, photo_link, ovr_photo VARCHAR columns from migrations
- Install spatie/laravel-permission for RBAC
- Install spatie/laravel-activitylog for audit trail

### Reference Data Seeding
- 18 Navotas barangays seeded with real names from spec (Tanza 1, Tanza 2, etc.)
- 14 placeholder operators across 4 teams with 8-hour shift schedule (morning 6AM-2PM, afternoon 2PM-10PM, night 10PM-6AM)
- Seed one admin account only (admin/admin123) — no operator or enforcer dev accounts
- Operators get fictional names with realistic badge numbers

### User-Operator Linking
- `operator_id` on users table is nullable — only operator-role users are linked
- One-to-one relationship: each operator has exactly one user account
- Separate creation workflow: admin creates operator record first, then creates user account and links to existing operator

### Claude's Discretion
- Document number service implementation details (DB-level locking strategy)
- Migration ordering and foreign key setup
- Activity log configuration (which fields to track, log cleanup)
- Factory setup for all models (for testing)

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **Fortify auth scaffolding**: 2FA, password confirmation, session management already configured — modify `username` field and disable registration/email verification
- **User model**: Has `TwoFactorAuthenticatable` trait, `casts()` method pattern — extend with `HasRoles` (spatie/permission)
- **HandleInertiaRequests middleware**: Already sharing data — add role/permissions to shared props
- **Database session driver**: Already configured — session persistence works out of the box

### Established Patterns
- **Config via `config/fortify.php`**: Features array controls enabled auth features — remove `Features::registration()` and `Features::emailVerification()`
- **Middleware in `bootstrap/app.php`**: Declarative middleware configuration — add role middleware here
- **Model casts via method**: User model uses `casts()` method pattern (not `$casts` property) — follow this for all new models

### Integration Points
- **`config/fortify.php` line 48**: Change `'username' => 'email'` to `'username' => 'username'`
- **`bootstrap/app.php`**: Register spatie/permission role middleware
- **`database/migrations/`**: Add new migrations after existing user/cache/jobs migrations
- **`database/seeders/DatabaseSeeder.php`**: Add barangay, operator, user seeders

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard approaches. Follow the dev spec schema definitions closely, adjusting only for medialibrary (remove VARCHAR photo columns) and username login.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 01-foundation-data-layer*
*Context gathered: 2026-03-07*
