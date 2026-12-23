<?php

use App\Enums\Role as RoleEnum;
use App\Models\Callback;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->operator = User::factory()->withRole(RoleEnum::Operator)->create();
});

it('hides feedback from users without the permission', function () {
    $callback = Callback::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->get(route('crm.feedback.index'))->assertForbidden();
    $this->put(route('crm.feedback.update', $callback), ['handled' => true])->assertForbidden();
});

it('shows waiting requests, longest wait first', function () {
    $first = Callback::factory()->create();
    Callback::factory()->handled()->create();
    $second = Callback::factory()->create();

    $this->actingAs($this->operator)->get(route('crm.feedback.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/feedback/Index')
            ->has('callbacks.data', 2)
            ->where('callbacks.data.0.id', $first->id)
            ->where('callbacks.data.1.id', $second->id));
});

it('shows all requests, newest first', function () {
    Callback::factory()->create();
    $handled = Callback::factory()->handled($this->operator)->create();

    $this->actingAs($this->operator)->get(route('crm.feedback.index', ['all' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('callbacks.data', 2)
            ->where('callbacks.data.0.id', $handled->id)
            ->where('callbacks.data.0.handled_by', $this->operator->name));
});

it('marks a request as answered and returns it to the queue', function () {
    $callback = Callback::factory()->create();
    $this->actingAs($this->operator);

    $this->put(route('crm.feedback.update', $callback), ['handled' => true])->assertRedirect(route('crm.feedback.index'));
    expect($callback->fresh()->handled_at)->not->toBeNull();
    expect($callback->fresh()->handled_by_id)->toBe($this->operator->id);

    $this->put(route('crm.feedback.update', $callback), ['handled' => false]);
    expect($callback->fresh()->handled_at)->toBeNull();
    expect($callback->fresh()->handled_by_id)->toBeNull();
});

it('does not overwrite who answered first', function () {
    $callback = Callback::factory()->handled($this->operator)->create();

    $this->actingAs(User::factory()->withRole(RoleEnum::Moderator)->create())
        ->put(route('crm.feedback.update', $callback), ['handled' => true]);

    expect($callback->fresh()->handled_by_id)->toBe($this->operator->id);
});

it('steps back when the last request on a page is answered', function () {
    Callback::factory()->count(20)->create();

    $this->actingAs($this->operator)->get(route('crm.feedback.index', ['page' => 2]))
        ->assertRedirect(route('crm.feedback.index', ['page' => 1]));
});
