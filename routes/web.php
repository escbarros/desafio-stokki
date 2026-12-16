<?php

use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard.index')->name('dashboard');
Route::resource('orders', OrderController::class)->except('show');
Route::resource('carriers', CarrierController::class)->except('show');
