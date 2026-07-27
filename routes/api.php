<?php

use App\Http\Controllers\AppInfoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;




Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::group(['middleware' => ['auth:sanctum']], function () {

    /* PROFILE */
    Route::prefix('profile')->group(function () {
        Route::get('/', [AuthController::class, 'view']);
        Route::post('/', [AuthController::class, 'store']);
    });
    Route::post('/password', [AuthController::class, 'password']);
    Route::post('/email', [AuthController::class, 'email']);
    Route::get('/logout', [AuthController::class, 'logout']);

    /* APP-INFO */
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
        Route::post('/', [NewsController::class, 'store']);
        Route::get('/{id}', [NewsController::class, 'view']);
        Route::post('/{id}', [NewsController::class, 'update']);
        Route::delete('/{id}', [NewsController::class, 'delete']);
    });

    /* SERVICE */
    Route::get('/service-front', [ServiceController::class, 'indexFront']);
    Route::get('/service-search', [ServiceController::class, 'search']);
    Route::get('/service-all', [ServiceController::class, 'indexAll']);
    Route::prefix('service')->group(function () {
        Route::get('/', [ServiceController::class, 'index']);
        Route::post('/', [ServiceController::class, 'store']);
        Route::get('/{id}', [ServiceController::class, 'view']);
        Route::post('/{id}', [ServiceController::class, 'update']);
        Route::delete('/{id}', [ServiceController::class, 'delete']);
    });

    /* MESSAGE */
    Route::get('/message-all', [MessageController::class, 'indexAll']);
    Route::get('/message-search', [MessageController::class, 'search']);
    Route::prefix('message')->group(function () {
        Route::get('/', [MessageController::class, 'index']);
        Route::post('/', [MessageController::class, 'store']);
        Route::get('/{id}', [MessageController::class, 'view']);
        Route::post('/{id}', [MessageController::class, 'update']);
        Route::delete('/{id}', [MessageController::class, 'delete']);
    });



    /* USER */
    Route::get('/user-search', [UserController::class, 'search']);
    Route::get('/user-all', [UserController::class, 'indexAll']);
    Route::prefix('user')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/{id}', [UserController::class, 'view']);
        Route::post('/{id}', [UserController::class, 'update']);
        Route::delete('/{id}', [UserController::class, 'delete']);
    });
});
