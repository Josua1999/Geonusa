<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use App\Models\ExpeditionStop;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpeditionController extends Controller
{
    /**
     * Display a listing of field expeditions.
     */
    public function index(Request $request): Response
    {
        $query = Expedition::query()
            ->with(['wkp', 'stops']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('theme', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        if ($request->filled('island')) {
            $query->where('island', $request->input('island'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $expeditions = $query->orderBy('start_date', 'desc')->paginate(9)->withQueryString();

        $stats = [
            'total_expeditions' => Expedition::count(),
            'total_stops' => ExpeditionStop::count(),
            'islands_explored' => Expedition::distinct('island')->count('island'),
        ];

        return Inertia::render('Public/Expedition', [
            'expeditions' => $expeditions,
            'stats' => $stats,
            'filters' => $request->only(['search', 'island', 'status']),
        ]);
    }

    /**
     * Display the specified expedition details with field stops and findings.
     */
    public function show(Expedition $expedition): Response
    {
        $expedition->load(['wkp', 'stops']);

        return Inertia::render('Public/ExpeditionDetail', [
            'expedition' => $expedition,
        ]);
    }
}

