<?php

namespace App\Http\Controllers;

use App\Models\ProjectMapConfig;
use App\Models\ProjectUnitLocator;
use App\Models\SharedDatabase;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class ProjectMapConfigController extends Controller
{
    /**
     * Danh sách dự án để chọn cấu hình Bản đồ 3D.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $filter = $request->input('filter', 'all'); // all, configured, unconfigured
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 20);

        $dbError = null;
        $projects = collect();
        $totalProjectsCount = 0;

        $configs = ProjectMapConfig::all()->keyBy('project_id');
        $configuredCount = $configs->count();
        $activeCount = $configs->where('is_active', true)->count();

        try {
            $query = SharedDatabase::table('posts');
            try {
                $query = $query->where(function ($q) {
                    $q->where('sort_by', 'Product')
                      ->orWhereNull('sort_by');
                });
            } catch (Exception $e) {
                // Ignore if sort_by column does not exist
            }

            if (!empty($search)) {
                $query = $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('slug', 'LIKE', "%{$search}%")
                      ->orWhere('address', 'LIKE', "%{$search}%");
                });
            }

            $rawProjects = $query->select([
                'id', 'name', 'slug', 'img', 'address', 'status', 'created_at',
            ])->orderBy('id', 'desc')->get();

            $allProjects = $rawProjects->map(function ($p) use ($configs) {
                $p->map_config = $configs->get($p->id);
                return $p;
            })->sort(function ($a, $b) {
                $pa = $a->map_config ? ($a->map_config->is_active ? 2 : 1) : 0;
                $pb = $b->map_config ? ($b->map_config->is_active ? 2 : 1) : 0;
                if ($pa !== $pb) {
                    return $pb <=> $pa;
                }
                return $b->id <=> $a->id;
            })->values();

            if ($filter === 'configured') {
                $filtered = $allProjects->filter(fn($p) => $p->map_config !== null);
            } elseif ($filter === 'unconfigured') {
                $filtered = $allProjects->filter(fn($p) => $p->map_config === null);
            } else {
                $filtered = $allProjects;
            }

            $totalProjectsCount = $allProjects->count();
            $totalFiltered = $filtered->count();

            $itemsForCurrentPage = $filtered->slice(($page - 1) * $perPage, $perPage)->values();
            $projects = new LengthAwarePaginator(
                $itemsForCurrentPage,
                $totalFiltered,
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } catch (Exception $e) {
            $dbError = $e->getMessage();
        }

        return view('admin.map-3d.index', compact(
            'projects',
            'search',
            'filter',
            'dbError',
            'totalProjectsCount',
            'configuredCount',
            'activeCount'
        ));
    }

    /**
     * Hiển thị trang cấu hình & căn chỉnh bản đồ 3D cho dự án.
     */
    public function edit(int $projectId)
    {
        $project = $this->resolveProject($projectId);
        if (!$project) {
            return redirect()
                ->route('admin.map-3d.index')
                ->with('error', 'Không tìm thấy dự án có ID #' . $projectId);
        }

        $config = ProjectMapConfig::firstOrNew(
            ['project_id' => $projectId],
            [
                'longitude' => 105.78850000,
                'latitude' => 20.99650000,
                'altitude' => 0,
                'rotation_x' => 90,
                'rotation_y' => 0,
                'rotation_z' => 0,
                'scale' => 1,
                'default_zoom' => 16.2,
                'default_pitch' => 60,
                'default_bearing' => -20,
                'model_3d_path' => 'models/sample-tower.glb',
                'is_active' => true,
            ]
        );

        $mapboxToken = ProjectMapConfig::getMapboxToken();
        $sampleModelUrl = route('admin.unit-locators.media', ['path' => 'models/sample-tower.glb']);

        return view('admin.unit-locators.map-3d', compact(
            'project',
            'config',
            'mapboxToken',
            'sampleModelUrl'
        ));
    }

    /**
     * Lưu cấu hình tọa độ, góc xoay, tỷ lệ và upload file mô hình 3D (.glb/.gltf).
     */
    public function update(Request $request, int $projectId)
    {
        $validated = $request->validate([
            'map_type' => 'nullable|in:3d_model,aerial_image',
            'longitude' => 'required|numeric|between:-180,180',
            'latitude' => 'required|numeric|between:-90,90',
            'altitude' => 'nullable|numeric|between:-500,5000',
            'rotation_x' => 'nullable|numeric|between:-360,360',
            'rotation_y' => 'nullable|numeric|between:-360,360',
            'rotation_z' => 'nullable|numeric|between:-360,360',
            'scale' => 'nullable|numeric|min:0.01|max:100',
            'default_zoom' => 'nullable|numeric|min:1|max:22',
            'default_pitch' => 'nullable|numeric|min:0|max:85',
            'default_bearing' => 'nullable|numeric|between:-180,180',
            'is_active' => 'nullable|boolean',
            'use_sample_model' => 'nullable|boolean',
            'exclude_osm_radius' => 'nullable|numeric|min:0|max:5000',
            'overlay_width_m' => 'nullable|numeric|min:10|max:20000',
            'overlay_height_m' => 'nullable|numeric|min:10|max:20000',
            'overlay_opacity' => 'nullable|numeric|min:0.1|max:1',
            'overlay_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:102400',
            'zones' => 'nullable|string',
            'model_3d_file' => [
                'nullable',
                'file',
                'max:102400',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['glb', 'gltf'], true)) {
                        $fail('File mô hình 3D phải có định dạng .glb hoặc .gltf.');
                    }
                },
            ],
        ]);

        $existing = ProjectMapConfig::where('project_id', $projectId)->first();
        $modelPath = $existing?->model_3d_path ?: 'models/sample-tower.glb';
        $overlayPath = $existing?->overlay_image_path;

        if ($request->boolean('use_sample_model')) {
            $modelPath = 'models/sample-tower.glb';
        }

        if ($request->hasFile('model_3d_file')) {
            $file = $request->file('model_3d_file');
            $ext = strtolower($file->getClientOriginalExtension());
            $filename = 'project-' . $projectId . '-' . time() . '.' . $ext;
            $modelPath = $file->storeAs('models', $filename, 'public');

            if ($existing && $existing->model_3d_path && $existing->model_3d_path !== 'models/sample-tower.glb') {
                Storage::disk('public')->delete($existing->model_3d_path);
            }
        }

        if ($request->hasFile('overlay_image_file')) {
            $imgFile = $request->file('overlay_image_file');
            $imgExt = strtolower($imgFile->getClientOriginalExtension());
            $imgName = 'project-' . $projectId . '-aerial-' . time() . '.' . $imgExt;
            $overlayPath = $imgFile->storeAs('overlays', $imgName, 'public');

            if ($existing && $existing->overlay_image_path) {
                Storage::disk('public')->delete($existing->overlay_image_path);
            }
        }

        $radiusMeters = (float) ($validated['exclude_osm_radius'] ?? 0);
        $excludeBbox = null;
        if ($radiusMeters > 0) {
            $lat = (float) $validated['latitude'];
            $lng = (float) $validated['longitude'];
            $dLat = $radiusMeters / 111320.0;
            $dLng = $radiusMeters / (111320.0 * max(cos(deg2rad($lat)), 0.1));
            $excludeBbox = [
                'min_lng' => round($lng - $dLng, 7),
                'max_lng' => round($lng + $dLng, 7),
                'min_lat' => round($lat - $dLat, 7),
                'max_lat' => round($lat + $dLat, 7),
                'radius_m' => $radiusMeters,
            ];
        }

        $zonesData = $existing?->zones;
        if ($request->has('zones')) {
            $decodedZones = json_decode((string) $request->input('zones', '[]'), true);
            $zonesData = is_array($decodedZones) ? array_values($decodedZones) : [];
        }

        $config = ProjectMapConfig::updateOrCreate(
            ['project_id' => $projectId],
            [
                'map_type' => $validated['map_type'] ?? ($existing?->map_type ?: '3d_model'),
                'longitude' => $validated['longitude'],
                'latitude' => $validated['latitude'],
                'altitude' => $validated['altitude'] ?? 0,
                'rotation_x' => $validated['rotation_x'] ?? 90,
                'rotation_y' => $validated['rotation_y'] ?? 0,
                'rotation_z' => $validated['rotation_z'] ?? 0,
                'scale' => $validated['scale'] ?? ($existing?->scale ?: 1),
                'default_zoom' => $validated['default_zoom'] ?? 16.2,
                'default_pitch' => $validated['default_pitch'] ?? 60,
                'default_bearing' => $validated['default_bearing'] ?? -20,
                'model_3d_path' => $modelPath,
                'overlay_image_path' => $overlayPath,
                'overlay_width_m' => $validated['overlay_width_m'] ?? ($existing?->overlay_width_m ?: 800),
                'overlay_height_m' => $validated['overlay_height_m'] ?? $existing?->overlay_height_m,
                'overlay_opacity' => $validated['overlay_opacity'] ?? ($existing?->overlay_opacity ?: 0.90),
                'exclude_osm_bbox' => $excludeBbox,
                'zones' => $zonesData,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã lưu cấu hình Bản đồ 3D thành công.',
                'config' => $config,
                'model_url' => $config->model_url,
                'overlay_image_url' => $config->overlay_image_url,
            ]);
        }

        return redirect()
            ->route('admin.map-3d.edit', $projectId)
            ->with('success', 'Đã lưu cấu hình Bản đồ 3D thành công.');
    }

    private function resolveProject(int $projectId): ?object
    {
        try {
            $project = SharedDatabase::table('posts')->where('id', $projectId)->first();
            if ($project) {
                return $project;
            }
        } catch (Exception $e) {
            // Fallback to local locator record below
        }

        $sample = ProjectUnitLocator::where('project_id', $projectId)->first();
        if (!$sample) {
            return null;
        }

        return (object) [
            'id' => $projectId,
            'name' => $sample->project_name ?: 'Dự án #' . $projectId,
            'address' => 'Việt Nam',
        ];
    }
}
