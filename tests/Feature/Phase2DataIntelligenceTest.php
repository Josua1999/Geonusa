<?php

use App\Enums\AccessLevel;
use App\Enums\WellType;
use App\Models\Dataset;
use App\Models\GeothermalField;
use App\Models\GeothermalWell;
use App\Models\PowerPlant;
use App\Models\ResearchPublication;
use App\Models\User;
use App\Models\Wkp;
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
        ->where('totalCount', 9)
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
        ->where('stats.total_plants', 9)
        ->where('stats.total_units', 29)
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

test('data explorer renders with dataset categories and formats', function () {
    $response = $this->get('/data');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/DataExplorer')
        ->has('datasets.data')
        ->has('categories')
        ->has('formats')
        ->where('totalCount', 4)
    );
});

test('guest can download public dataset and increments download counter', function () {
    $publicDataset = Dataset::where('access_level', AccessLevel::Public)->first();
    $initialDownloads = $publicDataset->download_count;

    $response = $this->get("/data/{$publicDataset->id}/download");

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/json');

    $publicDataset->refresh();
    expect($publicDataset->download_count)->toBe($initialDownloads + 1);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'downloaded',
        'auditable_type' => Dataset::class,
        'auditable_id' => $publicDataset->id,
    ]);
});

test('guest is blocked from downloading restricted dataset', function () {
    $restrictedDataset = Dataset::where('access_level', AccessLevel::Restricted)->first();

    $response = $this->get("/data/{$restrictedDataset->id}/download");

    $response->assertStatus(403);
});

test('admin can download restricted dataset', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();
    $restrictedDataset = Dataset::where('access_level', AccessLevel::Restricted)->first();

    $response = $this->actingAs($admin)->get("/data/{$restrictedDataset->id}/download");

    $response->assertStatus(200);
});

test('research repository renders with publications and citations', function () {
    $response = $this->get('/research');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/Research')
        ->has('publications.data')
        ->has('types')
        ->where('totalCount', 4)
    );
});

test('research detail renders with abstract and doi', function () {
    $response = $this->get('/research/forty-years-kamojang-vapour-dominated-field');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/ResearchDetail')
        ->has('publication')
        ->where('publication.slug', 'forty-years-kamojang-vapour-dominated-field')
        ->where('publication.doi', '10.1016/j.geothermics.2021.102145')
    );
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

