# Deferred Items - Phase 27

## Pre-existing Test Failures

### AuditLogTest subject_type morph map mismatch
- **File:** tests/Feature/AuditLogTest.php (lines 23, 61)
- **Issue:** Test asserts `subject_type` equals `App\Models\Barangay::class` (full class name) but enforced morph map converts it to `'barangay'` (string alias). This was already failing before Phase 27 changes.
- **Fix:** Update assertions to use morph aliases instead of class names.

### Memory OOM on export test
- **File:** Zipstream export test causes memory exhaustion (134MB limit)
- **Issue:** Pre-existing memory limit issue with large ZIP stream generation in tests.
- **Fix:** Increase memory limit in phpunit.xml or skip the test.
