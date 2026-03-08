# Phase 12: Login Page Redesign & Welcome Redirect - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Restyle the login page to match the HTML prototype's dark navy design with CCTV-MES branding, and change the welcome page (`/`) to conditionally redirect (guest → /login, authenticated → /dashboard) instead of showing the default Laravel welcome page.

</domain>

<decisions>
## Implementation Decisions

### Login Visual Design
- Dark navy background (#0a1628) matching the prototype, but skip decorative effects (glow orbs, grid pattern) for cleaner code
- Include Navotas city seal image (extracted from prototype) above the CCTV-MES heading
- "CCTV-MES" title with "NAVOTAS CITY MONITORING SYSTEM" subtitle in IBM Plex Mono
- Frosted glass card for the login form (rgba white bg + backdrop blur)
- Footer text: "CCTV-MES · Navotas City Government · 2026"

### Input Styling
- Leading icons inside input fields: user icon for username, lock icon for password
- Dark-themed inputs with blue focus ring matching prototype
- White text on dark background

### Button Styling
- Gradient blue button (135deg, #2563eb to #1d4ed8) with box-shadow glow
- Hover lift effect (translateY) matching prototype
- Login/arrow icon inside button

### Demo Accounts
- No demo accounts section — that was prototype-only
- Not needed in the real app

### Welcome Page Redirect
- Root URL `/` uses conditional redirect: guest users → /login, authenticated users → /dashboard
- Welcome.vue page no longer rendered (can be deleted or replaced with redirect logic)

### Form Elements
- Keep "Remember me" checkbox, restyled for dark theme
- Remove "Forgot password?" link — internal government app, admin handles password resets
- Remove registration link (already disabled)

### Claude's Discretion
- Exact spacing, padding, and responsive breakpoints
- How to handle the city seal asset (inline base64 vs image file)
- Entry animation approach (if any)
- Error message styling for dark theme

</decisions>

<specifics>
## Specific Ideas

- Match the prototype's design at `docs/cctv_prototype_4.html` (lines 2246-2445) for the login screen
- Use the same font system as the rest of the app (Outfit for headings, IBM Plex Mono for monospace accents)
- The login page should feel like a standalone branded screen, not part of the app shell

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `resources/js/pages/auth/Login.vue`: Current login page using Inertia Form component — restructure for new layout
- `resources/js/layouts/AuthLayout.vue` → `auth/AuthSimpleLayout.vue`: Current auth layout wrapper — will need replacement or significant modification
- `resources/js/components/AppLogoIcon.vue`: Existing logo component (may not be the city seal)
- `resources/js/components/ui/button`: Existing button component — may extend or bypass for custom gradient button
- `resources/js/components/ui/checkbox`: Existing checkbox component — restyle for dark theme
- `resources/js/components/ui/input`: Existing input component — may need wrapper for icon-prefixed variant
- `resources/js/components/ui/spinner`: Loading spinner for form submission

### Established Patterns
- Inertia `<Form>` component with Wayfinder route functions for form submission
- Fortify handles login POST route and redirects
- Tailwind CSS for all styling with @theme inline block for custom colors

### Integration Points
- `routes/web.php` line 17: Current `Route::inertia('/', 'Welcome', ...)` — change to redirect
- `resources/js/pages/Welcome.vue`: Delete or replace
- Login route remains the same (Fortify handles `/login` GET/POST)
- `@/routes/login` Wayfinder import for form action

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 12-login-page-the-same-with-the-prototype-and-welcome-page-redirects-directly-to-login-page*
*Context gathered: 2026-03-08*
