<?php

use App\Http\Controllers\Api\V1\CarrierController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ZipCodeController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')->name('api.dashboard.')->controller(DashboardController::class)->group(function (): void {
    Route::get('summary', 'summary')->name('summary');
    Route::get('timeseries', 'timeseries')->name('timeseries');
    Route::get('top-products', 'topProducts')->name('top_products');
    Route::get('top-customers', 'topCustomers')->name('top_customers');
});

Route::apiResource('exports', ExportController::class)
    ->only(['index', 'store', 'show'])
    ->names('api.exports')
    ->where(['export' => '[0-9]+']);

Route::get('zip-codes/{zip_code}', [ZipCodeController::class, 'show'])->name('api.zip_codes.show');

Route::apiResource('orders', OrderController::class)
    ->names('api.orders')
    ->where(['order' => '[0-9]+']);

Route::get('customers', [CustomerController::class, 'index'])->name('api.customers.index');
Route::get('products', [ProductController::class, 'index'])->name('api.products.index');

Route::apiResource('carriers', CarrierController::class)
    ->names('api.carriers')
    ->where(['carrier' => '[0-9]+']);
