<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

// Prefixo /api/v1 definido em bootstrap/app.php

Route::get('/health', HealthController::class)
    ->middleware('throttle:health')
    ->name('health');
