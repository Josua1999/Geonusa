<?php

namespace Tests\Feature;

use App\Models\Wkp;
use Database\Seeders\DataIntelligenceSeeder;
use Database\Seeders\KnowledgePlatformSeeder;
use Database\Seeders\WkpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4AdvancedIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(WkpSeeder::class);
        $this->seed(DataIntelligenceSeeder::class);
        $this->seed(KnowledgePlatformSeeder::class);
    }

    public function test_analytics_page_renders_with_aggregates(): void
    {
        $response = $this->get('/analytics');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Analytics')
                ->has('totals.potential_mwe')
                ->has('totals.installed_mw')
                ->has('islands')
                ->has('statusDistribution')
                ->has('codTimeline')
                ->has('topOperators')
            );
    }

    public function test_api_v1_national_analytics_endpoint(): void
    {
        $response = $this->getJson('/api/v1/analytics/national');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'national_totals' => [
                        'potential_mwe',
                        'installed_mw',
                        'national_utilization_percent',
                        'total_wkp',
                        'total_fields',
                        'total_wells',
                        'total_plants',
                    ],
                    'islands',
                    'status_distribution',
                    'cod_timeline',
                    'top_operators',
                ],
            ]);
    }

    public function test_comparison_tool_defaults_to_operational_wkps(): void
    {
        $response = $this->get('/compare');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Compare')
                ->has('allWkps')
                ->has('selectedSlugs')
                ->has('benchmarks')
                ->has('distances')
            );
    }

    public function test_comparison_tool_with_custom_wkp_slugs(): void
    {
        $response = $this->get('/compare?wkps=wkp-kamojang-darajat,wkp-dieng');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Compare')
                ->where('benchmarks.0.slug', 'wkp-kamojang-darajat')
                ->where('benchmarks.1.slug', 'wkp-dieng')
                ->has('distances', 1) // 1 pairwise distance
            );
    }

    public function test_developers_api_docs_page_is_accessible(): void
    {
        $response = $this->get('/developers');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Developers')
            );
    }

    public function test_api_v1_wkp_list_and_filters(): void
    {
        $response = $this->getJson('/api/v1/wkp?island=Jawa&status=operation');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'code',
                            'island',
                            'development_status',
                        ],
                    ],
                ],
            ]);
    }

    public function test_api_v1_wkp_detail_endpoint(): void
    {
        $wkp = Wkp::where('slug', 'wkp-dieng')->first();
        $this->assertNotNull($wkp);

        $response = $this->getJson("/api/v1/wkp/{$wkp->slug}");

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'slug' => 'wkp-dieng',
                    'name' => 'WKP Dieng',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'fields',
                    'wells',
                    'power_plants',
                    'manifestations',
                ],
            ]);
    }

    public function test_api_v1_wkp_detail_not_found(): void
    {
        $response = $this->getJson('/api/v1/wkp/wkp-does-not-exist');

        $response->assertNotFound()
            ->assertJson([
                'status' => 'error',
            ]);
    }

    public function test_api_v1_spatial_nearby_search(): void
    {
        // Dieng Plateau coordinates: Lat -7.2185, Lon 109.9082
        $response = $this->getJson('/api/v1/spatial/nearby?latitude=-7.2185&longitude=109.9082&radius_km=30');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'query' => ['center', 'radius_km'],
                    'wkps',
                    'fields',
                    'wells',
                    'power_plants',
                    'manifestations',
                ],
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['wkps']);
        $this->assertEquals('WKP Dieng', $data['wkps'][0]['name']);
        $this->assertLessThanOrEqual(5.0, $data['wkps'][0]['distance_km']);
    }

    public function test_api_v1_spatial_nearby_validation(): void
    {
        $response = $this->getJson('/api/v1/spatial/nearby');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }
}
