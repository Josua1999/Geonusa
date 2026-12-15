<?php

namespace App\Http\Controllers;

use App\Models\AcademyModule;
use App\Models\Dataset;
use App\Models\Expedition;
use App\Models\NewsArticle;
use App\Models\PowerPlant;
use App\Models\ResearchPublication;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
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
            ->with(['developer:id,name', 'operator:id,name', 'dataSource:id,name,type', 'powerPlants:id,wkp_id,slug,name,installed_capacity_mw'])
            ->withCount(['fields', 'wells', 'powerPlants', 'manifestations'])
            ->latest('published_at')
            ->take(14)
            ->get();

        $featuredWkps->transform(function ($wkp) {
            $media = GeothermalMediaService::resolveForWkp($wkp);
            $wkp->image_url = $media['image_url'] ?? null;
            $wkp->power_plant_name = $media['plant_name'] ?? null;
            $wkp->installed_capacity_mw = $media['capacity_mw'] ?? null;
            $wkp->image_source = $media['source'] ?? null;

            return $wkp;
        });

        $latestNews = NewsArticle::orderBy('published_at', 'desc')->take(3)->get();
        $academyModules = AcademyModule::where('published', true)->orderBy('order_num')->take(3)->get();
        $expeditions = Expedition::with('stops')->orderBy('start_date', 'desc')->take(2)->get();

        return Inertia::render('Public/Home', [
            'stats' => $stats,
            'featuredWkps' => $featuredWkps,
            'mediaCatalog' => GeothermalMediaService::getAll(),
            'latestNews' => $latestNews,
            'academyModules' => $academyModules,
            'expeditions' => $expeditions,
        ]);
    }
}
