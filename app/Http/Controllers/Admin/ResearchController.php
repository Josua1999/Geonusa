<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResearchPublication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResearchController extends Controller
{
    /**
     * Display a listing of research publications for administrative management.
     */
    public function index(Request $request): Response
    {
        $query = ResearchPublication::query()
            ->with(['wkp:id,name,slug', 'dataSource:id,name']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('doi', 'like', "%{$search}%");
            });
        }

        $publications = $query->orderBy('publication_date', 'desc')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Research/Index', [
            'publications' => $publications,
            'filters' => $request->only(['search']),
        ]);
    }
}
