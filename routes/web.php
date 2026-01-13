<?php

use App\Http\Controllers\AdminAnalyticsController;
use App\Http\Controllers\BTransactionAdminController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\UserAddressController;
use App\Models\Product;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('admin/users/bonus', [BTransactionAdminController::class, 'massStore'])
    ->name('voyager.users.massBonus');
Route::post('admin/users/mass-push', [UserAddressController::class, 'massPush'])
    ->name('voyager.users.massPush');

Route::get('admin/analytics', [AdminAnalyticsController::class, 'index'])->name('voyager.analytics');
Route::get('/admin/products/search', function(Request $request) {
    $term = $request->get('q');
    return Product::where('name', 'like', "%{$term}%")
        ->select('id','name')
        ->limit(10)->get();
});

Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
});

Route::post('products/{product}/move', [ProductController::class, 'move'])
    ->name('products.move');