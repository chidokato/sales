@extends('layouts.admin')

@section('title', 'Quản lý Bản đồ 3D')
@section('page-title', 'Quản lý Bản đồ 3D')

@section('header-actions')
    <a
        href="{{ route('admin.map-3d.create') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition"
    >
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Tạo Map 3D mới</span>
    </a>
@endsection

@section('content')
<div class="space-y-6">

    @if (session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 shadow-sm text-sm font-semibold">
        <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if (session('error'))
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3 shadow-sm text-sm font-semibold">
        <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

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

    <!-- Search, Filter & Create Controls -->
    <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.map-3d.index') }}" class="w-full lg:w-96 flex items-center gap-2">
            <div class="relative w-full">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Tìm theo tên map, tên dự án..."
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

        <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto justify-between lg:justify-end">
            <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl">
                <a
                    href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'all', 'page' => 1])) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'all' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Tất cả ({{ $totalMapsCount }})
                </a>
                <a
                    href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'active', 'page' => 1])) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'active' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Đang bật ({{ $activeCount }})
                </a>
                <a
                    href="{{ route('admin.map-3d.index', array_merge(request()->query(), ['filter' => 'inactive', 'page' => 1])) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $filter === 'inactive' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Đang ẩn ({{ $inactiveCount }})
                </a>
            </div>

            <a
                href="{{ route('admin.map-3d.create') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition shrink-0"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tạo Map 3D mới</span>
            </a>
        </div>
    </div>

    <!-- Maps Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 text-xs uppercase font-bold tracking-wider">
                        <th class="py-3.5 px-4 w-16 text-center">ID</th>
                        <th class="py-3.5 px-4">Tên Map 3D</th>
                        <th class="py-3.5 px-4">Dự án tương ứng</th>
                        <th class="py-3.5 px-4">Tọa độ (Lng, Lat)</th>
                        <th class="py-3.5 px-4 text-center">Trạng thái</th>
                        <th class="py-3.5 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($maps as $item)
                    <tr class="hover:bg-slate-50/70 transition group">
                        <td class="py-3 px-4 text-center text-slate-400 font-mono text-xs">#{{ $item->id }}</td>
                        <td class="py-3 px-4">
                            <div class="min-w-0">
                                <a href="{{ route('admin.map-3d.edit', $item->id) }}" class="font-bold text-slate-800 hover:text-indigo-600 transition block truncate max-w-xs sm:max-w-sm">
                                    {{ $item->name ?: ('Bản đồ 3D #' . $item->id) }}
                                </a>
                                <span class="inline-flex items-center gap-1 mt-1 text-[11px] font-semibold {{ ($item->map_type ?? '3d_model') === 'aerial_image' ? 'text-sky-600' : 'text-indigo-600' }}">
                                    <i class="fa-solid {{ ($item->map_type ?? '3d_model') === 'aerial_image' ? 'fa-layer-group' : 'fa-building' }} text-[10px]"></i>
                                    {{ ($item->map_type ?? '3d_model') === 'aerial_image' ? 'Quần thể (Ảnh)' : 'Tòa nhà 3D' }}
                                </span>
                                @if(!empty($item->folder_path))
                                <div class="mt-1 flex items-center gap-1.5 text-[11px] text-slate-500 font-mono">
                                    <i class="fa-regular fa-folder-open text-amber-500 text-[11px]"></i>
                                    <span class="truncate max-w-[240px]" title="{{ $item->full_folder_path }}">storage/app/public/{{ $item->folder_path }}</span>
                                    <button
                                        type="button"
                                        onclick="navigator.clipboard?.writeText(@js($item->full_folder_path)); this.title='Đã copy!';"
                                        class="text-slate-400 hover:text-indigo-600 transition"
                                        title="Copy đường dẫn thư mục"
                                    >
                                        <i class="fa-regular fa-copy text-[10px]"></i>
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2 min-w-[220px] max-w-xs" x-data="{ saving: false, saved: false, err: '' }">
                                @if($item->project)
                                <img
                                    src="{{ !empty($item->project->img) ? route('admin.unit-locators.project-image', $item->project->img) : asset('images/placeholder-floorplan.svg') }}"
                                    alt="{{ $item->project->name }}"
                                    class="w-9 h-9 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0"
                                    onerror="this.onerror=null; this.src='{{ route('admin.unit-locators.project-image', 'default.jpg') }}';"
                                >
                                @endif
                                <div class="flex-1 min-w-0">
                                    <select
                                        aria-label="Chọn dự án cho Map #{{ $item->id }}"
                                        :disabled="saving"
                                        @change="
                                            saving = true; saved = false; err = '';
                                            fetch('{{ route('admin.map-3d.assign-project', $item->id) }}', {
                                                method: 'PATCH',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                },
                                                body: JSON.stringify({ project_id: $event.target.value || null })
                                            })
                                            .then(r => r.json())
                                            .then(d => { if (d.success) { saved = true; setTimeout(() => saved = false, 2000); } else { err = d.message || 'Lỗi'; } })
                                            .catch(() => { err = 'Lỗi kết nối'; })
                                            .finally(() => { saving = false; });
                                        "
                                        class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                    >
                                        <option value="">-- Chưa chọn dự án --</option>
                                        @foreach($projects as $proj)
                                            <option value="{{ $proj->id }}" @selected((int)$item->project_id === (int)$proj->id)>
                                                #{{ $proj->id }} · {{ $proj->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div x-show="saving" x-cloak class="text-[10px] text-slate-400 mt-0.5">Đang lưu...</div>
                                    <div x-show="saved" x-cloak class="text-[10px] text-emerald-600 font-bold mt-0.5">Đã gắn dự án!</div>
                                    <div x-show="err" x-cloak class="text-[10px] text-rose-600 font-bold mt-0.5" x-text="err"></div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-xs text-slate-600 font-mono">
                            {{ number_format((float)$item->longitude, 5) }}, {{ number_format((float)$item->latitude, 5) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($item->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Đang bật</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Đang ẩn</span>
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if($item->is_active)
                                <a
                                    href="{{ route('frontend.map3d.standalone', ['identifier' => $item->project?->slug ?: $item->id, 'map_id' => $item->id]) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white font-bold text-xs transition duration-150"
                                    title="Mở trang Bản đồ 3D độc lập"
                                >
                                    <i class="fa-solid fa-up-right-from-square text-[11px]"></i>
                                    <span>Mở trang 3D</span>
                                </a>
                                @endif
                                <a
                                    href="{{ route('admin.map-3d.edit', $item->id) }}"
                                    class="inline-flex items-center gap-1.5 py-1.5 px-3.5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white font-bold text-xs transition duration-150"
                                >
                                    <i class="fa-solid fa-sliders text-xs"></i>
                                    <span>Cấu hình</span>
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.map-3d.destroy', $item->id) }}"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa Map 3D này không?');"
                                    class="inline"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center py-1.5 px-2.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white font-bold text-xs transition duration-150"
                                        title="Xóa Map 3D"
                                    >
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-14 text-center">
                            <div class="flex flex-col items-center gap-3 text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 text-xl">
                                    <i class="fa-solid fa-map-location-dot"></i>
                                </div>
                                <div class="text-sm font-medium text-slate-500">
                                    Chưa có Bản đồ 3D nào được tạo.
                                </div>
                                <a
                                    href="{{ route('admin.map-3d.create') }}"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition"
                                >
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Tạo Map 3D đầu tiên</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(method_exists($maps, 'links'))
    <div class="pt-2">
        {{ $maps->links() }}
    </div>
    @endif
</div>
@endsection
