# Stack Research

**Domain:** Incident Ticketing & Processing (v2.0 additions to CCTV-MES)
**Researched:** 2026-03-16
**Confidence:** HIGH

## Scope of This Document

This file covers ONLY new stack additions required for v2.0. The existing foundation is stable and non-negotiable:

| Already Installed | Version | Do Not Change |
|-------------------|---------|---------------|
| Laravel | ^12.0 | Core framework |
| PHP | 8.4+ | Runtime |
| Vue 3 + Inertia.js 2 | ^3.5 / ^2.0 | SPA bridge |
| MySQL | 8.0+ | Database |
| Tailwind CSS | v4 | Styling |
| spatie/laravel-permission | ^7.2 | RBAC |
| spatie/laravel-activitylog | ^4.12 | Audit trail |
| spatie/laravel-medialibrary | ^11.21 | File management |
| maatwebsite/excel | ^3.1 | Excel exports |
| barryvdh/laravel-dompdf | ^3.1 | PDF exports |
| shadcn-vue / reka-ui | ^2.9 | UI components |
| @tanstack/vue-table | ^8.21 | DataTable |
| Chart.js + vue-chartjs | ^4.5 / ^5.3 | Charts |

---

## New Stack: What to Add for v2.0

### PHP Packages (Composer)

| Package | Version | Purpose | Why |
|---------|---------|---------|-----|
| `laravel/vonage-notification-channel` | `^3.3` | Built-in SMS channel via Vonage | First-party Laravel package. v3.3.4 released 2026-02-24, supports Laravel 8–13. Used as the **default driver** in the pluggable SMS abstraction because it ships with Laravel's own notification infrastructure. Vonage has Philippine coverage via Nexmo. |
| `laravel-notification-channels/twilio` | `^4.1` | SMS channel via Twilio | Community notification channel, 7.5M+ installs, actively maintained (v4.1.3 released 2026-01-13). Supports Laravel 11/12 + PHP 8.2+. Use as the **alternative driver** — better Philippines reach than Vonage for some operators, but requires paid account. |
| `guzzlehttp/guzzle` | `^7.0` | HTTP client for SMS drivers | Required by both Vonage and Twilio notification channels, and for the custom Semaphore driver. Already a transitive dependency of Laravel — just add explicitly if sending HTTP requests directly in the custom channel. |

### Supporting PHP: Custom Semaphore Channel (No External Package)

Do NOT install any existing Semaphore package (`humans/semaphore-sms`, `artisan/laravel-semaphore`, `bluesea-cms/semaphore`). The reasons:

- `humans/semaphore-sms` v5.0.1 was last released November 2023, has no Laravel version constraints in `composer.json`, and requires only `php: >=7.1` — it will work but is stagnant.
- `artisan/laravel-semaphore` is officially abandoned.
- `bluesea-cms/semaphore` has 0 stars, 0 watchers, no releases, and is marked `dev-master`.

**Instead: write a 50-line custom `SemaphoreChannel` class.** The Semaphore API is a simple REST endpoint (`POST https://api.semaphore.co/api/v4/messages`) authenticated by an API key with a form-encoded body. This is a one-file implementation — adding a dead package for 50 lines of HTTP logic is not worth the maintenance risk.

### NPM Packages (None Required)

The existing frontend stack (shadcn-vue, TanStack Table, vue-sonner for toasts, @vueuse/core) is sufficient for:
- Ticket list/detail views
- Status lifecycle UI (existing DataTable + badge components)
- Public tracking portal (standalone Inertia page with a guest layout)

No new frontend packages are needed for v2.0.

---

## Architecture: Pluggable SMS Driver

The SMS driver must be swappable without code changes (provider TBD per PROJECT.md). Use Laravel's service container to implement a strategy pattern:

```php
// app/Contracts/SmsDriver.php
interface SmsDriver
{
    public function send(string $to, string $message): void;
}

// Concrete drivers:
// app/Sms/VonageDriver.php       -- uses laravel/vonage-notification-channel
// app/Sms/TwilioDriver.php       -- uses laravel-notification-channels/twilio
// app/Sms/SemaphoreDriver.php    -- custom Guzzle HTTP client

// Bound in AppServiceProvider:
$this->app->bind(SmsDriver::class, config('sms.driver') === 'semaphore'
    ? SemaphoreDriver::class
    : (config('sms.driver') === 'twilio' ? TwilioDriver::class : VonageDriver::class));
```

The `SmsNotification` class uses this contract via its `via()` method, keeping all SMS logic behind a single swappable interface. Add `SMS_DRIVER=semaphore` to `.env`.

**Notification class pattern:**

```php
// app/Notifications/TicketStatusSms.php
class TicketStatusSms extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['sms']; // custom channel registered in service provider
    }

    public function toSms(object $notifiable): string
    {
        return "Ticket #{$this->ticket->tracking_number}: {$this->ticket->status}. Track: {$this->url}";
    }
}
```

---

## Architecture: Queue for SMS Dispatch

The jobs migration (`0001_01_01_000002_create_jobs_table.php`) already exists in the project. Switch `QUEUE_CONNECTION=database` in `.env` for v2.0.

SMS notifications MUST be queued (`ShouldQueue`). The operator triggers an SMS, the HTTP response returns immediately, and the queue worker dispatches the API call asynchronously. This prevents Semaphore/Twilio API latency (200–800ms) from blocking the operator's UI.

The `composer run dev` script already starts a queue worker (`php artisan queue:listen --tries=1 --timeout=0`). No infrastructure changes needed.

---

## Architecture: Public Tracking Portal

The tracking portal is an unauthenticated Inertia page. The correct pattern in Laravel 12 + Inertia 2:

- Register a `web` route without the `auth` middleware group — e.g. `Route::get('/track', ...)` in a separate `routes/public.php` included from `bootstrap/app.php`.
- Exclude the route from `HandleInertiaRequests` shared-props auth data (or simply include null-safe auth props that the portal page ignores).
- Use a separate Vue layout (`GuestLayout.vue`) — this already exists in the project for the login page. Reuse it or create a `PublicLayout.vue` variant.
- The tracking lookup is a plain Inertia GET — pass `tracking_number` as a query param, return ticket status as props. No AJAX/API route needed.

---

## Architecture: Tracking Number Generation

Do NOT install `laravel-nanoid`, hashids packages, or any external ID library. Use a deterministic format generated in a service class:

```
Format: TKT-YYYYMMDD-XXXX
Example: TKT-20260316-0042
```

- Increment counter resets daily (or use a sequence table).
- Use `DB::transaction` with `lockForUpdate` — same pattern as the existing `DocumentNumberService`.
- This is already a solved pattern in the codebase. Replicate it.

External ID packages add a dependency for what is genuinely a 10-line database query.

---

## What NOT to Add

| Avoid | Why | Use Instead |
|-------|-----|-------------|
| Any existing Semaphore Composer package | All available packages are either abandoned, unmaintained (last release 2023), or have zero community adoption. Risk outweighs a 50-line custom implementation. | Custom `SemaphoreChannel` using Guzzle |
| Laravel Echo + Pusher / Reverb | Real-time WebSocket infrastructure is explicitly out of scope (PROJECT.md). | Inertia v2 polling on ticket detail page |
| `spatie/laravel-notification-log` | Useful for debugging SMS failures, but ticket status changes are already logged by `spatie/laravel-activitylog` (already installed). | spatie/laravel-activitylog `logActivity()` calls |
| `laravel-nanoid` / `vinkla/hashids` | External package for a 10-line custom tracking number generator. The codebase already has `DocumentNumberService` with the same pattern. | Custom `TrackingNumberService` |
| Redis / Horizon | Over-engineered for a 14-operator deployment. The `database` queue driver with MySQL handles low-volume SMS dispatch well. | Laravel `database` queue driver (already exists) |
| Twilio Verify / Vonage Verify | OTP verification services — not required. The system sends outbound status updates only, not inbound verification. | Standard Twilio/Vonage SMS channel |
| `pinia` / any state manager | Inertia 2 handles all server state via props. Ticket status updates return via Inertia reload. | Inertia's `router.reload()` + `useForm` |

---

## Installation

```bash
# Option A: Semaphore as SMS provider (Philippines-local, cheaper)
# No composer package needed -- custom SemaphoreChannel only needs Guzzle (already a transitive dep)
# Add to .env: SMS_DRIVER=semaphore, SEMAPHORE_API_KEY=xxx, SEMAPHORE_SENDER_NAME=NAVOTAS

# Option B: Vonage as SMS provider
composer require laravel/vonage-notification-channel:^3.3
# Add to .env: SMS_DRIVER=vonage, VONAGE_KEY=xxx, VONAGE_SECRET=xxx, VONAGE_SMS_FROM=Navotas

# Option C: Twilio as SMS provider
composer require laravel-notification-channels/twilio:^4.1
# Add to .env: SMS_DRIVER=twilio, TWILIO_ACCOUNT_SID=xxx, TWILIO_AUTH_TOKEN=xxx, TWILIO_FROM=+1...

# Queue configuration (no new package needed, table already exists)
# Set QUEUE_CONNECTION=database in .env
```

Only install the package for the chosen provider. The driver interface ensures the rest of the code is identical regardless of which is installed.

---

## Alternatives Considered

| Recommended | Alternative | When to Use Alternative |
|-------------|-------------|-------------------------|
| Custom `SemaphoreChannel` (50 lines) | `humans/semaphore-sms` v5.0.1 | If the package releases a v6 with explicit Laravel 12 support and active maintenance. As of March 2026, it hasn't. |
| `laravel/vonage-notification-channel` as default | `laravel-notification-channels/twilio` as default | When the City IT confirms Twilio is the preferred vendor. Twilio has better delivery reporting but costs more per message than Semaphore for Philippine numbers. |
| `database` queue driver | Redis + Horizon | If the system scales to >100 SMS/day or needs real-time queue monitoring. For v2.0's 14-operator deployment, database queues are sufficient. |
| Custom tracking number (YYYYMMDD-XXXX) | UUID | UUID is harder for operators to communicate verbally and search for. A sequential, date-partitioned code is more useful in a government operations context. |

---

## Version Compatibility for New Additions

| Package | PHP | Laravel | Notes |
|---------|-----|---------|-------|
| `laravel/vonage-notification-channel@^3.3` | ^8.0 | 8–13 | v3.3.4 released 2026-02-24. Confirmed Laravel 12 compatible. |
| `laravel-notification-channels/twilio@^4.1` | ^8.2 | 11–12 | v4.1.3 released 2026-01-13. Confirmed PHP 8.2+, Laravel 12. |
| Custom `SemaphoreChannel` | 8.4 | 12 | Uses `guzzlehttp/guzzle` which is already a transitive dependency. No new constraint. |
| `database` queue driver | — | 12 | Built into Laravel. Migration table already exists in the project. |

---

## Sources

- [Semaphore API docs](https://semaphore.co/docs) — REST endpoint, auth method, rate limits (120 req/min standard), Philippines-only coverage. Verified 2026-03-16. (HIGH confidence)
- [laravel/vonage-notification-channel on Packagist](https://packagist.org/packages/laravel/vonage-notification-channel) — v3.3.4, released 2026-02-24, Laravel 8–13 support. (HIGH confidence)
- [laravel-notification-channels/twilio on Packagist](https://packagist.org/packages/laravel-notification-channels/twilio) — v4.1.3, released 2026-01-13, Laravel 11–12, PHP 8.2+, 7.5M installs. (HIGH confidence)
- [Laravel 12.x Notifications docs](https://laravel.com/docs/12.x/notifications) — Custom channel registration, `via()` pattern, `ShouldQueue` integration. (HIGH confidence)
- [Laravel 12.x Queues docs](https://laravel.com/docs/12.x/queues) — Database queue driver, `after_commit`, notification dispatch. (HIGH confidence)
- [humans/semaphore-sms on Packagist](https://packagist.org/packages/humans/semaphore-sms) — v5.0.1, last released Nov 2023, requires PHP >=7.1 only. Investigated and rejected. (HIGH confidence)
- [andreasnij/laravel-sms-notification-channel on GitHub](https://github.com/andreasnij/laravel-sms-notification-channel) — v1.2 (Feb 2025), supports Twilio and Vonage, but not Semaphore. Considered but not recommended because it doesn't add Semaphore support and adds a dependency layer. (MEDIUM confidence)
- Composer.json inspection of current project — confirmed existing packages: maatwebsite/excel, barryvdh/laravel-dompdf, jobs migration table present. (HIGH confidence)

---
*Stack research for: CCTV-MES v2.0 — Incident Ticketing & Processing*
*Researched: 2026-03-16*
