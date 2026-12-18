@if ($projectChoices->isNotEmpty())
    <details class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <summary class="cursor-pointer text-sm font-bold text-indigo-700">{{ $addLabel }}</summary>
        <div x-data="{ destination: '' }" class="mt-3 flex flex-wrap items-end gap-2">
            <label class="grid gap-1 text-xs font-semibold text-slate-700">
                Dự án tương ứng
                <select x-model="destination" class="max-w-full rounded-xl border-slate-200 text-sm">
                    <option value="">Chọn dự án từ DB dùng chung</option>
                    @foreach ($projectChoices as $choice)
                        <option value="{{ route($featureRoute, $choice->id) }}">#{{ $choice->id }} · {{ $choice->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="button" :disabled="!destination" @click="if (destination) window.location.assign(destination)"
                class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-40">
                {{ $actionLabel }}
            </button>
        </div>
    </details>
@endif
