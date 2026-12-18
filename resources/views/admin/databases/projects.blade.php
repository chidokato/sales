@extends('layouts.admin')

@section('title', 'Quản lý dự án')
@section('page-title', 'Quản lý dự án')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <form method="GET" action="{{ route('admin.shared-projects.index') }}" role="search" aria-label="Tìm dự án" class="flex w-full max-w-2xl items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $search }}" maxlength="150" aria-label="Tên, địa chỉ hoặc ID dự án"
                    placeholder="Tìm theo tên, địa chỉ hoặc ID dự án"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            </div>
            <button type="submit" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tìm</button>
            @if ($search !== '')
                <a href="{{ route('admin.shared-projects.index') }}" class="shrink-0 rounded-xl px-2 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Xóa lọc</a>
            @endif
        </form>
        @if ($projects !== null)
            <p class="text-sm text-slate-500">{{ number_format($projects->total(), 0, ',', '.') }} {{ $search === '' ? 'dự án' : 'kết quả' }}</p>
        @endif
    </div>

    @if ($projects === null)
        <p role="alert" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Không đọc được danh sách dự án từ DB dùng chung.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="p-3">ID</th>
                        <th class="p-3">Tên dự án</th>
                        <th class="p-3">Địa chỉ</th>
                        <th class="p-3 whitespace-nowrap">Bản đồ 3D</th>
                        <th class="p-3 whitespace-nowrap">Căn/Tòa 3D</th>
                        <th class="p-3 whitespace-nowrap">Phân khu & Tiện ích</th>
                        <th class="p-3 whitespace-nowrap">Bảng hàng</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                        <tr class="border-t border-slate-100">
                            <td class="p-3">{{ $project->id }}</td>
                            <td class="p-3 font-semibold">{{ $project->name }}</td>
                            <td class="p-3">{{ $project->address ?: '—' }}</td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', $project->id) }}">Studio 3D</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', ['projectId' => $project->id, 'section' => 'lots']) }}">Chỉnh sửa căn/tòa</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', ['projectId' => $project->id, 'section' => 'content']) }}">Chỉnh sửa phân khu & tiện ích</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.online-inventory.edit', $project->id) }}">Cấu hình bảng hàng</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-5 text-center text-slate-500">Không tìm thấy dự án.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $projects->links() }}</div>
    @endif
@endsection
