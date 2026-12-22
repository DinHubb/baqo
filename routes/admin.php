<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('can:'.Permission::ViewDashboard->value)
            ->name('dashboard');

        Route::resource('users', UserController::class)
            ->except('show')
            ->middleware('can:'.Permission::ManageUsers->value);

        Route::get('m/{section}', [PageController::class, 'show'])->name('page');
    });
