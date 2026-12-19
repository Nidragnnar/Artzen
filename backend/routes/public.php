<?php

use App\Http\Controllers\Public\PortfolioPageController;
use Illuminate\Support\Facades\Route;

// Portfólio público: sem sessão, sem cookies (registrado fora do grupo web em bootstrap/app.php)

$slug = '[A-Za-z0-9-]{3,30}';

Route::get('/@{slug}', [PortfolioPageController::class, 'show'])->where('slug', $slug)->name('portfolio.public');
Route::get('/@{slug}/trabalhos/{item}', [PortfolioPageController::class, 'item'])->where('slug', $slug)->whereUuid('item')->name('portfolio.public.item');
Route::get('/@{slug}/imagens/{file}', [PortfolioPageController::class, 'image'])->where('slug', $slug)->whereUuid('file')->name('portfolio.public.image');
