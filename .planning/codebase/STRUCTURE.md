# Codebase Structure

**Analysis Date:** 2026-03-07

## Directory Layout

```
navotas/
├── app/
│   ├── Actions/
│   │   └── Fortify/              # Fortify action implementations
│   ├── Concerns/                 # Shared PHP traits (validation rules)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php    # Abstract base controller
│   │   │   └── Settings/         # Settings feature controllers
│   │   ├── Middleware/            # Custom middleware
│   │   └── Requests/
│   │       └── Settings/         # Form Request validation classes
│   ├── Models/                   # Eloquent models
│   └── Providers/                # Service providers
├── bootstrap/
│   ├── app.php                   # Application bootstrap (middleware, routing, exceptions)
│   ├── cache/                    # Framework cache (generated)
│   └── providers.php             # Service provider registration
├── config/                       # Laravel configuration files
├── database/
│   ├── factories/                # Eloquent model factories
│   ├── migrations/               # Database migration files
│   └── seeders/                  # Database seeders
├── docs/                         # Documentation files
├── public/
│   └── build/                    # Vite build output (generated)
├── resources/
│   ├── css/
│   │   └── app.css               # Tailwind CSS v4 + theme variables
│   ├── js/
│   │   ├── actions/              # Wayfinder controller-based route functions (generated)
│   │   ├── components/           # App-specific Vue components
│   │   │   └── ui/               # shadcn-vue primitive UI components
│   │   ├── composables/          # Vue 3 composition functions
│   │   ├── layouts/              # Page layout components
│   │   │   ├── app/              # Authenticated app layouts (sidebar, header)
│   │   │   ├── auth/             # Auth page layouts (simple, split, card)
│   │   │   └── settings/         # Settings page layout
│   │   ├── lib/                  # Shared utility functions
│   │   ├── pages/                # Inertia page components
│   │   │   ├── auth/             # Authentication pages
│   │   │   └── settings/         # Settings pages
│   │   ├── routes/               # Wayfinder named route functions (generated)
│   │   ├── types/                # TypeScript type definitions
│   │   ├── wayfinder/            # Wayfinder runtime helpers (generated)
│   │   ├── app.ts                # Frontend SPA entry point
│   │   └── ssr.ts                # SSR entry point
│   └── views/
│       └── app.blade.php         # Root Blade template (Inertia shell)
├── routes/
│   ├── console.php               # Artisan console commands
│   ├── settings.php              # Settings feature routes
│   └── web.php                   # Main web routes
├── storage/                      # Logs, cache, uploads
├── tests/
│   ├── Feature/
│   │   ├── Auth/                 # Authentication feature tests
│   │   ├── Settings/             # Settings feature tests
│   │   ├── DashboardTest.php     # Dashboard access test
│   │   └── ExampleTest.php       # Example feature test
│   ├── Unit/
│   │   └── ExampleTest.php       # Example unit test
│   ├── Pest.php                  # Pest configuration
│   └── TestCase.php              # Base test case
├── artisan                       # Laravel CLI entry point
├── boost.json                    # Laravel Boost MCP configuration
├── components.json               # shadcn-vue component configuration
├── composer.json                 # PHP dependencies
├── eslint.config.js              # ESLint configuration
├── package.json                  # Node.js dependencies
├── phpunit.xml                   # PHPUnit/Pest configuration
├── pint.json                     # Laravel Pint code style configuration
├── tsconfig.json                 # TypeScript configuration
└── vite.config.ts                # Vite build configuration
```

## Directory Purposes

**`app/Actions/Fortify/`:**
- Purpose: Custom implementations of Fortify contract interfaces
- Contains: `CreateNewUser.php` (user registration logic), `ResetUserPassword.php` (password reset logic)
- Key files: Both implement Fortify contracts and use validation concern traits

**`app/Concerns/`:**
- Purpose: Reusable PHP traits for shared logic
- Contains: `PasswordValidationRules.php` (password + current_password rules), `ProfileValidationRules.php` (name + email rules)
- Key files: Used by both Form Requests and Fortify Actions

**`app/Http/Controllers/Settings/`:**
- Purpose: Handle settings-related HTTP requests
- Contains: `ProfileController.php` (edit/update/destroy profile), `PasswordController.php` (edit/update password), `TwoFactorAuthenticationController.php` (show 2FA settings)
- Key files: All extend base `app/Http/Controllers/Controller.php`

**`app/Http/Middleware/`:**
- Purpose: Request/response processing pipeline
- Contains: `HandleInertiaRequests.php` (shares auth data + sidebar state to all pages), `HandleAppearance.php` (shares theme preference to Blade)

**`app/Http/Requests/Settings/`:**
- Purpose: Validate settings form submissions
- Contains: `ProfileUpdateRequest.php`, `ProfileDeleteRequest.php`, `PasswordUpdateRequest.php`, `TwoFactorAuthenticationRequest.php`

**`app/Models/`:**
- Purpose: Eloquent ORM models
- Contains: `User.php` only (with HasFactory, Notifiable, TwoFactorAuthenticatable)

**`app/Providers/`:**
- Purpose: Application service configuration
- Contains: `AppServiceProvider.php` (global defaults), `FortifyServiceProvider.php` (auth views, actions, rate limiters)

**`resources/js/actions/`:**
- Purpose: Wayfinder-generated TypeScript functions organized by controller namespace
- Contains: Functions for each controller method (edit, update, destroy) with `.url()`, `.form()`, and HTTP method variants
- Generated: Yes -- do not edit manually. Regenerated by Vite plugin.

**`resources/js/routes/`:**
- Purpose: Wayfinder-generated TypeScript functions organized by named route
- Contains: Functions like `dashboard()`, `home()`, `edit()`, `store()` that return URLs
- Generated: Yes -- do not edit manually. Regenerated by Vite plugin.

**`resources/js/components/`:**
- Purpose: App-specific reusable Vue components
- Contains: Navigation (AppSidebar, NavMain, NavUser, Breadcrumbs), forms (InputError, DeleteUser), display (Heading, UserInfo, AppLogo), 2FA (TwoFactorSetupModal, TwoFactorRecoveryCodes)

**`resources/js/components/ui/`:**
- Purpose: shadcn-vue primitive UI components (reka-ui based)
- Contains: 21 component directories (button, input, dialog, sidebar, card, dropdown-menu, etc.)
- Pattern: Each in its own directory with `index.ts` barrel file. Managed via shadcn-vue CLI (`components.json` config).

**`resources/js/composables/`:**
- Purpose: Vue 3 composition functions for reusable reactive logic
- Contains: `useAppearance.ts` (theme management), `useCurrentUrl.ts` (active route detection), `useInitials.ts` (avatar initials), `useTwoFactorAuth.ts` (2FA setup API calls)

**`resources/js/layouts/`:**
- Purpose: Page wrapper components providing consistent navigation and structure
- Contains: Proxy layouts (`AppLayout.vue`, `AuthLayout.vue`) and concrete sub-layouts
- Sub-layouts: `app/AppSidebarLayout.vue`, `app/AppHeaderLayout.vue`, `auth/AuthSimpleLayout.vue`, `auth/AuthSplitLayout.vue`, `auth/AuthCardLayout.vue`, `settings/Layout.vue`

**`resources/js/pages/`:**
- Purpose: Inertia page components (one per route/URL)
- Contains: `Welcome.vue`, `Dashboard.vue`, `auth/*.vue` (7 auth pages), `settings/*.vue` (4 settings pages)

**`resources/js/types/`:**
- Purpose: Shared TypeScript type definitions
- Contains: `auth.ts` (User, Auth types), `navigation.ts` (BreadcrumbItem, NavItem), `ui.ts` (Appearance, AppShellVariant), `global.d.ts` (Inertia shared props augmentation), `vue-shims.d.ts`, `index.ts` (barrel)

## Key File Locations

**Entry Points:**
- `bootstrap/app.php`: Application bootstrap -- routing, middleware, exceptions
- `resources/js/app.ts`: Frontend SPA entry -- Inertia app creation, page resolver
- `resources/js/ssr.ts`: SSR entry -- server-side rendering with `createSSRApp`
- `resources/views/app.blade.php`: Root HTML template for Inertia

**Configuration:**
- `bootstrap/app.php`: Middleware registration, route file paths
- `bootstrap/providers.php`: Service provider list (`AppServiceProvider`, `FortifyServiceProvider`)
- `config/fortify.php`: Auth features (registration, password reset, email verification, 2FA)
- `config/inertia.php`: SSR enabled, page testing paths
- `vite.config.ts`: Vite plugins (Laravel, Tailwind, Vue, Wayfinder)
- `tsconfig.json`: TypeScript config with `@/*` path alias to `resources/js/*`
- `components.json`: shadcn-vue component config (new-york-v4 style, neutral base color, lucide icons)
- `pint.json`: PHP code style rules

**Core Logic:**
- `app/Http/Controllers/Settings/ProfileController.php`: Profile CRUD
- `app/Http/Controllers/Settings/PasswordController.php`: Password update
- `app/Http/Controllers/Settings/TwoFactorAuthenticationController.php`: 2FA settings page
- `app/Actions/Fortify/CreateNewUser.php`: User registration
- `app/Actions/Fortify/ResetUserPassword.php`: Password reset
- `app/Providers/FortifyServiceProvider.php`: All auth view registrations and rate limiting

**Styling:**
- `resources/css/app.css`: Tailwind CSS v4 config, theme CSS variables (light + dark), font config

**Testing:**
- `tests/Pest.php`: Pest configuration
- `tests/TestCase.php`: Base test case
- `tests/Feature/Auth/`: Authentication tests (7 files)
- `tests/Feature/Settings/`: Settings tests (3 files)

## Naming Conventions

**PHP Files:**
- Controllers: `PascalCase` + `Controller` suffix: `ProfileController.php`
- Form Requests: `PascalCase` + descriptive suffix: `ProfileUpdateRequest.php`, `ProfileDeleteRequest.php`
- Models: Singular `PascalCase`: `User.php`
- Traits: `PascalCase` + descriptive name: `PasswordValidationRules.php`
- Actions: Verb + noun `PascalCase`: `CreateNewUser.php`, `ResetUserPassword.php`
- Providers: `PascalCase` + `ServiceProvider` suffix: `FortifyServiceProvider.php`
- Middleware: `PascalCase` with `Handle` prefix: `HandleInertiaRequests.php`, `HandleAppearance.php`
- Tests: `PascalCase` + `Test` suffix: `ProfileUpdateTest.php`, `AuthenticationTest.php`

**Vue Files:**
- Pages: `PascalCase`: `Dashboard.vue`, `Profile.vue`, `Login.vue`
- Layouts: `PascalCase` with `Layout` suffix: `AppSidebarLayout.vue`, `AuthSimpleLayout.vue`
- Components: `PascalCase`: `AppSidebar.vue`, `NavUser.vue`, `DeleteUser.vue`
- UI components: `PascalCase`: `Button.vue`, `Input.vue` (inside `ui/{name}/` directories)

**TypeScript Files:**
- Composables: `camelCase` with `use` prefix: `useAppearance.ts`, `useCurrentUrl.ts`
- Types: `camelCase`: `auth.ts`, `navigation.ts`, `ui.ts`
- Utilities: `camelCase`: `utils.ts`
- Barrel files: `index.ts`

**Directories:**
- PHP: `PascalCase`: `Controllers/`, `Settings/`, `Requests/`, `Actions/`, `Concerns/`
- Vue/TS: `kebab-case` for UI components: `dropdown-menu/`, `input-otp/`; `camelCase`/`PascalCase` for non-UI: `composables/`, `layouts/`
- Route grouping: Feature-based subdirectories in both `routes/` (PHP) and `resources/js/pages/` (Vue)

## Where to Add New Code

**New Feature (e.g., "Posts"):**
- Model: `app/Models/Post.php` (use `php artisan make:model Post -mfs`)
- Migration: `database/migrations/xxxx_xx_xx_xxxxxx_create_posts_table.php` (auto-created with model)
- Factory: `database/factories/PostFactory.php` (auto-created with model)
- Seeder: `database/seeders/PostSeeder.php` (auto-created with model)
- Controller: `app/Http/Controllers/PostController.php` (use `php artisan make:controller PostController`)
- Form Requests: `app/Http/Requests/PostStoreRequest.php` (use `php artisan make:request PostStoreRequest`)
- Routes: Add to `routes/web.php` or create `routes/posts.php` and require from `routes/web.php`
- Pages: `resources/js/pages/posts/Index.vue`, `resources/js/pages/posts/Show.vue`, etc.
- Tests: `tests/Feature/PostTest.php` (use `php artisan make:test --pest PostTest`)

**New Vue Component:**
- App-specific component: `resources/js/components/MyComponent.vue`
- UI primitive (shadcn-vue): Use shadcn-vue CLI to add, placed in `resources/js/components/ui/{name}/`

**New Composable:**
- Location: `resources/js/composables/useMyComposable.ts`
- Pattern: Export a `useMyComposable()` function returning reactive refs and methods
- Follow the return type pattern: `export type UseMyComposableReturn = { ... }`

**New Layout Variant:**
- App layout: `resources/js/layouts/app/AppNewLayout.vue`
- Auth layout: `resources/js/layouts/auth/AuthNewLayout.vue`
- To activate: Change the import in the proxy file (`resources/js/layouts/AppLayout.vue` or `resources/js/layouts/AuthLayout.vue`)

**New TypeScript Types:**
- Location: `resources/js/types/` -- create a new file or add to existing category file
- Export from barrel: Add `export * from './myTypes'` to `resources/js/types/index.ts`

**New Settings Page:**
- Controller method: Add to existing settings controller or create new one in `app/Http/Controllers/Settings/`
- Form Request: `app/Http/Requests/Settings/`
- Route: Add to `routes/settings.php`
- Page: `resources/js/pages/settings/NewPage.vue`
- Navigation: Add nav item to `resources/js/layouts/settings/Layout.vue` in the `sidebarNavItems` array

**New Middleware:**
- Location: `app/Http/Middleware/MyMiddleware.php`
- Register in `bootstrap/app.php` within `->withMiddleware()` callback

**Shared Validation Rules:**
- Add new trait to `app/Concerns/` following the `*ValidationRules` naming pattern
- Compose into Form Requests via `use` statements

**Utilities:**
- PHP: Use Laravel helpers or create a new class in `app/` (e.g., `app/Support/`)
- TypeScript: Add functions to `resources/js/lib/utils.ts` or create new files in `resources/js/lib/`

## Special Directories

**`resources/js/actions/`:**
- Purpose: Wayfinder-generated TypeScript route functions organized by controller namespace
- Generated: Yes -- auto-generated by `@laravel/vite-plugin-wayfinder` Vite plugin during `npm run dev` or `npm run build`
- Committed: Yes
- Warning: Do not edit manually; changes will be overwritten

**`resources/js/routes/`:**
- Purpose: Wayfinder-generated TypeScript route functions organized by named route
- Generated: Yes -- same as actions
- Committed: Yes
- Warning: Do not edit manually; changes will be overwritten

**`resources/js/wayfinder/`:**
- Purpose: Wayfinder runtime helpers (queryParams, type definitions)
- Generated: Yes
- Committed: Yes

**`public/build/`:**
- Purpose: Vite build output (compiled JS, CSS, manifest)
- Generated: Yes -- created by `npm run build`
- Committed: Yes (for production deployment without Node.js)

**`bootstrap/cache/`:**
- Purpose: Framework cache files (config, routes, services)
- Generated: Yes -- created by `php artisan optimize`
- Committed: No (gitignored)

**`storage/`:**
- Purpose: Logs, framework cache, compiled views, file uploads
- Generated: Yes
- Committed: Directory structure only (gitignored contents)

**`vendor/`:**
- Purpose: Composer PHP dependencies
- Generated: Yes -- created by `composer install`
- Committed: No (gitignored)

**`node_modules/`:**
- Purpose: npm JavaScript dependencies
- Generated: Yes -- created by `npm install`
- Committed: No (gitignored)

---

*Structure analysis: 2026-03-07*
