<?php

use App\Enums\DevelopmentStatus;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\DataSource;
use App\Models\Developer;
use App\Models\User;
use App\Models\Wkp;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('wkp directory renders and returns paginated wkps', function () {
    $response = $this->get('/wkp');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WkpDirectory')
        ->has('wkps.data')
        ->has('filters')
        ->has('options.islands')
        ->has('options.statuses')
        ->where('totalCount', 10)
    );
});

test('wkp directory filters by search and island', function () {
    $response = $this->get('/wkp?q=Kamojang&island=Jawa');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WkpDirectory')
        ->has('wkps.data', 1)
        ->where('wkps.data.0.slug', 'wkp-kamojang-darajat')
    );
});

test('wkp detail renders with comprehensive relationships', function () {
    $response = $this->get('/wkp/wkp-kamojang-darajat');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/WkpDetail')
        ->has('wkp')
        ->where('wkp.slug', 'wkp-kamojang-darajat')
        ->where('wkp.proven_potential_mwe', '235.00')
        ->has('wkp.wells')
        ->has('wkp.power_plants')
        ->has('wkp.manifestations')
        ->has('relatedWkps')
    );
});

test('atlas page renders successfully', function () {
    $response = $this->get('/atlas');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/Atlas')
        ->has('initialStats')
    );
});

test('atlas geojson endpoint returns valid feature collection', function () {
    $response = $this->getJson('/api/v1/atlas/wkp');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'type',
        'features' => [
            '*' => [
                'type',
                'id',
                'geometry' => [
                    'type',
                    'coordinates',
                ],
                'properties' => [
                    'feature_type',
                    'name',
                    'slug',
                ],
            ],
        ],
    ]);

    $data = $response->json();
    expect($data['type'])->toBe('FeatureCollection');
    expect(count($data['features']))->toBeGreaterThan(10);
});

test('atlas geojson endpoint filters by island and status', function () {
    $response = $this->getJson('/api/v1/atlas/wkp?island=Sulawesi');

    $response->assertStatus(200);
    $features = $response->json('features');
    $wkpFeatures = array_filter($features, fn ($f) => ($f['properties']['feature_type'] ?? '') === 'wkp_polygon');

    foreach ($wkpFeatures as $feature) {
        expect($feature['properties']['island'])->toBe('Sulawesi');
    }
});

test('admin wkp index is accessible by admin and displays wkp table', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();

    $response = $this->actingAs($admin)->get('/admin/wkp');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Wkp/Index')
        ->has('wkps.data')
        ->has('statuses')
        ->has('verificationStatuses')
    );
});

test('admin can create wkp with valid geojson and records audit log', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();
    $source = DataSource::first();

    $validPolygon = json_encode([
        'type' => 'Polygon',
        'coordinates' => [[
            [106.8, -6.9],
            [106.9, -6.8],
            [107.0, -6.9],
            [106.8, -6.9],
        ]],
    ]);

    $response = $this->actingAs($admin)->post('/admin/wkp', [
        'name' => 'WKP Cisolok Cisukarame',
        'code' => 'WKP-CSL-99',
        'province' => 'Jawa Barat',
        'regency' => 'Sukabumi',
        'island' => 'Jawa',
        'latitude' => -6.9320000,
        'longitude' => 106.8520000,
        'geometry' => $validPolygon,
        'area_km2' => 75.5,
        'development_status' => 'preliminary_survey',
        'estimated_potential_mwe' => 45.0,
        'proven_potential_mwe' => 0,
        'data_source_id' => $source->id,
        'verification_status' => 'verified',
        'published' => true,
    ]);

    $response->assertRedirect('/admin/wkp');

    $this->assertDatabaseHas('wkp', [
        'code' => 'WKP-CSL-99',
        'name' => 'WKP Cisolok Cisukarame',
        'published' => true,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'created',
        'auditable_type' => Wkp::class,
    ]);
});

test('admin wkp creation rejects invalid geojson', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();

    $response = $this->actingAs($admin)->post('/admin/wkp', [
        'name' => 'WKP Test Invalid',
        'province' => 'Jawa Barat',
        'development_status' => 'exploration',
        'verification_status' => 'unverified',
        'geometry' => 'This is not valid json or geometry',
    ]);

    $response->assertSessionHasErrors(['geometry']);
});

test('admin can toggle wkp publication status', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->first();
    $wkp = Wkp::first();

    $initialStatus = $wkp->published;

    $response = $this->actingAs($admin)->post("/admin/wkp/{$wkp->id}/toggle-publish");

    $response->assertStatus(302);
    $wkp->refresh();

    expect($wkp->published)->toBe(!$initialStatus);

    $this->assertDatabaseHas('audit_logs', [
        'action' => $wkp->published ? 'published' : 'unpublished',
        'auditable_id' => $wkp->id,
    ]);
});

