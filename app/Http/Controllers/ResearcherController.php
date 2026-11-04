<?php

namespace App\Http\Controllers;

use App\Models\ResearcherProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResearcherController extends Controller
{
    /**
     * Display a directory of geothermal scientists and researchers.
     */
    public function index(Request $request): Response
    {
        $query = ResearcherProfile::query()
            ->with(['organization']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%");
            });
        }

        if ($request->filled('institution')) {
            $query->where('institution', 'like', "%{$request->input('institution')}%");
        }

        $researchers = $query->orderBy('name')->paginate(12)->withQueryString();

        $stats = [
            'total_researchers' => ResearcherProfile::count(),
            'institutions_count' => ResearcherProfile::distinct('institution')->count('institution'),
        ];

        return Inertia::render('Public/Researchers', [
            'researchers' => $researchers,
            'stats' => $stats,
            'filters' => $request->only(['search', 'institution']),
        ]);
    }

    /**
     * Display the specified researcher profile.
     */
    public function show(ResearcherProfile $researcherProfile): Response
    {
        $researcherProfile->load(['organization']);

        return Inertia::render('Public/ResearcherDetail', [
            'researcher' => $researcherProfile,
        ]);
    }
}

