<?php

use App\Enums\Role as RoleEnum;
use App\Models\Activity;
use App\Models\PrayerTime;
use App\Models\User;
use App\Services\PrayerTimeCalculator;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->withRole(RoleEnum::Admin)->create();
});

/** Reference: api.aladhan.com, Hanafi asr, 38.56 N 68.77 E. */
it('calculates prayer times within two minutes of an independent source', function (string $date, string $zuhr, string $asr) {
    $times = app(PrayerTimeCalculator::class)->calculate(CarbonImmutable::parse($date, 'Asia/Dushanbe'));

    $difference = fn (string $a, string $b): float => abs(CarbonImmutable::parse($a)->diffInMinutes(CarbonImmutable::parse($b)));
    expect($difference($times['zuhr'], $zuhr))->toBeLessThanOrEqual(2);
    expect($difference($times['asr'], $asr))->toBeLessThanOrEqual(2);
})->with([
    ['2027-01-15', '12:34', '15:47'],
    ['2027-03-15', '12:34', '16:46'],
    ['2027-05-15', '12:21', '17:22'],
    ['2027-07-15', '12:31', '17:37'],
    ['2027-09-15', '12:20', '16:47'],
    ['2027-11-15', '12:09', '15:33'],
]);

it('shows every day of the requested month', function () {
    $this->actingAs($this->admin)->get(route('crm.prayer-times.index', ['month' => '2027-02']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/prayer-times/Index')
            ->has('days', 28)
            ->where('days.0.date', '2027-02-01')
            ->where('days.0.is_custom', false)
            ->where('previousMonth', '2027-01')
            ->where('nextMonth', '2027-03'));
});

it('only lets an admin manage prayer times', function (RoleEnum $role) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->get(route('crm.prayer-times.index'))->assertForbidden();
    $this->actingAs($user)->put(route('crm.prayer-times.update', '2027-02-01'), ['zuhr' => '12:40', 'asr' => '16:10'])->assertForbidden();
    $this->assertDatabaseEmpty('prayer_times');
})->with([RoleEnum::Moderator, RoleEnum::Operator]);

it('overrides a day, updates it again and returns to the calculated time', function () {
    $this->actingAs($this->admin);
    $url = route('crm.prayer-times.update', '2027-02-01');

    $this->put($url, ['zuhr' => '12:40', 'asr' => '16:10'])->assertSessionHasNoErrors();
    $this->put($url, ['zuhr' => '12:45', 'asr' => '16:10'])->assertSessionHasNoErrors();

    $this->assertDatabaseCount('prayer_times', 1);
    $this->get(route('crm.prayer-times.index', ['month' => '2027-02']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.0.zuhr', '12:45')
            ->where('days.0.is_custom', true)
            ->where('days.1.is_custom', false));

    $this->delete(route('crm.prayer-times.destroy', '2027-02-01'));

    $this->assertDatabaseEmpty('prayer_times');
    expect(Activity::query()->where('subject_type', PrayerTime::class)->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects impossible times', function (array $data, string $field) {
    $this->actingAs($this->admin)->put(route('crm.prayer-times.update', '2027-02-01'), $data)->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('prayer_times');
})->with([
    'asr before zuhr' => [['zuhr' => '16:00', 'asr' => '12:30'], 'asr'],
    'not a time' => [['zuhr' => '25:00', 'asr' => '16:00'], 'zuhr'],
]);

it('404s a date that does not exist', function () {
    $this->actingAs($this->admin)->put('/crm/prayer-times/2027-02-31', ['zuhr' => '12:40', 'asr' => '16:10'])->assertNotFound();
});

it('offers today and tomorrow in city time on the order page', function () {
    // 21:30 UTC is already 02:30 of the next day in Dushanbe.
    $this->travelTo(CarbonImmutable::parse('2027-01-31 21:30', 'UTC'));
    PrayerTime::query()->create(['date' => '2027-02-01', 'zuhr' => '12:45', 'asr' => '16:10']);

    $this->get('/order')->assertInertia(fn (Assert $page) => $page
        ->has('janaza.prayers', 4)
        ->where('janaza.prayers.0', ['id' => '2027-02-01-zuhr', 'day' => 'today', 'prayer' => 'zuhr', 'at' => '2027-02-01T12:45:00+05:00'])
        ->where('janaza.prayers.3.id', '2027-02-02-asr')
        ->where('janaza.prayers.3.day', 'tomorrow')
        ->where('janaza.reserve', ['base' => 270, 'extra' => 30]));
});
