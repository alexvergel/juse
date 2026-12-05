<?php

use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\QuotationExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/registro/sugerencias', [RegistrationController::class, 'suggestions'])
    ->middleware('throttle:30,1')
    ->name('registration.suggestions');
Route::get('/registro', [RegistrationController::class, 'create'])
    ->name('registration.create');
Route::post('/registro', [RegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('registration.store');
Route::get('/registro/pendiente', [RegistrationController::class, 'pending'])
    ->name('registration.pending');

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
