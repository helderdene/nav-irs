# Deferred Items - Phase 17

## Pre-existing Test Failures (Out of Scope)

1. **AuditLogTest: creating a model logs activity with causer** - Expects `causer_type` to be `App\Models\User` (FQCN) but gets `'user'` (morph alias). Caused by Phase 16 morph map expansion.
2. **AuditLogTest: deleting a model logs activity** - Expects `subject_type` to be `App\Models\Barangay` (FQCN) but gets `'barangay'` (morph alias). Same root cause.

Both failures are pre-existing from Phase 16's enforceMorphMap expansion and are not caused by Phase 17 changes.
