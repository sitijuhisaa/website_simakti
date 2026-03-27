<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\KaprodiController;
use App\Http\Controllers\KetuaTimController;
use App\Http\Controllers\AnggotaTimController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SharedController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\MonitorStandarController;
use App\Http\Controllers\PublicShareController;

// Redirect root to login
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication routes (public)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// ===== PUBLIC SHARE ROUTES (NO AUTH REQUIRED) =====
Route::prefix('s')->name('public.share.')->group(function () {
    Route::get('/{token}', [PublicShareController::class, 'viewSharedDocument'])
        ->name('view');

    Route::post('/{token}/verify', [PublicShareController::class, 'verifyPassword'])
        ->name('verify');

    // Download & Preview routes
    Route::get('/{token}/download', [PublicShareController::class, 'downloadSharedFile'])
        ->name('download');

    Route::get('/{token}/download/{fileId}', [PublicShareController::class, 'downloadSharedFile'])
        ->name('download.file');

    Route::get('/{token}/preview', [PublicShareController::class, 'previewSharedFile'])
        ->name('preview');

    Route::get('/{token}/preview/{fileId}', [PublicShareController::class, 'previewSharedFile'])
        ->name('preview.file');
});

// Protected routes - Requires authentication
Route::middleware(['auth'])->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Password management
    Route::get('/change-password', [PasswordController::class, 'showChangeForm'])->name('change.password');
    Route::post('/change-password', [PasswordController::class, 'update'])->name('password.update');

    // Main dashboard dispatcher
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/home', function () {return redirect()->route('dashboard');})->name('home');

    // DOKUMEN ROUTES - SIMPLIFIED (Remove unused routes)
    Route::prefix('dokumen')->name('dokumen.')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('index');

        Route::get('/search', [DocumentController::class, 'search'])->name('search');
        Route::get('/enhanced-search', [DocumentController::class, 'enhancedSearch'])->name('enhanced-search');
        Route::post('/search-enhanced', [DocumentController::class, 'enhancedSearch'])->name('search.enhanced');
        Route::get('/suggestions', [DocumentController::class, 'getSuggestions'])->name('suggestions');
        Route::get('/search-status', [DocumentController::class, 'getSearchStatus'])->name('search.status');
        Route::get('/popular-terms', [DocumentController::class, 'getPopularSearchTerms'])->name('popular.terms');
        Route::get('/additional-stats', [DocumentController::class, 'getAdditionalDocsStatistics'])->name('additional.stats');
        Route::get('/extraction/statistics', [DocumentController::class, 'getExtractionStatistics'])->name('extraction.statistics');

        // Route dengan parameter ID di bawah
        Route::get('/{id}/preview', [DocumentController::class, 'preview'])->name('preview');
        Route::get('/{id}/download', [DocumentController::class, 'download'])->name('download');
        Route::get('/{id}/extraction-status', [DocumentController::class, 'getExtractionStatus'])->name('extraction.status');
        Route::get('/{id}/additional-preview', [DocumentController::class, 'getAdditionalDocumentsPreview'])->name('additional.preview');
        Route::post('/{id}/extract-content', [DocumentController::class, 'extractContent'])->name('extract.content');
        Route::post('/{id}/search-in-document', [DocumentController::class, 'searchInDocument'])->name('search.in.document');
        Route::post('/batch-extract', [DocumentController::class, 'batchExtractContent'])->name('batch.extract');

        // Route {id} yang generic PALING TERAKHIR
        Route::get('/{id}', [DocumentController::class, 'show'])->name('show');
    });

    // PROFILE ROUTE
    Route::get('/profile', [DashboardController::class, 'profileDispatcher'])->name('profile');

    // Admin routes
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('/users/store', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
        Route::post('/users/{user}/reset-password', [AdminController::class, 'resetPassword'])->name('users.reset');

        Route::prefix('monitor-standar')->name('monitor-standar.')->group(function () {
            Route::get('/', [MonitorStandarController::class, 'index'])->name('index');
            Route::get('/search', [SharedController::class, 'searchDocuments'])->name('search');
            Route::get('/export', [MonitorStandarController::class, 'exportReport'])->name('export');
            Route::get('/show/{id}', [MonitorStandarController::class, 'show'])->name('show');
            Route::get('/preview/{id}', [MonitorStandarController::class, 'preview'])->name('preview');
            Route::get('/download/{id}', [MonitorStandarController::class, 'download'])->name('download');
            Route::get('/{id}', [MonitorStandarController::class, 'show'])->name('detail');

            Route::post('/sync', [MonitorStandarController::class, 'syncData'])->name('sync');

            Route::get('/admin/monitor-standar/debug-progress', [MonitorStandarController::class, 'debugProgressPerStandar']);
            Route::get('/admin/monitor-standar/debug-calculation', [MonitorStandarController::class, 'debugProgressCalculation']);
        });
    });

    // Role-based routes
    Route::middleware(['role:koordinator_prodi'])->prefix('koordinator-prodi')->name('kaprodi.')->group(function () {
        Route::get('/dashboard', [KaprodiController::class, 'dashboard'])->name('dashboard');
        Route::get('/dokumen', [KaprodiController::class, 'dokumen'])->name('dokumen');
        Route::get('/profile', [KaprodiController::class, 'profile'])->name('profile');
    });

    Route::middleware(['role:ketua_tim_akreditasi'])->prefix('ketua-tim')->name('ketua.')->group(function () {
        Route::get('/dashboard', [KetuaTimController::class, 'dashboard'])->name('dashboard');
        Route::get('/dokumen', [KetuaTimController::class, 'dokumen'])->name('dokumen');
        Route::get('/profile', [KetuaTimController::class, 'profile'])->name('profile');
    });

    Route::middleware(['role:anggota_tim_akreditasi'])->prefix('anggota-tim')->name('anggota.')->group(function () {
        Route::get('/dashboard', [AnggotaTimController::class, 'dashboard'])->name('dashboard');
        Route::get('/dokumen', [AnggotaTimController::class, 'dokumen'])->name('dokumen');
        Route::get('/profile', [KetuaTimController::class, 'profile'])->name('profile');
    });

    // SHARED ROUTES - MAIN FUNCTIONALITY
    Route::prefix('shared')->name('shared.')->group(function () {

        // === SEARCH & DOCUMENTS ===
        Route::get('/documents/search', [SharedController::class, 'searchDocuments'])->name('documents.search');
        Route::get('/search/suggestions', [SharedController::class, 'getSearchSuggestions'])->name('search.suggestions');
        Route::get('/search-statistics/{id?}', [SharedController::class, 'getSearchStatistics'])->name('search.statistics');

        // === STANDAR MANAGEMENT ===
        Route::get('/standar/{id}', [SharedController::class, 'detailStandar'])->name('standar.detail');
        Route::get('/standar/{id}/documents', [SharedController::class, 'getDocuments'])->name('standar.documents');
        Route::get('/standar/{id}/template-checklist', [SharedController::class, 'getTemplateChecklist'])->name('standar.template.checklist');
        Route::get('/standar/{id}/statistics', [SharedController::class, 'getStandardStatistics'])->name('standar.statistics');

        // PERBAIKAN: Route untuk statistik berbasis tahun - pindahkan ke tempat yang benar
        Route::get('/standar/{id}/statistics/{year}', [SharedController::class, 'getRealTimeStatistics'])->name('standar.statistics.year');

        // === DOCUMENT MANAGEMENT ===
        Route::get('/dokumen/create', [SharedController::class, 'createDocument'])->name('document.create');
        Route::get('/dokumen/create/{standar_id}', [SharedController::class, 'createDocument'])->name('document.create.for.standar');
        Route::post('/dokumen/store', [SharedController::class, 'storeDocument'])->name('document.store');
        Route::get('/dokumen/{id}', [SharedController::class, 'documentDetail'])->name('document.detail');
        Route::get('/dokumen/{id}/download', [SharedController::class, 'downloadDocument'])->name('document.download');
        Route::get('/dokumen/{id}/preview', [SharedController::class, 'previewDocument'])->name('document.preview');
        Route::delete('/dokumen/{id}/delete', [SharedController::class, 'deleteDocument'])->name('document.delete');
        Route::put('/dokumen/{id}/edit', [SharedController::class, 'updateDocument'])->name('document.update');
        Route::get('/{id}/file-requirements', [SharedController::class, 'getFileRequirements'])->name('shared.document.file.requirements');
        Route::post('/{id}/preview-validation', [SharedController::class, 'previewFileValidation'])->name('shared.document.preview.validation');
        Route::get('/dokumen/{id}/search', [SharedController::class, 'searchInDocument'])->name('document.search.internal');

        Route::prefix('dokumen')->group(function () {
            Route::post('/{id}/generate-share', [PublicShareController::class, 'generateShareLink'])
                ->name('document.generate.share');

            Route::delete('/{id}/revoke-share', [PublicShareController::class, 'revokeShareLink'])
                ->name('document.revoke.share');

            Route::get('/{id}/share-stats', [PublicShareController::class, 'getShareStats'])
                ->name('document.share.stats');
        });

        // === TEMPLATE MANAGEMENT ===
        Route::prefix('template')->name('template.')->group(function () {
            Route::post('/upload', [SharedController::class, 'uploadFromTemplate'])->name('upload');
            Route::get('/{templateId}/info', [SharedController::class, 'getTemplateInfo'])->name('info');
            Route::get('/{templateId}/validation', [SharedController::class, 'getTemplateValidation'])->name('validation');
            Route::get('/checklist/{standardId}', [SharedController::class, 'getTemplatesChecklist'])->name('checklist');
            Route::get('/stats/{standardId}', [SharedController::class, 'getTemplateStats'])->name('stats');
            Route::get('/overall-stats', [SharedController::class, 'getOverallTemplateStats'])->name('overall.stats');
            Route::delete('/{templateId}/document', [SharedController::class, 'deleteTemplateDocument'])->name('document.delete');
            Route::post('/{templateId}/mark-not-uploaded', [SharedController::class, 'markTemplateNotUploaded'])->name('mark.not.uploaded');
            Route::post('/batch/mark-uploaded', [SharedController::class, 'batchMarkUploaded'])->name('batch.mark.uploaded');
            Route::post('/batch/delete-documents', [SharedController::class, 'batchDeleteTemplateDocuments'])->name('batch.delete.documents');
        });

        // === CONTENT EXTRACTION - UNTUK SEMUA USER ===
        Route::post('/documents/{id}/extract-content', [SharedController::class, 'extractDocumentContent'])->name('documents.extract');
        Route::get('/documents/{id}/extraction-status', [SharedController::class, 'getExtractionStatus'])->name('documents.extraction.status');
        Route::post('/documents/batch-extract', [SharedController::class, 'batchExtractContent'])->name('documents.batch.extract');
        Route::get('/extraction/statistics', [SharedController::class, 'getExtractionStatistics'])->name('extraction.statistics');

        // === ANALYTICS & REPORTS ===
        Route::get('/documents/export', [SharedController::class, 'exportDocuments'])->name('documents.export');
        Route::post('/documents/filter', [SharedController::class, 'filterDocuments'])->name('documents.filter');
        Route::get('/api/statistics', [SharedController::class, 'getStatistics'])->name('api.statistics');
        Route::get('/documents/{id}/check-relation', [SharedController::class, 'checkDocumentStandardRelation'])->name('documents.check.relation');

        // === ADDITIONAL DOCUMENTS MANAGEMENT ===
        Route::prefix('dokumen/{documentId}/additional')->name('document.')->group(function () {
            Route::get('/list', [SharedController::class, 'getAdditionalDocuments'])->name('additional.list');
            Route::post('/upload', [SharedController::class, 'uploadAdditionalDocuments'])->name('upload.additional');
            Route::post('/upload-gdrive', [SharedController::class, 'uploadGoogleDriveLink'])->name('upload.gdrive');
            Route::get('/{id}/preview', [SharedController::class, 'previewAdditionalDocument'])->name('preview.additional');
            Route::get('/{id}/download', [SharedController::class, 'downloadAdditionalDocument'])->name('download.additional');
            Route::delete('/{id}', [SharedController::class, 'deleteAdditionalDocument'])->name('delete.additional');
        });
    });

    // === BACKWARD COMPATIBILITY ===
    Route::get('/standar/{id}', function($id) {
        $standarId = \App\Models\StandarAkreditasi::where('kode_standar', 'STD-' . str_pad($id, 3, '0', STR_PAD_LEFT))
                                                  ->first()?->id;

        if ($standarId) {
            return redirect()->route('shared.standar.detail', $standarId);
        }

        return redirect()->route('dashboard')->with('error', 'Standar tidak ditemukan');
    })->where('id', '[0-9]+');

    Route::get('/download/{id}', function($id) {
        return redirect()->route('dokumen.download', $id);
    })->where('id', '[0-9]+');

});