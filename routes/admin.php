<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeagueController;
use App\Http\Controllers\Admin\SeasonController;
use App\Http\Controllers\Admin\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::resource('leagues', LeagueController::class)
    ->except('show')
    ->middlewareFor('index', 'can:view leagues')
    ->middlewareFor('create', 'can:create leagues')
    ->middlewareFor('edit', 'can:edit leagues')
    ->middlewareFor('destroy', 'can:delete leagues');

Route::middleware('can:view leagues')->group(function () {
    Route::get('seasons', [SeasonController::class, 'index'])->name('seasons.index');
    Route::get('seasons/create', [SeasonController::class, 'create'])
        ->middleware('can:edit leagues')
        ->name('seasons.create');

    Route::patch('leagues/{league}/seasons/{season}/restore', [SeasonController::class, 'restore'])
        ->whereNumber('season')
        ->middleware('can:delete leagues')
        ->name('leagues.seasons.restore');

    Route::resource('leagues.seasons', SeasonController::class)
        ->except(['index', 'create'])
        ->scoped(['season' => 'id'])
        ->middlewareFor('edit', 'can:edit leagues')
        ->middlewareFor('destroy', 'can:delete leagues');
});

Route::resource('teams', TeamController::class)
    ->except('show')
    ->middleware('can:view teams')
    ->middlewareFor('create', 'can:create teams')
    ->middlewareFor('edit', 'can:edit teams')
    ->middlewareFor('destroy', 'can:delete teams');
