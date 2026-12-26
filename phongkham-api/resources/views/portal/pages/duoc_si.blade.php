@extends('portal.layout')
@section('title', 'Dược sĩ - Bệnh viện MediCore')
@section('role_label', 'Dược sĩ lâm sàng & Kho FEFO')
@section('page_title', 'Kho Dược Bệnh viện: Cấp phát FEFO · Dược lâm sàng · Nhập/Xuất Lô & Truy xuất')

@section('content')
<!-- ==================== 0. DASHBOARD TỔNG QUAN DƯỢC SĨ ==================== -->
<section id="sec-dashboard" class="role-panel space-y-5">
  <div class="bg-gradient-to-r from-[#7C3AED] to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-xs uppercase tracking-wider text-white/80 font-semibold">Kho Dược Bệnh viện MediCore (Chuẩn FEFO)</div>
      <h2 class="text-xl font-extrabold mt-0.5">Điều phối Cấp phát Thuốc Ngoại trú, Nội trú &amp; Kiểm soát Tồn kho</h2>
      <p class="text-xs text-white/90 mt-1">Đồng bộ realtime: Bác sĩ kê đơn/y lệnh → Kiểm tra dị ứng &amp; tương tác thuốc → Thu ngân xác nhận thanh toán → Dược xuất kho FEFO (hạn gần nhất trước) → Giao Bệnh nhân / Điều dưỡng.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-ds-dispense')" class="px-3.5 py-2 rounded-xl bg-white text-[#7C3AED] text-xs font-bold hover:bg-slate-100">Đơn ngoại trú (<span id="ds_btn_rx">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-ds-inpatient')" class="px-3.5 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-bold hover:bg-amber-300">Y lệnh Nội trú (<span id="ds_btn_inp">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-ds-import')" class="px-3.5 py-2 rounded-xl bg-white/15 border border-white/30 text-white text-xs font-bold hover:bg-white/25">+ Nhập lô mới</button>
    </div>
  </div>

  <!-- 6 KPI Cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 text-xs">
    <div onclick="navRoleSection('sec-ds-dispense')" class="cursor-pointer bg-purple-50/70 p-4 rounded-2xl border border-purple-200 hover:border-purple-400 shadow-sm space-y-1">
      <div class="text-purple-800 font-semibold">Đơn ngoại trú chờ</div>
      <div id="ds_kpi_orders" class="text-2xl font-extrabold text-purple-800">0</div>
      <div class="text-[11px] text-purple-700">Chờ xuất kho FEFO</div>
    </div>
    <div onclick="navRoleSection('sec-ds-inpatient')" class="cursor-pointer bg-amber-50/70 p-4 rounded-2xl border border-amber-200 hover:border-amber-400 shadow-sm space-y-1">
      <div class="text-amber-800 font-semibold">Y lệnh Nội trú chờ</div>
      <div id="ds_kpi_inp_wait" class="text-2xl font-extrabold text-amber-700">0</div>
      <div class="text-[11px] text-amber-700">Chờ duyệt giao ĐD</div>
    </div>
    <div onclick="navRoleSection('sec-ds-warn')" class="cursor-pointer bg-rose-50/70 p-4 rounded-2xl border border-rose-200 hover:border-rose-400 shadow-sm space-y-1">
      <div class="text-rose-800 font-semibold">Lô hết / cận hạn ≤90d</div>
      <div id="ds_kpi_exp" class="text-2xl font-extrabold text-rose-700">0</div>
      <div class="text-[11px] text-rose-700">Cần xử lý FEFO / hủy</div>
    </div>
    <div onclick="navRoleSection('sec-ds-warn')" class="cursor-pointer bg-orange-50/70 p-4 rounded-2xl border border-orange-200 hover:border-orange-400 shadow-sm space-y-1">
      <div class="text-orange-800 font-semibold">Thuốc dưới ngưỡng</div>
      <div id="ds_kpi_low" class="text-2xl font-extrabold text-orange-700">0</div>
      <div class="text-[11px] text-orange-700">Cần nhập bổ sung</div>
    </div>
    <div onclick="navRoleSection('sec-ds-batches')" class="cursor-pointer bg-white p-4 rounded-2xl border border-slate-200 hover:border-sky-300 shadow-sm space-y-1">
      <div class="text-slate-500 font-semibold">Danh mục thuốc</div>
      <div id="ds_kpi_drugs" class="text-2xl font-extrabold text-[#0F4C81]">0</div>
      <div class="text-[11px] text-slate-500">Hoạt chất đang quản lý</div>
    </div>
    <div onclick="navRoleSection('sec-ds-batches')" class="cursor-pointer bg-teal-50/70 p-4 rounded-2xl border border-teal-200 hover:border-teal-400 shadow-sm space-y-1">
      <div class="text-teal-800 font-semibold">Tổng lô trong kho</div>
      <div id="ds_kpi_batches" class="text-2xl font-extrabold text-teal-800">0</div>
      <div class="text-[11px] text-teal-700">Quản lý theo HSD</div>
    </div>
  </div>

  <!-- Cảnh báo FEFO Lô hết hạn / cận hạn ≤ 90 ngày -->
  <div id="dsFefoAlertBox" class="hidden bg-rose-50 border-2 border-rose-200 rounded-2xl p-4 space-y-2 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="font-bold text-rose-800 text-sm">⚠ Cảnh báo FEFO: Lô thuốc đã hết hạn / sắp hết hạn trong 90 ngày</div>
      <button type="button" onclick="navRoleSection('sec-ds-batches')" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold text-[11px]">Quản lý lô &amp; Hủy hết hạn →</button>
    </div>
    <div id="dsFefoAlertList" class="grid md:grid-cols-2 gap-2 max-h-48 overflow-y-auto"></div>
  </div>
</section>

<!-- ==================== 1. ĐƠN THUỐC NGOẠI TRÚ CHỜ CẤP PHÁT (FEFO) ==================== -->
<section id="sec-ds-dispense" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-purple-800">1. Cấp phát Đơn thuốc Ngoại trú (Kiểm tra Dược lâm sàng &amp; Xuất kho FEFO)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tự động đối chiếu dị ứng thuốc, tương tác thuốc và tồn kho còn hạn trước khi xuất kho. Tự động gửi thông báo tới Bệnh nhân sau khi phát.</p>
    </div>
    <button type="button" onclick="loadOutpatientPrescriptions()" class="px-3.5 py-1.5 rounded-lg bg-purple-700 text-white font-semibold hover:bg-purple-800">Làm mới</button>
  </div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-5">
      <input id="ds_rx_q" oninput="renderOutpatientPrescriptions()" placeholder="Tìm mã đơn #, tên BN, SKB, SĐT, BHYT, BS kê, tên thuốc..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-3">
      <select id="ds_rx_pay" onchange="renderOutpatientPrescriptions()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả trạng thái hóa đơn</option>
        <option value="paid">Đã thanh toán (Sẵn sàng phát)</option>
        <option value="unpaid">Chưa thanh toán</option>
        <option value="warn">Có cảnh báo Dược lâm sàng</option>
      </select>
    </div>
    <div class="sm:col-span-3 flex items-center">
      <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
        <input id="duoc_manual" type="checkbox" class="rounded border-slate-300">
        <span>Cho phép phát khẩn / bỏ qua kiểm tra HĐ</span>
      </label>
    </div>
    <div class="sm:col-span-1">
      <button type="button" onclick="document.getElementById('ds_rx_q').value=''; document.getElementById('ds_rx_pay').value='all'; renderOutpatientPrescriptions()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa</button>
    </div>
  </div>

  <div id="pendingPrescriptions" class="space-y-3">Đang tải danh sách đơn thuốc chờ phát...</div>
</section>

<!-- ==================== 2. Y LỆNH THUỐC NỘI TRÚ CHỜ XUẤT KHO FEFO ==================== -->
<section id="sec-ds-inpatient" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">2. Phiếu lĩnh &amp; Y lệnh Thuốc Nội trú chờ xuất kho FEFO</h2>
      <p class="text-xs text-slate-500 mt-0.5">Xuất kho theo lô cận hạn trước (FEFO) và bàn giao ngay sang màn hình Điều dưỡng buồng bệnh để phát thuốc tại giường.</p>
    </div>
    <button type="button" onclick="loadInpatientDrugOrders()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
  </div>

  <div id="dsInpKpiCards" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-6">
      <input id="ds_inp_q" oninput="renderInpatientDrugOrders()" placeholder="Tìm theo tên thuốc, tên BN, SKB, phòng/giường, khoa, BS..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-4">
      <select id="ds_inp_st" onchange="renderInpatientDrugOrders()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="cho_duoc_duyet">Chờ Dược duyệt xuất FEFO</option>
        <option value="da_xuat_kho">Đã xuất kho giao Điều dưỡng</option>
        <option value="all">Tất cả y lệnh thuốc nội trú</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <button type="button" onclick="document.getElementById('ds_inp_q').value=''; document.getElementById('ds_inp_st').value='cho_duoc_duyet'; renderInpatientDrugOrders()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
    </div>
  </div>

  <div id="inpatientDrugOrdersBox" class="space-y-2.5">Đang tải y lệnh thuốc nội trú...</div>
</section>

<!-- ==================== 3. PHIẾU NHẬP KHO THUỐC (CHỌN NHANH — CHỈ NHẬP VÀI TRƯỜNG CẦN THIẾT) ==================== -->
<section id="sec-ds-import" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">3. Lập Phiếu Nhập kho Thuốc (Chọn nhanh — Hạn chế gõ tay)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Chọn <strong>NCC / Vị trí / Kiểm nhập</strong> và chọn thuốc từ danh sách (hoặc bấm <strong>+ Thêm thuốc dưới ngưỡng</strong>). Các mốc <strong>HSD</strong>, <strong>SL</strong> đều chọn sẵn; chỉ cần gõ <strong>Số hóa đơn</strong>, <strong>Số lô</strong> hoặc <strong>Giá nhập</strong> khi muốn đổi.</p>
    </div>
    <button type="button" onclick="initDashboard()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Làm mới tồn kho</button>
  </div>

  <!-- Thanh 1: Thông tin chung của Phiếu nhập (3 mục chọn sẵn + 1 ô Số hóa đơn) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
    <div>
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nhà cung cấp (Chọn)</label>
      <select id="lo_supplier" onchange="toggleOtherInput('lo_supplier', 'lo_supplier_other')" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="Dược Hậu Giang (DHG)">Dược Hậu Giang (DHG)</option>
        <option value="Traphaco">Traphaco</option>
        <option value="Sanofi Việt Nam">Sanofi Việt Nam</option>
        <option value="Imexpharm">Imexpharm</option>
        <option value="Dược phẩm OPC">Dược phẩm OPC</option>
        <option value="Zuellig Pharma">Zuellig Pharma</option>
        <option value="Pymepharco">Pymepharco</option>
        <option value="__other__">+ Nhập NCC khác...</option>
      </select>
      <input id="lo_supplier_other" placeholder="Nhập tên NCC khác..." class="hidden mt-1.5 w-full px-2.5 py-1 rounded-lg border border-sky-300 bg-white text-[11px]">
    </div>
    <div>
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Vị trí lưu kho (Chọn)</label>
      <select id="lo_location" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="Kho Thường">Kho Thường</option>
        <option value="Tủ Lạnh 2–8°C">Tủ Lạnh 2–8°C (Sinh phẩm/Insulin)</option>
        <option value="Tủ Kiểm soát đặc biệt">Tủ Kiểm soát đặc biệt</option>
        <option value="Kho Cấp cứu (Khu A)">Kho Cấp cứu (Khu A)</option>
      </select>
    </div>
    <div>
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tình trạng kiểm nhập (Chọn)</label>
      <select id="lo_note" onchange="toggleOtherInput('lo_note', 'lo_note_other')" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="Đạt cảm quan, nguyên seal, đủ COA">Đạt cảm quan, nguyên seal, đủ COA</option>
        <option value="Đạt kiểm nhập — Bảo quản lạnh 2–8°C">Đạt — Bảo quản lạnh 2–8°C</option>
        <option value="Đạt kiểm nhập — Thuốc BHYT đấu thầu">Đạt — Thuốc BHYT đấu thầu</option>
        <option value="Đạt kiểm nhập — Bổ sung khẩn cấp">Đạt — Bổ sung khẩn cấp</option>
        <option value="__other__">+ Nhập ghi chú khác...</option>
      </select>
      <input id="lo_note_other" placeholder="Nhập ghi chú kiểm nhập..." class="hidden mt-1.5 w-full px-2.5 py-1 rounded-lg border border-sky-300 bg-white text-[11px]">
    </div>
    <div>
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số hóa đơn NCC <span class="font-normal text-slate-400">(nhập nếu có)</span></label>
      <input id="lo_invoice_no" placeholder="VD: HD-NCC-2026-001" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
  </div>

  <!-- Thanh 2: Chọn thuốc không cần gõ + Ô tìm nhanh tùy chọn + Nút thêm nhanh thuốc dưới ngưỡng -->
  <div class="flex flex-wrap items-center gap-2 relative">
    <select id="imp_quick_select" onchange="if(this.value){ addDrugToReceipt(this.value); this.value=''; }" class="flex-1 min-w-[240px] px-3 py-2 rounded-xl border-2 border-[#0F4C81]/40 bg-white focus:outline-none focus:border-[#0F4C81] font-semibold text-slate-800">
      <option value="">-- Chọn nhanh thuốc để thêm vào phiếu (không cần gõ) --</option>
    </select>
    <div class="relative w-full sm:w-64">
      <input id="imp_search_input" type="text" autocomplete="off" oninput="renderQuickDrugDropdown()" onfocus="renderQuickDrugDropdown()" placeholder="🔍 Hoặc gõ lọc nhanh tên thuốc..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-[#0F4C81]">
      <div id="imp_search_dropdown" class="hidden absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-slate-200 rounded-xl shadow-xl max-h-64 overflow-y-auto divide-y divide-slate-100"></div>
    </div>
    <button type="button" onclick="addAllLowStockToReceipt()" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold whitespace-nowrap">+ Thêm thuốc dưới ngưỡng (<span id="impLowStockBtnCnt">0</span>)</button>
    <button type="button" onclick="clearReceiptRows()" class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 font-semibold whitespace-nowrap">Xóa bảng</button>
  </div>

  <!-- Bảng Chi tiết Phiếu nhập (Chọn nhanh HSD & SL; chỉ gõ Số lô / Giá khi cần) -->
  <div class="border border-slate-200 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-xs min-w-[740px]">
        <thead>
          <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
            <th class="p-2 text-left min-w-[200px]">Thuốc nhập kho (Tồn → Sau nhập)</th>
            <th class="p-2 text-left w-[124px]">Số lô *</th>
            <th class="p-2 text-left w-[148px]">HSD (Chọn nhanh) *</th>
            <th class="p-2 text-center w-[82px]">SL (Chọn) *</th>
            <th class="p-2 text-right w-[82px]">Giá nhập</th>
            <th class="p-2 text-right w-[88px]">Thành tiền</th>
            <th class="p-2 text-center w-[40px]">Xóa</th>
          </tr>
        </thead>
        <tbody id="impReceiptTbody">
          <tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có thuốc nào trong phiếu nhập. Hãy chọn thuốc ở danh sách phía trên hoặc bấm <strong>+ Thêm thuốc dưới ngưỡng</strong>.</td></tr>
        </tbody>
      </table>
    </div>
    <div class="bg-sky-50/70 border-t border-slate-200 p-3.5 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-4 text-xs">
        <span>Số dòng thuốc: <strong id="impSumRows" class="text-[#0F4C81]">0</strong></span>
        <span>Tổng số lượng: <strong id="impSumQty" class="text-emerald-700">0</strong></span>
        <span>Tổng tiền phiếu nhập: <strong id="impSumMoney" class="text-base text-[#0F4C81]">0 đ</strong></span>
      </div>
      <button type="button" onclick="submitImportReceipt()" class="px-6 py-2.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold shadow-sm">✓ Lưu Phiếu nhập kho</button>
    </div>
  </div>

  <!-- Danh sách lô vừa nhập gần đây -->
  <div class="border border-slate-200 rounded-2xl p-4 space-y-2.5 bg-slate-50/40">
    <div class="flex items-center justify-between">
      <div class="font-bold text-sm text-slate-800">Lô thuốc mới nhập gần đây</div>
      <span class="text-[11px] text-slate-500">Hiển thị 6 lô mới nhất • Bấm In phiếu (A4)</span>
    </div>
    <div id="recentImportsBox" class="grid md:grid-cols-2 gap-2.5"></div>
  </div>
</section>

<!-- ==================== 4. CẢNH BÁO TỒN KHO THẤP & LÔ HẾT/CẬN HẠN (CHUẨN KHO DƯỢC BỆNH VIỆN) ==================== -->
<section id="sec-ds-warn" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-rose-700" id="warnTitle">4. Cảnh báo Tồn kho thấp, Lô cận hạn (FEFO) &amp; Lô đã hết hạn</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tra cứu nhanh theo tên thuốc, mã thuốc, số lô, nhà cung cấp hoặc vị trí kho; theo dõi đủ trường để lập phiếu nhập bổ sung hoặc xuất hủy kịp thời.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="sendAllLowStockToImport()" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold">+ Đưa thuốc thiếu sang Phiếu nhập</button>
      <button type="button" onclick="printWarningReport()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">🖨️ In báo cáo (A4)</button>
      <button type="button" onclick="initDashboard()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <!-- 3 thẻ tóm tắt bấm để chuyển nhóm ngay -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <button type="button" id="warnCard_low" onclick="switchWarnTab('low')" class="text-left p-3.5 rounded-2xl border-2 border-amber-400 bg-amber-50/70 transition space-y-1">
      <div class="flex items-center justify-between">
        <span class="font-extrabold text-amber-900">A. Thuốc dưới ngưỡng tồn</span>
        <span id="warnLowCnt" class="px-2 py-0.5 rounded-full bg-amber-600 text-white font-extrabold text-xs">0</span>
      </div>
      <div class="text-[11px] text-amber-800">Hết sạch (= 0): <strong id="warnZeroCnt">0</strong> thuốc • Cần lập phiếu nhập bổ sung</div>
    </button>
    <button type="button" id="warnCard_soon" onclick="switchWarnTab('soon')" class="text-left p-3.5 rounded-2xl border border-orange-200 bg-orange-50/40 hover:bg-orange-50 transition space-y-1">
      <div class="flex items-center justify-between">
        <span class="font-extrabold text-orange-900">B. Lô cận hạn (<span id="warnSoonDaysLbl">≤ 90 ngày</span>)</span>
        <span id="warnSoonCnt" class="px-2 py-0.5 rounded-full bg-orange-600 text-white font-extrabold text-xs">0</span>
      </div>
      <div class="text-[11px] text-orange-800">Giá trị tồn rủi ro: <strong id="warnSoonMoney">0 đ</strong> • Ưu tiên xuất FEFO</div>
    </button>
    <button type="button" id="warnCard_exp" onclick="switchWarnTab('exp')" class="text-left p-3.5 rounded-2xl border border-rose-200 bg-rose-50/40 hover:bg-rose-50 transition space-y-1">
      <div class="flex items-center justify-between">
        <span class="font-extrabold text-rose-800">C. Lô đã hết hạn (Cần hủy)</span>
        <span id="warnExpCnt" class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-extrabold text-xs">0</span>
      </div>
      <div class="text-[11px] text-rose-700">Tổng tồn cần cách ly: <strong id="warnExpQty">0</strong> đv • Giá trị: <strong id="warnExpMoney">0 đ</strong></div>
    </button>
  </div>

  <!-- Thanh tìm kiếm & bộ lọc chọn nhanh -->
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
    <div class="sm:col-span-2 xl:col-span-5">
      <input id="warn_q" oninput="renderWarningsTab()" placeholder="🔍 Tìm theo tên thuốc, mã #ID, hàm lượng, số lô, NCC, vị trí kho..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="xl:col-span-2">
      <select id="warn_filter" onchange="renderWarningsTab()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="all">Tất cả mức độ</option>
        <option value="zero">Hết sạch (Tồn = 0)</option>
        <option value="bhyt">Chỉ thuốc BHYT</option>
        <option value="nobhyt">Thuốc dịch vụ</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="warn_days" onchange="renderWarningsTab()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="30">Cận hạn ≤ 30 ngày</option>
        <option value="60">Cận hạn ≤ 60 ngày</option>
        <option value="90" selected>Cận hạn ≤ 90 ngày</option>
        <option value="180">Cận hạn ≤ 180 ngày</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="warn_sort" onchange="renderWarningsTab()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="urgent">Ưu tiên khẩn cấp</option>
        <option value="name">Tên thuốc A → Z</option>
        <option value="qty">Tồn kho ít nhất</option>
      </select>
    </div>
    <div class="sm:col-span-2 xl:col-span-1">
      <button type="button" onclick="resetWarnFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
    </div>
  </div>

  <!-- Bảng kết quả đầy đủ trường theo nhóm đang chọn -->
  <div class="border border-slate-200 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-xs min-w-[780px]">
        <thead id="warnTableHead"></thead>
        <tbody id="warnTableBody">
          <tr><td class="p-6 text-center text-slate-400">Đang tải dữ liệu cảnh báo...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- ==================== 5. QUẢN LÝ TOÀN BỘ LÔ THUỐC TRONG KHO (CHUẨN FEFO BỆNH VIỆN) ==================== -->
<section id="sec-ds-batches" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">5. Quản lý Toàn bộ Lô thuốc trong Kho (Chuẩn FEFO theo Hạn sử dụng)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tra cứu nhanh từng lô thuốc theo tên thuốc, số lô, NCC, vị trí lưu kho; xem chi tiết chứng từ, đổi vị trí kho, in phiếu nhập hoặc xuất hủy lô hết hạn.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-ds-import')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">+ Nhập lô mới</button>
      <button type="button" onclick="exportDsBatchesCsv()" class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Xuất Excel (CSV)</button>
      <button type="button" onclick="loadBatches()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <!-- 4 thẻ KPI tóm tắt bấm lọc 1 chạm -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
    <button type="button" onclick="quickFilterBatches('active')" class="text-left p-3 rounded-xl border border-sky-200 bg-sky-50/50 hover:bg-sky-50 transition">
      <div class="text-[11px] text-slate-600 font-semibold">Lô đang còn tồn (&gt; 0)</div>
      <div class="text-lg font-extrabold text-[#0F4C81]" id="batchKpiActive">0</div>
      <div class="text-[10px] text-slate-500">Tổng tồn: <strong id="batchKpiUnits">0</strong> đơn vị</div>
    </button>
    <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/40">
      <div class="text-[11px] text-slate-600 font-semibold">Tổng giá trị tồn kho</div>
      <div class="text-lg font-extrabold text-emerald-700" id="batchKpiValue">0 đ</div>
      <div class="text-[10px] text-slate-500">Tính theo giá nhập các lô còn tồn</div>
    </div>
    <button type="button" onclick="quickFilterBatches('soon')" class="text-left p-3 rounded-xl border border-amber-200 bg-amber-50/50 hover:bg-amber-50 transition">
      <div class="text-[11px] text-amber-900 font-semibold">Lô cận hạn (≤ 90 ngày)</div>
      <div class="text-lg font-extrabold text-amber-700" id="batchKpiSoon">0</div>
      <div class="text-[10px] text-amber-800">Bấm để lọc ưu tiên xuất FEFO</div>
    </button>
    <button type="button" onclick="quickFilterBatches('expired')" class="text-left p-3 rounded-xl border border-rose-200 bg-rose-50/50 hover:bg-rose-50 transition">
      <div class="text-[11px] text-rose-800 font-semibold">Hết hạn / Đã xuất hết</div>
      <div class="text-lg font-extrabold text-rose-700"><span id="batchKpiExp">0</span> <span class="text-xs font-semibold text-slate-500">/ <span id="batchKpiEmpty">0</span> hết</span></div>
      <div class="text-[10px] text-rose-700">Bấm lọc lô hết hạn cần cách ly</div>
    </button>
  </div>

  <!-- Thanh tìm kiếm & bộ lọc chọn nhanh -->
  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-12 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-2 md:col-span-3 xl:col-span-3">
      <input id="ds_batch_q" oninput="renderBatches()" placeholder="🔍 Tên thuốc, số lô, NCC, HĐ..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="xl:col-span-3">
      <select id="ds_batch_drug" onchange="renderBatches()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="">-- Tất cả thuốc trong kho --</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="ds_batch_filter" onchange="renderBatches()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="active">Đang còn tồn (&gt; 0)</option>
        <option value="soon">Cận hạn (≤ 90 ngày)</option>
        <option value="expired">Đã hết hạn (Cần hủy)</option>
        <option value="empty">Đã xuất hết (Tồn = 0)</option>
        <option value="all">Tất cả lô thuốc</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="ds_batch_loc" onchange="renderBatches()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="">Tất cả vị trí kho</option>
        <option value="Kho Thường">Kho Thường</option>
        <option value="Tủ Lạnh 2–8°C">Tủ Lạnh 2–8°C</option>
        <option value="Tủ Kiểm soát đặc biệt">Tủ Kiểm soát đặc biệt</option>
        <option value="Kho Cấp cứu (Khu A)">Kho Cấp cứu (Khu A)</option>
      </select>
    </div>
    <div class="xl:col-span-1">
      <select id="ds_batch_sort" onchange="renderBatches()" title="Sắp xếp" class="w-full px-1.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="fefo">FEFO</option>
        <option value="newest">Mới nhất</option>
        <option value="qty">Tồn ↓</option>
        <option value="name">Tên A-Z</option>
      </select>
    </div>
    <div class="xl:col-span-1">
      <button type="button" onclick="resetBatchFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
    </div>
  </div>

  <!-- Bảng toàn chiều ngang đầy đủ trường -->
  <div class="border border-slate-200 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-xs min-w-[820px]">
        <thead>
          <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
            <th class="p-2 text-left min-w-[200px]">Thuốc / Hàm lượng / BHYT</th>
            <th class="p-2 text-left w-[145px]">Số lô &amp; Vị trí kho</th>
            <th class="p-2 text-left w-[145px]">NCC &amp; Số hóa đơn</th>
            <th class="p-2 text-left w-[120px]">HSD &amp; Trạng thái</th>
            <th class="p-2 text-left w-[108px]">Tồn / Nhập</th>
            <th class="p-2 text-right w-[100px]">Giá nhập / Tồn</th>
            <th class="p-2 text-center w-[124px]">Thao tác</th>
          </tr>
        </thead>
        <tbody id="batchList">
          <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải lô thuốc...</td></tr>
        </tbody>
      </table>
    </div>
    <div class="bg-slate-50 border-t border-slate-200 px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-slate-600">
      <span id="batchCountSummary">Đang hiển thị 0 lô thuốc</span>
      <span>Sắp xếp mặc định theo chuẩn <strong>FEFO</strong> (Lô hết hạn gần nhất xuất trước)</span>
    </div>
  </div>

  <!-- Modal Chi tiết & Cập nhật nhanh vị trí / chứng từ Lô thuốc -->
  <div id="batchDetailModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg p-5 space-y-4 text-xs">
      <div class="flex items-start justify-between border-b border-slate-100 pb-3">
        <div>
          <h3 class="font-extrabold text-base text-[#0F4C81]" id="bdmTitle">Chi tiết Lô thuốc</h3>
          <p class="text-[11px] text-slate-500 mt-0.5" id="bdmSub">—</p>
        </div>
        <button type="button" onclick="closeBatchDetail()" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">✕</button>
      </div>
      <div id="bdmMeta" class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px]"></div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Vị trí lưu kho (Chọn)</label>
          <select id="bdm_loc" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
            <option value="Kho Thường">Kho Thường</option>
            <option value="Tủ Lạnh 2–8°C">Tủ Lạnh 2–8°C</option>
            <option value="Tủ Kiểm soát đặc biệt">Tủ Kiểm soát đặc biệt</option>
            <option value="Kho Cấp cứu (Khu A)">Kho Cấp cứu (Khu A)</option>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nhà cung cấp (NCC)</label>
          <input id="bdm_ncc" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số hóa đơn NCC</label>
          <input id="bdm_hd" placeholder="VD: HD-NCC-2026-001" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ghi chú kiểm nhập</label>
          <input id="bdm_note" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="closeBatchDetail()" class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Đóng</button>
        <button type="button" onclick="saveBatchDetail()" class="px-4 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">✓ Lưu cập nhật</button>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 6. QUẢN LÝ NHẬP - XUẤT KHO & TRUY XUẤT NGUỒN GỐC (AI NHẬP • AI XUẤT) ==================== -->
<section id="sec-ds-history" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">6. Quản lý Nhập – Xuất kho &amp; Truy xuất Nguồn gốc (Ai nhập • Ai xuất)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Theo dõi đầy đủ mọi giao dịch <strong>Nhập kho</strong> và <strong>Xuất kho FEFO</strong>: ai thực hiện, thời gian, số lô, HSD, nhà cung cấp, hóa đơn, bệnh nhân nhận thuốc và thống kê theo từng nhân sự.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="exportDsHistoryCsv()" class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Xuất Excel (CSV)</button>
      <button type="button" onclick="printInOutReport()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">🖨️ In Sổ Nhập-Xuất (A4)</button>
      <button type="button" onclick="loadExportHistory()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <!-- 4 thẻ KPI bấm lọc / chuyển chế độ 1 chạm -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
    <button type="button" id="ioCard_nhap" onclick="quickIoMode('ledger', 'NHAP')" class="text-left p-3 rounded-xl border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50 transition">
      <div class="text-[11px] text-emerald-900 font-semibold">Tổng giao dịch Nhập kho</div>
      <div class="text-lg font-extrabold text-emerald-700"><span id="ioKpiNhapCnt">0</span> <span class="text-xs font-semibold">lô</span></div>
      <div class="text-[10px] text-emerald-800">SL: <strong id="ioKpiNhapQty">0</strong> • <strong id="ioKpiNhapMoney">0 đ</strong></div>
    </button>
    <button type="button" id="ioCard_xuat" onclick="quickIoMode('ledger', 'XUAT')" class="text-left p-3 rounded-xl border border-sky-200 bg-sky-50/50 hover:bg-sky-50 transition">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Tổng giao dịch Xuất FEFO</div>
      <div class="text-lg font-extrabold text-[#0F4C81]"><span id="ioKpiXuatCnt">0</span> <span class="text-xs font-semibold">lượt</span></div>
      <div class="text-[10px] text-sky-800">SL: <strong id="ioKpiXuatQty">0</strong> • <strong id="ioKpiXuatMoney">0 đ</strong></div>
    </button>
    <button type="button" id="ioCard_all" onclick="quickIoMode('ledger', 'ALL')" class="text-left p-3 rounded-xl border-2 border-[#0F4C81] bg-slate-50 transition">
      <div class="text-[11px] text-slate-700 font-semibold">Sổ chi tiết Nhập &amp; Xuất</div>
      <div class="text-lg font-extrabold text-slate-900" id="ioKpiAllCnt">0</div>
      <div class="text-[10px] text-slate-500">Bấm xem toàn bộ nhật ký kho</div>
    </button>
    <button type="button" id="ioCard_staff" onclick="quickIoMode('staff', 'ALL')" class="text-left p-3 rounded-xl border border-purple-200 bg-purple-50/50 hover:bg-purple-50 transition">
      <div class="text-[11px] text-purple-900 font-semibold">Nhân sự Nhập / Xuất kho</div>
      <div class="text-lg font-extrabold text-purple-700"><span id="ioKpiStaffCnt">0</span> <span class="text-xs font-semibold">nhân sự</span></div>
      <div class="text-[10px] text-purple-800">Bấm xem thống kê Ai nhập • Ai xuất</div>
    </button>
  </div>

  <!-- Thanh tìm kiếm & bộ lọc chọn nhanh -->
  <div id="ioFilterBar" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-12 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-2 md:col-span-3 xl:col-span-3">
      <input id="ds_hist_q" oninput="renderExportHistory()" placeholder="🔍 Tên thuốc, số lô, người nhập/xuất, BN, HĐ..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="xl:col-span-2">
      <select id="ds_hist_type" onchange="renderExportHistory()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="ALL">Tất cả Nhập &amp; Xuất</option>
        <option value="NHAP">Chỉ Nhập kho (+)</option>
        <option value="XUAT">Chỉ Xuất kho FEFO (-)</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="ds_hist_staff" onchange="renderExportHistory()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="">-- Tất cả nhân sự --</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="ds_hist_drug" onchange="renderExportHistory()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="">-- Tất cả thuốc --</option>
      </select>
    </div>
    <div class="xl:col-span-2">
      <select id="ds_hist_range" onchange="renderExportHistory()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
        <option value="all">Tất cả thời gian</option>
        <option value="today">Hôm nay</option>
        <option value="7d">7 ngày gần nhất</option>
        <option value="30d">30 ngày gần nhất</option>
      </select>
    </div>
    <div class="xl:col-span-1">
      <button type="button" onclick="resetIoFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
    </div>
  </div>

  <!-- Bảng Sổ chi tiết Nhập-Xuất hoặc Bảng Thống kê Nhân sự -->
  <div class="border border-slate-200 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full table-fixed border-collapse text-xs">
        <thead id="ioTableHead"></thead>
        <tbody id="dsHistoryBox">
          <tr><td class="p-6 text-center text-slate-400">Đang tải dữ liệu nhập xuất kho...</td></tr>
        </tbody>
      </table>
    </div>
    <div class="bg-slate-50 border-t border-slate-200 px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-slate-600">
      <span id="ioCountSummary">Đang hiển thị 0 giao dịch</span>
      <span>Truy xuất đầy đủ 2 chiều: <strong>NCC → Lô nhập → Dược sĩ → Bệnh nhân</strong></span>
    </div>
  </div>

  <!-- Modal Chi tiết Chứng từ Nhập / Xuất kho -->
  <div id="ioDetailModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg p-5 space-y-4 text-xs">
      <div class="flex items-start justify-between border-b border-slate-100 pb-3">
        <div>
          <h3 class="font-extrabold text-base text-[#0F4C81]" id="ioModalTitle">Chi tiết Giao dịch Kho</h3>
          <p class="text-[11px] text-slate-500 mt-0.5" id="ioModalSub">—</p>
        </div>
        <button type="button" onclick="closeIoDetail()" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">✕</button>
      </div>
      <div id="ioModalBody" class="space-y-3 text-[11px]"></div>
      <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="closeIoDetail()" class="px-4 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">Đóng</button>
      </div>
    </div>
  </div>
</section>
@endsection

@section('scripts')
<script>
window._dsOrders = [];
window._dsInpOrders = [];
window._dsDrugs = [];
window._dsBatches = [];
window._dsWarnings = { thuoc_sap_het: [], lo_sap_het_han_30_ngay: [], lo_da_het_han: [] };
window._dsHistory = [];
window._dsLoadedTabs = {};

function escDs(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function calcDsAge(dob) {
  if (!dob) return '';
  const d = new Date(dob);
  if (isNaN(d.getTime())) return '';
  return Math.max(0, new Date().getFullYear() - d.getFullYear()) + ' tuổi';
}

function setDsTxt(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = String(val);
}

async function initDashboard() {
  const [warnRes, thuocRes, loRes, donRes, inpDrugRes] = await Promise.all([
    api('/duoc/canh-bao-ton-kho'),
    api('/duoc/thuoc'),
    api('/duoc/lo-thuoc'),
    api('/duoc/don-thuoc-cho'),
    api('/duoc/y-lenh-noi-tru').catch(() => null),
  ]);

  window._dsWarnings = warnRes?.data || { thuoc_sap_het: [], lo_sap_het_han_30_ngay: [], lo_da_het_han: [] };
  window._dsDrugs = thuocRes?.data || [];
  window._dsBatches = (loRes?.data || []).slice().sort((a, b) => String(a.ngay_het_han || '').localeCompare(String(b.ngay_het_han || '')));
  window._dsOrders = donRes?.data || [];
  window._dsInpOrders = inpDrugRes?.data || [];

  updateDashboardKpis();
  populateImportDrugSelect();
  renderOutpatientPrescriptions();
  renderInpatientDrugOrders();
  renderWarningsTab();
  renderBatches();
}

window.onRoleSectionActivated = function(sectionId) {
  if (sectionId === 'sec-ds-history' && !window._dsLoadedTabs.history) {
    window._dsLoadedTabs.history = true;
    loadExportHistory();
  }
};

function updateDashboardKpis() {
  const todayMs = new Date().setHours(0, 0, 0, 0);
  const expBatches = window._dsBatches.filter(b => {
    const qty = Number(b.so_don_vi_ton ?? 0);
    if (!b.ngay_het_han || qty <= 0) return false;
    const diffDays = Math.ceil((new Date(b.ngay_het_han).getTime() - todayMs) / 86400000);
    b._daysLeft = diffDays;
    return diffDays <= 90;
  });

  const inpWaitCnt = window._dsInpOrders.filter(o => o.trang_thai_duoc !== 'da_xuat_kho').length;
  const sapHet = window._dsWarnings.thuoc_sap_het || [];

  setDsTxt('ds_kpi_orders', window._dsOrders.length);
  setDsTxt('ds_btn_rx', window._dsOrders.length);
  setDsTxt('ds_kpi_inp_wait', inpWaitCnt);
  setDsTxt('ds_btn_inp', inpWaitCnt);
  setDsTxt('ds_kpi_exp', expBatches.length);
  setDsTxt('ds_kpi_low', sapHet.length);
  setDsTxt('ds_kpi_drugs', window._dsDrugs.length);
  setDsTxt('ds_kpi_batches', window._dsBatches.length);

  const fefoBox = document.getElementById('dsFefoAlertBox');
  const fefoList = document.getElementById('dsFefoAlertList');
  if (fefoBox && fefoList) {
    if (expBatches.length > 0) {
      fefoBox.classList.remove('hidden');
      fefoList.innerHTML = expBatches.slice(0, 12).map(b => `
        <div class="p-2.5 rounded-xl bg-white border ${b._daysLeft <= 0 ? 'border-rose-400 text-rose-800' : (b._daysLeft <= 30 ? 'border-rose-300 text-rose-800' : 'border-amber-300 text-amber-900')} flex flex-wrap justify-between items-center gap-1.5">
          <div><strong>${escDs(b.TenThuoc || ('Thuốc #' + b.MaThuoc))}</strong> • Lô ${escDs(b.so_lo)} <span class="text-slate-600">(Tồn: <strong>${Number(b.so_don_vi_ton || 0)}</strong>)</span></div>
          <span class="font-extrabold shrink-0">${b._daysLeft <= 0 ? 'ĐÃ HẾT HẠN' : `Còn ${b._daysLeft} ngày (${escDs(b.ngay_het_han)})`}</span>
        </div>`).join('');
    } else {
      fefoBox.classList.add('hidden');
    }
  }
}

// ==================== 1. ĐƠN THUỐC NGOẠI TRÚ ====================
async function loadOutpatientPrescriptions() {
  const r = await api('/duoc/don-thuoc-cho');
  window._dsOrders = r?.data || [];
  updateDashboardKpis();
  renderOutpatientPrescriptions();
}

function renderOutpatientPrescriptions() {
  const box = document.getElementById('pendingPrescriptions');
  if (!box) return;
  const q = (document.getElementById('ds_rx_q')?.value || '').trim().toLowerCase();
  const pF = document.getElementById('ds_rx_pay')?.value || 'all';

  const rows = (window._dsOrders || []).filter(o => {
    const hasWarn = (o.canh_bao_duoc || []).length > 0;
    if (pF === 'paid' && o.TrangThaiHoaDon !== 'paid') return false;
    if (pF === 'unpaid' && o.TrangThaiHoaDon === 'paid') return false;
    if (pF === 'warn' && !hasWarn) return false;
    if (q) {
      const drugsStr = (o.chi_tiet || []).map(c => c.TenThuoc).join(' ');
      const hay = [`#${o.MaDonThuoc}`, o.MaDonThuoc, o.TenBenhNhan, o.ma_so_kham, o.sdt, o.BHYT, o.TenBacSi, o.ChanDoan, drugsStr].join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed text-slate-400">Không có đơn thuốc ngoại trú nào chờ phát phù hợp bộ lọc.</div>';
    return;
  }

  box.innerHTML = rows.map(o => {
    const paid = o.TrangThaiHoaDon === 'paid';
    const warns = o.canh_bao_duoc || [];
    const ageStr = calcDsAge(o.ngaysinh);
    return `
      <div class="p-4 rounded-2xl border-2 ${warns.length ? 'border-rose-300 bg-rose-50/30' : (paid ? 'border-emerald-200 bg-emerald-50/20' : 'border-amber-200 bg-amber-50/20')} space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded-lg bg-slate-800 text-white font-extrabold text-[11px]">STT #${o.stt_chuan_bi || 1}</span>
              <span class="px-2 py-0.5 rounded-lg bg-purple-700 text-white font-extrabold">Đơn #${o.MaDonThuoc}</span>
              <strong class="text-sm text-slate-900">${escDs(o.TenBenhNhan || 'Bệnh nhân')}</strong>
              <span class="text-[11px] text-slate-500">(${escDs(o.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
              ${o.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escDs(o.ma_so_kham)}</span>` : ''}
              <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${paid ? '✓ Đã thanh toán' : '⏳ Chưa thanh toán'}</span>
              ${o.trang_thai === 'san_sang_nhan' ? '<span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-blue-100 text-blue-800">🔔 Đã chuẩn bị • Đang gọi BN</span>' : ''}
              <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${o.nguon_cap_thuoc === 'bhyt' ? 'bg-teal-100 text-teal-800' : 'bg-sky-100 text-sky-800'}">${o.nguon_cap_thuoc === 'bhyt' ? '🏥 Quầy phát thuốc BHYT' : '💳 Quầy phát thuốc Dịch vụ'}</span>
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
              <span>📞 ${escDs(o.sdt || '—')}</span>
              <span>${o.BHYT ? '🏥 BHYT: ' + escDs(o.BHYT) : 'Dịch vụ'}</span>
              <span>👨‍⚕️ BS kê: <strong>BS. ${escDs(o.TenBacSi || '—')}</strong> (${escDs(o.TenKhoa || '')})</span>
              <span>🕒 Kê lúc: ${escDs(o.NgayKe || '—')}</span>
            </div>
            ${o.ChanDoan ? `<div class="text-[11px] text-slate-700">Chẩn đoán: <strong>${o.ma_icd10_chinh ? '[' + escDs(o.ma_icd10_chinh) + '] ' : ''}${escDs(o.ChanDoan)}</strong></div>` : ''}
            ${o.tien_su_di_ung ? `<div class="text-[11px] font-bold text-rose-700">⚠ Tiền sử dị ứng BN: ${escDs(o.tien_su_di_ung)}</div>` : ''}
          </div>
          <div class="flex flex-wrap items-center gap-1.5 shrink-0">
            <button type="button" onclick="callPatientForRx(${o.MaDonThuoc}, '${escDs(o.TenBenhNhan || 'Bệnh nhân')}', '${escDs(o.nguon_cap_thuoc || 'tu_tuc_benh_vien')}')" class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">🔔 Chuẩn bị xong &amp; Gọi BN</button>
            ${paid
              ? `<button type="button" onclick="dispense(${o.MaDonThuoc})" class="px-3.5 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold">Xuất kho FEFO &amp; Phát</button>`
              : `<button type="button" disabled title="Bệnh nhân cần thanh toán hóa đơn tại Thu ngân trước khi xuất kho FEFO" class="px-3.5 py-2 rounded-xl bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-not-allowed">⏳ Chờ Thu ngân thu tiền</button>`}
            <button type="button" onclick="printDrugLabels(${o.MaDonThuoc})" class="px-3 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">In nhãn thuốc</button>
            <button type="button" onclick="reportRxToDoctor(${o.MaDonThuoc})" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold">Báo BS kê đơn</button>
          </div>
        </div>

        ${warns.length ? `
          <div class="p-2.5 rounded-xl bg-rose-100/80 border border-rose-300 text-rose-900 space-y-0.5">
            <div class="font-extrabold">⚠ CẢNH BÁO DƯỢC LÂM SÀNG (${warns.length}):</div>
            ${warns.map(w => `<div>• ${escDs(w)}</div>`).join('')}
          </div>
        ` : ''}

        <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
          <table class="w-full text-[11px] border-collapse">
            <thead><tr class="bg-slate-50 text-slate-600 border-b"><th class="p-2 text-left">Tên thuốc / Hàm lượng</th><th class="p-2 text-center">SL kê</th><th class="p-2 text-center">Tồn còn hạn</th><th class="p-2 text-left">Liều dùng / Hướng dẫn</th></tr></thead>
            <tbody>
              ${(o.chi_tiet || []).map(it => `
                <tr class="border-b last:border-0">
                  <td class="p-2 font-bold text-slate-800">${escDs(it.TenThuoc)} <span class="font-normal text-slate-500">${escDs(it.HamLuong || '')}</span> ${it.duoc_bhyt_chi_tra ? '<span class="px-1 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}</td>
                  <td class="p-2 text-center font-extrabold text-purple-800">${it.SoLuong} ${escDs(it.DonViTinh || '')}</td>
                  <td class="p-2 text-center font-bold ${it.du_ton ? 'text-emerald-700' : 'text-rose-700'}">${it.ton_con_han} ${it.du_ton ? '✓' : '⚠ Thiếu'}</td>
                  <td class="p-2 text-slate-700">${escDs(it.LieuDung || 'Theo chỉ định')}${it.so_ngay_dung ? ` (${it.so_ngay_dung} ngày)` : ''}</td>
                </tr>`).join('')}
            </tbody>
          </table>
        </div>
      </div>`;
  }).join('');
}

window._dsDispensing = window._dsDispensing || new Set();
async function callPatientForRx(maDon, tenBn, nguon) {
  const r = await api(`/duoc/don-thuoc/${maDon}/goi-nhan-thuoc`, 'POST', {});
  toast(r?.message || 'Đã gọi bệnh nhân nhận thuốc', !!r?.success);
  if (r?.success) {
    try {
      const quay = nguon === 'bhyt' ? 'Quầy phát thuốc bảo hiểm y tế' : 'Quầy phát thuốc dịch vụ';
      if ('speechSynthesis' in window) {
        const u = new SpeechSynthesisUtterance(`Mời bệnh nhân ${tenBn}, đơn thuốc số ${maDon}, đến ${quay} để nhận thuốc.`);
        u.lang = 'vi-VN';
        window.speechSynthesis.speak(u);
      }
    } catch (_) {}
    await initDashboard();
  }
}

async function dispense(maDon) {
  if (window._dsDispensing.has(maDon)) return;
  window._dsDispensing.add(maDon);
  try {
    const manual = !!document.getElementById('duoc_manual')?.checked;
    const r = await api(`/duoc/don-thuoc/${maDon}/phat-thuoc`, 'POST', { xac_nhan_thu_cong: manual });
    toast(r?.message || 'Đã xử lý phát thuốc', !!r?.success);
    if (r?.success) {
      await initDashboard();
      if (window._dsLoadedTabs.history) loadExportHistory();
    }
  } finally {
    window._dsDispensing.delete(maDon);
  }
}

async function reportRxToDoctor(maDon) {
  const msg = prompt(`Nhập nội dung cảnh báo dược lâm sàng gửi Bác sĩ kê Đơn #${maDon}:`, 'Kiểm tra lại liều dùng / tương tác thuốc hoặc thuốc hiện tạm hết tồn kho.');
  if (!msg || !msg.trim()) return;
  const r = await api(`/duoc/don-thuoc/${maDon}/phan-hoi-bac-si`, 'POST', { noi_dung: msg.trim() });
  toast(r?.message || 'Đã gửi phản hồi', !!r?.success);
}

// ==================== 2. Y LỆNH THUỐC NỘI TRÚ ====================
async function loadInpatientDrugOrders() {
  const r = await api('/duoc/y-lenh-noi-tru');
  window._dsInpOrders = r?.data || [];
  updateDashboardKpis();
  renderInpatientDrugOrders();
}

function renderInpatientDrugOrders() {
  const all = window._dsInpOrders || [];
  const wait = all.filter(o => o.trang_thai_duoc !== 'da_xuat_kho');
  const urgentWait = wait.filter(o => o.muc_uu_tien === 'khan');
  const done = all.filter(o => o.trang_thai_duoc === 'da_xuat_kho');

  const kpi = document.getElementById('dsInpKpiCards');
  if (kpi) {
    kpi.innerHTML = `
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">Tổng Y lệnh thuốc</div><div class="text-xl font-extrabold text-[#0F4C81]">${all.length}</div></div>
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-amber-800 font-semibold">Chờ xuất FEFO</div><div class="text-xl font-extrabold text-amber-700">${wait.length}</div></div>
      <div class="p-3 rounded-xl bg-rose-50 border border-rose-200"><div class="text-rose-700 font-semibold">Y lệnh KHẨN chờ</div><div class="text-xl font-extrabold text-rose-700">${urgentWait.length}</div></div>
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-emerald-700 font-semibold">Đã giao Điều dưỡng</div><div class="text-xl font-extrabold text-emerald-700">${done.length}</div></div>`;
  }

  const box = document.getElementById('inpatientDrugOrdersBox');
  if (!box) return;
  const q = (document.getElementById('ds_inp_q')?.value || '').trim().toLowerCase();
  const stF = document.getElementById('ds_inp_st')?.value || 'cho_duoc_duyet';

  const rows = all.filter(o => {
    if (stF !== 'all' && o.trang_thai_duoc !== stF) return false;
    if (q) {
      const hay = [o.TenThuoc, o.TenBenhNhan, o.ma_so_kham, o.TenPhong, 'giường ' + o.MaGiuong, o.TenKhoa, o.ten_khu, o.TenBacSi, o.noi_dung].join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed text-slate-400">Không có y lệnh thuốc nội trú nào phù hợp bộ lọc.</div>';
    return;
  }

  box.innerHTML = rows.map(o => {
    const isDone = o.trang_thai_duoc === 'da_xuat_kho';
    const urgent = o.muc_uu_tien === 'khan';
    return `
      <div class="p-4 rounded-2xl border-2 ${isDone ? 'bg-emerald-50/30 border-emerald-200' : (urgent ? 'bg-rose-50/60 border-rose-300' : 'bg-amber-50/40 border-amber-200')} flex flex-wrap justify-between items-center gap-3">
        <div class="space-y-1 min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            ${urgent && !isDone ? '<span class="px-2 py-0.5 rounded bg-rose-600 text-white font-extrabold text-[10px]">KHẨN</span>' : ''}
            <strong class="text-sm text-indigo-900">💊 ${escDs(o.TenThuoc)} ${escDs(o.HamLuong || '')}</strong>
            <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-bold text-[11px]">SL: ${Number(o.so_luong || 1)} ${escDs(o.DonViTinh || '')}</span>
            <span class="text-[11px] text-slate-600">(Tồn kho: <strong>${o.SoLuongTon ?? 0}</strong>)</span>
          </div>
          <div class="text-[11px] text-slate-700 flex flex-wrap gap-x-3">
            <span>BN: <strong>${escDs(o.TenBenhNhan || '')}</strong> ${o.ma_so_kham ? '(' + escDs(o.ma_so_kham) + ')' : ''}</span>
            <span>🛏 <strong>Giường #${o.MaGiuong} • ${escDs(o.TenPhong || '')}</strong> (${escDs(o.ten_khu || o.TenKhoa || '')}${o.tang ? ' • ' + escDs(o.tang) : ''})</span>
            <span>👨‍⚕️ BS. ${escDs(o.TenBacSi || '—')}</span>
          </div>
          ${o.noi_dung ? `<div class="text-[11px] text-slate-600">Y lệnh: <strong>${escDs(o.noi_dung)}</strong></div>` : ''}
          ${o.tien_su_di_ung ? `<div class="text-[11px] font-bold text-rose-700">⚠ Dị ứng BN: ${escDs(o.tien_su_di_ung)}</div>` : ''}
        </div>
        <div class="shrink-0">
          ${isDone
            ? '<span class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 font-bold">✓ Đã xuất kho FEFO</span>'
            : `<button type="button" onclick="approveInpatientDrug(${o.id})" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Duyệt xuất FEFO → Điều dưỡng</button>`}
        </div>
      </div>`;
  }).join('');
}

async function approveInpatientDrug(id) {
  const r = await api(`/duoc/y-lenh-noi-tru/${id}/duyet-xuat`, 'POST');
  toast(r?.message || 'Đã duyệt xuất kho', !!r?.success);
  if (r?.success) await initDashboard();
}

// ==================== 3. PHIẾU NHẬP KHO THUỐC (CHỌN NHANH — HẠN CHẾ GÕ TAY) ====================
window._impReceiptRows = [];
const IMP_QTY_PRESETS = [50, 100, 200, 300, 500, 1000];

function toggleOtherInput(selectId, inputId) {
  const sel = document.getElementById(selectId);
  const inp = document.getElementById(inputId);
  if (!sel || !inp) return;
  if (sel.value === '__other__') {
    inp.classList.remove('hidden');
    inp.focus();
  } else {
    inp.classList.add('hidden');
    inp.value = '';
  }
}

function getSelectOrOtherValue(selectId, inputId) {
  const sel = document.getElementById(selectId);
  if (!sel) return null;
  if (sel.value === '__other__') {
    return (document.getElementById(inputId)?.value || '').trim() || null;
  }
  return sel.value || null;
}

function addMonthsYmd(months) {
  const d = new Date();
  d.setMonth(d.getMonth() + months);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function defaultHsd2Years() {
  return addMonthsYmd(24);
}

function makeAutoLotCode(maThuoc) {
  const d = new Date();
  const ymd = `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}`;
  return `LOT-${ymd}-T${maThuoc}`;
}

function populateImportDrugSelect() {
  const sapHet = window._dsWarnings.thuoc_sap_het || [];
  setDsTxt('impLowStockBtnCnt', sapHet.length);

  const sel = document.getElementById('imp_quick_select');
  if (sel) {
    const lowIds = new Set(sapHet.map(t => Number(t.MaThuoc)));
    const lowOpts = (window._dsDrugs || [])
      .filter(d => lowIds.has(Number(d.MaThuoc)))
      .map(d => `<option value="${d.MaThuoc}">⚠️ #${d.MaThuoc} • ${escDs(d.TenThuoc)} ${escDs(d.HamLuong || '')} (Tồn: ${Number(d.SoLuongTon ?? 0)} ${escDs(d.DonViTinh || '')})</option>`)
      .join('');
    const allOpts = (window._dsDrugs || [])
      .map(d => `<option value="${d.MaThuoc}">#${d.MaThuoc} • ${escDs(d.TenThuoc)} ${escDs(d.HamLuong || '')} (Tồn: ${Number(d.SoLuongTon ?? 0)} ${escDs(d.DonViTinh || '')})</option>`)
      .join('');
    sel.innerHTML = `<option value="">-- Chọn nhanh thuốc để thêm vào phiếu (không cần gõ) --</option>`
      + (lowOpts ? `<optgroup label="⚠️ Thuốc dưới ngưỡng tồn (${sapHet.length})">${lowOpts}</optgroup>` : '')
      + `<optgroup label="📦 Toàn bộ danh mục thuốc (${(window._dsDrugs || []).length})">${allOpts}</optgroup>`;
  }

  renderImportReceiptTable();
  renderRecentImports();
}

function renderQuickDrugDropdown() {
  const inp = document.getElementById('imp_search_input');
  const dd = document.getElementById('imp_search_dropdown');
  if (!inp || !dd) return;
  const q = inp.value.trim().toLowerCase();
  const list = (window._dsDrugs || []).filter(d => {
    if (!q) return true;
    return `#${d.MaThuoc} ${d.MaThuoc} ${d.TenThuoc || ''} ${d.HamLuong || ''} ${d.DonViTinh || ''}`.toLowerCase().includes(q);
  }).slice(0, 15);

  if (!list.length) {
    dd.innerHTML = '<div class="p-3 text-center text-slate-400">Không tìm thấy thuốc phù hợp.</div>';
    dd.classList.remove('hidden');
    return;
  }

  dd.innerHTML = list.map(d => {
    const ton = Number(d.SoLuongTon ?? 0);
    const min = Number(d.muc_canh_bao ?? 20);
    return `
      <div onmousedown="addDrugToReceipt(${d.MaThuoc})" class="cursor-pointer p-2.5 hover:bg-sky-50 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <strong class="text-slate-900">#${d.MaThuoc} • ${escDs(d.TenThuoc)}</strong>
          <span class="text-slate-500">${escDs(d.HamLuong || '')} (${escDs(d.DonViTinh || '')})</span>
          ${d.duoc_bhyt_chi_tra ? '<span class="ml-1 px-1 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}
        </div>
        <span class="px-2 py-0.5 rounded font-bold text-[10px] shrink-0 ${ton < min ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700'}">Tồn: ${ton}</span>
      </div>`;
  }).join('');
  dd.classList.remove('hidden');
}

document.addEventListener('click', (e) => {
  const dd = document.getElementById('imp_search_dropdown');
  const inp = document.getElementById('imp_search_input');
  if (dd && inp && !dd.contains(e.target) && e.target !== inp) {
    dd.classList.add('hidden');
  }
});

function addDrugToReceipt(maThuoc) {
  const d = (window._dsDrugs || []).find(x => Number(x.MaThuoc) === Number(maThuoc));
  if (!d) return;
  const existing = window._impReceiptRows.find(r => Number(r.MaThuoc) === Number(maThuoc));
  if (existing) {
    existing.so_luong = Number(existing.so_luong || 0) + 100;
  } else {
    const estPrice = Math.round((Number(d.Gia || 0) * 0.7) / 100) * 100;
    window._impReceiptRows.push({
      MaThuoc: d.MaThuoc,
      TenThuoc: d.TenThuoc,
      HamLuong: d.HamLuong || '',
      DonViTinh: d.DonViTinh || '',
      SoLuongTon: Number(d.SoLuongTon ?? 0),
      so_lo: makeAutoLotCode(d.MaThuoc),
      ngay_het_han: defaultHsd2Years(),
      so_luong: 100,
      gia_nhap: estPrice > 0 ? estPrice : 1000,
    });
  }
  const inp = document.getElementById('imp_search_input');
  if (inp) inp.value = '';
  document.getElementById('imp_search_dropdown')?.classList.add('hidden');
  renderImportReceiptTable();
}

function addAllLowStockToReceipt() {
  const sapHet = window._dsWarnings.thuoc_sap_het || [];
  if (!sapHet.length) return toast('Hiện không có thuốc nào dưới ngưỡng tồn kho', true);
  let added = 0;
  sapHet.forEach(t => {
    if (!window._impReceiptRows.some(r => Number(r.MaThuoc) === Number(t.MaThuoc))) {
      const full = (window._dsDrugs || []).find(x => Number(x.MaThuoc) === Number(t.MaThuoc)) || t;
      const estPrice = Math.round((Number(full.Gia || 0) * 0.7) / 100) * 100;
      const rawNeed = Math.max(50, (Number(t.muc_canh_bao || 20) * 3) - Number(t.SoLuongTon || 0));
      const snapQty = IMP_QTY_PRESETS.find(q => q >= rawNeed) || 100;
      window._impReceiptRows.push({
        MaThuoc: t.MaThuoc,
        TenThuoc: t.TenThuoc,
        HamLuong: full.HamLuong || '',
        DonViTinh: t.DonViTinh || full.DonViTinh || '',
        SoLuongTon: Number(t.SoLuongTon ?? 0),
        so_lo: makeAutoLotCode(t.MaThuoc),
        ngay_het_han: defaultHsd2Years(),
        so_luong: snapQty,
        gia_nhap: estPrice > 0 ? estPrice : 1000,
      });
      added++;
    }
  });
  renderImportReceiptTable();
  toast(added ? `Đã thêm nhanh ${added} thuốc dưới ngưỡng vào phiếu nhập` : 'Tất cả thuốc dưới ngưỡng đã có sẵn trong bảng');
}

function pickDrugForImport(maThuoc) {
  addDrugToReceipt(maThuoc);
  navRoleSection('sec-ds-import');
}

function updateReceiptRow(idx, field, val) {
  const row = window._impReceiptRows[idx];
  if (!row) return;
  row[field] = (field === 'so_luong' || field === 'gia_nhap') ? Number(val || 0) : val;
  updateReceiptTotalsOnly();
  const afterEl = document.getElementById(`imp_after_${idx}`);
  if (afterEl) afterEl.textContent = `${row.SoLuongTon} → ${row.SoLuongTon + Math.max(0, Number(row.so_luong || 0))}`;
  const subEl = document.getElementById(`imp_sub_${idx}`);
  if (subEl) subEl.textContent = (Number(row.so_luong || 0) * Number(row.gia_nhap || 0)).toLocaleString('vi-VN') + ' đ';
}

function removeReceiptRow(idx) {
  window._impReceiptRows.splice(idx, 1);
  renderImportReceiptTable();
}

function clearReceiptRows() {
  window._impReceiptRows = [];
  renderImportReceiptTable();
}

function updateReceiptTotalsOnly() {
  const rows = window._impReceiptRows || [];
  const totQty = rows.reduce((s, r) => s + Number(r.so_luong || 0), 0);
  const totMoney = rows.reduce((s, r) => s + (Number(r.so_luong || 0) * Number(r.gia_nhap || 0)), 0);
  setDsTxt('impSumRows', rows.length);
  setDsTxt('impSumQty', totQty);
  setDsTxt('impSumMoney', totMoney.toLocaleString('vi-VN') + ' đ');
}

function onReceiptHsdSelect(idx, val) {
  const row = window._impReceiptRows[idx];
  if (!row) return;
  if (val === '__custom__') {
    row._customHsd = true;
    renderImportReceiptTable();
  } else {
    row._customHsd = false;
    row.ngay_het_han = val;
  }
}

function onReceiptQtySelect(idx, val) {
  const row = window._impReceiptRows[idx];
  if (!row) return;
  if (val === '__custom__') {
    row._customQty = true;
    renderImportReceiptTable();
  } else {
    row._customQty = false;
    updateReceiptRow(idx, 'so_luong', Number(val));
  }
}

function renderImportReceiptTable() {
  const tbody = document.getElementById('impReceiptTbody');
  if (!tbody) return;
  const rows = window._impReceiptRows || [];
  updateReceiptTotalsOnly();

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có thuốc nào trong phiếu nhập. Hãy chọn thuốc ở danh sách phía trên hoặc bấm <strong>+ Thêm thuốc dưới ngưỡng</strong>.</td></tr>';
    return;
  }

  const hsdPresets = [
    { label: '+1 năm', date: addMonthsYmd(12) },
    { label: '+18 tháng', date: addMonthsYmd(18) },
    { label: '+2 năm', date: addMonthsYmd(24) },
    { label: '+3 năm', date: addMonthsYmd(36) },
  ];

  tbody.innerHTML = rows.map((r, idx) => {
    const sub = Number(r.so_luong || 0) * Number(r.gia_nhap || 0);
    const isHsdPreset = !r._customHsd && hsdPresets.some(p => p.date === r.ngay_het_han);
    const isQtyPreset = !r._customQty && IMP_QTY_PRESETS.includes(Number(r.so_luong));

    const hsdCell = isHsdPreset
      ? `<select onchange="onReceiptHsdSelect(${idx}, this.value)" class="w-full px-1.5 py-1 rounded-lg border border-slate-300 bg-white text-[11px] font-medium">
          ${hsdPresets.map(p => `<option value="${p.date}" ${r.ngay_het_han === p.date ? 'selected' : ''}>${p.label} (${p.date.slice(0, 7)})</option>`).join('')}
          <option value="__custom__">Chọn ngày khác...</option>
        </select>`
      : `<input type="date" value="${escDs(r.ngay_het_han)}" onchange="updateReceiptRow(${idx}, 'ngay_het_han', this.value)" class="w-full px-1 py-1 rounded-lg border border-sky-300 bg-white text-[11px]">`;

    const qtyCell = isQtyPreset
      ? `<select onchange="onReceiptQtySelect(${idx}, this.value)" class="w-full px-1 py-1 rounded-lg border border-slate-300 bg-white text-center font-bold text-[#0F4C81] text-[11px]">
          ${IMP_QTY_PRESETS.map(q => `<option value="${q}" ${Number(r.so_luong) === q ? 'selected' : ''}>${q}</option>`).join('')}
          <option value="__custom__">Khác...</option>
        </select>`
      : `<input type="number" min="1" value="${Number(r.so_luong || 1)}" oninput="updateReceiptRow(${idx}, 'so_luong', this.value)" class="w-full px-1 py-1 rounded-lg border border-sky-300 bg-white text-center font-bold text-[#0F4C81]">`;

    return `
      <tr class="border-b last:border-0 hover:bg-slate-50/70">
        <td class="p-1.5">
          <div class="font-bold text-slate-900 truncate" title="#${r.MaThuoc} • ${escDs(r.TenThuoc)} ${escDs(r.HamLuong)}">#${r.MaThuoc} • ${escDs(r.TenThuoc)} <span class="font-normal text-slate-500">${escDs(r.HamLuong)}</span></div>
          <div class="text-[10px] text-emerald-700 font-semibold">Tồn: <span id="imp_after_${idx}">${r.SoLuongTon} → ${r.SoLuongTon + Number(r.so_luong || 0)}</span> ${escDs(r.DonViTinh)}</div>
        </td>
        <td class="p-1.5"><input type="text" value="${escDs(r.so_lo)}" oninput="updateReceiptRow(${idx}, 'so_lo', this.value)" class="w-full px-1.5 py-1 rounded-lg border border-slate-300 bg-white font-semibold text-[11px]"></td>
        <td class="p-1.5">${hsdCell}</td>
        <td class="p-1.5">${qtyCell}</td>
        <td class="p-1.5"><input type="number" min="0" value="${Number(r.gia_nhap || 0)}" oninput="updateReceiptRow(${idx}, 'gia_nhap', this.value)" class="w-full px-1.5 py-1 rounded-lg border border-slate-300 bg-white text-right text-[11px]"></td>
        <td id="imp_sub_${idx}" class="p-1.5 text-right font-bold text-slate-800 whitespace-nowrap">${sub.toLocaleString('vi-VN')} đ</td>
        <td class="p-1.5 text-center"><button type="button" onclick="removeReceiptRow(${idx})" class="px-1.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">✕</button></td>
      </tr>`;
  }).join('');
}

async function submitImportReceipt() {
  const rows = window._impReceiptRows || [];
  if (!rows.length) return toast('Vui lòng thêm ít nhất 1 thuốc vào phiếu nhập', false);
  for (const r of rows) {
    if (!r.so_lo || !r.ngay_het_han || Number(r.so_luong) < 1) {
      return toast(`Thuốc ${r.TenThuoc} thiếu Số lô, HSD hoặc SL không hợp lệ`, false);
    }
  }
  const payload = {
    nha_cung_cap: getSelectOrOtherValue('lo_supplier', 'lo_supplier_other'),
    so_hoa_don_nhap: (document.getElementById('lo_invoice_no')?.value || '').trim() || null,
    vi_tri_kho: document.getElementById('lo_location')?.value || null,
    ghi_chu: getSelectOrOtherValue('lo_note', 'lo_note_other'),
    items: rows.map(r => ({
      MaThuoc: r.MaThuoc,
      so_lo: r.so_lo,
      ngay_het_han: r.ngay_het_han,
      so_luong: Number(r.so_luong),
      gia_nhap: Number(r.gia_nhap || 0),
    })),
  };

  const res = await api('/duoc/nhap-kho-phieu', 'POST', payload);
  toast(res?.message || 'Đã lưu phiếu nhập kho', !!res?.success);
  if (res?.success) {
    window._impReceiptRows = [];
    if (document.getElementById('lo_invoice_no')) document.getElementById('lo_invoice_no').value = '';
    await initDashboard();
  }
}

function renderRecentImports() {
  const box = document.getElementById('recentImportsBox');
  if (!box) return;
  const recent = (window._dsBatches || []).slice().sort((a, b) => Number(b.id || 0) - Number(a.id || 0)).slice(0, 6);
  if (!recent.length) {
    box.innerHTML = '<div class="col-span-full text-slate-400">Chưa có lô thuốc nào được nhập.</div>';
    return;
  }
  box.innerHTML = recent.map(b => `
    <div class="p-3 rounded-xl bg-white border border-slate-200 flex items-start justify-between gap-2">
      <div class="space-y-0.5 min-w-0">
        <div class="font-bold text-slate-900 truncate">${escDs(b.TenThuoc)} ${escDs(b.HamLuong || '')} • <span class="text-[#0F4C81]">Lô ${escDs(b.so_lo)}</span></div>
        <div class="text-[11px] text-slate-600">SL nhập: <strong>${Number(b.so_don_vi_nhap || 0)}</strong> (Còn: ${Number(b.so_don_vi_ton || 0)} ${escDs(b.DonViTinh || '')}) • HSD: <strong>${escDs(b.ngay_het_han)}</strong></div>
        <div class="text-[10px] text-slate-500 flex flex-wrap gap-x-2">
          ${b.nha_cung_cap ? `<span>NCC: ${escDs(b.nha_cung_cap)}</span>` : ''}
          ${b.so_hoa_don_nhap ? `<span>HĐ: ${escDs(b.so_hoa_don_nhap)}</span>` : ''}
          ${b.vi_tri_kho ? `<span>📍 ${escDs(b.vi_tri_kho)}</span>` : ''}
        </div>
      </div>
      <button type="button" onclick="printImportReceipt(${b.id})" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10px] shrink-0">In phiếu</button>
    </div>`).join('');
}

function printImportReceipt(batchId) {
  const b = (window._dsBatches || []).find(x => Number(x.id) === Number(batchId));
  if (!b) return;
  const total = Number(b.so_don_vi_nhap || 0) * Number(b.gia_nhap || 0);
  const w = window.open('', '_blank', 'width=820,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_Nhap_Kho_${escDs(b.so_lo)}</title>
  <style>body{font-family:Arial,sans-serif;color:#0f172a;margin:28px;font-size:13px;line-height:1.5}
  .hdr{display:flex;justify-content:space-between;border-bottom:2px solid #0F4C81;padding-bottom:10px;margin-bottom:16px}
  table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left}th{background:#f1f5f9;color:#0F4C81}
  .num{text-align:right;font-weight:700}.foot{margin-top:32px;display:flex;justify-content:space-between;text-align:center}</style></head><body>
  <div class="hdr">
    <div><strong style="color:#0F4C81;font-size:15px">KHO DƯỢC BỆNH VIỆN MEDICORE</strong><div style="font-size:11px;color:#475569">Phiếu Kiểm nhập &amp; Nhập kho Thuốc theo Lô (FEFO)</div></div>
    <div style="text-align:right"><strong style="font-size:16px;color:#0F4C81">PHIẾU NHẬP KHO #PN-${b.id}</strong><div>Ngày lập: ${escDs(String(b.created_at || '').slice(0, 16))}</div></div>
  </div>
  <div><strong>Nhà cung cấp:</strong> ${escDs(b.nha_cung_cap || 'Chưa ghi')} • <strong>Số HĐ/Chứng từ:</strong> ${escDs(b.so_hoa_don_nhap || '—')}</div>
  <div><strong>Vị trí lưu kho:</strong> ${escDs(b.vi_tri_kho || 'Kho Thường')} • <strong>Dược sĩ kiểm nhập:</strong> ${escDs(b.NguoiNhap || '—')}</div>
  <table>
    <thead><tr><th>Tên thuốc / Hàm lượng</th><th>Số lô</th><th>HSD</th><th class="num">SL nhập</th><th class="num">Đơn giá nhập</th><th class="num">Thành tiền</th></tr></thead>
    <tbody><tr>
      <td><strong>${escDs(b.TenThuoc)}</strong> ${escDs(b.HamLuong || '')}</td>
      <td>${escDs(b.so_lo)}</td>
      <td><strong>${escDs(b.ngay_het_han)}</strong></td>
      <td class="num">${Number(b.so_don_vi_nhap || 0)} ${escDs(b.DonViTinh || '')}</td>
      <td class="num">${Number(b.gia_nhap || 0).toLocaleString('vi-VN')} đ</td>
      <td class="num">${total.toLocaleString('vi-VN')} đ</td>
    </tr></tbody>
  </table>
  ${b.ghi_chu ? `<div style="margin-top:10px"><strong>Ghi chú kiểm nhập:</strong> ${escDs(b.ghi_chu)}</div>` : ''}
  <div class="foot"><div><strong>Người giao hàng (NCC)</strong><br><span style="font-size:11px;color:#64748b">(Ký, ghi rõ họ tên)</span></div><div><strong>Dược sĩ kiểm nhập</strong><br><span style="font-size:11px;color:#64748b">(Ký, ghi rõ họ tên)</span></div><div><strong>Trưởng khoa Dược</strong><br><span style="font-size:11px;color:#64748b">(Ký duyệt)</span></div></div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

// ==================== 4. CẢNH BÁO TỒN KHO & CẬN HẠN ====================
window._warnTab = 'low';

function switchWarnTab(tab) {
  window._warnTab = tab;
  const styles = {
    low:  { active: 'border-2 border-amber-400 bg-amber-50/70',  idle: 'border border-amber-200 bg-amber-50/30 hover:bg-amber-50' },
    soon: { active: 'border-2 border-orange-400 bg-orange-50/70', idle: 'border border-orange-200 bg-orange-50/30 hover:bg-orange-50' },
    exp:  { active: 'border-2 border-rose-400 bg-rose-50/70',    idle: 'border border-rose-200 bg-rose-50/30 hover:bg-rose-50' },
  };
  ['low', 'soon', 'exp'].forEach(k => {
    const el = document.getElementById('warnCard_' + k);
    if (!el) return;
    el.className = `text-left p-3.5 rounded-2xl transition space-y-1 ${k === tab ? styles[k].active : styles[k].idle}`;
  });
  renderWarningsTab();
}

function resetWarnFilters() {
  if (document.getElementById('warn_q')) document.getElementById('warn_q').value = '';
  if (document.getElementById('warn_filter')) document.getElementById('warn_filter').value = 'all';
  if (document.getElementById('warn_days')) document.getElementById('warn_days').value = '90';
  if (document.getElementById('warn_sort')) document.getElementById('warn_sort').value = 'urgent';
  renderWarningsTab();
}

function sendAllLowStockToImport() {
  addAllLowStockToReceipt();
  navRoleSection('sec-ds-import');
}

function renderWarningsTab() {
  const todayMs = new Date().setHours(0, 0, 0, 0);
  const daysLimit = Number(document.getElementById('warn_days')?.value || 90);
  const q = (document.getElementById('warn_q')?.value || '').trim().toLowerCase();
  const f = document.getElementById('warn_filter')?.value || 'all';
  const sortBy = document.getElementById('warn_sort')?.value || 'urgent';

  const sapHetAll = (window._dsWarnings.thuoc_sap_het || []).slice();
  const soonSource = (window._dsWarnings.lo_sap_het_han_180_ngay || window._dsWarnings.lo_sap_het_han_30_ngay || []).slice();
  const soonAll = soonSource
    .map(b => ({
      ...b,
      _daysLeft: b.ngay_het_han ? Math.ceil((new Date(b.ngay_het_han).getTime() - todayMs) / 86400000) : 999,
    }))
    .filter(b => b._daysLeft >= 0 && b._daysLeft <= daysLimit);
  const expAll = (window._dsWarnings.lo_da_het_han || []).map(b => ({
    ...b,
    _daysOver: b.ngay_het_han ? Math.max(1, Math.ceil((todayMs - new Date(b.ngay_het_han).getTime()) / 86400000)) : 1,
  }));

  // Update summary KPIs
  const zeroCnt = sapHetAll.filter(t => Number(t.SoLuongTon || 0) <= 0).length;
  const soonMoney = soonAll.reduce((s, b) => s + Number(b.so_don_vi_ton || 0) * Number(b.gia_nhap || b.Gia || 0), 0);
  const expQty = expAll.reduce((s, b) => s + Number(b.so_don_vi_ton || 0), 0);
  const expMoney = expAll.reduce((s, b) => s + Number(b.so_don_vi_ton || 0) * Number(b.gia_nhap || b.Gia || 0), 0);

  setDsTxt('warnLowCnt', sapHetAll.length);
  setDsTxt('warnZeroCnt', zeroCnt);
  setDsTxt('warnSoonDaysLbl', `≤ ${daysLimit} ngày`);
  setDsTxt('warnSoonCnt', soonAll.length);
  setDsTxt('warnSoonMoney', soonMoney.toLocaleString('vi-VN') + ' đ');
  setDsTxt('warnExpCnt', expAll.length);
  setDsTxt('warnExpQty', expQty);
  setDsTxt('warnExpMoney', expMoney.toLocaleString('vi-VN') + ' đ');

  const thead = document.getElementById('warnTableHead');
  const tbody = document.getElementById('warnTableBody');
  if (!thead || !tbody) return;

  const matchCommon = (item, hayFields) => {
    if (f === 'bhyt' && !item.duoc_bhyt_chi_tra) return false;
    if (f === 'nobhyt' && item.duoc_bhyt_chi_tra) return false;
    if (q) {
      const hay = hayFields.filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  };

  if (window._warnTab === 'low') {
    let rows = sapHetAll.filter(t => {
      if (f === 'zero' && Number(t.SoLuongTon || 0) > 0) return false;
      return matchCommon(t, [`#${t.MaThuoc}`, t.MaThuoc, t.TenThuoc, t.HamLuong, t.DonViTinh, t.ncc_gan_nhat, t.vi_tri_kho]);
    });
    if (sortBy === 'name') rows.sort((a, b) => String(a.TenThuoc || '').localeCompare(String(b.TenThuoc || '')));
    else rows.sort((a, b) => Number(a.SoLuongTon || 0) - Number(b.SoLuongTon || 0));

    thead.innerHTML = `<tr class="bg-amber-50 text-amber-950 border-b border-amber-200">
      <th class="p-2.5 text-left">Thuốc / Hàm lượng / BHYT</th>
      <th class="p-2.5 text-left w-[160px]">Tồn hiện tại / Ngưỡng</th>
      <th class="p-2.5 text-left w-[150px]">Lô còn hạn &amp; HSD gần nhất</th>
      <th class="p-2.5 text-left w-[170px]">NCC gần nhất &amp; Vị trí</th>
      <th class="p-2.5 text-right w-[100px]">Đề xuất nhập</th>
      <th class="p-2.5 text-center w-[96px]">Thao tác</th>
    </tr>`;

    tbody.innerHTML = !rows.length
      ? '<tr><td colspan="6" class="p-6 text-center text-emerald-700 font-semibold">✓ Không có thuốc dưới ngưỡng tồn phù hợp bộ lọc.</td></tr>'
      : rows.map(t => {
          const ton = Number(t.SoLuongTon || 0);
          const min = Math.max(1, Number(t.muc_canh_bao || 20));
          const pct = Math.min(100, Math.round((ton / min) * 100));
          const rawNeed = Math.max(50, (min * 3) - ton);
          const recQty = IMP_QTY_PRESETS.find(v => v >= rawNeed) || 100;
          return `<tr class="border-b last:border-0 hover:bg-amber-50/40">
            <td class="p-2.5">
              <div class="font-bold text-slate-900 truncate" title="#${t.MaThuoc} • ${escDs(t.TenThuoc)} ${escDs(t.HamLuong || '')}">
                #${t.MaThuoc} • ${escDs(t.TenThuoc)} <span class="font-normal text-slate-500">${escDs(t.HamLuong || '')}</span>
                ${t.duoc_bhyt_chi_tra ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}
              </div>
              <div class="text-[10px] text-slate-500">ĐVT: ${escDs(t.DonViTinh || 'Viên')} • Giá bán: ${Number(t.Gia || 0).toLocaleString('vi-VN')} đ</div>
            </td>
            <td class="p-2.5">
              <div class="flex items-center justify-between text-[11px] font-bold ${ton <= 0 ? 'text-rose-700' : 'text-amber-800'}">
                <span>${ton <= 0 ? 'HẾT SẠCH (0)' : ton} / ${min}</span>
                <span>${pct}%</span>
              </div>
              <div class="w-full h-1.5 rounded-full bg-slate-200 mt-1 overflow-hidden">
                <div class="h-full ${ton <= 0 ? 'bg-rose-600' : 'bg-amber-500'}" style="width:${pct}%"></div>
              </div>
            </td>
            <td class="p-2.5">
              <div class="font-semibold text-slate-800">${Number(t.so_lo_con_han || 0)} lô còn hạn</div>
              <div class="text-[10px] text-slate-500">HSD gần nhất: <strong>${escDs(t.hsd_gan_nhat || '—')}</strong></div>
            </td>
            <td class="p-2.5">
              <div class="font-medium text-slate-800 truncate" title="${escDs(t.ncc_gan_nhat || 'Chưa ghi nhận')}">${escDs(t.ncc_gan_nhat || 'Chưa ghi nhận')}</div>
              <div class="text-[10px] text-slate-500">📍 ${escDs(t.vi_tri_kho || 'Kho Thường')}</div>
            </td>
            <td class="p-2.5 text-right font-extrabold text-[#0F4C81]">+${recQty} ${escDs(t.DonViTinh || '')}</td>
            <td class="p-2.5 text-center">
              <button type="button" onclick="pickDrugForImport(${t.MaThuoc})" class="px-2.5 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">+ Nhập kho</button>
            </td>
          </tr>`;
        }).join('');
    return;
  }

  if (window._warnTab === 'soon') {
    let rows = soonAll.filter(b => matchCommon(b, [`#${b.MaThuoc}`, b.TenThuoc, b.HamLuong, b.so_lo, b.nha_cung_cap, b.so_hoa_don_nhap, b.vi_tri_kho]));
    if (sortBy === 'name') rows.sort((a, b) => String(a.TenThuoc || '').localeCompare(String(b.TenThuoc || '')));
    else if (sortBy === 'qty') rows.sort((a, b) => Number(a.so_don_vi_ton || 0) - Number(b.so_don_vi_ton || 0));
    else rows.sort((a, b) => a._daysLeft - b._daysLeft);

    thead.innerHTML = `<tr class="bg-orange-50 text-orange-950 border-b border-orange-200">
      <th class="p-2.5 text-left">Thuốc / Hàm lượng / BHYT</th>
      <th class="p-2.5 text-left w-[150px]">Số lô &amp; Vị trí kho</th>
      <th class="p-2.5 text-left w-[165px]">NCC &amp; Số hóa đơn</th>
      <th class="p-2.5 text-left w-[135px]">HSD &amp; Còn lại</th>
      <th class="p-2.5 text-right w-[100px]">Tồn / Nhập</th>
      <th class="p-2.5 text-right w-[105px]">Giá trị rủi ro</th>
      <th class="p-2.5 text-center w-[94px]">Thao tác</th>
    </tr>`;

    tbody.innerHTML = !rows.length
      ? `<tr><td colspan="7" class="p-6 text-center text-emerald-700 font-semibold">✓ Không có lô thuốc nào sắp hết hạn trong ≤ ${daysLimit} ngày.</td></tr>`
      : rows.map(b => {
          const val = Number(b.so_don_vi_ton || 0) * Number(b.gia_nhap || b.Gia || 0);
          const badgeCls = b._daysLeft <= 30 ? 'bg-rose-100 text-rose-800' : (b._daysLeft <= 60 ? 'bg-orange-100 text-orange-800' : 'bg-amber-100 text-amber-800');
          return `<tr class="border-b last:border-0 hover:bg-orange-50/40">
            <td class="p-2.5">
              <div class="font-bold text-slate-900 truncate">#${b.MaThuoc} • ${escDs(b.TenThuoc)} <span class="font-normal text-slate-500">${escDs(b.HamLuong || '')}</span>
                ${b.duoc_bhyt_chi_tra ? '<span class="ml-1 px-1 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}
              </div>
              <div class="text-[10px] text-slate-500">ĐVT: ${escDs(b.DonViTinh || 'Viên')}</div>
            </td>
            <td class="p-2.5">
              <div class="font-bold text-[#0F4C81] truncate">${escDs(b.so_lo)}</div>
              <div class="text-[10px] text-slate-500 truncate">📍 ${escDs(b.vi_tri_kho || 'Kho Thường')}</div>
            </td>
            <td class="p-2.5">
              <div class="font-medium text-slate-800 truncate">${escDs(b.nha_cung_cap || 'Chưa ghi')}</div>
              <div class="text-[10px] text-slate-500 truncate">HĐ: ${escDs(b.so_hoa_don_nhap || '—')}</div>
            </td>
            <td class="p-2.5">
              <div class="font-bold text-slate-900">${escDs(b.ngay_het_han)}</div>
              <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded font-bold text-[10px] ${badgeCls}">Còn ${b._daysLeft} ngày</span>
            </td>
            <td class="p-2.5 text-right"><strong>${Number(b.so_don_vi_ton || 0)}</strong> <span class="text-slate-400">/ ${Number(b.so_don_vi_nhap || 0)}</span></td>
            <td class="p-2.5 text-right font-bold text-orange-800 whitespace-nowrap">${val.toLocaleString('vi-VN')} đ</td>
            <td class="p-2.5 text-center">
              <button type="button" onclick="pickDrugForImport(${b.MaThuoc})" class="px-2 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-[11px]">Nhập mới</button>
            </td>
          </tr>`;
        }).join('');
    return;
  }

  // Tab C: Lô đã hết hạn cần xuất hủy
  let rows = expAll.filter(b => matchCommon(b, [`#${b.MaThuoc}`, b.TenThuoc, b.HamLuong, b.so_lo, b.nha_cung_cap, b.so_hoa_don_nhap, b.vi_tri_kho]));
  if (sortBy === 'name') rows.sort((a, b) => String(a.TenThuoc || '').localeCompare(String(b.TenThuoc || '')));
  else if (sortBy === 'qty') rows.sort((a, b) => Number(a.so_don_vi_ton || 0) - Number(b.so_don_vi_ton || 0));
  else rows.sort((a, b) => b._daysOver - a._daysOver);

  thead.innerHTML = `<tr class="bg-rose-50 text-rose-950 border-b border-rose-200">
    <th class="p-2.5 text-left">Thuốc / Hàm lượng</th>
    <th class="p-2.5 text-left w-[150px]">Số lô &amp; Vị trí kho</th>
    <th class="p-2.5 text-left w-[165px]">Nhà cung cấp &amp; Số HĐ</th>
    <th class="p-2.5 text-left w-[135px]">HSD &amp; Quá hạn</th>
    <th class="p-2.5 text-right w-[95px]">Tồn cần hủy</th>
    <th class="p-2.5 text-right w-[105px]">Giá trị hủy</th>
    <th class="p-2.5 text-center w-[96px]">Thao tác</th>
  </tr>`;

  tbody.innerHTML = !rows.length
    ? '<tr><td colspan="7" class="p-6 text-center text-emerald-700 font-semibold">✓ Không có lô thuốc hết hạn tồn trong kho.</td></tr>'
    : rows.map(b => {
        const val = Number(b.so_don_vi_ton || 0) * Number(b.gia_nhap || b.Gia || 0);
        return `<tr class="border-b last:border-0 hover:bg-rose-50/40">
          <td class="p-2.5">
            <div class="font-bold text-rose-900 truncate">#${b.MaThuoc} • ${escDs(b.TenThuoc)} <span class="font-normal text-slate-500">${escDs(b.HamLuong || '')}</span></div>
            <div class="text-[10px] text-slate-500">ĐVT: ${escDs(b.DonViTinh || 'Viên')}</div>
          </td>
          <td class="p-2.5">
            <div class="font-bold text-rose-800 truncate">${escDs(b.so_lo)}</div>
            <div class="text-[10px] text-slate-500 truncate">📍 ${escDs(b.vi_tri_kho || 'Kho Thường')}</div>
          </td>
          <td class="p-2.5">
            <div class="font-medium text-slate-800 truncate">${escDs(b.nha_cung_cap || 'Chưa ghi')}</div>
            <div class="text-[10px] text-slate-500 truncate">HĐ: ${escDs(b.so_hoa_don_nhap || '—')}</div>
          </td>
          <td class="p-2.5">
            <div class="font-bold text-rose-800">${escDs(b.ngay_het_han)}</div>
            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">Quá hạn ${b._daysOver} ngày</span>
          </td>
          <td class="p-2.5 text-right font-extrabold text-rose-700">${Number(b.so_don_vi_ton || 0)}</td>
          <td class="p-2.5 text-right font-bold text-rose-800 whitespace-nowrap">${val.toLocaleString('vi-VN')} đ</td>
          <td class="p-2.5 text-center">
            <button type="button" onclick="disposeExpiredBatch(${b.id}, '${escDs(b.so_lo)}')" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">Xuất hủy</button>
          </td>
        </tr>`;
      }).join('');
}

function printWarningReport() {
  const sapHet = window._dsWarnings.thuoc_sap_het || [];
  const daysLimit = Number(document.getElementById('warn_days')?.value || 90);
  const todayMs = new Date().setHours(0, 0, 0, 0);
  const soon = (window._dsWarnings.lo_sap_het_han_180_ngay || []).filter(b => {
    const d = Math.ceil((new Date(b.ngay_het_han).getTime() - todayMs) / 86400000);
    return d >= 0 && d <= daysLimit;
  });
  const exp = window._dsWarnings.lo_da_het_han || [];
  const w = window.open('', '_blank', 'width=900,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Bao_Cao_Canh_Bao_Kho_Duoc</title>
  <style>body{font-family:Arial,sans-serif;color:#0f172a;margin:24px;font-size:12px;line-height:1.45}
  h1{color:#0F4C81;font-size:17px;margin:0}h2{font-size:13px;color:#0F4C81;margin:16px 0 6px}
  table{width:100%;border-collapse:collapse}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left}th{background:#f1f5f9}.num{text-align:right}</style></head><body>
  <h1>BÁO CÁO CẢNH BÁO TỒN KHO &amp; LÔ CẬN HẠN — KHOA DƯỢC MEDICORE</h1>
  <div>Ngày lập: ${new Date().toLocaleString('vi-VN')} • Thuốc dưới ngưỡng: <strong>${sapHet.length}</strong> • Lô cận hạn ≤ ${daysLimit} ngày: <strong>${soon.length}</strong> • Lô hết hạn: <strong>${exp.length}</strong></div>
  <h2>1. Danh sách thuốc dưới ngưỡng tồn (${sapHet.length})</h2>
  <table><thead><tr><th>Mã</th><th>Tên thuốc</th><th>Tồn / Ngưỡng</th><th>NCC gần nhất</th><th>Vị trí</th></tr></thead><tbody>
  ${sapHet.map(t => `<tr><td>#${t.MaThuoc}</td><td>${escDs(t.TenThuoc)} ${escDs(t.HamLuong || '')}</td><td class="num">${t.SoLuongTon} / ${t.muc_canh_bao} ${escDs(t.DonViTinh || '')}</td><td>${escDs(t.ncc_gan_nhat || '—')}</td><td>${escDs(t.vi_tri_kho || 'Kho Thường')}</td></tr>`).join('') || '<tr><td colspan="5">Không có</td></tr>'}
  </tbody></table>
  <h2>2. Lô cận hạn ≤ ${daysLimit} ngày (${soon.length}) &amp; Lô đã hết hạn (${exp.length})</h2>
  <table><thead><tr><th>Thuốc</th><th>Số lô</th><th>HSD</th><th>Tồn</th><th>NCC</th><th>Trạng thái</th></tr></thead><tbody>
  ${[...exp.map(b => ({ ...b, _st: 'ĐÃ HẾT HẠN' })), ...soon.map(b => ({ ...b, _st: 'CẬN HẠN' }))].map(b => `<tr><td>${escDs(b.TenThuoc)}</td><td>${escDs(b.so_lo)}</td><td>${escDs(b.ngay_het_han)}</td><td class="num">${Number(b.so_don_vi_ton || 0)}</td><td>${escDs(b.nha_cung_cap || '—')}</td><td><strong>${b._st}</strong></td></tr>`).join('') || '<tr><td colspan="6">Không có</td></tr>'}
  </tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

// ==================== 5. QUẢN LÝ LÔ THUỐC ====================
window._editingBatchId = null;

async function loadBatches() {
  const r = await api('/duoc/lo-thuoc');
  window._dsBatches = (r?.data || []).slice().sort((a, b) => String(a.ngay_het_han || '').localeCompare(String(b.ngay_het_han || '')));
  updateDashboardKpis();
  populateBatchDrugDropdown();
  renderBatches();
}

function populateBatchDrugDropdown() {
  const sel = document.getElementById('ds_batch_drug');
  if (!sel) return;
  const cur = sel.value;
  const seen = new Map();
  (window._dsBatches || []).forEach(b => {
    if (!seen.has(b.MaThuoc)) seen.set(b.MaThuoc, `${b.TenThuoc || ('Thuốc #' + b.MaThuoc)} ${b.HamLuong || ''}`.trim());
  });
  const opts = Array.from(seen.entries())
    .sort((a, b) => a[1].localeCompare(b[1]))
    .map(([id, name]) => `<option value="${id}">#${id} • ${escDs(name)}</option>`)
    .join('');
  sel.innerHTML = `<option value="">-- Tất cả thuốc trong kho (${seen.size}) --</option>${opts}`;
  if (cur) sel.value = cur;
}

function quickFilterBatches(status) {
  const el = document.getElementById('ds_batch_filter');
  if (el) el.value = status;
  renderBatches();
}

function resetBatchFilters() {
  if (document.getElementById('ds_batch_q')) document.getElementById('ds_batch_q').value = '';
  if (document.getElementById('ds_batch_drug')) document.getElementById('ds_batch_drug').value = '';
  if (document.getElementById('ds_batch_filter')) document.getElementById('ds_batch_filter').value = 'active';
  if (document.getElementById('ds_batch_loc')) document.getElementById('ds_batch_loc').value = '';
  if (document.getElementById('ds_batch_sort')) document.getElementById('ds_batch_sort').value = 'fefo';
  renderBatches();
}

function renderBatches() {
  const tbody = document.getElementById('batchList');
  if (!tbody) return;
  if (document.getElementById('ds_batch_drug')?.options?.length <= 1 && (window._dsBatches || []).length) {
    populateBatchDrugDropdown();
  }

  const todayMs = new Date().setHours(0, 0, 0, 0);
  const all = (window._dsBatches || []).map(b => ({
    ...b,
    _ton: Number(b.so_don_vi_ton ?? 0),
    _nhap: Math.max(1, Number(b.so_don_vi_nhap ?? b.so_don_vi_ton ?? 1)),
    _diff: b.ngay_het_han ? Math.ceil((new Date(b.ngay_het_han).getTime() - todayMs) / 86400000) : 999,
  }));

  // Update 4 KPI cards
  const activeAll = all.filter(b => b._ton > 0);
  const totalUnits = activeAll.reduce((s, b) => s + b._ton, 0);
  const totalVal = activeAll.reduce((s, b) => s + b._ton * Number(b.gia_nhap || b.Gia || 0), 0);
  const soonCnt = activeAll.filter(b => b._diff > 0 && b._diff <= 90).length;
  const expCnt = activeAll.filter(b => b._diff <= 0).length;
  const emptyCnt = all.filter(b => b._ton <= 0).length;

  setDsTxt('batchKpiActive', activeAll.length);
  setDsTxt('batchKpiUnits', totalUnits.toLocaleString('vi-VN'));
  setDsTxt('batchKpiValue', totalVal.toLocaleString('vi-VN') + ' đ');
  setDsTxt('batchKpiSoon', soonCnt);
  setDsTxt('batchKpiExp', expCnt);
  setDsTxt('batchKpiEmpty', emptyCnt);

  const q = (document.getElementById('ds_batch_q')?.value || '').trim().toLowerCase();
  const drugF = document.getElementById('ds_batch_drug')?.value || '';
  const f = document.getElementById('ds_batch_filter')?.value || 'active';
  const locF = document.getElementById('ds_batch_loc')?.value || '';
  const sortBy = document.getElementById('ds_batch_sort')?.value || 'fefo';

  let rows = all.filter(b => {
    if (drugF && String(b.MaThuoc) !== String(drugF)) return false;
    if (locF && (b.vi_tri_kho || 'Kho Thường') !== locF) return false;
    if (f === 'active' && b._ton <= 0) return false;
    if (f === 'empty' && b._ton > 0) return false;
    if (f === 'soon' && (b._ton <= 0 || b._diff <= 0 || b._diff > 90)) return false;
    if (f === 'expired' && (b._ton <= 0 || b._diff > 0)) return false;
    if (q) {
      const hay = [`#${b.MaThuoc}`, b.TenThuoc, b.HamLuong, b.so_lo, b.nha_cung_cap, b.so_hoa_don_nhap, b.vi_tri_kho, b.ngay_het_han, b.NguoiNhap].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (sortBy === 'newest') rows.sort((a, b) => Number(b.id || 0) - Number(a.id || 0));
  else if (sortBy === 'qty') rows.sort((a, b) => b._ton - a._ton);
  else if (sortBy === 'name') rows.sort((a, b) => String(a.TenThuoc || '').localeCompare(String(b.TenThuoc || '')));
  else rows.sort((a, b) => String(a.ngay_het_han || '').localeCompare(String(b.ngay_het_han || '')));

  setDsTxt('batchCountSummary', `Đang hiển thị ${Math.min(rows.length, 100)} / ${rows.length} lô phù hợp (Tổng kho: ${all.length} lô)`);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có lô thuốc nào phù hợp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.slice(0, 100).map(b => {
    const ton = b._ton;
    const nhap = b._nhap;
    const pct = Math.min(100, Math.round((ton / nhap) * 100));
    const diff = b._diff;
    const unitPrice = Number(b.gia_nhap || 0);
    const val = ton * (unitPrice || Number(b.Gia || 0));
    const badge = ton <= 0
      ? '<span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 font-bold text-[10px]">Đã xuất hết</span>'
      : (diff <= 0
        ? '<span class="px-1.5 py-0.5 rounded bg-rose-600 text-white font-bold text-[10px]">ĐÃ HẾT HẠN</span>'
        : (diff <= 30
          ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px]">Còn ${diff} ngày</span>`
          : (diff <= 90
            ? `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Còn ${diff} ngày</span>`
            : '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">Còn hạn tốt</span>')));

    return `<tr class="border-b last:border-0 ${diff <= 0 && ton > 0 ? 'bg-rose-50/40' : 'hover:bg-slate-50/70'}">
      <td class="p-2">
        <div class="font-bold text-slate-900 truncate" title="#${b.MaThuoc} • ${escDs(b.TenThuoc || '')} ${escDs(b.HamLuong || '')}">
          #${b.MaThuoc} • ${escDs(b.TenThuoc || ('Thuốc #' + b.MaThuoc))} <span class="font-normal text-slate-500">${escDs(b.HamLuong || '')}</span>
          ${b.duoc_bhyt_chi_tra ? '<span class="ml-1 px-1 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}
        </div>
        <div class="text-[10px] text-slate-500">ĐVT: ${escDs(b.DonViTinh || 'Viên')} • Tổng kho thuốc: <strong>${Number(b.SoLuongTon ?? 0)}</strong></div>
      </td>
      <td class="p-2">
        <div class="font-bold text-[#0F4C81] truncate" title="${escDs(b.so_lo)}">${escDs(b.so_lo)}</div>
        <div class="text-[10px] text-slate-500 truncate">📍 ${escDs(b.vi_tri_kho || 'Kho Thường')}</div>
      </td>
      <td class="p-2">
        <div class="font-medium text-slate-800 truncate" title="${escDs(b.nha_cung_cap || 'Chưa ghi')}">${escDs(b.nha_cung_cap || 'Chưa ghi')}</div>
        <div class="text-[10px] text-slate-500 truncate">HĐ: ${escDs(b.so_hoa_don_nhap || '—')}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-900">${escDs(b.ngay_het_han || '—')}</div>
        <div class="mt-0.5">${badge}</div>
      </td>
      <td class="p-2">
        <div class="font-extrabold text-[#0F4C81]">${ton} <span class="font-normal text-slate-400">/ ${nhap}</span></div>
        <div class="w-full h-1.5 rounded-full bg-slate-200 mt-1 overflow-hidden">
          <div class="h-full ${ton <= 0 ? 'bg-slate-400' : (pct < 25 ? 'bg-amber-500' : 'bg-emerald-500')}" style="width:${pct}%"></div>
        </div>
      </td>
      <td class="p-2 text-right">
        <div class="font-bold text-slate-800 whitespace-nowrap">${val.toLocaleString('vi-VN')} đ</div>
        <div class="text-[10px] text-slate-500">${unitPrice > 0 ? unitPrice.toLocaleString('vi-VN') + ' đ/đv' : 'Chưa ghi giá'}</div>
      </td>
      <td class="p-2 text-center">
        <div class="flex flex-wrap justify-center gap-1">
          <button type="button" onclick="openBatchDetail(${b.id})" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px]" title="Xem chi tiết / Sửa vị trí kho">Chi tiết</button>
          <button type="button" onclick="printImportReceipt(${b.id})" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10px]" title="In phiếu nhập kho A4">In</button>
          ${diff <= 0 && ton > 0
            ? `<button type="button" onclick="disposeExpiredBatch(${b.id}, '${escDs(b.so_lo)}')" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-bold text-[10px]">Hủy</button>`
            : `<button type="button" onclick="pickDrugForImport(${b.MaThuoc})" class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[10px]" title="Nhập thêm lô mới cho thuốc này">+Nhập</button>`}
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openBatchDetail(id) {
  const b = (window._dsBatches || []).find(x => Number(x.id) === Number(id));
  if (!b) return;
  window._editingBatchId = b.id;
  setDsTxt('bdmTitle', `Lô ${b.so_lo} — ${b.TenThuoc || ('Thuốc #' + b.MaThuoc)}`);
  setDsTxt('bdmSub', `Mã lô #${b.id} • Mã thuốc #${b.MaThuoc} • Hàm lượng: ${b.HamLuong || '—'} • ĐVT: ${b.DonViTinh || 'Viên'}`);
  const meta = document.getElementById('bdmMeta');
  if (meta) {
    meta.innerHTML = `
      <div><span class="text-slate-500">Hạn sử dụng (HSD):</span> <strong class="text-slate-900">${escDs(b.ngay_het_han || '—')}</strong></div>
      <div><span class="text-slate-500">Ngày sản xuất (NSX):</span> <strong>${escDs(b.ngay_san_xuat || '—')}</strong></div>
      <div><span class="text-slate-500">Số lượng tồn / nhập:</span> <strong class="text-[#0F4C81]">${Number(b.so_don_vi_ton || 0)} / ${Number(b.so_don_vi_nhap || 0)} ${escDs(b.DonViTinh || '')}</strong></div>
      <div><span class="text-slate-500">Đơn giá nhập:</span> <strong>${Number(b.gia_nhap || 0).toLocaleString('vi-VN')} đ</strong></div>
      <div><span class="text-slate-500">Dược sĩ nhập:</span> <strong>${escDs(b.NguoiNhap || '—')}</strong></div>
      <div><span class="text-slate-500">Ngày tạo lô:</span> <strong>${escDs(String(b.created_at || '—').slice(0, 16))}</strong></div>`;
  }
  const locEl = document.getElementById('bdm_loc');
  if (locEl) locEl.value = b.vi_tri_kho || 'Kho Thường';
  if (document.getElementById('bdm_ncc')) document.getElementById('bdm_ncc').value = b.nha_cung_cap || '';
  if (document.getElementById('bdm_hd')) document.getElementById('bdm_hd').value = b.so_hoa_don_nhap || '';
  if (document.getElementById('bdm_note')) document.getElementById('bdm_note').value = b.ghi_chu || '';
  document.getElementById('batchDetailModal')?.classList.remove('hidden');
}

function closeBatchDetail() {
  window._editingBatchId = null;
  document.getElementById('batchDetailModal')?.classList.add('hidden');
}

async function saveBatchDetail() {
  if (!window._editingBatchId) return;
  const payload = {
    vi_tri_kho: document.getElementById('bdm_loc')?.value || 'Kho Thường',
    nha_cung_cap: (document.getElementById('bdm_ncc')?.value || '').trim() || null,
    so_hoa_don_nhap: (document.getElementById('bdm_hd')?.value || '').trim() || null,
    ghi_chu: (document.getElementById('bdm_note')?.value || '').trim() || null,
  };
  const r = await api(`/duoc/lo-thuoc/${window._editingBatchId}`, 'PUT', payload);
  toast(r?.message || 'Đã cập nhật lô thuốc', !!r?.success);
  if (r?.success) {
    closeBatchDetail();
    await loadBatches();
  }
}

async function disposeExpiredBatch(id, soLo) {
  if (!confirm(`Xác nhận xuất hủy / cách ly toàn bộ tồn kho của lô hết hạn ${soLo}? Thao tác sẽ được ghi vào Nhật ký kiểm toán Admin.`)) return;
  const r = await api(`/duoc/lo-thuoc/${id}/huy-het-han`, 'POST', { ly_do: 'Hủy lô hết hạn theo quy trình FEFO' });
  toast(r?.message || 'Đã xuất hủy lô', !!r?.success);
  if (r?.success) await initDashboard();
}

// ==================== 6. QUẢN LÝ NHẬP - XUẤT KHO & TRUY XUẤT (AI NHẬP • AI XUẤT) ====================
window._dsIoSummary = {};
window._dsIoStaff = [];
window._dsIoMode = 'ledger'; // 'ledger' | 'staff'

async function loadExportHistory() {
  const tbody = document.getElementById('dsHistoryBox');
  if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải sổ quản lý nhập xuất kho...</td></tr>';
  const r = await api('/duoc/lich-su-xuat-kho');
  window._dsHistory = r?.data || [];
  window._dsIoSummary = r?.summary || {};
  window._dsIoStaff = r?.staff_stats || [];

  // Populate KPI cards
  const s = window._dsIoSummary;
  setDsTxt('ioKpiNhapCnt', Number(s.total_nhap_count || 0));
  setDsTxt('ioKpiNhapQty', Number(s.total_nhap_qty || 0).toLocaleString('vi-VN'));
  setDsTxt('ioKpiNhapMoney', Number(s.total_nhap_money || 0).toLocaleString('vi-VN') + ' đ');
  setDsTxt('ioKpiXuatCnt', Number(s.total_xuat_count || 0));
  setDsTxt('ioKpiXuatQty', Number(s.total_xuat_qty || 0).toLocaleString('vi-VN'));
  setDsTxt('ioKpiXuatMoney', Number(s.total_xuat_money || 0).toLocaleString('vi-VN') + ' đ');
  setDsTxt('ioKpiAllCnt', window._dsHistory.length);
  setDsTxt('ioKpiStaffCnt', window._dsIoStaff.length);

  populateIoFilterDropdowns();
  renderExportHistory();
}

function populateIoFilterDropdowns() {
  const staffSel = document.getElementById('ds_hist_staff');
  if (staffSel) {
    const cur = staffSel.value;
    const opts = (window._dsIoStaff || []).map(st =>
      `<option value="${escDs(st.ten)}">${escDs(st.ten)} (Nhập: ${st.so_luot_nhap} • Xuất: ${st.so_luot_xuat})</option>`
    ).join('');
    staffSel.innerHTML = `<option value="">-- Tất cả nhân sự (${window._dsIoStaff.length}) --</option>${opts}`;
    if (cur) staffSel.value = cur;
  }

  const drugSel = document.getElementById('ds_hist_drug');
  if (drugSel) {
    const cur = drugSel.value;
    const seen = new Map();
    (window._dsHistory || []).forEach(x => {
      if (!seen.has(x.MaThuoc)) seen.set(x.MaThuoc, `${x.TenThuoc || ('Thuốc #' + x.MaThuoc)} ${x.HamLuong || ''}`.trim());
    });
    const opts = Array.from(seen.entries())
      .sort((a, b) => a[1].localeCompare(b[1]))
      .map(([id, name]) => `<option value="${id}">#${id} • ${escDs(name)}</option>`)
      .join('');
    drugSel.innerHTML = `<option value="">-- Tất cả thuốc (${seen.size}) --</option>${opts}`;
    if (cur) drugSel.value = cur;
  }
}

function quickIoMode(mode, typeVal) {
  window._dsIoMode = mode;
  if (mode === 'ledger' && typeVal && document.getElementById('ds_hist_type')) {
    document.getElementById('ds_hist_type').value = typeVal;
  }
  const activeKey = mode === 'staff' ? 'staff' : (typeVal === 'NHAP' ? 'nhap' : (typeVal === 'XUAT' ? 'xuat' : 'all'));
  const cardStyles = {
    nhap:  { on: 'border-2 border-emerald-500 bg-emerald-50', idle: 'border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50' },
    xuat:  { on: 'border-2 border-[#0F4C81] bg-sky-50',       idle: 'border border-sky-200 bg-sky-50/50 hover:bg-sky-50' },
    all:   { on: 'border-2 border-[#0F4C81] bg-slate-50',     idle: 'border border-slate-200 bg-white hover:bg-slate-50' },
    staff: { on: 'border-2 border-purple-500 bg-purple-50',   idle: 'border border-purple-200 bg-purple-50/50 hover:bg-purple-50' },
  };
  ['nhap', 'xuat', 'all', 'staff'].forEach(k => {
    const el = document.getElementById('ioCard_' + k);
    if (el) el.className = `text-left p-3 rounded-xl transition ${k === activeKey ? cardStyles[k].on : cardStyles[k].idle}`;
  });
  const fb = document.getElementById('ioFilterBar');
  if (fb) fb.classList.toggle('hidden', mode === 'staff');
  renderExportHistory();
}

function filterIoByStaff(staffName) {
  if (document.getElementById('ds_hist_staff')) document.getElementById('ds_hist_staff').value = staffName;
  quickIoMode('ledger', 'ALL');
}

function resetIoFilters() {
  if (document.getElementById('ds_hist_q')) document.getElementById('ds_hist_q').value = '';
  if (document.getElementById('ds_hist_type')) document.getElementById('ds_hist_type').value = 'ALL';
  if (document.getElementById('ds_hist_staff')) document.getElementById('ds_hist_staff').value = '';
  if (document.getElementById('ds_hist_drug')) document.getElementById('ds_hist_drug').value = '';
  if (document.getElementById('ds_hist_range')) document.getElementById('ds_hist_range').value = 'all';
  quickIoMode('ledger', 'ALL');
}

function getFilteredIoRows() {
  const q = (document.getElementById('ds_hist_q')?.value || '').trim().toLowerCase();
  const typeF = document.getElementById('ds_hist_type')?.value || 'ALL';
  const staffF = document.getElementById('ds_hist_staff')?.value || '';
  const drugF = document.getElementById('ds_hist_drug')?.value || '';
  const rangeF = document.getElementById('ds_hist_range')?.value || 'all';

  const now = new Date();
  const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  const cutoffMs = rangeF === '7d' ? (now.getTime() - 7 * 86400000) : (rangeF === '30d' ? (now.getTime() - 30 * 86400000) : 0);

  return (window._dsHistory || []).filter(x => {
    if (typeF !== 'ALL' && x.loai !== typeF) return false;
    if (staffF && x.nguoi_thuc_hien !== staffF) return false;
    if (drugF && String(x.MaThuoc) !== String(drugF)) return false;
    if (rangeF === 'today' && !String(x.thoi_gian || '').startsWith(todayStr)) return false;
    if (cutoffMs && x.thoi_gian) {
      const tMs = new Date(String(x.thoi_gian).replace(' ', 'T')).getTime();
      if (!isNaN(tMs) && tMs < cutoffMs) return false;
    }
    if (q) {
      const hay = [
        x.ref_id, x.loai, `#${x.MaThuoc}`, x.TenThuoc, x.HamLuong, x.so_lo, x.vi_tri_kho,
        x.nguoi_thuc_hien, x.nguoi_thuc_hien_email, x.nguoi_thuc_hien_sdt,
        x.nha_cung_cap, x.so_hoa_don_nhap, x.ghi_chu,
        x.MaDonThuoc ? `#${x.MaDonThuoc}` : '', x.TenBenhNhan, x.ma_so_kham, x.TenBacSi, x.TenKhoa
      ].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderExportHistory() {
  const thead = document.getElementById('ioTableHead');
  const tbody = document.getElementById('dsHistoryBox');
  if (!thead || !tbody) return;

  if (window._dsIoMode === 'staff') {
    const staff = window._dsIoStaff || [];
    setDsTxt('ioCountSummary', `Thống kê ${staff.length} nhân sự đã tham gia nhập / xuất kho`);
    thead.innerHTML = `<tr class="bg-purple-50 text-purple-950 border-b border-purple-200">
      <th class="p-2.5 text-left">Nhân sự thực hiện (Họ tên / Email / SĐT)</th>
      <th class="p-2.5 text-left w-[96px]">Vai trò</th>
      <th class="p-2.5 text-right w-[86px]">Lượt nhập</th>
      <th class="p-2.5 text-right w-[108px]">Tổng SL nhập</th>
      <th class="p-2.5 text-right w-[132px]">Giá trị nhập</th>
      <th class="p-2.5 text-right w-[124px]">Lượt / SL xuất</th>
      <th class="p-2.5 text-center w-[120px]">Thao tác</th>
    </tr>`;
    tbody.innerHTML = !staff.length
      ? '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có dữ liệu nhân sự nhập xuất kho.</td></tr>'
      : staff.map(st => `
        <tr class="border-b last:border-0 hover:bg-purple-50/30">
          <td class="p-2.5">
            <div class="font-bold text-slate-900">${escDs(st.ten)}</div>
            <div class="text-[10px] text-slate-500">${escDs(st.email || '—')}${st.sdt ? ' • ' + escDs(st.sdt) : ''} • Gần nhất: ${escDs(String(st.lan_cuoi || '—').slice(0, 16))}</div>
          </td>
          <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">${escDs(st.vai_tro || 'duocsi')}</span></td>
          <td class="p-2.5 text-right font-bold text-emerald-700">${Number(st.so_luot_nhap || 0)} lô</td>
          <td class="p-2.5 text-right font-bold text-emerald-700">+${Number(st.sl_nhap || 0).toLocaleString('vi-VN')}</td>
          <td class="p-2.5 text-right font-bold text-slate-800 whitespace-nowrap">${Number(st.tien_nhap || 0).toLocaleString('vi-VN')} đ</td>
          <td class="p-2.5 text-right font-bold text-[#0F4C81]">${Number(st.so_luot_xuat || 0)} lượt / -${Number(st.sl_xuat || 0).toLocaleString('vi-VN')}</td>
          <td class="p-2.5 text-center">
            <button type="button" onclick="filterIoByStaff('${escDs(st.ten).replace(/'/g, "\\'")}')" class="px-2.5 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-[11px]">Xem giao dịch</button>
          </td>
        </tr>`).join('');
    return;
  }

  const rows = getFilteredIoRows();
  setDsTxt('ioCountSummary', `Đang hiển thị ${Math.min(rows.length, 100)} / ${rows.length} giao dịch phù hợp (Tổng: ${(window._dsHistory || []).length})`);

  thead.innerHTML = `<tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
    <th class="p-1.5 text-left w-[108px]">Loại &amp; Thời gian</th>
    <th class="p-1.5 text-left">Thuốc / Hàm lượng</th>
    <th class="p-1.5 text-left w-[124px]">Số lô &amp; HSD</th>
    <th class="p-1.5 text-right w-[88px]">SL &amp; Giá trị</th>
    <th class="p-1.5 text-left w-[126px]">Người nhập / xuất</th>
    <th class="p-1.5 text-left w-[156px]">Đối tác / BN &amp; Chứng từ</th>
    <th class="p-1.5 text-center w-[112px]">Thao tác</th>
  </tr>`;

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có giao dịch nhập/xuất kho nào khớp bộ lọc.</td></tr>';
    return;
  }

  window._dsIoRendered = rows.slice(0, 100);
  tbody.innerHTML = window._dsIoRendered.map((x, idx) => {
    const isNhap = x.loai === 'NHAP';
    const typeBadge = isNhap
      ? `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-extrabold text-[10px]">+ NHẬP KHO</span>`
      : `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-extrabold text-[10px]">- XUẤT FEFO</span>`;
    const partnerHtml = isNhap
      ? `<div class="font-semibold text-slate-800 truncate" title="${escDs(x.nha_cung_cap || 'Chưa ghi NCC')}">NCC: ${escDs(x.nha_cung_cap || 'Chưa ghi')}</div>
         <div class="text-[10px] text-slate-500 truncate">HĐ: ${escDs(x.so_hoa_don_nhap || '—')}${x.ghi_chu ? ' • ' + escDs(x.ghi_chu) : ''}</div>`
      : `<div class="font-semibold text-slate-800 truncate">BN: ${escDs(x.TenBenhNhan || '—')} ${x.MaDonThuoc ? `<span class="text-purple-700 font-bold">#${x.MaDonThuoc}</span>` : ''}</div>
         <div class="text-[10px] text-slate-500 truncate">${x.TenBacSi ? 'BS: ' + escDs(x.TenBacSi) : ''}${x.ma_so_kham ? ' • ' + escDs(x.ma_so_kham) : ''}</div>`;

    return `<tr class="border-b last:border-0 ${isNhap ? 'hover:bg-emerald-50/30' : 'hover:bg-sky-50/30'}">
      <td class="p-2">
        <div class="flex items-center gap-1">${typeBadge}<span class="text-[10px] font-bold text-slate-500">${escDs(x.ref_id)}</span></div>
        <div class="text-[10px] text-slate-500 mt-0.5">${escDs(String(x.thoi_gian || '—').slice(0, 16))}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-900 truncate" title="#${x.MaThuoc} • ${escDs(x.TenThuoc)} ${escDs(x.HamLuong || '')}">
          #${x.MaThuoc} • ${escDs(x.TenThuoc)} <span class="font-normal text-slate-500">${escDs(x.HamLuong || '')}</span>
        </div>
        <div class="text-[10px] text-slate-500">ĐVT: ${escDs(x.DonViTinh || 'Viên')}${x.duoc_bhyt_chi_tra ? ' • <strong class="text-teal-700">BHYT</strong>' : ''}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-[#0F4C81] truncate">${escDs(x.so_lo || '—')}</div>
        <div class="text-[10px] text-slate-500 truncate">HSD: ${escDs(x.ngay_het_han || '—')} • 📍${escDs(x.vi_tri_kho || 'Kho Thường')}</div>
      </td>
      <td class="p-2 text-right">
        <div class="font-extrabold ${isNhap ? 'text-emerald-700' : 'text-[#0F4C81]'}">${isNhap ? '+' : '-'}${Number(x.so_luong || 0).toLocaleString('vi-VN')}</div>
        <div class="text-[10px] text-slate-600 whitespace-nowrap">${Number(x.thanh_tien || 0).toLocaleString('vi-VN')} đ</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-800 truncate" title="${escDs(x.nguoi_thuc_hien)}">${escDs(x.nguoi_thuc_hien || '—')}</div>
        <div class="text-[10px] text-slate-500 truncate">${escDs(x.nguoi_thuc_hien_sdt || x.nguoi_thuc_hien_email || (isNhap ? 'Người nhập kho' : 'Dược sĩ xuất'))}</div>
      </td>
      <td class="p-2">${partnerHtml}</td>
      <td class="p-2 text-center">
        <div class="flex justify-center gap-1">
          <button type="button" onclick="openIoDetail(${idx})" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px]">Chi tiết</button>
          ${isNhap && x.batch_id
            ? `<button type="button" onclick="printImportReceipt(${x.batch_id})" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10px]">In</button>`
            : (x.MaDonThuoc ? `<button type="button" onclick="printDrugLabels(${x.MaDonThuoc})" class="px-2 py-1 rounded bg-teal-600 hover:bg-teal-700 text-white font-bold text-[10px]">Nhãn</button>` : '')}
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openIoDetail(idx) {
  const x = (window._dsIoRendered || [])[idx];
  if (!x) return;
  const isNhap = x.loai === 'NHAP';
  setDsTxt('ioModalTitle', `${isNhap ? 'Phiếu NHẬP KHO' : 'Phiếu XUẤT KHO FEFO'} ${x.ref_id}`);
  setDsTxt('ioModalSub', `Thời gian: ${x.thoi_gian || '—'} • Mã thuốc #${x.MaThuoc} • Lô ${x.so_lo || '—'}`);
  const body = document.getElementById('ioModalBody');
  if (body) {
    body.innerHTML = `
      <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
        <div><span class="text-slate-500">Thuốc:</span> <strong class="text-slate-900">${escDs(x.TenThuoc)} ${escDs(x.HamLuong || '')}</strong></div>
        <div><span class="text-slate-500">ĐVT / BHYT:</span> <strong>${escDs(x.DonViTinh || 'Viên')}</strong> ${x.duoc_bhyt_chi_tra ? '(BHYT)' : '(Dịch vụ)'}</div>
        <div><span class="text-slate-500">Số lô:</span> <strong class="text-[#0F4C81]">${escDs(x.so_lo || '—')}</strong></div>
        <div><span class="text-slate-500">Vị trí lưu kho:</span> <strong>${escDs(x.vi_tri_kho || 'Kho Thường')}</strong></div>
        <div><span class="text-slate-500">NSX / HSD:</span> <strong>${escDs(x.ngay_san_xuat || '—')} → ${escDs(x.ngay_het_han || '—')}</strong></div>
        <div><span class="text-slate-500">Số lượng / Giá trị:</span> <strong class="${isNhap ? 'text-emerald-700' : 'text-[#0F4C81]'}">${isNhap ? '+' : '-'}${Number(x.so_luong || 0)} (${Number(x.thanh_tien || 0).toLocaleString('vi-VN')} đ)</strong></div>
      </div>
      <div class="p-3 rounded-xl border border-sky-200 bg-sky-50/40 space-y-1">
        <div class="font-bold text-[#0F4C81]">Thông tin Người ${isNhap ? 'Nhập kho' : 'Xuất kho'}</div>
        <div>Họ tên: <strong>${escDs(x.nguoi_thuc_hien || '—')}</strong> • Vai trò: <strong class="uppercase">${escDs(x.nguoi_thuc_hien_vai_tro || '—')}</strong></div>
        <div>Email: <strong>${escDs(x.nguoi_thuc_hien_email || '—')}</strong> • SĐT: <strong>${escDs(x.nguoi_thuc_hien_sdt || '—')}</strong></div>
      </div>
      <div class="p-3 rounded-xl border border-slate-200 bg-white space-y-1">
        <div class="font-bold text-slate-800">${isNhap ? 'Chứng từ Nhà cung cấp & Kiểm nhập' : 'Thông tin Đơn thuốc & Bệnh nhân nhận'}</div>
        ${isNhap
          ? `<div>Nhà cung cấp (NCC): <strong>${escDs(x.nha_cung_cap || 'Chưa ghi')}</strong></div>
             <div>Số hóa đơn NCC: <strong>${escDs(x.so_hoa_don_nhap || '—')}</strong> • Tồn còn lại của lô: <strong>${Number(x.so_ton_hien_tai || 0)}</strong></div>
             <div>Ghi chú kiểm nhập: <strong>${escDs(x.ghi_chu || '—')}</strong></div>`
          : `<div>Bệnh nhân: <strong>${escDs(x.TenBenhNhan || '—')}</strong> (${escDs(x.ma_so_kham || 'Chưa có mã sổ')}${x.BHYT ? ' • BHYT: ' + escDs(x.BHYT) : ''})</div>
             <div>Đơn thuốc: <strong>#${x.MaDonThuoc || '—'}</strong> • Bác sĩ kê: <strong>${escDs(x.TenBacSi || '—')}</strong> (${escDs(x.TenKhoa || '—')})</div>
             <div>Nguồn gốc NCC lô xuất: <strong>${escDs(x.nha_cung_cap || '—')}</strong></div>`}
      </div>`;
  }
  document.getElementById('ioDetailModal')?.classList.remove('hidden');
}

function closeIoDetail() {
  document.getElementById('ioDetailModal')?.classList.add('hidden');
}

function printInOutReport() {
  const rows = getFilteredIoRows().slice(0, 120);
  const w = window.open('', '_blank', 'width=940,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>So_Quan_Ly_Nhap_Xuat_Kho_Duoc</title>
  <style>body{font-family:Arial,sans-serif;color:#0f172a;margin:22px;font-size:11.5px;line-height:1.4}
  h1{color:#0F4C81;font-size:16px;margin:0}table{width:100%;border-collapse:collapse;margin-top:10px}
  th,td{border:1px solid #cbd5e1;padding:5px;text-align:left}th{background:#f1f5f9}.num{text-align:right}</style></head><body>
  <h1>SỔ QUẢN LÝ NHẬP – XUẤT KHO DƯỢC (TRUY XUẤT AI NHẬP • AI XUẤT)</h1>
  <div>Ngày in: ${new Date().toLocaleString('vi-VN')} • Số giao dịch hiển thị: <strong>${rows.length}</strong></div>
  <table><thead><tr><th>Mã</th><th>Loại</th><th>Thời gian</th><th>Thuốc</th><th>Số lô / HSD</th><th class="num">SL</th><th class="num">Thành tiền</th><th>Người nhập/xuất</th><th>NCC / Bệnh nhân</th></tr></thead><tbody>
  ${rows.map(x => `<tr><td>${escDs(x.ref_id)}</td><td><strong>${x.loai}</strong></td><td>${escDs(String(x.thoi_gian || '').slice(0, 16))}</td><td>${escDs(x.TenThuoc)}</td><td>${escDs(x.so_lo || '')} (${escDs(x.ngay_het_han || '')})</td><td class="num">${x.loai === 'NHAP' ? '+' : '-'}${x.so_luong}</td><td class="num">${Number(x.thanh_tien || 0).toLocaleString('vi-VN')} đ</td><td>${escDs(x.nguoi_thuc_hien || '')}</td><td>${x.loai === 'NHAP' ? escDs(x.nha_cung_cap || '—') : escDs((x.TenBenhNhan || '—') + (x.MaDonThuoc ? ' (Đơn #' + x.MaDonThuoc + ')' : ''))}</td></tr>`).join('') || '<tr><td colspan="9">Không có dữ liệu</td></tr>'}
  </tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

// ==================== IN NHÃN HƯỚNG DẪN DÙNG THUỐC ====================
async function printDrugLabels(maDon) {
  if (!maDon) return toast('Vui lòng chọn đơn thuốc để in nhãn', false);
  const res = await api(`/duoc/don-thuoc/${maDon}/chi-tiet`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được chi tiết đơn thuốc', false);
  const { hospital: h, prescription: rx, items } = res.data;
  if (!items || items.length === 0) return toast('Đơn thuốc chưa có danh sách thuốc', false);
  const w = window.open('', '_blank', 'width=800,height=850');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Nhan_Thuoc_Don_${rx.MaDonThuoc}</title>
  <style>
    @page { size: A4; margin: 10mm; }
    body { font-family: Arial, sans-serif; color: #111827; font-size: 13px; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .label { border: 1.5px solid #0F4C81; border-radius: 8px; padding: 10px; page-break-inside: avoid; }
    .org { font-size: 10.5px; font-weight: bold; color: #0F4C81; text-transform: uppercase; border-bottom: 1px solid #CBD5E1; padding-bottom: 4px; margin-bottom: 6px; }
    .drug { font-size: 15px; font-weight: bold; color: #0F4C81; margin: 4px 0; }
    .dose { background: #F1F5F9; padding: 6px; border-radius: 6px; font-weight: bold; margin-top: 6px; font-size: 13.5px; }
  </style></head><body>
  <div class="grid">
    ${items.map(it => `
      <div class="label">
        <div class="org">${escDs(h?.name || 'NHÀ THUỐC BỆNH VIỆN MEDICORE')} • ĐƠN #${rx.MaDonThuoc}</div>
        <div><strong>BN:</strong> ${escDs(rx.TenBenhNhan || '')} (${escDs(rx.gioitinh || '-')}, ${escDs(rx.ngaysinh || '-')})</div>
        <div class="drug">${escDs(it.TenThuoc || '')} ${escDs(it.HamLuong || '')}</div>
        <div><strong>Số lượng:</strong> ${it.SoLuong} ${escDs(it.DonViTinh || '')}</div>
        <div class="dose">Cách dùng: ${escDs(it.LieuDung || 'Theo chỉ định của bác sĩ')}</div>
        <div style="font-size:10.5px;color:#475569;margin-top:6px">BS kê: ${escDs(rx.TenBacSi || '-')}${rx.ngay_tai_kham ? ` • Tái khám: ${escDs(String(rx.ngay_tai_kham).slice(0, 10))}` : ''}</div>
      </div>`).join('')}
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

initDashboard();
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) initDashboard();
}, 30000);
function downloadDsCsv(filename, headers, rows) {
  const escCsv = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const lines = [headers.map(escCsv).join(','), ...rows.map(r => r.map(escCsv).join(','))];
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 300);
  toast(`Đã xuất file ${filename} (${rows.length} dòng)`, true);
}

function exportDsBatchesCsv() {
  const rows = window._dsBatches || [];
  if (!rows.length) return toast('Chưa có dữ liệu lô thuốc để xuất', false);
  const fn = `kiem_ke_lo_thuoc_FEFO_${new Date().toISOString().slice(0, 10)}.csv`;
  downloadDsCsv(
    fn,
    ['Mã lô', 'Tên thuốc', 'Hàm lượng', 'ĐVT', 'Hạn sử dụng', 'SL nhập', 'Tồn kho', 'Giá nhập', 'Nhà cung cấp', 'Vị trí kho'],
    rows.map(b => [
      b.so_lo || '', b.TenThuoc || '', b.HamLuong || '', b.DonViTinh || '',
      String(b.ngay_het_han || '').slice(0, 10), b.so_luong_nhap ?? 0, b.so_luong_con ?? 0,
      b.gia_nhap ?? 0, b.nha_cung_cap || '', b.vi_tri_kho || '',
    ])
  );
}

function exportDsHistoryCsv() {
  const rows = window._dsHistory || [];
  if (!rows.length) return toast('Chưa có dữ liệu sổ nhập-xuất để xuất', false);
  const fn = `so_nhap_xuat_kho_duoc_${new Date().toISOString().slice(0, 10)}.csv`;
  downloadDsCsv(
    fn,
    ['Loại GD', 'Thời điểm', 'Tên thuốc', 'Số lô', 'Hạn dùng', 'Số lượng', 'Thành tiền', 'Người thực hiện', 'Bệnh nhân / NCC', 'Ghi chú'],
    rows.map(h => [
      h.loai_giao_dich || h.loai || '', String(h.thoi_diem || h.created_at || '').slice(0, 19),
      h.TenThuoc || '', h.so_lo || '', String(h.ngay_het_han || '').slice(0, 10),
      h.so_luong ?? 0, h.thanh_tien ?? 0, h.nguoi_thuc_hien || '',
      h.ten_benh_nhan || h.nha_cung_cap || '', h.ghi_chu || '',
    ])
  );
}
</script>
@endsection
