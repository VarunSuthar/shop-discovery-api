<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ShopController;
use App\Http\Controllers\API\ItemController;
use App\Http\Controllers\API\OfferController;
use App\Http\Controllers\API\SearchController;
use App\Http\Controllers\API\LocationController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\FavoriteController;
use App\Http\Controllers\API\Admin\ShopController as AdminShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// Public Shop Routes
Route::get('/shops',                  [ShopController::class, 'index']);
Route::get('/shops/{id}',             [ShopController::class, 'show']);

// Public Item Routes
Route::get('/shops/{shopId}/items',   [ItemController::class, 'index']);

// Public Offer Routes
Route::get('/offers',                 [OfferController::class, 'index']);
Route::get('/offers/{id}',            [OfferController::class, 'show']);
Route::get('/shops/{shopId}/offers',  [OfferController::class, 'shopOffers']);

// Public Search Routes
Route::get('/search',                 [SearchController::class, 'search']);
Route::get('/search/suggestions',     [SearchController::class, 'suggestions']);
Route::get('/search/popular',         [SearchController::class, 'popularSearches']);
Route::get('/search/shops',           [SearchController::class, 'searchShops']);
Route::get('/search/items',           [SearchController::class, 'searchItems']);

// Public Location Routes
Route::get('/location/nearby-shops',  [LocationController::class, 'nearbyShops']);
Route::get('/location/nearby-offers', [LocationController::class, 'nearbyOffers']);
Route::get('/location/shops-by-city', [LocationController::class, 'shopsByCity']);
Route::get('/location/cities',        [LocationController::class, 'availableCities']);

// Public Review Routes
Route::get('/shops/{shopId}/reviews', [ReviewController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::get('/profile',          [AuthController::class, 'profile']);
        Route::post('/update-location', [AuthController::class, 'updateLocation']);
        Route::post('/logout',          [AuthController::class, 'logout']);
    });

    // Shop Routes
    Route::post('/shops/apply',         [ShopController::class, 'apply']);
    Route::get('/shops/my-shop',        [ShopController::class, 'myShop']);

    // Item Routes (Shop Owner)
    Route::post('/items',               [ItemController::class, 'store']);
    Route::post('/items/{id}',          [ItemController::class, 'update']);
    Route::delete('/items/{id}',        [ItemController::class, 'destroy']);

    // Offer Routes (Shop Owner)
    Route::post('/offers',              [OfferController::class, 'store']);
    Route::post('/offers/{id}',         [OfferController::class, 'update']);
    Route::delete('/offers/{id}',       [OfferController::class, 'destroy']);

    // Review Routes
    Route::post('/shops/{shopId}/reviews',   [ReviewController::class, 'store']);
    Route::get('/shops/{shopId}/my-review',  [ReviewController::class, 'myReview']);
    Route::delete('/shops/{shopId}/reviews', [ReviewController::class, 'destroy']);

    // Favorite Routes
    Route::post('/favorites/shops/{shopId}/toggle',   [FavoriteController::class, 'toggleShop']);
    Route::post('/favorites/offers/{offerId}/toggle', [FavoriteController::class, 'toggleOffer']);
    Route::get('/favorites/shops',                    [FavoriteController::class, 'favoriteShops']);
    Route::get('/favorites/offers',                   [FavoriteController::class, 'favoriteOffers']);
    Route::get('/favorites/shops/{shopId}/check',     [FavoriteController::class, 'checkShop']);
    Route::get('/favorites/offers/{offerId}/check',   [FavoriteController::class, 'checkOffer']);

    // Admin Routes
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/shops',                    [AdminShopController::class, 'index']);
        Route::post('/shops/{id}/approve',      [AdminShopController::class, 'approve']);
        Route::post('/shops/{id}/reject',       [AdminShopController::class, 'reject']);
        Route::post('/reviews/{id}/toggle',     [ReviewController::class, 'toggleVisibility']);
    });

});