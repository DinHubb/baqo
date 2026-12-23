<?php

use App\Enums\Permission;
use App\Http\Controllers\Crm\ApplicationController;
use App\Http\Controllers\Crm\ApplicationStatusController;
use App\Http\Controllers\Crm\AuditController;
use App\Http\Controllers\Crm\DashboardController;
use App\Http\Controllers\Crm\FeedbackController;
use App\Http\Controllers\Crm\PageController;
use App\Http\Controllers\Crm\PrayerTimeController;
use App\Http\Controllers\Crm\UserController;
use App\Models\Application;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->prefix('crm')
    ->name('crm.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('can:'.Permission::ViewDashboard->value)
            ->name('dashboard');

        Route::resource('applications', ApplicationController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'can:'.Permission::ViewApplications->value)
            ->middlewareFor(['create', 'store'], 'can:create,'.Application::class)
            ->middlewareFor(['edit', 'update'], 'can:update,application');
        Route::controller(ApplicationStatusController::class)
            ->prefix('applications/{application}/status')
            ->name('applications.status.')
            ->group(function () {
                Route::put('/', 'update')->name('update')->middleware('can:'.Permission::ManageApplications->value);
                Route::delete('/', 'destroy')->name('destroy')->middleware('can:revert,application');
            });

        Route::controller(FeedbackController::class)
            ->prefix('feedback')
            ->name('feedback.')
            ->middleware('can:'.Permission::ViewFeedback->value)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('{callback}', 'update')->name('update');
            });

        Route::resource('users', UserController::class)
            ->except(['show', 'edit'])
            ->middleware('can:'.Permission::ManageUsers->value);

        Route::controller(PrayerTimeController::class)
            ->prefix('prayer-times')
            ->name('prayer-times.')
            ->middleware('can:'.Permission::ManagePrayerTimes->value)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('{date}', 'update')->name('update')->where('date', '\d{4}-\d{2}-\d{2}');
                Route::delete('{date}', 'destroy')->name('destroy')->where('date', '\d{4}-\d{2}-\d{2}');
            });

        Route::get('audit', [AuditController::class, 'index'])
            ->middleware('can:'.Permission::ViewAudit->value)
            ->name('audit.index');

        Route::get('m/{section}', [PageController::class, 'show'])->name('page');
    });
