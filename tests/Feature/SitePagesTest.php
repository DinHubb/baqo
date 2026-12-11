<?php

use Inertia\Testing\AssertableInertia as Assert;

test('site pages render in russian without a prefix', function (string $uri, string $component) {
    $this->get($uri)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('locale', 'ru')
        );
})->with([
    ['/', 'site/Home'],
    ['/services', 'site/Services'],
    ['/khotira', 'site/Khotira'],
    ['/knowledge', 'site/knowledge/Index'],
    ['/knowledge/first-hour', 'site/knowledge/Show'],
    ['/order', 'site/order/Create'],
    ['/order/done', 'site/order/Done'],
    ['/status/A-1024', 'site/Status'],
    ['/rate/A-1024', 'site/Rate'],
    ['/j/A-1024', 'site/Share'],
]);

test('site pages render in tajik under the tg prefix', function () {
    $this->get('/tg/status/A-1024')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Status')
            ->where('locale', 'tg')
            ->where('id', 'A-1024')
        );

    expect(app()->getLocale())->toBe('tg');
});

test('knowledge article receives its slug', function () {
    $this->get('/knowledge/first-hour')
        ->assertInertia(fn (Assert $page) => $page->where('slug', 'first-hour'));
});
