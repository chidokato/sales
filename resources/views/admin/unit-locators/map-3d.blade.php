@extends('layouts.admin')

@section('title', 'Bản đồ 3D - ' . ($project->name ?? 'Dự án BĐS'))
@section('page-title', 'Bản đồ 3D: ' . ($project->name ?? 'Dự án'))

@section('header-actions')
    <a
        href="{{ route('admin.map-3d.index') }}"
        class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition"
    >
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Danh sách dự án</span>
    </a>

    <a
        href="{{ route('home', ['project_id' => $project->id, 'menu' => 'map3d']) }}"
        target="_blank"
        class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition"
    >
        <i class="fa-solid fa-up-right-from-square text-xs"></i>
        <span>Xem ngoài Frontend</span>
    </a>
@endsection

@push('styles')
<link href="https://api.mapbox.com/mapbox-gl-js/v3.3.0/mapbox-gl.css" rel="stylesheet">
@endpush

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4" x-data="adminMap3dEditor()" x-init="init()">
    <!-- Left Panel: Controls -->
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
            action="{{ route('admin.map-3d.update', $project->id) }}"
            method="POST"
            enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-4"
        >
            @csrf

            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Thông số Bản đồ Dự án</h3>
                    <p class="text-[11px] text-slate-400">Kéo thanh trượt để căn chỉnh trực tiếp trên bản đồ</p>
                </div>
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span class="text-xs font-semibold text-slate-700">Hiển thị</span>
                </label>
            </div>

            <!-- Chọn loại dự án: 1 tòa nhà (3D) hoặc Quần thể (Ảnh từ trên cao) -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Loại hiển thị trên bản đồ</label>
                <input type="hidden" name="map_type" :value="form.map_type">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="setMapType('3d_model')"
                        :class="form.map_type === '3d_model' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                        class="px-2.5 py-2 rounded-xl border text-left transition"
                    >
                        <div class="flex items-center gap-1.5 text-xs font-bold">
                            <i class="fa-solid fa-building"></i>
                            <span>Tòa nhà 3D</span>
                        </div>
                        <p class="text-[10px] opacity-80 mt-0.5">File mô hình .glb/.gltf</p>
                    </button>
                    <button
                        type="button"
                        @click="setMapType('aerial_image')"
                        :class="form.map_type === 'aerial_image' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                        class="px-2.5 py-2 rounded-xl border text-left transition"
                    >
                        <div class="flex items-center gap-1.5 text-xs font-bold">
                            <i class="fa-solid fa-layer-group"></i>
                            <span>Quần thể (Ảnh)</span>
                        </div>
                        <p class="text-[10px] opacity-80 mt-0.5">Ảnh chụp từ trên cao</p>
                    </button>
                </div>
            </div>

            <!-- Upload GLB (Chế độ 1 tòa nhà 3D) -->
            <div x-show="form.map_type === '3d_model'" class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">File mô hình 3D (.glb / .gltf)</label>
                <input
                    type="file"
                    name="model_3d_file"
                    accept=".glb,.gltf"
                    @change="onFileSelected($event)"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                >
                <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1">
                    <span class="truncate max-w-[200px]" title="{{ $config->model_3d_path }}">
                        Hiện tại: <strong class="text-slate-700">{{ $config->model_3d_path ?: 'models/sample-tower.glb' }}</strong>
                    </span>
                    <button
                        type="button"
                        @click="useSampleModel()"
                        class="text-indigo-600 hover:text-indigo-700 font-bold whitespace-nowrap"
                    >
                        Dùng mẫu mặc định
                    </button>
                </div>
                <input type="hidden" name="use_sample_model" :value="useSample ? 1 : 0">
            </div>

            <!-- Upload Ảnh tổng thể từ trên cao (Chế độ Quần thể) -->
            <div x-show="form.map_type === 'aerial_image'" x-cloak class="space-y-2">
                <label class="block text-xs font-bold text-slate-700">Ảnh mặt bằng tổng thể (.jpg / .png / .webp)</label>
                <input
                    type="file"
                    name="overlay_image_file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="onOverlaySelected($event)"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100"
                >
                @if($config->overlay_image_path)
                    <p class="text-[11px] text-slate-500 truncate" title="{{ $config->overlay_image_path }}">
                        Hiện tại: <strong class="text-slate-700">{{ $config->overlay_image_path }}</strong>
                    </p>
                @else
                    <p class="text-[11px] text-amber-600">Chưa có ảnh tổng thể — hãy chọn ảnh chụp từ trên cao để ghép lên bản đồ.</p>
                @endif
            </div>

            <!-- Coordinates -->
            <div class="space-y-2 pt-1 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Vị trí GPS tòa nhà</span>
                    <button
                        type="button"
                        @click="pickMode = !pickMode"
                        :class="pickMode ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition inline-flex items-center gap-1"
                    >
                        <i class="fa-solid fa-crosshairs"></i>
                        <span x-text="pickMode ? 'Đang chọn trên bản đồ...' : 'Click bản đồ để đặt'"></span>
                    </button>
                </div>

                <!-- Search Location -->
                <div class="flex gap-1.5">
                    <input
                        type="text"
                        x-model="searchQuery"
                        @keydown.enter.prevent="searchLocation()"
                        placeholder="Tìm địa chỉ (vd: The Win City, Long An)..."
                        class="flex-1 rounded-lg border-slate-200 text-xs"
                    >
                    <button
                        type="button"
                        @click="searchLocation()"
                        class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold"
                        title="Tìm & bay tới vị trí"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Kinh độ (Lng)</label>
                        <input type="number" step="0.000001" name="longitude" x-model.number="form.longitude" @input="syncModelTransform()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Vĩ độ (Lat)</label>
                        <input type="number" step="0.000001" name="latitude" x-model.number="form.latitude" @input="syncModelTransform()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                </div>

                <div x-show="form.map_type === '3d_model'">
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Độ cao (Altitude - mét)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="form.altitude + 'm'"></span>
                    </div>
                    <input type="range" min="-50" max="200" step="0.5" name="altitude" x-model.number="form.altitude" @input="syncModelTransform()" class="w-full accent-blue-600">
                </div>
            </div>

            <!-- Rotation & Scale (3D Model) -->
            <div x-show="form.map_type === '3d_model'" class="space-y-2.5 pt-1 border-t border-slate-100">
                <span class="block text-xs font-bold text-slate-700">Xoay & Tỷ lệ mô hình</span>

                <div>
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Góc xoay Z (Khớp mặt đường)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="form.rotation_z + '°'"></span>
                    </div>
                    <input type="range" min="-180" max="180" step="1" :name="form.map_type === '3d_model' ? 'rotation_z' : null" x-model.number="form.rotation_z" @input="syncModelTransform()" class="w-full accent-indigo-600">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Xoay X (°)</label>
                        <input type="number" step="1" name="rotation_x" x-model.number="form.rotation_x" @input="syncModelTransform()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Xoay Y (°)</label>
                        <input type="number" step="1" name="rotation_y" x-model.number="form.rotation_y" @input="syncModelTransform()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Tỷ lệ (Scale)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="form.scale + 'x'"></span>
                    </div>
                    <input type="range" min="0.1" max="5" step="0.05" name="scale" x-model.number="form.scale" @input="syncModelTransform()" class="w-full accent-emerald-600">
                </div>
            </div>

            <!-- Căn chỉnh Ảnh tổng thể (Quần thể) -->
            <div x-show="form.map_type === 'aerial_image'" x-cloak class="space-y-2.5 pt-1 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700">Kích thước & Căn chỉnh ảnh</span>
                    <label class="inline-flex items-center gap-1 cursor-pointer text-[11px] text-slate-600">
                        <input type="checkbox" x-model="lockAspect" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Khóa tỷ lệ</span>
                    </label>
                </div>

                <div>
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Chiều rộng thực tế (mét)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="form.overlay_width_m + 'm'"></span>
                    </div>
                    <input type="range" min="50" max="5000" step="10" x-model.number="form.overlay_width_m" @input="onOverlayWidthChange()" class="w-full accent-emerald-600">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Rộng (m)</label>
                        <input type="number" min="10" max="20000" step="any" name="overlay_width_m" x-model.number="form.overlay_width_m" @input="onOverlayWidthChange()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500">Cao (m)</label>
                        <input type="number" min="10" max="20000" step="any" name="overlay_height_m" x-model.number="form.overlay_height_m" @input="syncOverlayLayer()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Góc xoay ảnh (Khớp đường/sông)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="form.rotation_z + '°'"></span>
                    </div>
                    <input type="range" min="-180" max="180" step="0.5" :name="form.map_type === 'aerial_image' ? 'rotation_z' : null" x-model.number="form.rotation_z" @input="syncOverlayLayer()" class="w-full accent-indigo-600">
                </div>

                <div>
                    <div class="flex justify-between text-[11px]">
                        <label class="font-semibold text-slate-500">Độ mờ ảnh (để soi nền bản đồ)</label>
                        <span class="font-mono font-bold text-slate-700" x-text="Math.round(form.overlay_opacity * 100) + '%'"></span>
                    </div>
                    <input type="range" min="0.1" max="1" step="0.05" name="overlay_opacity" x-model.number="form.overlay_opacity" @input="syncOverlayOpacity()" class="w-full accent-blue-600">
                </div>
            </div>

            <!-- Ẩn khối nhà xám OSM -->
            <div class="pt-1 border-t border-slate-100">
                <div class="flex justify-between text-[11px]">
                    <label class="font-semibold text-slate-500">Ẩn khối nhà xám OSM bán kính (m)</label>
                    <span class="font-mono font-bold text-slate-700" x-text="form.exclude_osm_radius + 'm'"></span>
                </div>
                <input type="range" min="0" :max="form.map_type === 'aerial_image' ? 2000 : 200" step="10" name="exclude_osm_radius" x-model.number="form.exclude_osm_radius" @input="updateBuildingFilter()" class="w-full accent-slate-600">
            </div>

            <!-- Camera Defaults -->
            <div class="space-y-2 pt-1 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-700">Góc nhìn mặc định</span>
                        <p class="text-[10px] text-slate-400">Tự động cập nhật khi bạn zoom/xoay bản đồ</p>
                    </div>
                    <button type="button" @click="captureCamera()" class="text-[11px] font-bold text-blue-600 hover:text-blue-700">
                        <i class="fa-solid fa-camera mr-1"></i>Lấy góc đang xem
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500">Zoom</label>
                        <input type="number" step="any" min="1" max="22" name="default_zoom" x-model.number="form.default_zoom" @input="applyCameraFromInputs()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500">Pitch (°)</label>
                        <input type="number" step="any" min="0" max="85" name="default_pitch" x-model.number="form.default_pitch" @input="applyCameraFromInputs()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500">Bearing (°)</label>
                        <input type="number" step="any" min="-180" max="180" name="default_bearing" x-model.number="form.default_bearing" @input="applyCameraFromInputs()" class="mt-0.5 w-full rounded-lg border-slate-200 text-xs font-mono">
                    </div>
                </div>
            </div>

            <!-- Vùng Phân khu tương tác (Hover sáng lên & Click mở Popup) -->
            <div class="space-y-2 pt-2 border-t border-slate-100">
                <input type="hidden" name="zones" :value="JSON.stringify(zones)">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-700">Phân khu tương tác (<span x-text="zones.length"></span>)</span>
                        <p class="text-[10px] text-slate-400">Vẽ vùng để khách di chuột sáng lên &amp; bấm xem popup</p>
                    </div>
                    <button
                        type="button"
                        x-show="!drawingZone"
                        @click="startDrawingZone()"
                        class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold transition inline-flex items-center gap-1"
                    >
                        <i class="fa-solid fa-draw-polygon"></i>
                        <span>Vẽ phân khu</span>
                    </button>
                </div>

                <!-- Thanh điều khiển khi đang vẽ -->
                <div x-show="drawingZone" x-cloak class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 space-y-2">
                    <p class="text-[11px] text-amber-800 font-semibold">
                        Click từng điểm bao quanh phân khu trên bản đồ (<span x-text="drawingPoints.length"></span> điểm).
                    </p>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="finishDrawingZone()" :disabled="drawingPoints.length < 3" :class="drawingPoints.length < 3 ? 'opacity-50 cursor-not-allowed' : ''" class="flex-1 py-1.5 px-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">
                            <i class="fa-solid fa-check mr-1"></i>Hoàn thành
                        </button>
                        <button type="button" @click="undoDrawingPoint()" :disabled="drawingPoints.length === 0" class="py-1.5 px-2 rounded-lg bg-white border border-slate-200 text-slate-700 text-[11px] font-bold hover:bg-slate-50">
                            Hoàn tác
                        </button>
                        <button type="button" @click="cancelDrawingZone()" class="py-1.5 px-2 rounded-lg bg-rose-50 text-rose-600 text-[11px] font-bold hover:bg-rose-100">
                            Hủy
                        </button>
                    </div>
                </div>

                <!-- Danh sách phân khu đã vẽ -->
                <div x-show="zones.length > 0" x-cloak class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                    <template x-for="(z, idx) in zones" :key="z.id">
                        <div
                            @click="selectZone(idx)"
                            :class="activeZoneIndex === idx ? 'bg-blue-50 border-blue-400' : 'bg-slate-50 border-slate-200 hover:bg-slate-100'"
                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg border cursor-pointer transition"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-3 h-3 rounded-full shrink-0 border border-white shadow-xs" :style="'background:' + (z.color || '#f59e0b')"></span>
                                <span class="text-xs font-bold text-slate-700 truncate" x-text="z.name || ('Phân khu ' + (idx + 1))"></span>
                            </div>
                            <button type="button" @click.stop="deleteZone(idx)" class="text-slate-400 hover:text-rose-600 p-1" title="Xóa phân khu">
                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Form chỉnh sửa phân khu đang chọn -->
                <template x-if="activeZoneIndex !== null && zones[activeZoneIndex]">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <input type="text" x-model="zones[activeZoneIndex].name" @input="syncAdminZonesLayer()" placeholder="Tên phân khu (vd: PK Hưng Thịnh)" class="flex-1 rounded-lg border-slate-200 text-xs font-bold">
                            <input type="color" x-model="zones[activeZoneIndex].color" @input="syncAdminZonesLayer()" class="w-8 h-8 rounded-lg border border-slate-200 cursor-pointer p-0.5 bg-white" title="Màu nổi bật">
                        </div>
                        <input type="text" x-model="zones[activeZoneIndex].subtitle" placeholder="Tiêu đề phụ (vd: Liền kề &amp; Shophouse)" class="w-full rounded-lg border-slate-200 text-xs">
                        <div class="grid grid-cols-3 gap-1.5">
                            <input type="text" x-model="zones[activeZoneIndex].area" placeholder="Quy mô (12 ha)" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="zones[activeZoneIndex].units_count" placeholder="Số căn (240)" class="rounded-lg border-slate-200 text-[11px]">
                            <input type="text" x-model="zones[activeZoneIndex].price_range" placeholder="Giá (Từ 6 tỷ)" class="rounded-lg border-slate-200 text-[11px]">
                        </div>
                        <textarea rows="2" x-model="zones[activeZoneIndex].description" placeholder="Mô tả chi tiết phân khu hiển thị trong Popup..." class="w-full rounded-lg border-slate-200 text-xs"></textarea>
                    </div>
                </template>
            </div>

            <button
                type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition flex items-center justify-center gap-2"
            >
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Lưu cấu hình Bản đồ 3D</span>
            </button>
        </form>
    </div>

    <!-- Right Panel: Live Mapbox + Threebox Preview -->
    <div class="lg:col-span-8">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden relative" style="height: 76vh; min-height: 540px;">
            <template x-if="!mapboxToken">
                <div class="absolute inset-0 z-20 bg-slate-900/90 flex items-center justify-center p-6 text-center">
                    <div class="max-w-md bg-white rounded-2xl p-5 space-y-3 shadow-xl">
                        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto">
                            <i class="fa-solid fa-key"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-800">Chưa cấu hình MAPBOX_ACCESS_TOKEN</h4>
                        <p class="text-xs text-slate-500">
                            Thêm <code class="px-1.5 py-0.5 bg-slate-100 rounded text-slate-700">MAPBOX_ACCESS_TOKEN=pk.xxx</code> vào file <code class="px-1.5 py-0.5 bg-slate-100 rounded text-slate-700">.env</code> hoặc dán tạm token bên dưới để xem trước bản đồ 3D:
                        </p>
                        <div class="flex gap-2">
                            <input type="text" x-model="tempToken" placeholder="pk.eyJ1Ijoi..." class="flex-1 rounded-xl border-slate-200 text-xs font-mono">
                            <button type="button" @click="applyTempToken()" class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">Áp dụng</button>
                        </div>
                    </div>
                </div>
            </template>

            <div id="admin-map-3d" class="w-full h-full"></div>

            <div class="absolute bottom-3 left-3 z-10 bg-white/90 backdrop-blur px-3 py-1.5 rounded-xl border border-slate-200 text-[11px] text-slate-600 font-medium shadow-sm">
                Giữ <kbd class="px-1 py-0.5 bg-slate-100 rounded border">Ctrl</kbd> + kéo chuột để xoay & nghiêng bản đồ 3D
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://api.mapbox.com/mapbox-gl-js/v3.3.0/mapbox-gl.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/build/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/GLTFLoader.js"></script>
<script>
function adminMap3dEditor() {
    // Lưu các đối tượng Mapbox/Three.js ngoài Alpine Proxy để tránh lỗi WebGL/Three.js
    const engine = {
        map: null,
        camera: null,
        scene: null,
        renderer: null,
        buildingGroup: null,
        marker: null,
    };

    return {
        mapboxToken: @json($mapboxToken),
        tempToken: '',
        sampleModelUrl: @json($sampleModelUrl),
        currentModelUrl: @json($config->model_url ?: $sampleModelUrl),
        currentOverlayUrl: @json($config->overlay_image_url),
        overlayAspect: {{ ($config->overlay_width_m && $config->overlay_height_m) ? round((float)$config->overlay_height_m / (float)$config->overlay_width_m, 4) : 0.75 }},
        lockAspect: true,
        useSample: false,
        pickMode: false,
        searchQuery: '',
        zones: @json($config->zones ?? []),
        activeZoneIndex: null,
        drawingZone: false,
        drawingPoints: [],
        form: {
            map_type: @json($config->map_type ?? '3d_model'),
            longitude: {{ (float) $config->longitude }},
            latitude: {{ (float) $config->latitude }},
            altitude: {{ (float) $config->altitude }},
            rotation_x: {{ (float) $config->rotation_x }},
            rotation_y: {{ (float) $config->rotation_y }},
            rotation_z: {{ (float) $config->rotation_z }},
            scale: {{ (float) $config->scale }},
            default_zoom: {{ (float) $config->default_zoom }},
            default_pitch: {{ (float) $config->default_pitch }},
            default_bearing: {{ (float) $config->default_bearing }},
            overlay_width_m: {{ (float) ($config->overlay_width_m ?? 800) }},
            overlay_height_m: {{ (float) ($config->overlay_height_m ?? 600) }},
            overlay_opacity: {{ (float) ($config->overlay_opacity ?? 0.90) }},
            exclude_osm_radius: {{ (float) ($config->exclude_osm_bbox['radius_m'] ?? 45) }},
            is_active: {{ $config->is_active ? 'true' : 'false' }},
        },
        init() {
            if (!this.mapboxToken) {
                const saved = localStorage.getItem('idc_mapbox_token_preview');
                if (saved) {
                    this.mapboxToken = saved;
                    this.persistTokenToServer(saved);
                }
            }
            if (this.mapboxToken) {
                this.$nextTick(() => this.initMap());
            }
        },
        async persistTokenToServer(token) {
            try {
                await fetch(@json(route('admin.settings.mapbox-token')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ mapbox_token: token })
                });
            } catch (e) {
                console.warn('Could not persist Mapbox token:', e);
            }
        },
        async applyTempToken() {
            const token = this.tempToken.trim();
            if (!token) return;
            this.mapboxToken = token;
            localStorage.setItem('idc_mapbox_token_preview', token);
            await this.persistTokenToServer(token);
            this.$nextTick(() => this.initMap());
        },
        setMapType(type) {
            this.form.map_type = type;
            this.syncOverlayLayer();
            if (engine.map) engine.map.triggerRepaint();
        },
        onFileSelected(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.useSample = false;
            const blobUrl = URL.createObjectURL(file);
            this.currentModelUrl = blobUrl;
            this.reloadModel();
        },
        onOverlaySelected(event) {
            const file = event.target.files[0];
            if (!file) return;
            const blobUrl = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                if (img.naturalWidth > 0 && img.naturalHeight > 0) {
                    this.overlayAspect = img.naturalHeight / img.naturalWidth;
                    if (this.lockAspect) {
                        this.form.overlay_height_m = Math.round(Number(this.form.overlay_width_m || 800) * this.overlayAspect);
                    }
                }
                this.currentOverlayUrl = blobUrl;
                this.syncOverlayLayer(true);
            };
            img.src = blobUrl;
        },
        onOverlayWidthChange() {
            if (this.lockAspect && this.overlayAspect > 0) {
                this.form.overlay_height_m = Math.round(Number(this.form.overlay_width_m || 800) * this.overlayAspect);
            }
            this.syncOverlayLayer();
        },
        computeOverlayCoords() {
            const lng = Number(this.form.longitude) || 105.7885;
            const lat = Number(this.form.latitude) || 20.9965;
            const w = Math.max(10, Number(this.form.overlay_width_m) || 800);
            const h = Math.max(10, Number(this.form.overlay_height_m) || Math.round(w * (this.overlayAspect || 0.75)));
            const angleDeg = Number(this.form.rotation_z) || 0;

            const metersPerDegLat = 111320;
            const metersPerDegLng = 111320 * Math.max(Math.cos(lat * Math.PI / 180), 0.1);
            const hw = w / 2;
            const hh = h / 2;
            const theta = -angleDeg * Math.PI / 180;
            const cosT = Math.cos(theta);
            const sinT = Math.sin(theta);

            const corners = [
                [-hw, hh],   // top-left
                [hw, hh],    // top-right
                [hw, -hh],   // bottom-right
                [-hw, -hh],  // bottom-left
            ];
            return corners.map(([dx, dy]) => {
                const rx = dx * cosT - dy * sinT;
                const ry = dx * sinT + dy * cosT;
                return [
                    lng + rx / metersPerDegLng,
                    lat + ry / metersPerDegLat,
                ];
            });
        },
        syncOverlayLayer(forceImageReload = false, fromStyleLoad = false) {
            if (!engine.map) return;
            if (!fromStyleLoad && !engine.map.isStyleLoaded()) {
                engine.map.once('style.load', () => this.syncOverlayLayer(forceImageReload, true));
                return;
            }
            const sourceId = 'masterplan-overlay';
            const layerId = 'masterplan-overlay-layer';

            if (this.form.map_type !== 'aerial_image' || !this.currentOverlayUrl) {
                if (engine.map.getLayer(layerId)) engine.map.removeLayer(layerId);
                if (engine.map.getSource(sourceId)) engine.map.removeSource(sourceId);
                return;
            }

            const coords = this.computeOverlayCoords();
            const existingSource = engine.map.getSource(sourceId);
            if (existingSource) {
                if (forceImageReload) {
                    existingSource.updateImage({ url: this.currentOverlayUrl, coordinates: coords });
                } else {
                    existingSource.setCoordinates(coords);
                }
                this.syncOverlayOpacity();
            } else {
                engine.map.addSource(sourceId, {
                    type: 'image',
                    url: this.currentOverlayUrl,
                    coordinates: coords
                });
                const beforeId = engine.map.getLayer('3d-buildings-gray') ? '3d-buildings-gray' : undefined;
                engine.map.addLayer({
                    id: layerId,
                    type: 'raster',
                    source: sourceId,
                    paint: {
                        'raster-opacity': Number(this.form.overlay_opacity) || 0.9,
                        'raster-fade-duration': 0
                    }
                }, beforeId);
            }
        },
        syncOverlayOpacity() {
            if (!engine.map || !engine.map.getLayer('masterplan-overlay-layer')) return;
            engine.map.setPaintProperty('masterplan-overlay-layer', 'raster-opacity', Number(this.form.overlay_opacity) || 0.9);
        },
        useSampleModel() {
            this.useSample = true;
            this.currentModelUrl = this.sampleModelUrl;
            this.reloadModel();
        },
        initMap() {
            if (engine.map) return;
            mapboxgl.accessToken = this.mapboxToken;

            engine.map = new mapboxgl.Map({
                container: 'admin-map-3d',
                style: 'mapbox://styles/mapbox/streets-v12',
                center: [this.form.longitude, this.form.latitude],
                zoom: this.form.default_zoom,
                pitch: this.form.default_pitch,
                bearing: this.form.default_bearing,
                antialias: true
            });

            engine.map.addControl(new mapboxgl.NavigationControl(), 'top-right');

            // Ghim vị trí (kéo thả trực tiếp trên bản đồ)
            engine.marker = new mapboxgl.Marker({ color: '#ef4444', draggable: true })
                .setLngLat([this.form.longitude, this.form.latitude])
                .addTo(engine.map);

            engine.marker.on('dragend', () => {
                const lngLat = engine.marker.getLngLat();
                this.form.longitude = Number(lngLat.lng.toFixed(6));
                this.form.latitude = Number(lngLat.lat.toFixed(6));
                this.syncModelTransform();
                this.updateBuildingFilter();
            });

            engine.map.on('click', (e) => {
                if (this.drawingZone) {
                    this.drawingPoints.push([Number(e.lngLat.lng.toFixed(6)), Number(e.lngLat.lat.toFixed(6))]);
                    this.syncDrawingLayer();
                    return;
                }
                if (!this.pickMode) return;
                this.form.longitude = Number(e.lngLat.lng.toFixed(6));
                this.form.latitude = Number(e.lngLat.lat.toFixed(6));
                this.pickMode = false;
                this.syncModelTransform();
                this.updateBuildingFilter();
            });

            engine.map.on('style.load', () => {
                try {
                    engine.map.addLayer({
                        id: '3d-buildings-gray',
                        source: 'composite',
                        'source-layer': 'building',
                        filter: ['==', 'extrude', 'true'],
                        type: 'fill-extrusion',
                        minzoom: 14,
                        paint: {
                            'fill-extrusion-color': '#d6d9de',
                            'fill-extrusion-height': ['get', 'height'],
                            'fill-extrusion-base': ['get', 'min_height'],
                            'fill-extrusion-opacity': 0.85
                        }
                    });
                } catch (e) {
                    console.warn('3d-buildings-gray layer warning:', e);
                }

                const self = this;
                const customLayer = {
                    id: 'custom-3d-building',
                    type: 'custom',
                    renderingMode: '3d',
                    onAdd: function (map, gl) {
                        engine.camera = new THREE.Camera();
                        engine.scene = new THREE.Scene();

                        const hemiLight = new THREE.HemisphereLight(0xffffff, 0x444444, 1.2);
                        hemiLight.position.set(0, 200, 0);
                        engine.scene.add(hemiLight);

                        const dirLight1 = new THREE.DirectionalLight(0xffffff, 1.0);
                        dirLight1.position.set(80, 140, 100);
                        engine.scene.add(dirLight1);

                        const dirLight2 = new THREE.DirectionalLight(0xdbeafe, 0.5);
                        dirLight2.position.set(-80, 60, -80);
                        engine.scene.add(dirLight2);

                        engine.buildingGroup = new THREE.Group();
                        engine.scene.add(engine.buildingGroup);

                        engine.renderer = new THREE.WebGLRenderer({
                            canvas: map.getCanvas(),
                            context: gl,
                            antialias: true
                        });
                        engine.renderer.autoClear = false;
                        engine.renderer.outputEncoding = THREE.sRGBEncoding;

                        self.loadModel();
                    },
                    render: function (gl, matrix) {
                        if (self.form.map_type !== '3d_model') return;
                        if (!engine.renderer || !engine.scene || !engine.camera) return;

                        const lng = Number(self.form.longitude) || 105.7885;
                        const lat = Number(self.form.latitude) || 20.9965;
                        const alt = Number(self.form.altitude) || 0;
                        const mercator = mapboxgl.MercatorCoordinate.fromLngLat([lng, lat], alt);
                        const baseScale = mercator.meterInMercatorCoordinateUnits();
                        const userScale = Number(self.form.scale) || 1;
                        const s = baseScale * userScale;

                        const rad = Math.PI / 180;
                        const rotX = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(1, 0, 0), (Number(self.form.rotation_x) || 0) * rad);
                        const rotY = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(0, 1, 0), (Number(self.form.rotation_y) || 0) * rad);
                        const rotZ = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(0, 0, 1), (Number(self.form.rotation_z) || 0) * rad);

                        const m = new THREE.Matrix4().fromArray(matrix);
                        const l = new THREE.Matrix4()
                            .makeTranslation(mercator.x, mercator.y, mercator.z)
                            .scale(new THREE.Vector3(s, -s, s))
                            .multiply(rotZ)
                            .multiply(rotX)
                            .multiply(rotY);

                        engine.camera.projectionMatrix = m.multiply(l);
                        engine.renderer.resetState();
                        engine.renderer.render(engine.scene, engine.camera);
                        engine.map.triggerRepaint();
                    }
                };

                engine.map.addLayer(customLayer);
                this.syncOverlayLayer(false, true);
                this.syncAdminZonesLayer(true);
            });

            engine.map.on('moveend', () => {
                if (this._syncingFromInput) {
                    this._syncingFromInput = false;
                    return;
                }
                this.captureCamera();
            });
        },
        buildExclusionFilter() {
            return ['==', 'extrude', 'true'];
        },
        updateBuildingFilter() {
            if (!engine.map || !engine.map.getLayer('3d-buildings-gray')) return;
            engine.map.setFilter('3d-buildings-gray', this.buildExclusionFilter());
        },
        loadModel() {
            if (!engine.buildingGroup || !this.currentModelUrl) return;
            const loader = new THREE.GLTFLoader();
            loader.load(
                this.currentModelUrl,
                (gltf) => {
                    gltf.scene.traverse((child) => {
                        if (child.isMesh && child.material) {
                            child.material.side = THREE.DoubleSide;
                        }
                    });
                    while (engine.buildingGroup.children.length > 0) {
                        engine.buildingGroup.remove(engine.buildingGroup.children[0]);
                    }
                    engine.buildingGroup.add(gltf.scene);
                    if (engine.map) engine.map.triggerRepaint();
                },
                undefined,
                (error) => {
                    console.error('Lỗi tải mô hình 3D (.glb):', error);
                }
            );
        },
        reloadModel() {
            this.loadModel();
        },
        syncModelTransform() {
            const lng = Number(this.form.longitude);
            const lat = Number(this.form.latitude);
            if (engine.marker && !isNaN(lng) && !isNaN(lat)) {
                engine.marker.setLngLat([lng, lat]);
            }
            if (this.form.map_type === 'aerial_image') {
                this.syncOverlayLayer();
            }
            if (engine.map) {
                engine.map.triggerRepaint();
            }
        },
        captureCamera() {
            if (!engine.map) return;
            this.form.default_zoom = Number(engine.map.getZoom().toFixed(2));
            this.form.default_pitch = Math.round(engine.map.getPitch());
            this.form.default_bearing = Math.round(engine.map.getBearing());
        },
        applyCameraFromInputs() {
            if (!engine.map) return;
            const zoom = Number(this.form.default_zoom);
            const pitch = Number(this.form.default_pitch);
            const bearing = Number(this.form.default_bearing);
            if (isNaN(zoom) || isNaN(pitch) || isNaN(bearing)) return;
            this._syncingFromInput = true;
            engine.map.easeTo({ zoom, pitch, bearing, duration: 250 });
        },
        startDrawingZone() {
            this.pickMode = false;
            this.drawingZone = true;
            this.drawingPoints = [];
            if (engine.map) engine.map.getCanvas().style.cursor = 'crosshair';
            this.syncDrawingLayer();
        },
        undoDrawingPoint() {
            this.drawingPoints.pop();
            this.syncDrawingLayer();
        },
        cancelDrawingZone() {
            this.drawingZone = false;
            this.drawingPoints = [];
            if (engine.map) engine.map.getCanvas().style.cursor = '';
            this.syncDrawingLayer();
        },
        finishDrawingZone() {
            if (this.drawingPoints.length < 3) return;
            const palette = ['#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6', '#ec4899'];
            const nextColor = palette[this.zones.length % palette.length];
            this.zones.push({
                id: 'zone-' + Date.now(),
                name: 'Phân khu ' + (this.zones.length + 1),
                color: nextColor,
                subtitle: '',
                area: '',
                units_count: '',
                price_range: '',
                description: '',
                coordinates: [...this.drawingPoints],
            });
            this.activeZoneIndex = this.zones.length - 1;
            this.cancelDrawingZone();
            this.syncAdminZonesLayer();
        },
        selectZone(idx) {
            this.activeZoneIndex = idx;
            this.syncAdminZonesLayer();
        },
        deleteZone(idx) {
            this.zones.splice(idx, 1);
            if (this.activeZoneIndex === idx) this.activeZoneIndex = null;
            else if (this.activeZoneIndex > idx) this.activeZoneIndex--;
            this.syncAdminZonesLayer();
        },
        syncDrawingLayer() {
            if (!engine.map || !engine.map.isStyleLoaded()) return;
            const srcId = 'admin-zone-draw-source';
            const features = [];
            if (this.drawingPoints.length >= 2) {
                const lineCoords = [...this.drawingPoints];
                if (this.drawingPoints.length >= 3) lineCoords.push(this.drawingPoints[0]);
                features.push({ type: 'Feature', geometry: { type: 'LineString', coordinates: lineCoords } });
            }
            this.drawingPoints.forEach(pt => {
                features.push({ type: 'Feature', geometry: { type: 'Point', coordinates: pt } });
            });
            const fc = { type: 'FeatureCollection', features };
            if (engine.map.getSource(srcId)) {
                engine.map.getSource(srcId).setData(fc);
            } else {
                engine.map.addSource(srcId, { type: 'geojson', data: fc });
                engine.map.addLayer({
                    id: 'admin-zone-draw-line',
                    type: 'line',
                    source: srcId,
                    filter: ['==', '$type', 'LineString'],
                    paint: { 'line-color': '#f59e0b', 'line-width': 2.5, 'line-dasharray': [2, 2] }
                });
                engine.map.addLayer({
                    id: 'admin-zone-draw-pts',
                    type: 'circle',
                    source: srcId,
                    filter: ['==', '$type', 'Point'],
                    paint: { 'circle-radius': 5, 'circle-color': '#ffffff', 'circle-stroke-width': 2, 'circle-stroke-color': '#f59e0b' }
                });
            }
        },
        syncAdminZonesLayer(fromStyleLoad = false) {
            if (!engine.map) return;
            if (!fromStyleLoad && !engine.map.isStyleLoaded()) {
                engine.map.once('style.load', () => this.syncAdminZonesLayer(true));
                return;
            }
            const srcId = 'admin-zones-source';
            const features = (this.zones || [])
                .filter(z => Array.isArray(z.coordinates) && z.coordinates.length >= 3)
                .map((z, idx) => {
                    const ring = [...z.coordinates, z.coordinates[0]];
                    return {
                        type: 'Feature',
                        id: idx,
                        properties: {
                            name: z.name || '',
                            color: z.color || '#f59e0b',
                            is_selected: this.activeZoneIndex === idx ? 1 : 0,
                        },
                        geometry: { type: 'Polygon', coordinates: [ring] }
                    };
                });
            const fc = { type: 'FeatureCollection', features };
            if (engine.map.getSource(srcId)) {
                engine.map.getSource(srcId).setData(fc);
            } else {
                engine.map.addSource(srcId, { type: 'geojson', data: fc });
                engine.map.addLayer({
                    id: 'admin-zones-fill',
                    type: 'fill',
                    source: srcId,
                    paint: {
                        'fill-color': ['get', 'color'],
                        'fill-opacity': ['case', ['==', ['get', 'is_selected'], 1], 0.35, 0.18]
                    }
                });
                engine.map.addLayer({
                    id: 'admin-zones-line',
                    type: 'line',
                    source: srcId,
                    paint: {
                        'line-color': ['case', ['==', ['get', 'is_selected'], 1], '#ffffff', ['get', 'color']],
                        'line-width': ['case', ['==', ['get', 'is_selected'], 1], 3, 1.8]
                    }
                });
            }
        },
        async searchLocation() {
            if (!this.searchQuery.trim() || !this.mapboxToken) return;
            try {
                const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(this.searchQuery.trim())}.json?access_token=${encodeURIComponent(this.mapboxToken)}&limit=1&country=vn`;
                const res = await fetch(url);
                const data = await res.json();
                if (data.features && data.features.length > 0) {
                    const [lng, lat] = data.features[0].center;
                    this.form.longitude = Number(lng.toFixed(6));
                    this.form.latitude = Number(lat.toFixed(6));
                    this.syncModelTransform();
                    this.updateBuildingFilter();
                    if (engine.map) {
                        engine.map.flyTo({ center: [lng, lat], zoom: 16.5, duration: 1000 });
                    }
                }
            } catch (err) {
                console.error('Geocode error:', err);
            }
        }
    };
}
</script>
@endpush
