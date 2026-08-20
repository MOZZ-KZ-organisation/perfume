<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\BonusController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CdekLocationController ;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GiveawayController;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PickupPointController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\RobokassaController;
use App\Http\Controllers\StoryBannerController;
use App\Http\Controllers\UserAddressController;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\PageResource;
use App\Models\Document;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

Route::get('/app-logo', [LogoController::class, 'show']);
Route::get('/banner', [BannerController::class, 'index']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/device-token', [AuthController::class, 'saveDeviceToken'])
    ->middleware('auth:sanctum');
Route::get('/products', [ProductController::class, 'index']);
Route::get('/collections', [CollectionController::class, 'index']);
Route::get('/pickup-points', [PickupPointController::class, 'index']);
Route::get('/pages/{key}', function ($key) {
    $page = Page::where('key', $key)->firstOrFail();
    return new PageResource($page);
});
Route::get('/documents/{key}', function ($key) {
    $doc = Document::where('key', $key)->firstOrFail();
    return new DocumentResource($doc);
});
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::get('/story-banners', [StoryBannerController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/products/picked-for-you', [ProductController::class, 'pickedForYou']);
    Route::get('/products/viewed', [ProductController::class, 'viewed']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/profile', [AuthController::class, 'show']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::delete('/user/delete-account', [AuthController::class, 'deleteAccount']);
    Route::get('/my-bonuses', [AuthController::class, 'myBonuses']);
    Route::get('/rewards', [RewardController::class, 'index']);
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle']);
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);
        Route::post('/add', [CartController::class, 'store']);
        Route::patch('/{id}', [CartController::class, 'update']);
        Route::delete('/{id}', [CartController::class, 'destroy']);
    });
    Route::get('/cards', [CardController::class, 'index']);   
    Route::post('/cards', [CardController::class, 'store']);  
    Route::delete('/cards/{id}', [CardController::class, 'destroy']);
    Route::apiResource('addresses', UserAddressController::class);
    Route::get('/checkout', [OrderController::class, 'checkout']);
    // Route::post('/payment', [PaymentController::class, 'pay']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::get('/bonuses/history', [BonusController::class, 'history']);
    Route::get('/orders/{order}/track', [CdekLocationController::class, 'track']);

    Route::delete('/payment/saved-card', [RobokassaController::class, 'deleteSavedCard']);
});

Route::post('/payment/create', [RobokassaController::class, 'createPayment']);
Route::post('/payment/result', [RobokassaController::class, 'result']);
Route::get('/payment/success', [RobokassaController::class, 'success']);
Route::get('/payment/fail', [RobokassaController::class, 'fail']);
Route::post('/payment/result2', [RobokassaController::class, 'result2']);

Route::get('/cdek/cities', [CdekLocationController::class, 'search']);

Route::get('/giveaways', [GiveawayController::class, 'index']);
Route::get('/giveaways/{giveaway}', [GiveawayController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // Клиент запрашивает свежий QR-токен (TTL 5 минут)
    Route::get('/loyalty/qr-token', [LoyaltyController::class, 'generateQrToken']);
});

// ─── ЛОЯЛЬНОСТЬ: эндпоинты для Paloma365 ────────────────────────────────────
// Защищены ключом X-Paloma-Key (не требуют авторизации Sanctum)
Route::prefix('v1/loyalty')->middleware('paloma_api_key')->group(function () {
    // Шаг 2: Paloma считала QR → запрашивает баланс клиента
    // GET /api/v1/loyalty/balance?token=...&amount=15000
    Route::get('/balance', [LoyaltyController::class, 'balance']);

    // Шаг 4: оплата прошла → фиксируем транзакцию
    // POST /api/v1/loyalty/confirm
    Route::post('/confirm', [LoyaltyController::class, 'confirm']);
});