<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\WkpController as AdminWkpController;
use App\Http\Controllers\AtlasController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WkpController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes — GEONUSA Platform
|--------------------------------------------------------------------------
*/

// Public Website
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/atlas', [AtlasController::class, 'index'])->name('atlas');
Route::get('/wkp', [WkpController::class, 'index'])->name('wkp.index');
Route::get('/wkp/{slug}', [WkpController::class, 'show'])->name('wkp.show');

Route::get('/data', function () {
    return Inertia::render('Public/DataExplorer');
})->name('data.index');

Route::get('/research', function () {
    return Inertia::render('Public/Research');
})->name('research.index');

Route::get('/academy', function () {
    return Inertia::render('Public/Academy');
})->name('academy.index');

Route::get('/expedition', function () {
    return Inertia::render('Public/Expedition');
})->name('expedition.index');

Route::get('/about', function () {
    return Inertia::render('Public/About');
})->name('about');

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

    // Placeholders for related administrative entities
    Route::get('/fields', function () {
        return Inertia::render('Admin/Fields/Index');
    })->name('fields.index');

    Route::get('/wells', function () {
        return Inertia::render('Admin/Wells/Index');
    })->name('wells.index');

    Route::get('/power-plants', function () {
        return Inertia::render('Admin/PowerPlants/Index');
    })->name('power-plants.index');

    Route::get('/geospatial', function () {
        return Inertia::render('Admin/Geospatial/Index');
    })->name('geospatial.index');

    Route::get('/datasets', function () {
        return Inertia::render('Admin/Datasets/Index');
    })->name('datasets.index');

    Route::get('/research', function () {
        return Inertia::render('Admin/Research/Index');
    })->name('research.index');

    Route::get('/audit-logs', function () {
        return Inertia::render('Admin/AuditLogs/Index');
    })->name('audit-logs.index');
});
