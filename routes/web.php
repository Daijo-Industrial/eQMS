<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ControlPlanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DfmeaController;
use App\Http\Controllers\DrawingController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\PfmeaController;
use App\Http\Controllers\PpapPackageController;
use App\Http\Controllers\ProcessFlowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WorkInstructionController;
use Illuminate\Support\Facades\Route;

// Auth routes are already set up by Breeze
require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/', function () { return redirect()->route('dashboard'); });

    // Parts
    Route::resource('parts', PartController::class);
    
    // Drawings
    Route::resource('drawings', DrawingController::class);
    Route::get('drawings/{drawing}/revisions/create', [DrawingController::class, 'addRevision'])->name('drawings.revisions.create');
    Route::post('drawings/{drawing}/revisions', [DrawingController::class, 'storeRevision'])->name('drawings.revisions.store');
    
    // DFMEA
    Route::resource('dfmea', DfmeaController::class);
    Route::get('dfmea/{dfmea}/revisions/create', [DfmeaController::class, 'addRevision'])->name('dfmea.revisions.create');
    Route::post('dfmea/{dfmea}/revisions', [DfmeaController::class, 'storeRevision'])->name('dfmea.revisions.store');
    
    // PFMEA
    Route::resource('pfmea', PfmeaController::class);
    Route::get('pfmea/{pfmea}/revisions/create', [PfmeaController::class, 'addRevision'])->name('pfmea.revisions.create');
    Route::post('pfmea/{pfmea}/revisions', [PfmeaController::class, 'storeRevision'])->name('pfmea.revisions.store');
    
    // Process Flows
    Route::resource('process-flows', ProcessFlowController::class);
    
    // Control Plans
    Route::resource('control-plans', ControlPlanController::class);
    
    // Work Instructions
    Route::resource('work-instructions', WorkInstructionController::class);
    Route::post('work-instructions/{work_instruction}/lock', [WorkInstructionController::class, 'lock'])->name('work-instructions.lock');
    Route::post('work-instructions/{work_instruction}/unlock', [WorkInstructionController::class, 'unlock'])->name('work-instructions.unlock');
    
    // PPAP
    Route::resource('ppap', PpapPackageController::class);
    Route::get('ppap/{ppap}/elements', [PpapPackageController::class, 'manageElements'])->name('ppap.elements');
    Route::put('ppap/{ppap}/elements/{element}', [PpapPackageController::class, 'updateElement'])->name('ppap.elements.update');
    Route::post('ppap/{ppap}/submit', [PpapPackageController::class, 'submitPackage'])->name('ppap.submit');
    
    // Suppliers
    Route::resource('suppliers', SupplierController::class);
    
    // Change Requests
    Route::resource('change-requests', ChangeRequestController::class);
    Route::post('change-requests/{change_request}/resolve', [ChangeRequestController::class, 'resolve'])->name('change-requests.resolve');
    
    // Approvals
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');
    Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    
    // Audit Log
    Route::get('audit-log', [AuditController::class, 'index'])->name('audit.index');
    Route::get('audit-log/{audit}', [AuditController::class, 'show'])->name('audit.show');
    
    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['destroy']);
    });
    
    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
