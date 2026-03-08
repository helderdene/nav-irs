# Phase 2: App Layout & Shell - Context

**Gathered:** 2026-03-07
**Status:** Ready for planning

<domain>
## Phase Boundary

Polished application shell with dark navy sidebar, module navigation, top bar with breadcrumbs and action slot, responsive mobile behavior, and flash message system. All navigation links are wired (placeholder pages for unbuilt modules). No module functionality is delivered — only the shell and navigation structure.

</domain>

<decisions>
## Implementation Decisions

### Sidebar navigation structure
- Sectioned with labels using prototype's nav-section/nav-label pattern
- Three sections: OVERVIEW (Dashboard), MONITORING (CCTV Requests, Traffic Violations, Accidents, Apprehensions, Waste Disposal, Electrical), MANAGEMENT (Reports) + ADMIN (Users, Operators, Barangays, Audit Log)
- Traffic Violations is a single nav item (with-OVR and without-OVR combined — tabs/filters inside the page, handled in later phases)
- Badge counts show live record totals per module, updated on each page load via Inertia shared data
- Logo area shows Navotas City seal image + "CCTV-MES" bold text + "Navotas City" subtitle in IBM Plex Mono

### Layout rebuild strategy
- Restyle existing shadcn sidebar components — override CSS variables and adjust variant to render full-height, flush, with navy background (#0f1f3d)
- Change sidebar from `variant="inset"` to full-height fixed sidebar flush to the edge
- Keep shadcn's built-in collapse/mobile/tooltip/keyboard support
- Self-hosted fonts: Outfit (body text) and IBM Plex Mono (labels, badges, monospace elements) — bundle in public/fonts/
- Replace current Instrument Sans font with Outfit
- Fixed theme only: dark sidebar + light content area. Remove/hide dark mode toggle and appearance settings page. No `.dark` class toggling needed.
- Top bar (52px) with breadcrumb on left, action slot on right (pages can inject action buttons like "+ New Request"), and user info/logout

### Flash messages
- Toast notifications using shadcn-vue Toast/Sonner component
- Position: top-right corner, floating over content
- Types: success (green check icon), error (red X icon), warning (orange triangle icon)
- Auto-dismiss after 5 seconds AND close button for immediate dismissal
- Stackable — multiple toasts can appear simultaneously
- Triggered by Laravel flash session data shared via Inertia

### Role-based nav visibility
- Nav items hidden entirely for unauthorized roles (not greyed out)
- Admin: sees all sections including ADMIN
- Operator: sees Dashboard + all 6 MONITORING modules + Reports (no ADMIN section)
- Enforcer: sees Dashboard + Traffic Violations + Apprehensions only
- Server-side authorization enforced via middleware (already set up in Phase 1) — nav visibility is client-side convenience only

### Placeholder pages
- All nav items link to real routes, even for unbuilt modules
- Unbuilt module pages show a "Coming Soon" placeholder page with the module name
- Confirms navigation works and routing is fully set up end-to-end

### Claude's Discretion
- Exact icon choices for each nav item (lucide-vue-next icons)
- Sidebar collapse animation behavior (icon-only vs fully hidden)
- Exact CSS variable overrides for prototype color mapping
- Mobile hamburger menu implementation details
- Toast component choice (shadcn Toast vs Sonner — pick what works best)
- Breadcrumb component styling adjustments

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **shadcn-vue Sidebar components** (`components/ui/sidebar/`): Full sidebar component system with Sidebar, SidebarContent, SidebarHeader, SidebarFooter, SidebarMenu, SidebarMenuItem, SidebarMenuButton, SidebarMenuBadge — restyle with prototype colors
- **AppSidebar.vue**: Current sidebar with NavMain, NavFooter, NavUser — restructure nav items to match CCTV-MES modules
- **AppSidebarLayout.vue**: Current layout wrapper using AppShell + AppSidebar + AppContent — adjust to use full-height sidebar
- **AppSidebarHeader.vue**: Top bar with breadcrumb component — restyle to match prototype's 52px top bar, add action slot
- **Breadcrumbs.vue**: Existing breadcrumb component — restyle to match prototype
- **NavUser.vue**: User dropdown — restyle to match prototype's user-chip pattern in sidebar footer
- **shadcn-vue Toast/Dialog/DropdownMenu**: All available for flash messages and user menu
- **Wayfinder routes** (`@/routes`): Already generating TypeScript route functions — use for all nav hrefs

### Established Patterns
- **Inertia shared props** via `HandleInertiaRequests` middleware: Already shares `auth.user` — extend to share flash messages and role-based nav items
- **CSS variables in `app.css`**: shadcn theme variables defined in `:root` and `.dark` — override sidebar variables with prototype navy colors
- **`useCurrentUrl` composable**: Already used for active nav state highlighting — reuse for prototype active state (blue background)
- **NavItem type** in `types/index.d.ts`: Existing type for nav items — extend with optional `badge` and `permission` fields

### Integration Points
- **`resources/css/app.css`**: Override `--sidebar-background`, `--sidebar-foreground`, font-family variables
- **`HandleInertiaRequests.php`**: Add flash message data and module counts to shared props
- **`routes/web.php`**: Add placeholder routes for all unbuilt modules
- **`AppSidebar.vue`**: Replace nav items with CCTV-MES module structure
- **`AppSidebarLayout.vue`**: Adjust sidebar variant from inset to flush

</code_context>

<specifics>
## Specific Ideas

- Prototype reference at `docs/cctv_prototype_4.html` — match its exact color palette: navy (#0f1f3d), navy2 (#162040), navy3 (#1e2d52), blue (#2563eb), blue2 (#3b82f6)
- Sidebar nav active state uses blue background (#2563eb) with white text, matching prototype's `.nav-item.active` style
- Nav labels use IBM Plex Mono, 9.5px uppercase with letter-spacing 0.1em, matching prototype's `.nav-label` style
- Badge counts use IBM Plex Mono with semi-transparent white background, matching prototype's `.nav-badge` style
- User chip in sidebar footer shows avatar circle (initials), name bold, role in IBM Plex Mono — matching prototype's `.user-chip` / `.user-avatar` / `.user-info` pattern
- The Navotas City seal image needs to be provided/bundled — check if it exists in the docs or prototype, or use a placeholder

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 02-app-layout-shell*
*Context gathered: 2026-03-07*
