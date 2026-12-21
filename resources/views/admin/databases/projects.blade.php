@extends('layouts.admin')

@section('title', 'Quản lý dự án')
@section('page-title', 'Quản lý dự án')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <form id="project-search" method="GET" action="{{ route('admin.shared-projects.index') }}" role="search" aria-label="Tìm dự án" class="flex w-full max-w-2xl items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $search }}" maxlength="150" aria-label="Tên, địa chỉ hoặc ID dự án"
                    placeholder="Tìm theo tên, địa chỉ hoặc ID dự án"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            </div>
            <button type="submit" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tìm</button>
            <a id="project-search-clear" href="{{ route('admin.shared-projects.index') }}" class="shrink-0 rounded-xl px-2 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Xóa lọc</a>
        </form>
        @if ($projects !== null)
            <p id="project-result-count" class="text-sm text-slate-500">{{ number_format($projects->total(), 0, ',', '.') }} {{ $search === '' ? 'dự án' : 'kết quả' }}</p>
        @endif
    </div>

    <p id="project-feedback" role="status" class="mb-2 text-sm text-slate-600"></p>
    <div id="project-results">
    @unless ($visibilityReady)
        <p class="mb-3 text-sm text-amber-800" role="status">Cần cập nhật cơ sở dữ liệu để bật lựa chọn hiển thị trang chủ.</p>
    @endunless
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
                        <th class="p-3 whitespace-nowrap">Hiện trang chủ</th>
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
                            <td class="p-3">
                                <input type="checkbox" class="rounded border-slate-300 text-indigo-600"
                                    aria-label="Hiện dự án {{ $project->name ?: '#' . $project->id }} trên trang chủ"
                                    data-home-visibility="{{ route('admin.shared-projects.home-visibility', $project->id) }}"
                                    @disabled(!$visibilityReady)
                                    @checked($visibility->get($project->id, false))>
                            </td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', $project->id) }}">Studio 3D</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', ['projectId' => $project->id, 'section' => 'lots']) }}">Chỉnh sửa căn/tòa</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.map-3d.edit-by-project', ['projectId' => $project->id, 'section' => 'content']) }}">Chỉnh sửa phân khu & tiện ích</a></td>
                            <td class="p-3 whitespace-nowrap"><a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.online-inventory.edit', $project->id) }}">Cấu hình bảng hàng</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-5 text-center text-slate-500">Không tìm thấy dự án.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $projects->links() }}</div>
    @endif
    </div>
    <script>
        (() => {
            const form = document.getElementById('project-search');
            const input = form.elements.q;
            const results = document.getElementById('project-results');
            const feedback = document.getElementById('project-feedback');
            const clear = document.getElementById('project-search-clear');
            const csrfToken = @js(csrf_token());
            let request;
            let timer;
            let pendingSaves = Promise.resolve();

            async function load(url) {
                request?.abort();
                const current = new AbortController();
                request = current;
                results.setAttribute('aria-busy', 'true');
                feedback.textContent = 'Đang tìm dự án…';
                try {
                    await pendingSaves;
                    const response = await fetch(url, { signal: current.signal });
                    if (!response.ok) throw new Error();
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const next = page.getElementById('project-results');
                    if (!next) throw new Error();
                    if (current.signal.aborted) return;
                    results.replaceChildren(...next.childNodes);
                    document.getElementById('project-result-count')
                        ?.replaceChildren(page.getElementById('project-result-count')?.textContent ?? '');
                    feedback.textContent = '';
                } catch (error) {
                    if (!current.signal.aborted) feedback.textContent = 'Không tải được danh sách. Vui lòng thử lại.';
                } finally {
                    if (request === current) results.removeAttribute('aria-busy');
                }
            }

            function search() {
                clearTimeout(timer);
                const url = new URL(form.action);
                url.searchParams.set('q', input.value);
                load(url);
            }

            input.addEventListener('input', () => {
                request?.abort();
                clearTimeout(timer);
                timer = setTimeout(search, 300);
            });
            form.addEventListener('submit', event => {
                event.preventDefault();
                search();
            });
            clear.addEventListener('click', event => {
                event.preventDefault();
                input.value = '';
                search();
            });
            results.addEventListener('click', event => {
                const link = event.target.closest('nav a[href]');
                if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                clearTimeout(timer);
                load(link.href);
            });
            results.addEventListener('change', event => {
                const checkbox = event.target;
                if (!checkbox.matches('[data-home-visibility]')) return;
                const visible = checkbox.checked;
                checkbox.disabled = true;
                const save = async () => {
                    try {
                        const response = await fetch(checkbox.dataset.homeVisibility, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ visible }),
                        });
                        if (response.status !== 204) throw new Error();
                        feedback.textContent = 'Đã lưu hiển thị trang chủ.';
                    } catch {
                        checkbox.checked = !visible;
                        feedback.textContent = 'Không lưu được lựa chọn. Vui lòng thử lại.';
                    } finally {
                        checkbox.disabled = false;
                    }
                };
                pendingSaves = pendingSaves.then(save);
            });
        })();
    </script>
@endsection
