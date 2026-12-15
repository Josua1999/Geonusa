<?php

namespace App\Http\Controllers;

use App\Models\AcademyModule;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EducationController extends Controller
{
    /**
     * Edukasi GEONUSA — Central hub for geothermal technology,
     * 4-level field learning modules, and national regulatory frameworks.
     */
    public function index(Request $request): Response
    {
        $academyModules = AcademyModule::where('published', true)
            ->orderBy('order_num')
            ->get();

        $featuredWkpSlug = $request->get('wkp', 'wkp-lahendong-tompaso');

        $wkpsWithLearning = Wkp::where('published', true)
            ->whereHas('learningModules')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'province']);

        $selectedWkp = Wkp::where('slug', $featuredWkpSlug)
            ->where('published', true)
            ->with('learningModules')
            ->first() ?? Wkp::where('published', true)->whereHas('learningModules')->with('learningModules')->first();

        return Inertia::render('Public/Education', [
            'academyModules' => $academyModules,
            'wkpsWithLearning' => $wkpsWithLearning,
            'selectedWkp' => $selectedWkp,
        ]);
    }
}
