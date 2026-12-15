<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PowerPlant;
use App\Services\GeothermalMediaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PowerPlantController extends Controller
{
    /**
     * Display a listing of geothermal power plants for administrative management.
     */
    public function index(Request $request): Response
    {
        $query = PowerPlant::query()
            ->with(['wkp:id,name,slug', 'operator:id,name', 'units']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('turbine_technology', 'like', "%{$search}%");
            });
        }

        $powerPlants = $query->orderBy('name')->paginate(15)->withQueryString();
        $powerPlants->getCollection()->transform(function ($plant) {
            $media = GeothermalMediaService::resolveForPowerPlant($plant);
            $plant->image_url = $media['image_url'] ?? null;
            $plant->image_is_custom = (bool) ($media['is_custom'] ?? false);

            return $plant;
        });

        return Inertia::render('Admin/PowerPlants/Index', [
            'powerPlants' => $powerPlants,
            'filters' => $request->only(['search']),
        ]);
    }
}
