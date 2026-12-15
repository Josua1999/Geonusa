<?php

use App\Models\GeothermalMediaAsset;
use App\Models\PowerPlant;
use App\Models\User;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    GeothermalMediaService::flushCache();
});

test('guests and non-admin users cannot access centralized media hub', function () {
    $this->get('/admin/media')->assertRedirect('/login');
    $this->post('/admin/media', [])->assertRedirect('/login');

    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user)->get('/admin/media')->assertForbidden();
    $this->actingAs($user)->post('/admin/media', [])->assertForbidden();
});

test('admin can view centralized media hub with wkp and power plants', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

    $response = $this->actingAs($admin)->get('/admin/media');

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Admin/Media/Index')
        ->has('items')
        ->has('presets')
        ->has('stats')
    );
});

test('admin upload updates wkp and linked pltp centrally across home, explorer, atlas, and power plant pages', function () {
    Storage::fake('public');

    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $wkp = Wkp::where('slug', 'wkp-wayang-windu')->firstOrFail();
    $plant = PowerPlant::where('wkp_id', $wkp->id)->first();

    $file = UploadedFile::fake()->image('wayang-new.jpg', 1600, 900);

    $response = $this->actingAs($admin)->post('/admin/media', [
        'slug' => $wkp->slug,
        'entity_type' => 'wkp',
        'entity_id' => $wkp->id,
        'image' => $file,
        'caption' => 'Foto Udara Baru PLTP Wayang Windu',
        'source' => 'Tim Survei GEONUSA 2026',
        'sync_linked' => true,
    ]);

    $response->assertRedirect();

    $asset = GeothermalMediaAsset::where('slug', $wkp->slug)->firstOrFail();
    expect($asset->image_url)->toStartWith('/storage/geothermal-media/');
    expect($asset->storage_path)->not->toBeNull();
    Storage::disk('public')->assertExists($asset->storage_path);

    if ($plant) {
        $plantAsset = GeothermalMediaAsset::where('slug', $plant->slug)->firstOrFail();
        expect($plantAsset->image_url)->toBe($asset->image_url);
    }

    // 1. Verify WKP Detail uses new centralized media
    $this->get('/wkp/'.$wkp->slug)
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->where('wkp.image_url', fn ($url) => str_contains((string) $url, $asset->image_url))
        );

    // 2. Verify WKP Directory Hero uses new centralized media
    $this->get('/wkp')
        ->assertStatus(200)
        ->assertInertia(function ($page) use ($wkp, $asset) {
            $heroWkps = collect($page->toArray()['props']['heroWkps']);
            $entry = $heroWkps->firstWhere('slug', $wkp->slug);
            expect($entry)->not->toBeNull();
            expect($entry['image_url'])->toContain($asset->image_url);
        });

    // 3. Verify Home (Beranda) mediaCatalog and featuredWkps use new centralized media
    $this->get('/')
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->where("mediaCatalog.{$wkp->slug}.image_url", fn ($url) => str_contains((string) $url, $asset->image_url))
        );

    // 4. Verify Geothermal Atlas API returns new centralized media
    $atlasRes = $this->getJson('/api/v1/atlas/wkp')->assertStatus(200)->json();
    $atlasFeatures = collect($atlasRes['features'] ?? []);
    $wkpPoint = $atlasFeatures->first(fn ($f) => ($f['properties']['slug'] ?? null) === $wkp->slug);
    expect($wkpPoint)->not->toBeNull();
    expect($wkpPoint['properties']['image_url'])->toContain($asset->image_url);

    // 5. Verify PowerPlant Detail resolves centralized media
    if ($plant) {
        $this->get('/power-plants/'.$plant->slug)
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('powerPlant.image_url', fn ($url) => str_contains((string) $url, $asset->image_url))
            );
    }
});

test('admin can reset custom media override back to default and remove unused uploaded file', function () {
    Storage::fake('public');

    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $wkp = Wkp::where('slug', 'wkp-dieng')->firstOrFail();

    $this->actingAs($admin)->post('/admin/media', [
        'slug' => $wkp->slug,
        'entity_type' => 'wkp',
        'entity_id' => $wkp->id,
        'image' => UploadedFile::fake()->image('dieng-temp.jpg', 1200, 675),
        'caption' => 'Temporary Custom Dieng',
        'sync_linked' => false,
    ])->assertRedirect();

    $asset = GeothermalMediaAsset::where('slug', $wkp->slug)->firstOrFail();
    $storedPath = $asset->storage_path;
    Storage::disk('public')->assertExists($storedPath);

    $this->actingAs($admin)
        ->delete('/admin/media/'.$wkp->slug)
        ->assertRedirect();

    expect(GeothermalMediaAsset::where('slug', $wkp->slug)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($storedPath);

    $restored = GeothermalMediaService::getMediaForSlug($wkp->slug);
    expect($restored['image_url'])->toStartWith('/images/pltp/pltp-dieng.jpg');
});

test('admin media endpoint rejects unsafe preset url schemes', function () {
    $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    $wkp = Wkp::where('slug', 'wkp-kamojang-darajat')->firstOrFail();

    $this->actingAs($admin)
        ->post('/admin/media', [
            'slug' => $wkp->slug,
            'entity_type' => 'wkp',
            'entity_id' => $wkp->id,
            'preset_url' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('preset_url');
});
