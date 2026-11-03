<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\GeothermalField;
use App\Models\GeothermalWell;
use App\Models\PowerPlant;
use App\Models\ResearchPublication;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Public Homepage.
     * Displays real verified summary data and featured exploration points.
     */
    public function index(Request $request): Response
    {
        $stats = [
            'total_wkp' => Wkp::where('published', true)->count(),
            'operational_wkp' => Wkp::where('published', true)->where('development_status', 'operation')->count(),
            'total_power_plants' => PowerPlant::count(),
            'total_installed_mw' => PowerPlant::where('status', 'operational')->sum('installed_capacity_mw') ?: 0,
            'total_publications' => ResearchPublication::count(),
            'total_datasets' => Dataset::count(),
        ];

        // Featured published WKPs with valid data
        $featuredWkps = Wkp::where('published', true)
            ->with(['developer:id,name', 'operator:id,name', 'dataSource:id,name,type'])
            ->withCount(['fields', 'wells', 'powerPlants', 'manifestations'])
            ->latest('published_at')
            ->take(6)
            ->get();

        return Inertia::render('Public/Home', [
            'stats' => $stats,
            'featuredWkps' => $featuredWkps,
        ]);
    }
}

