<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusChange;
use App\Models\Mosque;
use App\Models\Package;
use App\Models\PrayerTime;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    PrayerTime::query()->create(['date' => '2027-02-01', 'zuhr' => '12:30', 'asr' => '16:00']);
    PrayerTime::query()->create(['date' => '2027-02-02', 'zuhr' => '12:30', 'asr' => '16:00']);
    $this->travelTo(CarbonImmutable::parse('2027-02-01 07:00', 'Asia/Dushanbe'));
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function orderPayload(array $changes = []): array
{
    return [
        'gender' => 'female',
        'age_group' => 'adult',
        'pickup_location' => 'home',
        'address' => 'ул. Айни 45, кв. 12',
        'latitude' => 38.56,
        'longitude' => 68.77,
        'floor' => 3,
        'has_lift' => false,
        'death_day' => 'yesterday',
        'died_at_time' => '23:10',
        'slot' => '2027-02-01-zuhr',
        'mosque' => 'm2',
        'cemetery' => 'c1',
        'has_plot' => true,
        'package' => 'asos',
        'extras' => ['bus', 'stream'],
        'wishes' => '',
        'contact_name' => 'Фаридун',
        'contact_phone' => '+992 90 000-00-00',
        'contact_relation' => 'Сын',
        ...$changes,
    ];
}

test('an order from the site becomes a new application', function () {
    $response = $this->post('/order', orderPayload());

    $application = Application::query()->sole();
    $response->assertSessionHasNoErrors()->assertRedirect("/order/done/{$application->public_id}");
    expect($application->status)->toBe(ApplicationStatus::New);
    expect($application->source->value)->toBe('site');
    expect($application->total)->toBe(3900 + 700 + 900);
    expect($application->died_on->format('Y-m-d'))->toBe('2027-01-31');
    // Zuhr 12:30 plus the 10 minutes of this mosque, stored in UTC.
    expect($application->janaza_at->format('Y-m-d H:i'))->toBe('2027-02-01 07:40');
    expect($application->mosque->slug)->toBe('m2');
    expect($application->contact_phone)->toBe('+992 90 000-00-00');
});

test('the price sent by the browser is ignored', function () {
    $this->post('/order', orderPayload(['total' => 1, 'package_price' => 1, 'status' => 'completed']));

    $application = Application::query()->sole();
    expect($application->total)->toBe(5500);
    expect($application->status)->toBe(ApplicationStatus::New);
});

test('a tajik order leads to the tajik confirmation page', function () {
    $this->post('/tg/order', orderPayload())
        ->assertRedirect('/tg/order/done/'.Application::query()->sole()->public_id);
});

test('a janaza the crew cannot make is rejected', function (string $time, array $changes, bool $accepted) {
    $this->travelTo(CarbonImmutable::parse("2027-02-01 {$time}", 'Asia/Dushanbe'));

    $response = $this->post('/order', orderPayload($changes));

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('slot');
    $this->assertDatabaseCount('applications', $accepted ? 1 : 0);
})->with([
    'exactly 4.5 hours left' => ['08:10', [], true],
    'one minute too late' => ['08:11', [], false],
    'high floor without a lift needs 30 more minutes' => ['08:00', ['floor' => 5], false],
    'high floor with a lift does not' => ['08:00', ['floor' => 5, 'has_lift' => true], true],
    'remote cemetery needs 30 more minutes' => ['08:00', ['cemetery' => 'c3'], false],
    'tomorrow is always possible' => ['20:00', ['slot' => '2027-02-02-zuhr'], true],
    'a day that is not offered' => ['08:00', ['slot' => '2027-02-05-zuhr'], false],
]);

test('invalid orders are rejected', function (array $changes, string $field) {
    $this->post('/order', orderPayload($changes))->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('applications');
})->with([
    'no name' => [['contact_name' => ''], 'contact_name'],
    'not a phone' => [['contact_phone' => 'позвоните мне'], 'contact_phone'],
    'unknown package' => [['package' => 'gold'], 'package'],
    'unknown extra' => [['extras' => ['bus', 'nope']], 'extras.1'],
    'half of the coordinates' => [['longitude' => null], 'longitude'],
]);

test('items hidden from the site cannot be ordered', function () {
    Package::query()->where('slug', 'asos')->sole()->update(['is_active' => false]);
    Mosque::query()->where('slug', 'm2')->sole()->update(['is_active' => false]);

    $this->post('/order', orderPayload())->assertSessionHasErrors(['package', 'mosque']);
});

test('orders from one address are limited', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post('/order', []);
    }

    $this->post('/order', orderPayload())->assertSessionHasErrors('limit');

    $this->assertDatabaseEmpty('applications');
});

test('the family sees the real stages but no contacts', function () {
    $application = Application::factory()->status(ApplicationStatus::Accepted)->create(['contact_name' => 'Фаридун', 'contact_phone' => '+992901112233']);
    ApplicationStatusChange::query()->forceCreate(['application_id' => $application->id, 'status' => 'accepted', 'created_at' => '2027-02-01 03:15:00']);

    $this->get("/status/{$application->public_id}")
        ->assertOk()
        ->assertDontSee('+992901112233')
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Status')
            ->where('application.number', $application->number)
            ->where('application.status', 'accepted')
            ->has('application.stages', 6)
            ->where('application.stages.0', ['status' => 'accepted', 'reached_at' => '2027-02-01T03:15:00+00:00'])
            ->where('application.stages.1.reached_at', null));
});

test('relatives see time and place, but neither the bill, contacts nor the family link', function () {
    $application = Application::factory()->status(ApplicationStatus::Accepted)->create([
        'address' => 'ул. Айни 45',
        'contact_phone' => '+992901112233',
        'janaza_at' => '2027-02-01 07:40:00',
        'janaza_prayer' => 'zuhr',
    ]);

    $this->get("/j/{$application->share_id}")
        ->assertOk()
        ->assertDontSee('+992901112233')
        ->assertDontSee($application->public_id)
        ->assertInertia(fn (Assert $page) => $page
            ->component('site/Share')
            ->where('application.is_confirmed', true)
            ->where('application.farewell_at', '2027-02-01T06:40:00+00:00')
            ->where('application.farewell_address', 'ул. Айни 45')
            ->where('application.has_stream', false)
            ->missing('application.total'));
});

test('one kind of link does not open the other page', function () {
    $application = Application::factory()->create();

    $this->get("/status/{$application->share_id}")->assertNotFound();
    $this->get("/order/done/{$application->share_id}")->assertNotFound();
    $this->get("/j/{$application->public_id}")->assertNotFound();
    $this->get("/status/{$application->id}")->assertNotFound();
});

test('a hospital address is not shown as the place of farewell', function () {
    $application = Application::factory()->create(['pickup_location' => 'hospital', 'address' => 'Больница №5']);

    $this->get("/j/{$application->share_id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('application.farewell_address', null)
            ->where('application.is_confirmed', false));
});

test('the link for relatives stops working after a cancellation', function () {
    $application = Application::factory()->status(ApplicationStatus::Cancelled)->create();

    $this->get("/j/{$application->share_id}")->assertNotFound();
    $this->get("/status/{$application->public_id}")->assertOk();
});
