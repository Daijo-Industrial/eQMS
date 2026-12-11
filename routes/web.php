<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ControlPlanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DfmeaController;
use App\Http\Controllers\DrawingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\PfmeaController;
use App\Http\Controllers\PpapPackageController;
use App\Http\Controllers\ProcessFlowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierSubmissionController;
use App\Http\Controllers\WorkInstructionController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\WorkflowStepController;
use Illuminate\Support\Facades\Route;

// Auth routes are already set up by Breeze
require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard, Guidebook & Global Search
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/guidebook', [App\Http\Controllers\GuidebookController::class, 'index'])->name('guidebook.index');
    Route::get('/search', [App\Http\Controllers\GlobalSearchController::class, 'index'])->name('search');
    Route::get('/', function () { return redirect()->route('dashboard'); });

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Parts
    Route::resource('parts', PartController::class);
    Route::post('parts/{part}/request-approval', [PartController::class, 'requestApproval'])->name('parts.request-approval');
    Route::post('parts/{part}/reopen', [PartController::class, 'reopen'])->name('parts.reopen');
    Route::post('parts/{part}/revisions', [PartController::class, 'storeRevision'])->name('parts.revisions.store')->middleware('role:admin,engineering,quality_engineer');
    Route::post('part-revisions/{partRevision}/submit', [PartController::class, 'submitRevision'])->name('part-revisions.submit')->middleware('role:admin,engineering,quality_engineer');
    Route::post('part-revisions/{partRevision}/release', [PartController::class, 'releaseRevision'])->name('part-revisions.release')->middleware('role:admin,quality_engineer');
    Route::get('part-revisions/{partRevision}/compare/{otherRevision}', [PartController::class, 'compareRevisions'])->name('part-revisions.compare');
    Route::get('parts/{part}/traceability', [PartController::class, 'traceability'])->name('parts.traceability');
    Route::middleware('role:admin,engineering,quality_engineer')->group(function () {
        Route::post('parts/{part}/revisions/{partRevision}/bom', [App\Http\Controllers\PartBomController::class, 'store'])->name('parts.bom.store');
        Route::patch('parts/{part}/revisions/{partRevision}/bom/{bomItem}', [App\Http\Controllers\PartBomController::class, 'update'])->name('parts.bom.update');
        Route::delete('parts/{part}/revisions/{partRevision}/bom/{bomItem}', [App\Http\Controllers\PartBomController::class, 'destroy'])->name('parts.bom.destroy');
    });
    
    // Engineering Routes (Drawings, DFMEA, Change Requests)
    Route::middleware('role:admin,engineering,quality_engineer')->group(function () {
        Route::resource('drawings', DrawingController::class);
        Route::post('drawings/{drawing}/request-approval', [DrawingController::class, 'requestApproval'])->name('drawings.request-approval');
        Route::post('drawings/{drawing}/reopen', [DrawingController::class, 'reopen'])->name('drawings.reopen');
        Route::get('drawings/{drawing}/revisions/create', [DrawingController::class, 'addRevision'])->name('drawings.revisions.create');
        Route::post('drawings/{drawing}/revisions', [DrawingController::class, 'storeRevision'])->name('drawings.revisions.store');
        Route::post('drawings/{drawing}/update-draft-file', [DrawingController::class, 'updateDraftFile'])->name('drawings.update-draft-file');
        Route::get('drawings/revisions/{revision}/download', [DrawingController::class, 'downloadRevision'])->name('drawings.revisions.download');
        Route::get('drawings/revisions/{revision}/preview', [DrawingController::class, 'previewRevision'])->name('drawings.revisions.preview');
        Route::post('drawings/{drawing}/characteristics', [App\Http\Controllers\DrawingCharacteristicController::class, 'store'])->name('drawings.characteristics.store');
        Route::put('drawings/{drawing}/characteristics/{characteristic}', [App\Http\Controllers\DrawingCharacteristicController::class, 'update'])->name('drawings.characteristics.update');
        Route::delete('drawings/{drawing}/characteristics/{characteristic}', [App\Http\Controllers\DrawingCharacteristicController::class, 'destroy'])->name('drawings.characteristics.destroy');
        
        Route::resource('dfmea', DfmeaController::class);
        Route::post('dfmea/{dfmea}/request-approval', [DfmeaController::class, 'requestApproval'])->name('dfmea.request-approval');
        Route::get('dfmea/{dfmea}/revisions/create', [DfmeaController::class, 'addRevision'])->name('dfmea.revisions.create');
        Route::post('dfmea/{dfmea}/revisions', [DfmeaController::class, 'storeRevision'])->name('dfmea.revisions.store');
        
        Route::get('change-requests/logbook', [ChangeRequestController::class, 'logbook'])->name('change-requests.logbook');
        Route::post('change-requests/import-logbook', [ChangeRequestController::class, 'importLogbook'])->name('change-requests.import-logbook');
        Route::get('change-requests/export-logbook', [ChangeRequestController::class, 'exportLogbook'])->name('change-requests.export-logbook');
        Route::resource('change-requests', ChangeRequestController::class);
        Route::post('change-requests/{change_request}/resolve', [ChangeRequestController::class, 'resolve'])->name('change-requests.resolve');
    });
    
    // Quality & Manufacturing Routes (PFMEA, Process Flows, Control Plans, Work Instructions)
    Route::middleware('role:admin,quality_engineer')->group(function () {
        Route::post('review-flags/acknowledge', [App\Http\Controllers\ReviewFlagController::class, 'acknowledge'])->name('review-flags.acknowledge');
    });

    Route::middleware('role:admin,quality_engineer,engineering,production')->group(function () {
        Route::resource('pfmea', PfmeaController::class);
        Route::post('pfmea/{pfmea}/request-approval', [PfmeaController::class, 'requestApproval'])->name('pfmea.request-approval');
        Route::post('pfmea/{pfmea}/reopen', [PfmeaController::class, 'reopen'])->name('pfmea.reopen');
        Route::get('pfmea/{pfmea}/revisions/create', [PfmeaController::class, 'addRevision'])->name('pfmea.revisions.create');
        Route::post('pfmea/{pfmea}/revisions', [PfmeaController::class, 'storeRevision'])->name('pfmea.revisions.store');
        
        Route::resource('process-flows', ProcessFlowController::class);
        Route::post('process-flows/{processFlow}/request-approval', [ProcessFlowController::class, 'requestApproval'])->name('process-flows.request-approval');
        Route::post('process-flows/{processFlow}/reopen', [ProcessFlowController::class, 'reopen'])->name('process-flows.reopen');
        Route::post('process-flows/{processFlow}/steps', [ProcessFlowController::class, 'addStep'])->name('process-flows.steps.store');
        
        Route::resource('control-plans', ControlPlanController::class);
        Route::post('control-plans/{controlPlan}/request-approval', [ControlPlanController::class, 'requestApproval'])->name('control-plans.request-approval');
        Route::post('control-plans/{controlPlan}/reopen', [ControlPlanController::class, 'reopen'])->name('control-plans.reopen');
        Route::post('control-plans/{controlPlan}/items', [ControlPlanController::class, 'addItem'])->name('control-plans.items.store');
        
        Route::resource('work-instructions', WorkInstructionController::class);
        Route::post('work-instructions/{workInstruction}/steps', [WorkInstructionController::class, 'addStep'])->name('work-instructions.steps.store');
        Route::post('work-instructions/{work_instruction}/lock', [WorkInstructionController::class, 'lock'])->name('work-instructions.lock');
        Route::post('work-instructions/{work_instruction}/unlock', [WorkInstructionController::class, 'unlock'])->name('work-instructions.unlock');
    });
    
    // PPAP & Supplier Submissions (Accessible by Suppliers)
    Route::middleware('role:admin,quality_engineer,supplier,engineering')->group(function () {
        Route::resource('ppap', PpapPackageController::class);
        Route::get('ppap/{ppap}/elements', [PpapPackageController::class, 'manageElements'])->name('ppap.elements');
        Route::get('ppap/elements/{element}/preview', [PpapPackageController::class, 'previewElementFile'])->name('ppap.elements.preview');
        Route::get('ppap/element-files/{file}/preview', [PpapPackageController::class, 'previewVaultAttachmentFile'])->name('ppap.element-files.preview');
        Route::get('ppap/element-files/{file}/download', [PpapPackageController::class, 'downloadElementFile'])->name('ppap.element-files.download');
        Route::put('ppap/element-files/{file}', [PpapPackageController::class, 'updateElementFile'])->name('ppap.element-files.update');
        Route::post('ppap/element-files/{file}/audit', [PpapPackageController::class, 'auditElementFile'])->name('ppap.element-files.audit');
        Route::put('ppap/{ppap}/elements/{element}', [PpapPackageController::class, 'updateElement'])->name('ppap.elements.update');
        Route::delete('ppap/element-files/{file}', [PpapPackageController::class, 'deleteElementFile'])->name('ppap.element-files.destroy');
        Route::post('ppap/{ppap}/batch-vault', [PpapPackageController::class, 'batchVaultElements'])->name('ppap.batch-vault');
        Route::post('ppap/{ppap}/submit', [PpapPackageController::class, 'submitPackage'])->name('ppap.submit');
        Route::post('ppap/{ppap}/sync-csr', [PpapPackageController::class, 'syncCsr'])->name('ppap.sync-csr')->middleware('role:admin,quality_engineer,engineering');
        
        Route::resource('supplier-submissions', SupplierSubmissionController::class);
        Route::post('supplier-submissions/{submission}/status', [SupplierSubmissionController::class, 'updateStatus'])->name('supplier-submissions.status');
    });

    // Supplier & Customer Master Directory Management (Internal Roles Only)
    Route::middleware('role:admin,quality_engineer,engineering')->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::resource('customers', App\Http\Controllers\CustomerController::class);
        Route::post('customers/{customer}/ppap-config', [App\Http\Controllers\CustomerController::class, 'updatePpapConfig'])->name('customers.ppap-config');
    });
    
    // Approvals
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');
    Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    
    // Audit Log (Internal Roles Only)
    Route::middleware('role:admin,engineering,quality_engineer')->group(function () {
        Route::get('audit-log', [AuditController::class, 'index'])->name('audit.index');
        Route::get('audit-log/{audit}', [AuditController::class, 'show'])->name('audit.show');
    });
    
    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['destroy']);
        Route::put('users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password.update');

        // Parts trash management
        Route::get('parts/trash',               [PartController::class, 'trash'])  ->name('parts.trash');
        Route::post('parts/{id}/restore',        [PartController::class, 'restore'])->name('parts.restore');
        Route::delete('parts/{id}/purge',        [PartController::class, 'purge'])  ->name('parts.purge');

        // Workflows
        Route::resource('workflows', WorkflowController::class);
        Route::post('workflows/{workflow}/steps', [WorkflowStepController::class, 'store'])->name('workflows.steps.store');
        Route::delete('workflows/{workflow}/steps/{step}', [WorkflowStepController::class, 'destroy'])->name('workflows.steps.destroy');
    });
    
    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
