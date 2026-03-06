# Domain Pitfalls

**Domain:** Government CCTV Monitoring & Enforcement System (Laravel 12 + Vue 3 + Inertia.js)
**Researched:** 2026-03-07

---

## Critical Pitfalls

Mistakes that cause rewrites, data corruption, or system-wide failures.

### Pitfall 1: Document Number Race Conditions (MMDDYY-#### Generation)

**What goes wrong:** Two operators submit incidents at the same moment on the same day. Both read the current count as, say, 5. Both generate `030726-0006`. The second insert fails with a unique constraint violation -- or worse, if there is no unique constraint, duplicate document numbers enter the system and corrupt official government records.

**Why it happens:** The dev spec's `DocumentNumberService` example uses `CctvRequest::whereDate('received_date', $date)->count()` to determine the next sequence number. This is a classic read-then-write race condition. The count can be stale by the time the insert executes. With 14+ operators on 4 rotating teams all logging incidents simultaneously, this will happen within the first week of production use.

**Consequences:**
- Duplicate official document numbers issued to citizens or law enforcement
- Legal and compliance issues -- these document numbers appear on OVRs, CSP certificates, and formal citations
- Data integrity failures that undermine trust in the system
- Manual corrections required, defeating the purpose of replacing Excel

**Prevention:**
1. Use a dedicated `document_counters` table with columns `(module, date, last_sequence)` and a composite unique key on `(module, date)`
2. Wrap number generation in a database transaction with `lockForUpdate()`:
   ```php
   DB::transaction(function () use ($module, $date) {
       $counter = DocumentCounter::lockForUpdate()
           ->firstOrCreate(
               ['module' => $module, 'date' => $date],
               ['last_sequence' => 0]
           );
       $counter->increment('last_sequence');
       return sprintf('%s-%04d%s', $date->format('mdY'), $counter->last_sequence, $suffix);
   });
   ```
3. Add a unique database constraint on `doc_number` for every module table as a safety net
4. Write a stress test that fires 20 concurrent requests to verify no duplicates

**Detection:** Run a scheduled query checking for duplicate `doc_number` values across all module tables. Alert immediately if any are found.

**Phase relevance:** Must be solved in Phase 1 (Foundation) before any module development begins. The DocumentNumberService is shared infrastructure.

**Confidence:** HIGH -- this is a well-documented pattern. The dev spec's own example code contains this exact vulnerability.

---

### Pitfall 2: Photo Evidence Immutability Not Enforced at Storage Level

**What goes wrong:** The spec says "photos are NOT deletable after submission (audit trail)" but only enforces this at the application layer (controller/policy level). A database record update, direct filesystem access, or a future developer's mistake can delete or overwrite evidence photos. In a government enforcement system, tampered evidence can invalidate legal proceedings.

**Why it happens:** Laravel's default storage approach (`Storage::delete()`, `Storage::put()`) makes it trivially easy to overwrite or delete files. Without storage-level protection, the immutability guarantee is only as strong as the weakest controller.

**Consequences:**
- Evidence photos deleted or overwritten, undermining violation citations and legal cases
- Audit trail shows a record was created with a photo, but the photo file no longer exists on disk
- Loss of before/after photo pairs for waste disposal cases makes cleanup verification impossible
- Potential legal liability for the city

**Prevention:**
1. Store photo paths in a separate `evidence_photos` table with a `locked_at` timestamp set on creation. Never allow UPDATE or DELETE on rows where `locked_at` is not null.
2. Use an Eloquent Observer or model event to prevent any model update that would change photo path columns after initial creation:
   ```php
   protected static function booted(): void
   {
       static::updating(function (Violation $violation) {
           if ($violation->isDirty('photo_before') && $violation->getOriginal('photo_before')) {
               throw new ImmutableEvidenceException('Cannot modify submitted evidence photo.');
           }
       });
   }
   ```
3. Configure filesystem permissions so the web server user can write to evidence directories but a separate cron/backup process handles retention -- never delete from within the application.
4. Log all file operations via `spatie/laravel-activitylog` to detect any unauthorized modifications.
5. Implement a hash-based integrity check: store the SHA-256 hash of each uploaded photo and periodically verify files match their recorded hashes.

**Detection:** Weekly integrity check comparing stored file hashes against actual files on disk. Alert on any mismatch.

**Phase relevance:** Must be designed into the photo upload component in Phase 2 (first module implementation). Retrofitting immutability is painful.

**Confidence:** HIGH -- evidence immutability is a known requirement in law enforcement systems and the spec explicitly calls for it.

---

### Pitfall 3: Session Expiry Causes Data Loss on Long Forms

**What goes wrong:** An operator spends 10-15 minutes filling out a complex incident form (violation with photos, location details, OVR numbers). They click Submit. Laravel returns a 419 Page Expired error because the CSRF token expired with the session. All entered data is lost. The operator, accustomed to Excel where nothing is lost, immediately distrusts the system.

**Why it happens:** The spec sets `SESSION_LIFETIME=480` (8 hours), which seems generous. But database session drivers can behave unpredictably under load, and if an operator's browser tab has been open since the previous shift, the session is already expired before they start typing. Additionally, photo uploads that take time on slow government network connections can push the total form interaction time beyond expectations.

**Consequences:**
- Operators lose 10+ minutes of work repeatedly
- User adoption failure -- operators revert to Excel because "the system keeps losing my data"
- Government IT projects have a documented pattern of failing due to user rejection, not technical deficiency

**Prevention:**
1. Use Inertia's `useForm()` composable which preserves form state across page navigations
2. Implement client-side autosave to `localStorage` for all form data (excluding files):
   ```typescript
   watch(form.data(), (data) => {
       localStorage.setItem(`draft:${module}:${userId}`, JSON.stringify(data));
   }, { deep: true });
   ```
3. Add a session keepalive ping (Inertia v2's polling feature can serve this purpose -- poll a lightweight endpoint every 5 minutes)
4. On 419 errors, catch the error in an Inertia error handler and redirect to the form page with a flash message rather than showing a blank error page
5. Show a visual indicator when the session is about to expire (e.g., "Session expires in 5 minutes -- save your work")

**Detection:** Monitor server logs for 419 error frequency. If operators are hitting this more than once per week, the keepalive mechanism is not working.

**Phase relevance:** Phase 2 (first module with forms). Build the autosave composable once and reuse across all 7 modules.

**Confidence:** HIGH -- 419 errors are the #1 complaint in Laravel form-heavy applications, and government users are notoriously less tolerant of data loss than consumer app users.

---

### Pitfall 4: N+1 Query Explosion on Dashboard and Index Pages

**What goes wrong:** The dashboard aggregates data across 7 module tables with stats cards, charts, barangay breakdowns, and operator performance metrics. Each widget naively queries its own data. Index pages load records with barangay names, operator names, and created_by user names. Without eager loading, a page showing 25 violations triggers 25 queries for barangay, 25 for operator, and 25 for created_by -- 75+ extra queries per page load.

**Why it happens:** Every module model has `barangay_id`, `operator_id`, and `created_by` foreign keys. Developers building the first module get it right, but by module 4 or 5, the pattern is copied without the eager loading. The dashboard is even worse because it pulls from all 7 tables.

**Consequences:**
- Dashboard takes 5-10 seconds to load
- Index pages become sluggish as data grows beyond a few hundred records
- Database connection pool exhaustion under concurrent access from 14+ operators
- The control center environment (multiple operators on the same network) amplifies the impact

**Prevention:**
1. Enforce eager loading globally using `Model::preventLazyLoading()` in `AppServiceProvider` during development:
   ```php
   Model::preventLazyLoading(! $this->app->isProduction());
   ```
2. Create Eloquent API Resources for each module that define exactly which relationships to load
3. Use `DashboardStatsService` with raw aggregate queries (`DB::table()->selectRaw()`) for dashboard widgets -- do NOT load full Eloquent models just to count them
4. Use Inertia v2 deferred props for non-critical dashboard widgets so the page shell renders immediately:
   ```php
   return Inertia::render('Dashboard/Index', [
       'summaryCards' => $this->stats->getSummaryCards(), // immediate
       ...Inertia::defer(fn () => [
           'monthlyTrend' => $this->stats->getMonthlyTrend(),
           'barangayHeatmap' => $this->stats->getBarangayHeatmap(),
       ]),
   ]);
   ```
5. Add database indexes on all foreign key columns and frequently filtered columns (already partially specified in the dev spec, but verify completeness)

**Detection:** Use Laravel Debugbar or Telescope in development to catch N+1 queries. Set a query count threshold alert (e.g., warn if any page exceeds 20 queries).

**Phase relevance:** Phase 1 (set up `preventLazyLoading`), enforced in every subsequent phase.

**Confidence:** HIGH -- N+1 is the most common Laravel performance issue, and this system's relational structure guarantees it without prevention.

---

## Moderate Pitfalls

### Pitfall 5: Export Memory Exhaustion on Large Datasets

**What goes wrong:** PhpSpreadsheet loads entire datasets into memory to build Excel files. After 6-12 months of operation with 14+ operators logging incidents daily, a "export all violations for the year" request with 5,000+ rows causes PHP to hit its memory limit (128MB default) and the export fails with a fatal error or timeout.

**Why it happens:** PhpSpreadsheet uses approximately 1KB per cell. A violations table with 20 columns and 5,000 rows = 100,000 cells = ~100MB. Add cell styling (alternating row colors, bold headers, auto-width columns as specified) and memory doubles. The spec's `ReportExportService` shows no chunking or memory management.

**Prevention:**
1. Use chunked queries (`Model::query()->chunk(500, fn ...)`) when writing rows to the spreadsheet
2. Set explicit memory limits for export routes: `ini_set('memory_limit', '256M')` in the export controller
3. For exports exceeding 1,000 rows, queue the export job with `ShouldQueue` and notify the user when the file is ready for download (store in `storage/app/public/exports/` with a 24-hour TTL cleanup)
4. Consider CSV export as the default for large datasets (minimal memory overhead) with styled Excel as an option for reports under 500 rows
5. PhpWord (for Monthly Accommodation Report) is less memory-intensive but still requires chunked data loading for annual reports

**Detection:** Monitor PHP error logs for "Allowed memory size exhausted" on export routes. Track export file sizes and record counts.

**Phase relevance:** Phase for Reports & Exports. Must be designed with queued exports from the start, not retrofitted.

**Confidence:** HIGH -- PhpSpreadsheet memory issues are extensively documented with thousands of GitHub issues.

---

### Pitfall 6: Spatie Activity Log Table Bloat

**What goes wrong:** `spatie/laravel-activitylog` logs every create, update, and delete operation on all models. With 7 module tables, 14+ operators, and dozens of daily entries per operator, the `activity_log` table grows by hundreds of rows per day. After a year, it contains 50,000-100,000+ rows. Dashboard queries that show "recent activity feed" (last 20 records across all modules) become slow because they scan a massive table. Backups grow significantly.

**Why it happens:** The package logs everything by default, including property changes that serialize entire model attributes as JSON. A single violation update that changes `notes` and `action_taken` stores the full before/after state of both fields, potentially kilobytes per log entry.

**Prevention:**
1. Configure `$logAttributes` on each model to only log meaningful changes (not timestamps, not cached computed fields):
   ```php
   protected static $logAttributes = ['status', 'result', 'doc_number', 'operator_id'];
   protected static $logOnlyDirty = true;
   ```
2. Create a scheduled command to archive activity logs older than the retention period (spec says 1 year minimum):
   ```php
   // Monthly: move logs older than 13 months to an archive table or export to CSV
   Activity::where('created_at', '<', now()->subMonths(13))->delete();
   ```
3. Add an index on `activity_log.created_at` and `activity_log.subject_type` for the "recent activity feed" dashboard widget
4. Consider disabling logging on read-heavy models or batch import operations
5. Enable queue-based logging in the activitylog config to avoid slowing down write operations

**Detection:** Monitor `activity_log` table row count monthly. Alert if growth rate exceeds projections.

**Phase relevance:** Phase 1 (configure logging selectively from the start). The "log everything" default is the trap.

**Confidence:** MEDIUM -- the scale of this system (14 operators, 7 modules) is moderate; bloat becomes a real issue only after 6-12 months.

---

### Pitfall 7: TanStack Table Client-Side Filtering on Growing Datasets

**What goes wrong:** TanStack Table is set up with client-side filtering and sorting for convenience. It works fine with 50 records. After 3 months, the violations table has 2,000 records. Loading the Index page sends all 2,000 records as Inertia props (serialized as JSON in the page response). The page takes 4 seconds to load, the browser lags while rendering, and the JSON payload is 2MB+.

**Why it happens:** TanStack Table supports both client-side and server-side modes. The client-side mode is easier to implement (no need to wire up query parameters), so developers default to it. The spec mentions "paginated table (25 per page default)" but does not specify server-side pagination explicitly.

**Prevention:**
1. Implement server-side pagination, sorting, and filtering from day one. Use Inertia's URL-synced query parameters:
   ```php
   // Controller
   $violations = Violation::query()
       ->with(['barangay', 'operator', 'createdBy'])
       ->when($request->search, fn ($q, $s) => $q->where('doc_number', 'like', "%{$s}%"))
       ->when($request->barangay_id, fn ($q, $id) => $q->where('barangay_id', $id))
       ->orderBy($request->sort ?? 'created_at', $request->direction ?? 'desc')
       ->paginate($request->per_page ?? 25);
   ```
2. Configure TanStack Table with `manualPagination: true`, `manualSorting: true`, `manualFiltering: true`
3. Build a reusable `useServerTable` composable that syncs TanStack Table state with Inertia router.visit() calls
4. Use Inertia's `preserveState` and `preserveScroll` options to prevent jarring page reloads when changing filters
5. Never send full dataset as props -- always paginate on the server

**Detection:** Monitor Inertia page response payload sizes. Alert if any page response exceeds 500KB.

**Phase relevance:** Phase 2 (first module with data table). Build the server-side DataTable pattern once; all 7 modules reuse it.

**Confidence:** HIGH -- this is the most common mistake when using headless table libraries with Inertia.

---

### Pitfall 8: Role/Permission Cache Stale After Changes

**What goes wrong:** Admin changes an operator's role from `operator` to `enforcer`. The operator continues to see the old operator interface and can still create records. The change only takes effect after the operator logs out and back in, or after `php artisan permission:cache-reset` is run on the server.

**Why it happens:** `spatie/laravel-permission` aggressively caches roles and permissions in memory and in the cache store. Changes to roles/permissions are not automatically reflected for existing sessions.

**Prevention:**
1. Call `$user->forgetCachedPermissions()` after any role change:
   ```php
   $user->syncRoles([$newRole]);
   $user->forgetCachedPermissions();
   ```
2. In the admin user management controller, invalidate the affected user's session after role changes (force re-login):
   ```php
   DB::table('sessions')->where('user_id', $user->id)->delete();
   ```
3. Use both Spatie permissions (for middleware checks) AND Laravel Policies (for granular authorization). The spec already calls for both -- make sure they stay in sync.
4. Share current user permissions with the frontend via Inertia shared data (HandleInertiaRequests middleware) so Vue components can conditionally render UI elements, but NEVER rely on client-side checks alone

**Detection:** Test role changes in feature tests: change role, then immediately assert the new permissions are enforced without re-authentication.

**Phase relevance:** Phase 1 (Role setup). Must be validated before any module-specific authorization is built.

**Confidence:** HIGH -- documented in Spatie's own GitHub issues as a frequent source of bugs.

---

### Pitfall 9: File Storage Symlink Breaks on Deployment

**What goes wrong:** Photos uploaded via the system are accessible in development via `php artisan storage:link`. After deploying to the Ubuntu production server, the symlink breaks (wrong user permissions, different directory structure, or `storage:link` not run in the deploy script). All photo evidence becomes inaccessible -- broken image thumbnails across the entire system.

**Why it happens:** The symlink `public/storage -> storage/app/public` is fragile. Server migrations, permission changes, or deployment automation that runs as a different user than `www-data` can silently break it. The spec stores ALL photo evidence in `storage/app/public/`, so a broken symlink affects every module simultaneously.

**Prevention:**
1. Include `php artisan storage:link` in the deployment script and verify it succeeds
2. Set correct ownership: `chown -R www-data:www-data storage/app/public` after every deployment
3. For higher security, serve evidence photos through a controller route rather than direct symlink access:
   ```php
   Route::get('evidence/{module}/{path}', [EvidenceController::class, 'show'])
       ->where('path', '.*')
       ->middleware(['auth']);
   ```
   This also prevents unauthenticated access to evidence photos (symlinks expose files to anyone who knows the URL).
4. Add a health check endpoint that verifies the symlink exists and a test file is readable
5. Configure Nginx `client_max_body_size` to match Laravel's upload validation (spec says 10MB per photo, Nginx config shows 15M -- good, but verify consistency)

**Detection:** Health check endpoint that attempts to read a known file through the public storage URL. Run this check in the deployment pipeline.

**Phase relevance:** Phase 1 (infrastructure setup) and validated again in deployment phase.

**Confidence:** HIGH -- symlink issues are the most frequently reported Laravel deployment problem.

---

## Minor Pitfalls

### Pitfall 10: Inconsistent Date/Time Formats Across Modules

**What goes wrong:** The spec uses inconsistent time formats: some fields use `TIME` type (`violation_time TIME`), others use `VARCHAR(10)` with military format (`received_time VARCHAR(10) COMMENT 'e.g. 0955H'`). Frontend date pickers, PHP Carbon parsing, and MySQL date functions all handle these differently, leading to sorting failures, display inconsistencies, and query bugs.

**Prevention:**
1. Standardize all time columns as `TIME` type in the database, converting the `0955H` format to `09:55:00` at the application layer
2. Use a single date/time formatting composable on the frontend (`dayjs` is already in the spec's dependencies)
3. Store all dates as `DATE` or `DATETIME` columns, never as strings. Convert for display only.
4. Create a `FormatsDateTime` trait or use accessor/mutator patterns consistently across all models

**Phase relevance:** Phase 1 (migrations). Fixing inconsistent date types after data is entered requires a migration with data transformation.

**Confidence:** HIGH -- the spec itself demonstrates this inconsistency in the schema definitions.

---

### Pitfall 11: Violation Module Shared Model Creates Controller Complexity

**What goes wrong:** The spec uses a single `violations` table with a `has_ovr` boolean to distinguish "Traffic Violations with OVR" and "Traffic Violations without OVR." The `ViolationController` must handle both contexts with different form fields, validation rules, and display logic. Developers add conditionals everywhere. The controller becomes a 400-line mess of `if ($hasOvr)` branches.

**Prevention:**
1. Keep the single table (it is the correct data model) but create separate controllers: `ViolationWithOvrController` and `ViolationWithoutOvrController`
2. Use separate FormRequest classes for each variant with different validation rules
3. Use a shared `ViolationService` or Action class for common logic
4. Scope queries in each controller: `Violation::query()->where('has_ovr', true)` vs `->where('has_ovr', false)`
5. This mirrors the spec's separate route prefixes (`/violations/with-ovr` and `/violations/without-ovr`) -- make the controller separation match

**Phase relevance:** Phase where Traffic Violations module is built. Decide the controller structure before writing any code.

**Confidence:** MEDIUM -- this is a design judgment call, but the shared controller anti-pattern is common in CRUD systems with "variant" records.

---

### Pitfall 12: Excel Export Formatting Mismatch with Existing Reports

**What goes wrong:** The system generates Excel/Word exports, but the formatting does not match the existing reports that the CCTV Division Head has been producing manually. Column order is different, header text is slightly different, the city logo is missing, or the Monthly Accommodation Report layout does not match the template shared with higher government offices. The admin rejects the exports and continues using Excel manually.

**Prevention:**
1. Get exact copies of the current Excel/Word templates being produced manually BEFORE building exports
2. Build exports as pixel-perfect reproductions of the existing format first, then improve later
3. Use PhpWord template processing (`TemplateProcessor`) with a .docx template rather than building documents from code
4. Have the CCTV Division Head review and sign off on export output before marking the feature as complete
5. Store template files in `resources/templates/` for easy modification without code changes

**Detection:** Side-by-side comparison of generated exports with existing manual reports during UAT.

**Phase relevance:** Reports & Exports phase. Collect templates during Phase 1 requirements validation.

**Confidence:** HIGH -- this is the #1 reason government users reject automated reporting systems. The format IS the product for report consumers.

---

### Pitfall 13: Operator Management Edge Cases

**What goes wrong:** An operator is deactivated (`is_active = 0`) but their historical records still reference them. Dropdown menus for "assign operator" show deactivated operators, or worse, hide them and break existing records that reference them. A team reassignment changes an operator's team number, but historical records should reflect the team at the time of the incident.

**Prevention:**
1. Operator selection dropdowns should filter by `is_active = 1` for new records only
2. Show pages should display the assigned operator even if they are now inactive (with an "Inactive" badge)
3. Use soft deletes (`SoftDeletes` trait) on the Operator model instead of an `is_active` flag, or keep both
4. Consider storing the operator name directly on the incident record (denormalization) so historical records are immune to operator data changes
5. Never cascade-delete operator records -- use `ON DELETE SET NULL` (already in the spec, good)

**Phase relevance:** Phase where Operator Management module is built. Design foreign key behavior before creating any module migrations.

**Confidence:** MEDIUM -- standard CRUD consideration, but the government context makes it more consequential (records may be subpoenaed).

---

## Phase-Specific Warnings

| Phase Topic | Likely Pitfall | Mitigation |
|-------------|---------------|------------|
| Foundation / Infrastructure | Document number race conditions (#1) | Build and stress-test DocumentNumberService with DB locking before any module |
| Foundation / Infrastructure | Date/time format inconsistency (#10) | Standardize all date/time columns in migrations, create formatting traits |
| Foundation / Infrastructure | Storage symlink fragility (#9) | Set up authenticated file serving route, test deployment symlink |
| Foundation / Infrastructure | Activity log bloat defaults (#6) | Configure selective logging from day one, not "log everything" |
| Foundation / Infrastructure | Permission cache staleness (#8) | Build role sync with cache invalidation into UserController |
| First Module (CCTV Requests) | Session expiry data loss (#3) | Build autosave composable and session keepalive before first form |
| First Module (CCTV Requests) | Client-side table filtering (#7) | Build server-side DataTable composable; never send full dataset |
| First Module (CCTV Requests) | N+1 queries (#4) | Enable `preventLazyLoading()`, enforce eager loading patterns |
| Traffic Violations Module | Shared controller complexity (#11) | Separate controllers for with-OVR and without-OVR variants |
| Photo Upload (any module) | Evidence immutability not enforced (#2) | Build immutability into upload component and model events from first use |
| Reports & Exports | Memory exhaustion on large exports (#5) | Implement queued exports with chunked queries from the start |
| Reports & Exports | Format mismatch with existing reports (#12) | Collect actual templates before building; get sign-off from Division Head |
| Operator/User Management | Operator deactivation edge cases (#13) | Design soft-delete and dropdown filtering strategy before building |
| Dashboard | N+1 and slow aggregation (#4) | Use raw aggregate queries with deferred Inertia props for non-critical widgets |

---

## Sources

- [Backpack for Laravel: 4 Ways to Prevent Race Conditions](https://backpackforlaravel.com/articles/tutorials/4-ways-to-prevent-race-conditions-in-laravel)
- [Twilio: Prevent Race Conditions in Laravel with Atomic Locks](https://www.twilio.com/en-us/blog/developers/tutorials/prevent-race-conditions-laravel-atomic-locks)
- [Kraken Engineering: Avoiding Race Conditions Using MySQL Locks](https://engineering.kraken.tech/news/2025/01/20/mysql-race-conditions.html)
- [SQLines: MySQL Select and Update in Single Statement](https://www.sqlines.com/mysql/how-to/select-update-single-statement-race-condition)
- [PhpSpreadsheet Memory Saving Documentation](https://phpspreadsheet.readthedocs.io/en/latest/topics/memory_saving/)
- [PhpSpreadsheet GitHub Issue #629: Large File Memory](https://github.com/PHPOffice/PhpSpreadsheet/issues/629)
- [Laravel Excel Performance Documentation](https://docs.laravel-excel.com/4.x/exports/performance.html)
- [Spatie Activity Log GitHub Issue #639: Performance Impact](https://github.com/spatie/laravel-activitylog/issues/639)
- [Spatie Laravel Permission Documentation v7](https://spatie.be/docs/laravel-permission/v7/introduction)
- [Inertia.js v2 Deferred Props Documentation](https://inertiajs.com/deferred-props)
- [Adam Bailey: Inertia Deferred Data for Faster Dashboards](https://adambailey.io/blog/inertia-deferred-data)
- [TanStack Table Pagination Guide](https://tanstack.com/table/v8/docs/guide/pagination)
- [Medium: Stop Using storage:link](https://medium.com/@zulfikarditya/laravel-developers-you-must-stop-using-storage-link-use-a-route-for-serving-files-instead-e791082954ad)
- [Lexo: Laravel File Upload & Storage Best Practices](https://www.lexo.ch/blog/2025/08/file-upload-and-storage-in-laravel-best-practices/)
- [Benjamin Crozat: 419 Page Expired in Laravel](https://benjamincrozat.com/419-page-expired-laravel)
- [Brookings: Challenges and Solutions to Government IT Projects](https://www.brookings.edu/articles/doomed-challenges-and-solutions-to-government-it-projects/)
- [Third Stage Consulting: 10 Biggest Government IT Failures](https://www.thirdstage-consulting.com/10-biggest-government-it-failures/)
