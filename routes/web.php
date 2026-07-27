<?php

use App\Http\Controllers\AppInfoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\Route;



Route::get('/debug-paths', function () {
    return [
        'base_path' => base_path(),
        'public_path' => public_path(),
        'upload_target_old' => base_path('storage/images/'),
        'upload_target_new' => public_path('storage/images/'),
        'public_writable' => is_writable(public_path()),
    ];
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/', [AppInfoController::class, 'view']);

/* APPINFO */
Route::prefix('app-info')->group(function () {
    Route::get('/', [AppInfoController::class, 'view']);
    Route::post('/', [AppInfoController::class, 'store']);
});

/* NEWS */
Route::get('/news-front', [NewsController::class, 'indexFront']);
Route::get('/news-search', [NewsController::class, 'search']);
Route::get('/news-all', [NewsController::class, 'indexAll']);
Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'index']);
    Route::get('/{id}', [NewsController::class, 'view']);
});

/* service */
Route::get('/service-front', [ServiceController::class, 'indexFront']);
Route::get('/service-search', [ServiceController::class, 'search']);
Route::get('/service-all', [ServiceController::class, 'indexAll']);
Route::prefix('service')->group(function () {
    Route::get('/', [ServiceController::class, 'index']);
    Route::get('/{id}', [ServiceController::class, 'view']);
});


/* MESSAGE */
Route::get('/message-all', [MessageController::class, 'indexAll']);
Route::get('/message-search', [MessageController::class, 'search']);
Route::prefix('message')->group(function () {
    Route::get('/', [MessageController::class, 'index']);
    Route::post('/', [MessageController::class, 'store']);
    Route::get('/{id}', [MessageController::class, 'view']);
});
