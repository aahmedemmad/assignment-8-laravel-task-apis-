<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Library Management System
|--------------------------------------------------------------------------
| Public routes: register / login.
| Protected routes (auth:sanctum): profile, logout, categories, books.
*/

// --- Authentication (public) ---
// SECURITY: rate-limited — without this, login/register can be
// brute-forced or spammed with fake accounts (30 attempts / minute / IP).
// 30 (not 10): the Postman collection can be re-run several times in a
// row without tripping the limit, while brute force is still blocked.
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:30,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

// --- Protected routes ---
Route::middleware('auth:sanctum')->group(function () {
    // User profile + logout
    Route::get('/user', [AuthController::class, 'profile']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Categories CRUD — GET, POST, GET {id}, PUT, DELETE
    Route::apiResource('categories', CategoryController::class);

    // Books CRUD — GET (paginated, searchable, filterable), POST, GET {id}, PUT, DELETE
    Route::apiResource('books', BookController::class);
});
