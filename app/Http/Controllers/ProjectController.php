<?php

namespace App\Http\Controllers;

use App\Models\GeothermalProject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Display a listing of exploration and development geothermal projects.
     */
    public function index(Request $request): Response
    {
        $query = GeothermalProject::query()
            ->with(['wkp.developer', 'wkp.operator', 'dataSource']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $projects = $query->orderBy('start_date', 'desc')->paginate(10)->withQueryString();

        $stats = [
            'total_projects' => GeothermalProject::count(),
            'active_projects' => GeothermalProject::where('status', 'active')->count(),
            'total_investment_usd' => (float) GeothermalProject::sum('budget_usd'),
        ];

        return Inertia::render('Public/Projects', [
            'projects' => $projects,
            'stats' => $stats,
            'filters' => $request->only(['search', 'type', 'status']),
        ]);
    }

    /**
     * Display the specified project detail.
     */
    public function show(GeothermalProject $geothermalProject): Response
    {
        $geothermalProject->load(['wkp.developer', 'wkp.operator', 'dataSource']);

        return Inertia::render('Public/ProjectDetail', [
            'project' => $geothermalProject,
        ]);
    }
}

