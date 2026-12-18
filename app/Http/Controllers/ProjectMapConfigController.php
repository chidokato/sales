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
    private const LOT_DETAIL_FIELDS = [
        'code' => 'Mã căn/tòa', 'zone' => 'Phân khu', 'type' => 'Loại hình',
        'area' => 'Diện tích', 'direction' => 'Hướng', 'road_width' => 'Lộ giới',
        'price' => 'Giá', 'street' => 'Dãy/đường',
    ];
    private const FEATURE_FIELDS = [
        'zone' => ['name' => 'Tên phân khu', 'color' => 'Màu', 'perspective_image' => 'Ảnh phối cảnh'],
        'amenity' => ['name' => 'Tên tiện ích', 'perspective_image' => 'Ảnh phối cảnh'],
        'poi' => ['name' => 'Tên điểm tiện ích', 'color' => 'Màu', 'perspective_image' => 'Ảnh phối cảnh'],
    ];

    private function editorFields(string $kind): array
    {
        abort_unless($kind === 'lots' || isset(self::FEATURE_FIELDS[$kind]), 404);
        return $kind === 'lots' ? self::LOT_DETAIL_FIELDS : ['code' => 'Mã'] + self::FEATURE_FIELDS[$kind];
    }

    private function editorRows(ProjectMapConfig $config, string $kind)
    {
        $this->editorFields($kind);
        return $kind === 'lots' ? $config->lots() : $config->featuresOfKind($kind);
    }

    private function editorRules(array $fields): array
    {
        $rules = array_fill_keys(array_keys($fields), 'nullable|string|max:255');
        if (isset($rules['color'])) {
            $rules['color'] .= '|regex:/^#[0-9a-fA-F]{6}$/';
        }
        if (isset($rules['perspective_image'])) {
            $rules['perspective_image'] = 'nullable|string|max:2048';
        }
        return $rules;
    }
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

        $section = request()->query('section');
        if (in_array($section, ['lots', 'content'], true)) {
            $kind = $section === 'lots' ? 'lots' : (string) request()->query('kind', 'zone');
            abort_if($section === 'content' && $kind === 'lots', 404);
            $fields = $this->editorFields($kind);
            $search = trim((string) request()->query('q', ''));
            $lots = $this->editorRows($config, $kind)
                ->when($search !== '', function ($query) use ($kind, $search) {
                    $term = '%' . $search . '%';
                    $query->where(function ($query) use ($kind, $term) {
                        $query->where('code', 'like', $term);
                        if ($kind === 'lots') {
                            $query->orWhere('payload->zone', 'like', $term)->orWhere('payload->street', 'like', $term);
                        } else {
                            $query->orWhere('payload->name', 'like', $term);
                        }
                    });
                })
                ->paginate(25)->withQueryString();
            $preview = session()->get('map_lot_import.' . $config->id . '.' . $kind);
            return view('admin.map-3d.lots', compact('config', 'project', 'search', 'lots', 'fields', 'preview', 'kind', 'section'));
        }

        return $this->renderEditorView($config, $project);
    }

    public function updateLotDetails(Request $request, int $mapId, int $index)
    {
        $kind = (string) $request->query('kind', 'lots');
        $fields = $this->editorFields($kind);
        $editable = $kind === 'lots' ? $fields : array_diff_key($fields, ['code' => true]);
        $rules = $this->editorRules($editable);
        if ($kind !== 'lots') {
            $rules['name'] = 'required|string|max:255';
        }
        $rules['signature'] = 'required|string|size:64';
        $validated = $request->validate($rules);

        $connection = (new ProjectMapConfig)->getConnection();
        $saved = $connection->transaction(function () use ($mapId, $index, $validated, $kind, $editable) {
            $config = ProjectMapConfig::query()->lockForUpdate()->findOrFail($mapId);
            $row = $this->editorRows($config, $kind)->whereKey($index)->first();
            $lot = $row?->payload;
            if (!is_array($lot) || !hash_equals(hash('sha256', serialize($lot)), $validated['signature'])) {
                return false;
            }

            $values = array_intersect_key($validated, $editable);
            if ($kind === 'zone') {
                $this->validateZoneNames($config, [$row->id => $values['name']]);
            }
            $row->replacePayload(array_replace($lot, $values));
            if ($kind === 'zone') {
                $this->updateLotZoneNames($config, [($lot['name'] ?? '') => $values['name']]);
            }
            return true;
        });

        return $saved
            ? back()->with('success', 'Đã lưu thông tin.')
            : back()->withErrors(['lot' => 'Dữ liệu đã thay đổi. Mở lại dòng để kiểm tra trước khi lưu.']);
    }

    private function updateLotZoneNames(ProjectMapConfig $config, array $renames): void
    {
        $renames = array_filter($renames, fn ($to, $from) => $from !== '' && $to !== $from, ARRAY_FILTER_USE_BOTH);
        if (!$renames) {
            return;
        }
        foreach ($config->lots()->whereIn('payload->zone', array_keys($renames))->get() as $lot) {
            $payload = $lot->payload;
            $from = $payload['zone'] ?? '';
            if (isset($renames[$from])) {
                $lot->replacePayload(array_replace($payload, ['zone' => $renames[$from]]));
            }
        }
    }

    private function validateZoneNames(ProjectMapConfig $config, array $namesById): void
    {
        $zones = $config->featuresOfKind('zone')->get();
        $names = $zones->map(fn ($zone) => mb_strtolower(trim($namesById[$zone->id] ?? $zone->payload['name'] ?? '')));
        $original = $zones->countBy(fn ($zone) => mb_strtolower(trim($zone->payload['name'] ?? '')));
        $final = $names->countBy();
        foreach ($zones as $zone) {
            $old = mb_strtolower(trim($zone->payload['name'] ?? ''));
            $new = mb_strtolower(trim($namesById[$zone->id] ?? $old));
            if ($old !== $new && (($original[$old] ?? 0) > 1 || ($final[$new] ?? 0) > 1)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'name' => 'Tên phân khu bị trùng. Kiểm tra lại tên để tránh gán nhầm căn/tòa.',
                ]);
            }
        }
    }

    public function previewLotImport(Request $request, int $mapId)
    {
        $config = ProjectMapConfig::findOrFail($mapId);
        $kind = (string) $request->query('kind', 'lots');
        $sessionKey = 'map_lot_import.' . $mapId . '.' . $kind;
        $request->session()->forget($sessionKey);
        $request->validate(['rows' => 'required|string|max:8000000']);
        $rows = json_decode($request->input('rows'), true);
        $fields = array_diff_key($this->editorFields($kind), ['code' => true]);
        $rules = $this->editorRules($fields);
        $rules['code'] = 'required|string|max:255';
        $rules['line'] = 'required|integer|min:2';
        $rows = validator(['rows' => $rows], [
            'rows' => 'required|array|min:1|max:5000',
        ] + collect($rules)->mapWithKeys(fn ($rule, $key) => ['rows.*.' . $key => $rule])->all())->validate()['rows'];

        $normalize = fn (string $code) => $kind === 'amenity' && preg_match('/^[1-8]$/', trim($code))
            ? '0' . trim($code) : mb_strtoupper(trim($code));
        $existing = $this->editorRows($config, $kind)->get()->groupBy(fn ($row) => $normalize($row->code ?? ''));
        $duplicates = collect($rows)->countBy(fn ($row) => $normalize($row['code']));
        $changes = [];
        $skipped = [];
        foreach ($rows as $row) {
            $code = $normalize($row['code']);
            $matches = $existing->get($code, collect());
            $reason = match (true) {
                $duplicates[$code] > 1 => 'Trùng mã trong file',
                $matches->count() > 1 => 'Trùng mã trong bản đồ',
                $matches->isEmpty() => 'Không tìm thấy mã trong bản đồ',
                default => null,
            };
            $values = array_filter(array_intersect_key($row, $fields), fn ($value) => $value !== null && trim($value) !== '');
            if (!$reason) {
                $lot = $matches->first();
                $values = array_filter($values, fn ($value, $key) => trim($value) !== (string) ($lot->payload[$key] ?? ''), ARRAY_FILTER_USE_BOTH);
                $reason = $values ? null : 'Không có thông tin thay đổi';
            }
            if ($reason) {
                $skipped[] = ['line' => $row['line'], 'code' => $row['code'], 'reason' => $reason];
                continue;
            }
            $changes[] = [
                'id' => $lot->id, 'line' => $row['line'], 'code' => $lot->code,
                'signature' => hash('sha256', serialize($lot->payload)),
                'values' => array_map('trim', $values),
            ];
        }
        $request->session()->put($sessionKey, [
            'token' => \Illuminate\Support\Str::random(40),
            'changes' => $changes,
            'skipped' => $skipped,
        ]);
        return back();
    }

    public function applyLotImport(Request $request, int $mapId)
    {
        $kind = (string) $request->query('kind', 'lots');
        $this->editorFields($kind);
        $sessionKey = 'map_lot_import.' . $mapId . '.' . $kind;
        $token = $request->validate(['token' => 'required|string|size:40'])['token'];
        $preview = $request->session()->get($sessionKey);
        if (!$preview || !hash_equals($preview['token'], $token) || !$preview['changes']) {
            return back()->withErrors(['import' => 'Bản xem trước không còn hợp lệ. Hãy tải lại file.']);
        }
        $saved = (new ProjectMapConfig)->getConnection()->transaction(function () use ($mapId, $preview, $kind) {
            $config = ProjectMapConfig::query()->lockForUpdate()->findOrFail($mapId);
            $changes = collect($preview['changes'])->keyBy('id');
            $allLots = $this->editorRows($config, $kind)->get();
            $codeCounts = $allLots->countBy(fn ($lot) => mb_strtoupper(trim($lot->code ?? '')));
            $lots = $allLots->filter(fn ($lot) => $changes->has($lot->id));
            if ($lots->count() !== $changes->count() || $lots->contains(fn ($lot) => !hash_equals(
                $changes[$lot->id]['signature'], hash('sha256', serialize($lot->payload))
            ) || $codeCounts[mb_strtoupper(trim($lot->code ?? ''))] !== 1)) {
                return false;
            }
            if ($kind === 'zone') {
                $this->validateZoneNames($config, $changes->map(fn ($change) => $change['values']['name'] ?? null)->filter()->all());
            }
            $renames = [];
            foreach ($lots as $lot) {
                $values = $changes[$lot->id]['values'];
                if ($kind === 'zone' && isset($values['name'])) {
                    $renames[$lot->payload['name'] ?? ''] = $values['name'];
                }
                $lot->replacePayload(array_replace($lot->payload, $values));
            }
            $this->updateLotZoneNames($config, $renames);
            return true;
        });
        $request->session()->forget($sessionKey);
        return $saved
            ? back()->with('success', 'Đã cập nhật ' . count($preview['changes']) . ' dòng từ Excel.')
            : back()->withErrors(['import' => 'Dữ liệu đã thay đổi sau khi xem trước. Hãy tải lại file.']);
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
        $submittedZones = null;
        if ($request->has('zones')) {
            $decodedZones = json_decode((string) $request->input('zones', '[]'), true);
            $submittedZones = is_array($decodedZones) ? array_values($decodedZones) : null;
        }

        $uiSettingsData = $existing?->ui_settings ?? [];
        if ($request->has('ui_settings')) {
            $decodedUi = json_decode((string) $request->input('ui_settings', '{}'), true);
            if (is_array($decodedUi)) {
                $uiSettingsData = $decodedUi;
            }
        }
        $submittedLots = $uiSettingsData['lots_3d'] ?? null;
        $submittedPois = $request->has('ui_settings') ? ($uiSettingsData['pois'] ?? null) : null;
        $submittedImages = $request->has('ui_settings') ? ($uiSettingsData['amenity_images'] ?? null) : null;
        if (!$request->has('ui_settings')) {
            $submittedLots = null;
        }
        foreach (['lots_3d', 'pois', 'amenity_images', 'numbered_amenities'] as $key) {
            unset($uiSettingsData[$key]);
            if (isset($existing->ui_settings[$key])) {
                $uiSettingsData[$key] = $existing->ui_settings[$key];
            }
        }
        foreach ([$submittedLots, $submittedZones, $submittedPois] as $rows) {
            if ($rows !== null && (!is_array($rows) || count(array_filter($rows, 'is_array')) !== count($rows))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ui_settings' => 'Danh sách dữ liệu bản đồ không hợp lệ.']);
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

        $config = (new ProjectMapConfig)->getConnection()->transaction(function () use ($existing, $payload, $projectId, $submittedLots, $submittedZones, $submittedPois, $submittedImages, $request) {
            if ($existing) {
                $config = ProjectMapConfig::query()->lockForUpdate()->findOrFail($existing->id);
                if ($submittedLots !== null && !hash_equals(
                    hash('sha256', serialize($config->lots()->pluck('payload')->all())),
                    (string) $request->input('lots_signature', '')
                )) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'ui_settings' => 'Danh sách căn/tòa đã thay đổi. Tải lại Studio trước khi lưu.',
                    ]);
                }
                if (($submittedZones !== null || $submittedPois !== null || is_array($submittedImages)) &&
                    !hash_equals($config->featureSignature(), (string) $request->input('features_signature', ''))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'zones' => 'Phân khu hoặc tiện ích đã thay đổi. Tải lại Studio trước khi lưu.',
                    ]);
                }
                $config->update($payload);
            } else {
                $config = ProjectMapConfig::create($payload + ['project_id' => $projectId]);
                if (empty($config->name)) {
                    $config->update(['name' => 'Bản đồ 3D #' . $config->id]);
                }
            }
            if ($submittedLots !== null) {
                $config->syncLots($submittedLots);
            }
            if ($submittedZones !== null) {
                $config->syncSpatialFeatures('zone', $submittedZones);
            }
            if ($submittedPois !== null) {
                $config->syncSpatialFeatures('poi', $submittedPois);
            }
            if (is_array($submittedImages)) {
                foreach ($config->featuresOfKind('amenity')->get() as $amenity) {
                    if (isset($submittedImages[$amenity->code]) && is_string($submittedImages[$amenity->code])) {
                        $amenity->replacePayload(array_replace($amenity->payload, ['perspective_image' => $submittedImages[$amenity->code]]));
                    }
                }
            }
            return $config;
        });

        $folderPath = $config->ensureFolderExists();
        $this->storeUploadedMapFiles($request, $config, $folderPath);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã lưu cấu hình Bản đồ 3D thành công.',
                'config' => $config->makeHidden('ui_settings'),
                'lots_signature' => hash('sha256', serialize($config->lots()->pluck('payload')->all())),
                'features_signature' => $config->featureSignature(),
                'zones' => $config->featurePayloads('zone'),
                'pois' => $config->featurePayloads('poi'),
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
