<?php

use App\Http\Controllers\Web\CarrierController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard.index')->name('dashboard');
Route::view('/orders', 'orders.index')->name('orders.index');
Route::resource('carriers', CarrierController::class)->except('show');
