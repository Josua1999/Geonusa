<?php

namespace App\Http\Controllers;

use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ComparisonController extends Controller
{
    /**
     * Display the WKP side-by-side technical comparison and benchmarking tool.
     */
    public function index(Request $request): Response
    {
        $allWkps = Wkp::where('published', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'island', 'province', 'development_status']);

        $selectedSlugs = $request->filled('wkps')
            ? array_filter(explode(',', (string) $request->input('wkps')))
            : [];

        if (empty($selectedSlugs)) {
            // Default to top 2 operational WKPs
            $defaultWkps = Wkp::where('published', true)
                ->where('development_status', 'operation')
                ->take(2)
                ->pluck('slug')
                ->toArray();
            $selectedSlugs = $defaultWkps;
        }

        // Limit comparison to at most 4 WKPs
        $selectedSlugs = array_slice($selectedSlugs, 0, 4);

        $comparedWkps = Wkp::whereIn('slug', $selectedSlugs)
            ->where('published', true)
            ->with([
                'developer',
                'operator',
                'dataSource',
                'fields',
                'wells',
                'powerPlants.units',
                'manifestations',
                'researchPublications',
            ])
            ->get()
            ->sortBy(function ($wkp) use ($selectedSlugs) {
                return array_search($wkp->slug, $selectedSlugs);
            })
            ->values();

        // Calculate benchmarking metrics for each WKP
        $benchmarks = $comparedWkps->map(function ($wkp) {
            $totalWells = $wkp->wells->count();
            $prodWells = $wkp->wells->where('well_type', 'production')->count();
            $injWells = $wkp->wells->where('well_type', 'injection')->count();
            $explorationWells = $wkp->wells->where('well_type', 'exploration')->count();

            $maxTemp = $wkp->wells->max('max_temperature_c') ?: 0;
            $maxPressure = $wkp->wells->max('max_pressure_bar') ?: 0;

            $installedMw = $wkp->powerPlants->where('status', 'operational')->sum('installed_capacity_mw') ?: 0;
            $potentialMwe = (float) $wkp->estimated_potential_mwe ?: 0;
            $areaKm2 = (float) $wkp->area_km2 ?: 0;

            $firstCod = null;
            foreach ($wkp->powerPlants as $plant) {
                foreach ($plant->units as $u) {
                    if ($u->cod_year && (! $firstCod || $u->cod_year < $firstCod)) {
                        $firstCod = $u->cod_year;
                    }
                }
            }

            return [
                'id' => $wkp->id,
                'name' => $wkp->name,
                'slug' => $wkp->slug,
                'code' => $wkp->code,
                'island' => $wkp->island,
                'province' => $wkp->province,
                'regency' => $wkp->regency,
                'latitude' => (float) $wkp->latitude,
                'longitude' => (float) $wkp->longitude,
                'status' => $wkp->development_status,
                'developer' => $wkp->developer?->name ?: 'N/A',
                'operator' => $wkp->operator?->name ?: 'N/A',
                'area_km2' => $areaKm2,
                'potential_mwe' => $potentialMwe,
                'installed_mw' => (float) $installedMw,
                'utilization_rate' => $potentialMwe > 0 ? round(($installedMw / $potentialMwe) * 100, 1) : 0,
                'power_density_mw_km2' => $areaKm2 > 0 ? round($installedMw / $areaKm2, 2) : 0,
                'total_wells' => $totalWells,
                'prod_wells' => $prodWells,
                'inj_wells' => $injWells,
                'exploration_wells' => $explorationWells,
                'max_temperature_c' => (float) $maxTemp,
                'max_pressure_bar' => (float) $maxPressure,
                'manifestations_count' => $wkp->manifestations->count(),
                'plants_count' => $wkp->powerPlants->count(),
                'first_cod_year' => $firstCod,
                'publications_count' => $wkp->researchPublications->count(),
                'provenance_verified' => $wkp->verification_status === 'verified',
            ];
        });

        // Compute pairwise distances
        $distances = [];
        $benchArray = $benchmarks->values()->all();
        $count = count($benchArray);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $dist = $this->haversineDistance(
                    $benchArray[$i]['latitude'],
                    $benchArray[$i]['longitude'],
                    $benchArray[$j]['latitude'],
                    $benchArray[$j]['longitude']
                );
                $distances[] = [
                    'from' => $benchArray[$i]['name'],
                    'to' => $benchArray[$j]['name'],
                    'distance_km' => round($dist, 1),
                ];
            }
        }

        return Inertia::render('Public/Compare', [
            'allWkps' => $allWkps,
            'selectedSlugs' => $selectedSlugs,
            'benchmarks' => $benchmarks,
            'distances' => $distances,
        ]);
    }

    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }
}
