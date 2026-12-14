@extends('layouts.admin')

@section('title', 'Cấu hình Bảng Hàng Online - ' . ($project->name ?? 'Dự án BĐS'))
@section('page-title', 'Cấu hình Bảng Hàng Online: ' . ($project->name ?? 'Dự án'))

@section('header-actions')
    <a 
        href="{{ route('admin.online-inventory.index') }}" 
        class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition"
        title="Quay lại danh sách dự án"
    >
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Danh sách dự án</span>
    </a>

    <a 
        href="{{ route('home', ['project_id' => $project->id]) }}" 
        target="_blank"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition"
    >
        <i class="fa-solid fa-up-right-from-square text-xs"></i>
        <span>Xem Trang Người dùng</span>
    </a>
@endsection

@section('content')
<div class="space-y-4" x-data="onlineInventoryManager()">

    <!-- 1. THẺ THIẾT LẬP CẤU HÌNH BẢNG HÀNG -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-table-cells-large"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-extrabold text-slate-900">Cấu hình Bảng Hàng Trực Tuyến (Google Sheets Live Sync)</h3>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Drive Live</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kết nối trực tiếp link Google Sheet giỏ hàng của dự án <strong>{{ $project->name }}</strong>. Khi sale đổi màu ô hoặc cập nhật giá trên Drive, website tự động đồng bộ ngay lập tức.
                    </p>
                </div>
            </div>

            <!-- Toggle kích hoạt -->
            <div class="flex items-center gap-2 shrink-0 bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200">
                <span class="text-xs font-semibold text-slate-700">Hiển thị ngoài Web:</span>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" x-model="inventoryConfig.is_active" class="sr-only peer">
                    <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
                <span class="text-xs font-bold" :class="inventoryConfig.is_active ? 'text-emerald-600' : 'text-slate-400'" x-text="inventoryConfig.is_active ? 'Đang Bật' : 'Đang Tắt'"></span>
            </div>
        </div>

        <!-- Form điền thông tin -->
        <form @submit.prevent="saveInventoryConfig()" class="mt-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Link Google Sheet -->
                <div class="md:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">
                            <i class="fa-brands fa-google-drive text-emerald-600 mr-1"></i>
                            Link Google Sheet Bảng Hàng (Drive) <span class="text-rose-500">*</span>
                        </label>
                        <a 
                            :href="inventoryConfig.sheet_url" 
                            target="_blank" 
                            x-show="inventoryConfig.sheet_url"
                            class="text-[11px] font-bold text-blue-600 hover:underline inline-flex items-center gap-1"
                        >
                            <span>Mở xem trên Google Drive</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        </a>
                    </div>
                    <div class="relative">
                        <input 
                            type="url" 
                            x-model="inventoryConfig.sheet_url" 
                            required
                            placeholder="https://docs.google.com/spreadsheets/d/14553EpRwsgN3iz5YQmc9o__Bc5ovfuRa/edit?gid=149974058"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition"
                        >
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Dán toàn bộ link Google Sheet chia sẻ (hệ thống tự bóc tách ID file và ID Sheet/gid).</p>
                </div>

                <!-- CẤU HÌNH DANH SÁCH TAB TRONG SHEET -->
                <div class="md:col-span-2 bg-slate-50/90 p-4 rounded-2xl border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-table-list"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">Danh Sách Các Tab Trong Google Sheet</h4>
                                <p class="text-[11px] text-slate-400">Tick chọn <span class="font-semibold text-emerald-600">[✓]</span> để hiển thị tab đó ra web cho khách hàng xem, bỏ tick để ẩn tab nội bộ.</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-1.5 text-xs">
                            <template x-if="inventorySheetData && inventorySheetData.sheets && inventorySheetData.sheets.length > 0">
                                <div class="flex items-center gap-1">
                                    <button 
                                        type="button" 
                                        @click="toggleAllTabs(true)"
                                        class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-emerald-700 hover:border-emerald-300 text-[11px] font-bold transition shadow-2xs"
                                    >
                                        Chọn tất cả
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="toggleAllTabs(false)"
                                        class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-rose-600 hover:border-rose-300 text-[11px] font-bold transition shadow-2xs"
                                    >
                                        Bỏ chọn hết
                                    </button>
                                </div>
                            </template>
                            <button 
                                type="button" 
                                @click="fetchInventoryPreview(true)"
                                :disabled="isLoadingInventory"
                                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition flex items-center gap-1 shadow-xs disabled:opacity-50"
                                title="Quét lại toàn bộ tab từ file Google Sheet"
                            >
                                <i class="fa-solid fa-arrows-rotate text-[10px]" :class="isLoadingInventory ? 'animate-spin' : ''"></i>
                                <span x-text="isLoadingInventory ? 'Đang đọc...' : 'Đọc lại danh sách Tab'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- DANH SÁCH CÁC TAB CÓ TRONG SHEET -->
                    <template x-if="inventorySheetData && inventorySheetData.sheets && inventorySheetData.sheets.length > 0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-1">
                            <template x-for="sh in inventorySheetData.sheets" :key="sh.name">
                                <div 
                                    class="p-3 rounded-xl border transition-all flex flex-col justify-between gap-2.5 relative"
                                    :class="isTabChecked(sh.name) ? 'bg-white border-emerald-300 shadow-sm' : 'bg-slate-100/70 border-slate-200 opacity-60'"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <label class="flex items-center gap-2 cursor-pointer select-none min-w-0 flex-1">
                                            <input 
                                                type="checkbox" 
                                                :value="sh.name" 
                                                :checked="isTabChecked(sh.name)"
                                                @change="toggleTab(sh.name, $event.target.checked)"
                                                class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 cursor-pointer shrink-0"
                                            >
                                            <span class="text-xs font-bold text-slate-800 truncate" x-text="sh.name" :title="sh.name"></span>
                                        </label>

                                        <span 
                                            class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase shrink-0"
                                            :class="isTabChecked(sh.name) ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-500'"
                                            x-text="isTabChecked(sh.name) ? 'Hiển thị' : 'Ẩn'"
                                        ></span>
                                    </div>

                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                                        <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-slate-600 hover:text-blue-600">
                                            <input 
                                                type="radio" 
                                                name="primary_sheet_tab" 
                                                :value="sh.name" 
                                                :checked="inventoryConfig.sheet_tab_name === sh.name"
                                                @change="inventoryConfig.sheet_tab_name = sh.name"
                                                class="text-blue-600 focus:ring-blue-500 cursor-pointer"
                                            >
                                            <span :class="inventoryConfig.sheet_tab_name === sh.name ? 'font-bold text-blue-600' : ''">Mặc định</span>
                                        </label>

                                        <template x-if="inventoryConfig.sheet_tab_name === sh.name">
                                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-blue-100 text-blue-700 flex items-center gap-0.5">
                                                <i class="fa-solid fa-star text-[8px] text-amber-500"></i>
                                                Ưu tiên
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Chưa nạp danh sách tab -->
                    <template x-if="!inventorySheetData || !inventorySheetData.sheets || inventorySheetData.sheets.length === 0">
                        <div class="p-4 bg-white rounded-xl border border-dashed border-slate-300 text-center">
                            <i class="fa-solid fa-file-excel text-2xl text-slate-300 mb-1"></i>
                            <p class="text-xs font-semibold text-slate-600">Chưa tải danh sách Tab từ Google Sheet</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Bấm nút bên dưới để hệ thống quét các tab trong file Google Drive của bạn.</p>
                            <button 
                                type="button" 
                                @click="fetchInventoryPreview(true)"
                                :disabled="isLoadingInventory"
                                class="mt-2.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5 shadow-xs"
                            >
                                <i class="fa-solid fa-arrows-rotate text-xs" :class="isLoadingInventory ? 'animate-spin' : ''"></i>
                                <span>Tải danh sách các Tab trong Sheet</span>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Tên Sheet / Tab Giỏ Hàng Ưu Tiên -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        <i class="fa-solid fa-sheet-plastic text-blue-600 mr-1"></i>
                        Tên Tab Mặc Định / Ưu Tiên Mở Đầu Tiên
                    </label>
                    <input 
                        type="text" 
                        x-model="inventoryConfig.sheet_tab_name" 
                        placeholder="GH độc quyền tòa C2.1"
                        class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Tab này sẽ được mở đầu tiên khi khách xem Bảng hàng trên web.</p>
                </div>

                <!-- Link CSBH Đính Kèm -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        <i class="fa-solid fa-file-contract text-indigo-600 mr-1"></i>
                        Link File Chính Sách Bán Hàng (CSBH)
                    </label>
                    <input 
                        type="url" 
                        x-model="inventoryConfig.csbh_url" 
                        placeholder="https://drive.google.com/file/d/1HjY1sRvEVD5_vDG2ojh7cKf9nQMUMRSW/view?usp=drivesdk"
                        class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Link file PDF / Drive CSBH đính kèm để khách hàng tải xem trên web.</p>
                </div>

                <!-- Ghi chú nội bộ -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        <i class="fa-regular fa-note-sticky text-amber-500 mr-1"></i>
                        Ghi Chú Đợt Ban Hành / Chính Sách
                    </label>
                    <input 
                        type="text" 
                        x-model="inventoryConfig.notes" 
                        placeholder="Áp dụng CSBH Victory Hermes ngày 08/08/2026..."
                        class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition"
                    >
                </div>
            </div>

            <!-- Nút lưu & Thao tác -->
            <div class="flex items-center justify-between gap-3 pt-3 border-t border-slate-100 flex-wrap">
                <div class="text-[11px] text-slate-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Lần đồng bộ gần nhất: <strong class="text-slate-700" x-text="inventoryConfig.last_synced_at || 'Chưa đồng bộ'"></strong></span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <button 
                        type="submit" 
                        :disabled="isSavingInventoryConfig"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 disabled:opacity-50"
                    >
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span x-text="isSavingInventoryConfig ? 'Đang lưu...' : 'Lưu Cấu Hình'"></span>
                    </button>

                    <button 
                        type="button" 
                        @click="fetchInventoryPreview(true)"
                        :disabled="isLoadingInventory"
                        class="px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs border border-emerald-200 transition flex items-center gap-1.5 disabled:opacity-50"
                    >
                        <i class="fa-solid fa-arrows-rotate text-xs" :class="isLoadingInventory ? 'animate-spin' : ''"></i>
                        <span x-text="isLoadingInventory ? 'Đang kiểm tra...' : 'Kiểm Tra & Tải Xem Trước'"></span>
                    </button>

                    <button 
                        type="button" 
                        @click="syncInventoryUnitsToDatabase()"
                        :disabled="isSyncingUnits || isLoadingInventory"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 disabled:opacity-50"
                        title="Nạp tự động toàn bộ căn trong sheet này vào danh sách chỉ căn hộ của dự án"
                    >
                        <i class="fa-solid fa-cloud-arrow-down text-xs" :class="isSyncingUnits ? 'animate-bounce' : ''"></i>
                        <span x-text="isSyncingUnits ? 'Đang nạp căn...' : 'Nạp Căn Vào CSDL Chỉ Căn'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- 2. BẢNG XEM TRƯỚC DỮ LIỆU TỪ GOOGLE SHEET (LIVE PREVIEW) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-extrabold text-slate-900">Xem Trước Dữ Liệu Bảng Hàng Thực Tế Từ Google Drive</h4>
                    <span x-show="inventorySheetData?.current_sheet?.name" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-100 text-blue-700" x-text="inventorySheetData?.current_sheet?.name"></span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5" x-text="inventorySheetData?.current_sheet?.title || 'Bấm nút [Kiểm Tra & Tải Xem Trước] ở trên để nạp dữ liệu từ Google Drive.'"></p>
            </div>

            <div class="flex items-center gap-2" x-show="inventorySheetData?.current_sheet?.units">
                <span class="text-xs font-bold text-slate-600">Thống kê:</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700" x-text="'Tổng ' + (inventorySheetData?.current_sheet?.stats?.total || 0) + ' căn'"></span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700" x-text="'Còn ' + (inventorySheetData?.current_sheet?.stats?.available || 0)"></span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700" x-text="'Lock ' + (inventorySheetData?.current_sheet?.stats?.locked || 0)"></span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700" x-text="'Cọc ' + (inventorySheetData?.current_sheet?.stats?.deposited || 0)"></span>
            </div>
        </div>

        <!-- Khi đang tải dữ liệu -->
        <div x-show="isLoadingInventory" class="p-12 text-center text-slate-400">
            <i class="fa-solid fa-circle-notch fa-spin text-3xl text-emerald-600 mb-3"></i>
            <p class="text-sm font-bold text-slate-700">Đang kết nối và tải file Excel từ Google Drive...</p>
            <p class="text-xs text-slate-400 mt-1">Hệ thống đang bóc tách giá tiền, diện tích và màu sắc ô trạng thái.</p>
        </div>

        <!-- Bảng dữ liệu preview -->
        <div x-show="!isLoadingInventory && inventorySheetData?.current_sheet?.units?.length > 0" class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-2.5 px-3 text-center w-12">STT</th>
                        <th class="py-2.5 px-3 font-extrabold text-slate-900">Mã Căn</th>
                        <th class="py-2.5 px-3">Loại Căn</th>
                        <th class="py-2.5 px-3">Tòa / Tầng</th>
                        <th class="py-2.5 px-3 text-right">DT Thông Thủy</th>
                        <th class="py-2.5 px-3">Hướng &amp; View</th>
                        <th class="py-2.5 px-3 text-right">Giá VN (chưa VAT)</th>
                        <th class="py-2.5 px-3">Phương Thức Thanh Toán</th>
                        <th class="py-2.5 px-3 text-center">Trạng Thái (Nhận dạng màu)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(unit, idx) in (inventorySheetData?.current_sheet?.units || [])" :key="unit.unit_code || idx">
                        <tr 
                            class="hover:bg-blue-50/40 transition"
                            :class="{
                                'bg-rose-50/20': unit.status === 'deposited',
                                'bg-amber-50/20': unit.status === 'locked'
                            }"
                        >
                            <td class="py-2.5 px-3 text-center text-slate-400" x-text="unit.stt || (idx + 1)"></td>
                            <td class="py-2.5 px-3 font-extrabold text-blue-700 text-xs sm:text-sm" x-text="unit.unit_code"></td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-md font-bold text-[11px] bg-slate-100 text-slate-700" x-text="unit.unit_type"></span>
                            </td>
                            <td class="py-2.5 px-3 text-slate-700" x-text="(unit.block ? 'Tòa ' + unit.block + ' - ' : '') + 'Tầng ' + unit.floor"></td>
                            <td class="py-2.5 px-3 text-right font-bold text-slate-900" x-text="unit.net_area + ' m²'"></td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800" x-text="'Hướng ' + unit.direction"></div>
                                <div class="text-[11px] text-slate-500 truncate max-w-[200px]" x-text="unit.view || '-'"></div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-black text-blue-600 text-xs sm:text-sm" x-text="unit.price_text"></td>
                            <td class="py-2.5 px-3 text-slate-600 text-[11px]" x-text="unit.payment_method || '-'"></td>
                            <td class="py-2.5 px-3 text-center">
                                <span 
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold border"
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
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Khi chưa tải hoặc không có dữ liệu -->
        <div x-show="!isLoadingInventory && (!inventorySheetData?.current_sheet?.units || inventorySheetData.current_sheet.units.length === 0)" class="p-12 text-center text-slate-400">
            <i class="fa-solid fa-file-excel text-3xl text-slate-300 mb-2"></i>
            <p class="font-bold text-slate-600">Chưa tải dữ liệu xem trước</p>
            <p class="text-xs text-slate-400 mt-1">Bấm nút "Kiểm Tra &amp; Tải Xem Trước" ở phía trên để tải toàn bộ bảng hàng từ Google Drive.</p>
            <button 
                type="button" 
                @click="fetchInventoryPreview(true)"
                class="mt-3 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 transition"
            >
                <i class="fa-solid fa-arrows-rotate mr-1"></i>
                Tải dữ liệu xem trước ngay
            </button>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function onlineInventoryManager() {
    return {
        inventoryConfig: {
            sheet_url: '{{ addslashes($inventoryConfig->sheet_url ?? "https://docs.google.com/spreadsheets/d/14553EpRwsgN3iz5YQmc9o__Bc5ovfuRa/edit?gid=149974058#gid=149974058") }}',
            sheet_tab_name: '{{ addslashes($inventoryConfig->sheet_tab_name ?? "GH độc quyền tòa C2.1") }}',
            visible_tabs: {!! json_encode($inventoryConfig->visible_tabs ?? []) !!},
            csbh_url: '{{ addslashes($inventoryConfig->csbh_url ?? "https://drive.google.com/file/d/1HjY1sRvEVD5_vDG2ojh7cKf9nQMUMRSW/view?usp=drivesdk") }}',
            is_active: {{ (isset($inventoryConfig) && !$inventoryConfig->is_active) ? 'false' : 'true' }},
            notes: '{{ addslashes($inventoryConfig->notes ?? "Áp dụng CSBH Victory Hermes ngày 08/08/2026") }}',
            last_synced_at: '{{ ($inventoryConfig && $inventoryConfig->last_synced_at) ? $inventoryConfig->last_synced_at->format("H:i d/m/Y") : "" }}'
        },
        inventorySheetData: null,
        isLoadingInventory: false,
        isSavingInventoryConfig: false,
        isSyncingUnits: false,

        init() {
            this.fetchInventoryPreview(false);
        },

        async fetchInventoryPreview(force = false) {
            this.isLoadingInventory = true;
            try {
                const params = new URLSearchParams({
                    sheet_url: this.inventoryConfig.sheet_url || '',
                    sheet_name: this.inventoryConfig.sheet_tab_name || '',
                    refresh: force ? '1' : '0'
                });
                const res = await fetch(`{{ route('admin.unit-locators.preview-inventory-sheet', $project->id) }}?${params}`);
                const data = await res.json();
                if (data.success) {
                    this.inventorySheetData = data;
                    if ((!this.inventoryConfig.visible_tabs || this.inventoryConfig.visible_tabs.length === 0) && data.sheets && data.sheets.length > 0) {
                        this.inventoryConfig.visible_tabs = data.sheets.map(s => s.name);
                    }
                    if (force && window.Swal) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Đã tải dữ liệu Google Sheet thành công!',
                            showConfirmButton: false,
                            timer: 2500
                        });
                    }
                } else {
                    throw new Error(data.message || 'Lỗi tải dữ liệu');
                }
            } catch (err) {
                console.error('Lỗi tải inventory:', err);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Không thể tải bảng hàng',
                        text: err.message || 'Vui lòng kiểm tra lại đường dẫn Google Sheet.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            } finally {
                this.isLoadingInventory = false;
            }
        },

        isTabChecked(sheetName) {
            if (!this.inventoryConfig.visible_tabs || !Array.isArray(this.inventoryConfig.visible_tabs) || this.inventoryConfig.visible_tabs.length === 0) {
                return true;
            }
            return this.inventoryConfig.visible_tabs.includes(sheetName);
        },

        toggleTab(sheetName, isChecked) {
            if (!this.inventoryConfig.visible_tabs || !Array.isArray(this.inventoryConfig.visible_tabs)) {
                if (this.inventorySheetData && this.inventorySheetData.sheets) {
                    this.inventoryConfig.visible_tabs = this.inventorySheetData.sheets.map(s => s.name);
                } else {
                    this.inventoryConfig.visible_tabs = [];
                }
            }
            if (isChecked) {
                if (!this.inventoryConfig.visible_tabs.includes(sheetName)) {
                    this.inventoryConfig.visible_tabs.push(sheetName);
                }
            } else {
                this.inventoryConfig.visible_tabs = this.inventoryConfig.visible_tabs.filter(n => n !== sheetName);
                if (this.inventoryConfig.sheet_tab_name === sheetName && this.inventoryConfig.visible_tabs.length > 0) {
                    this.inventoryConfig.sheet_tab_name = this.inventoryConfig.visible_tabs[0];
                }
            }
        },

        toggleAllTabs(selectAll) {
            if (!this.inventorySheetData || !this.inventorySheetData.sheets) return;
            if (selectAll) {
                this.inventoryConfig.visible_tabs = this.inventorySheetData.sheets.map(s => s.name);
            } else {
                this.inventoryConfig.visible_tabs = [];
            }
        },

        async saveInventoryConfig() {
            this.isSavingInventoryConfig = true;
            try {
                const res = await fetch(`{{ route('admin.unit-locators.save-inventory-config', $project->id) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.inventoryConfig)
                });
                const data = await res.json();
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Thành công',
                            text: data.message || 'Đã lưu cấu hình Bảng Hàng Online!',
                            confirmButtonColor: '#059669'
                        });
                    }
                } else {
                    throw new Error(data.message || 'Không thể lưu cấu hình');
                }
            } catch (err) {
                console.error('Lỗi lưu cấu hình:', err);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: err.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            } finally {
                this.isSavingInventoryConfig = false;
            }
        },

        async syncInventoryUnitsToDatabase() {
            const confirm = await Swal.fire({
                title: 'Nạp căn vào CSDL?',
                text: 'Hệ thống sẽ lấy toàn bộ danh sách căn từ Google Sheet này và thêm / cập nhật vào mục Chỉ căn hộ của dự án. Bạn có chắc chắn muốn thực hiện?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Đồng ý nạp căn',
                cancelButtonText: 'Hủy bỏ',
                confirmButtonColor: '#4f46e5'
            });

            if (!confirm.isConfirmed) return;

            this.isSyncingUnits = true;
            try {
                const res = await fetch(`{{ route('admin.unit-locators.sync-inventory-units', $project->id) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        sheet_url: this.inventoryConfig.sheet_url,
                        sheet_name: this.inventoryConfig.sheet_tab_name
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.inventoryConfig.last_synced_at = 'Vừa xong';
                    await Swal.fire({
                        icon: 'success',
                        title: 'Đã nạp căn thành công!',
                        html: `<div class="text-xs text-slate-600">${data.message}</div>`,
                        confirmButtonColor: '#4f46e5'
                    });
                } else {
                    throw new Error(data.message || 'Lỗi khi nạp căn');
                }
            } catch (err) {
                console.error('Lỗi sync căn:', err);
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: err.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            } finally {
                this.isSyncingUnits = false;
            }
        }
    };
}
</script>
@endpush
