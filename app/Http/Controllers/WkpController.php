<?php

namespace App\Http\Controllers;

use App\Enums\DevelopmentStatus;
use App\Models\Developer;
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
            ->with(['developer:id,name,slug', 'operator:id,name', 'dataSource:id,name,type'])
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

        // Sorting
        $sort = $request->get('sort', 'name_asc');
        switch ($sort) {
            case 'potential_desc':
                $query->orderByDesc('proven_potential_mwe');
                break;
            case 'area_desc':
                $query->orderByDesc('area_km2');
                break;
            case 'newest':
                $query->latest();
                break;
            case 'name_asc':
            default:
                $query->orderBy('name');
                break;
        }

        $wkps = $query->paginate(12)->withQueryString();
        $wkps->getCollection()->transform(function ($wkp) {
            $media = GeothermalMediaService::getMediaForSlug($wkp->slug);
            $wkp->image_url = $media['image_url'] ?? null;
            $wkp->image_caption = $media['caption'] ?? null;
            $wkp->image_source = $media['source'] ?? null;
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
            ->with(['developer:id,name', 'operator:id,name'])
            ->get();

        $features = [];
        foreach ($allWkps as $w) {
            $geom = $w->getDecodedGeometry();
            $media = GeothermalMediaService::getMediaForSlug($w->slug);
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

        return Inertia::render('Public/WkpDirectory', [
            'wkps' => $wkps,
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
                'sort' => $sort,
            ],
            'options' => [
                'islands' => $islands,
                'provinces' => $provinces,
                'developers' => $developers,
                'statuses' => $statuses,
            ],
            'totalCount' => Wkp::where('published', true)->count(),
        ]);
    }

    /**
     * Display the comprehensive WKP Detail Profile (14 sections).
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
                'wells',
                'powerPlants.units',
                'manifestations',
                'infrastructure',
                'projects',
                'research',
                'datasets',
                'documents',
            ])
            ->firstOrFail();

        $media = GeothermalMediaService::getMediaForSlug($wkp->slug);
        $wkp->image_url = $media['image_url'] ?? null;
        $wkp->image_caption = $media['caption'] ?? null;
        $wkp->image_source = $media['source'] ?? null;

        // Related WKPs in the same island or province
        $relatedWkps = Wkp::where('published', true)
            ->where('id', '!=', $wkp->id)
            ->where(function ($q) use ($wkp) {
                $q->where('island', $wkp->island)
                    ->orWhere('province', $wkp->province);
            })
            ->take(3)
            ->get(['id', 'name', 'slug', 'province', 'development_status', 'proven_potential_mwe']);

        return Inertia::render('Public/WkpDetail', [
            'wkp' => $wkp,
            'relatedWkps' => $relatedWkps,
        ]);
    }
}
