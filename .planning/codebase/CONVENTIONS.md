# Coding Conventions

**Analysis Date:** 2026-03-07

## Naming Patterns

**PHP Files:**
- Controllers: PascalCase, suffixed with `Controller` (e.g., `ProfileController.php`, `PasswordController.php`)
- Models: PascalCase singular nouns (e.g., `User.php`)
- Form Requests: PascalCase, suffixed with `Request` (e.g., `ProfileUpdateRequest.php`, `PasswordUpdateRequest.php`)
- Actions: PascalCase verb phrases (e.g., `CreateNewUser.php`, `ResetUserPassword.php`)
- Concerns (Traits): PascalCase suffixed with `Rules` for validation traits (e.g., `PasswordValidationRules.php`, `ProfileValidationRules.php`)
- Providers: PascalCase suffixed with `ServiceProvider` (e.g., `AppServiceProvider.php`, `FortifyServiceProvider.php`)
- Middleware: PascalCase verb phrases (e.g., `HandleInertiaRequests.php`, `HandleAppearance.php`)

**PHP Methods:**
- Use camelCase for all methods: `configureDefaults()`, `configureActions()`, `configureViews()`
- Validation rule methods prefixed with field name: `passwordRules()`, `currentPasswordRules()`, `nameRules()`, `emailRules()`
- Provider boot methods delegate to private `configure*` methods for organization

**PHP Variables:**
- Use camelCase: `$throttleKey`, `$verificationUrl`
- Use `$user`, `$request` following Laravel conventions
- Static factory passwords cached: `static::$password`

**Vue Files:**
- Pages: PascalCase matching Inertia route names (e.g., `Dashboard.vue`, `Profile.vue`, `Login.vue`)
- Components: PascalCase (e.g., `DeleteUser.vue`, `Heading.vue`, `InputError.vue`)
- Composables: `use` prefix with camelCase (e.g., `useAppearance.ts`, `useInitials.ts`, `useCurrentUrl.ts`)
- UI components: PascalCase in kebab-case directories (e.g., `ui/button/Button.vue`, `ui/dropdown-menu/DropdownMenu.vue`)

**TypeScript:**
- Types use PascalCase: `User`, `Auth`, `BreadcrumbItem`, `NavItem`, `Appearance`
- Composable return types: `Use{Name}Return` (e.g., `UseAppearanceReturn`, `UseInitialsReturn`, `UseCurrentUrlReturn`)
- Functions use camelCase: `getInitials()`, `updateTheme()`, `initializeTheme()`

## Code Style

**PHP Formatting:**
- Tool: Laravel Pint with `laravel` preset
- Config: `pint.json`
- Run: `vendor/bin/pint --dirty --format agent` after modifying PHP files
- Run `vendor/bin/pint --format agent` (never with `--test`) to fix formatting

**TypeScript/Vue Formatting:**
- Tool: Prettier 3.x
- Config: `.prettierrc`
- Settings: semicolons enabled, single quotes, 4-space tab width, 80 char print width, `singleAttributePerLine: false`
- Plugin: `prettier-plugin-tailwindcss` with `tailwindFunctions: ["clsx", "cn", "cva"]`
- Run: `npm run format` to format, `npm run format:check` to verify

**TypeScript/Vue Linting:**
- Tool: ESLint 9.x with flat config
- Config: `eslint.config.js`
- Key rules enforced:
  - `@typescript-eslint/consistent-type-imports`: Require `type` keyword for type-only imports, separate style
  - `import/order`: Alphabetized, grouped by `builtin > external > internal > parent > sibling > index`
  - `import/consistent-type-specifier-style`: `prefer-top-level` (use `import type { X }` not `import { type X }`)
  - `vue/multi-word-component-names`: disabled
  - `@typescript-eslint/no-explicit-any`: disabled
- Run: `npm run lint` to fix, `npm run lint:check` to verify

**TypeScript Strictness:**
- `strict: true` enabled in `tsconfig.json`
- Module resolution: `bundler`
- Path alias: `@/*` maps to `./resources/js/*`

## Import Organization

**PHP:**
- Fully qualified namespace imports at top of file
- One `use` statement per import, alphabetically ordered by Pint
- Framework imports first, then application imports

**TypeScript/Vue (enforced by ESLint):**

Order:
1. Built-in modules
2. External packages (`@inertiajs/vue3`, `vue`, etc.)
3. Internal aliases (`@/actions/*`, `@/components/*`, `@/composables/*`, `@/layouts/*`, `@/routes/*`, `@/types/*`, `@/lib/*`)
4. Parent imports (`../`)
5. Sibling imports (`./`)

Type imports use separate `import type` statements:
```typescript
import type { ComputedRef, Ref } from 'vue';
import { computed, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';
```

**Path Aliases (TypeScript):**
- `@/*` -> `./resources/js/*` (defined in `tsconfig.json`)
- Wayfinder-generated actions: `@/actions/App/Http/Controllers/Settings/ProfileController`
- Wayfinder-generated routes: `@/routes/profile`, `@/routes/verification`, `@/routes`

## Vue Component Patterns

**Script Setup (mandatory):**
- Always use `<script setup lang="ts">` -- never Options API
- Props defined with `defineProps<Props>()` using TypeScript generics
- Props type defined as a local `type Props = { ... }` in the script block
- Use `withDefaults(defineProps<Props>(), { ... })` when defaults are needed

```vue
<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>
```

**Inline props (acceptable for simple components):**
```vue
defineProps<{
    message?: string;
}>();
```

**Page Component Structure:**
1. `<script setup lang="ts">` with imports, props, breadcrumbs, reactive state
2. `<template>` with `<Head>` for page title, layout wrapper, content

**Form Handling (Inertia v2 `<Form>` component + Wayfinder):**
- Use `<Form v-bind="Controller.method.form()">` pattern with Wayfinder-generated action bindings
- Access `errors`, `processing`, `recentlySuccessful` via `v-slot`
- Use `reset-on-success` and `:reset-on-error` props for field clearing
- Use `:options="{ preserveScroll: true }"` for in-page form submissions

```vue
<Form
    v-bind="PasswordController.update.form()"
    :options="{ preserveScroll: true }"
    reset-on-success
    class="space-y-6"
    v-slot="{ errors, processing, recentlySuccessful }"
>
```

**Routing in Frontend:**
- Import Wayfinder route functions: `import { dashboard } from '@/routes';`
- Import Wayfinder controller actions: `import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';`
- Use route functions for `href` props: `:href="edit()"`, `:href="dashboard()"`
- Use `.form()` method for Inertia Form component bindings

**Layout Composition:**
- Pages wrap content in layout components: `<AppLayout>` -> slot content
- Settings pages nest: `<AppLayout>` -> `<SettingsLayout>` -> content
- Auth pages use: `<AuthBase>` with title/description props
- Breadcrumbs passed as props: `:breadcrumbs="breadcrumbItems"`

**UI Components (shadcn-vue / reka-ui):**
- All UI primitives live in `resources/js/components/ui/`
- Style: `new-york-v4` variant from shadcn-vue
- Import from barrel files: `import { Button } from '@/components/ui/button'`
- Use `class-variance-authority` (cva) for variant-based styling
- Use `cn()` utility from `@/lib/utils` for conditional class merging (clsx + tailwind-merge)

## Error Handling

**PHP Patterns:**
- Use Form Request classes for all validation -- never inline validation in controllers
- Validation rules use array syntax (not pipe-delimited strings)
- Shared validation logic extracted to `app/Concerns/` traits
- Controllers use type-hinted Form Request injection for automatic validation
- Password validation rules use `Password::default()` rule object (configured in `AppServiceProvider`)
- Unique rules handle the "ignore current user" pattern: `Rule::unique(User::class)->ignore($userId)`

**Frontend Patterns:**
- Inertia Form component handles error display via `v-slot="{ errors }"`
- `InputError` component displays field-level errors: `<InputError :message="errors.fieldName" />`
- Composable error handling uses `ref<string[]>([])` arrays with try/catch blocks pushing error messages
- Async fetch errors caught and stored in reactive state, with fallback to null values

## Logging

**Framework:** No custom logging configured. Uses Laravel default logging.

**Patterns:**
- No explicit log calls in application code
- Errors propagated through validation and Inertia response mechanisms

## Comments

**PHP PHPDoc:**
- Use PHPDoc blocks above methods with one-line descriptions
- Include `@return` type hints for array shapes: `@return array<string, ValidationRule|array<mixed>|string>`
- Include `@param` for non-obvious parameters: `@param array<string, string> $input`
- Use `@var` for property type declarations: `@var list<string>`
- Use `@use` for trait generics: `@use HasFactory<\Database\Factories\UserFactory>`
- No inline code comments unless logic is exceptionally complex

**Vue/TypeScript:**
- Comments used sparingly, primarily `// ...` style for section explanations in composables
- Ellipsis comments for SSR-related notes: `// Store in cookie for SSR...`, `// This will set light / dark mode on page load...`

## Function Design

**PHP Controllers:**
- One responsibility per method: `edit()` renders, `update()` processes, `destroy()` deletes
- Return type declarations on all methods: `public function edit(): Response`
- Delegate validation to Form Request classes
- Use `to_route()` or `back()` for redirects, `redirect('/')` for root

**PHP Service Providers:**
- Boot method delegates to private `configure*` methods for grouping related setup
- Pattern: `$this->configureDefaults()`, `$this->configureActions()`, `$this->configureViews()`

**TypeScript Composables:**
- Export both the composable function and standalone utility functions
- Composable functions return typed objects matching `Use{Name}Return` type
- Module-level refs for shared state (singleton pattern across component tree)
- SSR-safe: Guard against `window`/`document` with `typeof window === 'undefined'` checks

## Module Design

**PHP Exports:**
- One class per file, PSR-4 autoloaded
- No barrel files on PHP side

**Vue/TypeScript Exports:**
- UI components use barrel `index.ts` files re-exporting components and variants
- Types organized in `resources/js/types/` with barrel `index.ts` re-exporting all
- Composables export both the composable function and any standalone helpers (e.g., `useInitials` exports both `useInitials()` and `getInitials()`)

**Wayfinder Generated Files (DO NOT EDIT):**
- `resources/js/actions/**` - Auto-generated TypeScript functions for controller routes
- `resources/js/routes/**` - Auto-generated TypeScript functions for named routes
- Both directories are ESLint-ignored

## PHP-Specific Patterns

**Model Conventions:**
- Use `casts()` method (not `$casts` property) for attribute casting
- Use trait composition for cross-cutting functionality: `HasFactory`, `Notifiable`, `TwoFactorAuthenticatable`
- PHPDoc `@use` annotation for generic trait usage
- Protect sensitive attributes via `$hidden` array

**Middleware Registration:**
- Configured in `bootstrap/app.php` via `->withMiddleware()` (Laravel 12 pattern)
- Controller-level middleware via `HasMiddleware` interface and `static middleware()` method

**Route Definitions:**
- Use `Route::inertia()` for static pages with no controller logic
- Use array-style controller references: `[ProfileController::class, 'edit']`
- Group routes by middleware: `Route::middleware(['auth', 'verified'])->group(...)`
- Named routes for all endpoints using `->name()`

**Environment Configuration:**
- Use `config()` helper, never `env()` in application code
- Environment-specific behavior via `app()->isProduction()` checks in service providers

---

*Convention analysis: 2026-03-07*
