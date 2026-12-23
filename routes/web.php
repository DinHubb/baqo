<?php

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
    Route::get('order/done', [OrderController::class, 'done'])->name('order.done');
    Route::get('status/{id}', fn (string $id) => inertia('site/Status', ['id' => $id]))->name('status');
    Route::get('rate/{id}', fn (string $id) => inertia('site/Rate', ['id' => $id]))->name('rate');
    Route::get('j/{id}', fn (string $id) => inertia('site/Share', ['id' => $id]))->name('share');
};

Route::middleware(SetLocale::class.':ru')->group(fn () => $sitePages());

Route::middleware(SetLocale::class.':tg')->prefix('tg')->name('tg.')->group(fn () => $sitePages());

require __DIR__.'/crm.php';
require __DIR__.'/settings.php';
