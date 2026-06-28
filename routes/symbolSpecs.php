<?php

use App\Http\Controllers\Symbols\SymbolController as SymbolPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/symbols/specs/create', [SymbolPageController::class, 'createSpec'])
        ->name('symbols.specs.create');

    Route::post('/symbols/specs', [SymbolPageController::class, 'storeSpec'])
        ->name('symbols.specs.store');
});
