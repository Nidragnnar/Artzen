<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\CommissionController;
use App\Http\Controllers\Api\V1\CommissionUpdateController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\FinanceController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ShareLinkController;
use App\Http\Controllers\Api\V1\StudiosOverviewController;
use App\Http\Controllers\Api\V1\SubtaskController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TeamController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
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

    // Esqueci minha senha e confirmação de e-mail (ADR 0018)
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-reset')->name('password.forgot');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.reset');
    Route::get('/email/verify/{user}/{hash}', [ProfileController::class, 'verify'])
        ->middleware('throttle:public')
        ->where(['user' => '[0-9a-f-]{36}', 'hash' => '[0-9a-f]{40}'])
        ->name('verification.verify'); // auth.verification.verify

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
    });
});

// Webhook do Stripe: sem sessão; a assinatura do evento é a credencial
Route::post('/webhooks/stripe', StripeWebhookController::class)->middleware('throttle:public')->name('webhooks.stripe');

// Convite para a equipe: ver é público (o token é a credencial); aceitar pede login
Route::prefix('invitations/{token}')->name('invitations.')->where(['token' => '[A-Za-z0-9]{48}'])->group(function () {
    Route::get('/', [InvitationController::class, 'show'])->middleware('throttle:portal')->name('show');
    Route::post('/accept', [InvitationController::class, 'accept'])->middleware('auth:sanctum')->name('accept');
});

// Catálogo de planos (público)
Route::get('/plans', [BillingController::class, 'plans'])->name('plans');

// Portal do cliente: sem login, o token do link é a credencial
Route::prefix('portal/{token}')->name('portal.')->where(['token' => '[A-Za-z0-9]{48}'])->middleware('throttle:portal')->group(function () {
    Route::get('/', [PortalController::class, 'show'])->name('show');
    Route::get('/files/{file}', [PortalController::class, 'file'])->whereUuid('file')->name('file');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('/workspaces', [WorkspaceController::class, 'store'])->middleware('throttle:password')->name('workspaces.store');
    // Visão consolidada de todos os estúdios da pessoa (sem estúdio ativo; ADR 0016)
    Route::get('/studios/overview', StudiosOverviewController::class)->name('studios.overview');

    // Dados da própria conta (LGPD): exportar e excluir
    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/exports', [AccountController::class, 'exports'])->name('exports.index');
        Route::post('/exports', [AccountController::class, 'requestExport'])->name('exports.store');
        Route::get('/exports/{export}/download', [AccountController::class, 'download'])->whereUuid('export')->name('exports.download');
        Route::get('/deletion', [AccountController::class, 'deletion'])->name('deletion');
        Route::delete('/', [AccountController::class, 'destroy'])->middleware('throttle:password')->name('destroy');
        // Nome, e-mail e senha (ADR 0018)
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [ProfileController::class, 'password'])->middleware('throttle:password')->name('password');
        Route::put('/email', [ProfileController::class, 'email'])->middleware('throttle:password')->name('email');
        Route::delete('/email/pending', [ProfileController::class, 'cancelEmail'])->name('email.cancel');
        Route::post('/email/verification', [ProfileController::class, 'resend'])->middleware('throttle:verification')->name('email.resend');
    });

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
        Route::get('/onboarding', [WorkspaceController::class, 'onboarding'])->name('onboarding.show');
        Route::post('/onboarding/dismiss', [WorkspaceController::class, 'dismissOnboarding'])->name('onboarding.dismiss');

        // Plano e assinatura
        Route::get('/billing', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/billing/trial', [BillingController::class, 'trial'])->name('billing.trial');
        Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');

        // Equipe (plano Studio)
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team/invitations', [TeamController::class, 'invite'])->name('team.invite');
        Route::delete('/team/invitations/{invitation}', [TeamController::class, 'revoke'])->whereUuid('invitation')->name('team.revoke');
        Route::patch('/team/members/{member}', [TeamController::class, 'update'])->whereUuid('member')->name('team.update');
        Route::delete('/team/members/{member}', [TeamController::class, 'remove'])->whereUuid('member')->name('team.remove');
        Route::post('/team/leave', [TeamController::class, 'leave'])->name('team.leave');
        Route::post('/team/members/{member}/transfer', [TeamController::class, 'transfer'])->whereUuid('member')->middleware('throttle:password')->name('team.transfer');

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
            Route::patch('/updates/{update}', [CommissionUpdateController::class, 'update'])->name('updates.update');
            Route::delete('/updates/{update}', [CommissionUpdateController::class, 'destroy'])->name('updates.destroy');
            Route::get('/share-links', [ShareLinkController::class, 'index'])->name('share-links.index');
            Route::post('/share-links', [ShareLinkController::class, 'store'])->name('share-links.store');
            Route::delete('/share-links/{shareLink}', [ShareLinkController::class, 'destroy'])->name('share-links.destroy');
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
        Route::get('/finance/export', [FinanceController::class, 'export'])->name('finance.export');
        Route::apiResource('transactions', TransactionController::class);

        // Arquivos
        Route::get('/files/tags', [FileController::class, 'tags'])->name('files.tags');
        Route::apiResource('files', FileController::class)->except('update');
        Route::patch('/files/{file}', [FileController::class, 'update'])->name('files.update');

        // Portfólio
        Route::get('/portfolio', [PortfolioController::class, 'show'])->name('portfolio.show');
        Route::put('/portfolio', [PortfolioController::class, 'save'])->name('portfolio.save');
        Route::get('/portfolio/items', [PortfolioController::class, 'items'])->name('portfolio.items.index');
        Route::post('/portfolio/items', [PortfolioController::class, 'storeItem'])->name('portfolio.items.store');
        Route::post('/portfolio/items/reorder', [PortfolioController::class, 'reorder'])->name('portfolio.items.reorder');
        Route::get('/portfolio/items/{item}', [PortfolioController::class, 'showItem'])->name('portfolio.items.show');
        Route::patch('/portfolio/items/{item}', [PortfolioController::class, 'updateItem'])->name('portfolio.items.update');
        Route::delete('/portfolio/items/{item}', [PortfolioController::class, 'destroyItem'])->name('portfolio.items.destroy');
    });
});
