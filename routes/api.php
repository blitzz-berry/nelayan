<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PelautApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Publik: tukar kredensial dengan token.
Route::post('/login', [AuthController::class, 'login']);

// Endpoint yang membutuhkan token Sanctum.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/pelaut', [PelautApiController::class, 'index']);
    Route::get('/pelaut/{pelaut}', [PelautApiController::class, 'show']);
});
