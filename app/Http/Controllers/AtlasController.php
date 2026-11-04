<?php

namespace App\Http\Controllers;

use App\Models\PowerPlant;
use App\Models\Wkp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AtlasController extends Controller
{
    /**
     * Display the Geothermal Atlas frontend view.
     */
    public function index(Request $request): Response
    {
        $stats = [
            'total_wkp' => Wkp::where('published', true)->count(),
            'total_mwe' => (float) Wkp::where('published', true)->sum('proven_potential_mwe'),
            'provinces_count' => Wkp::where('published', true)->distinct('province')->count('province'),
        ];

        $geojson = $this->buildGeojson($request);

        return Inertia::render('Public/Atlas', [
            'initialStats' => $stats,
            'initialGeojson' => $geojson,
        ]);
    }

    /**
     * Return GeoJSON FeatureCollection for MapLibre GL JS rendering.
     * Includes WKP polygons and center points with attribute properties.
     */
    public function geojson(Request $request): JsonResponse
    {
        return response()->json($this->buildGeojson($request));
    }

    /**
     * Build the GeoJSON FeatureCollection array.
     */
    public function buildGeojson(Request $request): array
    {
        $query = Wkp::where('published', true)
            ->with(['developer:id,name', 'operator:id,name', 'dataSource:id,name,type']);

        // Filter by island
        if ($request->filled('island')) {
            $query->where('island', $request->island);
        }

        // Filter by development status
        if ($request->filled('status')) {
            $query->where('development_status', $request->status);
        }

        // Filter by search query
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $wkps = $query->get();

        $features = [];

        foreach ($wkps as $wkp) {
            $geometry = $wkp->getDecodedGeometry();

            // 1. Polygon Feature (if available)
            if ($geometry) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'wkp-poly-'.$wkp->id,
                    'geometry' => $geometry,
                    'properties' => [
                        'feature_type' => 'wkp_polygon',
                        'id' => $wkp->id,
                        'name' => $wkp->name,
                        'slug' => $wkp->slug,
                        'code' => $wkp->code,
                        'province' => $wkp->province,
                        'island' => $wkp->island,
                        'development_status' => $wkp->development_status->value,
                        'development_status_label' => $wkp->development_status->label(),
                        'color' => $wkp->development_status->color(),
                        'verification_status' => $wkp->verification_status->value,
                        'estimated_potential_mwe' => (float) $wkp->estimated_potential_mwe,
                        'proven_potential_mwe' => (float) $wkp->proven_potential_mwe,
                        'area_km2' => (float) $wkp->area_km2,
                        'elevation_m' => $wkp->elevation_m,
                        'developer_name' => $wkp->developer?->name,
                        'operator_name' => $wkp->operator?->name,
                        'reservoir_type' => $wkp->reservoir_type,
                        'data_source' => $wkp->dataSource?->name,
                    ],
                ];
            }

            // 2. Point Feature (for pin/cluster/labels)
            if ($wkp->latitude && $wkp->longitude) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'wkp-point-'.$wkp->id,
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $wkp->longitude, (float) $wkp->latitude],
                    ],
                    'properties' => [
                        'feature_type' => 'wkp_point',
                        'id' => $wkp->id,
                        'name' => $wkp->name,
                        'slug' => $wkp->slug,
                        'code' => $wkp->code,
                        'province' => $wkp->province,
                        'island' => $wkp->island,
                        'development_status' => $wkp->development_status->value,
                        'development_status_label' => $wkp->development_status->label(),
                        'color' => $wkp->development_status->color(),
                        'proven_potential_mwe' => (float) $wkp->proven_potential_mwe,
                        'developer_name' => $wkp->developer?->name,
                    ],
                ];
            }
        }

        // Also query operational power plants for map overlay
        $powerPlants = PowerPlant::where('status', 'operational')->get();
        foreach ($powerPlants as $pltp) {
            if ($pltp->latitude && $pltp->longitude) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'pltp-'.$pltp->id,
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $pltp->longitude, (float) $pltp->latitude],
                    ],
                    'properties' => [
                        'feature_type' => 'power_plant',
                        'id' => $pltp->id,
                        'name' => $pltp->name,
                        'slug' => $pltp->slug,
                        'installed_capacity_mw' => (float) $pltp->installed_capacity_mw,
                        'type' => $pltp->type,
                        'status' => $pltp->status,
                    ],
                ];
            }
        }

        return [
            'type' => 'FeatureCollection',
            'crs' => [
                'type' => 'name',
                'properties' => [
                    'name' => 'urn:ogc:def:crs:OGC:1.3:CRS84',
                ],
            ],
            'features' => $features,
        ];
    }
}
