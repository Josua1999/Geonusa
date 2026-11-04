<?php

namespace Tests\Feature;

use App\Models\AcademyModule;
use App\Models\Expedition;
use App\Models\GeothermalProject;
use App\Models\NewsArticle;
use App\Models\Organization;
use App\Models\ResearcherProfile;
use App\Models\Wkp;
use Database\Seeders\DataIntelligenceSeeder;
use Database\Seeders\KnowledgePlatformSeeder;
use Database\Seeders\WkpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3KnowledgePlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(WkpSeeder::class);
        $this->seed(DataIntelligenceSeeder::class);
        $this->seed(KnowledgePlatformSeeder::class);
    }

    public function test_academy_index_renders_curriculum_and_stats(): void
    {
        $response = $this->get('/academy');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Academy')
                ->has('modules.data')
                ->has('stats.total_modules')
                ->where('stats.total_modules', 4)
            );
    }

    public function test_academy_module_detail_renders_content_and_cross_references(): void
    {
        $module = AcademyModule::where('slug', 'dasar-sistem-panas-bumi-indonesia')->first();
        $this->assertNotNull($module);

        $response = $this->get("/academy/{$module->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/AcademyDetail')
                ->where('module.slug', $module->slug)
                ->has('module.wkp')
            );
    }

    public function test_academy_module_filter_by_category(): void
    {
        $response = $this->get('/academy?category=geology');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Academy')
                ->where('modules.data.0.category', 'geology')
            );
    }

    public function test_expeditions_index_renders_with_stops_count(): void
    {
        $response = $this->get('/expedition');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Expedition')
                ->has('expeditions.data')
                ->where('stats.total_expeditions', 3)
            );
    }

    public function test_expedition_detail_renders_observation_stops(): void
    {
        $expedition = Expedition::where('slug', 'ekspedisi-dataran-tinggi-dieng')->first();
        $this->assertNotNull($expedition);

        $response = $this->get("/expedition/{$expedition->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/ExpeditionDetail')
                ->where('expedition.slug', $expedition->slug)
                ->has('expedition.stops', 3)
            );
    }

    public function test_organizations_directory_renders(): void
    {
        $response = $this->get('/organizations');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Organizations')
                ->has('organizations.data')
            );
    }

    public function test_organization_detail_renders(): void
    {
        $org = Organization::where('slug', 'itb-geothermal-master-program')->first();
        $this->assertNotNull($org);

        $response = $this->get("/organizations/{$org->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/OrganizationDetail')
                ->where('organization.slug', $org->slug)
                ->has('organization.researchers')
            );
    }

    public function test_researchers_directory_renders(): void
    {
        $response = $this->get('/researchers');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Researchers')
                ->has('researchers.data')
                ->where('stats.total_researchers', 3)
            );
    }

    public function test_researcher_detail_renders_profile_and_ids(): void
    {
        $researcher = ResearcherProfile::where('slug', 'prof-pri-utami')->first();
        $this->assertNotNull($researcher);

        $response = $this->get("/researchers/{$researcher->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/ResearcherDetail')
                ->where('researcher.slug', $researcher->slug)
                ->where('researcher.scopus_id', '6507421189')
            );
    }

    public function test_projects_pipeline_renders(): void
    {
        $response = $this->get('/projects');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Projects')
                ->has('projects.data')
                ->has('stats.total_projects')
            );
    }

    public function test_project_detail_renders_with_wkp(): void
    {
        $project = GeothermalProject::where('slug', 'proyek-pltp-dieng-unit-2')->first();
        $this->assertNotNull($project);

        $response = $this->get("/projects/{$project->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/ProjectDetail')
                ->where('project.slug', $project->slug)
                ->has('project.wkp')
            );
    }

    public function test_news_index_renders_featured_and_categories(): void
    {
        $response = $this->get('/news');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/News')
                ->has('articles.data')
                ->has('featured')
                ->has('categories')
            );
    }

    public function test_news_detail_renders(): void
    {
        $article = NewsArticle::where('slug', 'geonusa-rilis-atlas-geotermal-nusantara-open-gis')->first();
        $this->assertNotNull($article);

        $response = $this->get("/news/{$article->slug}");

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/NewsDetail')
                ->where('article.slug', $article->slug)
            );
    }

    public function test_contact_page_is_accessible(): void
    {
        $response = $this->get('/contact');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Contact')
            );
    }

    public function test_home_page_receives_phase3_data(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Home')
                ->has('latestNews')
                ->has('academyModules')
                ->has('expeditions')
            );
    }
}
