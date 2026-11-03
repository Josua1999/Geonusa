<?php

namespace App\Http\Controllers;

use App\Enums\DevelopmentStatus;
use App\Enums\VerificationStatus;
use App\Models\Developer;
use App\Models\Wkp;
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

        // Unique filter option values from real DB
        $islands = Wkp::where('published', true)->distinct()->pluck('island')->filter()->values();
        $provinces = Wkp::where('published', true)->distinct()->pluck('province')->filter()->sort()->values();
        $developers = Developer::has('wkps')->select('id', 'name')->orderBy('name')->get();

        $statuses = collect(DevelopmentStatus::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ]);

        return Inertia::render('Public/WkpDirectory', [
            'wkps' => $wkps,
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

