@extends('layouts.admin')

@php
    $editorSection = $config->exists ? request()->query('section') : null;
    $sectionTitle = match ($editorSection) {
        'lots' => 'Chỉnh sửa Căn/Tòa 3D',
        'content' => 'Chỉnh sửa Phân khu & Tiện ích',
        default => 'Studio Bản đồ 3D',
    };
    $focusedEditor = in_array($editorSection, ['lots', 'content'], true);
    $mapSettings = $config->settingsForMap();
@endphp

@section('title', $sectionTitle . ' - ' . ($project?->name ?? 'Dự án BĐS'))
@section('page-title', $sectionTitle . ': ' . ($project?->name ?? 'Dự án'))

@section('header-actions')
    <a
        href="{{ route($focusedEditor ? 'admin.shared-projects.index' : 'admin.map-3d.index') }}"
        class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition"
    >
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Danh sách dự án</span>
    </a>
    @if($focusedEditor)
        <a href="{{ route('admin.map-3d.edit', $config->id) }}" class="inline-flex items-center rounded-xl border bg-white px-3 py-2 text-xs font-bold text-slate-700">Mở Studio đầy đủ</a>
    @endif

    @if($config->exists && $project)
        <a
            href="{{ route('frontend.map3d.standalone', $project->slug ?? $project->id) }}?map_id={{ $config->id }}"
            target="_blank"
            class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition"
        >
            <i class="fa-solid fa-earth-asia text-xs"></i>
            <span>Mở Trang 3D Riêng</span>
        </a>
    @endif
@endsection

@push('styles')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet">
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4" x-data="adminMapLibreStudio()" x-init="init()">
    <!-- LEFT PANEL: 3D MAP STUDIO CONTROLS -->
    <div class="lg:col-span-4 space-y-3">
        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form
            action="{{ $config->exists ? route('admin.map-3d.update', $config->id) : route('admin.map-3d.store') }}"
            method="POST"
            enctype="multipart/form-data"
            @if($config->exists) @submit.prevent="saveStudioAjax($event)" @endif
            class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-3 space-y-2"
        >
            @csrf
            @if(!$config->exists && $config->project_id)
                <input type="hidden" name="project_id" value="{{ $config->project_id }}">
            @endif
            <input type="hidden" name="map_type" value="aerial_image">
            <input type="hidden" name="zones" :value="JSON.stringify(zones)">
            <input type="hidden" name="ui_settings" :value="JSON.stringify(uiSettings)">
            <input type="hidden" name="lots_signature" value="{{ hash('sha256', serialize($mapSettings['lots_3d'])) }}">
            <input type="hidden" name="features_signature" value="{{ $config->featureSignature() }}">
            <input type="hidden" name="altitude" value="0">
            <input type="hidden" name="rotation_x" value="90">
            <input type="hidden" name="rotation_y" value="0">
            <input type="hidden" name="scale" value="1">
            <input type="hidden" name="exclude_osm_radius" value="0">

            <!-- Header + Folder toggle + Active toggle -->
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-xs font-extrabold text-slate-800 truncate">Studio 3D @if($config->exists)#{{ $config->id }}@endif</h3>
                    @if($config->exists && !empty($config->folder_path))
                    <button type="button" @click="showFolderInfo = !showFolderInfo" class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold hover:bg-amber-100 shrink-0" title="Xem đường dẫn thư mục dữ liệu">
                        <i class="fa-regular fa-folder-open"></i>
                        <span x-text="showFolderInfo ? 'Ẩn path' : 'Thư mục'"></span>
                    </button>
                    @endif
                </div>
                <label class="inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    <span class="text-[11px] font-bold text-slate-700">Hiển thị</span>
                </label>
            </div>

            @if($config->exists && !empty($config->folder_path))
            <div x-show="showFolderInfo" x-cloak class="p-2 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[10px] space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-amber-900">Thư mục Map #{{ $config->id }}</span>
                    <button
                        type="button"
                        onclick="navigator.clipboard?.writeText(@js($config->full_folder_path)); this.textContent='Đã copy';"
                        class="px-2 py-0.5 rounded bg-white border border-amber-200 text-amber-800 hover:bg-amber-100 font-bold"
                    >
                        Copy path
                    </button>
                </div>
                <div class="font-mono text-amber-800 break-all select-all">{{ $config->full_folder_path }}</div>
            </div>
            @endif

            <!-- 3 Studio Tabs -->
            <div class="grid {{ $focusedEditor ? 'grid-cols-1' : 'grid-cols-3' }} gap-1 p-1 bg-slate-100 rounded-xl text-[11px] font-bold">
                <button @if($focusedEditor) hidden @endif type="button" @click="tab = 'overlay'" :class="tab === 'overlay' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'" class="py-1.5 rounded-lg transition">
                    1. Vị trí & Kích thước
                </button>
                <button @if($editorSection === 'content') hidden @endif type="button" @click="tab = 'lots'" :class="tab === 'lots' ? 'bg-white text-rose-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'" class="py-1.5 rounded-lg transition">
                    2. Khối 3D (<span x-text="uiSettings.lots_3d.length"></span>)
                </button>
                <button @if($editorSection === 'lots') hidden @endif type="button" @click="tab = 'content'" :class="tab === 'content' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'" class="py-1.5 rounded-lg transition">
                    3. Khu & Tour
                </button>
            </div>

            <!-- TAB 1: OVERLAY & CAMERA -->
            <div x-show="tab === 'overlay'" class="space-y-3">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <label for="studio-overlay-image" class="block text-[11px] font-bold text-slate-800">Thay ảnh mặt bằng tổng thể</label>
                    <input id="studio-overlay-image" type="file" name="overlay_image_file"
                           accept=".jpg,.jpeg,.png,.webp" @change="previewOverlay($event)"
                           aria-describedby="studio-overlay-help"
                           class="block w-full text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-900 file:px-2.5 file:py-1.5 file:font-bold file:text-white">
                    <p id="studio-overlay-help" class="text-[10px] text-slate-600">Chọn JPG, PNG hoặc WebP, rồi bấm Lưu cấu hình Studio 3D.</p>
                    <p x-show="overlayUploadError" x-text="overlayUploadError" x-cloak role="alert" class="text-[11px] text-rose-700"></p>
                </div>
                <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2">
                    <div class="text-[11px] font-extrabold text-rose-900">Chọn vị trí đặt mặt bằng</div>
                    <div class="flex gap-1.5">
                        <input
                            type="text"
                            x-model="locationQuery"
                            @keydown.enter.prevent="searchLocation()"
                            placeholder="Tìm địa điểm (VD: Từ Sơn, Bắc Ninh...)"
                            class="flex-1 rounded-lg border-slate-200 text-xs bg-white"
                        >
                        <button type="button" @click="searchLocation()" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-bold hover:bg-slate-800 shrink-0">
                            Tìm
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <button
                            type="button"
                            @click="togglePickOverlayMode()"
                            :class="pickOverlayMode ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-rose-700 border border-rose-200 hover:bg-rose-100'"
                            class="py-1.5 px-2 rounded-lg text-[10px] font-bold transition flex items-center justify-center gap-1"
                        >
                            <i class="fa-solid fa-crosshairs"></i>
                            <span x-text="pickOverlayMode ? 'Đang chọn: Click bản đồ...' : 'Click chọn trên bản đồ'"></span>
                        </button>
                        <button
                            type="button"
                            @click="centerOverlayToView()"
                            class="py-1.5 px-2 rounded-lg bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 text-[10px] font-bold transition flex items-center justify-center gap-1"
                        >
                            <i class="fa-solid fa-location-crosshairs"></i>
                            <span>Đặt vào tâm bản đồ</span>
                        </button>
                    </div>
                    <p x-show="locationNotice" x-cloak class="text-[10px] font-semibold text-rose-800" x-text="locationNotice"></p>
                    <p class="text-[10px] text-slate-500">Mẹo: Bạn cũng có thể kéo thả ghim đỏ trên bản đồ để di chuyển mặt bằng (các khối 3D tự đi theo).</p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kinh độ (Lng)</label>
                        <input type="number" step="any" name="longitude" x-model.number="form.longitude" @input="syncOverlay()" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Vĩ độ (Lat)</label>
                        <input type="number" step="any" name="latitude" x-model.number="form.latitude" @input="syncOverlay()" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Góc xoay ảnh (°)</label>
                        <div class="flex items-center gap-1.5">
                            <input type="number" min="-180" max="180" step="1" name="rotation_z" x-model.number="form.rotation_z" @input="syncOverlay()" class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
                            <button type="button" @click="rotateOverlay(-90)" class="px-2 py-1.5 rounded-lg border border-slate-200 bg-white text-[10px] font-bold" title="Xoay trái 90°">↶ 90°</button>
                            <button type="button" @click="rotateOverlay(90)" class="px-2 py-1.5 rounded-lg border border-slate-200 bg-white text-[10px] font-bold" title="Xoay phải 90°">↷ 90°</button>
                        </div>
                        <input type="range" min="-180" max="180" step="1" x-model.number="form.rotation_z" @input="syncOverlay()" class="mt-1 w-full accent-rose-600">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Độ mờ: <span x-text="form.overlay_opacity"></span></label>
                        <input type="range" min="0.1" max="1" step="0.05" name="overlay_opacity" x-model.number="form.overlay_opacity" @input="syncOverlay()" class="w-full accent-rose-600">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-bold text-slate-600">Kích thước mặt bằng (m)</label>
                        <label class="inline-flex items-center gap-1 text-[10px] font-semibold text-slate-500 cursor-pointer">
                            <input type="checkbox" x-model="keepOverlayAspect" class="rounded border-slate-300 text-rose-600">
                            <span>Giữ tỷ lệ</span>
                        </label>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <input type="number" min="10" max="20000" step="1" name="overlay_width_m" x-model.number="form.overlay_width_m" @input="updateOverlayDimension('width')" class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:border-rose-500" placeholder="Rộng (m)" title="Chiều rộng (m)">
                        <span class="text-xs text-slate-400">×</span>
                        <input type="number" min="10" max="20000" step="1" name="overlay_height_m" x-model.number="form.overlay_height_m" @input="updateOverlayDimension('height')" class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:border-rose-500" placeholder="Cao (m)" title="Chiều cao (m)">
                        <span class="text-[10px] text-slate-400 ml-auto">m</span>
                    </div>
                    <input type="range" min="100" max="10000" step="10" x-model.number="form.overlay_width_m" @input="updateOverlayDimension('width')" class="mt-1.5 w-full accent-rose-600">
                </div>

                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-[11px] font-bold text-slate-700">Góc nhìn mặc định</span>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="captureDefaultCamera()" class="px-2 py-1 rounded-lg bg-slate-800 text-white text-[10px] font-bold hover:bg-slate-700" title="Lấy Zoom, Pitch, Bearing hiện tại mà không làm xê dịch ảnh">
                                Lấy góc hiện tại
                            </button>
                            <button type="button" @click="saveDefaultCamera($event)" class="px-2 py-1 rounded-lg bg-indigo-600 text-white text-[10px] font-bold hover:bg-indigo-700" title="Lấy góc zoom/nhìn hiện tại và lưu ngay vào DB">
                                Lưu góc zoom
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5">
                        <div>
                            <label class="block text-[10px] text-slate-500">Zoom</label>
                            <input type="number" step="any" name="default_zoom" x-model.number="form.default_zoom" @input="syncCameraPreview()" class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500">Pitch (°)</label>
                            <input type="number" step="any" name="default_pitch" x-model.number="form.default_pitch" @input="syncCameraPreview()" class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500">Bearing (°)</label>
                            <input type="number" step="any" name="default_bearing" x-model.number="form.default_bearing" @input="syncCameraPreview()" class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-mono">
                        </div>
                    </div>
                    <p x-show="cameraSaveNotice" x-cloak class="text-[10px] font-semibold text-emerald-700" x-text="cameraSaveNotice"></p>
                </div>
            </div>

            <!-- TAB 2: 3D LOTS & BUILDINGS -->
            <div x-show="tab === 'lots'" x-cloak class="space-y-2.5">
                <div class="grid grid-cols-2 gap-1.5">
                    <button
                        type="button"
                        @click="startDrawLot()"
                        :class="drawMode === 'lot' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                        class="py-2 px-2.5 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1"
                    >
                        <i class="fa-solid fa-cube"></i>
                        <span>+ Vẽ 1 khối 3D</span>
                    </button>
                    <button
                        type="button"
                        @click="startDrawRow()"
                        :class="drawMode === 'row' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'"
                        class="py-2 px-2.5 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1"
                    >
                        <i class="fa-solid fa-grip"></i>
                        <span>+ Tạo nhanh dãy lô</span>
                    </button>
                </div>

                <!-- Draw Single Lot Bar -->
                <div x-show="drawMode === 'lot'" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 space-y-2">
                    <p class="text-[11px] text-rose-800 font-semibold">
                        Click các góc của lô/tòa trên bản đồ (<span x-text="drawPoints.length"></span> điểm).
                    </p>
                    <div class="flex gap-1.5">
                        <button type="button" @click="finishDrawLot()" :disabled="drawPoints.length < 3" class="flex-1 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold disabled:opacity-40">Hoàn thành</button>
                        <button type="button" @click="drawPoints.pop(); updateDrawPreview()" class="px-2.5 py-1.5 rounded-lg bg-white border text-[11px] font-bold">Hoàn tác</button>
                        <button type="button" @click="cancelDraw()" class="px-2.5 py-1.5 rounded-lg bg-rose-100 text-rose-700 text-[11px] font-bold">Hủy</button>
                    </div>
                </div>

                <!-- Draw Row Generator Bar -->
                <div x-show="drawMode === 'row'" class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 space-y-2">
                    <p class="text-[11px] text-indigo-900 font-semibold">
                        Click <strong>2 điểm</strong> (đầu dãy → cuối dãy) trên bản đồ (<span x-text="drawPoints.length"></span>/2).
                    </p>
                    <div class="grid grid-cols-3 gap-1.5">
                        <div>
                            <label class="block text-[10px] text-indigo-700 font-bold">Tiền tố mã</label>
                            <input type="text" x-model="rowGen.prefix" placeholder="A1-LK-" class="w-full rounded border-indigo-200 text-[11px]">
                        </div>
                        <div>
                            <label class="block text-[10px] text-indigo-700 font-bold">Số lô</label>
                            <input type="number" min="1" max="50" x-model.number="rowGen.count" class="w-full rounded border-indigo-200 text-[11px]">
                        </div>
                        <div>
                            <label class="block text-[10px] text-indigo-700 font-bold">Sâu (m)</label>
                            <input type="number" min="4" max="60" x-model.number="rowGen.depth_m" class="w-full rounded border-indigo-200 text-[11px]">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <div>
                            <label class="block text-[10px] text-indigo-700 font-bold">Số tầng</label>
                            <input type="number" min="1" max="40" x-model.number="rowGen.floors" class="w-full rounded border-indigo-200 text-[11px]">
                        </div>
                        <div>
                            <label class="block text-[10px] text-indigo-700 font-bold">Loại hình</label>
                            <input type="text" x-model="rowGen.type" class="w-full rounded border-indigo-200 text-[11px]">
                        </div>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" @click="finishDrawRow()" :disabled="drawPoints.length < 2" class="flex-1 py-1.5 rounded-lg bg-indigo-600 text-white text-[11px] font-bold disabled:opacity-40">Sinh dãy lô 3D</button>
                        <button type="button" @click="cancelDraw()" class="px-2.5 py-1.5 rounded-lg bg-white border text-[11px] font-bold">Hủy</button>
                    </div>
                </div>

                <!-- Filter & Bulk Selection Bar -->
                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="grid grid-cols-3 gap-1.5">
                        <input
                            type="text"
                            x-model="lotFilterQuery"
                            placeholder="Tìm mã lô..."
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px]"
                        >
                        <select x-model="lotFilterZone" @change="lotFilterStreet = ''" class="rounded-lg border border-slate-200 bg-white px-1.5 py-1 text-[11px]">
                            <option value="">Tất cả phân khu</option>
                            <template x-for="zn in lotZones()" :key="zn">
                                <option :value="zn" x-text="zn"></option>
                            </template>
                        </select>
                        <select x-model="lotFilterStreet" class="rounded-lg border border-slate-200 bg-white px-1.5 py-1 text-[11px]">
                            <option value="">Tất cả dãy/đường</option>
                            <template x-for="st in lotStreets()" :key="st">
                                <option :value="st" x-text="st"></option>
                            </template>
                        </select>
                    </div>
                    <div class="flex items-center justify-between gap-1 text-[10px]">
                        <div class="flex items-center gap-1">
                            <button type="button" @click="selectAllFilteredLots()" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 font-bold text-slate-700">
                                Chọn tất cả (<span x-text="filteredLots().length"></span>)
                            </button>
                            <button type="button" x-show="selectedLotIds.length > 0" @click="clearLotSelection()" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 font-bold text-slate-500">
                                Bỏ chọn
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="bulkEditMode = !bulkEditMode"
                            :class="bulkEditMode || selectedLotIds.length > 0 ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                            class="px-2 py-1 rounded font-bold transition"
                        >
                            Sửa hàng loạt (<span x-text="selectedLotIds.length"></span>)
                        </button>
                    </div>
                </div>

                <!-- Bulk Edit Panel -->
                <div x-show="bulkEditMode" x-cloak class="p-2 rounded-xl bg-amber-50/90 border border-amber-300 space-y-1.5 text-[11px]">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-extrabold text-amber-900">
                            Sửa hàng loạt (<span x-text="selectedLotIds.length"></span> lô)
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="showBulkAttrs = !showBulkAttrs" class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-amber-800 text-[10px] font-bold">
                                <span x-text="showBulkAttrs ? 'Ẩn thuộc tính' : 'Sửa thuộc tính'"></span>
                            </button>
                            <button type="button" @click="bulkEditMode = false" class="text-amber-700 hover:text-amber-900 font-bold">Đóng</button>
                        </div>
                    </div>

                    <div x-show="showBulkAttrs" x-cloak class="space-y-1.5 pt-1 border-t border-amber-200/70">
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="bulkForm.zone" placeholder="Phân khu (vd: Thời Đại)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                            <input type="text" x-model="bulkForm.street" placeholder="Dãy / Đường (vd: Thời Đại 4)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="bulkForm.type" placeholder="Loại hình (Shophouse...)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                            <select x-model="bulkForm.status" class="rounded-lg border-amber-200 bg-white px-1.5 py-1 text-[11px]">
                                <option value="">Trạng thái...</option>
                                <option value="available">Còn trống</option>
                                <option value="reserved">Giữ chỗ</option>
                                <option value="sold">Đã bán</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="number" min="1" max="40" x-model="bulkForm.floors" placeholder="Số tầng" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                            <input type="number" step="0.5" min="2" max="200" x-model="bulkForm.height_m" placeholder="Cao (m)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="bulkForm.area" placeholder="Diện tích (vd: 60 m²)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                            <input type="text" x-model="bulkForm.direction" placeholder="Hướng (Bắc, Nam...)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="bulkForm.road_width" placeholder="Lộ giới (13 m)" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                            <input type="text" x-model="bulkForm.price" placeholder="Giá bán" class="rounded-lg border-amber-200 bg-white px-2 py-1 text-[11px]">
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-900 cursor-pointer">
                                <input type="checkbox" x-model="bulkForm.apply_roof_color" class="rounded border-amber-300 text-amber-600">
                                <span>Đổi màu mái:</span>
                            </label>
                            <input type="color" x-model="bulkForm.roof_color" class="w-7 h-6 rounded border bg-white p-0.5">
                            <button type="button" @click="applyBulkEdit()" :disabled="selectedLotIds.length === 0" class="ml-auto px-3 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold disabled:opacity-40">
                                Áp dụng thuộc tính
                            </button>
                        </div>
                    </div>

                    <!-- Bulk Move & Scale Nudge Buttons -->
                    <div class="pt-1.5 border-t border-amber-200 space-y-2">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-[10px] font-bold text-amber-900">Chỉnh nhanh vị trí &amp; kích thước</span>
                            <div class="inline-flex items-center gap-1 text-[10px]">
                                <span class="text-amber-800">Bước:</span>
                                <select x-model.number="bulkForm.nudge_m" class="rounded border-amber-200 bg-white px-1.5 py-0.5 text-[10px] font-bold">
                                    <option value="0.2">0.2 m</option>
                                    <option value="0.5">0.5 m</option>
                                    <option value="1">1 m</option>
                                    <option value="2">2 m</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-1">
                            <button type="button" @click="nudgeSelected(0, bulkForm.nudge_m)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold disabled:opacity-40 text-[11px]">
                                ▲ Lên
                            </button>
                            <button type="button" @click="nudgeSelected(0, -bulkForm.nudge_m)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold disabled:opacity-40 text-[11px]">
                                ▼ Xuống
                            </button>
                            <button type="button" @click="nudgeSelected(-bulkForm.nudge_m, 0)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold disabled:opacity-40 text-[11px]">
                                ◀ Trái
                            </button>
                            <button type="button" @click="nudgeSelected(bulkForm.nudge_m, 0)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold disabled:opacity-40 text-[11px]">
                                ▶ Phải
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-1">
                            <button type="button" @click="scaleSelected(1.03, 1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↔ To ngang (+3%)
                            </button>
                            <button type="button" @click="scaleSelected(0.97, 1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-indigo-500 hover:bg-indigo-600 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↔ Nhỏ ngang (−3%)
                            </button>
                            <button type="button" @click="scaleSelected(1, 1.03)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↕ To dọc (+3%)
                            </button>
                            <button type="button" @click="scaleSelected(1, 0.97)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-violet-500 hover:bg-violet-600 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↕ Nhỏ dọc (−3%)
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" @click="rotateSelected(-1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↺ Xoay trái (−1°)
                            </button>
                            <button type="button" @click="rotateSelected(1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↻ Xoay phải (+1°)
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" @click="scaleSelected(1.03, 1.03)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ⤢ To đều
                            </button>
                            <button type="button" @click="scaleSelected(0.97, 0.97)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-sky-500 hover:bg-sky-600 text-white font-bold disabled:opacity-40 text-[11px]">
                                ⤢ Nhỏ đều
                            </button>
                            <button type="button" @click="deleteSelectedLots()" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                Xóa đã chọn
                            </button>
                        </div>
                    </div>

                    <p x-show="bulkNotice" x-cloak class="text-[10px] font-bold text-emerald-700" x-text="bulkNotice"></p>
                </div>

                <!-- Lots List -->
                <div class="max-h-40 overflow-y-auto space-y-1 pr-1">
                    <template x-for="item in filteredLots()" :key="item.lot.id || item.idx">
                        <div
                            @click="selectLot(item.idx)"
                            :class="activeLotIndex === item.idx ? 'bg-rose-50 border-rose-400' : 'bg-slate-50 border-slate-200 hover:bg-slate-100'"
                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg border cursor-pointer text-xs"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <input
                                    type="checkbox"
                                    :checked="isLotSelected(item.lot)"
                                    @click.stop="toggleLotSelection(item.lot)"
                                    class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 shrink-0"
                                >
                                <span class="w-3 h-3 rounded shrink-0" :style="'background:' + (item.lot.roof_color || '#475569')"></span>
                                <span class="font-bold text-slate-800 truncate" x-text="item.lot.code"></span>
                                <span class="text-[10px] text-slate-400 truncate" x-text="(item.lot.floors ? item.lot.floors + 'T' : '') + (item.lot.zone ? ' · ' + item.lot.zone : '')"></span>
                            </div>
                            <button type="button" @click.stop="deleteLot(item.idx)" class="text-slate-400 hover:text-rose-600 px-1 shrink-0">
                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Selected Lot Editor -->
                <template x-if="activeLotIndex !== null && uiSettings.lots_3d[activeLotIndex]">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <div class="flex gap-1.5">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].code" placeholder="Mã lô (A1-LK-33)" class="flex-1 rounded-lg border-slate-200 text-xs font-bold">
                            <input type="color" x-model="uiSettings.lots_3d[activeLotIndex].roof_color" @input="rebuildThreeLots()" class="w-8 h-8 rounded-lg border p-0.5 bg-white">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].zone" placeholder="Phân khu" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].type" placeholder="Loại hình" class="rounded-lg border-slate-200 text-[11px]">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" @click="rotateSelected(-1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↺ Xoay trái (−1°)
                            </button>
                            <button type="button" @click="rotateSelected(1)" :disabled="selectedLotIds.length === 0" class="py-1.5 px-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold disabled:opacity-40 text-[11px]">
                                ↻ Xoay phải (+1°)
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            <input type="number" x-model.number="uiSettings.lots_3d[activeLotIndex].floors" @input="uiSettings.lots_3d[activeLotIndex].height_m = (uiSettings.lots_3d[activeLotIndex].floors || 4) * 3.5; rebuildThreeLots()" placeholder="Tầng" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].area" placeholder="DT (m²)" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].direction" placeholder="Hướng" class="rounded-lg border-slate-200 text-[11px]">
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].road_width" placeholder="Lộ giới (13 m)" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="uiSettings.lots_3d[activeLotIndex].price" placeholder="Giá bán" class="rounded-lg border-slate-200 text-[11px]">
                        </div>
                        <div class="pt-1.5 border-t border-slate-200 space-y-1.5">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="text-[10px] font-bold text-slate-700">Chỉnh vị trí &amp; kích thước lô</span>
                                <div class="inline-flex items-center gap-1 text-[10px]">
                                    <span class="text-slate-500">Bước:</span>
                                    <select x-model.number="bulkForm.nudge_m" class="rounded border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold">
                                        <option value="0.2">0.2 m</option>
                                        <option value="0.5">0.5 m</option>
                                        <option value="1">1 m</option>
                                        <option value="2">2 m</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-4 gap-1">
                                <button type="button" @click="nudgeActiveLot(0, bulkForm.nudge_m)" class="py-1 px-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[10px]">▲ Lên</button>
                                <button type="button" @click="nudgeActiveLot(0, -bulkForm.nudge_m)" class="py-1 px-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[10px]">▼ Xuống</button>
                                <button type="button" @click="nudgeActiveLot(-bulkForm.nudge_m, 0)" class="py-1 px-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[10px]">◀ Trái</button>
                                <button type="button" @click="nudgeActiveLot(bulkForm.nudge_m, 0)" class="py-1 px-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[10px]">▶ Phải</button>
                            </div>
                            <div class="grid grid-cols-4 gap-1">
                                <button type="button" @click="scaleActiveLot(1.03, 1)" class="py-1 px-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[10px]">↔ To</button>
                                <button type="button" @click="scaleActiveLot(0.97, 1)" class="py-1 px-1 rounded-lg bg-indigo-500 hover:bg-indigo-600 text-white font-bold text-[10px]">↔ Nhỏ</button>
                                <button type="button" @click="scaleActiveLot(1, 1.03)" class="py-1 px-1 rounded-lg bg-violet-600 hover:bg-violet-700 text-white font-bold text-[10px]">↕ To</button>
                                <button type="button" @click="scaleActiveLot(1, 0.97)" class="py-1 px-1 rounded-lg bg-violet-500 hover:bg-violet-600 text-white font-bold text-[10px]">↕ Nhỏ</button>
                            </div>
                            <div class="grid grid-cols-2 gap-1">
                                <button type="button" @click="rotateActiveLot(-1)" class="py-1 px-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[10px]">↺ Xoay trái (−1°)</button>
                                <button type="button" @click="rotateActiveLot(1)" class="py-1 px-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[10px]">↻ Xoay phải (+1°)</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- TAB 3: ZONES, POIs, TOUR & BRANDING -->
            <div x-show="tab === 'content'" x-cloak class="space-y-3 text-xs max-h-[55vh] overflow-y-auto pr-1">
                <!-- Branding -->
                <div class="space-y-1.5">
                    <div class="text-[11px] font-extrabold text-slate-700">Thông tin hiển thị</div>
                    <input type="text" x-model="uiSettings.brand_name" placeholder="Tên dự án / Thương hiệu" class="w-full rounded-lg border-slate-200 text-xs">
                    <input type="text" x-model="uiSettings.subtitle" placeholder="Phụ đề (vd: Bản đồ 3D · 61 căn)" class="w-full rounded-lg border-slate-200 text-xs">
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" x-model="uiSettings.hotline" placeholder="Hotline" class="rounded-lg border-slate-200 text-xs">
                        <input type="text" x-model="uiSettings.zalo_url" placeholder="Link Zalo" class="rounded-lg border-slate-200 text-xs">
                    </div>
                    <input type="text" x-model="uiSettings.disclaimer" placeholder="Ghi chú chân trang" class="w-full rounded-lg border-slate-200 text-xs">
                </div>

                <!-- Zones -->
                <div class="space-y-1.5 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-slate-700">Phân khu (Zones)</span>
                        <button type="button" @click="startDrawZone()" class="px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold">+ Vẽ phân khu</button>
                    </div>
                    <div x-show="drawMode === 'zone'" class="p-2 rounded-lg bg-amber-50 border border-amber-200 space-y-1.5">
                        <p class="text-[10px] text-amber-800">Click các điểm quanh phân khu (<span x-text="drawPoints.length"></span> điểm).</p>
                        <div class="flex gap-1">
                            <button type="button" @click="finishDrawZone()" :disabled="drawPoints.length < 3" class="flex-1 py-1 rounded bg-emerald-600 text-white text-[10px] font-bold">Xong</button>
                            <button type="button" @click="cancelDraw()" class="px-2 py-1 rounded bg-white border text-[10px] font-bold">Hủy</button>
                        </div>
                    </div>
                    <template x-for="(z, idx) in zones" :key="z.id">
                        <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-1 bg-slate-50 p-1.5 rounded-lg border border-slate-200">
                            <input type="color" x-model="z.color" @input="syncZonesLayer()" class="w-6 h-6 rounded border-0 p-0">
                            <input type="text" x-model="z.name" class="flex-1 rounded border-slate-200 text-[11px] font-bold">
                            <button type="button" @click="zones.splice(idx, 1); syncZonesLayer()" class="text-rose-500 px-1"><i class="fa-solid fa-xmark"></i></button>
                            <label class="col-span-3 text-[10px] font-semibold text-slate-600">
                                Ảnh phối cảnh phân khu
                                <input type="text" inputmode="url" x-model.trim="z.perspective_image" placeholder="Dán đường dẫn ảnh" class="mt-1 w-full rounded border-slate-200 text-[11px]">
                            </label>
                        </div>
                    </template>
                </div>

                <!-- POIs -->
                @if((int) $config->id === 3)
                    <details class="space-y-2 border-t border-slate-200 pt-2">
                        <summary class="cursor-pointer text-[11px] font-extrabold text-slate-700">Ảnh phối cảnh tiện ích 01–08</summary>
                        @foreach($mapSettings['numbered_amenities'] as [$number, $name])
                            <label class="block text-[10px] font-semibold text-slate-600">
                                {{ $number }} · {{ $name }}
                                <input type="text" inputmode="url" x-model.trim="uiSettings.amenity_images['{{ $number }}']" placeholder="Dán đường dẫn ảnh" class="mt-1 w-full rounded border-slate-200 text-[11px]">
                            </label>
                        @endforeach
                    </details>
                @endif
                <div class="space-y-1.5 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-slate-700">Nhãn Tiện ích (POI)</span>
                        <button type="button" @click="addPoi()" class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">+ Thêm nhãn</button>
                    </div>
                    <template x-for="(p, idx) in uiSettings.pois" :key="idx">
                        <div class="flex items-center gap-1 bg-slate-50 p-1.5 rounded-lg border border-slate-200">
                            <input type="text" x-model="p.name" placeholder="SÂN GOLF" class="flex-1 min-w-0 rounded border-slate-200 text-[11px] font-bold">
                            <button type="button" @click="setCenterTo(p)" class="px-1.5 py-1 rounded bg-white border text-[10px]" title="Lấy tâm bản đồ"><i class="fa-solid fa-crosshairs"></i></button>
                            <button type="button" @click="uiSettings.pois.splice(idx, 1)" class="text-rose-500 px-1"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </template>
                </div>

                <!-- Guided Tour -->
                <div class="space-y-1.5 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-slate-700">Guided Tour</span>
                        <button type="button" @click="addTourStepFromCamera()" class="px-2 py-0.5 rounded bg-blue-600 text-white text-[10px] font-bold">+ Lưu góc nhìn</button>
                    </div>
                    <template x-for="(s, idx) in uiSettings.tour_steps" :key="idx">
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-200 space-y-1">
                            <div class="flex items-center gap-1">
                                <span class="text-[10px] font-black text-blue-600" x-text="'#' + (idx + 1)"></span>
                                <input type="text" x-model="s.title" class="flex-1 rounded border-slate-200 text-[11px] font-bold">
                                <button type="button" @click="uiSettings.tour_steps.splice(idx, 1)" class="text-rose-500 px-1"><i class="fa-solid fa-trash-can text-[10px]"></i></button>
                            </div>
                            <input type="text" x-model="s.desc" placeholder="Mô tả..." class="w-full rounded border-slate-200 text-[11px]">
                        </div>
                    </template>
                </div>
            </div>

            <div x-show="saveNotice" x-cloak :class="saveNoticeOk ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700'" class="px-3 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2">
                <i :class="saveNoticeOk ? 'fa-solid fa-circle-check' : 'fa-solid fa-triangle-exclamation'"></i>
                <span x-text="saveNotice"></span>
            </div>

            <button
                type="submit"
                :disabled="savingStudio"
                class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white text-xs font-extrabold shadow-md transition flex items-center justify-center gap-2"
            >
                <i :class="savingStudio ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-floppy-disk'"></i>
                <span x-text="savingStudio ? 'Đang lưu cấu hình...' : 'Lưu cấu hình Studio 3D'"></span>
            </button>
        </form>
    </div>

    <!-- RIGHT PANEL: LIVE MAPLIBRE + THREE.JS PREVIEW -->
    <div class="lg:col-span-8">
        <div id="admin-map-wrap" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden relative" style="height: 78vh; min-height: 540px;">
            <div id="admin-maplibre-3d" class="w-full h-full"></div>

            <!-- Drag-Box Selection Overlay -->
            <div
                x-show="boxSelectRect.active"
                x-cloak
                class="pointer-events-none absolute z-20 border-2 border-amber-500 bg-amber-400/20 rounded-sm"
                :style="`left:${boxSelectRect.x}px; top:${boxSelectRect.y}px; width:${boxSelectRect.w}px; height:${boxSelectRect.h}px;`"
            ></div>

            <div class="absolute top-3 left-3 z-10 inline-flex flex-wrap items-center gap-1.5 bg-white/95 backdrop-blur p-1 rounded-xl shadow border border-slate-200">
                <button type="button" @click="togglePreview2D3D()" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-extrabold" x-text="preview3D ? 'Đang xem: 3D' : 'Đang xem: 2D'"></button>
                <button
                    type="button"
                    @click="toggleBoxSelectMode()"
                    x-show="!contentOnly"
                    :class="boxSelectMode ? 'bg-amber-500 text-white shadow-sm' : 'bg-amber-50 text-amber-800 hover:bg-amber-100'"
                    class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5"
                    title="Kéo chuột trái trên bản đồ để khoanh chọn nhiều khối 3D cùng lúc"
                >
                    <i class="fa-regular fa-object-group"></i>
                    <span x-text="boxSelectMode ? 'Đang chọn cụm (Kéo chuột)' : 'Chọn cụm trên map'"></span>
                </button>
                <span x-show="selectedLotIds.length > 0" x-cloak class="px-2 py-1 rounded-lg bg-amber-100 text-amber-900 text-[11px] font-bold">
                    Đã chọn: <span x-text="selectedLotIds.length"></span> lô
                </span>
                <span x-show="drawMode" x-cloak class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold animate-pulse">
                    Đang vẽ trên bản đồ — Click chuột trái để chọn điểm
                </span>
            </div>

            <div class="absolute bottom-3 left-3 z-10 bg-white/90 backdrop-blur px-3 py-1.5 rounded-xl border border-slate-200 text-[11px] text-slate-600 font-medium shadow-sm">
                <span x-show="!boxSelectMode">Giữ <kbd class="px-1 py-0.5 bg-slate-100 rounded border">Chuột phải</kbd> + kéo để xoay · Click khối 3D để chọn (<kbd class="px-1 py-0.5 bg-slate-100 rounded border">Shift</kbd>+Click chọn nhiều)</span>
                <span x-show="boxSelectMode" x-cloak class="text-amber-800 font-bold">Kéo khung chọn cụm (Shift+kéo: chọn thêm · Alt+kéo hoặc Click: bỏ chọn)</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="https://unpkg.com/three@0.149.0/build/three.min.js"></script>
<script src="{{ asset('js/map3d-building-builder.js') }}"></script>
<script>
function adminMapLibreStudio() {
    const engine = { map: null, scene: null, camera: null, renderer: null, meshes: [], lastProjMatrix: null };
    const assetRoot = @json(rtrim(asset('/'), '/'));

    return {
        tab: @js($focusedEditor ? $editorSection : 'overlay'),
        contentOnly: @js($editorSection === 'content'),
        preview3D: true,
        currentOverlayUrl: @json($config->overlay_image_url),
        overlayFileName: '',
        overlayUploadError: '',
        overlayNeedsOptimization: false,
        cameraSaveNotice: '',
        savingStudio: false,
        saveNotice: '',
        saveNoticeOk: true,
        pickOverlayMode: false,
        locationQuery: '',
        locationNotice: '',
        centerMarker: null,
        lastTransform: {
            w: {{ (float) ($config->overlay_width_m ?? 800) }},
            h: {{ (float) ($config->overlay_height_m ?? 600) }},
            rot: {{ (float) $config->rotation_z }},
        },
        overlayPixelWidth: 0,
        overlayPixelHeight: 0,
        overlaySourceUrl: null,
        keepOverlayAspect: true,
        overlayAspectRatio: null,
        currentPlan2dUrl: @json($config->plan_2d_image_url),
        zones: @json($config->featurePayloads('zone')),
        activeLotIndex: null,
        lotFilterQuery: '',
        lotFilterZone: '',
        lotFilterStreet: '',
        selectedLotIds: [],
        bulkEditMode: false,
        showBulkAttrs: false,
        showFolderInfo: false,
        boxSelectMode: false,
        boxSelectRect: { active: false, x: 0, y: 0, w: 0, h: 0 },
        bulkNotice: '',
        bulkForm: {
            zone: '',
            street: '',
            type: '',
            floors: '',
            height_m: '',
            status: '',
            area: '',
            direction: '',
            road_width: '',
            price: '',
            apply_roof_color: false,
            roof_color: '#475569',
            dx_m: 0,
            dy_m: 0,
            nudge_m: 0.5,
            scale_pct: 100,
        },
        drawMode: null, // 'lot' | 'row' | 'zone'
        drawPoints: [],
        rowGen: { prefix: 'A1-LK-', count: 8, depth_m: 18, floors: 5, type: 'Nhà liền kề' },

        form: {
            longitude: {{ (float) $config->longitude }},
            latitude: {{ (float) $config->latitude }},
            rotation_z: {{ (float) $config->rotation_z }},
            default_zoom: {{ (float) $config->default_zoom }},
            default_pitch: {{ (float) $config->default_pitch }},
            default_bearing: {{ (float) $config->default_bearing }},
            overlay_width_m: {{ (float) ($config->overlay_width_m ?? 800) }},
            overlay_height_m: {{ (float) ($config->overlay_height_m ?? 600) }},
            overlay_opacity: {{ (float) ($config->overlay_opacity ?? 0.90) }},
            is_active: {{ $config->is_active ? 'true' : 'false' }},
        },

        uiSettings: Object.assign({
            brand_name: @json($project?->name ?? ''),
            subtitle: '',
            hotline: '0936 233 666',
            zalo_url: 'https://zalo.me/0936233666',
            disclaimer: '',
            pois: [],
            amenity_images: {},
            tour_steps: [],
            block_coords: @json(($projectBlocks ?? collect())->map(fn($b) => ['block' => $b, 'lng' => '', 'lat' => ''])->values()),
            lots_3d: [],
        }, @json($mapSettings)),

        init() {
            this.uiSettings.amenity_images = { ...this.uiSettings.amenity_images };
            if (!Array.isArray(this.uiSettings.lots_3d)) this.uiSettings.lots_3d = [];
            const seenIds = new Set();
            this.uiSettings.lots_3d.forEach((l, i) => {
                const base = l.id || (l.code ? String(l.code).toLowerCase() : `lot-${i}`);
                let k = base, n = 2;
                while (seenIds.has(k)) k = `${base}-${n++}`;
                l.id = k;
                seenIds.add(k);
            });
            if (this.currentOverlayUrl) this.readOverlayAspect(this.currentOverlayUrl);
            this.$nextTick(() => this.initMap());
        },

        initMap() {
            engine.map = new maplibregl.Map({
                container: 'admin-maplibre-3d',
                style: 'https://tiles.openfreemap.org/styles/positron',
                center: [this.form.longitude, this.form.latitude],
                zoom: this.form.default_zoom,
                pitch: this.form.default_pitch,
                bearing: this.form.default_bearing,
                antialias: true,
                attributionControl: false,
            });
            engine.map.addControl(new maplibregl.NavigationControl(), 'top-right');

            engine.map.on('style.load', () => {
                Map3DBuildingBuilder.applyNaturalMapTheme(engine.map);
            });

            engine.map.on('load', () => {
                if (this.currentOverlayUrl) this.syncOverlay();
                this.syncZonesLayer();
                this.initThreeLayer();
                this.initDrawPreviewLayer();
                this.initCenterMarker();
            });

            engine.map.on('click', (e) => {
                if (this.pickOverlayMode) {
                    this.moveOverlayCenter(Number(e.lngLat.lng.toFixed(6)), Number(e.lngLat.lat.toFixed(6)));
                    this.pickOverlayMode = false;
                    engine.map.getCanvas().style.cursor = '';
                    this.locationNotice = 'Đã đặt mặt bằng vào vị trí vừa click.';
                    return;
                }
                if (this.drawMode) {
                    this.drawPoints.push([Number(e.lngLat.lng.toFixed(7)), Number(e.lngLat.lat.toFixed(7))]);
                    this.updateDrawPreview();
                    return;
                }
                if (this.boxSelectMode || this.contentOnly) return;
                // Click a 3D lot directly on the map
                const hit = this.pickLotAtPoint(e.point.x, e.point.y);
                if (hit) {
                    const additive = Boolean(e.originalEvent?.shiftKey || this.bulkEditMode);
                    if (additive) {
                        this.toggleLotSelection(hit.lot);
                        this.tab = 'lots';
                        this.bulkEditMode = true;
                    } else {
                        this.activeLotIndex = hit.idx;
                        this.tab = 'lots';
                        this.rebuildThreeLots();
                    }
                }
            });

            this.initBoxSelectHandlers();
        },

        initCenterMarker() {
            if (!engine.map) return;
            this.centerMarker = new maplibregl.Marker({ color: '#e11d48', draggable: true })
                .setLngLat([Number(this.form.longitude), Number(this.form.latitude)])
                .addTo(engine.map);
            this.centerMarker.on('dragend', () => {
                const ll = this.centerMarker.getLngLat();
                this.moveOverlayCenter(Number(ll.lng.toFixed(6)), Number(ll.lat.toFixed(6)));
                this.locationNotice = 'Đã dời mặt bằng (và toàn bộ khối 3D) sang vị trí mới.';
            });
        },

        togglePickOverlayMode() {
            this.pickOverlayMode = !this.pickOverlayMode;
            if (this.pickOverlayMode) {
                this.cancelDraw();
                if (engine.map) engine.map.getCanvas().style.cursor = 'crosshair';
                this.locationNotice = 'Hãy click vào 1 điểm bất kỳ trên bản đồ...';
            } else if (engine.map) {
                engine.map.getCanvas().style.cursor = '';
                this.locationNotice = '';
            }
        },

        centerOverlayToView() {
            if (!engine.map) return;
            const c = engine.map.getCenter();
            this.moveOverlayCenter(Number(c.lng.toFixed(6)), Number(c.lat.toFixed(6)));
            this.locationNotice = 'Đã đặt mặt bằng vào tâm màn hình hiện tại.';
        },

        moveOverlayCenter(newLng, newLat) {
            const oldLng = Number(this.form.longitude);
            const oldLat = Number(this.form.latitude);
            const dLng = newLng - oldLng;
            const dLat = newLat - oldLat;

            this.form.longitude = newLng;
            this.form.latitude = newLat;

            if (Math.abs(dLng) > 1e-8 || Math.abs(dLat) > 1e-8) {
                this.uiSettings.lots_3d.forEach(lot => {
                    if (Array.isArray(lot.coordinates)) {
                        lot.coordinates = lot.coordinates.map(pt => [
                            Number((Number(pt[0]) + dLng).toFixed(7)),
                            Number((Number(pt[1]) + dLat).toFixed(7)),
                        ]);
                    }
                });
                this.zones.forEach(z => {
                    if (Array.isArray(z.coordinates)) {
                        z.coordinates = z.coordinates.map(pt => [
                            Number((Number(pt[0]) + dLng).toFixed(7)),
                            Number((Number(pt[1]) + dLat).toFixed(7)),
                        ]);
                    }
                });
            }

            this.centerMarker?.setLngLat([newLng, newLat]);
            this.syncOverlay();
            this.syncZonesLayer();
            this.rebuildThreeLots();
        },

        async searchLocation() {
            const q = String(this.locationQuery || '').trim();
            if (!q) return;
            this.locationNotice = 'Đang tìm địa điểm...';
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q)}`);
                const items = await res.json();
                if (!Array.isArray(items) || items.length === 0) {
                    this.locationNotice = 'Không tìm thấy địa điểm này.';
                    return;
                }
                const lng = Number(items[0].lon);
                const lat = Number(items[0].lat);
                engine.map?.flyTo({ center: [lng, lat], zoom: 15.2, duration: 900 });
                this.locationNotice = `Đã tới: ${items[0].display_name.split(',').slice(0, 2).join(', ')}. Bấm "Click chọn trên bản đồ" hoặc "Đặt vào tâm bản đồ".`;
            } catch (e) {
                this.locationNotice = 'Không thể tìm địa điểm lúc này.';
            }
        },

        computeCorners(lng, lat, wM, hM, angleDeg) {
            const rad = (angleDeg * Math.PI) / 180;
            const cosA = Math.cos(rad), sinA = Math.sin(rad);
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((lat * Math.PI) / 180), 0.1);
            const hw = wM / 2, hh = hM / 2;
            const rot = (dx, dy) => [lng + (dx * cosA - dy * sinA) / mLng, lat + (dx * sinA + dy * cosA) / mLat];
            return [rot(-hw, hh), rot(hw, hh), rot(hw, -hh), rot(-hw, -hh)];
        },

        syncOverlay() {
            if (!engine.map || !engine.map.isStyleLoaded() || !this.currentOverlayUrl) return;
            const url = (!this.preview3D && this.currentPlan2dUrl) ? this.currentPlan2dUrl : this.currentOverlayUrl;
            const coords = this.computeCorners(this.form.longitude, this.form.latitude, this.form.overlay_width_m, this.form.overlay_height_m, this.form.rotation_z);
            if (engine.map.getSource('adm-overlay-src')) {
                const source = engine.map.getSource('adm-overlay-src');
                if (this.overlaySourceUrl !== url) {
                    source.updateImage({ url, coordinates: coords });
                    this.overlaySourceUrl = url;
                } else {
                    source.setCoordinates(coords);
                }
                engine.map.setPaintProperty('adm-overlay-layer', 'raster-opacity', Number(this.form.overlay_opacity));
                this.syncLotsWithOverlayTransform();
                engine.map.triggerRepaint();
                return;
            }
            const beforeId = engine.map.getLayer('adm-zones-fill')
                ? 'adm-zones-fill'
                : (engine.map.getLayer('adm-three-lots') ? 'adm-three-lots' : undefined);
            engine.map.addSource('adm-overlay-src', { type: 'image', url, coordinates: coords });
            engine.map.addLayer({ id: 'adm-overlay-layer', type: 'raster', source: 'adm-overlay-src', paint: { 'raster-opacity': Number(this.form.overlay_opacity) } }, beforeId);
            this.overlaySourceUrl = url;
        },

        syncLotsWithOverlayTransform() {
            const newW = Number(this.form.overlay_width_m || 800);
            const newH = Number(this.form.overlay_height_m || 600);
            const newRot = Number(this.form.rotation_z || 0);
            const oldW = this.lastTransform.w || newW;
            const oldH = this.lastTransform.h || newH;
            const oldRot = this.lastTransform.rot ?? newRot;

            const sx = newW / oldW;
            const sy = newH / oldH;
            const dRot = newRot - oldRot;
            if (Math.abs(sx - 1) < 1e-6 && Math.abs(sy - 1) < 1e-6 && Math.abs(dRot) < 1e-6) return;

            const cLng = Number(this.form.longitude);
            const cLat = Number(this.form.latitude);
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((cLat * Math.PI) / 180), 0.1);
            const radOld = (oldRot * Math.PI) / 180;
            const radNew = (newRot * Math.PI) / 180;
            const cosO = Math.cos(-radOld), sinO = Math.sin(-radOld);
            const cosN = Math.cos(radNew), sinN = Math.sin(radNew);

            const transformPts = (coords) => coords.map(pt => {
                const dx = (Number(pt[0]) - cLng) * mLng;
                const dy = (Number(pt[1]) - cLat) * mLat;
                const ux = (dx * cosO - dy * sinO) * sx;
                const uy = (dx * sinO + dy * cosO) * sy;
                const rx = ux * cosN - uy * sinN;
                const ry = ux * sinN + uy * cosN;
                return [
                    Number((cLng + rx / mLng).toFixed(7)),
                    Number((cLat + ry / mLat).toFixed(7)),
                ];
            });

            this.uiSettings.lots_3d.forEach(lot => {
                if (Array.isArray(lot.coordinates)) lot.coordinates = transformPts(lot.coordinates);
                if (lot.height_m) lot.height_m = Number((Number(lot.height_m) * ((sx + sy) / 2)).toFixed(2));
            });
            this.zones.forEach(z => {
                if (Array.isArray(z.coordinates)) z.coordinates = transformPts(z.coordinates);
            });

            this.lastTransform = { w: newW, h: newH, rot: newRot };
            this.syncZonesLayer();
            this.rebuildThreeLots();
        },

        readOverlayAspect(url) {
            if (!url) return;
            const image = new Image();
            image.onload = () => {
                if (!image.naturalWidth || !image.naturalHeight) return;
                this.overlayPixelWidth = image.naturalWidth;
                this.overlayPixelHeight = image.naturalHeight;
                this.overlayAspectRatio = image.naturalWidth / image.naturalHeight;
                this.overlayNeedsOptimization = Math.max(image.naturalWidth, image.naturalHeight) > 4096;
            };
            image.src = url;
        },

        updateOverlayDimension(axis) {
            if (this.keepOverlayAspect && this.overlayAspectRatio > 0) {
                if (axis === 'width') this.form.overlay_height_m = Math.max(10, Math.round(Number(this.form.overlay_width_m || 10) / this.overlayAspectRatio));
                else this.form.overlay_width_m = Math.max(10, Math.round(Number(this.form.overlay_height_m || 10) * this.overlayAspectRatio));
            }
            this.syncOverlay();
        },

        rotateOverlay(degrees) {
            this.form.rotation_z = ((Number(this.form.rotation_z || 0) + degrees + 180) % 360 + 360) % 360 - 180;
            this.syncOverlay();
        },

        async previewOverlay(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            this.overlayUploadError = '';
            if (file.size > 150 * 1024 * 1024) {
                this.overlayUploadError = 'Ảnh vượt quá 150 MB. Vui lòng nén ảnh hoặc chọn ảnh khác.';
                e.target.value = '';
                return;
            }
            let bitmap = null;
            try {
                bitmap = await createImageBitmap(file);
                const originalWidth = bitmap.width;
                const originalHeight = bitmap.height;
                this.overlayPixelWidth = originalWidth;
                this.overlayPixelHeight = originalHeight;
                this.overlayAspectRatio = originalWidth / originalHeight;
                // 4096 keeps the aerial overlay below common WebGL texture limits and
                // avoids moire/noise when MapLibre displays it at a steep pitch.
                const maxEdge = 4096;
                let previewBlob = file;

                if (Math.max(originalWidth, originalHeight) > maxEdge) {
                    const factor = maxEdge / Math.max(originalWidth, originalHeight);
                    const width = Math.max(1, Math.round(originalWidth * factor));
                    const height = Math.max(1, Math.round(originalHeight * factor));
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const context = canvas.getContext('2d');
                    if (!context) throw new Error('Trình duyệt không tạo được vùng xử lý ảnh.');
                    context.imageSmoothingEnabled = true;
                    context.imageSmoothingQuality = 'high';
                    context.drawImage(bitmap, 0, 0, width, height);
                    previewBlob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.9));
                    if (!previewBlob) throw new Error('Không thể tối ưu ảnh trong trình duyệt.');

                    const optimizedName = file.name.replace(/\.[^.]+$/, '') + '.webp';
                    const optimizedFile = new File([previewBlob], optimizedName, { type: 'image/webp', lastModified: Date.now() });
                    const transfer = new DataTransfer();
                    transfer.items.add(optimizedFile);
                    e.target.files = transfer.files;
                    this.overlayFileName = `${file.name} · ${originalWidth.toLocaleString()}×${originalHeight.toLocaleString()} → ${width.toLocaleString()}×${height.toLocaleString()} WebP`;
                    this.overlayPixelWidth = width;
                    this.overlayPixelHeight = height;
                } else {
                    this.overlayFileName = file.name;
                }

                this.overlayNeedsOptimization = false;
                if (this.currentOverlayUrl?.startsWith('blob:')) URL.revokeObjectURL(this.currentOverlayUrl);
                this.currentOverlayUrl = URL.createObjectURL(previewBlob);
                this.syncOverlay();
            } catch (error) {
                this.overlayUploadError = error?.message || 'Không thể đọc ảnh. Vui lòng chọn JPG, PNG hoặc WebP.';
                e.target.value = '';
            } finally {
                bitmap?.close();
            }
        },

        togglePreview2D3D() {
            this.preview3D = !this.preview3D;
            engine.map?.easeTo({ pitch: this.preview3D ? this.form.default_pitch : 0, duration: 500 });
            this.syncOverlay();
            engine.map?.triggerRepaint();
        },

        captureDefaultCamera() {
            if (!engine.map) return;
            this.form.default_zoom = Number(engine.map.getZoom().toFixed(2));
            this.form.default_pitch = Math.round(engine.map.getPitch());
            this.form.default_bearing = Math.round(engine.map.getBearing());
        },

        syncCameraPreview() {
            if (!engine.map) return;
            engine.map.jumpTo({
                zoom: Number(this.form.default_zoom || 15),
                pitch: Number(this.form.default_pitch ?? 60),
                bearing: Number(this.form.default_bearing ?? 0),
            });
        },

        async saveStudioAjax(e) {
            const formEl = e?.target?.closest('form') || e?.target;
            if (!formEl || this.savingStudio) return;
            this.savingStudio = true;
            this.saveNotice = '';
            try {
                await this.$nextTick();
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(formEl),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data?.success) {
                    formEl.elements.lots_signature.value = data.lots_signature;
                    formEl.elements.features_signature.value = data.features_signature;
                    this.zones = data.zones;
                    this.uiSettings.pois = data.pois;
                    this.saveNoticeOk = true;
                    this.saveNotice = data.message || 'Đã lưu cấu hình Bản đồ 3D thành công.';
                } else {
                    this.saveNoticeOk = false;
                    this.saveNotice = data?.message || 'Không thể lưu cấu hình.';
                }
            } catch (err) {
                this.saveNoticeOk = false;
                this.saveNotice = 'Lỗi kết nối khi lưu cấu hình.';
            } finally {
                this.savingStudio = false;
            }
        },

        async saveDefaultCamera(e) {
            this.captureDefaultCamera();
            const formEl = e?.target?.closest('form');
            if (!formEl) return;

            this.cameraSaveNotice = 'Đang lưu góc zoom...';
            try {
                await this.$nextTick();
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(formEl),
                });
                const data = await res.json();
                this.cameraSaveNotice = res.ok && data?.success
                    ? `Đã lưu góc zoom (${this.form.default_zoom}, Pitch ${this.form.default_pitch}°, Bearing ${this.form.default_bearing}°).`
                    : (data?.message || 'Không thể lưu góc zoom.');
            } catch (err) {
                this.cameraSaveNotice = 'Lỗi kết nối khi lưu góc zoom.';
            }
        },

        initThreeLayer() {
            const oMerc = maplibregl.MercatorCoordinate.fromLngLat([this.form.longitude, this.form.latitude], 0);
            const mScale = oMerc.meterInMercatorCoordinateUnits();
            engine.map.addLayer({
                id: 'adm-three-lots',
                type: 'custom',
                renderingMode: '3d',
                onAdd: (map, gl) => {
                    engine.camera = new THREE.Camera();
                    engine.scene = new THREE.Scene();
                    engine.scene.add(new THREE.AmbientLight(0xffffff, 0.8));
                    const d = new THREE.DirectionalLight(0xffffff, 0.75);
                    d.position.set(1, -1, 2).normalize();
                    engine.scene.add(d);
                    this.rebuildThreeLots();
                    engine.renderer = new THREE.WebGLRenderer({ canvas: map.getCanvas(), context: gl, antialias: true });
                    engine.renderer.autoClear = false;
                },
                render: (gl, matrix) => {
                    if (!this.preview3D) return;
                    const m = new THREE.Matrix4().fromArray(matrix);
                    const l = new THREE.Matrix4().makeTranslation(oMerc.x, oMerc.y, oMerc.z).scale(new THREE.Vector3(mScale, -mScale, mScale));
                    engine.camera.projectionMatrix = m.multiply(l);
                    engine.lastProjMatrix = engine.camera.projectionMatrix.clone();
                    engine.renderer.resetState();
                    engine.renderer.render(engine.scene, engine.camera);
                },
            });
        },

        rebuildThreeLots() {
            if (!engine.scene) return;
            engine.meshes.forEach(g => engine.scene.remove(g));
            engine.meshes = [];
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((this.form.latitude * Math.PI) / 180), 0.1);
            const originMerc = maplibregl.MercatorCoordinate.fromLngLat([Number(this.form.longitude), Number(this.form.latitude)], 0);
            const meterScale = originMerc.meterInMercatorCoordinateUnits();
            const roofTex = Map3DBuildingBuilder.getRoofTexture();

            this.uiSettings.lots_3d.forEach((lot, idx) => {
                if (!Array.isArray(lot.coordinates) || lot.coordinates.length < 3) return;
                const floors = Math.max(1, Math.min(20, Number(lot.floors || Math.round(Number(lot.height_m || 14) / 3.5))));
                const h = Math.max(3, Number(lot.height_m || floors * 3.5));
                const style = (lot.zone || '').toLowerCase().includes('thời đại') ? 'modern' : 'neoclassical';
                const geos = Map3DBuildingBuilder.buildBuildingGeometries(
                    lot.coordinates, this.form.longitude, this.form.latitude, mLng, mLat, floors, h, originMerc, meterScale
                );

                const isSel = idx === this.activeLotIndex;
                const isBulk = this.isLotSelected(lot);
                let roofColor = 0x475569;
                try {
                    roofColor = isSel ? 0xdc2626 : (isBulk ? 0x06b6d4 : Map3DBuildingBuilder.getArchitecturalRoofColor(lot.roof_color));
                } catch (e) {}
                const wallMat = new THREE.MeshLambertMaterial({
                    map: Map3DBuildingBuilder.getFacadeTexture(style, floors),
                    color: isSel ? 0xfacc15 : (isBulk ? 0xa5f3fc : 0xffffff),
                    side: THREE.DoubleSide,
                });
                const roofMat = new THREE.MeshLambertMaterial({
                    map: roofTex,
                    color: roofColor,
                    side: THREE.DoubleSide,
                });
                const roofCapMat = new THREE.MeshLambertMaterial({
                    color: roofColor,
                    side: THREE.DoubleSide,
                });

                const g = new THREE.Group();
                g.userData = { lot, idx };
                const mWall = new THREE.Mesh(geos.wallGeo, wallMat);
                const mRoof = new THREE.Mesh(geos.roofSlopeGeo, roofMat);
                const mCap = new THREE.Mesh(geos.roofCapGeo, roofCapMat);
                const mLabel = Map3DBuildingBuilder.createRoofLabelMesh(geos.roofLabel, lot.code);
                mWall.userData = { lot, idx };
                mRoof.userData = { lot, idx };
                mCap.userData = { lot, idx };
                if (mLabel) mLabel.userData = { lot, idx };
                g.add(mWall);
                g.add(mRoof);
                g.add(mCap);
                if (mLabel) g.add(mLabel);
                engine.scene.add(g);
                engine.meshes.push(g);
            });
            engine.map?.triggerRepaint();
        },

        initDrawPreviewLayer() {
            engine.map.addSource('adm-draw-src', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            engine.map.addLayer({ id: 'adm-draw-line', type: 'line', source: 'adm-draw-src', paint: { 'line-color': '#e11d48', 'line-width': 3 } });
            engine.map.addLayer({ id: 'adm-draw-pts', type: 'circle', source: 'adm-draw-src', paint: { 'circle-radius': 5, 'circle-color': '#e11d48', 'circle-stroke-width': 2, 'circle-stroke-color': '#fff' } });
        },

        updateDrawPreview() {
            const features = this.drawPoints.map(p => ({ type: 'Feature', geometry: { type: 'Point', coordinates: p } }));
            if (this.drawPoints.length >= 2) {
                features.push({ type: 'Feature', geometry: { type: 'LineString', coordinates: this.drawPoints } });
            }
            engine.map?.getSource('adm-draw-src')?.setData({ type: 'FeatureCollection', features });
        },

        startDrawLot() { this.drawMode = 'lot'; this.drawPoints = []; this.updateDrawPreview(); },
        startDrawRow() { this.drawMode = 'row'; this.drawPoints = []; this.updateDrawPreview(); },
        startDrawZone() { this.drawMode = 'zone'; this.drawPoints = []; this.updateDrawPreview(); },
        cancelDraw() { this.drawMode = null; this.drawPoints = []; this.updateDrawPreview(); },

        finishDrawLot() {
            if (this.drawPoints.length < 3) return;
            this.uiSettings.lots_3d.push({
                id: 'lot-' + Date.now(),
                code: 'LO-' + (this.uiSettings.lots_3d.length + 1),
                zone: '',
                type: 'Nhà liền kề',
                floors: 5,
                height_m: 17.5,
                roof_color: '#475569',
                area: '',
                direction: '',
                road_width: '13 m',
                price: 'Liên hệ',
                status: 'available',
                coordinates: [...this.drawPoints],
            });
            this.activeLotIndex = this.uiSettings.lots_3d.length - 1;
            this.cancelDraw();
            this.rebuildThreeLots();
        },

        finishDrawRow() {
            if (this.drawPoints.length < 2) return;
            const p1 = this.drawPoints[0], p2 = this.drawPoints[1];
            const n = Math.max(1, Number(this.rowGen.count || 8));
            const depthM = Number(this.rowGen.depth_m || 18);
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((p1[1] * Math.PI) / 180), 0.1);
            const dx = (p2[0] - p1[0]) * mLng;
            const dy = (p2[1] - p1[1]) * mLat;
            const len = Math.hypot(dx, dy) || 1;
            // Perpendicular unit vector (to the right of p1->p2)
            const nx = dy / len;
            const ny = -dx / len;

            for (let i = 0; i < n; i++) {
                const t0 = i / n, t1 = (i + 1) / n;
                const ax = p1[0] + (p2[0] - p1[0]) * t0;
                const ay = p1[1] + (p2[1] - p1[1]) * t0;
                const bx = p1[0] + (p2[0] - p1[0]) * t1;
                const by = p1[1] + (p2[1] - p1[1]) * t1;
                const ox = (nx * depthM) / mLng;
                const oy = (ny * depthM) / mLat;
                const num = String(i + 1).padStart(2, '0');
                this.uiSettings.lots_3d.push({
                    id: 'lot-' + Date.now() + '-' + i,
                    code: (this.rowGen.prefix || 'LO-') + num,
                    zone: '',
                    type: this.rowGen.type || 'Nhà liền kề',
                    floors: Number(this.rowGen.floors || 5),
                    height_m: Number(this.rowGen.floors || 5) * 3.5,
                    roof_color: '#475569',
                    area: '',
                    direction: '',
                    road_width: '13 m',
                    price: 'Liên hệ',
                    status: 'available',
                    coordinates: [[ax, ay], [bx, by], [bx + ox, by + oy], [ax + ox, ay + oy]],
                });
            }
            this.cancelDraw();
            this.rebuildThreeLots();
        },

        selectLot(idx) {
            this.activeLotIndex = idx;
            this.rebuildThreeLots();
            const lot = this.uiSettings.lots_3d[idx];
            if (lot?.coordinates?.length && engine.map) {
                let sx = 0, sy = 0;
                lot.coordinates.forEach(c => { sx += Number(c[0]); sy += Number(c[1]); });
                engine.map.flyTo({ center: [sx / lot.coordinates.length, sy / lot.coordinates.length], zoom: 17.2, duration: 700 });
            }
        },
        deleteLot(idx) {
            const removed = this.uiSettings.lots_3d.splice(idx, 1)[0];
            if (removed?.id) {
                this.selectedLotIds = this.selectedLotIds.filter(id => id !== removed.id);
            }
            this.activeLotIndex = null;
            this.rebuildThreeLots();
        },

        lotZones() {
            const set = new Set();
            (this.uiSettings.lots_3d || []).forEach(l => {
                if (l.zone) set.add(l.zone);
            });
            return Array.from(set);
        },

        lotStreets() {
            const z = this.lotFilterZone || '';
            const set = new Set();
            (this.uiSettings.lots_3d || []).forEach(l => {
                if (z && (l.zone || '') !== z) return;
                if (l.street) set.add(l.street);
            });
            return Array.from(set);
        },

        filteredLots() {
            const q = (this.lotFilterQuery || '').trim().toLowerCase();
            const z = this.lotFilterZone || '';
            const st = this.lotFilterStreet || '';
            const out = [];
            (this.uiSettings.lots_3d || []).forEach((lot, idx) => {
                if (z && (lot.zone || '') !== z) return;
                if (st && (lot.street || '') !== st) return;
                if (q) {
                    const hay = `${lot.code || ''} ${lot.street || ''} ${lot.zone || ''} ${lot.type || ''}`.toLowerCase();
                    if (!hay.includes(q)) return;
                }
                out.push({ lot, idx });
            });
            return out;
        },

        lotKey(lot) {
            return lot.id || lot.code;
        },

        isLotSelected(lot) {
            return this.selectedLotIds.includes(this.lotKey(lot));
        },

        toggleLotSelection(lot) {
            const k = this.lotKey(lot);
            if (this.selectedLotIds.includes(k)) {
                this.selectedLotIds = this.selectedLotIds.filter(id => id !== k);
            } else {
                this.selectedLotIds.push(k);
            }
            this.rebuildThreeLots();
        },

        selectAllFilteredLots() {
            const set = new Set(this.selectedLotIds);
            this.filteredLots().forEach(item => set.add(this.lotKey(item.lot)));
            this.selectedLotIds = Array.from(set);
            this.bulkEditMode = true;
            this.rebuildThreeLots();
        },

        clearLotSelection() {
            this.selectedLotIds = [];
            this.bulkNotice = '';
            this.rebuildThreeLots();
        },

        toggleBoxSelectMode() {
            this.boxSelectMode = !this.boxSelectMode;
            if (this.boxSelectMode) {
                this.cancelDraw();
                this.pickOverlayMode = false;
                engine.map?.dragPan.disable();
                if (engine.map) engine.map.getCanvas().style.cursor = 'crosshair';
            } else {
                engine.map?.dragPan.enable();
                if (engine.map) engine.map.getCanvas().style.cursor = '';
                this.boxSelectRect.active = false;
            }
        },

        pickLotAtPoint(px, py) {
            if (!engine.map || !engine.lastProjMatrix || !engine.meshes.length) return null;
            const canvas = engine.map.getCanvas();
            const rect = canvas.getBoundingClientRect();
            const ndcX = (px / rect.width) * 2 - 1;
            const ndcY = -(py / rect.height) * 2 + 1;

            const invProj = new THREE.Matrix4().copy(engine.lastProjMatrix).invert();
            const nearPt = new THREE.Vector3(ndcX, ndcY, -1).applyMatrix4(invProj);
            const farPt = new THREE.Vector3(ndcX, ndcY, 1).applyMatrix4(invProj);
            const dir = farPt.clone().sub(nearPt).normalize();

            const raycaster = new THREE.Raycaster(nearPt, dir);
            const hits = raycaster.intersectObjects(engine.meshes, true);
            if (!hits.length) return null;
            const ud = hits[0].object?.userData;
            return ud?.lot ? ud : null;
        },

        initBoxSelectHandlers() {
            const wrap = document.getElementById('admin-map-wrap');
            if (!wrap) return;
            let startX = 0, startY = 0, dragging = false;

            wrap.addEventListener('mousedown', (e) => {
                if (!this.boxSelectMode || e.button !== 0) return;
                if (e.target.closest('button')) return;
                const r = wrap.getBoundingClientRect();
                startX = e.clientX - r.left;
                startY = e.clientY - r.top;
                dragging = true;
                this.boxSelectRect = { active: true, x: startX, y: startY, w: 0, h: 0 };
            });

            window.addEventListener('mousemove', (e) => {
                if (!dragging) return;
                const r = wrap.getBoundingClientRect();
                const curX = Math.max(0, Math.min(r.width, e.clientX - r.left));
                const curY = Math.max(0, Math.min(r.height, e.clientY - r.top));
                this.boxSelectRect = {
                    active: true,
                    x: Math.min(startX, curX),
                    y: Math.min(startY, curY),
                    w: Math.abs(curX - startX),
                    h: Math.abs(curY - startY),
                };
            });

            window.addEventListener('mouseup', (e) => {
                if (!dragging) return;
                dragging = false;
                const box = { ...this.boxSelectRect };
                this.boxSelectRect.active = false;
                if (!engine.map) return;

                // Short click inside boxSelectMode -> pick single lot
                if (box.w < 6 && box.h < 6) {
                    const hit = this.pickLotAtPoint(startX, startY);
                    if (hit) {
                        this.toggleLotSelection(hit.lot);
                        this.tab = 'lots';
                        this.bulkEditMode = true;
                    }
                    return;
                }

                const minX = box.x, maxX = box.x + box.w;
                const minY = box.y, maxY = box.y + box.h;
                const isSubtract = Boolean(e.altKey);
                const nextSet = (e.shiftKey || isSubtract) ? new Set(this.selectedLotIds) : new Set();

                (this.uiSettings.lots_3d || []).forEach(lot => {
                    if (!Array.isArray(lot.coordinates) || !lot.coordinates.length) return;
                    let cx = 0, cy = 0;
                    lot.coordinates.forEach(pt => { cx += Number(pt[0]); cy += Number(pt[1]); });
                    cx /= lot.coordinates.length;
                    cy /= lot.coordinates.length;
                    const p = engine.map.project([cx, cy]);
                    if (p.x >= minX && p.x <= maxX && p.y >= minY && p.y <= maxY) {
                        if (isSubtract) nextSet.delete(this.lotKey(lot));
                        else nextSet.add(this.lotKey(lot));
                    }
                });

                this.selectedLotIds = Array.from(nextSet);
                this.tab = 'lots';
                this.bulkEditMode = true;
                this.bulkNotice = `Đã chọn ${this.selectedLotIds.length} lô theo vùng khoanh trên bản đồ.`;
                this.rebuildThreeLots();
            });
        },

        selectedLots() {
            const set = new Set(this.selectedLotIds);
            return (this.uiSettings.lots_3d || []).filter(l => set.has(this.lotKey(l)));
        },

        applyBulkEdit() {
            const targets = this.selectedLots();
            if (!targets.length) return;
            const f = this.bulkForm;
            targets.forEach(lot => {
                if (f.zone !== '') lot.zone = f.zone;
                if (f.street !== '') lot.street = f.street;
                if (f.type !== '') lot.type = f.type;
                if (f.floors !== '' && Number(f.floors) > 0) {
                    lot.floors = Number(f.floors);
                    if (f.height_m === '' || Number(f.height_m) <= 0) {
                        lot.height_m = Number((lot.floors * 3.5).toFixed(1));
                    }
                }
                if (f.height_m !== '' && Number(f.height_m) > 0) {
                    lot.height_m = Number(f.height_m);
                }
                if (f.status !== '') lot.status = f.status;
                if (f.area !== '') lot.area = f.area;
                if (f.direction !== '') lot.direction = f.direction;
                if (f.road_width !== '') lot.road_width = f.road_width;
                if (f.price !== '') lot.price = f.price;
                if (f.apply_roof_color) lot.roof_color = f.roof_color;
            });
            this.rebuildThreeLots();
            this.bulkNotice = `Đã cập nhật ${targets.length} lô. Nhấn "Lưu cấu hình Studio 3D" để lưu.`;
        },

        nudgeLots(targets, dxM, dyM) {
            if (!targets.length || (!dxM && !dyM)) return false;
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((this.form.latitude * Math.PI) / 180), 0.1);
            const rad = (Number(this.form.rotation_z || 0) * Math.PI) / 180;
            const cosA = Math.cos(rad);
            const sinA = Math.sin(rad);
            const rx = Number(dxM) * cosA - Number(dyM) * sinA;
            const ry = Number(dxM) * sinA + Number(dyM) * cosA;
            const dLng = rx / mLng;
            const dLat = ry / mLat;
            targets.forEach(lot => {
                if (!Array.isArray(lot.coordinates)) return;
                lot.coordinates = lot.coordinates.map(pt => [
                    Number((Number(pt[0]) + dLng).toFixed(7)),
                    Number((Number(pt[1]) + dLat).toFixed(7)),
                ]);
            });
            this.rebuildThreeLots();
            return true;
        },

        nudgeSelected(dxM, dyM) {
            const targets = this.selectedLots();
            if (this.nudgeLots(targets, dxM, dyM)) {
                this.bulkNotice = `Đã dịch chuyển ${targets.length} lô (${dxM > 0 ? '+' : ''}${dxM}m, ${dyM > 0 ? '+' : ''}${dyM}m).`;
            }
        },

        nudgeActiveLot(dxM, dyM) {
            const lot = this.activeLotIndex !== null ? this.uiSettings.lots_3d[this.activeLotIndex] : null;
            if (lot) this.nudgeLots([lot], dxM, dyM);
        },

        scaleLots(targets, factorX, factorY = factorX) {
            const sx = Number(factorX || 1);
            const sy = Number(factorY || 1);
            if (!targets.length || sx <= 0 || sy <= 0 || (sx === 1 && sy === 1)) return false;
            let cx = 0, cy = 0, count = 0;
            targets.forEach(lot => {
                (lot.coordinates || []).forEach(pt => {
                    cx += Number(pt[0]);
                    cy += Number(pt[1]);
                    count++;
                });
            });
            if (!count) return false;
            cx /= count;
            cy /= count;
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((this.form.latitude * Math.PI) / 180), 0.1);

            let rad = (Number(this.form.rotation_z || 0) * Math.PI) / 180;
            const firstCoords = targets[0]?.coordinates;
            if (Array.isArray(firstCoords) && firstCoords.length >= 2) {
                const ex = (Number(firstCoords[1][0]) - Number(firstCoords[0][0])) * mLng;
                const ey = (Number(firstCoords[1][1]) - Number(firstCoords[0][1])) * mLat;
                if (Math.hypot(ex, ey) > 0.1) {
                    let a = Math.atan2(ey, ex);
                    while (a > Math.PI / 4) a -= Math.PI / 2;
                    while (a < -Math.PI / 4) a += Math.PI / 2;
                    rad = a;
                }
            }
            const cosA = Math.cos(rad);
            const sinA = Math.sin(rad);
            targets.forEach(lot => {
                if (!Array.isArray(lot.coordinates)) return;
                lot.coordinates = lot.coordinates.map(pt => {
                    const rx = (Number(pt[0]) - cx) * mLng;
                    const ry = (Number(pt[1]) - cy) * mLat;
                    const u = (rx * cosA + ry * sinA) * sx;
                    const v = (-rx * sinA + ry * cosA) * sy;
                    const rx2 = u * cosA - v * sinA;
                    const ry2 = u * sinA + v * cosA;
                    return [
                        Number((cx + rx2 / mLng).toFixed(7)),
                        Number((cy + ry2 / mLat).toFixed(7)),
                    ];
                });
            });
            this.rebuildThreeLots();
            return true;
        },

        scaleSelected(factorX, factorY = factorX) {
            const targets = this.selectedLots();
            const sx = Number(factorX || 1);
            const sy = Number(factorY || 1);
            if (!this.scaleLots(targets, sx, sy)) return;
            const fmt = (v) => (v > 1 ? `+${Math.round((v - 1) * 100)}%` : `${Math.round((v - 1) * 100)}%`);
            const axis = (sx !== 1 && sy !== 1) ? `đều ${fmt(sx)}` : (sx !== 1 ? `ngang ${fmt(sx)}` : `dọc ${fmt(sy)}`);
            this.bulkNotice = `Đã chỉnh ${targets.length} lô (${axis}).`;
        },

        scaleActiveLot(factorX, factorY = factorX) {
            const lot = this.activeLotIndex !== null ? this.uiSettings.lots_3d[this.activeLotIndex] : null;
            if (lot) this.scaleLots([lot], factorX, factorY);
        },

        rotateLots(targets, deg) {
            const angleDeg = Number(deg || 0);
            if (!targets.length || !angleDeg) return false;
            let cx = 0, cy = 0, count = 0;
            targets.forEach(lot => {
                (lot.coordinates || []).forEach(pt => {
                    cx += Number(pt[0]);
                    cy += Number(pt[1]);
                    count++;
                });
            });
            if (!count) return false;
            cx /= count;
            cy /= count;
            const mLat = 111320;
            const mLng = 111320 * Math.max(Math.cos((this.form.latitude * Math.PI) / 180), 0.1);
            // Positive deg = clockwise on screen (negative math angle)
            const rad = (-angleDeg * Math.PI) / 180;
            const cosA = Math.cos(rad);
            const sinA = Math.sin(rad);
            targets.forEach(lot => {
                if (!Array.isArray(lot.coordinates)) return;
                lot.coordinates = lot.coordinates.map(pt => {
                    const rx = (Number(pt[0]) - cx) * mLng;
                    const ry = (Number(pt[1]) - cy) * mLat;
                    const rx2 = rx * cosA - ry * sinA;
                    const ry2 = rx * sinA + ry * cosA;
                    return [
                        Number((cx + rx2 / mLng).toFixed(7)),
                        Number((cy + ry2 / mLat).toFixed(7)),
                    ];
                });
            });
            this.rebuildThreeLots();
            return true;
        },

        rotateSelected(deg) {
            const targets = this.selectedLots();
            if (this.rotateLots(targets, deg)) {
                this.bulkNotice = `Đã xoay ${targets.length} lô (${deg > 0 ? '+' : ''}${deg}°).`;
            }
        },

        rotateActiveLot(deg) {
            const lot = this.activeLotIndex !== null ? this.uiSettings.lots_3d[this.activeLotIndex] : null;
            if (lot) this.rotateLots([lot], deg);
        },

        applyBulkMove() {
            this.nudgeSelected(this.bulkForm.dx_m || 0, this.bulkForm.dy_m || 0);
        },

        applyBulkScale() {
            const targets = this.selectedLots();
            const pct = Number(this.bulkForm.scale_pct || 100);
            if (!targets.length || pct <= 0 || pct === 100) return;
            const s = pct / 100;
            targets.forEach(lot => {
                if (!Array.isArray(lot.coordinates) || !lot.coordinates.length) return;
                let cx = 0, cy = 0;
                lot.coordinates.forEach(pt => { cx += Number(pt[0]); cy += Number(pt[1]); });
                cx /= lot.coordinates.length;
                cy /= lot.coordinates.length;
                lot.coordinates = lot.coordinates.map(pt => [
                    Number((cx + (Number(pt[0]) - cx) * s).toFixed(7)),
                    Number((cy + (Number(pt[1]) - cy) * s).toFixed(7)),
                ]);
            });
            this.rebuildThreeLots();
            this.bulkNotice = `Đã co giãn ${targets.length} lô theo tỉ lệ ${pct}%. Nhấn "Lưu cấu hình Studio 3D" để lưu.`;
        },

        deleteSelectedLots() {
            const targets = this.selectedLots();
            if (!targets.length) return;
            if (!confirm(`Xóa ${targets.length} khối 3D đã chọn?`)) return;
            const set = new Set(this.selectedLotIds);
            this.uiSettings.lots_3d = this.uiSettings.lots_3d.filter(l => !set.has(this.lotKey(l)));
            this.selectedLotIds = [];
            this.activeLotIndex = null;
            this.rebuildThreeLots();
            this.bulkNotice = `Đã xóa ${targets.length} lô. Nhấn "Lưu cấu hình Studio 3D" để lưu.`;
        },

        finishDrawZone() {
            if (this.drawPoints.length < 3) return;
            this.zones.push({ id: 'zone-' + Date.now(), name: 'Phân khu ' + (this.zones.length + 1), color: '#f59e0b', subtitle: '', area: '', units_count: '', price_range: '', description: '', coordinates: [...this.drawPoints] });
            this.cancelDraw();
            this.syncZonesLayer();
        },

        syncZonesLayer() {
            if (!engine.map) return;
            const fc = {
                type: 'FeatureCollection',
                features: this.zones.filter(z => z.coordinates?.length >= 3).map(z => ({
                    type: 'Feature',
                    properties: { color: z.color || '#f59e0b' },
                    geometry: { type: 'Polygon', coordinates: [[...z.coordinates, z.coordinates[0]]] },
                })),
            };
            if (engine.map.getSource('adm-zones-src')) { engine.map.getSource('adm-zones-src').setData(fc); return; }
            engine.map.addSource('adm-zones-src', { type: 'geojson', data: fc });
            engine.map.addLayer({ id: 'adm-zones-fill', type: 'fill', source: 'adm-zones-src', paint: { 'fill-color': ['get', 'color'], 'fill-opacity': 0.25 } });
            engine.map.addLayer({ id: 'adm-zones-line', type: 'line', source: 'adm-zones-src', paint: { 'line-color': ['get', 'color'], 'line-width': 2 } });
        },

        setCenterTo(target) {
            if (!engine.map) return;
            const c = engine.map.getCenter();
            target.lng = Number(c.lng.toFixed(6));
            target.lat = Number(c.lat.toFixed(6));
        },
        addPoi() {
            const c = engine.map ? engine.map.getCenter() : { lng: this.form.longitude, lat: this.form.latitude };
            this.uiSettings.pois.push({ name: 'TIỆN ÍCH', lng: Number(c.lng.toFixed(6)), lat: Number(c.lat.toFixed(6)), color: '#b91c1c' });
        },
        addTourStepFromCamera() {
            const c = engine.map ? engine.map.getCenter() : { lng: this.form.longitude, lat: this.form.latitude };
            this.uiSettings.tour_steps.push({
                title: 'Bước ' + (this.uiSettings.tour_steps.length + 1),
                desc: '',
                lng: Number(c.lng.toFixed(6)),
                lat: Number(c.lat.toFixed(6)),
                zoom: engine.map ? Number(engine.map.getZoom().toFixed(2)) : this.form.default_zoom,
                pitch: engine.map ? Math.round(engine.map.getPitch()) : this.form.default_pitch,
                bearing: engine.map ? Math.round(engine.map.getBearing()) : this.form.default_bearing,
            });
        },
    };
}
</script>
@endpush
