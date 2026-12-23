<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role as RoleEnum;
use App\Models\Application;
use App\Models\Cemetery;
use App\Models\Extra;
use App\Models\Mosque;
use App\Models\Package;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(CatalogSeeder::class);
    $this->operator = User::factory()->withRole(RoleEnum::Operator)->create();
    $this->moderator = User::factory()->withRole(RoleEnum::Moderator)->create();
    $this->package = Package::query()->where('slug', 'asos')->sole();
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function staffApplicationPayload(Package $package, array $changes = []): array
{
    return [
        'contact_name' => 'Фаридун',
        'contact_phone' => '+992 90 000-00-00',
        'gender' => 'male',
        'age_group' => 'adult',
        'pickup_location' => 'home',
        'has_lift' => false,
        'has_plot' => false,
        'package_id' => $package->id,
        ...$changes,
    ];
}

it('hides applications from users without the permission', function () {
    $application = Application::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->get(route('crm.applications.index'))->assertForbidden();
    $this->get(route('crm.applications.show', $application))->assertForbidden();
    $this->post(route('crm.applications.store'), staffApplicationPayload($this->package))->assertForbidden();
    $this->put(route('crm.applications.status.update', $application), ['status' => 'accepted'])->assertForbidden();
});

it('lists applications newest first', function () {
    $older = Application::factory()->create();
    $newer = Application::factory()->create();

    $this->actingAs($this->operator)->get(route('crm.applications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/applications/Index')
            ->where('applications.data.0.number', $newer->number)
            ->where('applications.data.1.number', $older->number));
});

it('finds an application by number, names and phone', function (Closure $search) {
    Application::factory()->create(['contact_name' => 'Другой', 'contact_phone' => '+992911111111']);
    $wanted = Application::factory()->create([
        'contact_name' => 'Фаридун Назаров',
        'deceased_name' => 'Абдулло Раҳимов',
        'contact_phone' => '+992 (90) 555-44-33',
    ]);

    $this->actingAs($this->operator)->get(route('crm.applications.index', ['search' => $search($wanted)]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('applications.data', 1)
            ->where('applications.data.0.id', $wanted->id));
})->with([
    'latin number' => [fn (Application $application) => $application->number],
    'cyrillic number' => [fn (Application $application) => 'А-'.(1000 + $application->id)],
    'bare number' => [fn (Application $application) => (string) (1000 + $application->id)],
    'contact' => [fn () => 'Назаров'],
    'deceased' => [fn () => 'Раҳимов'],
    'phone without separators' => [fn () => '905554433'],
    'phone with other separators' => [fn () => '90 555 44'],
]);

it('filters by status and by applications in work', function () {
    foreach ([ApplicationStatus::New, ApplicationStatus::Farewell, ApplicationStatus::Completed, ApplicationStatus::Cancelled] as $status) {
        Application::factory()->status($status)->create();
    }

    $this->actingAs($this->operator);

    $this->get(route('crm.applications.index', ['status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('applications.data', 2)
            ->where('applications.data.0.status', 'farewell')
            ->where('applications.data.1.status', 'new'));
    $this->get(route('crm.applications.index', ['status' => 'cancelled']))
        ->assertInertia(fn (Assert $page) => $page->has('applications.data', 1));
});

it('registers a phone application with the least data', function () {
    $response = $this->actingAs($this->operator)
        ->post(route('crm.applications.store'), staffApplicationPayload($this->package));

    $application = Application::query()->sole();
    $response->assertSessionHasNoErrors()->assertRedirect(route('crm.applications.show', $application));
    expect($application->source->value)->toBe('phone');
    expect($application->created_by_id)->toBe($this->operator->id);
    expect($application->janaza_at)->toBeNull();
    expect($application->total)->toBe(3900);
});

it('stores the janaza time of the city in utc', function () {
    $this->actingAs($this->operator)->post(route('crm.applications.store'), staffApplicationPayload($this->package, [
        'janaza_date' => '2027-02-01',
        'janaza_time' => '12:40',
        'janaza_prayer' => 'zuhr',
        'mosque_id' => Mosque::query()->value('id'),
        'cemetery_id' => Cemetery::query()->value('id'),
        'extras' => [Extra::query()->where('slug', 'bus')->value('id')],
    ]))->assertSessionHasNoErrors();

    $application = Application::query()->sole();
    expect($application->janaza_at->format('Y-m-d H:i'))->toBe('2027-02-01 07:40');
    expect($application->total)->toBe(3900 + 700);

    $this->get(route('crm.applications.edit', $application))
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/applications/Edit')
            ->where('application.janaza_date', '2027-02-01')
            ->where('application.janaza_time', '12:40')
            ->has('application.extras', 1)
            ->has('prayerTimes', 14));
});

it('rejects invalid details', function (array $changes, string $field) {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 12:00', 'Asia/Dushanbe'));

    $this->actingAs($this->operator)
        ->post(route('crm.applications.store'), staffApplicationPayload($this->package, $changes))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('applications');
})->with([
    'no phone' => [['contact_phone' => ''], 'contact_phone'],
    'unknown package' => [['package_id' => 999999], 'package_id'],
    'janaza date without time' => [['janaza_date' => '2027-02-01'], 'janaza_time'],
    'janaza time without date' => [['janaza_time' => '12:40'], 'janaza_date'],
    'death in the future' => [['died_on' => '2027-02-02'], 'died_on'],
]);

it('updates the details and drops the map point of an old address', function () {
    $application = Application::factory()->create([
        'package_id' => $this->package->id, 'address' => 'ул. Айни 45', 'latitude' => 38.5, 'longitude' => 68.7,
    ]);
    $this->actingAs($this->operator);

    $this->put(route('crm.applications.update', $application), staffApplicationPayload($this->package, [
        'address' => 'ул. Айни 45', 'deceased_name' => 'Абдулло Раҳимов',
    ]))->assertRedirect(route('crm.applications.show', $application));
    expect($application->fresh()->deceased_name)->toBe('Абдулло Раҳимов');
    expect($application->fresh()->latitude)->toBe(38.5);

    $this->put(route('crm.applications.update', $application), staffApplicationPayload($this->package, ['address' => 'ул. Рудаки 1']));
    expect($application->fresh()->latitude)->toBeNull();
});

it('keeps a hidden package selectable only where it is already used', function () {
    $this->package->update(['is_active' => false]);
    $application = Application::factory()->create(['package_id' => $this->package->id]);
    $this->actingAs($this->operator);
    $offered = fn (string $url): array => array_column($this->get($url)->inertiaProps('catalog.packages'), 'id');

    expect($offered(route('crm.applications.edit', $application)))->toContain($this->package->id);
    expect($offered(route('crm.applications.create')))->not->toContain($this->package->id);
});

it('does not let anyone edit a finished application', function (ApplicationStatus $status) {
    $application = Application::factory()->status($status)->create();
    $this->actingAs($this->moderator);

    $this->get(route('crm.applications.edit', $application))->assertForbidden();
    $this->put(route('crm.applications.update', $application), staffApplicationPayload($this->package))->assertForbidden();
})->with([ApplicationStatus::Completed, ApplicationStatus::Cancelled]);

it('shows the details, history and allowed actions', function () {
    $this->actingAs($this->operator)->post(route('crm.applications.store'), staffApplicationPayload($this->package));
    $application = Application::query()->sole();
    $this->put(route('crm.applications.status.update', $application), ['status' => 'accepted']);

    $this->get(route('crm.applications.show', $application))
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/applications/Show')
            ->where('application.status', 'accepted')
            ->where('application.next_status', 'grave_preparation')
            ->has('application.history', 2)
            ->where('application.history.1.user', $this->operator->name)
            ->where('can', ['update' => true, 'cancel' => false, 'revert' => false]));

    $this->actingAs($this->moderator)->get(route('crm.applications.show', $application))
        ->assertInertia(fn (Assert $page) => $page->where('can', ['update' => true, 'cancel' => true, 'revert' => true]));
});

it('does not skip a stage on a repeated click', function () {
    $application = Application::factory()->create();
    $this->actingAs($this->operator);

    $this->put(route('crm.applications.status.update', $application), ['status' => 'accepted']);
    $this->put(route('crm.applications.status.update', $application), ['status' => 'accepted'])
        ->assertRedirect(route('crm.applications.show', $application));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Accepted);
    expect($application->statusChanges()->count())->toBe(1);
});

it('lets only a moderator cancel, with a reason', function () {
    $application = Application::factory()->create();
    $url = route('crm.applications.status.update', $application);

    $this->actingAs($this->operator)->put($url, ['status' => 'cancelled', 'cancel_reason' => 'Дубль'])->assertForbidden();
    $this->actingAs($this->moderator)->put($url, ['status' => 'cancelled'])->assertSessionHasErrors('cancel_reason');
    expect($application->fresh()->status)->toBe(ApplicationStatus::New);

    $this->put($url, ['status' => 'cancelled', 'cancel_reason' => 'Дубль'])->assertSessionHasNoErrors();
    expect($application->fresh()->status)->toBe(ApplicationStatus::Cancelled);
    expect($application->fresh()->cancel_reason)->toBe('Дубль');
});

it('leaves a finished application alone', function () {
    $application = Application::factory()->status(ApplicationStatus::Completed)->create();

    $this->actingAs($this->operator)
        ->put(route('crm.applications.status.update', $application), ['status' => 'cancelled', 'cancel_reason' => 'Дубль'])
        ->assertRedirect(route('crm.applications.show', $application));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Completed);
});

it('lets only a moderator return the previous stage', function () {
    $application = Application::factory()->status(ApplicationStatus::Farewell)->create();
    $url = route('crm.applications.status.destroy', $application);

    $this->actingAs($this->operator)->delete($url, ['status' => 'washers_on_site'])->assertForbidden();
    $this->actingAs($this->moderator)->delete($url, ['status' => 'washers_on_site'])->assertRedirect();
    expect($application->fresh()->status)->toBe(ApplicationStatus::WashersOnSite);

    // A second click still names the stage that has already been returned to.
    $this->delete($url, ['status' => 'washers_on_site']);
    expect($application->fresh()->status)->toBe(ApplicationStatus::WashersOnSite);
});
