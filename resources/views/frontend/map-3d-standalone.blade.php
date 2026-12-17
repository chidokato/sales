<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $config->ui_settings['brand_name'] ?? $project->name }} — Bản đồ 3D</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet">
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
    <script src="https://unpkg.com/three@0.149.0/build/three.min.js"></script>
    <script src="{{ asset('js/map3d-building-builder.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #e2e8f0;
        }
        [x-cloak] { display: none !important; }
        .maplibregl-ctrl-bottom-right { right: 12px; bottom: 28px; }
        .maplibregl-ctrl-bottom-left { left: 12px; bottom: 28px; }

        /* Zone & POI Markers */
        .k-zl { cursor: pointer; user-select: none; transition: transform 0.16s ease; }
        .k-zl:hover { transform: scale(1.06); }
        .k-zl-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            background: rgba(15, 23, 42, 0.9);
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.03em;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(6px);
            white-space: nowrap;
        }
        .k-zl-dot { width: 8px; height: 8px; border-radius: 9999px; flex-shrink: 0; }
        .k-poi { pointer-events: none; user-select: none; }
        .k-poi-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            background: rgba(185, 28, 28, 0.92);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            border: 1px solid rgba(255, 255, 255, 0.35);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.32);
            white-space: nowrap;
        }
        .k-block-tag {
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.96);
            color: #0f172a;
            font-size: 11px;
            font-weight: 800;
            border: 1.5px solid #2563eb;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.25);
            white-space: nowrap;
            transition: transform 0.15s ease;
        }
        .k-block-tag:hover { transform: scale(1.07); }

        @keyframes shakeX {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .shake-error { animation: shakeX 0.28s ease-in-out 2; }
    </style>
</head>
<body x-data="mapLibre3dApp()" x-init="init()">

    <!-- FULLSCREEN MAPLIBRE CANVAS -->
    <div id="kp3d-map" class="fixed inset-0 w-screen h-screen"></div>

    <!-- TOP BAR (.k-top) -->
    <header class="fixed top-3 left-3 right-3 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="flex flex-wrap items-center gap-2 pointer-events-auto max-w-full">
            <!-- Brand / Project Badge -->
            <div class="flex items-center gap-2.5 px-3.5 py-2 rounded-2xl bg-slate-900/90 text-white backdrop-blur-md border border-white/15 shadow-xl">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-400 to-rose-600 flex items-center justify-center text-white font-black text-xs shrink-0 shadow">
                    3D
                </div>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold tracking-tight truncate max-w-[180px] sm:max-w-[240px]" x-text="brandName"></div>
                    <div class="text-[10px] text-slate-300 font-medium truncate" x-text="subtitleText"></div>
                </div>
                @if($availableMapProjects->count() > 1)
                <select
                    @change="switchProject($event.target.value)"
                    class="ml-1 bg-slate-800 text-white text-[11px] font-bold rounded-lg px-2 py-1 border border-white/15 focus:outline-none cursor-pointer"
                    title="Chuyển sang bản đồ dự án khác"
                >
                    @foreach($availableMapProjects as $mp)
                        <option value="{{ route('frontend.map3d.standalone', $mp->slug) }}" {{ (int)$mp->id === (int)$project->id ? 'selected' : '' }}>
                            {{ $mp->name }}
                        </option>
                    @endforeach
                </select>
                @endif
            </div>

            <!-- Search Box -->
            <div class="relative flex items-center">
                <form
                    @submit.prevent="searchItem()"
                    :class="searchError ? 'shake-error ring-2 ring-rose-500' : 'focus-within:ring-2 focus-within:ring-rose-500'"
                    class="flex items-center bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden transition"
                >
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs pl-3.5 pr-2"></i>
                    <input
                        type="text"
                        x-model="searchQuery"
                        @input="onSearchInput()"
                        @focus="searchDropdownOpen = true"
                        placeholder="Tìm mã lô / căn..."
                        class="w-36 sm:w-52 py-2.5 text-xs font-semibold text-slate-800 bg-transparent focus:outline-none placeholder:text-slate-400"
                    >
                    <button
                        type="button"
                        x-show="searchQuery"
                        @click="searchQuery = ''; searchSuggestions = []; searchError = false"
                        class="px-1.5 text-slate-400 hover:text-slate-600 text-xs"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold transition shrink-0"
                    >
                        Tìm
                    </button>
                </form>

                <!-- Search Suggestions -->
                <div
                    x-show="searchDropdownOpen && searchSuggestions.length > 0"
                    x-cloak
                    @click.outside="searchDropdownOpen = false"
                    class="absolute left-0 top-full mt-1.5 w-72 bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden z-40 max-h-64 overflow-y-auto"
                >
                    <template x-for="item in searchSuggestions" :key="item._uid">
                        <button
                            type="button"
                            @click="selectItem(item); searchDropdownOpen = false"
                            class="w-full px-3.5 py-2.5 text-left hover:bg-slate-50 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2 transition"
                        >
                            <div>
                                <div class="text-xs font-extrabold text-slate-900" x-text="item.code"></div>
                                <div class="text-[10px] text-slate-500">
                                    <span x-text="item.zone_or_block"></span>
                                    <span x-show="item.type" x-text="' · ' + item.type"></span>
                                    <span x-show="item.area" x-text="' · ' + item.area + ' m²'"></span>
                                </div>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                :class="statusBadgeClass(item.status)"
                                x-text="statusLabel(item.status)"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Right: Zalo, Hotline, Chỉ căn -->
        <div class="flex items-center gap-2 pointer-events-auto">
            <a
                x-show="zaloUrl"
                :href="zaloUrl"
                target="_blank"
                rel="noopener"
                class="px-3.5 py-2 rounded-2xl bg-white/95 hover:bg-white text-blue-600 text-xs font-extrabold shadow-xl border border-slate-200/80 transition inline-flex items-center gap-1.5"
            >
                <i class="fa-solid fa-comment-dots"></i>
                <span>Zalo</span>
            </a>
            <a
                x-show="hotline"
                :href="'tel:' + hotline.replace(/\s+/g, '')"
                class="px-3.5 py-2 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-xl transition inline-flex items-center gap-1.5"
            >
                <i class="fa-solid fa-phone"></i>
                <span x-text="hotline"></span>
            </a>
            <a
                href="{{ route('home', ['project_id' => $project->id, 'menu' => 'locator']) }}"
                class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-2xl bg-slate-900/85 hover:bg-slate-900 text-white text-xs font-bold border border-white/15 shadow-xl transition"
            >
                <i class="fa-solid fa-table-cells"></i>
                <span>Chỉ căn</span>
            </a>
        </div>
    </header>

    <!-- 2-ROW FILTER BAR (.k-filter) -->
    <div
        x-show="!selectedItem && !tourActive"
        x-transition.opacity.duration.150ms
        class="fixed top-[62px] left-3 right-16 z-10 flex flex-col gap-1.5 pointer-events-none"
    >
        <!-- Row 1: Zones & Blocks -->
        <div class="flex flex-wrap items-center gap-1.5 pointer-events-auto" x-show="zonesList.length > 0 || blocksList.length > 0">
            <button
                type="button"
                @click="clearFilters()"
                :class="!activeZoneId && !activeBlock ? 'bg-slate-900 text-white border-slate-900' : 'bg-white/90 text-slate-700 border-slate-200 hover:bg-white'"
                class="px-3 py-1.5 rounded-full text-[11px] font-bold border shadow-md backdrop-blur transition"
            >
                Tất cả (<span x-text="allItems.length"></span>)
            </button>

            <template x-for="z in zonesList" :key="z.id">
                <button
                    type="button"
                    @click="focusZone(z)"
                    :class="activeZoneId === z.id ? 'ring-2 ring-white text-white shadow-lg' : 'bg-white/90 text-slate-800 border-slate-200 hover:bg-white'"
                    :style="activeZoneId === z.id ? ('background:' + (z.color || '#f59e0b')) : ''"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold border shadow-md backdrop-blur transition inline-flex items-center gap-1.5"
                >
                    <span class="w-2 h-2 rounded-full" :style="'background:' + (z.color || '#f59e0b')"></span>
                    <span x-text="z.name"></span>
                    <span x-show="z.units_count" class="opacity-75 text-[10px]" x-text="z.units_count"></span>
                </button>
            </template>

            <template x-for="b in blocksList" :key="b.name">
                <button
                    type="button"
                    @click="focusBlock(b.name)"
                    :class="activeBlock === b.name ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white/90 text-slate-700 border-slate-200 hover:bg-white'"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold border shadow-md backdrop-blur transition inline-flex items-center gap-1"
                >
                    <span x-text="'Tòa ' + b.name"></span>
                    <span class="opacity-75 text-[10px]" x-text="b.count"></span>
                </button>
            </template>
        </div>

        <!-- Row 2: Product Types & Status -->
        <div class="flex flex-wrap items-center gap-1.5 pointer-events-auto" x-show="typesList.length > 0">
            <template x-for="t in typesList" :key="t.name">
                <button
                    type="button"
                    @click="activeType = activeType === t.name ? null : t.name"
                    :class="activeType === t.name ? 'bg-rose-600 text-white border-rose-600' : 'bg-white/85 text-slate-700 border-slate-200 hover:bg-white'"
                    class="px-2.5 py-1 rounded-full text-[10px] font-bold border shadow backdrop-blur transition inline-flex items-center gap-1"
                >
                    <span x-text="t.name"></span>
                    <span class="opacity-75" x-text="t.count"></span>
                </button>
            </template>

            <button
                type="button"
                @click="activeStatus = activeStatus === 'available' ? null : 'available'"
                :class="activeStatus === 'available' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white/85 text-emerald-700 border-emerald-200 hover:bg-white'"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold border shadow backdrop-blur transition"
            >
                Còn trống (<span x-text="availableCount"></span>)
            </button>
        </div>
    </div>

    <!-- RIGHT FLOATING TOOLBAR (.k-ctrl) -->
    <div
        :class="selectedItem ? 'right-[395px] hidden md:flex' : 'right-3 flex'"
        class="fixed top-1/2 -translate-y-1/2 z-20 flex-col gap-1.5 transition-all duration-200"
    >
        <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border border-slate-200/80 p-1 flex flex-col gap-1">
            <button type="button" @click="zoomIn()" class="w-9 h-9 rounded-xl hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold transition" title="Phóng to (+)">
                <i class="fa-solid fa-plus"></i>
            </button>
            <button type="button" @click="zoomOut()" class="w-9 h-9 rounded-xl hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold transition" title="Thu nhỏ (-)">
                <i class="fa-solid fa-minus"></i>
            </button>
            <button
                type="button"
                @click="toggleAutoRotate()"
                :class="autoRotating ? 'bg-rose-600 text-white hover:bg-rose-700' : 'hover:bg-slate-100 text-slate-700'"
                class="w-9 h-9 rounded-xl flex items-center justify-center text-sm transition"
                title="Tự động xoay quanh dự án"
            >
                <i class="fa-solid fa-rotate" :class="autoRotating ? 'fa-spin' : ''"></i>
            </button>
            <button
                type="button"
                @click="toggle2D3D()"
                :class="!is3D ? 'bg-slate-900 text-white' : 'hover:bg-slate-100 text-slate-800'"
                class="w-9 h-9 rounded-xl flex items-center justify-center text-[11px] font-extrabold transition"
                x-text="is3D ? '2D' : '3D'"
                title="Chuyển 2D / 3D"
            ></button>
            <button type="button" @click="resetCamera()" class="w-9 h-9 rounded-xl hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm transition" title="Về toàn cảnh">
                <i class="fa-solid fa-house"></i>
            </button>
            <button
                type="button"
                @click="toggleRoofColorMode()"
                :class="colorByType ? 'bg-amber-100 text-amber-700' : 'hover:bg-slate-100 text-slate-600'"
                class="w-9 h-9 rounded-xl flex items-center justify-center text-[10px] font-extrabold transition"
                title="Đổi chế độ màu khối 3D / phân khu"
            >
                Màu
            </button>
            <button
                type="button"
                @click="startTour()"
                class="w-9 h-9 rounded-xl bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs shadow transition"
                title="Xem giới thiệu dự án"
            >
                <i class="fa-solid fa-play"></i>
            </button>
            <button type="button" @click="toggleFullscreen()" class="w-9 h-9 rounded-xl hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm transition" title="Toàn màn hình">
                <i class="fa-solid fa-expand"></i>
            </button>
        </div>
    </div>

    <!-- BOTTOM-LEFT QUICK MODE SWITCHER (3D / 2D MASTERPLAN) -->
    <div
        x-show="(config.plan_2d_image_url || hasPlan2dTiles) && !tourActive"
        class="fixed bottom-9 left-3 z-20 inline-flex items-center bg-white/95 backdrop-blur-md p-1 rounded-2xl shadow-xl border border-slate-200/80 gap-1"
    >
        <button
            type="button"
            @click="if(!is3D) toggle2D3D()"
            :class="is3D ? 'bg-slate-900 text-white shadow' : 'text-slate-700 hover:bg-slate-100'"
            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition"
        >
            Phối cảnh 3D
        </button>
        <button
            type="button"
            @click="if(is3D) toggle2D3D()"
            :class="!is3D ? 'bg-rose-600 text-white shadow' : 'text-slate-700 hover:bg-slate-100'"
            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition"
        >
            Mặt bằng 2D chi tiết
        </button>
    </div>

    <!-- RIGHT DETAIL PANEL (#kp) -->
    <aside
        x-show="selectedItem"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        class="fixed top-16 right-3 bottom-9 w-[calc(100vw-24px)] sm:w-[370px] z-30 bg-white rounded-3xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden"
    >
        <div class="relative shrink-0 bg-slate-900 min-h-[48px]">
            <template x-if="selectedHeroImage">
                <div class="relative h-44 w-full overflow-hidden cursor-pointer group" @click="openLightbox(0)">
                    <img :src="selectedHeroImage" alt="Phối cảnh" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/75 via-transparent to-slate-900/30"></div>
                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-white text-[11px] font-bold">
                        <span class="px-2 py-0.5 rounded-md bg-black/50 backdrop-blur">
                            <i class="fa-regular fa-images mr-1"></i>
                            <span x-text="selectedGallery.length + ' ảnh'"></span>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-black/50 backdrop-blur opacity-85">Phóng to</span>
                    </div>
                </div>
            </template>
            <button
                type="button"
                @click.stop="closeDetailPanel()"
                class="absolute top-3 right-3 z-20 w-8 h-8 rounded-full bg-white/95 hover:bg-white text-slate-800 shadow-lg flex items-center justify-center text-sm font-bold transition"
                title="Đóng"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-4 space-y-4">
            <template x-if="selectedItem">
                <div class="space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold" x-text="selectedItem.type || 'Sản phẩm'"></span>
                            <span x-show="selectedItem.zone_or_block" class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold" x-text="selectedItem.zone_or_block"></span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold" :class="statusBadgeClass(selectedItem.status)" x-text="statusLabel(selectedItem.status)"></span>
                        </div>
                        <h2 class="text-xl font-black text-slate-900 tracking-tight" x-text="selectedItem.code"></h2>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="text-[10px] font-semibold text-slate-400">Diện tích</div>
                            <div class="text-xs font-extrabold text-slate-800 mt-0.5" x-text="selectedItem.area ? (String(selectedItem.area).includes('m²') ? selectedItem.area : (selectedItem.area + ' m²')) : 'Liên hệ'"></div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="text-[10px] font-semibold text-slate-400" x-text="selectedItem.is_lot ? 'Lộ giới / Số tầng' : 'Tầng / Trục'"></div>
                            <div class="text-xs font-extrabold text-slate-800 mt-0.5" x-text="selectedItem.sub_spec || '-'"></div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="text-[10px] font-semibold text-slate-400">Hướng</div>
                            <div class="text-xs font-extrabold text-slate-800 mt-0.5" x-text="selectedItem.direction || 'Đang cập nhật'"></div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-100">
                            <div class="text-[10px] font-semibold text-amber-600">Giá bán</div>
                            <div class="text-xs font-extrabold text-amber-700 mt-0.5" x-text="selectedItem.price || 'Liên hệ'"></div>
                        </div>
                        <div x-show="selectedItem.view" class="col-span-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="text-[10px] font-semibold text-slate-400">Vị trí / Tầm view</div>
                            <div class="text-xs font-bold text-slate-800 mt-0.5" x-text="selectedItem.view"></div>
                        </div>
                    </div>

                    <!-- Gallery -->
                    <div x-show="selectedGallery.length > 0" class="space-y-2">
                        <div class="text-xs font-extrabold text-slate-800">Hình ảnh & Mặt bằng</div>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="(img, idx) in selectedGallery" :key="idx">
                                <button
                                    type="button"
                                    @click="openLightbox(idx)"
                                    class="relative aspect-[4/3] rounded-xl overflow-hidden border border-slate-200 hover:ring-2 hover:ring-rose-500 transition group"
                                >
                                    <img :src="img.url" :alt="img.label" class="w-full h-full object-cover group-hover:scale-105 transition">
                                    <span class="absolute inset-x-0 bottom-0 bg-black/60 text-white text-[9px] font-semibold px-1 py-0.5 truncate" x-text="img.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- CTAs -->
                    <div class="space-y-2 pt-1">
                        <button
                            type="button"
                            @click="openConsultModal()"
                            class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition shadow flex items-center justify-center gap-2"
                        >
                            <i class="fa-regular fa-paper-plane"></i>
                            <span>Nhận báo giá & Tư vấn lô/căn này</span>
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <a x-show="zaloUrl" :href="zaloUrl" target="_blank" class="py-2 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold text-center transition">
                                <i class="fa-solid fa-comment-dots mr-1"></i>Zalo
                            </a>
                            <a x-show="hotline" :href="'tel:' + hotline.replace(/\s+/g, '')" class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold text-center transition">
                                <i class="fa-solid fa-phone mr-1"></i>Gọi ngay
                            </a>
                        </div>
                        <button
                            type="button"
                            @click="copyItemInfo()"
                            class="w-full py-2 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5"
                        >
                            <i class="fa-regular fa-copy"></i>
                            <span x-text="copied ? 'Đã sao chép thông tin!' : 'Sao chép thông tin'"></span>
                        </button>
                        <a
                            href="{{ route('home', ['project_id' => $project->id, 'menu' => 'locator']) }}"
                            class="block w-full py-2 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold text-center transition"
                        >
                            Mở sa bàn chỉ căn dạng mặt bằng
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </aside>

    <!-- GUIDED TOUR OVERLAY (.k-tour) -->
    <div
        x-show="tourActive"
        x-cloak
        class="fixed bottom-10 left-1/2 -translate-x-1/2 z-30 w-[calc(100vw-24px)] max-w-lg bg-slate-900/95 text-white backdrop-blur-md rounded-2xl p-4 border border-white/15 shadow-2xl space-y-3"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-400">
                    Giới thiệu dự án · Bước <span x-text="tourIndex + 1"></span>/<span x-text="tourSteps.length"></span>
                </div>
                <h4 class="text-sm font-extrabold mt-0.5" x-text="tourSteps[tourIndex]?.title || ''"></h4>
                <p class="text-xs text-slate-300 mt-1 leading-relaxed" x-text="tourSteps[tourIndex]?.desc || ''"></p>
            </div>
            <button type="button" @click="stopTour()" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold shrink-0">
                Bỏ qua
            </button>
        </div>
        <div class="flex items-center justify-between gap-2 pt-1">
            <div class="flex items-center gap-1.5">
                <template x-for="(step, idx) in tourSteps" :key="idx">
                    <button
                        type="button"
                        @click="goToTourStep(idx)"
                        :class="idx === tourIndex ? 'w-5 bg-amber-400' : 'w-2 bg-white/30 hover:bg-white/50'"
                        class="h-2 rounded-full transition-all"
                    ></button>
                </template>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="prevTourStep()" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold">←</button>
                <button type="button" @click="toggleTourPause()" class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-bold" x-text="tourPaused ? '▶ Chạy' : '❚❚ Dừng'"></button>
                <button type="button" @click="nextTourStep()" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-xs font-bold">Tiếp →</button>
            </div>
        </div>
    </div>

    <!-- LIGHTBOX MODAL -->
    <div
        x-show="lightboxOpen"
        x-cloak
        @keydown.escape.window="lightboxOpen = false"
        class="fixed inset-0 z-50 bg-black/90 backdrop-blur-sm flex flex-col items-center justify-center p-4"
        @click.self="lightboxOpen = false"
    >
        <div class="w-full max-w-4xl flex items-center justify-between text-white mb-3">
            <div class="text-xs font-bold">
                <span x-text="selectedGallery[lightboxIndex]?.label || 'Hình ảnh'"></span>
                <span class="opacity-70 ml-1" x-text="'· ' + (lightboxIndex + 1) + '/' + selectedGallery.length"></span>
            </div>
            <button type="button" @click="lightboxOpen = false" class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="relative w-full max-w-4xl flex items-center justify-center">
            <button type="button" x-show="selectedGallery.length > 1" @click="lightboxIndex = (lightboxIndex - 1 + selectedGallery.length) % selectedGallery.length" class="absolute left-2 w-10 h-10 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <img :src="selectedGallery[lightboxIndex]?.url" alt="Preview" class="max-h-[78vh] max-w-full rounded-2xl shadow-2xl object-contain">
            <button type="button" x-show="selectedGallery.length > 1" @click="lightboxIndex = (lightboxIndex + 1) % selectedGallery.length" class="absolute right-2 w-10 h-10 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <!-- CONSULTATION MODAL -->
    <div
        x-show="consultOpen"
        x-cloak
        class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4"
        @click.self="consultOpen = false"
    >
        <div class="w-full max-w-md bg-white rounded-3xl p-5 shadow-2xl space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Đăng ký tư vấn & Nhận bảng giá</h3>
                <button type="button" @click="consultOpen = false" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form @submit.prevent="submitConsult()" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Họ và tên *</label>
                    <input type="text" x-model="consultForm.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                    <input type="tel" x-model="consultForm.phone" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mã lô / căn quan tâm</label>
                    <input type="text" x-model="consultForm.unitCode" readonly class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ghi chú</label>
                    <textarea x-model="consultForm.note" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>
                <div x-show="consultMessage" class="p-2.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold" x-text="consultMessage"></div>
                <button type="submit" :disabled="consultSubmitting" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold transition">
                    <span x-text="consultSubmitting ? 'Đang gửi...' : 'Gửi yêu cầu tư vấn'"></span>
                </button>
            </form>
        </div>
    </div>

    <!-- FOOTER DISCLAIMER -->
    <div class="fixed bottom-1 left-3 right-3 z-10 pointer-events-none flex justify-center">
        <div class="px-3 py-1 rounded-full bg-slate-900/75 text-slate-100 text-[10px] font-medium backdrop-blur truncate max-w-full" x-text="disclaimerText"></div>
    </div>

    <script>
        function mapLibre3dApp() {
            const rawConfig = @json($config);
            const rawProject = @json($project);
            const rawUnits = @json($units);
            const ui = rawConfig?.ui_settings || {};
            const assetRoot = @json(rtrim(asset('/'), '/'));

            // Normalize 3D Lots (drawn polygons) + UnitLocators into unified searchable items
            const lots3d = Array.isArray(ui.lots_3d) ? ui.lots_3d : [];
            const normalizedLots = lots3d.map((l, idx) => ({
                _uid: 'lot_' + (l.id || idx),
                is_lot: true,
                code: l.code || ('LO-' + (idx + 1)),
                zone_or_block: l.zone || '',
                block: '',
                type: l.type || 'Nhà thấp tầng',
                area: l.area || '',
                sub_spec: [l.road_width ? ('Lộ giới ' + l.road_width) : '', l.floors ? (l.floors + ' tầng') : ''].filter(Boolean).join(' · '),
                direction: l.direction || '',
                price: l.price || 'Liên hệ',
                status: l.status || 'available',
                view: l.street || '',
                coordinates: l.coordinates || [],
                height_m: Number(l.height_m || (Number(l.floors || 4) * 3.5)),
                roof_color: l.roof_color || '#475569',
                gallery: Array.isArray(l.gallery) ? l.gallery : [],
            }));

            const normalizedUnits = (rawUnits || []).map(u => {
                const gallery = [];
                const pushG = (url, label) => { if (url && !gallery.some(g => g.url === url)) gallery.push({ url, label }); };
                pushG(u.image_url, 'Poster / Phối cảnh');
                pushG(u.layout_3d_image_url, 'Layout 3D');
                pushG(u.floorplan_image_url, 'Mặt bằng căn');
                if (u.composer_data?.slotImages) {
                    Object.values(u.composer_data.slotImages).forEach((v, i) => pushG(v, 'Phối cảnh ' + (i + 1)));
                }
                return {
                    _uid: 'unit_' + u.id,
                    is_lot: false,
                    code: u.unit_code,
                    zone_or_block: u.block ? ('Tòa ' + u.block) : '',
                    block: u.block || '',
                    type: u.unit_type || '',
                    area: u.area || '',
                    sub_spec: (u.floor || '-') + ' / ' + (u.unit_axis || '-'),
                    direction: u.direction || '',
                    price: u.display_price || 'Liên hệ',
                    status: u.status || 'available',
                    view: u.view || '',
                    gallery,
                };
            });

            const allItems = [...normalizedLots, ...normalizedUnits];
            const threeState = { scene: null, camera: null, renderer: null, meshes: [], materialCache: new Map() };

            return {
                config: {
                    ...rawConfig,
                    overlay_image_url: @json($config->overlay_image_url),
                    plan_2d_image_url: @json($config->plan_2d_image_url),
                },
                project: rawProject,
                lots3d: normalizedLots,
                allItems,
                hasPlan2dTiles: Boolean(ui.plan_2d_tiles && (ui.plan_2d_tiles.path || ui.plan_2d_tiles.base_url)),

                brandName: ui.brand_name || rawProject?.name || 'Bản đồ 3D Dự án',
                subtitleText: ui.subtitle || (`Bản đồ 3D · ${allItems.length} sản phẩm`),
                hotline: ui.hotline || '0936 233 666',
                zaloUrl: ui.zalo_url || 'https://zalo.me/0936233666',
                disclaimerText: ui.disclaimer || 'Mặt bằng & khối 3D mang tính minh họa theo tài liệu dự án.',
                poisList: Array.isArray(ui.pois) ? ui.pois : [],
                blockCoords: Array.isArray(ui.block_coords) ? ui.block_coords : [],
                zonesList: Array.isArray(rawConfig?.zones) ? rawConfig.zones : [],

                map: null,
                is3D: true,
                colorByType: false,
                autoRotating: false,
                rotateRaf: null,
                markers: [],

                searchQuery: '',
                searchError: false,
                searchDropdownOpen: false,
                searchSuggestions: [],
                activeZoneId: null,
                activeBlock: null,
                activeType: null,
                activeStatus: null,

                selectedItem: null,
                copied: false,
                lightboxOpen: false,
                lightboxIndex: 0,

                tourActive: false,
                tourPaused: false,
                tourIndex: 0,
                tourTimer: null,
                tourSteps: [],

                consultOpen: false,
                consultSubmitting: false,
                consultMessage: '',
                consultForm: { name: '', phone: '', unitCode: '', note: '' },

                get availableCount() {
                    return this.allItems.filter(i => i.status === 'available').length;
                },
                get blocksList() {
                    const m = {};
                    this.allItems.forEach(i => {
                        if (!i.block) return;
                        m[i.block] = (m[i.block] || 0) + 1;
                    });
                    return Object.keys(m).sort().map(name => ({ name, count: m[name] }));
                },
                get typesList() {
                    const m = {};
                    this.allItems.forEach(i => {
                        if (!i.type) return;
                        m[i.type] = (m[i.type] || 0) + 1;
                    });
                    return Object.keys(m).map(name => ({ name, count: m[name] }));
                },
                get filteredItems() {
                    const activeZone = this.zonesList.find(z => z.id === this.activeZoneId);
                    return this.allItems.filter(i => {
                        if (activeZone && i.zone_or_block && i.zone_or_block !== activeZone.name) return false;
                        if (this.activeBlock && i.block !== this.activeBlock) return false;
                        if (this.activeType && i.type !== this.activeType) return false;
                        if (this.activeStatus && i.status !== this.activeStatus) return false;
                        return true;
                    });
                },
                get selectedGallery() {
                    return this.selectedItem?.gallery || [];
                },
                get selectedHeroImage() {
                    return this.selectedGallery[0]?.url || null;
                },

                init() {
                    this.buildTourSteps();
                    this.initMapLibre();
                    ['activeType', 'activeBlock', 'activeStatus', 'activeZoneId', 'selectedItem'].forEach(k => {
                        this.$watch(k, () => this.refreshThreeColors());
                    });
                },

                buildTourSteps() {
                    if (Array.isArray(ui.tour_steps) && ui.tour_steps.length > 0) {
                        this.tourSteps = ui.tour_steps;
                        return;
                    }
                    const steps = [{
                        title: `Toàn cảnh ${this.brandName}`,
                        desc: 'Góc nhìn tổng thể dự án trên nền bản đồ OpenFreeMap & khối 3D.',
                        lng: Number(this.config.longitude || 105.7885),
                        lat: Number(this.config.latitude || 20.9965),
                        zoom: Number(this.config.default_zoom || 15.0),
                        pitch: Number(this.config.default_pitch || 55),
                        bearing: Number(this.config.default_bearing || -20),
                    }];
                    this.zonesList.forEach(z => {
                        const c = this.getPolygonCenter(z.coordinates);
                        if (c) {
                            steps.push({
                                title: z.name,
                                desc: z.description || z.subtitle || `Khám phá ${z.name}.`,
                                lng: c[0],
                                lat: c[1],
                                zoom: Math.min(17.5, Number(this.config.default_zoom || 15) + 1.4),
                                pitch: 58,
                                bearing: 12,
                            });
                        }
                    });
                    this.tourSteps = steps;
                },

                initMapLibre() {
                    const targetLng = Number(this.config.longitude || 105.7885);
                    const targetLat = Number(this.config.latitude || 20.9965);
                    const baseZoom = Number(this.config.default_zoom || 15.0);
                    const targetZoom = Math.max(baseZoom + 1.2, 15.0);
                    const targetPitch = Number(this.config.default_pitch || 58);
                    const targetBearing = Number(this.config.default_bearing || -20);

                    this.map = new maplibregl.Map({
                        container: 'kp3d-map',
                        style: 'https://tiles.openfreemap.org/styles/positron',
                        center: [targetLng, targetLat],
                        zoom: Math.max(11.0, baseZoom - 2.2),
                        pitch: 22,
                        bearing: 0,
                        antialias: true,
                        attributionControl: false,
                    });

                    this.map.on('style.load', () => {
                        Map3DBuildingBuilder.applyNaturalMapTheme(this.map);
                    });

                    this.map.on('load', () => {
                        if (this.config.overlay_image_url) {
                            this.addOverlayImage(this.config.overlay_image_url);
                        }
                        this.syncZonesLayer();
                        this.syncLotsHitLayer();
                        this.addThreeLotsLayer();
                        this.renderMarkers();

                        setTimeout(() => {
                            if (!this.map) return;
                            this.map.flyTo({
                                center: [targetLng, targetLat],
                                zoom: targetZoom,
                                pitch: targetPitch,
                                bearing: targetBearing,
                                duration: 2200,
                                curve: 1.35,
                                essential: true,
                            });
                        }, 250);
                    });
                },

                computeImageCorners(lng, lat, widthM, heightM, angleDeg, x0Frac = 0, x1Frac = 1, y0Frac = 0, y1Frac = 1) {
                    const rad = (angleDeg * Math.PI) / 180;
                    const cosA = Math.cos(rad);
                    const sinA = Math.sin(rad);
                    const mPerLat = 111320;
                    const mPerLng = 111320 * Math.max(Math.cos((lat * Math.PI) / 180), 0.1);
                    const x0 = -widthM / 2 + x0Frac * widthM;
                    const x1 = -widthM / 2 + x1Frac * widthM;
                    const y0 = heightM / 2 - y0Frac * heightM;
                    const y1 = heightM / 2 - y1Frac * heightM;
                    const rotatePt = (dx, dy) => {
                        const rx = dx * cosA - dy * sinA;
                        const ry = dx * sinA + dy * cosA;
                        return [lng + rx / mPerLng, lat + ry / mPerLat];
                    };
                    return [rotatePt(x0, y0), rotatePt(x1, y0), rotatePt(x1, y1), rotatePt(x0, y1)];
                },

                addOverlayImage(imageUrl) {
                    const widthM = Number(this.config.overlay_width_m || 800);
                    const heightM = Number(this.config.overlay_height_m || (widthM * 0.75));
                    const coords = this.computeImageCorners(
                        Number(this.config.longitude),
                        Number(this.config.latitude),
                        widthM,
                        heightM,
                        Number(this.config.rotation_z || 0)
                    );
                    if (this.map.getSource('kp-overlay-src')) {
                        this.map.getSource('kp-overlay-src').setCoordinates(coords);
                        this.map.getSource('kp-overlay-src').updateImage({ url: imageUrl, coordinates: coords });
                        return;
                    }
                    this.map.addSource('kp-overlay-src', { type: 'image', url: imageUrl, coordinates: coords });
                    this.map.addLayer({
                        id: 'kp-overlay-layer',
                        type: 'raster',
                        source: 'kp-overlay-src',
                        paint: { 'raster-opacity': Number(this.config.overlay_opacity || 0.94), 'raster-fade-duration': 150 },
                    });
                },

                setPlan2dTilesVisible(show) {
                    const tilesCfg = ui.plan_2d_tiles;
                    if (!this.map || !tilesCfg || (!tilesCfg.path && !tilesCfg.base_url)) return;
                    const tileBase = tilesCfg.path
                        ? `${assetRoot}/${String(tilesCfg.path).replace(/^\/+/, '')}`
                        : String(tilesCfg.base_url).replace(/\/$/, '');
                    const rows = Number(tilesCfg.rows || 4);
                    const cols = Number(tilesCfg.cols || 4);
                    const widthM = Number(this.config.overlay_width_m || 800);
                    const heightM = Number(this.config.overlay_height_m || (widthM * 0.75));
                    const lng = Number(this.config.longitude);
                    const lat = Number(this.config.latitude);
                    const rot = Number(this.config.rotation_z || 0);
                    const beforeId = this.map.getLayer('kp-zones-fill') ? 'kp-zones-fill' : undefined;

                    for (let r = 0; r < rows; r++) {
                        for (let c = 0; c < cols; c++) {
                            const id = `kp-2d-tile-${r}-${c}`;
                            if (show) {
                                if (!this.map.getSource(id)) {
                                    const url = `${tileBase}/tile_${r}_${c}.webp`;
                                    const coords = this.computeImageCorners(lng, lat, widthM, heightM, rot, c / cols, (c + 1) / cols, r / rows, (r + 1) / rows);
                                    this.map.addSource(id, { type: 'image', url, coordinates: coords });
                                    this.map.addLayer({
                                        id,
                                        type: 'raster',
                                        source: id,
                                        paint: { 'raster-opacity': 0.98, 'raster-fade-duration': 100 },
                                    }, beforeId);
                                } else {
                                    this.map.setLayoutProperty(id, 'visibility', 'visible');
                                }
                            } else if (this.map.getLayer(id)) {
                                this.map.setLayoutProperty(id, 'visibility', 'none');
                            }
                        }
                    }
                },

                addThreeLotsLayer() {
                    if (this.lots3d.length === 0 || !this.map || this.map.getLayer('kp-three-lots')) return;
                    const originLng = Number(this.config.longitude);
                    const originLat = Number(this.config.latitude);
                    const originMerc = maplibregl.MercatorCoordinate.fromLngLat([originLng, originLat], 0);
                    const meterScale = originMerc.meterInMercatorCoordinateUnits();

                    const customLayer = {
                        id: 'kp-three-lots',
                        type: 'custom',
                        renderingMode: '3d',
                        onAdd: (map, gl) => {
                            threeState.camera = new THREE.Camera();
                            threeState.scene = new THREE.Scene();

                            const amb = new THREE.AmbientLight(0xffffff, 0.78);
                            threeState.scene.add(amb);
                            const dir = new THREE.DirectionalLight(0xffffff, 0.75);
                            dir.position.set(1, -1, 2).normalize();
                            threeState.scene.add(dir);

                            this.rebuildThreeMeshes(originMerc, meterScale);

                            threeState.renderer = new THREE.WebGLRenderer({
                                canvas: map.getCanvas(),
                                context: gl,
                                antialias: true,
                            });
                            threeState.renderer.autoClear = false;
                        },
                        render: (gl, matrix) => {
                            if (!this.is3D || !threeState.renderer || !threeState.scene || !threeState.camera) return;
                            const m = new THREE.Matrix4().fromArray(matrix);
                            const l = new THREE.Matrix4()
                                .makeTranslation(originMerc.x, originMerc.y, originMerc.z)
                                .scale(new THREE.Vector3(meterScale, -meterScale, meterScale));
                            threeState.camera.projectionMatrix = m.multiply(l);
                            threeState.lastProjMatrix = threeState.camera.projectionMatrix.clone();
                            threeState.renderer.resetState();
                            threeState.renderer.render(threeState.scene, threeState.camera);
                        },
                    };
                    this.map.addLayer(customLayer);
                },

                rebuildThreeMeshes(originMerc, meterScale) {
                    const scene = threeState.scene;
                    if (!scene) return;
                    threeState.meshes.forEach(m => scene.remove(m.group));
                    threeState.meshes = [];

                    const mPerLat = 111320;
                    const mPerLng = 111320 * Math.max(Math.cos((Number(this.config.latitude) * Math.PI) / 180), 0.1);
                    const oLng = Number(this.config.longitude);
                    const oLat = Number(this.config.latitude);
                    const roofTex = Map3DBuildingBuilder.getRoofTexture();

                    this.lots3d.forEach(lot => {
                        if (!Array.isArray(lot.coordinates) || lot.coordinates.length < 3) return;

                        const floors = Math.max(1, Math.min(20, Number(lot.floors || Math.round(Number(lot.height_m || 14) / 3.5))));
                        const h = Math.max(3, Number(lot.height_m || floors * 3.5));
                        const style = (lot.zone_or_block || '').toLowerCase().includes('thời đại') ? 'modern' : 'neoclassical';
                        const cacheKey = `${lot.coordinates.map(p => p.join(',')).join(';')}|${h}|${floors}`;

                        let cached = threeState.materialCache.get(cacheKey);
                        if (!cached) {
                            cached = Map3DBuildingBuilder.buildBuildingGeometries(lot.coordinates, oLng, oLat, mPerLng, mPerLat, floors, h, originMerc, meterScale);
                            threeState.materialCache.set(cacheKey, cached);
                        }

                        const facadeTex = Map3DBuildingBuilder.getFacadeTexture(style, floors);
                        const wallMat = new THREE.MeshLambertMaterial({ map: facadeTex, color: 0xffffff, side: THREE.DoubleSide });
                        const roofMat = new THREE.MeshLambertMaterial({ map: roofTex, color: new THREE.Color(lot.roof_color || '#475569'), side: THREE.DoubleSide });
                        const roofCapMat = new THREE.MeshLambertMaterial({ color: new THREE.Color(lot.roof_color || '#475569'), side: THREE.DoubleSide });

                        const group = new THREE.Group();
                        const mWall = new THREE.Mesh(cached.wallGeo, wallMat);
                        const mRoof = new THREE.Mesh(cached.roofSlopeGeo, roofMat);
                        const mCap = new THREE.Mesh(cached.roofCapGeo, roofCapMat);
                        mWall.userData.lot = lot;
                        mRoof.userData.lot = lot;
                        mCap.userData.lot = lot;
                        group.userData.lot = lot;
                        group.add(mWall);
                        group.add(mRoof);
                        group.add(mCap);
                        scene.add(group);

                        threeState.meshes.push({ lot, group, wallMat, roofMat, roofCapMat });
                    });
                    this.refreshThreeColors();
                },

                refreshThreeColors() {
                    const activeZone = this.zonesList.find(z => z.id === this.activeZoneId);
                    const typeColors = {
                        'Nhà liền kề': '#eab308',
                        'Shophouse': '#3b82f6',
                        'Biệt thự': '#818cf8',
                        'Biệt thự song lập': '#a855f7',
                        'Biệt thự đơn lập': '#ec4899',
                    };
                    threeState.meshes.forEach(({ lot, group, wallMat, roofMat, roofCapMat }) => {
                        let visible = true;
                        if (activeZone && lot.zone_or_block && lot.zone_or_block !== activeZone.name) visible = false;
                        if (this.activeType && lot.type !== this.activeType) visible = false;
                        if (this.activeBlock && lot.zone_or_block !== this.activeBlock) visible = false;
                        if (this.activeStatus && lot.status !== this.activeStatus) visible = false;
                        group.visible = visible;

                        const isSelected = this.selectedItem && this.selectedItem._uid === lot._uid;
                        if (isSelected) {
                            wallMat.color.set('#facc15');
                            roofMat.color.set('#dc2626');
                            roofCapMat.color.set('#dc2626');
                        } else if (activeZone && lot.zone_or_block === activeZone.name) {
                            wallMat.color.set('#ffffff');
                            roofMat.color.set(activeZone.color || '#f59e0b');
                            roofCapMat.color.set(activeZone.color || '#f59e0b');
                        } else if (this.colorByType) {
                            const tc = typeColors[lot.type] || '#64748b';
                            wallMat.color.set('#ffffff');
                            roofMat.color.set(tc);
                            roofCapMat.color.set(tc);
                        } else {
                            const rc = lot.roof_color || '#475569';
                            wallMat.color.set('#ffffff');
                            roofMat.color.set(rc);
                            roofCapMat.color.set(rc);
                        }
                    });
                    if (this.map?.getLayer('kp-lots-selected-outline')) {
                        const selUid = this.selectedItem?._uid || '';
                        this.map.setFilter('kp-lots-selected-outline', ['==', ['get', 'uid'], selUid]);
                    }
                    if (this.map?.getLayer('kp-lots-hit-fill')) {
                        const filters = ['all'];
                        if (activeZone) filters.push(['==', ['get', 'zone'], activeZone.name]);
                        if (this.activeType) filters.push(['==', ['get', 'type'], this.activeType]);
                        if (this.activeBlock) filters.push(['==', ['get', 'zone'], this.activeBlock]);
                        if (this.activeStatus) filters.push(['==', ['get', 'status'], this.activeStatus]);
                        const fExpr = filters.length > 1 ? filters : null;
                        this.map.setFilter('kp-lots-hit-fill', fExpr);
                        if (this.map.getLayer('kp-lots-hit-outline')) {
                            this.map.setFilter('kp-lots-hit-outline', fExpr);
                        }
                    }
                    this.map?.triggerRepaint();
                },

                syncLotsHitLayer() {
                    if (this.lots3d.length === 0) return;
                    const features = this.lots3d
                        .filter(l => Array.isArray(l.coordinates) && l.coordinates.length >= 3)
                        .map(l => ({
                            type: 'Feature',
                            properties: {
                                uid: l._uid,
                                zone: l.zone_or_block || '',
                                type: l.type || '',
                                status: l.status || 'available',
                            },
                            geometry: { type: 'Polygon', coordinates: [[...l.coordinates, l.coordinates[0]]] },
                        }));
                    const fc = { type: 'FeatureCollection', features };
                    this.map.addSource('kp-lots-hit-src', { type: 'geojson', data: fc });
                    this.map.addLayer({
                        id: 'kp-lots-hit-fill',
                        type: 'fill',
                        source: 'kp-lots-hit-src',
                        paint: { 'fill-color': '#b7d1a3', 'fill-opacity': 0.72 },
                    });
                    this.map.addLayer({
                        id: 'kp-lots-hit-outline',
                        type: 'line',
                        source: 'kp-lots-hit-src',
                        paint: { 'line-color': '#64748b', 'line-width': 0.8, 'line-opacity': 0.45 },
                    });
                    this.map.addLayer({
                        id: 'kp-lots-selected-outline',
                        type: 'line',
                        source: 'kp-lots-hit-src',
                        filter: ['==', ['get', 'uid'], ''],
                        paint: { 'line-color': '#dc2626', 'line-width': 3.2, 'line-opacity': 0.98 },
                    });
                    this.map.on('click', (e) => {
                        let found = null;
                        if (this.is3D) {
                            found = this.pickThreeLotAtPoint(e.point);
                        }
                        if (!found && this.map.getLayer('kp-lots-hit-fill')) {
                            const feats = this.map.queryRenderedFeatures(e.point, { layers: ['kp-lots-hit-fill'] });
                            const uid = feats?.[0]?.properties?.uid;
                            if (uid) found = this.lots3d.find(l => l._uid === uid) || null;
                        }
                        if (found) this.selectItem(found, false);
                    });
                    this.map.on('mouseenter', 'kp-lots-hit-fill', () => { this.map.getCanvas().style.cursor = 'pointer'; });
                    this.map.on('mouseleave', 'kp-lots-hit-fill', () => { this.map.getCanvas().style.cursor = ''; });
                },

                pickThreeLotAtPoint(point) {
                    if (!this.map || !threeState.lastProjMatrix || threeState.meshes.length === 0) return null;
                    const rect = this.map.getCanvas().getBoundingClientRect();
                    if (!rect.width || !rect.height) return null;

                    const ndcX = (point.x / rect.width) * 2 - 1;
                    const ndcY = 1 - (point.y / rect.height) * 2;
                    const invProj = new THREE.Matrix4().copy(threeState.lastProjMatrix).invert();

                    const nearPt = new THREE.Vector3(ndcX, ndcY, -1).applyMatrix4(invProj);
                    const farPt = new THREE.Vector3(ndcX, ndcY, 1).applyMatrix4(invProj);
                    const dir = farPt.sub(nearPt).normalize();

                    const raycaster = new THREE.Raycaster(nearPt, dir);
                    const visibleGroups = [];
                    for (let i = 0; i < threeState.meshes.length; i++) {
                        if (threeState.meshes[i].group.visible) visibleGroups.push(threeState.meshes[i].group);
                    }
                    const hits = raycaster.intersectObjects(visibleGroups, true);
                    return hits[0]?.object?.userData?.lot || null;
                },

                syncZonesLayer() {
                    const features = this.zonesList
                        .filter(z => Array.isArray(z.coordinates) && z.coordinates.length >= 3)
                        .map(z => ({
                            type: 'Feature',
                            properties: { id: z.id, name: z.name, color: z.color || '#f59e0b' },
                            geometry: { type: 'Polygon', coordinates: [[...z.coordinates, z.coordinates[0]]] },
                        }));
                    const fc = { type: 'FeatureCollection', features };
                    if (this.map.getSource('kp-zones-src')) {
                        this.map.getSource('kp-zones-src').setData(fc);
                        return;
                    }
                    this.map.addSource('kp-zones-src', { type: 'geojson', data: fc });
                    this.map.addLayer({
                        id: 'kp-zones-fill',
                        type: 'fill',
                        source: 'kp-zones-src',
                        paint: { 'fill-color': ['get', 'color'], 'fill-opacity': 0.22 },
                    });
                    this.map.addLayer({
                        id: 'kp-zones-outline',
                        type: 'line',
                        source: 'kp-zones-src',
                        paint: { 'line-color': ['get', 'color'], 'line-width': 2.5, 'line-opacity': 0.85 },
                    });
                    this.map.on('click', 'kp-zones-fill', (e) => {
                        if (this.lots3d.length > 0) return;
                        const zId = e.features?.[0]?.properties?.id;
                        const zone = this.zonesList.find(z => z.id === zId);
                        if (zone) this.focusZone(zone);
                    });
                    this.map.on('mouseenter', 'kp-zones-fill', () => { this.map.getCanvas().style.cursor = 'pointer'; });
                    this.map.on('mouseleave', 'kp-zones-fill', () => { this.map.getCanvas().style.cursor = ''; });
                },

                renderMarkers() {
                    this.markers.forEach(m => m.remove());
                    this.markers = [];

                    this.zonesList.forEach(z => {
                        const c = this.getPolygonCenter(z.coordinates);
                        if (!c) return;
                        const el = document.createElement('div');
                        el.className = 'k-zl';
                        el.innerHTML = `<div class="k-zl-pill"><span class="k-zl-dot" style="background:${z.color || '#f59e0b'}"></span><span>${z.name}</span></div>`;
                        el.addEventListener('click', (e) => { e.stopPropagation(); this.focusZone(z); });
                        this.markers.push(new maplibregl.Marker({ element: el }).setLngLat(c).addTo(this.map));
                    });

                    this.poisList.forEach(p => {
                        if (!p.lng || !p.lat) return;
                        const el = document.createElement('div');
                        el.className = 'k-poi';
                        el.innerHTML = `<div class="k-poi-tag" style="${p.color ? 'background:' + p.color : ''}">${p.name}</div>`;
                        this.markers.push(new maplibregl.Marker({ element: el }).setLngLat([Number(p.lng), Number(p.lat)]).addTo(this.map));
                    });

                    this.blockCoords.forEach(b => {
                        if (!b.lng || !b.lat || !b.block) return;
                        const cnt = this.allItems.filter(u => u.block === b.block && u.status === 'available').length;
                        const el = document.createElement('div');
                        el.innerHTML = `<div class="k-block-tag"><span>Tòa ${b.block}</span><span style="color:#059669">(${cnt} trống)</span></div>`;
                        el.addEventListener('click', (e) => { e.stopPropagation(); this.focusBlock(b.block); });
                        this.markers.push(new maplibregl.Marker({ element: el }).setLngLat([Number(b.lng), Number(b.lat)]).addTo(this.map));
                    });
                },

                getPolygonCenter(coords) {
                    if (!Array.isArray(coords) || coords.length === 0) return null;
                    let sx = 0, sy = 0;
                    coords.forEach(c => { sx += Number(c[0]); sy += Number(c[1]); });
                    return [sx / coords.length, sy / coords.length];
                },

                onSearchInput() {
                    this.searchError = false;
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) { this.searchSuggestions = []; return; }
                    this.searchSuggestions = this.allItems.filter(i => (i.code || '').toLowerCase().includes(q)).slice(0, 12);
                    this.searchDropdownOpen = true;
                },

                searchItem() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return;
                    const exact = this.allItems.find(i => (i.code || '').toLowerCase() === q);
                    const found = exact || this.allItems.find(i => (i.code || '').toLowerCase().includes(q));
                    if (!found) { this.searchError = true; return; }
                    this.searchDropdownOpen = false;
                    this.selectItem(found);
                },

                selectItem(item, shouldFly = true) {
                    this.selectedItem = item;
                    this.copied = false;
                    this.stopAutoRotate();
                    this.refreshThreeColors();
                    if (!shouldFly || !this.map) return;

                    let target = [Number(this.config.longitude), Number(this.config.latitude)];
                    if (item.is_lot && item.coordinates?.length) {
                        target = this.getPolygonCenter(item.coordinates) || target;
                    } else if (item.block) {
                        const bc = this.blockCoords.find(b => b.block && b.block.toLowerCase() === item.block.toLowerCase());
                        if (bc && bc.lng && bc.lat) target = [Number(bc.lng), Number(bc.lat)];
                    }
                    this.map.flyTo({
                        center: target,
                        zoom: Math.max(16.8, Number(this.config.default_zoom || 15) + 1.5),
                        pitch: this.is3D ? 58 : 0,
                        duration: 1000,
                    });
                },

                closeDetailPanel() {
                    this.selectedItem = null;
                    this.refreshThreeColors();
                },

                focusZone(z) {
                    this.activeZoneId = this.activeZoneId === z.id ? null : z.id;
                    this.activeBlock = null;
                    this.refreshThreeColors();
                    const c = this.getPolygonCenter(z.coordinates);
                    if (this.map && c) {
                        this.map.flyTo({
                            center: c,
                            zoom: Math.min(17.5, Number(this.config.default_zoom || 15) + 1.4),
                            pitch: this.is3D ? 58 : 0,
                            duration: 1000,
                        });
                    }
                },

                focusBlock(blockName) {
                    this.activeBlock = this.activeBlock === blockName ? null : blockName;
                    this.activeZoneId = null;
                    const bc = this.blockCoords.find(b => b.block === blockName);
                    if (this.map && bc && bc.lng && bc.lat) {
                        this.map.flyTo({
                            center: [Number(bc.lng), Number(bc.lat)],
                            zoom: Math.max(16.2, Number(this.config.default_zoom || 15) + 1),
                            pitch: this.is3D ? 58 : 0,
                            duration: 1000,
                        });
                    }
                },

                clearFilters() {
                    this.activeZoneId = null;
                    this.activeBlock = null;
                    this.activeType = null;
                    this.activeStatus = null;
                    this.refreshThreeColors();
                    this.resetCamera();
                },

                zoomIn() { this.map?.zoomIn({ duration: 300 }); },
                zoomOut() { this.map?.zoomOut({ duration: 300 }); },
                resetCamera() {
                    this.stopAutoRotate();
                    this.map?.flyTo({
                        center: [Number(this.config.longitude || 105.7885), Number(this.config.latitude || 20.9965)],
                        zoom: Number(this.config.default_zoom || 15.0),
                        pitch: this.is3D ? Number(this.config.default_pitch || 55) : 0,
                        bearing: Number(this.config.default_bearing || -20),
                        duration: 1000,
                    });
                },

                toggle2D3D() {
                    this.is3D = !this.is3D;
                    if (!this.map) return;
                    this.map.easeTo({ pitch: this.is3D ? Number(this.config.default_pitch || 55) : 0, duration: 600 });
                    const targetImg = !this.is3D && this.config.plan_2d_image_url
                        ? this.config.plan_2d_image_url
                        : this.config.overlay_image_url;
                    if (targetImg) this.addOverlayImage(targetImg);
                    this.setPlan2dTilesVisible(!this.is3D);
                    this.markers.forEach(m => {
                        m.getElement().style.display = this.is3D ? '' : 'none';
                    });
                    this.map.triggerRepaint();
                },

                toggleRoofColorMode() {
                    this.colorByType = !this.colorByType;
                    this.refreshThreeColors();
                },

                toggleAutoRotate() {
                    if (this.autoRotating) { this.stopAutoRotate(); return; }
                    this.autoRotating = true;
                    const step = () => {
                        if (!this.autoRotating || !this.map) return;
                        this.map.setBearing((this.map.getBearing() + 0.18) % 360);
                        this.rotateRaf = requestAnimationFrame(step);
                    };
                    this.rotateRaf = requestAnimationFrame(step);
                },
                stopAutoRotate() {
                    this.autoRotating = false;
                    if (this.rotateRaf) cancelAnimationFrame(this.rotateRaf);
                },

                startTour() {
                    this.selectedItem = null;
                    this.stopAutoRotate();
                    if (this.tourSteps.length === 0) return;
                    this.tourActive = true;
                    this.tourPaused = false;
                    this.goToTourStep(0);
                },
                goToTourStep(idx) {
                    this.tourIndex = idx;
                    const s = this.tourSteps[idx];
                    if (this.map && s) {
                        this.map.flyTo({
                            center: [Number(s.lng), Number(s.lat)],
                            zoom: Number(s.zoom || 16),
                            pitch: Number(s.pitch ?? 55),
                            bearing: Number(s.bearing ?? 0),
                            duration: 1600,
                        });
                    }
                    clearTimeout(this.tourTimer);
                    if (!this.tourPaused && this.tourActive) {
                        this.tourTimer = setTimeout(() => {
                            if (this.tourIndex + 1 < this.tourSteps.length) this.goToTourStep(this.tourIndex + 1);
                            else this.stopTour();
                        }, 4500);
                    }
                },
                prevTourStep() { this.goToTourStep((this.tourIndex - 1 + this.tourSteps.length) % this.tourSteps.length); },
                nextTourStep() { this.goToTourStep((this.tourIndex + 1) % this.tourSteps.length); },
                toggleTourPause() {
                    this.tourPaused = !this.tourPaused;
                    if (this.tourPaused) clearTimeout(this.tourTimer);
                    else this.goToTourStep(this.tourIndex);
                },
                stopTour() { this.tourActive = false; clearTimeout(this.tourTimer); },

                toggleFullscreen() {
                    if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
                    else document.exitFullscreen?.();
                },

                openLightbox(idx) { this.lightboxIndex = idx; this.lightboxOpen = true; },

                copyItemInfo() {
                    const i = this.selectedItem;
                    if (!i) return;
                    const text = `${this.brandName}\nMã: ${i.code}\nLoại hình: ${i.type || '-'}\nDiện tích: ${i.area ? i.area + ' m²' : '-'}\nHướng: ${i.direction || '-'}\nGiá: ${i.price || 'Liên hệ'}`;
                    navigator.clipboard?.writeText(text);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2000);
                },

                openConsultModal() {
                    this.consultForm.unitCode = this.selectedItem?.code || '';
                    this.consultMessage = '';
                    this.consultOpen = true;
                },

                async submitConsult() {
                    this.consultSubmitting = true;
                    try {
                        const res = await fetch('{{ route("frontend.consultation") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({
                                name: this.consultForm.name,
                                phone: this.consultForm.phone,
                                project_name: this.brandName,
                                unit_code: this.consultForm.unitCode,
                                note: this.consultForm.note,
                            }),
                        });
                        const data = await res.json();
                        this.consultMessage = data.message || 'Đã gửi yêu cầu tư vấn thành công!';
                        setTimeout(() => { this.consultOpen = false; }, 1500);
                    } catch (e) {
                        this.consultMessage = 'Có lỗi xảy ra, vui lòng liên hệ trực tiếp qua hotline.';
                    } finally {
                        this.consultSubmitting = false;
                    }
                },

                switchProject(url) { if (url) window.location.href = url; },

                statusLabel(st) {
                    const m = { available: 'Còn trống', reserved: 'Giữ chỗ', deposited: 'Đã cọc', sold: 'Đã bán', locked: 'Đang khóa' };
                    return m[st] || 'Liên hệ';
                },
                statusBadgeClass(st) {
                    const m = {
                        available: 'bg-emerald-50 text-emerald-700',
                        reserved: 'bg-amber-50 text-amber-700',
                        deposited: 'bg-orange-50 text-orange-700',
                        sold: 'bg-rose-50 text-rose-700',
                    };
                    return m[st] || 'bg-slate-100 text-slate-600';
                },
            };
        }
    </script>
</body>
</html>
