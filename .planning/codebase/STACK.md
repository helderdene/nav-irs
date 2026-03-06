# Technology Stack

**Analysis Date:** 2026-03-07

## Languages

**Primary:**
- PHP 8.5.2 (project requirement `^8.2`) - All backend logic, controllers, models, middleware
- TypeScript 5.x - All frontend code, strict mode enabled via `tsconfig.json`

**Secondary:**
- Vue 3 SFC (`.vue` files) - Page components and UI components in `resources/js/`
- Blade (`.blade.php`) - Single root template at `resources/views/app.blade.php`
- CSS (Tailwind v4) - Styles via `resources/css/app.css`

## Runtime

**Environment:**
- PHP 8.4+ (CI tests against 8.4 and 8.5)
- Node.js 22.x (CI uses Node 22)
- Laravel Herd (local development server, auto-serves at `https://navotas.test`)

**Package Manager:**
- Composer v2 (PHP dependencies)
- npm 11.x (Node dependencies)
- Lockfiles: Both `composer.lock` and `package-lock.json` present and committed

## Frameworks

**Core:**
- Laravel 12 (`laravel/framework ^12.0`) - Backend framework
- Vue 3 (`vue ^3.5.13`) - Frontend framework
- Inertia.js v2 (`@inertiajs/vue3 ^2.3.7` + `inertiajs/inertia-laravel ^2.0`) - SPA bridge between Laravel and Vue
- Tailwind CSS v4 (`tailwindcss ^4.1.1` via `@tailwindcss/vite`) - Utility-first CSS framework

**Authentication:**
- Laravel Fortify v1 (`laravel/fortify ^1.30`) - Headless authentication backend (login, register, password reset, email verification, 2FA)

**Route Generation:**
- Laravel Wayfinder (`laravel/wayfinder ^0.1.9` + `@laravel/vite-plugin-wayfinder ^0.1.3`) - Generates TypeScript route functions from PHP controllers

**Testing:**
- Pest v4 (`pestphp/pest ^4.4`) - PHP test framework
- Pest Laravel Plugin (`pestphp/pest-plugin-laravel ^4.1`)
- PHPUnit v12 (underlying test runner)

**Build/Dev:**
- Vite 7 (`vite ^7.0.4`) - Frontend build tool and dev server
- Laravel Vite Plugin (`laravel-vite-plugin ^2.0.0`) - Laravel-Vite integration
- `@vitejs/plugin-vue ^6.0.0` - Vue SFC compilation

**Code Quality:**
- Laravel Pint v1 (`laravel/pint ^1.24`) - PHP code formatter (Laravel preset)
- ESLint 9 (`eslint ^9.17.0`) - TypeScript/Vue linting
- Prettier 3 (`prettier ^3.4.2`) - Frontend code formatting
- vue-tsc (`vue-tsc ^2.2.4`) - Vue TypeScript type checking

**Dev Tools:**
- Laravel Boost v2 (`laravel/boost ^2.0`) - MCP server for development assistance
- Laravel Pail v1 (`laravel/pail ^1.2.2`) - Real-time log viewer
- Laravel Sail v1 (`laravel/sail ^1.41`) - Docker development environment (available, not primary)
- Laravel Tinker (`laravel/tinker ^2.10.1`) - REPL for Laravel

## Key Dependencies

**Critical (Frontend):**
- `@inertiajs/vue3 ^2.3.7` - SPA page rendering and navigation
- `reka-ui ^2.6.1` - Headless UI primitives (used by shadcn-vue components)
- `@vueuse/core ^12.8.2` - Vue composition utilities
- `lucide-vue-next ^0.468.0` - Icon library
- `class-variance-authority ^0.7.1` - Component variant management (CVA)
- `clsx ^2.1.1` + `tailwind-merge ^3.2.0` - Conditional className merging (`cn()` utility)
- `tw-animate-css ^1.2.5` - Tailwind animation utilities
- `vue-input-otp ^0.3.2` - OTP input component (for 2FA)

**Critical (Backend):**
- `inertiajs/inertia-laravel ^2.0` - Server-side Inertia adapter
- `laravel/fortify ^1.30` - Authentication scaffolding
- `laravel/wayfinder ^0.1.9` - Route-to-TypeScript generation

**Infrastructure:**
- `fakerphp/faker ^1.23` - Test data generation
- `mockery/mockery ^1.6` - Test mocking
- `nunomaduro/collision ^8.6` - Better error output in CLI

## UI Component Library

**System:** shadcn-vue (new-york-v4 style)
- Config: `components.json`
- Base color: neutral
- CSS variables: enabled
- Icon library: lucide
- Components location: `resources/js/components/ui/`
- Component aliases configured in `components.json`:
  - `@/components` - custom components
  - `@/components/ui` - UI primitives
  - `@/composables` - Vue composables
  - `@/lib/utils` - utility functions (`cn()`, `toUrl()`)

## Configuration

**Environment:**
- `.env` file present (not committed)
- `.env.example` present for reference
- All config accessed via `config()` helper, never direct `env()` outside config files
- Key env vars: `APP_KEY`, `APP_URL`, `DB_CONNECTION`, `DB_DATABASE`, `MAIL_MAILER`, `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER`

**Build:**
- `vite.config.ts` - Vite build configuration with Laravel, Tailwind, Vue, and Wayfinder plugins
- `tsconfig.json` - TypeScript strict mode, ESNext target, bundler module resolution, path alias `@/*` -> `./resources/js/*`
- `eslint.config.js` - Flat ESLint config with Vue/TypeScript, import ordering, prettier compat
- `.prettierrc` - Semi, single quotes, 4-space indent, tailwind plugin
- `pint.json` - Laravel preset for PHP formatting
- `phpunit.xml` - Test configuration with in-memory SQLite for testing

**SSR:**
- Inertia SSR enabled in `config/inertia.php`
- SSR entry point: `resources/js/ssr.ts`
- SSR build: `npm run build:ssr`

## Platform Requirements

**Development:**
- PHP 8.4+ with required extensions
- Node.js 22+
- Composer 2
- Laravel Herd (local web server)
- SQLite (default database)

**Production:**
- PHP 8.4+ or 8.5+
- Supported databases: SQLite (default), MySQL, MariaDB, PostgreSQL, SQL Server
- Queue worker (database driver by default)
- Optional SSR server for server-side rendering

---

*Stack analysis: 2026-03-07*
