<?php

use App\Http\Controllers\TestPhotoUploadController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::inertia('cctv-requests', 'modules/ComingSoon', ['moduleName' => 'CCTV Footage Requests'])->name('cctv-requests.index');
    Route::inertia('violations', 'modules/ComingSoon', ['moduleName' => 'Traffic Violations'])->name('violations.index');
    Route::inertia('accidents', 'modules/ComingSoon', ['moduleName' => 'Vehicular / Emergency Accidents'])->name('accidents.index');
    Route::inertia('apprehensions', 'modules/ComingSoon', ['moduleName' => 'Formal Apprehensions'])->name('apprehensions.index');
    Route::inertia('waste-disposals', 'modules/ComingSoon', ['moduleName' => 'Waste Disposal'])->name('waste-disposals.index');
    Route::inertia('electrical-incidents', 'modules/ComingSoon', ['moduleName' => 'Electrical Incidents'])->name('electrical-incidents.index');
    Route::inertia('reports', 'modules/ComingSoon', ['moduleName' => 'Reports & Export'])->name('reports.index');

    Route::middleware(['role:admin'])->group(function () {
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
