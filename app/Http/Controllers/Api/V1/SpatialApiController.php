<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GeothermalField;
use App\Models\GeothermalManifestation;
use App\Models\GeothermalWell;
use App\Models\PowerPlant;
use App\Models\Wkp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpatialApiController extends Controller
{
    /**
     * Find geothermal entities within a given radius (km) from a point.
     * Uses Haversine distance calculation for compatibility across SQLite and PostgreSQL.
     */
    public function nearby(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_km' => 'nullable|numeric|min:1|max:500',
            'types' => 'nullable|string', // comma-separated: wkp,field,well,plant,manifestation
        ]);

        $lat = (float) $validated['latitude'];
        $lon = (float) $validated['longitude'];
        $radius = (float) ($validated['radius_km'] ?? 50.0);
        $types = isset($validated['types']) ? explode(',', $validated['types']) : ['wkp', 'field', 'well', 'plant', 'manifestation'];

        $results = [
            'query' => [
                'center' => ['latitude' => $lat, 'longitude' => $lon],
                'radius_km' => $radius,
            ],
            'wkps' => [],
            'fields' => [],
            'wells' => [],
            'power_plants' => [],
            'manifestations' => [],
        ];

        // 1. WKPs
        if (in_array('wkp', $types)) {
            $wkps = Wkp::whereNotNull('latitude')->whereNotNull('longitude')->where('published', true)->get();
            foreach ($wkps as $wkp) {
                $dist = $this->haversineDistance($lat, $lon, (float) $wkp->latitude, (float) $wkp->longitude);
                if ($dist <= $radius) {
                    $results['wkps'][] = [
                        'id' => $wkp->id,
                        'name' => $wkp->name,
                        'slug' => $wkp->slug,
                        'latitude' => (float) $wkp->latitude,
                        'longitude' => (float) $wkp->longitude,
                        'development_status' => $wkp->development_status,
                        'estimated_capacity_mwe' => (float) $wkp->estimated_potential_mwe,
                        'distance_km' => round($dist, 2),
                    ];
                }
            }
            usort($results['wkps'], fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }

        // 2. Fields
        if (in_array('field', $types)) {
            $fields = GeothermalField::whereNotNull('latitude')->whereNotNull('longitude')->get();
            foreach ($fields as $field) {
                $dist = $this->haversineDistance($lat, $lon, (float) $field->latitude, (float) $field->longitude);
                if ($dist <= $radius) {
                    $results['fields'][] = [
                        'id' => $field->id,
                        'name' => $field->name,
                        'slug' => $field->slug,
                        'latitude' => (float) $field->latitude,
                        'longitude' => (float) $field->longitude,
                        'status' => $field->status,
                        'distance_km' => round($dist, 2),
                    ];
                }
            }
            usort($results['fields'], fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }

        // 3. Wells
        if (in_array('well', $types)) {
            $wells = GeothermalWell::whereNotNull('latitude')->whereNotNull('longitude')->get();
            foreach ($wells as $well) {
                $dist = $this->haversineDistance($lat, $lon, (float) $well->latitude, (float) $well->longitude);
                if ($dist <= $radius) {
                    $results['wells'][] = [
                        'id' => $well->id,
                        'code' => $well->code,
                        'well_type' => $well->well_type->value ?? $well->well_type,
                        'latitude' => (float) $well->latitude,
                        'longitude' => (float) $well->longitude,
                        'measured_depth_m' => $well->measured_depth_m,
                        'max_temperature_c' => (float) $well->max_temperature_c,
                        'distance_km' => round($dist, 2),
                    ];
                }
            }
            usort($results['wells'], fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }

        // 4. Power Plants
        if (in_array('plant', $types)) {
            $plants = PowerPlant::whereNotNull('latitude')->whereNotNull('longitude')->get();
            foreach ($plants as $plant) {
                $dist = $this->haversineDistance($lat, $lon, (float) $plant->latitude, (float) $plant->longitude);
                if ($dist <= $radius) {
                    $results['power_plants'][] = [
                        'id' => $plant->id,
                        'name' => $plant->name,
                        'slug' => $plant->slug,
                        'latitude' => (float) $plant->latitude,
                        'longitude' => (float) $plant->longitude,
                        'installed_capacity_mw' => (float) $plant->installed_capacity_mw,
                        'status' => $plant->status,
                        'distance_km' => round($dist, 2),
                    ];
                }
            }
            usort($results['power_plants'], fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }

        // 5. Manifestations
        if (in_array('manifestation', $types)) {
            $manifestations = GeothermalManifestation::whereNotNull('latitude')->whereNotNull('longitude')->get();
            foreach ($manifestations as $man) {
                $dist = $this->haversineDistance($lat, $lon, (float) $man->latitude, (float) $man->longitude);
                if ($dist <= $radius) {
                    $results['manifestations'][] = [
                        'id' => $man->id,
                        'name' => $man->name,
                        'type' => $man->type,
                        'latitude' => (float) $man->latitude,
                        'longitude' => (float) $man->longitude,
                        'temperature_c' => (float) $man->temperature_c,
                        'ph' => (float) $man->ph,
                        'distance_km' => round($dist, 2),
                    ];
                }
            }
            usort($results['manifestations'], fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }

        return response()->json([
            'status' => 'success',
            'data' => $results,
        ]);
    }

    /**
     * Compute Great-circle distance between two coordinates in kilometers using Haversine formula.
     */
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
