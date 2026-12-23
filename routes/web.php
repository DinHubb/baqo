<?php

use App\Http\Controllers\Site\ApplicationController;
use App\Http\Controllers\Site\CallbackController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\OrderController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/**
 * Public site pages. Russian is served without a prefix, Tajik under /tg.
 */
$sitePages = function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::inertia('services', 'site/Services')->name('services');
    Route::inertia('khotira', 'site/Khotira')->name('khotira');
    Route::inertia('knowledge', 'site/knowledge/Index')->name('knowledge.index');
    Route::get('knowledge/{slug}', fn (string $slug) => inertia('site/knowledge/Show', ['slug' => $slug]))
        ->name('knowledge.show');
    Route::get('order', [OrderController::class, 'create'])->name('order.create');
    Route::post('order', [OrderController::class, 'store'])->middleware('throttle:orders')->name('order.store');
    Route::get('order/done/{application:public_id}', [OrderController::class, 'done'])->name('order.done');
    Route::get('status/{application:public_id}', [ApplicationController::class, 'status'])->name('status');
    Route::post('callback', [CallbackController::class, 'store'])->middleware('throttle:callbacks')->name('callback.store');
    Route::get('rate/{id}', fn (string $id) => inertia('site/Rate', ['id' => $id]))->name('rate');
    Route::get('j/{application:share_id}', [ApplicationController::class, 'share'])->name('share');
};

Route::middleware(SetLocale::class.':ru')->group(fn () => $sitePages());

Route::middleware(SetLocale::class.':tg')->prefix('tg')->name('tg.')->group(fn () => $sitePages());

require __DIR__.'/crm.php';
require __DIR__.'/settings.php';
