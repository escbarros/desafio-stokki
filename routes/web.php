<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard.index')->name('dashboard');
Route::view('/orders', 'orders.index')->name('orders.index');
Route::view('/carriers', 'carriers.index')->name('carriers.index');
