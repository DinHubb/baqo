<?php

use App\Models\Application;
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
    ['/rate/A-1024', 'site/Rate'],
]);

test('site pages render in tajik under the tg prefix', function () {
    $application = Application::factory()->create();

    $this->get("/tg/status/{$application->public_id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Status')
            ->where('locale', 'tg')
            ->where('application.id', $application->public_id)
        );

    expect(app()->getLocale())->toBe('tg');
});

test('knowledge article receives its slug', function () {
    $this->get('/knowledge/first-hour')
        ->assertInertia(fn (Assert $page) => $page->where('slug', 'first-hour'));
});
