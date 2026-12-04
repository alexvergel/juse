<?php

use App\Http\Controllers\QuotationExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')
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
