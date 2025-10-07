<?php

use App\Http\Controllers\BTransactionAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('bonus-transactions/mass-store', [BTransactionAdminController::class, 'massStore'])
    ->name('voyager.bonus-transactions.massStore');