# Phase 19: Public Tracking Portal - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Unauthenticated public page where a reporter enters their tracking number (NVT-XXXXXX) and sees their ticket's current status. Safe fields only — no PII, internal data, or operational details exposed. Public complaint submission and SMS notifications are separate phases.

</domain>

<decisions>
## Implementation Decisions

### Page Design & Branding
- Match the dark login page aesthetic: #0a1628 background, Navotas city seal, "CCTV-MES" title, frosted glass card
- Centered single-card layout — input form and result both inside the frosted glass card
- Result appears inline on the same page (no navigation to a separate result page)
- Minimal footer with city hotline or CCTV division contact number at the bottom
- Mobile-responsive — centered card works naturally on all screen sizes

### Technology Approach
- Inertia Vue page (`resources/js/pages/Track.vue`) with a new GuestLayout (no sidebar/auth)
- GuestLayout is a minimal shell — no sidebar, no navigation, just a `<slot />` for page content
- Lookup uses Inertia `useForm` POST to `/track` — server returns same page with ticket data as props
- Reuses existing Vue components: `StatusBadge` for status display

### Tracking Input UX
- Static "NVT-" prefix label fixed to the left of the input field — user types only the 6-character code
- Auto-uppercase as user types — matches NVT-XXXXXX format, prevents case-sensitivity issues
- Both Enter key and Track button submit the form (standard form behavior)
- Generic "not found" message for both invalid format AND valid-but-nonexistent numbers: "No report found with this tracking number. Please check and try again."
- Same generic message prevents information leakage about which tracking numbers exist

### Status Result Display
- Clean status card with exactly these safe fields: tracking number, status badge, incident type, date reported, last updated timestamp
- No timeline — just the current status card (PRTL-02 safe fields only)
- Incident type shows human-readable general category (e.g., "Traffic Violation", "Vehicular Accident", "Waste Disposal")
- Same StatusBadge component with same color scheme as internal ticket views
- "Check another" link/button below the result card that resets the form

### URL & Access
- Route: `/track` — short, memorable (cctv.navotas.gov.ph/track)
- Login page includes a "Track your report" link below the Sign In button
- Rate-limited: Laravel throttle middleware (e.g., 10 lookups/minute per IP) to prevent brute-force scanning
- Route is outside the `auth` middleware group — fully public, works in incognito with no session

### Claude's Discretion
- GuestLayout internal structure and styling
- Exact frosted glass card CSS and responsive breakpoints
- Input field styling, Track button design, loading state
- Error message styling (inline alert vs toast)
- Footer content and styling
- Exact rate limit threshold (10/min suggested, Claude can adjust)
- Controller method organization (single TrackController or method on existing controller)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Login page (design reference)
- `resources/js/pages/auth/Login.vue` — Dark branded page with frosted glass card, city seal, centered layout. Public tracking portal should match this visual style.

### Ticket backend (data source)
- `app/Models/Ticket.php` — Ticket model with tracking_number, status, ticketable morph, timestamps
- `app/Enums/TicketStatus.php` — Status enum (Open/Assigned/InProgress/Resolved/Closed) for badge display
- `app/Services/TrackingNumberService.php` — NVT-XXXXXX format reference (character set, prefix)

### Reusable components
- `resources/js/components/StatusBadge.vue` — CVA-based status badges, reuse directly for public status display
- `resources/js/types/ticket.ts` — TypeScript types for ticket data (create a safe subset for public use)

### Existing ticket views (pattern reference)
- `resources/js/pages/tickets/Show.vue` — Internal ticket detail page showing what fields exist (public portal exposes only a subset)
- `resources/js/components/TicketTimeline.vue` — NOT used in public portal, but referenced for understanding timeline component pattern

### Route structure
- `routes/web.php` — All current routes are behind `auth` middleware. New `/track` routes go OUTSIDE this group.

### Requirements
- `.planning/REQUIREMENTS.md` — PRTL-01 (tracking number lookup, no login), PRTL-02 (safe fields only, no PII/internal data)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `StatusBadge` component: Direct reuse for displaying ticket status in the result card
- `Login.vue` page: Design reference for dark background, frosted glass card, city seal header — replicate layout pattern
- `Ticket` model: Query by tracking_number, select only safe fields for public response
- Inertia `useForm`: Standard form submission pattern for the tracking lookup

### Established Patterns
- Login page uses full-screen dark background with centered card — no layout wrapper, just standalone page design
- All existing Vue pages use either `AppLayout` (authenticated) or standalone (login/auth pages)
- GuestLayout will be a new layout — minimal wrapper without sidebar or auth state
- Inertia renders pages via controller returning `Inertia::render('PageName', $props)`
- Wayfinder generates TypeScript route functions for all controllers

### Integration Points
- `routes/web.php`: Add `/track` GET (show form) and POST (lookup) routes outside auth middleware group
- `resources/js/pages/auth/Login.vue`: Add "Track your report" link below sign-in button
- `bootstrap/app.php`: Throttle middleware for the POST route
- New `TrackController` (or similar) with `show()` and `lookup()` methods

</code_context>

<specifics>
## Specific Ideas

- The public page should feel like a natural extension of the login page — same dark government branding, professional appearance
- Input prefix pattern (static "NVT-" + input field) is a common UX pattern for formatted codes
- Rate limiting + generic error messages together provide defense-in-depth against tracking number enumeration

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 19-public-tracking-portal*
*Context gathered: 2026-03-16*
