<?php

use App\Models\DataSource;
use App\Models\Organization;
use App\Models\User;
use App\Models\Wkp;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('homepage renders successfully with database stats', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Public/Home')
        ->has('stats')
        ->has('featuredWkps')
    );
});

test('public pages render successfully', function () {
    $this->get('/atlas')->assertStatus(200);
    $this->get('/wkp')->assertStatus(200);
    $this->get('/data')->assertStatus(200);
    $this->get('/research')->assertStatus(200);
    $this->get('/academy')->assertStatus(200);
    $this->get('/expedition')->assertStatus(200);
    $this->get('/about')->assertStatus(200);
});

test('guest cannot access admin dashboard and is redirected to login', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/login');
});

test('standard user cannot access admin dashboard and gets 403', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_USER,
    ]);

    $response = $this->actingAs($user)->get('/admin');

    $response->assertStatus(403);
});

test('admin can access admin dashboard and see stats', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Dashboard')
        ->has('stats')
        ->has('recentLogs')
        ->has('recentWkps')
    );
});

test('database seeder creates organization, admin, and verified data sources', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('organizations', [
        'slug' => 'geonusa-institute',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'admin@geonusa.org',
        'role' => User::ROLE_ADMIN,
    ]);

    $this->assertDatabaseHas('data_sources', [
        'slug' => 'ditjen-ebtke-esdm',
        'type' => 'official',
    ]);

    $this->assertDatabaseHas('data_sources', [
        'slug' => 'badan-geologi-psdmbp',
        'type' => 'official',
    ]);
});

test('user can login and logout', function () {
    $user = User::factory()->create([
        'password' => bcrypt('password123'),
        'role' => User::ROLE_USER,
    ]);

    $loginResponse = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $loginResponse->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);

    $logoutResponse = $this->post('/logout');
    $logoutResponse->assertRedirect('/');
    $this->assertGuest();
});

