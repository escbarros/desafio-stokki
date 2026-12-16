<?php

use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')->name('api.dashboard.')->controller(DashboardController::class)->group(function (): void {
    Route::get('summary', 'summary')->name('summary');
    Route::get('timeseries', 'timeseries')->name('timeseries');
});
