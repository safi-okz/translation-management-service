<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TranslationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'user']);

    // Translation CRUD routes
    Route::apiResource('translations', TranslationController::class);

    // Additional translation routes
    Route::get('/translations/export/json', [TranslationController::class, 'export']);
    Route::get('/locales', [TranslationController::class, 'locales']);
    Route::get('/tags', [TranslationController::class, 'tags']);
});

// Public export route (for frontend applications)
Route::get('/export/translations', [TranslationController::class, 'export']);
