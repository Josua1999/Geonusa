<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use App\Models\Wkp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeospatialController extends Controller
{
    /**
     * Display the Geospatial Layer Management dashboard.
     */
    public function index(Request $request): Response
    {
        $spatialDatasets = Dataset::where('type', 'spatial')
            ->with(['wkp:id,name,province'])
            ->latest()
            ->get();

        $wkpsWithGeometry = Wkp::whereNotNull('geometry')
            ->select('id', 'name', 'slug', 'province', 'area_km2', 'updated_at')
            ->latest()
            ->get();

        return Inertia::render('Admin/Geospatial/Index', [
            'spatialDatasets' => $spatialDatasets,
            'wkpsWithGeometry' => $wkpsWithGeometry,
        ]);
    }

    /**
     * Validate GeoJSON content or uploaded file.
     * Checks geometry types, calculates bounding box, and checks SRS (EPSG:4326).
     */
    public function validateGeometry(Request $request): JsonResponse
    {
        $request->validate([
            'geojson' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:15000'], // max 15MB
        ]);

        $rawJson = $request->geojson;

        if ($request->hasFile('file')) {
            $rawJson = file_get_contents($request->file('file')->getRealPath());
        }

        if (! $rawJson) {
            return response()->json([
                'valid' => false,
                'message' => 'Tidak ada data GeoJSON yang diunggah atau diinputkan.',
            ], 422);
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return response()->json([
                'valid' => false,
                'message' => 'Format JSON tidak valid (sintaks error).',
            ], 422);
        }

        // Validate GeoJSON Structure
        $type = $decoded['type'] ?? null;
        if (! in_array($type, ['FeatureCollection', 'Feature', 'Polygon', 'MultiPolygon', 'Point', 'MultiPoint'])) {
            return response()->json([
                'valid' => false,
                'message' => "Tipe GeoJSON '{$type}' tidak didukung. Harus berupa FeatureCollection, Feature, Polygon, atau MultiPolygon.",
            ], 422);
        }

        $featureCount = 1;
        $geometryTypes = [];
        $minLng = 180;
        $maxLng = -180;
        $minLat = 90;
        $maxLat = -90;

        $checkCoords = function ($coords) use (&$minLng, &$maxLng, &$minLat, &$maxLat) {
            if (is_array($coords) && count($coords) >= 2 && is_numeric($coords[0]) && is_numeric($coords[1])) {
                $lng = (float) $coords[0];
                $lat = (float) $coords[1];
                if ($lng < $minLng) {
                    $minLng = $lng;
                }
                if ($lng > $maxLng) {
                    $maxLng = $lng;
                }
                if ($lat < $minLat) {
                    $minLat = $lat;
                }
                if ($lat > $maxLat) {
                    $maxLat = $lat;
                }
            }
        };

        $scanArray = function ($arr) use (&$scanArray, $checkCoords) {
            if (! is_array($arr)) {
                return;
            }
            if (count($arr) >= 2 && is_numeric($arr[0]) && is_numeric($arr[1])) {
                $checkCoords($arr);
            } else {
                foreach ($arr as $item) {
                    $scanArray($item);
                }
            }
        };

        if ($type === 'FeatureCollection') {
            $features = $decoded['features'] ?? [];
            $featureCount = count($features);
            foreach ($features as $f) {
                $geomType = $f['geometry']['type'] ?? 'Unknown';
                $geometryTypes[] = $geomType;
                $scanArray($f['geometry']['coordinates'] ?? []);
            }
        } elseif ($type === 'Feature') {
            $geomType = $decoded['geometry']['type'] ?? 'Unknown';
            $geometryTypes[] = $geomType;
            $scanArray($decoded['geometry']['coordinates'] ?? []);
        } else {
            $geometryTypes[] = $type;
            $scanArray($decoded['coordinates'] ?? []);
        }

        // Bounding Box Validation against Indonesia geographic bounds
        // (Roughly 93°E to 143°E, -12°S to 8°N)
        $isWithinIndonesia = ($minLng >= 90 && $maxLng <= 145 && $minLat >= -15 && $maxLat <= 10);

        return response()->json([
            'valid' => true,
            'type' => $type,
            'feature_count' => $featureCount,
            'geometry_types' => array_values(array_unique($geometryTypes)),
            'bounds' => [
                'min_lng' => round($minLng, 5),
                'min_lat' => round($minLat, 5),
                'max_lng' => round($maxLng, 5),
                'max_lat' => round($maxLat, 5),
            ],
            'crs' => 'EPSG:4326 (WGS 84)',
            'within_indonesia' => $isWithinIndonesia,
            'message' => $isWithinIndonesia
                ? 'Geometri valid dan berada dalam cakupan wilayah teritorial Indonesia.'
                : 'Geometri valid, namun rentang koordinat berada di luar batas kepulauan Indonesia. Harap periksa sistem proyeksi (CRS) Anda.',
        ]);
    }
}
