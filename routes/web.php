<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\CompanyFormatPreviewController;
use App\Http\Controllers\EmployeeProfileController;
use App\Http\Controllers\ProductUnlockRequestController;
use App\Http\Controllers\QuotationExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', [LoginController::class, 'create'])
        ->name('login');
    Route::post('/iniciar-sesion', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    Route::get('/registro', [RegistrationController::class, 'create'])
        ->name('registration.create');
    Route::post('/registro', [RegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('registration.store');
    Route::get('/registro/pendiente', [RegistrationController::class, 'pending'])
        ->name('registration.pending');
});

Route::post('/cerrar-sesion', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/@{username}', [EmployeeProfileController::class, 'show'])
        ->where('username', '[a-zA-Z0-9_.-]+')->name('profile.employee');
    Route::get('/perfil', [EmployeeProfileController::class, 'edit'])
        ->name('profile.show');
    Route::put('/perfil', [EmployeeProfileController::class, 'update'])
        ->name('profile.update');
});

Route::get('/marketing/formatos/{format}/vista-previa', CompanyFormatPreviewController::class)
    ->middleware(['auth', 'approved'])->name('marketing.formats.preview');

Route::middleware(['auth', 'approved'])
    ->prefix('cotizacion/exportaciones')
    ->name('cotizacion.exports.')
    ->group(function (): void {
        Route::get('/cotizaciones/{quotation}/documento-pdf', [QuotationExportController::class, 'quotationPdf'])
            ->name('quotations.pdf');
        Route::get('/cotizaciones/{quotation}/hoja-calculo', [QuotationExportController::class, 'quotationExcel'])
            ->name('quotations.excel');
        Route::get('/valorizaciones/{valuation}/hoja-calculo', [QuotationExportController::class, 'valuationExcel'])
            ->name('valuations.excel');
    });

Route::middleware(['auth', 'approved'])
    ->prefix('cotizacion/desbloqueos')
    ->name('cotizacion.unlock-requests.')
    ->group(function (): void {
        Route::get('/{unlockRequest}/autorizar', [ProductUnlockRequestController::class, 'approve'])
            ->name('approve');
        Route::post('/{unlockRequest}/rechazar', [ProductUnlockRequestController::class, 'reject'])
            ->name('reject');
    });
