<?php

use App\Http\Controllers\BalanceLedgerController;
use App\Http\Controllers\Broker\BrokerController;
use App\Http\Controllers\Broker\BrokerTransactionController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Journal\JournalController;
use App\Http\Controllers\Market\SymbolController;
use App\Http\Controllers\Market\WatchlistController;
use App\Http\Controllers\Portfolio\PortfolioController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Risk\RiskController;
use App\Http\Controllers\Symbols\BrokerLivePriceController;
use App\Http\Controllers\Symbols\BrokerSymbolSearchController;
use App\Http\Controllers\Symbols\SymbolController as SymbolPageController;
use App\Http\Controllers\Sync\SyncController;
use App\Http\Controllers\Trade\TradeController;
use App\Http\Controllers\TradePlanController;
use App\Http\Controllers\Webhook\HistoryImportController;
use App\Http\Controllers\Webhook\MetaTraderWebhookController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// MT5 Webhook Endpoints (Public with Token Auth + Rate Limiting)
// Limit berbasis webhook token, bukan IP — lihat AppServiceProvider::configureMt5WebhookRateLimits()
Route::post('/webhook/mt5', [MetaTraderWebhookController::class, 'handle'])
    ->middleware('throttle:mt5-webhook')
    ->name('webhook.mt5');

Route::post('/webhook/mt5/import', [HistoryImportController::class, 'handle'])
    ->middleware('throttle:mt5-import')
    ->name('webhook.mt5.import');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Broker routes
    Route::post('/broker/connect-mt5', [BrokerController::class, 'connectMT5'])->name('broker.connect-mt5');
    Route::post('/broker/sync', [BrokerController::class, 'sync'])->name('broker.sync');

    // Portfolio routes
    Route::post('/portfolios/switch', [PortfolioController::class, 'switch'])->name('portfolios.switch');
    Route::get('/api/portfolios/sync-debug', [PortfolioController::class, 'syncDebug'])->name('portfolios.sync-debug');
    Route::get('/portfolios', [PortfolioController::class, 'index'])->name('portfolios.index');
    Route::get('/portfolios/create', [PortfolioController::class, 'create'])->name('portfolios.create');
    Route::post('/portfolios', [PortfolioController::class, 'store'])->name('portfolios.store');
    Route::get('/portfolios/{portfolio}', [PortfolioController::class, 'show'])->name('portfolios.show');
    Route::put('/portfolios/{portfolio}', [PortfolioController::class, 'update'])->name('portfolios.update');
    Route::post('/api/portfolios/{portfolio}/token', [PortfolioController::class, 'revealToken'])->name('portfolios.reveal-token')
        ->middleware('throttle:reveal-token');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Trade routes
    Route::get('/trades', [TradeController::class, 'index'])->name('trades.index');
    Route::get('/trades/history', [TradeController::class, 'history'])->name('trades.history');
    Route::get('/trades/create', [TradeController::class, 'create'])->name('trades.create');
    Route::post('/trades', [TradeController::class, 'store'])->name('trades.store');
    Route::put('/trades/{trade}', [TradeController::class, 'update'])->name('trades.update');
    Route::post('/trades/{trade}/close', [TradeController::class, 'close'])->name('trades.close');
    Route::delete('/trades/{trade}', [TradeController::class, 'destroy'])->name('trades.destroy');

    // Broker Transactions routes (Deposit & Withdrawal history from MT5)
    Route::get('/transactions', [BrokerTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/balance-ledger', [BalanceLedgerController::class, 'index'])->name('balance-ledger.index');

    // Journal routes
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/create', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
    Route::get('/journal/{journal}/edit', [JournalController::class, 'edit'])->name('journal.edit');
    Route::put('/journal/{journal}', [JournalController::class, 'update'])->name('journal.update');
    Route::delete('/journal/{journal}', [JournalController::class, 'destroy'])->name('journal.destroy');

    // Symbol routes
    Route::get('/symbols', [SymbolPageController::class, 'index'])->name('symbols.index');
    Route::get('/symbols/broker-search', BrokerSymbolSearchController::class)->name('symbols.broker-search');
    Route::get('/symbols/live-prices', BrokerLivePriceController::class)->name('symbols.live-prices');

    // Watchlist routes
    Route::get('/watchlists', [WatchlistController::class, 'index'])->name('watchlists.index');
    Route::get('/watchlists/manage', [WatchlistController::class, 'manage'])->name('watchlists.manage');
    Route::post('/watchlists', [WatchlistController::class, 'store'])->name('watchlists.store');
    Route::put('/watchlists/{watchlist}', [WatchlistController::class, 'update'])->name('watchlists.update');
    Route::delete('/watchlists/{watchlist}', [WatchlistController::class, 'destroy'])->name('watchlists.destroy');

    // API Validasi & Pencarian Simbol
    Route::get('/symbols/validate', [SymbolController::class, 'validateSymbol'])->name('symbols.validate');
    Route::get('/symbols/search', [SymbolController::class, 'search'])->name('symbols.search');
    Route::get('/symbols/prices', [SymbolController::class, 'getLivePrices'])->name('symbols.prices');

    Route::post('/watchlists/{watchlist}/items', [WatchlistController::class, 'storeItem'])->name('watchlists.items.store');
    Route::post('/watchlists/{watchlist}/items/{item}/move', [WatchlistController::class, 'moveItem'])->name('watchlists.items.move');
    Route::post('/watchlists/{watchlist}/items/{item}/toggle-pin', [WatchlistController::class, 'togglePin'])->name('watchlists.items.toggle-pin');
    Route::delete('/watchlists/{watchlist}/items/{item}', [WatchlistController::class, 'destroyItem'])->name('watchlists.items.destroy');

    // Alerts routes (placeholder for now)
    Route::get('/alerts', function () {
        return Inertia::render('Alerts/Index');
    })->name('alerts.index');

    // Trade Planner routes
    Route::get('/trade-plans', [TradePlanController::class, 'index'])->name('trade-plans.index');
    Route::get('/trade-plans/create', [TradePlanController::class, 'create'])->name('trade-plans.create');
    Route::post('/trade-plans', [TradePlanController::class, 'store'])->name('trade-plans.store');
    Route::get('/trade-plans/{tradePlan}', [TradePlanController::class, 'show'])->name('trade-plans.show');
    Route::get('/trade-plans/{tradePlan}/edit', [TradePlanController::class, 'edit'])->name('trade-plans.edit');
    Route::put('/trade-plans/{tradePlan}', [TradePlanController::class, 'update'])->name('trade-plans.update');
    Route::delete('/trade-plans/{tradePlan}', [TradePlanController::class, 'destroy'])->name('trade-plans.destroy');
    Route::post('/trade-plans/{tradePlan}/cancel', [TradePlanController::class, 'cancel'])->name('trade-plans.cancel');
    Route::post('/trade-plans/{tradePlan}/invalidate', [TradePlanController::class, 'invalidate'])->name('trade-plans.invalidate');

    // Risk Management routes
    Route::get('/risk-management', function () {
        return Inertia::render('RiskManagement/Index');
    })->name('risk-management.index');
    Route::get('/api/risk/profile', [RiskController::class, 'activeProfile'])->name('risk.profile.active');
    Route::patch('/api/risk/profile', [RiskController::class, 'updateActiveProfile'])->name('risk.profile.updateActive');
    Route::get('/api/risk/profiles', [RiskController::class, 'index'])->name('risk.profiles.index');
    Route::post('/api/risk/profiles', [RiskController::class, 'store'])->name('risk.profiles.store');
    Route::get('/api/risk/profiles/{riskProfile}', [RiskController::class, 'show'])->name('risk.profiles.show');
    Route::put('/api/risk/profiles/{riskProfile}', [RiskController::class, 'update'])->name('risk.profiles.update');
    Route::delete('/api/risk/profiles/{riskProfile}', [RiskController::class, 'destroy'])->name('risk.profiles.destroy');
    Route::post('/api/risk/calculate', [RiskController::class, 'calculate'])->name('risk.calculate');

    // MT5 Sync / Import page
    Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
    Route::get('/sync/readme', [SyncController::class, 'readme'])->name('sync.readme');
    Route::get('/sync/diagnostics', [SyncController::class, 'diagnostics'])->name('sync.diagnostics');
    Route::post('/sync/force-resync', [SyncController::class, 'forceResync'])->name('sync.force-resync');
    Route::get('/api/sync/status/{portfolio?}', [SyncController::class, 'status'])->name('sync.status');

    // Register Broadcasting Authentication Routes for Reverb
    Broadcast::routes(['middleware' => ['web', 'auth']]);
});

require __DIR__.'/auth.php';
