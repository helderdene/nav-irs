# CCTV Monitoring & Enforcement System
## Software Development Specification

**Project:** Navotas City CCTV-MES  
**Stack:** Laravel 12 · Vue.js 3 · MySQL 8 · Inertia.js  
**Version:** 1.0  
**Date:** March 2026  
**Classification:** Internal Use Only

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Technology Stack](#2-technology-stack)
3. [System Architecture](#3-system-architecture)
4. [Directory Structure](#4-directory-structure)
5. [Database Schema](#5-database-schema)
6. [Authentication & Authorization](#6-authentication--authorization)
7. [Modules & Features](#7-modules--features)
8. [API Routes](#8-api-routes)
9. [Vue Components](#9-vue-components)
10. [Business Logic & Rules](#10-business-logic--rules)
11. [File & Media Management](#11-file--media-management)
12. [Reporting & Exports](#12-reporting--exports)
13. [UI/UX Guidelines](#13-uiux-guidelines)
14. [Security Requirements](#14-security-requirements)
15. [Testing Plan](#15-testing-plan)
16. [Deployment](#16-deployment)
17. [Development Phases](#17-development-phases)

---

## 1. Project Overview

### 1.1 Purpose

This document defines the complete software development specification for the **Navotas City CCTV Monitoring and Enforcement System (CCTV-MES)**. It is the authoritative reference for developers, QA engineers, and project stakeholders throughout the full development lifecycle.

### 1.2 Background

CCTV operations across Navotas City are currently tracked using manual Excel spreadsheets with multiple tabs for different incident types. This system replaces those spreadsheets with a unified, role-based web application that enforces data consistency, automates document numbering, manages photo evidence, and generates reports.

### 1.3 Scope

The system covers 7 operational monitoring categories:

| # | Category | Source Sheet |
|---|----------|-------------|
| 1 | CCTV Footage Requests | REQUEST CCTV |
| 2 | Traffic Violations with OVR | MONITORED VIOLATORS with OVR |
| 3 | Vehicular / Emergency Accidents | MONITORED VA EMERGENCY ACCIDENT |
| 4 | Traffic Violations without OVR | Monitored violators without OVR |
| 5 | Formal Apprehensions | APPREHENSIONS by CTPMO Monitor |
| 6 | Illegal Waste Disposal | Waste Disposal |
| 7 | Electrical Incidents | Electrical |

### 1.4 Stakeholders

| Stakeholder | Role | Primary Concern |
|-------------|------|-----------------|
| CCTV Division Head | System Owner / Admin | Oversight, approvals, reporting |
| CCTV Operators (14+) | Primary Users | Fast, accurate incident logging |
| CTPMO Enforcers | Field Users | Mobile-friendly violation entry |
| City IT Department | Maintainers | Deployment, backups, security |
| PNP / Barangay Offices | Consumers | Reliable footage request process |

---

## 2. Technology Stack

### 2.1 Core Stack

| Layer | Technology | Version |
|-------|------------|---------|
| Backend Framework | Laravel | 12.x |
| PHP Runtime | PHP | 8.3+ |
| Frontend Framework | Vue.js | 3.x (Composition API) |
| SPA Bridge | Inertia.js | 2.x |
| Database | MySQL | 8.0+ |
| CSS Framework | Tailwind CSS | 3.x |
| Build Tool | Vite | 5.x |
| Authentication | Laravel Breeze + Sanctum | Latest |
| Charts | Chart.js + vue-chartjs | 4.x |
| Tables | TanStack Table (Vue) | 8.x |
| File Export | PhpSpreadsheet + PhpWord | Latest |
| File Uploads | Laravel Storage (local/S3) | Built-in |
| Queue Driver | Laravel Queue + MySQL | Built-in |

### 2.2 Key Composer Packages

```
laravel/framework:^12.0
laravel/breeze:^2.0
inertiajs/inertia-laravel:^2.0
tightenco/ziggy:^2.0
phpoffice/phpspreadsheet:^3.0
phpoffice/phpword:^1.0
spatie/laravel-permission:^6.0
spatie/laravel-activitylog:^4.0
spatie/laravel-medialibrary:^11.0
```

### 2.3 Key NPM Packages

```
vue@^3.4
@inertiajs/vue3@^2.0
@vitejs/plugin-vue@^5.0
tailwindcss@^3.4
chart.js@^4.4
vue-chartjs@^5.3
@tanstack/vue-table@^8.0
@vueuse/core@^10.0
dayjs@^1.11
axios@^1.6
```

### 2.4 Development Environment

| Requirement | Specification |
|-------------|--------------|
| PHP | >= 8.3 |
| MySQL | 8.0+ |
| Node.js | >= 20 LTS |
| Composer | >= 2.7 |
| Web Server | Nginx or Apache |
| OS (prod) | Ubuntu 22.04 LTS |
| Local Dev | Herd / Laragon / Sail |

---

## 3. System Architecture

### 3.1 Overview

```
┌─────────────────────────────────────────────────────┐
│                    Browser Client                    │
│              Vue 3 + Inertia.js + Tailwind           │
└───────────────────────┬─────────────────────────────┘
                        │ HTTP / Inertia Requests
┌───────────────────────▼─────────────────────────────┐
│                  Laravel 12 Backend                  │
│   Routes → Middleware → Controllers → Models         │
│   Policies │ Observers │ Events │ Jobs │ Exports     │
└───────────────────────┬─────────────────────────────┘
                        │ Eloquent ORM
┌───────────────────────▼─────────────────────────────┐
│                    MySQL 8 Database                  │
│     InnoDB · Foreign Keys · Indexes · JSON cols      │
└─────────────────────────────────────────────────────┘
                        │
┌───────────────────────▼─────────────────────────────┐
│               File Storage (Local / S3)              │
│         Photo Evidence · OVR Images · Exports        │
└─────────────────────────────────────────────────────┘
```

### 3.2 Request Lifecycle

```
HTTP Request
  → Nginx
  → PHP-FPM (Laravel)
  → RouteServiceProvider
  → Middleware (Auth, Role, Throttle)
  → Controller
  → Service / Action Class
  → Eloquent Model
  → Response (Inertia::render() → Vue Component)
```

### 3.3 Inertia.js Pattern

All pages are served via Inertia. No separate API layer is needed for the main app. The backend returns Inertia responses; Vue handles rendering. This gives SPA-like navigation without building a REST API for the frontend.

```php
// Controller
return Inertia::render('Requests/Index', [
    'requests' => CctvRequestResource::collection($requests),
    'filters'  => $filters,
]);
```

---

## 4. Directory Structure

### 4.1 Laravel Backend

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── CctvRequestController.php
│   │   ├── ViolationController.php
│   │   ├── AccidentController.php
│   │   ├── ApprehensionController.php
│   │   ├── WasteDisposalController.php
│   │   ├── ElectricalController.php
│   │   ├── ReportController.php
│   │   ├── DashboardController.php
│   │   ├── BarangayController.php
│   │   ├── OperatorController.php
│   │   └── UserController.php
│   ├── Middleware/
│   │   ├── RoleMiddleware.php
│   │   └── CheckActiveUser.php
│   └── Requests/
│       ├── CctvRequest/StoreCctvRequestRequest.php
│       ├── Violation/StoreViolationRequest.php
│       └── ... (one FormRequest per store/update per module)
├── Models/
│   ├── User.php
│   ├── Operator.php
│   ├── Barangay.php
│   ├── CctvRequest.php
│   ├── Violation.php
│   ├── Accident.php
│   ├── Apprehension.php
│   ├── WasteDisposal.php
│   ├── ElectricalIncident.php
│   └── AuditLog.php
├── Services/
│   ├── DocumentNumberService.php
│   ├── ReportExportService.php
│   └── DashboardStatsService.php
├── Policies/
│   ├── CctvRequestPolicy.php
│   ├── ViolationPolicy.php
│   └── ... (one per model)
├── Observers/
│   └── CctvRequestObserver.php
└── Exports/
    ├── CctvRequestsExport.php
    └── ViolationsExport.php

database/
├── migrations/
└── seeders/
    ├── DatabaseSeeder.php
    ├── BarangaySeeder.php
    ├── OperatorSeeder.php
    └── UserSeeder.php

resources/
├── js/
│   ├── app.js
│   ├── Pages/
│   │   ├── Auth/
│   │   ├── Dashboard/
│   │   ├── Requests/
│   │   ├── Violations/
│   │   ├── Accidents/
│   │   ├── Apprehensions/
│   │   ├── WasteDisposal/
│   │   ├── Electrical/
│   │   ├── Reports/
│   │   ├── Operators/
│   │   └── Users/
│   ├── Components/
│   │   ├── UI/
│   │   ├── Forms/
│   │   ├── Tables/
│   │   └── Charts/
│   └── Layouts/
│       ├── AppLayout.vue
│       └── AuthLayout.vue
└── views/
    └── app.blade.php
```

---

## 5. Database Schema

### 5.1 `barangays`

```sql
CREATE TABLE barangays (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  captain_name    VARCHAR(100),
  zone            VARCHAR(50),
  is_active       TINYINT(1) DEFAULT 1,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP
);
```

**Seed Data (18 barangays):**
Tanza 1, Tanza 2, Tangos South, Tangos North, San Roque, Daanghari, San Jose, Sipac-Almacen, Navotas East, Navotas West, Bagumbayan South, Bagumbayan North, Bangkulasi, North Bay Boulevard North, North Bay Boulevard South Dagat-Dagatan, North Bay Boulevard South Proper, North Bay Boulevard South Kaunlaran, San Rafael Village.

---

### 5.2 `operators`

```sql
CREATE TABLE operators (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name       VARCHAR(100) NOT NULL,
  badge_number    VARCHAR(20) UNIQUE,
  team            TINYINT UNSIGNED COMMENT '1, 2, 3, or 4',
  shift_schedule  VARCHAR(50),
  is_active       TINYINT(1) DEFAULT 1,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP
);
```

---

### 5.3 `users`

```sql
CREATE TABLE users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  username        VARCHAR(40) NOT NULL UNIQUE,
  email           VARCHAR(150) UNIQUE,
  password        VARCHAR(255) NOT NULL,
  role            ENUM('admin','operator','enforcer') NOT NULL DEFAULT 'operator',
  operator_id     INT UNSIGNED NULL,
  is_active       TINYINT(1) DEFAULT 1,
  last_login_at   TIMESTAMP NULL,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (operator_id) REFERENCES operators(id) ON DELETE SET NULL
);
```

---

### 5.4 `cctv_requests`

```sql
CREATE TABLE cctv_requests (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_number          VARCHAR(25) NOT NULL UNIQUE COMMENT 'Format: MMDDYY-####',
  received_date       DATE NOT NULL,
  received_time       VARCHAR(10) COMMENT 'e.g. 0955H',
  incident_date       DATE,
  incident_time       VARCHAR(10),
  case_type           VARCHAR(100) NOT NULL,
  location            VARCHAR(255),
  location_scene      VARCHAR(255),
  barangay_id         INT UNSIGNED,
  review_date         DATE,
  review_time         VARCHAR(10),
  result              ENUM('POSITIVE','NEGATIVE','PENDING') DEFAULT 'PENDING',
  result_date         DATE,
  result_remarks      TEXT,
  operator_id         INT UNSIGNED,
  approval_time       VARCHAR(10),
  approval_date       DATE,
  received_by         VARCHAR(100) COMMENT 'Who received/MO',
  approved_date       DATE,
  csp_number          VARCHAR(30),
  notes               TEXT,
  approval_remarks    TEXT,
  status              ENUM('open','for_approval','approved','closed') DEFAULT 'open',
  created_by          INT UNSIGNED,
  created_at          TIMESTAMP,
  updated_at          TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX idx_result (result),
  INDEX idx_case_type (case_type),
  INDEX idx_received_date (received_date),
  INDEX idx_status (status)
);
```

---

### 5.5 `violations`

```sql
CREATE TABLE violations (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_number      VARCHAR(30) NOT NULL UNIQUE,
  violation_date  DATE NOT NULL,
  violation_time  TIME,
  violation_type  VARCHAR(100) NOT NULL,
  vehicle_type    VARCHAR(80),
  plate_number    VARCHAR(20),
  barangay_id     INT UNSIGNED,
  location        VARCHAR(255),
  cctv_location   VARCHAR(255),
  has_ovr         TINYINT(1) DEFAULT 0,
  ovr_number      VARCHAR(30),
  ctpmo_name      VARCHAR(100),
  operator_id     INT UNSIGNED,
  action_taken    TEXT,
  notes           TEXT,
  photo_before    VARCHAR(255),
  photo_after     VARCHAR(255),
  ovr_photo       VARCHAR(255),
  created_by      INT UNSIGNED,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX idx_has_ovr (has_ovr),
  INDEX idx_violation_date (violation_date),
  INDEX idx_violation_type (violation_type)
);
```

---

### 5.6 `accidents`

```sql
CREATE TABLE accidents (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_number      VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: MMDDYY-####-MA',
  incident_date   DATE NOT NULL,
  incident_time   VARCHAR(10),
  party_type      ENUM('Individual','Pedestrian','Passenger') NOT NULL,
  vehicles        VARCHAR(255),
  location        VARCHAR(255),
  barangay_id     INT UNSIGNED,
  operator_id     INT UNSIGNED,
  photo_link      VARCHAR(255),
  ovr_photo       VARCHAR(255),
  notes           TEXT,
  created_by      INT UNSIGNED,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);
```

---

### 5.7 `apprehensions`

```sql
CREATE TABLE apprehensions (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_number      VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: MMDDYY-####-R',
  apprehension_date DATE NOT NULL,
  apprehension_time TIME,
  violation_type  VARCHAR(100) NOT NULL,
  vehicle_type    VARCHAR(80),
  plate_number    VARCHAR(20),
  barangay_id     INT UNSIGNED,
  location        VARCHAR(255),
  ctpmo_name      VARCHAR(100),
  operator_id     INT UNSIGNED,
  ovr_number      VARCHAR(30),
  photo_link      VARCHAR(255),
  ovr_photo       VARCHAR(255),
  notes           TEXT,
  created_by      INT UNSIGNED,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX idx_apprehension_date (apprehension_date),
  INDEX idx_violation_type (violation_type)
);
```

---

### 5.8 `waste_disposals`

```sql
CREATE TABLE waste_disposals (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number   VARCHAR(25) NOT NULL UNIQUE COMMENT 'Format: MMDDYY-####',
  incident_date   DATE NOT NULL,
  location        VARCHAR(255) NOT NULL,
  barangay_id     INT UNSIGNED,
  operator_id     INT UNSIGNED,
  action_taken    TEXT,
  cleanup_time    DATETIME,
  photo_before    VARCHAR(255),
  photo_after     VARCHAR(255),
  notes           TEXT,
  created_by      INT UNSIGNED,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);
```

---

### 5.9 `electrical_incidents`

```sql
CREATE TABLE electrical_incidents (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_number      VARCHAR(25) NOT NULL UNIQUE,
  incident_date   DATE NOT NULL,
  location        VARCHAR(255),
  barangay_id     INT UNSIGNED,
  operator_id     INT UNSIGNED,
  action_taken    TEXT,
  photo_link      VARCHAR(255),
  notes           TEXT,
  created_by      INT UNSIGNED,
  created_at      TIMESTAMP,
  updated_at      TIMESTAMP,
  FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  FOREIGN KEY (operator_id) REFERENCES operators(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
);
```

---

### 5.10 `activity_log` (via spatie/laravel-activitylog)

Automatically tracks all create / update / delete events on all models. No custom migration needed — handled by the package.

---

## 6. Authentication & Authorization

### 6.1 Authentication

- Powered by **Laravel Breeze** (Inertia + Vue stack)
- Session-based authentication
- Login via `username` field (not email)
- Password hashing via `bcrypt`
- Remember me: 30-day cookie

### 6.2 User Roles (via spatie/laravel-permission)

| Role | Description |
|------|-------------|
| `admin` | Full access. Manages users, approves requests, exports all reports |
| `operator` | Logs incidents, uploads photos, views own records and all records |
| `enforcer` | Views assigned violations, logs apprehension outcomes |

### 6.3 Permission Matrix

| Action | Admin | Operator | Enforcer |
|--------|-------|----------|----------|
| View all records | ✅ | ✅ | ✅ (own module) |
| Create any record | ✅ | ✅ | ❌ |
| Edit any record | ✅ | own only | ❌ |
| Delete any record | ✅ | ❌ | ❌ |
| Approve CCTV request / issue CSP | ✅ | ❌ | ❌ |
| Manage users & operators | ✅ | ❌ | ❌ |
| Export reports | ✅ | ✅ (limited) | ❌ |
| View analytics dashboard | ✅ | ✅ | ❌ |

### 6.4 Middleware

```php
// routes/web.php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware('role:admin')->group(...);      // admin only
    Route::middleware('role:admin,operator')->group(...); // both
});
```

---

## 7. Modules & Features

### 7.1 Module: CCTV Footage Requests

**Controller:** `CctvRequestController`  
**Model:** `CctvRequest`  
**Route prefix:** `/requests`

#### Features

- Create new request with auto-generated `doc_number` (format: `MMDDYY-####`, sequential per day)
- Select case type from predefined dropdown + free-text fallback
- Assign operator from active operators list
- Set result: POSITIVE / NEGATIVE with remarks
- Approval workflow: `open → for_approval → approved → closed`
- Issue CSP number on approval
- Filter by: date range, result, case type, barangay, operator
- Sort by any column
- Paginated table (25 per page default)
- Export filtered results to Excel or Word

#### Status Flow

```
open → [operator reviews] → for_approval (if POSITIVE)
     → [admin approves] → approved → [CSP issued] → closed
     → (if NEGATIVE) → closed
```

#### Document Number Logic

```php
// DocumentNumberService.php
public function generate(string $prefix, string $date): string
{
    // MMDDYY from $date
    $datePart = Carbon::parse($date)->format('mdY'); // e.g. 020425
    $last = CctvRequest::whereDate('received_date', $date)->count();
    $seq = str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    return "{$datePart}-{$seq}"; // e.g. 020425-0001
}
```

---

### 7.2 Module: Traffic Violations (With OVR)

**Controller:** `ViolationController` (filtered by `has_ovr = 1`)  
**Model:** `Violation`  
**Route prefix:** `/violations/with-ovr`

#### Features

- Log violation with type, vehicle, plate number, location, barangay
- Assign CTPMO enforcer name and CCTV operator
- Upload before/after photo and OVR photo
- Auto-generate doc number: `MMDDYY-####-A`
- Enter OVR / NV-series citation number
- Filter by violation type, date range, barangay, has_ovr

#### Predefined Violation Types

```
Back Ride No Helmet, Substandard Helmet, No Helmet,
Disregarding Traffic Sign (DTS), Illegal Parking,
One Way Violation, No Sticker, Illegal Truck Ban,
Trespassing, No License, Counterflow, Obstruction
```

---

### 7.3 Module: Traffic Violations (Without OVR)

**Controller:** `ViolationController` (filtered by `has_ovr = 0`)  
**Route prefix:** `/violations/without-ovr`

#### Additional Fields

- `action_taken` — free text: e.g. "Napaalis", "Napuntahan pero hindi napaalis"
- Outcome dropdown: `Resolved (Napaalis)` / `Unresolved` / `Pending`

---

### 7.4 Module: Vehicular / Emergency Accidents

**Controller:** `AccidentController`  
**Model:** `Accident`  
**Route prefix:** `/accidents`

#### Features

- Log accident with doc number format: `MMDDYY-####-MA`
- Party type: Individual / Pedestrian / Passenger
- Vehicles involved (free text)
- Location with barangay dropdown
- Photo upload + OVR photo
- Assign operator

---

### 7.5 Module: Formal Apprehensions

**Controller:** `ApprehensionController`  
**Model:** `Apprehension`  
**Route prefix:** `/apprehensions`

#### Features

- Doc number format: `MMDDYY-####-R`
- Violation type dropdown
- Plate number input with auto-format
- NV-series OVR number: `NV-XXXXXXX`
- Assign CTPMO name and CCTV operator
- Upload apprehension photo + OVR photo

---

### 7.6 Module: Waste Disposal

**Controller:** `WasteDisposalController`  
**Model:** `WasteDisposal`  
**Route prefix:** `/waste-disposal`

#### Features

- Ticket number format: `MMDDYY-####`
- Location + barangay dropdown
- Upload before/after photos
- Record action taken and CENRO coordination notes
- Log cleanup timestamp (when garbage truck arrived)
- Assign monitoring operator

---

### 7.7 Module: Electrical Incidents

**Controller:** `ElectricalController`  
**Model:** `ElectricalIncident`  
**Route prefix:** `/electrical`

#### Features

- Basic incident logging (ready for future use)
- Location + barangay dropdown
- Action taken text
- Photo upload
- Assign operator

---

### 7.8 Module: Analytics Dashboard

**Controller:** `DashboardController`  
**Route:** `/dashboard`

#### Widgets

| Widget | Description |
|--------|-------------|
| Summary Cards | Total counts per module for current month and year |
| CCTV Requests by Month | Bar chart — monthly trend, full year |
| Result Breakdown | Doughnut chart — POSITIVE vs NEGATIVE |
| Top Case Types | Horizontal bar — top 10 case categories |
| Violations by Type | Bar chart — violations per category |
| Barangay Heatmap | Sortable table — incidents per barangay |
| Operator Performance | Table — requests handled per operator |
| Recent Activity Feed | Last 20 records across all modules |

#### Filters

- Year selector (default: current year)
- Month selector (optional drill-down)
- Barangay selector

---

### 7.9 Module: Reports & Exports

**Controller:** `ReportController`  
**Route prefix:** `/reports`

#### Available Reports

| Report | Format | Scope |
|--------|--------|-------|
| CCTV Requests Summary | Excel / Word | Date range, filtered |
| Monthly Accommodation Report | Word (formatted) | Per month |
| Violations Report | Excel | Date range |
| Apprehensions Report | Excel | Date range |
| Waste Disposal Log | Excel | Date range |
| Annual Summary Report | Word | Full year |

#### Export Implementation

```php
// ReportExportService.php using PhpSpreadsheet
public function exportCctvRequests(Collection $requests): BinaryFileResponse
{
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    // ... build headers and rows
    $writer = new Xlsx($spreadsheet);
    // ... stream to response
}
```

---

## 8. API Routes

All routes use Inertia responses. Group structure:

```php
// routes/web.php

Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CCTV Requests
    Route::resource('requests', CctvRequestController::class);
    Route::patch('requests/{request}/approve', [CctvRequestController::class, 'approve'])->name('requests.approve');
    Route::patch('requests/{request}/close',   [CctvRequestController::class, 'close'])->name('requests.close');

    // Violations
    Route::resource('violations/with-ovr',    [ViolationController::class], ['as' => 'violations.ovr']);
    Route::resource('violations/without-ovr', [ViolationController::class], ['as' => 'violations.no-ovr']);

    // Accidents
    Route::resource('accidents', AccidentController::class);

    // Apprehensions
    Route::resource('apprehensions', ApprehensionController::class);

    // Waste Disposal
    Route::resource('waste-disposal', WasteDisposalController::class);

    // Electrical
    Route::resource('electrical', ElectricalController::class);

    // Reports
    Route::get('reports',                   [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/{type}',     [ReportController::class, 'export'])->name('reports.export');

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users',     UserController::class);
        Route::resource('operators', OperatorController::class);
        Route::resource('barangays', BarangayController::class);
    });

});
```

---

## 9. Vue Components

### 9.1 Layouts

```
Layouts/
├── AppLayout.vue        # Main authenticated layout: sidebar + topbar
└── AuthLayout.vue       # Login page layout
```

### 9.2 Shared Components

```
Components/
├── UI/
│   ├── AppButton.vue        # Primary, secondary, danger variants
│   ├── AppBadge.vue         # Status badges (POSITIVE, NEGATIVE, etc.)
│   ├── AppModal.vue         # Reusable modal wrapper
│   ├── AppAlert.vue         # Flash messages
│   ├── AppPagination.vue    # Inertia-aware pagination
│   ├── AppCard.vue          # Dashboard stat card
│   └── AppDropdown.vue      # Dropdown menu
├── Forms/
│   ├── TextInput.vue
│   ├── SelectInput.vue
│   ├── DateInput.vue
│   ├── TimeInput.vue
│   ├── TextareaInput.vue
│   ├── FileUpload.vue       # Photo upload with preview
│   └── FormSection.vue      # Grouped form fieldset
├── Tables/
│   ├── DataTable.vue        # Generic TanStack Table wrapper
│   ├── TableFilters.vue     # Filter bar (date range, dropdowns)
│   └── ColumnHeader.vue     # Sortable column header
└── Charts/
    ├── BarChart.vue
    ├── DoughnutChart.vue
    └── LineChart.vue
```

### 9.3 Page Components

```
Pages/
├── Auth/
│   └── Login.vue
├── Dashboard/
│   └── Index.vue            # Analytics dashboard
├── Requests/
│   ├── Index.vue            # Paginated table with filters
│   ├── Create.vue           # New request form
│   ├── Edit.vue             # Edit form
│   └── Show.vue             # Detail view + approval actions
├── Violations/
│   ├── WithOvr/
│   │   ├── Index.vue
│   │   ├── Create.vue
│   │   └── Show.vue
│   └── WithoutOvr/
│       ├── Index.vue
│       ├── Create.vue
│       └── Show.vue
├── Accidents/
│   ├── Index.vue
│   ├── Create.vue
│   └── Show.vue
├── Apprehensions/
│   ├── Index.vue
│   ├── Create.vue
│   └── Show.vue
├── WasteDisposal/
│   ├── Index.vue
│   ├── Create.vue
│   └── Show.vue
├── Electrical/
│   ├── Index.vue
│   └── Create.vue
├── Reports/
│   └── Index.vue
├── Operators/
│   ├── Index.vue
│   └── Form.vue
└── Users/
    ├── Index.vue
    └── Form.vue
```

### 9.4 Composables

```
composables/
├── useDocumentNumber.js    # Doc number formatting helper
├── useFlash.js             # Flash message handling
├── useFilters.js           # URL-synced filter state
└── usePermissions.js       # Role/permission checks in templates
```

---

## 10. Business Logic & Rules

### 10.1 Document Number Generation

All document numbers follow the pattern `MMDDYY-####` with optional suffixes:

| Module | Suffix | Example |
|--------|--------|---------|
| CCTV Requests | none | `020425-0001` |
| Violations with OVR | `-A` | `020825-0001-A` |
| Accidents | `-MA` | `040325-0001-MA` |
| Apprehensions | `-R` | `020425-0001-R` |
| Waste Disposal | none | `112625-0054` |
| Electrical | none | `010126-0001` |

The sequence (`####`) resets to `0001` each day. Generation is handled server-side in `DocumentNumberService` using a DB transaction with row-level lock to prevent duplicates.

### 10.2 CCTV Request Approval Workflow

```
State: open
  ↓ Operator reviews footage
State: for_approval  (only if result = POSITIVE)
  ↓ Admin issues CSP number and approval date
State: approved
  ↓ Admin marks as released
State: closed

Note: NEGATIVE results go directly: open → closed
```

### 10.3 Result Classification

- `POSITIVE` — Footage found, usable, and relevant to the incident
- `NEGATIVE` — No footage: camera not covering area, technical failure, pixelated, outside retention window
- `PENDING` — Under review, not yet determined

### 10.4 Photo Evidence Rules

- All photos stored in `storage/app/public/{module}/{year}/{month}/`
- Accepted formats: JPG, PNG, WEBP
- Max file size: 10 MB per photo
- Photos are NOT deletable after submission (audit trail)
- Thumbnails generated via Laravel Image intervention on upload

### 10.5 Operator Teams

Operators are assigned to one of 4 rotating teams. The system displays shift/team info but does not enforce scheduling logic in v1.

---

## 11. File & Media Management

### 11.1 Storage Configuration

```php
// config/filesystems.php
'disks' => [
    'public' => [
        'driver' => 'local',
        'root'   => storage_path('app/public'),
        'url'    => env('APP_URL').'/storage',
    ],
]
```

### 11.2 Upload Path Convention

```
storage/app/public/
├── requests/{year}/{month}/         # CCTV request photos
├── violations/{year}/{month}/       # Violation photos
├── accidents/{year}/{month}/
├── apprehensions/{year}/{month}/
├── waste-disposal/{year}/{month}/
├── electrical/{year}/{month}/
└── exports/                         # Generated reports (temp)
```

### 11.3 File Upload Validation

```php
// In FormRequest classes
'photo_before' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
'photo_after'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
'ovr_photo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
```

---

## 12. Reporting & Exports

### 12.1 Excel Export (PhpSpreadsheet)

```php
// Example: CctvRequestsExport
- Sheet title row with logo/header
- Column headers (styled, bold, colored)
- Data rows with alternating row colors
- Total row at bottom
- Auto-width columns
- Freeze top row
```

### 12.2 Word Export (PhpWord)

Used for the **Monthly Accommodation Report** which mirrors the existing document format:
- Header with city logo and report title
- Summary table per module
- Breakdown tables matching existing Excel layout
- Operator roster section

### 12.3 Report Filters

All exports respect the active filter set (date range, barangay, case type, etc.) applied on the Reports page.

---

## 13. UI/UX Guidelines

### 13.1 Color Palette (Tailwind Config)

```js
// tailwind.config.js
colors: {
  primary:  { DEFAULT: '#1F3864', ... },  // Navy blue — brand color
  accent:   { DEFAULT: '#2E75B6', ... },  // Medium blue
  success:  { DEFAULT: '#1E7145', ... },  // Green — POSITIVE
  danger:   { DEFAULT: '#C00000', ... },  // Red — NEGATIVE / delete
  warning:  { DEFAULT: '#C55A11', ... },  // Orange — pending
  surface:  { DEFAULT: '#F8FAFC', ... },  // Page background
}
```

### 13.2 Layout

- Fixed left sidebar (240px) with module navigation
- Top bar: breadcrumb + current user + logout
- Main content area: full width, padded
- Responsive: sidebar collapses to hamburger on mobile

### 13.3 Data Tables

- Pagination: 25 rows default, options: 10 / 25 / 50 / 100
- Columns: sortable by clicking header
- Filters: sticky filter bar above table
- Row actions: View · Edit (inline icon buttons)
- Status badges use color-coded pills

### 13.4 Forms

- Single-column layout on mobile, two-column grid on desktop
- All required fields marked with `*`
- Real-time validation feedback (Laravel validation errors → Inertia shared errors)
- Photo upload with immediate thumbnail preview
- Confirm dialog before any delete action

### 13.5 Flash Messages

- Success / error / warning banners appear at top of page
- Auto-dismiss after 5 seconds
- Powered by Inertia shared data: `$page.props.flash`

---

## 14. Security Requirements

### 14.1 Authentication Security

- Passwords: minimum 8 characters, hashed with bcrypt (cost factor 12)
- Failed login throttle: 5 attempts, 1-minute lockout
- Session timeout: 8 hours of inactivity
- HTTPS enforced in production via Nginx config

### 14.2 Authorization

- All routes protected by `auth` middleware
- Model Policies enforce ownership and role rules
- Admin-only routes protected by `role:admin` middleware
- No client-side role enforcement — all checks are server-side

### 14.3 Data Integrity

- All form inputs validated via Laravel FormRequest classes
- SQL injection: prevented by Eloquent ORM / parameter binding
- XSS: Vue auto-escapes all template expressions; Blade escapes by default
- CSRF: Laravel CSRF token on all POST/PUT/PATCH/DELETE requests (handled by Inertia)
- File uploads: MIME type validated server-side, stored outside web root

### 14.4 Audit Trail

- All create/update/delete actions logged via `spatie/laravel-activitylog`
- Log captures: user, action, model, changed fields, IP address, timestamp
- Audit log is read-only — no UI for deletion
- Retention: minimum 1 year

---

## 15. Testing Plan

### 15.1 Feature Tests (PHPUnit)

```
tests/Feature/
├── Auth/
│   ├── LoginTest.php
│   └── LogoutTest.php
├── CctvRequests/
│   ├── CreateRequestTest.php
│   ├── UpdateRequestTest.php
│   ├── ApproveRequestTest.php
│   └── DocumentNumberTest.php
├── Violations/
│   ├── CreateViolationWithOvrTest.php
│   └── CreateViolationWithoutOvrTest.php
├── Apprehensions/
│   └── CreateApprehensionTest.php
├── WasteDisposal/
│   └── CreateWasteDisposalTest.php
├── Reports/
│   └── ExportTest.php
└── Authorization/
    ├── AdminOnlyTest.php
    └── OperatorPermissionsTest.php
```

### 15.2 Unit Tests

```
tests/Unit/
├── DocumentNumberServiceTest.php
├── DashboardStatsServiceTest.php
└── ReportExportServiceTest.php
```

### 15.3 Manual Testing Checklist (per module)

- [ ] Create record with all fields
- [ ] Create record with only required fields
- [ ] Validation errors display correctly
- [ ] Photo uploads save and display
- [ ] Document number auto-generates correctly
- [ ] Filters return correct results
- [ ] Pagination works
- [ ] Export produces correct file
- [ ] Role restrictions enforced (try accessing as wrong role)

---

## 16. Deployment

### 16.1 Server Requirements

| Requirement | Specification |
|-------------|--------------|
| OS | Ubuntu 22.04 LTS |
| Web Server | Nginx 1.24+ |
| PHP | 8.3 + php-fpm |
| PHP Extensions | pdo_mysql, mbstring, gd, fileinfo, zip, xml, curl |
| MySQL | 8.0+ |
| Node.js | 20 LTS (build only) |
| Composer | 2.7+ |
| Storage | Minimum 20 GB |
| RAM | Minimum 2 GB |

### 16.2 Environment Variables (.env)

```env
APP_NAME="CCTV-MES Navotas"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cctv.navotas.gov.ph

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cctv_mes
DB_USERNAME=cctv_user
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
SESSION_LIFETIME=480

FILESYSTEM_DISK=public

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_FROM_ADDRESS=cctv@navotas.gov.ph
```

### 16.3 Nginx Configuration

```nginx
server {
    listen 80;
    server_name cctv.navotas.gov.ph;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    server_name cctv.navotas.gov.ph;
    root /var/www/cctv-mes/public;
    index index.php;

    ssl_certificate     /etc/ssl/certs/cctv.crt;
    ssl_certificate_key /etc/ssl/private/cctv.key;

    client_max_body_size 15M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 16.4 Deployment Commands

```bash
# Initial setup
git clone <repo> /var/www/cctv-mes
cd /var/www/cctv-mes
composer install --optimize-autoloader --no-dev
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

# Update deployment
git pull origin main
composer install --optimize-autoloader --no-dev
npm ci && npm run build
php artisan migrate
php artisan optimize
```

### 16.5 Backups

- **Database:** Automated daily MySQL dump via cron (`mysqldump`) → stored to `/backups/db/`
- **Storage files:** Weekly `rsync` of `storage/app/public/` to backup location
- **Retention:** 30 days rolling

---

## 17. Development Phases

### Phase 1 — Foundation (Weeks 1–2)

- [ ] Laravel 12 project setup with Breeze + Inertia + Vue
- [ ] Tailwind configuration with custom color palette
- [ ] Database migrations for all 9 tables
- [ ] Seeders: barangays (18), operators, default admin user
- [ ] Authentication: login, logout, session management
- [ ] Role setup via spatie/laravel-permission
- [ ] AppLayout.vue with sidebar navigation
- [ ] Shared components: Button, Badge, Card, Modal, Alert

### Phase 2 — Core Modules (Weeks 3–5)

- [ ] **CCTV Requests** module (full CRUD + approval workflow + document numbering)
- [ ] **Violations with OVR** module (CRUD + photo upload)
- [ ] **Violations without OVR** module (CRUD + action tracking)
- [ ] DataTable component with sorting, filtering, pagination
- [ ] FileUpload component with preview
- [ ] FormRequest validation classes for all modules

### Phase 3 — Remaining Modules (Weeks 6–7)

- [ ] **Accidents** module
- [ ] **Apprehensions** module
- [ ] **Waste Disposal** module
- [ ] **Electrical Incidents** module
- [ ] Activity logging via spatie/laravel-activitylog

### Phase 4 — Analytics & Reports (Week 8)

- [ ] Dashboard with all chart widgets
- [ ] DashboardStatsService with query optimization
- [ ] Excel export for all modules (PhpSpreadsheet)
- [ ] Word export for Monthly Accommodation Report
- [ ] Reports index page with export controls

### Phase 5 — Admin & Hardening (Week 9)

- [ ] User management (admin only)
- [ ] Operator management
- [ ] Barangay management
- [ ] Audit log viewer
- [ ] Form validation review pass
- [ ] Authorization policy review
- [ ] Security hardening (.env, headers, rate limiting)

### Phase 6 — Testing & Launch (Week 10)

- [ ] Feature test suite (PHPUnit)
- [ ] Manual testing against all checklist items
- [ ] UAT with CCTV Division staff
- [ ] Bug fix sprint
- [ ] Production server setup
- [ ] Data migration from existing Excel files
- [ ] Go-live and operator training

---

## Appendix A: Predefined Dropdown Values

### Case Types (CCTV Requests)

```
Theft, Robbery / Hold-up, Physical Injury, Vehicular Accident,
Hit and Run, Missing / Lost Item, Missing Person, Missing Animal,
Damage to Property, Malicious Mischief, Estafa, Carnapping,
Scandal, Stabbing Incident, Road Rage, Criminal Case,
Illegal Parking / Obstruction, Traffic Violation, Other
```

### Violation Types

```
Back Ride No Helmet, Substandard Helmet, No Helmet,
No Helmet and No License, Disregarding Traffic Sign (DTS),
Illegal Parking, Double Parking, One Way Violation,
Counterflow, Obstruction, No Sticker, Expired Sticker,
No License, Illegal Truck Ban, Illegal Passenger Boarding,
No Entry, Trespassing, Reckless Driving, Unattended Vehicle,
Illegal Vendor, Other
```

### Vehicle Types

```
Single Motor, Private Vehicle (Car), Private Vehicle (SUV/Van),
Tricycle, E-Trike, Pedicab, L300 / Multicab, Truck, PUV / Bus,
Bicycle, E-Bike, Other
```

---

## Appendix B: Naming Conventions

| Context | Convention | Example |
|---------|------------|---------|
| PHP Classes | PascalCase | `CctvRequestController` |
| PHP Methods | camelCase | `generateDocNumber()` |
| Database Tables | snake_case, plural | `cctv_requests` |
| Database Columns | snake_case | `doc_number`, `barangay_id` |
| Vue Components | PascalCase | `DataTable.vue`, `AppButton.vue` |
| Vue Composables | camelCase with `use` prefix | `useFilters.js` |
| Routes | kebab-case | `/waste-disposal`, `/with-ovr` |
| Route Names | dot-notation | `requests.index`, `requests.approve` |
| Blade Views | kebab-case | `app.blade.php` |
| CSS Classes | Tailwind utilities only | `bg-primary text-white` |

---

*End of Document — CCTV-MES Development Specification v1.0*  
*Navotas City CCTV Monitoring & Operations Division · March 2026*
