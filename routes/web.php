<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DatasetController as AdminDatasetController;
use App\Http\Controllers\Admin\FieldController as AdminFieldController;
use App\Http\Controllers\Admin\GeospatialController as AdminGeospatialController;
use App\Http\Controllers\Admin\PowerPlantController as AdminPowerPlantController;
use App\Http\Controllers\Admin\ResearchController as AdminResearchController;
use App\Http\Controllers\Admin\WellController as AdminWellController;
use App\Http\Controllers\Admin\WkpController as AdminWkpController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AtlasController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\ExpeditionController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PowerPlantController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ResearchController;
use App\Http\Controllers\ResearcherController;
use App\Http\Controllers\WellController;
use App\Http\Controllers\WkpController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes — GEONUSA Platform
|--------------------------------------------------------------------------
*/

// Public Website & Core Intelligence Explorers
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/atlas', [AtlasController::class, 'index'])->name('atlas');

// WKP Intelligence
Route::get('/wkp', [WkpController::class, 'index'])->name('wkp.index');
Route::get('/wkp/{slug}', [WkpController::class, 'show'])->name('wkp.show');

// Fields Explorer
Route::get('/fields', [FieldController::class, 'index'])->name('fields.index');
Route::get('/fields/{slug}', [FieldController::class, 'show'])->name('fields.show');

// Wells Explorer
Route::get('/wells', [WellController::class, 'index'])->name('wells.index');
Route::get('/wells/{id}', [WellController::class, 'show'])->name('wells.show');

// Power Plants Explorer
Route::get('/power-plants', [PowerPlantController::class, 'index'])->name('power-plants.index');
Route::get('/power-plants/{slug}', [PowerPlantController::class, 'show'])->name('power-plants.show');

// Datasets Explorer
Route::get('/data', [DatasetController::class, 'index'])->name('data.index');
Route::get('/data/{slug}', [DatasetController::class, 'show'])->name('data.show');
Route::get('/data/{dataset:id}/download', [DatasetController::class, 'download'])->name('data.download');

// Research & Publications Repository
Route::get('/research', [ResearchController::class, 'index'])->name('research.index');
Route::get('/research/{slug}', [ResearchController::class, 'show'])->name('research.show');

// Geothermal Academy
Route::get('/academy', [AcademyController::class, 'index'])->name('academy.index');
Route::get('/academy/{academyModule:slug}', [AcademyController::class, 'show'])->name('academy.show');

// Nusantara Expeditions
Route::get('/expedition', [ExpeditionController::class, 'index'])->name('expedition.index');
Route::get('/expedition/{expedition:slug}', [ExpeditionController::class, 'show'])->name('expedition.show');

// Organizations Directory
Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
Route::get('/organizations/{organization:slug}', [OrganizationController::class, 'show'])->name('organizations.show');

// Researcher Profiles
Route::get('/researchers', [ResearcherController::class, 'index'])->name('researchers.index');
Route::get('/researchers/{researcherProfile:slug}', [ResearcherController::class, 'show'])->name('researchers.show');

// Geothermal Projects
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{geothermalProject:slug}', [ProjectController::class, 'show'])->name('projects.show');

// News & Updates
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{newsArticle:slug}', [NewsController::class, 'show'])->name('news.show');

// Advanced Intelligence & Analytics
Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
Route::get('/compare', [ComparisonController::class, 'index'])->name('compare.index');
Route::get('/developers', function () {
    return Inertia::render('Public/Developers');
})->name('developers.index');

Route::get('/about', function () {
    return Inertia::render('Public/About');
})->name('about');

Route::get('/contact', function () {
    return Inertia::render('Public/Contact');
})->name('contact');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Administrative Control Center
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // WKP Management
    Route::get('/wkp', [AdminWkpController::class, 'index'])->name('wkp.index');
    Route::get('/wkp/create', [AdminWkpController::class, 'create'])->name('wkp.create');
    Route::post('/wkp', [AdminWkpController::class, 'store'])->name('wkp.store');
    Route::get('/wkp/{wkp:id}/edit', [AdminWkpController::class, 'edit'])->name('wkp.edit');
    Route::put('/wkp/{wkp:id}', [AdminWkpController::class, 'update'])->name('wkp.update');
    Route::delete('/wkp/{wkp:id}', [AdminWkpController::class, 'destroy'])->name('wkp.destroy');
    Route::post('/wkp/{wkp:id}/toggle-publish', [AdminWkpController::class, 'togglePublish'])->name('wkp.toggle-publish');

    // Geospatial Layer Management
    Route::get('/geospatial', [AdminGeospatialController::class, 'index'])->name('geospatial.index');
    Route::post('/geospatial/validate', [AdminGeospatialController::class, 'validateGeometry'])->name('geospatial.validate');

    // Entities Management
    Route::get('/fields', [AdminFieldController::class, 'index'])->name('fields.index');
    Route::get('/wells', [AdminWellController::class, 'index'])->name('wells.index');
    Route::get('/power-plants', [AdminPowerPlantController::class, 'index'])->name('power-plants.index');
    Route::get('/datasets', [AdminDatasetController::class, 'index'])->name('datasets.index');
    Route::get('/research', [AdminResearchController::class, 'index'])->name('research.index');
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
});
