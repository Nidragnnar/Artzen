<?php

use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

// Página inicial e guia público (grupo web: a sessão diz se o visitante já está logado)
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/ajuda', [SiteController::class, 'help'])->name('site.help');
Route::get('/termos', [SiteController::class, 'terms'])->name('site.terms');
Route::get('/privacidade', [SiteController::class, 'privacy'])->name('site.privacy');
