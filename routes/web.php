<?php

use App\Http\Controllers\ProductionPayoutSlipController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/admin/kalkulator-upah/cetak-slip', ProductionPayoutSlipController::class)
    ->middleware([Authenticate::class])
    ->name('production-payouts.print-slip');
