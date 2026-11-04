<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DataIntelligenceSeeder;
use Database\Seeders\KnowledgePlatformSeeder;
use Database\Seeders\WkpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(WkpSeeder::class);
        $this->seed(DataIntelligenceSeeder::class);
        $this->seed(KnowledgePlatformSeeder::class);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->regularUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_guest_cannot_access_admin_entities(): void
    {
        $this->get('/admin/fields')->assertRedirect('/login');
        $this->get('/admin/wells')->assertRedirect('/login');
        $this->get('/admin/power-plants')->assertRedirect('/login');
        $this->get('/admin/datasets')->assertRedirect('/login');
        $this->get('/admin/research')->assertRedirect('/login');
        $this->get('/admin/audit-logs')->assertRedirect('/login');
    }

    public function test_regular_user_forbidden_from_admin_entities(): void
    {
        $this->actingAs($this->regularUser)->get('/admin/fields')->assertForbidden();
        $this->actingAs($this->regularUser)->get('/admin/wells')->assertForbidden();
        $this->actingAs($this->regularUser)->get('/admin/power-plants')->assertForbidden();
    }

    public function test_admin_can_view_fields_management(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/fields');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Fields/Index')
                ->has('fields.data')
            );
    }

    public function test_admin_can_view_wells_management(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/wells');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Wells/Index')
                ->has('wells.data')
            );
    }

    public function test_admin_can_view_power_plants_management(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/power-plants');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/PowerPlants/Index')
                ->has('powerPlants.data')
            );
    }

    public function test_admin_can_view_datasets_management(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/datasets');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Datasets/Index')
                ->has('datasets.data')
            );
    }

    public function test_admin_can_view_research_management(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/research');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Research/Index')
                ->has('publications.data')
            );
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/audit-logs');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data')
            );
    }
}
