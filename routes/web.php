<?php

use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\SalesExecutiveController;
use App\Http\Controllers\ViewerController;
use App\Http\Controllers\PiutangManagerController;
use App\Http\Controllers\DirekturController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalSsoController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ------------------------
// AUTH
// ------------------------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/sso/portal', [PortalSsoController::class, 'redirectToPortal'])->name('sso.portal');
Route::get('/sso/login', [PortalSsoController::class, 'redirectToPortal'])->name('sso.login');
Route::get('/sso/portal/callback', [PortalSsoController::class, 'callback'])->name('sso.portal.callback');
Route::get('/sso/open-plafon', [AuthController::class, 'ssoOpenPlafon'])->name('sso.open-plafon');
Route::get('/sso/dashboard', [AuthController::class, 'ssoDashboard'])->name('sso.dashboard');

Route::middleware(['auth'])->group(function () {

    // ------------------------
    // SESSION PING (KEEP-ALIVE)
    // ------------------------
    Route::get('/session/ping', function () {
        return response()->json(['status' => 'active', 'timestamp' => now()->timestamp]);
    })->name('session.ping');

    // ------------------------
    // PROFILE MANAGEMENT
    // ------------------------
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    
    // ------------------------
    // HOME REDIRECT BASED ON ROLE
    // ------------------------
    Route::get('/', function () {
        $role = Auth::user()->role;

        return match($role) {
            'sales' => redirect()->route('submissions.index'),
            'sales_executive' => redirect()->route('sales-executive.index'),
            'viewer' => redirect()->route('viewer.index'),
            'piutang_manager' => redirect()->route('piutang-manager.index'),
            'approver3' => redirect()->route('approvals.level3'),
            'approver4' => redirect()->route('approvals.level4'),
            'approver5' => redirect()->route('approvals.level5'),
            'approver6' => redirect()->route('approvals.level6'),
            'direktur' => redirect()->route('direktur.index'),
            default => redirect()->route('approvals.index'),
        };
    })->name('home');

    // ------------------------
    // SALES
    // ------------------------
    Route::middleware(['role:sales'])->group(function () {
        Route::get('submissions/search-nama', [SubmissionController::class, 'searchNama'])->name('submissions.search-nama');
        Route::resource('submissions', SubmissionController::class);
        Route::get('/submissions/customer/{customer}/create-rubah-plafon',
            [SubmissionController::class, 'createRubahPlafon']
        )->name('submissions.create-rubah-plafon');
        Route::get('/submissions/customer/{customer}/create-open-plafon',
            [SubmissionController::class, 'createOpenPlafon']
        )->name('submissions.create-open-plafon');
        Route::get('/submissions/approved-customers',
            [SubmissionController::class, 'getApprovedCustomers']
        )->name('submissions.approved-customers');
    });

    // ------------------------
    // APPROVERS (ALL LEVELS)
    // ------------------------
    Route::middleware(['role:approver1,approver2,approver3,approver4,approver5,approver6'])->group(function () {
        // Browser notifications untuk pengajuan yang sedang menunggu approval user login
        Route::get('/approvals/notifications/pending', [ApprovalController::class, 'pendingNotifications'])
            ->name('approvals.notifications.pending');

        // General approval index (untuk Level 1 & 2)
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        
        // Process approval (semua level)
        Route::post('/approvals/{submission}/process', [ApprovalController::class, 'process'])->name('approvals.process');
        
        // Tolak & Ganti Komitmen Pembayaran (Level 2 / TC & Level 4 / Kadep)
        Route::post('/approvals/{submission}/reject-komitmen', [ApprovalController::class, 'rejectKomitmen'])
            ->name('approvals.reject-komitmen')
            ->middleware('role:approver2,approver4');
        
        // Level 3 Dashboard
        Route::get('/approvals/level3', [ApprovalController::class, 'level3'])
            ->name('approvals.level3')
            ->middleware('role:approver3');
        
        // Level 3 Export
        Route::get('/approvals/level3/export', [ApprovalController::class, 'exportLevel3'])
            ->name('approvals.level3.export')
            ->middleware('role:approver3,approver4');
            
        // Rekap SC Export
        Route::get('/approvals/export-rekap-sc', [ApprovalController::class, 'exportRekapSc'])
            ->name('approvals.export.rekap-sc')
            ->middleware('role:approver3,approver4');
            
        // Import Piutang (Khusus Approver Level 3)
        Route::get('/approvals/level3/import-piutang', [ApprovalController::class, 'showImportPiutang'])
            ->name('approvals.level3.import-piutang');
        Route::post('/approvals/level3/import-piutang', [ApprovalController::class, 'processImportPiutang'])
            ->name('approvals.level3.import-piutang.process');
        
        // Route untuk history approval (Level 1 & 2)
        Route::get('/approvals/history', [ApprovalController::class, 'history'])
            ->name('approvals.history');
        
        // Level 4 Dashboard
        Route::get('/approvals/level4', [ApprovalController::class, 'level4'])
            ->name('approvals.level4')
            ->middleware('role:approver4');
        
        // Level 5 Dashboard
        Route::get('/approvals/level5', [ApprovalController::class, 'level5'])
            ->name('approvals.level5')
            ->middleware('role:approver5');
        
        // Level 6 Dashboard
        Route::get('/approvals/level6', [ApprovalController::class, 'level6'])
            ->name('approvals.level6')
            ->middleware('role:approver6');
    });

    // Kembalikan ke level sebelumnya / Batalkan approval (semua level approver & viewer)
    Route::post('/approvals/{submission}/return-to-previous', [ApprovalController::class, 'returnToPrevious'])
        ->name('approvals.return-to-previous')
        ->middleware('role:approver1,approver2,approver3,approver4,approver5,approver6,viewer');

    // ------------------------
    // VIEWER
    // ------------------------
    Route::middleware(['role:viewer'])->group(function () {
        Route::get('/viewer', [ViewerController::class, 'index'])->name('viewer.index');
        Route::get('/viewer/{submission}', [ViewerController::class, 'show'])->name('viewer.show');
        Route::post('/viewer/{submission}/done', [ViewerController::class, 'markDone'])->name('viewer.done');
        Route::post('/viewer/import', [ViewerController::class, 'import'])->name('viewer.import');
    });

    // Route untuk Piutang Manager
    Route::middleware(['auth', 'role:piutang_manager'])->prefix('piutang-manager')->name('piutang-manager.')->group(function () {
        Route::get('/', [PiutangManagerController::class, 'index'])->name('index');
        Route::get('/export', [PiutangManagerController::class, 'export'])->name('export');
        Route::get('/customer/{customer}', [PiutangManagerController::class, 'show'])->name('show');
        Route::get('/import-piutang', [PiutangManagerController::class, 'showImportPiutang'])->name('import-piutang');
        Route::post('/import-piutang', [PiutangManagerController::class, 'processImportPiutang'])->name('import-piutang.process');
    });

    // Route untuk Sales Executive (SE)
    Route::middleware(['role:sales_executive'])->prefix('sales-executive')->name('sales-executive.')->group(function () {
        Route::get('/', [SalesExecutiveController::class, 'index'])->name('index');
        Route::get('/customer/{customer}', [SalesExecutiveController::class, 'show'])->name('show');
    });

    // ------------------------
    // DIREKTUR (MONITORING PROSES BISNIS)
    // ------------------------
    Route::middleware(['role:direktur,approver5,approver6'])->prefix('direktur')->name('direktur.')->group(function () {
        Route::get('/', [DirekturController::class, 'index'])->name('index');
        Route::get('/export', [DirekturController::class, 'export'])->name('export');
        Route::get('/submission/{submission}', [DirekturController::class, 'show'])->name('show');
    });
});
