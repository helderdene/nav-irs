# Phase 2: App Layout & Shell - Research

**Researched:** 2026-03-07
**Domain:** Vue 3 + Inertia v2 layout/navigation + Tailwind CSS v4 theming + shadcn-vue sidebar components
**Confidence:** HIGH

## Summary

Phase 2 transforms the default Laravel Vue starter kit shell into a polished CCTV-MES application layout matching the HTML prototype at `docs/cctv_prototype_4.html`. The existing codebase provides a complete shadcn-vue sidebar component system (24 components), an `AppSidebarLayout` wrapper, breadcrumb infrastructure, and a `NavUser` dropdown -- all of which need restyling rather than rebuilding from scratch.

The primary work involves: (1) restyling sidebar CSS variables to navy prototype colors, (2) restructuring navigation items with sectioned groups, badge counts, and role-based visibility, (3) adding an action slot to the top bar, (4) swapping fonts from Instrument Sans to Outfit + IBM Plex Mono, (5) installing `vue-sonner` for toast notifications driven by Laravel flash session data, and (6) creating placeholder routes/pages for all unbuilt modules. The sidebar component already supports `variant="sidebar"` (full-height flush), `collapsible="icon"`, mobile sheet overlay, and keyboard shortcut toggle -- all built in.

**Primary recommendation:** Restyle existing shadcn-vue sidebar components via CSS variable overrides and Tailwind utility classes. Use `vue-sonner` (the shadcn-vue recommended toast library) for flash messages. Self-host Outfit and IBM Plex Mono fonts in `public/fonts/`. Build navigation configuration as a computed property driven by shared Inertia props for role-based filtering.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Sidebar navigation structure: Sectioned with labels (OVERVIEW, MONITORING, MANAGEMENT/ADMIN). Traffic Violations is a single nav item. Badge counts show live record totals per module via Inertia shared data. Logo area shows Navotas City seal image + "CCTV-MES" + "Navotas City" in IBM Plex Mono.
- Layout rebuild strategy: Restyle existing shadcn sidebar components. Change from `variant="inset"` to full-height flush sidebar. Keep built-in collapse/mobile/tooltip/keyboard support. Self-hosted fonts (Outfit + IBM Plex Mono) in `public/fonts/`. Replace Instrument Sans with Outfit. Fixed theme only (dark sidebar + light content). Remove/hide dark mode toggle and appearance settings page. Top bar 52px with breadcrumb left, action slot right, user info/logout.
- Flash messages: Toast notifications using shadcn-vue Toast/Sonner component. Position: top-right. Types: success/error/warning. Auto-dismiss 5s + close button. Stackable. Triggered by Laravel flash session data via Inertia.
- Role-based nav visibility: Hidden entirely for unauthorized roles. Admin sees all. Operator sees Dashboard + 6 MONITORING modules + Reports. Enforcer sees Dashboard + Traffic Violations + Apprehensions only. Server-side enforcement already in Phase 1.
- Placeholder pages: All nav items link to real routes. Unbuilt modules show "Coming Soon" placeholder page.

### Claude's Discretion
- Exact icon choices for each nav item (lucide-vue-next icons)
- Sidebar collapse animation behavior (icon-only vs fully hidden)
- Exact CSS variable overrides for prototype color mapping
- Mobile hamburger menu implementation details
- Toast component choice (shadcn Toast vs Sonner -- pick what works best)
- Breadcrumb component styling adjustments

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| LAYO-01 | App layout with fixed dark sidebar (240px) matching prototype (navy background, Outfit + IBM Plex Mono fonts) | Sidebar.vue supports `variant="sidebar"` for full-height flush layout. SIDEBAR_WIDTH constant in utils.ts (currently "16rem"/256px, needs adjustment to 240px). CSS variables `--sidebar-background`, `--sidebar-foreground` etc. already mapped in app.css. Font swap requires updating Blade template and app.css `@theme` block. |
| LAYO-02 | Sidebar navigation with module links, badge counts, and active state highlighting | Existing `NavMain.vue` uses `SidebarMenuButton` with `is-active` prop and `useCurrentUrl` composable. `SidebarMenuBadge` component exists. `SidebarGroupLabel` component exists for section labels. NavItem type needs extending with `badge` and `permission` fields. |
| LAYO-03 | Top bar with breadcrumb, current user display, and logout | `AppSidebarHeader.vue` already renders breadcrumbs. Needs: action slot (named Vue slot), user info display, logout button. UserMenuContent.vue already has logout wired via Wayfinder `logout` route. |
| LAYO-04 | Sidebar collapses to hamburger menu on mobile | Built-in: `Sidebar.vue` renders `Sheet` overlay on mobile via `isMobile` ref. `SidebarTrigger` already exists in header. No additional work beyond ensuring styling matches. |
| LAYO-05 | Flash messages (success/error/warning) auto-dismiss after 5 seconds | Install `vue-sonner` package. Add `<Toaster>` to root layout. Extend `HandleInertiaRequests::share()` with flash data. Create composable to watch flash props and call `toast()`. |
| LAYO-06 | Color palette matches prototype: navy primary, blue accent, green/red/orange status colors | Prototype defines: navy #0f1f3d, navy2 #162040, navy3 #1e2d52, blue #2563eb, blue2 #3b82f6, green #16a34a, red #dc2626, orange #ea580c. Map to CSS variables in app.css `:root` block and Tailwind `@theme` block. |
</phase_requirements>

## Standard Stack

### Core (Already Installed)
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| vue | v3.5 | Frontend framework | Project foundation |
| @inertiajs/vue3 | v2.3 | SPA protocol | Project foundation |
| tailwindcss | v4.1 | Utility-first CSS | Project foundation |
| lucide-vue-next | v0.468 | Icon library | Already used in nav components |
| reka-ui | v2.6 | Headless UI primitives (used by shadcn-vue) | Already powering sidebar, dropdown, breadcrumb |
| class-variance-authority | v0.7 | Component variant system | Already used for SidebarMenuButton variants |

### To Install
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| vue-sonner | latest | Toast notification system | Flash messages (LAYO-05). shadcn-vue's recommended toast library, replacing the deprecated Toast component. |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| vue-sonner | shadcn-vue Toast component | Toast component is deprecated per shadcn-vue issue #1167. Sonner is the official replacement. Use Sonner. |
| Self-hosted fonts | Google Fonts CDN | Self-hosting removes external dependency, improves privacy and load times. Decision is locked. |

**Installation:**
```bash
npm install vue-sonner
```

**Font files to download and place in `public/fonts/`:**
- Outfit: woff2 files for weights 300, 400, 500, 600, 700
- IBM Plex Mono: woff2 files for weights 400, 500, 600

Source: Google Fonts (download woff2, bundle locally)

## Architecture Patterns

### Existing Project Structure (Relevant Files)
```
resources/
├── css/
│   └── app.css                          # Theme variables -- MODIFY
├── js/
│   ├── components/
│   │   ├── AppSidebar.vue               # Main sidebar -- RESTRUCTURE
│   │   ├── AppSidebarHeader.vue         # Top bar -- ADD action slot + user info
│   │   ├── AppContent.vue               # Main content wrapper -- MINOR adjustments
│   │   ├── AppLogo.vue                  # Logo -- REPLACE with CCTV-MES branding
│   │   ├── AppShell.vue                 # SidebarProvider wrapper -- KEEP
│   │   ├── Breadcrumbs.vue              # Breadcrumb component -- RESTYLE
│   │   ├── NavMain.vue                  # Nav items renderer -- REBUILD for sections
│   │   ├── NavFooter.vue               # Footer nav links -- REMOVE (not in prototype)
│   │   ├── NavUser.vue                  # User dropdown -- RESTYLE to user-chip
│   │   ├── UserInfo.vue                 # Avatar + name -- RESTYLE
│   │   ├── UserMenuContent.vue          # Dropdown items -- SIMPLIFY
│   │   └── ui/sidebar/                  # 24 shadcn components -- KEEP, override styles
│   ├── composables/
│   │   └── useCurrentUrl.ts             # Active URL detection -- REUSE
│   ├── layouts/
│   │   ├── AppLayout.vue                # Wrapper -- KEEP
│   │   └── app/AppSidebarLayout.vue     # Layout -- ADJUST sidebar variant
│   ├── pages/
│   │   ├── Dashboard.vue                # Existing -- KEEP
│   │   └── [module]/*.vue               # NEW: Placeholder pages
│   ├── types/
│   │   ├── navigation.ts                # NavItem type -- EXTEND
│   │   └── auth.ts                      # User/Auth types -- EXTEND
│   └── routes/                          # Wayfinder-generated -- REGENERATE after new routes
├── views/
│   └── app.blade.php                    # Root template -- MODIFY font links
app/
├── Http/
│   └── Middleware/
│       └── HandleInertiaRequests.php     # Shared props -- EXTEND
routes/
├── web.php                              # Routes -- ADD module routes
└── settings.php                         # Settings routes -- REMOVE appearance route
```

### Pattern 1: Sidebar Navigation with Sections and Role Filtering
**What:** Build nav configuration as a computed property filtered by user role
**When to use:** Always -- this is the core navigation pattern
**Example:**
```typescript
// In AppSidebar.vue
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface NavSection {
    label: string;
    items: NavItem[];
}

interface NavItem {
    title: string;
    href: string;
    icon: LucideIcon;
    badge?: number;
    permissions?: string[]; // roles that can see this item
}

const page = usePage();
const userRoles = computed(() => page.props.auth.roles as string[]);

const allSections: NavSection[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        ],
    },
    {
        label: 'Monitoring',
        items: [
            { title: 'CCTV Requests', href: '/cctv-requests', icon: Video, badge: page.props.moduleCounts?.cctvRequests, permissions: ['admin', 'operator'] },
            { title: 'Traffic Violations', href: '/violations', icon: AlertCircle, badge: ..., permissions: ['admin', 'operator', 'enforcer'] },
            // ... etc
        ],
    },
    // ...
];

const filteredSections = computed(() =>
    allSections
        .map(section => ({
            ...section,
            items: section.items.filter(item =>
                !item.permissions || item.permissions.some(p => userRoles.value.includes(p))
            ),
        }))
        .filter(section => section.items.length > 0)
);
```

### Pattern 2: Flash Messages via Inertia Shared Data
**What:** Share flash session data via Inertia and watch for changes to trigger toasts
**When to use:** Whenever a controller flashes a message
**Example (server-side):**
```php
// HandleInertiaRequests.php share()
'flash' => [
    'success' => fn () => $request->session()->get('success'),
    'error' => fn () => $request->session()->get('error'),
    'warning' => fn () => $request->session()->get('warning'),
],
```
**Example (client-side composable):**
```typescript
// composables/useFlashMessages.ts
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';

export function useFlashMessages() {
    const page = usePage();

    watch(() => page.props.flash, (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
        if (flash?.warning) toast.warning(flash.warning);
    }, { deep: true });
}
```

### Pattern 3: Top Bar Action Slot
**What:** Named Vue slot in the header component so pages can inject action buttons
**When to use:** Any page that needs a primary action button (e.g., "+ New Request")
**Example:**
```vue
<!-- AppSidebarHeader.vue -->
<header class="flex h-[52px] items-center gap-2 border-b px-4">
    <SidebarTrigger class="-ml-1" />
    <Breadcrumbs :breadcrumbs="breadcrumbs" />
    <div class="ml-auto flex items-center gap-2">
        <slot name="actions" />
        <!-- user info + logout -->
    </div>
</header>
```

### Pattern 4: Placeholder Pages
**What:** Generic "Coming Soon" Vue page component reused across all unbuilt modules
**When to use:** Every module that hasn't been built yet
**Example:**
```vue
<!-- pages/ComingSoon.vue (or individual module pages that render it) -->
<script setup lang="ts">
defineProps<{ moduleName: string }>();
</script>
<template>
    <div class="flex h-full items-center justify-center">
        <div class="text-center">
            <h2 class="text-lg font-semibold text-muted-foreground">{{ moduleName }}</h2>
            <p class="text-sm text-muted-foreground">Coming Soon</p>
        </div>
    </div>
</template>
```

### Anti-Patterns to Avoid
- **Rebuilding sidebar components from scratch:** The existing shadcn-vue sidebar system has built-in collapse, mobile, tooltip, keyboard shortcut, and cookie persistence. Override styles, don't rebuild.
- **Using `.dark` class toggling:** Decision is locked: fixed theme only. Remove the dark mode toggle and appearance page. Override `:root` CSS variables directly instead of relying on `.dark` class.
- **Hardcoding badge counts in frontend:** Counts must come from Inertia shared data (server-side query) so they update on every page load.
- **Using `<a>` tags for navigation:** Always use Inertia `<Link>` component for internal navigation to maintain SPA behavior.
- **Adding fonts via Google Fonts CDN in Blade template:** Self-host in `public/fonts/` and use `@font-face` declarations in `app.css`.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Toast/notification system | Custom notification component with timers | `vue-sonner` via `toast()` function | Handles stacking, auto-dismiss, animation, accessibility, position management |
| Mobile sidebar overlay | Custom drawer/overlay component | shadcn-vue `Sidebar` built-in mobile `Sheet` | Already handles touch gestures, backdrop, body scroll lock |
| Sidebar collapse animation | Manual width transition CSS | shadcn-vue `collapsible="icon"` mode | Handles icon-only state, tooltips on hover, keyboard shortcut |
| Sidebar state persistence | Manual localStorage/cookie | shadcn-vue `SidebarProvider` with cookie | Already persists via `sidebar_state` cookie (7 day expiry) |
| Active route detection | Manual URL comparison | `useCurrentUrl` composable | Already handles pathname comparison, startsWith, URL parsing |
| Font loading optimization | Manual preload/swap logic | CSS `@font-face` with `font-display: swap` | Browser handles FOUT/FOIT correctly |

**Key insight:** The starter kit includes a sophisticated sidebar system with 24 components. The entire sidebar behavior (collapse, mobile, keyboard, tooltips, persistence) is already working. This phase is purely a restyling and reconfiguration exercise, not a rebuild.

## Common Pitfalls

### Pitfall 1: Sidebar Width Mismatch
**What goes wrong:** The prototype uses 240px sidebar, but `SIDEBAR_WIDTH` constant in `utils.ts` is "16rem" (256px at default browser font size).
**Why it happens:** rem vs px discrepancy.
**How to avoid:** Change `SIDEBAR_WIDTH` to "240px" in `resources/js/components/ui/sidebar/utils.ts`. This constant is used by both the sidebar spacer div and the fixed sidebar panel.
**Warning signs:** Sidebar looks slightly wider than prototype.

### Pitfall 2: CSS Variable Scope for Sidebar Colors
**What goes wrong:** Sidebar colors don't apply because CSS variables are scoped incorrectly.
**Why it happens:** The sidebar components use Tailwind classes like `bg-sidebar` which maps to `--color-sidebar` which references `--sidebar-background`. If you only set `--sidebar-background` in `.dark`, it won't apply in light mode.
**How to avoid:** Override `--sidebar-background` and all sidebar-related variables in `:root` (not `.dark`), since we're using a fixed dark sidebar with light content area. The sidebar colors are independent of the page theme.
**Warning signs:** Sidebar appears with default light gray background.

### Pitfall 3: Font Loading Flash (FOUT)
**What goes wrong:** Text renders in system font then snaps to Outfit/IBM Plex Mono, causing visible layout shift.
**Why it happens:** Self-hosted font files take time to load.
**How to avoid:** Use `font-display: swap` in `@font-face` declarations. Preload the most critical font weights with `<link rel="preload">` in the Blade template.
**Warning signs:** Visible text flash on first page load.

### Pitfall 4: Inertia Shared Data Lazy Evaluation
**What goes wrong:** Module counts query runs on every single request, even non-authenticated ones.
**Why it happens:** Shared props are evaluated for every Inertia response.
**How to avoid:** Use closures (`fn () => ...`) for expensive shared data, and guard with `$request->user()` check. Inertia evaluates closures lazily.
**Warning signs:** N+1 queries on unauthenticated pages, or errors when `$request->user()` is null.

### Pitfall 5: Removing Appearance Page Breaks Settings Navigation
**What goes wrong:** Settings layout navigation still links to Appearance page after removal.
**Why it happens:** The settings layout `Layout.vue` likely has hardcoded nav items including Appearance.
**How to avoid:** Check `resources/js/layouts/settings/Layout.vue` for Appearance links and remove them. Also remove the route from `routes/settings.php`.
**Warning signs:** 404 error when clicking settings navigation.

### Pitfall 6: SidebarInset Variant Styling
**What goes wrong:** After switching sidebar from `variant="inset"` to `variant="sidebar"`, the content area still has inset styling (margins, rounded corners, shadow).
**Why it happens:** `SidebarInset.vue` applies special styles when `peer-data-[variant=inset]` is present. With `variant="sidebar"`, these peer selectors won't match, so the inset-specific styles correctly won't apply. However, the `AppContent.vue` component conditionally renders `SidebarInset` only when `variant === 'sidebar'` -- so the naming is confusing.
**How to avoid:** Change `AppSidebar.vue` from `variant="inset"` to `variant="sidebar"` (the default). The `SidebarInset` component will render as a plain `main` tag without the rounded/shadowed inset styling.
**Warning signs:** Content area has unwanted rounded corners or margins.

### Pitfall 7: Wayfinder Route Regeneration
**What goes wrong:** New placeholder routes added in `web.php` don't have corresponding TypeScript route functions.
**Why it happens:** Wayfinder generates route functions automatically via Vite plugin, but only when dev server is running or `wayfinder:generate` is run manually.
**How to avoid:** After adding routes to `web.php`, run `php artisan wayfinder:generate --no-interaction` if the Vite dev server isn't running. The Vite plugin config already has wayfinder with `formVariants: true`.
**Warning signs:** TypeScript import errors for new route functions.

## Code Examples

### CSS Variable Override for Prototype Colors
```css
/* Source: prototype docs/cctv_prototype_4.html :root variables */
:root {
    /* Sidebar theme -- dark navy */
    --sidebar-background: #0f1f3d;
    --sidebar-foreground: rgba(255, 255, 255, 0.6);
    --sidebar-primary: #2563eb;
    --sidebar-primary-foreground: #ffffff;
    --sidebar-accent: rgba(255, 255, 255, 0.07);
    --sidebar-accent-foreground: rgba(255, 255, 255, 0.9);
    --sidebar-border: rgba(255, 255, 255, 0.08);
    --sidebar-ring: #2563eb;

    /* Remove dark theme overrides -- fixed theme only */
}
```

### @font-face Declarations
```css
/* In resources/css/app.css */
@font-face {
    font-family: 'Outfit';
    src: url('/fonts/Outfit-Regular.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
/* ... repeat for 300, 500, 600, 700 weights */

@font-face {
    font-family: 'IBM Plex Mono';
    src: url('/fonts/IBMPlexMono-Regular.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
/* ... repeat for 500, 600 weights */
```

### Tailwind @theme Font Override
```css
@theme inline {
    --font-sans: 'Outfit', ui-sans-serif, system-ui, sans-serif;
    --font-mono: 'IBM Plex Mono', ui-monospace, monospace;
}
```

### Inertia Shared Props Extension (HandleInertiaRequests.php)
```php
// Source: existing HandleInertiaRequests.php pattern
public function share(Request $request): array
{
    return [
        ...parent::share($request),
        'name' => config('app.name'),
        'auth' => [
            'user' => $request->user(),
            'roles' => $request->user()?->getRoleNames() ?? [],
        ],
        'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        'flash' => [
            'success' => fn () => $request->session()->get('success'),
            'error' => fn () => $request->session()->get('error'),
            'warning' => fn () => $request->session()->get('warning'),
        ],
        'moduleCounts' => fn () => $request->user() ? [
            'cctvRequests' => CctvRequest::count(),
            'violations' => Violation::count(),
            'accidents' => Accident::count(),
            'apprehensions' => Apprehension::count(),
            'wasteDisposals' => WasteDisposal::count(),
            'electricalIncidents' => ElectricalIncident::count(),
        ] : null,
    ];
}
```

### Vue-Sonner Setup in Root Layout
```vue
<!-- In App layout or app.ts entry -->
<script setup>
import { Toaster } from 'vue-sonner';
</script>
<template>
    <Toaster position="top-right" :duration="5000" close-button rich-colors />
    <!-- rest of app -->
</template>
```

### Recommended Lucide Icons for Nav Items
```typescript
// Based on prototype's SVG icons, closest lucide-vue-next matches:
import {
    LayoutGrid,    // Dashboard
    Video,         // CCTV Requests (or MonitorPlay)
    AlertCircle,   // Traffic Violations
    AlertTriangle, // Accidents
    Shield,        // Apprehensions
    Trash2,        // Waste Disposal
    Zap,           // Electrical
    FileText,      // Reports & Export
    Users,         // Operators
    UserCog,       // User Management
    MapPin,        // Barangays
    ScrollText,    // Audit Log
} from 'lucide-vue-next';
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| shadcn-vue Toast component | vue-sonner (Sonner) | 2025 (deprecated) | Toast component removed from docs, Sonner is official replacement |
| Tailwind v3 `tailwind.config.js` | Tailwind v4 CSS-first `@theme` directive | 2024 | Font customization done in CSS, not config file |
| `@tailwind base/components/utilities` | `@import "tailwindcss"` | 2024 (Tailwind v4) | Already using v4 import syntax in project |
| Blade template font loading | Self-hosted `@font-face` in CSS | Current best practice | Remove CDN link from `app.blade.php`, add `@font-face` to `app.css` |
| Instrument Sans (starter kit default) | Outfit + IBM Plex Mono (CCTV-MES prototype) | This phase | Replace all font references |

**Deprecated/outdated:**
- `AppearanceTabs.vue` and `Appearance.vue` settings page: Will be removed (fixed theme, no dark mode toggle)
- `useAppearance.ts` composable: No longer needed after removing appearance settings
- Dark mode inline script in `app.blade.php`: Remove, as theme is fixed
- `.dark` CSS variables in `app.css`: Can be removed or left inert (no `.dark` class will be toggled)
- `NavFooter.vue`: External links to GitHub/docs -- not part of CCTV-MES, remove from sidebar

## Open Questions

1. **Navotas City seal image**
   - What we know: Prototype references a base64-encoded PNG image (24x24 in breadcrumb, likely larger in sidebar). The image is embedded in the prototype HTML.
   - What's unclear: Whether a higher-resolution version of the seal is available, or if the base64 from the prototype is the only source.
   - Recommendation: Extract the base64 image from the prototype and save as `public/images/navotas-seal.png`. It can be swapped for a higher-res version later.

2. **Admin section nav items: Barangays and Audit Log**
   - What we know: CONTEXT.md specifies Admin section has "Users, Operators, Barangays, Audit Log". The prototype HTML shows only "Operators" and "User Management" in Admin.
   - What's unclear: Whether Barangays and Audit Log should appear in this phase or be added when their respective ADMN-04 and ADMN-05 requirements are implemented.
   - Recommendation: Add all four nav items now (with placeholder pages) since the decision is locked. The nav structure should be complete even if pages are stubs.

3. **Badge counts for modules with zero records**
   - What we know: Prototype shows "0" badge for Electrical. Some modules may have zero records after seeding.
   - What's unclear: Whether to hide badges when count is 0 or always show them.
   - Recommendation: Always show badges (matching prototype behavior where Electrical shows "0"). This is consistent with the prototype.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest 4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=testName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| LAYO-01 | Authenticated user sees sidebar layout with correct structure | feature | `php artisan test --compact tests/Feature/LayoutTest.php` | No -- Wave 0 |
| LAYO-02 | Navigation links render for each role with correct visibility | feature | `php artisan test --compact tests/Feature/NavigationTest.php` | No -- Wave 0 |
| LAYO-03 | Top bar renders breadcrumb and user info, logout works | feature | `php artisan test --compact tests/Feature/LayoutTest.php` | No -- Wave 0 |
| LAYO-04 | Mobile: sidebar content accessible (via Sheet component) | manual-only | N/A -- requires browser viewport testing | N/A |
| LAYO-05 | Flash messages rendered as toasts | feature | `php artisan test --compact tests/Feature/FlashMessageTest.php` | No -- Wave 0 |
| LAYO-06 | Color palette applied (CSS variable check) | manual-only | N/A -- visual verification | N/A |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Layout` or `--filter=Navigation`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/LayoutTest.php` -- covers LAYO-01, LAYO-03 (authenticated user sees layout, breadcrumbs, user info)
- [ ] `tests/Feature/NavigationTest.php` -- covers LAYO-02 (role-based nav visibility, badge counts in shared data)
- [ ] `tests/Feature/FlashMessageTest.php` -- covers LAYO-05 (flash data in Inertia shared props)
- [ ] `tests/Feature/PlaceholderPageTest.php` -- covers placeholder routes return 200 for authorized users

## Sources

### Primary (HIGH confidence)
- Codebase analysis: All sidebar components in `resources/js/components/ui/sidebar/` (24 files)
- Codebase analysis: Existing layout chain `AppLayout -> AppSidebarLayout -> AppShell -> SidebarProvider -> Sidebar`
- Codebase analysis: `HandleInertiaRequests.php` -- current shared props pattern
- Codebase analysis: `resources/css/app.css` -- current CSS variable structure
- Codebase analysis: `docs/cctv_prototype_4.html` -- prototype CSS and navigation HTML

### Secondary (MEDIUM confidence)
- [shadcn-vue Sonner docs](https://www.shadcn-vue.com/docs/components/sonner) -- vue-sonner is the recommended toast solution
- [shadcn-vue issue #1167](https://github.com/unovue/shadcn-vue/issues/1167) -- Toast component deprecated, use Sonner
- Tailwind CSS v4 skill docs -- CSS-first configuration with `@theme` directive

### Tertiary (LOW confidence)
- None -- all findings verified against codebase or official docs

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already installed except vue-sonner; vue-sonner is the documented shadcn-vue recommendation
- Architecture: HIGH -- existing component structure thoroughly analyzed, modification paths are clear
- Pitfalls: HIGH -- identified from direct codebase analysis (CSS variable scoping, width constants, font loading)

**Research date:** 2026-03-07
**Valid until:** 2026-04-07 (stable -- all technologies are project-pinned versions)
