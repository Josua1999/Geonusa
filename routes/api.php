<?php

use App\Http\Controllers\Api\V1\AnalyticsApiController;
use App\Http\Controllers\Api\V1\SpatialApiController;
use App\Http\Controllers\Api\V1\WkpApiController;
use App\Http\Controllers\AtlasController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| GEONUSA API v1
| All API routes are prefixed with /api/v1
|
*/

Route::prefix('v1')->group(function () {
    // Atlas Geospatial Endpoints
    Route::get('/atlas/wkp', [AtlasController::class, 'geojson']);

    // WKP Intelligence API
    Route::get('/wkp', [WkpApiController::class, 'index']);
    Route::get('/wkp/{slug}', [WkpApiController::class, 'show']);

    // Spatial Analysis API
    Route::get('/spatial/nearby', [SpatialApiController::class, 'nearby']);

    // National Analytics & Aggregates API
    Route::get('/analytics/national', [AnalyticsApiController::class, 'national']);
});
