<?php

use App\Http\Controllers\AccidentController;
use App\Http\Controllers\ApprehensionController;
use App\Http\Controllers\CctvRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ElectricalIncidentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TestPhotoUploadController;
use App\Http\Controllers\ViolationController;
use App\Http\Controllers\WasteDisposalController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
    Route::post('incidents', [IncidentController::class, 'store'])->name('incidents.store');

    Route::get('cctv-requests', [CctvRequestController::class, 'index'])->name('cctv-requests.index');
    Route::get('cctv-requests/export', [CctvRequestController::class, 'export'])->name('cctv-requests.export');
    Route::post('cctv-requests', [CctvRequestController::class, 'store'])->name('cctv-requests.store');
    Route::put('cctv-requests/{cctvRequest}', [CctvRequestController::class, 'update'])->name('cctv-requests.update');
    Route::patch('cctv-requests/{cctvRequest}/submit', [CctvRequestController::class, 'submitForApproval'])->name('cctv-requests.submit');
    Route::patch('cctv-requests/{cctvRequest}/close', [CctvRequestController::class, 'close'])->name('cctv-requests.close');

    Route::get('violations', [ViolationController::class, 'index'])->name('violations.index');
    Route::get('violations/export/with-ovr', [ViolationController::class, 'exportWithOvr'])->name('violations.export.with-ovr');
    Route::get('violations/export/no-ovr', [ViolationController::class, 'exportNoOvr'])->name('violations.export.no-ovr');
    Route::put('violations/{violation}', [ViolationController::class, 'update'])->name('violations.update');
    Route::get('accidents', [AccidentController::class, 'index'])->name('accidents.index');
    Route::get('accidents/export', [AccidentController::class, 'export'])->name('accidents.export');
    Route::put('accidents/{accident}', [AccidentController::class, 'update'])->name('accidents.update');
    Route::get('apprehensions', [ApprehensionController::class, 'index'])->name('apprehensions.index');
    Route::get('apprehensions/export', [ApprehensionController::class, 'export'])->name('apprehensions.export');
    Route::put('apprehensions/{apprehension}', [ApprehensionController::class, 'update'])->name('apprehensions.update');
    Route::get('waste-disposals', [WasteDisposalController::class, 'index'])->name('waste-disposals.index');
    Route::get('waste-disposals/export', [WasteDisposalController::class, 'export'])->name('waste-disposals.export');
    Route::put('waste-disposals/{wasteDisposal}', [WasteDisposalController::class, 'update'])->name('waste-disposals.update');
    Route::get('electrical-incidents', [ElectricalIncidentController::class, 'index'])->name('electrical-incidents.index');
    Route::get('electrical-incidents/export', [ElectricalIncidentController::class, 'export'])->name('electrical-incidents.export');
    Route::put('electrical-incidents/{electricalIncident}', [ElectricalIncidentController::class, 'update'])->name('electrical-incidents.update');
    Route::middleware(['role:admin|operator'])->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/cctv-requests', [ReportController::class, 'cctvRequests'])->name('reports.cctv-requests');
        Route::get('reports/violations', [ReportController::class, 'violations'])->name('reports.violations');
        Route::get('reports/apprehensions', [ReportController::class, 'apprehensions'])->name('reports.apprehensions');
        Route::get('reports/waste-disposal', [ReportController::class, 'wasteDisposal'])->name('reports.waste-disposal');
        Route::get('reports/electrical-incidents', [ReportController::class, 'electricalIncidents'])->name('reports.electrical-incidents');
        Route::get('reports/monthly-accommodation', [ReportController::class, 'monthlyAccommodation'])->name('reports.monthly-accommodation');
        Route::get('reports/annual-summary', [ReportController::class, 'annualSummary'])->name('reports.annual-summary');
    });

    Route::middleware(['role:admin'])->group(function () {
        Route::patch('cctv-requests/{cctvRequest}/approve', [CctvRequestController::class, 'approve'])->name('cctv-requests.approve');

        Route::inertia('admin/users', 'modules/ComingSoon', ['moduleName' => 'User Management'])->name('admin.users.index');
        Route::inertia('admin/operators', 'modules/ComingSoon', ['moduleName' => 'Operator Management'])->name('admin.operators.index');
        Route::inertia('admin/barangays', 'modules/ComingSoon', ['moduleName' => 'Barangay Management'])->name('admin.barangays.index');
        Route::inertia('admin/audit-log', 'modules/ComingSoon', ['moduleName' => 'Audit Log'])->name('admin.audit-log.index');
    });
});

if (app()->environment('testing')) {
    Route::post('/test/photo-upload', [TestPhotoUploadController::class, 'store'])->name('test.photo-upload');
}

require __DIR__.'/settings.php';
