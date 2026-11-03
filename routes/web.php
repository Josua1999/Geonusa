<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes — GEONUSA Platform
|--------------------------------------------------------------------------
*/

// Public Website
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/atlas', function () {
    return Inertia::render('Public/Atlas', [
        'title' => 'Geothermal Atlas Indonesia',
    ]);
})->name('atlas');

Route::get('/wkp', function () {
    return Inertia::render('Public/WkpDirectory', [
        'title' => 'WKP Directory',
    ]);
})->name('wkp.index');

Route::get('/wkp/{slug}', function ($slug) {
    return Inertia::render('Public/WkpDetail', [
        'slug' => $slug,
    ]);
})->name('wkp.show');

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

// Administrative Dashboard
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/wkp', function () {
        return Inertia::render('Admin/Wkp/Index');
    })->name('wkp.index');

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
