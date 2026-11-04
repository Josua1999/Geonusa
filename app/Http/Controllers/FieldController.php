<?php

namespace App\Http\Controllers;

use App\Models\GeothermalField;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FieldController extends Controller
{
    /**
     * Display the Field Explorer.
     */
    public function index(Request $request): Response
    {
        $query = GeothermalField::with(['wkp:id,name,slug,province,island', 'dataSource:id,name'])
            ->withCount(['wells', 'manifestations', 'infrastructure']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('wkp', fn ($wq) => $wq->where('name', 'like', "%{$search}%")->orWhere('province', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('wkp')) {
            $query->where('wkp_id', $request->wkp);
        }

        if ($request->filled('type')) {
            $query->where('field_type', $request->type);
        }

        $fields = $query->latest()->paginate(12)->withQueryString();

        $wkps = Wkp::where('published', true)->has('fields')->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Public/FieldExplorer', [
            'fields' => $fields,
            'filters' => [
                'search' => $request->search ?? '',
                'wkp' => $request->wkp ?? '',
                'type' => $request->type ?? '',
            ],
            'wkps' => $wkps,
            'totalCount' => GeothermalField::count(),
        ]);
    }

    /**
     * Display a specific geothermal field profile.
     */
    public function show(string $slug): Response
    {
        $field = GeothermalField::where('slug', $slug)
            ->with([
                'wkp.developer',
                'wkp.operator',
                'wells',
                'manifestations',
                'infrastructure',
                'dataSource',
            ])
            ->firstOrFail();

        return Inertia::render('Public/FieldDetail', [
            'field' => $field,
        ]);
    }
}

