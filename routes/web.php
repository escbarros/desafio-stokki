<?php

use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard.index')->name('dashboard');
Route::resource('orders', OrderController::class)->only(['index', 'destroy']);
Route::resource('carriers', CarrierController::class)->except('show');
