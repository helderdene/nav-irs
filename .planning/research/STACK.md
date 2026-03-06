# Stack Research

**Domain:** Government CCTV Monitoring & Enforcement System (incident tracking, evidence management, reporting)
**Researched:** 2026-03-07
**Confidence:** HIGH

## Existing Foundation (Already Installed)

These are already in the project and should NOT be changed. Listed for reference so nothing is duplicated.

| Technology | Version | Purpose |
|------------|---------|---------|
| Laravel | 12.x | Backend framework |
| PHP | 8.5.2 | Runtime |
| Vue 3 | ^3.5.13 | Frontend framework (Composition API) |
| Inertia.js | ^2.3.7 (vue3), ^2.0 (laravel) | SPA bridge -- no separate API needed |
| Tailwind CSS | ^4.1.1 | Utility CSS (v4, NOT v3 as dev spec says) |
| Vite | ^7.0.4 | Build tooling (NOT v5 as dev spec says) |
| Laravel Fortify | ^1.30 | Auth with 2FA, email verification, password confirmation |
| Laravel Wayfinder | ^0.1.9 | TypeScript route generation (replaces Ziggy) |
| shadcn-vue (reka-ui) | ^2.6.1 | Component library (button, dialog, select, card, etc.) |
| @vueuse/core | ^12.8.2 | Vue composables (NOT ^10.0 as dev spec says) |
| lucide-vue-next | ^0.468.0 | Icon library |
| class-variance-authority | ^0.7.1 | Variant styling for components |
| Pest | ^4.4 | Testing framework |
| Laravel Pint | ^1.24 | Code formatting |
| Laravel Pail | ^1.2.2 | Log viewer |

## Recommended Stack -- New Packages to Add

### PHP Packages (Composer)

| Technology | Version | Purpose | Why Recommended | Confidence |
|------------|---------|---------|-----------------|------------|
| spatie/laravel-permission | ^7.2 | Role-based access control (admin, operator, enforcer) | Industry standard for Laravel RBAC. v7 requires PHP ^8.4 and Laravel ^12, which matches this project exactly. Provides roles, permissions, middleware, and Blade/policy integration. The dev spec explicitly requires it. | HIGH |
| spatie/laravel-activitylog | ^4.12 | Audit trail for all CRUD operations | Automatically logs model events (created, updated, deleted) with old/new values. The project requires non-repudiable audit trails for government accountability. Supports Laravel 12 with PHP ^8.1. | HIGH |
| spatie/laravel-medialibrary | ^11.21 | Photo evidence management (OVR images, waste disposal before/after, accident photos) | Associates files with Eloquent models, handles collections (e.g., "evidence", "ovr_scan"), generates thumbnails, supports multiple disks. Much better than raw Storage facade for a system with 7 modules that all need photo management. Supports Laravel 12. | HIGH |
| phpoffice/phpspreadsheet | ^5.5 | Excel report exports | Direct use without the Maatwebsite wrapper because: (1) Maatwebsite has unresolved Laravel 12 compatibility issues, (2) this project only needs exports (not imports), (3) direct PhpSpreadsheet gives full control over formatting for government reports. v5.5 requires PHP ^8.1. | HIGH |
| phpoffice/phpword | ^1.4 | Word document exports (formal letters, citations, OVR documents) | The only mature PHP library for programmatic Word document generation. Supports OOXML, HTML-to-DOCX conversion. Required by the dev spec for formal document generation. | HIGH |
| intervention/image-laravel | ^1.x (stable v3 engine) | Image resizing and thumbnail generation | Works with spatie/laravel-medialibrary (which uses spatie/image under the hood, which uses Intervention). Needed for resizing uploaded evidence photos to standard sizes and generating thumbnails for grid views. Use the stable v3 engine, NOT the v4 beta. | MEDIUM |

### NPM Packages (Frontend)

| Library | Version | Purpose | Why Recommended | Confidence |
|---------|---------|---------|-----------------|------------|
| @tanstack/vue-table | ^8.21 | DataTable component with sorting, filtering, pagination | Headless table library -- gives full control over markup (integrates with shadcn-vue styling). The dev spec and PROJECT.md both specify TanStack Table. Works with Vue 3 Composition API. 128+ projects use the Vue adapter. | HIGH |
| apexcharts + vue3-apexcharts | ^4.x + ^1.11 | Dashboard charts (bar, line, pie, area, heatmap) | Use ApexCharts instead of Chart.js (which the dev spec suggests). Rationale: ApexCharts has built-in interactivity (zoom, pan, tooltips), better responsive behavior, dark theme support matching the dashboard's dark sidebar, and exports charts to SVG/PNG for reports. Chart.js requires more wrapper code for the same result. | HIGH |
| dayjs | ^1.11 | Date formatting and manipulation in frontend | Lightweight (2KB) alternative to moment.js. Needed for formatting incident timestamps, date filters, and relative time displays. The dev spec lists it. | HIGH |
| @vueuse/components | ^12.8 | Additional Vue composables (useInfiniteScroll, useFileDialog, etc.) | Already have @vueuse/core installed; the components package adds template-level utilities useful for file upload dialogs and drag-and-drop. | LOW |

### Development Tools

| Tool | Purpose | Notes |
|------|---------|-------|
| Laravel IDE Helper (barryvdh/laravel-ide-helper) | PHPDoc generation for models, facades | Generates `_ide_helper_models.php` for autocomplete. Essential for a project with 10+ models. Add to require-dev only. |
| Pest Plugin: Laravel | Laravel-specific test helpers | Already installed (pestphp/pest-plugin-laravel ^4.1). |

## Installation

```bash
# PHP packages
composer require spatie/laravel-permission:^7.2 \
  spatie/laravel-activitylog:^4.12 \
  spatie/laravel-medialibrary:^11.21 \
  phpoffice/phpspreadsheet:^5.5 \
  phpoffice/phpword:^1.4

# PHP dev packages
composer require --dev barryvdh/laravel-ide-helper

# NPM packages
npm install @tanstack/vue-table@^8.21 \
  apexcharts@^4 \
  vue3-apexcharts@^1.11 \
  dayjs@^1.11
```

## Dev Spec Corrections

The dev spec (`docs/CCTV_MES_Dev_Spec.md`) was written before the project was scaffolded and contains several outdated recommendations. Here are the corrections:

| Dev Spec Says | Actual / Recommended | Why |
|---------------|---------------------|-----|
| Tailwind CSS 3.x | Tailwind CSS 4.x (already installed) | Project was scaffolded with Tailwind v4. Config is different (CSS-based, not JS config). Do NOT downgrade. |
| Vite 5.x | Vite 7.x (already installed) | Current version. No action needed. |
| tightenco/ziggy | laravel/wayfinder (already installed) | Wayfinder is Laravel's official TypeScript route generation. Ziggy is redundant. Do NOT install Ziggy. |
| Chart.js + vue-chartjs | ApexCharts + vue3-apexcharts | ApexCharts provides better dashboard interactivity, dark theme, and chart export out of the box. |
| @vueuse/core@^10.0 | @vueuse/core@^12.8.2 (already installed) | Already on v12. Dev spec is stale. |
| laravel/breeze + Sanctum | Laravel Fortify (already installed) | Fortify provides 2FA and email verification. Breeze was used for scaffolding but Fortify handles auth. Sanctum is for API token auth which this project does not need (session-based via Inertia). |
| spatie/laravel-permission@^6.0 | spatie/laravel-permission@^7.2 | v7 is latest, requires PHP ^8.4 (matches PHP 8.5.2), modernized codebase with Pest tests. |
| axios@^1.6 | Not needed | Inertia.js handles all HTTP requests. No need for a separate HTTP client. The Inertia router (`router.post()`, `router.get()`) replaces axios for all form submissions and navigation. |
| @vitejs/plugin-vue@^5.0 | @vitejs/plugin-vue@^6.0 (already installed) | Already on v6. |
| spatie/laravel-medialibrary@^11.0 | spatie/laravel-medialibrary@^11.21 | Same major, use latest minor. |

## Alternatives Considered

| Recommended | Alternative | When to Use Alternative |
|-------------|-------------|-------------------------|
| spatie/laravel-medialibrary | Native Laravel Storage + custom polymorphic `media` table | Only if you need zero external dependencies. Medialibrary saves weeks of work for multi-model file association, thumbnail generation, and collection management. |
| phpoffice/phpspreadsheet (direct) | maatwebsite/laravel-excel | If you need complex Excel imports. But this project only exports, and Maatwebsite has known Laravel 12 compatibility issues (declaration errors with MemoryCache and Monolog). |
| ApexCharts | Chart.js + vue-chartjs | If you need the lightest possible bundle and only simple static charts. Chart.js is ~60KB vs ApexCharts ~120KB, but ApexCharts includes interactivity that Chart.js requires plugins for. For a dashboard-heavy government app, ApexCharts is the better choice. |
| @tanstack/vue-table | ag-grid-vue3 | If you need enterprise-grade features like pivot tables, Excel-like editing, or 100k+ row virtualization. AG Grid is overkill for this project's data volumes (hundreds of records per module, not millions). |
| spatie/laravel-permission | Custom role/permission implementation | Never for a government app. Spatie is battle-tested, well-documented, and handles edge cases (multi-guard, permission caching, wildcard permissions) that custom implementations miss. |
| dayjs | date-fns | If you prefer functional API over method chaining. dayjs is smaller (2KB vs 13KB tree-shaken) and has a moment.js-compatible API. Either works; dayjs is simpler. |

## What NOT to Use

| Avoid | Why | Use Instead |
|-------|-----|-------------|
| tightenco/ziggy | Wayfinder is already installed and is Laravel's official route generation. Adding Ziggy creates duplicate functionality and confusion. | laravel/wayfinder (already installed) |
| maatwebsite/laravel-excel | Reported incompatibilities with Laravel 12 (MemoryCache, Monolog declaration errors). The wrapper adds complexity when direct PhpSpreadsheet is sufficient for export-only use cases. | phpoffice/phpspreadsheet directly |
| axios | Inertia.js handles all HTTP communication. Adding axios leads to developers bypassing Inertia's navigation and prop system, breaking back/forward navigation and shared data. | Inertia router (`router.post()`, `router.visit()`, `useForm()`) |
| moment.js | Deprecated by its own maintainers. 67KB gzipped vs dayjs's 2KB. | dayjs |
| vuex | Pinia is the official Vue 3 state manager, but even Pinia is unnecessary here. Inertia props + composables handle all state. Adding a state management library creates a second source of truth. | Inertia shared data + Vue composables |
| pinia | Inertia already manages page state via props. Adding Pinia alongside Inertia creates synchronization issues between server state (Inertia) and client state (Pinia). | Inertia props for page data; composables for UI state |
| Laravel Echo / Pusher | Real-time is explicitly out of scope for v1. Adding WebSocket infrastructure adds hosting complexity and cost. | Inertia polling (v2 feature) for near-real-time needs |
| spatie/laravel-backup | Deployment-level concern, not application-level. Server backups should be handled by the IT department's infrastructure. | mysqldump cron + server-level backup scripts |

## Stack Patterns by Use Case

**Photo Evidence Upload (all 7 modules):**
- Use spatie/laravel-medialibrary with model-specific collections
- Define conversions (thumb: 150x150, preview: 600x400) in each model's `registerMediaConversions()`
- Store on `local` disk for v1 (government network, no cloud dependency); switchable to S3 later
- Non-deletable after submission: enforce via policy + soft-block on media deletion

**Document Number Generation (MMDDYY-####-SUFFIX):**
- Pure Laravel service class with DB-level locking (`DB::transaction` + `lockForUpdate`)
- No external package needed -- this is business logic, not a library problem
- Use MySQL's `AUTO_INCREMENT` or a sequence table for the counter portion

**Excel/Word Exports:**
- PhpSpreadsheet for Excel: create a base `ExportService` class that handles headers, styling, and streaming download
- PhpWord for Word: use template-based approach (create .docx templates, fill variables)
- Both should be queued for large datasets (>1000 rows) using Laravel's built-in queue

**Dashboard Charts:**
- ApexCharts with server-side data aggregation (Eloquent `groupBy`, `selectRaw`)
- Pass chart data as Inertia props from DashboardController
- Use Inertia v2 polling for auto-refresh on the dashboard page

**DataTables (all module index pages):**
- TanStack Table for headless logic (sorting, filtering, pagination state)
- Server-side pagination via Inertia (pass `?page=`, `?sort=`, `?filter=` as query params)
- shadcn-vue Table components for markup (already have table primitives in the UI kit)

**Date Handling:**
- Backend: Use CarbonImmutable globally via `Date::use(CarbonImmutable::class)` in AppServiceProvider
- Cast model dates with `'immutable_datetime'` in the `casts()` method
- Frontend: dayjs for display formatting; pass ISO 8601 strings from backend

## Version Compatibility Matrix

| Package A | Compatible With | Notes |
|-----------|-----------------|-------|
| spatie/laravel-permission@^7.2 | PHP ^8.4, Laravel ^12 | Requires PHP 8.4+. Project has PHP 8.5.2. Confirmed compatible. |
| spatie/laravel-activitylog@^4.12 | PHP ^8.1, Laravel ^12 | Broad PHP compatibility. Confirmed. |
| spatie/laravel-medialibrary@^11.21 | PHP ^8.2, Laravel ^12 | Confirmed compatible. |
| phpoffice/phpspreadsheet@^5.5 | PHP ^8.1 | No Laravel-specific constraints. Works as a standalone library. |
| phpoffice/phpword@^1.4 | PHP ^7.1 or ^8.0 | Very broad PHP compatibility. |
| @tanstack/vue-table@^8.21 | Vue ^3.x | Last published ~1 year ago but stable; headless library with minimal surface area. |
| vue3-apexcharts@^1.11 | Vue ^3.x, apexcharts ^4.x | Actively maintained (published March 2026). |
| dayjs@^1.11 | No framework dependency | Pure JS. Works everywhere. |
| Tailwind CSS v4 | Vite 7, @tailwindcss/vite plugin | Already working in the project. Tailwind v4 uses CSS-based config, not `tailwind.config.js`. |

## Sources

- [spatie/laravel-permission on Packagist](https://packagist.org/packages/spatie/laravel-permission) -- v7.2.3, PHP ^8.4, Laravel ^12 (HIGH confidence)
- [spatie/laravel-activitylog on Packagist](https://packagist.org/packages/spatie/laravel-activitylog) -- v4.12.1, PHP ^8.1, Laravel ^12 (HIGH confidence)
- [spatie/laravel-medialibrary on Packagist](https://packagist.org/packages/spatie/laravel-medialibrary) -- v11.21.0, PHP ^8.2, Laravel ^12 (HIGH confidence)
- [phpoffice/phpspreadsheet on Packagist](https://packagist.org/packages/phpoffice/phpspreadsheet) -- v5.5.0, PHP ^8.1 (HIGH confidence)
- [phpoffice/phpword on Packagist](https://packagist.org/packages/phpoffice/phpword) -- v1.4.0, PHP ^7.1|^8.0 (HIGH confidence)
- [Maatwebsite Laravel-Excel Laravel 12 incompatibility](https://github.com/SpartnerNL/Laravel-Excel/issues/4289) -- reported compatibility issues (MEDIUM confidence)
- [@tanstack/vue-table on npm](https://www.npmjs.com/package/@tanstack/vue-table) -- v8.21.3 (HIGH confidence)
- [vue3-apexcharts on npm](https://www.npmjs.com/package/vue3-apexcharts) -- v1.11.1 (HIGH confidence)
- [intervention/image on Packagist](https://packagist.org/packages/intervention/image) -- v3.x stable, v4 beta (MEDIUM confidence)
- [Spatie blog: 5 levels of handling images in Laravel](https://spatie.be/blog/five-levels-of-handling-images-in-laravel) -- architecture guidance (HIGH confidence)
- [Laravel CarbonImmutable best practice](https://rias.be/blog/configure-laravel-to-use-immutable-dates-by-default) -- date handling (HIGH confidence)

---
*Stack research for: Government CCTV Monitoring & Enforcement System*
*Researched: 2026-03-07*
