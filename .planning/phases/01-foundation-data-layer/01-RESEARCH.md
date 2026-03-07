# Phase 1: Foundation & Data Layer - Research

**Researched:** 2026-03-07
**Domain:** Laravel authentication, RBAC, database migrations, audit logging, document numbering
**Confidence:** HIGH

## Summary

Phase 1 establishes the entire data layer and authentication system for the CCTV-MES application. The work decomposes into five major domains: (1) converting Fortify's existing email-based login to username-based login, (2) installing and configuring spatie/laravel-permission for RBAC with 3 roles, (3) creating all database migrations and Eloquent models for 8+ tables, (4) building a concurrency-safe document number generation service, and (5) configuring spatie/laravel-activitylog for comprehensive audit trailing with IP tracking.

The existing codebase is a fresh Laravel 12 + Vue 3 + Inertia v2 + Fortify project with working login, 2FA, password reset, and session management. The users table already exists with email-based auth. The project uses MySQL 8 in production and SQLite in-memory for testing. Three Spatie packages must be installed (permission, activitylog, medialibrary). All migrations for the full system are created upfront per user decision, though only foundation tables are actively used in this phase.

**Primary recommendation:** Install all three Spatie packages first, then modify the existing auth to use username, create all migrations in correct FK-dependency order, build models with relationships/casts/factories, implement the document number service with a dedicated counter table using DB-level `lockForUpdate()`, and configure activitylog with `tapActivity()` for automatic IP capture.

<user_constraints>

## User Constraints (from CONTEXT.md)

### Locked Decisions
- Disable Fortify self-service registration -- admin creates all accounts
- Login via `username` field (not email) -- change Fortify config from `email` to `username`
- Email is required on user accounts (not nullable) -- supports password reset
- Keep password reset (forgot password via email link) enabled
- Disable email verification -- admin creates accounts with known emails, verification is unnecessary
- Keep 2FA support (already scaffolded via Fortify)
- Keep login throttling (5 attempts, 1-minute lockout -- Fortify default)
- Create ALL database tables upfront in Phase 1 (barangays, operators, users, cctv_requests, violations, accidents, apprehensions, waste_disposals, electrical_incidents)
- Create ALL Eloquent models upfront with relationships, casts, and fillable attributes
- Use spatie/laravel-medialibrary for photo/file management instead of raw VARCHAR path columns -- remove photo_before, photo_after, photo_link, ovr_photo VARCHAR columns from migrations
- Install spatie/laravel-permission for RBAC
- Install spatie/laravel-activitylog for audit trail
- 18 Navotas barangays seeded with real names from spec
- 14 placeholder operators across 4 teams with 8-hour shift schedule (morning 6AM-2PM, afternoon 2PM-10PM, night 10PM-6AM)
- Seed one admin account only (admin/admin123) -- no operator or enforcer dev accounts
- Operators get fictional names with realistic badge numbers
- `operator_id` on users table is nullable -- only operator-role users are linked
- One-to-one relationship: each operator has exactly one user account
- Separate creation workflow: admin creates operator record first, then creates user account and links to existing operator

### Claude's Discretion
- Document number service implementation details (DB-level locking strategy)
- Migration ordering and foreign key setup
- Activity log configuration (which fields to track, log cleanup)
- Factory setup for all models (for testing)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope

</user_constraints>

<phase_requirements>

## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| FOUN-01 | User can log in with username and password (not email) | Fortify config `username => 'username'`, modify Login.vue, add `username` column to users migration |
| FOUN-02 | User session persists across browser refresh (8-hour timeout) | Session driver already `database`, set `SESSION_LIFETIME=480` in .env |
| FOUN-03 | User can enable/disable two-factor authentication | Already scaffolded via Fortify TwoFactorAuthenticatable trait -- no changes needed |
| FOUN-04 | Failed login throttled after 5 attempts (1-minute lockout) | Already configured in FortifyServiceProvider rate limiting -- no changes needed |
| FOUN-05 | System enforces 3 roles: admin, operator, enforcer via spatie/laravel-permission | Install package, publish config/migrations, create roles in seeder |
| FOUN-06 | Admin can assign roles to users | HasRoles trait on User model provides `assignRole()` / `syncRoles()` |
| FOUN-07 | All routes enforce server-side role/permission checks via middleware and policies | Register role/permission middleware aliases in bootstrap/app.php |
| FOUN-08 | 18 Navotas barangays seeded as reference data | BarangaySeeder with real names from dev spec |
| FOUN-09 | Operator records seeded with team, badge number, shift schedule | OperatorSeeder with 14 fictional operators across 4 teams |
| FOUN-10 | Document number service generates MMDDYY-#### format with module-specific suffixes using DB-level locking | DocumentNumberService with dedicated counter table, `lockForUpdate()` in transaction |
| FOUN-11 | All create/update/delete operations logged via spatie/laravel-activitylog with user, action, changed fields, IP, timestamp | LogsActivity trait on all models, `tapActivity()` for IP capture |
| FOUN-12 | Database migrations for all tables | Migrations created in FK-dependency order with proper indexes |

</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| spatie/laravel-permission | ^6.0 | Role-based access control | De facto standard for Laravel RBAC, 12K+ stars, supports Laravel 12 |
| spatie/laravel-activitylog | ^4.0 | Audit trail logging | Leading audit log package for Laravel, automatic model event tracking |
| spatie/laravel-medialibrary | ^11.0 | File/photo management | Enterprise-grade media handling, polymorphic relations, conversions |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| laravel/fortify | ^1.30 (installed) | Authentication backend | Already in use -- modify config for username login |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| spatie/laravel-permission | Manual RBAC with enum column | Spatie gives middleware, blade directives, caching; manual approach lacks these |
| spatie/laravel-activitylog | Manual observer-based logging | Spatie handles dirty tracking, old/new values, causer resolution automatically |
| spatie/laravel-medialibrary | Manual file upload with VARCHAR columns | Medialibrary handles conversions, collections, polymorphic relations; VARCHAR columns require manual cleanup |

**Installation:**
```bash
composer require spatie/laravel-permission spatie/laravel-activitylog "spatie/laravel-medialibrary"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-config"
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-config"
```

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Models/
│   ├── User.php              # Modified: +HasRoles, +LogsActivity, +username
│   ├── Barangay.php           # New: reference data
│   ├── Operator.php           # New: CCTV operators
│   ├── CctvRequest.php        # New: footage requests
│   ├── Violation.php          # New: traffic violations
│   ├── Accident.php           # New: vehicular accidents
│   ├── Apprehension.php       # New: formal apprehensions
│   ├── WasteDisposal.php      # New: waste disposal incidents
│   └── ElectricalIncident.php # New: electrical incidents
├── Services/
│   └── DocumentNumberService.php  # New: atomic doc number generation
database/
├── migrations/
│   ├── (existing 4 migrations)
│   ├── create_permission_tables.php      # Published from spatie/permission
│   ├── create_activity_log_table.php     # Published from spatie/activitylog
│   ├── create_media_table.php            # Published from spatie/medialibrary
│   ├── add_username_to_users_table.php   # Add username column, make required
│   ├── create_barangays_table.php
│   ├── create_operators_table.php
│   ├── modify_users_table.php            # Add operator_id, is_active, last_login_at
│   ├── create_document_number_counters_table.php
│   ├── create_cctv_requests_table.php
│   ├── create_violations_table.php
│   ├── create_accidents_table.php
│   ├── create_apprehensions_table.php
│   ├── create_waste_disposals_table.php
│   └── create_electrical_incidents_table.php
├── seeders/
│   ├── DatabaseSeeder.php     # Orchestrates seeding order
│   ├── RoleSeeder.php         # Creates admin, operator, enforcer roles
│   ├── BarangaySeeder.php     # 18 Navotas barangays
│   ├── OperatorSeeder.php     # 14 operators across 4 teams
│   └── AdminUserSeeder.php   # Single admin account (admin/admin123)
└── factories/
    ├── UserFactory.php        # Modified: +username field
    ├── BarangayFactory.php
    ├── OperatorFactory.php
    ├── CctvRequestFactory.php
    ├── ViolationFactory.php
    ├── AccidentFactory.php
    ├── ApprehensionFactory.php
    ├── WasteDisposalFactory.php
    └── ElectricalIncidentFactory.php
```

### Pattern 1: Fortify Username Login Configuration
**What:** Change Fortify from email-based to username-based authentication
**When to use:** This phase (FOUN-01)
**Steps:**
1. Change `config/fortify.php` line 48: `'username' => 'username'`
2. Remove `Features::registration()` and `Features::emailVerification()` from features array
3. Add `username` column to users migration (unique, required)
4. Update User model `$fillable` to include `username`
5. Update UserFactory to generate usernames
6. Update Login.vue: change email input to username text input
7. Update FortifyServiceProvider login view props: remove `canRegister`
8. Update existing auth tests to use `username` instead of `email`

```php
// config/fortify.php
'username' => 'username',

'features' => [
    Features::resetPasswords(),
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]),
],
```

### Pattern 2: Spatie Permission RBAC Setup
**What:** Register roles/permissions middleware and configure User model
**When to use:** FOUN-05, FOUN-06, FOUN-07

```php
// bootstrap/app.php - add middleware aliases
->withMiddleware(function (Middleware $middleware): void {
    $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

    $middleware->web(append: [
        HandleAppearance::class,
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
    ]);

    $middleware->alias([
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
    ]);
})
```

```php
// App\Models\User - add HasRoles trait
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;
    // ...
}
```

### Pattern 3: Document Number Service with DB Locking
**What:** Atomic sequential document number generation using a dedicated counter table
**When to use:** FOUN-10
**Why dedicated table:** Counting existing records (`COUNT(*)`) is unreliable under concurrent inserts and is vulnerable to race conditions. A counter table with `lockForUpdate()` guarantees unique sequential numbers.

```php
// Migration: create_document_number_counters_table.php
Schema::create('document_number_counters', function (Blueprint $table) {
    $table->id();
    $table->string('module', 30);       // e.g. 'cctv_request', 'violation_ovr'
    $table->date('date');                // The date portion for grouping
    $table->unsignedInteger('last_number')->default(0);
    $table->timestamps();
    $table->unique(['module', 'date']); // One counter per module per day
});
```

```php
// App\Services\DocumentNumberService.php
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DocumentNumberService
{
    /**
     * Generate a unique document number with format MMDDYY-####[-suffix].
     *
     * @param string $module Module identifier (e.g. 'cctv_request')
     * @param Carbon $date The date for the document
     * @param string $suffix Optional suffix (e.g. '-A', '-MA', '-R')
     */
    public function generate(string $module, Carbon $date, string $suffix = ''): string
    {
        return DB::transaction(function () use ($module, $date, $suffix) {
            $counter = DB::table('document_number_counters')
                ->where('module', $module)
                ->where('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            if ($counter) {
                $nextNumber = $counter->last_number + 1;
                DB::table('document_number_counters')
                    ->where('id', $counter->id)
                    ->update([
                        'last_number' => $nextNumber,
                        'updated_at' => now(),
                    ]);
            } else {
                $nextNumber = 1;
                DB::table('document_number_counters')->insert([
                    'module' => $module,
                    'date' => $date->toDateString(),
                    'last_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $datePart = $date->format('mdy'); // MMDDYY
            $seqPart = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            return "{$datePart}-{$seqPart}{$suffix}";
        });
    }
}
```

### Pattern 4: Activity Log with IP Tracking
**What:** Automatic audit trail on all models with IP address capture
**When to use:** FOUN-11

```php
// On each model that needs audit logging
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class CctvRequest extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('cctv_request');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('ip', request()->ip());
    }
}
```

### Pattern 5: Model with MediaLibrary (No VARCHAR photo columns)
**What:** Using spatie/laravel-medialibrary for photo management instead of VARCHAR columns
**When to use:** All models that have photos (violations, accidents, apprehensions, waste_disposals, electrical_incidents)

```php
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Violation extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo_before')->singleFile();
        $this->addMediaCollection('photo_after')->singleFile();
        $this->addMediaCollection('ovr_photo')->singleFile();
    }
}
```

### Anti-Patterns to Avoid
- **Counting records for sequence numbers:** `CctvRequest::whereDate(...)->count() + 1` races under concurrent requests. Use a dedicated counter table with `lockForUpdate()`.
- **Storing role as ENUM column on users table:** The dev spec shows `role ENUM('admin','operator','enforcer')` on users -- do NOT use this. Use spatie/laravel-permission's `roles` and `model_has_roles` tables instead. This enables multiple roles per user and middleware integration.
- **VARCHAR columns for photos:** Per user decision, use medialibrary's polymorphic `media` table instead of `photo_before`, `photo_after`, etc. columns.
- **Inline validation in controllers:** Always use Form Request classes.
- **Using `DB::` facade directly:** Prefer `Model::query()` per CLAUDE.md conventions, except for the DocumentNumberService where raw DB queries on the counter table are appropriate.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Role/permission management | Custom RBAC with enum column | spatie/laravel-permission v6 | Middleware, caching, blade directives, model traits, tested at scale |
| Audit trail logging | Custom observers on each model | spatie/laravel-activitylog v4 | Automatic dirty tracking, old/new values, causer resolution, log cleanup |
| File/photo management | VARCHAR columns + manual Storage calls | spatie/laravel-medialibrary v11 | Polymorphic, conversions, collections, responsive images, cleanup on delete |
| Login throttling | Custom rate limiter | Fortify built-in | Already configured, tested, follows security best practices |
| 2FA | Custom TOTP implementation | Fortify TwoFactorAuthenticatable | Already scaffolded, recovery codes, confirmation flow |
| Session management | Custom session handling | Laravel database sessions | Already configured, handles cleanup, browser persistence |

**Key insight:** All three Spatie packages are the Laravel ecosystem standard. They handle edge cases (cache invalidation for permissions, soft delete tracking for activity logs, orphan cleanup for media) that would take weeks to implement correctly from scratch.

## Common Pitfalls

### Pitfall 1: Migration Ordering with Foreign Keys
**What goes wrong:** Migrations fail because a table references another table that hasn't been created yet.
**Why it happens:** Laravel runs migrations in alphabetical/chronological order. If `create_cctv_requests_table` runs before `create_barangays_table`, the FK constraint fails.
**How to avoid:** Name migrations with timestamps that enforce correct order: barangays first, operators second, users modification third, then all module tables. The Spatie package migrations (permission, activitylog, media) should be published and run before custom migrations.
**Warning signs:** `SQLSTATE[HY000]: General error: 1824 Failed to open the referenced table` errors during `php artisan migrate`.

### Pitfall 2: SQLite vs MySQL Test Incompatibility
**What goes wrong:** Tests pass on SQLite (in-memory) but fail on MySQL, or vice versa, especially with `lockForUpdate()`.
**Why it happens:** phpunit.xml sets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`. SQLite does NOT support `SELECT ... FOR UPDATE` (it silently ignores it). The DocumentNumberService using `lockForUpdate()` will not actually lock in test environment.
**How to avoid:** For the DocumentNumberService concurrency test, either (a) accept that SQLite won't test true locking and add a comment explaining this, or (b) use a dedicated MySQL test for concurrency verification. Unit tests for the service's output format and sequence logic will still work on SQLite.
**Warning signs:** Concurrency tests passing on SQLite but duplicates appearing in production MySQL.

### Pitfall 3: Fortify Username Change Incomplete
**What goes wrong:** Login works with username but password reset breaks because it still expects `email` field.
**Why it happens:** Fortify's `username` config controls login only. Password reset uses the separate `email` config key. The reset form must still collect the email address.
**How to avoid:** Keep `'email' => 'email'` in fortify.php (the second config key). The password reset flow collects email address, which is separate from the username login flow. Ensure the users table has BOTH `username` (for login) AND `email` (for password reset).
**Warning signs:** Password reset form submits but user never receives email.

### Pitfall 4: Spatie Permission Cache Not Clearing
**What goes wrong:** Role assignments don't take effect, or removed permissions still work.
**Why it happens:** spatie/laravel-permission aggressively caches roles and permissions. After seeding or modifying roles, the cache must be cleared.
**How to avoid:** Run `app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()` in seeders. In tests, this happens automatically with `RefreshDatabase`.
**Warning signs:** Role changes only take effect after `php artisan cache:clear`.

### Pitfall 5: Activity Log IP is Null in Tests/CLI
**What goes wrong:** `request()->ip()` returns `null` in artisan commands, seeders, or queue jobs.
**Why it happens:** There's no HTTP request context when running from CLI.
**How to avoid:** Guard the `tapActivity` IP capture: `$activity->properties = $activity->properties->put('ip', request()?->ip())`. Use optional chaining.
**Warning signs:** `ErrorException: Attempt to read property on null` in seeders or queue jobs.

### Pitfall 6: Medialibrary Needs `storage:link`
**What goes wrong:** Uploaded files save to storage but URLs return 404.
**Why it happens:** Laravel's public disk requires a symlink from `public/storage` to `storage/app/public`.
**How to avoid:** Run `php artisan storage:link` during setup. For tests, this is not needed since tests don't serve files.
**Warning signs:** Files exist in `storage/app/public/` but browser gets 404 on `/storage/` URLs.

## Code Examples

### Migration: Add Username to Users Table
```php
// Source: Verified against existing users migration
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->unique()->after('name');
            $table->foreignId('operator_id')->nullable()->after('password')
                ->constrained('operators')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('operator_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }
};
```

### Seeder: 18 Navotas Barangays
```php
// Source: Dev spec section 5.1
$barangays = [
    'Tanza 1', 'Tanza 2', 'Tangos South', 'Tangos North',
    'San Roque', 'Daanghari', 'San Jose', 'Sipac-Almacen',
    'Navotas East', 'Navotas West', 'Bagumbayan South',
    'Bagumbayan North', 'Bangkulasi',
    'North Bay Boulevard North',
    'North Bay Boulevard South Dagat-Dagatan',
    'North Bay Boulevard South Proper',
    'North Bay Boulevard South Kaunlaran',
    'San Rafael Village',
];
```

### Seeder: Role Creation
```php
// Source: spatie/laravel-permission docs
use Spatie\Permission\Models\Role;

$roles = ['admin', 'operator', 'enforcer'];
foreach ($roles as $role) {
    Role::findOrCreate($role, 'web');
}
```

### Session Lifetime Configuration
```php
// .env change for 8-hour session (FOUN-02)
SESSION_LIFETIME=480
```

### HandleInertiaRequests: Share Roles
```php
// Source: Existing HandleInertiaRequests.php pattern
public function share(Request $request): array
{
    return [
        ...parent::share($request),
        'name' => config('app.name'),
        'auth' => [
            'user' => $request->user(),
            'roles' => $request->user()?->getRoleNames() ?? [],
        ],
        'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
    ];
}
```

### Model Example: Barangay with Full Setup
```php
// Source: Dev spec section 5.1 + project conventions
class Barangay extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'captain_name',
        'zone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('barangay');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->properties = $activity->properties->put('ip', request()?->ip());
    }
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| `$casts` property on models | `casts()` method | Laravel 11+ | Follow `casts()` method pattern (already used in User model) |
| `app/Http/Kernel.php` middleware | `bootstrap/app.php` middleware | Laravel 11+ | Register spatie middleware aliases in bootstrap/app.php |
| `Middlewares` (plural) namespace | `Middleware` (singular) namespace | spatie/permission v6 | Use `Spatie\Permission\Middleware\RoleMiddleware` not `Middlewares` |
| Manual registration in Kernel | Auto-discovery service providers | Laravel 11+ | Spatie packages auto-register, no manual provider registration needed |

**Deprecated/outdated:**
- `app/Http/Kernel.php`: Does not exist in Laravel 12; use `bootstrap/app.php`
- `Features::registration()`: Must be removed from fortify.php features array (user decision)
- `Features::emailVerification()`: Must be removed from fortify.php features array (user decision)
- ENUM `role` column on users table (dev spec pattern): Replaced by spatie/laravel-permission tables

## Open Questions

1. **Document number format: `mdY` vs `mdy`**
   - What we know: Dev spec shows `020425` as MMDDYY format and uses `Carbon::parse($date)->format('mdY')` which would produce `02042025` (8 chars, not 6)
   - What's unclear: The spec example `020425-0001` is 6 chars (MMDDYY), but the code sample uses `mdY` (MMDDYYYY = 8 chars)
   - Recommendation: Use `$date->format('mdy')` for 6-character MMDDYY format matching the spec examples. The dev spec code sample has a bug.

2. **Medialibrary queue configuration**
   - What we know: Medialibrary can queue image conversions. Queue driver is `database` in .env.
   - What's unclear: Whether image conversions are needed in Phase 1 (no UI for uploads yet)
   - Recommendation: Install medialibrary and define media collections on models, but defer conversion setup to later phases when upload UI is built. Set `'queue_conversions_by_default' => false` initially.

3. **Operator shift schedule storage format**
   - What we know: Dev spec says `shift_schedule VARCHAR(50)`, three shifts: morning 6AM-2PM, afternoon 2PM-10PM, night 10PM-6AM
   - What's unclear: Whether to store as text description or structured data
   - Recommendation: Use `ENUM('morning', 'afternoon', 'night')` column named `shift` instead of free-text `shift_schedule`. This enforces valid values and is more queryable. Create a PHP Enum for type safety.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest 4 with pestphp/pest-plugin-laravel |
| Config file | `phpunit.xml` (exists, uses SQLite in-memory) |
| Quick run command | `php artisan test --compact --filter=testName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| FOUN-01 | Login with username/password | feature | `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php -x` | Exists but needs modification (currently tests email login) |
| FOUN-02 | Session persists across refresh | feature | `php artisan test --compact --filter=SessionPersistence -x` | No -- Wave 0 |
| FOUN-03 | 2FA enable/disable | feature | `php artisan test --compact tests/Feature/Auth/TwoFactorChallengeTest.php -x` | Exists |
| FOUN-04 | Login throttling | feature | `php artisan test --compact --filter="rate limited" -x` | Exists |
| FOUN-05 | Role enforcement (3 roles) | feature | `php artisan test --compact tests/Feature/Auth/RoleAccessTest.php -x` | No -- Wave 0 |
| FOUN-06 | Admin assigns roles | feature | `php artisan test --compact tests/Feature/Auth/RoleAssignmentTest.php -x` | No -- Wave 0 |
| FOUN-07 | Role middleware on routes | feature | `php artisan test --compact tests/Feature/Auth/RoleMiddlewareTest.php -x` | No -- Wave 0 |
| FOUN-08 | 18 barangays seeded | feature | `php artisan test --compact tests/Feature/Seeders/BarangaySeederTest.php -x` | No -- Wave 0 |
| FOUN-09 | Operators seeded | feature | `php artisan test --compact tests/Feature/Seeders/OperatorSeederTest.php -x` | No -- Wave 0 |
| FOUN-10 | Doc number generation | unit+feature | `php artisan test --compact tests/Unit/DocumentNumberServiceTest.php -x` | No -- Wave 0 |
| FOUN-11 | Audit logging with IP | feature | `php artisan test --compact tests/Feature/AuditLogTest.php -x` | No -- Wave 0 |
| FOUN-12 | All migrations run cleanly | feature | `php artisan test --compact --filter="migrations" -x` | No -- Wave 0 (covered by RefreshDatabase in all tests) |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=testName`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Auth/AuthenticationTest.php` -- modify existing tests to use username instead of email
- [ ] `tests/Feature/Auth/RoleAccessTest.php` -- covers FOUN-05, FOUN-07
- [ ] `tests/Feature/Auth/RoleAssignmentTest.php` -- covers FOUN-06
- [ ] `tests/Feature/Seeders/BarangaySeederTest.php` -- covers FOUN-08
- [ ] `tests/Feature/Seeders/OperatorSeederTest.php` -- covers FOUN-09
- [ ] `tests/Unit/DocumentNumberServiceTest.php` -- covers FOUN-10 (format, sequence, suffixes)
- [ ] `tests/Feature/AuditLogTest.php` -- covers FOUN-11

## Sources

### Primary (HIGH confidence)
- [spatie/laravel-permission installation docs](https://spatie.be/docs/laravel-permission/v6/installation-laravel) - Installation, HasRoles trait, middleware setup
- [spatie/laravel-permission middleware docs](https://spatie.be/docs/laravel-permission/v6/basic-usage/middleware) - Middleware registration for Laravel 11+
- [spatie/laravel-activitylog installation docs](https://spatie.be/docs/laravel-activitylog/v4/installation-and-setup) - Installation and configuration
- [spatie/laravel-activitylog model events](https://spatie.be/docs/laravel-activitylog/v4/advanced-usage/logging-model-events) - LogsActivity trait, LogOptions, tapActivity
- [spatie/laravel-medialibrary installation docs](https://spatie.be/docs/laravel-medialibrary/v11/installation-setup) - Installation, InteractsWithMedia trait
- [Laravel Fortify docs](https://laravel.com/docs/12.x/fortify) - Username config, features array
- Existing codebase: `config/fortify.php`, `bootstrap/app.php`, `User.php`, `FortifyServiceProvider.php`

### Secondary (MEDIUM confidence)
- [Laravel pessimistic locking](https://laravel-news.com/managing-data-races-with-pessimistic-locking-in-laravel) - lockForUpdate() patterns
- [spatie/laravel-activitylog IP discussion](https://github.com/spatie/laravel-activitylog/discussions/849) - tapActivity for IP capture
- Dev spec `docs/CCTV_MES_Dev_Spec.md` - Database schema definitions, barangay list, document number formats

### Tertiary (LOW confidence)
- None -- all findings verified with primary or secondary sources

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - All three Spatie packages are widely documented, actively maintained, and explicitly support Laravel 12
- Architecture: HIGH - Patterns verified against existing codebase structure, Spatie official docs, and Laravel 12 conventions
- Pitfalls: HIGH - Migration ordering, SQLite locking limitations, Fortify dual-field config all verified through documentation and issue trackers

**Research date:** 2026-03-07
**Valid until:** 2026-04-07 (30 days -- stable packages, well-documented domain)
