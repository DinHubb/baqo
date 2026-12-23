<?php

use App\Models\Package;
use Database\Seeders\CatalogSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page shows the package prices from the database', function () {
    $this->seed(CatalogSeeder::class);
    Package::query()->where('slug', 'asos')->sole()->update(['price' => 4100]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('packages', 3)
        ->where('packages.0.id', 'asos')
        ->where('packages.0.price', 4100));
});

test('the order pages receive the whole catalogue', function (string $uri) {
    $this->seed(CatalogSeeder::class);
    $source = json_decode(file_get_contents(database_path('seeders/data/catalog.json')), true);

    $this->get($uri)->assertInertia(fn (Assert $page) => $page
        ->has('catalog.packages', 3)
        ->has('catalog.extras', 7)
        ->where('catalog.extras.0.includedIn', ['komil', 'vasiyat'])
        ->where('catalog.extras.5.includedIn', ['vasiyat'])
        ->where('catalog.districts', $source['districts'])
        ->where('catalog.mosques.1.district', 'sino')
        ->where('catalog.mosques.1.offset', 10)
        ->where('catalog.cemeteries.2.zone', 'В'));
})->with(['/order', '/order/done', '/tg/order']);

test('inactive items are not offered on the site', function () {
    $this->seed(CatalogSeeder::class);
    Package::query()->where('slug', 'komil')->sole()->update(['is_active' => false]);

    $this->get('/order')->assertInertia(fn (Assert $page) => $page
        ->has('catalog.packages', 2)
        ->where('catalog.packages.1.id', 'vasiyat'));
});

test('seeding the catalogue again keeps edited prices and adds no duplicates', function () {
    $this->seed(CatalogSeeder::class);
    Package::query()->where('slug', 'asos')->sole()->update(['price' => 4100]);

    $this->seed(CatalogSeeder::class);

    $this->assertDatabaseCount('packages', 3);
    $this->assertDatabaseCount('extra_package', 8);
    $this->assertDatabaseHas('packages', ['slug' => 'asos', 'price' => 4100]);
});
