@extends('layouts.admin')

@php
    $isLots = $kind === 'lots';
    $title = $isLots ? 'Căn/Tòa 3D' : 'Phân khu & Tiện ích';
    $featureTabs = ['zone' => 'Phân khu', 'amenity' => 'Tiện ích 01–08', 'poi' => 'Điểm tiện ích (POI)'];
    $routeParams = ['mapConfig' => $config->id, 'kind' => $kind];
@endphp
@section('title', $title)
@section('page-title', $title . ' · ' . ($project?->name ?? $config->name ?? '#' . $config->id))

@section('content')
    <script src="{{ asset('js/xlsx.full.min.js') }}"></script>
    <script>
        function lotExcelImport(fields, sampleCodes) {
            return {
                busy: false,
                message: '',
                downloadTemplate() {
                    const book = XLSX.utils.book_new();
                    const rows = [Object.values(fields), ...sampleCodes.map(code => [code])];
                    XLSX.utils.book_append_sheet(book, XLSX.utils.aoa_to_sheet(rows), 'Cap nhat');
                    XLSX.writeFile(book, 'mau-cap-nhat-ban-do.xlsx');
                },
                async preview() {
                    const file = this.$refs.excel.files[0];
                    if (!file || this.busy) return;
                    this.busy = true;
                    this.message = '';
                    try {
                        if (file.size > 5 * 1024 * 1024) throw new Error('File tối đa 5 MB.');
                        const workbook = XLSX.read(await file.arrayBuffer(), { type: 'array', sheetRows: 5002 });
                        const sheet = workbook.Sheets[workbook.SheetNames[0]];
                        const [header = [], ...data] = XLSX.utils.sheet_to_json(sheet, { header: 1, raw: false, defval: '' });
                        if (data.length > 5000) throw new Error('Mỗi file tối đa 5.000 dòng dữ liệu.');
                        const normalize = value => String(value).trim().normalize('NFC').toLowerCase();
                        const columns = Object.entries(fields).map(([key, label]) => {
                            const matches = header.map(normalize)
                                .map((name, index) => name === normalize(label) || name === key ? index : -1)
                                .filter(index => index >= 0);
                            if (matches.length > 1) throw new Error('Cột bị trùng: ' + label);
                            return [key, matches[0]];
                        });
                        if (columns[0][1] === undefined) throw new Error('Thiếu cột mã.');
                        if (!columns.slice(1).some(([, index]) => index !== undefined)) {
                            throw new Error('Cần ít nhất một cột thông tin để cập nhật.');
                        }
                        const rows = data.flatMap((cells, index) => {
                            if (!cells.some(cell => String(cell).trim())) return [];
                            const row = { line: index + 2 };
                            for (const [key, column] of columns) {
                                if (column !== undefined) row[key] = String(cells[column] ?? '').trim();
                            }
                            if (!row.code) throw new Error('Thiếu mã ở dòng ' + row.line + '.');
                            return [row];
                        });
                        if (!rows.length) throw new Error('File không có dòng dữ liệu.');
                        this.$refs.rows.value = JSON.stringify(rows);
                        this.$refs.importForm.submit();
                    } catch (error) {
                        this.message = error.message || 'Không thể đọc file Excel.';
                        this.busy = false;
                    }
                },
            };
        }
    </script>
    <style>
        .lot-editor[open] { animation: lot-editor-enter 200ms ease-out; }
        .lot-editor::backdrop { background: rgb(15 23 42 / .42); }
        @keyframes lot-editor-enter { from { transform: translateX(100%); } }
        @media (prefers-reduced-motion: reduce) { .lot-editor[open] { animation: none; } }
    </style>
    <div class="space-y-4" x-data="{ lot: { values: {} }, opener: null }">
        @unless ($isLots)
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($featureTabs as $tab => $label)
                    <a href="{{ route('admin.map-3d.edit', ['mapConfig' => $config->id, 'section' => 'content', 'kind' => $tab]) }}"
                        @if ($kind === $tab) aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm font-semibold {{ $kind === $tab ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700' }}">{{ $label }}</a>
                @endforeach
                <a class="ml-auto text-sm font-semibold text-indigo-700" href="{{ route('admin.map-3d.edit', $config->id) }}">Mở Studio đầy đủ</a>
            </div>
        @endunless
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="section" value="{{ $section }}">
                <input type="hidden" name="kind" value="{{ $kind }}">
                <input name="q" value="{{ $search }}" aria-label="Tìm trong danh sách" placeholder="{{ $isLots ? 'Tìm mã, phân khu, dãy/đường' : 'Tìm theo mã hoặc tên' }}" class="rounded-lg border-slate-200 text-sm">
                <button class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Tìm</button>
            </form>
            <a href="{{ route('admin.shared-projects.index') }}" class="text-sm font-semibold text-indigo-700">Danh sách dự án</a>
        </div>
        @if (session('success'))
            <p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</p>
        @endif
        <details class="rounded-xl border border-slate-200 bg-white p-4" @if($preview) open @endif>
            <summary class="cursor-pointer font-semibold text-indigo-700">Cập nhật hàng loạt từ Excel</summary>
            <form x-data="lotExcelImport(@js($fields), @js($isLots ? [] : $lots->pluck('code')->all()))" x-ref="importForm" @submit.prevent="preview()"
                method="POST" action="{{ route('admin.map-3d.lots.preview', $routeParams) }}" class="mt-3 space-y-2">
                @csrf
                <input type="hidden" name="rows" x-ref="rows">
                <p class="text-sm text-slate-600">Dùng cột {{ $fields['code'] }} để khớp dữ liệu. Ô trống giữ nguyên thông tin hiện tại.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="file" x-ref="excel" accept=".xlsx,.xls,.csv" required aria-label="File Excel cập nhật" class="max-w-full text-sm">
                    <button type="button" @click="downloadTemplate()" class="rounded-lg border px-3 py-2 text-sm font-semibold">Tải file mẫu</button>
                    <button type="submit" :disabled="busy" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50">Xem trước</button>
                </div>
                <p x-show="message" x-text="message" role="alert" class="text-sm text-rose-700"></p>
            </form>
            @if ($preview)
                <div class="mt-4 border-t border-slate-200 pt-3 text-sm">
                    <p class="font-semibold">{{ count($preview['changes']) }} dòng sẽ cập nhật · {{ count($preview['skipped']) }} dòng bỏ qua</p>
                    <div class="mt-2 max-h-64 space-y-1 overflow-auto rounded-lg bg-slate-50 p-3">
                        @foreach ($preview['changes'] as $change)
                            <p><strong>{{ $change['code'] }}</strong> · Dòng {{ $change['line'] }}
                                @foreach ($change['values'] as $key => $value)
                                    <span class="ml-2">{{ $fields[$key] }}: {{ $value }}</span>
                                @endforeach
                            </p>
                        @endforeach
                        @foreach ($preview['skipped'] as $row)
                            <p class="text-amber-800">Dòng {{ $row['line'] }} · {{ $row['code'] }} · {{ $row['reason'] }}</p>
                        @endforeach
                    </div>
                    @if ($preview['changes'])
                        <form method="POST" action="{{ route('admin.map-3d.lots.apply', $routeParams) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="token" value="{{ $preview['token'] }}">
                            <button class="rounded-lg bg-indigo-600 px-3 py-2 font-semibold text-white">Xác nhận cập nhật</button>
                        </form>
                    @endif
                </div>
            @endif
        </details>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        @foreach ($fields as $label)
                            <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $label }}</th>
                        @endforeach
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($lots as $row)
                        @php
                            $lot = $isLots ? $row->payload : ['code' => $row->code] + $row->payload;
                            $editor = [
                                'title' => $lot['name'] ?? $lot['code'] ?? '#' . ($row->position + 1),
                                'action' => route('admin.map-3d.lots.update', $routeParams + ['index' => $row->id]),
                                'signature' => hash('sha256', serialize($row->payload)),
                                'values' => array_intersect_key($lot, $fields),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50">
                            @foreach ($fields as $key => $label)
                                <td class="px-4 py-3 {{ $key === 'code' ? 'whitespace-nowrap font-bold text-slate-900' : 'text-slate-700' }}">
                                    @if ($key === 'perspective_image')
                                        {{ empty($lot[$key]) ? 'Chưa có ảnh' : 'Đã có ảnh' }}
                                    @else
                                        {{ $lot[$key] ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-right">
                                <button type="button" aria-haspopup="dialog" aria-label="Sửa {{ $editor['title'] }}"
                                    @click="opener = $el; lot = @js($editor); $nextTick(() => $refs.editor.showModal())"
                                    class="rounded-lg bg-indigo-50 px-3 py-1.5 font-semibold text-indigo-700 hover:bg-indigo-100">Sửa</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($fields) + 1 }}" class="p-4 text-center text-slate-500">Không tìm thấy dữ liệu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $lots->links() }}

        <dialog x-ref="editor" @close="opener?.focus()" @click.self="$refs.editor.close()"
            aria-labelledby="lot-editor-title"
            class="lot-editor fixed inset-y-0 left-auto right-0 m-0 h-full max-h-none w-full max-w-md overflow-y-auto bg-white p-0 shadow-2xl">
            <div class="min-h-full p-5">
                <header class="mb-5 flex items-center justify-between gap-3">
                    <h2 id="lot-editor-title" class="text-lg font-bold text-slate-900" x-text="'Sửa · ' + (lot.title || '')"></h2>
                    <button type="button" aria-label="Đóng" @click="$refs.editor.close()" class="rounded-lg bg-slate-100 px-3 py-1.5 text-slate-700">✕</button>
                </header>
                <form method="POST" :action="lot.action" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="signature" :value="lot.signature">
                    @foreach ($fields as $key => $label)
                        <label class="grid gap-1 text-xs font-semibold text-slate-600">
                            {{ $label }}
                            <input name="{{ $key }}" :value="lot.values['{{ $key }}'] ?? ''" maxlength="{{ $key === 'perspective_image' ? 2048 : 255 }}"
                                @if ($key === 'code' && !$isLots) readonly @endif
                                @if ($key === ($isLots ? 'code' : 'name')) autofocus @endif
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
                        </label>
                    @endforeach
                    <div class="mt-2 flex justify-end gap-2 sm:col-span-2">
                        <button type="button" @click="$refs.editor.close()" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold">Hủy</button>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>
@endsection
