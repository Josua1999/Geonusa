<?php

namespace App\Http\Controllers;

use App\Models\GeothermalField;
use App\Models\GeothermalManifestation;
use App\Models\GeothermalWell;
use App\Models\Infrastructure;
use App\Models\PowerPlant;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
            'total_fields' => GeothermalField::count(),
            'total_wells' => GeothermalWell::count(),
            'total_manifestations' => GeothermalManifestation::count(),
            'total_power_plants' => PowerPlant::where('status', 'operational')->count(),
        ];

        $geojson = $this->buildGeojson($request);

        return Inertia::render('Public/Atlas', [
            'initialStats' => $stats,
            'initialGeojson' => $geojson,
        ]);
    }

    /**
     * Return GeoJSON FeatureCollection for MapLibre GL JS rendering.
     */
    public function geojson(Request $request): JsonResponse
    {
        return response()->json($this->buildGeojson($request));
    }

    /**
     * Build the multi-layer GeoJSON FeatureCollection array.
     * Supports 8 independent layers:
     * 1. WKP Boundaries (Polygons)
     * 2. Geothermal Fields
     * 3. Wells (Downhole PTS)
     * 4. Geothermal Manifestations
     * 5. Power Plants (PLTP)
     * 6. Infrastructure (Pipelines, Substations)
     * 7. Geological Structures (Fault Lineaments, Volcanic Arc Axis)
     * 8. Research Locations (MT Sounding, Seismic Arrays)
     */
    public function buildGeojson(Request $request): array
    {
        $query = Wkp::where('published', true)
            ->with([
                'developer:id,name',
                'operator:id,name',
                'dataSource:id,name,type',
                'powerPlants:id,wkp_id,name,installed_capacity_mw',
            ])
            ->withCount([
                'fields',
                'wells',
                'powerPlants',
                'manifestations',
                'infrastructure',
                'researchPublications',
                'datasets',
            ]);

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

        // ─── 1. WKP Boundaries & Center Points ─────────────────────────────
        foreach ($wkps as $wkp) {
            $geometry = $wkp->getDecodedGeometry();
            $media = GeothermalMediaService::getMediaForSlug($wkp->slug);
            $activePlant = $wkp->powerPlants->first();
            $installedCap = $wkp->powerPlants->sum('installed_capacity_mw');
            $plantName = $media['plant_name'] ?? ($activePlant?->name ?? null);

            // Calculate polygon bounding box
            $bbox = null;
            if ($geometry && isset($geometry['coordinates'][0])) {
                $minLng = $maxLng = $geometry['coordinates'][0][0][0] ?? null;
                $minLat = $maxLat = $geometry['coordinates'][0][0][1] ?? null;
                foreach ($geometry['coordinates'][0] as $pt) {
                    $minLng = min($minLng, $pt[0]);
                    $maxLng = max($maxLng, $pt[0]);
                    $minLat = min($minLat, $pt[1]);
                    $maxLat = max($maxLat, $pt[1]);
                }
                if (! is_null($minLng)) {
                    $bbox = [$minLng, $minLat, $maxLng, $maxLat];
                }
            }

            // Polygon Feature
            if ($geometry) {
                $features[] = [
                    'type' => 'Feature',
                    'id' => 'wkp-poly-'.$wkp->id,
                    'geometry' => $geometry,
                    'bbox' => $bbox,
                    'properties' => [
                        'feature_type' => 'wkp_polygon',
                        'id' => $wkp->id,
                        'wkp_id' => $wkp->id,
                        'name' => $wkp->name,
                        'slug' => $wkp->slug,
                        'code' => $wkp->code,
                        'province' => $wkp->province,
                        'regency' => $wkp->regency,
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
                        'latitude' => (float) $wkp->latitude,
                        'longitude' => (float) $wkp->longitude,
                        'has_polygon' => true,
                        'bbox' => $bbox,
                        'image_url' => $media['image_url'] ?? null,
                        'image_caption' => $media['caption'] ?? null,
                        'image_source' => $media['source'] ?? null,
                        'power_plant_name' => $plantName,
                        'installed_capacity_mw' => $installedCap > 0 ? (float) $installedCap : null,
                        'fields_count' => $wkp->fields_count,
                        'wells_count' => $wkp->wells_count,
                        'power_plants_count' => $wkp->power_plants_count,
                        'manifestations_count' => $wkp->manifestations_count,
                        'infrastructure_count' => $wkp->infrastructure_count,
                        'research_count' => $wkp->research_publications_count,
                        'datasets_count' => $wkp->datasets_count,
                    ],
                ];
            }

            // Centroid Point Feature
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
                        'wkp_id' => $wkp->id,
                        'name' => $wkp->name,
                        'slug' => $wkp->slug,
                        'code' => $wkp->code,
                        'province' => $wkp->province,
                        'regency' => $wkp->regency,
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
                        'latitude' => (float) $wkp->latitude,
                        'longitude' => (float) $wkp->longitude,
                        'has_polygon' => (bool) $geometry,
                        'bbox' => $bbox,
                        'image_url' => $media['image_url'] ?? null,
                        'image_caption' => $media['caption'] ?? null,
                        'image_source' => $media['source'] ?? null,
                        'power_plant_name' => $plantName,
                        'installed_capacity_mw' => $installedCap > 0 ? (float) $installedCap : null,
                        'fields_count' => $wkp->fields_count,
                        'wells_count' => $wkp->wells_count,
                        'power_plants_count' => $wkp->power_plants_count,
                        'manifestations_count' => $wkp->manifestations_count,
                        'infrastructure_count' => $wkp->infrastructure_count,
                        'research_count' => $wkp->research_publications_count,
                        'datasets_count' => $wkp->datasets_count,
                    ],
                ];
            }
        }

        // ─── 2. Geothermal Fields ─────────────────────────────────────────
        $fields = GeothermalField::with('wkp:id,name,slug')->whereNotNull('latitude')->whereNotNull('longitude')->get();
        foreach ($fields as $field) {
            $features[] = [
                'type' => 'Feature',
                'id' => 'field-'.$field->id,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $field->longitude, (float) $field->latitude],
                ],
                'properties' => [
                    'feature_type' => 'geothermal_field',
                    'id' => $field->id,
                    'name' => $field->name,
                    'slug' => $field->slug,
                    'code' => $field->code,
                    'field_type' => $field->field_type,
                    'status' => $field->status,
                    'area_km2' => (float) $field->area_km2,
                    'wkp_id' => $field->wkp_id,
                    'wkp_name' => $field->wkp?->name,
                    'wkp_slug' => $field->wkp?->slug,
                ],
            ];
        }

        // ─── 3. Geothermal Deep Wells (Downhole PTS) ──────────────────────
        $wells = GeothermalWell::with('wkp:id,name,slug')->whereNotNull('latitude')->whereNotNull('longitude')->get();
        foreach ($wells as $well) {
            $features[] = [
                'type' => 'Feature',
                'id' => 'well-'.$well->id,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $well->longitude, (float) $well->latitude],
                ],
                'properties' => [
                    'feature_type' => 'geothermal_well',
                    'id' => $well->id,
                    'name' => $well->name,
                    'slug' => $well->code ? Str::slug($well->code) : Str::slug($well->name),
                    'code' => $well->code,
                    'well_type' => $well->well_type->value ?? $well->well_type,
                    'well_type_label' => is_object($well->well_type) && method_exists($well->well_type, 'label') ? $well->well_type->label() : ucfirst($well->well_type),
                    'depth_m' => (float) $well->depth_m,
                    'temperature_c' => (float) $well->temperature_c,
                    'pressure_bar' => (float) $well->pressure_bar,
                    'flow_rate_tph' => (float) $well->flow_rate_tph,
                    'status' => $well->status,
                    'wkp_id' => $well->wkp_id,
                    'wkp_name' => $well->wkp?->name,
                    'wkp_slug' => $well->wkp?->slug,
                ],
            ];
        }

        // ─── 4. Geothermal Manifestations ─────────────────────────────────
        $manifestations = GeothermalManifestation::with('wkp:id,name,slug')->whereNotNull('latitude')->whereNotNull('longitude')->get();
        foreach ($manifestations as $m) {
            $features[] = [
                'type' => 'Feature',
                'id' => 'manifestation-'.$m->id,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $m->longitude, (float) $m->latitude],
                ],
                'properties' => [
                    'feature_type' => 'geothermal_manifestation',
                    'id' => $m->id,
                    'name' => $m->name,
                    'slug' => Str::slug($m->name),
                    'type' => $m->type,
                    'type_label' => ucfirst(str_replace('_', ' ', $m->type)),
                    'temperature_c' => (float) $m->temperature_c,
                    'ph' => (float) $m->ph,
                    'flow_rate_lps' => (float) $m->flow_rate_lps,
                    'description' => $m->description,
                    'wkp_id' => $m->wkp_id,
                    'wkp_name' => $m->wkp?->name,
                    'wkp_slug' => $m->wkp?->slug,
                ],
            ];
        }

        // ─── 5. Power Plants (PLTP) ───────────────────────────────────────
        $powerPlants = PowerPlant::with('wkp:id,name,slug,regency,province')->where('status', 'operational')->get();
        foreach ($powerPlants as $pltp) {
            if ($pltp->latitude && $pltp->longitude) {
                $location = $pltp->wkp?->regency ?: ($pltp->wkp?->province ?: 'Indonesia');
                $media = GeothermalMediaService::getMediaForSlug($pltp->slug)
                    ?? ($pltp->wkp ? GeothermalMediaService::getMediaForSlug($pltp->wkp->slug) : null);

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
                        'code' => $pltp->code,
                        'installed_capacity_mw' => (float) $pltp->installed_capacity_mw,
                        'capacity_label' => $pltp->name.' ('.round($pltp->installed_capacity_mw).' MW)',
                        'location_label' => $location,
                        'full_callout' => $pltp->name.' ('.round($pltp->installed_capacity_mw).' MW)'."\n".$location,
                        'type' => $pltp->type,
                        'status' => $pltp->status,
                        'wkp_id' => $pltp->wkp_id,
                        'wkp_name' => $pltp->wkp?->name,
                        'wkp_slug' => $pltp->wkp?->slug,
                        'image_url' => $media['image_url'] ?? null,
                        'image_caption' => $media['caption'] ?? null,
                        'image_source' => $media['source'] ?? null,
                        'power_plant_name' => $pltp->name,
                    ],
                ];
            }
        }

        // ─── 6. Infrastructure ────────────────────────────────────────────
        $infrastructures = Infrastructure::with('wkp:id,name,slug')->whereNotNull('latitude')->whereNotNull('longitude')->get();
        foreach ($infrastructures as $infra) {
            $features[] = [
                'type' => 'Feature',
                'id' => 'infra-'.$infra->id,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $infra->longitude, (float) $infra->latitude],
                ],
                'properties' => [
                    'feature_type' => 'infrastructure',
                    'id' => $infra->id,
                    'name' => $infra->name,
                    'slug' => Str::slug($infra->name),
                    'type' => $infra->type,
                    'status' => $infra->status,
                    'description' => $infra->description,
                    'wkp_id' => $infra->wkp_id,
                    'wkp_name' => $infra->wkp?->name,
                    'wkp_slug' => $infra->wkp?->slug,
                ],
            ];
        }

        // ─── 7. Geological Information (Tectonic & Volcanic Arcs) ─────────
        $geologicalStructures = [
            [
                'id' => 'geo-sunda-arc',
                'name' => 'Busur Magmatik Vulkanik Sunda (Sunda Volcanic Front)',
                'structure_type' => 'volcanic_arc',
                'description' => 'Jalur sabuk gunung api aktif tumbukan lempeng Indo-Australia dan Eurasia, sumber utama panas bumi Indonesia.',
                'trend' => 'NW-SE / W-E',
                'coordinates' => [
                    [95.30, 5.50],
                    [98.50, 2.90],
                    [99.10, 1.85],
                    [101.18, -1.50],
                    [104.58, -5.26],
                    [106.72, -6.73],
                    [107.41, -7.16],
                    [107.79, -7.15],
                    [109.91, -7.22],
                    [114.24, -8.06],
                    [118.50, -8.60],
                    [121.00, -8.70],
                ],
            ],
            [
                'id' => 'geo-sumatra-fault',
                'name' => 'Zona Sesar Besar Sumatera (Great Sumatran Fault — Semangko Zone)',
                'structure_type' => 'strike_slip_fault',
                'description' => 'Sistem sesar geser menganan aktif sepanjang 1.900 km, mengontrol pembentukan cekungan graben dan permeabilitas panas bumi.',
                'trend' => 'NW-SE',
                'coordinates' => [
                    [95.80, 5.30],
                    [97.50, 3.80],
                    [99.08, 1.84],
                    [100.50, 0.20],
                    [101.17, -1.49],
                    [102.80, -3.40],
                    [104.60, -5.28],
                    [105.80, -6.00],
                ],
            ],
            [
                'id' => 'geo-cimandiri-fault',
                'name' => 'Kelurusan Sesar Cimandiri — Lembang — Gandapura',
                'structure_type' => 'fault_zone',
                'description' => 'Struktur patahan aktif Jawa Barat yang membatasi cekungan intramontana dan mengontrol fluida Kamojang, Wayang Windu, dan Patuha.',
                'trend' => 'ENE-WSW',
                'coordinates' => [
                    [106.50, -6.95],
                    [107.00, -6.92],
                    [107.60, -6.82],
                    [107.79, -7.15],
                    [108.30, -7.35],
                ],
            ],
            [
                'id' => 'geo-sangihe-arc',
                'name' => 'Busur Vulkanik Sangihe — Minahasa',
                'structure_type' => 'volcanic_arc',
                'description' => 'Jalur vulkanisme aktif subduksi ganda Laut Maluku yang mengendalikan sistem hidrotermal Lahendong-Tompaso.',
                'trend' => 'SSW-NNE',
                'coordinates' => [
                    [124.50, 0.90],
                    [124.86, 1.24],
                    [125.10, 1.70],
                    [125.40, 2.80],
                ],
            ],
        ];

        foreach ($geologicalStructures as $geo) {
            $features[] = [
                'type' => 'Feature',
                'id' => $geo['id'],
                'geometry' => [
                    'type' => 'LineString',
                    'coordinates' => $geo['coordinates'],
                ],
                'properties' => [
                    'feature_type' => 'geological_structure',
                    'id' => $geo['id'],
                    'name' => $geo['name'],
                    'slug' => $geo['id'],
                    'structure_type' => $geo['structure_type'],
                    'description' => $geo['description'],
                    'trend' => $geo['trend'],
                ],
            ];
        }

        // ─── 8. Research Locations (MT & Seismic Survey Stations) ─────────
        $researchLocations = [
            [
                'id' => 'res-kmj-mt01',
                'name' => 'Stasiun MT KMJ-MT-01 (Audio-Magnetotelluric Sounding)',
                'method' => 'Magnetotelluric',
                'station_code' => 'KMJ-MT-01',
                'target' => 'Pendefinisian batas konduktif clay cap (smektit/ilit) dan reservoir uap kering',
                'institution' => 'Pusat Riset Geoteknologi BRIN & ITB',
                'latitude' => -7.1505000,
                'longitude' => 107.7945000,
                'wkp_id' => 1,
                'wkp_name' => 'WKP Kamojang - Darajat',
            ],
            [
                'id' => 'res-dng-seis04',
                'name' => 'Stasiun MEQ DNG-SEIS-04 (Microearthquake Seismic Array)',
                'method' => 'Microearthquake (MEQ)',
                'station_code' => 'DNG-SEIS-04',
                'target' => 'Pemantauan mikroseismik rekahan alami dan migrasi fluida bawah permukaan Sileri',
                'institution' => 'Badan Geologi ESDM & Geo Dipa Energi',
                'latitude' => -7.2135000,
                'longitude' => 109.8970000,
                'wkp_id' => 3,
                'wkp_name' => 'WKP Dieng',
            ],
            [
                'id' => 'res-slk-iso02',
                'name' => 'Stasiun Geokimia Isotop Awibengkok SLK-ISO-02',
                'method' => 'Isotope Geochemistry',
                'station_code' => 'SLK-ISO-02',
                'target' => 'Analisis isotop stabil d18O dan d2H asal-usul air meteorik reservoir',
                'institution' => 'Universitas Indonesia & Star Energy',
                'latitude' => -6.7310000,
                'longitude' => 106.7225000,
                'wkp_id' => 9,
                'wkp_name' => 'WKP Gunung Salak',
            ],
            [
                'id' => 'res-lhd-grav03',
                'name' => 'Stasiun Gravimetri Presisi Tinggi Tompaso LHD-GRAV-03',
                'method' => 'Precision Gravity',
                'station_code' => 'LHD-GRAV-03',
                'target' => 'Monitoring defisit massa fluida dan laju recharge alami reservoir',
                'institution' => 'Universitas Sam Ratulangi & Pertamina Geothermal Energy',
                'latitude' => 1.2370000,
                'longitude' => 124.8570000,
                'wkp_id' => 6,
                'wkp_name' => 'WKP Lahendong - Tompaso',
            ],
            [
                'id' => 'res-srl-mt08',
                'name' => 'Stasiun MT Dalam Sarulla SRL-MT-08',
                'method' => 'Deep Magnetotelluric',
                'station_code' => 'SRL-MT-08',
                'target' => 'Pencitraan 3D heat source magmatik dan sesar Semangko hingga kedalaman 6 km',
                'institution' => 'GEONUSA Institute & Sarulla Operations',
                'latitude' => 1.8475000,
                'longitude' => 99.0840000,
                'wkp_id' => 4,
                'wkp_name' => 'WKP Sarulla',
            ],
            [
                'id' => 'res-ubl-amt05',
                'name' => 'Stasiun AMT Profil Ulubelu UBL-AMT-05',
                'method' => 'Audio-MT',
                'station_code' => 'UBL-AMT-05',
                'target' => 'Pemetaan profil resistivitas dangkal zona permeabel outflow Way Panas',
                'institution' => 'PSDMBP Badan Geologi',
                'latitude' => -5.2595000,
                'longitude' => 104.5865000,
                'wkp_id' => 5,
                'wkp_name' => 'WKP Ulubelu',
            ],
        ];

        foreach ($researchLocations as $res) {
            $features[] = [
                'type' => 'Feature',
                'id' => $res['id'],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $res['longitude'], (float) $res['latitude']],
                ],
                'properties' => [
                    'feature_type' => 'research_location',
                    'id' => $res['id'],
                    'name' => $res['name'],
                    'slug' => $res['id'],
                    'method' => $res['method'],
                    'station_code' => $res['station_code'],
                    'target' => $res['target'],
                    'institution' => $res['institution'],
                    'wkp_id' => $res['wkp_id'],
                    'wkp_name' => $res['wkp_name'],
                ],
            ];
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
