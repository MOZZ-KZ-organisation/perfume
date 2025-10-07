<?php

use App\Http\Controllers\BTransactionAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('admin/users/bonus', [BTransactionAdminController::class, 'massStore'])
    ->name('voyager.users.massBonus');