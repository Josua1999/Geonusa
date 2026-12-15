<?php

use App\Models\GeothermalField;
use App\Models\GeothermalWell;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('field explorer renders with paginated fields and wkp filter', function () {
    $response = $this->get('/fields');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/FieldExplorer')
        ->has('fields.data')
        ->has('filters')
        ->has('wkps')
        ->where('totalCount', 9)
    );
});

test('field detail renders with wells and parent wkp', function () {
    $field = GeothermalField::where('slug', 'kamojang-field')->first();

    $response = $this->get("/fields/{$field->slug}");

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/FieldDetail')
        ->has('field')
        ->where('field.slug', 'kamojang-field')
        ->has('field.wells')
        ->has('field.wkp')
    );
});

test('well explorer renders with stats and drilling catalog', function () {
    $response = $this->get('/wells');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WellExplorer')
        ->has('wells.data')
        ->has('stats')
        ->has('wellTypes')
        ->where('totalCount', 13)
    );
});

test('well explorer filters by well type and minimum temperature', function () {
    $response = $this->get('/wells?well_type=production&min_temp=250');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WellExplorer')
        ->has('wells.data')
    );
});

test('well detail renders with technical downhole specs', function () {
    $well = GeothermalWell::where('code', 'KMJ-03')->first();

    $response = $this->get("/wells/{$well->id}");

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WellDetail')
        ->has('well')
        ->where('well.code', 'KMJ-03')
        ->where('well.temperature_c', '140.00')
    );
});

test('power plant explorer renders with installed mw and units stats', function () {
    $response = $this->get('/power-plants');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/PowerPlantExplorer')
        ->has('powerPlants.data')
        ->has('stats')
        ->where('stats.total_plants', 18)
        ->where('stats.total_units', 40)
    );
});

test('power plant detail renders with generator units table', function () {
    $response = $this->get('/power-plants/pltp-kamojang');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/PowerPlantDetail')
        ->has('powerPlant')
        ->where('powerPlant.slug', 'pltp-kamojang')
        ->where('powerPlant.installed_capacity_mw', '235.00')
        ->has('powerPlant.units', 5)
    );
});

test('removed data and research public routes return 404', function () {
    $this->get('/data')->assertStatus(404);
    $this->get('/research')->assertStatus(404);
    $this->get('/research/forty-years-kamojang-vapour-dominated-field')->assertStatus(404);
});

test('admin geospatial endpoint validates geojson geometry and bounds', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();

    $geojson = json_encode([
        'type' => 'Polygon',
        'coordinates' => [[
            [107.5, -7.1],
            [107.8, -7.1],
            [107.8, -7.3],
            [107.5, -7.1],
        ]],
    ]);

    $response = $this->actingAs($admin)->postJson('/admin/geospatial/validate', [
        'geojson' => $geojson,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'valid' => true,
        'type' => 'Polygon',
        'within_indonesia' => true,
        'crs' => 'EPSG:4326 (WGS 84)',
    ]);
});
