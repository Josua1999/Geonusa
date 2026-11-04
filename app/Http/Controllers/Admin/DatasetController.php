<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DatasetController extends Controller
{
    /**
     * Display a listing of geospatial datasets for administrative management.
     */
    public function index(Request $request): Response
    {
        $query = Dataset::query()
            ->with(['wkp:id,name,slug', 'dataSource:id,name']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $datasets = $query->orderBy('name')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Datasets/Index', [
            'datasets' => $datasets,
            'filters' => $request->only(['search']),
        ]);
    }
}
