<?php

namespace App\Http\Controllers;

use App\Enums\AccessLevel;
use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\Wkp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class DatasetController extends Controller
{
    /**
     * Display the Dataset Explorer.
     */
    public function index(Request $request): Response
    {
        $query = Dataset::with(['wkp:id,name,slug,province', 'dataSource:id,name']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('type', $request->category);
        }

        if ($request->filled('format')) {
            $query->where('format', $request->format);
        }

        if ($request->filled('access')) {
            $query->where('access_level', $request->access);
        }

        if ($request->filled('wkp')) {
            $query->where('wkp_id', $request->wkp);
        }

        $datasets = $query->latest()->paginate(12)->withQueryString();

        $categories = Dataset::distinct()->pluck('type')->filter()->values();
        $formats = Dataset::distinct()->pluck('format')->filter()->values();
        $wkps = Wkp::where('published', true)->has('datasets')->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Public/DataExplorer', [
            'datasets' => $datasets,
            'filters' => [
                'search' => $request->search ?? '',
                'category' => $request->category ?? '',
                'format' => $request->format ?? '',
                'access' => $request->access ?? '',
                'wkp' => $request->wkp ?? '',
            ],
            'categories' => $categories,
            'formats' => $formats,
            'wkps' => $wkps,
            'totalCount' => Dataset::count(),
        ]);
    }

    /**
     * Display specific dataset details with metadata inspection.
     */
    public function show(string $slug): Response
    {
        $dataset = Dataset::where('slug', $slug)
            ->with(['wkp', 'dataSource'])
            ->firstOrFail();

        $relatedDatasets = Dataset::where('id', '!=', $dataset->id)
            ->where(function ($q) use ($dataset) {
                $q->where('type', $dataset->type)
                    ->orWhere('wkp_id', $dataset->wkp_id);
            })
            ->take(3)
            ->get();

        return Inertia::render('Public/DatasetDetail', [
            'dataset' => $dataset,
            'relatedDatasets' => $relatedDatasets,
            'canDownload' => Gate::allows('download', $dataset),
        ]);
    }

    /**
     * Download or retrieve the dataset payload.
     * Enforces access control, records audit log, increments download counter.
     */
    public function download(Dataset $dataset)
    {
        Gate::authorize('download', $dataset);

        $dataset->increment('download_count');

        AuditLog::record('downloaded', $dataset, null, [
            'format' => $dataset->format,
            'access_level' => $dataset->access_level->value,
        ]);

        // If file exists on disk, return download response, else return metadata json download
        $content = json_encode([
            'dataset_id' => $dataset->id,
            'name' => $dataset->name,
            'slug' => $dataset->slug,
            'type' => $dataset->type,
            'format' => $dataset->format,
            'version' => $dataset->version,
            'metadata' => $dataset->metadata,
            'wkp' => $dataset->wkp?->name,
            'provenance' => $dataset->dataSource?->name,
            'exported_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT);

        return response($content, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$dataset->slug}-metadata.json\"",
        ]);
    }
}

