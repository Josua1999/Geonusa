<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeothermalField;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FieldController extends Controller
{
    /**
     * Display a listing of geothermal fields for administrative control.
     */
    public function index(Request $request): Response
    {
        $query = GeothermalField::query()
            ->with(['wkp:id,name,slug'])
            ->withCount(['wells', 'manifestations']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $fields = $query->orderBy('name')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Fields/Index', [
            'fields' => $fields,
            'filters' => $request->only(['search']),
        ]);
    }
}
