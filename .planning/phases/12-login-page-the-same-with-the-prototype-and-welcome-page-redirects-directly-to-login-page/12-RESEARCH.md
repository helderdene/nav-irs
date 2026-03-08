# Phase 12: Login Page Redesign & Welcome Redirect - Research

**Researched:** 2026-03-08
**Domain:** Frontend UI (Vue/Inertia login page restyling) + Laravel routing (welcome page redirect)
**Confidence:** HIGH

## Summary

This phase is a purely cosmetic and routing change. The login page must be restyled from the default Laravel/Inertia auth layout (white background, minimal card) to a branded dark navy design matching the HTML prototype at `docs/cctv_prototype_4.html` (lines 2246-2445). The welcome page (`/`) must be changed from rendering a full Welcome.vue page to a conditional redirect (guest to `/login`, authenticated to `/dashboard`).

No new backend logic, models, migrations, or services are required. The existing Fortify authentication flow, form submission via Inertia `<Form>` component, and Wayfinder route imports remain unchanged. The work is: (1) replace the `Route::inertia('/', 'Welcome', ...)` with a redirect, (2) rewrite `Login.vue` and its auth layout for the dark branded design, (3) remove elements per user decisions (forgot password link, registration link, demo accounts section).

**Primary recommendation:** Rewrite Login.vue as a standalone full-screen page (bypassing AuthSimpleLayout.vue entirely) with inline dark styling, since the prototype design has no shared layout elements with other auth pages.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Dark navy background (#0a1628) matching the prototype, but skip decorative effects (glow orbs, grid pattern) for cleaner code
- Include Navotas city seal image (extracted from prototype) above the CCTV-MES heading
- "CCTV-MES" title with "NAVOTAS CITY MONITORING SYSTEM" subtitle in IBM Plex Mono
- Frosted glass card for the login form (rgba white bg + backdrop blur)
- Footer text: "CCTV-MES . Navotas City Government . 2026"
- Leading icons inside input fields: user icon for username, lock icon for password
- Dark-themed inputs with blue focus ring matching prototype
- White text on dark background
- Gradient blue button (135deg, #2563eb to #1d4ed8) with box-shadow glow
- Hover lift effect (translateY) matching prototype
- Login/arrow icon inside button
- No demo accounts section -- that was prototype-only
- Root URL `/` uses conditional redirect: guest users to /login, authenticated users to /dashboard
- Welcome.vue page no longer rendered (can be deleted or replaced with redirect logic)
- Keep "Remember me" checkbox, restyled for dark theme
- Remove "Forgot password?" link -- internal government app, admin handles password resets
- Remove registration link (already disabled)

### Claude's Discretion
- Exact spacing, padding, and responsive breakpoints
- How to handle the city seal asset (inline base64 vs image file)
- Entry animation approach (if any)
- Error message styling for dark theme

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Vue | v3 | Component framework | Already used throughout app |
| @inertiajs/vue3 | v2 | Form component, Head, page rendering | Already used for login form |
| Tailwind CSS | v4 | All styling via utility classes | App standard, `@theme inline` block for custom vars |
| lucide-vue-next | ^0.468 | Icons (User, Lock, LogIn) | Already used across the app |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| @/routes/login | Wayfinder | `store.form()` for login POST action | Already used in current Login.vue |
| Laravel Fortify | v1 | Handles login POST, rate limiting, 2FA redirect | No changes needed -- backend stays as-is |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Rewriting Login.vue standalone | Modifying AuthSimpleLayout.vue | Prototype design is so different from default auth layout that modifying the shared layout would hurt other auth pages (2FA challenge, confirm password). Standalone is cleaner. |
| Image file for seal | Base64 inline | Image file exists at `public/images/navotas-seal.png` (16KB). Use the file -- simpler, cacheable, already deployed. |
| Custom animation | None | A subtle fade-in on mount is fine but not required. Keep it simple with a CSS transition or skip entirely. |

**Installation:**
```bash
# No new dependencies needed -- everything is already installed
```

## Architecture Patterns

### Recommended Approach

**Login.vue** becomes a self-contained full-screen page:

```
resources/js/pages/auth/Login.vue  -- Complete rewrite (standalone dark layout)
resources/js/layouts/AuthLayout.vue -- No longer used by Login.vue
resources/js/pages/Welcome.vue -- Delete (no longer rendered)
routes/web.php -- Replace Route::inertia with redirect
```

### Pattern 1: Standalone Login Page (No Shared Auth Layout)

**What:** Login.vue renders its own full-screen dark background with centered card, rather than using AuthSimpleLayout.vue.

**When to use:** When the login page design is completely different from other auth pages.

**Why:** The prototype login screen (`docs/cctv_prototype_4.html` lines 2246-2382) is a dark navy full-screen design with branded elements. AuthSimpleLayout.vue is a minimal white-background centered card. Modifying the shared layout to support both designs would require conditional dark/light mode switching that adds complexity without benefit. Other auth pages (TwoFactorChallenge, ConfirmPassword) can keep using the existing layout.

**Example structure:**
```vue
<template>
  <Head title="Sign in" />
  <div class="fixed inset-0 flex items-center justify-center bg-[#0a1628] font-sans">
    <!-- Header: seal + title + subtitle -->
    <!-- Card: frosted glass form -->
    <!-- Footer -->
  </div>
</template>
```

### Pattern 2: Conditional Root Redirect

**What:** Replace `Route::inertia('/', 'Welcome', ...)` with a route that redirects based on auth status.

**When to use:** When the welcome page serves no purpose and should redirect to login or dashboard.

**Example (Laravel):**
```php
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');
```

**Important:** Keep the `home` route name. The existing `AuthenticationTest` asserts that logout redirects to `route('home')`. The redirect route maintains this name.

### Pattern 3: Dark-Themed Input with Leading Icon

**What:** Wrap the existing `<Input>` component in a relative container with an absolutely-positioned icon.

**Why not modify Input.vue:** The Input component is used across the entire app with light-theme styling. Adding dark variants would affect all forms. Instead, override styling via Tailwind classes on the Input component and position icons in the parent container.

**Example:**
```vue
<div class="relative">
  <UserIcon class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-white/25" />
  <Input
    class="pl-10 bg-white/6 border-white/10 text-white placeholder:text-white/30
           focus-visible:border-blue-500/60 focus-visible:bg-blue-500/8
           focus-visible:ring-blue-500/20"
  />
</div>
```

### Anti-Patterns to Avoid
- **Modifying shadcn Input/Checkbox/Button base components for dark theme:** These are used throughout the light-themed app. Override via Tailwind class props instead.
- **Deleting AuthSimpleLayout.vue:** Other auth pages (2FA challenge, confirm password) still use it.
- **Using inline styles:** The prototype HTML uses inline styles extensively. Convert everything to Tailwind utilities.
- **Using the base64 seal from prototype:** A proper image file already exists at `public/images/navotas-seal.png`. Use that instead.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Form submission/CSRF | Custom fetch/axios login | Inertia `<Form>` + Wayfinder `store.form()` | Already working, handles CSRF, redirects, error responses |
| Rate limiting | Custom throttle logic | Fortify built-in (already configured) | 5 attempts/min with IP+username key |
| 2FA redirect | Custom 2FA flow | Fortify automatic redirect to `two-factor.login` | Already tested and working |
| Icons | Custom SVGs | `lucide-vue-next` (UserIcon, LockIcon, LogInIcon) | Already installed, consistent with rest of app |

**Key insight:** This phase changes zero backend behavior. Fortify handles all authentication logic. The only changes are visual (Login.vue template/styles) and routing (welcome redirect).

## Common Pitfalls

### Pitfall 1: Breaking the `home` Route Name
**What goes wrong:** Deleting the welcome route entirely removes the `home` named route, breaking logout redirect and any other references.
**Why it happens:** The welcome route is named `home` and the AuthenticationTest asserts `$response->assertRedirect(route('home'))` on logout.
**How to avoid:** Keep the `home` route name on the new redirect route.
**Warning signs:** `AuthenticationTest::users can logout` test fails.

### Pitfall 2: Checkbox Hidden Value Not Sent
**What goes wrong:** The `remember` checkbox uses reka-ui's CheckboxRoot which may not emit a hidden input with the field name. In the current form, it works because Inertia `<Form>` handles form data collection.
**Why it happens:** The existing Login.vue uses `<Checkbox name="remember">` inside Inertia's `<Form>` component, which collects form data from named inputs.
**How to avoid:** Keep the same `<Checkbox id="remember" name="remember">` pattern. Do not switch to a custom checkbox implementation.
**Warning signs:** "Remember me" doesn't persist sessions.

### Pitfall 3: Forgot Password Prop Still Passed
**What goes wrong:** FortifyServiceProvider still passes `canResetPassword` prop. Removing it from the component's defineProps causes a TypeScript/Vue warning.
**Why it happens:** The prop is passed server-side regardless of whether the template uses it.
**How to avoid:** Either (a) keep the prop in defineProps but don't render the link, or (b) remove the prop from FortifyServiceProvider too. Option (a) is simpler and less disruptive.
**Warning signs:** Console warnings about unexpected props.

### Pitfall 4: Input Component Class Override Specificity
**What goes wrong:** Tailwind v4 with shadcn components may have specificity issues when overriding base styles via class prop.
**Why it happens:** The Input.vue base classes include `border-input`, `bg-transparent`, focus ring styles. Custom classes need to properly override these.
**How to avoid:** Use `!` modifier if needed (e.g., `!bg-white/6`) or ensure the override classes have equal/higher specificity. Test visually.
**Warning signs:** Inputs appear with mixed light/dark styling.

### Pitfall 5: Fortify `resetPasswords` Feature Still Enabled
**What goes wrong:** Even though the "Forgot password?" link is removed from Login.vue, the `/forgot-password` route still exists because `Features::resetPasswords()` is in fortify.php features array.
**Why it happens:** The decision is to remove the link, not the feature. Users could still navigate to `/forgot-password` directly.
**How to avoid:** This is acceptable -- the link is just hidden from the login page per user decision. Do NOT disable the Fortify feature unless explicitly asked.
**Warning signs:** None -- this is intentional.

## Code Examples

Verified patterns from the existing codebase:

### Current Login Form Submission Pattern (keep as-is)
```vue
<!-- Source: resources/js/pages/auth/Login.vue -->
<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { store } from '@/routes/login';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<Form
    v-bind="store.form()"
    :reset-on-success="['password']"
    v-slot="{ errors, processing }"
>
    <!-- form fields -->
</Form>
```

### Conditional Redirect Route (new)
```php
// Source: routes/web.php line 17 -- REPLACE
// Old: Route::inertia('/', 'Welcome', [...]);
// New:
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');
```

### Dark Input with Leading Icon (new pattern for this phase)
```vue
<div class="relative">
    <UserIcon class="pointer-events-none absolute left-3 top-1/2 size-[15px] -translate-y-1/2 text-white/25" />
    <Input
        id="username"
        type="text"
        name="username"
        required
        autofocus
        autocomplete="username"
        placeholder="e.g. maria.admin"
        class="h-10 rounded-[9px] border-white/10 bg-white/[0.06] pl-10 text-[13.5px] text-white
               placeholder:text-white/30
               focus-visible:border-blue-500/60 focus-visible:bg-blue-500/[0.08]
               focus-visible:ring-blue-500/20"
    />
</div>
```

### Gradient Button (new pattern for this phase)
```vue
<button
    type="submit"
    :disabled="processing"
    class="flex w-full items-center justify-center gap-2 rounded-[9px]
           bg-gradient-to-br from-blue-600 to-blue-700 px-4 py-3
           text-sm font-bold text-white shadow-[0_4px_16px_rgba(37,99,235,0.35)]
           transition-all hover:-translate-y-px hover:shadow-[0_6px_24px_rgba(37,99,235,0.45)]
           disabled:opacity-50 disabled:hover:translate-y-0"
>
    <Spinner v-if="processing" class="text-white" />
    <LogInIcon v-else class="size-[15px]" />
    Sign In
</button>
```

### Error Message Styling for Dark Theme
```vue
<div
    v-if="errors.username || errors.password"
    class="flex items-center gap-2 rounded-lg border border-red-600/30 bg-red-600/[0.12] px-3 py-2.5 text-[12.5px] text-red-300"
>
    <AlertCircleIcon class="size-3.5 shrink-0" />
    <span>{{ errors.username || errors.password }}</span>
</div>
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Route::inertia for welcome | Redirect closure | This phase | Removes unused Welcome.vue page |
| AuthSimpleLayout for login | Standalone dark Login.vue | This phase | Login page gets branded design |
| Light-themed login card | Frosted glass on dark navy | This phase | Matches prototype visual identity |

**Deprecated/outdated:**
- Welcome.vue: Delete after redirect is in place. No longer serves a purpose.

## Open Questions

1. **Frosted glass card `backdrop-filter: blur()`**
   - What we know: The prototype uses `backdrop-filter:blur(12px)` on the card. Tailwind v4 has `backdrop-blur-md` (12px) utility.
   - What's unclear: Whether `backdrop-blur` has any visual effect on a solid dark background with no content behind it.
   - Recommendation: Apply the class anyway for consistency. The visual effect is subtle (frosted edge appearance) and costs nothing.

2. **City seal image dimensions**
   - What we know: Prototype uses 80x80px inline with `drop-shadow(0 4px 20px rgba(37,99,235,0.4))`.
   - What's unclear: Exact dimensions of `public/images/navotas-seal.png` (16KB file).
   - Recommendation: Use `w-20 h-20 object-contain` (80px) with `drop-shadow` filter matching prototype. The file is already deployed.

3. **Entry animation**
   - What we know: Prototype has `loginIn` animation (fade + translateY over 0.4s).
   - What's unclear: Whether Inertia page transitions conflict with CSS entry animations.
   - Recommendation: Use a simple Vue `onMounted` + CSS class approach or skip entirely. Not a locked decision.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| P12-01 | Login page renders with dark design | feature | `php artisan test --compact --filter="login screen can be rendered"` | Existing test covers render |
| P12-02 | Guest user at `/` redirected to `/login` | feature | `php artisan test --compact tests/Feature/Auth/WelcomeRedirectTest.php` | New test needed |
| P12-03 | Authenticated user at `/` redirected to `/dashboard` | feature | `php artisan test --compact tests/Feature/Auth/WelcomeRedirectTest.php` | New test needed |
| P12-04 | Login form submission still works | feature | `php artisan test --compact --filter="users can authenticate"` | Existing test covers |
| P12-05 | Logout still redirects to home route | feature | `php artisan test --compact --filter="users can logout"` | Existing test covers |
| P12-06 | Remember me checkbox functions | feature | Manual verification (session persistence) | Manual |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Auth/WelcomeRedirectTest.php` -- covers P12-02, P12-03 (guest and auth redirect)

## Sources

### Primary (HIGH confidence)
- Existing codebase files directly examined:
  - `resources/js/pages/auth/Login.vue` -- current login page structure
  - `resources/js/layouts/auth/AuthSimpleLayout.vue` -- current auth layout
  - `resources/js/layouts/AuthLayout.vue` -- wrapper that delegates to AuthSimpleLayout
  - `routes/web.php` -- current welcome route (line 17)
  - `app/Providers/FortifyServiceProvider.php` -- Fortify view registration
  - `config/fortify.php` -- Fortify features config (resetPasswords enabled, username field)
  - `bootstrap/app.php` -- middleware configuration
  - `resources/css/app.css` -- theme variables, font-face declarations
  - `tests/Feature/Auth/AuthenticationTest.php` -- existing auth tests
  - `docs/cctv_prototype_4.html` (lines 2246-2445) -- prototype login design reference
  - `public/images/navotas-seal.png` -- city seal image (16KB, already deployed)

### Secondary (MEDIUM confidence)
- Tailwind CSS v4 utility classes for backdrop-blur, gradients, shadows -- based on Tailwind v4 conventions used throughout codebase

### Tertiary (LOW confidence)
- None

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- no new dependencies, all libraries already in use
- Architecture: HIGH -- straightforward Vue page rewrite + route change, no backend logic
- Pitfalls: HIGH -- identified from direct codebase examination (route names, test assertions, component props)

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- no library changes expected)
