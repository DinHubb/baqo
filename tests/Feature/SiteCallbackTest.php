<?php

use App\Enums\CallbackTopic;
use App\Models\Callback;

test('a callback request is saved with its topic and site language', function (string $url, string $locale) {
    $this->from('/services')
        ->post($url, ['topic' => 'sadaqa', 'name' => 'Фаридун', 'phone' => '+992 90 000-00-00'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/services');

    $callback = Callback::query()->sole();
    expect($callback->topic)->toBe(CallbackTopic::Sadaqa);
    expect($callback->phone)->toBe('+992 90 000-00-00');
    expect($callback->locale)->toBe($locale);
    expect($callback->handled_at)->toBeNull();
})->with([['/callback', 'ru'], ['/tg/callback', 'tg']]);

test('the name is optional', function () {
    $this->post('/callback', ['topic' => 'maraka', 'name' => '', 'phone' => '900000000'])->assertSessionHasNoErrors();

    expect(Callback::query()->sole()->name)->toBeNull();
});

test('invalid callback requests are rejected', function (array $data, string $field) {
    $this->post('/callback', $data)->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('callbacks');
})->with([
    'no phone' => [['topic' => 'maraka', 'phone' => ''], 'phone'],
    'not a phone' => [['topic' => 'maraka', 'phone' => 'позвоните'], 'phone'],
    'unknown topic' => [['topic' => 'nope', 'phone' => '900000000'], 'topic'],
]);

test('callback requests from one address are limited separately from orders', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post('/callback', []);
    }

    $this->post('/callback', ['topic' => 'maraka', 'phone' => '900000000'])->assertSessionHasErrors('limit');
    $this->post('/order', [])->assertSessionDoesntHaveErrors('limit');

    $this->assertDatabaseEmpty('callbacks');
});
