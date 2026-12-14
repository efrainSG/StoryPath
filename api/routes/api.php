<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::prefix('v1')->group(function () {

    // Autenticación pública
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Usuario autenticado
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/user', [AuthController::class, 'me']);

        Route::post('/auth/logout', [AuthController::class, 'logout']);

    });

    // Administración
    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {

        Route::get('/admin/dashboard', function (Request $request) {
            return response()->json([
                'message' => 'Welcome to the administration area.',
                'user' => $request->user()->name,
                'role' => $request->user()->role,
            ]);
        });
    });
});
