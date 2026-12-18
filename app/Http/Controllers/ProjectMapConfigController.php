<?php

namespace App\Http\Controllers;

use App\Models\ProjectMapConfig;
use App\Models\ProjectUnitLocator;
use App\Models\SharedDatabase;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ProjectMapConfigController extends Controller
{
    /**
     * Danh sách các Bản đồ 3D đã tạo.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $filter = $request->input('filter', 'all'); // all, active, inactive
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', 20);

        $dbError = null;
        $allProjectsById = collect();

        try {
            $allProjectsById = $this->fetchAllProjects()->keyBy('id');
        } catch (Exception $e) {
            $dbError = $e->getMessage();
        }

        $allMaps = ProjectMapConfig::orderByDesc('id')->get()->map(function ($map) use ($allProjectsById) {
            $map->ensureFolderExists();
            $map->project = $map->project_id ? $allProjectsById->get($map->project_id) : null;
            if (!$map->project && $map->project_id) {
                $sample = ProjectUnitLocator::where('project_id', $map->project_id)->first();
                if ($sample) {
                    $map->project = (object) [
                        'id' => $map->project_id,
                        'name' => $sample->project_name ?: ('Dự án #' . $map->project_id),
                        'slug' => (string) $map->project_id,
                        'img' => null,
                        'address' => null,
                    ];
                }
            }
            return $map;
        });

        $totalMapsCount = $allMaps->count();
        $activeCount = $allMaps->where('is_active', true)->count();
        $inactiveCount = $allMaps->where('is_active', false)->count();

        $filtered = $allMaps;

        if (!empty($search)) {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function ($map) use ($needle) {
                $mapName = mb_strtolower((string) ($map->name ?? ''));
                $projName = mb_strtolower((string) ($map->project->name ?? ''));
                $projAddr = mb_strtolower((string) ($map->project->address ?? ''));
                $idStr = (string) $map->id;

                return str_contains($mapName, $needle)
                    || str_contains($projName, $needle)
                    || str_contains($projAddr, $needle)
                    || $idStr === $needle;
            });
        }

        if ($filter === 'active') {
            $filtered = $filtered->filter(fn($m) => (bool) $m->is_active);
        } elseif ($filter === 'inactive') {
            $filtered = $filtered->filter(fn($m) => !$m->is_active);
        }

        $filtered = $filtered->values();
        $itemsForCurrentPage = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $maps = new LengthAwarePaginator(
            $itemsForCurrentPage,
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $projects = $allProjectsById->values();

        return view('admin.map-3d.index', compact(
            'maps',
            'projects',
            'search',
            'filter',
            'dbError',
            'totalMapsCount',
            'activeCount',
            'inactiveCount'
        ));
    }

    /**
     * Gắn nhanh dự án cho Bản đồ 3D từ danh sách (AJAX).
     */
    public function assignProject(Request $request, ProjectMapConfig $mapConfig)
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $mapConfig->project_id = !empty($validated['project_id']) ? (int) $validated['project_id'] : null;
        $mapConfig->save();

        return response()->json([
            'success' => true,
            'message' => $mapConfig->project_id ? 'Đã gắn dự án cho Bản đồ 3D.' : 'Đã bỏ gắn dự án.',
            'project_id' => $mapConfig->project_id,
        ]);
    }

    /**
     * Form tạo Bản đồ 3D mới.
     */
    public function create(Request $request)
    {
        $selectedProjectId = $request->query('project_id') ? (int) $request->query('project_id') : null;
        $project = $selectedProjectId ? $this->resolveProject($selectedProjectId) : null;

        $config = new ProjectMapConfig([
            'name' => $project?->name ?? '',
            'project_id' => $selectedProjectId,
            'map_type' => '3d_model',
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
        ]);

        return $this->renderEditorView($config, $project);
    }

    /**
     * Lưu Bản đồ 3D mới tạo.
     */
    public function store(Request $request)
    {
        return $this->saveMapConfig($request, null);
    }

    /**
     * Hiển thị trang cấu hình & căn chỉnh Bản đồ 3D theo ID của map.
     */
    public function edit(int $mapId)
    {
        $config = ProjectMapConfig::find($mapId);
        if (!$config) {
            return redirect()
                ->route('admin.map-3d.index')
                ->with('error', 'Không tìm thấy Bản đồ 3D có ID #' . $mapId);
        }

        $config->ensureFolderExists();
        $project = $config->project_id ? $this->resolveProject((int) $config->project_id) : null;

        return $this->renderEditorView($config, $project);
    }

    /**
     * Cập nhật cấu hình Bản đồ 3D theo ID của map.
     */
    public function update(Request $request, int $mapId)
    {
        $existing = ProjectMapConfig::findOrFail($mapId);
        return $this->saveMapConfig($request, $existing);
    }

    /**
     * Xóa Bản đồ 3D.
     */
    public function destroy(int $mapId)
    {
        $config = ProjectMapConfig::find($mapId);
        if (!$config) {
            return redirect()
                ->route('admin.map-3d.index')
                ->with('error', 'Không tìm thấy Bản đồ 3D để xóa.');
        }

        if ($config->model_3d_path && $config->model_3d_path !== 'models/sample-tower.glb') {
            Storage::disk('public')->delete($config->model_3d_path);
        }
        if ($config->overlay_image_path) {
            Storage::disk('public')->delete($config->overlay_image_path);
        }
        if ($config->plan_2d_image_path) {
            Storage::disk('public')->delete($config->plan_2d_image_path);
        }
        if (!empty($config->folder_path)) {
            Storage::disk('public')->deleteDirectory($config->folder_path);
        }

        $config->delete();

        return redirect()
            ->route('admin.map-3d.index')
            ->with('success', 'Đã xóa Bản đồ 3D thành công.');
    }

    /**
     * Legacy route: mở cấu hình theo project_id (chuyển hướng sang edit map hoặc create).
     */
    public function editByProject(Request $request, int $projectId)
    {
        $existing = ProjectMapConfig::where('project_id', $projectId)->orderByDesc('id')->first();
        if ($existing) {
            $section = $request->query('section');
            $parameters = ['mapConfig' => $existing->id];
            if (in_array($section, ['lots', 'content'], true)) {
                $parameters['section'] = $section;
            }
            return redirect()->route('admin.map-3d.edit', $parameters);
        }

        return redirect()->route('admin.map-3d.create', ['project_id' => $projectId]);
    }

    /**
     * Legacy route: cập nhật cấu hình theo project_id.
     */
    public function updateByProject(Request $request, int $projectId)
    {
        $existing = ProjectMapConfig::where('project_id', $projectId)->orderByDesc('id')->first();
        $request->merge(['project_id' => $projectId]);

        return $this->saveMapConfig($request, $existing);
    }

    private function renderEditorView(ProjectMapConfig $config, ?object $project)
    {
        $mapboxToken = ProjectMapConfig::getMapboxToken();
        $sampleModelUrl = route('admin.unit-locators.media', ['path' => 'models/sample-tower.glb']);

        $allProjects = collect();
        $dbError = null;
        try {
            $allProjects = $this->fetchAllProjects();
        } catch (Exception $e) {
            $dbError = $e->getMessage();
        }

        $projectBlocks = collect();
        if ($config->project_id) {
            $projectBlocks = ProjectUnitLocator::where('project_id', $config->project_id)
                ->whereNotNull('block')
                ->where('block', '!=', '')
                ->distinct()
                ->pluck('block')
                ->sort()
                ->values();
        }

        return view('admin.unit-locators.map-3d', compact(
            'project',
            'config',
            'mapboxToken',
            'sampleModelUrl',
            'projectBlocks',
            'allProjects',
            'dbError'
        ));
    }

    private function saveMapConfig(Request $request, ?ProjectMapConfig $existing)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'project_id' => 'nullable|integer|min:1',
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
            'overlay_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:153600',
            'plan_2d_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:153600',
            'zones' => 'nullable|string',
            'ui_settings' => 'nullable|string',
            'model_3d_file' => [
                'nullable',
                'file',
                'max:153600',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['glb', 'gltf'], true)) {
                        $fail('File mô hình 3D phải có định dạng .glb hoặc .gltf.');
                    }
                },
            ],
        ]);

        $projectId = $existing ? $existing->project_id : ($validated['project_id'] ?? null);
        $mapName = trim((string) ($validated['name'] ?? $existing?->name ?? ''));
        if (!$existing && $mapName === '' && $projectId) {
            $resolvedProj = $this->resolveProject($projectId);
            $mapName = $resolvedProj?->name ?: ('Bản đồ dự án #' . $projectId);
        }

        $modelPath = $existing?->model_3d_path ?: 'models/sample-tower.glb';
        $overlayPath = $existing?->overlay_image_path;
        $plan2dPath = $existing?->plan_2d_image_path;

        if ($request->boolean('use_sample_model')) {
            $modelPath = 'models/sample-tower.glb';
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

        $uiSettingsData = $existing?->ui_settings ?? [];
        if ($request->has('ui_settings')) {
            $decodedUi = json_decode((string) $request->input('ui_settings', '{}'), true);
            if (is_array($decodedUi)) {
                $uiSettingsData = $decodedUi;
            }
        }

        $payload = [
            'name' => $mapName !== '' ? $mapName : null,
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
            'plan_2d_image_path' => $plan2dPath,
            'overlay_width_m' => $validated['overlay_width_m'] ?? ($existing?->overlay_width_m ?: 800),
            'overlay_height_m' => $validated['overlay_height_m'] ?? $existing?->overlay_height_m,
            'overlay_opacity' => $validated['overlay_opacity'] ?? ($existing?->overlay_opacity ?: 0.90),
            'exclude_osm_bbox' => $excludeBbox,
            'zones' => $zonesData,
            'ui_settings' => $uiSettingsData,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : ($existing ? $existing->is_active : true),
        ];

        if ($existing) {
            $existing->update($payload);
            $config = $existing;
        } else {
            $config = ProjectMapConfig::create($payload + ['project_id' => $projectId]);
            if (empty($config->name)) {
                $config->update(['name' => 'Bản đồ 3D #' . $config->id]);
            }
        }

        $folderPath = $config->ensureFolderExists();
        $this->storeUploadedMapFiles($request, $config, $folderPath);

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
            ->route('admin.map-3d.edit', $config->id)
            ->with('success', 'Đã lưu cấu hình Bản đồ 3D thành công.');
    }

    /**
     * Lưu các file upload của Bản đồ 3D vào thư mục riêng của bản đồ đó.
     */
    private function storeUploadedMapFiles(Request $request, ProjectMapConfig $config, string $folderPath): void
    {
        $updates = [];
        $fileMap = [
            'model_3d_file' => [
                'column' => 'model_3d_path',
                'prefix' => 'model',
                'skip_delete' => 'models/sample-tower.glb',
            ],
            'overlay_image_file' => [
                'column' => 'overlay_image_path',
                'prefix' => 'aerial',
                'skip_delete' => null,
            ],
            'plan_2d_image_file' => [
                'column' => 'plan_2d_image_path',
                'prefix' => 'plan-2d',
                'skip_delete' => null,
            ],
        ];

        foreach ($fileMap as $inputName => $meta) {
            if (!$request->hasFile($inputName)) {
                continue;
            }

            $file = $request->file($inputName);
            $ext = strtolower($file->getClientOriginalExtension());
            $filename = $meta['prefix'] . '-' . time() . '.' . $ext;
            $newPath = $file->storeAs($folderPath, $filename, 'public');

            $oldPath = $config->{$meta['column']};
            if ($oldPath && $oldPath !== $newPath && $oldPath !== $meta['skip_delete']) {
                Storage::disk('public')->delete($oldPath);
            }

            $updates[$meta['column']] = $newPath;
        }

        if (!empty($updates)) {
            $config->update($updates);
        }
    }

    private function fetchAllProjects(): Collection
    {
        $query = SharedDatabase::table('posts');
        try {
            $query = $query->where(function ($q) {
                $q->where('sort_by', 'Product')
                  ->orWhereNull('sort_by');
            });
        } catch (Exception $e) {
            // Ignore if sort_by column does not exist
        }

        return $query->select([
            'id', 'name', 'slug', 'img', 'address', 'status', 'created_at',
        ])->orderBy('id', 'desc')->get();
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
