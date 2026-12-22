<?php

use App\Http\Controllers\ProcurementDocumentController;
use App\Http\Controllers\ReportController;
use App\Livewire\Admin\AdminCreate;
use App\Livewire\Admin\AdminEdit;
use App\Livewire\Admin\AdminIndex;
use App\Livewire\Dashboard\AdminDashboard;
use App\Livewire\Dashboard\SchoolDashboard;
use App\Livewire\Dashboard\SuperAdminDashboard;
use App\Livewire\Master\BudgetYearIndex;
use App\Livewire\Master\FundingSourceIndex;
use App\Livewire\Master\ItemUnitIndex;
use App\Livewire\Master\PackageCategoryIndex;
use App\Livewire\Master\TaxRuleIndex;
use App\Livewire\Notification\NotificationInbox;
use App\Livewire\Notification\NotificationManager;
use App\Livewire\Procurement\ProcurementRequestDetail;
use App\Livewire\Procurement\ProcurementRequestForm;
use App\Livewire\Procurement\ProcurementRequestList;
use App\Livewire\Report\ReportViewer;
use App\Livewire\School\SchoolForm;
use App\Livewire\School\SchoolIndex;
use App\Livewire\Subsidiary\SubsidiaryForm;
use App\Livewire\Subsidiary\SubsidiaryIndex;
use App\Livewire\Subsidiary\SubsidiaryLegalDocumentForm;
use App\Livewire\WhatsApp\SessionManager as WhatsAppSessionManager;
use App\Models\ProcurementVerificationFile;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('dashboard.superadmin');
        }
        if ($user->isAdmin()) {
            return redirect()->route('dashboard.admin');
        }

        return redirect()->route('dashboard.school');
    })->name('dashboard');

    Route::middleware('role:superadmin')->prefix('superadmin')->group(function () {
        Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard.superadmin');
        Route::get('/schools', SchoolIndex::class)->name('schools.index');
        Route::get('/schools/create', SchoolForm::class)->name('schools.create');
        Route::get('/schools/{school}/edit', SchoolForm::class)->name('schools.edit');
        Route::get('/admins', AdminIndex::class)->name('admins.index');
        Route::get('/admins/create', AdminCreate::class)->name('admins.create');
        Route::get('/admins/{user}/edit', AdminEdit::class)->name('admins.edit');
        Route::get('/subsidiaries', SubsidiaryIndex::class)->name('superadmin.subsidiaries.index');
        Route::get('/subsidiaries/create', SubsidiaryForm::class)->name('superadmin.subsidiaries.create');
        Route::get('/subsidiaries/{subsidiary}/edit', SubsidiaryForm::class)->name('superadmin.subsidiaries.edit');
        Route::get('/subsidiaries/{subsidiary}/legal-documents/create', SubsidiaryLegalDocumentForm::class)->name('superadmin.subsidiaries.legal-documents.create');
        Route::get('/subsidiaries/{subsidiary}/legal-documents/{document}/edit', SubsidiaryLegalDocumentForm::class)->name('superadmin.subsidiaries.legal-documents.edit');
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard.admin');
    });

    Route::middleware('role:school')->prefix('school')->group(function () {
        Route::get('/dashboard', SchoolDashboard::class)->name('dashboard.school');
    });

    Route::middleware('role:superadmin|admin')->prefix('master')->name('master.')->group(function () {
        Route::get('/package-categories', PackageCategoryIndex::class)->name('package-categories');
        Route::get('/budget-years', BudgetYearIndex::class)->name('budget-years');
        Route::get('/funding-sources', FundingSourceIndex::class)->name('funding-sources');
        Route::get('/item-units', ItemUnitIndex::class)->name('item-units');
        Route::get('/tax-rules', TaxRuleIndex::class)->name('tax-rules');
    });

    Route::middleware('role:superadmin|admin|school')->prefix('procurement-requests')->name('procurement.')->group(function () {
        Route::get('/', ProcurementRequestList::class)->name('index');
        Route::middleware('can:admin-school-only')->group(function () {
            Route::get('/create', ProcurementRequestForm::class)->name('create');
            Route::get('/{id}/edit', ProcurementRequestForm::class)->name('edit');
        });
        Route::get('/{procurementRequest}', ProcurementRequestDetail::class)->name('show');
        Route::middleware('role:superadmin|admin|school')->post(
            '/{procurementRequest}/documents/{type}',
            [ProcurementDocumentController::class, 'issue']
        )->name('documents.issue');
        Route::get(
            '/{procurementRequest}/documents/{document}/download',
            [ProcurementDocumentController::class, 'download']
        )->name('documents.download');
        Route::get(
            '/{procurementRequest}/documents/{document}/preview',
            [ProcurementDocumentController::class, 'preview']
        )->name('documents.preview');
        Route::get(
            '/{procurementRequest}/verification-files/{verificationFile}',
            [ProcurementDocumentController::class, 'show']
        )->name('verification-files.show');
    });

    Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', NotificationInbox::class)->name('inbox');

        Route::middleware('role:superadmin|admin')->group(function () {
            Route::get('/whatsapp', NotificationManager::class)->name('whatsapp');
        });
    });

    Route::middleware('role:superadmin|admin')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', ReportViewer::class)->name('index');
        Route::get('/summary', [ReportController::class, 'summary'])->name('summary');
        Route::get('/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
    });

    Route::middleware('role:superadmin')->prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/session', WhatsAppSessionManager::class)->name('session');
        Route::post('/test-send', function (Request $request) {
            $request->validate([
                'phone' => 'required|string',
                'message' => 'required|string',
            ]);

            $wa = app(WhatsAppService::class);
            $result = $wa->send($request->phone, $request->message);

            return response()->json($result);
        })->name('test-send');
    });

    Route::view('profile', 'profile')->name('profile');
});

if (file_exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
}
