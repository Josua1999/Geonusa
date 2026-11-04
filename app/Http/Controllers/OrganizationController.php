<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    /**
     * Display a directory of geothermal ecosystem organizations.
     */
    public function index(Request $request): Response
    {
        $query = Organization::query()
            ->withCount(['researchers', 'wkpsOperated', 'wkpsDeveloped']);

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

        $organizations = $query->orderBy('name')->paginate(12)->withQueryString();

        $stats = [
            'total_organizations' => Organization::count(),
            'academic_count' => Organization::where('type', 'academic')->count(),
            'developer_operator_count' => Organization::whereIn('type', ['developer', 'operator'])->count(),
            'ngo_count' => Organization::where('type', 'ngo')->count(),
        ];

        return Inertia::render('Public/Organizations', [
            'organizations' => $organizations,
            'stats' => $stats,
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    /**
     * Display the specified organization profile.
     */
    public function show(Organization $organization): Response
    {
        $organization->load([
            'researchers',
            'wkpsOperated.developer',
            'wkpsDeveloped.operator',
        ]);

        return Inertia::render('Public/OrganizationDetail', [
            'organization' => $organization,
        ]);
    }
}

