@extends('layouts.admin')

@section('title', 'Quản lý Bản đồ 3D')
@section('page-title', 'Quản lý Bản đồ 3D Dự án')

@section('content')
<div class="space-y-6">

    @if ($dbError)
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 flex items-start gap-3 shadow-sm">
        <i class="fa-solid fa-triangle-exclamation text-amber-600 text-xl mt-0.5"></i>
        <div class="flex-1 text-sm">
            <h4 class="font-bold text-amber-900">Cảnh báo kết nối Database Dùng chung</h4>
            <p class="mt-0.5 text-amber-700">{{ $dbError }}</p>
            <a href="{{ route('admin.databases.index') }}" class="inline-block mt-2 font-semibold underline text-amber-900 hover:text-amber-950">
                Đi đến trang Cấu hình Database &rarr;
            </a>
        </div>
    </div>
    @endif

    <!-- Search & Filter Controls -->
    <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.map-3d.index') }}" class="w-full md:w-96 flex items-center gap-2">
            <div class="relative w-full">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Tìm theo tên dự án, địa chỉ..." 
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition bg-slate-50/50"
                >
                @if(!empty($search))
                <a href="{{ route('admin.map-3d.index', ['filter' => $filter]) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-circle-xmark text-sm"></i>
                </a>
                @endif
            </div>
            @if($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 transition shrink-0 shadow-sm">
                Tìm
            </button>
        </form>

        <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl w-full md:w-auto justify-center">
            <a 
                href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'all', 'page' => 1])) }}" 
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'all' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Tất cả dự án
            </a>
            <a 
                href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'configured', 'page' => 1])) }}" 
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'configured' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Đã cấu hình 3D
            </a>
            <a 
                href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'unconfigured', 'page' => 1])) }}" 
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'unconfigured' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Chưa cấu hình
            </a>
        </div>
    </div>

    <!-- Projects Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 text-xs uppercase font-bold tracking-wider">
                        <th class="py-3.5 px-4 w-16 text-center">ID</th>
                        <th class="py-3.5 px-4">Tên Dự án BĐS</th>
                        <th class="py-3.5 px-4">Tọa độ (Lng, Lat)</th>
                        <th class="py-3.5 px-4 text-center">Trạng thái 3D</th>
                        <th class="py-3.5 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($projects as $item)
                    <tr class="hover:bg-slate-50/70 transition group">
                        <td class="py-3 px-4 text-center text-slate-400 font-mono text-xs">#{{ $item->id }}</td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-3">
                                <img 
                                    src="{{ !empty($item->img) ? route('admin.unit-locators.project-image', $item->img) : asset('images/placeholder-floorplan.svg') }}" 
                                    alt="{{ $item->name }}" 
                                    class="w-11 h-11 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0"
                                    onerror="this.onerror=null; this.src='{{ route('admin.unit-locators.project-image', 'default.jpg') }}';"
                                >
                                <div class="min-w-0">
                                    <a href="{{ route('admin.map-3d.edit', $item->id) }}" class="font-bold text-slate-800 hover:text-indigo-600 transition block truncate max-w-xs sm:max-w-md">
                                        {{ $item->name }}
                                    </a>
                                    @if(!empty($item->address))
                                    <span class="text-xs text-slate-400 truncate block max-w-xs sm:max-w-md">
                                        <i class="fa-solid fa-location-dot text-[10px] mr-1 text-rose-400"></i>{{ $item->address }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-xs text-slate-600 font-mono">
                            @if($item->map_config)
                                {{ number_format((float)$item->map_config->longitude, 5) }}, {{ number_format((float)$item->map_config->latitude, 5) }}
                            @else
                                <span class="text-slate-400 font-sans italic">Chưa thiết lập</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($item->map_config && $item->map_config->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Đang bật</span>
                                </span>
                            @elseif($item->map_config)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Đã cấu hình (Ẩn)</span>
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                    Chưa cấu hình
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a 
                                href="{{ route('admin.map-3d.edit', $item->id) }}" 
                                class="inline-flex items-center gap-1.5 py-1.5 px-3.5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white font-bold text-xs transition duration-150"
                            >
                                <i class="fa-solid fa-cubes text-xs"></i>
                                <span>Cấu hình Bản đồ 3D</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-400 text-sm">
                            Không tìm thấy dự án nào phù hợp.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(method_exists($projects, 'links'))
    <div class="pt-2">
        {{ $projects->links() }}
    </div>
    @endif

</div>
@endsection
