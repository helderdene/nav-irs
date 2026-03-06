# Architecture

**Analysis Date:** 2026-03-07

## Pattern Overview

**Overall:** Inertia.js Monolith (Server-Driven SPA)

**Key Characteristics:**
- Laravel backend serves as both API and view layer via Inertia.js v2
- Vue 3 SPA frontend with no client-side router -- routing is entirely server-side
- Wayfinder generates TypeScript route/action functions from Laravel routes, providing type-safe frontend-to-backend bindings
- Fortify handles all authentication flows (login, registration, password reset, email verification, 2FA)
- shadcn-vue (reka-ui based) component library with Tailwind CSS v4

## Layers

**Blade Root Template:**
- Purpose: Single Blade entry point that bootstraps the Inertia SPA
- Location: `resources/views/app.blade.php`
- Contains: HTML shell, dark mode detection script, Vite asset loading, `@inertia` directive
- Depends on: Vite build output, Inertia middleware
- Used by: Every page request (first visit)

**Routing (Server):**
- Purpose: Define all URL endpoints and map them to controllers or Inertia pages
- Location: `routes/web.php`, `routes/settings.php`, `routes/console.php`
- Contains: Route definitions with middleware groups (`auth`, `verified`, `throttle`)
- Depends on: Controllers, Fortify
- Used by: All HTTP requests

**Controllers:**
- Purpose: Handle HTTP requests, validate input via Form Requests, return Inertia responses
- Location: `app/Http/Controllers/`
- Contains: Settings controllers (Profile, Password, TwoFactorAuthentication)
- Depends on: Form Requests, Models, Inertia
- Used by: Routes

**Form Requests:**
- Purpose: Validate and authorize incoming HTTP requests
- Location: `app/Http/Requests/Settings/`
- Contains: `ProfileUpdateRequest`, `ProfileDeleteRequest`, `PasswordUpdateRequest`, `TwoFactorAuthenticationRequest`
- Depends on: Validation concern traits (`app/Concerns/`)
- Used by: Controllers

**Concerns (Traits):**
- Purpose: Share validation rule logic across Form Requests and Fortify Actions
- Location: `app/Concerns/`
- Contains: `PasswordValidationRules`, `ProfileValidationRules`
- Depends on: Laravel validation rules
- Used by: Form Requests, Fortify Actions

**Fortify Actions:**
- Purpose: Implement Fortify contracts for user creation and password reset
- Location: `app/Actions/Fortify/`
- Contains: `CreateNewUser`, `ResetUserPassword`
- Depends on: User model, Concern traits
- Used by: Fortify service provider

**Middleware:**
- Purpose: Process requests before they reach controllers
- Location: `app/Http/Middleware/`
- Contains: `HandleInertiaRequests` (shares auth/sidebar props), `HandleAppearance` (dark/light mode)
- Depends on: Request, Inertia, cookie data
- Used by: All web requests (registered in `bootstrap/app.php`)

**Models:**
- Purpose: Eloquent ORM data layer
- Location: `app/Models/`
- Contains: `User` model with `HasFactory`, `Notifiable`, `TwoFactorAuthenticatable` traits
- Depends on: Database, Factories
- Used by: Controllers, Actions, Form Requests

**Service Providers:**
- Purpose: Bootstrap application services and configure packages
- Location: `app/Providers/`
- Contains: `AppServiceProvider` (password defaults, date immutability, destructive command protection), `FortifyServiceProvider` (auth views, actions, rate limiting)
- Depends on: Fortify, Inertia, Models
- Used by: Laravel service container (registered in `bootstrap/providers.php`)

**Vue Pages:**
- Purpose: Inertia page components rendered by the SPA
- Location: `resources/js/pages/`
- Contains: Dashboard, Welcome, auth pages (Login, Register, etc.), settings pages (Profile, Password, TwoFactor, Appearance)
- Depends on: Layouts, Components, Composables, Wayfinder actions/routes
- Used by: Inertia page resolver in `resources/js/app.ts`

**Vue Layouts:**
- Purpose: Wrap pages with consistent navigation and structure
- Location: `resources/js/layouts/`
- Contains: `AppLayout.vue` (proxy to sidebar layout), `AuthLayout.vue` (proxy to simple auth layout), sub-layouts in `app/`, `auth/`, `settings/`
- Depends on: Components, Composables
- Used by: Pages

**Vue Components:**
- Purpose: Reusable UI elements
- Location: `resources/js/components/` (app-specific), `resources/js/components/ui/` (shadcn-vue primitives)
- Contains: Navigation (AppSidebar, NavMain, NavUser, Breadcrumbs), forms (InputError, DeleteUser), UI primitives (Button, Input, Dialog, etc.)
- Depends on: reka-ui, class-variance-authority, Tailwind
- Used by: Pages, Layouts

**Composables:**
- Purpose: Reusable Vue 3 composition functions
- Location: `resources/js/composables/`
- Contains: `useAppearance` (theme toggling), `useCurrentUrl` (active route detection), `useInitials` (avatar initials), `useTwoFactorAuth` (2FA setup/QR code management)
- Depends on: Inertia page object, Wayfinder routes
- Used by: Components, Pages, Layouts

**Wayfinder (Generated):**
- Purpose: Auto-generated TypeScript functions for type-safe route references
- Location: `resources/js/actions/` (controller-based), `resources/js/routes/` (named routes), `resources/js/wayfinder/` (runtime)
- Contains: TypeScript route functions with `.url()`, `.form()`, HTTP method variants
- Depends on: `resources/js/wayfinder/index.ts` (runtime helpers)
- Used by: Pages, Components, Composables
- Generated: Yes -- auto-generated by `@laravel/vite-plugin-wayfinder` Vite plugin

**Types:**
- Purpose: Shared TypeScript type definitions
- Location: `resources/js/types/`
- Contains: `auth.ts` (User, Auth), `navigation.ts` (BreadcrumbItem, NavItem), `ui.ts` (Appearance, AppShellVariant), `global.d.ts` (Inertia shared props), `vue-shims.d.ts`
- Depends on: Inertia types, Lucide icon types
- Used by: All frontend code

**Utilities:**
- Purpose: Shared helper functions
- Location: `resources/js/lib/utils.ts`
- Contains: `cn()` (Tailwind class merging via clsx + tailwind-merge), `toUrl()` (Inertia href normalization)
- Depends on: clsx, tailwind-merge
- Used by: Components, Pages

## Data Flow

**Page Load (Initial Visit):**

1. Browser requests URL (e.g., `/dashboard`)
2. Laravel routes the request through web middleware stack (`HandleAppearance`, `HandleInertiaRequests`, `AddLinkHeadersForPreloadedAssets`)
3. Controller (or `Route::inertia()`) returns `Inertia::render('PageName', $props)`
4. `HandleInertiaRequests` middleware merges shared props: `auth.user`, `name`, `sidebarOpen`
5. Blade template `resources/views/app.blade.php` renders with Vite assets and Inertia page data as JSON
6. Vue app hydrates from `resources/js/app.ts`, resolving the page component from `resources/js/pages/`
7. Page component renders inside its layout (AppLayout or AuthLayout)

**Page Navigation (Subsequent):**

1. User clicks an Inertia `<Link>` or submits an Inertia `<Form>`
2. Inertia intercepts and makes an XHR request with `X-Inertia` header
3. Laravel returns JSON with component name and props (not full HTML)
4. Inertia swaps the page component client-side without full reload

**Form Submission:**

1. Page uses Wayfinder-generated `.form()` method: `v-bind="ProfileController.update.form()"`
2. Inertia `<Form>` component submits to the action URL with correct HTTP method
3. Laravel controller receives request, Form Request validates, controller processes
4. Controller returns redirect (e.g., `to_route('profile.edit')`)
5. Inertia follows redirect, fetches new page props, re-renders

**Authentication Flow (Fortify):**

1. `FortifyServiceProvider` registers Inertia views for all auth pages (login, register, forgot-password, etc.)
2. Fortify handles form submissions internally (e.g., `POST /login`, `POST /register`)
3. Custom actions (`CreateNewUser`, `ResetUserPassword`) implement Fortify contracts
4. Rate limiting applied via custom `RateLimiter::for()` definitions

**State Management:**
- Server-side: Inertia shared props via `HandleInertiaRequests::share()` -- provides `auth.user`, `name`, `sidebarOpen` to every page
- Client-side: No Vuex/Pinia store. State is page props + composable refs (e.g., `useAppearance` uses localStorage + cookies)
- Theme: Stored in localStorage (client) and cookie (server-side for SSR initial render)
- Sidebar state: Stored in cookie (`sidebar_state`), read by `HandleInertiaRequests`

## Key Abstractions

**Inertia Page Component:**
- Purpose: A Vue SFC that represents a full page, resolved by name from `resources/js/pages/`
- Examples: `resources/js/pages/Dashboard.vue`, `resources/js/pages/settings/Profile.vue`, `resources/js/pages/auth/Login.vue`
- Pattern: Each page wraps content in a layout component (`AppLayout` or `AuthLayout`), defines breadcrumbs, and receives props from the server

**Layout Proxy Pattern:**
- Purpose: Top-level layouts (`AppLayout.vue`, `AuthLayout.vue`) delegate to specific sub-layouts, allowing easy layout swapping
- Examples: `resources/js/layouts/AppLayout.vue` wraps `resources/js/layouts/app/AppSidebarLayout.vue`; `resources/js/layouts/AuthLayout.vue` wraps `resources/js/layouts/auth/AuthSimpleLayout.vue`
- Pattern: Change the import in the proxy to switch between sidebar/header layout or simple/split/card auth layout

**Wayfinder Actions vs Routes:**
- Purpose: Two ways to reference backend routes from frontend
- `resources/js/actions/` -- organized by controller namespace, exports per-method functions (edit, update, destroy) with `.form()` variants
- `resources/js/routes/` -- organized by route name, exports route functions with `.url()` method
- Pattern: Use actions when submitting forms (`ProfileController.update.form()`), use routes for navigation links (`dashboard()`, `edit()`)

**Form Request + Concern Trait:**
- Purpose: Reusable validation rules shared between Form Requests and Fortify Actions
- Examples: `app/Concerns/PasswordValidationRules.php` used by both `PasswordUpdateRequest` and `CreateNewUser`
- Pattern: Define rule methods in traits, compose them in Form Requests' `rules()` method and Fortify Actions

**shadcn-vue UI Component:**
- Purpose: Primitive UI components with variant support via class-variance-authority (CVA)
- Examples: `resources/js/components/ui/button/index.ts` exports `Button` component and `buttonVariants` CVA config
- Pattern: Each UI component lives in its own directory under `resources/js/components/ui/{name}/` with an `index.ts` barrel file exporting the component and variant types

## Entry Points

**HTTP (Web):**
- Location: `bootstrap/app.php`
- Triggers: All HTTP requests
- Responsibilities: Configures routing (`routes/web.php`, `routes/console.php`), registers middleware stack, exception handling

**Frontend SPA (Client):**
- Location: `resources/js/app.ts`
- Triggers: First page load (Vite bundles this as the entry)
- Responsibilities: Creates Inertia app, resolves page components from `resources/js/pages/`, initializes theme

**Frontend SSR (Server):**
- Location: `resources/js/ssr.ts`
- Triggers: SSR server processes (`php artisan inertia:start-ssr`)
- Responsibilities: Server-side renders Vue pages to HTML strings for initial page loads

**Console:**
- Location: `routes/console.php`
- Triggers: `php artisan` commands
- Responsibilities: Custom Artisan commands (currently only `inspire`)

**Database:**
- Location: `database/migrations/`
- Triggers: `php artisan migrate`
- Responsibilities: Schema management (users, cache, jobs, two_factor columns)

## Error Handling

**Strategy:** Laravel default exception handling with Inertia error pages

**Patterns:**
- Server validation errors: Form Requests throw `ValidationException`, Inertia automatically shares errors as `errors` prop on the page
- Form components access errors via `v-slot="{ errors }"` on Inertia `<Form>` component
- Frontend 2FA errors: `useTwoFactorAuth` composable maintains a local `errors` ref array, pushes error messages on fetch failures
- Password defaults configured in `AppServiceProvider`: production requires min 12 chars, mixed case, letters, numbers, symbols, uncompromised check
- Rate limiting on login (5/min per email+IP) and two-factor (5/min per session) via `FortifyServiceProvider`
- Destructive database commands prohibited in production via `DB::prohibitDestructiveCommands()`

## Cross-Cutting Concerns

**Logging:** Laravel default logging (configured in `config/logging.php`). `laravel/pail` available for real-time log tailing in development.

**Validation:** Form Request classes for all controller inputs (`app/Http/Requests/Settings/`). Shared validation rules via trait composition (`app/Concerns/`). Fortify Actions use the same traits for registration/password reset validation.

**Authentication:** Laravel Fortify v1 handles all auth flows. Features enabled: registration, password reset, email verification, two-factor authentication (with confirmation and password confirmation). Views rendered via Inertia in `FortifyServiceProvider`. Auth state shared to all pages via `HandleInertiaRequests` middleware (`auth.user` prop).

**Theming:** Dark/light/system mode via `useAppearance` composable. Persisted in localStorage + cookie. Server reads cookie via `HandleAppearance` middleware and shares to Blade template for SSR-safe initial render. CSS variables defined in `resources/css/app.css` with `:root` and `.dark` scopes.

---

*Architecture analysis: 2026-03-07*
