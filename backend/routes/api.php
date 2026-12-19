<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\CommissionController;
use App\Http\Controllers\Api\V1\CommissionUpdateController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\FinanceController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\SubtaskController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TransactionController;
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

    // Conteúdo de arquivo: link assinado e temporário + sessão de integrante (fora do cabeçalho de workspace,
    // porque <img> e downloads não enviam cabeçalhos)
    Route::get('/files/{file}/content', [FileController::class, 'content'])
        ->middleware('signed:relative')
        ->whereUuid('file')
        ->name('files.content');

    // Rotas que dependem do workspace ativo (isolamento: ADR 0005)
    Route::middleware('workspace')->group(function () {
        Route::get('/workspace', [WorkspaceController::class, 'show'])->name('workspace.show');
        Route::patch('/workspace', [WorkspaceController::class, 'update'])->name('workspace.update');

        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // Clientes
        Route::get('/clients/options', [ClientController::class, 'options'])->name('clients.options');
        Route::apiResource('clients', ClientController::class);
        Route::get('/clients/{client}/activity', [ClientController::class, 'activity'])->name('clients.activity');

        // Comissões
        Route::apiResource('commissions', CommissionController::class);
        Route::prefix('commissions/{commission}')->name('commissions.')->scopeBindings()->group(function () {
            Route::post('/status', [CommissionController::class, 'changeStatus'])->name('status');
            Route::post('/duplicate', [CommissionController::class, 'duplicate'])->name('duplicate');
            Route::post('/archive', [CommissionController::class, 'archive'])->name('archive');
            Route::delete('/archive', [CommissionController::class, 'unarchive'])->name('unarchive');
            Route::get('/activity', [CommissionController::class, 'activity'])->name('activity');
            Route::get('/updates', [CommissionUpdateController::class, 'index'])->name('updates.index');
            Route::post('/updates', [CommissionUpdateController::class, 'store'])->name('updates.store');
            Route::delete('/updates/{update}', [CommissionUpdateController::class, 'destroy'])->name('updates.destroy');
        });

        // Work Queue
        Route::apiResource('tasks', TaskController::class);
        Route::prefix('tasks/{task}')->name('tasks.')->scopeBindings()->group(function () {
            Route::post('/move', [TaskController::class, 'move'])->name('move');
            Route::post('/subtasks', [SubtaskController::class, 'store'])->name('subtasks.store');
            Route::patch('/subtasks/{subtask}', [SubtaskController::class, 'update'])->name('subtasks.update');
            Route::delete('/subtasks/{subtask}', [SubtaskController::class, 'destroy'])->name('subtasks.destroy');
        });

        // Financeiro
        Route::get('/finance/report', [FinanceController::class, 'report'])->name('finance.report');
        Route::apiResource('transactions', TransactionController::class);

        // Arquivos
        Route::get('/files/tags', [FileController::class, 'tags'])->name('files.tags');
        Route::apiResource('files', FileController::class)->except('update');
        Route::patch('/files/{file}', [FileController::class, 'update'])->name('files.update');
    });
});
