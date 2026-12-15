<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\GeothermalField;
use App\Models\GeothermalMediaAsset;
use App\Models\GeothermalWell;
use App\Models\PowerPlant;
use App\Models\ResearchPublication;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the administrative dashboard.
     * All statistics are derived from real database records.
     */
    public function index(Request $request): Response
    {
        $totalWkp = Wkp::count();
        $verifiedWkp = Wkp::where('verification_status', 'verified')
            ->orWhere('verification_status', 'official')
            ->count();
        $publishedWkp = Wkp::where('published', true)->count();
        $totalFields = GeothermalField::count();
        $totalWells = GeothermalWell::count();
        $totalPowerPlants = PowerPlant::count();
        $totalDatasets = Dataset::count();
        $totalResearch = ResearchPublication::count();
        $customMediaCount = GeothermalMediaAsset::count();
        $mediaCoveredWkp = Wkp::all(['id', 'slug'])
            ->filter(fn (Wkp $w) => GeothermalMediaService::getMediaForSlug($w->slug) !== null)
            ->count();

        // Recent activity from real audit logs
        $recentLogs = AuditLog::with('user:id,name,email')
            ->latest()
            ->take(8)
            ->get();

        // Recent WKP additions
        $recentWkps = Wkp::select('id', 'name', 'slug', 'code', 'province', 'development_status', 'verification_status', 'published', 'created_at')
            ->latest()
            ->take(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_wkp' => $totalWkp,
                'verified_wkp' => $verifiedWkp,
                'published_wkp' => $publishedWkp,
                'total_fields' => $totalFields,
                'total_wells' => $totalWells,
                'total_power_plants' => $totalPowerPlants,
                'total_datasets' => $totalDatasets,
                'total_research' => $totalResearch,
                'media_custom_count' => $customMediaCount,
                'media_covered_wkp' => $mediaCoveredWkp,
                'completeness_avg' => $totalWkp > 0 ? round(($verifiedWkp / $totalWkp) * 100) : 0,
            ],
            'recentLogs' => $recentLogs,
            'recentWkps' => $recentWkps,
        ]);
    }
}
