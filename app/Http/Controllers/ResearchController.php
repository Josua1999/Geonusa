<?php

namespace App\Http\Controllers;

use App\Models\ResearchPublication;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResearchController extends Controller
{
    /**
     * Display the Scientific Research Repository.
     */
    public function index(Request $request): Response
    {
        $query = ResearchPublication::with(['wkp:id,name,slug,province', 'dataSource:id,name']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('abstract', 'like', "%{$search}%")
                    ->orWhere('journal', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%")
                    ->orWhere('doi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('wkp')) {
            $query->where('wkp_id', $request->wkp);
        }

        $publications = $query->latest('publication_date')->paginate(10)->withQueryString();

        $types = ResearchPublication::distinct()->pluck('type')->filter()->values();
        $wkps = Wkp::where('published', true)->has('research')->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Public/Research', [
            'publications' => $publications,
            'filters' => [
                'search' => $request->search ?? '',
                'type' => $request->type ?? '',
                'wkp' => $request->wkp ?? '',
            ],
            'types' => $types,
            'wkps' => $wkps,
            'totalCount' => ResearchPublication::count(),
            'totalCitations' => ResearchPublication::sum('citation_count') ?: 0,
        ]);
    }

    /**
     * Display specific research publication details with citation generator.
     */
    public function show(string $slug): Response
    {
        $publication = ResearchPublication::where('slug', $slug)
            ->with(['wkp', 'dataSource'])
            ->firstOrFail();

        return Inertia::render('Public/ResearchDetail', [
            'publication' => $publication,
        ]);
    }
}

