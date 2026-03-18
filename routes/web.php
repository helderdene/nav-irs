<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentListingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TestPhotoUploadController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('track', [TrackController::class, 'show'])->name('track.show');
Route::post('track', [TrackController::class, 'lookup'])
    ->name('track.lookup')
    ->middleware('throttle:track-lookup');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware(['role:admin|operator|enforcer'])->group(function () {
        Route::get('incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
        Route::post('incidents/dynamic', [IncidentController::class, 'storeDynamic'])->name('incidents.store-dynamic');
    });

    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/export', [TicketController::class, 'export'])->name('tickets.export');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::patch('tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::patch('tickets/{ticket}/transition', [TicketController::class, 'transition'])->name('tickets.transition');
    Route::post('tickets/{ticket}/send-sms', [TicketController::class, 'sendSms'])->name('tickets.send-sms');

    // Dynamic incident listing routes (must come after /incidents/create to avoid slug conflict)
    Route::get('incidents/{incidentType:slug}/{incident}', [IncidentListingController::class, 'show'])->name('incidents.listing.show');
    Route::get('incidents/{incidentType:slug}', [IncidentListingController::class, 'index'])->name('incidents.listing');
    Route::post('incidents/{incident}/create-ticket', [IncidentListingController::class, 'createTicket'])->name('incidents.create-ticket')->middleware('role:admin');
    Route::delete('incidents/{incident}', [IncidentListingController::class, 'destroy'])->name('incidents.destroy')->middleware('role:admin');
    Route::middleware(['role:admin|operator|viewer'])->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/monthly-accommodation', [ReportController::class, 'monthlyAccommodation'])->name('reports.monthly-accommodation');
        Route::get('reports/annual-summary', [ReportController::class, 'annualSummary'])->name('reports.annual-summary');
        Route::get('reports/{incidentType:slug}/export', [ReportController::class, 'export'])->name('reports.type-export');
    });

    Route::middleware(['role:admin'])->group(function () {
        Route::get('admin/users', [Admin\UserController::class, 'index'])->name('admin.users.index');
        Route::post('admin/users', [Admin\UserController::class, 'store'])->name('admin.users.store');
        Route::put('admin/users/{user}', [Admin\UserController::class, 'update'])->name('admin.users.update');
        Route::delete('admin/users/{user}', [Admin\UserController::class, 'destroy'])->name('admin.users.destroy');

        Route::get('admin/operators', [Admin\OperatorController::class, 'index'])->name('admin.operators.index');
        Route::post('admin/operators', [Admin\OperatorController::class, 'store'])->name('admin.operators.store');
        Route::put('admin/operators/{operator}', [Admin\OperatorController::class, 'update'])->name('admin.operators.update');
        Route::delete('admin/operators/{operator}', [Admin\OperatorController::class, 'destroy'])->name('admin.operators.destroy');

        Route::get('admin/barangays', [Admin\BarangayController::class, 'index'])->name('admin.barangays.index');
        Route::post('admin/barangays', [Admin\BarangayController::class, 'store'])->name('admin.barangays.store');
        Route::put('admin/barangays/{barangay}', [Admin\BarangayController::class, 'update'])->name('admin.barangays.update');
        Route::delete('admin/barangays/{barangay}', [Admin\BarangayController::class, 'destroy'])->name('admin.barangays.destroy');

        Route::get('admin/departments', [Admin\DepartmentController::class, 'index'])->name('admin.departments.index');
        Route::post('admin/departments', [Admin\DepartmentController::class, 'store'])->name('admin.departments.store');
        Route::put('admin/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('admin.departments.update');

        Route::get('admin/audit-log', [Admin\AuditLogController::class, 'index'])->name('admin.audit-log.index');

        // Incident category routes
        Route::get('admin/incident-types', [Admin\IncidentCategoryController::class, 'index'])->name('admin.incident-types.index');
        Route::post('admin/categories', [Admin\IncidentCategoryController::class, 'store'])->name('admin.categories.store');
        Route::patch('admin/categories/reorder', [Admin\IncidentCategoryController::class, 'reorder'])->name('admin.categories.reorder');
        Route::put('admin/categories/{category}', [Admin\IncidentCategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('admin/categories/{category}', [Admin\IncidentCategoryController::class, 'destroy'])->name('admin.categories.destroy');

        // Incident type routes
        Route::post('admin/incident-types', [Admin\IncidentTypeController::class, 'store'])->name('admin.incident-types.store');
        Route::patch('admin/incident-types/reorder', [Admin\IncidentTypeController::class, 'reorder'])->name('admin.incident-types.reorder');
        Route::put('admin/incident-types/{incidentType}', [Admin\IncidentTypeController::class, 'update'])->name('admin.incident-types.update');
        Route::patch('admin/incident-types/{incidentType}/toggle-active', [Admin\IncidentTypeController::class, 'toggleActive'])->name('admin.incident-types.toggle-active');
        Route::post('admin/incident-types/{incidentType}/clone', [Admin\IncidentTypeController::class, 'clone'])->name('admin.incident-types.clone');
        Route::get('admin/incident-types/{incidentType}/fields', [Admin\IncidentTypeController::class, 'fields'])->name('admin.incident-types.fields');
        Route::patch('admin/incident-types/{incidentType}/field-schema', [Admin\IncidentTypeController::class, 'updateFieldSchema'])->name('admin.incident-types.update-field-schema');
    });
});

if (app()->environment('testing')) {
    Route::post('/test/photo-upload', [TestPhotoUploadController::class, 'store'])->name('test.photo-upload');
}

require __DIR__.'/settings.php';
