<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>INDOCHINE Real Estate - Cổng Thông tin & Sơ đồ Chỉ căn Bất động sản</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Mapbox GL JS & Three.js (3D Map) -->
    <link href="https://api.mapbox.com/mapbox-gl-js/v3.3.0/mapbox-gl.css" rel="stylesheet">
    <script src="https://api.mapbox.com/mapbox-gl-js/v3.3.0/mapbox-gl.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.147.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/GLTFLoader.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }

        /* Scrollbar tinh tế */
        .sidebar-scroll::-webkit-scrollbar,
        .custom-scroll::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .sidebar-scroll::-webkit-scrollbar-track,
        .custom-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }
        .custom-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .custom-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body 
    class="h-full bg-slate-100 text-slate-800 antialiased overflow-hidden" 
    x-data="frontendApp()" 
    x-init="initApp()"
>

    <div class="h-screen flex flex-col overflow-hidden">

        <!-- ============================================================== -->
        <!-- THANH MENU NGANG TRÊN CÙNG (HORIZONTAL TOP NAVBAR)             -->
        <!-- ============================================================== -->
        <nav class="shrink-0 bg-slate-900 text-slate-300 border-b border-slate-800 shadow-lg z-40 select-none">
            <div class="max-w-7xl mx-auto w-full px-3 sm:px-6 h-16 flex items-center justify-between gap-3">

                <!-- 1. LOGO & TÊN HỆ THỐNG -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-cyan-500 flex items-center justify-center text-white shadow-md shadow-blue-500/25 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-building text-sm"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-white font-extrabold text-sm sm:text-base tracking-wider leading-tight">INDOCHINE</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-500/20 text-blue-400 border border-blue-500/30">PORTAL</span>
                        </div>
                        <span class="text-slate-400 text-[11px] font-medium block leading-tight mt-0.5 hidden sm:block">BĐS &amp; Sơ Đồ Chỉ Căn</span>
                    </div>
                </a>

                <!-- 2. TÀI KHOẢN NGƯỜI DÙNG -->
                <div class="flex items-center gap-2 shrink-0">
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a
                                href="{{ route('admin.dashboard') }}"
                                class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-blue-500/15 hover:bg-blue-500/25 text-blue-300 hover:text-blue-200 text-xs font-semibold border border-blue-500/25 transition whitespace-nowrap"
                                title="Vào Trang Quản trị (Admin)"
                            >
                                <i class="fa-solid fa-shield-halved text-[11px]"></i>
                                <span class="hidden xl:inline">Trang Quản trị</span>
                                <span class="xl:hidden">Admin</span>
                            </a>
                        @endif

                        <!-- Dropdown tài khoản -->
                        <div class="relative" x-data="{ userDropdownOpen: false }" @click.outside="userDropdownOpen = false">
                            <button
                                type="button"
                                @click="userDropdownOpen = !userDropdownOpen"
                                class="flex items-center gap-2 pl-2 pr-2.5 py-1.5 rounded-xl bg-slate-800/90 hover:bg-slate-800 border border-slate-700/70 transition"
                            >
                                <div class="relative shrink-0">
                                    <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center font-bold text-white text-xs shadow-sm">
                                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                    </div>
                                    <span class="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full bg-emerald-500 border border-slate-900"></span>
                                </div>
                                <div class="hidden md:block text-left max-w-[130px]">
                                    <div class="flex items-center gap-1">
                                        <span class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</span>
                                        @if(auth()->user()->isAdmin())
                                            <span class="px-1 py-0.2 rounded text-[8px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">ADMIN</span>
                                        @else
                                            <span class="px-1 py-0.2 rounded text-[8px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">USER</span>
                                        @endif
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform" :class="userDropdownOpen ? 'rotate-180' : ''"></i>
                            </button>

                            <div
                                x-show="userDropdownOpen"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                class="absolute right-0 mt-2 w-60 rounded-2xl bg-slate-900 border border-slate-700/80 shadow-2xl py-2 z-50"
                            >
                                <div class="px-3.5 py-2 border-b border-slate-800">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</p>
                                        @if(auth()->user()->isAdmin())
                                            <span class="px-1.5 py-0.2 rounded text-[8px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">ADMIN</span>
                                        @else
                                            <span class="px-1.5 py-0.2 rounded text-[8px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">USER</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ auth()->user()->email }}</p>
                                </div>

                                <div class="p-1.5 space-y-1">
                                    <button
                                        type="button"
                                        @click="userDropdownOpen = false; userInfoModalOpen = true"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 hover:text-white hover:bg-slate-800 transition text-left"
                                    >
                                        <i class="fa-regular fa-id-badge text-blue-400 w-4 text-center"></i>
                                        <span>Thông tin tài khoản</span>
                                    </button>

                                    @if(auth()->user()->isAdmin())
                                        <a
                                            href="{{ route('admin.dashboard') }}"
                                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-blue-300 hover:text-blue-200 hover:bg-blue-500/15 transition"
                                        >
                                            <i class="fa-solid fa-shield-halved w-4 text-center"></i>
                                            <span>Vào Trang Quản trị (Admin)</span>
                                        </a>
                                    @endif

                                    <button
                                        type="button"
                                        @click="userDropdownOpen = false; handleLogout()"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition text-left"
                                    >
                                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                                        <span>Đăng xuất</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <button
                            type="button"
                            @click="loginModalOpen = true"
                            class="inline-flex items-center gap-1.5 py-1.5 px-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-bold shadow-md shadow-blue-600/30 transition whitespace-nowrap"
                        >
                            <i class="fa-solid fa-right-to-bracket text-xs"></i>
                            <span>Đăng nhập</span>
                        </button>
                    @endauth
                </div>
            </div>
        </nav>

        <!-- ============================================================== -->
        <!-- GIAO DIỆN CHÍNH (MAIN CONTENT AREA)                            -->
        <!-- ============================================================== -->
        <main class="flex-1 flex flex-col min-w-0 min-h-0 overflow-hidden bg-slate-100">

            <!-- KHUNG NỘI DUNG CHÍNH (KHÔNG LĂN CHUỘT MÀN HÌNH CHÍNH) -->
            <div class="flex-1 overflow-hidden p-2 flex flex-col min-h-0 bg-slate-100">

                <!-- ============================================================== -->
                <!-- MENU 1: KHÁM PHÁ DỰ ÁN BẤT ĐỘNG SẢN                            -->
                <!-- ============================================================== -->
                <div x-show="activeMenu === 'projects'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="h-full max-w-7xl mx-auto w-full px-1 sm:px-4 py-1 flex flex-col min-h-0 overflow-hidden space-y-3">
                    
                    <!-- Thanh tìm kiếm & Bộ lọc dự án gọn gàng -->
                    <div class="bg-white p-2 rounded-xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3 shrink-0">
                        <div class="relative flex-1 max-w-sm">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input 
                                type="text" 
                                x-model="projectSearch" 
                                placeholder="Tìm kiếm tên dự án, vị trí..." 
                                class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <div class="px-2.5 py-1 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg text-xs font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-shapes text-blue-600 text-[11px]"></i>
                                <span>{{ $totalProjectsCount }} Dự án</span>
                            </div>
                        </div>
                    </div>

                    <!-- Danh sách Dự án BĐS dạng Lưới (Cuộn nội bộ nếu nhiều dự án) -->
                    <div class="flex-1 min-h-0 overflow-y-auto custom-scroll pr-1 pb-2">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach($projects as $project)
                            <div 
                                x-show="filterProject('{{ addslashes($project->name) }}', '{{ addslashes($project->address ?? '') }}', {{ ($project->has_any_feature ?? false) ? 'true' : 'false' }})"
                                class="bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 flex flex-col group"
                            >
                                <!-- Thumbnail / Ảnh Tổng Quan Dự Án -->
                                <div class="relative h-48 sm:h-56 bg-slate-900 overflow-hidden">
                                    <img 
                                        src="{{ !empty($project->overview_image) ? $project->overview_image : (!empty($project->img) ? route('admin.unit-locators.project-image', $project->img) : 'https://indochinerealestate.vn/uploads/1777014988.jpg') }}" 
                                        alt="{{ $project->name }}" 
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        loading="lazy"
                                        onerror="this.src='https://indochinerealestate.vn/uploads/1777014988.jpg'"
                                    >
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/30 to-black/40"></div>
                                    
                                    <!-- Badges nổi bật góc trên -->
                                    <div class="absolute top-3 left-3 right-3 flex items-start justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($project->unit_locator_count > 0)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500 text-slate-900 shadow-md whitespace-nowrap">
                                                    <i class="fa-solid fa-map-location-dot text-[11px]"></i>
                                                    <span>{{ $project->unit_locator_count }} Căn có chỉ căn</span>
                                                </span>
                                            @endif
                                            @if($project->has_map3d ?? false)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-600/90 text-white backdrop-blur-sm shadow-md whitespace-nowrap">
                                                    <i class="fa-solid fa-cubes text-[10px]"></i>
                                                    <span>Bản đồ 3D</span>
                                                </span>
                                            @endif
                                            @if($project->has_inventory ?? false)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-600/90 text-white backdrop-blur-sm shadow-md whitespace-nowrap">
                                                    <span>Bảng hàng Live</span>
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($project->developer))
                                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold bg-blue-600/90 text-white backdrop-blur-sm shadow-md uppercase tracking-wider whitespace-nowrap shrink-0">
                                                {{ $project->developer }}
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Tiêu đề & Địa chỉ nổi bật ở chân ảnh -->
                                    <div class="absolute bottom-3 left-3.5 right-3.5 text-white">
                                        <h3 class="font-extrabold text-base sm:text-xl line-clamp-1 group-hover:text-blue-300 transition drop-shadow-md">
                                            {{ $project->name }}
                                        </h3>
                                        <p class="text-[11px] sm:text-xs text-slate-200 line-clamp-1 flex items-center gap-1.5 mt-1 drop-shadow-md">
                                            <i class="fa-solid fa-location-dot text-rose-400 text-xs shrink-0"></i>
                                            <span>{{ $project->location_detail ?? ($project->address ?: 'Nam An Khánh, Hoài Đức, Hà Nội') }}</span>
                                        </p>
                                    </div>
                                </div>

                                <!-- Thông tin chi tiết dự án -->
                                <div class="p-3.5 sm:p-4 flex-1 flex flex-col justify-between space-y-3">
                                    <div class="space-y-3">
                                        <!-- Thông số tổng quan chi tiết 4 ô cân đối -->
                                        <div class="grid grid-cols-4 gap-2 py-2 px-2.5 bg-slate-50 rounded-xl border border-slate-100 text-center">
                                            <div class="truncate">
                                                <span class="text-[9px] text-slate-400 uppercase font-semibold block">Quy mô</span>
                                                <span class="text-[11px] font-extrabold text-slate-800 truncate block" title="{{ $project->overview_scale }}">{{ $project->overview_scale ?: '...' }}</span>
                                            </div>
                                            <div class="truncate">
                                                <span class="text-[9px] text-slate-400 uppercase font-semibold block">Số lượng</span>
                                                <span class="text-[11px] font-extrabold text-slate-800 block">{{ $project->total_product ? '~' . number_format($project->total_product) : '~3.000' }}</span>
                                            </div>
                                            <div class="truncate">
                                                <span class="text-[9px] text-slate-400 uppercase font-semibold block">Diện tích</span>
                                                <span class="text-[11px] font-extrabold text-slate-800 block">{{ $project->acreage ? $project->acreage . '-' . ($project->acreage_max ?: '122') : '27-122' }}</span>
                                            </div>
                                            <div class="truncate">
                                                <span class="text-[9px] text-slate-400 uppercase font-semibold block">Pháp lý</span>
                                                <span class="text-[11px] font-extrabold text-emerald-700 block truncate" title="{{ $project->legal_status }}">{{ $project->legal_status ?: 'Lâu dài' }}</span>
                                            </div>
                                        </div>

                                        <!-- Chi tiết đơn vị phát triển & loại hình căn hộ -->
                                        <div class="text-[11px] text-slate-600 bg-slate-50/60 p-2.5 rounded-xl border border-slate-100/80 flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-800 truncate">{{ $project->developer ?: 'MIK Group' }}</span>
                                            <span class="text-slate-300">|</span>
                                            <span class="font-semibold text-slate-700 truncate" title="{{ $project->unit_types_text }}">
                                                {{ $project->unit_types_text ?: 'Studio, 1PN, 2PN, 3PN' }}
                                            </span>
                                        </div>


                                        @if(!empty($project->description))
                                            <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed flex items-start gap-1.5 px-0.5">
                                                <i class="fa-solid fa-quote-left text-slate-300 text-[10px] shrink-0 mt-0.5"></i>
                                                <span>{{ $project->description }}</span>
                                            </p>
                                        @endif
                                    </div>

                                    <!-- Hàng nút hành động -->
                                    <div class="pt-2.5 border-t border-slate-100 flex items-center gap-2">
                                        @if($project->has_any_feature ?? false)
                                            <button 
                                                type="button" 
                                                id="btn-project-locator-{{ $project->id }}"
                                                @click="selectProjectAndSwitchLocator({{ $project->id }}, '{{ addslashes($project->name) }}', '{{ addslashes($project->slug ?? ('du-an-' . $project->id)) }}')"
                                                class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition whitespace-nowrap"
                                            >
                                                @if($project->unit_locator_count > 0)
                                                    <i class="fa-solid fa-map-location-dot"></i>
                                                    <span>Xem Sơ đồ Chỉ căn ({{ $project->unit_locator_count }})</span>
                                                @elseif($project->has_map3d ?? false)
                                                    <i class="fa-solid fa-cubes"></i>
                                                    <span>Xem Bản đồ 3D</span>
                                                @else
                                                    <i class="fa-solid fa-table-cells-large"></i>
                                                    <span>Xem Bảng hàng Online</span>
                                                @endif
                                            </button>
                                        @else
                                            <button 
                                                type="button" 
                                                @click="openConsultationModal('{{ addslashes($project->name) }}')"
                                                class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition"
                                            >
                                                <i class="fa-solid fa-envelope"></i>
                                                <span>Nhận báo giá dự án</span>
                                            </button>
                                        @endif

                                        <button 
                                            type="button" 
                                            @click="openConsultationModal('{{ addslashes($project->name) }}')"
                                            class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-600 text-xs font-bold transition border border-slate-200 flex items-center gap-1.5 shrink-0"
                                            title="Tư vấn dự án này"
                                        >
                                            <i class="fa-regular fa-comment-dots text-blue-600"></i>
                                            <span class="hidden sm:inline">Tư vấn</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        </div>
                    </div>
                </div>

                <!-- ============================================================== -->
                <!-- MENU 2: SƠ ĐỒ CHỈ CĂN BẤT ĐỘNG SẢN TƯƠNG TÁC (UNIT LOCATOR)     -->
                <!-- ============================================================== -->
                <div x-show="activeMenu === 'locator'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="h-full flex flex-col min-h-0 overflow-hidden space-y-2">
                    
                    <!-- THANH ĐIỀU HƯỚNG PHÂN HỆ DỰ ÁN (SUBTABS: CHỈ CĂN - MẶT BẰNG - BẢNG HÀNG) -->
                    <!-- Nằm ngay dưới top header, gồm 3 nút: Chỉ căn, Mặt bằng, Bảng hàng (ứng với từng dự án) -->
                    <div class="shrink-0 bg-white px-3 py-1.5 rounded-xl border border-slate-200/90 shadow-sm flex items-center justify-between gap-2">
                        <!-- Nhóm nút chuyển subtab -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <div x-show="map3dUrls[currentProject?.id]" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-2 py-1 text-white">
                                <span class="rounded-md bg-gradient-to-br from-amber-400 to-rose-600 px-1.5 py-1 text-[10px] font-black">3D</span>
                                <span class="max-w-[180px] truncate text-xs font-extrabold" x-text="map3dBrands[currentProject?.id] || currentProject?.name"></span>
                            </div>
                            <!-- Nút 0: Vị trí (Bản đồ 3D) -->
                            <button 
                                type="button" 
                                @click="switchLocatorSubTab('location')" 
                                :class="locatorSubTab === 'location' ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-500/25' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                            >
                                <i class="fa-solid fa-location-dot text-[11px]" :class="locatorSubTab === 'location' ? 'text-white' : 'text-indigo-600'"></i>
                                <span>Vị trí</span>
                                <span 
                                    :class="locatorSubTab === 'location' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-700'" 
                                    class="px-1.5 py-0.2 rounded-full text-[9px] font-extrabold"
                                >3D</span>
                            </button>

                            <!-- Nút 1: Chỉ căn -->
                            <button 
                                type="button"
                                @click="switchLocatorSubTab('units')" 
                                :class="locatorSubTab === 'units' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/25' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                            >
                                <i class="fa-solid fa-shapes text-[11px]"></i>
                                <span>Chỉ căn</span>
                                <span 
                                    :class="locatorSubTab === 'units' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'" 
                                    class="px-1.5 py-0.2 rounded-full text-[10px]"
                                    x-text="unitsList.length"
                                ></span>
                            </button>

                            <!-- Nút 2: Mặt bằng -->
                            <button 
                                type="button"
                                @click="switchLocatorSubTab('floorplans')" 
                                :class="locatorSubTab === 'floorplans' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/25' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                            >
                                <i class="fa-regular fa-map text-[11px]"></i>
                                <span>Mặt bằng</span>
                                <span 
                                    :class="locatorSubTab === 'floorplans' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'" 
                                    class="px-1.5 py-0.2 rounded-full text-[10px]"
                                    x-text="floorplansList.length"
                                ></span>
                            </button>

                            <!-- Nút 3: Bảng hàng (ứng với từng dự án) -->
                            <button 
                                type="button"
                                x-show="hasInventoryActive"
                                @click="switchLocatorSubTab('inventory')" 
                                :class="locatorSubTab === 'inventory' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-500/25' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
                            >
                                <i class="fa-solid fa-table-cells-large text-[11px]" :class="locatorSubTab === 'inventory' ? 'text-white' : 'text-emerald-600'"></i>
                                <span>Bảng hàng</span>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded-full text-[9px] font-extrabold uppercase"
                                    :class="locatorSubTab === 'inventory' ? 'bg-white/25 text-white' : 'bg-emerald-100 text-emerald-700'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="locatorSubTab === 'inventory' ? 'bg-white' : 'bg-emerald-500 animate-pulse'"></span>
                                    Live
                                </span>
                            </button>
                        </div>

                        <!-- Thông tin phụ bên phải: Dự án đang xem + nút làm mới nếu ở tab Bảng hàng -->
                        <div class="flex items-center gap-2 text-xs">
                            <template x-if="locatorSubTab === 'inventory' && hasInventoryActive">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-slate-500 hidden sm:inline">
                                        Đồng bộ: <strong class="text-slate-700" x-text="sheetLastUpdated || 'Vừa xong'"></strong>
                                    </span>
                                    <button 
                                        type="button" 
                                        @click="refreshGoogleSheetData()" 
                                        :disabled="sheetLoading"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-bold transition flex items-center gap-1.5"
                                        title="Đồng bộ lại từ Google Sheet"
                                    >
                                        <i class="fa-solid fa-arrows-rotate text-[10px]" :class="sheetLoading ? 'animate-spin' : ''"></i>
                                        <span class="hidden sm:inline" x-text="sheetLoading ? 'Đang tải...' : 'Làm mới'"></span>
                                    </button>
                                </div>
                            </template>
                            <div class="hidden md:flex items-center gap-1 text-[11px] text-slate-500 pl-2 border-l border-slate-200">
                                <span class="text-slate-400">Dự án:</span>
                                <span class="font-bold text-slate-800 truncate max-w-[200px]" x-text="currentProject.name"></span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB CON 0: VỊ TRÍ - BẢN ĐỒ 3D DỰ ÁN (MAPBOX GL JS + THREEBOX) -->
                    <div x-show="locatorSubTab === 'location'" class="flex-1 min-h-0 flex flex-col h-full overflow-hidden">
                        <template x-if="map3dUrls[currentProject.id] && locatorSubTab === 'location' && activeMenu === 'locator'">
                            <iframe :src="map3dUrls[currentProject.id]" title="Bản đồ 3D dự án" allowfullscreen
                                    class="block flex-1 w-full min-h-0 rounded-2xl border border-slate-200/80 bg-slate-900"></iframe>
                        </template>
                        <div x-show="!map3dUrls[currentProject.id]" class="relative flex-1 w-full rounded-2xl overflow-hidden border border-slate-200/80 shadow-sm bg-slate-900 min-h-[420px]">
                            <!-- Token Missing Notice -->
                            <template x-if="map3dReady && !map3dToken">
                                <div class="absolute inset-0 z-30 bg-slate-900/90 flex items-center justify-center p-6 text-center">
                                    <div class="max-w-md bg-white rounded-2xl p-6 space-y-3 shadow-xl">
                                        <div class="w-11 h-11 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mx-auto text-lg">
                                            <i class="fa-solid fa-cubes"></i>
                                        </div>
                                        <h4 class="text-sm font-bold text-slate-800">Bản đồ 3D đang được cập nhật</h4>
                                        <p class="text-xs text-slate-500 leading-relaxed">
                                            Tính năng Bản đồ 3D cho dự án đang được quản trị viên hoàn thiện cấu hình. Bạn có thể xem thông tin chi tiết căn hộ tại mục <strong>Chỉ căn</strong>.
                                        </p>
                                        <button type="button" @click="switchLocatorSubTab('units')" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">
                                            Xem Sơ đồ Chỉ căn
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <!-- Loading Overlay -->
                            <div x-show="map3dLoading" class="absolute inset-0 z-20 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center">
                                <div class="bg-white/95 px-4 py-2.5 rounded-xl shadow-lg flex items-center gap-2.5 text-xs font-bold text-slate-700">
                                    <i class="fa-solid fa-spinner fa-spin text-blue-600"></i>
                                    <span>Đang tải bản đồ 3D dự án...</span>
                                </div>
                            </div>

                            <!-- Top-Left Overlay: Quỹ căn pill -->
                            <div class="absolute top-3 left-3 z-10 flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    @click="switchLocatorSubTab('units')"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/95 hover:bg-white text-slate-800 shadow-lg border border-slate-200/80 backdrop-blur text-xs font-bold transition transform hover:scale-[1.02]"
                                    title="Xem danh sách quỹ căn chi tiết"
                                >
                                    <span class="text-slate-600">Quỹ căn</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-emerald-600 font-extrabold">
                                        Còn <span x-text="map3dAvailableCount">0</span> căn
                                    </span>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                                </button>

                                <div class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-full bg-slate-900/75 text-white backdrop-blur text-xs font-semibold shadow-md">
                                    <i class="fa-solid fa-building text-amber-400"></i>
                                    <span x-text="currentProject.name"></span>
                                </div>

                                <div
                                    x-show="map3dHoveredZoneName"
                                    x-cloak
                                    x-transition.opacity.duration.150ms
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-slate-900/90 text-white backdrop-blur text-xs font-bold shadow-lg border border-white/15"
                                >
                                    <span class="w-2.5 h-2.5 rounded-full animate-pulse" :style="'background:' + map3dHoveredZoneColor"></span>
                                    <span x-text="map3dHoveredZoneName"></span>
                                    <span class="text-[10px] text-slate-300 font-normal">• Bấm để xem chi tiết</span>
                                </div>
                            </div>

                            <!-- Top-Right Overlay: 2D/3D Toggle & Reset View -->
                            <div class="absolute top-3 right-14 z-10 flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="toggleMap3dDimension()"
                                    class="px-3 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-800 shadow-md border border-slate-200 text-xs font-extrabold transition"
                                    x-text="map3dIs3D ? '2D' : '3D'"
                                    title="Chuyển đổi góc nhìn 2D / 3D"
                                ></button>
                                <button
                                    type="button"
                                    @click="resetMap3dCamera()"
                                    class="px-2.5 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-700 shadow-md border border-slate-200 text-xs font-bold transition"
                                    title="Về góc nhìn mặc định của dự án"
                                >
                                    <i class="fa-solid fa-crosshairs"></i>
                                </button>
                            </div>

                            <!-- Bottom-Left Overlay: Nút Ẩn/Hiện khối xám -->
                            <div class="absolute bottom-4 left-3 z-10 flex items-center bg-white/95 backdrop-blur p-1 rounded-xl shadow-lg border border-slate-200/80">
                                <button
                                    type="button"
                                    @click="toggleMap3dBlocks()"
                                    :class="map3dShowBlocks ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                    class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition inline-flex items-center gap-1.5"
                                    title="Bật/tắt các khối nhà xám xung quanh"
                                >
                                    <i class="fa-solid fa-cubes"></i>
                                    <span x-text="map3dShowBlocks ? 'Ẩn khối xám' : 'Hiện khối xám'"></span>
                                </button>
                            </div>

                            <!-- Popup chi tiết Phân khu khi click -->
                            <template x-if="map3dSelectedZone">
                                <div class="absolute inset-0 z-30 bg-slate-900/35 backdrop-blur-[1px] flex items-center justify-center p-4" @click.self="closeMap3dZonePopup()">
                                    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-[fadeIn_0.15s_ease-out]">
                                        <div class="h-1.5 w-full" :style="'background:' + (map3dSelectedZone.color || '#f59e0b')"></div>
                                        <div class="p-5 space-y-3.5">
                                            <div class="flex items-start justify-between gap-3">
                                                <div>
                                                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 mb-1">
                                                        <span class="w-2 h-2 rounded-full" :style="'background:' + (map3dSelectedZone.color || '#f59e0b')"></span>
                                                        <span>Phân khu dự án</span>
                                                    </div>
                                                    <h4 class="text-base font-extrabold text-slate-900" x-text="map3dSelectedZone.name"></h4>
                                                    <p x-show="map3dSelectedZone.subtitle" class="text-xs font-medium text-slate-500 mt-0.5" x-text="map3dSelectedZone.subtitle"></p>
                                                </div>
                                                <button type="button" @click="closeMap3dZonePopup()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition">
                                                    <i class="fa-solid fa-xmark text-xs"></i>
                                                </button>
                                            </div>

                                            <div x-show="map3dSelectedZone.area || map3dSelectedZone.units_count || map3dSelectedZone.price_range" class="grid grid-cols-3 gap-2">
                                                <div x-show="map3dSelectedZone.area" class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                                    <p class="text-[10px] text-slate-400 font-semibold">Quy mô</p>
                                                    <p class="text-xs font-bold text-slate-800 mt-0.5" x-text="map3dSelectedZone.area"></p>
                                                </div>
                                                <div x-show="map3dSelectedZone.units_count" class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                                    <p class="text-[10px] text-slate-400 font-semibold">Số lượng</p>
                                                    <p class="text-xs font-bold text-slate-800 mt-0.5" x-text="map3dSelectedZone.units_count"></p>
                                                </div>
                                                <div x-show="map3dSelectedZone.price_range" class="p-2.5 rounded-xl bg-amber-50 border border-amber-100">
                                                    <p class="text-[10px] text-amber-600 font-semibold">Giá tham khảo</p>
                                                    <p class="text-xs font-bold text-amber-700 mt-0.5" x-text="map3dSelectedZone.price_range"></p>
                                                </div>
                                            </div>

                                            <p x-show="map3dSelectedZone.description" class="text-xs text-slate-600 leading-relaxed whitespace-pre-line" x-text="map3dSelectedZone.description"></p>

                                            <div class="flex items-center gap-2 pt-1">
                                                <button type="button" @click="closeMap3dZonePopup(); switchLocatorSubTab('units')" class="flex-1 py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
                                                    <i class="fa-solid fa-layer-group"></i>
                                                    <span>Xem Sơ đồ Chỉ căn</span>
                                                </button>
                                                <button type="button" @click="closeMap3dZonePopup(); consultationModalOpen = true" class="py-2 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                                    <i class="fa-regular fa-comment-dots mr-1"></i>Tư vấn
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Map Container -->
                            <div id="frontend-map-3d" class="w-full h-full"></div>
                        </div>
                    </div>

                    <!-- TAB CON 1: SƠ ĐỒ CHỈ CĂN CHI TIẾT (2 CỘT: CỘT ĐẦU DANH SÁCH CĂN HỘ, BÊN CÒN LẠI HIỂN THỊ ẢNH CHỈ CĂN) -->
                    <!-- 100% HIỂN THỊ TRÊN 1 MÀN HÌNH KHÔNG CẦN LĂN CHUỘT -->
                    <div x-show="locatorSubTab === 'units'" class="flex-1 min-h-0 grid grid-cols-12 gap-2 h-full overflow-hidden">
                        
                        <!-- CỘT 1 (CỘT ĐẦU): DANH SÁCH CĂN HỘ & BỘ LỌC TÌM KIẾM -->
                        <div class="col-span-12 lg:col-span-4 xl:col-span-3 bg-white rounded-xl border border-slate-200/90 shadow-sm p-2 flex flex-col h-full overflow-hidden">
                            <!-- Tiêu đề & Tổng số căn -->
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 shrink-0 mb-1.5">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800 uppercase tracking-wider">
                                    <i class="fa-solid fa-shapes text-blue-600 text-xs"></i>
                                    <span>Danh Sách Căn Hộ</span>
                                </div>
                                <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">
                                    <span x-text="filteredUnits.length"></span> Căn
                                </span>
                            </div>

                            <!-- Bộ lọc tìm kiếm nhanh 3 cột gọn gàng -->
                            <div class="pb-2 border-b border-slate-100 shrink-0">
                                <div class="grid grid-cols-3 gap-1.5">
                                    <!-- Ô tìm kiếm mã căn hoặc trục căn (chiếm 2 cột) -->
                                    <div class="col-span-2 relative">
                                        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                        <input 
                                            type="text" 
                                            x-model="unitFilter.search" 
                                            @input="if (filteredUnits.length > 0 && (!selectedUnit || !filteredUnits.some(u => u.id === selectedUnit.id))) selectedUnit = filteredUnits[0]"
                                            placeholder="Tìm mã căn, trục căn..." 
                                            class="w-full pl-7 pr-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:ring-1 focus:ring-blue-500 focus:outline-none"
                                        >
                                    </div>

                                    <!-- Loại căn (chiếm 1 cột) -->
                                    <select 
                                        x-model="unitFilter.type" 
                                        @change="if (filteredUnits.length > 0 && (!selectedUnit || !filteredUnits.some(u => u.id === selectedUnit.id))) selectedUnit = filteredUnits[0]"
                                        class="w-full px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-[11px] focus:ring-1 focus:ring-blue-500 font-medium text-slate-700 truncate"
                                    >
                                        <option value="">Tất cả Loại</option>
                                        <template x-for="tp in availableTypes" :key="tp">
                                            <option :value="tp" x-text="tp"></option>
                                        </template>
                                    </select>

                                    <!-- Tòa (chiếm 1 cột) -->
                                    <select 
                                        x-model="unitFilter.block" 
                                        @change="if (filteredUnits.length > 0 && (!selectedUnit || !filteredUnits.some(u => u.id === selectedUnit.id))) selectedUnit = filteredUnits[0]"
                                        class="w-full px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-[11px] focus:ring-1 focus:ring-blue-500 font-medium text-slate-700 truncate"
                                    >
                                        <option value="">Tất cả Tòa</option>
                                        <template x-for="blk in availableBlocks" :key="blk">
                                            <option :value="blk" x-text="'Tòa ' + blk"></option>
                                        </template>
                                    </select>

                                    <!-- Tầng (chiếm 1 cột) -->
                                    <select 
                                        x-model="unitFilter.floor" 
                                        @change="if (filteredUnits.length > 0 && (!selectedUnit || !filteredUnits.some(u => u.id === selectedUnit.id))) selectedUnit = filteredUnits[0]"
                                        class="w-full px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-[11px] focus:ring-1 focus:ring-blue-500 font-medium text-slate-700 truncate"
                                    >
                                        <option value="">Tất cả Tầng</option>
                                        <template x-for="flr in availableFloors" :key="flr">
                                            <option :value="flr" x-text="'Tầng ' + flr"></option>
                                        </template>
                                    </select>

                                    <!-- Trục căn (chiếm 1 cột) -->
                                    <select 
                                        x-model="unitFilter.axis" 
                                        @change="if (filteredUnits.length > 0 && (!selectedUnit || !filteredUnits.some(u => u.id === selectedUnit.id))) selectedUnit = filteredUnits[0]"
                                        class="w-full px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-[11px] focus:ring-1 focus:ring-blue-500 font-medium text-slate-700 truncate"
                                    >
                                        <option value="">Tất cả Trục</option>
                                        <template x-for="ax in availableAxes" :key="ax">
                                            <option :value="ax" x-text="'Trục ' + ax"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <!-- Danh sách các căn hộ để click chọn (Cuộn dọc) -->
                            <div class="flex-1 min-h-0 overflow-y-auto space-y-1.5 custom-scroll pr-0.5 pt-1.5">
                                <template x-for="unit in filteredUnits" :key="unit.id">
                                    <button 
                                        type="button" 
                                        @click="selectedUnit = unit; if (window.innerWidth < 1024) mobileUnitPanelOpen = true"
                                        :class="selectedUnit && selectedUnit.id === unit.id ? 'bg-blue-600 text-white shadow-sm border-blue-600 ring-1 ring-blue-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                                        class="w-full p-2.5 rounded-lg border text-left transition-all duration-150 flex flex-col gap-0.5 group"
                                    >
                                        <div class="flex items-center justify-between w-full">
                                            <p class="text-[13px] font-extrabold truncate leading-tight" x-text="unit.unit_code"></p>
                                            <!-- TẠM ẨN: badge tình trạng căn hộ (bỏ class 'hidden' để hiện lại) -->
                                            <span 
                                                class="hidden px-1.5 py-0.5 rounded text-[9px] font-bold border shrink-0"
                                                :class="selectedUnit && selectedUnit.id === unit.id ? 'bg-white/20 text-white border-white/30' : {
                                                    'bg-emerald-50 text-emerald-700 border-emerald-200': unit.status === 'available',
                                                    'bg-amber-50 text-amber-700 border-amber-200': unit.status === 'reserved' || unit.status === 'deposited',
                                                    'bg-rose-50 text-rose-700 border-rose-200': unit.status === 'sold'
                                                }"
                                                x-text="unit.status === 'available' ? 'Trống' : (unit.status === 'sold' ? 'Đã bán' : 'Cọc')"
                                            ></span>
                                        </div>
                                        <div class="flex items-center justify-between w-full">
                                            <p 
                                                :class="selectedUnit && selectedUnit.id === unit.id ? 'text-blue-100' : 'text-slate-500'"
                                                class="text-[11px] truncate leading-snug" 
                                                x-text="(unit.block ? 'Tòa ' + unit.block + ' ' : '') + '• T' + (unit.floor || '-') + (unit.unit_axis ? ' • Trục ' + unit.unit_axis : '') + ' • ' + (unit.unit_type || '2PN') + (unit.area ? ' • ' + unit.area + 'm²' : '')"
                                            ></p>
                                            <p 
                                                :class="selectedUnit && selectedUnit.id === unit.id ? 'text-amber-200 font-extrabold' : 'text-blue-600 font-extrabold'"
                                                class="text-[12px] truncate leading-snug"
                                                x-text="unit.price_text || unit.display_price || 'Liên hệ'"
                                            ></p>
                                        </div>
                                    </button>
                                </template>

                                <!-- Không tìm thấy căn nào -->
                                <div x-show="filteredUnits.length === 0" class="p-6 text-center text-slate-400">
                                    <i class="fa-solid fa-filter-circle-xmark text-xl mb-1 text-slate-300 block"></i>
                                    <p class="text-xs font-semibold text-slate-600">Không tìm thấy căn phù hợp</p>
                                    <button 
                                        type="button" 
                                        @click="resetUnitFilters(); if (unitsList.length > 0) selectedUnit = unitsList[0];" 
                                        class="mt-2 px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white text-[11px] rounded-lg font-bold transition"
                                    >
                                        Đặt lại bộ lọc
                                    </button>
                                </div>
                            </div>

                            <div class="pt-1.5 mt-1 border-t border-slate-100 text-[10px] text-slate-400 shrink-0">
                                Click căn hộ để xem sơ đồ chỉ căn chi tiết.
                            </div>
                        </div>

                        <!-- CỘT 2 (BÊN CÒN LẠI): HIỂN THỊ ẢNH POSTER & SƠ ĐỒ CHỈ CĂN CHI TIẾT (CO DÃN 100% VỪA MÀN HÌNH - KHÔNG CUỘN) -->
                        <!-- Mobile: lớp nền mờ khi panel mở -->
                        <div x-show="mobileUnitPanelOpen" x-transition.opacity @click="mobileUnitPanelOpen = false" class="lg:hidden fixed inset-0 z-[60] bg-black/40" style="display:none"></div>
                        <div
                            @keydown.escape.window="mobileUnitPanelOpen = false"
                            :class="mobileUnitPanelOpen ? 'translate-x-0' : 'translate-x-full'"
                            class="fixed bottom-0 right-0 left-10 max-h-[100dvh] overflow-y-auto rounded-tl-2xl z-[61] translate-x-full transition-transform duration-300 ease-out lg:static lg:z-auto lg:translate-x-0 lg:transition-none col-span-12 lg:col-span-8 xl:col-span-9 bg-white lg:rounded-xl border-0 lg:border border-slate-200/90 shadow-2xl lg:shadow-sm p-2 flex flex-col lg:h-full lg:max-h-none lg:overflow-hidden"
                        >
                            <!-- Mobile: thanh tiêu đề + nút đóng để chọn căn khác -->
                            <div class="lg:hidden flex items-center justify-between gap-2 pb-2 mb-2 border-b border-slate-100 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-slate-900 truncate" x-text="selectedUnit ? selectedUnit.unit_code : 'Sơ đồ chỉ căn'"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-show="selectedUnit" x-text="selectedUnit ? ((selectedUnit.block ? 'Tòa ' + selectedUnit.block + ' • ' : '') + 'T' + (selectedUnit.floor || '-') + (selectedUnit.area ? ' • ' + selectedUnit.area + 'm²' : '')) : ''"></p>
                                </div>
                                <button type="button" @click="mobileUnitPanelOpen = false" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition" title="Đóng để chọn căn khác">
                                    <i class="fa-solid fa-xmark text-sm"></i>
                                    <span>Đóng</span>
                                </button>
                            </div>
                            <template x-if="selectedUnit">
                                <div class="lg:flex-1 lg:h-full flex flex-col lg:min-h-0 lg:overflow-hidden">
                                    
                                    <!-- Khung hiển thị ảnh Poster/Sơ đồ chỉ căn. Mobile: ôm sát ảnh (cao theo tỉ lệ ảnh). Desktop: vừa khung, không cuộn -->
                                    <div class="relative w-full overflow-hidden group lg:flex-1 lg:min-h-0 lg:flex lg:items-center lg:justify-center lg:bg-[#fdfaf6] lg:rounded-lg lg:border lg:border-slate-200 lg:py-8 lg:px-4 lg:[container-type:size]">
                                        <!-- Nút tải về góc trên bên phải -->
                                        <button type="button" @click="downloadSelectedPoster()" :disabled="isDownloadingPoster" class="absolute top-2 right-2 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md transition disabled:opacity-75 disabled:cursor-wait" title="Tải ảnh Poster chỉ căn">
                                            <i class="fa-solid" :class="isDownloadingPoster ? 'fa-spinner fa-spin text-xs' : 'fa-download text-[11px]'"></i>
                                            <span x-text="isDownloadingPoster ? 'Đang tạo...' : 'Tải về'">Tải về</span>
                                        </button>
                                        <template x-if="getSelectedPosterLayout()">
                                            <div class="relative shrink-0 overflow-hidden rounded-md lg:shadow-xl ring-1 ring-black/5 w-full lg:w-[min(100cqw,calc(100cqh*var(--ar)))]" :style="'--ar:' + getSelectedPosterLayout().width + '/' + getSelectedPosterLayout().height + ';aspect-ratio:' + getSelectedPosterLayout().width + '/' + getSelectedPosterLayout().height + ';container-type:inline-size;background:linear-gradient(145deg,#3f1703,#7c2d05,#270e02)'">
                                                <img x-show="getSelectedPosterLayout().background" :src="getSelectedPosterLayout().background" class="absolute inset-0 w-full h-full object-fill pointer-events-none" :alt="selectedUnit.unit_code + ' poster background'">
                                                <template x-for="image in getSelectedPosterLayout().images" :key="image.id">
                                                    <img x-show="image.source" :src="image.source" :style="posterImageStyle(image)" class="absolute select-none pointer-events-none" :alt="image.id">
                                                </template>
                                                <template x-for="text in getSelectedPosterLayout().texts" :key="text.key">
                                                    <div :style="posterTextStyle(text)" class="absolute leading-none whitespace-nowrap" :class="text.badge ? 'inline-flex items-center justify-center px-[0.45cqw] py-[0.25cqw]' : ''" x-text="text.value"></div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="!getSelectedPosterLayout() && getSelectedPosterSource()">
                                            <img :src="getSelectedPosterSource()" :alt="selectedUnit.unit_code" class="block w-full h-auto lg:absolute lg:inset-0 lg:h-full object-contain lg:p-2 select-none cursor-zoom-in" @click="openLightbox(getSelectedPosterSource(), 'Sơ đồ chi tiết Căn hộ ' + selectedUnit.unit_code)" loading="lazy">
                                        </template>
                                        <template x-if="!getSelectedPosterLayout() && !getSelectedPosterSource()">
                                            <div class="flex flex-col items-center justify-center text-slate-500 py-12 lg:py-0">
                                                <i class="fa-regular fa-image text-3xl mb-1"></i>
                                                <span class="text-xs">Chưa có ảnh sơ đồ chỉ căn</span>
                                            </div>
                                        </template>

                                    </div>

                                </div>
                            </template>

                            <!-- Trạng thái trống nếu chưa có căn nào được chọn -->
                            <template x-if="!selectedUnit">
                                <div class="h-full flex flex-col items-center justify-center p-8 text-center text-slate-400">
                                    <i class="fa-solid fa-shapes text-3xl mb-2 text-slate-300"></i>
                                    <p class="text-xs font-bold text-slate-600">Chưa chọn căn hộ</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Vui lòng chọn một căn hộ ở danh sách bên trái để xem sơ đồ chỉ căn.</p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- TAB CON 2: SƠ ĐỒ MẶT BẰNG TỔNG THỂ (2 CỘT: CỘT ĐẦU TÊN MẶT BẰNG, BÊN CÒN LẠI HIỂN THỊ ẢNH MẶT BẰNG) -->
                    <!-- 100% HIỂN THỊ TRÊN 1 MÀN HÌNH KHÔNG CẦN LĂN CHUỘT -->
                    <div x-show="locatorSubTab === 'floorplans'" class="flex-1 min-h-0 grid grid-cols-12 gap-2 h-full overflow-hidden">
                        
                        <!-- CỘT 1 (CỘT ĐẦU): DANH SÁCH TÊN MẶT BẰNG -->
                        <div class="col-span-12 lg:col-span-4 xl:col-span-3 bg-white rounded-xl border border-slate-200/90 shadow-sm p-2 flex flex-col h-full overflow-hidden">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 shrink-0 mb-1.5">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800 uppercase tracking-wider">
                                    <i class="fa-solid fa-layer-group text-blue-600 text-xs"></i>
                                    <span>Danh Sách Mặt Bằng</span>
                                </div>
                                <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">
                                    <span x-text="floorplansList.length"></span> Bản vẽ
                                </span>
                            </div>

                            <!-- Danh sách các tên mặt bằng để click chọn -->
                            <div class="flex-1 min-h-0 overflow-y-auto space-y-1 custom-scroll pr-0.5">
                                <template x-for="(fp, idx) in floorplansList" :key="fp.id">
                                    <button 
                                        type="button" 
                                        @click="selectedFloorplan = fp; if (window.innerWidth < 1024) mobileFloorplanPanelOpen = true"
                                        :class="selectedFloorplan && selectedFloorplan.id === fp.id ? 'bg-blue-600 text-white shadow-sm border-blue-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                                        class="w-full p-2 rounded-lg border text-left transition-all duration-150 flex items-center justify-between group"
                                    >
                                        <div class="flex items-center gap-2 min-w-0">
                                            <div 
                                                :class="selectedFloorplan && selectedFloorplan.id === fp.id ? 'bg-white/20 text-white' : 'bg-blue-100/60 text-blue-600'"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-xs shrink-0"
                                            >
                                                <i class="fa-regular fa-map text-[11px]"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold truncate leading-tight" x-text="fp.name"></p>
                                                <p 
                                                    :class="selectedFloorplan && selectedFloorplan.id === fp.id ? 'text-blue-100' : 'text-slate-400'"
                                                    class="text-[10px] truncate mt-0.5" 
                                                    x-text="(fp.block ? 'Tòa ' + fp.block + ' ' : '') + (fp.floor_range ? '• Tầng ' + fp.floor_range : 'Mặt bằng tầng điển hình')"
                                                ></p>
                                            </div>
                                        </div>
                                        <i 
                                            :class="selectedFloorplan && selectedFloorplan.id === fp.id ? 'text-white' : 'text-slate-300 group-hover:text-slate-500'"
                                            class="fa-solid fa-chevron-right text-[10px] shrink-0 ml-1"
                                        ></i>
                                    </button>
                                </template>
                            </div>

                            <div class="pt-1.5 mt-1 border-t border-slate-100 text-[10px] text-slate-400 shrink-0">
                                Click tên mặt bằng để đổi bản vẽ.
                            </div>
                        </div>

                        <!-- CỘT 2 (BÊN CÒN LẠI): HIỂN THỊ ẢNH MẶT BẰNG (CO DÃN 100% VỪA MÀN HÌNH - KHÔNG CUỘN) -->
                        <!-- Mobile: lớp nền mờ khi panel mở -->
                        <div x-show="mobileFloorplanPanelOpen" x-transition.opacity @click="mobileFloorplanPanelOpen = false" class="lg:hidden fixed inset-0 z-[60] bg-black/40" style="display:none"></div>
                        <div
                            @keydown.escape.window="mobileFloorplanPanelOpen = false"
                            :class="mobileFloorplanPanelOpen ? 'translate-x-0' : 'translate-x-full'"
                            class="fixed bottom-0 right-0 left-10 max-h-[100dvh] overflow-y-auto rounded-tl-2xl z-[61] translate-x-full transition-transform duration-300 ease-out lg:static lg:z-auto lg:translate-x-0 lg:transition-none col-span-12 lg:col-span-8 xl:col-span-9 bg-white lg:rounded-xl border-0 lg:border border-slate-200/90 shadow-2xl lg:shadow-sm p-2 flex flex-col lg:h-full lg:max-h-none lg:overflow-hidden"
                        >
                            <!-- Mobile: thanh tiêu đề + nút đóng để chọn mặt bằng khác -->
                            <div class="lg:hidden flex items-center justify-between gap-2 pb-2 mb-2 border-b border-slate-100 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-slate-900 truncate" x-text="selectedFloorplan ? selectedFloorplan.name : 'Mặt bằng'"></p>
                                    <p class="text-[11px] text-slate-500 truncate" x-show="selectedFloorplan" x-text="selectedFloorplan ? ((selectedFloorplan.block ? 'Tòa ' + selectedFloorplan.block + ' • ' : '') + (selectedFloorplan.floor_range ? 'Phạm vi: ' + selectedFloorplan.floor_range : 'Bản vẽ kiến trúc')) : ''"></p>
                                </div>
                                <button type="button" @click="mobileFloorplanPanelOpen = false" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition" title="Đóng để chọn mặt bằng khác">
                                    <i class="fa-solid fa-xmark text-sm"></i>
                                    <span>Đóng</span>
                                </button>
                            </div>
                            <template x-if="selectedFloorplan">
                                <div class="lg:flex-1 lg:h-full flex flex-col lg:min-h-0 lg:overflow-hidden">
                                    
                                    <!-- Header thanh công cụ nhỏ gọn trên ảnh mặt bằng (Desktop) -->
                                    <div class="hidden lg:flex items-center justify-between pb-1.5 border-b border-slate-100 shrink-0 mb-1.5 px-1">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" x-text="selectedFloorplan.name"></h3>
                                            <span class="px-2 py-0.2 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                                Bản vẽ chính thức
                                            </span>
                                            <span class="text-[11px] text-slate-400 hidden sm:inline truncate" x-text="(selectedFloorplan.block ? 'Tòa ' + selectedFloorplan.block + ' • ' : '') + (selectedFloorplan.floor_range ? 'Phạm vi: ' + selectedFloorplan.floor_range : 'Bản vẽ kiến trúc')"></span>
                                        </div>

                                        <!-- Các nút xem phóng to & tải ảnh -->
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button 
                                                type="button" 
                                                @click="openLightbox(selectedFloorplan.image_url, selectedFloorplan.name)" 
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition"
                                                title="Xem phóng to toàn màn hình"
                                            >
                                                <i class="fa-solid fa-expand text-[10px]"></i>
                                                <span>Phóng to</span>
                                            </button>
                                            <a 
                                                :href="selectedFloorplan.image_url" 
                                                target="_blank" 
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-semibold transition"
                                                title="Mở ảnh gốc trong tab mới"
                                            >
                                                <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                                                <span class="hidden sm:inline">Tab mới</span>
                                            </a>
                                            <button 
                                                type="button" 
                                                @click="downloadFloorplanImage(selectedFloorplan)" 
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-[11px] font-semibold transition"
                                                title="Tải ảnh mặt bằng"
                                            >
                                                <i class="fa-solid fa-download text-[10px]"></i>
                                                <span class="hidden sm:inline">Tải về</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Khung hiển thị ảnh Mặt bằng. Mobile: ôm sát ảnh. Desktop: vừa khung, không cuộn -->
                                    <div class="relative w-full overflow-hidden group lg:flex-1 lg:min-h-0 lg:flex lg:items-center lg:justify-center lg:bg-[#fdfaf6] lg:rounded-lg lg:border lg:border-slate-200 lg:py-8 lg:px-4">
                                        <!-- Nút tải về góc trên bên phải trên mobile (giống hệt bên Chỉ căn) -->
                                        <div class="lg:hidden absolute top-2 right-2 z-20 flex items-center gap-1.5">
                                            <button type="button" @click="openLightbox(selectedFloorplan.image_url, selectedFloorplan.name)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-700 text-xs font-bold shadow-md transition" title="Phóng to">
                                                <i class="fa-solid fa-expand text-[11px]"></i>
                                                <span>Phóng to</span>
                                            </button>
                                            <button type="button" @click="downloadFloorplanImage(selectedFloorplan)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md transition" title="Tải ảnh mặt bằng">
                                                <i class="fa-solid fa-download text-[11px]"></i>
                                                <span>Tải về</span>
                                            </button>
                                        </div>

                                        <img 
                                            :src="selectedFloorplan.image_url" 
                                            :alt="selectedFloorplan.name" 
                                            class="block w-full h-auto lg:absolute lg:inset-0 lg:h-full object-contain lg:p-2 select-none cursor-zoom-in"
                                            @click="openLightbox(selectedFloorplan.image_url, selectedFloorplan.name)"
                                            loading="lazy"
                                        >
                                        <!-- Nút xem nhanh toàn màn hình trên desktop -->
                                        <button 
                                            type="button" 
                                            @click="openLightbox(selectedFloorplan.image_url, selectedFloorplan.name)" 
                                            class="hidden sm:flex absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-black/75 hover:bg-black text-white text-[10px] font-bold backdrop-blur-sm transition items-center gap-1 shadow opacity-0 group-hover:opacity-100"
                                        >
                                            <i class="fa-solid fa-magnifying-glass-plus text-[9px]"></i>
                                            <span>Click để phóng to</span>
                                        </button>
                                    </div>

                                </div>
                            </template>

                            <!-- Trạng thái trống nếu chưa có mặt bằng -->
                            <template x-if="!selectedFloorplan">
                                <div class="h-full flex flex-col items-center justify-center p-8 text-center text-slate-400">
                                    <i class="fa-regular fa-map text-3xl mb-2 text-slate-300"></i>
                                    <p class="text-xs font-bold text-slate-600">Chưa có mặt bằng</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Vui lòng chọn một mặt bằng ở cột bên trái để hiển thị bản vẽ.</p>
                                </div>
                            </template>
                        </div>

                    </div>

                    <!-- TAB CON 3: BẢNG HÀNG TRỰC TUYẾN DỰ ÁN (GOOGLE SHEET LIVE SYNC) -->
                    <div 
                        x-show="locatorSubTab === 'inventory' && hasInventoryActive" 
                        class="flex-1 min-h-0 flex flex-col overflow-hidden space-y-2"
                    >
                        <!-- TRƯỜNG HỢP 1: DỰ ÁN CHƯA CẤU HÌNH BẢNG HÀNG GOOGLE SHEET -->
                        <div x-show="!hasInventoryConfig" class="flex-1 bg-white rounded-xl border border-slate-200/90 shadow-sm p-8 flex flex-col items-center justify-center text-center">
                            <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center text-2xl mb-3 shadow-inner">
                                <i class="fa-solid fa-table-cells-large"></i>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800">Dự án chưa cấu hình Bảng Hàng Online</h3>
                            <p class="text-xs text-slate-500 mt-1 max-w-md" x-text="sheetError || 'Dự án này chưa được liên kết file Google Sheets bảng hàng trực tuyến trong Quản trị Admin.'"></p>
                            @auth
                            <a :href="'/admin/unit-locators/project/' + currentProject.id" class="mt-4 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition flex items-center gap-2">
                                <i class="fa-solid fa-gear"></i>
                                <span>Cấu hình bảng hàng dự án này</span>
                            </a>
                            @endauth
                        </div>

                        <!-- TRƯỜNG HỢP 2: DỰ ÁN ĐÃ CẤU HÌNH BẢNG HÀNG -->
                        <div x-show="hasInventoryConfig" class="flex-1 min-h-0 flex flex-col overflow-hidden space-y-2">
                    <!-- 1. THANH ĐIỀU KHIỂN & TIÊU ĐỀ BẢNG HÀNG -->
                    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-sm shrink-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-500/10 text-emerald-700 border border-emerald-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>GOOGLE DRIVE LIVE SYNC</span>
                                </span>
                                <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate" x-text="sheetData.title || 'IDC - GIỎ HÀNG ĐỘC QUYỀN THE WIN CITY'"></h2>
                            </div>
                            <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-500">
                                <span>Đồng bộ: <strong class="text-slate-700" x-text="sheetLastUpdated || 'Vừa xong'"></strong></span>
                                <span>•</span>
                                <span x-show="sheetData.name">Giỏ hàng: <strong class="text-blue-600" x-text="sheetData.name"></strong></span>
                            </div>
                        </div>

                        <!-- Thao tác: Làm mới, Mở sheet, CSBH, Xuất CSV -->
                        <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                            <!-- Nút Chuyển Sheet (nếu có nhiều sheets) -->
                            <template x-if="sheetTabs && sheetTabs.length > 1">
                                <div class="flex items-center p-0.5 bg-slate-100 rounded-lg text-xs font-bold">
                                    <template x-for="tab in sheetTabs" :key="tab.name">
                                        <button 
                                            type="button" 
                                            @click="switchSheetTab(tab.name)" 
                                            :class="selectedSheetTab === tab.name ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                            class="px-2.5 py-1 rounded-md transition text-[11px] whitespace-nowrap"
                                            x-text="tab.name"
                                        ></button>
                                    </template>
                                </div>
                            </template>

                            {{-- TẠM ẨN CÁC NÚT: Làm mới, File CSBH, Sheet gốc, Xuất CSV
                            <!-- Nút Làm mới -->
                            <button 
                                type="button" 
                                @click="refreshGoogleSheetData()" 
                                :disabled="sheetLoading"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition disabled:opacity-50"
                                title="Đồng bộ ngay dữ liệu mới nhất từ Google Drive"
                            >
                                <i class="fa-solid fa-arrows-rotate text-xs" :class="sheetLoading ? 'animate-spin' : ''"></i>
                                <span x-text="sheetLoading ? 'Đang tải...' : 'Làm mới'"></span>
                            </button>

                            <!-- Nút CSBH đính kèm -->
                            <a 
                                x-show="sheetData.csbh_link" 
                                :href="sheetData.csbh_link" 
                                target="_blank" 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition"
                                title="Xem Chính Sách Bán Hàng (CSBH) đính kèm"
                            >
                                <i class="fa-solid fa-file-contract text-xs"></i>
                                <span class="hidden md:inline">File CSBH</span>
                            </a>

                            <!-- Nút Mở Google Sheet gốc -->
                            <a 
                                :href="sheetSourceUrl" 
                                target="_blank" 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
                                title="Mở file Google Sheet gốc trên Drive"
                            >
                                <i class="fa-brands fa-google-drive text-emerald-600 text-xs"></i>
                                <span class="hidden sm:inline">Sheet gốc</span>
                            </a>

                            <!-- Nút Xuất CSV -->
                            <button 
                                type="button" 
                                @click="exportSheetCsv()" 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
                                title="Xuất danh sách ra file CSV / Excel"
                            >
                                <i class="fa-solid fa-file-csv text-emerald-600 text-xs"></i>
                                <span class="hidden sm:inline">Xuất CSV</span>
                            </button>
                            --}}
                        </div>
                    </div>

                    <!-- 2. THỐNG KÊ NHANH 4 THẺ & BỘ LỌC ĐA NĂNG -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 shrink-0">
                        <!-- Tổng căn -->
                        <div class="bg-white p-2.5 rounded-xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Tổng Giỏ Hàng</span>
                                <span class="text-base sm:text-lg font-black text-slate-900" x-text="sheetData.stats ? sheetData.stats.total : 0"></span>
                            </div>
                            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-sm font-bold">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                        </div>

                        <!-- Còn hàng / Tồn -->
                        <div class="bg-white p-2.5 rounded-xl border border-emerald-200 bg-emerald-50/20 shadow-sm flex items-center justify-between">
                            <div>
                                <span class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider block">Còn Hàng (Mở bán)</span>
                                <span class="text-base sm:text-lg font-black text-emerald-600" x-text="sheetData.stats ? sheetData.stats.available : 0"></span>
                            </div>
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm font-bold">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                        </div>

                        <!-- Tạm Lock -->
                        <div class="bg-white p-2.5 rounded-xl border border-amber-200 bg-amber-50/20 shadow-sm flex items-center justify-between">
                            <div>
                                <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider block">Tạm Lock</span>
                                <span class="text-base sm:text-lg font-black text-amber-600" x-text="sheetData.stats ? sheetData.stats.locked : 0"></span>
                            </div>
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-sm font-bold">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                        </div>

                        <!-- Đã có cọc -->
                        <div class="bg-white p-2.5 rounded-xl border border-rose-200 bg-rose-50/20 shadow-sm flex items-center justify-between">
                            <div>
                                <span class="text-[11px] font-semibold text-rose-700 uppercase tracking-wider block">Đã Có Cọc</span>
                                <span class="text-base sm:text-lg font-black text-rose-600" x-text="sheetData.stats ? sheetData.stats.deposited : 0"></span>
                            </div>
                            <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-sm font-bold">
                                <i class="fa-solid fa-handshake"></i>
                            </div>
                        </div>
                    </div>

                    <!-- 3. BỘ LỌC TÌM KIẾM NHANH GỌN GÀNG -->
                    <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-sm shrink-0 flex flex-wrap items-center gap-2">
                        <!-- Ô tìm kiếm mã căn / view / thanh toán -->
                        <div class="relative flex-1 min-w-[160px] sm:min-w-[220px]">
                            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input 
                                type="text" 
                                x-model="sheetFilter.search" 
                                placeholder="Tìm mã căn, loại căn, view, thanh toán..." 
                                class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:ring-1 focus:ring-blue-500 focus:outline-none"
                            >
                        </div>

                        <!-- Lọc Trạng thái -->
                        <select 
                            x-model="sheetFilter.status" 
                            class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        >
                            <option value="">Tất cả trạng thái</option>
                            <option value="available">🟢 Còn hàng (Mở bán)</option>
                            <option value="locked">🟡 Tạm lock</option>
                            <option value="deposited">🔴 Đã có cọc</option>
                        </select>

                        <!-- Lọc Loại Căn -->
                        <select 
                            x-model="sheetFilter.type" 
                            class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        >
                            <option value="">Tất cả loại căn</option>
                            <template x-for="t in sheetData.unit_types" :key="t">
                                <option :value="t" x-text="t"></option>
                            </template>
                        </select>

                        <!-- Lọc Hướng -->
                        <select 
                            x-model="sheetFilter.direction" 
                            class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        >
                            <option value="">Tất cả hướng</option>
                            <template x-for="d in sheetData.directions" :key="d">
                                <option :value="d" x-text="'Hướng ' + d"></option>
                            </template>
                        </select>

                        <!-- Lọc Khoảng Giá -->
                        <select 
                            x-model="sheetFilter.priceRange" 
                            class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        >
                            <option value="">Tất cả mức giá</option>
                            <option value="under_2">Dưới 2 tỷ</option>
                            <option value="2_to_2_5">Từ 2.0 - 2.5 tỷ</option>
                            <option value="above_2_5">Trên 2.5 tỷ</option>
                        </select>

                        <!-- Nút Xóa Lọc -->
                        <button 
                            type="button" 
                            x-show="sheetFilter.search || sheetFilter.status || sheetFilter.type || sheetFilter.direction || sheetFilter.priceRange" 
                            @click="sheetFilter = { search: '', status: '', type: '', direction: '', priceRange: '' }" 
                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition flex items-center gap-1"
                        >
                            <i class="fa-solid fa-rotate-left text-[10px]"></i>
                            <span>Đặt lại</span>
                        </button>

                        <!-- Đếm kết quả -->
                        <div class="ml-auto text-xs text-slate-500 font-semibold hidden md:block">
                            Hiển thị: <span class="text-blue-600 font-bold" x-text="filteredSheetUnits.length"></span> / <span x-text="sheetData.units ? sheetData.units.length : 0"></span> căn
                        </div>
                    </div>

                    <!-- 4. BẢNG DỮ LIỆU CUỘN MƯỢT (DATA TABLE) -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm flex-1 min-h-0 flex flex-col overflow-hidden">
                        <div class="overflow-auto flex-1 custom-scroll">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                                    <tr class="text-slate-600 font-bold uppercase tracking-wider text-[11px] select-none">
                                        <th class="py-2.5 px-3 text-center w-12">STT</th>
                                        <th class="py-2.5 px-3 font-extrabold text-slate-900">Mã Căn</th>
                                        <th class="py-2.5 px-3">Tòa / Tầng</th>
                                        <th class="py-2.5 px-3">Loại Căn</th>
                                        <th class="py-2.5 px-3 text-right">DT Thông Thủy</th>
                                        <th class="py-2.5 px-3 text-right">DT Tim Tường</th>
                                        <th class="py-2.5 px-3">Hướng & Tầm View</th>
                                        <th class="py-2.5 px-3 text-right">Giá VN (chưa VAT)</th>
                                        <th class="py-2.5 px-3">Tiến Độ / Thanh Toán</th>
                                        <th class="py-2.5 px-3 text-center">Trạng Thái</th>
                                        {{-- TẠM ẨN: Cột Thao tác
                                        <th class="py-2.5 px-3 text-right">Thao Tác</th>
                                        --}}
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(unit, idx) in filteredSheetUnits" :key="unit.unit_code || idx">
                                        <tr 
                                            class="hover:bg-blue-50/40 transition group"
                                            :class="{
                                                'bg-rose-50/20': unit.status === 'deposited',
                                                'bg-amber-50/20': unit.status === 'locked'
                                            }"
                                        >
                                            <!-- STT -->
                                            <td class="py-2.5 px-3 text-center text-slate-400 font-medium text-[11px]" x-text="unit.stt || (idx + 1)"></td>

                                            <!-- Mã Căn -->
                                            <td class="py-2.5 px-3">
                                                <div class="font-extrabold text-blue-700 text-xs sm:text-sm tracking-wide" x-text="unit.unit_code"></div>
                                                <div class="text-[10px] text-slate-400 font-mono" x-text="'Số nhà ' + (unit.room_number || '-')"></div>
                                            </td>

                                            <!-- Tòa / Tầng -->
                                            <td class="py-2.5 px-3 text-slate-700 font-medium">
                                                <div x-text="(unit.block ? 'Tòa ' + unit.block : '')"></div>
                                                <div class="text-[11px] text-slate-500" x-text="'Tầng ' + unit.floor"></div>
                                            </td>

                                            <!-- Loại Căn -->
                                            <td class="py-2.5 px-3">
                                                <span 
                                                    class="px-2 py-0.5 rounded-md font-bold text-[11px]"
                                                    :class="{
                                                        'bg-blue-100 text-blue-700': unit.unit_type.includes('1PN'),
                                                        'bg-emerald-100 text-emerald-700': unit.unit_type.includes('2PN'),
                                                        'bg-purple-100 text-purple-700': unit.unit_type.includes('3PN') || unit.unit_type.includes('Dualkey'),
                                                        'bg-amber-100 text-amber-700': unit.unit_type.includes('Studio')
                                                    }"
                                                    x-text="unit.unit_type"
                                                ></span>
                                            </td>

                                            <!-- Diện tích thông thủy -->
                                            <td class="py-2.5 px-3 text-right">
                                                <span class="font-extrabold text-slate-900" x-text="unit.net_area"></span>
                                                <span class="text-[11px] text-slate-400 ml-0.5">m²</span>
                                            </td>

                                            <!-- Diện tích tim tường -->
                                            <td class="py-2.5 px-3 text-right text-slate-500">
                                                <span x-text="unit.gross_area"></span>
                                                <span class="text-[10px] text-slate-400 ml-0.5">m²</span>
                                            </td>

                                            <!-- Hướng & View -->
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center gap-1.5 font-bold text-slate-800">
                                                    <i class="fa-solid fa-compass text-amber-500 text-[10px]"></i>
                                                    <span x-text="'Hướng ' + (unit.direction || '-')"></span>
                                                </div>
                                                <div class="text-[11px] text-slate-500 truncate max-w-[200px]" :title="unit.view" x-text="unit.view || '-'"></div>
                                            </td>

                                            <!-- Giá Bán Niêm Yết -->
                                            <td class="py-2.5 px-3 text-right">
                                                <div class="font-black text-blue-600 text-xs sm:text-sm" x-text="unit.price_text"></div>
                                                <div x-show="unit.price_foreign > 0" class="text-[10px] text-slate-400" :title="'Khách nước ngoài: ' + unit.price_foreign_text">
                                                    NN: <span x-text="unit.price_foreign_text"></span>
                                                </div>
                                            </td>

                                            <!-- Thanh toán / CSBH -->
                                            <td class="py-2.5 px-3">
                                                <div class="text-[11px] font-semibold text-slate-700 max-w-[180px] line-clamp-2" :title="unit.payment_method" x-text="unit.payment_method || 'Theo CSBH chuẩn'"></div>
                                                <div x-show="unit.calc_file" class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1 truncate max-w-[180px]">
                                                    <i class="fa-solid fa-paperclip text-[9px] text-slate-400"></i>
                                                    <span x-text="unit.calc_file"></span>
                                                </div>
                                            </td>

                                            <!-- Trạng Thái -->
                                            <td class="py-2.5 px-3 text-center">
                                                <span 
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold border shadow-xs"
                                                    :class="{
                                                        'bg-emerald-50 text-emerald-700 border-emerald-300': unit.status === 'available',
                                                        'bg-amber-50 text-amber-700 border-amber-300': unit.status === 'locked',
                                                        'bg-rose-50 text-rose-700 border-rose-300': unit.status === 'deposited'
                                                    }"
                                                >
                                                    <span 
                                                        class="w-2 h-2 rounded-full"
                                                        :class="{
                                                            'bg-emerald-500 animate-pulse': unit.status === 'available',
                                                            'bg-amber-500': unit.status === 'locked',
                                                            'bg-rose-500': unit.status === 'deposited'
                                                        }"
                                                    ></span>
                                                    <span x-text="unit.status_label"></span>
                                                </span>
                                            </td>

                                            {{-- TẠM ẨN: Cột Thao tác
                                            <!-- Thao Tác -->
                                            <td class="py-2.5 px-3 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <!-- Nút Tính vay -->
                                                    <button 
                                                        type="button" 
                                                        @click="calculateLoanForUnit(unit)" 
                                                        class="px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white font-bold transition flex items-center gap-1 text-[11px]"
                                                        title="Tính dòng tiền vay ngân hàng cho căn này"
                                                    >
                                                        <i class="fa-solid fa-calculator text-[10px]"></i>
                                                        <span class="hidden xl:inline">Tính vay</span>
                                                    </button>

                                                    <!-- Nút Tư vấn -->
                                                    <button 
                                                        type="button" 
                                                        @click="openConsultationModal('The Win City C2.1', unit.unit_code)" 
                                                        class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition text-[11px]"
                                                        title="Đăng ký tư vấn / Giữ chỗ căn này"
                                                    >
                                                        <i class="fa-regular fa-paper-plane text-[10px]"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            --}}
                                        </tr>
                                    </template>

                                    <!-- Khi không có căn nào thỏa mãn -->
                                    <template x-if="filteredSheetUnits.length === 0">
                                        <tr>
                                            <td colspan="11" class="py-12 text-center text-slate-400">
                                                <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-lg mb-2">
                                                    <i class="fa-solid fa-table-list"></i>
                                                </div>
                                                <div class="font-bold text-slate-600 text-sm">Không tìm thấy căn hộ nào phù hợp</div>
                                                <div class="text-xs text-slate-400 mt-1">Vui lòng điều chỉnh hoặc xóa bớt tiêu chí lọc tìm kiếm bên trên.</div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Chân bảng tóm tắt -->
                        <div class="px-4 py-2 bg-slate-50 border-t border-slate-200 text-slate-500 text-xs flex items-center justify-between shrink-0">
                            <div>
                                Nguồn dữ liệu: <a :href="sheetSourceUrl" target="_blank" class="text-blue-600 font-bold hover:underline">Google Spreadsheets (Drive)</a> • Tự động đồng bộ theo thời gian thực
                            </div>
                            <div class="font-semibold text-slate-700">
                                <span class="text-emerald-600 font-bold" x-text="sheetData.stats ? sheetData.stats.available : 0"></span> căn còn mở bán
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>

                </div>

                <!-- ============================================================== -->
                <!-- MENU 4: BẢNG TÍNH VAY MUA NHÀ & LÃI SUẤT (LOAN CALCULATOR)      -->
                <!-- ============================================================== -->
                <div x-show="activeMenu === 'calculator'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="h-full flex flex-col min-h-0 overflow-hidden space-y-2">
                    
                    <div class="bg-white px-3.5 py-2 rounded-xl border border-slate-200/80 shadow-sm shrink-0">
                        <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">Bảng Tính Lãi Suất & Phương Án Vay Ngân Hàng</h2>
                        <p class="text-[10px] text-slate-500">Dự toán kế hoạch tài chính, số tiền trả hàng tháng và hạn mức vay phù hợp.</p>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto custom-scroll pr-1">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                        <!-- Cột nhập thông số tính toán -->
                        <div class="lg:col-span-5 bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                            
                            <!-- Giá trị BĐS -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Giá trị Bất động sản (VNĐ)</label>
                                <div class="relative">
                                    <input 
                                        type="number" 
                                        x-model.number="calc.price" 
                                        @input="recalculateLoan()" 
                                        step="100000000"
                                        class="w-full pl-4 pr-12 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base font-extrabold text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">VNĐ</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <button type="button" @click="calc.price = 3000000000; recalculateLoan()" class="px-2 py-0.5 rounded text-[11px] bg-slate-100 hover:bg-blue-50 hover:text-blue-600 font-semibold text-slate-600">3 Tỷ</button>
                                    <button type="button" @click="calc.price = 5000000000; recalculateLoan()" class="px-2 py-0.5 rounded text-[11px] bg-slate-100 hover:bg-blue-50 hover:text-blue-600 font-semibold text-slate-600">5 Tỷ</button>
                                    <button type="button" @click="calc.price = 6288000000; recalculateLoan()" class="px-2 py-0.5 rounded text-[11px] bg-blue-100 text-blue-700 font-bold">6.28 Tỷ (Imperia)</button>
                                    <button type="button" @click="calc.price = 8000000000; recalculateLoan()" class="px-2 py-0.5 rounded text-[11px] bg-slate-100 hover:bg-blue-50 hover:text-blue-600 font-semibold text-slate-600">8 Tỷ</button>
                                </div>
                            </div>

                            <!-- Tỷ lệ vay -->
                            <div>
                                <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                                    <span>Tỷ lệ vay ngân hàng:</span>
                                    <span class="text-blue-600 font-extrabold" x-text="calc.ratio + '%'"></span>
                                </div>
                                <input 
                                    type="range" 
                                    min="30" 
                                    max="80" 
                                    step="5" 
                                    x-model.number="calc.ratio" 
                                    @input="recalculateLoan()" 
                                    class="w-full accent-blue-600 cursor-pointer"
                                >
                                <div class="flex justify-between text-[10px] text-slate-400 mt-1">
                                    <span>30%</span>
                                    <span>50%</span>
                                    <span>70% (Phổ biến)</span>
                                    <span>80% (Tối đa)</span>
                                </div>
                            </div>

                            <!-- Thời hạn vay -->
                            <div>
                                <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                                    <span>Thời gian vay:</span>
                                    <span class="text-blue-600 font-extrabold" x-text="calc.years + ' Năm (' + (calc.years * 12) + ' tháng)'"></span>
                                </div>
                                <input 
                                    type="range" 
                                    min="5" 
                                    max="35" 
                                    step="5" 
                                    x-model.number="calc.years" 
                                    @input="recalculateLoan()" 
                                    class="w-full accent-blue-600 cursor-pointer"
                                >
                                <div class="flex justify-between text-[10px] text-slate-400 mt-1">
                                    <span>5 năm</span>
                                    <span>15 năm</span>
                                    <span>20 năm</span>
                                    <span>35 năm</span>
                                </div>
                            </div>

                            <!-- Lãi suất vay -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Lãi suất vay ưu đãi (% / năm)</label>
                                <div class="relative">
                                    <input 
                                        type="number" 
                                        x-model.number="calc.interestRate" 
                                        @input="recalculateLoan()" 
                                        step="0.1" 
                                        min="0" 
                                        max="20"
                                        class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-extrabold text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">%</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Lãi suất sau thời gian ưu đãi thường dao động khoảng 8.5% - 10.5%.</p>
                            </div>

                        </div>

                        <!-- Cột kết quả phân tích tài chính -->
                        <div class="lg:col-span-7 space-y-4">
                            
                            <!-- Thẻ tóm tắt kết quả chính -->
                            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white p-6 rounded-3xl shadow-lg space-y-4">
                                <span class="text-xs uppercase font-bold tracking-wider text-blue-300">Dự toán số tiền phải trả tháng đầu tiên</span>
                                <div class="text-3xl sm:text-4xl font-extrabold text-amber-400" x-text="formatCurrency(calc.firstMonthTotal)"></div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-800 text-xs">
                                    <div>
                                        <span class="text-slate-400 block">Vốn tự có cần có (30%):</span>
                                        <span class="text-sm font-bold text-white" x-text="formatCurrency(calc.downPayment)"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block">Số tiền vay ngân hàng:</span>
                                        <span class="text-sm font-bold text-white" x-text="formatCurrency(calc.loanAmount)"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block">Tiền gốc trả / tháng:</span>
                                        <span class="text-sm font-bold text-white" x-text="formatCurrency(calc.monthlyPrincipal)"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Thẻ tư vấn & Ưu đãi ngân hàng đối tác -->
                            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-3">
                                <div class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <i class="fa-solid fa-hand-holding-dollar text-emerald-600"></i>
                                    <span>Gói Hỗ Trợ Lãi Suất Đặc Biệt 0% Từ Chủ Đầu Tư</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Khách hàng sở hữu căn hộ tại <strong>Imperia Sky Park</strong> được hưởng chính sách hỗ trợ lãi suất <strong>0% lên tới 24 tháng</strong>, ân hạn nợ gốc và miễn phí trả nợ trước hạn trong thời gian hỗ trợ lãi suất.
                                </p>
                                <div class="pt-2 flex flex-wrap gap-2">
                                    <button 
                                        type="button" 
                                        @click="openConsultationModal('Imperia Sky Park', 'Tư vấn gói vay 0%')"
                                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow"
                                    >
                                        Đăng ký nhận bảng tính chi tiết từ ngân hàng
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- TẠM ẨN: MENU 5 - TIN TỨC & CẨM NANG BẤT ĐỘNG SẢN
                <div x-show="activeMenu === 'news'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6">
                    
                    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm">
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Tin Tức Thị Trường & Cẩm Nang Bất Động Sản</h2>
                        <p class="text-xs text-slate-500">Cập nhật thông tin quy hoạch, biến động thị trường và kinh nghiệm mua bán căn hộ.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach($articles as $art)
                            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col group">
                                <div class="h-48 overflow-hidden bg-slate-800 relative">
                                    <img 
                                        src="{{ $art['image'] }}" 
                                        alt="{{ $art['title'] }}" 
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        loading="lazy"
                                    >
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-600 text-white">
                                        {{ $art['category'] }}
                                    </span>
                                </div>
                                <div class="p-5 flex-1 flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center gap-3 text-[11px] text-slate-400 mb-2">
                                            <span><i class="fa-regular fa-calendar mr-1"></i> {{ $art['date'] }}</span>
                                            <span>•</span>
                                            <span><i class="fa-regular fa-clock mr-1"></i> {{ $art['read_time'] }}</span>
                                        </div>
                                        <h3 class="font-bold text-base text-slate-900 group-hover:text-blue-600 transition line-clamp-2">
                                            {{ $art['title'] }}
                                        </h3>
                                        <p class="text-xs text-slate-600 mt-2 line-clamp-3 leading-relaxed">
                                            {{ $art['summary'] }}
                                        </p>
                                    </div>
                                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-slate-500">#{{ $art['tag'] }}</span>
                                        <button 
                                            type="button" 
                                            @click="openArticleModal({{ json_encode($art) }})" 
                                            class="text-xs font-bold text-blue-600 hover:text-blue-800 transition"
                                        >
                                            Đọc tiếp <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                </div>
                --}}

                <!-- ============================================================== -->
                <!-- MENU 6: LIÊN HỆ & ĐĂNG KÝ TƯ VẤN                                -->
                <!-- ============================================================== -->
                <div x-show="activeMenu === 'contact'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="h-full flex flex-col min-h-0 overflow-hidden space-y-2">
                    
                    <div class="bg-white px-3.5 py-2 rounded-xl border border-slate-200/80 shadow-sm shrink-0">
                        <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">Liên Hệ & Đăng Ký Tư Vấn Chuyên Sâu</h2>
                        <p class="text-[10px] text-slate-500">Đội ngũ chuyên viên INDOCHINE sẵn sàng hỗ trợ chọn căn, phân tích dòng tiền và thủ tục hợp đồng.</p>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto custom-scroll pr-1">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                        <!-- Form đăng ký nhận tư vấn -->
                        <div class="lg:col-span-7 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm">
                            <h3 class="text-base font-extrabold text-slate-900 mb-4">Gửi Yêu Cầu Tư Vấn Trực Tiếp</h3>
                            
                            <form @submit.prevent="submitConsultationForm()" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Họ và tên của bạn <span class="text-rose-500">*</span></label>
                                    <input 
                                        type="text" 
                                        x-model="consultForm.name" 
                                        required 
                                        placeholder="Ví dụ: Nguyễn Văn An" 
                                        class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Số điện thoại liên hệ <span class="text-rose-500">*</span></label>
                                        <input 
                                            type="tel" 
                                            x-model="consultForm.phone" 
                                            required 
                                            placeholder="Ví dụ: 0989 123 456" 
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email (nếu có)</label>
                                        <input 
                                            type="email" 
                                            x-model="consultForm.email" 
                                            placeholder="email@example.com" 
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Dự án quan tâm</label>
                                        <input 
                                            type="text" 
                                            x-model="consultForm.projectName" 
                                            placeholder="Imperia Sky Park, The Diamond Residence..." 
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Mã căn hộ muốn xem (nếu có)</label>
                                        <input 
                                            type="text" 
                                            x-model="consultForm.unitCode" 
                                            placeholder="Ví dụ: E1.0305, E1.2805..." 
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nhu cầu & Ghi chú thêm</label>
                                    <textarea 
                                        x-model="consultForm.note" 
                                        rows="3" 
                                        placeholder="Ví dụ: Tôi muốn nhận bảng giá chiết khấu thanh toán sớm, và xem chính sách hỗ trợ lãi suất ngân hàng..."
                                        class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    ></textarea>
                                </div>

                                <button 
                                    type="submit" 
                                    :disabled="consultForm.submitting"
                                    class="w-full py-3 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-lg shadow-blue-500/25 transition flex items-center justify-center gap-2"
                                >
                                    <i class="fa-solid fa-paper-plane" x-show="!consultForm.submitting"></i>
                                    <i class="fa-solid fa-circle-notch fa-spin" x-show="consultForm.submitting" x-cloak></i>
                                    <span x-text="consultForm.submitting ? 'Đang gửi thông tin...' : 'Gửi Yêu Cầu Tư Vấn Ngay'"></span>
                                </button>
                            </form>
                        </div>

                        <!-- Thông tin văn phòng & Hỗ trợ -->
                        <div class="lg:col-span-5 space-y-4">
                            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white p-6 sm:p-7 rounded-3xl shadow-lg space-y-4">
                                <h3 class="text-base font-bold text-blue-300">Văn Phòng Giao Dịch INDOCHINE Real Estate</h3>
                                <div class="space-y-3 text-xs text-slate-300">
                                    <div class="flex items-start gap-3">
                                        <i class="fa-solid fa-location-dot text-rose-400 mt-0.5 text-sm"></i>
                                        <div>
                                            <p class="font-bold text-white">Trụ sở chính:</p>
                                            <p>Tòa nhà INDOCHINE Building, Khu đô thị Nam An Khánh, Hoài Đức, Hà Nội</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <i class="fa-solid fa-phone text-emerald-400 mt-0.5 text-sm"></i>
                                        <div>
                                            <p class="font-bold text-white">Tổng đài CSKH & Phản ánh:</p>
                                            <p>1900 8686 - 0989.123.456 (24/7)</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <i class="fa-solid fa-envelope text-blue-400 mt-0.5 text-sm"></i>
                                        <div>
                                            <p class="font-bold text-white">Email tiếp nhận thông tin:</p>
                                            <p>hotro@idc.vn / contact@idc.vn</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <i class="fa-regular fa-clock text-amber-400 mt-0.5 text-sm"></i>
                                        <div>
                                            <p class="font-bold text-white">Thời gian làm việc:</p>
                                            <p>Thứ 2 - Chủ Nhật: 08:00 - 18:30 (Cả ngày lễ)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- FAQ nhanh -->
                            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-3">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Câu hỏi thường gặp</h4>
                                <div class="space-y-2 text-xs">
                                    <details class="p-3 bg-slate-50 rounded-xl cursor-pointer">
                                        <summary class="font-bold text-slate-800">Quy trình đặt cọc giữ chỗ căn hộ như thế nào?</summary>
                                        <p class="mt-2 text-slate-600 leading-relaxed">Khách hàng chọn mã căn trên sơ đồ chỉ căn, liên hệ chuyên viên để khóa căn trên bảng hàng và nộp tiền cọc (thường là 50 triệu - 100 triệu) vào tài khoản chủ đầu tư.</p>
                                    </details>
                                    <details class="p-3 bg-slate-50 rounded-xl cursor-pointer">
                                        <summary class="font-bold text-slate-800">Ảnh chỉ căn 2D/3D có tính pháp lý hay không?</summary>
                                        <p class="mt-2 text-slate-600 leading-relaxed">Hình ảnh chỉ căn được kết xuất từ hồ sơ thiết kế cơ sở và bản vẽ mặt bằng tầng đã được cơ quan có thẩm quyền phê duyệt.</p>
                                    </details>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            </div>

            <!-- FOOTER CƠ BẢN -->
            <footer class="shrink-0 bg-white border-t border-slate-200/80 text-[10px] sm:text-[11px] text-slate-500">
                <div class="max-w-7xl mx-auto w-full px-3 sm:px-6 py-2 flex flex-col sm:flex-row items-center justify-between gap-0.5 sm:gap-3">
                    <p class="whitespace-nowrap">
                        &copy; {{ date('Y') }} <span class="font-bold text-slate-700">INDOCHINE</span> &middot; BĐS &amp; Sơ Đồ Chỉ Căn
                    </p>
                    <p class="hidden sm:block truncate text-slate-400">
                        Thông tin, hình ảnh và giá bán chỉ mang tính tham khảo.
                    </p>
                </div>
            </footer>

        </main>

    </div>

    <!-- ============================================================== -->
    <!-- MODAL 1: THÔNG TIN CHI TIẾT NGƯỜI DÙNG (USER PROFILE MODAL)     -->
    <!-- Mở khi nhấn nút "Thông tin" ở góc dưới bên trái               -->
    <!-- ============================================================== -->
    <div 
        x-show="userInfoModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-title" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <!-- Backdrop -->
            <div 
                x-show="userInfoModalOpen" 
                @click="userInfoModalOpen = false" 
                x-transition:enter="ease-out duration-300" 
                x-transition:enter-start="opacity-0" 
                x-transition:enter-end="opacity-100" 
                x-transition:leave="ease-in duration-200" 
                x-transition:leave-start="opacity-100" 
                x-transition:leave-end="opacity-0" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
            ></div>

            <!-- Modal Panel -->
            <div 
                x-show="userInfoModalOpen" 
                x-transition:enter="ease-out duration-300" 
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave="ease-in duration-200" 
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                class="inline-block w-full max-w-lg my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-3xl border border-slate-100 z-10"
            >
                @auth
                    <!-- Header Modal với Gradient đẹp mắt -->
                    <div class="relative bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-900 p-6 text-white">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-blue-300">Hồ sơ người dùng</span>
                            <button @click="userInfoModalOpen = false" class="text-slate-400 hover:text-white transition">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>
                        <div class="flex items-center gap-4 mt-4">
                            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 border-2 border-white/20 flex items-center justify-center font-extrabold text-2xl text-white shadow-xl">
                                {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-white">{{ auth()->user()->name }}</h3>
                                <p class="text-xs text-slate-300">{{ auth()->user()->email }}</p>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        ● Đang hoạt động
                                    </span>
                                    @if(auth()->user()->isAdmin())
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                            Quản trị viên
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                            Khách hàng / Thành viên
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs bên trong Modal Hồ sơ -->
                    <div class="flex border-b border-slate-200 px-6 pt-3 text-xs font-bold">
                        <button 
                            type="button" 
                            @click="userProfileTab = 'info'" 
                            :class="userProfileTab === 'info' ? 'border-b-2 border-blue-600 text-blue-600 pb-2.5' : 'text-slate-500 hover:text-slate-800 pb-2.5'"
                            class="mr-4 transition"
                        >
                            Thông tin chi tiết
                        </button>
                        <button 
                            type="button" 
                            @click="userProfileTab = 'password'" 
                            :class="userProfileTab === 'password' ? 'border-b-2 border-blue-600 text-blue-600 pb-2.5' : 'text-slate-500 hover:text-slate-800 pb-2.5'"
                            class="transition"
                        >
                            Đổi mật khẩu
                        </button>
                    </div>

                    <!-- TAB 1: THÔNG TIN CHI TIẾT -->
                    <div x-show="userProfileTab === 'info'" class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block mb-0.5">ID Tài khoản</span>
                                <span class="font-bold text-slate-800">#{{ auth()->user()->id }}</span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block mb-0.5">Vai trò hệ thống</span>
                                <span class="font-bold text-slate-800">{{ auth()->user()->role === 'admin' ? 'Administrator' : 'User / Client' }}</span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block mb-0.5">Trạng thái</span>
                                <span class="font-bold text-emerald-600">Đã kích hoạt (Active)</span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block mb-0.5">Ngày tham gia</span>
                                <span class="font-bold text-slate-800">{{ auth()->user()->created_at ? auth()->user()->created_at->format('d/m/Y') : '14/11/2026' }}</span>
                            </div>
                        </div>

                        <!-- Form cập nhật tên và email -->
                        <form @submit.prevent="updateUserProfile()" class="pt-3 border-t border-slate-100 space-y-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tên hiển thị</label>
                                <input 
                                    type="text" 
                                    x-model="profileForm.name" 
                                    required 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Địa chỉ Email</label>
                                <input 
                                    type="email" 
                                    x-model="profileForm.email" 
                                    required 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                            </div>
                            <div class="flex justify-end pt-2">
                                <button 
                                    type="submit" 
                                    :disabled="profileForm.submitting"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow transition flex items-center gap-1.5"
                                >
                                    <i class="fa-solid fa-circle-notch fa-spin" x-show="profileForm.submitting" x-cloak></i>
                                    <span x-text="profileForm.submitting ? 'Đang lưu...' : 'Lưu thay đổi'"></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 2: ĐỔI MẬT KHẨU -->
                    <div x-show="userProfileTab === 'password'" class="p-6 space-y-3 text-xs">
                        <form @submit.prevent="changeUserPassword()" class="space-y-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Mật khẩu hiện tại</label>
                                <input 
                                    type="password" 
                                    x-model="passwordForm.currentPassword" 
                                    required 
                                    placeholder="••••••••" 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Mật khẩu mới</label>
                                <input 
                                    type="password" 
                                    x-model="passwordForm.newPassword" 
                                    required 
                                    placeholder="Tối thiểu 6 ký tự" 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Xác nhận mật khẩu mới</label>
                                <input 
                                    type="password" 
                                    x-model="passwordForm.confirmPassword" 
                                    required 
                                    placeholder="Nhập lại mật khẩu mới" 
                                    class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                            </div>
                            <div class="flex justify-end pt-2">
                                <button 
                                    type="submit" 
                                    :disabled="passwordForm.submitting"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow transition flex items-center gap-1.5"
                                >
                                    <i class="fa-solid fa-circle-notch fa-spin" x-show="passwordForm.submitting" x-cloak></i>
                                    <span x-text="passwordForm.submitting ? 'Đang đổi...' : 'Cập nhật mật khẩu'"></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Footer Modal -->
                    <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400">INDOCHINE Real Estate Customer Portal</span>
                        <button 
                            type="button" 
                            @click="userInfoModalOpen = false" 
                            class="px-3.5 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold transition"
                        >
                            Đóng
                        </button>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 2: ĐĂNG NHẬP NHANH (QUICK LOGIN MODAL)                    -->
    <!-- Mở khi khách nhấn nút "Đăng nhập" ở góc dưới bên trái          -->
    <!-- ============================================================== -->
    <div 
        x-show="loginModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-login" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <!-- Backdrop -->
            <div 
                x-show="loginModalOpen" 
                @click="loginModalOpen = false" 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
            ></div>

            <!-- Panel -->
            <div class="inline-block w-full max-w-md my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-3xl border border-slate-100 z-10 p-6 sm:p-8">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center shadow-md">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Đăng Nhập Hệ Thống</h3>
                            <p class="text-xs text-slate-400">Cổng thông tin INDOCHINE Portal</p>
                        </div>
                    </div>
                    <button @click="loginModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Form đăng nhập nhanh -->
                <form @submit.prevent="submitQuickLogin()" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Địa chỉ Email</label>
                        <input 
                            type="email" 
                            x-model="loginForm.email" 
                            required 
                            placeholder="admin@idc.vn hoặc email cá nhân" 
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Mật khẩu</label>
                        <input 
                            type="password" 
                            x-model="loginForm.password" 
                            required 
                            placeholder="••••••••" 
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="loginForm.remember" class="rounded text-blue-600">
                            <span class="text-slate-600 font-medium">Ghi nhớ đăng nhập</span>
                        </label>
                        <a href="{{ route('login') }}" class="text-blue-600 hover:underline">Quên mật khẩu?</a>
                    </div>

                    <button 
                        type="submit" 
                        :disabled="loginForm.submitting"
                        class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs shadow-lg shadow-blue-500/25 transition flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-circle-notch fa-spin" x-show="loginForm.submitting" x-cloak></i>
                        <span x-text="loginForm.submitting ? 'Đang xác thực...' : 'Đăng nhập ngay'"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 3: CHI TIẾT CĂN HỘ (UNIT DETAIL MODAL - RỘNG RÃI & TINH GỌN) -->
    <!-- Hiển thị ảnh chỉ căn cỡ lớn, 4 thông số cốt lõi & đăng ký tư vấn -->
    <!-- ============================================================== -->
    <div 
        x-show="unitDetailModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-unit" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-3 sm:px-6 py-4 text-center">
            <!-- Backdrop -->
            <div 
                x-show="unitDetailModalOpen" 
                @click="unitDetailModalOpen = false" 
                class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity"
            ></div>

            <!-- Panel to rộng, thoải mái: max-w-5xl xl:max-w-6xl max-h-[90vh] -->
            <div 
                x-show="unitDetailModalOpen"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="inline-block w-full max-w-5xl xl:max-w-6xl my-auto text-left align-middle transition-all transform bg-white shadow-2xl rounded-3xl border border-slate-100 z-10 max-h-[90vh] flex flex-col overflow-hidden"
            >
                <template x-if="selectedUnit">
                    <div class="flex flex-col h-full min-h-0">
                        <!-- 1. Header modal tinh gọn 1 hàng -->
                        <div class="px-5 sm:px-6 py-3.5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center text-sm shadow shrink-0">
                                    <i class="fa-solid fa-building"></i>
                                </div>
                                <div class="flex items-center gap-2.5 truncate">
                                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 truncate" x-text="'Căn hộ ' + selectedUnit.unit_code"></h3>
                                    
                                    <span 
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border shrink-0"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': selectedUnit.status === 'available',
                                            'bg-amber-50 text-amber-700 border-amber-200': selectedUnit.status === 'reserved' || selectedUnit.status === 'deposited',
                                            'bg-rose-50 text-rose-700 border-rose-200': selectedUnit.status === 'sold'
                                        }"
                                        x-text="selectedUnit.status === 'available' ? '🟢 Còn trống' : (selectedUnit.status === 'sold' ? '🔴 Đã bán' : '🟡 Đang giữ chỗ')"
                                    ></span>

                                    <span class="hidden sm:inline-block px-2 py-0.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 shrink-0" x-text="'Tòa ' + (selectedUnit.block || 'E1') + ' • Tầng ' + (selectedUnit.floor || '-')"></span>
                                </div>
                            </div>
                            
                            <!-- Nút đóng -->
                            <button @click="unitDetailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 transition shrink-0" title="Đóng popup">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>

                        <!-- 2. Thân modal: Cột trái ảnh lớn, Cột phải thông tin đã tinh gọn -->
                        <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
                            
                            <!-- CỘT TRÁI (LỚN): ẢNH POSTER & MẶT BẰNG CHỈ CĂN RỘNG RÃI -->
                            <div class="lg:col-span-7 xl:col-span-8 flex flex-col h-full min-h-[420px] max-h-[66vh]">
                                <div class="flex-1 min-h-0 bg-[#fdfaf6] rounded-2xl p-2.5 flex items-center justify-center relative overflow-hidden group border border-slate-200 shadow-inner">
                                    <template x-if="getSelectedPosterLayout()">
                                        <div class="relative h-full max-w-full overflow-hidden rounded shadow-lg" :style="'aspect-ratio:' + getSelectedPosterLayout().width + '/' + getSelectedPosterLayout().height + ';container-type:inline-size;background:linear-gradient(145deg,#3f1703,#7c2d05,#270e02)'">
                                            <img x-show="getSelectedPosterLayout().background" :src="getSelectedPosterLayout().background" class="absolute inset-0 w-full h-full object-fill pointer-events-none" :alt="selectedUnit.unit_code + ' poster background'">
                                            <template x-for="image in getSelectedPosterLayout().images" :key="image.id">
                                                <img x-show="image.source" :src="image.source" :style="posterImageStyle(image)" class="absolute select-none pointer-events-none" :alt="image.id">
                                            </template>
                                            <template x-for="text in getSelectedPosterLayout().texts" :key="text.key">
                                                <div :style="posterTextStyle(text)" class="absolute leading-none whitespace-nowrap" :class="text.badge ? 'inline-flex items-center justify-center px-[0.45cqw] py-[0.25cqw]' : ''" x-text="text.value"></div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!getSelectedPosterLayout() && getSelectedPosterSource()">
                                        <img :src="getSelectedPosterSource()" :alt="selectedUnit.unit_code" class="w-auto h-auto max-w-full max-h-full object-contain rounded select-none cursor-zoom-in" @click="openLightbox(getSelectedPosterSource(), 'Sơ đồ chi tiết Căn hộ ' + selectedUnit.unit_code)" loading="lazy">
                                    </template>
                                    <template x-if="!getSelectedPosterLayout() && !getSelectedPosterSource()">
                                        <div class="text-center text-slate-400 text-xs p-8">
                                            <i class="fa-regular fa-image text-4xl mb-2 block"></i>
                                            <span>Chưa có ảnh phôi chỉ căn cho mã căn này</span>
                                        </div>
                                    </template>

                                    <!-- Nút thao tác nhanh trên ảnh -->
                                    <template x-if="getSelectedPosterSource()">
                                        <div class="absolute bottom-3 right-3 flex items-center gap-2">
                                            <button 
                                                type="button" 
                                                @click="openLightbox(getSelectedPosterSource(), 'Sơ đồ chi tiết Căn hộ ' + selectedUnit.unit_code)" 
                                                class="px-3 py-1.5 rounded-xl bg-black/75 hover:bg-black text-white text-xs font-semibold backdrop-blur-sm shadow transition flex items-center gap-1.5"
                                                title="Phóng to toàn màn hình"
                                            >
                                                <i class="fa-solid fa-expand text-[11px]"></i>
                                                <span>Phóng to</span>
                                            </button>
                                            <button 
                                                type="button" @click="downloadSelectedPoster()" :disabled="isDownloadingPoster"
                                                class="px-3 py-1.5 rounded-xl bg-white/95 hover:bg-white text-slate-900 text-xs font-bold shadow transition backdrop-blur-sm flex items-center gap-1.5 disabled:opacity-75 disabled:cursor-wait"
                                                title="Tải ảnh Poster chất lượng cao"
                                            >
                                                <i class="fa-solid" :class="isDownloadingPoster ? 'fa-spinner fa-spin text-blue-600 text-xs' : 'fa-download text-[11px] text-blue-600'"></i>
                                                <span x-text="isDownloadingPoster ? 'Đang tạo...' : 'Tải ảnh'">Tải ảnh</span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- CỘT PHẢI: THÔNG TIN TỐI ƯU (GIẢM LƯỢC TRÙNG LẶP) -->
                            <div class="lg:col-span-5 xl:col-span-4 flex flex-col justify-between space-y-4">
                                <div class="space-y-3.5">
                                    
                                    <!-- Khung Giá bán niêm yết nổi bật -->
                                    <div class="p-4 rounded-2xl bg-gradient-to-br from-blue-50/90 via-indigo-50/50 to-slate-50 border border-blue-100">
                                        <div class="flex items-center justify-between text-xs text-slate-500 font-semibold mb-1">
                                            <span>Giá bán niêm yết</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">Giá trực tiếp CĐT</span>
                                        </div>
                                        <div class="flex items-baseline gap-2">
                                            <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 tracking-tight" x-text="selectedUnit.price_text || selectedUnit.display_price || 'Liên hệ'"></span>
                                            <span class="text-xs text-slate-400 font-medium" x-text="selectedUnit.price_note || '(Chưa VAT)'"></span>
                                        </div>
                                    </div>

                                    <!-- Bộ 4 thông số cốt lõi (Grid 2x2 trực quan, loại bỏ bảng lặp lại) -->
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <!-- 1. Diện tích -->
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                            <div class="flex items-center gap-1.5 text-slate-400 text-xs mb-1">
                                                <i class="fa-solid fa-ruler-combined text-blue-500 text-xs"></i>
                                                <span>Diện tích</span>
                                            </div>
                                            <p class="text-sm font-bold text-slate-800" x-text="(selectedUnit.area || '-') + ' m²'"></p>
                                            <span class="text-[10px] text-slate-400">Thông thủy</span>
                                        </div>

                                        <!-- 2. Loại căn & Phòng ngủ -->
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                            <div class="flex items-center gap-1.5 text-slate-400 text-xs mb-1">
                                                <i class="fa-solid fa-bed text-indigo-500 text-xs"></i>
                                                <span>Loại căn</span>
                                            </div>
                                            <p class="text-sm font-bold text-slate-800" x-text="selectedUnit.unit_type || '2 Phòng ngủ'"></p>
                                            <span class="text-[10px] text-slate-400" x-text="(selectedUnit.bedroom ? selectedUnit.bedroom + ' PN' : '') + (selectedUnit.bathroom ? ' • ' + selectedUnit.bathroom + ' WC' : '')"></span>
                                        </div>

                                        <!-- 3. Vị trí Tòa & Tầng -->
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                            <div class="flex items-center gap-1.5 text-slate-400 text-xs mb-1">
                                                <i class="fa-solid fa-layer-group text-emerald-500 text-xs"></i>
                                                <span>Vị trí</span>
                                            </div>
                                            <p class="text-sm font-bold text-slate-800" x-text="'Tòa ' + (selectedUnit.block || 'E1')"></p>
                                            <span class="text-[10px] text-slate-400" x-text="'Tầng ' + (selectedUnit.floor || '-')"></span>
                                        </div>

                                        <!-- 4. Hướng ban công -->
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                            <div class="flex items-center gap-1.5 text-slate-400 text-xs mb-1">
                                                <i class="fa-solid fa-compass text-amber-500 text-xs"></i>
                                                <span>Hướng ban công</span>
                                            </div>
                                            <p class="text-sm font-bold text-slate-800 truncate" x-text="selectedUnit.direction || 'Đông Nam'"></p>
                                            <span class="text-[10px] text-slate-400" x-text="selectedUnit.view ? 'View: ' + selectedUnit.view : 'Thoáng mát'"></span>
                                        </div>
                                    </div>

                                    <!-- Dự toán phương án tài chính nhanh -->
                                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/80 text-xs space-y-1.5">
                                        <div class="flex items-center justify-between text-slate-500 text-[11px] font-semibold">
                                            <span>Dự toán tài chính gợi ý</span>
                                            <span class="text-blue-600 font-bold">Hỗ trợ LS 0%</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-slate-200/60">
                                            <div>
                                                <span class="text-[10px] text-slate-400 block">Vốn tự có (30%):</span>
                                                <span class="font-extrabold text-slate-800 text-xs" x-text="formatShortPrice(getUnitNumericPrice(selectedUnit) * 0.3)"></span>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-slate-400 block">Vay ngân hàng (70%):</span>
                                                <span class="font-extrabold text-blue-600 text-xs" x-text="formatShortPrice(getUnitNumericPrice(selectedUnit) * 0.7)"></span>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- Các nút hành động chính -->
                                <div class="space-y-2 pt-2 border-t border-slate-100">
                                    <!-- Nút 1: Đăng ký giữ chỗ & Tư vấn -->
                                    <button 
                                        type="button" 
                                        @click="unitDetailModalOpen = false; openConsultationModal(currentProject.name, selectedUnit.unit_code)" 
                                        class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-500/25 transition flex items-center justify-center gap-2"
                                    >
                                        <i class="fa-solid fa-paper-plane text-xs"></i>
                                        <span>Đăng ký giữ chỗ & Nhận tư vấn</span>
                                    </button>

                                    <!-- Nút 2: Tính bảng vay mua nhà -->
                                    <button 
                                        type="button" 
                                        @click="calculateLoanForUnit(selectedUnit)" 
                                        class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition flex items-center justify-center gap-2"
                                    >
                                        <i class="fa-solid fa-calculator text-cyan-600 text-xs"></i>
                                        <span>Tính lịch trả góp mua căn này</span>
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 4: XEM BÀI VIẾT TIN TỨC (ARTICLE MODAL)                   -->
    <!-- ============================================================== -->
    <div 
        x-show="articleModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-article" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="articleModalOpen" @click="articleModalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <div class="inline-block w-full max-w-2xl my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-3xl border border-slate-100 z-10 p-6 sm:p-8">
                <template x-if="selectedArticle">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700" x-text="selectedArticle.category"></span>
                            <button @click="articleModalOpen = false" class="text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug" x-text="selectedArticle.title"></h3>
                        <p class="text-xs text-slate-400 mt-1 mb-4" x-text="'Đăng ngày ' + selectedArticle.date + ' • ' + selectedArticle.read_time"></p>
                        
                        <div class="h-64 rounded-2xl overflow-hidden mb-4 bg-slate-800">
                            <img :src="selectedArticle.image" :alt="selectedArticle.title" class="w-full h-full object-cover">
                        </div>

                        <div class="text-xs text-slate-600 leading-relaxed space-y-3">
                            <p class="font-semibold text-slate-800 text-sm" x-text="selectedArticle.summary"></p>
                            <p>
                                Thị trường bất động sản thời điểm hiện tại đang mở ra nhiều cơ hội hấp dẫn cho cả người mua ở thực và nhà đầu tư dài hạn. Để tối ưu hóa nguồn vốn, khách hàng nên tìm hiểu kỹ mặt bằng chỉ căn, so sánh đơn giá thông thủy và tận dụng các gói vay ưu đãi từ ngân hàng đối tác.
                            </p>
                            <p>
                                Đội ngũ chuyên gia INDOCHINE Real Estate luôn sẵn sàng đồng hành, thẩm định pháp lý và cung cấp giải pháp an cư hoàn hảo nhất cho quý khách hàng.
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                            <button 
                                type="button" 
                                @click="articleModalOpen = false; openConsultationModal()" 
                                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition"
                            >
                                Tư vấn thêm về thông tin này
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 5: PHÓNG TO ẢNH MẶT BẰNG / BẢN VẼ (LIGHTBOX FULLSCREEN)  -->
    <!-- ============================================================== -->
    <div 
        x-show="lightboxOpen" 
        x-cloak 
        @keydown.escape.window="lightboxOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-md p-4 select-none"
    >
        <button 
            type="button" 
            @click="lightboxOpen = false" 
            class="absolute top-4 right-4 z-50 text-white/80 hover:text-white bg-black/50 hover:bg-black/80 rounded-full w-10 h-10 flex items-center justify-center transition"
            title="Đóng (Esc)"
        >
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>

        <div class="max-w-6xl max-h-full flex flex-col items-center">
            <div class="text-white text-xs sm:text-sm font-bold mb-2 truncate max-w-xl text-center" x-text="lightboxTitle"></div>
            <div class="relative bg-[#fdfaf6] rounded-xl overflow-hidden shadow-2xl p-2 border border-slate-200 flex flex-col items-center justify-center">
                <img 
                    :src="lightboxImage" 
                    :alt="lightboxTitle" 
                    class="max-w-full max-h-[75vh] object-contain rounded"
                    style="-webkit-touch-callout: default !important; -webkit-user-select: auto !important; user-select: auto !important;"
                >
                <div class="mt-2.5 flex items-center justify-center gap-2">
                    <button 
                        type="button" 
                        @click="saveImageToDevice(lightboxImage, 'Anh-' + Date.now() + '.png', lightboxTitle)"
                        class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow flex items-center gap-1.5 transition"
                    >
                        <i class="fa-solid fa-arrow-up-from-bracket text-xs"></i>
                        <span>Lưu vào Ảnh / Chia sẻ</span>
                    </button>
                    <span class="text-[11px] text-slate-500 hidden sm:inline">(Hoặc chạm giữ vào ảnh để Lưu)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden logout form to handle standard POST submit if needed -->
    <form id="logoutFormStandard" action="{{ route('logout') }}" method="POST" class="hidden">
        @csrf
    </form>

    <!-- ============================================================== -->
    <!-- ALPINE.JS APPLICATION SCRIPT                                    -->
    <!-- Quản lý trạng thái menu, lọc chỉ căn, tính lãi suất, modal     -->
    <!-- ============================================================== -->
    <script>
        function frontendApp() {
            return {
                // Trạng thái menu hiện tại
                activeMenu: '{{ $activeMenu ?? "projects" }}',
                mobileMenuOpen: false,
                userInfoModalOpen: false,
                loginModalOpen: false,
                unitDetailModalOpen: false,
                articleModalOpen: false,
                lightboxOpen: false,
                lightboxImage: '',
                lightboxTitle: '',
                userProfileTab: 'info',
                locatorSubTab: 'location',
                isDownloadingPoster: false,
                map3dReady: false,
                map3dLoading: false,
                map3dUrls: @json($map3dUrls),
                map3dBrands: @json($map3dBrands),
                map3dToken: @json(\App\Models\ProjectMapConfig::getMapboxToken()),
                map3dAvailableCount: 0,
                map3dConfig: null,
                map3dIs3D: true,
                map3dLoadedProjectId: null,
                map3dStyle: 'mapbox://styles/mapbox/streets-v12',
                map3dShowBlocks: true,
                map3dHoveredZoneName: '',
                map3dHoveredZoneColor: '#f59e0b',
                map3dSelectedZone: null,

                // Tiêu đề & mô tả cho từng menu
                menuTitles: {
                    projects: {
                        title: 'Khám Phá Dự Án Bất Động Sản',
                        desc: 'Danh mục các dự án chung cư, biệt thự và khu đô thị cao cấp'
                    },
                    locator: {
                        title: 'Sơ Đồ & Chỉ Căn Bất Động Sản',
                        desc: 'Tương tác trực quan 2D/3D, tra cứu chi tiết từng căn hộ'
                    },
                    map3d: {
                        title: 'Bản Đồ 3D Dự Án Bất Động Sản',
                        desc: 'Trải nghiệm không gian 3D thực tế, vị trí và quỹ căn còn trống'
                    },
                    inventory: {
                        title: 'Bảng Hàng & Tra Cứu Trực Tuyến',
                        desc: 'Bảng tổng hợp tình trạng giao dịch, diện tích và giá niêm yết'
                    },
                    calculator: {
                        title: 'Bảng Tính Lãi Suất Vay Mua Nhà',
                        desc: 'Dự toán dòng tiền trả góp, phương án vốn tự có và hỗ trợ 0%'
                    },
                    news: {
                        title: 'Tin Tức Thị Trường & Cẩm Nang BĐS',
                        desc: 'Phân tích quy hoạch, xu hướng đầu tư và kinh nghiệm an cư'
                    },
                    contact: {
                        title: 'Liên Hệ & Đăng Ký Tư Vấn',
                        desc: 'Tổng đài hỗ trợ 24/7 và gửi yêu cầu tư vấn trực tiếp'
                    }
                },

                // Dữ liệu dự án đang chọn
                currentProject: {
                    id: {{ $activeProject->id ?? 826 }},
                    name: '{{ addslashes($activeProject->name ?? "IMPERIA SKY PARK") }}',
                    slug: '{{ addslashes($activeProject->slug ?? ("du-an-" . ($activeProject->id ?? 826))) }}',
                    address: '{{ addslashes($activeProject->address ?? "Nam An Khánh, Hoài Đức, Hà Nội") }}'
                },

                // Danh sách căn hộ của dự án đang chọn
                unitsList: {!! json_encode($units) !!},
                templatesList: {!! json_encode($templates) !!},
                selectedPosterUrl: '',
                posterRenderSequence: 0,

                // Danh sách mặt bằng tổng thể của dự án
                floorplansList: {!! json_encode($floorplans) !!},
                selectedFloorplan: {!! json_encode($floorplans->first() ?? null) !!},

                // Thống kê căn hộ
                stats: {
                    total: {{ $unitStats['total'] ?? 0 }},
                    available: {{ $unitStats['available'] ?? 0 }},
                    reserved: {{ $unitStats['reserved'] ?? 0 }},
                    sold: {{ $unitStats['sold'] ?? 0 }}
                },

                // Bộ lọc chỉ căn
                availableBlocks: {!! json_encode($blocks) !!},
                availableFloors: {!! json_encode($floors) !!},
                availableTypes: {!! json_encode($unitTypes) !!},
                availableAxes: {!! json_encode($axes ?? []) !!},
                unitFilter: {
                    search: '',
                    block: '',
                    floor: '',
                    axis: '',
                    type: '',
                    status: ''
                },

                // Bộ lọc danh mục dự án
                projectSearch: '',
                projectFilterType: 'all',

                // Căn hộ & Bài viết đang mở modal / chi tiết
                selectedUnit: {!! json_encode($units->first() ?? null) !!},
                // Mobile: panel ảnh chỉ căn trượt từ trái sang
                mobileUnitPanelOpen: false,
                mobileFloorplanPanelOpen: false,
                selectedArticle: null,

                // Bảng tính vay
                calc: {
                    price: 5704000000,
                    ratio: 70,
                    years: 20,
                    interestRate: 7.5,
                    downPayment: 0,
                    loanAmount: 0,
                    monthlyPrincipal: 0,
                    firstMonthInterest: 0,
                    firstMonthTotal: 0
                },

                // Form tư vấn
                consultForm: {
                    name: '',
                    phone: '',
                    email: '',
                    projectName: '',
                    unitCode: '',
                    note: '',
                    submitting: false
                },

                // Form đăng nhập nhanh
                loginForm: {
                    email: '',
                    password: '',
                    remember: true,
                    submitting: false
                },

                // Form hồ sơ
                profileForm: {
                    name: '{{ auth()->user()->name ?? "" }}',
                    email: '{{ auth()->user()->email ?? "" }}',
                    submitting: false
                },

                // Form mật khẩu
                passwordForm: {
                    currentPassword: '',
                    newPassword: '',
                    confirmPassword: '',
                    submitting: false
                },

                // Dữ liệu Bảng Hàng Trực Tuyến Live Sync từ Google Drive
                sheetData: {!! json_encode($sheetInventory['current_sheet'] ?? [
                    'title' => 'IDC - GIỎ HÀNG ĐỘC QUYỀN THE WIN CITY- TÒA C2.1',
                    'name' => 'GH độc quyền tòa C2.1',
                    'csbh_link' => '',
                    'stats' => ['total' => 0, 'available' => 0, 'deposited' => 0, 'locked' => 0],
                    'unit_types' => [],
                    'directions' => [],
                    'units' => []
                ]) !!},
                sheetTabs: {!! json_encode($sheetInventory['sheets'] ?? []) !!},
                selectedSheetTab: '{{ addslashes($sheetInventory['current_sheet']['name'] ?? 'GH độc quyền tòa C2.1') }}',
                sheetLastUpdated: '{{ $sheetInventory['updated_at'] ?? now()->format('H:i d/m/Y') }}',
                sheetSourceUrl: '{{ $sheetInventory['source_url'] ?? "https://docs.google.com/spreadsheets/d/14553EpRwsgN3iz5YQmc9o__Bc5ovfuRa/edit?gid=149974058" }}',
                sheetLoading: false,
                hasInventoryConfig: {{ ($sheetInventory['has_config'] ?? false) ? 'true' : 'false' }},
                hasInventoryActive: {{ ($sheetInventory['is_active'] ?? false) ? 'true' : 'false' }},
                sheetError: null,
                sheetFilter: {
                    search: '',
                    status: '',
                    type: '',
                    direction: '',
                    priceRange: ''
                },

                // Khởi tạo
                initApp() {
                    // Kiểm tra URL hash hoặc param
                    const urlParams = new URLSearchParams(window.location.search);
                    const requestedMenu = urlParams.get('menu');
                    const requestedTab = urlParams.get('tab');

                    if (requestedMenu && this.menuTitles[requestedMenu]) {
                        this.activeMenu = requestedMenu;
                    }

                    // Nếu truy cập menu bảng hàng hoặc tab bảng hàng, dẫn vào locator subtab inventory
                    if (requestedMenu === 'inventory' || requestedTab === 'inventory') {
                        this.activeMenu = 'locator';
                        if (this.hasInventoryActive) {
                            this.locatorSubTab = 'inventory';
                            this.loadProjectSheetInventory(this.currentProject.id);
                        } else {
                            this.locatorSubTab = 'units';
                        }
                    } else if (requestedTab && ['location', 'units', 'floorplans', 'inventory'].includes(requestedTab)) {
                        if (requestedTab === 'inventory' && !this.hasInventoryActive) {
                            this.locatorSubTab = 'units';
                        } else {
                            this.locatorSubTab = requestedTab;
                            if (requestedTab === 'inventory') {
                                this.loadProjectSheetInventory(this.currentProject.id);
                            }
                        }
                    }

                    // Nếu truy cập menu map3d, chuyển vào locator subtab location
                    if (this.activeMenu === 'map3d') {
                        this.activeMenu = 'locator';
                        this.locatorSubTab = 'location';
                    }

                    // Nếu menu đang chọn thuộc các mục tạm ẩn, chuyển về projects
                    if (this.activeMenu === 'news') {
                        this.activeMenu = 'projects';
                    }

                    // Khởi tạo mặt bằng đang chọn mặc định
                    if (this.floorplansList && this.floorplansList.length > 0 && !this.selectedFloorplan) {
                        this.selectedFloorplan = this.floorplansList[0];
                    }

                    // Khởi tạo căn hộ đang chọn mặc định
                    if (this.unitsList && this.unitsList.length > 0 && !this.selectedUnit) {
                        this.selectedUnit = this.unitsList[0];
                    }

                    if (this.activeMenu === 'locator' && this.locatorSubTab === 'location') {
                        this.$nextTick(() => this.loadFrontendMap3d());
                    }

                    // Tính bảng vay mặc định
                    this.recalculateLoan();

                    // Pre-fill form tư vấn nếu đã đăng nhập
                    @auth
                        this.consultForm.name = '{{ addslashes(auth()->user()->name) }}';
                        this.consultForm.email = '{{ addslashes(auth()->user()->email) }}';
                    @endauth
                },

                // Chuyển đổi Menu bên trái
                switchMenu(menuKey) {
                    if (this.menuTitles[menuKey]) {
                        this.activeMenu = menuKey;
                        this.mobileMenuOpen = false;

                        if (menuKey === 'locator') {
                            this.locatorSubTab = 'location';
                            if (this.unitsList && this.unitsList.length > 0 && !this.selectedUnit) {
                                this.selectedUnit = this.unitsList[0];
                            }
                            if (this.floorplansList && this.floorplansList.length > 0 && !this.selectedFloorplan) {
                                this.selectedFloorplan = this.floorplansList[0];
                            }
                            this.$nextTick(() => this.loadFrontendMap3d());
                        }

                        if (menuKey === 'map3d') {
                            this.$nextTick(() => this.loadFrontendMap3d());
                        }

                        // Cập nhật URL sạch không làm reload trang
                        const baseFrontendUrl = @json(rtrim(url('/'), '/'));
                        const targetPath = (menuKey === 'locator' && this.currentProject?.slug)
                            ? this.currentProject.slug
                            : menuKey;
                        const url = new URL(`${baseFrontendUrl}/${encodeURIComponent(targetPath)}`, window.location.origin);
                        const currentParams = new URLSearchParams(window.location.search);
                        currentParams.delete('menu');
                        if (menuKey === 'projects' || menuKey === 'locator') {
                            currentParams.delete('project_id');
                        }
                        if (menuKey === 'projects') {
                            currentParams.delete('tab');
                        }
                        currentParams.forEach((value, key) => url.searchParams.set(key, value));
                        window.history.replaceState({}, '', url);

                        // Cuộn lên đầu trang
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },

                async loadFrontendMap3d() {
                    const projectId = this.currentProject?.id;
                    if (!projectId || this.map3dUrls[projectId]) return;

                    this.map3dLoading = true;
                    try {
                        const apiTemplate = @json(route('frontend.project.map-config', ['projectId' => '__PROJECT_ID__']));
                        const apiUrl = apiTemplate.replace('__PROJECT_ID__', encodeURIComponent(projectId));
                        const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();

                        if (data.success) {
                            this.map3dConfig = data.config;
                            this.map3dAvailableCount = data.available_count ?? 0;
                            if (data.mapbox_token) {
                                this.map3dToken = data.mapbox_token;
                            }
                        }
                    } catch (err) {
                        console.error('Error loading 3D map config:', err);
                    } finally {
                        this.map3dReady = true;
                        this.map3dLoading = false;
                    }

                    if (this.map3dToken && this.map3dConfig) {
                        this.$nextTick(() => this.renderFrontendMap3d(projectId));
                    }
                },

                renderFrontendMap3d(projectId) {
                    const cfg = this.map3dConfig;
                    if (!cfg || !this.map3dToken) return;

                    if (!window._idcFrontendMap3d) {
                        window._idcFrontendMap3d = {
                            map: null,
                            camera: null,
                            scene: null,
                            renderer: null,
                            buildingGroup: null,
                        };
                    }
                    const engine = window._idcFrontendMap3d;

                    const buildExclusionFilter = () => {
                        return ['==', 'extrude', 'true'];
                    };

                    const computeOverlayCoords = (c) => {
                        const lng = Number(c.longitude) || 105.7885;
                        const lat = Number(c.latitude) || 20.9965;
                        const w = Math.max(10, Number(c.overlay_width_m) || 800);
                        const h = Math.max(10, Number(c.overlay_height_m) || Math.round(w * 0.75));
                        const angleDeg = Number(c.rotation_z) || 0;

                        const metersPerDegLat = 111320;
                        const metersPerDegLng = 111320 * Math.max(Math.cos(lat * Math.PI / 180), 0.1);
                        const hw = w / 2;
                        const hh = h / 2;
                        const theta = -angleDeg * Math.PI / 180;
                        const cosT = Math.cos(theta);
                        const sinT = Math.sin(theta);

                        return [[-hw, hh], [hw, hh], [hw, -hh], [-hw, -hh]].map(([dx, dy]) => {
                            const rx = dx * cosT - dy * sinT;
                            const ry = dx * sinT + dy * cosT;
                            return [lng + rx / metersPerDegLng, lat + ry / metersPerDegLat];
                        });
                    };

                    const clearBuildingGroup = () => {
                        if (!engine.buildingGroup) return;
                        while (engine.buildingGroup.children.length > 0) {
                            const obj = engine.buildingGroup.children[0];
                            engine.buildingGroup.remove(obj);
                            if (obj.geometry) obj.geometry.dispose();
                            if (obj.material) {
                                if (obj.material.map) obj.material.map.dispose();
                                obj.material.dispose();
                            }
                        }
                    };

                    const loadAerialTilesIntoScene = () => {
                        const currentCfg = this.map3dConfig;
                        if (!engine.buildingGroup || !engine.renderer) return;
                        if (currentCfg?.map_type !== 'aerial_image' || !currentCfg?.overlay_image_url) return;

                        const imgUrl = currentCfg.overlay_image_url;
                        const wMeters = Math.max(10, Number(currentCfg.overlay_width_m) || 800);
                        const hMeters = Math.max(10, Number(currentCfg.overlay_height_m) || Math.round(wMeters * 0.75));
                        const opacity = Number(currentCfg.overlay_opacity) || 0.9;
                        const maxAniso = engine.renderer.capabilities ? engine.renderer.capabilities.getMaxAnisotropy() : 16;
                        const maxTex = engine.renderer.capabilities ? Math.min(2048, engine.renderer.capabilities.maxTextureSize || 2048) : 2048;

                        const img = new Image();
                        img.crossOrigin = 'anonymous';
                        img.onload = () => {
                            if (this.map3dConfig?.overlay_image_url !== imgUrl) return;
                            clearBuildingGroup();

                            const imgW = img.naturalWidth;
                            const imgH = img.naturalHeight;
                            const cols = Math.max(1, Math.ceil(imgW / maxTex));
                            const rows = Math.max(1, Math.ceil(imgH / maxTex));

                            for (let r = 0; r < rows; r++) {
                                const sy = Math.floor((r * imgH) / rows);
                                const sh = Math.floor(((r + 1) * imgH) / rows) - sy;
                                for (let c = 0; c < cols; c++) {
                                    const sx = Math.floor((c * imgW) / cols);
                                    const sw = Math.floor(((c + 1) * imgW) / cols) - sx;

                                    const tileCanvas = document.createElement('canvas');
                                    tileCanvas.width = sw;
                                    tileCanvas.height = sh;
                                    const ctx = tileCanvas.getContext('2d');
                                    ctx.drawImage(img, sx, sy, sw, sh, 0, 0, sw, sh);

                                    const tex = new THREE.CanvasTexture(tileCanvas);
                                    tex.flipY = false;
                                    tex.anisotropy = maxAniso;
                                    tex.minFilter = THREE.LinearMipmapLinearFilter;
                                    tex.magFilter = THREE.LinearFilter;
                                    tex.generateMipmaps = true;
                                    tex.encoding = THREE.sRGBEncoding;
                                    tex.needsUpdate = true;

                                    const tileW_m = (sw / imgW) * wMeters;
                                    const tileH_m = (sh / imgH) * hMeters;
                                    const geom = new THREE.PlaneGeometry(tileW_m, tileH_m);
                                    const mat = new THREE.MeshBasicMaterial({
                                        map: tex,
                                        transparent: true,
                                        opacity: opacity,
                                        side: THREE.DoubleSide,
                                        depthWrite: false,
                                    });
                                    const mesh = new THREE.Mesh(geom, mat);
                                    const cx = -wMeters / 2 + ((sx + sw / 2) / imgW) * wMeters;
                                    const cy = -hMeters / 2 + ((sy + sh / 2) / imgH) * hMeters;
                                    mesh.position.set(cx, cy, 0.2);
                                    engine.buildingGroup.add(mesh);
                                }
                            }
                            if (engine.map) engine.map.triggerRepaint();
                        };
                        img.src = imgUrl;
                    };

                    const syncFrontendOverlay = (fromStyleLoad = false) => {
                        const currentCfg = this.map3dConfig;
                        if (!engine.map) return;
                        if (!fromStyleLoad && !engine.map.isStyleLoaded()) {
                            engine.map.once('style.load', () => syncFrontendOverlay(true));
                            return;
                        }
                        const sourceId = 'masterplan-overlay';
                        const layerId = 'masterplan-overlay-layer';
                        if (engine.map.getLayer(layerId)) engine.map.removeLayer(layerId);
                        if (engine.map.getSource(sourceId)) engine.map.removeSource(sourceId);
                    };

                    const syncFrontendZones = (fromStyleLoad = false) => {
                        const currentCfg = this.map3dConfig;
                        if (!engine.map) return;
                        if (!fromStyleLoad && !engine.map.isStyleLoaded()) {
                            engine.map.once('style.load', () => syncFrontendZones(true));
                            return;
                        }
                        const srcId = 'map-zones-source';
                        const zones = Array.isArray(currentCfg?.zones) ? currentCfg.zones : [];
                        const features = zones
                            .filter(z => Array.isArray(z.coordinates) && z.coordinates.length >= 3)
                            .map((z, idx) => ({
                                type: 'Feature',
                                id: idx,
                                properties: {
                                    zone_index: idx,
                                    name: z.name || '',
                                    color: z.color || '#f59e0b',
                                },
                                geometry: {
                                    type: 'Polygon',
                                    coordinates: [[...z.coordinates, z.coordinates[0]]]
                                }
                            }));
                        const fc = { type: 'FeatureCollection', features };

                        if (engine.map.getSource(srcId)) {
                            engine.map.getSource(srcId).setData(fc);
                            return;
                        }

                        engine.map.addSource(srcId, { type: 'geojson', data: fc });
                        engine.map.addLayer({
                            id: 'map-zones-fill',
                            type: 'fill',
                            source: srcId,
                            paint: {
                                'fill-color': ['get', 'color'],
                                'fill-opacity': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], 0.38,
                                    0.06
                                ]
                            }
                        });
                        engine.map.addLayer({
                            id: 'map-zones-glow',
                            type: 'line',
                            source: srcId,
                            paint: {
                                'line-color': ['get', 'color'],
                                'line-width': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], 12,
                                    0
                                ],
                                'line-blur': 6,
                                'line-opacity': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], 0.85,
                                    0
                                ]
                            }
                        });
                        engine.map.addLayer({
                            id: 'map-zones-outline',
                            type: 'line',
                            source: srcId,
                            paint: {
                                'line-color': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], '#ffffff',
                                    ['get', 'color']
                                ],
                                'line-width': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], 2.8,
                                    1.2
                                ],
                                'line-opacity': [
                                    'case',
                                    ['boolean', ['feature-state', 'hover'], false], 1,
                                    0.45
                                ]
                            }
                        });

                        let hoveredId = null;
                        engine.map.on('mousemove', 'map-zones-fill', (e) => {
                            if (!e.features || !e.features.length) return;
                            const feat = e.features[0];
                            if (hoveredId !== null && hoveredId !== feat.id) {
                                engine.map.setFeatureState({ source: srcId, id: hoveredId }, { hover: false });
                            }
                            hoveredId = feat.id;
                            engine.map.setFeatureState({ source: srcId, id: hoveredId }, { hover: true });
                            engine.map.getCanvas().style.cursor = 'pointer';
                            this.map3dHoveredZoneName = feat.properties.name || 'Phân khu';
                            this.map3dHoveredZoneColor = feat.properties.color || '#f59e0b';
                        });

                        engine.map.on('mouseleave', 'map-zones-fill', () => {
                            if (hoveredId !== null) {
                                engine.map.setFeatureState({ source: srcId, id: hoveredId }, { hover: false });
                            }
                            hoveredId = null;
                            engine.map.getCanvas().style.cursor = '';
                            this.map3dHoveredZoneName = '';
                        });

                        engine.map.on('click', 'map-zones-fill', (e) => {
                            if (!e.features || !e.features.length) return;
                            const idx = e.features[0].properties.zone_index;
                            const list = Array.isArray(this.map3dConfig?.zones) ? this.map3dConfig.zones : [];
                            if (list[idx]) {
                                this.map3dSelectedZone = list[idx];
                            }
                        });
                    };

                    const loadBuildingIntoScene = () => {
                        const currentCfg = this.map3dConfig;
                        if (!engine.buildingGroup) return;
                        if (currentCfg?.map_type === 'aerial_image') {
                            loadAerialTilesIntoScene();
                            return;
                        }
                        if (!currentCfg?.model_url) return;
                        const loader = new THREE.GLTFLoader();
                        loader.load(
                            currentCfg.model_url,
                            (gltf) => {
                                gltf.scene.traverse((child) => {
                                    if (child.isMesh && child.material) {
                                        child.material.side = THREE.DoubleSide;
                                    }
                                });
                                clearBuildingGroup();
                                engine.buildingGroup.add(gltf.scene);
                                if (engine.map) engine.map.triggerRepaint();
                            },
                            undefined,
                            (error) => console.error('Lỗi tải mô hình 3D (.glb):', error)
                        );
                    };

                    const initialPitch = Number(cfg.default_pitch) > 0 ? Number(cfg.default_pitch) : 55;

                    if (engine.map) {
                        engine.map.resize();
                        engine.map.flyTo({
                            center: [cfg.longitude, cfg.latitude],
                            zoom: cfg.default_zoom || 16.2,
                            pitch: initialPitch,
                            bearing: cfg.default_bearing ?? -20
                        });
                        if (engine.map.getLayer('3d-buildings-gray')) {
                            engine.map.setFilter('3d-buildings-gray', buildExclusionFilter());
                        }
                        if (this.map3dLoadedProjectId !== projectId) {
                            this.map3dLoadedProjectId = projectId;
                            loadBuildingIntoScene();
                        }
                        syncFrontendOverlay();
                        syncFrontendZones();
                        return;
                    }

                    mapboxgl.accessToken = this.map3dToken;
                    const map = new mapboxgl.Map({
                        container: 'frontend-map-3d',
                        style: this.map3dStyle,
                        center: [cfg.longitude, cfg.latitude],
                        zoom: cfg.default_zoom || 16.2,
                        pitch: initialPitch,
                        bearing: cfg.default_bearing ?? -20,
                        antialias: true
                    });

                    map.addControl(new mapboxgl.NavigationControl(), 'top-right');
                    engine.map = map;
                    this.map3dLoadedProjectId = projectId;
                    this.map3dIs3D = initialPitch > 0;

                    const self = this;
                    map.on('style.load', () => {
                        try {
                            map.addLayer({
                                id: '3d-buildings-gray',
                                source: 'composite',
                                'source-layer': 'building',
                                filter: buildExclusionFilter(),
                                type: 'fill-extrusion',
                                minzoom: 14,
                                layout: {
                                    visibility: self.map3dShowBlocks ? 'visible' : 'none'
                                },
                                paint: {
                                    'fill-extrusion-color': '#d6d9de',
                                    'fill-extrusion-height': ['get', 'height'],
                                    'fill-extrusion-base': ['get', 'min_height'],
                                    'fill-extrusion-opacity': 0.85
                                }
                            });
                        } catch (e) {
                            console.warn('3d-buildings-gray warning:', e);
                        }

                        map.addLayer({
                            id: 'custom-3d-building',
                            type: 'custom',
                            renderingMode: '3d',
                            onAdd: function (m, gl) {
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
                                    canvas: m.getCanvas(),
                                    context: gl,
                                    antialias: true
                                });
                                engine.renderer.autoClear = false;
                                engine.renderer.outputEncoding = THREE.sRGBEncoding;

                                loadBuildingIntoScene();
                            },
                            render: function (gl, matrix) {
                                const currentCfg = self.map3dConfig;
                                if (!engine.renderer || !engine.scene || !engine.camera || !currentCfg) return;

                                const mercator = mapboxgl.MercatorCoordinate.fromLngLat(
                                    [Number(currentCfg.longitude), Number(currentCfg.latitude)],
                                    currentCfg.map_type === 'aerial_image' ? 0 : (Number(currentCfg.altitude) || 0)
                                );
                                const baseScale = mercator.meterInMercatorCoordinateUnits();
                                const s = currentCfg.map_type === 'aerial_image'
                                    ? baseScale
                                    : baseScale * (Number(currentCfg.scale) || 1);

                                const rad = Math.PI / 180;
                                const rxDeg = currentCfg.map_type === 'aerial_image' ? 0 : (Number(currentCfg.rotation_x) || 0);
                                const ryDeg = currentCfg.map_type === 'aerial_image' ? 0 : (Number(currentCfg.rotation_y) || 0);
                                const rzDeg = Number(currentCfg.rotation_z) || 0;
                                const rotX = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(1, 0, 0), rxDeg * rad);
                                const rotY = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(0, 1, 0), ryDeg * rad);
                                const rotZ = new THREE.Matrix4().makeRotationAxis(new THREE.Vector3(0, 0, 1), rzDeg * rad);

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
                        });
                        syncFrontendOverlay(true);
                        syncFrontendZones(true);
                    });
                },

                closeMap3dZonePopup() {
                    this.map3dSelectedZone = null;
                },

                toggleMap3dDimension() {
                    const map = window._idcFrontendMap3d?.map;
                    if (!map) return;
                    this.map3dIs3D = !this.map3dIs3D;
                    const pitch3d = Number(this.map3dConfig?.default_pitch) > 0 ? Number(this.map3dConfig.default_pitch) : 55;
                    const targetPitch = this.map3dIs3D ? pitch3d : 0;
                    map.easeTo({ pitch: targetPitch, duration: 600 });
                },

                resetMap3dCamera() {
                    const map = window._idcFrontendMap3d?.map;
                    if (!map || !this.map3dConfig) return;
                    const cfg = this.map3dConfig;
                    const pitch3d = Number(cfg.default_pitch) > 0 ? Number(cfg.default_pitch) : 55;
                    this.map3dIs3D = true;
                    map.flyTo({
                        center: [cfg.longitude, cfg.latitude],
                        zoom: cfg.default_zoom || 16.2,
                        pitch: pitch3d,
                        bearing: cfg.default_bearing ?? -20,
                        duration: 900
                    });
                },

                toggleMap3dBlocks() {
                    this.map3dShowBlocks = !this.map3dShowBlocks;
                    const map = window._idcFrontendMap3d?.map;
                    if (!map || !map.getLayer('3d-buildings-gray')) return;
                    map.setLayoutProperty(
                        '3d-buildings-gray',
                        'visibility',
                        this.map3dShowBlocks ? 'visible' : 'none'
                    );
                },

                // Đổi dự án nhanh từ Header chung của Chỉ căn & Bản đồ 3D
                async switchProjectFromHeader(projectId, projectSlug = null) {
                    const id = Number(projectId);
                    if (!id || id === Number(this.currentProject.id)) return;
                    this.currentProject.id = id;
                    if (projectSlug) {
                        this.currentProject.slug = projectSlug;
                    }

                    const baseFrontendUrl = @json(rtrim(url('/'), '/'));
                    if (this.activeMenu === 'locator' && this.currentProject.slug) {
                        const slugUrl = new URL(`${baseFrontendUrl}/${encodeURIComponent(this.currentProject.slug)}`, window.location.origin);
                        window.history.replaceState({}, '', slugUrl);
                    } else {
                        const url = new URL(window.location.href);
                        url.searchParams.set('project_id', id);
                        window.history.replaceState({}, '', url);
                    }

                    try {
                        const unitsApiTemplate = @json(route('frontend.project.units', ['projectId' => '__PROJECT_ID__']));
                        const unitsApiUrl = unitsApiTemplate.replace('__PROJECT_ID__', encodeURIComponent(id));
                        const response = await fetch(unitsApiUrl, { headers: { 'Accept': 'application/json' } });
                        if (response.ok) {
                            const data = await response.json();
                            if (data.success) {
                                this.unitsList = data.units;
                                this.floorplansList = data.floorplans;
                                this.templatesList = data.templates || [];
                                this.stats = data.stats;
                                this.availableBlocks = data.blocks;
                                this.availableFloors = data.floors;
                                this.availableTypes = data.unitTypes;
                                this.availableAxes = data.axes;
                                if (data.project) {
                                    this.currentProject.name = data.project.name;
                                }
                                if (data.has_inventory !== undefined) {
                                    this.hasInventoryActive = !!data.has_inventory;
                                }
                                this.selectedUnit = (this.unitsList && this.unitsList.length > 0) ? this.unitsList[0] : null;
                                this.selectedFloorplan = (this.floorplansList && this.floorplansList.length > 0) ? this.floorplansList[0] : null;
                                this.resetUnitFilters();
                            }
                        }
                    } catch (error) {
                        console.error('Error switching project from header:', error);
                    }

                    if (this.activeMenu === 'locator' && this.locatorSubTab === 'location') {
                        this.$nextTick(() => this.loadFrontendMap3d());
                    } else if (this.activeMenu === 'locator' && this.locatorSubTab === 'inventory' && this.hasInventoryActive) {
                        this.loadProjectSheetInventory(id);
                    }
                },

                // Chọn dự án và nhảy ngay tới mục Sơ đồ chỉ căn / mặt bằng
                async selectProjectAndSwitchLocator(projectId, projectName, projectSlug = null) {
                    console.log('DEBUG: Selecting Project ID:', projectId, 'Name:', projectName);
                    this.currentProject.id = projectId;
                    this.currentProject.name = projectName;
                    this.currentProject.slug = projectSlug || ('du-an-' + projectId);

                    // Cập nhật URL thành /{slug} để có thể chia sẻ link mở trực tiếp dự án này.
                    const baseFrontendUrl = @json(rtrim(url('/'), '/'));
                    const projectUrl = new URL(`${baseFrontendUrl}/${encodeURIComponent(this.currentProject.slug)}`, window.location.origin);
                    window.history.replaceState({}, '', projectUrl);
                    
                    // Gọi API lấy dữ liệu dự án mới
                    try {
                        const unitsApiTemplate = @json(route('frontend.project.units', ['projectId' => '__PROJECT_ID__']));
                        const unitsApiUrl = unitsApiTemplate.replace('__PROJECT_ID__', encodeURIComponent(projectId));
                        const response = await fetch(unitsApiUrl, { headers: { 'Accept': 'application/json' } });
                        
                        if (!response.ok) throw new Error('Network response was not ok');
                        
                        const data = await response.json();
                        
                        console.log('DEBUG: API Data received:', data);
                        if (data.success) {
                            this.unitsList = data.units;
                            this.floorplansList = data.floorplans;
                            this.templatesList = data.templates || [];
                            this.stats = data.stats;
                            this.availableBlocks = data.blocks;
                            this.availableFloors = data.floors;
                            this.availableTypes = data.unitTypes;
                            this.availableAxes = data.axes;
                            // Cập nhật thông tin dự án đang chọn
                            if(data.project) {
                                this.currentProject.name = data.project.name;
                            }
                            if (data.has_inventory !== undefined) {
                                this.hasInventoryActive = !!data.has_inventory;
                            }
                        }
                    } catch (error) {
                        console.error('Error fetching project units:', error);
                    }

                    this.switchMenu('locator');
                    this.locatorSubTab = 'location';
                    this.$nextTick(() => this.loadFrontendMap3d());
                    this.selectedUnit = (this.unitsList && this.unitsList.length > 0) ? this.unitsList[0] : null;
                    this.selectedFloorplan = (this.floorplansList && this.floorplansList.length > 0) ? this.floorplansList[0] : null;
                    this.mobileUnitPanelOpen = false;
                    this.mobileFloorplanPanelOpen = false;
                    this.resetUnitFilters();
                },

                // Chuyển tab con trong Sơ đồ dự án: Vị trí (3D), Chỉ căn, Mặt bằng, Bảng hàng
                switchLocatorSubTab(tabKey) {
                    if (tabKey === 'inventory' && !this.hasInventoryActive) {
                        return;
                    }
                    this.locatorSubTab = tabKey;
                    this.mobileUnitPanelOpen = false;
                    this.mobileFloorplanPanelOpen = false;
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tabKey);
                    window.history.replaceState({}, '', url);

                    if (tabKey === 'location') {
                        this.$nextTick(() => this.loadFrontendMap3d());
                    } else if (tabKey === 'inventory') {
                        this.loadProjectSheetInventory(this.currentProject.id);
                    }
                },

                // Lọc dự án (chỉ hiển thị dự án có chỉ căn)
                filterProject(name, address, hasLocators) {
                    if (!hasLocators) {
                        return false;
                    }
                    if (!this.projectSearch) return true;
                    const q = this.projectSearch.toLowerCase().trim();
                    return name.toLowerCase().includes(q) || address.toLowerCase().includes(q);
                },

                // Danh sách căn sau khi lọc (Computed)
                get filteredUnits() {
                    return this.unitsList.filter(u => {
                        // Lọc từ khóa mã căn hoặc trục căn
                        if (this.unitFilter.search) {
                            const q = this.unitFilter.search.toLowerCase().trim();
                            const code = (u.unit_code || '').toLowerCase();
                            const axis = (u.unit_axis || '').toLowerCase();
                            const axisWithPrefix = 'trục ' + axis;
                            const axisWithPrefixNoAccent = 'truc ' + axis;
                            if (!code.includes(q) && !axis.includes(q) && !axisWithPrefix.includes(q) && !axisWithPrefixNoAccent.includes(q)) {
                                return false;
                            }
                        }
                        // Lọc Tòa / Block
                        if (this.unitFilter.block && u.block !== this.unitFilter.block) {
                            return false;
                        }
                        // Lọc Tầng
                        if (this.unitFilter.floor && String(u.floor) !== String(this.unitFilter.floor)) {
                            return false;
                        }
                        // Lọc Trục căn
                        if (this.unitFilter.axis && String(u.unit_axis) !== String(this.unitFilter.axis)) {
                            return false;
                        }
                        // Lọc Loại căn
                        if (this.unitFilter.type && u.unit_type !== this.unitFilter.type) {
                            return false;
                        }
                        // Lọc Trạng thái
                        if (this.unitFilter.status) {
                            if (this.unitFilter.status === 'reserved') {
                                if (u.status !== 'reserved' && u.status !== 'deposited') return false;
                            } else if (u.status !== this.unitFilter.status) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                resetUnitFilters() {
                    this.unitFilter.search = '';
                    this.unitFilter.block = '';
                    this.unitFilter.floor = '';
                    this.unitFilter.axis = '';
                    this.unitFilter.type = '';
                    this.unitFilter.status = '';
                },

                // Mở Modal Chi tiết Căn hộ
                openUnitDetail(unit) {
                    this.selectedUnit = unit;
                    this.unitDetailModalOpen = true;
                },

                getSelectedPosterSource() {
                    return this.selectedUnit?.image_url || '';
                },

                getSelectedPosterLayout() {
                    const unit = this.selectedUnit;
                    if (!unit) return null;
                    let recipe = unit.composer_data;
                    if (typeof recipe === 'string') { try { recipe = JSON.parse(recipe); } catch (_) { recipe = null; } }
                    if (!recipe || !recipe.template_id) return null;
                    let template = (this.templatesList || []).find(item => String(item.id) === String(recipe.template_id));
                    if (!template && String(recipe.template_id) === 'default') {
                        template = { id:'default', image_url:'{{ asset('images/default-poster-phoi.jpg') }}', width:1000, height:1400, slots_config:{
                            canvas:{width:1000,height:1400}, image_slots:[
                                {id:'slot_1',key:'boc_mai',name:'Mặt bằng bóc mái 3D',x:650,y:160,width:280,height:340,radius:12},
                                {id:'slot_2',key:'mat_bang_tang',name:'Mặt bằng tầng chỉ căn',x:630,y:525,width:330,height:240,radius:12},
                                {id:'slot_3',key:'phoi_canh_toa',name:'Phối cảnh tổng thể',x:60,y:380,width:540,height:210,radius:12},
                                {id:'slot_4',key:'tien_ich_1',name:'Phối cảnh tiện ích',x:60,y:610,width:260,height:230,radius:12},
                                {id:'slot_5',key:'phan_khu',name:'Mặt bằng phân khu',x:340,y:610,width:260,height:230,radius:12},
                                {id:'slot_6',key:'phoi_canh_dem',name:'Phối cảnh ban đêm',x:200,y:860,width:760,height:240,radius:12}
                            ], text_slots:{
                                unit_code:{x:60,y:45,fontSize:26,color:'#fff'},unit_type:{x:395,y:45,fontSize:24,color:'#78350f'},
                                direction:{x:60,y:120,fontSize:20,color:'#fff'},view:{x:60,y:155,fontSize:20,color:'#fff'},
                                area:{x:60,y:190,fontSize:20,color:'#fff'},price:{x:280,y:285,fontSize:44,color:'#fff'}
                            }
                        }};
                    }
                    if (!template) return null;
                    let cfg = template.slots_config || {};
                    if (typeof cfg === 'string') { try { cfg = JSON.parse(cfg); } catch (_) { cfg = {}; } }
                    const width = Number(cfg.canvas?.width || template.width || 1000);
                    const height = Number(cfg.canvas?.height || template.height || 1400);
                    const slotImages = recipe.slotImages || {};
                    const identity = slot => [slot.id,slot.name,slot.key,slot.type].join(' ');
                    const images = (cfg.image_slots || []).map(slot => {
                        const slotIdentity = identity(slot);
                        const isRoof = /boc.?mai|roof.?plan|layout.?3d/i.test(slotIdentity);
                        const isFloorplan = /floor.?plan|mat.?bang.?tang/i.test(slotIdentity);
                        const source = (isRoof && (unit.layout_3d_image_url || unit.layout_3d_image))
                            || (isFloorplan && (unit.floorplan_image_url || unit.floorplan_image))
                            || slotImages[slot.id] || '';
                        return { id:slot.id, source:this.normalizePosterAssetUrl(source), x:Number(slot.x||0)/width*100, y:Number(slot.y||0)/height*100,
                            width:Number(slot.width||0)/width*100, height:Number(slot.height||0)/height*100, radius:Number(slot.radius||0)/width*100,
                            fit:/boc.?mai|floor.?plan|mat.?bang|layout.?3d/i.test(slotIdentity) ? 'contain' : 'cover' };
                    });
                    const form = { ...(recipe.posterForm || {}), unit_code:unit.unit_code || recipe.posterForm?.unit_code, unit_type:unit.unit_type || recipe.posterForm?.unit_type,
                        direction:unit.direction || recipe.posterForm?.direction, view:unit.view || recipe.posterForm?.view, area:unit.area || recipe.posterForm?.area,
                        price_text:unit.price_text || recipe.posterForm?.price_text, price_note:unit.price_note || recipe.posterForm?.price_note,
                        block:unit.block || recipe.posterForm?.block, floor:unit.floor || recipe.posterForm?.floor };
                    const valueMap={unit_code:form.unit_code,unit_type:form.unit_type,direction:form.direction,view:form.view,area:form.area,price:form.price_text,price_note:form.price_note,block:form.block,floor:form.floor};
                    const texts=Object.entries(cfg.text_slots || {}).map(([key,pos]) => {
                        if (!pos) return null;
                        const raw=valueMap[key] !== undefined ? valueMap[key] : (pos.sampleText || pos.label || '');
                        const value=`${pos.prefix && pos.prefix !== 'null' ? pos.prefix : ''}${raw || ''}${pos.suffix && pos.suffix !== 'null' ? pos.suffix : ''}`;
                        if (!value) return null;
                        return { key,value,x:Number(pos.x||0)/width*100,y:Number(pos.y||0)/height*100,
                            fontSize:Number(pos.fontSize||22)/width*100, color:pos.color||'#fff', weight:pos.fontWeight||'bold',
                            family:pos.fontFamily==='serif'?'Georgia,serif':'sans-serif', align:pos.align||'left',
                            badge:!!(pos.isBadge && pos.bgColor && pos.bgColor!=='transparent'), bg:pos.bgColor||'transparent',
                            border:pos.borderColor||'transparent', borderWidth:Number(pos.borderWidth||0)/width*100,
                            badgeWidth:pos.width ? Number(pos.width)/width*100 : null, badgeHeight:pos.height ? Number(pos.height)/height*100 : null,
                            radius:Number(pos.radius||8)/width*100 };
                    }).filter(Boolean);
                    return { width,height,ratio:width/height, background:this.normalizePosterAssetUrl(template.image_url || template.image || ''), images,texts };
                },

                posterImageStyle(image) {
                    return `left:${image.x}%;top:${image.y}%;width:${image.width}%;height:${image.height}%;border-radius:${image.radius}cqw;object-fit:${image.fit};`;
                },

                posterTextStyle(text) {
                    const transform = text.align === 'center' ? 'translateX(-50%)' : (text.align === 'right' ? 'translateX(-100%)' : 'none');
                    const badge = text.badge ? `background:${text.bg};border:${text.borderWidth}cqw solid ${text.border};border-radius:${text.radius}cqw;` : '';
                    const dimensions = text.badgeWidth ? `width:${text.badgeWidth}%;` : 'width:max-content;';
                    const badgeHeight = text.badgeHeight ? `height:${text.badgeHeight}%;` : '';
                    return `left:${text.x}%;top:${text.y}%;transform:${transform};font-size:${text.fontSize}cqw;color:${text.color};font-weight:${text.weight};font-family:${text.family};text-align:${text.align};white-space:nowrap;${badge}${dimensions}${badgeHeight}`;
                },

                normalizePosterAssetUrl(url) {
                    if (!url || typeof url !== 'string') return '';
                    if (/^(https?:|data:|blob:)/i.test(url)) {
                        const mediaPath = url.match(/\/unit-locators\/media\/(.+)$/);
                        return mediaPath ? '{{ url('unit-locators/media') }}/' + mediaPath[1] : url;
                    }
                    const path = url.replace(/^\/+/, '').replace(/^storage\//, '');
                    return '{{ url('unit-locators/media') }}/' + path;
                },

                async loadPosterAsset(url) {
                    return new Promise(resolve => {
                        if (!url) return resolve(null);
                        const image = new Image();
                        image.crossOrigin = 'anonymous';
                        image.onload = () => resolve(image);
                        image.onerror = () => resolve(null);
                        image.src = this.normalizePosterAssetUrl(url);
                    });
                },

                async renderSelectedPoster() {
                    const unit = this.selectedUnit;
                    const sequence = ++this.posterRenderSequence;
                    this.selectedPosterUrl = '';
                    if (!unit) return;
                    let recipe = unit.composer_data;
                    if (typeof recipe === 'string') { try { recipe = JSON.parse(recipe); } catch (_) { recipe = null; } }
                    if (!recipe || !recipe.template_id) return;
                    let template = (this.templatesList || []).find(item => String(item.id) === String(recipe.template_id));
                    if (!template && String(recipe.template_id) === 'default') {
                        template = {
                            image_url: '{{ asset('images/default-poster-phoi.jpg') }}', width: 1000, height: 1400,
                            slots_config: {
                                canvas: { width: 1000, height: 1400 },
                                image_slots: [
                                    { id:'slot_1',key:'boc_mai',name:'Mặt bằng bóc mái 3D',x:650,y:160,width:280,height:340,radius:12 },
                                    { id:'slot_2',key:'mat_bang_tang',name:'Mặt bằng tầng chỉ căn',x:630,y:525,width:330,height:240,radius:12 },
                                    { id:'slot_3',key:'phoi_canh_toa',name:'Phối cảnh tổng thể',x:60,y:380,width:540,height:210,radius:12 },
                                    { id:'slot_4',key:'tien_ich_1',name:'Phối cảnh tiện ích',x:60,y:610,width:260,height:230,radius:12 },
                                    { id:'slot_5',key:'phan_khu',name:'Mặt bằng phân khu',x:340,y:610,width:260,height:230,radius:12 },
                                    { id:'slot_6',key:'phoi_canh_dem',name:'Phối cảnh ban đêm',x:200,y:860,width:760,height:240,radius:12 }
                                ],
                                text_slots: {
                                    unit_code:{x:60,y:45,fontSize:26,color:'#fff'}, unit_type:{x:395,y:45,fontSize:24,color:'#78350f'},
                                    direction:{x:60,y:120,fontSize:20,color:'#fff'}, view:{x:60,y:155,fontSize:20,color:'#fff'},
                                    area:{x:60,y:190,fontSize:20,color:'#fff'}, price:{x:280,y:285,fontSize:44,color:'#fff'}
                                }
                            }
                        };
                    }
                    if (!template) return;
                    const cfg = typeof template.slots_config === 'string' ? JSON.parse(template.slots_config || '{}') : (template.slots_config || {});
                    const width = Number(cfg.canvas?.width || template.width || 1000);
                    const height = Number(cfg.canvas?.height || template.height || 1400);
                    const canvas = document.createElement('canvas');
                    canvas.width = width; canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    const background = await this.loadPosterAsset(template.image_url || template.image || '');
                    if (background) ctx.drawImage(background, 0, 0, width, height);
                    else { const gradient = ctx.createLinearGradient(0, 0, width, height); gradient.addColorStop(0, '#3f1703'); gradient.addColorStop(.55, '#7c2d05'); gradient.addColorStop(1, '#270e02'); ctx.fillStyle = gradient; ctx.fillRect(0, 0, width, height); }
                    const slots = cfg.image_slots || [];
                    for (const slot of slots) {
                        const x=Number(slot.x||0), y=Number(slot.y||0), w=Number(slot.width||0), h=Number(slot.height||0);
                        const slotIdentity = [slot.id,slot.name,slot.key,slot.type].join(' ');
                        const roofPlanSlot = /boc.?mai|roof.?plan|layout.?3d/i.test(slotIdentity);
                        const floorplanSlot = /floor.?plan|mat.?bang.?tang/i.test(slotIdentity);
                        // Luôn lấy ảnh bóc mái mới nhất của căn; fallback về ảnh gán trong recipe cũ.
                        const path = (roofPlanSlot && (unit.layout_3d_image_url || unit.layout_3d_image))
                            || (floorplanSlot && (unit.floorplan_image_url || unit.floorplan_image))
                            || recipe.slotImages?.[slot.id];
                        const image = await this.loadPosterAsset(path);
                        if (sequence !== this.posterRenderSequence) return;
                        if (!image) continue;
                        ctx.save();
                        const radius = Number(slot.radius||0);
                        ctx.beginPath(); if (ctx.roundRect) ctx.roundRect(x,y,w,h,radius); else ctx.rect(x,y,w,h); ctx.clip();
                        const full = /boc.?mai|floor.?plan|mat.?bang|layout.?3d/i.test(slotIdentity);
                        const scale = full ? Math.min(w/image.naturalWidth,h/image.naturalHeight) : Math.max(w/image.naturalWidth,h/image.naturalHeight);
                        const dw=image.naturalWidth*scale, dh=image.naturalHeight*scale;
                        const imageX=x+(w-dw)/2, imageY=y+(h-dh)/2;
                        ctx.drawImage(image, imageX, imageY, dw, dh);
                        const sourceUrl = String(path || '');
                        if (floorplanSlot && !/unit_canvas_|locator_/i.test(sourceUrl) && unit.highlight_data) {
                            let highlight = unit.highlight_data;
                            if (typeof highlight === 'string') { try { highlight = JSON.parse(highlight); } catch (_) { highlight = null; } }
                            if (highlight) {
                                const color = highlight.pinColor || '#ef4444';
                                const box = highlight.locatorBox || highlight.locator_box;
                                if ((highlight.locatorStyle === 'box' || highlight.locatorStyle === 'box_arrow' || !highlight.locatorStyle) && box) {
                                    const bx=imageX+Number(box.x||0)*scale, by=imageY+Number(box.y||0)*scale;
                                    const bw=Number(box.w||0)*scale, bh=Number(box.h||0)*scale;
                                    ctx.save();
                                    if (highlight.boxHasFill !== false) { ctx.fillStyle='rgba(239,68,68,0.20)'; ctx.fillRect(bx,by,bw,bh); }
                                    ctx.strokeStyle=color; ctx.lineWidth=Math.max(2,Number(highlight.boxBorderWidth||6)*scale);
                                    ctx.strokeRect(bx,by,bw,bh);
                                    if (highlight.boxHasLabel !== false) {
                                        const label=unit.unit_code || '';
                                        ctx.font=`bold ${Math.max(10,Math.round(14*scale))}px sans-serif`;
                                        const labelWidth=ctx.measureText(label).width+12, labelHeight=Math.max(18,Math.round(20*scale));
                                        ctx.fillStyle=color; ctx.fillRect(bx,Math.max(imageY,by-labelHeight),labelWidth,labelHeight);
                                        ctx.fillStyle='#fff'; ctx.textAlign='left'; ctx.textBaseline='middle';
                                        ctx.fillText(label,bx+6,Math.max(imageY,by-labelHeight)+labelHeight/2);
                                    }
                                    if (highlight.hasArrow !== false && highlight.arrowStart && highlight.arrowHead) {
                                        ctx.beginPath(); ctx.moveTo(imageX+Number(highlight.arrowStart.x||0)*scale,imageY+Number(highlight.arrowStart.y||0)*scale);
                                        ctx.lineTo(imageX+Number(highlight.arrowHead.x||0)*scale,imageY+Number(highlight.arrowHead.y||0)*scale);
                                        ctx.strokeStyle=color; ctx.lineWidth=Math.max(2,5*scale); ctx.stroke();
                                        const ax=imageX+Number(highlight.arrowHead.x||0)*scale, ay=imageY+Number(highlight.arrowHead.y||0)*scale;
                                        ctx.beginPath(); ctx.moveTo(ax,ay); ctx.lineTo(ax-10*scale,ay-5*scale); ctx.lineTo(ax-8*scale,ay+7*scale); ctx.closePath(); ctx.fillStyle=color; ctx.fill();
                                    }
                                    ctx.restore();
                                } else if (highlight.marker) {
                                    const mx=imageX+Number(highlight.marker.x||0)*scale, my=imageY+Number(highlight.marker.y||0)*scale;
                                    ctx.save(); ctx.beginPath(); ctx.arc(mx,my,Math.max(6,20*scale),0,Math.PI*2);
                                    ctx.fillStyle=color; ctx.fill(); ctx.lineWidth=Math.max(2,3*scale); ctx.strokeStyle='#fff'; ctx.stroke(); ctx.restore();
                                }
                            }
                        }
                        ctx.restore();
                        if (slot.border && slot.border !== 'none' && Number(slot.borderWidth)>0) { ctx.strokeStyle=slot.border; ctx.lineWidth=Number(slot.borderWidth); ctx.strokeRect(x,y,w,h); }
                    }
                    const form = { ...(recipe.posterForm || {}), unit_code: unit.unit_code || recipe.posterForm?.unit_code, unit_type: unit.unit_type || recipe.posterForm?.unit_type, direction: unit.direction || recipe.posterForm?.direction, view: unit.view || recipe.posterForm?.view, area: unit.area || recipe.posterForm?.area, price_text: unit.price_text || recipe.posterForm?.price_text, price_note: unit.price_note || recipe.posterForm?.price_note, block: unit.block || recipe.posterForm?.block, floor: unit.floor || recipe.posterForm?.floor };
                    const values = { unit_code:form.unit_code, unit_type:form.unit_type, direction:form.direction, view:form.view, area:form.area, price:form.price_text, price_note:form.price_note, block:form.block, floor:form.floor };
                    for (const [key,pos] of Object.entries(cfg.text_slots || {})) {
                        if (!pos || values[key] === undefined) continue;
                        const text = `${pos.prefix && pos.prefix !== 'null' ? pos.prefix : ''}${values[key] || ''}${pos.suffix && pos.suffix !== 'null' ? pos.suffix : ''}`;
                        if (!text) continue;
                        ctx.save(); ctx.font = `${pos.fontWeight || 'bold'} ${Number(pos.fontSize||22)}px ${pos.fontFamily === 'serif' ? 'Georgia, serif' : 'sans-serif'}`;
                        ctx.fillStyle=pos.color||'#fff'; ctx.textAlign=pos.align||'left'; ctx.textBaseline='top';
                        if (pos.isBadge && pos.bgColor && pos.bgColor !== 'transparent') { const tw=ctx.measureText(text).width, bw=Number(pos.width||tw+20), bh=Number(pos.height||Number(pos.fontSize||22)+12), bx=pos.align==='center'?Number(pos.x)-bw/2:(pos.align==='right'?Number(pos.x)-bw:Number(pos.x)); ctx.fillStyle=pos.bgColor; ctx.fillRect(bx,Number(pos.y),bw,bh); ctx.fillStyle=pos.color||'#fff'; ctx.textAlign='center'; ctx.textBaseline='middle'; ctx.fillText(text,bx+bw/2,Number(pos.y)+bh/2); }
                        else ctx.fillText(text,Number(pos.x||0),Number(pos.y||0));
                        ctx.restore();
                    }
                    if (sequence !== this.posterRenderSequence) return;
                    try { this.selectedPosterUrl = canvas.toDataURL('image/png'); } catch (error) { console.warn('Không thể dựng poster từ cấu hình:', error); }
                },

                // Tải / Lưu ảnh về thiết bị (Tối ưu đặc biệt cho iPhone lưu vào Thư viện Ảnh Photos)
                async saveImageToDevice(source, filename, title = '') {
                    if (!source) return;
                    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                    const isMobile = isIOS || /Android/i.test(navigator.userAgent);

                    // 1. Trên Mobile (đặc biệt iPhone Safari), dùng Web Share API với File
                    // Khi mở Bảng chia sẻ iOS, người dùng chọn "Lưu hình ảnh" là ảnh sẽ được lưu thẳng vào Album Ảnh (Photos)
                    if (isMobile && navigator.share && navigator.canShare) {
                        try {
                            let blob;
                            if (source.startsWith('data:')) {
                                const arr = source.split(',');
                                const mime = arr[0].match(/:(.*?);/)?.[1] || 'image/png';
                                const bstr = atob(arr[1]);
                                let n = bstr.length;
                                const u8arr = new Uint8Array(n);
                                while (n--) {
                                    u8arr[n] = bstr.charCodeAt(n);
                                }
                                blob = new Blob([u8arr], { type: mime });
                            } else {
                                const resp = await fetch(source);
                                blob = await resp.blob();
                            }

                            const file = new File([blob], filename, { type: blob.type || 'image/png' });

                            if (navigator.canShare({ files: [file] })) {
                                await navigator.share({
                                    files: [file],
                                    title: title || filename,
                                    text: title || filename
                                });
                                return;
                            }
                        } catch (shareErr) {
                            if (shareErr.name === 'AbortError') {
                                return; // Người dùng chủ động huỷ chia sẻ
                            }
                            console.warn('Share API không thành công, dùng phương án dự phòng:', shareErr);
                        }
                    }

                    // 2. Dự phòng trên iOS (nếu app nhúng như Zalo/FB chặn Share API): Mở Lightbox để chạm giữ lưu ảnh
                    if (isIOS) {
                        this.openLightbox(source, `${title || filename} (Chạm và giữ vào ảnh để chọn 'Lưu vào Ảnh')`);
                        return;
                    }

                    // 3. Cho máy tính Desktop hoặc Android: Tải file trực tiếp về máy
                    const link = document.createElement('a');
                    link.href = source;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                },

                async downloadSelectedPoster() {
                    if (this.isDownloadingPoster) return;
                    this.isDownloadingPoster = true;
                    try {
                        this.selectedPosterUrl = '';
                        await this.renderSelectedPoster();
                        const source = this.selectedPosterUrl || this.selectedUnit?.image_url || '';
                        if (!source) {
                            alert('Không tìm thấy hình ảnh chỉ căn để tải về.');
                            return;
                        }
                        const unitCode = (this.selectedUnit?.unit_code || 'can-ho').replace(/[^a-z0-9_-]/gi, '-');
                        const filename = `Poster-${unitCode}.png`;
                        await this.saveImageToDevice(source, filename, `Poster căn hộ ${this.selectedUnit?.unit_code || ''}`);
                    } finally {
                        this.isDownloadingPoster = false;
                    }
                },

                downloadFloorplanImage(floorplan) {
                    if (!floorplan || !floorplan.image_url) return;
                    const name = (floorplan.name || 'mat-bang').replace(/[^a-z0-9_-]/gi, '-');
                    const filename = `Mat-bang-${name}.png`;
                    this.saveImageToDevice(floorplan.image_url, filename, `Mặt bằng ${floorplan.name || ''}`);
                },

                // Mở Modal Bài viết
                openArticleModal(art) {
                    this.selectedArticle = art;
                    this.articleModalOpen = true;
                },

                // Mở Modal Tư vấn
                openConsultationModal(projectName = '', unitCode = '') {
                    this.consultForm.projectName = projectName || this.currentProject.name;
                    this.consultForm.unitCode = unitCode || '';
                    this.switchMenu('contact');
                },

                // Mở Lightbox xem ảnh lớn
                openLightbox(imageUrl, title = '') {
                    if (!imageUrl) return;
                    this.lightboxImage = imageUrl;
                    this.lightboxTitle = title;
                    this.lightboxOpen = true;
                },

                // Chuyển giá căn vào Bảng tính vay
                calculateLoanForUnit(unit) {
                    this.unitDetailModalOpen = false;
                    const numPrice = this.getUnitNumericPrice(unit);
                    if (numPrice && numPrice > 0) {
                        this.calc.price = numPrice;
                    }
                    this.recalculateLoan();
                    this.switchMenu('calculator');
                },

                // Lấy giá trị số của căn hộ
                getUnitNumericPrice(unit) {
                    if (!unit) return 0;
                    let numPrice = Number(unit.price) || 0;
                    if (numPrice <= 0 && unit.price_text && unit.price_text.includes('tỷ')) {
                        const val = parseFloat(unit.price_text.replace(/[^\d.]/g, ''));
                        if (!isNaN(val)) numPrice = val * 1000000000;
                    }
                    return numPrice;
                },

                // Format giá ngắn gọn (Tỷ / Triệu)
                formatShortPrice(num) {
                    if (!num || isNaN(num) || num <= 0) return 'Đang cập nhật';
                    if (num >= 1000000000) {
                        return (num / 1000000000).toFixed(2).replace(/\.?0+$/, '') + ' Tỷ';
                    }
                    if (num >= 1000000) {
                        return (num / 1000000).toFixed(0) + ' Triệu';
                    }
                    return new Intl.NumberFormat('vi-VN').format(num) + ' đ';
                },

                // Tính toán bảng vay
                recalculateLoan() {
                    const price = Number(this.calc.price) || 0;
                    const ratio = Number(this.calc.ratio) || 70;
                    const years = Number(this.calc.years) || 20;
                    const interestRate = Number(this.calc.interestRate) || 7.5;

                    this.calc.loanAmount = Math.round(price * (ratio / 100));
                    this.calc.downPayment = Math.round(price - this.calc.loanAmount);

                    const totalMonths = Math.max(1, years * 12);
                    this.calc.monthlyPrincipal = Math.round(this.calc.loanAmount / totalMonths);

                    const monthlyInterestRate = (interestRate / 100) / 12;
                    this.calc.firstMonthInterest = Math.round(this.calc.loanAmount * monthlyInterestRate);

                    this.calc.firstMonthTotal = this.calc.monthlyPrincipal + this.calc.firstMonthInterest;
                },

                formatCurrency(val) {
                    if (!val || isNaN(val)) return '0 VNĐ';
                    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(val);
                },

                // Xử lý gửi Form tư vấn
                async submitConsultationForm() {
                    this.consultForm.submitting = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const response = await fetch('{{ route("frontend.consultation") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                name: this.consultForm.name,
                                phone: this.consultForm.phone,
                                email: this.consultForm.email,
                                project_name: this.consultForm.projectName,
                                unit_code: this.consultForm.unitCode,
                                note: this.consultForm.note
                            })
                        });

                        const res = await response.json();
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Tiếp nhận thành công!',
                                text: res.message,
                                confirmButtonColor: '#2563eb'
                            });
                            this.consultForm.note = '';
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Không thể gửi yêu cầu',
                                text: res.message || 'Vui lòng kiểm tra lại thông tin.',
                                confirmButtonColor: '#2563eb'
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi kết nối',
                            text: 'Đã có lỗi xảy ra. Quý khách vui lòng gọi hotline 1900 8686 để được hỗ trợ ngay.',
                            confirmButtonColor: '#2563eb'
                        });
                    } finally {
                        this.consultForm.submitting = false;
                    }
                },

                // Xử lý Đăng nhập nhanh bằng AJAX
                async submitQuickLogin() {
                    this.loginForm.submitting = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const response = await fetch('{{ route("login.post") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                email: this.loginForm.email,
                                password: this.loginForm.password,
                                remember: this.loginForm.remember
                            })
                        });

                        const res = await response.json();
                        if (response.ok && res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Đăng nhập thành công!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            setTimeout(() => {
                                window.location.href = res.redirect || '{{ route("home") }}';
                            }, 1000);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Đăng nhập thất bại',
                                text: res.message || 'Thông tin tài khoản hoặc mật khẩu không chính xác.',
                                confirmButtonColor: '#2563eb'
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi máy chủ',
                            text: 'Không thể kết nối đến máy chủ đăng nhập.',
                            confirmButtonColor: '#2563eb'
                        });
                    } finally {
                        this.loginForm.submitting = false;
                    }
                },

                // Xử lý Đăng xuất
                handleLogout() {
                    Swal.fire({
                        title: 'Xác nhận đăng xuất?',
                        text: 'Bạn sẽ quay trở lại chế độ khách thăm quan.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Đăng xuất ngay',
                        cancelButtonText: 'Ở lại'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('logoutFormStandard').submit();
                        }
                    });
                },

                // Cập nhật thông tin tài khoản
                async updateUserProfile() {
                    this.profileForm.submitting = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const response = await fetch('{{ route("profile.update") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                name: this.profileForm.name,
                                email: this.profileForm.email
                            })
                        });

                        const res = await response.json();
                        if (response.ok && res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Thành công',
                                text: res.message,
                                confirmButtonColor: '#2563eb'
                            });
                            setTimeout(() => window.location.reload(), 1200);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: res.message || 'Không thể cập nhật hồ sơ.',
                                confirmButtonColor: '#2563eb'
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi kết nối',
                            text: 'Đã xảy ra lỗi máy chủ.',
                            confirmButtonColor: '#2563eb'
                        });
                    } finally {
                        this.profileForm.submitting = false;
                    }
                },

                // Đổi mật khẩu
                async changeUserPassword() {
                    if (this.passwordForm.newPassword !== this.passwordForm.confirmPassword) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Mật khẩu chưa khớp',
                            text: 'Xác nhận mật khẩu mới không trùng khớp.',
                            confirmButtonColor: '#2563eb'
                        });
                        return;
                    }

                    this.passwordForm.submitting = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const response = await fetch('{{ route("profile.password") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                current_password: this.passwordForm.currentPassword,
                                new_password: this.passwordForm.newPassword,
                                new_password_confirmation: this.passwordForm.confirmPassword
                            })
                        });

                        const res = await response.json();
                        if (response.ok && res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Thành công',
                                text: res.message,
                                confirmButtonColor: '#2563eb'
                            });
                            this.passwordForm.currentPassword = '';
                            this.passwordForm.newPassword = '';
                            this.passwordForm.confirmPassword = '';
                            this.userInfoModalOpen = false;
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: res.message || 'Mật khẩu hiện tại không chính xác.',
                                confirmButtonColor: '#2563eb'
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi kết nối',
                            text: 'Đã xảy ra lỗi máy chủ.',
                            confirmButtonColor: '#2563eb'
                        });
                    } finally {
                        this.passwordForm.submitting = false;
                    }
                },

                // Danh sách căn Google Sheet sau khi lọc (Computed)
                get filteredSheetUnits() {
                    if (!this.sheetData || !this.sheetData.units) return [];
                    return this.sheetData.units.filter(u => {
                        // Lọc từ khóa tìm kiếm
                        if (this.sheetFilter.search) {
                            const q = this.sheetFilter.search.toLowerCase().trim();
                            const code = (u.unit_code || '').toLowerCase();
                            const type = (u.unit_type || '').toLowerCase();
                            const view = (u.view || '').toLowerCase();
                            const payment = (u.payment_method || '').toLowerCase();
                            const room = (u.room_number ? 'số nhà ' + u.room_number : '').toLowerCase();
                            if (!code.includes(q) && !type.includes(q) && !view.includes(q) && !payment.includes(q) && !room.includes(q)) {
                                return false;
                            }
                        }
                        // Lọc trạng thái
                        if (this.sheetFilter.status && u.status !== this.sheetFilter.status) {
                            return false;
                        }
                        // Lọc loại căn
                        if (this.sheetFilter.type && u.unit_type !== this.sheetFilter.type) {
                            return false;
                        }
                        // Lọc hướng ban công
                        if (this.sheetFilter.direction && u.direction !== this.sheetFilter.direction) {
                            return false;
                        }
                        // Lọc khoảng giá
                        if (this.sheetFilter.priceRange) {
                            const p = Number(u.price) || 0;
                            if (this.sheetFilter.priceRange === 'under_2' && p >= 2000000000) return false;
                            if (this.sheetFilter.priceRange === '2_to_2_5' && (p < 2000000000 || p > 2500000000)) return false;
                            if (this.sheetFilter.priceRange === 'above_2_5' && p <= 2500000000) return false;
                        }
                        return true;
                    });
                },

                // Tải dữ liệu Bảng hàng Google Sheet theo từng dự án
                async loadProjectSheetInventory(projectId = null, force = false, sheetName = null) {
                    const pid = projectId || this.currentProject.id;
                    if (!pid) return;
                    this.sheetLoading = true;
                    this.sheetError = null;
                    const targetSheet = sheetName || this.selectedSheetTab;
                    try {
                        let url = `/api/inventory/sheet?project_id=${encodeURIComponent(pid)}`;
                        if (force) url += '&refresh=1';
                        if (targetSheet) url += `&sheet=${encodeURIComponent(targetSheet)}`;

                        const res = await fetch(url);
                        const data = await res.json();
                        if (data.success && data.current_sheet) {
                            this.sheetData = data.current_sheet;
                            this.sheetLastUpdated = data.updated_at || 'Vừa xong';
                            this.selectedSheetTab = data.current_sheet.name || targetSheet;
                            this.sheetSourceUrl = data.sheet_url || this.sheetSourceUrl;
                            this.hasInventoryConfig = true;
                            this.hasInventoryActive = true;
                            if (data.sheets && data.sheets.length > 0) {
                                this.sheetTabs = data.sheets;
                            }
                            if (force && window.Swal) {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Đã đồng bộ dữ liệu mới nhất từ Google Drive!',
                                    showConfirmButton: false,
                                    timer: 2500
                                });
                            }
                        } else {
                            this.hasInventoryConfig = data.has_config !== false;
                            this.hasInventoryActive = !!data.is_active;
                            if (!this.hasInventoryActive && this.locatorSubTab === 'inventory') {
                                this.locatorSubTab = 'units';
                            }
                            this.sheetError = data.message || 'Dự án này chưa được cấu hình bảng hàng Google Sheet.';
                        }
                    } catch (err) {
                        console.error('Lỗi tải bảng hàng dự án:', err);
                        this.sheetError = 'Không thể kết nối lấy dữ liệu bảng hàng.';
                    } finally {
                        this.sheetLoading = false;
                    }
                },

                // Đồng bộ mới dữ liệu từ Google Drive
                async refreshGoogleSheetData(sheetName = null) {
                    await this.loadProjectSheetInventory(this.currentProject.id, true, sheetName);
                },

                // Chuyển tab giỏ hàng (sheet)
                async switchSheetTab(sheetName) {
                    if (this.selectedSheetTab === sheetName) return;
                    this.selectedSheetTab = sheetName;
                    await this.loadProjectSheetInventory(this.currentProject.id, false, sheetName);
                },

                // Xuất file CSV bảng hàng Google Sheet
                exportSheetCsv() {
                    const list = this.filteredSheetUnits;
                    if (!list || list.length === 0) {
                        if (window.Swal) {
                            Swal.fire({ icon: 'warning', title: 'Không có dữ liệu', text: 'Không có căn nào phù hợp với bộ lọc hiện tại để xuất.' });
                        }
                        return;
                    }
                    const headers = ['STT', 'Mã Căn', 'Loại Căn', 'Số Nhà', 'Tầng', 'Tòa', 'DT Thông Thủy (m2)', 'DT Tim Tường (m2)', 'Hướng', 'View', 'Giá VN (chưa VAT)', 'Giá Nước Ngoài (chưa VAT)', 'Phương Thức TT', 'Trạng Thái'];
                    const rows = list.map(u => [
                        u.stt,
                        u.unit_code,
                        u.unit_type,
                        u.room_number || '',
                        u.floor,
                        u.block,
                        u.net_area,
                        u.gross_area,
                        u.direction,
                        `"${(u.view || '').replace(/"/g, '""')}"`,
                        u.price,
                        u.price_foreign,
                        `"${(u.payment_method || '').replace(/"/g, '""')}"`,
                        u.status_label
                    ]);
                    const csvContent = "\uFEFF" + [headers.join(','), ...rows.map(e => e.join(','))].join('\n');
                    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement("a");
                    link.setAttribute("href", url);
                    link.setAttribute("download", `Bang_hang_${this.selectedSheetTab.replace(/\s+/g, '_')}_${new Date().toISOString().slice(0,10)}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                },

                // Xuất file CSV bảng hàng
                exportInventoryCsv() {
                    const headers = ['Mã căn', 'Tòa', 'Tầng', 'Loại căn', 'Diện tích (m2)', 'Hướng', 'Giá niêm yết', 'Trạng thái'];
                    const rows = this.filteredUnits.map(u => [
                        u.unit_code,
                        u.block || '',
                        u.floor || '',
                        u.unit_type || '2PN',
                        u.area || '',
                        u.direction || '',
                        u.price_text || u.display_price || '',
                        u.status === 'available' ? 'Còn trống' : (u.status === 'sold' ? 'Đã bán' : 'Đang giữ chỗ')
                    ]);

                    let csvContent = "data:text/csv;charset=utf-8,\uFEFF" 
                        + [headers.join(','), ...rows.map(e => e.map(item => `"${item}"`).join(','))].join('\n');

                    const encodedUri = encodeURI(csvContent);
                    const link = document.createElement("a");
                    link.setAttribute("href", encodedUri);
                    link.setAttribute("download", `Bang_hang_${this.currentProject.name}_${new Date().toISOString().slice(0,10)}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            }
        }
    </script>
</body>
</html>
