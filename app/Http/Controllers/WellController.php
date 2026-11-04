<?php

namespace App\Http\Controllers;

use App\Enums\WellType;
use App\Models\GeothermalWell;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WellController extends Controller
{
    /**
     * Display the Geothermal Well Explorer.
     */
    public function index(Request $request): Response
    {
        $query = GeothermalWell::with(['wkp:id,name,slug,province', 'field:id,name,slug', 'dataSource:id,name']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('wkp', fn ($wq) => $wq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('wkp')) {
            $query->where('wkp_id', $request->wkp);
        }

        if ($request->filled('well_type')) {
            $query->where('well_type', $request->well_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('min_temp')) {
            $query->where('temperature_c', '>=', (float) $request->min_temp);
        }

        $sort = $request->get('sort', 'code_asc');
        switch ($sort) {
            case 'temp_desc':
                $query->orderByDesc('temperature_c');
                break;
            case 'depth_desc':
                $query->orderByDesc('depth_m');
                break;
            case 'flow_desc':
                $query->orderByDesc('flow_rate_tph');
                break;
            case 'newest':
                $query->latest();
                break;
            case 'code_asc':
            default:
                $query->orderBy('code');
                break;
        }

        $wells = $query->paginate(15)->withQueryString();

        $wkps = Wkp::where('published', true)->has('wells')->select('id', 'name')->orderBy('name')->get();
        $wellTypes = collect(WellType::cases())->map(fn ($wt) => ['value' => $wt->value, 'label' => $wt->label()]);

        return Inertia::render('Public/WellExplorer', [
            'wells' => $wells,
            'filters' => [
                'search' => $request->search ?? '',
                'wkp' => $request->wkp ?? '',
                'well_type' => $request->well_type ?? '',
                'status' => $request->status ?? '',
                'min_temp' => $request->min_temp ?? '',
                'sort' => $sort,
            ],
            'wkps' => $wkps,
            'wellTypes' => $wellTypes,
            'totalCount' => GeothermalWell::count(),
            'stats' => [
                'max_temp' => GeothermalWell::max('temperature_c') ?: 0,
                'max_depth' => GeothermalWell::max('depth_m') ?: 0,
                'total_production' => GeothermalWell::where('well_type', WellType::Production)->count(),
                'total_exploration' => GeothermalWell::where('well_type', WellType::Exploration)->count(),
            ],
        ]);
    }

    /**
     * Display a specific well profile.
     */
    public function show(string $id): Response
    {
        $well = GeothermalWell::with(['wkp.developer', 'field', 'dataSource'])
            ->findOrFail($id);

        return Inertia::render('Public/WellDetail', [
            'well' => $well,
        ]);
    }
}

