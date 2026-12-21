<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SharedDatabase;
use App\Models\ProjectUnitLocator;
use App\Models\ProjectFloorplan;
use App\Models\ProjectPerspective;
use App\Models\ProjectTemplate;
use App\Models\ProjectMapConfig;
use App\Models\ProjectInventoryConfig;
use App\Models\User;
use App\Services\GoogleSheetInventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Exception;

class FrontendController extends Controller
{
    /**
     * Hiển thị trang dự án theo slug (/{slug})
     */
    public function showBySlug(Request $request, GoogleSheetInventoryService $inventoryService, string $slug)
    {
        return $this->index($request, $inventoryService, 'locator', $slug);
    }

    /**
     * Hiển thị trang frontend cho người dùng (Khách hàng & Thành viên)
     */
    public function index(Request $request, GoogleSheetInventoryService $inventoryService, ?string $menu = null, ?string $projectSlug = null)
    {
        $allowedMenus = ['projects', 'locator', 'map3d', 'inventory', 'calculator', 'news', 'contact'];

        if ($menu === null && $projectSlug === null && $request->filled('menu')) {
            $queryMenu = (string) $request->query('menu');
            if (in_array($queryMenu, $allowedMenus, true)) {
                return redirect()->route('frontend.menu', array_merge(
                    ['menu' => $queryMenu],
                    $request->except('menu')
                ));
            }
        }

        $requestedProjectId = (int) $request->query('project_id', 0);
        $activeMenu = $menu ?? (string) $request->query('menu', 'projects'); // projects, locator, inventory, calculator, news, contact
        if (!in_array($activeMenu, $allowedMenus, true)) {
            $activeMenu = 'projects';
        }

        $projects = collect();
        $dbError = null;

        // 1. Thống kê các dự án có ít nhất 1 trong 3 phân hệ: Chỉ căn (hoặc Mặt bằng), Bản đồ 3D, Bảng hàng Online
        $locatorCounts = ProjectUnitLocator::select('project_id', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('project_id')
            ->pluck('total', 'project_id')
            ->toArray();

        $floorplanProjectIds = ProjectFloorplan::distinct()
            ->pluck('project_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $map3dConfigs = ProjectMapConfig::where('is_active', true)
            ->whereNotNull('project_id')
            ->orderByDesc('id')
            ->get(['id', 'project_id', 'ui_settings'])
            ->unique('project_id');
        $map3dBrands = $map3dConfigs->mapWithKeys(fn ($config) => [
            $config->project_id => $config->ui_settings['brand_name'] ?? '',
        ]);
        $map3dUrls = $map3dConfigs->mapWithKeys(fn ($config) => [$config->project_id => route('frontend.map3d.standalone', [
                'identifier' => $config->project_id,
                'map_id' => $config->id,
                'embedded' => 1,
            ])]);
        $map3dProjectIds = $map3dUrls->keys()
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $inventoryProjectIds = ProjectInventoryConfig::where('is_active', true)
            ->pluck('project_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $activeProjectIds = array_values(array_unique(array_merge(
            array_map('intval', array_keys($locatorCounts)),
            $floorplanProjectIds,
            $map3dProjectIds,
            $inventoryProjectIds
        )));

        $homeVisibility = \Illuminate\Support\Facades\Schema::hasTable('project_home_visibility')
            ? \Illuminate\Support\Facades\DB::table('project_home_visibility')->pluck('visible', 'project_id')
            : collect();
        $projectIds = array_values(array_unique(array_merge(
            $activeProjectIds,
            $homeVisibility->filter()->keys()->map(fn ($id) => (int) $id)->all()
        )));

        // 2. Lấy danh sách dự án BĐS từ DB dùng chung (bảng posts)
        try {
            if (!empty($projectIds)) {
                $rawProjects = SharedDatabase::table('posts')
                    ->select([
                        'id',
                        'name',
                        'slug',
                        'img',
                        'content',
                        'price',
                        'price_max',
                        'address',
                        'total_product',
                        'acreage',
                        'acreage_max',
                        'bedroom',
                        'bedroom_max',
                        'description',
                        'created_at'
                    ])
                    ->whereIn('id', $projectIds)
                    ->get();
            } else {
                $rawProjects = collect();
            }

            // Đối với các project_id có cấu hình nhưng không có trong bảng posts, tạo object dự phòng
            $foundIds = $rawProjects->pluck('id')->map(fn ($id) => (int) $id)->toArray();
            foreach ($activeProjectIds as $pId) {
                if (!in_array($pId, $foundIds, true)) {
                    $sampleLocator = ProjectUnitLocator::where('project_id', $pId)->first();
                    $cnt = $locatorCounts[$pId] ?? 0;
                    $rawProjects->push((object) [
                        'id' => $pId,
                        'name' => $sampleLocator ? $sampleLocator->project_name : 'Dự án BĐS #' . $pId,
                        'slug' => 'du-an-' . $pId,
                        'img' => null,
                        'price' => null,
                        'price_max' => null,
                        'address' => 'Hà Nội',
                        'total_product' => $cnt ?: 0,
                        'acreage' => 50,
                        'acreage_max' => 120,
                        'bedroom' => 2,
                        'bedroom_max' => 3,
                        'description' => 'Dự án bất động sản',
                        'created_at' => now(),
                    ]);
                }
            }

            // Gắn số lượng căn, trạng thái 3 phân hệ & trích xuất ảnh tổng quan, thông tin chi tiết
            $projects = $rawProjects->map(function ($item) use ($locatorCounts, $floorplanProjectIds, $map3dProjectIds, $inventoryProjectIds) {
                $pId = (int) $item->id;
                $item->unit_locator_count = $locatorCounts[$pId] ?? 0;
                $item->has_locators = ($item->unit_locator_count > 0) || in_array($pId, $floorplanProjectIds, true);
                $item->has_map3d = in_array($pId, $map3dProjectIds, true);
                $item->has_inventory = in_array($pId, $inventoryProjectIds, true);
                $item->has_any_feature = $item->has_locators || $item->has_map3d || $item->has_inventory;

                // 1. Trích xuất ảnh trong phần tổng quan (Overview Image)
                $overviewImg = null;
                if (!empty($item->content)) {
                    // Ưu tiên ảnh nằm ngay trong/sau mục TỔNG QUAN
                    if (preg_match('/(?:tổng\s*quan|tong\s*quan)[^<]*?<\/p>.*?<img[^>]+src=[\'"]([^\'"]+)[\'"]/is', $item->content, $m)) {
                        $overviewImg = $m[1];
                    } elseif (preg_match('/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $item->content, $m)) {
                        $overviewImg = $m[1];
                    }
                }

                // Nếu không có trong content, tìm trong kho phối cảnh (ProjectPerspective)
                if (empty($overviewImg)) {
                    $persp = ProjectPerspective::where('project_id', $item->id)
                        ->where(function($q) {
                            $q->where('name', 'like', '%tong the%')
                              ->orWhere('name', 'like', '%tổng thể%')
                              ->orWhere('name', 'like', '%tong quan%')
                              ->orWhere('name', 'like', '%tổng quan%');
                        })->first();
                    if (!$persp) {
                        $persp = ProjectPerspective::where('project_id', $item->id)->first();
                    }
                    if ($persp) {
                        $overviewImg = $persp->image_url;
                    }
                }

                // Fallback nếu có img trong bài viết
                if (empty($overviewImg) && !empty($item->img)) {
                    if (str_starts_with($item->img, 'http://') || str_starts_with($item->img, 'https://')) {
                        $overviewImg = $item->img;
                    } else {
                        $overviewImg = 'https://indochinerealestate.vn/uploads/' . $item->img;
                    }
                }

                $item->overview_image = $overviewImg;

                // 2. Trích xuất bảng thông tin tổng quan (Overview Table)
                $tableData = [];
                if (!empty($item->content)) {
                    preg_match_all('/<tr>\s*<td>(.*?)<\/td>\s*<td>(.*?)<\/td>\s*<\/tr>/is', $item->content, $rows, PREG_SET_ORDER);
                    foreach ($rows as $r) {
                        $rawKey = trim(strip_tags(html_entity_decode($r[1])));
                        $val = trim(strip_tags(html_entity_decode($r[2])));
                        $cleanKey = trim(str_replace([':', "\xc2\xa0", '&nbsp;'], '', $rawKey));
                        if ($cleanKey && $val) {
                            $tableData[$cleanKey] = $val;
                        }
                    }
                }

                $item->overview_table = $tableData;
                $item->developer = $tableData['Đơn vị phát triển'] ?? $tableData['Chủ đầu tư'] ?? 'MIK Group';
                $item->overview_scale = $tableData['Quy mô'] ?? ($item->total_product ? number_format($item->total_product) . ' căn' : '6 tòa (30 - 35 tầng)');
                $item->unit_types_text = $tableData['Loại hình'] ?? 'Studio, 1 - 3 PN';
                $item->legal_status = $tableData['Pháp lý'] ?? 'Sở hữu lâu dài';
                $item->location_detail = $tableData['Vị trí'] ?? ($item->address ?: 'Mặt đường Đại lộ Thăng Long, Nam An Khánh, Hoài Đức, Hà Nội');

                return $item;
            })->values();


        } catch (Exception $e) {
            $dbError = $e->getMessage();
            Log::warning('FrontendController: Không thể nạp bảng posts từ DB dùng chung: ' . $dbError);
        }

        // Nếu truy cập qua /{slug}, tìm dự án khớp theo slug
        if ($projectSlug !== null) {
            $matchedProject = $projects->first(function ($item) use ($projectSlug) {
                return isset($item->slug) && strcasecmp((string) $item->slug, $projectSlug) === 0;
            });

            if (!$matchedProject && preg_match('/^du-an-(\d+)$/i', $projectSlug, $m)) {
                $matchedProject = $projects->firstWhere('id', (int) $m[1]);
            }

            if (!$matchedProject) {
                try {
                    $dbPost = SharedDatabase::table('posts')->where('slug', $projectSlug)->first();
                    if ($dbPost) {
                        $matchedProject = $dbPost;
                    }
                } catch (Exception $e) {
                    // ignore
                }
            }

            if (!$matchedProject) {
                abort(404);
            }

            $requestedProjectId = (int) $matchedProject->id;
            $activeMenu = 'locator';
        }

        // Dự án đang chọn cho mục Sơ đồ chỉ căn (Ưu tiên dự án được yêu cầu hoặc dự án đầu tiên đang hoạt động)
        $firstProjectWithUnitsId = !empty($activeProjectIds) ? (int) $activeProjectIds[0] : 826;
        $activeProjectId = $requestedProjectId > 0 ? $requestedProjectId : $firstProjectWithUnitsId;

        // Lấy thông tin dự án đang chọn
        $activeProject = $projects->firstWhere('id', $activeProjectId);
        if (!$activeProject) {
            try {
                $activeProject = SharedDatabase::table('posts')->where('id', $activeProjectId)->first();
            } catch (Exception $e) {
                $activeProject = null;
            }
        }

        if (!$activeProject) {
            $firstLocator = ProjectUnitLocator::where('project_id', $activeProjectId)->first();
            $projectName = $firstLocator ? $firstLocator->project_name : 'Dự án BĐS';
            $activeProject = (object) [
                'id' => $activeProjectId,
                'name' => $projectName,
                'address' => 'Hà Nội',
                'description' => 'Dự án bất động sản cao cấp',
                'img' => null,
                'total_product' => 3000,
                'unit_locator_count' => $locatorCounts[$activeProjectId] ?? 0,
            ];
        }

        // 3. Nạp danh sách chỉ căn của dự án đang chọn
        $units = ProjectUnitLocator::where('project_id', $activeProjectId)
            ->orderBy('floor')
            ->orderBy('unit_code')
            ->get();

        // 4. Nạp mặt bằng và phối cảnh
        $floorplans = ProjectFloorplan::where('project_id', $activeProjectId)->get();
        $perspectives = ProjectPerspective::where('project_id', $activeProjectId)->get();
        $templates = ProjectTemplate::where('project_id', $activeProjectId)->get();

        // 5. Thống kê trạng thái căn hộ của dự án này
        $unitStats = [
            'total' => $units->count(),
            'available' => $units->where('status', 'available')->count(),
            'reserved' => $units->whereIn('status', ['reserved', 'deposited'])->count(),
            'sold' => $units->where('status', 'sold')->count(),
            'locked' => $units->where('status', 'locked')->count(),
        ];

        // 6. Danh sách blocks, tầng, loại căn, trục căn để làm bộ lọc
        $blocks = $units->pluck('block')->filter()->unique()->values();
        $floors = $units->pluck('floor')->filter()->unique()->values();
        $unitTypes = $units->pluck('unit_type')->filter()->unique()->values();
        $axes = $units->pluck('unit_axis')->filter()->unique()->sort()->values();

        // 7. Tin tức & Cẩm nang Bất động sản
        $articles = $this->getSampleArticles();

        // 8. Bảng hàng trực tuyến từ Google Sheet Driver (Live Sync theo cấu hình dự án)
        $invConfig = null;
        if ($activeProjectId > 0) {
            $invConfig = \App\Models\ProjectInventoryConfig::where('project_id', $activeProjectId)->first();
        }
        $hasProjectConfig = ($invConfig !== null);
        $isInventoryActive = ($invConfig !== null && (bool)$invConfig->is_active);
        
        $visibleTabs = $invConfig ? $invConfig->visible_tabs : null;
        $sheetUrl = $invConfig ? $invConfig->sheet_url : null;
        $sheetName = $invConfig ? $invConfig->sheet_tab_name : null;
        if (!empty($visibleTabs) && is_array($visibleTabs) && !in_array($sheetName, $visibleTabs)) {
            $sheetName = $visibleTabs[0] ?? $sheetName;
        }

        if ($isInventoryActive && $sheetUrl) {
            $sheetInventory = $inventoryService->getInventory(false, $sheetName, $sheetUrl);
        } else {
            $sheetInventory = [
                'sheets' => [],
                'current_sheet' => null,
                'source_url' => $sheetUrl ?? ''
            ];
        }
        $sheetInventory['has_config'] = $hasProjectConfig;
        $sheetInventory['is_active'] = $isInventoryActive;
        $sheetInventory['project_id'] = $activeProjectId;
        $sheetInventory['source_url'] = $sheetUrl ?: ($sheetInventory['source_url'] ?? '');

        // Lọc danh sách tab chỉ hiển thị các tab được tick chọn (visible_tabs)
        if (!empty($visibleTabs) && is_array($visibleTabs) && !empty($sheetInventory['sheets'])) {
            $sheetInventory['sheets'] = array_values(array_filter($sheetInventory['sheets'], function ($s) use ($visibleTabs) {
                return in_array($s['name'], $visibleTabs);
            }));
        }

        if ($invConfig && !empty($invConfig->csbh_url) && !empty($sheetInventory['current_sheet'])) {
            $sheetInventory['current_sheet']['csbh_link'] = $invConfig->csbh_url;
        }

        $homeProjects = $projects->filter(fn ($project) => (bool) $homeVisibility->get($project->id, true));
        $totalProjectsCount = $homeProjects->count();

        return view('frontend.index', compact(
            'projects',
            'homeProjects',
            'totalProjectsCount',
            'activeProject',
            'activeProjectId',
            'map3dUrls',
            'map3dBrands',
            'units',
            'unitStats',
            'blocks',
            'floors',
            'unitTypes',
            'axes',
            'floorplans',
            'perspectives',
            'templates',
            'articles',
            'activeMenu',
            'dbError',
            'sheetInventory'
        ));
    }

    /**
     * API AJAX lấy cấu hình Bản đồ 3D & số lượng quỹ căn còn trống của dự án
     */
    public function getProjectMapConfig(int $projectId)
    {
        $config = ProjectMapConfig::where('project_id', $projectId)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->first();

        $availableCount = ProjectUnitLocator::where('project_id', $projectId)
            ->where('status', 'available')
            ->count();
        $totalCount = ProjectUnitLocator::where('project_id', $projectId)->count();

        $sampleUrl = route('admin.unit-locators.media', ['path' => 'models/sample-tower.glb']);

        if (!$config) {
            return response()->json([
                'success' => true,
                'has_custom_config' => false,
                'mapbox_token' => ProjectMapConfig::getMapboxToken(),
                'available_count' => $availableCount,
                'total_count' => $totalCount,
                'config' => [
                    'project_id' => $projectId,
                    'longitude' => 105.7885,
                    'latitude' => 20.9965,
                    'altitude' => 0,
                    'rotation_x' => 90,
                    'rotation_y' => 0,
                    'rotation_z' => 0,
                    'scale' => 1,
                    'default_zoom' => 16.2,
                    'default_pitch' => 60,
                    'default_bearing' => -20,
                    'model_url' => $sampleUrl,
                    'map_type' => '3d_model',
                    'overlay_image_url' => null,
                    'overlay_width_m' => 800,
                    'overlay_height_m' => 600,
                    'overlay_opacity' => 0.90,
                    'exclude_osm_bbox' => null,
                    'zones' => [],
                    'is_active' => true,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'has_custom_config' => true,
            'mapbox_token' => ProjectMapConfig::getMapboxToken(),
            'available_count' => $availableCount,
            'total_count' => $totalCount,
            'config' => [
                'project_id' => $config->project_id,
                'longitude' => $config->longitude,
                'latitude' => $config->latitude,
                'altitude' => $config->altitude,
                'rotation_x' => $config->rotation_x,
                'rotation_y' => $config->rotation_y,
                'rotation_z' => $config->rotation_z,
                'scale' => $config->scale,
                'default_zoom' => $config->default_zoom,
                'default_pitch' => $config->default_pitch,
                'default_bearing' => $config->default_bearing,
                'model_url' => $config->model_url ?: $sampleUrl,
                'map_type' => $config->map_type ?? '3d_model',
                'overlay_image_url' => $config->overlay_image_url,
                'plan_2d_image_url' => $config->plan_2d_image_url,
                'overlay_width_m' => $config->overlay_width_m ?? 800,
                'overlay_height_m' => $config->overlay_height_m,
                'overlay_opacity' => $config->overlay_opacity ?? 0.90,
                'exclude_osm_bbox' => $config->exclude_osm_bbox,
                'zones' => $config->featurePayloads('zone'),
                'ui_settings' => $config->settingsForMap(),
                'is_active' => $config->is_active,
            ],
        ]);
    }

    /**
     * API AJAX lấy bảng hàng Google Sheet (Hỗ trợ Live Sync & Force Refresh theo dự án)
     */
    public function getGoogleSheetInventory(Request $request, GoogleSheetInventoryService $inventoryService)
    {
        $projectId = (int)$request->query('project_id', 0);
        $invConfig = null;
        if ($projectId > 0) {
            $invConfig = \App\Models\ProjectInventoryConfig::where('project_id', $projectId)->first();
            if (!$invConfig) {
                $proj = SharedDatabase::table('posts')->where('id', $projectId)->first();
                $projName = $proj ? $proj->name : "Dự án #{$projectId}";
                return response()->json([
                    'success' => false,
                    'has_config' => false,
                    'is_active' => false,
                    'message' => "Dự án \"{$projName}\" chưa được cấu hình liên kết Bảng Hàng Online trong trang Quản trị.",
                    'sheets' => [],
                    'current_sheet' => null
                ]);
            }
        } else {
            $invConfig = \App\Models\ProjectInventoryConfig::first();
        }

        if (!$invConfig || !$invConfig->is_active) {
            return response()->json([
                'success' => false,
                'has_config' => ($invConfig !== null),
                'is_active' => false,
                'message' => 'Dự án đang tắt hiển thị Bảng Hàng Online ngoài website.',
                'sheets' => [],
                'current_sheet' => null
            ]);
        }

        $visibleTabs = $invConfig->visible_tabs;
        $sheetName = $request->query('sheet');
        if (!$sheetName) {
            $sheetName = $invConfig->sheet_tab_name;
            if (!empty($visibleTabs) && is_array($visibleTabs) && !in_array($sheetName, $visibleTabs)) {
                $sheetName = $visibleTabs[0] ?? $sheetName;
            }
        }
        $sheetUrl = $request->query('sheet_url') ?: ($invConfig ? $invConfig->sheet_url : null);
        $force = $request->boolean('refresh');
        
        $data = $inventoryService->getInventory($force, $sheetName, $sheetUrl);
        $data['has_config'] = true;
        $data['is_active'] = true;
        $data['project_id'] = $invConfig->project_id;
        $data['sheet_url'] = $invConfig->sheet_url;

        // Lọc danh sách tab chỉ hiển thị các tab được tick chọn (visible_tabs)
        if (!empty($visibleTabs) && is_array($visibleTabs) && !empty($data['sheets'])) {
            $data['sheets'] = array_values(array_filter($data['sheets'], function ($s) use ($visibleTabs) {
                return in_array($s['name'], $visibleTabs);
            }));
        }

        if ($invConfig && !empty($invConfig->csbh_url) && !empty($data['current_sheet'])) {
            $data['current_sheet']['csbh_link'] = $invConfig->csbh_url;
        }
        return response()->json($data);
    }

    /**
     * API AJAX lấy danh sách căn hộ theo ID dự án
     */
    public function getProjectUnits(Request $request, $projectId)
    {
        $projectId = (int) $projectId;

        $project = null;
        try {
            $project = SharedDatabase::table('posts')->where('id', $projectId)->first();
        } catch (Exception $e) {
            // bỏ qua
        }

        $units = ProjectUnitLocator::where('project_id', $projectId)
            ->orderBy('floor')
            ->orderBy('unit_code')
            ->get();

        $floorplans = ProjectFloorplan::where('project_id', $projectId)->get();
        $perspectives = ProjectPerspective::where('project_id', $projectId)->get();
        $templates = ProjectTemplate::where('project_id', $projectId)->get();

        $stats = [
            'total' => $units->count(),
            'available' => $units->where('status', 'available')->count(),
            'reserved' => $units->whereIn('status', ['reserved', 'deposited'])->count(),
            'sold' => $units->where('status', 'sold')->count(),
            'locked' => $units->where('status', 'locked')->count(),
        ];

        $blocks = $units->pluck('block')->filter()->unique()->values();
        $floors = $units->pluck('floor')->filter()->unique()->values();
        $unitTypes = $units->pluck('unit_type')->filter()->unique()->values();
        $axes = $units->pluck('unit_axis')->filter()->unique()->sort()->values();

        $invConfig = \App\Models\ProjectInventoryConfig::where('project_id', $projectId)->first();
        $hasInventory = ($invConfig !== null && (bool)$invConfig->is_active);

        return response()->json([
            'success' => true,
            'project' => $project,
            'units' => $units,
            'floorplans' => $floorplans,
            'perspectives' => $perspectives,
            'templates' => $templates,
            'stats' => $stats,
            'blocks' => $blocks,
            'floors' => $floors,
            'unitTypes' => $unitTypes,
            'axes' => $axes,
            'has_inventory' => $hasInventory,
        ]);
    }

    /**
     * Tiếp nhận yêu cầu tư vấn & báo giá căn hộ từ khách hàng
     */
    public function submitConsultation(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'project_name' => 'nullable|string|max:150',
            'unit_code' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên của bạn.',
            'phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        // Ghi log hoặc gửi thông báo
        Log::info('Yêu cầu tư vấn BĐS mới:', $data);

        return response()->json([
            'success' => true,
            'message' => 'Cảm ơn quý khách! Chuyên viên tư vấn INDOCHINE đã tiếp nhận thông tin và sẽ liên hệ hỗ trợ bạn trong ít phút.',
            'data' => $data,
        ]);
    }

    /**
     * Cập nhật thông tin tài khoản người dùng
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ], [
            'name.required' => 'Tên không được để trống.',
            'email.required' => 'Email không được để trống.',
            'email.unique' => 'Địa chỉ email này đã có người sử dụng.',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thông tin tài khoản thành công!',
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                ]
            ]);
        }

        return back()->with('success', 'Cập nhật thông tin tài khoản thành công!');
    }

    /**
     * Đổi mật khẩu tài khoản
     */
    public function changePassword(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
        }

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'new_password.confirmed' => 'Xác nhận mật khẩu mới không trùng khớp.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu hiện tại không chính xác.',
                ], 422);
            }
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đổi mật khẩu thành công! Vui lòng bảo mật mật khẩu mới.',
            ]);
        }

        return back()->with('success', 'Đổi mật khẩu thành công!');
    }

    /**
     * Dữ liệu tin tức và cẩm nang mẫu phong phú cho khách hàng
     */
    private function getSampleArticles()
    {
        return [
            [
                'id' => 1,
                'title' => 'Cẩm nang chọn căn hộ tầng cao hay tầng trung: Lợi ích & Phong thủy',
                'category' => 'Tư vấn Mua nhà',
                'date' => '15/11/2026',
                'read_time' => '4 phút đọc',
                'summary' => 'Phân tích chi tiết ưu nhược điểm giữa căn hộ tầng trung (tầng 10-20) và tầng cao (trên tầng 25) về không khí trong lành, tầm view thoáng đãng và giá trị thanh khoản.',
                'tag' => 'Phong thủy',
                'image' => 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'id' => 2,
                'title' => 'Chính sách ưu đãi lãi suất vay mua nhà mới nhất quý 4/2026',
                'category' => 'Tài chính & Ngân hàng',
                'date' => '12/11/2026',
                'read_time' => '5 phút đọc',
                'summary' => 'Cập nhật gói hỗ trợ lãi suất 0% trong 24 tháng, ân hạn nợ gốc từ các ngân hàng đối tác chiến lược BIDV, Vietcombank, Techcombank dành cho dự án Imperia Sky Park.',
                'tag' => 'Lãi suất 0%',
                'image' => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'id' => 3,
                'title' => 'Quy hoạch hạ tầng phía Tây Hà Nội: Tuyến Metro và bước ngoặt tăng giá BĐS',
                'category' => 'Thị trường & Quy hoạch',
                'date' => '08/11/2026',
                'read_time' => '6 phút đọc',
                'summary' => 'Sự bứt phá của trục Đại lộ Thăng Long và tuyến đường sắt đô thị Metro số 5 đang thúc đẩy thị trường căn hộ khu vực Nam An Khánh trở thành điểm đến an cư lý tưởng.',
                'tag' => 'Hạ tầng Metro',
                'image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=600&auto=format&fit=crop&q=80',
            ],
            [
                'id' => 4,
                'title' => '5 tiêu chí vàng đánh giá chất lượng thiết kế căn hộ 2 phòng ngủ',
                'category' => 'Thiết kế Nội thất',
                'date' => '02/11/2026',
                'read_time' => '3 phút đọc',
                'summary' => 'Cách nhận biết mặt bằng thông minh: tối ưu diện tích sử dụng, phòng khách liên thông ban công, tất cả phòng ngủ đều đón ánh sáng tự nhiên không bị góc chết.',
                'tag' => 'Thiết kế',
                'image' => 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=600&auto=format&fit=crop&q=80',
            ],
        ];
    }

    /**
     * Trang Bản đồ 3D độc lập toàn màn hình (theo slug hoặc project_id).
     */
    public function showStandaloneMap3d(Request $request, ?string $identifier = null)
    {
        $activeConfigs = ProjectMapConfig::where('is_active', true)->orderBy('id')->get();
        $allConfigIds = $activeConfigs->pluck('project_id')->toArray();

        $postsById = collect();
        try {
            if (!empty($allConfigIds)) {
                $postsById = SharedDatabase::table('posts')
                    ->select(['id', 'name', 'slug', 'img', 'address', 'total_product'])
                    ->whereIn('id', $allConfigIds)
                    ->get()
                    ->keyBy('id');
            }
        } catch (Exception $e) {
            $postsById = collect();
        }

        $availableMapProjects = $activeConfigs->map(function ($cfg) use ($postsById) {
            $post = $postsById->get($cfg->project_id);
            $unitSample = !$post ? ProjectUnitLocator::where('project_id', $cfg->project_id)->first() : null;
            return (object) [
                'id' => (int) $cfg->project_id,
                'name' => $post->name ?? ($unitSample->project_name ?? ('Dự án #' . $cfg->project_id)),
                'slug' => $post->slug ?? (string) $cfg->project_id,
                'address' => $post->address ?? 'Việt Nam',
                'map_type' => $cfg->map_type ?? '3d_model',
            ];
        })->values();

        $mapId = (int) $request->query('map_id', 0);
        $config = $mapId > 0 ? ProjectMapConfig::find($mapId) : null;

        $projectId = (int) $request->query('project_id', 0);
        if ($config && $projectId <= 0 && $config->project_id) {
            $projectId = (int) $config->project_id;
        }

        if ($projectId <= 0 && !empty($identifier)) {
            if (ctype_digit($identifier)) {
                $projectId = (int) $identifier;
            } else {
                try {
                    $matched = SharedDatabase::table('posts')->where('slug', $identifier)->first();
                    if ($matched) {
                        $projectId = (int) $matched->id;
                    }
                } catch (Exception $e) {
                    // ignore
                }
                if ($projectId <= 0) {
                    $matchedLocal = $availableMapProjects->firstWhere('slug', $identifier);
                    if ($matchedLocal) {
                        $projectId = (int) $matchedLocal->id;
                    }
                }
            }
        }

        if ($projectId <= 0) {
            $projectId = (int) ($activeConfigs->first()->project_id ?? ProjectUnitLocator::value('project_id') ?? 788);
        }

        if (!$config) {
            $config = ProjectMapConfig::where('project_id', $projectId)
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->first();
        }
        if (!$config) {
            $config = new ProjectMapConfig([
                'project_id' => $projectId,
                'map_type' => '3d_model',
                'longitude' => 105.7885,
                'latitude' => 20.9965,
                'altitude' => 0,
                'rotation_x' => 90,
                'rotation_y' => 0,
                'rotation_z' => 0,
                'scale' => 1,
                'default_zoom' => 16.2,
                'default_pitch' => 60,
                'default_bearing' => -20,
                'model_3d_path' => 'models/sample-tower.glb',
                'zones' => [],
                'ui_settings' => [],
                'is_active' => true,
            ]);
        }

        $project = null;
        try {
            $project = SharedDatabase::table('posts')
                ->select(['id', 'name', 'slug', 'img', 'address', 'total_product', 'description'])
                ->where('id', $projectId)
                ->first();
        } catch (Exception $e) {
            $project = null;
        }

        if (!$project) {
            $sampleUnit = ProjectUnitLocator::where('project_id', $projectId)->first();
            $project = (object) [
                'id' => $projectId,
                'name' => $sampleUnit->project_name ?? ('Dự án #' . $projectId),
                'slug' => (string) $projectId,
                'img' => null,
                'address' => 'Việt Nam',
                'total_product' => 0,
                'description' => '',
            ];
        }

        $units = ProjectUnitLocator::where('project_id', $projectId)
            ->orderBy('block')
            ->orderBy('floor')
            ->orderBy('unit_code')
            ->get();

        $floorplans = ProjectFloorplan::where('project_id', $projectId)->get();
        $perspectives = ProjectPerspective::where('project_id', $projectId)->get();
        $templates = ProjectTemplate::where('project_id', $projectId)->get();
        $mapboxToken = ProjectMapConfig::getMapboxToken();

        return view('frontend.map-3d-standalone', compact(
            'project',
            'config',
            'units',
            'floorplans',
            'perspectives',
            'templates',
            'mapboxToken',
            'availableMapProjects'
        ));
    }
}
