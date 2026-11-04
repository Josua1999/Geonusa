<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeothermalWell;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WellController extends Controller
{
    /**
     * Display a listing of geothermal wells for administrative management.
     */
    public function index(Request $request): Response
    {
        $query = GeothermalWell::query()
            ->with(['wkp:id,name,slug', 'field:id,name,slug']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('pad_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('well_type', $request->input('type'));
        }

        $wells = $query->orderBy('code')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Wells/Index', [
            'wells' => $wells,
            'filters' => $request->only(['search', 'type']),
        ]);
    }
}
