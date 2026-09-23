<?php

use App\Http\Controllers\AdminAnalyticsController;
use App\Http\Controllers\BTransactionAdminController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\StoryBannerController;
use App\Http\Controllers\DeliveryPriceController;
use App\Http\Controllers\OrdersAdminController;
use App\Http\Controllers\UsersAdminController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\UserAddressController;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Reward;
use App\Models\StoryBanner;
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
Route::get('admin/products/all', function() {
    return Product::select('id','name')->orderBy('name')->get();
});
Route::post('admin/products/{product}/move', [ProductController::class, 'move'])
    ->name('products.move');
Route::get('admin/collections/all', function () {
    return Collection::orderBy('name')->select('id', 'name')->get();
});
Route::post('admin/collections/{collection}/move',[CollectionController::class, 'move'])
    ->name('collections.move');
Route::post('admin/story-banners/{banner}/move', [StoryBannerController::class, 'move'])
    ->name('story-banners.move');
Route::get('admin/story-banners/all', function () {
    return StoryBanner::ordered()->select('id', 'link_type', 'link_value')->get();
});
Route::post('admin/images/{image}/move', [ProductController::class, 'moveImage']);
Route::post('admin/rewards/images/{image}/move', [RewardController::class, 'moveImage']);
Route::get('admin/rewards/all', function() {
    return Reward::select('id','title')->orderBy('title')->get();
});
Route::post('admin/rewards/{reward}/move', [RewardController::class, 'move'])
    ->name('rewards.move');
Route::group([
    'prefix' => 'admin',
    'middleware' => ['admin.user'],
], function () {
    Route::get(
        'delivery-prices',
        [DeliveryPriceController::class, 'index']
    )->name('admin.delivery-prices');
    Route::post(
        'delivery-prices',
        [DeliveryPriceController::class, 'update']
    )->name('admin.delivery-prices.update');
});
// ── Пользователи: доп. колонки, экспорт в xlsx и просмотр состава заказов ──
Route::get('admin/users/export', [UsersAdminController::class, 'export'])
    ->name('voyager.users.export');
Route::get('admin/users/{user}/orders', [UsersAdminController::class, 'ordersList'])
    ->name('voyager.users.orders');
Route::get('admin/users/{user}/orders/{order}', [UsersAdminController::class, 'orderDetail'])
    ->name('voyager.users.orderDetail');
Route::get('admin/users', [UsersAdminController::class, 'index'])
    ->name('voyager.users.index');

Route::get('admin/orders/export', [OrdersAdminController::class, 'export'])
    ->name('voyager.orders.export');
Route::get('admin/orders', [OrdersAdminController::class, 'index'])
    ->name('voyager.orders.index');
Route::middleware(['admin.user'])->post('admin/orders/{order}/cancel', [OrdersAdminController::class, 'cancel'])
    ->name('voyager.orders.cancel');

// ── Страница консультанта на точке самовывоза ─────────────────────────────
// Без авторизации — список открыт для всех по ссылке.
// Действия (confirm/refund) защищены PIN-кодом внутри контроллера.
Route::prefix('admin/offline')->group(function () {
    // PIN-вход (без сессии)
    Route::get('/pin',              [\App\Http\Controllers\PickupAdminController::class, 'pinForm'])->name('offline.pin');
    Route::post('/pin',             [\App\Http\Controllers\PickupAdminController::class, 'pinSubmit'])->name('offline.pin.submit');
    Route::post('/logout',          [\App\Http\Controllers\PickupAdminController::class, 'pinLogout'])->name('offline.logout');
    // Основные страницы (сессия проверяется внутри контроллера)
    Route::get('/',                 [\App\Http\Controllers\PickupAdminController::class, 'index'])->name('offline.index');
    Route::get('/{order}',          [\App\Http\Controllers\PickupAdminController::class, 'show'])->name('offline.show');
    Route::post('/{order}/confirm', [\App\Http\Controllers\PickupAdminController::class, 'confirmPayment'])->name('offline.confirm');
    Route::post('/{order}/refund',  [\App\Http\Controllers\PickupAdminController::class, 'refund'])->name('offline.refund');
});
Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
});
Route::get(
    '/admin/giveaways/{id}/tokens-export',
    [AdminAnalyticsController::class, 'exportTokens']
)->name('admin.giveaways.tokens.export');