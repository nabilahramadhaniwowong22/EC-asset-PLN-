<?php

use App\Http\Controllers\AssetLabelController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $panel = Filament::getPanel('admin');

    if (Auth::check()) {
        return redirect($panel->getUrl());
    }

    return redirect($panel->getLoginUrl());
})->name('home');

Route::middleware(['auth', EnsureUserIsActive::class])
    ->prefix('admin/labels')
    ->name('admin.labels.')
    ->group(function (): void {
        Route::get('/{asset}', [AssetLabelController::class, 'show'])->name('show');
        Route::get('/', [AssetLabelController::class, 'batch'])->name('batch');
    });

Route::middleware(['auth', EnsureUserIsActive::class])
    ->get('/admin/reports/export-pdf', [ReportPdfController::class, 'export'])
    ->name('admin.reports.export-pdf');
