<?php

use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('wkp lahendong tompaso profile renders verified timeline, spatial layers, units, expansion projects, and documents', function () {
    $this->get('/wkp/wkp-lahendong-tompaso')
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/WkpDetail')
            ->where('wkp.slug', 'wkp-lahendong-tompaso')
            ->where('wkp.legal_basis', 'Keputusan Menteri ESDM No. 2067 K/30/MEM/2012')
            ->where('wkp.area_km2', '1066.0000')
            ->has('wkp.timeline_events', 12)
            ->has('wkp.spatial_features', 3)
            ->has('wkp.documents', 8)
            ->has('wkp.projects', 2)
            ->has('wkp.power_plants.0.units', 7)
            ->has('wkp.wells', 4)
            ->has('wkp.csr_programs', 3)
        );
});

test('exploration and development wkps reuse the wkp detail template safely without power plants', function () {
    foreach (['wkp-jaboi', 'wkp-hululais'] as $slug) {
        $this->get('/wkp/'.$slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/WkpDetail')
                ->where('wkp.slug', $slug)
                ->has('wkp.timeline_events')
                ->has('wkp.documents')
            );
    }
});

test('wkp directory supports geographic proximity lookup moved from wkp detail', function () {
    $this->get('/wkp?near=wkp-lahendong-tompaso')
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/WkpDirectory')
            ->where('nearWkp.slug', 'wkp-lahendong-tompaso')
            ->has('nearbyWkps')
        );
});

test('geonusa education hub hosts four level wkp modules and regulatory framework', function () {
    $this->get('/edukasi?wkp=wkp-lahendong-tompaso')
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Education')
            ->has('academyModules')
            ->has('wkpsWithLearning')
            ->where('selectedWkp.slug', 'wkp-lahendong-tompaso')
            ->has('selectedWkp.learning_modules', 4)
        );
});
