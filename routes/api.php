<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')->name('api.dashboard.')->controller(DashboardController::class)->group(function (): void {
    Route::get('summary', 'summary')->name('summary');
    Route::get('timeseries', 'timeseries')->name('timeseries');
});

Route::apiResource('exports', ExportController::class)
    ->only(['index', 'store', 'show'])
    ->names('api.exports')
    ->where(['export' => '[0-9]+']);
