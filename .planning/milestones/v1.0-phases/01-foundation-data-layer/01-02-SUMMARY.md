---
phase: 01-foundation-data-layer
plan: 02
subsystem: auth
tags: [fortify, spatie-permission, spatie-activitylog, rbac, inertia, vue]

# Dependency graph
requires:
  - phase: 01-foundation-data-layer/01
    provides: "Spatie packages installed, users table migrations with username/operator_id/is_active/last_login_at columns"
provides:
  - "Username-based authentication via Fortify"
  - "RBAC middleware aliases (role, permission, role_or_permission)"
  - "HasRoles + LogsActivity traits on User model"
  - "User roles shared to frontend via Inertia"
  - "Registration and email verification disabled"
  - "8-hour session lifetime"
affects: [01-foundation-data-layer/03, 01-foundation-data-layer/04, 02-incident-crud, 03-daily-report]

# Tech tracking
tech-stack:
  added: []
  patterns: ["username-based auth via Fortify config", "RBAC middleware aliases in bootstrap/app.php", "activity logging with IP capture via tapActivity"]

key-files:
  created:
    - tests/Feature/Auth/RoleAccessTest.php
  modified:
    - config/fortify.php
    - app/Models/User.php
    - bootstrap/app.php
    - app/Http/Middleware/HandleInertiaRequests.php
    - app/Providers/FortifyServiceProvider.php
    - resources/js/pages/auth/Login.vue
    - resources/js/types/auth.ts
    - database/factories/UserFactory.php
    - tests/Feature/Auth/AuthenticationTest.php
    - tests/Feature/Auth/RegistrationTest.php
    - tests/Feature/Auth/EmailVerificationTest.php
    - tests/Feature/Auth/VerificationNotificationTest.php
    - tests/Feature/Auth/TwoFactorChallengeTest.php

key-decisions:
  - "Kept FortifyServiceProvider rate limiter using Fortify::username() helper (dynamically reads config)"
  - "Updated existing registration/email-verification tests to verify features are disabled rather than deleting them"
  - "Added username and is_active fields to TypeScript User type for better DX"

patterns-established:
  - "RBAC via middleware aliases: use role:admin, role:operator, role:enforcer in route definitions"
  - "Activity logging pattern: logFillable + logOnlyDirty + IP capture via tapActivity"
  - "Auth roles shared via Inertia: access auth.roles in frontend components"

requirements-completed: [FOUN-01, FOUN-02, FOUN-03, FOUN-04, FOUN-05, FOUN-07]

# Metrics
duration: 4min
completed: 2026-03-07
---

# Phase 1 Plan 2: Auth & RBAC Configuration Summary

**Username-based Fortify auth with Spatie RBAC middleware aliases, activity logging, and role sharing via Inertia**

## Performance

- **Duration:** 4 min
- **Started:** 2026-03-07T06:48:01Z
- **Completed:** 2026-03-07T06:52:30Z
- **Tasks:** 3
- **Files modified:** 14

## Accomplishments
- Fortify configured for username login (not email), registration and email verification disabled
- RBAC middleware aliases (role, permission, role_or_permission) registered in bootstrap/app.php
- User model extended with HasRoles, LogsActivity traits, operator relationship, and new fillable fields
- Login.vue updated to username input, roles shared to frontend via HandleInertiaRequests
- All 24 auth tests pass including 5 new RoleAccessTest tests

## Task Commits

Each task was committed atomically:

1. **Task 1: Configure Fortify for username login and update session lifetime** - `a0be756` (feat)
2. **Task 2: Add RBAC and audit traits to User model, register middleware, share roles to frontend** - `bc6c960` (feat)
3. **Task 3: Update Login.vue for username, update UserFactory, and fix existing auth tests** - `c18af65` (feat)

## Files Created/Modified
- `config/fortify.php` - Username field set to 'username', registration and email verification features removed
- `app/Models/User.php` - HasRoles, LogsActivity traits, operator relationship, activity log options
- `bootstrap/app.php` - RBAC middleware aliases registered
- `app/Http/Middleware/HandleInertiaRequests.php` - Shares user roles to frontend
- `app/Providers/FortifyServiceProvider.php` - Removed canRegister prop from login view
- `resources/js/pages/auth/Login.vue` - Username input, removed registration link
- `resources/js/types/auth.ts` - Added roles to Auth type, username/is_active to User type
- `database/factories/UserFactory.php` - Added operator_id, is_active, last_login_at defaults
- `tests/Feature/Auth/AuthenticationTest.php` - Updated to use username for login
- `tests/Feature/Auth/RoleAccessTest.php` - New: 5 tests for RBAC middleware and role sharing
- `tests/Feature/Auth/RegistrationTest.php` - Updated to verify registration is disabled
- `tests/Feature/Auth/EmailVerificationTest.php` - Updated to verify feature is disabled
- `tests/Feature/Auth/VerificationNotificationTest.php` - Updated to verify feature is disabled
- `tests/Feature/Auth/TwoFactorChallengeTest.php` - Updated to use username for login

## Decisions Made
- Kept FortifyServiceProvider rate limiter using `Fortify::username()` helper rather than hardcoding, since it dynamically reads from config
- Updated existing registration/email-verification tests to assert features are disabled rather than deleting the test files
- Added username and is_active fields to TypeScript User type for better developer experience

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed broken auth tests after disabling registration and email verification**
- **Found during:** Task 3 (running full auth test suite)
- **Issue:** RegistrationTest, EmailVerificationTest, VerificationNotificationTest, and TwoFactorChallengeTest failed because routes were removed when features were disabled
- **Fix:** Updated RegistrationTest to verify registration is disabled and route returns 404; updated EmailVerificationTest and VerificationNotificationTest to verify features are disabled; fixed TwoFactorChallengeTest to use username instead of email
- **Files modified:** tests/Feature/Auth/RegistrationTest.php, tests/Feature/Auth/EmailVerificationTest.php, tests/Feature/Auth/VerificationNotificationTest.php, tests/Feature/Auth/TwoFactorChallengeTest.php
- **Verification:** All 24 auth tests pass
- **Committed in:** c18af65 (Task 3 commit)

---

**Total deviations:** 1 auto-fixed (1 bug fix)
**Impact on plan:** Necessary fix for tests broken by intentional feature removal. No scope creep.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required. The SESSION_LIFETIME=480 change in .env is a local environment config (already applied).

## Next Phase Readiness
- Auth system configured for username-based login with RBAC middleware
- Ready for Plan 03 (seeders/enums) to create roles and seed admin users
- Ready for Plan 04 (model relationships) to use HasRoles trait

## Self-Check: PASSED

All 14 files verified present. All 3 task commits verified (a0be756, bc6c960, c18af65).

---
*Phase: 01-foundation-data-layer*
*Completed: 2026-03-07*
