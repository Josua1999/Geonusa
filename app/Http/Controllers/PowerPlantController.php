<?php

namespace App\Http\Controllers;

use App\Models\PowerPlant;
use App\Services\GeothermalMediaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PowerPlantController extends Controller
{
    /**
     * Display the Power Plant Explorer.
     */
    public function index(Request $request): Response
    {
        $query = PowerPlant::with(['wkp:id,name,slug,province,island', 'developer:id,name', 'operator:id,name', 'units'])
            ->withCount('units');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('wkp', fn ($wq) => $wq->where('province', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort', 'capacity_desc');
        switch ($sort) {
            case 'name_asc':
                $query->orderBy('name');
                break;
            case 'newest_cod':
                $query->orderByDesc('commercial_operation_date');
                break;
            case 'capacity_desc':
            default:
                $query->orderByDesc('installed_capacity_mw');
                break;
        }

        $powerPlants = $query->paginate(12)->withQueryString();
        $powerPlants->getCollection()->transform(function ($plant) {
            $media = GeothermalMediaService::resolveForPowerPlant($plant);
            $plant->image_url = $media['image_url'] ?? null;
            $plant->image_caption = $media['caption'] ?? null;
            $plant->image_source = $media['source'] ?? null;

            return $plant;
        });

        $stats = [
            'total_installed_mw' => PowerPlant::where('status', 'operational')->sum('installed_capacity_mw') ?: 0,
            'total_plants' => PowerPlant::count(),
            'total_units' => PowerPlant::withCount('units')->get()->sum('units_count'),
        ];

        return Inertia::render('Public/PowerPlantExplorer', [
            'powerPlants' => $powerPlants,
            'filters' => [
                'search' => $request->search ?? '',
                'type' => $request->type ?? '',
                'status' => $request->status ?? '',
                'sort' => $sort,
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Display a specific power plant profile.
     */
    public function show(string $slug): Response
    {
        $powerPlant = PowerPlant::where('slug', $slug)
            ->with(['wkp.developer', 'wkp.operator', 'developer', 'operator', 'units', 'dataSource'])
            ->firstOrFail();

        $media = GeothermalMediaService::resolveForPowerPlant($powerPlant);
        $powerPlant->image_url = $media['image_url'] ?? null;
        $powerPlant->image_caption = $media['caption'] ?? null;
        $powerPlant->image_source = $media['source'] ?? null;

        return Inertia::render('Public/PowerPlantDetail', [
            'powerPlant' => $powerPlant,
        ]);
    }
}
