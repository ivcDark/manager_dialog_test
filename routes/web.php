<?php

declare(strict_types=1);

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DialogController;
use App\Http\Controllers\RuleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dialogs');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('dialogs', [DialogController::class, 'index'])->name('dialogs.index');
    Route::get('dialogs/{dialog}', [DialogController::class, 'show'])
        ->whereNumber('dialog')
        ->name('dialogs.show');
    Route::post('dialogs/{dialog}/analysis', [AnalysisController::class, 'analyzeDialog'])
        ->whereNumber('dialog')
        ->name('dialogs.analysis');
    Route::post('analysis', [AnalysisController::class, 'analyzeAll'])->name('analysis.run');

    Route::get('rules', [RuleController::class, 'index'])->name('rules.index');
    Route::get('rules/create', [RuleController::class, 'create'])->name('rules.create');
    Route::post('rules', [RuleController::class, 'store'])->name('rules.store');
    Route::get('rules/{rule}/edit', [RuleController::class, 'edit'])
        ->whereNumber('rule')
        ->name('rules.edit');
    Route::put('rules/{rule}', [RuleController::class, 'update'])
        ->whereNumber('rule')
        ->name('rules.update');
    Route::patch('rules/{rule}/toggle', [RuleController::class, 'toggle'])
        ->whereNumber('rule')
        ->name('rules.toggle');
});
