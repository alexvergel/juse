<?php

use App\Http\Controllers\QuotationExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')
    ->prefix('cotizacion/exports')
    ->name('cotizacion.exports.')
    ->group(function (): void {
        Route::get('/quotations/{quotation}/pdf', [QuotationExportController::class, 'quotationPdf'])
            ->name('quotations.pdf');
        Route::get('/quotations/{quotation}/excel', [QuotationExportController::class, 'quotationExcel'])
            ->name('quotations.excel');
        Route::get('/valuations/{valuation}/excel', [QuotationExportController::class, 'valuationExcel'])
            ->name('valuations.excel');
    });
