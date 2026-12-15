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
            'operating_wkp_count' => Wkp::where('published', true)->where('development_status', 'operation')->count(),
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
                'powerPlants:id,wkp_id,name,slug,installed_capacity_mw,latitude,longitude,status',
                'powerPlants.units',
            ])
            ->withCount([
                'fields',
                'wells',
                'powerPlants',
                'manifestations',
                'infrastructure',
                'researchPublications',
                'datasets',
                'csrPrograms',
                'environmentalRecords',
                'learningModules',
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
        $pltpGridIndex = $this->loadPltpGridIndex();

        // ─── 1. WKP Boundaries & Exact PLTP / WKP Map Points ─────────────
        foreach ($wkps as $wkp) {
            $geometry = $wkp->getDecodedGeometry();
            $media = GeothermalMediaService::resolveForWkp($wkp);
            $activePlant = $wkp->powerPlants->first();
            $installedCap = $wkp->powerPlants->sum('installed_capacity_mw');
            $plantName = $media['plant_name'] ?? ($activePlant?->name ?? null);
            $plantsPayload = $wkp->powerPlants->map(fn ($pl) => $this->plantPayload($pl))->values()->all();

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
                        'plants' => $plantsPayload,
                        'installed_capacity_mw' => $installedCap > 0 ? (float) $installedCap : null,
                        'fields_count' => $wkp->fields_count,
                        'wells_count' => $wkp->wells_count,
                        'power_plants_count' => $wkp->power_plants_count,
                        'manifestations_count' => $wkp->manifestations_count,
                        'infrastructure_count' => $wkp->infrastructure_count,
                        'research_count' => $wkp->research_publications_count,
                        'datasets_count' => $wkp->datasets_count,
                        'csr_count' => $wkp->csr_programs_count,
                        'env_count' => $wkp->environmental_records_count,
                        'learning_count' => $wkp->learning_modules_count,
                    ],
                ];
            }

            // PLTP & WKP Point Features: tempatkan unit-unit PLTP langsung di peta pada koordinat RUPTL & IPM
            $pointTargets = $this->resolveWkpMapPoints($wkp, $installedCap, $plantName);

            foreach ($pointTargets as $idx => $pt) {
                $ptLat = (float) ($pt['lat'] ?? 0);
                $ptLon = (float) ($pt['lon'] ?? 0);
                if (! $ptLat || ! $ptLon) {
                    continue;
                }

                $isPltp = (bool) ($pt['is_pltp'] ?? false);
                $ptName = $pt['name'] ?? $plantName;
                $ptCap = (float) ($pt['mw'] ?? 0);
                $featureId = $idx > 0
                    ? 'wkp-point-'.$wkp->id.'-unit-'.($idx + 1)
                    : 'wkp-point-'.$wkp->id;
                $pltpLabel = $isPltp
                    ? ($ptCap > 0 ? $ptName."\n".rtrim(rtrim(number_format($ptCap, 1, '.', ''), '0'), '.').' MW' : $ptName)
                    : $wkp->name;

                $gridMeta = $this->matchPltpGridIntegration($pt['gen_id'] ?? null, $ptLat, $ptLon, $pltpGridIndex);

                $pointMedia = $media;
                if ($isPltp && $ptName) {
                    $matchedPlant = $wkp->powerPlants->first(
                        fn ($pl) => strcasecmp((string) $pl->name, (string) $ptName) === 0
                    );
                    $plantSlug = $matchedPlant?->slug ?: Str::slug((string) $ptName);
                    $plantCandidate = GeothermalMediaService::getMediaForSlug($plantSlug);
                    if ($plantCandidate !== null && (($plantCandidate['is_custom'] ?? false) || ! ($media['is_custom'] ?? false))) {
                        $pointMedia = $plantCandidate;
                    }
                }

                $features[] = [
                    'type' => 'Feature',
                    'id' => $featureId,
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$ptLon, $ptLat],
                    ],
                    'properties' => array_merge([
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
                        'latitude' => $ptLat,
                        'longitude' => $ptLon,
                        'has_polygon' => (bool) $geometry,
                        'bbox' => $bbox,
                        'image_url' => $pointMedia['image_url'] ?? null,
                        'image_caption' => $pointMedia['caption'] ?? null,
                        'image_source' => $pointMedia['source'] ?? null,
                        'power_plant_name' => $ptName,
                        'is_pltp' => $isPltp,
                        'pltp_label' => $pltpLabel,
                        'is_primary_wkp_point' => ($idx === 0),
                        'unit_capacity_mw' => $ptCap > 0 ? $ptCap : null,
                        'wkp_installed_capacity_mw' => $installedCap > 0 ? (float) $installedCap : null,
                        'installed_capacity_mw' => $ptCap > 0 ? $ptCap : null,
                        'full_callout' => ($ptName ?: $wkp->name).($ptCap > 0 ? ' ('.round($ptCap).' MW)' : '')."\n".($wkp->regency ?: $wkp->province),
                        'fields_count' => $wkp->fields_count,
                        'wells_count' => $wkp->wells_count,
                        'power_plants_count' => $wkp->power_plants_count,
                        'manifestations_count' => $wkp->manifestations_count,
                        'infrastructure_count' => $wkp->infrastructure_count,
                        'research_count' => $wkp->research_publications_count,
                        'datasets_count' => $wkp->datasets_count,
                        'csr_count' => $wkp->csr_programs_count,
                        'env_count' => $wkp->environmental_records_count,
                        'learning_count' => $wkp->learning_modules_count,
                    ], $gridMeta),
                ];
            }
        }

        // Sub-point layers (geothermal fields, wells, manifestations, PLTP points, infrastructure)
        // are consolidated into a single point per WKP (wkp_point) for clean single-dot map representation.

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
                'institution' => 'Badan Geologi & Geo Dipa Energi',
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

        // ─── 8. Research Locations (Temporarily Hidden per user request) ────
        // Research stations (Audio-Magnetotelluric sounding, MEQ seismic arrays)
        // are temporarily disabled to maintain clean geospatial visualization.
        /*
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
        */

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

    /**
     * Resolve exact PLTP unit map points using RUPTL & indonesiapowermap.com coordinates.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resolveWkpMapPoints(Wkp $wkp, float $installedCap, ?string $plantName): array
    {
        $catalog = [
            'wkp-lahendong-tompaso' => [
                ['name' => 'PLTP Lahendong I & II', 'mw' => 40.0, 'lat' => 1.2545538, 'lon' => 124.8221456, 'is_pltp' => true, 'gen_id' => 'GEN-SLW-0004'],
                ['name' => 'PLTP Lahendong III & IV', 'mw' => 40.0, 'lat' => 1.2719574, 'lon' => 124.8360590, 'is_pltp' => true, 'gen_id' => 'GEN-SLW-0021'],
                ['name' => 'PLTP Lahendong V & VI (Tompaso)', 'mw' => 40.0, 'lat' => 1.1740035, 'lon' => 124.7958047, 'is_pltp' => true, 'gen_id' => 'GEN-SLW-0032'],
            ],
            'wkp-sarulla' => [
                ['name' => 'PLTP Sarulla I (SIL)', 'mw' => 110.0, 'lat' => 1.8207820, 'lon' => 99.0886277, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0049'],
                ['name' => 'PLTP Sarulla II (NIL)', 'mw' => 220.0, 'lat' => 1.8879656, 'lon' => 99.0263576, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0048'],
            ],
            'wkp-gunung-salak' => [
                ['name' => 'PLTP Gunung Salak (Unit 1–3)', 'mw' => 180.0, 'lat' => -6.7416735, 'lon' => 106.6466609, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0096'],
                ['name' => 'PLTP Star Energy Salak (Unit 4–6)', 'mw' => 197.0, 'lat' => -6.7405243, 'lon' => 106.6728159, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0018'],
            ],
            'wkp-kamojang-darajat' => [
                ['name' => 'PLTP Kamojang (Unit 1–5)', 'mw' => 235.0, 'lat' => -7.1397629, 'lon' => 107.7857855, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0001'],
                ['name' => 'PLTP Darajat Unit I', 'mw' => 55.0, 'lat' => -7.2155509, 'lon' => 107.7379485, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0095'],
                ['name' => 'PLTP Star Energy Darajat (Unit II & III)', 'mw' => 216.0, 'lat' => -7.2177854, 'lon' => 107.7275125, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0038'],
            ],
            'wkp-blawan-ijen' => [
                ['name' => 'PLTP Blawan Ijen Unit 1', 'mw' => 34.5, 'lat' => -8.0566242, 'lon' => 114.1675281, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0130'],
                ['name' => 'PLTP Medco Geothermal Ijen (RUPTL)', 'mw' => 50.0, 'lat' => -8.0625280, 'lon' => 114.1565068, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0126'],
            ],
            'wkp-wayang-windu' => [
                ['name' => 'PLTP Wayang Windu', 'mw' => 227.0, 'lat' => -7.1979719, 'lon' => 107.6259776, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0025'],
            ],
            'wkp-patuha' => [
                ['name' => 'PLTP Patuha Unit 1', 'mw' => 55.0, 'lat' => -7.1840027, 'lon' => 107.4225616, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0094'],
            ],
            'wkp-karaha-bodas' => [
                ['name' => 'PLTP Karaha Unit 1', 'mw' => 30.0, 'lat' => -7.1478282, 'lon' => 108.0843677, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0122'],
            ],
            'wkp-dieng' => [
                ['name' => 'PLTP Dieng Unit 1', 'mw' => 60.0, 'lat' => -7.2262861, 'lon' => 109.8972909, 'is_pltp' => true, 'gen_id' => 'GEN-JMB-0119'],
            ],
            'wkp-ulubelu' => [
                ['name' => 'PLTP Ulubelu', 'mw' => 220.0, 'lat' => -5.3076656, 'lon' => 104.5748938, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0024'],
            ],
            'wkp-lumut-balai' => [
                ['name' => 'PLTP Lumut Balai Unit 1', 'mw' => 55.0, 'lat' => -4.1979192, 'lon' => 103.6485919, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0067'],
            ],
            'wkp-rantau-dedap' => [
                ['name' => 'PLTP Rantau Dedap Phase 1', 'mw' => 91.2, 'lat' => -4.2225041, 'lon' => 103.3825072, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0004'],
            ],
            'wkp-muara-laboh' => [
                ['name' => 'PLTP Muara Laboh Unit 1', 'mw' => 85.0, 'lat' => -1.6013056, 'lon' => 101.1469790, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0115'],
            ],
            'wkp-sorik-marapi' => [
                ['name' => 'PLTP Sorik Marapi', 'mw' => 140.0, 'lat' => 0.7150503, 'lon' => 99.5707052, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0072'],
            ],
            'wkp-gunung-sibayak-gunung-sinabung' => [
                ['name' => 'PLTP Sibayak', 'mw' => 12.0, 'lat' => 3.2262088, 'lon' => 98.5137747, 'is_pltp' => true, 'gen_id' => 'GEN-SMT-0013'],
            ],
            'wkp-ulumbu' => [
                ['name' => 'PLTP Ulumbu', 'mw' => 10.0, 'lat' => -8.7260519, 'lon' => 120.4355139, 'is_pltp' => true, 'gen_id' => 'GEN-NTT-0016'],
            ],
            'wkp-sokoria' => [
                ['name' => 'PLTP Sokoria Unit 1', 'mw' => 5.0, 'lat' => -8.7929784, 'lon' => 121.7660800, 'is_pltp' => true, 'gen_id' => 'GEN-NTT-0018'],
            ],
            'wkp-mataloko' => [
                ['name' => 'PLTP Mataloko', 'mw' => 2.5, 'lat' => -8.8350000, 'lon' => 121.1050000, 'is_pltp' => true],
            ],
        ];

        if (isset($catalog[$wkp->slug])) {
            return $catalog[$wkp->slug];
        }

        if ($wkp->powerPlants->isNotEmpty()) {
            return $wkp->powerPlants->values()->map(fn (PowerPlant $pl) => [
                'name' => $pl->name,
                'mw' => (float) $pl->installed_capacity_mw,
                'lat' => $pl->latitude ? (float) $pl->latitude : (float) $wkp->latitude,
                'lon' => $pl->longitude ? (float) $pl->longitude : (float) $wkp->longitude,
                'is_pltp' => true,
            ])->all();
        }

        if ($wkp->latitude && $wkp->longitude) {
            return [[
                'name' => $plantName ?: $wkp->name,
                'mw' => $installedCap,
                'lat' => (float) $wkp->latitude,
                'lon' => (float) $wkp->longitude,
                'is_pltp' => false,
            ]];
        }

        return [];
    }

    /**
     * Compact PLTP payload (plant + generating units) for map popups and the intelligence drawer.
     *
     * @return array<string, mixed>
     */
    private function plantPayload(PowerPlant $plant): array
    {
        $typeLabels = [
            'dry_steam' => 'Dry Steam',
            'single_flash' => 'Single Flash',
            'double_flash' => 'Double Flash',
            'triple_flash' => 'Triple Flash',
            'binary' => 'Binary',
            'binary_cycle' => 'Binary Cycle',
            'combined_cycle' => 'Combined Cycle',
            'hybrid' => 'Hybrid',
        ];

        return [
            'id' => $plant->id,
            'name' => $plant->name,
            'mw' => (float) $plant->installed_capacity_mw,
            'lat' => $plant->latitude ? (float) $plant->latitude : null,
            'lon' => $plant->longitude ? (float) $plant->longitude : null,
            'units' => $plant->units
                ->sortBy('unit_number')
                ->map(fn ($u) => [
                    'name' => $u->name,
                    'no' => $u->unit_number,
                    'mw' => (float) $u->capacity_mw,
                    'type' => $u->type,
                    'type_label' => $typeLabels[$u->type] ?? null,
                    'status' => $u->status,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Load precomputed PLTP electrical-grid integration index from power-generators.geojson.
     *
     * @return array{by_id: array<string, array<string, mixed>>, list: array<int, array<string, mixed>>}
     */
    private function loadPltpGridIndex(): array
    {
        $path = public_path('data/power-generators.geojson');
        if (! is_file($path)) {
            return ['by_id' => [], 'list' => []];
        }
        $raw = json_decode((string) file_get_contents($path), true);
        if (! is_array($raw) || empty($raw['features'])) {
            return ['by_id' => [], 'list' => []];
        }

        $byId = [];
        $list = [];
        foreach ($raw['features'] as $feat) {
            $p = $feat['properties'] ?? [];
            if (($p['fuel'] ?? null) !== 'geothermal') {
                continue;
            }
            $coords = $feat['geometry']['coordinates'] ?? [null, null];
            $entry = [
                'id' => $p['id'] ?? null,
                'name' => $p['name'] ?? null,
                'lon' => $coords[0] ?? null,
                'lat' => $coords[1] ?? null,
                'system' => $p['system'] ?? null,
                'role' => $p['role'] ?? 'Utility',
                'operator' => $p['operator'] ?? null,
                'source' => $p['source'] ?? null,
                'match_tier' => $p['match_tier'] ?? null,
                'ruptl_id' => $p['ruptl_id'] ?? null,
                'status_ruptl' => $p['status_ruptl'] ?? null,
                'target_cod_year' => $p['target_cod_year'] ?? null,
                'capacity_mw_ruptl' => $p['capacity_mw_ruptl'] ?? null,
                'source_page' => $p['source_page'] ?? null,
                'source_table' => $p['source_table'] ?? null,
                'nearest_substation' => ! empty($p['nearest_substation_json']) ? json_decode((string) $p['nearest_substation_json'], true) : null,
                'connected_lines' => ! empty($p['connected_lines_json']) ? json_decode((string) $p['connected_lines_json'], true) : [],
                'ruptl_expansions' => ! empty($p['ruptl_expansions_json']) ? json_decode((string) $p['ruptl_expansions_json'], true) : [],
            ];
            if (! empty($entry['id'])) {
                $byId[$entry['id']] = $entry;
            }
            $list[] = $entry;
        }

        return ['by_id' => $byId, 'list' => $list];
    }

    /**
     * Match a WKP / PLTP map point to its electrical grid integration metadata.
     *
     * @param  array{by_id: array<string, array<string, mixed>>, list: array<int, array<string, mixed>>}  $index
     * @return array<string, mixed>
     */
    private function matchPltpGridIntegration(?string $genId, float $lat, float $lon, array $index): array
    {
        $match = $genId && isset($index['by_id'][$genId]) ? $index['by_id'][$genId] : null;
        if (! $match && ! empty($index['list'])) {
            $bestSq = 0.0025; // ~5 km radius threshold
            foreach ($index['list'] as $cand) {
                if (! is_numeric($cand['lat']) || ! is_numeric($cand['lon'])) {
                    continue;
                }
                $dSq = (($cand['lat'] - $lat) ** 2) + (($cand['lon'] - $lon) ** 2);
                if ($dSq < $bestSq) {
                    $bestSq = $dSq;
                    $match = $cand;
                }
            }
        }

        if (! $match) {
            return [
                'grid_gen_id' => null,
                'grid_system' => null,
                'grid_role' => null,
                'grid_operator' => null,
                'grid_source' => null,
                'grid_match_tier' => null,
                'grid_ruptl_id' => null,
                'grid_status_ruptl' => null,
                'grid_target_cod_year' => null,
                'grid_capacity_mw_ruptl' => null,
                'grid_source_page' => null,
                'grid_source_table' => null,
                'nearest_substation' => null,
                'connected_lines' => [],
                'connected_line_ids' => [],
                'ruptl_expansions' => [],
            ];
        }

        $connectedLines = is_array($match['connected_lines'] ?? null) ? $match['connected_lines'] : [];
        $lineIds = array_values(array_filter(array_map(fn ($l) => $l['id'] ?? null, $connectedLines)));

        return [
            'grid_gen_id' => $match['id'],
            'grid_system' => $match['system'],
            'grid_role' => $match['role'],
            'grid_operator' => $match['operator'],
            'grid_source' => $match['source'],
            'grid_match_tier' => $match['match_tier'],
            'grid_ruptl_id' => $match['ruptl_id'],
            'grid_status_ruptl' => $match['status_ruptl'],
            'grid_target_cod_year' => $match['target_cod_year'],
            'grid_capacity_mw_ruptl' => $match['capacity_mw_ruptl'],
            'grid_source_page' => $match['source_page'],
            'grid_source_table' => $match['source_table'],
            'nearest_substation' => $match['nearest_substation'],
            'connected_lines' => $connectedLines,
            'connected_line_ids' => $lineIds,
            'ruptl_expansions' => is_array($match['ruptl_expansions'] ?? null) ? $match['ruptl_expansions'] : [],
        ];
    }
}
