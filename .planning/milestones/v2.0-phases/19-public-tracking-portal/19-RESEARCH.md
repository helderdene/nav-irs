# Phase 19: Public Tracking Portal - Research

**Researched:** 2026-03-16
**Domain:** Laravel/Inertia public page, unauthenticated route, rate limiting, data exposure control
**Confidence:** HIGH

## Summary

Phase 19 is a narrowly scoped feature: a single public page at `/track` where reporters enter their tracking number and see a minimal status card. The implementation sits entirely within the existing stack (Laravel 12, Inertia v2, Vue 3, Tailwind v4) and requires no new dependencies. The primary technical concerns are: (1) correctly routing outside the auth middleware group while still running Inertia middleware, (2) rate-limiting the POST lookup to prevent tracking number enumeration, and (3) ensuring the controller returns only PRTL-02-safe fields with no PII or internal data leakage.

The codebase already has all the building blocks: `Ticket` model, `StatusBadge` component, `TicketFactory` with multiple states, and the Login.vue page as a visual reference. The UI-SPEC is approved and provides detailed design contracts. GuestLayout is the only new layout, and it is a thin `<slot />` wrapper.

**Primary recommendation:** Create a dedicated `TrackController` with `show()` (GET) and `lookup()` (POST) methods, a `TrackTicketRequest` form request for validation, and a single `Track.vue` page that toggles between input and result states based on the `ticket` prop.

<user_constraints>

## User Constraints (from CONTEXT.md)

### Locked Decisions
- Match the dark login page aesthetic: #0a1628 background, Navotas city seal, "CCTV-MES" title, frosted glass card
- Centered single-card layout -- input form and result both inside the frosted glass card
- Result appears inline on the same page (no navigation to a separate result page)
- Minimal footer with city hotline or CCTV division contact number at the bottom
- Mobile-responsive -- centered card works naturally on all screen sizes
- Inertia Vue page (`resources/js/pages/Track.vue`) with a new GuestLayout (no sidebar/auth)
- GuestLayout is a minimal shell -- no sidebar, no navigation, just a `<slot />` for page content
- Lookup uses Inertia `useForm` POST to `/track` -- server returns same page with ticket data as props
- Reuses existing Vue components: `StatusBadge` for status display
- Static "NVT-" prefix label fixed to the left of the input field -- user types only the 6-character code
- Auto-uppercase as user types -- matches NVT-XXXXXX format, prevents case-sensitivity issues
- Both Enter key and Track button submit the form (standard form behavior)
- Generic "not found" message for both invalid format AND valid-but-nonexistent numbers
- Same generic message prevents information leakage about which tracking numbers exist
- Clean status card with exactly these safe fields: tracking number, status badge, incident type, date reported, last updated timestamp
- No timeline -- just the current status card (PRTL-02 safe fields only)
- Incident type shows human-readable general category
- Same StatusBadge component with same color scheme as internal ticket views
- "Check another" link/button below the result card that resets the form
- Route: `/track` -- short, memorable
- Login page includes a "Track your report" link below the Sign In button
- Rate-limited: Laravel throttle middleware to prevent brute-force scanning
- Route is outside the `auth` middleware group -- fully public, works in incognito with no session

### Claude's Discretion
- GuestLayout internal structure and styling
- Exact frosted glass card CSS and responsive breakpoints
- Input field styling, Track button design, loading state
- Error message styling (inline alert vs toast)
- Footer content and styling
- Exact rate limit threshold (10/min suggested, Claude can adjust)
- Controller method organization (single TrackController or method on existing controller)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope

</user_constraints>

<phase_requirements>

## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| PRTL-01 | Reporter can check ticket status on public page by entering tracking number (no login required) | TrackController outside auth group, `/track` GET+POST routes, TrackTicketRequest validation, `Track.vue` page with `useForm` POST |
| PRTL-02 | Public portal shows only safe info (incident type, date, status, last updated) -- no PII or internal data | Controller selects only safe fields from Ticket model, no reporter_name/phone/department/resolution_notes/creator in response. Test verifies absence of PII fields. |

</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend controller, routing, rate limiting, form request validation | Project framework |
| Inertia.js | v2 (server + client) | Render Track.vue page, handle form POST with useForm | Project SPA approach |
| Vue 3 | v3 | Track.vue page component, GuestLayout | Project frontend framework |
| Tailwind CSS | v4 | Dark theme styling matching Login.vue | Project styling |
| Wayfinder | v0 | TypeScript route generation for `/track` routes | Project convention for all route references |
| Pest | v4 | Feature tests for TrackController | Project test framework |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| lucide-vue-next | (installed) | Search icon on Track button, AlertCircle for errors | Icons in Track.vue |
| class-variance-authority | (installed) | Used internally by StatusBadge | Reused component dependency |

### Alternatives Considered
None -- all decisions are locked to the existing stack. No new packages needed.

**Installation:**
```bash
# No new packages needed. Everything is already installed.
```

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      TrackController.php          # New: show() + lookup()
    Requests/
      Track/
        TrackTicketRequest.php     # New: validation for tracking code
resources/
  js/
    layouts/
      GuestLayout.vue             # New: minimal <slot /> wrapper
    pages/
      Track.vue                   # New: public tracking page
routes/
  web.php                         # Modified: add /track routes outside auth group
```

### Pattern 1: Dedicated Controller for Public Route
**What:** A `TrackController` with two methods: `show()` renders the empty form, `lookup()` handles POST, looks up the ticket, returns the page with safe data or validation error.
**When to use:** This phase only.
**Example:**
```php
// TrackController.php
class TrackController extends Controller
{
    private const INCIDENT_TYPE_LABELS = [
        'cctv_request' => 'CCTV Request',
        'violation' => 'Traffic Violation',
        'accident' => 'Vehicular Accident',
        'apprehension' => 'Apprehension',
        'waste_disposal' => 'Waste Disposal',
        'electrical_incident' => 'Electrical Incident',
    ];

    public function show(): Response
    {
        return Inertia::render('Track');
    }

    public function lookup(TrackTicketRequest $request): Response
    {
        $code = $request->validated('code');
        $trackingNumber = 'NVT-' . strtoupper($code);

        $ticket = Ticket::where('tracking_number', $trackingNumber)->first();

        if (!$ticket) {
            return Inertia::render('Track', [
                'errors' => ['code' => 'No report found with this tracking number. Please check and try again.'],
            ]);
        }

        return Inertia::render('Track', [
            'ticket' => [
                'tracking_number' => $ticket->tracking_number,
                'status' => $ticket->status->value,
                'incident_type_label' => self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type] ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type)),
                'created_at' => $ticket->created_at?->toISOString(),
                'updated_at' => $ticket->updated_at?->toISOString(),
            ],
        ]);
    }
}
```

### Pattern 2: Form Request for Public Validation
**What:** A `TrackTicketRequest` that does NOT require authorization (public route) and validates the 6-character code.
**When to use:** For the POST `/track` lookup.
**Example:**
```php
// TrackTicketRequest.php
class TrackTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public route, no auth required
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:6', 'alpha_num'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Please enter a tracking number.',
            'code.size' => 'No report found with this tracking number. Please check and try again.',
            'code.alpha_num' => 'No report found with this tracking number. Please check and try again.',
        ];
    }
}
```

### Pattern 3: Rate Limiting via Named Limiter
**What:** Define a named rate limiter `track-lookup` in `FortifyServiceProvider` (or `AppServiceProvider`) and apply `throttle:track-lookup` middleware to the POST route.
**When to use:** On the POST `/track` route.
**Example:**
```php
// In a service provider boot():
RateLimiter::for('track-lookup', function (Request $request) {
    return Limit::perMinute(10)->by($request->ip());
});

// In routes/web.php:
Route::post('track', [TrackController::class, 'lookup'])
    ->name('track.lookup')
    ->middleware('throttle:track-lookup');
```

### Pattern 4: Inertia useForm POST for Lookup
**What:** Track.vue uses `useForm` to POST the code, server returns the same page with ticket data as props.
**When to use:** Form submission in Track.vue.
**Example:**
```typescript
// Track.vue <script setup>
import { useForm } from '@inertiajs/vue3';
import { lookup } from '@/actions/App/Http/Controllers/TrackController';

const form = useForm({ code: '' });

function submit() {
    form.post(lookup().url, {
        preserveScroll: true,
    });
}
```

### Pattern 5: GuestLayout as Minimal Wrapper
**What:** A layout component with no sidebar, no auth state, just `<slot />`. Track.vue defines it via Inertia `defineOptions({ layout: GuestLayout })` or wraps content in `<GuestLayout>`.
**When to use:** For all public pages (currently just Track.vue).
**Example:**
```vue
<!-- GuestLayout.vue -->
<template>
    <div>
        <slot />
    </div>
</template>
```
```vue
<!-- Track.vue uses persistent layout -->
<script setup lang="ts">
import GuestLayout from '@/layouts/GuestLayout.vue';
defineOptions({ layout: GuestLayout });
</script>
```

### Anti-Patterns to Avoid
- **Exposing PII in props:** Never include reporter_name, reporter_phone, department, resolution_notes, creator, or timeline in the public ticket response.
- **Returning 404 for not-found tracking numbers:** This leaks information about which tracking numbers exist vs. don't. Always return the same generic error.
- **Using the existing TicketController:** The existing controller is behind auth middleware and handles internal ticket operations. A separate controller keeps public and internal concerns cleanly separated.
- **Validating tracking number format client-side only:** Server-side validation via FormRequest is essential since client-side can be bypassed.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Rate limiting | Custom IP tracking/counting | Laravel `RateLimiter::for()` + `throttle` middleware | Built-in, handles cache, headers, 429 response |
| Form validation | Inline controller validation | `TrackTicketRequest` FormRequest class | Project convention (CLAUDE.md requires FormRequest) |
| Route generation | Hardcoded URLs in Vue | Wayfinder `@/actions/...` imports | Project convention, type-safe |
| Status badge display | Custom status styling | Existing `StatusBadge.vue` component | Already handles all TicketStatus values with proper colors |
| Tracking number prefix | Custom input masking library | CSS prefix + maxlength + toUpperCase | Simple enough for static prefix, no library needed |

**Key insight:** This feature is almost entirely glue code connecting existing pieces. The Ticket model, StatusBadge, Inertia form patterns, and rate limiting are all already in the project. The only novel work is the controller's safe-field filtering and the Track.vue page layout.

## Common Pitfalls

### Pitfall 1: PII Leakage in Inertia Props
**What goes wrong:** Including sensitive ticket fields (reporter_name, reporter_phone, department, resolution_notes, creator) in the Inertia page props, even if the Vue template doesn't render them. Inertia sends ALL props as JSON in the page response, visible in browser DevTools.
**Why it happens:** Copy-pasting from TicketController's `show()` method which returns full ticket data.
**How to avoid:** Build the ticket response array from scratch with ONLY the 5 safe fields. Never spread or merge from the full model.
**Warning signs:** Test should assert that the response does NOT contain banned fields.

### Pitfall 2: EnsureUserIsActive Middleware on Public Route
**What goes wrong:** The `EnsureUserIsActive` middleware is appended to the `web` middleware group and runs on ALL web routes, including `/track`.
**Why it happens:** It's globally applied in `bootstrap/app.php`.
**How to avoid:** The middleware already handles this correctly -- it checks `$request->user()` first and only acts if a user is present. No action needed. But be aware it runs.
**Warning signs:** None -- this is a non-issue after code review confirmed the null check.

### Pitfall 3: HandleInertiaRequests Shared Data for Unauthenticated Users
**What goes wrong:** The shared `auth.user` prop will be `null` and `moduleCounts` will be `null` for unauthenticated visitors. This is fine but Track.vue must not assume these exist.
**Why it happens:** HandleInertiaRequests middleware runs on all web routes and already handles null user gracefully.
**How to avoid:** Track.vue should not reference `$page.props.auth` or `$page.props.moduleCounts`. The GuestLayout has no sidebar to consume these.
**Warning signs:** Console errors about accessing properties of null.

### Pitfall 4: Session Required for Inertia CSRF
**What goes wrong:** Inertia POST requests require a valid CSRF token, which requires a session. The `/track` route uses the `web` middleware group which includes `StartSession` and `VerifyCsrfToken` by default.
**Why it happens:** Standard Laravel web middleware stack.
**How to avoid:** This works correctly out of the box. The `web` middleware group starts a session even for unauthenticated users. The Inertia client automatically sends the CSRF token. No special handling needed.
**Warning signs:** 419 errors on POST -- would indicate middleware misconfiguration.

### Pitfall 5: Rate Limit Response for Inertia
**What goes wrong:** When rate-limited, Laravel returns a 429 response. Inertia may not handle this gracefully by default.
**Why it happens:** Default throttle middleware returns HTTP 429 with no Inertia-specific error handling.
**How to avoid:** Register a custom exception handler for `ThrottleRequestsException` or let Inertia's default error page handle 429. Alternatively, the `TrackController` can catch the exception and return a user-friendly message. The simplest approach: Inertia's error modal will show for 429s, which is acceptable for rate-limited abuse scenarios.
**Warning signs:** Blank page or unhandled error when hitting rate limit.

### Pitfall 6: INCIDENT_TYPE_LABELS Duplication
**What goes wrong:** The `INCIDENT_TYPE_LABELS` constant is already duplicated in `TicketController`, `DashboardService`, and `TicketExport`. Adding it to `TrackController` makes it 4 copies.
**Why it happens:** No centralized label resolution exists yet.
**How to avoid:** For this phase, pragmatically duplicate the constant (matching existing pattern). Extracting it to a shared helper is a refactoring concern outside phase scope. The planner should note this as tech debt but not block on it.
**Warning signs:** Labels get out of sync between internal and public views.

## Code Examples

Verified patterns from the existing codebase:

### Route Registration Outside Auth Group
```php
// routes/web.php -- add BEFORE the auth middleware group
Route::get('track', [TrackController::class, 'show'])->name('track.show');
Route::post('track', [TrackController::class, 'lookup'])
    ->name('track.lookup')
    ->middleware('throttle:track-lookup');
```

### Safe Ticket Data Array (PRTL-02 compliant)
```php
// Only these 5 fields are exposed publicly:
$safeData = [
    'tracking_number' => $ticket->tracking_number,
    'status' => $ticket->status->value,
    'incident_type_label' => self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type]
        ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type)),
    'created_at' => $ticket->created_at?->toISOString(),
    'updated_at' => $ticket->updated_at?->toISOString(),
];
```

### Login.vue Link Addition
```vue
<!-- Add below the Sign In button, inside the frosted glass card -->
<a
    href="/track"
    class="mt-3 block text-center text-sm text-white/40 transition-colors hover:text-white/60"
>
    Track your report
</a>
```

### Tracking Code Uppercase Input
```vue
<input
    v-model="form.code"
    type="text"
    maxlength="6"
    class="uppercase font-mono"
    @input="form.code = form.code.toUpperCase()"
    placeholder="XXXXXX"
/>
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Kernel.php middleware registration | `bootstrap/app.php` `withMiddleware()` | Laravel 11+ | Rate limiter definition stays in ServiceProvider, but middleware alias/application is in bootstrap/app.php |
| `$casts` property | `casts()` method | Laravel 11+ | TicketStatus cast already uses `casts()` method -- consistent |
| Hardcoded route URLs in Vue | Wayfinder TypeScript route functions | Project convention | `lookup().url` instead of hardcoded `/track` |

**Deprecated/outdated:**
- None relevant to this phase. All approaches match current Laravel 12 patterns.

## Open Questions

1. **Rate limit exact threshold**
   - What we know: User suggested 10/minute per IP. Fortify login uses 5/minute.
   - What's unclear: Optimal number for legitimate re-checking vs. enumeration prevention.
   - Recommendation: Use 10/minute as suggested. The tracking number space (30^6 = 729M combinations) makes brute-force infeasible even at 10/min.

2. **Error handling for Inertia validation vs. not-found**
   - What we know: Both format validation failure and not-found should show the same generic message.
   - What's unclear: Whether to use Inertia's `errors` bag (from FormRequest) or a custom `error` flash/prop.
   - Recommendation: Use FormRequest validation for format errors (populates `errors.code`). For valid-format-but-not-found, manually return error via `back()->withErrors(['code' => '...'])` or Inertia redirect back with errors. The Vue side checks `form.errors.code` either way.

3. **`updated_at` semantic correctness**
   - What we know: CONTEXT.md specifies "last updated timestamp." The Ticket model's `updated_at` column updates on any model change.
   - What's unclear: Whether `updated_at` accurately reflects the "last status update" or if it includes other field changes.
   - Recommendation: Use `updated_at` -- it is the most recent timestamp for any ticket change, which is the correct semantic for "last updated" from the reporter's perspective. It requires no additional queries.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` (SQLite in-memory) |
| Quick run command | `php artisan test --compact --filter=TrackController` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| PRTL-01 | GET /track renders Track page without auth | Feature | `php artisan test --compact --filter="guest can GET /track"` | Wave 0 |
| PRTL-01 | POST /track with valid tracking number returns ticket data | Feature | `php artisan test --compact --filter="POST /track with valid"` | Wave 0 |
| PRTL-01 | POST /track with invalid/nonexistent returns generic error | Feature | `php artisan test --compact --filter="POST /track with invalid"` | Wave 0 |
| PRTL-02 | Response contains ONLY safe fields | Feature | `php artisan test --compact --filter="does not expose"` | Wave 0 |
| PRTL-02 | Response does NOT contain PII fields | Feature | `php artisan test --compact --filter="does not expose"` | Wave 0 |
| PRTL-01 | Rate limiting prevents excessive lookups | Feature | `php artisan test --compact --filter="rate limit"` | Wave 0 |
| PRTL-01 | Incognito/no-session access works | Feature | `php artisan test --compact --filter="guest can GET /track"` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=TrackController`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/TrackControllerTest.php` -- covers PRTL-01, PRTL-02
- Framework install: not needed (Pest already configured)
- Fixtures: `TicketFactory` already has all needed states (default, withReporter, assigned, etc.)

## Sources

### Primary (HIGH confidence)
- Codebase inspection: `app/Models/Ticket.php` -- model structure, fillable fields, casts
- Codebase inspection: `app/Http/Controllers/TicketController.php` -- INCIDENT_TYPE_LABELS, safe field selection pattern
- Codebase inspection: `routes/web.php` -- route structure, auth middleware group boundary
- Codebase inspection: `bootstrap/app.php` -- middleware configuration, web middleware group composition
- Codebase inspection: `app/Http/Middleware/HandleInertiaRequests.php` -- shared props null-safety for unauthenticated users
- Codebase inspection: `app/Http/Middleware/EnsureUserIsActive.php` -- null-safe user check, won't block public routes
- Codebase inspection: `resources/js/pages/auth/Login.vue` -- exact design reference for dark theme, frosted glass card
- Codebase inspection: `resources/js/components/StatusBadge.vue` -- CVA variants, status keys including all TicketStatus values
- Codebase inspection: `app/Services/TrackingNumberService.php` -- NVT- prefix, 6-char code, CHARSET definition
- Codebase inspection: `app/Providers/FortifyServiceProvider.php` -- RateLimiter pattern
- Codebase inspection: `database/factories/TicketFactory.php` -- factory states for testing
- Codebase inspection: `tests/Feature/TicketControllerTest.php` -- test patterns, Inertia assertions
- Phase CONTEXT.md: all locked decisions
- Phase UI-SPEC.md: visual and interaction contracts

### Secondary (MEDIUM confidence)
- Laravel 12 rate limiting via `RateLimiter::for()` + `throttle:name` middleware -- standard Laravel pattern, verified in existing codebase usage

### Tertiary (LOW confidence)
- None -- all findings verified against codebase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- entirely existing stack, no new dependencies
- Architecture: HIGH -- follows established project patterns (controller, form request, Inertia page, Pest tests)
- Pitfalls: HIGH -- all identified through codebase inspection, especially the PII leakage and middleware concerns
- Code examples: HIGH -- derived from actual codebase patterns

**Research date:** 2026-03-16
**Valid until:** indefinite (stable internal patterns, no external API dependencies)
