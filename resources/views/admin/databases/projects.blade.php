@extends('layouts.admin')

@section('title', 'Quản lý dự án')
@section('page-title', 'Quản lý dự án')

@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" aria-label="Tên dự án" placeholder="Tìm theo tên dự án" class="rounded-xl border-slate-300 text-sm">
        <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Tìm</button>
    </form>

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
