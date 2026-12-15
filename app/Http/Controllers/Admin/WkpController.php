<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DevelopmentStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataSource;
use App\Models\Developer;
use App\Models\Operator;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WkpController extends Controller
{
    /**
     * Display a paginated listing of WKP in the admin control center.
     */
    public function index(Request $request): Response
    {
        $query = Wkp::with(['developer:id,name', 'operator:id,name', 'dataSource:id,name'])
            ->withCount(['fields', 'wells', 'powerPlants']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('development_status', $request->status);
        }

        if ($request->filled('verification')) {
            $query->where('verification_status', $request->verification);
        }

        if ($request->filled('published')) {
            $query->where('published', $request->published === '1');
        }

        $wkps = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Admin/Wkp/Index', [
            'wkps' => $wkps,
            'filters' => [
                'search' => $request->search ?? '',
                'status' => $request->status ?? '',
                'verification' => $request->verification ?? '',
                'published' => $request->published ?? '',
            ],
            'statuses' => collect(DevelopmentStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'verificationStatuses' => collect(VerificationStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    /**
     * Show the form for creating a new WKP.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Wkp/Create', [
            'developers' => Developer::select('id', 'name')->orderBy('name')->get(),
            'operators' => Operator::select('id', 'name')->orderBy('name')->get(),
            'dataSources' => DataSource::select('id', 'name', 'type')->orderBy('name')->get(),
            'statuses' => collect(DevelopmentStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'verificationStatuses' => collect(VerificationStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    /**
     * Store a newly created WKP in storage with GeoJSON validation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:wkp,code'],
            'province' => ['required', 'string', 'max:100'],
            'regency' => ['nullable', 'string', 'max:100'],
            'island' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-15,15'],
            'longitude' => ['nullable', 'numeric', 'between:90,145'],
            'geometry' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if ($value) {
                    $decoded = json_decode($value, true);
                    if (! is_array($decoded) || ! isset($decoded['type']) || ! isset($decoded['coordinates'])) {
                        $fail('The geometry must be a valid GeoJSON object (Polygon or MultiPolygon).');
                    }
                }
            }],
            'area_km2' => ['nullable', 'numeric', 'min:0'],
            'development_status' => ['required', 'string'],
            'project_phase' => ['nullable', 'string', 'max:255'],
            'developer_id' => ['nullable', 'exists:developers,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'elevation_m' => ['nullable', 'integer'],
            'reservoir_type' => ['nullable', 'string', 'max:100'],
            'estimated_potential_mwe' => ['nullable', 'numeric', 'min:0'],
            'proven_potential_mwe' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'data_source_id' => ['nullable', 'exists:data_sources,id'],
            'source_url' => ['nullable', 'url', 'max:255'],
            'source_date' => ['nullable', 'date'],
            'verification_status' => ['required', 'string'],
            'published' => ['boolean'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        if ($validated['published'] ?? false) {
            $validated['published_at'] = now();
        }

        $wkp = Wkp::create($validated);

        AuditLog::record('created', $wkp, null, $wkp->toArray());

        return redirect()->route('admin.wkp.index')->with('success', "WKP {$wkp->name} berhasil ditambahkan ke database.");
    }

    /**
     * Show the form for editing the specified WKP.
     */
    public function edit(Wkp $wkp): Response
    {
        return Inertia::render('Admin/Wkp/Edit', [
            'wkp' => $wkp->load(['developer', 'operator', 'dataSource']),
            'wkpMedia' => GeothermalMediaService::resolveForWkp($wkp),
            'developers' => Developer::select('id', 'name')->orderBy('name')->get(),
            'operators' => Operator::select('id', 'name')->orderBy('name')->get(),
            'dataSources' => DataSource::select('id', 'name', 'type')->orderBy('name')->get(),
            'statuses' => collect(DevelopmentStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'verificationStatuses' => collect(VerificationStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    /**
     * Update the specified WKP in storage.
     */
    public function update(Request $request, Wkp $wkp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:wkp,code,'.$wkp->id],
            'province' => ['required', 'string', 'max:100'],
            'regency' => ['nullable', 'string', 'max:100'],
            'island' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-15,15'],
            'longitude' => ['nullable', 'numeric', 'between:90,145'],
            'geometry' => ['nullable', 'string'],
            'area_km2' => ['nullable', 'numeric', 'min:0'],
            'development_status' => ['required', 'string'],
            'project_phase' => ['nullable', 'string', 'max:255'],
            'developer_id' => ['nullable', 'exists:developers,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'elevation_m' => ['nullable', 'integer'],
            'reservoir_type' => ['nullable', 'string', 'max:100'],
            'estimated_potential_mwe' => ['nullable', 'numeric', 'min:0'],
            'proven_potential_mwe' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'data_source_id' => ['nullable', 'exists:data_sources,id'],
            'source_url' => ['nullable', 'url', 'max:255'],
            'source_date' => ['nullable', 'date'],
            'verification_status' => ['required', 'string'],
            'published' => ['boolean'],
        ]);

        if (($validated['published'] ?? false) && ! $wkp->published) {
            $validated['published_at'] = now();
        }

        $oldValues = $wkp->toArray();
        $wkp->update($validated);

        AuditLog::record('updated', $wkp, $oldValues, $wkp->toArray());

        return redirect()->route('admin.wkp.index')->with('success', "WKP {$wkp->name} berhasil diperbarui.");
    }

    /**
     * Toggle publication status of WKP.
     */
    public function togglePublish(Wkp $wkp): RedirectResponse
    {
        $oldPublished = $wkp->published;
        $wkp->update([
            'published' => ! $oldPublished,
            'published_at' => ! $oldPublished ? now() : null,
        ]);

        AuditLog::record($wkp->published ? 'published' : 'unpublished', $wkp);

        $statusText = $wkp->published ? 'dipublikasikan ke Atlas publik' : 'ditarik dari publikasi (draft)';

        return back()->with('success', "WKP {$wkp->name} {$statusText}.");
    }

    /**
     * Remove the specified WKP from storage (soft delete).
     */
    public function destroy(Wkp $wkp): RedirectResponse
    {
        $old = $wkp->toArray();
        $wkp->delete();

        AuditLog::record('deleted', $wkp, $old, null);

        return redirect()->route('admin.wkp.index')->with('success', "WKP {$wkp->name} berhasil dihapus.");
    }
}
