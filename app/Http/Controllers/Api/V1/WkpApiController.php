<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Wkp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WkpApiController extends Controller
{
    /**
     * Display a listing of Wilayah Kerja Panas Bumi (WKP).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Wkp::query()
            ->with(['developer:id,name,slug', 'operator:id,name,slug', 'dataSource:id,name,type'])
            ->withCount(['fields', 'wells', 'powerPlants', 'manifestations'])
            ->where('published', true);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('regency', 'like', "%{$search}%");
            });
        }

        if ($request->filled('island')) {
            $query->where('island', $request->input('island'));
        }

        if ($request->filled('status')) {
            $query->where('development_status', $request->input('status'));
        }

        if ($request->filled('province')) {
            $query->where('province', $request->input('province'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $wkps = $query->orderBy('name')->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $wkps,
        ]);
    }

    /**
     * Display detailed technical data of a single WKP.
     */
    public function show(string $slug): JsonResponse
    {
        $wkp = Wkp::where('slug', $slug)
            ->where('published', true)
            ->with([
                'developer',
                'operator',
                'dataSource',
                'fields',
                'wells',
                'powerPlants.units',
                'manifestations',
                'infrastructures',
                'projects',
                'researchPublications',
                'datasets',
                'documents',
                'timelineEvents',
                'spatialFeatures',
            ])
            ->first();

        if (! $wkp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Wilayah Kerja Panas Bumi not found or not published.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $wkp,
        ]);
    }
}
