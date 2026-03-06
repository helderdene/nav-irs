# Testing Patterns

**Analysis Date:** 2026-03-07

## Test Framework

**Runner:**
- Pest 4.x with `pestphp/pest-plugin-laravel` 4.x
- Config: `phpunit.xml`
- Underlying: PHPUnit 12.x

**Assertion Library:**
- Pest expectations (`expect()`) for value assertions
- Laravel HTTP test assertions (`assertOk()`, `assertRedirect()`, etc.) for response assertions
- Inertia testing helpers (`assertInertia()`) for page component assertions

**Run Commands:**
```bash
php artisan test --compact              # Run all tests
php artisan test --compact --filter=testName  # Filter specific test
php artisan test --compact tests/Feature/Auth/AuthenticationTest.php  # Run specific file
composer test                           # Full CI: config:clear + lint:check + test
composer ci:check                       # Full CI: npm lint + format + types + test
```

## Test File Organization

**Location:**
- Separate `tests/` directory (not co-located with source)
- Mirror app structure under `tests/Feature/`

**Naming:**
- Feature tests: `{Feature}Test.php` (e.g., `AuthenticationTest.php`, `ProfileUpdateTest.php`)
- Unit tests: `{Subject}Test.php` (e.g., `ExampleTest.php`)
- Test descriptions use natural language strings

**Structure:**
```
tests/
├── Feature/
│   ├── Auth/
│   │   ├── AuthenticationTest.php
│   │   ├── EmailVerificationTest.php
│   │   ├── PasswordConfirmationTest.php
│   │   ├── PasswordResetTest.php
│   │   ├── RegistrationTest.php
│   │   ├── TwoFactorChallengeTest.php
│   │   └── VerificationNotificationTest.php
│   ├── Settings/
│   │   ├── PasswordUpdateTest.php
│   │   ├── ProfileUpdateTest.php
│   │   └── TwoFactorAuthenticationTest.php
│   ├── DashboardTest.php
│   └── ExampleTest.php
├── Unit/
│   └── ExampleTest.php
├── Pest.php
└── TestCase.php
```

## Test Configuration

**Pest.php (`tests/Pest.php`):**
- Feature tests extend `Tests\TestCase` and use `RefreshDatabase` trait
- Custom expectation defined: `expect()->extend('toBeOne', ...)`
- Placeholder `something()` global helper function

```php
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');
```

**TestCase (`tests/TestCase.php`):**
- Minimal extension of `Illuminate\Foundation\Testing\TestCase`
- No custom setup or shared helpers

**PHPUnit XML (`phpunit.xml`):**
- Two suites: `Unit` and `Feature`
- SQLite in-memory database: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`
- Array-based drivers for cache, mail, session, queue
- Bcrypt rounds reduced to 4 for speed
- Pulse, Telescope, Nightwatch disabled

## Test Structure

**Pest Test Pattern (standard):**
```php
<?php

use App\Models\User;

test('descriptive lowercase sentence', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertOk();
});
```

**Key conventions:**
- Use `test()` function (not `it()`)
- Test names are descriptive lowercase sentences (no "it should" prefix)
- Arrange-Act-Assert structure
- Named routes via `route()` helper in all URL references
- No `describe()` blocks -- flat test structure per file

**Authentication:**
```php
// Acting as authenticated user
$this->actingAs($user)->get(route('dashboard'));

// With confirmed password session
$this->actingAs($user)
    ->withSession(['auth.password_confirmed_at' => time()])
    ->get(route('two-factor.show'));

// Testing guest access
$this->get(route('dashboard'));
$response->assertRedirect(route('login'));
```

**Response Assertions (chained):**
```php
$response
    ->assertSessionHasNoErrors()
    ->assertRedirect(route('profile.edit'));

$response
    ->assertSessionHasErrors('password')
    ->assertRedirect(route('profile.edit'));
```

**Inertia Page Assertions:**
```php
use Inertia\Testing\AssertableInertia as Assert;

$response->assertInertia(fn (Assert $page) => $page
    ->component('settings/TwoFactor')
    ->where('twoFactorEnabled', false),
);
```

**Expectation Assertions (Pest `expect()`):**
```php
expect($user->name)->toBe('Test User');
expect($user->email)->toBe('test@example.com');
expect($user->email_verified_at)->toBeNull();
expect($user->fresh())->toBeNull();
expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
expect($user->refresh()->email_verified_at)->not->toBeNull();
expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
```

## Mocking

**Framework:** Laravel facade fakes (not Mockery directly, though Mockery is available)

**Notification Faking:**
```php
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

Notification::fake();

// ... trigger notification ...

Notification::assertSentTo($user, ResetPassword::class);
Notification::assertNothingSent();
Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
    // Access notification data and perform additional assertions
    $response = $this->get(route('password.reset', $notification->token));
    $response->assertOk();
    return true;
});
```

**Event Faking:**
```php
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;

Event::fake();

// ... trigger event ...

Event::assertDispatched(Verified::class);
Event::assertNotDispatched(Verified::class);
```

**Rate Limiter Testing:**
```php
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

$response = $this->post(route('login.store'), [...]);
$response->assertTooManyRequests();
```

**What to Mock:**
- Notifications (use `Notification::fake()`)
- Events (use `Event::fake()`)
- Rate limiters (manually increment via `RateLimiter::increment()`)

**What NOT to Mock:**
- Database (uses real SQLite in-memory via `RefreshDatabase`)
- Authentication (use `actingAs()`)
- Session (use `withSession()`)
- HTTP requests to own app (use `$this->get()`, `$this->post()`, etc.)

## Fixtures and Factories

**Factory Usage:**
```php
// Basic factory
$user = User::factory()->create();

// Factory with custom attributes
User::factory()->create([
    'name' => 'Test User',
    'email' => 'test@example.com',
]);

// Factory states
$user = User::factory()->unverified()->create();
$user = User::factory()->withTwoFactor()->create();
```

**Available Factory States (`database/factories/UserFactory.php`):**
- `unverified()` - Sets `email_verified_at` to null
- `withTwoFactor()` - Sets two-factor secret, recovery codes, and confirmed timestamp

**Default Factory Password:**
- All factory users have password `'password'` (cached via `Hash::make('password')`)
- Use `'password'` when testing login: `['password' => 'password']`

**Manual Two-Factor Setup (when needing custom values):**
```php
$user->forceFill([
    'two_factor_secret' => encrypt('test-secret'),
    'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
    'two_factor_confirmed_at' => now(),
])->save();
```

**Faker Usage:**
- Use `fake()` global helper (not `$this->faker`): `fake()->name()`, `fake()->unique()->safeEmail()`

**Location:**
- `database/factories/UserFactory.php`

## Coverage

**Requirements:** None enforced (no coverage thresholds configured)

**View Coverage:**
```bash
php artisan test --coverage
```

## Test Types

**Feature Tests:**
- Primary test type used in this project
- Located in `tests/Feature/`
- Use `RefreshDatabase` trait (configured globally in `Pest.php`)
- Test full HTTP request/response cycle through controllers
- Organized by feature domain: `Auth/`, `Settings/`

**Unit Tests:**
- Located in `tests/Unit/`
- Minimal usage (only boilerplate `ExampleTest.php`)
- Do NOT use `RefreshDatabase` (not configured in `Pest.php` for Unit)

**E2E Tests:**
- Not configured in this project

## Common Patterns

**Page Render Tests:**
```php
test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});
```

**Form Submission Tests:**
```php
test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
});
```

**Validation Error Tests:**
```php
test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('user-password.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('user-password.edit'));
});
```

**Guest Access Tests:**
```php
test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});
```

**Feature Flag / Skip Pattern:**
```php
test('two factor challenge can be rendered', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    // ... test logic ...
});
```

**Email Verification Test Pattern:**
```php
use Illuminate\Support\Facades\URL;

$verificationUrl = URL::temporarySignedRoute(
    'verification.verify',
    now()->addMinutes(60),
    ['id' => $user->id, 'hash' => sha1($user->email)],
);

$response = $this->actingAs($user)->get($verificationUrl);
```

**Using `from()` for Redirect Assertions:**
```php
// Set referrer to assert redirect back to specific page
$this->actingAs($user)
    ->from(route('profile.edit'))
    ->delete(route('profile.destroy'), ['password' => 'wrong-password']);
```

## Creating New Tests

**Command:**
```bash
php artisan make:test --pest {TestName}           # Feature test (default)
php artisan make:test --pest --unit {TestName}     # Unit test
```

**Checklist for new tests:**
1. Use `test()` function with lowercase descriptive name
2. Use named routes via `route()` -- never hardcode URLs
3. Create users via `User::factory()` -- use states when applicable
4. Assert responses with chained assertions
5. Use `expect()` for value assertions on models/data
6. Fake notifications/events when testing side effects
7. Test both success and failure paths (valid + invalid input)
8. Use `$this->actingAs($user)` for authenticated routes
9. Use `->from(route(...))` when testing redirect-back behavior

---

*Testing analysis: 2026-03-07*
