<?php

namespace App\Http\Controllers;

use App\Models\AcademyModule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademyController extends Controller
{
    /**
     * Display a listing of Geothermal Academy curriculum modules.
     */
    public function index(Request $request): Response
    {
        $query = AcademyModule::query()
            ->with(['wkp', 'dataset', 'researchPublication'])
            ->where('published', true);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }

        $modules = $query->orderBy('order_num')->paginate(12)->withQueryString();

        $stats = [
            'total_modules' => AcademyModule::where('published', true)->count(),
            'total_minutes' => (int) AcademyModule::where('published', true)->sum('estimated_minutes'),
            'categories' => AcademyModule::where('published', true)
                ->selectRaw('category, count(*) as count')
                ->groupBy('category')
                ->pluck('count', 'category'),
            'levels' => AcademyModule::where('published', true)
                ->selectRaw('level, count(*) as count')
                ->groupBy('level')
                ->pluck('count', 'level'),
        ];

        return Inertia::render('Public/Academy', [
            'modules' => $modules,
            'stats' => $stats,
            'filters' => $request->only(['search', 'category', 'level']),
        ]);
    }

    /**
     * Display the specified Academy lesson module.
     */
    public function show(AcademyModule $academyModule): Response
    {
        abort_unless($academyModule->published, 404);

        $academyModule->load(['wkp', 'dataset', 'researchPublication']);

        $previousModule = AcademyModule::where('published', true)
            ->where('order_num', '<', $academyModule->order_num)
            ->orderBy('order_num', 'desc')
            ->first(['id', 'title', 'slug', 'category']);

        $nextModule = AcademyModule::where('published', true)
            ->where('order_num', '>', $academyModule->order_num)
            ->orderBy('order_num', 'asc')
            ->first(['id', 'title', 'slug', 'category']);

        return Inertia::render('Public/AcademyDetail', [
            'module' => $academyModule,
            'previousModule' => $previousModule,
            'nextModule' => $nextModule,
        ]);
    }
}

