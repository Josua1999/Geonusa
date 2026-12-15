<?php

namespace App\Http\Controllers;

use App\Enums\DevelopmentStatus;
use App\Models\Developer;
use App\Models\PowerPlant;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WkpController extends Controller
{
    /**
     * Display the public WKP directory.
     * Supports multi-faceted search, island, province, developer, and status filtering.
     */
    public function index(Request $request): Response
    {
        $query = Wkp::where('published', true)
            ->with(['developer:id,name,slug', 'operator:id,name', 'dataSource:id,name,type', 'powerPlants:id,wkp_id,slug,name,installed_capacity_mw'])
            ->withCount(['fields', 'wells', 'powerPlants', 'manifestations']);

        // Search filter
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%")
                    ->orWhere('regency', 'like', "%{$search}%");
            });
        }

        // Island filter
        if ($request->filled('island')) {
            $query->where('island', $request->island);
        }

        // Province filter
        if ($request->filled('province')) {
            $query->where('province', $request->province);
        }

        // Development status filter
        if ($request->filled('status')) {
            $query->where('development_status', $request->status);
        }

        // Developer filter
        if ($request->filled('developer')) {
            $query->where('developer_id', $request->developer);
        }

        // Optional geographic proximity filter moved from WKP Detail -> WKP Directory
        $nearWkp = null;
        if ($request->filled('near')) {
            $nearWkp = Wkp::where('slug', $request->near)->where('published', true)->first();
        }

        // Sorting
        $sort = $nearWkp ? 'nearest' : $request->get('sort', 'priority');
        switch ($sort) {
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'potential_desc':
                $query->orderByDesc('proven_potential_mwe')
                    ->orderByDesc('estimated_potential_mwe');
                break;
            case 'area_desc':
                $query->orderByDesc('area_km2');
                break;
            case 'newest':
                $query->latest();
                break;
            case 'nearest':
                $query->where('id', '!=', $nearWkp->id);
                break;
            case 'priority':
            default:
                $query->orderByRaw("CASE development_status
                    WHEN 'operation' THEN 1
                    WHEN 'development' THEN 2
                    WHEN 'construction' THEN 3
                    WHEN 'feasibility_study' THEN 4
                    WHEN 'exploration' THEN 5
                    WHEN 'preliminary_survey' THEN 6
                    ELSE 7 END ASC")
                    ->orderByDesc('proven_potential_mwe')
                    ->orderByDesc('estimated_potential_mwe')
                    ->orderBy('name');
                break;
        }

        $heroWkps = (clone $query)
            ->where('development_status', DevelopmentStatus::Operation->value)
            ->get()
            ->map(function ($wkp) {
                $media = GeothermalMediaService::resolveForWkp($wkp);
                $wkp->image_url = $media['image_url'] ?? null;
                $wkp->image_caption = $media['caption'] ?? null;
                $wkp->image_source = $media['source'] ?? null;
                $wkp->power_plant_name = $media['plant_name'] ?? null;
                $wkp->installed_capacity_mw = $media['capacity_mw'] ?? null;

                return $wkp;
            })
            ->values();

        $wkps = $query->paginate(12)->withQueryString();
        $wkps->getCollection()->transform(function ($wkp) {
            $media = GeothermalMediaService::resolveForWkp($wkp);
            $wkp->image_url = $media['image_url'] ?? null;
            $wkp->image_caption = $media['caption'] ?? null;
            $wkp->image_source = $media['source'] ?? null;
            $wkp->power_plant_name = $media['plant_name'] ?? null;
            $wkp->installed_capacity_mw = $media['capacity_mw'] ?? null;

            return $wkp;
        });

        // Unique filter option values from real DB
        $islands = Wkp::where('published', true)->distinct()->pluck('island')->filter()->values();
        $provinces = Wkp::where('published', true)->distinct()->pluck('province')->filter()->sort()->values();
        $developers = Developer::has('wkps')->select('id', 'name')->orderBy('name')->get();

        $statuses = collect(DevelopmentStatus::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ]);

        // Build GeoJSON FeatureCollection of published WKPs for Map Mode
        $allWkps = Wkp::where('published', true)
            ->with(['developer:id,name', 'operator:id,name', 'powerPlants:id,wkp_id,slug,name,installed_capacity_mw'])
            ->get();

        $features = [];
        foreach ($allWkps as $w) {
            $geom = $w->getDecodedGeometry();
            $media = GeothermalMediaService::resolveForWkp($w);
            $bbox = null;
            if ($geom && isset($geom['coordinates'][0])) {
                $minLng = $maxLng = $geom['coordinates'][0][0][0] ?? null;
                $minLat = $maxLat = $geom['coordinates'][0][0][1] ?? null;
                foreach ($geom['coordinates'][0] as $pt) {
                    $minLng = min($minLng, $pt[0]);
                    $maxLng = max($maxLng, $pt[0]);
                    $minLat = min($minLat, $pt[1]);
                    $maxLat = max($maxLat, $pt[1]);
                }
                if (! is_null($minLng)) {
                    $bbox = [$minLng, $minLat, $maxLng, $maxLat];
                }
            }

            if ($geom) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'wkp-poly-'.$w->id,
                    'geometry' => $geom,
                    'bbox' => $bbox,
                    'properties' => [
                        'feature_type' => 'wkp_polygon',
                        'id' => $w->id,
                        'name' => $w->name,
                        'slug' => $w->slug,
                        'code' => $w->code,
                        'province' => $w->province,
                        'regency' => $w->regency,
                        'island' => $w->island,
                        'development_status' => $w->development_status->value,
                        'development_status_label' => $w->development_status->label(),
                        'color' => $w->development_status->color(),
                        'proven_potential_mwe' => (float) $w->proven_potential_mwe,
                        'area_km2' => (float) $w->area_km2,
                        'developer_name' => $w->developer?->name,
                        'latitude' => (float) $w->latitude,
                        'longitude' => (float) $w->longitude,
                        'has_polygon' => true,
                        'bbox' => $bbox,
                        'image_url' => $media['image_url'] ?? null,
                        'image_caption' => $media['caption'] ?? null,
                        'image_source' => $media['source'] ?? null,
                    ],
                ];
            }

            if ($w->latitude && $w->longitude) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'wkp-point-'.$w->id,
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $w->longitude, (float) $w->latitude],
                    ],
                    'properties' => [
                        'feature_type' => 'wkp_point',
                        'id' => $w->id,
                        'name' => $w->name,
                        'slug' => $w->slug,
                        'code' => $w->code,
                        'province' => $w->province,
                        'regency' => $w->regency,
                        'island' => $w->island,
                        'development_status' => $w->development_status->value,
                        'development_status_label' => $w->development_status->label(),
                        'color' => $w->development_status->color(),
                        'proven_potential_mwe' => (float) $w->proven_potential_mwe,
                        'area_km2' => (float) $w->area_km2,
                        'developer_name' => $w->developer?->name,
                        'latitude' => (float) $w->latitude,
                        'longitude' => (float) $w->longitude,
                        'has_polygon' => (bool) $geom,
                        'image_url' => $media['image_url'] ?? null,
                        'image_caption' => $media['caption'] ?? null,
                        'image_source' => $media['source'] ?? null,
                    ],
                ];
            }
        }

        $islandCounts = $allWkps
            ->groupBy(fn ($w) => $w->island ?: 'Lainnya')
            ->map->count()
            ->toArray();

        $installedMw = (float) PowerPlant::where('status', 'operational')->sum('installed_capacity_mw');

        $nearbyList = [];
        if ($nearWkp && $nearWkp->latitude && $nearWkp->longitude) {
            $lat1 = deg2rad((float) $nearWkp->latitude);
            $lng1 = deg2rad((float) $nearWkp->longitude);
            $nearbyList = Wkp::where('published', true)
                ->where('id', '!=', $nearWkp->id)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['id', 'name', 'slug', 'code', 'province', 'island', 'latitude', 'longitude', 'development_status', 'estimated_potential_mwe', 'proven_potential_mwe'])
                ->map(function ($rel) use ($lat1, $lng1) {
                    $lat2 = deg2rad((float) $rel->latitude);
                    $lng2 = deg2rad((float) $rel->longitude);
                    $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;
                    $rel->distance_km = round(6371 * 2 * asin(min(1, sqrt($a))));
                    $rel->development_status_label = $rel->development_status?->label() ?? 'Aktif';

                    return $rel;
                })
                ->sortBy('distance_km')
                ->take(8)
                ->values();
        }

        return Inertia::render('Public/WkpDirectory', [
            'wkps' => $wkps,
            'heroWkps' => $heroWkps,
            'nearWkp' => $nearWkp ? $nearWkp->only(['id', 'name', 'slug', 'province', 'island']) : null,
            'nearbyWkps' => $nearbyList,
            'allGeojson' => [
                'type' => 'FeatureCollection',
                'features' => $features,
            ],
            'filters' => [
                'q' => $request->q ?? '',
                'island' => $request->island ?? '',
                'province' => $request->province ?? '',
                'status' => $request->status ?? '',
                'developer' => $request->developer ?? '',
                'near' => $request->near ?? '',
                'sort' => $sort,
            ],
            'options' => [
                'islands' => $islands,
                'provinces' => $provinces,
                'developers' => $developers,
                'statuses' => $statuses,
            ],
            'totalCount' => $allWkps->count(),
            'summaryStats' => [
                'operationalCount' => $allWkps->where('development_status', DevelopmentStatus::Operation)->count(),
                'installedMw' => round($installedMw, 1),
                'islandCounts' => $islandCounts,
            ],
        ]);
    }

    /**
     * Display the public WKP Intelligence Profile (6 core sections).
     */
    public function show(string $slug): Response
    {
        $wkp = Wkp::where('slug', $slug)
            ->where('published', true)
            ->with([
                'developer',
                'operator',
                'dataSource',
                'fields' => fn ($q) => $q->withCount(['wells', 'manifestations']),
                'wells.dataSource',
                'powerPlants.units',
                'manifestations',
                'infrastructure',
                'projects.dataSource',
                'research.dataSource',
                'datasets.dataSource',
                'documents.dataSource',
                'csrPrograms',
                'communityProfile',
                'environmentalRecords',
                'timelineEvents',
                'spatialFeatures',
            ])
            ->firstOrFail();

        $media = GeothermalMediaService::resolveForWkp($wkp);
        $wkp->image_url = $media['image_url'] ?? null;
        $wkp->image_caption = $media['caption'] ?? null;
        $wkp->image_source = $media['source'] ?? null;

        return Inertia::render('Public/WkpDetail', [
            'wkp' => $wkp,
        ]);
    }
}
