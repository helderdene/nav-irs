# Codebase Concerns

**Analysis Date:** 2026-03-07

## Tech Debt

**Commented-Out MustVerifyEmail Interface:**
- Issue: The `User` model has `MustVerifyEmail` commented out (`// use Illuminate\Contracts\Auth\MustVerifyEmail;`), but the application has email verification enabled via Fortify features and the `ProfileController` checks `$request->user() instanceof MustVerifyEmail`. Because the interface is not implemented, `mustVerifyEmail` will always be `false` on the frontend, making the verification prompt in `resources/js/pages/settings/Profile.vue` dead code.
- Files: `app/Models/User.php` (line 5), `app/Http/Controllers/Settings/ProfileController.php` (line 23), `resources/js/pages/settings/Profile.vue` (lines 83-102)
- Impact: Users who change their email address will not see the "your email is unverified" prompt. Email verification flows via `config/fortify.php` (`Features::emailVerification()`) still work for registration, but the profile update path silently skips re-verification.
- Fix approach: Either implement `MustVerifyEmail` on the `User` model (`class User extends Authenticatable implements MustVerifyEmail`) or remove the dead `mustVerifyEmail` check from `ProfileController` and `Profile.vue`.

**Placeholder Dashboard:**
- Issue: The `Dashboard.vue` page contains only placeholder patterns (`PlaceholderPattern` components) with no real content. This is scaffolding from the starter kit that has not been replaced with application-specific content.
- Files: `resources/js/pages/Dashboard.vue`
- Impact: The primary authenticated landing page has no functionality. Any new feature development needs this to be addressed first.
- Fix approach: Replace placeholder patterns with actual dashboard content based on application requirements.

**Welcome Page is Starter Kit Boilerplate:**
- Issue: `Welcome.vue` is 842 lines of starter kit marketing/welcome page content. It loads an external font from `https://rsms.me/inter/inter.css` directly in the `<Head>` tag rather than bundling it.
- Files: `resources/js/pages/Welcome.vue`
- Impact: External font dependency creates a network request to a third-party domain. The page content is generic starter kit marketing copy, not application-specific.
- Fix approach: Replace with application-specific landing page. Bundle the Inter font locally via npm (`@fontsource/inter`) or include in the project's CSS pipeline.

**Unused `something()` Function in Pest Config:**
- Issue: `tests/Pest.php` defines an empty `something()` helper function that does nothing (`// ..`). This is leftover scaffolding.
- Files: `tests/Pest.php` (lines 44-47)
- Impact: Minimal; cosmetic tech debt.
- Fix approach: Remove the empty function.

**Unused `toBeOne` Custom Expectation:**
- Issue: A custom Pest expectation `toBeOne` is defined but never used in any test.
- Files: `tests/Pest.php` (lines 29-31)
- Impact: Minimal; cosmetic tech debt.
- Fix approach: Remove if unused, or keep if it serves as a template for future custom expectations.

**SSR Enabled but Bundle Path Commented Out:**
- Issue: The Inertia SSR configuration has `'enabled' => true` but the bundle path is commented out (`// 'bundle' => base_path('bootstrap/ssr/ssr.mjs')`). The `vite.config.ts` defines an SSR entry point at `resources/js/ssr.ts` and the `ssr.ts` file exists, but the commented-out bundle path in config suggests SSR may not be fully set up for production.
- Files: `config/inertia.php` (lines 18-23), `vite.config.ts` (line 12), `resources/js/ssr.ts`
- Impact: SSR will use default settings which may work, but the intentionally commented-out line suggests incomplete configuration. In production, SSR may fail silently or not function as expected.
- Fix approach: Either fully configure SSR with the correct bundle path uncommented, or set `'enabled' => false` if SSR is not needed.

## Security Considerations

**Full User Model Shared via Inertia:**
- Risk: The `HandleInertiaRequests` middleware shares `$request->user()` directly as a prop. While the `User` model has `$hidden` attributes for `password`, `two_factor_secret`, `two_factor_recovery_codes`, and `remember_token`, the entire user model (including any future fields) is serialized to the frontend on every request.
- Files: `app/Http/Middleware/HandleInertiaRequests.php` (line 42), `app/Models/User.php` (lines 32-37)
- Current mitigation: The `$hidden` array prevents sensitive fields from serialization.
- Recommendations: Use an explicit data structure or API Resource for the shared user data instead of the raw model. This prevents accidentally exposing new fields added to the model in the future. Example: share only `['id', 'name', 'email', 'avatar', 'email_verified_at']`.

**`v-html` Used for QR Code SVG:**
- Risk: The `TwoFactorSetupModal.vue` component renders `qrCodeSvg` using `v-html`, which can be an XSS vector if the SVG content is ever tampered with.
- Files: `resources/js/components/TwoFactorSetupModal.vue` (line 173)
- Current mitigation: The SVG data comes from a trusted Fortify endpoint via authenticated fetch. The `useTwoFactorAuth` composable fetches from the application's own backend.
- Recommendations: Low risk given the trusted source, but consider sanitizing SVG content with a library like `DOMPurify` before rendering, especially if the backend source changes.

**2FA API Requests Lack CSRF Token:**
- Risk: The `useTwoFactorAuth` composable uses `fetch()` directly without including CSRF tokens or Inertia headers. The requests to QR code, secret key, and recovery code endpoints may fail or be vulnerable depending on middleware configuration.
- Files: `resources/js/composables/useTwoFactorAuth.ts` (lines 20-30)
- Current mitigation: These are GET requests to Fortify endpoints that rely on session-based authentication (cookie-based). CSRF is only enforced on state-changing requests (POST, PUT, DELETE).
- Recommendations: Ensure these endpoints are GET-only. If any state-changing fetch calls are added in the future, include the XSRF-TOKEN cookie value as an `X-XSRF-TOKEN` header.

**No Authorization Policies:**
- Risk: The application has no authorization policies or gates. All access control relies on route-level middleware (`auth`, `verified`, `password.confirm`).
- Files: No `app/Policies/` directory exists.
- Current mitigation: The application scope is limited (user can only manage their own profile/password/2FA). Each controller action uses `$request->user()` which implicitly scopes to the authenticated user.
- Recommendations: As the application grows beyond user self-management, implement policies for any resource that could be accessed by multiple users. This is not a current vulnerability but a gap that could become one.

**Session Encryption Disabled by Default:**
- Risk: Session data is stored unencrypted in the database (`'encrypt' => env('SESSION_ENCRYPT', false)`).
- Files: `config/session.php` (line 50)
- Current mitigation: Database sessions are stored server-side, so they are not exposed to the client. The session cookie is HTTP-only and same-site.
- Recommendations: Enable session encryption in production (`SESSION_ENCRYPT=true`) if the database is shared or could be accessed by unauthorized parties.

**Unencrypted Cookies for Appearance and Sidebar State:**
- Risk: The `appearance` and `sidebar_state` cookies are excluded from encryption in `bootstrap/app.php`. These are low-sensitivity UI preference cookies.
- Files: `bootstrap/app.php` (line 17)
- Current mitigation: These cookies contain only `light`/`dark`/`system` and `true`/`false` values, so the risk is negligible.
- Recommendations: None needed; this is an acceptable trade-off for SSR-compatible theme detection.

## Performance Bottlenecks

**External Font Loading on Welcome Page:**
- Problem: The Welcome page loads the Inter font from `https://rsms.me/` via two `<link>` tags in the `<Head>` component, adding an external network dependency and render-blocking request.
- Files: `resources/js/pages/Welcome.vue` (lines 17-18)
- Cause: External CDN font loading adds DNS resolution + connection + download latency.
- Improvement path: Bundle the Inter font locally using npm (`@fontsource/inter`), or self-host the font files in `public/fonts/`.

**Entire User Model Serialized on Every Request:**
- Problem: The full `User` Eloquent model is serialized to JSON on every Inertia response via shared props, even for pages that do not need user data.
- Files: `app/Http/Middleware/HandleInertiaRequests.php` (line 42)
- Cause: `$request->user()` triggers a database query and full model serialization on every request.
- Improvement path: Use `fn () => $request->user()` (lazy evaluation) or `Inertia::lazy()` / `Inertia::optional()` to defer user data loading. Alternatively, share only required fields.

## Fragile Areas

**`useCurrentUrl` Composable - Module-Level State:**
- Files: `resources/js/composables/useCurrentUrl.ts` (lines 25-28)
- Why fragile: The `usePage()` call and `computed` reactive reference are created at module scope (outside the composable function). This works in the client-side SPA context but could cause issues with SSR or testing where module-level state persists across requests.
- Safe modification: Move the `usePage()` and `currentUrlReactive` inside the `useCurrentUrl()` function body.
- Test coverage: No frontend tests exist.

**`useTwoFactorAuth` Composable - Module-Level Refs:**
- Files: `resources/js/composables/useTwoFactorAuth.ts` (lines 32-35)
- Why fragile: The `errors`, `manualSetupKey`, `qrCodeSvg`, and `recoveryCodesList` refs are defined at module scope. This means they are shared singletons across all component instances. While this is intentional (to share 2FA state across components), it creates implicit coupling and the state persists between page navigations. The `clearTwoFactorAuthData` function mitigates this, but it must be called manually.
- Safe modification: Document the singleton behavior clearly. Consider using Pinia or a provide/inject pattern if the shared state pattern needs to grow.
- Test coverage: No frontend tests exist.

**`useAppearance` Composable - Module-Level State:**
- Files: `resources/js/composables/useAppearance.ts` (line 86)
- Why fragile: Same module-level singleton pattern as other composables. The `appearance` ref persists at module scope.
- Safe modification: Same as above. This is a common Vue pattern but can cause SSR hydration mismatches.
- Test coverage: No frontend tests exist.

**`whenCurrentUrl` Type Signature Uses `any`:**
- Files: `resources/js/composables/useCurrentUrl.ts` (lines 64-65)
- Why fragile: The implementation of `whenCurrentUrl` uses `any` for `ifTrue` and `ifFalse` parameters, bypassing TypeScript type safety. The type signature on the `UseCurrentUrlReturn` type (lines 18-22) correctly uses generics, but the actual function implementation does not apply generic types.
- Safe modification: Apply generic types to the function implementation to match the return type declaration.
- Test coverage: No frontend tests.

## Missing Critical Features

**No Frontend Testing:**
- Problem: There are zero frontend tests. No component tests, no E2E tests, no Vitest/Jest configuration. All testing is server-side PHP only.
- Blocks: Cannot verify Vue component behavior, user interactions, form submissions, modal flows (especially the multi-step 2FA setup modal), or theme switching without manual testing.

**No Error Monitoring or Logging Integration:**
- Problem: No error tracking service (Sentry, Bugsnag, etc.) is configured. The exception handler in `bootstrap/app.php` is empty. Frontend errors are not captured.
- Blocks: Production errors will go unnoticed unless manually checked in server logs.

**No API Rate Limiting Beyond Auth:**
- Problem: Rate limiting is only configured for login and 2FA challenge endpoints. The profile update, password update, and account deletion endpoints have no rate limiting (except password update which has `throttle:6,1`).
- Blocks: Not immediately blocking, but as the application grows, all state-changing endpoints should have rate limiting.

**No Content Security Policy (CSP):**
- Problem: No CSP headers are configured. The `v-html` usage and external font loading would benefit from CSP to mitigate XSS risks.
- Blocks: Not blocking, but a recommended security hardening measure.

## Test Coverage Gaps

**No Tests for Profile Edit Page Authorization:**
- What's not tested: The `profile.edit` route only requires `auth` middleware (not `verified`), while `profile.destroy` requires `auth` and `verified`. There are no tests verifying that an unverified user can access the profile edit page but cannot delete their account.
- Files: `routes/settings.php` (lines 8-16), `tests/Feature/Settings/ProfileUpdateTest.php`
- Risk: Authorization inconsistencies between edit and destroy could go unnoticed.
- Priority: Low

**No Tests for Password Update Validation Failures:**
- What's not tested: Tests verify correct and incorrect current password, but do not test password confirmation mismatch, password complexity requirements (production mode), or missing fields.
- Files: `tests/Feature/Settings/PasswordUpdateTest.php`
- Risk: Validation edge cases could allow weak passwords.
- Priority: Medium

**No Tests for Registration Validation:**
- What's not tested: Registration tests only cover the happy path. No tests for duplicate email, missing fields, password mismatch, or invalid data.
- Files: `tests/Feature/Auth/RegistrationTest.php`
- Risk: Validation bypasses could allow invalid user creation.
- Priority: Medium

**No Tests for Profile Update Validation Failures:**
- What's not tested: Profile update tests do not cover invalid email format, empty name, duplicate email address, or overly long field values.
- Files: `tests/Feature/Settings/ProfileUpdateTest.php`
- Risk: Edge cases in validation rules could go undetected.
- Priority: Medium

**No Frontend Tests:**
- What's not tested: All Vue components, composables, form interactions, modal flows (2FA setup), theme switching, sidebar state, breadcrumbs, and navigation behavior.
- Files: All files in `resources/js/`
- Risk: Frontend regressions will not be caught automatically. The multi-step 2FA setup modal in `resources/js/components/TwoFactorSetupModal.vue` has complex state management that is particularly risky without tests.
- Priority: High

## Dependencies at Risk

**None critical.** The dependency stack is standard Laravel + Vue + Inertia starter kit. All dependencies are actively maintained.

**Minor note:** The `optionalDependencies` in `package.json` pin specific platform-native packages (`@rollup/rollup-linux-x64-gnu: 4.9.5`, etc.) to older versions. These may conflict with newer versions of Vite (v7) or Rollup if updated.
- Files: `package.json` (lines 49-56)
- Impact: Potential build failures on CI/CD if platform binaries are mismatched.
- Migration plan: Remove the pinned optional dependencies and let the package manager resolve them automatically, or update them to match the current Vite version's expectations.

---

*Concerns audit: 2026-03-07*
