<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\GeothermalMediaAsset;
use App\Models\PowerPlant;
use App\Models\Wkp;
use App\Services\GeothermalMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    private const MAX_IMAGE_WIDTH = 1920;

    private const UPLOAD_DIR = 'geothermal-media';

    /**
     * Display the centralized WKP & PLTP Media Management Hub.
     */
    public function index(Request $request): Response
    {
        $wkps = Wkp::query()
            ->with(['powerPlants:id,wkp_id,name,slug,installed_capacity_mw', 'operator:id,name'])
            ->orderByRaw("CASE WHEN development_status = 'operation' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get([
                'id', 'name', 'slug', 'code', 'province', 'island',
                'development_status', 'published',
            ]);

        $powerPlants = PowerPlant::query()
            ->with(['wkp:id,name,slug,province', 'operator:id,name'])
            ->orderBy('name')
            ->get([
                'id', 'wkp_id', 'name', 'slug', 'code',
                'installed_capacity_mw', 'type', 'status',
            ]);

        $wkpItems = $wkps->map(function (Wkp $wkp): array {
            $media = GeothermalMediaService::resolveForWkp($wkp);
            $directOverride = GeothermalMediaService::getOverrides()[$wkp->slug] ?? null;

            return [
                'entity_type' => GeothermalMediaAsset::TYPE_WKP,
                'entity_id' => $wkp->id,
                'slug' => $wkp->slug,
                'name' => $wkp->name,
                'subtitle' => trim(($wkp->province ?: $wkp->island ?: 'Indonesia').($wkp->code ? ' · '.$wkp->code : '')),
                'status' => $wkp->development_status->value,
                'status_label' => $wkp->development_status->label(),
                'is_operational' => $wkp->development_status->value === 'operation',
                'published' => (bool) $wkp->published,
                'image_url' => $media['image_url'] ?? null,
                'raw_image_url' => $media['raw_image_url'] ?? null,
                'caption' => $media['caption'] ?? '',
                'source' => $media['source'] ?? '',
                'plant_name' => $media['plant_name'] ?? ($wkp->powerPlants->first()?->name ?? null),
                'capacity_mw' => $media['capacity_mw'] ?? ($wkp->powerPlants->sum('installed_capacity_mw') ?: null),
                'is_custom' => $directOverride !== null,
                'is_inherited' => $directOverride === null && ($media['is_custom'] ?? false),
                'linked_entities' => $wkp->powerPlants->map(fn ($pl) => [
                    'slug' => $pl->slug,
                    'name' => $pl->name,
                ])->values()->all(),
                'public_url' => '/wkp/'.$wkp->slug,
            ];
        })->values();

        $plantItems = $powerPlants->map(function (PowerPlant $plant): array {
            $media = GeothermalMediaService::resolveForPowerPlant($plant);
            $directOverride = GeothermalMediaService::getOverrides()[$plant->slug] ?? null;

            return [
                'entity_type' => GeothermalMediaAsset::TYPE_POWER_PLANT,
                'entity_id' => $plant->id,
                'slug' => $plant->slug,
                'name' => $plant->name,
                'subtitle' => ($plant->wkp?->name ? $plant->wkp->name.' · ' : '').($plant->wkp?->province ?? 'Indonesia'),
                'status' => $plant->status,
                'status_label' => ucfirst((string) $plant->status),
                'is_operational' => $plant->status === 'operational',
                'published' => true,
                'image_url' => $media['image_url'] ?? null,
                'raw_image_url' => $media['raw_image_url'] ?? null,
                'caption' => $media['caption'] ?? '',
                'source' => $media['source'] ?? '',
                'plant_name' => $plant->name,
                'capacity_mw' => $plant->installed_capacity_mw !== null ? (float) $plant->installed_capacity_mw : null,
                'is_custom' => $directOverride !== null,
                'is_inherited' => $directOverride === null && ($media['is_custom'] ?? false),
                'linked_entities' => $plant->wkp ? [[
                    'slug' => $plant->wkp->slug,
                    'name' => $plant->wkp->name,
                ]] : [],
                'public_url' => '/power-plants/'.$plant->slug,
            ];
        })->values();

        $allItems = $wkpItems->concat($plantItems)->values();

        return Inertia::render('Admin/Media/Index', [
            'items' => $allItems,
            'presets' => GeothermalMediaService::getPresetLibrary(),
            'initialSearch' => (string) $request->query('search', ''),
            'stats' => [
                'total_wkp' => $wkpItems->count(),
                'wkp_with_photo' => $wkpItems->filter(fn ($i) => ! empty($i['image_url']))->count(),
                'total_plants' => $plantItems->count(),
                'plants_with_photo' => $plantItems->filter(fn ($i) => ! empty($i['image_url']))->count(),
                'custom_overrides' => GeothermalMediaAsset::count(),
            ],
        ]);
    }

    /**
     * Store or update centralized media for a WKP or PowerPlant (supports file upload or preset/URL).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/i'],
            'entity_type' => ['required', 'in:wkp,power_plant'],
            'entity_id' => ['nullable', 'integer', 'min:1'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'preset_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $v = trim((string) $value);
                    $isSafeLocal = str_starts_with($v, '/images/') || str_starts_with($v, '/storage/');
                    $isSafeHttps = str_starts_with($v, 'https://') && filter_var($v, FILTER_VALIDATE_URL) !== false;
                    if (! $isSafeLocal && ! $isSafeHttps) {
                        $fail('URL gambar harus berupa path lokal (/images/ atau /storage/) atau tautan HTTPS yang valid.');
                    }
                },
            ],
            'caption' => ['nullable', 'string', 'max:500'],
            'source' => ['nullable', 'string', 'max:255'],
            'sync_linked' => ['boolean'],
        ]);

        $slug = $validated['slug'];
        $entityType = $validated['entity_type'];
        $entity = $this->resolveEntity($entityType, $validated['entity_id'] ?? null, $slug);

        if (! $entity && GeothermalMediaService::getMediaForSlug($slug) === null) {
            return back()->withErrors(['slug' => 'Entitas WKP atau PLTP tidak ditemukan.']);
        }

        $existing = GeothermalMediaAsset::where('slug', $slug)->first();
        $oldStoragePath = $existing?->storage_path;

        $imageUrl = $existing?->image_url;
        $newStoragePath = $existing?->storage_path;

        if ($request->hasFile('image')) {
            [$imageUrl, $newStoragePath] = $this->storeNormalizedUpload($request->file('image'), $slug);
        } elseif (! empty($validated['preset_url'])) {
            $rawPreset = explode('?', trim((string) $validated['preset_url']))[0];
            $imageUrl = $rawPreset;
            $newStoragePath = str_starts_with($rawPreset, '/storage/'.self::UPLOAD_DIR.'/')
                ? substr($rawPreset, strlen('/storage/'))
                : null;
        }

        if (! $imageUrl) {
            return back()->withErrors(['image' => 'Silakan unggah file gambar atau pilih gambar dari galeri.']);
        }

        $defaultMeta = GeothermalMediaService::getMediaForSlug($slug);
        $caption = $validated['caption'] ?? ($defaultMeta['caption'] ?? null);
        $source = $validated['source'] ?? ($defaultMeta['source'] ?? 'GEONUSA Media Hub');
        $plantName = $entity instanceof PowerPlant
            ? $entity->name
            : ($defaultMeta['plant_name'] ?? null);
        $capacityMw = $entity instanceof PowerPlant
            ? $entity->installed_capacity_mw
            : ($defaultMeta['capacity_mw'] ?? null);

        $asset = GeothermalMediaAsset::updateOrCreate(
            ['slug' => $slug],
            [
                'entity_type' => $entityType,
                'entity_id' => $entity?->id ?? ($validated['entity_id'] ?? null),
                'image_url' => $imageUrl,
                'storage_path' => $newStoragePath,
                'caption' => $caption,
                'source' => $source,
                'plant_name' => $plantName,
                'capacity_mw' => $capacityMw,
                'updated_by' => $request->user()?->id,
            ]
        );

        $syncedCount = 0;
        if ($request->boolean('sync_linked', true) && $entity) {
            $syncedCount = $this->syncLinkedEntities($entity, $asset, $request->user()?->id);
        }

        if ($oldStoragePath && $oldStoragePath !== $newStoragePath) {
            $this->deleteStorageFileIfUnused($oldStoragePath);
        }

        GeothermalMediaService::flushCache();

        AuditLog::record('media_updated', $asset, null, [
            'slug' => $slug,
            'entity_type' => $entityType,
            'image_url' => $imageUrl,
            'synced_linked' => $syncedCount,
        ]);

        $msg = "Gambar {$slug} berhasil diperbarui secara terpusat untuk Beranda, WKP Explorer, dan Geothermal Atlas.";
        if ($syncedCount > 0) {
            $msg .= " ({$syncedCount} entitas terkait ikut tersinkronisasi.)";
        }

        return back()->with('success', $msg);
    }

    /**
     * Reset a custom media override back to the built-in verified asset.
     */
    public function destroy(Request $request, string $slug): RedirectResponse
    {
        $asset = GeothermalMediaAsset::where('slug', $slug)->firstOrFail();
        $oldStoragePath = $asset->storage_path;
        $oldSnapshot = ['slug' => $slug, 'image_url' => $asset->image_url];

        $asset->delete();

        if ($oldStoragePath) {
            $this->deleteStorageFileIfUnused($oldStoragePath);
        }

        GeothermalMediaService::flushCache();

        AuditLog::record('media_reset', $asset, $oldSnapshot, null);

        return back()->with('success', "Media {$slug} dikembalikan ke pengaturan default.");
    }

    private function resolveEntity(string $type, ?int $id, string $slug): Wkp|PowerPlant|null
    {
        if ($type === GeothermalMediaAsset::TYPE_POWER_PLANT) {
            return $id
                ? (PowerPlant::with('wkp')->find($id) ?: PowerPlant::with('wkp')->where('slug', $slug)->first())
                : PowerPlant::with('wkp')->where('slug', $slug)->first();
        }

        return $id
            ? (Wkp::with('powerPlants')->find($id) ?: Wkp::with('powerPlants')->where('slug', $slug)->first())
            : Wkp::with('powerPlants')->where('slug', $slug)->first();
    }

    private function syncLinkedEntities(Wkp|PowerPlant $entity, GeothermalMediaAsset $sourceAsset, ?int $userId): int
    {
        $synced = 0;

        if ($entity instanceof Wkp) {
            foreach ($entity->powerPlants as $plant) {
                if ($plant->slug === $sourceAsset->slug) {
                    continue;
                }
                GeothermalMediaAsset::updateOrCreate(
                    ['slug' => $plant->slug],
                    [
                        'entity_type' => GeothermalMediaAsset::TYPE_POWER_PLANT,
                        'entity_id' => $plant->id,
                        'image_url' => $sourceAsset->image_url,
                        'storage_path' => $sourceAsset->storage_path,
                        'caption' => $sourceAsset->caption,
                        'source' => $sourceAsset->source,
                        'plant_name' => $plant->name,
                        'capacity_mw' => $plant->installed_capacity_mw,
                        'updated_by' => $userId,
                    ]
                );
                $synced++;
            }
        } elseif ($entity instanceof PowerPlant && $entity->wkp) {
            $wkp = $entity->wkp;
            if ($wkp->slug !== $sourceAsset->slug) {
                GeothermalMediaAsset::updateOrCreate(
                    ['slug' => $wkp->slug],
                    [
                        'entity_type' => GeothermalMediaAsset::TYPE_WKP,
                        'entity_id' => $wkp->id,
                        'image_url' => $sourceAsset->image_url,
                        'storage_path' => $sourceAsset->storage_path,
                        'caption' => $sourceAsset->caption,
                        'source' => $sourceAsset->source,
                        'plant_name' => $entity->name,
                        'capacity_mw' => $entity->installed_capacity_mw,
                        'updated_by' => $userId,
                    ]
                );
                $synced++;
            }
        }

        return $synced;
    }

    /**
     * Validate actual raster image bytes, strip metadata via GD, bound width cleanly to 1920px,
     * and store safely under public disk geothermal-media/.
     *
     * @return array{0: string, 1: string}
     */
    private function storeNormalizedUpload(UploadedFile $file, string $slug): array
    {
        $realPath = $file->getRealPath();
        $info = $realPath ? @getimagesize($realPath) : false;
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            abort(422, 'File gambar tidak valid atau rusak.');
        }

        $safeSlug = Str::slug($slug) ?: 'media';
        $baseName = $safeSlug.'-'.Str::lower(Str::random(10));

        $rawBytes = @file_get_contents($realPath);
        $srcImg = $rawBytes ? @imagecreatefromstring($rawBytes) : false;

        if ($srcImg !== false && function_exists('imagejpeg')) {
            $width = imagesx($srcImg);
            $height = imagesy($srcImg);

            // Auto-orient EXIF JPEG if needed
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($realPath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $rotated = match ($orientation) {
                    3 => imagerotate($srcImg, 180, 0),
                    6 => imagerotate($srcImg, -90, 0),
                    8 => imagerotate($srcImg, 90, 0),
                    default => false,
                };
                if ($rotated !== false) {
                    imagedestroy($srcImg);
                    $srcImg = $rotated;
                    $width = imagesx($srcImg);
                    $height = imagesy($srcImg);
                }
            }

            if ($width > self::MAX_IMAGE_WIDTH && $height > 0) {
                $targetW = self::MAX_IMAGE_WIDTH;
                $targetH = (int) round(($height / $width) * $targetW);
                $resized = imagecreatetruecolor($targetW, $targetH);
                imagecopyresampled($resized, $srcImg, 0, 0, 0, 0, $targetW, $targetH, $width, $height);
                imagedestroy($srcImg);
                $srcImg = $resized;
            }

            // Composite transparency cleanly onto bright natural surface if PNG/WebP alpha
            $canvas = imagecreatetruecolor(imagesx($srcImg), imagesy($srcImg));
            $bg = imagecolorallocate($canvas, 249, 251, 246);
            imagefill($canvas, 0, 0, $bg);
            imagecopy($canvas, $srcImg, 0, 0, 0, 0, imagesx($srcImg), imagesy($srcImg));
            imagedestroy($srcImg);

            imageinterlace($canvas, true);
            ob_start();
            imagejpeg($canvas, null, 88);
            $encoded = (string) ob_get_clean();
            imagedestroy($canvas);

            $relativePath = self::UPLOAD_DIR.'/'.$baseName.'.jpg';
            Storage::disk('public')->put($relativePath, $encoded);

            return ['/storage/'.$relativePath, $relativePath];
        }

        // Safe fallback extension from validated image type (never trust client extension)
        $ext = match ($info[2]) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => 'jpg',
        };
        $relativePath = self::UPLOAD_DIR.'/'.$baseName.'.'.$ext;
        Storage::disk('public')->putFileAs(self::UPLOAD_DIR, $file, $baseName.'.'.$ext);

        return ['/storage/'.$relativePath, $relativePath];
    }

    private function deleteStorageFileIfUnused(string $storagePath): void
    {
        $normalized = ltrim(str_replace(['..', '\\'], ['', '/'], $storagePath), '/');
        if (! str_starts_with($normalized, self::UPLOAD_DIR.'/')) {
            return;
        }

        $stillReferenced = GeothermalMediaAsset::where('storage_path', $normalized)->exists();
        if (! $stillReferenced && Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}
