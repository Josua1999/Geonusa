<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GeothermalField;
use App\Models\GeothermalWell;
use App\Models\Operator;
use App\Models\PowerPlant;
use App\Models\PowerPlantUnit;
use App\Models\Wkp;
use Illuminate\Http\JsonResponse;

class AnalyticsApiController extends Controller
{
    /**
     * Get national geothermal statistics and capacity aggregates.
     */
    public function national(): JsonResponse
    {
        $totalPotentialMwe = (float) Wkp::where('published', true)->sum('estimated_potential_mwe');
        $totalInstalledMw = (float) PowerPlant::where('status', 'operational')->sum('installed_capacity_mw');

        // Island breakdown
        $islandData = Wkp::where('published', true)
            ->selectRaw('island, count(*) as total_wkp, sum(case when development_status = "operation" then 1 else 0 end) as operational_wkp, sum(coalesce(estimated_potential_mwe, 0)) as potential_mwe')
            ->groupBy('island')
            ->get();

        // Installed capacity per island from power plants
        $installedByIsland = PowerPlant::join('wkp', 'power_plants.wkp_id', '=', 'wkp.id')
            ->where('power_plants.status', 'operational')
            ->selectRaw('wkp.island, sum(power_plants.installed_capacity_mw) as installed_mw')
            ->groupBy('wkp.island')
            ->pluck('installed_mw', 'island');

        $islands = $islandData->map(function ($row) use ($installedByIsland) {
            $island = $row->island;
            $installed = (float) ($installedByIsland[$island] ?? 0.0);

            return [
                'island' => $island,
                'total_wkp' => (int) $row->total_wkp,
                'operational_wkp' => (int) $row->operational_wkp,
                'potential_mwe' => (float) $row->potential_mwe,
                'installed_mw' => $installed,
                'utilization_rate' => $row->potential_mwe > 0 ? round(($installed / $row->potential_mwe) * 100, 1) : 0,
            ];
        });

        // Status breakdown
        $statusBreakdown = Wkp::where('published', true)
            ->selectRaw('development_status, count(*) as count, sum(coalesce(estimated_potential_mwe, 0)) as potential_mwe')
            ->groupBy('development_status')
            ->get();

        // COD Decades
        $units = PowerPlantUnit::whereNotNull('cod_year')
            ->where('status', 'operational')
            ->orderBy('cod_year')
            ->get();

        $timeline = [];
        $cumulativeMw = 0;
        foreach ($units as $u) {
            $year = (int) $u->cod_year;
            $mw = (float) $u->capacity_mw;
            $cumulativeMw += $mw;

            $timeline[] = [
                'year' => $year,
                'unit_name' => $u->name,
                'capacity_mw' => $mw,
                'cumulative_mw' => round($cumulativeMw, 2),
            ];
        }

        // Top Operators
        $operators = Operator::with(['wkpsOperated' => function ($q) {
            $q->with(['powerPlants' => function ($pq) {
                $pq->where('status', 'operational');
            }]);
        }])->get()->map(function ($op) {
            $installedMw = 0;
            foreach ($op->wkpsOperated as $wkp) {
                $installedMw += $wkp->powerPlants->sum('installed_capacity_mw');
            }

            return [
                'name' => $op->name,
                'slug' => $op->slug,
                'installed_mw' => (float) $installedMw,
                'wkp_count' => $op->wkpsOperated->count(),
            ];
        })->filter(fn ($op) => $op['installed_mw'] > 0)->sortByDesc('installed_mw')->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'national_totals' => [
                    'potential_mwe' => $totalPotentialMwe,
                    'installed_mw' => $totalInstalledMw,
                    'national_utilization_percent' => $totalPotentialMwe > 0 ? round(($totalInstalledMw / $totalPotentialMwe) * 100, 2) : 0,
                    'total_wkp' => Wkp::where('published', true)->count(),
                    'total_fields' => GeothermalField::count(),
                    'total_wells' => GeothermalWell::count(),
                    'total_plants' => PowerPlant::count(),
                ],
                'islands' => $islands,
                'status_distribution' => $statusBreakdown,
                'cod_timeline' => $timeline,
                'top_operators' => $operators,
            ],
        ]);
    }
}
