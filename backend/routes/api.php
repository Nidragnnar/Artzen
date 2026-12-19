<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;

// Prefixo /api/v1 definido em bootstrap/app.php

Route::get('/health', HealthController::class)
    ->middleware('throttle:health')
    ->name('health');

// Autenticação
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');

    // Rotas que dependem do workspace ativo (isolamento: ADR 0005)
    Route::middleware('workspace')->group(function () {
        Route::get('/workspace', [WorkspaceController::class, 'show'])->name('workspace.show');
        Route::patch('/workspace', [WorkspaceController::class, 'update'])->name('workspace.update');
    });
});
