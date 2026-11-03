<?php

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
});
