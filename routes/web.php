<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SharedDatabaseController;
use App\Http\Controllers\ProjectUnitLocatorController;
use App\Http\Controllers\ProjectMapConfigController;
use App\Http\Controllers\FrontendController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ==========================================
// FRONTEND ROUTES (Dành cho Người dùng & Khách)
// ==========================================
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/{menu}', [FrontendController::class, 'index'])
    ->where('menu', 'projects|locator|map3d|inventory|calculator|news|contact')
    ->name('frontend.menu');
Route::get('/ban-do-3d/{identifier?}', [FrontendController::class, 'showStandaloneMap3d'])
    ->where('identifier', '[A-Za-z0-9\-_]+')
    ->name('frontend.map3d.standalone');
Route::get('/api/projects/{projectId}/units', [FrontendController::class, 'getProjectUnits'])->name('frontend.project.units');
Route::get('/api/projects/{projectId}/map-config', [FrontendController::class, 'getProjectMapConfig'])->name('frontend.project.map-config');
Route::get('/api/inventory/sheet', [FrontendController::class, 'getGoogleSheetInventory'])->name('frontend.inventory.sheet');
Route::post('/api/consultation', [FrontendController::class, 'submitConsultation'])->name('frontend.consultation');

// Cập nhật thông tin cá nhân & Đổi mật khẩu (Người dùng đăng nhập)
Route::middleware(['auth'])->group(function () {
    Route::post('/profile/update', [FrontendController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [FrontendController::class, 'changePassword'])->name('profile.password');
});

// ==========================================
// AUTHENTICATION ROUTES
// ==========================================
Route::get('/sso/callback', [\App\Http\Controllers\SsoClientController::class, 'callback'])->name('sso.callback');
Route::get('/login', function (\Illuminate\Http\Request $request) {
    if (auth()->check()) {
        return redirect()->route('home');
    }
    if ($request->boolean('local')) {
        return app(AuthController::class)->showLogin();
    }
    return app(\App\Http\Controllers\SsoClientController::class)->redirectToPortal();
})->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ==========================================
// PUBLIC MEDIA & IMAGE PROXY
// Cho phép cả khách & người dùng xem ảnh chỉ căn, mặt bằng, thumbnail
// ==========================================
Route::get('/unit-locators/project-image/{filename}', [ProjectUnitLocatorController::class, 'projectImageProxy'])->name('admin.unit-locators.project-image');
Route::get('/unit-locators/media/{path}', [ProjectUnitLocatorController::class, 'serveMedia'])->where('path', '.*')->name('admin.unit-locators.media');

// ==========================================
// ADMIN PROTECTED ROUTES
// ==========================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    
    // User management & Permissions
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{id}/data', [AdminController::class, 'getUserData'])->name('users.data');
    Route::put('/users/{id}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{id}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle');
    Route::delete('/users/{id}', [AdminController::class, 'deleteUser'])->name('users.delete');

    // Settings & Utilities
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings/mapbox-token', [AdminController::class, 'saveMapboxToken'])->name('settings.mapbox-token');
    Route::post('/clear-cache', [AdminController::class, 'clearCache'])->name('clear-cache');

    // Shared Databases Configuration
    Route::get('/databases', [SharedDatabaseController::class, 'index'])->name('databases.index');
    Route::get('/shared-projects', [SharedDatabaseController::class, 'projects'])->name('shared-projects.index');
    Route::patch('/shared-projects/{projectId}/home-visibility', [SharedDatabaseController::class, 'updateHomeVisibility'])
        ->whereNumber('projectId')->name('shared-projects.home-visibility');
    Route::post('/databases', [SharedDatabaseController::class, 'store'])->name('databases.store');
    Route::put('/databases/{id}', [SharedDatabaseController::class, 'update'])->name('databases.update');
    Route::delete('/databases/{id}', [SharedDatabaseController::class, 'destroy'])->name('databases.destroy');
    Route::post('/databases/{id}/toggle', [SharedDatabaseController::class, 'toggleStatus'])->name('databases.toggle');
    Route::post('/databases/test-connection', [SharedDatabaseController::class, 'testConnection'])->name('databases.test');
    Route::post('/databases/fetch-tables', [SharedDatabaseController::class, 'fetchTables'])->name('databases.fetch-tables');
    Route::get('/databases/{id}/table-data', [SharedDatabaseController::class, 'fetchTableData'])->name('databases.table-data');

    // Unit Locators (Chỉ căn Bất động sản)
    Route::get('/unit-locators', fn () => redirect()->route('admin.shared-projects.index'))->name('unit-locators.index');
    Route::get('/unit-locators/project/{projectId}', fn () => redirect()->route('admin.shared-projects.index'))->name('unit-locators.project');
    Route::get('/unit-locators/project/{projectId}/create', fn () => abort(410))->name('unit-locators.create');
    Route::post('/unit-locators/project/{projectId}/import-excel', fn () => abort(410))->name('unit-locators.import-excel');
    Route::post('/unit-locators/project/{projectId}/save-poster-config', [ProjectUnitLocatorController::class, 'savePosterConfig'])->name('unit-locators.save-poster-config');
    Route::post('/unit-locators/project/{projectId}/save-inventory-config', [ProjectUnitLocatorController::class, 'saveInventoryConfig'])->name('unit-locators.save-inventory-config');
    Route::get('/unit-locators/project/{projectId}/preview-inventory-sheet', [ProjectUnitLocatorController::class, 'previewInventorySheet'])->name('unit-locators.preview-inventory-sheet');
    Route::post('/unit-locators/project/{projectId}/sync-inventory-units', fn () => abort(410))->name('unit-locators.sync-inventory-units');
    Route::post('/unit-locators/project/{projectId}/bulk-update', [ProjectUnitLocatorController::class, 'bulkUpdate'])->name('unit-locators.bulk-update');
    Route::post('/unit-locators/project/{projectId}/bulk-layout-3d', [ProjectUnitLocatorController::class, 'bulkUpdateLayout3d'])->name('unit-locators.bulk-layout-3d');
    Route::post('/unit-locators/project/{projectId}/bulk-delete', [ProjectUnitLocatorController::class, 'bulkDelete'])->name('unit-locators.bulk-delete');
    Route::post('/unit-locators', fn () => abort(410))->name('unit-locators.store');
    Route::post('/unit-locators/floorplans', [ProjectUnitLocatorController::class, 'storeFloorplan'])->name('unit-locators.floorplan.store');
    Route::delete('/unit-locators/floorplans/{id}', [ProjectUnitLocatorController::class, 'destroyFloorplan'])->name('unit-locators.floorplan.destroy');
    Route::post('/unit-locators/templates', [ProjectUnitLocatorController::class, 'storeTemplate'])->name('unit-locators.templates.store');
    Route::put('/unit-locators/templates/{id}', [ProjectUnitLocatorController::class, 'updateTemplate'])->name('unit-locators.templates.update');
    Route::delete('/unit-locators/templates/{id}', [ProjectUnitLocatorController::class, 'destroyTemplate'])->name('unit-locators.templates.destroy');
    Route::post('/unit-locators/perspectives', [ProjectUnitLocatorController::class, 'storePerspective'])->name('unit-locators.perspectives.store');
    Route::delete('/unit-locators/perspectives/{id}', [ProjectUnitLocatorController::class, 'destroyPerspective'])->name('unit-locators.perspectives.destroy');
    Route::get('/unit-locators/{id}', [ProjectUnitLocatorController::class, 'show'])->name('unit-locators.show');
    Route::put('/unit-locators/{id}', [ProjectUnitLocatorController::class, 'update'])->name('unit-locators.update');
    Route::delete('/unit-locators/{id}', [ProjectUnitLocatorController::class, 'destroy'])->name('unit-locators.destroy');
    Route::post('/unit-locators/{id}/status', [ProjectUnitLocatorController::class, 'updateStatus'])->name('unit-locators.status');
    Route::post('/unit-locators/{id}/layout-3d', [ProjectUnitLocatorController::class, 'updateLayout3d'])->name('unit-locators.layout-3d');
    Route::post('/unit-locators/{id}/floorplan-image', [ProjectUnitLocatorController::class, 'updateFloorplanImage'])->name('unit-locators.floorplan-image');
    Route::post('/unit-locators/project/{projectId}/sync-axis-layout-3d', [ProjectUnitLocatorController::class, 'syncAxisLayout3d'])->name('unit-locators.sync-axis-layout-3d');
    Route::post('/unit-locators/project/{projectId}/sync-axis-locator', [ProjectUnitLocatorController::class, 'syncAxisLocator'])->name('unit-locators.sync-axis-locator');
    Route::post('/unit-locators/project/{projectId}/bulk-sync-locator', [ProjectUnitLocatorController::class, 'bulkSyncLocator'])->name('unit-locators.bulk-sync-locator');
    Route::get('/unit-locators/project/{projectId}/axis-locators', [ProjectUnitLocatorController::class, 'getAxisLocators'])->name('unit-locators.axis-locators');

    // Bản đồ 3D (Quản lý danh sách Map 3D do người dùng tạo & gán dự án)
    Route::get('/map-3d', [ProjectMapConfigController::class, 'index'])->name('map-3d.index');
    Route::get('/map-3d/create', [ProjectMapConfigController::class, 'create'])->name('map-3d.create');
    Route::post('/map-3d', [ProjectMapConfigController::class, 'store'])->name('map-3d.store');
    Route::get('/map-3d/{mapConfig}', [ProjectMapConfigController::class, 'edit'])->whereNumber('mapConfig')->name('map-3d.edit');
    Route::post('/map-3d/{mapConfig}', [ProjectMapConfigController::class, 'update'])->whereNumber('mapConfig')->name('map-3d.update');
    Route::patch('/map-3d/{mapConfig}/lots/{index}', [ProjectMapConfigController::class, 'updateLotDetails'])
        ->whereNumber(['mapConfig', 'index'])->name('map-3d.lots.update');
    Route::post('/map-3d/{mapConfig}/lots/import/preview', [ProjectMapConfigController::class, 'previewLotImport'])
        ->whereNumber('mapConfig')->name('map-3d.lots.preview');
    Route::post('/map-3d/{mapConfig}/lots/import/apply', [ProjectMapConfigController::class, 'applyLotImport'])
        ->whereNumber('mapConfig')->name('map-3d.lots.apply');
    Route::patch('/map-3d/{mapConfig}/project', [ProjectMapConfigController::class, 'assignProject'])->whereNumber('mapConfig')->name('map-3d.assign-project');
    Route::delete('/map-3d/{mapConfig}', [ProjectMapConfigController::class, 'destroy'])->whereNumber('mapConfig')->name('map-3d.destroy');

    // Legacy project-based routes
    Route::get('/map-3d/project/{projectId}', [ProjectMapConfigController::class, 'editByProject'])->name('map-3d.edit-by-project');
    Route::post('/map-3d/project/{projectId}', [ProjectMapConfigController::class, 'updateByProject'])->name('map-3d.update-by-project');
    Route::get('/unit-locators/project/{projectId}/map-3d', function ($projectId) {
        return redirect()->route('admin.map-3d.edit-by-project', $projectId);
    })->name('unit-locators.map-3d');
    Route::post('/unit-locators/project/{projectId}/map-3d', [ProjectMapConfigController::class, 'updateByProject'])->name('unit-locators.map-3d.update');

    // Cấu hình Bảng Hàng Online (Tách riêng khỏi Chỉ căn Dự án)
    Route::get('/online-inventory', [ProjectUnitLocatorController::class, 'onlineInventoryIndex'])->name('online-inventory.index');
    Route::get('/online-inventory/project/{projectId}', [ProjectUnitLocatorController::class, 'onlineInventoryEdit'])->name('online-inventory.edit');
});

// ==========================================
// FRONTEND PROJECT SLUG ROUTE (/{slug})
// Đặt cuối cùng để không ghi đè các route hệ thống khác
// ==========================================
Route::get('/{slug}', [FrontendController::class, 'showBySlug'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('frontend.project.slug');
