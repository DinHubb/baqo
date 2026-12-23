<?php

use App\Enums\Permission;
use App\Http\Controllers\Crm\AuditController;
use App\Http\Controllers\Crm\DashboardController;
use App\Http\Controllers\Crm\PageController;
use App\Http\Controllers\Crm\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->prefix('crm')
    ->name('crm.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('can:'.Permission::ViewDashboard->value)
            ->name('dashboard');

        Route::resource('users', UserController::class)
            ->except(['show', 'edit'])
            ->middleware('can:'.Permission::ManageUsers->value);

        Route::get('audit', [AuditController::class, 'index'])
            ->middleware('can:'.Permission::ViewAudit->value)
            ->name('audit.index');

        Route::get('m/{section}', [PageController::class, 'show'])->name('page');
    });
