@extends('portal.layout')
@section('title', 'Thu ngân - Bệnh viện MediCore')
@section('role_label', 'Thu ngân & Kế toán')
@section('page_title', 'Trang Thu ngân: Thanh toán · BHYT · Xuất XML Quyết toán')

@section('content')
<section id="sec-dashboard" class="role-panel space-y-5 text-xs">
  <!-- Hero Banner -->
  <div class="bg-gradient-to-r from-[#059669] via-[#0D9488] to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">Dashboard Thu ngân, Viện phí &amp; BHYT • Đồng bộ Realtime</div>
      <h2 class="text-lg sm:text-xl font-extrabold mt-0.5">Tổng quan Doanh thu, Két tiền &amp; Quyết toán Viện phí</h2>
      <p class="text-xs text-white/90 mt-1">Theo dõi đầy đủ hóa đơn chờ thu, cơ cấu tiền mặt / chuyển khoản / VNPay, quỹ BHYT chi trả, tạm ứng nội trú và duyệt chi bảng lương.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-tn-invoices')" class="px-3.5 py-2 rounded-xl bg-white text-[#059669] text-xs font-extrabold hover:bg-slate-100 shadow-xs">Thu tiền Ngoại trú (<span id="tn_btn_unpaid">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-tn-inpatient')" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Nội trú &amp; Tạm ứng</button>
      <button type="button" onclick="printCashierShiftReport()" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">🖨️ Chốt ca &amp; In PDF</button>
    </div>
  </div>

  <!-- 6 thẻ KPI Tổng quan (bấm chuyển nhanh tới từng phân hệ) -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
    <button type="button" onclick="navRoleSection('sec-tn-invoices')" class="text-left bg-white p-3.5 rounded-2xl border border-amber-200 hover:border-amber-400 shadow-xs transition">
      <div class="text-[11px] text-amber-800 font-semibold">Hóa đơn chờ thu</div>
      <div id="tn_kpi_unpaid" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
      <div id="tn_kpi_unpaid_amt" class="text-[11px] font-bold text-slate-600 mt-0.5 truncate">0 đ</div>
    </button>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">Thực thu hôm nay</div>
      <div id="tn_kpi_rev" class="text-lg font-extrabold text-emerald-700 mt-1 truncate">0 đ</div>
      <div class="text-[11px] text-slate-500 mt-0.5">Đã thu: <strong id="tn_kpi_paid" class="text-emerald-700">0</strong> HĐ hôm nay</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-sky-200 shadow-xs">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Tổng doanh thu lũy kế</div>
      <div id="tn_kpi_all_rev" class="text-base xl:text-lg font-extrabold text-[#0F4C81] mt-1 whitespace-nowrap">0 đ</div>
      <div class="text-[11px] text-slate-500 mt-0.5">Tổng: <strong id="tn_kpi_all_paid" class="text-[#0F4C81]">0</strong> HĐ đã thu</div>
    </div>
    <button type="button" onclick="navRoleSection('sec-tn-bhyt')" class="text-left bg-white p-3.5 rounded-2xl border border-teal-200 hover:border-teal-400 shadow-xs transition">
      <div class="text-[11px] text-teal-800 font-semibold">Quỹ BHYT chi trả</div>
      <div id="tn_kpi_bhyt" class="text-lg font-extrabold text-teal-700 mt-1 truncate">0 đ</div>
      <div class="text-[11px] text-slate-500 mt-0.5">Chờ áp: <strong id="tn_kpi_bhyt_pend">0 đ</strong></div>
    </button>
    <button type="button" onclick="navRoleSection('sec-tn-inpatient')" class="text-left bg-white p-3.5 rounded-2xl border border-indigo-200 hover:border-indigo-400 shadow-xs transition">
      <div class="text-[11px] text-indigo-800 font-semibold">Nội trú &amp; Tạm ứng</div>
      <div id="tn_kpi_inp_cnt" class="text-2xl font-extrabold text-indigo-700 mt-1">0</div>
      <div class="text-[11px] text-slate-500 mt-0.5 truncate">Tạm ứng: <strong id="tn_kpi_adv_amt">0 đ</strong></div>
    </button>
    <button type="button" onclick="navRoleSection('sec-tn-payroll')" class="text-left bg-white p-3.5 rounded-2xl border border-purple-200 hover:border-purple-400 shadow-xs transition">
      <div class="text-[11px] text-purple-800 font-semibold">Lương chờ duyệt chi</div>
      <div id="tn_kpi_payroll" class="text-2xl font-extrabold text-purple-700 mt-1">0</div>
      <div class="text-[11px] text-slate-500 mt-0.5">Kế toán Checker duyệt</div>
    </button>
  </div>

  <!-- Khối giữa: Đối chiếu Két tiền & Phương thức thanh toán + Hóa đơn chờ thu khẩn -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Trái: Đối chiếu phương thức thanh toán -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3.5 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
        <div>
          <h3 class="font-extrabold text-sm text-[#0F4C81]">Đối chiếu Két tiền &amp; Phương thức thu</h3>
          <p class="text-[11px] text-slate-500">Phân tách Tiền mặt, Chuyển khoản, VNPay để chốt ca chính xác.</p>
        </div>
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-[11px] font-bold">
          <button type="button" id="tnPmBtn_today" onclick="switchDashPmScope('today')" class="px-2.5 py-1 rounded-md text-slate-600">Hôm nay</button>
          <button type="button" id="tnPmBtn_all" onclick="switchDashPmScope('all')" class="px-2.5 py-1 rounded-md bg-white text-[#0F4C81] shadow-xs">Toàn hệ thống</button>
        </div>
      </div>

      <div id="tnPmBreakdownBox" class="space-y-3">
        <div class="text-slate-400 text-center py-4">Đang tải cơ cấu doanh thu...</div>
      </div>

      <div class="pt-2 border-t border-slate-100 flex flex-wrap gap-2">
        <button type="button" onclick="printCashierShiftReport()" class="flex-1 px-3 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-center">🖨️ Chốt ca &amp; In Biên bản PDF</button>
        <button type="button" onclick="navRoleSection('sec-tn-xml')" class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Xuất XML BHYT</button>
      </div>
    </div>

    <!-- Phải: Hàng chờ Hóa đơn chưa thu (Thao tác thu nhanh) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
        <div>
          <h3 class="font-extrabold text-sm text-amber-800">Hóa đơn Chờ thu khẩn (Thao tác nhanh)</h3>
          <p class="text-[11px] text-slate-500">Áp BHYT, in biên lai hoặc thu tiền trực tiếp ngay trên Dashboard.</p>
        </div>
        <button type="button" onclick="navRoleSection('sec-tn-invoices')" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-bold">Xem tất cả →</button>
      </div>
      <div id="dashPendingInvBox" class="space-y-2 max-h-[300px] overflow-y-auto pr-1">Đang tải hóa đơn chờ thu...</div>
    </div>
  </div>

  <!-- Khối dưới: Lịch sử Giao dịch thu tiền gần đây (đầy đủ trường + tìm kiếm + lọc) -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div>
        <h3 class="font-extrabold text-sm text-slate-800">Giao dịch Thu tiền Gần đây &amp; In lại Biên lai</h3>
        <p class="text-[11px] text-slate-500">Tra cứu nhanh theo mã hóa đơn, tên bệnh nhân, số thẻ BHYT hoặc phương thức thanh toán.</p>
      </div>
      <button type="button" onclick="init()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Làm mới dữ liệu</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 lg:col-span-5">
        <input id="tn_dash_q" oninput="renderDashRecentTransactions()" placeholder="🔍 Tìm mã hóa đơn #..., tên bệnh nhân, mã BHYT..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="lg:col-span-3">
        <select id="tn_dash_pm" onchange="renderDashRecentTransactions()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả phương thức</option>
          <option value="tien_mat">Tiền mặt</option>
          <option value="chuyen_khoan">Chuyển khoản</option>
          <option value="vnpay">PayOS / VNPay QR</option>
        </select>
      </div>
      <div class="lg:col-span-3">
        <select id="tn_dash_type" onchange="renderDashRecentTransactions()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả loại giao dịch</option>
          <option value="thanh_toan">Thanh toán viện phí</option>
          <option value="tam_ung">Tạm ứng nội trú</option>
          <option value="dat_coc">Đặt cọc khám</option>
        </select>
      </div>
      <div class="sm:col-span-2 lg:col-span-1">
        <button type="button" onclick="document.getElementById('tn_dash_q').value=''; document.getElementById('tn_dash_pm').value='all'; document.getElementById('tn_dash_type').value='all'; renderDashRecentTransactions();" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[740px]">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[110px]">Mã GD / HĐ</th>
              <th class="p-2 text-left w-[132px]">Thời điểm</th>
              <th class="p-2 text-left min-w-[180px]">Bệnh nhân &amp; BHYT</th>
              <th class="p-2 text-left w-[116px]">Loại giao dịch</th>
              <th class="p-2 text-left w-[116px]">Phương thức</th>
              <th class="p-2 text-right w-[116px]">Số tiền thu</th>
              <th class="p-2 text-center w-[108px]">Biên lai</th>
            </tr>
          </thead>
          <tbody id="recentPaidInvBox">
            <tr><td colspan="7" class="p-5 text-center text-slate-400">Đang tải giao dịch...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

  <!-- ==================== 1. HÓA ĐƠN CHƯA THANH TOÁN (QUẦY THU NGOẠI TRÚ — TÔNG XANH NGỌC) ==================== -->
  <section id="sec-tn-invoices" class="role-panel hidden bg-white rounded-2xl border border-emerald-200 p-4 sm:p-5 space-y-4 text-xs">
    <div class="rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider">💳 Quầy Thu Ngoại trú • Xử lý hàng chờ nhanh</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-1">1. Hóa đơn Chưa thanh toán (Khám, CLS, Thuốc Ngoại trú &amp; Đặt cọc)</h2>
        <p class="text-[11px] text-white/90 mt-0.5">Kiểm tra RULE-08 (BS ký hồ sơ), tính tiền thừa và đồng bộ tức thì sang Nhà thuốc (Dược sĩ FEFO) &amp; App Bệnh nhân.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="navRoleSection('sec-tn-bhyt')" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-bold">Kiểm tra thẻ BHYT</button>
        <button type="button" onclick="init()" class="px-3.5 py-1.5 rounded-xl bg-white text-emerald-700 hover:bg-emerald-50 font-extrabold">Làm mới</button>
      </div>
    </div>

    <!-- 4 thẻ KPI tóm tắt bấm lọc 1 chạm -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
      <button type="button" onclick="quickFilterUnpaid('all')" class="text-left p-3 rounded-xl border border-amber-200 bg-amber-50/50 hover:bg-amber-50 transition">
        <div class="text-[11px] text-amber-900 font-semibold">Tổng hóa đơn chờ thu</div>
        <div class="text-lg font-extrabold text-amber-700" id="invKpiTotal">0</div>
        <div class="text-[10px] text-amber-800">Phải thu: <strong id="invKpiTotalAmt">0 đ</strong></div>
      </button>
      <button type="button" onclick="quickFilterUnpaid('ready')" class="text-left p-3 rounded-xl border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50 transition">
        <div class="text-[11px] text-emerald-900 font-semibold">Sẵn sàng thu ngay</div>
        <div class="text-lg font-extrabold text-emerald-700" id="invKpiReady">0</div>
        <div class="text-[10px] text-emerald-800">Đủ điều kiện RULE-08 / Đặt cọc</div>
      </button>
      <button type="button" onclick="quickFilterUnpaid('wait_sign')" class="text-left p-3 rounded-xl border border-rose-200 bg-rose-50/50 hover:bg-rose-50 transition">
        <div class="text-[11px] text-rose-800 font-semibold">Chờ BS ký hồ sơ (RULE-08)</div>
        <div class="text-lg font-extrabold text-rose-700" id="invKpiWaitSign">0</div>
        <div class="text-[10px] text-rose-700">Cần BS ký kết luận trước khi thu</div>
      </button>
      <button type="button" onclick="quickFilterUnpaid('has_bhyt')" class="text-left p-3 rounded-xl border border-teal-200 bg-teal-50/50 hover:bg-teal-50 transition">
        <div class="text-[11px] text-teal-900 font-semibold">Có thẻ / Đã áp BHYT</div>
        <div class="text-lg font-extrabold text-teal-700" id="invKpiBhytCnt">0</div>
        <div class="text-[10px] text-teal-800">Quỹ BHYT giảm: <strong id="invKpiBhytAmt">0 đ</strong></div>
      </button>
    </div>

    <!-- Thanh tìm kiếm & bộ lọc chọn nhanh -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-12 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 md:col-span-3 xl:col-span-4">
        <input id="tn_inv_q" oninput="renderUnpaidInvoicesTable()" placeholder="🔍 Tìm mã HĐ #..., tên BN, SĐT, mã sổ khám, BHYT, bác sĩ..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <select id="tn_inv_loai" onchange="renderUnpaidInvoicesTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả loại HĐ</option>
          <option value="ngoai_tru">Khám &amp; Thuốc Ngoại trú</option>
          <option value="dat_coc">Đặt cọc lịch khám</option>
          <option value="noi_tru">Viện phí Nội trú</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="tn_inv_bhyt" onchange="renderUnpaidInvoicesTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả BHYT</option>
          <option value="has_card">Có thẻ BHYT</option>
          <option value="applied">Đã áp giảm BHYT</option>
          <option value="service">Thu phí dịch vụ</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="tn_inv_sign" onchange="renderUnpaidInvoicesTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả trạng thái ký</option>
          <option value="ready">✓ Sẵn sàng thu ngay</option>
          <option value="wait_sign">⏳ Chờ BS ký (RULE-08)</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <select id="tn_inv_sort" onchange="renderUnpaidInvoicesTable()" title="Sắp xếp" class="w-full px-1.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="newest">Mới nhất</option>
          <option value="amount">Tiền ↓</option>
          <option value="oldest">Chờ lâu</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetUnpaidFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
      </div>
    </div>

    <!-- Bảng 7 cột đầy đủ trường (responsive overflow-x-auto) -->
    <div class="border border-slate-200 rounded-2xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[840px]">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[124px]">Mã HĐ &amp; Loại</th>
              <th class="p-2 text-left min-w-[185px]">Bệnh nhân / SĐT / BHYT</th>
              <th class="p-2 text-left w-[170px]">Bác sĩ / Khoa &amp; Chẩn đoán</th>
              <th class="p-2 text-left w-[155px]">Luồng nghiệp vụ</th>
              <th class="p-2 text-right w-[112px]">Tổng / BHYT</th>
              <th class="p-2 text-right w-[110px]">BN phải trả</th>
              <th class="p-2 text-center w-[156px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="invBox">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải hóa đơn chưa thanh toán...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="bg-slate-50 border-t border-slate-200 px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-slate-600">
        <span id="invCountSummary">Đang hiển thị 0 hóa đơn chờ thu</span>
        <span>Luồng chuẩn: <strong>BS ký hồ sơ (RULE-08) → Thu ngân chốt thu → Dược phát thuốc FEFO → BN nhận thông báo</strong></span>
      </div>
    </div>
  </section>

  <!-- Modal Thu tiền, Xem chi tiết khoản thu & Tính tiền thừa (dùng chung cho Dashboard & Tab Hóa đơn chưa thu) -->
  <div id="cashierPayModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-3 sm:p-4">
      <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden text-xs">
        <div class="px-5 py-3.5 bg-gradient-to-r from-[#059669] to-[#0F4C81] text-white flex items-start justify-between gap-2">
          <div>
            <h3 class="font-extrabold text-base" id="cpmTitle">Thu tiền Hóa đơn</h3>
            <p class="text-[11px] text-white/85 mt-0.5" id="cpmSub">—</p>
          </div>
          <button type="button" onclick="closeCashierPayModal()" class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold">✕</button>
        </div>

        <div class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1">
          <!-- Thông tin BN & Luồng liên khoa -->
          <div id="cpmPatientMeta" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px]"></div>

          <!-- Bảng kê chi tiết dịch vụ / CLS / Thuốc -->
          <div class="space-y-1.5">
            <div class="font-bold text-slate-700">Chi tiết các hạng mục thu trong hóa đơn</div>
            <div class="border border-slate-200 rounded-xl overflow-hidden">
              <table class="w-full border-collapse text-[11px]">
                <thead>
                  <tr class="bg-slate-100 text-slate-700 border-b">
                    <th class="p-2 text-left">Nội dung dịch vụ / Thuốc</th>
                    <th class="p-2 text-center w-12">SL</th>
                    <th class="p-2 text-right w-24">Đơn giá</th>
                    <th class="p-2 text-right w-28">Thành tiền</th>
                  </tr>
                </thead>
                <tbody id="cpmItemsTbody">
                  <tr><td colspan="4" class="p-3 text-center text-slate-400">Đang tải chi tiết...</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Tổng hợp tài chính -->
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-xl bg-sky-50/70 border border-sky-200">
            <div><div class="text-[10px] text-slate-500">Tiền khám</div><div id="cpmTienKham" class="font-bold text-slate-800 text-xs">0 đ</div></div>
            <div><div class="text-[10px] text-slate-500">Tiền thuốc</div><div id="cpmTienThuoc" class="font-bold text-slate-800 text-xs">0 đ</div></div>
            <div><div class="text-[10px] text-slate-500">Phát sinh / CLS</div><div id="cpmTienPhatSinh" class="font-bold text-slate-800 text-xs">0 đ</div></div>
            <div><div class="text-[10px] text-amber-700">Đã đặt cọc</div><div id="cpmDaCoc" class="font-extrabold text-amber-700 text-sm">- 0 đ</div></div>
            <div><div class="text-[10px] text-teal-700">Quỹ BHYT chi trả</div><div id="cpmBhyt" class="font-extrabold text-teal-700 text-sm">- 0 đ</div></div>
            <div><div class="text-[10px] text-[#0F4C81] font-bold">Tổng: <span id="cpmTong">0 đ</span> • Phải thu</div><div id="cpmMustPay" class="font-extrabold text-rose-700 text-base">0 đ</div></div>
          </div>

          <!-- Chọn phương thức thanh toán 1 chạm -->
          <div class="space-y-2">
            <label class="block font-bold text-slate-700">Chọn phương thức thanh toán</label>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" id="cpmPm_tien_mat" onclick="selectCashierPayMethod('tien_mat')" class="p-2.5 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-emerald-900 font-bold text-center">💵 Tiền mặt</button>
              <button type="button" id="cpmPm_chuyen_khoan" onclick="selectCashierPayMethod('chuyen_khoan')" class="p-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-center">🏦 Chuyển khoản</button>
              <button type="button" id="cpmPm_vnpay" onclick="selectCashierPayMethod('vnpay')" class="p-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-center">📱 VNPay / QR</button>
            </div>
          </div>

          <!-- Bộ tính tiền thừa (chỉ hiện khi chọn Tiền mặt) -->
          <div id="cpmCashCalcBox" class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-bold text-emerald-900">Tiền khách đưa &amp; Tính tiền thừa trả khách</span>
              <div class="flex flex-wrap gap-1">
                <button type="button" onclick="setCashGiven('exact')" class="px-2 py-0.5 rounded bg-emerald-600 text-white font-bold text-[10px]">Đủ tiền</button>
                <button type="button" onclick="setCashGiven(100000)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 text-emerald-800 font-bold text-[10px]">100k</button>
                <button type="button" onclick="setCashGiven(200000)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 text-emerald-800 font-bold text-[10px]">200k</button>
                <button type="button" onclick="setCashGiven(500000)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 text-emerald-800 font-bold text-[10px]">500k</button>
                <button type="button" onclick="setCashGiven(1000000)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 text-emerald-800 font-bold text-[10px]">1tr</button>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-center">
              <div>
                <label class="block text-[10px] text-slate-500 mb-0.5">Tiền khách đưa (đ)</label>
                <input id="cpmCashGiven" type="number" min="0" step="1000" oninput="updateCashChange()" class="w-full px-3 py-1.5 rounded-lg border border-emerald-300 bg-white font-bold text-slate-900">
              </div>
              <div class="p-2 rounded-lg bg-white border border-emerald-200">
                <div class="text-[10px] text-slate-500">Tiền thừa trả lại khách</div>
                <div id="cpmCashChange" class="text-base font-extrabold text-emerald-700">0 đ</div>
              </div>
            </div>
          </div>

          <div id="cpmRule08Warn" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 font-semibold">
            ⚠️ Hồ sơ bệnh án của lịch khám này <strong>chưa được Bác sĩ ký (RULE-08)</strong>. Vui lòng nhắc Bác sĩ ký kết luận trước khi chốt thu tiền.
          </div>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div class="flex gap-2">
            <button type="button" onclick="closeCashierPayModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Đóng</button>
            <button type="button" id="cpmBtnPrint" onclick="if(window._cpmInv) printInvoicePdf(window._cpmInv.MaHoaDon)" class="px-3.5 py-2 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 text-[#0F4C81] font-bold">🖨️ In Biên lai</button>
          </div>
          <button type="button" id="cpmBtnConfirm" onclick="confirmCashierPay()" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold shadow-sm">✓ Xác nhận Thu tiền &amp; Đồng bộ</button>
        </div>
      </div>
    </div>
  <!-- ==================== 2. TẠM ỨNG & QUYẾT TOÁN VIỆN PHÍ NỘI TRÚ (TÔNG CHÀM INDIGO — THẺ GIƯỜNG BỆNH TRỰC QUAN) ==================== -->
  <section id="sec-tn-inpatient" class="role-panel hidden bg-white rounded-2xl border border-indigo-200 p-4 sm:p-5 space-y-4 text-xs">
    <!-- Banner Chàm phân biệt hoàn toàn với Quầy Ngoại trú -->
    <div class="rounded-2xl bg-gradient-to-r from-[#1e3a8a] via-indigo-700 to-purple-700 text-white p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider">🏥 Quầy Viện phí Nội trú • Theo Khu &amp; Giường bệnh</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-1">2. Tạm ứng &amp; Quyết toán Nội trú (Giường + CLS + Thuốc FEFO)</h2>
        <p class="text-[11px] text-white/90 mt-0.5">Theo dõi tiến độ tạm ứng từng bệnh nhân nằm viện, thu tạm ứng nhiều đợt và chốt quyết toán ra viện đồng bộ Y tá Khu giải phóng giường.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="px-3 py-1.5 rounded-xl bg-white/15 border border-white/25 text-right">
          <div class="text-[10px] text-white/80">Tổng tạm ứng đã thu</div>
          <div class="font-extrabold text-sm" id="inpKpiTotalAdv">0 đ</div>
        </div>
        <div class="px-3 py-1.5 rounded-xl bg-amber-400/20 border border-amber-300/40 text-right">
          <div class="text-[10px] text-amber-100">Tổng thiếu tạm ứng</div>
          <div class="font-extrabold text-sm text-amber-200" id="inpKpiNeedMoreAmt">0 đ</div>
        </div>
        <button type="button" onclick="loadInpatientBilling()" class="px-3.5 py-2 rounded-xl bg-white text-indigo-800 hover:bg-indigo-50 font-extrabold">Làm mới</button>
      </div>
    </div>

    <!-- Thanh Tab trạng thái dạng viên thuốc (khác hẳn 4 thẻ KPI của Ngoại trú) -->
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100 pb-3">
      <div class="flex flex-wrap gap-1.5">
        <button type="button" id="inpPill_all" onclick="setInpPillFilter('all')" class="px-3 py-1.5 rounded-full bg-indigo-700 text-white font-bold">Tất cả hồ sơ (<span id="inpKpiTotal">0</span>)</button>
        <button type="button" id="inpPill_cho_quyet_toan" onclick="setInpPillFilter('cho_quyet_toan')" class="px-3 py-1.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 font-bold">⏳ Chờ quyết toán ra viện (<span id="inpKpiWaitSettle">0</span>)</button>
        <button type="button" id="inpPill_dang_dieu_tri" onclick="setInpPillFilter('dang_dieu_tri')" class="px-3 py-1.5 rounded-full bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold">🛏️ Đang nằm viện (<span id="inpKpiActive">0</span>)</button>
        <button type="button" id="inpPill_need_more" onclick="setInpPillFilter('need_more')" class="px-3 py-1.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-bold">⚠️ Thiếu tạm ứng (<span id="inpKpiNeedMoreCnt">0</span>)</button>
        <button type="button" id="inpPill_settled" onclick="setInpPillFilter('settled')" class="px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold">✓ Đã quyết toán (<span id="inpKpiSettled">0</span>)</button>
      </div>
      <div class="text-[11px] text-slate-500">Tổng chi phí tạm tính: <strong id="inpKpiTotalCost" class="text-indigo-800">0 đ</strong></div>
    </div>

    <!-- Thanh lọc nhanh theo Khu điều trị & Tìm kiếm -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 bg-indigo-50/40 p-2.5 rounded-xl border border-indigo-100">
      <div class="sm:col-span-2 lg:col-span-5">
        <input id="tn_inp_q" oninput="renderInpatientBillingTable()" placeholder="🔍 Tìm mã NV #..., tên BN, SĐT, mã sổ khám, thẻ BHYT, phòng, giường, BS..." class="w-full px-3 py-1.5 rounded-lg border border-indigo-200 bg-white">
      </div>
      <div class="lg:col-span-3">
        <select id="tn_inp_zone" onchange="renderInpatientBillingTable()" class="w-full px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-white font-medium">
          <option value="">Tất cả Khu điều trị</option>
        </select>
      </div>
      <div class="lg:col-span-3">
        <select id="tn_inp_sort" onchange="renderInpatientBillingTable()" class="w-full px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-white font-medium">
          <option value="priority">Sắp xếp: Ưu tiên chờ quyết toán</option>
          <option value="deficit">Sắp xếp: Thiếu tạm ứng nhiều nhất</option>
          <option value="newest">Sắp xếp: Mới nhập viện nhất</option>
        </select>
      </div>
      <div class="sm:col-span-2 lg:col-span-1">
        <button type="button" onclick="resetInpatientFilters()" class="w-full px-2 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-800 font-semibold whitespace-nowrap">Xóa lọc</button>
      </div>
    </div>

    <!-- Lưới Thẻ Hồ sơ Giường bệnh 2 cột (khác biệt hoàn toàn với Bảng Ngoại trú) -->
    <div id="inpatientBillingBox" class="grid grid-cols-1 xl:grid-cols-2 gap-3.5">
      <div class="col-span-full p-6 text-center text-slate-400">Đang tải hồ sơ viện phí nội trú...</div>
    </div>

    <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-indigo-900">
      <span id="inpCountSummary">Đang hiển thị 0 hồ sơ nội trú</span>
      <span>Luồng nội trú: <strong>Nhập viện → Tạm ứng theo đợt → BS cho ra viện → Thu ngân quyết toán → Y tá Khu vệ sinh giường</strong></span>
    </div>
  </section>

  <!-- Modal Chi tiết Bảng kê, Thu Tạm ứng & Quyết toán Nội trú -->
  <div id="inpatientBillingModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden text-xs">
      <div class="px-5 py-3.5 bg-gradient-to-r from-[#0F4C81] to-[#0D9488] text-white flex items-start justify-between gap-2">
        <div>
          <h3 class="font-extrabold text-base" id="ibmTitle">Hồ sơ Viện phí Nội trú</h3>
          <p class="text-[11px] text-white/85 mt-0.5" id="ibmSub">—</p>
        </div>
        <button type="button" onclick="closeInpatientModal()" class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold">✕</button>
      </div>

      <div class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1">
        <!-- Thông tin hồ sơ & Luồng liên khoa -->
        <div id="ibmMeta" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px]"></div>

        <!-- Bảng kê chi tiết chi phí (Giường từng chặng + CLS + Thuốc nội trú FEFO) -->
        <div class="space-y-1.5">
          <div class="flex items-center justify-between">
            <span class="font-bold text-slate-700">Bảng kê chi tiết chi phí (Tiền giường + CLS + Thuốc nội trú FEFO)</span>
            <span id="ibmCostSplit" class="text-[10px] text-slate-500"></span>
          </div>
          <div class="border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto">
            <table class="w-full border-collapse text-[11px]">
              <thead>
                <tr class="bg-slate-100 text-slate-700 border-b">
                  <th class="p-2 text-left">Hạng mục chi phí</th>
                  <th class="p-2 text-center w-20">Phân loại</th>
                  <th class="p-2 text-center w-12">SL</th>
                  <th class="p-2 text-right w-24">Đơn giá</th>
                  <th class="p-2 text-right w-28">Thành tiền</th>
                </tr>
              </thead>
              <tbody id="ibmCostTbody"></tbody>
            </table>
          </div>
        </div>

        <!-- Lịch sử các đợt đã tạm ứng -->
        <div class="space-y-1.5">
          <div class="font-bold text-slate-700">Lịch sử các đợt đã Tạm ứng (<span id="ibmAdvCnt">0</span> đợt)</div>
          <div id="ibmAdvHistory" class="space-y-1.5"></div>
        </div>

        <!-- Tổng hợp tài chính 4 ô -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-3 rounded-xl bg-sky-50/70 border border-sky-200">
          <div><div class="text-[10px] text-slate-500">Tổng chi phí</div><div id="ibmSumCost" class="font-extrabold text-[#0F4C81] text-sm">0 đ</div></div>
          <div><div class="text-[10px] text-teal-700">Quỹ BHYT trả</div><div id="ibmSumBhyt" class="font-extrabold text-teal-700 text-sm">- 0 đ</div></div>
          <div><div class="text-[10px] text-emerald-700">Đã tạm ứng</div><div id="ibmSumAdv" class="font-extrabold text-emerald-700 text-sm">0 đ</div></div>
          <div><div class="text-[10px] text-slate-600 font-bold">Chênh lệch</div><div id="ibmSumDiff" class="font-extrabold text-sm">0 đ</div></div>
        </div>

        <!-- Khu vực Thu Tạm ứng & Quyết toán (ẩn nếu đã quyết toán) -->
        <div id="ibmActionArea" class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <!-- A. Thu thêm Tạm ứng -->
          <div class="p-3.5 rounded-xl border border-sky-200 bg-sky-50/30 space-y-2.5">
            <div class="font-extrabold text-[#0F4C81]">A. Thu thêm Tạm ứng Nội trú</div>
            <div class="flex flex-wrap gap-1">
              <button type="button" onclick="setInpAdvAmt(1000000)" class="px-2 py-0.5 rounded bg-white border border-sky-200 text-[#0F4C81] font-bold text-[10px]">1tr</button>
              <button type="button" onclick="setInpAdvAmt(2000000)" class="px-2 py-0.5 rounded bg-white border border-sky-200 text-[#0F4C81] font-bold text-[10px]">2tr</button>
              <button type="button" onclick="setInpAdvAmt(3000000)" class="px-2 py-0.5 rounded bg-white border border-sky-200 text-[#0F4C81] font-bold text-[10px]">3tr</button>
              <button type="button" onclick="setInpAdvAmt(5000000)" class="px-2 py-0.5 rounded bg-white border border-sky-200 text-[#0F4C81] font-bold text-[10px]">5tr</button>
              <button type="button" onclick="setInpAdvAmt('deficit')" class="px-2 py-0.5 rounded bg-[#0F4C81] text-white font-bold text-[10px]">Đúng số thiếu</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block text-[10px] text-slate-500 mb-0.5">Số tiền tạm ứng (đ)</label>
                <input id="ibm_adv_amt" type="number" min="1000" step="100000" value="2000000" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-slate-900">
              </div>
              <div>
                <label class="block text-[10px] text-slate-500 mb-0.5">Phương thức</label>
                <select id="ibm_adv_pm" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
                  <option value="tien_mat">Tiền mặt</option>
                  <option value="chuyen_khoan">Chuyển khoản</option>
                  <option value="payos">PayOS / VietQR</option>
            <option value="vnpay">PayOS / VNPay QR</option>
                </select>
              </div>
            </div>
            <button type="button" onclick="collectAdvanceFromModal()" class="w-full py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">+ Ghi nhận Tạm ứng &amp; In Phiếu</button>
          </div>

          <!-- B. Chốt Quyết toán Ra viện -->
          <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/30 space-y-2.5">
            <div class="font-extrabold text-emerald-800">B. Chốt Quyết toán Viện phí Ra viện</div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block text-[10px] text-slate-500 mb-0.5">Chi phí phát sinh thêm (nếu có)</label>
                <input id="ibm_extra_cost" type="number" min="0" step="10000" value="0" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold">
              </div>
              <div>
                <label class="block text-[10px] text-slate-500 mb-0.5">PTTT thu thêm / hoàn thừa</label>
                <select id="ibm_settle_pm" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
                  <option value="tien_mat">Tiền mặt</option>
                  <option value="chuyen_khoan">Chuyển khoản</option>
                  <option value="payos">PayOS / VietQR</option>
            <option value="vnpay">PayOS / VNPay QR</option>
                </select>
              </div>
            </div>
            <div class="text-[10px] text-emerald-800">Đồng bộ tự động: Chốt hóa đơn + Bù trừ tạm ứng → Chuyển giường sang <strong>Chờ vệ sinh (báo Y tá Khu)</strong> &amp; báo App Bệnh nhân.</div>
            <button type="button" onclick="settleInpatientFromModal()" class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold">✓ Chốt Quyết toán Ra viện</button>
          </div>
        </div>
      </div>

      <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-between items-center gap-2">
        <button type="button" onclick="if(window._ibmRow) printInpatientSettlementPdf(window._ibmRow.MaNhapVien)" class="px-3.5 py-1.5 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 text-[#0F4C81] font-bold">🖨️ In Bảng kê Tạm tính / Quyết toán PDF</button>
        <button type="button" onclick="closeInpatientModal()" class="px-4 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Đóng</button>
      </div>
    </div>
  </div>
  <!-- ==================== 3. KIỂM TRA THẺ BHYT & ÁP DỤNG TUYẾN (TÔNG CYAN / TEAL — CỔNG GIÁM ĐỊNH BHXH) ==================== -->
  <section id="sec-tn-bhyt" class="role-panel hidden bg-white rounded-2xl border border-cyan-200 p-4 sm:p-5 space-y-4 text-xs">
    <!-- Banner Xanh lơ phân biệt rõ với Quầy Ngoại trú & Quầy Nội trú -->
    <div class="rounded-2xl bg-gradient-to-r from-cyan-700 via-teal-600 to-sky-700 text-white p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider">🛡️ Cổng Giám định BHYT • Chuẩn BHXH Việt Nam</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-1">3. Kiểm tra Thẻ BHYT (15 ký tự / QR) &amp; Áp dụng Tuyến KCB</h2>
        <p class="text-[11px] text-white/90 mt-0.5">Giải mã đối tượng, mức hưởng (80% / 95% / 100%), tỉnh cấp thẻ, giấy chuyển tuyến; dự tính giảm trừ trực tiếp, đồng bộ hồ sơ Bệnh nhân &amp; chuyển thu tiền ngay.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="navRoleSection('sec-tn-xml')" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-bold">Xuất XML BHYT</button>
        <button type="button" onclick="init()" class="px-3.5 py-1.5 rounded-xl bg-white text-teal-800 hover:bg-cyan-50 font-extrabold">Làm mới</button>
      </div>
    </div>

    <!-- Bố cục 2 cột đối xứng: Trái = Giám định thẻ & Thẻ BHYT mô phỏng | Phải = Chọn hóa đơn, Tuyến KCB & Dự tính giảm trừ -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
      <!-- Cột Trái (5/12): Kiểm tra & Giải mã thẻ BHYT -->
      <div class="lg:col-span-5 rounded-2xl border border-cyan-200 bg-cyan-50/25 p-4 space-y-3">
        <div class="font-extrabold text-sm text-cyan-900">Bước 1: Nhập / Quét thẻ BHYT để Giám định</div>

        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số thẻ BHYT (15 ký tự) hoặc chuỗi QR (phân tách dấu <code>|</code>)</label>
          <div class="flex gap-2">
            <input id="bhyt_card" value="TE1012024123456" oninput="updateBhytLivePreview()" placeholder="VD: DN4790123456789 hoặc dán chuỗi QR..." class="flex-1 min-w-0 px-3 py-2 rounded-xl border border-cyan-300 bg-white font-bold uppercase tracking-wide text-slate-900">
            <button type="button" onclick="checkBhyt()" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-extrabold whitespace-nowrap">🔍 Giám định</button>
          </div>
          <div class="flex flex-wrap gap-1 mt-1.5 text-[10px]">
            <span class="text-slate-500">Mẫu nhanh:</span>
            <button type="button" onclick="quickTestBhytCard('TE1012024123456')" class="px-1.5 py-0.5 rounded bg-white border border-cyan-200 text-cyan-800 font-semibold hover:bg-cyan-50">TE1 (Trẻ em 100%)</button>
            <button type="button" onclick="quickTestBhytCard('CC1012026000005')" class="px-1.5 py-0.5 rounded bg-white border border-cyan-200 text-cyan-800 font-semibold hover:bg-cyan-50">CC1 (Có công 100%)</button>
            <button type="button" onclick="quickTestBhytCard('HN2792026000014')" class="px-1.5 py-0.5 rounded bg-white border border-cyan-200 text-cyan-800 font-semibold hover:bg-cyan-50">HN2 (Hộ nghèo 100%)</button>
            <button type="button" onclick="quickTestBhytCard('SV4792026000007')" class="px-1.5 py-0.5 rounded bg-white border border-cyan-200 text-cyan-800 font-semibold hover:bg-cyan-50">SV4 (Sinh viên 80%)</button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
          <div class="sm:col-span-1">
            <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Nơi ĐK KCB ban đầu</label>
            <select id="bhyt_noi_dk" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px]">
              <option value="BV MediCore - ĐH TDM (74001)">BV MediCore (74001)</option>
              <option value="BVĐK Tỉnh Bình Dương (74002)">BVĐK Bình Dương</option>
              <option value="BV Chợ Rẫy TP.HCM (79001)">BV Chợ Rẫy TP.HCM</option>
              <option value="TTYT TP. Thủ Dầu Một (74010)">TTYT Thủ Dầu Một</option>
              <option value="">Khác / Chưa ghi</option>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Hiệu lực từ ngày</label>
            <input id="bhyt_from" type="date" value="2026-01-01" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px]">
          </div>
          <div>
            <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">Hạn sử dụng đến</label>
            <input id="bhyt_to" type="date" value="2026-12-31" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px]">
          </div>
        </div>

        <!-- Thẻ BHYT mô phỏng trực quan sau khi giám định -->
        <div id="bhytCardPreview" class="rounded-2xl border-2 border-dashed border-cyan-300 bg-white p-4 text-center text-slate-400">
          Bấm <strong>🔍 Giám định</strong> hoặc chọn một hóa đơn bên phải để giải mã đầy đủ thông tin thẻ BHYT.
        </div>
      </div>

      <!-- Cột Phải (7/12): Chọn Hóa đơn, Tuyến KCB & Dự tính Giảm trừ -->
      <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-4 space-y-3.5">
        <div class="font-extrabold text-sm text-[#0F4C81]">Bước 2: Chọn Hóa đơn, Tuyến KCB &amp; Áp dụng Giảm trừ</div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
          <div class="sm:col-span-8">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Chọn nhanh Hóa đơn chưa thanh toán (không cần nhớ mã)</label>
            <select id="bhyt_hd_select" onchange="onSelectBhytInvoice(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white font-semibold text-slate-800">
              <option value="">-- Chọn hóa đơn cần áp BHYT --</option>
            </select>
          </div>
          <div class="sm:col-span-4">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mã Hóa đơn (#)</label>
            <input id="bhyt_hd" oninput="onBhytHdInputChange()" placeholder="VD: 795" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 font-extrabold text-[#0F4C81]">
          </div>
        </div>

        <!-- Chọn Tuyến KCB (5 mức chuẩn BHXH) -->
        <div class="space-y-1.5">
          <label class="block text-[11px] font-semibold text-slate-600">Chọn Tuyến Khám chữa bệnh (Hệ số hưởng BHYT)</label>
          <select id="bhyt_tuyen" onchange="updateBhytLivePreview()" class="w-full px-3 py-2 rounded-xl border border-cyan-300 bg-cyan-50/30 font-bold text-cyan-950">
            <option value="dung_tuyen">✓ Đúng tuyến / Có giấy chuyển tuyến (Hệ số 1.0 — Hưởng 100% mức thẻ)</option>
            <option value="thong_tuyen_huyen">✓ Thông tuyến huyện toàn quốc (Hệ số 1.0 — Hưởng 100% mức thẻ)</option>
            <option value="trai_tuyen_huyen">⚠️ Trái tuyến tuyến huyện (Hệ số 0.7 — Hưởng 70% mức thẻ)</option>
            <option value="trai_tuyen_tinh">⚠️ Trái tuyến tuyến tỉnh nội trú (Hệ số 0.6 — Hưởng 60% mức thẻ)</option>
            <option value="trai_tuyen_tw">⚠️ Trái tuyến tuyến Trung ương (Hệ số 0.4 — Hưởng 40% mức thẻ)</option>
          </select>
        </div>

        <!-- Bảng Dự tính Giảm trừ trực tiếp trước khi bấm Áp dụng -->
        <div id="bhytCalcPreviewBox" class="p-3.5 rounded-2xl bg-gradient-to-br from-cyan-50/70 to-sky-50/70 border border-cyan-200 space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <span class="font-bold text-cyan-900">Dự tính Giảm trừ BHYT trên Hóa đơn</span>
            <span id="bhytPreviewRate" class="px-2 py-0.5 rounded-full bg-teal-600 text-white font-extrabold text-[10px]">Mức hưởng: —%</span>
          </div>
          <div class="grid grid-cols-3 gap-2">
            <div class="p-2.5 rounded-xl bg-white border border-cyan-100">
              <div class="text-[10px] text-slate-500">Tổng chi phí HĐ</div>
              <div id="bhytPrevTong" class="font-extrabold text-slate-800 text-sm mt-0.5">0 đ</div>
            </div>
            <div class="p-2.5 rounded-xl bg-white border border-teal-200">
              <div class="text-[10px] text-teal-700 font-semibold">Dự kiến Quỹ BHYT trả</div>
              <div id="bhytPrevGiam" class="font-extrabold text-teal-700 text-sm mt-0.5">- 0 đ</div>
            </div>
            <div class="p-2.5 rounded-xl bg-white border border-rose-200">
              <div class="text-[10px] text-rose-700 font-semibold">Dự kiến BN phải trả</div>
              <div id="bhytPrevPay" class="font-extrabold text-rose-700 text-sm mt-0.5">0 đ</div>
            </div>
          </div>
          <div id="bhytPrevNote" class="text-[10px] text-slate-500">Chọn hóa đơn và bấm <strong>Áp dụng BHYT</strong> để lưu mức giảm trừ chính xác theo từng mục thuộc danh mục BHYT.</div>
        </div>

        <!-- 2 nút hành động liền mạch -->
        <div class="flex flex-wrap gap-2">
          <button type="button" onclick="applyBhyt()" class="flex-1 min-w-[200px] py-2.5 px-4 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-extrabold shadow-xs">✓ Áp dụng BHYT &amp; Đồng bộ Hóa đơn</button>
          <button type="button" id="btnPayAfterBhyt" onclick="openPayModalFromBhyt()" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold whitespace-nowrap">💳 Thu tiền HĐ này →</button>
        </div>
      </div>
    </div>

    <!-- Danh sách Hóa đơn chưa thu có thẻ BHYT (chọn 1 chạm để giám định & áp tuyến) -->
    <div class="border border-cyan-200 rounded-2xl overflow-hidden">
      <div class="bg-cyan-50/70 px-4 py-2.5 border-b border-cyan-200 flex flex-wrap items-center justify-between gap-2">
        <div class="font-extrabold text-cyan-950">Hóa đơn chưa thanh toán có thẻ BHYT (<span id="bhytQueueCnt">0</span>)</div>
        <span class="text-[11px] text-cyan-800">Bấm <strong>Chọn giám định</strong> để tự nạp Mã HĐ &amp; Số thẻ BHYT lên khung trên</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[740px]">
          <thead>
            <tr class="bg-slate-50 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[90px]">Mã HĐ</th>
              <th class="p-2 text-left min-w-[160px]">Bệnh nhân &amp; SĐT</th>
              <th class="p-2 text-left w-[155px]">Số thẻ BHYT</th>
              <th class="p-2 text-right w-[105px]">Tổng phí</th>
              <th class="p-2 text-right w-[115px]">BHYT đã áp</th>
              <th class="p-2 text-right w-[105px]">BN phải trả</th>
              <th class="p-2 text-center w-[125px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="bhytUnpaidListBox">
            <tr><td colspan="7" class="p-5 text-center text-slate-400">Đang tải danh sách hóa đơn BHYT...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
  <!-- ==================== 4. XUẤT XML QUYẾT TOÁN BHYT HÀNG THÁNG (TÔNG SLATE / NAVY — CHUẨN CỔNG BHXH 4210) ==================== -->
  <section id="sec-tn-xml" class="role-panel hidden bg-white rounded-2xl border border-slate-300 p-4 sm:p-5 space-y-4 text-xs">
    <!-- Banner Đá phiến / Xanh đậm phân biệt rõ với 3 tab trước -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-800 via-[#0F4C81] to-slate-900 text-white p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-400/20 text-amber-200 border border-amber-300/30 text-[10px] font-extrabold uppercase tracking-wider">🏛️ Cổng Quyết toán BHXH • Chuẩn XML 4210 / TT22-BYT</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-1">4. Đối soát &amp; Xuất XML Quyết toán BHYT Hàng tháng</h2>
        <p class="text-[11px] text-white/85 mt-0.5">Kiểm tra hợp lệ thẻ 15 ký tự, mã bệnh ICD-10 (Bác sĩ), tuyến KCB &amp; chi tiết dịch vụ trước khi kết xuất file <code>.xml</code> gửi Cổng giám định BHXH.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="printXmlSettlementReport()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-bold">🖨️ In Bảng kê (A4)</button>
        <button type="button" onclick="downloadXmlFile()" class="px-4 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold shadow-xs">⬇️ Tải file XML (.xml)</button>
      </div>
    </div>

    <!-- Thanh chọn kỳ quyết toán (Chọn nhanh Tháng / Năm / Tuyến, không cần gõ tay) -->
    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-end">
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold text-slate-600 mb-1">Tháng quyết toán</label>
          <select id="xml_month" onchange="loadXmlSettlementPreview()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-slate-800">
            <option value="01">Tháng 01</option><option value="02">Tháng 02</option><option value="03">Tháng 03</option>
            <option value="04">Tháng 04</option><option value="05">Tháng 05</option><option value="06">Tháng 06</option>
            <option value="07">Tháng 07</option><option value="08">Tháng 08</option><option value="09">Tháng 09</option>
            <option value="10">Tháng 10</option><option value="11" selected>Tháng 11</option><option value="12">Tháng 12</option>
          </select>
        </div>
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold text-slate-600 mb-1">Năm</label>
          <select id="xml_year" onchange="loadXmlSettlementPreview()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-bold text-slate-800">
            <option value="2025">2025</option>
            <option value="2026" selected>2026</option>
            <option value="2027">2027</option>
          </select>
        </div>
        <div class="lg:col-span-3">
          <label class="block text-[10px] font-bold text-slate-600 mb-1">Lọc theo Tuyến KCB</label>
          <select id="xml_tuyen" onchange="loadXmlSettlementPreview()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
            <option value="all">Tất cả tuyến KCB</option>
            <option value="dung_tuyen">Đúng tuyến / Thông tuyến</option>
            <option value="trai_tuyen">Trái tuyến (Huyện / Tỉnh / TW)</option>
          </select>
        </div>
        <div class="lg:col-span-3">
          <label class="block text-[10px] font-bold text-slate-600 mb-1">Tìm nhanh trong kỳ</label>
          <input id="xml_q" oninput="renderXmlPreviewTable()" placeholder="🔍 Mã HĐ, tên BN, thẻ BHYT, ICD-10..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div class="sm:col-span-2 lg:col-span-2 flex gap-1.5">
          <button type="button" onclick="loadXmlSettlementPreview()" class="flex-1 px-2.5 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold whitespace-nowrap">🔍 Đối soát</button>
          <button type="button" onclick="exportXml()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold whitespace-nowrap" title="Xem mã XML thô">&lt;/&gt; XML</button>
        </div>
      </div>
      <!-- Chip chọn nhanh các kỳ có dữ liệu BHYT -->
      <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
        <span class="text-slate-500 font-semibold">Kỳ có dữ liệu BHYT:</span>
        <div id="xmlAvailableMonthsBox" class="flex flex-wrap gap-1.5"><span class="text-slate-400">Đang kiểm tra...</span></div>
      </div>
    </div>

    <!-- 4 thẻ KPI tổng hợp kỳ quyết toán -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
      <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70">
        <div class="text-[11px] text-slate-600 font-semibold">Hồ sơ trong kỳ quyết toán</div>
        <div class="text-lg font-extrabold text-slate-900" id="xmlKpiCount">0</div>
        <div class="text-[10px] text-slate-600">Hợp lệ: <strong id="xmlKpiValid" class="text-emerald-700">0</strong> • Cảnh báo: <strong id="xmlKpiWarn" class="text-rose-700">0</strong></div>
      </div>
      <div class="p-3 rounded-xl border border-sky-200 bg-sky-50/50">
        <div class="text-[11px] text-[#0F4C81] font-semibold">Tổng chi phí KCB trong kỳ</div>
        <div class="text-lg font-extrabold text-[#0F4C81]" id="xmlKpiTong">0 đ</div>
        <div class="text-[10px] text-slate-500">100% chi phí hồ sơ BHYT đã thu</div>
      </div>
      <div class="p-3 rounded-xl border border-teal-200 bg-teal-50/60">
        <div class="text-[11px] text-teal-900 font-semibold">Quỹ BHYT đề nghị thanh toán</div>
        <div class="text-lg font-extrabold text-teal-700" id="xmlKpiBhyt">0 đ</div>
        <div class="text-[10px] text-teal-800">Số tiền đề nghị BHXH quyết toán</div>
      </div>
      <div class="p-3 rounded-xl border border-amber-200 bg-amber-50/50">
        <div class="text-[11px] text-amber-900 font-semibold">Bệnh nhân cùng chi trả</div>
        <div class="text-lg font-extrabold text-amber-800" id="xmlKpiBn">0 đ</div>
        <div class="text-[10px] text-amber-800">Đã thu thực tế tại quầy Thu ngân</div>
      </div>
    </div>

    <!-- Bảng Đối soát Hồ sơ BHYT trước khi xuất XML -->
    <div class="border border-slate-200 rounded-2xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[840px]">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[115px]">Mã HĐ &amp; Ngày</th>
              <th class="p-2 text-left min-w-[165px]">Bệnh nhân / Ngày sinh</th>
              <th class="p-2 text-left w-[165px]">Thẻ BHYT &amp; Tuyến KCB</th>
              <th class="p-2 text-left w-[180px]">Khoa / BS &amp; ICD-10</th>
              <th class="p-2 text-right w-[112px]">Tổng phí / BN trả</th>
              <th class="p-2 text-right w-[110px]">Quỹ BHYT đề nghị</th>
              <th class="p-2 text-left w-[145px]">Đối soát BHXH</th>
            </tr>
          </thead>
          <tbody id="xmlPreviewTbody">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải bảng kê đối soát quyết toán BHYT...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="bg-slate-50 border-t border-slate-200 px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-slate-600">
        <span id="xmlCountSummary">Đang hiển thị 0 hồ sơ quyết toán</span>
        <span>Chuẩn kết xuất: <strong>QĐ 4210/QĐ-BYT &amp; TT 22/2023/TT-BYT • Tự ghi AuditLog</strong></span>
      </div>
    </div>

    <!-- Khung xem trước mã XML & Sao chép -->
    <div id="xmlPreviewWrap" class="hidden border border-slate-300 rounded-2xl overflow-hidden">
      <div class="bg-slate-800 text-white px-4 py-2 flex flex-wrap items-center justify-between gap-2">
        <span class="font-bold text-[11px]">Mã nguồn XML Quyết toán (<span id="xmlFileLabel">quyet-toan-bhyt.xml</span>)</span>
        <div class="flex gap-1.5">
          <button type="button" onclick="copyXmlContent()" class="px-2.5 py-1 rounded bg-white/15 hover:bg-white/25 text-white font-bold text-[10px]">📋 Sao chép XML</button>
          <button type="button" onclick="downloadXmlFile()" class="px-2.5 py-1 rounded bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold text-[10px]">⬇️ Tải file .xml</button>
          <button type="button" onclick="document.getElementById('xmlPreviewWrap').classList.add('hidden')" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-white font-bold text-[10px]">✕</button>
        </div>
      </div>
      <pre id="xmlBox" class="p-3.5 bg-slate-900 text-emerald-300 font-mono text-[11px] overflow-x-auto max-h-72 leading-relaxed"></pre>
    </div>
  </section>
  <!-- ==================== 5. KẾ TOÁN LƯƠNG & DUYỆT CHI CHECKER (TÔNG TÍM HOÀNG GIA — MAKER–CHECKER HR) ==================== -->
  <section id="sec-tn-payroll" class="role-panel hidden bg-white rounded-2xl border border-purple-200 p-4 sm:p-5 space-y-4 text-xs">
    <!-- Banner Tím Hoàng gia phân biệt rõ với 4 tab trước -->
    <div class="rounded-2xl bg-gradient-to-r from-purple-800 via-fuchsia-700 to-indigo-800 text-white p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider">💼 Kế toán Tiền lương &amp; Duyệt chi (Checker) • Quy trình Maker–Checker</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-1">5. Kiểm duyệt Bảng lương Nhân sự &amp; Xác nhận Chi trả</h2>
        <p class="text-[11px] text-white/90 mt-0.5">Kiểm tra ngày công, ca trực 24/7, thù lao KPI do HR (Admin) tổng hợp → Duyệt chi / Trả lại HR / Xác nhận chi trả &amp; tự động gửi thông báo phiếu lương tới nhân viên.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="printPayrollSummaryA4()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-bold">🖨️ In Bảng lương (A4)</button>
        <button type="button" onclick="loadCashierPayroll()" class="px-3.5 py-1.5 rounded-xl bg-white text-purple-800 hover:bg-purple-50 font-extrabold">Làm mới</button>
      </div>
    </div>

    <!-- Thanh chọn kỳ lương + chip kỳ có dữ liệu -->
    <div class="p-3 rounded-xl bg-purple-50/40 border border-purple-100 space-y-2">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-bold text-purple-900">Kỳ bảng lương:</span>
          <select id="tn_pay_month" onchange="loadCashierPayroll()" class="px-2.5 py-1.5 rounded-lg border border-purple-200 bg-white font-bold text-slate-800">
            <option value="1">Tháng 1</option><option value="2">Tháng 2</option><option value="3">Tháng 3</option>
            <option value="4">Tháng 4</option><option value="5">Tháng 5</option><option value="6">Tháng 6</option>
            <option value="7">Tháng 7</option><option value="8">Tháng 8</option><option value="9">Tháng 9</option>
            <option value="10">Tháng 10</option><option value="11" selected>Tháng 11</option><option value="12">Tháng 12</option>
          </select>
          <select id="tn_pay_year" onchange="loadCashierPayroll()" class="px-2.5 py-1.5 rounded-lg border border-purple-200 bg-white font-bold text-slate-800">
            <option value="2025">2025</option>
            <option value="2026" selected>2026</option>
            <option value="2027">2027</option>
          </select>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
          <span class="text-slate-500 font-semibold">Kỳ có dữ liệu:</span>
          <div id="tnPayPeriodsBox" class="flex flex-wrap gap-1.5"><span class="text-slate-400">Đang kiểm tra...</span></div>
        </div>
      </div>
    </div>

    <!-- 4 thẻ KPI Quỹ lương (bấm lọc 1 chạm) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
      <button type="button" onclick="quickFilterPayroll('all')" class="text-left p-3 rounded-xl border border-purple-200 bg-purple-50/50 hover:bg-purple-50 transition">
        <div class="text-[11px] text-purple-900 font-semibold">Tổng Quỹ lương tháng</div>
        <div class="text-base sm:text-lg font-extrabold text-purple-800 truncate" id="payKpiTotal">0 đ</div>
        <div class="text-[10px] text-slate-600"><strong id="payKpiStaffCnt">0</strong> nhân sự • KPI: <strong id="payKpiTotalKpi">0 đ</strong></div>
      </button>
      <button type="button" onclick="quickFilterPayroll('cho_ketoan_duyet')" class="text-left p-3 rounded-xl border border-amber-200 bg-amber-50/60 hover:bg-amber-50 transition">
        <div class="text-[11px] text-amber-900 font-semibold">Chờ Kế toán duyệt chi</div>
        <div class="text-lg font-extrabold text-amber-700" id="payKpiPending">0</div>
        <div class="text-[10px] text-amber-800">HR đã chốt gửi sang Checker</div>
      </button>
      <button type="button" onclick="quickFilterPayroll('da_duyet')" class="text-left p-3 rounded-xl border border-sky-200 bg-sky-50/60 hover:bg-sky-50 transition">
        <div class="text-[11px] text-[#0F4C81] font-semibold">Đã duyệt (Chờ chi trả)</div>
        <div class="text-lg font-extrabold text-[#0F4C81]" id="payKpiApproved">0</div>
        <div class="text-[10px] text-sky-800">Sẵn sàng xác nhận chuyển khoản</div>
      </button>
      <button type="button" onclick="quickFilterPayroll('da_chi_tra')" class="text-left p-3 rounded-xl border border-emerald-200 bg-emerald-50/60 hover:bg-emerald-50 transition">
        <div class="text-[11px] text-emerald-900 font-semibold">Đã chi trả hoàn tất</div>
        <div class="text-lg font-extrabold text-emerald-700" id="payKpiPaid">0</div>
        <div class="text-[10px] text-emerald-800">Nháp HR chưa gửi: <strong id="payKpiDraft">0</strong></div>
      </button>
    </div>

    <!-- Thanh tìm kiếm & bộ lọc chọn nhanh -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-12 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 md:col-span-3 xl:col-span-4">
        <input id="tn_pay_q" oninput="renderCashierPayrollTable()" placeholder="🔍 Tìm họ tên nhân viên, email, SĐT, khoa, ghi chú..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-3">
        <select id="tn_pay_role" onchange="renderCashierPayrollTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả vai trò / bộ phận</option>
          <option value="bacsi">Bác sĩ</option>
          <option value="yta">Y tá / Điều dưỡng</option>
          <option value="duocsi">Dược sĩ</option>
          <option value="checkin">Lễ tân &amp; Tiếp nhận</option>
          <option value="ktv_xn">KTV Xét nghiệm</option>
          <option value="ktv_cdha">KTV CĐHA</option>
          <option value="thungan">Thu ngân</option>
          <option value="admin">Quản trị (Admin)</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="tn_pay_status" onchange="renderCashierPayrollTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả trạng thái</option>
          <option value="cho_ketoan_duyet">⏳ Chờ Kế toán duyệt</option>
          <option value="da_duyet">✓ Đã duyệt chi</option>
          <option value="da_chi_tra">✅ Đã chi trả</option>
          <option value="nhap">📝 Nháp HR</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="tn_pay_sort" onchange="renderCashierPayrollTable()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="income">Tổng thu nhập ↓</option>
          <option value="days">Ngày công ↓</option>
          <option value="name">Tên nhân viên A → Z</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetPayrollFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold whitespace-nowrap">Xóa lọc</button>
      </div>
    </div>

    <!-- Bảng 7 cột đầy đủ trường (responsive overflow-x-auto) -->
    <div class="border border-slate-200 rounded-2xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[880px]">
          <thead>
            <tr class="bg-purple-50 text-purple-950 border-b border-purple-200">
              <th class="p-2 text-left min-w-[180px]">Nhân sự &amp; Vai trò</th>
              <th class="p-2 text-left w-[132px]">Công &amp; Ca trực 24/7</th>
              <th class="p-2 text-left w-[112px]">Hiệu suất KPI</th>
              <th class="p-2 text-right w-[135px]">Lương CB &amp; Phụ cấp</th>
              <th class="p-2 text-right w-[138px]">KPI &amp; Tổng thực nhận</th>
              <th class="p-2 text-left w-[134px]">Trạng thái duyệt</th>
              <th class="p-2 text-center w-[150px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="tnPayrollBox">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải bảng lương tháng...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="bg-slate-50 border-t border-slate-200 px-3.5 py-2 flex flex-wrap justify-between items-center text-[11px] text-slate-600">
        <span id="payCountSummary">Đang hiển thị 0 phiếu lương</span>
        <span>Luồng Maker–Checker: <strong>Trưởng khoa duyệt công → Admin HR tổng hợp → Kế toán duyệt chi &amp; chi trả → Nhân viên nhận Phiếu lương</strong></span>
      </div>
    </div>
  </section>

  <!-- Modal Xem chi tiết Phiếu lương cá nhân & In A5 -->
  <div id="payrollDetailModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-purple-200 w-full max-w-lg p-5 space-y-4 text-xs">
      <div class="flex items-start justify-between border-b border-slate-100 pb-3">
        <div>
          <h3 class="font-extrabold text-base text-purple-900" id="pdmTitle">Chi tiết Phiếu lương</h3>
          <p class="text-[11px] text-slate-500 mt-0.5" id="pdmSub">—</p>
        </div>
        <button type="button" onclick="closePayrollModal()" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">✕</button>
      </div>
      <div id="pdmBody" class="space-y-3 text-[11px]"></div>
      <div class="flex flex-wrap justify-between items-center gap-2 pt-2 border-t border-slate-100">
        <button type="button" onclick="if(window._pdmRow) printSinglePayslip(window._pdmRow)" class="px-3.5 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 font-bold">🖨️ In Phiếu lương cá nhân</button>
        <button type="button" onclick="closePayrollModal()" class="px-4 py-1.5 rounded-xl bg-[#0F4C81] text-white font-bold">Đóng</button>
      </div>
    </div>
  </div>

  <!-- MỤC 6: LỊCH SỬ TOÀN BỘ HÓA ĐƠN ĐÃ THU & XUẤT EXCEL (CSV) -->
  <section id="sec-tn-history" class="role-panel hidden bg-white rounded-2xl border border-sky-200 p-4 sm:p-5 shadow-sm space-y-4">
    <div class="bg-gradient-to-r from-[#0F4C81] to-sky-700 rounded-2xl p-4 text-white flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">Đối soát biên lai &amp; Báo cáo kế toán</div>
        <h2 class="font-extrabold text-base sm:text-lg mt-0.5">Lịch sử Hóa đơn đã thu &amp; Xuất Excel (CSV)</h2>
        <p class="text-xs text-white/85">Tra cứu toàn bộ hóa đơn theo ngày, tên bệnh nhân, SĐT, mở chi tiết dòng tiền 1 lần khám hoặc in lại biên lai.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <button type="button" onclick="loadTnHistoryInvoices()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold">Tải lại</button>
        <button type="button" onclick="exportTnHistoryCsv()" class="px-3.5 py-1.5 rounded-xl bg-white text-[#0F4C81] hover:bg-slate-100 font-extrabold">Xuất Excel (CSV)</button>
      </div>
    </div>
    <div class="grid sm:grid-cols-12 gap-2 text-xs p-3 rounded-xl bg-slate-50 border border-slate-200">
      <input id="tn_hist_q" oninput="renderTnHistoryInvoices()" placeholder="Tìm không dấu: tên BN, SĐT, #Mã HĐ..." class="sm:col-span-4 px-3 py-1.5 rounded-xl border bg-white">
      <select id="tn_hist_status" onchange="loadTnHistoryInvoices()" class="sm:col-span-3 px-2.5 py-1.5 rounded-xl border bg-white font-semibold">
        <option value="paid" selected>Đã thanh toán</option>
        <option value="">Tất cả trạng thái</option>
        <option value="pending">Chờ thanh toán</option>
        <option value="cancelled">Đã hủy</option>
      </select>
      <input type="date" id="tn_hist_from" onchange="loadTnHistoryInvoices()" class="sm:col-span-2 px-2.5 py-1.5 rounded-xl border bg-white" title="Từ ngày">
      <input type="date" id="tn_hist_to" onchange="loadTnHistoryInvoices()" class="sm:col-span-2 px-2.5 py-1.5 rounded-xl border bg-white" title="Đến ngày">
      <button type="button" onclick="loadTnHistoryInvoices()" class="sm:col-span-1 px-3 py-1.5 rounded-xl bg-[#0F4C81] text-white font-bold">Lọc</button>
    </div>
    <div id="tnHistSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="tnHistTable" class="overflow-x-auto text-xs max-h-[500px] overflow-y-auto">Đang tải...</div>
  </section>

  <!-- MỤC 7: XỬ LÝ HOÀN TIỀN & CHỐT CA BÀN GIAO KÉT TIỀN -->
  <section id="sec-tn-refunds" class="role-panel hidden space-y-5">
    <!-- Phần A: Hoàn tiền -->
    <div class="bg-white rounded-2xl border border-rose-200 p-4 sm:p-5 shadow-sm space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-extrabold text-base text-rose-800">A. Xử lý Yêu cầu Hoàn tiền Bệnh nhân</h2>
          <p class="text-xs text-slate-500">Thu ngân kiểm tra biên lai, xác nhận chi hoàn tiền và tự động gửi thông báo về App Bệnh nhân.</p>
        </div>
        <button type="button" onclick="loadTnRefunds()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold">Tải lại</button>
      </div>
      <div id="tnRefundSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
      <div id="tnRefundList" class="space-y-2 text-xs max-h-80 overflow-y-auto">Đang tải...</div>
    </div>

    <!-- Phần B: Chốt ca & Bàn giao két tiền -->
    <div class="bg-white rounded-2xl border border-emerald-200 p-4 sm:p-5 shadow-sm space-y-4 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-extrabold text-base text-emerald-900">B. Chốt ca &amp; Đối chiếu Bàn giao Két tiền cuối ca</h2>
          <p class="text-xs text-slate-500">Nhập tiền mặt thực đếm trong két để đối chiếu tự động với hệ thống và in Biên bản bàn giao ca thu ngân.</p>
        </div>
        <button type="button" onclick="refreshShiftCloseStats()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Đồng bộ số liệu két</button>
      </div>
      <div class="grid sm:grid-cols-3 gap-3">
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
          <div class="text-[11px] font-semibold text-emerald-700">Tiền mặt hệ thống thu hôm nay</div>
          <div id="sc_sys_cash" class="text-lg font-extrabold text-emerald-900 mt-0.5">0 đ</div>
        </div>
        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200">
          <div class="text-[11px] font-semibold text-[#0F4C81]">Chuyển khoản / VietQR / PayOS hôm nay</div>
          <div id="sc_sys_bank" class="text-lg font-extrabold text-[#0F4C81] mt-0.5">0 đ</div>
        </div>
        <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200">
          <div class="text-[11px] font-semibold text-indigo-700">Tổng doanh thu thực thu hôm nay</div>
          <div id="sc_sys_total" class="text-lg font-extrabold text-indigo-900 mt-0.5">0 đ</div>
        </div>
      </div>
      <div class="grid sm:grid-cols-12 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
        <div class="sm:col-span-3">
          <label class="block font-semibold text-slate-600 mb-1">Ca trực bàn giao</label>
          <select id="sc_shift" class="w-full px-3 py-2 rounded-xl border bg-white font-semibold">
            <option value="Ca Sáng (07:00 - 12:00)">Ca Sáng (07:00 - 12:00)</option>
            <option value="Ca Chiều (12:00 - 17:00)">Ca Chiều (12:00 - 17:00)</option>
            <option value="Ca Đêm (17:00 - 07:00)">Ca Đêm (17:00 - 07:00)</option>
          </select>
        </div>
        <div class="sm:col-span-4">
          <label class="block font-semibold text-slate-600 mb-1">Tiền mặt thực đếm trong két (VNĐ)</label>
          <input id="sc_actual_cash" type="number" min="0" oninput="calcShiftDiff()" placeholder="Nhập số tiền thực đếm..." class="w-full px-3 py-2 rounded-xl border bg-white font-bold text-emerald-900">
        </div>
        <div class="sm:col-span-5">
          <label class="block font-semibold text-slate-600 mb-1">Ghi chú bàn giao / Người nhận ca</label>
          <input id="sc_note" placeholder="VD: Bàn giao đầy đủ biên lai cho Thu ngân ca sau..." class="w-full px-3 py-2 rounded-xl border bg-white">
        </div>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-white">
        <div id="sc_diff_box" class="font-bold text-slate-600">Nhập số tiền mặt thực đếm để kiểm tra khớp két.</div>
        <button type="button" onclick="printShiftClosingReport()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">In Biên bản Chốt ca &amp; Bàn giao két</button>
      </div>
    </div>
  </section>
@endsection

@section('scripts')
<script>
window._cashierStats = {};
window._cashierUnpaid = [];
window._recentPaidInvoices = [];
window._recentTransactions = [];
window._dashPmScope = 'all'; // 'today' | 'all'

function escTn(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function setTnTxt(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = String(val);
}

function pmLabelTn(pm) {
  const k = String(pm || '').toLowerCase();
  if (k === 'tien_mat' || k === 'cash') return { txt: 'Tiền mặt', cls: 'bg-emerald-100 text-emerald-800' };
  if (k === 'payos') return { txt: 'PayOS / QR', cls: 'bg-teal-100 text-teal-800' };
  if (k === 'vnpay') return { txt: 'VNPay / QR', cls: 'bg-purple-100 text-purple-800' };
  if (k === 'chuyen_khoan' || k === 'bank_transfer' || k === 'bank') return { txt: 'Chuyển khoản', cls: 'bg-sky-100 text-[#0F4C81]' };
  return { txt: pm || 'Khác', cls: 'bg-slate-100 text-slate-700' };
}

function txTypeLabelTn(t) {
  if (t === 'tam_ung') return { txt: 'Tạm ứng NT', cls: 'bg-indigo-100 text-indigo-800' };
  if (t === 'dat_coc') return { txt: 'Đặt cọc khám', cls: 'bg-amber-100 text-amber-800' };
  return { txt: 'Thanh toán VP', cls: 'bg-teal-50 text-teal-800' };
}

async function init() {
  const [res, statsRes, allRes] = await Promise.all([
    api('/cashier/unpaid-invoices'),
    api('/cashier/today-statistics').catch(() => null),
    api('/cashier/all-invoices').catch(() => null)
  ]);
  const list = res?.data || [];
  const unpaidAmt = list.reduce((s, h) => s + Number(h.SoTienPhaiTra || 0), 0);
  const st = statsRes?.data || {};
  window._cashierStats = st;
  window._cashierUnpaid = list;

  const allInv = allRes?.data || [];
  const paidInv = allInv.filter(x => x.TrangThai === 'paid' || x.TrangThaiThanhToan === 'paid');
  window._recentPaidInvoices = paidInv;
  window._recentTransactions = st.recent_transactions || [];

  // Populate 6 Dashboard KPIs
  setTnTxt('tn_kpi_unpaid', list.length);
  setTnTxt('tn_btn_unpaid', list.length);
  setTnTxt('tn_kpi_unpaid_amt', unpaidAmt.toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_paid', Number(st.today_paid_count ?? st.paid_count ?? 0));
  setTnTxt('tn_kpi_rev', Number(st.today_revenue ?? st.total_revenue ?? 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_all_rev', Number(st.all_revenue ?? 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_all_paid', Number(st.all_paid_count ?? paidInv.length).toLocaleString('vi-VN'));
  setTnTxt('tn_kpi_bhyt', Number(st.all_bhyt ?? 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_bhyt_pend', Number(st.pending_bhyt ?? 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_inp_cnt', Number(st.inpatient_active_count ?? 0));
  setTnTxt('tn_kpi_adv_amt', Number(st.pm_all?.advance ?? 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('tn_kpi_payroll', Number(st.payroll_pending_count ?? 0));

  // Auto-select 'today' scope if today has revenue, else 'all' so cashier sees rich breakdown immediately
  if (!window._dashPmUserPicked) {
    window._dashPmScope = Number(st.pm_today?.total || 0) > 0 ? 'today' : 'all';
  }
  renderDashPmBreakdown();
  renderDashPendingInvoices();
  renderDashRecentTransactions();
  renderUnpaidInvoicesTable();
  populateBhytInvoiceList();
}

function quickFilterUnpaid(mode) {
  if (mode === 'all') {
    resetUnpaidFilters();
    return;
  }
  if (document.getElementById('tn_inv_sign')) {
    document.getElementById('tn_inv_sign').value = (mode === 'ready' || mode === 'wait_sign') ? mode : 'all';
  }
  if (document.getElementById('tn_inv_bhyt')) {
    document.getElementById('tn_inv_bhyt').value = mode === 'has_bhyt' ? 'has_card' : 'all';
  }
  renderUnpaidInvoicesTable();
}

function resetUnpaidFilters() {
  if (document.getElementById('tn_inv_q')) document.getElementById('tn_inv_q').value = '';
  if (document.getElementById('tn_inv_loai')) document.getElementById('tn_inv_loai').value = 'all';
  if (document.getElementById('tn_inv_bhyt')) document.getElementById('tn_inv_bhyt').value = 'all';
  if (document.getElementById('tn_inv_sign')) document.getElementById('tn_inv_sign').value = 'all';
  if (document.getElementById('tn_inv_sort')) document.getElementById('tn_inv_sort').value = 'newest';
  renderUnpaidInvoicesTable();
}

function jumpToApplyBhyt(maHoaDon, soTheBhyt) {
  const hdEl = document.getElementById('bhyt_hd');
  if (hdEl) hdEl.value = maHoaDon;
  const selEl = document.getElementById('bhyt_hd_select');
  if (selEl) selEl.value = String(maHoaDon);
  const cardEl = document.getElementById('bhyt_card');
  if (cardEl && soTheBhyt) cardEl.value = soTheBhyt;
  navRoleSection('sec-tn-bhyt');
  updateBhytLivePreview();
  if (soTheBhyt) checkBhyt();
}

function renderUnpaidInvoicesTable() {
  const tbody = document.getElementById('invBox');
  if (!tbody) return;
  const all = window._cashierUnpaid || [];

  // Update 4 KPI cards
  const totalAmt = all.reduce((s, h) => s + Number(h.SoTienPhaiTra || 0), 0);
  const readyCnt = all.filter(h => !h.cho_bs_ky).length;
  const waitSignCnt = all.filter(h => !!h.cho_bs_ky).length;
  const bhytList = all.filter(h => (h.BHYT && String(h.BHYT).trim() !== '') || Number(h.GiamBHYT || 0) > 0);
  const bhytAmtTot = all.reduce((s, h) => s + Number(h.GiamBHYT || 0), 0);

  setTnTxt('invKpiTotal', all.length);
  setTnTxt('invKpiTotalAmt', totalAmt.toLocaleString('vi-VN') + ' đ');
  setTnTxt('invKpiReady', readyCnt);
  setTnTxt('invKpiWaitSign', waitSignCnt);
  setTnTxt('invKpiBhytCnt', bhytList.length);
  setTnTxt('invKpiBhytAmt', bhytAmtTot.toLocaleString('vi-VN') + ' đ');

  const q = (document.getElementById('tn_inv_q')?.value || '').trim().toLowerCase();
  const loaiF = document.getElementById('tn_inv_loai')?.value || 'all';
  const bhytF = document.getElementById('tn_inv_bhyt')?.value || 'all';
  const signF = document.getElementById('tn_inv_sign')?.value || 'all';
  const sortBy = document.getElementById('tn_inv_sort')?.value || 'newest';

  let rows = all.filter(hd => {
    const isDatCoc = hd.LoaiHoaDon === 'dat_coc';
    const isNoiTru = !!hd.la_noi_tru;
    const isNgoaiTru = !isDatCoc && !isNoiTru;
    if (loaiF === 'dat_coc' && !isDatCoc) return false;
    if (loaiF === 'noi_tru' && !isNoiTru) return false;
    if (loaiF === 'ngoai_tru' && !isNgoaiTru) return false;

    const hasCard = !!(hd.BHYT && String(hd.BHYT).trim() !== '');
    const appliedBhyt = Number(hd.GiamBHYT || 0) > 0;
    if (bhytF === 'has_card' && !hasCard) return false;
    if (bhytF === 'applied' && !appliedBhyt) return false;
    if (bhytF === 'service' && (hasCard || appliedBhyt)) return false;

    if (signF === 'ready' && hd.cho_bs_ky) return false;
    if (signF === 'wait_sign' && !hd.cho_bs_ky) return false;

    if (q) {
      const hay = [`#${hd.MaHoaDon}`, hd.MaHoaDon, `#${hd.MaLichKham || ''}`, hd.TenBenhNhan, hd.SdtBenhNhan, hd.ma_so_kham, hd.BHYT, hd.TenBacSi, hd.TenKhoa, hd.ChanDoan].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (sortBy === 'amount') rows.sort((a, b) => Number(b.SoTienPhaiTra || 0) - Number(a.SoTienPhaiTra || 0));
  else if (sortBy === 'oldest') rows.sort((a, b) => String(a.NgayTao || '').localeCompare(String(b.NgayTao || '')));
  else rows.sort((a, b) => Number(b.MaHoaDon || 0) - Number(a.MaHoaDon || 0));

  setTnTxt('invCountSummary', `Đang hiển thị ${rows.length} / ${all.length} hóa đơn chưa thanh toán`);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-emerald-700 font-semibold">✓ Không có hóa đơn chưa thanh toán nào phù hợp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(hd => {
    const tong = Number(hd.TongTien || hd.SoTienPhaiTra || 0);
    const bhytAmt = Number(hd.GiamBHYT ?? hd.TienBHYTChiTra ?? 0);
    const mustPay = Number(hd.SoTienPhaiTra || 0);
    const loaiBadge = hd.LoaiHoaDon === 'dat_coc'
      ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Đặt cọc</span>'
      : (hd.la_noi_tru
        ? '<span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px]">Nội trú</span>'
        : '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">Ngoại trú</span>');

    const signBadge = hd.cho_bs_ky
      ? '<span class="inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">⏳ Chờ BS ký (RULE-08)</span>'
      : '<span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Sẵn sàng thu</span>';

    const rxBadge = hd.MaDonThuoc
      ? `<div class="text-[10px] text-purple-700 font-semibold mt-0.5">💊 Đơn #${hd.MaDonThuoc} → Dược FEFO</div>`
      : (hd.so_dong_chi_tiet > 0 ? `<div class="text-[10px] text-slate-500 mt-0.5">${hd.so_dong_chi_tiet} hạng mục dịch vụ</div>` : '');

    return `<tr class="border-b last:border-0 ${hd.cho_bs_ky ? 'bg-rose-50/30' : 'hover:bg-slate-50/70'}">
      <td class="p-2">
        <div class="flex items-center gap-1"><strong class="text-[#0F4C81]">#${hd.MaHoaDon}</strong> ${loaiBadge}</div>
        <div class="text-[10px] text-slate-500 mt-0.5">${escTn(String(hd.NgayTao || '—').slice(0, 16))}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-900">${escTn(hd.TenBenhNhan || ('BN #' + (hd.MaBenhNhan || '')))}</div>
        <div class="text-[10px] text-slate-500">${escTn(hd.SdtBenhNhan || '—')}${hd.ma_so_kham ? ' • ' + escTn(hd.ma_so_kham) : ''}</div>
        ${hd.BHYT ? `<div class="text-[10px] text-teal-700 font-semibold">BHYT: ${escTn(hd.BHYT)}</div>` : '<div class="text-[10px] text-slate-400">Khám dịch vụ</div>'}
      </td>
      <td class="p-2">
        <div class="font-semibold text-slate-800">${hd.TenBacSi ? 'BS. ' + escTn(hd.TenBacSi) : '—'}</div>
        <div class="text-[10px] text-slate-500">${escTn(hd.TenKhoa || (hd.MaLichKham ? 'LK #' + hd.MaLichKham : '—'))}</div>
        ${hd.ChanDoan ? `<div class="text-[10px] text-slate-600 truncate max-w-[165px]" title="${escTn(hd.ChanDoan)}">${escTn(hd.ChanDoan)}</div>` : ''}
      </td>
      <td class="p-2">${signBadge}${rxBadge}</td>
      <td class="p-2 text-right whitespace-nowrap">
        <div class="text-slate-800 font-bold">${tong.toLocaleString('vi-VN')} đ</div>
        ${Number(hd.tien_kham || 0) > 0 ? `<div class="text-[10px] text-slate-500">Khám: ${Number(hd.tien_kham).toLocaleString('vi-VN')} đ</div>` : ''}
        ${Number(hd.tien_thuoc || 0) > 0 ? `<div class="text-[10px] text-purple-700">Thuốc: ${Number(hd.tien_thuoc).toLocaleString('vi-VN')} đ</div>` : ''}
        ${Number(hd.tien_phat_sinh || 0) > 0 ? `<div class="text-[10px] text-sky-700">Phát sinh/CLS: ${Number(hd.tien_phat_sinh).toLocaleString('vi-VN')} đ</div>` : ''}
        ${Number(hd.da_coc || 0) > 0 ? `<div class="text-[10px] text-amber-700 font-bold">Đã cọc: -${Number(hd.da_coc).toLocaleString('vi-VN')} đ</div>` : ''}
        ${bhytAmt > 0 ? `<div class="text-[10px] text-teal-700 font-bold">BHYT: -${bhytAmt.toLocaleString('vi-VN')} đ</div>` : ''}
      </td>
      <td class="p-2 text-right font-extrabold text-rose-700 whitespace-nowrap">${mustPay.toLocaleString('vi-VN')} đ</td>
      <td class="p-2 text-center">
        <div class="flex flex-wrap justify-center gap-1">
          <button type="button" onclick="openCashierPayModal(${hd.MaHoaDon})" class="px-2.5 py-1 rounded-lg ${hd.cho_bs_ky ? 'bg-slate-200 text-slate-700' : 'bg-emerald-600 hover:bg-emerald-700 text-white'} font-bold text-[11px]">${hd.cho_bs_ky ? 'Xem' : 'Thu tiền'}</button>
          <button type="button" onclick="window.openCashflowModal(${hd.MaHoaDon})" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold text-[10px]">Dòng tiền</button>
          <button type="button" onclick="jumpToApplyBhyt(${hd.MaHoaDon}, '${escTn(hd.BHYT || '')}')" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10px]">BHYT</button>
          <button type="button" onclick="printInvoicePdf(${hd.MaHoaDon})" class="px-2 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[10px]">In</button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

window._cpmInv = null;
window._cpmPm = 'tien_mat';

async function openCashierPayModal(maHoaDon) {
  const hd = (window._cashierUnpaid || []).find(x => Number(x.MaHoaDon) === Number(maHoaDon));
  if (!hd) return toast('Không tìm thấy thông tin hóa đơn', false);
  window._cpmInv = hd;
  window._cpmPm = 'tien_mat';

  const tong = Number(hd.TongTien || hd.SoTienPhaiTra || 0);
  const bhyt = Number(hd.GiamBHYT ?? hd.TienBHYTChiTra ?? 0);
  const daCoc = Number(hd.da_coc || 0);
  const tienKham = Number(hd.tien_kham || 0);
  const tienThuoc = Number(hd.tien_thuoc || 0);
  const tienPhatSinh = Number(hd.tien_phat_sinh || 0);
  const mustPay = Number(hd.SoTienPhaiTra || 0);

  setTnTxt('cpmTitle', `Thu tiền Hóa đơn #${hd.MaHoaDon}`);
  setTnTxt('cpmSub', `Bệnh nhân: ${hd.TenBenhNhan || ('BN #' + hd.MaBenhNhan)} • Ngày lập: ${String(hd.NgayTao || '').slice(0, 16)}`);
  setTnTxt('cpmTienKham', tienKham.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmTienThuoc', tienThuoc.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmTienPhatSinh', tienPhatSinh.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmDaCoc', '- ' + daCoc.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmTong', tong.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmBhyt', '- ' + bhyt.toLocaleString('vi-VN') + ' đ');
  setTnTxt('cpmMustPay', mustPay.toLocaleString('vi-VN') + ' đ');

  const meta = document.getElementById('cpmPatientMeta');
  if (meta) {
    meta.innerHTML = `
      <div><span class="text-slate-500">Bệnh nhân:</span> <strong class="text-slate-900">${escTn(hd.TenBenhNhan || '—')}</strong> (${escTn(hd.SdtBenhNhan || '—')})</div>
      <div><span class="text-slate-500">Thẻ BHYT:</span> <strong class="text-teal-700">${escTn(hd.BHYT || 'Không có (Dịch vụ)')}</strong></div>
      <div><span class="text-slate-500">Bác sĩ / Khoa:</span> <strong>${hd.TenBacSi ? 'BS. ' + escTn(hd.TenBacSi) : '—'}</strong> (${escTn(hd.TenKhoa || '—')})</div>
      <div><span class="text-slate-500">Đồng bộ sau thu:</span> <strong class="text-purple-700">${hd.MaDonThuoc ? `Tự mở đơn thuốc #${hd.MaDonThuoc} cho Dược sĩ & báo BN` : 'Xác nhận lịch khám & báo BN'}</strong></div>`;
  }

  document.getElementById('cpmRule08Warn')?.classList.toggle('hidden', !hd.cho_bs_ky);
  const btnConfirm = document.getElementById('cpmBtnConfirm');
  if (btnConfirm) {
    btnConfirm.disabled = !!hd.cho_bs_ky;
    btnConfirm.className = hd.cho_bs_ky
      ? 'px-5 py-2 rounded-xl bg-slate-300 text-slate-600 font-extrabold cursor-not-allowed'
      : 'px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold shadow-sm';
  }

  selectCashierPayMethod('tien_mat');
  setCashGiven('exact');
  document.getElementById('cashierPayModal')?.classList.remove('hidden');

  // Load real itemized invoice breakdown
  const tbody = document.getElementById('cpmItemsTbody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="4" class="p-3 text-center text-slate-400">Đang tải chi tiết khoản thu...</td></tr>';
  const det = await api(`/cashier/invoices/${maHoaDon}/chi-tiet`).catch(() => null);
  const items = det?.data?.items || [];
  if (tbody) {
    const loaiMap = {
      dich_vu: '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">Khám</span>',
      kham: '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">Khám</span>',
      thuoc: '<span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 text-[9px] font-bold">Thuốc</span>',
      xet_nghiem: '<span class="px-1.5 py-0.5 rounded bg-cyan-100 text-cyan-800 text-[9px] font-bold">CLS / XN</span>',
      can_lam_sang: '<span class="px-1.5 py-0.5 rounded bg-cyan-100 text-cyan-800 text-[9px] font-bold">CLS</span>',
      dat_coc: '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Đặt cọc</span>',
    };
    tbody.innerHTML = items.length
      ? items.map(it => `<tr class="border-b last:border-0">
          <td class="p-2 font-medium text-slate-800">${loaiMap[it.Loai] || '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[9px] font-bold">Phát sinh</span>'} ${escTn(it.TenHienThi || it.MoTa || it.TenDichVu || it.Loai || 'Dịch vụ y tế')}</td>
          <td class="p-2 text-center">${Number(it.SoLuong || 1)}</td>
          <td class="p-2 text-right">${Number(it.DonGia || it.ThanhTien || 0).toLocaleString('vi-VN')} đ</td>
          <td class="p-2 text-right font-bold text-slate-900">${Number(it.ThanhTien || 0).toLocaleString('vi-VN')} đ</td>
        </tr>`).join('')
      : `<tr><td class="p-2 font-medium text-slate-800">Chi phí khám chữa bệnh / viện phí (HĐ #${hd.MaHoaDon})</td><td class="p-2 text-center">1</td><td class="p-2 text-right">${tong.toLocaleString('vi-VN')} đ</td><td class="p-2 text-right font-bold text-slate-900">${tong.toLocaleString('vi-VN')} đ</td></tr>`;
  }
}

function closeCashierPayModal() {
  window._cpmInv = null;
  document.getElementById('cashierPayModal')?.classList.add('hidden');
}

function selectCashierPayMethod(pm) {
  window._cpmPm = pm;
  ['tien_mat', 'chuyen_khoan', 'vnpay'].forEach(k => {
    const el = document.getElementById('cpmPm_' + k);
    if (!el) return;
    el.className = k === pm
      ? 'p-2.5 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-emerald-900 font-bold text-center'
      : 'p-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-center';
  });
  document.getElementById('cpmCashCalcBox')?.classList.toggle('hidden', pm !== 'tien_mat');
}

function setCashGiven(val) {
  const mustPay = Number(window._cpmInv?.SoTienPhaiTra || 0);
  const inp = document.getElementById('cpmCashGiven');
  if (!inp) return;
  inp.value = val === 'exact' ? mustPay : Number(val);
  updateCashChange();
}

function updateCashChange() {
  const mustPay = Number(window._cpmInv?.SoTienPhaiTra || 0);
  const given = Number(document.getElementById('cpmCashGiven')?.value || 0);
  const diff = given - mustPay;
  const el = document.getElementById('cpmCashChange');
  if (!el) return;
  if (diff < 0) {
    el.textContent = `Còn thiếu ${Math.abs(diff).toLocaleString('vi-VN')} đ`;
    el.className = 'text-base font-extrabold text-rose-700';
  } else {
    el.textContent = diff.toLocaleString('vi-VN') + ' đ';
    el.className = 'text-base font-extrabold text-emerald-700';
  }
}

async function confirmCashierPay() {
  if (!window._cpmInv) return;
  if (window._cpmInv.cho_bs_ky) return toast('Hồ sơ chưa được bác sĩ ký (RULE-08)', false);
  const maHd = window._cpmInv.MaHoaDon;
  const r = await api(`/cashier/invoices/${maHd}/mark-paid`, 'POST', { payment_method: window._cpmPm });
  toast(r?.message || 'Đã thu tiền', !!r?.success);
  if (r?.success) {
    closeCashierPayModal();
    await init();
  }
}

function switchDashPmScope(scope) {
  window._dashPmUserPicked = true;
  window._dashPmScope = scope;
  renderDashPmBreakdown();
}

function renderDashPmBreakdown() {
  const st = window._cashierStats || {};
  const isToday = window._dashPmScope === 'today';
  const pm = isToday ? (st.pm_today || {}) : (st.pm_all || {});
  const bhyt = isToday ? Number(st.today_bhyt || 0) : Number(st.all_bhyt || 0);

  const btnT = document.getElementById('tnPmBtn_today');
  const btnA = document.getElementById('tnPmBtn_all');
  if (btnT && btnA) {
    btnT.className = isToday ? 'px-2.5 py-1 rounded-md bg-white text-[#0F4C81] shadow-xs' : 'px-2.5 py-1 rounded-md text-slate-600';
    btnA.className = !isToday ? 'px-2.5 py-1 rounded-md bg-white text-[#0F4C81] shadow-xs' : 'px-2.5 py-1 rounded-md text-slate-600';
  }

  const box = document.getElementById('tnPmBreakdownBox');
  if (!box) return;
  const total = Math.max(1, Number(pm.total || 0));
  const items = [
    { label: 'Tiền mặt (Đối chiếu két)', amt: Number(pm.cash || 0), cnt: Number(pm.cash_cnt || 0), bar: 'bg-emerald-500', txt: 'text-emerald-700' },
    { label: 'Chuyển khoản Ngân hàng', amt: Number(pm.transfer || 0), cnt: Number(pm.transfer_cnt || 0), bar: 'bg-[#0F4C81]', txt: 'text-[#0F4C81]' },
    { label: 'PayOS / QR Điện tử', amt: Number(pm.vnpay || 0), cnt: Number(pm.vnpay_cnt || 0), bar: 'bg-purple-500', txt: 'text-purple-700' },
  ];

  box.innerHTML = items.map(it => {
    const pct = Number(pm.total || 0) > 0 ? Math.round((it.amt / total) * 100) : 0;
    return `
      <div class="space-y-1">
        <div class="flex items-center justify-between gap-2">
          <span class="font-semibold text-slate-700">${it.label} <span class="text-[10px] text-slate-400">(${it.cnt} GD)</span></span>
          <span class="font-extrabold ${it.txt}">${it.amt.toLocaleString('vi-VN')} đ <span class="text-[10px] font-semibold text-slate-400">(${pct}%)</span></span>
        </div>
        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
          <div class="h-full ${it.bar} rounded-full transition-all" style="width:${pct}%"></div>
        </div>
      </div>`;
  }).join('') + `
    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-[11px]">
      <div class="p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-100">
        <div class="text-indigo-800 font-semibold">Tạm ứng Nội trú (${Number(pm.advance_cnt || 0)} đợt)</div>
        <div class="font-extrabold text-indigo-700 text-xs mt-0.5">${Number(pm.advance || 0).toLocaleString('vi-VN')} đ</div>
      </div>
      <div class="p-2.5 rounded-xl bg-teal-50/70 border border-teal-100">
        <div class="text-teal-800 font-semibold">Quỹ BHYT đồng chi trả</div>
        <div class="font-extrabold text-teal-700 text-xs mt-0.5">${bhyt.toLocaleString('vi-VN')} đ</div>
      </div>
    </div>`;
}

function renderDashPendingInvoices() {
  const box = document.getElementById('dashPendingInvBox');
  if (!box) return;
  const list = window._cashierUnpaid || [];
  if (!list.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed text-emerald-700 font-semibold">✓ Tuyệt vời! Hiện không có hóa đơn nào chờ thanh toán.</div>';
    return;
  }
  box.innerHTML = list.slice(0, 6).map(hd => {
    const bhytAmt = Number(hd.GiamBHYT ?? hd.TienBHYTChiTra ?? 0);
    return `
      <div class="p-3 rounded-xl border border-amber-200/80 bg-amber-50/30 flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-bold text-slate-900 truncate">
            <span class="text-[#0F4C81]">#${hd.MaHoaDon}</span> • ${escTn(hd.TenBenhNhan || ('BN #' + (hd.MaBenhNhan || '')))}
            ${hd.BHYT ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">BHYT</span>' : ''}
          </div>
          <div class="text-[11px] text-slate-600 mt-0.5">
            Phải thu: <strong class="text-rose-700">${Number(hd.SoTienPhaiTra || 0).toLocaleString('vi-VN')} đ</strong>
            ${bhytAmt > 0 ? ` • BHYT trả: <strong class="text-teal-700">${bhytAmt.toLocaleString('vi-VN')} đ</strong>` : ''}
            <span class="text-slate-400"> • ${escTn(String(hd.NgayTao || '').slice(0, 16))}</span>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
          <button type="button" onclick="jumpToApplyBhyt(${hd.MaHoaDon}, '${escTn(hd.BHYT || '')}')" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[11px]">BHYT</button>
          ${hd.cho_bs_ky
            ? '<span class="px-2 py-1 rounded-lg bg-amber-100 text-amber-800 font-bold text-[11px]">⏳ Chờ BS ký</span>'
            : `<button type="button" onclick="openCashierPayModal(${hd.MaHoaDon})" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Thu tiền</button>`}
        </div>
      </div>`;
  }).join('');
}

function renderDashRecentTransactions() {
  const tbody = document.getElementById('recentPaidInvBox');
  if (!tbody) return;
  const q = (document.getElementById('tn_dash_q')?.value || '').trim().toLowerCase();
  const pmF = document.getElementById('tn_dash_pm')?.value || 'all';
  const typeF = document.getElementById('tn_dash_type')?.value || 'all';

  const source = (window._recentTransactions && window._recentTransactions.length)
    ? window._recentTransactions
    : (window._recentPaidInvoices || []).slice(0, 20).map(h => ({
        MaThanhToan: h.MaHoaDon,
        MaHoaDon: h.MaHoaDon,
        SoTien: h.SoTienPhaiTra || h.TongTien || 0,
        PhuongThuc: h.PhuongThuc || 'tien_mat',
        loai_giao_dich: 'thanh_toan',
        ThoiDiem: h.ThoiDiemThanhToan || h.NgayTao,
        TenBenhNhan: h.TenBenhNhan,
        BHYT: h.BHYT,
      }));

  const rows = source.filter(tx => {
    const pmNorm = String(tx.PhuongThuc || '').toLowerCase();
    if (pmF === 'tien_mat' && !['tien_mat', 'cash'].includes(pmNorm)) return false;
    if (pmF === 'chuyen_khoan' && !['chuyen_khoan', 'bank', 'bank_transfer'].includes(pmNorm)) return false;
    if (pmF === 'vnpay' && !['vnpay', 'payos'].includes(pmNorm)) return false;
    if (typeF !== 'all' && (tx.loai_giao_dich || 'thanh_toan') !== typeF) return false;
    if (q) {
      const hay = [`#${tx.MaHoaDon}`, tx.MaHoaDon, `#${tx.MaThanhToan}`, tx.TenBenhNhan, tx.BHYT].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-5 text-center text-slate-400">Không có giao dịch thu tiền nào khớp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(tx => {
    const pmInfo = pmLabelTn(tx.PhuongThuc);
    const tpInfo = txTypeLabelTn(tx.loai_giao_dich);
    return `
      <tr class="border-b last:border-0 hover:bg-slate-50/70">
        <td class="p-2">
          <div class="font-bold text-[#0F4C81]">HĐ #${tx.MaHoaDon || '—'}</div>
          <div class="text-[10px] text-slate-400">GD #${tx.MaThanhToan || '—'}</div>
        </td>
        <td class="p-2 text-slate-600 whitespace-nowrap">${escTn(String(tx.ThoiDiem || '—').slice(0, 16))}</td>
        <td class="p-2">
          <div class="font-bold text-slate-900">${escTn(tx.TenBenhNhan || 'Khách vãng lai')}</div>
          ${tx.BHYT ? `<div class="text-[10px] text-teal-700 font-semibold">BHYT: ${escTn(tx.BHYT)}</div>` : ''}
        </td>
        <td class="p-2"><span class="px-2 py-0.5 rounded font-bold text-[10px] ${tpInfo.cls}">${tpInfo.txt}</span></td>
        <td class="p-2"><span class="px-2 py-0.5 rounded font-bold text-[10px] ${pmInfo.cls}">${pmInfo.txt}</span></td>
        <td class="p-2 text-right font-extrabold text-emerald-700 whitespace-nowrap">${Number(tx.SoTien || 0).toLocaleString('vi-VN')} đ</td>
        <td class="p-2 text-center">
          ${tx.MaHoaDon ? `<button type="button" onclick="printInvoicePdf(${tx.MaHoaDon})" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-[11px]">In PDF</button>` : '—'}
        </td>
      </tr>`;
  }).join('');
}

async function pay(id, prefix = 'pm_') {
  const pm = document.getElementById(`${prefix}${id}`)?.value || 'tien_mat';
  const r = await api(`/cashier/invoices/${id}/mark-paid`, 'POST', { payment_method: pm });
  toast(r.message, r.success);
  if (r.success) { await init(); }
}
async function printInvoicePdf(maHoaDon) {
  const res = await api(`/cashier/invoices/${maHoaDon}/chi-tiet`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được chi tiết hóa đơn', false);
  const { hospital: h, invoice: hd, items } = res.data;
  const w = window.open('', '_blank', 'width=850,height=900');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  const tong = Number(hd.TongTien || hd.SoTienPhaiTra || 0);
  const bhyt = Number(hd.TienBHYTChiTra || 0);
  const phaiTra = Number(hd.SoTienPhaiTra ?? Math.max(0, tong - bhyt));
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Bien_Lai_${hd.MaHoaDon}</title>
  <style>
    @page { size: A5 landscape; margin: 12mm; }
    body { font-family: "Times New Roman", Times, serif; color: #111827; font-size: 13px; line-height: 1.45; }
    .head { display: flex; justify-content: space-between; border-bottom: 1.5px solid #0F4C81; padding-bottom: 6px; margin-bottom: 10px; }
    .title { text-align: center; font-size: 18px; font-weight: bold; color: #0F4C81; text-transform: uppercase; margin: 8px 0 12px; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0 12px; font-size: 12.5px; }
    th, td { border: 1px solid #94A3B8; padding: 5px 7px; text-align: left; }
    th { background: #F1F5F9; }
    .totals { width: 55%; margin-left: auto; font-size: 13px; }
    .totals div { display: flex; justify-content: space-between; padding: 2px 0; }
    .grand { font-weight: bold; font-size: 15px; color: #0F4C81; border-top: 1px solid #94A3B8; padding-top: 4px; margin-top: 4px; }
  </style></head><body>
  <div class="head">
    <div><strong>${h?.name || 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT'}</strong><div style="font-size:11px">${h?.address || ''}</div></div>
    <div style="text-align:right;font-size:12px"><div><strong>Số Biên lai:</strong> #${hd.MaHoaDon}</div><div><strong>Ngày:</strong> ${hd.NgayLap || new Date().toLocaleString('vi-VN')}</div></div>
  </div>
  <div class="title">BIÊN LAI THU TIỀN VIỆN PHÍ</div>
  <div><strong>Họ tên người bệnh:</strong> ${hd.TenBenhNhan || ''} &nbsp;&nbsp; <strong>SĐT:</strong> ${hd.SdtBenhNhan || '-'} &nbsp;&nbsp; <strong>Mã thẻ BHYT:</strong> ${hd.BHYT || 'Không'}</div>
  <div><strong>Địa chỉ:</strong> ${hd.diachi || '-'}</div>
  <table>
    <thead><tr><th>STT</th><th>Nội dung dịch vụ / Thuốc</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
    <tbody>${(items && items.length)
      ? items.map((it, idx) => `<tr><td>${idx + 1}</td><td>${it.MoTa || it.TenDichVu || it.LoaiMuc || 'Dịch vụ y tế'}</td><td>${it.SoLuong || 1}</td><td>${Number(it.DonGia || it.ThanhTien || 0).toLocaleString('vi-VN')} đ</td><td>${Number(it.ThanhTien || 0).toLocaleString('vi-VN')} đ</td></tr>`).join('')
      : `<tr><td>1</td><td>Chi phí khám chữa bệnh (Mã LK #${hd.MaLichKham})</td><td>1</td><td>${tong.toLocaleString('vi-VN')} đ</td><td>${tong.toLocaleString('vi-VN')} đ</td></tr>`}
    </tbody>
  </table>
  <div class="totals">
    <div><span>Tổng chi phí:</span><span>${tong.toLocaleString('vi-VN')} đ</span></div>
    <div><span>Quỹ BHYT chi trả:</span><span>- ${bhyt.toLocaleString('vi-VN')} đ</span></div>
    <div class="grand"><span>Bệnh nhân thanh toán:</span><span>${phaiTra.toLocaleString('vi-VN')} đ</span></div>
  </div>
  <div style="display:flex;justify-content:space-between;margin-top:20px;text-align:center">
    <div style="width:45%"><strong>Người nộp tiền</strong><div style="font-style:italic;font-size:11px">(Ký, ghi rõ họ tên)</div></div>
    <div style="width:45%"><strong>Nhân viên Thu ngân</strong><div style="font-style:italic;font-size:11px">(Ký, đóng dấu)</div></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}
function printCashierShiftReport() {
  const st = window._cashierStats || {};
  const isToday = window._dashPmScope === 'today';
  const pm = isToday ? (st.pm_today || {}) : (st.pm_all || {});
  const txs = window._recentTransactions || [];
  const w = window.open('', '_blank', 'width=880,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Chot_Ca_Thu_Ngan</title>
  <style>
    @page { size: A4; margin: 15mm; }
    body { font-family: "Times New Roman", Times, serif; font-size: 13px; color: #111827; line-height: 1.45; }
    h2 { text-align: center; color: #0F4C81; text-transform: uppercase; margin-bottom: 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #94A3B8; padding: 6px 8px; text-align: left; }
    th { background: #F1F5F9; } .num { text-align: right; font-weight: 700; }
  </style></head><body>
  <h2>BIÊN BẢN CHỐT CA THU NGÂN &amp; ĐỐI CHIẾU KÉT TIỀN</h2>
  <div style="text-align:center;font-size:12px;margin-bottom:12px">Thời gian chốt ca: ${new Date().toLocaleString('vi-VN')} • Phạm vi: <strong>${isToday ? 'Trong ngày hôm nay' : 'Tổng hợp lũy kế'}</strong></div>
  <table>
    <thead><tr><th>Hạng mục đối chiếu</th><th class="num">Số giao dịch</th><th class="num">Số tiền (đ)</th></tr></thead>
    <tbody>
      <tr><td>Tiền mặt (Đối chiếu két)</td><td class="num">${Number(pm.cash_cnt || 0)}</td><td class="num">${Number(pm.cash || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td>Chuyển khoản Ngân hàng</td><td class="num">${Number(pm.transfer_cnt || 0)}</td><td class="num">${Number(pm.transfer || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td>PayOS / QR Điện tử</td><td class="num">${Number(pm.vnpay_cnt || 0)}</td><td class="num">${Number(pm.vnpay || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td>Trong đó: Tạm ứng Nội trú</td><td class="num">${Number(pm.advance_cnt || 0)}</td><td class="num">${Number(pm.advance || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td>Quỹ BHYT đồng chi trả</td><td class="num">—</td><td class="num">${Number(isToday ? (st.today_bhyt || 0) : (st.all_bhyt || 0)).toLocaleString('vi-VN')} đ</td></tr>
      <tr style="background:#f8fafc"><td><strong>TỔNG THỰC THU</strong></td><td class="num"><strong>${Number(isToday ? (st.today_paid_count || 0) : (st.all_paid_count || 0))}</strong></td><td class="num" style="color:#0F4C81"><strong>${Number(pm.total || 0).toLocaleString('vi-VN')} đ</strong></td></tr>
    </tbody>
  </table>
  <h3 style="margin-top:16px;color:#0F4C81">Chi tiết giao dịch gần nhất</h3>
  <table>
    <thead><tr><th>Mã HĐ</th><th>Thời điểm</th><th>Bệnh nhân</th><th>Phương thức</th><th class="num">Số tiền</th></tr></thead>
    <tbody>${txs.slice(0, 20).map(h => `<tr><td>#${h.MaHoaDon || '-'}</td><td>${escTn(String(h.ThoiDiem || '').slice(0, 16))}</td><td>${escTn(h.TenBenhNhan || '')}</td><td>${pmLabelTn(h.PhuongThuc).txt}</td><td class="num">${Number(h.SoTien || 0).toLocaleString('vi-VN')} đ</td></tr>`).join('')}</tbody>
  </table>
  <div style="display:flex;justify-content:space-between;margin-top:26px;text-align:center">
    <div style="width:45%"><strong>Nhân viên Thu ngân</strong><div style="font-style:italic;font-size:11px">(Ký, ghi rõ họ tên)</div></div>
    <div style="width:45%"><strong>Kế toán trưởng / Kiểm soát</strong><div style="font-style:italic;font-size:11px">(Ký duyệt)</div></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}
// ==================== 3. KIỂM TRA THẺ BHYT & ÁP DỤNG TUYẾN ====================
window._bhytCheckedData = null;

function populateBhytInvoiceList() {
  const list = window._cashierUnpaid || [];
  const sel = document.getElementById('bhyt_hd_select');
  if (sel) {
    const cur = sel.value || document.getElementById('bhyt_hd')?.value || '';
    sel.innerHTML = `<option value="">-- Chọn hóa đơn chưa thu (${list.length} HĐ) --</option>` + list.map(hd => {
      const tag = Number(hd.GiamBHYT || 0) > 0 ? `Đã áp -${Number(hd.GiamBHYT).toLocaleString('vi-VN')}đ` : (hd.BHYT ? 'Chưa áp BHYT' : 'Dịch vụ');
      return `<option value="${hd.MaHoaDon}">#${hd.MaHoaDon} • ${escTn(hd.TenBenhNhan || ('BN #' + hd.MaBenhNhan))} • ${Number(hd.TongTien || hd.SoTienPhaiTra || 0).toLocaleString('vi-VN')} đ (${tag})</option>`;
    }).join('');
    if (cur) sel.value = String(cur);
  }

  const bhytRows = list.filter(h => (h.BHYT && String(h.BHYT).trim() !== '') || Number(h.GiamBHYT || 0) > 0);
  setTnTxt('bhytQueueCnt', bhytRows.length);
  const tbody = document.getElementById('bhytUnpaidListBox');
  if (tbody) {
    tbody.innerHTML = !bhytRows.length
      ? '<tr><td colspan="7" class="p-5 text-center text-slate-400">Không có hóa đơn chưa thanh toán nào có thẻ BHYT.</td></tr>'
      : bhytRows.map(hd => {
          const tong = Number(hd.TongTien || hd.SoTienPhaiTra || 0);
          const giam = Number(hd.GiamBHYT || 0);
          const must = Number(hd.SoTienPhaiTra || 0);
          return `<tr class="border-b last:border-0 hover:bg-cyan-50/30">
            <td class="p-2 font-extrabold text-[#0F4C81]">#${hd.MaHoaDon}</td>
            <td class="p-2"><div class="font-bold text-slate-900">${escTn(hd.TenBenhNhan || '')}</div><div class="text-[10px] text-slate-500">${escTn(hd.SdtBenhNhan || '—')}</div></td>
            <td class="p-2 font-mono font-bold text-teal-800">${escTn(hd.BHYT || '—')}</td>
            <td class="p-2 text-right font-semibold">${tong.toLocaleString('vi-VN')} đ</td>
            <td class="p-2 text-right font-bold ${giam > 0 ? 'text-teal-700' : 'text-amber-700'}">${giam > 0 ? '-' + giam.toLocaleString('vi-VN') + ' đ' : 'Chưa áp'}</td>
            <td class="p-2 text-right font-extrabold text-rose-700">${must.toLocaleString('vi-VN')} đ</td>
            <td class="p-2 text-center">
              <button type="button" onclick="selectBhytFromRow(${hd.MaHoaDon}, '${escTn(hd.BHYT || '')}')" class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[11px]">Chọn giám định</button>
            </td>
          </tr>`;
        }).join('');
  }
  updateBhytLivePreview();
}

function selectBhytFromRow(maHoaDon, soThe) {
  if (document.getElementById('bhyt_hd')) document.getElementById('bhyt_hd').value = maHoaDon;
  if (document.getElementById('bhyt_hd_select')) document.getElementById('bhyt_hd_select').value = String(maHoaDon);
  if (document.getElementById('bhyt_card') && soThe) document.getElementById('bhyt_card').value = soThe;
  updateBhytLivePreview();
  if (soThe) checkBhyt();
  document.getElementById('sec-tn-bhyt')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function onSelectBhytInvoice(val) {
  if (document.getElementById('bhyt_hd')) document.getElementById('bhyt_hd').value = val;
  const hd = (window._cashierUnpaid || []).find(x => String(x.MaHoaDon) === String(val));
  if (hd && hd.BHYT && document.getElementById('bhyt_card')) {
    document.getElementById('bhyt_card').value = hd.BHYT;
    checkBhyt();
  } else {
    updateBhytLivePreview();
  }
}

function onBhytHdInputChange() {
  const val = (document.getElementById('bhyt_hd')?.value || '').trim();
  const sel = document.getElementById('bhyt_hd_select');
  if (sel) sel.value = val;
  updateBhytLivePreview();
}

function quickTestBhytCard(code) {
  const el = document.getElementById('bhyt_card');
  if (el) el.value = code;
  checkBhyt();
}

function getBhytFactor(tuyen) {
  return ({ dung_tuyen: 1.0, thong_tuyen_huyen: 1.0, trai_tuyen_huyen: 0.7, trai_tuyen_tinh: 0.6, trai_tuyen_tw: 0.4 })[tuyen] ?? 1.0;
}

function updateBhytLivePreview() {
  const maHd = (document.getElementById('bhyt_hd')?.value || '').trim();
  const tuyen = document.getElementById('bhyt_tuyen')?.value || 'dung_tuyen';
  const factor = getBhytFactor(tuyen);
  const hd = (window._cashierUnpaid || []).find(x => String(x.MaHoaDon) === maHd);

  // Estimate benefit level from checked card or card digit #3
  let muc = window._bhytCheckedData?.muc_huong_phan_tram;
  if (!muc) {
    const raw = (document.getElementById('bhyt_card')?.value || '').trim().toUpperCase().replace(/\s+/g, '');
    const lvl = raw.length >= 3 ? raw[2] : '4';
    muc = (lvl === '1' || lvl === '2' || lvl === '5') ? 100 : (lvl === '3' ? 95 : 80);
  }
  const effectivePct = Math.round(muc * factor * 10) / 10;
  setTnTxt('bhytPreviewRate', `Mức thẻ ${muc}% × HS ${factor} = ${effectivePct}%`);

  const tong = Number(hd?.TongTien || hd?.SoTienPhaiTra || 0);
  const giam = Math.round(tong * (effectivePct / 100));
  const pay = Math.max(0, tong - giam);
  setTnTxt('bhytPrevTong', tong.toLocaleString('vi-VN') + ' đ');
  setTnTxt('bhytPrevGiam', '- ' + giam.toLocaleString('vi-VN') + ' đ');
  setTnTxt('bhytPrevPay', pay.toLocaleString('vi-VN') + ' đ');

  const noteEl = document.getElementById('bhytPrevNote');
  if (noteEl) {
    noteEl.innerHTML = hd
      ? `Hóa đơn <strong>#${hd.MaHoaDon}</strong> (${escTn(hd.TenBenhNhan || '')}) • Quỹ BHYT hiện đã áp: <strong>${Number(hd.GiamBHYT || 0).toLocaleString('vi-VN')} đ</strong>. Khi bấm Áp dụng, hệ thống sẽ tính chính xác theo từng mục thuộc danh mục BHYT và đồng bộ sang App Bệnh nhân.`
      : 'Chọn hóa đơn chưa thanh toán phía trên để dự tính giảm trừ BHYT trước khi áp dụng.';
  }
}

async function checkBhyt() {
  const card = (document.getElementById('bhyt_card')?.value || '').trim();
  if (!card) return toast('Vui lòng nhập số thẻ BHYT (15 ký tự)', false);
  const maHd = (document.getElementById('bhyt_hd')?.value || '').trim();
  const hd = (window._cashierUnpaid || []).find(x => String(x.MaHoaDon) === maHd);
  const payload = {
    so_the_bhyt: card,
    noi_dk_kcb: document.getElementById('bhyt_noi_dk')?.value || null,
    ngay_bat_dau: document.getElementById('bhyt_from')?.value || null,
    ngay_het_han: document.getElementById('bhyt_to')?.value || null,
    tuyen_kcb: document.getElementById('bhyt_tuyen')?.value || 'dung_tuyen',
    ma_benh_nhan: hd?.MaBenhNhan || null,
  };
  const r = await api('/bhyt/kiem-tra-the', 'POST', payload);
  const d = r?.data || null;
  window._bhytCheckedData = d;
  toast(r?.message ? `${r.message}${d ? ` (Mức hưởng ${d.muc_huong_phan_tram}%)` : ''}` : 'Đã kiểm tra thẻ', !!r?.success);

  const box = document.getElementById('bhytCardPreview');
  if (box) {
    if (!d) {
      box.className = 'rounded-2xl border-2 border-rose-300 bg-rose-50 p-3.5 text-left text-rose-800 font-semibold';
      box.innerHTML = `⛔ ${escTn(r?.message || 'Thẻ BHYT không hợp lệ')}`;
    } else {
      const ok = !!d.con_hieu_luc;
      box.className = `rounded-2xl border-2 ${ok ? 'border-teal-400 bg-gradient-to-br from-teal-50 via-white to-cyan-50' : 'border-rose-400 bg-rose-50'} p-3.5 text-left space-y-2 shadow-xs`;
      box.innerHTML = `
        <div class="flex items-center justify-between gap-2 border-b border-teal-200/70 pb-2">
          <div>
            <div class="text-[10px] uppercase tracking-wider font-extrabold text-teal-800">THẺ BẢO HIỂM Y TẾ • BHXH VIỆT NAM</div>
            <div class="font-mono font-extrabold text-base text-[#0F4C81] tracking-wider mt-0.5">${escTn(d.so_the_bhyt)}</div>
          </div>
          <span class="px-2.5 py-1 rounded-full font-extrabold text-[10px] ${ok ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'}">${ok ? '✓ CÒN HIỆU LỰC' : '⛔ HẾT HẠN'}</span>
        </div>
        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
          <div><span class="text-slate-500">Đối tượng:</span> <strong class="text-slate-900">${escTn(d.ma_doi_tuong)}</strong></div>
          <div><span class="text-slate-500">Mức hưởng:</span> <strong class="text-teal-700 text-xs">${d.muc_huong_phan_tram}% (Mã QL ${escTn(d.ma_quyen_loi)})</strong></div>
          <div><span class="text-slate-500">Tỉnh/TP cấp:</span> <strong>${escTn(d.ten_tinh)} (${escTn(d.ma_tinh)})</strong></div>
          <div><span class="text-slate-500">Mã BHXH:</span> <strong class="font-mono">${escTn(d.ma_bhxh)}</strong></div>
        </div>
        <div class="text-[10.5px] text-slate-700 bg-white/80 p-2 rounded-lg border border-teal-100">
          <div><strong>Nhóm đối tượng:</strong> ${escTn(d.ten_doi_tuong)}</div>
          <div><strong>Quyền lợi:</strong> ${escTn(d.mo_ta_quyen_loi)}</div>
          ${d.co_giay_chuyen_tuyen ? '<div class="text-emerald-700 font-bold mt-0.5">✓ Bệnh nhân đã có Giấy chuyển tuyến được duyệt (Đủ điều kiện Đúng tuyến)</div>' : ''}
        </div>`;
    }
  }
  updateBhytLivePreview();
}

async function applyBhyt() {
  const maHd = +document.getElementById('bhyt_hd')?.value;
  if (!maHd) return toast('Vui lòng chọn hoặc nhập Mã Hóa đơn cần áp BHYT', false);
  const payload = {
    tuyen_kcb: document.getElementById('bhyt_tuyen')?.value || 'dung_tuyen',
    so_the_bhyt: (document.getElementById('bhyt_card')?.value || '').trim() || null,
    noi_dk_kcb: document.getElementById('bhyt_noi_dk')?.value || null,
    ngay_bat_dau: document.getElementById('bhyt_from')?.value || null,
    ngay_het_han: document.getElementById('bhyt_to')?.value || null,
  };
  const r = await api(`/cashier/invoices/${maHd}/ap-dung-bhyt`, 'POST', payload);
  toast(r?.message || 'Đã áp dụng BHYT', !!r?.success);
  if (r?.success) {
    await init();
    if (document.getElementById('bhyt_hd_select')) document.getElementById('bhyt_hd_select').value = String(maHd);
    updateBhytLivePreview();
  }
}

function openPayModalFromBhyt() {
  const maHd = +document.getElementById('bhyt_hd')?.value;
  if (!maHd) return toast('Vui lòng chọn một hóa đơn trước khi thu tiền', false);
  openCashierPayModal(maHd);
}
// ==================== 4. ĐỐI SOÁT & XUẤT XML QUYẾT TOÁN BHYT ====================
window._xmlPreviewRows = [];
window._xmlPreviewSummary = {};
window._lastXmlRaw = '';

function getSelectedXmlMonth() {
  const y = document.getElementById('xml_year')?.value || '2026';
  const m = document.getElementById('xml_month')?.value || '11';
  return `${y}-${m}`;
}

function pickXmlMonthChip(ym) {
  const parts = String(ym || '').split('-');
  if (parts.length === 2) {
    if (document.getElementById('xml_year')) document.getElementById('xml_year').value = parts[0];
    if (document.getElementById('xml_month')) document.getElementById('xml_month').value = parts[1];
    loadXmlSettlementPreview();
  }
}

async function loadXmlSettlementPreview() {
  const ym = getSelectedXmlMonth();
  const tuyen = document.getElementById('xml_tuyen')?.value || 'all';
  const tbody = document.getElementById('xmlPreviewTbody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Đang đối soát dữ liệu quyết toán BHYT kỳ ' + escTn(ym) + '...</td></tr>';

  const r = await api(`/cashier/bhyt/quyet-toan-preview?thang=${encodeURIComponent(ym)}&tuyen=${encodeURIComponent(tuyen)}`);
  const d = r?.data || {};
  const s = d.summary || {};
  window._xmlPreviewRows = d.rows || [];
  window._xmlPreviewSummary = s;

  setTnTxt('xmlKpiCount', Number(s.so_ho_so || 0));
  setTnTxt('xmlKpiValid', Number(s.so_hop_le || 0));
  setTnTxt('xmlKpiWarn', Number(s.so_canh_bao || 0));
  setTnTxt('xmlKpiTong', Number(s.tong_chi_phi || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('xmlKpiBhyt', Number(s.tong_bhyt_de_nghi || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('xmlKpiBn', Number(s.tong_bn_cung_chi_tra || 0).toLocaleString('vi-VN') + ' đ');

  const chipsBox = document.getElementById('xmlAvailableMonthsBox');
  if (chipsBox) {
    const months = d.available_months || [];
    chipsBox.innerHTML = months.length
      ? months.map(m => `<button type="button" onclick="pickXmlMonthChip('${escTn(m.ym)}')" class="px-2 py-0.5 rounded-full font-bold text-[10px] ${m.ym === ym ? 'bg-[#0F4C81] text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'}">${escTn(m.ym)} (${m.cnt} HĐ)</button>`).join('')
      : '<span class="text-slate-400">Chưa có kỳ nào có hóa đơn BHYT đã thanh toán.</span>';
  }

  renderXmlPreviewTable();
}

function renderXmlPreviewTable() {
  const tbody = document.getElementById('xmlPreviewTbody');
  if (!tbody) return;
  const q = (document.getElementById('xml_q')?.value || '').trim().toLowerCase();
  const rows = (window._xmlPreviewRows || []).filter(r => {
    if (!q) return true;
    const hay = [`#${r.MaHoaDon}`, r.MaHoaDon, r.HoTen, r.SoTheBHYT, r.ma_icd10_chinh, r.ChanDoan, r.TenBacSi, r.TenKhoa].filter(Boolean).join(' ').toLowerCase();
    return hay.includes(q);
  });

  setTnTxt('xmlCountSummary', `Đang hiển thị ${rows.length} / ${(window._xmlPreviewRows || []).length} hồ sơ quyết toán kỳ ${getSelectedXmlMonth()}`);

  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có hồ sơ BHYT đã thanh toán nào trong kỳ <strong>${escTn(getSelectedXmlMonth())}</strong>. Hãy chọn kỳ khác ở chip phía trên.</td></tr>`;
    return;
  }

  const tuyenLbl = {
    dung_tuyen: 'Đúng tuyến (1.0)',
    thong_tuyen_huyen: 'Thông tuyến (1.0)',
    trai_tuyen_huyen: 'Trái tuyến huyện (0.7)',
    trai_tuyen_tinh: 'Trái tuyến tỉnh (0.6)',
    trai_tuyen_tw: 'Trái tuyến TW (0.4)',
  };

  tbody.innerHTML = rows.map(r => `
    <tr class="border-b last:border-0 ${r.hop_le ? 'hover:bg-slate-50/70' : 'bg-amber-50/40'}">
      <td class="p-2">
        <div class="font-extrabold text-[#0F4C81]">#${r.MaHoaDon}</div>
        <div class="text-[10px] text-slate-500">${escTn(String(r.NgayTao || '—').slice(0, 16))}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-900">${escTn(r.HoTen || ('BN #' + r.MaBenhNhan))}</div>
        <div class="text-[10px] text-slate-500">${escTn(r.gioitinh || '—')} • NS: ${escTn(r.ngaysinh || '—')}</div>
      </td>
      <td class="p-2">
        <div class="font-mono font-bold text-teal-800">${escTn(r.SoTheBHYT || 'Chưa có thẻ')}</div>
        <div class="text-[10px] text-slate-500">${escTn(tuyenLbl[r.tuyen_kcb] || r.tuyen_kcb)} • Mức ${Number(r.MucHuong || 80)}%</div>
      </td>
      <td class="p-2">
        <div class="font-semibold text-slate-800">${r.ma_icd10_chinh ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-bold text-[10px]">${escTn(r.ma_icd10_chinh)}</span>` : '<span class="text-rose-600 font-bold text-[10px]">Thiếu ICD-10</span>'} ${escTn(r.TenKhoa || '')}</div>
        <div class="text-[10px] text-slate-500 truncate max-w-[175px]" title="${escTn(r.ChanDoan || '')}">${r.TenBacSi ? 'BS. ' + escTn(r.TenBacSi) : ''}${r.ChanDoan ? ' • ' + escTn(r.ChanDoan) : ''}</div>
      </td>
      <td class="p-2 text-right whitespace-nowrap">
        <div class="font-semibold text-slate-800">${Number(r.TongTien || 0).toLocaleString('vi-VN')} đ</div>
        <div class="text-[10px] text-slate-500">BN trả: ${Number(r.SoTienPhaiTra || 0).toLocaleString('vi-VN')} đ</div>
      </td>
      <td class="p-2 text-right font-extrabold text-teal-700 whitespace-nowrap">${Number(r.GiamBHYT || 0).toLocaleString('vi-VN')} đ</td>
      <td class="p-2">
        ${r.hop_le
          ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Hợp lệ gửi BHXH</span>'
          : `<div class="space-y-0.5">${(r.canh_bao || []).map(w => `<div class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">⚠️ ${escTn(w)}</div>`).join('')}</div>`}
      </td>
    </tr>`).join('');
}

async function exportXml() {
  const ym = getSelectedXmlMonth();
  const tuyen = document.getElementById('xml_tuyen')?.value || 'all';
  const xml = await api(`/cashier/bhyt/quyet-toan-xml?thang=${encodeURIComponent(ym)}&tuyen=${encodeURIComponent(tuyen)}`, 'GET', null, true);
  window._lastXmlRaw = typeof xml === 'string' ? xml : String(xml || '');
  setTnTxt('xmlFileLabel', `quyet-toan-bhyt-${ym}.xml`);
  const box = document.getElementById('xmlBox');
  if (box) box.textContent = window._lastXmlRaw;
  document.getElementById('xmlPreviewWrap')?.classList.remove('hidden');
  toast(`Đã kết xuất XML quyết toán kỳ ${ym}`, true);
}

async function downloadXmlFile() {
  const ym = getSelectedXmlMonth();
  if (!window._lastXmlRaw || !window._lastXmlRaw.includes(`<KY_QUYET_TOAN>${ym}</KY_QUYET_TOAN>`)) {
    await exportXml();
  }
  if (!window._lastXmlRaw) return toast('Không có nội dung XML để tải', false);
  const blob = new Blob([window._lastXmlRaw], { type: 'application/xml;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `quyet-toan-bhyt-${ym}.xml`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
  toast(`Đã tải xuống file quyet-toan-bhyt-${ym}.xml`, true);
}

async function copyXmlContent() {
  if (!window._lastXmlRaw) return;
  try {
    await navigator.clipboard.writeText(window._lastXmlRaw);
    toast('Đã sao chép toàn bộ mã XML vào clipboard', true);
  } catch (e) {
    toast('Không thể sao chép tự động, vui lòng bôi đen copy thủ công', false);
  }
}

function printXmlSettlementReport() {
  const ym = getSelectedXmlMonth();
  const s = window._xmlPreviewSummary || {};
  const rows = window._xmlPreviewRows || [];
  const w = window.open('', '_blank', 'width=920,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Bang_Ke_Quyet_Toan_BHYT_${ym}</title>
  <style>@page{size:A4 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:12.5px;color:#0f172a;line-height:1.4}
  h2{text-align:center;color:#0F4C81;margin:0 0 4px}table{width:100%;border-collapse:collapse;margin-top:10px}
  th,td{border:1px solid #94a3b8;padding:5px 6px;text-align:left}th{background:#f1f5f9}.num{text-align:right;font-weight:700}</style></head><body>
  <h2>BẢNG KÊ TỔNG HỢP HỒ SƠ ĐỀ NGHỊ QUYẾT TOÁN BHYT (KỲ ${escTn(ym)})</h2>
  <div style="text-align:center;font-size:11.5px;margin-bottom:10px">CSKCB: Bệnh viện MediCore (Mã 74001) • Số hồ sơ: <strong>${Number(s.so_ho_so || 0)}</strong> • Quỹ BHYT đề nghị: <strong>${Number(s.tong_bhyt_de_nghi || 0).toLocaleString('vi-VN')} đ</strong></div>
  <table><thead><tr><th>STT</th><th>Mã HĐ</th><th>Họ tên BN</th><th>Số thẻ BHYT</th><th>Mã ICD-10</th><th>Khoa / BS</th><th class="num">Tổng chi phí</th><th class="num">Quỹ BHYT trả</th><th class="num">BN trả</th></tr></thead><tbody>
  ${rows.map((r, i) => `<tr><td>${i + 1}</td><td>#${r.MaHoaDon}</td><td>${escTn(r.HoTen || '')}</td><td>${escTn(r.SoTheBHYT || '')}</td><td>${escTn(r.ma_icd10_chinh || '—')}</td><td>${escTn((r.TenKhoa || '') + (r.TenBacSi ? ' - BS. ' + r.TenBacSi : ''))}</td><td class="num">${Number(r.TongTien || 0).toLocaleString('vi-VN')} đ</td><td class="num">${Number(r.GiamBHYT || 0).toLocaleString('vi-VN')} đ</td><td class="num">${Number(r.SoTienPhaiTra || 0).toLocaleString('vi-VN')} đ</td></tr>`).join('') || '<tr><td colspan="9">Không có hồ sơ trong kỳ</td></tr>'}
  </tbody></table>
  <div style="display:flex;justify-content:space-between;margin-top:24px;text-align:center">
    <div style="width:30%"><strong>Người lập bảng kê</strong><br><span style="font-size:11px">(Ký, ghi rõ họ tên)</span></div>
    <div style="width:30%"><strong>Kế toán trưởng</strong><br><span style="font-size:11px">(Ký duyệt)</span></div>
    <div style="width:30%"><strong>Giám đốc Bệnh viện</strong><br><span style="font-size:11px">(Ký, đóng dấu)</span></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

window.onRoleSectionActivated = function(sectionId) {
  if (sectionId === 'sec-tn-xml') loadXmlSettlementPreview();
  if (sectionId === 'sec-tn-inpatient') loadInpatientBilling();
  if (sectionId === 'sec-tn-payroll') loadCashierPayroll();
};

// ==================== 5. KẾ TOÁN LƯƠNG & DUYỆT CHI (CHECKER) ====================
window._tnPayrollRows = [];
window._tnPayrollSummary = {};
window._pdmRow = null;

function roleLabelTn(r) {
  const m = {
    bacsi: { t: 'Bác sĩ', c: 'bg-sky-100 text-[#0F4C81]' },
    yta: { t: 'Y tá / ĐD', c: 'bg-teal-100 text-teal-800' },
    duocsi: { t: 'Dược sĩ', c: 'bg-purple-100 text-purple-800' },
    checkin: { t: 'Lễ tân', c: 'bg-amber-100 text-amber-800' },
    ktv_xn: { t: 'KTV XN', c: 'bg-indigo-100 text-indigo-800' },
    ktv_cdha: { t: 'KTV CĐHA', c: 'bg-cyan-100 text-cyan-800' },
    thungan: { t: 'Thu ngân', c: 'bg-emerald-100 text-emerald-800' },
    admin: { t: 'Admin', c: 'bg-slate-200 text-slate-800' },
  };
  return m[String(r || '').toLowerCase()] || { t: r || 'NV', c: 'bg-slate-100 text-slate-700' };
}

function payStatusBadgeTn(st) {
  if (st === 'da_chi_tra') return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✅ Đã chi trả</span>';
  if (st === 'da_duyet') return '<span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">✓ Đã duyệt chi</span>';
  if (st === 'cho_ketoan_duyet') return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">⏳ Chờ Kế toán duyệt</span>';
  return '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">📝 Nháp HR</span>';
}

function pickPayrollPeriod(thang, nam) {
  if (document.getElementById('tn_pay_month')) document.getElementById('tn_pay_month').value = String(thang);
  if (document.getElementById('tn_pay_year')) document.getElementById('tn_pay_year').value = String(nam);
  loadCashierPayroll();
}

async function loadCashierPayroll() {
  const mEl = document.getElementById('tn_pay_month');
  const yEl = document.getElementById('tn_pay_year');
  const m = Number(mEl?.value || 11);
  const y = Number(yEl?.value || 2026);
  const tbody = document.getElementById('tnPayrollBox');
  if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải bảng lương tháng ' + m + '/' + y + '...</td></tr>';

  const res = await api(`/cashier/luong/bang-luong?thang=${m}&nam=${y}`);
  const d = res?.data || {};
  let rows = d.rows || [];
  const periods = d.available_periods || [];

  // Tự động chọn kỳ gần nhất có dữ liệu nếu lần đầu mở trúng tháng trống
  if (!rows.length && periods.length && !window._tnPayAutoSwitched) {
    window._tnPayAutoSwitched = true;
    const p = periods[0];
    if (mEl) mEl.value = String(p.thang);
    if (yEl) yEl.value = String(p.nam);
    return loadCashierPayroll();
  }

  window._tnPayrollRows = rows;
  window._tnPayrollSummary = d;

  // Update 4 KPI cards
  setTnTxt('payKpiTotal', Number(d.total_payroll || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('payKpiStaffCnt', rows.length);
  setTnTxt('payKpiTotalKpi', Number(d.total_kpi || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('payKpiPending', Number(d.pending_count || 0));
  setTnTxt('payKpiApproved', Number(d.approved_only_count || 0));
  setTnTxt('payKpiPaid', Number(d.paid_count || 0));
  setTnTxt('payKpiDraft', Number(d.draft_count || 0));

  const pBox = document.getElementById('tnPayPeriodsBox');
  if (pBox) {
    pBox.innerHTML = periods.length
      ? periods.map(p => `<button type="button" onclick="pickPayrollPeriod(${p.thang}, ${p.nam})" class="px-2 py-0.5 rounded-full font-bold text-[10px] ${(Number(p.thang) === m && Number(p.nam) === y) ? 'bg-purple-700 text-white' : 'bg-white border border-purple-200 text-purple-800 hover:bg-purple-50'}">T${p.thang}/${p.nam} (${p.cnt} NV)</button>`).join('')
      : '<span class="text-slate-400">Chưa có kỳ lương nào</span>';
  }

  renderCashierPayrollTable();
}

function quickFilterPayroll(status) {
  if (document.getElementById('tn_pay_status')) document.getElementById('tn_pay_status').value = status;
  renderCashierPayrollTable();
}

function resetPayrollFilters() {
  if (document.getElementById('tn_pay_q')) document.getElementById('tn_pay_q').value = '';
  if (document.getElementById('tn_pay_role')) document.getElementById('tn_pay_role').value = 'all';
  if (document.getElementById('tn_pay_status')) document.getElementById('tn_pay_status').value = 'all';
  if (document.getElementById('tn_pay_sort')) document.getElementById('tn_pay_sort').value = 'income';
  renderCashierPayrollTable();
}

function renderCashierPayrollTable() {
  const tbody = document.getElementById('tnPayrollBox');
  if (!tbody) return;
  const all = window._tnPayrollRows || [];
  const q = (document.getElementById('tn_pay_q')?.value || '').trim().toLowerCase();
  const roleF = document.getElementById('tn_pay_role')?.value || 'all';
  const stF = document.getElementById('tn_pay_status')?.value || 'all';
  const sortBy = document.getElementById('tn_pay_sort')?.value || 'income';

  let rows = all.filter(r => {
    if (roleF !== 'all' && String(r.VaiTro || '').toLowerCase() !== roleF) return false;
    if (stF !== 'all' && r.trang_thai !== stF) return false;
    if (q) {
      const hay = [r.HoTen, r.email, r.sdt, r.VaiTro, r.TenKhoa, r.ghi_chu].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (sortBy === 'days') rows.sort((a, b) => Number(b.so_ngay_cong || 0) - Number(a.so_ngay_cong || 0));
  else if (sortBy === 'name') rows.sort((a, b) => String(a.HoTen || '').localeCompare(String(b.HoTen || '')));
  else rows.sort((a, b) => Number(b.tong_thu_nhap || 0) - Number(a.tong_thu_nhap || 0));

  setTnTxt('payCountSummary', `Đang hiển thị ${rows.length} / ${all.length} phiếu lương`);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có phiếu lương nào khớp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const rl = roleLabelTn(r.VaiTro);
    const trucTot = Number(r.so_ca_truc_thuong || 0) + Number(r.so_ca_truc_cuoi_tuan || 0) + Number(r.so_ca_truc_le || 0);
    return `<tr class="border-b last:border-0 ${r.trang_thai === 'cho_ketoan_duyet' ? 'bg-amber-50/30' : 'hover:bg-slate-50/70'}">
      <td class="p-2">
        <div class="font-bold text-slate-900">${escTn(r.HoTen)} <span class="ml-1 px-1.5 py-0.5 rounded font-bold text-[9px] ${rl.c}">${rl.t}</span></div>
        <div class="text-[10px] text-slate-500">${escTn(r.email || '—')}${r.TenKhoa ? ' • ' + escTn(r.TenKhoa) : ''}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-800">${Number(r.so_ngay_cong || 0)} ngày công</div>
        <div class="text-[10px] text-slate-500">Trực 24/7: <strong>${trucTot}</strong> ca (${Number(r.so_ca_truc_thuong || 0)}T/${Number(r.so_ca_truc_cuoi_tuan || 0)}CT/${Number(r.so_ca_truc_le || 0)}L)</div>
      </td>
      <td class="p-2">
        <div class="text-[11px] font-semibold text-slate-700">Khám: <strong>${Number(r.so_ca_kham_hoan_thanh || 0)}</strong> ca</div>
        <div class="text-[10px] text-slate-500">CLS: <strong>${Number(r.so_phieu_cls || 0)}</strong> phiếu</div>
      </td>
      <td class="p-2 text-right whitespace-nowrap">
        <div class="font-semibold text-slate-800">${Number(r.luong_co_ban || 0).toLocaleString('vi-VN')} đ</div>
        <div class="text-[10px] text-slate-500">Phụ cấp: +${Number(r.tong_phu_cap || 0).toLocaleString('vi-VN')} đ</div>
      </td>
      <td class="p-2 text-right whitespace-nowrap">
        <div class="text-[10px] text-teal-700 font-bold">KPI: +${Number(r.thu_lao_kpi || 0).toLocaleString('vi-VN')} đ</div>
        <div class="font-extrabold text-purple-800 text-[13px]">${Number(r.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</div>
      </td>
      <td class="p-2">
        <div>${payStatusBadgeTn(r.trang_thai)}</div>
        ${r.ngay_duyet ? `<div class="text-[10px] text-slate-500 mt-0.5">${escTn(String(r.ngay_duyet).slice(0, 16))}</div>` : ''}
      </td>
      <td class="p-2 text-center">
        <div class="flex flex-wrap justify-center gap-1">
          <button type="button" onclick="openPayrollModal(${r.id})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px]">Chi tiết</button>
          ${r.trang_thai === 'cho_ketoan_duyet' ? `<button type="button" onclick="cashierPayStatus(${r.id},'da_duyet')" class="px-2 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-[10px]">Duyệt chi</button><button type="button" onclick="cashierPayStatus(${r.id},'nhap')" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[10px]">Trả HR</button>` : ''}
          ${r.trang_thai === 'da_duyet' ? `<button type="button" onclick="cashierPayStatus(${r.id},'da_chi_tra')" class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px]">Chi trả</button>` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openPayrollModal(id) {
  const r = (window._tnPayrollRows || []).find(x => Number(x.id) === Number(id));
  if (!r) return;
  window._pdmRow = r;
  const rl = roleLabelTn(r.VaiTro);
  setTnTxt('pdmTitle', `Phiếu lương #${r.id} — ${r.HoTen}`);
  setTnTxt('pdmSub', `Kỳ Tháng ${r.thang}/${r.nam} • Vai trò: ${rl.t} • ${r.email || ''}`);
  const body = document.getElementById('pdmBody');
  if (body) {
    body.innerHTML = `
      <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
        <div><span class="text-slate-500">Họ tên:</span> <strong class="text-slate-900">${escTn(r.HoTen)}</strong></div>
        <div><span class="text-slate-500">SĐT / Khoa:</span> <strong>${escTn(r.sdt || '—')}</strong>${r.TenKhoa ? ' • ' + escTn(r.TenKhoa) : ''}</div>
        <div><span class="text-slate-500">Ngày công chuẩn:</span> <strong>${Number(r.so_ngay_cong || 0)} ngày</strong></div>
        <div><span class="text-slate-500">Trực 24/7:</span> <strong>${Number(r.so_ca_truc_thuong || 0)} thường • ${Number(r.so_ca_truc_cuoi_tuan || 0)} cuối tuần • ${Number(r.so_ca_truc_le || 0)} lễ</strong></div>
        <div><span class="text-slate-500">Số ca khám xong:</span> <strong>${Number(r.so_ca_kham_hoan_thanh || 0)} ca</strong></div>
        <div><span class="text-slate-500">Số phiếu CLS:</span> <strong>${Number(r.so_phieu_cls || 0)} phiếu</strong></div>
      </div>
      <div class="p-3 rounded-xl border border-purple-200 bg-purple-50/40 space-y-1.5">
        <div class="flex justify-between"><span>Lương cơ bản:</span><strong>${Number(r.luong_co_ban || 0).toLocaleString('vi-VN')} đ</strong></div>
        <div class="flex justify-between"><span>Tổng phụ cấp (Trực / Chức vụ / Ăn ca):</span><strong>+ ${Number(r.tong_phu_cap || 0).toLocaleString('vi-VN')} đ</strong></div>
        <div class="flex justify-between"><span>Thù lao KPI (Khám / CLS):</span><strong class="text-teal-700">+ ${Number(r.thu_lao_kpi || 0).toLocaleString('vi-VN')} đ</strong></div>
        <div class="flex justify-between pt-2 border-t border-purple-200 text-sm"><strong>TỔNG THỰC NHẬN:</strong><strong class="text-purple-800">${Number(r.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</strong></div>
      </div>
      <div class="flex items-center justify-between p-2.5 rounded-xl bg-white border border-slate-200">
        <span>Trạng thái hiện tại: ${payStatusBadgeTn(r.trang_thai)}</span>
        <span class="text-slate-500">${r.NguoiDuyet ? 'Duyệt bởi: ' + escTn(r.NguoiDuyet) : (r.ngay_duyet ? String(r.ngay_duyet).slice(0, 16) : 'Chưa duyệt')}</span>
      </div>`;
  }
  document.getElementById('payrollDetailModal')?.classList.remove('hidden');
}

function closePayrollModal() {
  window._pdmRow = null;
  document.getElementById('payrollDetailModal')?.classList.add('hidden');
}

function printSinglePayslip(r) {
  const w = window.open('', '_blank', 'width=760,height=720');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_Luong_${r.id}</title>
  <style>@page{size:A5 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:13px;color:#0f172a;line-height:1.45}
  h2{text-align:center;color:#0F4C81;margin:4px 0 10px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #94a3b8;padding:6px 8px}.num{text-align:right;font-weight:700}</style></head><body>
  <h2>PHIẾU LƯƠNG CÁ NHÂN — THÁNG ${r.thang}/${r.nam}</h2>
  <div><strong>Họ tên:</strong> ${escTn(r.HoTen)} • <strong>Vai trò:</strong> ${roleLabelTn(r.VaiTro).t} • <strong>Email:</strong> ${escTn(r.email || '')}</div>
  <table style="margin-top:10px"><thead><tr><th>Khoản mục</th><th class="num">Chi tiết / Số tiền</th></tr></thead><tbody>
    <tr><td>Ngày công &amp; Trực 24/7</td><td class="num">${Number(r.so_ngay_cong || 0)} ngày công • ${Number(r.so_ca_truc_thuong || 0)}T / ${Number(r.so_ca_truc_cuoi_tuan || 0)}CT / ${Number(r.so_ca_truc_le || 0)}L</td></tr>
    <tr><td>Lương cơ bản</td><td class="num">${Number(r.luong_co_ban || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr><td>Tổng phụ cấp</td><td class="num">+ ${Number(r.tong_phu_cap || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr><td>Thù lao KPI (${Number(r.so_ca_kham_hoan_thanh || 0)} khám, ${Number(r.so_phieu_cls || 0)} CLS)</td><td class="num">+ ${Number(r.thu_lao_kpi || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr style="background:#f8fafc"><td><strong>TỔNG THỰC NHẬN</strong></td><td class="num" style="color:#0F4C81;font-size:15px">${Number(r.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</td></tr>
  </tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

function printPayrollSummaryA4() {
  const d = window._tnPayrollSummary || {};
  const rows = window._tnPayrollRows || [];
  const w = window.open('', '_blank', 'width=940,height=860');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Bang_Luong_T${d.thang}_${d.nam}</title>
  <style>@page{size:A4 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:12px;color:#0f172a}
  h2{text-align:center;color:#0F4C81;margin:0 0 6px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #94a3b8;padding:4px 6px}th{background:#f1f5f9}.num{text-align:right;font-weight:700}</style></head><body>
  <h2>BẢNG TỔNG HỢP LƯƠNG NHÂN SỰ — THÁNG ${d.thang || ''}/${d.nam || ''}</h2>
  <div style="text-align:center;margin-bottom:8px">Tổng nhân sự: <strong>${rows.length}</strong> • Tổng quỹ lương: <strong>${Number(d.total_payroll || 0).toLocaleString('vi-VN')} đ</strong></div>
  <table><thead><tr><th>STT</th><th>Họ tên</th><th>Vai trò</th><th class="num">Công</th><th class="num">Lương CB</th><th class="num">Phụ cấp</th><th class="num">KPI</th><th class="num">Tổng thực nhận</th><th>Trạng thái</th></tr></thead><tbody>
  ${rows.map((r, i) => `<tr><td>${i + 1}</td><td>${escTn(r.HoTen)}</td><td>${roleLabelTn(r.VaiTro).t}</td><td class="num">${Number(r.so_ngay_cong || 0)}</td><td class="num">${Number(r.luong_co_ban || 0).toLocaleString('vi-VN')}</td><td class="num">${Number(r.tong_phu_cap || 0).toLocaleString('vi-VN')}</td><td class="num">${Number(r.thu_lao_kpi || 0).toLocaleString('vi-VN')}</td><td class="num">${Number(r.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</td><td>${escTn(r.trang_thai)}</td></tr>`).join('')}
  </tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

async function cashierPayStatus(id, status) {
  let ghiChu = null;
  if (status === 'nhap') {
    ghiChu = prompt('Nhập lý do trả lại HR (tùy chọn):', 'Kiểm tra lại số ngày công / phụ cấp');
    if (ghiChu === null) return;
  }
  const r = await api(`/cashier/luong/bang-luong/${id}/trang-thai`, 'PATCH', { trang_thai: status, ghi_chu: ghiChu });
  toast(r?.message || 'Đã cập nhật trạng thái phiếu lương', !!r?.success);
  if (r?.success) {
    await Promise.all([loadCashierPayroll(), init()]);
  }
}
init();
loadCashierPayroll();
loadInpatientBilling();
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) init();
}, 15000);

window._inpatientBillingRows = [];
window._ibmRow = null;
window._inpPillFilter = 'all';

async function loadInpatientBilling() {
  const box = document.getElementById('inpatientBillingBox');
  if (box) box.innerHTML = '<div class="col-span-full p-6 text-center text-slate-400">Đang tải hồ sơ viện phí nội trú...</div>';
  const r = await api('/noi-tru/bang-ke-tam-ung');
  const rows = r?.data || [];
  window._inpatientBillingRows = rows;

  // Populate zone dropdown dynamically
  const zSel = document.getElementById('tn_inp_zone');
  if (zSel) {
    const cur = zSel.value;
    const zones = Array.from(new Set(rows.map(x => x.TenKhu).filter(Boolean))).sort();
    zSel.innerHTML = `<option value="">Tất cả Khu điều trị (${zones.length})</option>` + zones.map(z => `<option value="${escTn(z)}">${escTn(z)}</option>`).join('');
    if (cur) zSel.value = cur;
  }

  renderInpatientBillingTable();
}

function setInpPillFilter(mode) {
  window._inpPillFilter = mode;
  const styles = {
    all:            { on: 'bg-indigo-700 text-white border border-indigo-700', idle: 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200' },
    cho_quyet_toan: { on: 'bg-rose-600 text-white border border-rose-600',     idle: 'bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200' },
    dang_dieu_tri:  { on: 'bg-indigo-600 text-white border border-indigo-600', idle: 'bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200' },
    need_more:      { on: 'bg-amber-600 text-white border border-amber-600',   idle: 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200' },
    settled:        { on: 'bg-emerald-600 text-white border border-emerald-600', idle: 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200' },
  };
  Object.keys(styles).forEach(k => {
    const el = document.getElementById('inpPill_' + k);
    if (el) el.className = `px-3 py-1.5 rounded-full font-bold transition ${k === mode ? styles[k].on : styles[k].idle}`;
  });
  renderInpatientBillingTable();
}

function resetInpatientFilters() {
  if (document.getElementById('tn_inp_q')) document.getElementById('tn_inp_q').value = '';
  if (document.getElementById('tn_inp_zone')) document.getElementById('tn_inp_zone').value = '';
  if (document.getElementById('tn_inp_sort')) document.getElementById('tn_inp_sort').value = 'priority';
  setInpPillFilter('all');
}

function renderInpatientBillingTable() {
  const box = document.getElementById('inpatientBillingBox');
  if (!box) return;
  const all = window._inpatientBillingRows || [];

  // Update summary numbers
  const activeCnt = all.filter(x => x.TrangThai === 'dang_dieu_tri' && x.TrangThaiHoaDon !== 'paid').length;
  const waitSettleCnt = all.filter(x => x.TrangThai === 'cho_quyet_toan' && x.TrangThaiHoaDon !== 'paid').length;
  const settledCnt = all.filter(x => x.TrangThaiHoaDon === 'paid' || x.TrangThai === 'da_xuat_vien').length;
  const totalAdv = all.reduce((s, x) => s + Number(x.tong_tam_ung || 0), 0);
  const totalCost = all.reduce((s, x) => s + Number(x.tong_chi_phi_tam_tinh || 0), 0);
  const needMoreRows = all.filter(x => x.TrangThaiHoaDon !== 'paid' && Number(x.chenh_lech_quyet_toan || 0) > 0);
  const needMoreAmt = needMoreRows.reduce((s, x) => s + Number(x.chenh_lech_quyet_toan || 0), 0);

  setTnTxt('inpKpiTotal', all.length);
  setTnTxt('inpKpiActive', activeCnt);
  setTnTxt('inpKpiSettled', settledCnt);
  setTnTxt('inpKpiWaitSettle', waitSettleCnt);
  setTnTxt('inpKpiTotalAdv', totalAdv.toLocaleString('vi-VN') + ' đ');
  setTnTxt('inpKpiTotalCost', totalCost.toLocaleString('vi-VN') + ' đ');
  setTnTxt('inpKpiNeedMoreCnt', needMoreRows.length);
  setTnTxt('inpKpiNeedMoreAmt', needMoreAmt.toLocaleString('vi-VN') + ' đ');

  const q = (document.getElementById('tn_inp_q')?.value || '').trim().toLowerCase();
  const mode = window._inpPillFilter || 'all';
  const zF = document.getElementById('tn_inp_zone')?.value || '';
  const sortBy = document.getElementById('tn_inp_sort')?.value || 'priority';

  let rows = all.filter(x => {
    const settled = x.TrangThaiHoaDon === 'paid' || x.TrangThai === 'da_xuat_vien';
    const diff = Number(x.chenh_lech_quyet_toan || 0);
    if (mode === 'cho_quyet_toan' && (settled || x.TrangThai !== 'cho_quyet_toan')) return false;
    if (mode === 'dang_dieu_tri' && (settled || x.TrangThai !== 'dang_dieu_tri')) return false;
    if (mode === 'settled' && !settled) return false;
    if (mode === 'need_more' && (settled || diff <= 0)) return false;
    if (zF && (x.TenKhu || '') !== zF) return false;
    if (q) {
      const hay = [`#${x.MaNhapVien}`, `NV #${x.MaNhapVien}`, x.TenBenhNhan, x.SdtBenhNhan, x.ma_so_kham, x.BHYT, x.TenKhu, x.TenPhong, `Giường ${x.MaGiuong}`, x.TenBacSi, x.TenKhoa].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (sortBy === 'deficit') rows.sort((a, b) => Number(b.chenh_lech_quyet_toan || 0) - Number(a.chenh_lech_quyet_toan || 0));
  else if (sortBy === 'newest') rows.sort((a, b) => Number(b.MaNhapVien || 0) - Number(a.MaNhapVien || 0));

  setTnTxt('inpCountSummary', `Đang hiển thị ${rows.length} / ${all.length} hồ sơ giường bệnh nội trú`);

  if (!rows.length) {
    box.innerHTML = '<div class="col-span-full p-8 text-center rounded-2xl border border-dashed border-indigo-200 text-slate-400">Không có hồ sơ giường bệnh nội trú nào phù hợp bộ lọc.</div>';
    return;
  }

  box.innerHTML = rows.map(x => {
    const settled = x.TrangThaiHoaDon === 'paid';
    const isWaitSettle = !settled && x.TrangThai === 'cho_quyet_toan';
    const total = Number(x.tong_chi_phi_tam_tinh || 0);
    const bhyt = Number(x.bhyt_chi_tra || 0);
    const netNeed = Math.max(0, total - bhyt);
    const adv = Number(x.tong_tam_ung || 0);
    const diff = Number(x.chenh_lech_quyet_toan || 0);
    const covPct = netNeed > 0 ? Math.min(100, Math.round((adv / netNeed) * 100)) : 100;

    const cardBorder = isWaitSettle ? 'border-rose-300 bg-rose-50/20' : (settled ? 'border-emerald-200 bg-emerald-50/15' : 'border-indigo-200 bg-white');
    const topStrip = isWaitSettle
      ? 'bg-rose-600 text-white'
      : (settled ? 'bg-emerald-600 text-white' : 'bg-indigo-700 text-white');
    const stText = settled ? '✓ ĐÃ QUYẾT TOÁN RA VIỆN' : (isWaitSettle ? '⏳ CHỜ QUYẾT TOÁN RA VIỆN' : '🛏️ ĐANG ĐIỀU TRỊ NỘI TRÚ');

    const diffBanner = settled
      ? '<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold">Đã tất toán viện phí</span>'
      : (diff > 0
        ? `<span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 font-extrabold">Thiếu cần thu: ${diff.toLocaleString('vi-VN')} đ</span>`
        : (diff < 0
          ? `<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold">Dư hoàn lại BN: ${Math.abs(diff).toLocaleString('vi-VN')} đ</span>`
          : '<span class="px-2.5 py-1 rounded-lg bg-teal-100 text-teal-800 font-extrabold">Đã bù trừ đủ (0 đ)</span>'));

    return `
      <div class="rounded-2xl border-2 ${cardBorder} overflow-hidden shadow-xs flex flex-col justify-between">
        <!-- Dải đầu thẻ Giường bệnh -->
        <div class="${topStrip} px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
          <div class="font-extrabold flex items-center gap-1.5">
            <span>NV #${x.MaNhapVien}</span>
            <span class="opacity-75">•</span>
            <span>${escTn(x.TenKhu || 'Nội trú')}</span>
          </div>
          <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold">${stText}</span>
        </div>

        <!-- Nội dung thẻ -->
        <div class="p-3.5 space-y-3 flex-1">
          <!-- Bệnh nhân & Phòng/Giường -->
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-extrabold text-sm text-slate-900">${escTn(x.TenBenhNhan || ('BN #' + x.MaBenhNhan))}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">
                ${escTn(x.SdtBenhNhan || '—')}${x.ma_so_kham ? ' • ' + escTn(x.ma_so_kham) : ''}${x.BHYT ? ` • <strong class="text-teal-700">BHYT: ${escTn(x.BHYT)}</strong>` : ' • Dịch vụ'}
              </div>
              <div class="text-[11px] text-indigo-800 font-semibold mt-0.5">
                ${escTn(x.TenPhong || 'Phòng')} — Giường ${x.MaGiuong || '—'} (${Number(x.so_ngay_nam || 1)} ngày) ${x.TenBacSi ? '• BS. ' + escTn(x.TenBacSi) : ''}
              </div>
            </div>
            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold shrink-0 ${x.duoc_bhyt_chi_tra ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-amber-50 text-amber-800 border border-amber-200'}">
              ${x.duoc_bhyt_chi_tra ? 'Phòng BHYT' : 'Phòng Yêu cầu'}
            </span>
          </div>

          <!-- 3 ô tách bạch Giường / CLS / Thuốc nội trú -->
          <div class="grid grid-cols-3 gap-2">
            <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
              <div class="text-[10px] text-slate-500">🛏️ Tiền giường</div>
              <div class="font-extrabold text-slate-800 mt-0.5">${Number(x.tien_giuong_tam_tinh || 0).toLocaleString('vi-VN')} đ</div>
            </div>
            <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
              <div class="text-[10px] text-slate-500">🧪 CLS Nội trú</div>
              <div class="font-extrabold text-slate-800 mt-0.5">${Number(x.tien_cls || 0).toLocaleString('vi-VN')} đ</div>
            </div>
            <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
              <div class="text-[10px] text-slate-500">💊 Thuốc FEFO</div>
              <div class="font-extrabold text-slate-800 mt-0.5">${Number(x.tien_thuoc_noi_tru || 0).toLocaleString('vi-VN')} đ</div>
            </div>
          </div>

          <!-- Thanh tiến độ Bù trừ Tạm ứng -->
          <div class="p-2.5 rounded-xl bg-indigo-50/50 border border-indigo-100 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
              <span class="text-slate-700">Đã tạm ứng (<strong>${Number(x.so_lan_tam_ung || 0)} đợt</strong>): <strong class="text-emerald-700">${adv.toLocaleString('vi-VN')} đ</strong></span>
              <span class="text-slate-600">Tổng phí: <strong class="text-indigo-800">${total.toLocaleString('vi-VN')} đ</strong>${bhyt > 0 ? ` (BHYT -${bhyt.toLocaleString('vi-VN')}đ)` : ''}</span>
            </div>
            <div class="w-full h-2 rounded-full bg-white border border-indigo-100 overflow-hidden">
              <div class="h-full ${settled || covPct >= 100 ? 'bg-emerald-500' : (covPct >= 50 ? 'bg-indigo-500' : 'bg-rose-500')} rounded-full" style="width:${settled ? 100 : covPct}%"></div>
            </div>
          </div>
        </div>

        <!-- Thanh chân thẻ: Chênh lệch & Nút thao tác -->
        <div class="px-3.5 py-2.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div>${diffBanner}</div>
          <div class="flex flex-wrap gap-1.5">
            <button type="button" onclick="openInpatientModal(${x.MaNhapVien})" class="px-3 py-1.5 rounded-xl ${settled ? 'bg-slate-200 hover:bg-slate-300 text-slate-800' : (isWaitSettle ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-indigo-700 hover:bg-indigo-800 text-white')} font-bold text-[11px]">
              ${settled ? 'Xem bảng kê' : (isWaitSettle ? '✓ Quyết toán & Ra viện' : '+ Tạm ứng / Bảng kê')}
            </button>
            <button type="button" onclick="printInpatientSettlementPdf(${x.MaNhapVien})" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[11px]">🖨️ PDF</button>
          </div>
        </div>
      </div>`;
  }).join('');
}

function openInpatientModal(maNhapVien) {
  const x = (window._inpatientBillingRows || []).find(r => Number(r.MaNhapVien) === Number(maNhapVien));
  if (!x) return toast('Không tìm thấy hồ sơ nội trú', false);
  window._ibmRow = x;
  const settled = x.TrangThaiHoaDon === 'paid';
  const diff = Number(x.chenh_lech_quyet_toan || 0);

  setTnTxt('ibmTitle', `Hồ sơ Nội trú NV #${x.MaNhapVien} — ${x.TenBenhNhan || ''}`);
  setTnTxt('ibmSub', `${x.TenKhu || 'Nội trú'} • ${x.TenPhong || ''} (Giường ${x.MaGiuong || '—'}) • ${Number(x.so_ngay_nam || 1)} ngày nằm • HĐ #${x.MaHoaDon || 'Chưa tạo'}`);

  const meta = document.getElementById('ibmMeta');
  if (meta) {
    meta.innerHTML = `
      <div><span class="text-slate-500">Bệnh nhân:</span> <strong class="text-slate-900">${escTn(x.TenBenhNhan || '—')}</strong> (${escTn(x.SdtBenhNhan || '—')})</div>
      <div><span class="text-slate-500">Thẻ BHYT / Mã sổ:</span> <strong class="text-teal-700">${escTn(x.BHYT || 'Không có')}</strong> ${x.ma_so_kham ? '• ' + escTn(x.ma_so_kham) : ''}</div>
      <div><span class="text-slate-500">Khoa / BS điều trị:</span> <strong>${escTn(x.TenKhoa || '—')}</strong> ${x.TenBacSi ? '• BS. ' + escTn(x.TenBacSi) : ''}</div>
      <div><span class="text-slate-500">Nhập / Ra viện:</span> <strong>${escTn(String(x.NgayNhapVien || '—').slice(0, 16))}</strong> → <strong>${escTn(String(x.NgayXuatVien || 'Đang điều trị').slice(0, 16))}</strong></div>`;
  }

  setTnTxt('ibmCostSplit', `Trong BHYT: ${Number(x.chi_phi_trong_bhyt || 0).toLocaleString('vi-VN')} đ • Dịch vụ yêu cầu: ${Number(x.chi_phi_yeu_cau || 0).toLocaleString('vi-VN')} đ`);

  const items = x.chi_tiet_chi_phi || [];
  const costTbody = document.getElementById('ibmCostTbody');
  if (costTbody) {
    costTbody.innerHTML = items.length
      ? items.map(it => `<tr class="border-b last:border-0">
          <td class="p-2 font-medium text-slate-800">${escTn(it.TenHienThi || it.Loai || 'Chi phí')}</td>
          <td class="p-2 text-center">${it.duoc_bhyt_chi_tra ? '<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 font-bold text-[9px]">BHYT</span>' : '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 font-bold text-[9px]">Yêu cầu</span>'}</td>
          <td class="p-2 text-center">${Number(it.SoLuong || 1)}</td>
          <td class="p-2 text-right">${Number(it.DonGia || 0).toLocaleString('vi-VN')} đ</td>
          <td class="p-2 text-right font-bold text-slate-900">${Number(it.ThanhTien || 0).toLocaleString('vi-VN')} đ</td>
        </tr>`).join('')
      : '<tr><td colspan="5" class="p-3 text-center text-slate-400">Chưa có chi tiết khoản phí phát sinh.</td></tr>';
  }

  const advs = x.lich_su_tam_ung || [];
  setTnTxt('ibmAdvCnt', advs.length);
  const advBox = document.getElementById('ibmAdvHistory');
  if (advBox) {
    advBox.innerHTML = advs.length
      ? advs.map((a, i) => {
          const pmInfo = pmLabelTn(a.PhuongThuc);
          return `<div class="p-2 rounded-lg bg-slate-50 border border-slate-200 flex flex-wrap justify-between items-center gap-2 text-[11px]">
            <span><strong>Đợt ${i + 1}</strong> • GD #${a.MaThanhToan} • ${escTn(String(a.ThoiDiem || '').slice(0, 16))}</span>
            <span class="flex items-center gap-2"><span class="px-1.5 py-0.5 rounded font-bold text-[10px] ${pmInfo.cls}">${pmInfo.txt}</span><strong class="text-emerald-700">${Number(a.SoTien || 0).toLocaleString('vi-VN')} đ</strong></span>
          </div>`;
        }).join('')
      : '<div class="p-2.5 rounded-lg bg-slate-50 border border-dashed text-slate-400 text-[11px]">Chưa có đợt tạm ứng nào được ghi nhận.</div>';
  }

  setTnTxt('ibmSumCost', Number(x.tong_chi_phi_tam_tinh || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('ibmSumBhyt', '- ' + Number(x.bhyt_chi_tra || 0).toLocaleString('vi-VN') + ' đ');
  setTnTxt('ibmSumAdv', Number(x.tong_tam_ung || 0).toLocaleString('vi-VN') + ' đ');
  const diffEl = document.getElementById('ibmSumDiff');
  if (diffEl) {
    if (diff > 0) {
      diffEl.textContent = 'Thu thêm ' + diff.toLocaleString('vi-VN') + ' đ';
      diffEl.className = 'font-extrabold text-sm text-rose-700';
    } else if (diff < 0) {
      diffEl.textContent = 'Hoàn ' + Math.abs(diff).toLocaleString('vi-VN') + ' đ';
      diffEl.className = 'font-extrabold text-sm text-emerald-700';
    } else {
      diffEl.textContent = 'Đủ (0 đ)';
      diffEl.className = 'font-extrabold text-sm text-teal-700';
    }
  }

  document.getElementById('ibmActionArea')?.classList.toggle('hidden', settled);
  if (document.getElementById('ibm_adv_amt')) {
    document.getElementById('ibm_adv_amt').value = diff > 0 ? Math.max(100000, Math.round(diff)) : 2000000;
  }
  if (document.getElementById('ibm_extra_cost')) document.getElementById('ibm_extra_cost').value = 0;

  document.getElementById('inpatientBillingModal')?.classList.remove('hidden');
}

function closeInpatientModal() {
  window._ibmRow = null;
  document.getElementById('inpatientBillingModal')?.classList.add('hidden');
}

function setInpAdvAmt(val) {
  const inp = document.getElementById('ibm_adv_amt');
  if (!inp) return;
  if (val === 'deficit') {
    const diff = Number(window._ibmRow?.chenh_lech_quyet_toan || 0);
    inp.value = diff > 0 ? Math.round(diff) : 1000000;
  } else {
    inp.value = Number(val);
  }
}

async function collectAdvanceFromModal() {
  if (!window._ibmRow) return;
  const maNhapVien = window._ibmRow.MaNhapVien;
  const soTien = +document.getElementById('ibm_adv_amt')?.value;
  const pm = document.getElementById('ibm_adv_pm')?.value || 'tien_mat';
  if (!soTien || soTien < 1000) return toast('Vui lòng nhập số tiền tạm ứng hợp lệ (>= 1.000đ)', false);
  const idem = `ADV-${maNhapVien}-${Date.now()}`;
  const r = await api(`/noi-tru/${maNhapVien}/tam-ung`, 'POST', { so_tien: soTien, phuong_thuc: pm, khoa_idempotency: idem });
  toast(r?.message || 'Đã ghi nhận tạm ứng', !!r?.success);
  if (r?.success) {
    await Promise.all([loadInpatientBilling(), init()]);
    openInpatientModal(maNhapVien);
    printAdvanceReceiptPdf(maNhapVien, soTien, pm, r.data?.MaThanhToan);
  }
}

async function settleInpatientFromModal() {
  if (!window._ibmRow) return;
  const maNhapVien = window._ibmRow.MaNhapVien;
  const pm = document.getElementById('ibm_settle_pm')?.value || 'tien_mat';
  const extra = +document.getElementById('ibm_extra_cost')?.value || 0;
  if (!confirm(`Xác nhận chốt quyết toán viện phí cho hồ sơ nội trú NV #${maNhapVien}? Hệ thống sẽ bù trừ tạm ứng, cập nhật hóa đơn và thông báo Y tá Khu / Bệnh nhân.`)) return;
  const r = await api(`/noi-tru/${maNhapVien}/quyet-toan`, 'POST', { phuong_thuc: pm, chi_phi_phat_sinh: extra });
  toast(r?.message || 'Đã quyết toán nội trú', !!r?.success);
  if (r?.success) {
    closeInpatientModal();
    await Promise.all([loadInpatientBilling(), init()]);
  }
}

function printAdvanceReceiptPdf(maNhapVien, soTien, pm, maGd) {
  const row = (window._inpatientBillingRows || []).find(x => Number(x.MaNhapVien) === Number(maNhapVien)) || {};
  const w = window.open('', '_blank', 'width=800,height=650');
  if (!w) return;
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Bien_Lai_Tam_Ung_${maNhapVien}</title>
  <style>@page{size:A5 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:13.5px;line-height:1.5;color:#111}h2{text-align:center;color:#0F4C81;margin:8px 0}</style></head><body>
  <div style="display:flex;justify-content:space-between;border-bottom:1.5px solid #0F4C81;padding-bottom:6px">
    <div><strong>BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT</strong></div><div>Mã GD: #${maGd || '-'} • Ngày: ${new Date().toLocaleString('vi-VN')}</div>
  </div>
  <h2>PHIẾU THU TẠM ỨNG VIỆN PHÍ NỘI TRÚ</h2>
  <div><strong>Họ tên người bệnh:</strong> ${row.TenBenhNhan || ''} (Hồ sơ NV #${maNhapVien})</div>
  <div><strong>Khu / Phòng / Giường:</strong> ${row.TenKhu || 'Nội trú'} • ${row.TenPhong || ''} • Giường ${row.MaGiuong || ''}</div>
  <div><strong>Số tiền tạm ứng đợt này:</strong> <strong style="font-size:16px;color:#0F4C81">${Number(soTien).toLocaleString('vi-VN')} đ</strong> (${pm === 'chuyen_khoan' ? 'Chuyển khoản' : 'Tiền mặt'})</div>
  <div><strong>Tổng tạm ứng đã đóng đến hiện tại:</strong> ${Number(row.tong_tam_ung || soTien).toLocaleString('vi-VN')} đ</div>
  <div style="display:flex;justify-content:space-between;margin-top:26px;text-align:center">
    <div style="width:45%"><strong>Người nộp tiền</strong><div style="font-style:italic;font-size:11.5px">(Ký, ghi rõ họ tên)</div></div>
    <div style="width:45%"><strong>Thu ngân</strong><div style="font-style:italic;font-size:11.5px">(Ký, đóng dấu)</div></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

function printInpatientSettlementPdf(maNhapVien) {
  const row = (window._inpatientBillingRows || []).find(x => Number(x.MaNhapVien) === Number(maNhapVien));
  if (!row) return;
  const diff = Number(row.chenh_lech_quyet_toan || 0);
  const w = window.open('', '_blank', 'width=850,height=800');
  if (!w) return;
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Quyet_Toan_Noi_Tru_${maNhapVien}</title>
  <style>@page{size:A4;margin:15mm}body{font-family:"Times New Roman",serif;font-size:13.5px;line-height:1.5;color:#111}h2{text-align:center;color:#0F4C81}table{width:100%;border-collapse:collapse;margin:12px 0}th,td{border:1px solid #94A3B8;padding:6px 8px;text-align:left}th{background:#F1F5F9}</style></head><body>
  <h2>BẢNG KÊ QUYẾT TOÁN VIỆN PHÍ NỘI TRÚ</h2>
  <div><strong>Bệnh nhân:</strong> ${row.TenBenhNhan || ''} • <strong>Hồ sơ NV:</strong> #${row.MaNhapVien} • <strong>BHYT:</strong> ${row.BHYT || 'Không'}</div>
  <div><strong>Phòng / Giường:</strong> ${row.TenPhong || ''} - Giường ${row.MaGiuong || ''} • <strong>Số ngày điều trị:</strong> ${row.so_ngay_nam} ngày</div>
  <table>
    <thead><tr><th>Hạng mục</th><th>Số tiền</th></tr></thead>
    <tbody>
      <tr><td>Tổng chi phí điều trị (${row.so_ngay_nam} ngày giường &amp; dịch vụ)</td><td><strong>${Number(row.tong_chi_phi_tam_tinh || 0).toLocaleString('vi-VN')} đ</strong></td></tr>
      <tr><td>Quỹ BHYT chi trả</td><td>- ${Number(row.bhyt_chi_tra || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td>Tổng tiền tạm ứng đã đóng (${row.so_lan_tam_ung} đợt)</td><td>- ${Number(row.tong_tam_ung || 0).toLocaleString('vi-VN')} đ</td></tr>
      <tr><td><strong>${diff > 0 ? 'SỐ TIỀN BỆNH NHÂN ĐÓNG THÊM' : (diff < 0 ? 'SỐ TIỀN BỆNH VIỆN HOÀN TRẢ LẠI' : 'CHÊNH LỆCH QUYẾT TOÁN')}</strong></td><td><strong style="font-size:15px;color:#0F4C81">${Math.abs(diff).toLocaleString('vi-VN')} đ</strong></td></tr>
    </tbody>
  </table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

// ==================== LỊCH SỬ HÓA ĐƠN, XUẤT CSV, HOÀN TIỀN & CHỐT CA KÉT TIỀN ====================
function normViTn(s) {
  return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
}
function fmtVndTn(v) {
  return Number(v || 0).toLocaleString('vi-VN') + ' đ';
}

async function loadTnHistoryInvoices() {
  const st = document.getElementById('tn_hist_status')?.value ?? 'paid';
  const from = document.getElementById('tn_hist_from')?.value || '';
  const to = document.getElementById('tn_hist_to')?.value || '';
  const qs = new URLSearchParams();
  if (st) qs.set('trang_thai', st);
  if (from) qs.set('tu_ngay', from);
  if (to) qs.set('den_ngay', to);
  const res = await api('/cashier/hoa-don-lich-su' + (qs.toString() ? '?' + qs.toString() : ''));
  const d = res?.data || {};
  const s = d.summary || {};
  window._tnHistAll = d.rows || [];
  const sumEl = document.getElementById('tnHistSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Tổng số hóa đơn', v: s.total_count ?? 0, c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Đã thu thực tế', v: fmtVndTn(s.paid_total), c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Chưa thu / Công nợ', v: fmtVndTn(s.pending_total), c: 'bg-amber-50 text-amber-800 border-amber-200' },
      { l: 'Quỹ BHYT chi trả', v: fmtVndTn(s.bhyt_total), c: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  renderTnHistoryInvoices();
}

function renderTnHistoryInvoices() {
  const tbl = document.getElementById('tnHistTable');
  if (!tbl) return;
  const all = window._tnHistAll || [];
  const q = normViTn(document.getElementById('tn_hist_q')?.value || '');
  const loaiMap = {
    ngoai_tru: 'Khám ngoại trú',
    'khám_ngoại_trú': 'Khám ngoại trú',
    kham_benh: 'Khám bệnh',
    noi_tru: 'Nội trú',
    dat_coc: 'Đặt cọc',
    tam_ung: 'Tạm ứng',
    can_lam_sang: 'Cận lâm sàng',
    goi_kham: 'Gói khám',
    thuoc: 'Đơn thuốc',
    cap_cuu: 'Cấp cứu',
  };
  const fmtLoai = (v) => loaiMap[String(v || 'kham_benh').toLowerCase()] || v || 'Khám bệnh';
  const rows = all.filter(r => !q || normViTn([r.MaHoaDon, r.TenBenhNhan, r.SdtBenhNhan, r.LoaiHoaDon, fmtLoai(r.LoaiHoaDon), r.TrangThai].join(' ')).includes(q));
  window._tnHistFiltered = rows;
  tbl.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Không có hóa đơn phù hợp.</p>'
    : `<table class="w-full text-left border-collapse">
      <thead><tr class="border-b bg-slate-50 text-slate-600">
        <th class="p-2">Mã HĐ</th><th class="p-2">Bệnh nhân</th><th class="p-2">Loại</th>
        <th class="p-2 text-right">Tổng tiền</th><th class="p-2 text-right">Giảm BHYT</th><th class="p-2 text-right">Phải thu</th>
        <th class="p-2">Trạng thái</th><th class="p-2">Ngày tạo</th><th class="p-2 text-center">Thao tác</th>
      </tr></thead>
      <tbody>${rows.map(r => `
        <tr class="border-b hover:bg-slate-50">
          <td class="p-2 font-bold text-[#0F4C81]">#${r.MaHoaDon}</td>
          <td class="p-2"><strong>${escTn(r.TenBenhNhan || '-')}</strong><div class="text-[10px] text-slate-400">${escTn(r.SdtBenhNhan || '')}</div></td>
          <td class="p-2">${escTn(fmtLoai(r.LoaiHoaDon))}</td>
          <td class="p-2 text-right">${fmtVndTn(r.TongTien)}</td>
          <td class="p-2 text-right text-indigo-700">${fmtVndTn(r.GiamBHYT)}</td>
          <td class="p-2 text-right font-extrabold text-slate-900">${fmtVndTn(r.SoTienPhaiTra)}</td>
          <td class="p-2">${r.TrangThai === 'paid' ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Đã thu</span>' : r.TrangThai === 'cancelled' ? '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-bold">Đã hủy</span>' : '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold">Chờ thu</span>'}</td>
          <td class="p-2 text-slate-500">${escTn(String(r.NgayTao || '').slice(0, 16))}</td>
          <td class="p-2 text-center whitespace-nowrap space-x-1">
            <button type="button" onclick="window.openCashflowModal(${r.MaHoaDon})" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold text-[10px]">Dòng tiền</button>
            <button type="button" onclick="printInvoicePdf(${r.MaHoaDon})" class="px-2 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[10px]">In</button>
          </td>
        </tr>`).join('')}</tbody>
    </table>`;
}

function exportTnHistoryCsv() {
  const rows = window._tnHistFiltered || window._tnHistAll || [];
  if (!rows.length) return toast('Không có hóa đơn để xuất', false);
  const escCsv = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const headers = ['Mã HĐ', 'Bệnh nhân', 'SĐT', 'Loại', 'Tổng tiền', 'Giảm BHYT', 'Phải thu', 'Trạng thái', 'Ngày tạo'];
  const lines = [
    headers.map(escCsv).join(','),
    ...rows.map(r => [r.MaHoaDon, r.TenBenhNhan || '', r.SdtBenhNhan || '', r.LoaiHoaDon || '', r.TongTien, r.GiamBHYT, r.SoTienPhaiTra, r.TrangThai, r.NgayTao].map(escCsv).join(',')),
  ];
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  const fn = `bang_ke_thu_ngan_${new Date().toISOString().slice(0, 10)}.csv`;
  a.href = URL.createObjectURL(blob);
  a.download = fn;
  document.body.appendChild(a);
  a.click();
  setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 300);
  toast(`Đã xuất file ${fn} (${rows.length} dòng)`, true);
}

async function loadTnRefunds() {
  const res = await api('/cashier/hoan-tien');
  const d = res?.data || {};
  const s = d.summary || {};
  const rows = d.rows || [];
  const sumEl = document.getElementById('tnRefundSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Chờ chi hoàn', v: s.cho_duyet ?? 0, c: 'bg-amber-50 text-amber-800 border-amber-200' },
      { l: 'Tiền chờ hoàn', v: fmtVndTn(s.tong_tien_cho), c: 'bg-rose-50 text-rose-700 border-rose-200' },
      { l: 'Đã hoàn tiền', v: s.da_hoan ?? 0, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Đã từ chối', v: s.tu_choi ?? 0, c: 'bg-slate-50 text-slate-700 border-slate-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  const listEl = document.getElementById('tnRefundList');
  if (!listEl) return;
  listEl.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Hiện chưa có yêu cầu hoàn tiền nào.</p>'
    : rows.map(r => {
      const badge = r.trang_thai === 'da_hoan'
        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">✓ Đã hoàn</span>'
        : r.trang_thai === 'tu_choi'
          ? '<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">✕ Từ chối</span>'
          : '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">⏳ Chờ duyệt</span>';
      return `<div class="p-3 rounded-xl border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5">
          <div class="flex flex-wrap items-center gap-1.5">
            <strong class="text-slate-900">#${r.id} • ${escTn(r.TenBenhNhan || 'Bệnh nhân')}</strong>
            <span class="text-slate-500">(${escTn(r.SdtBenhNhan || '-')})</span>
            <span class="font-extrabold text-rose-700">${fmtVndTn(r.so_tien)}</span>
            ${badge}
          </div>
          <div class="text-slate-600">Lý do: ${escTn(r.ly_do || '-')} • NH: <strong>${escTn(r.ngan_hang || '-')}</strong> (${escTn(r.so_tai_khoan || '-')} - ${escTn(r.ten_chu_tk || '-')})</div>
        </div>
        <div class="flex items-center gap-1.5">
          ${r.trang_thai === 'cho_duyet' ? `
            <button type="button" onclick="processTnRefund(${r.id}, 'da_hoan')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Duyệt &amp; Chi hoàn</button>
            <button type="button" onclick="processTnRefund(${r.id}, 'tu_choi')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold">Từ chối</button>
          ` : ''}
        </div>
      </div>`;
    }).join('');
}

async function processTnRefund(id, status) {
  const note = status === 'tu_choi'
    ? (prompt('Nhập lý do từ chối hoàn tiền:') || 'Thu ngân từ chối: không đủ điều kiện')
    : 'Thu ngân đã đối soát biên lai & chi hoàn tiền';
  const r = await api(`/cashier/hoan-tien/${id}/duyet`, 'POST', { trang_thai: status, ghi_chu_thu_ngan: note });
  toast(r.message || (r.success ? 'Đã xử lý hoàn tiền' : 'Lỗi xử lý'), r.success);
  if (r.success) loadTnRefunds();
}

function refreshShiftCloseStats() {
  const st = window._cashierStats || {};
  const pmToday = st.by_method_today || st.today_by_method || {};
  const sysCash = Number(pmToday.tien_mat ?? st.cash_today ?? 0);
  const sysTotal = Number(st.today_revenue ?? st.doanh_thu_hom_nay ?? sysCash);
  const sysBank = Math.max(0, sysTotal - sysCash);
  window._scSys = { cash: sysCash, bank: sysBank, total: sysTotal };
  setTnTxt('sc_sys_cash', fmtVndTn(sysCash));
  setTnTxt('sc_sys_bank', fmtVndTn(sysBank));
  setTnTxt('sc_sys_total', fmtVndTn(sysTotal));
  calcShiftDiff();
}

function calcShiftDiff() {
  const box = document.getElementById('sc_diff_box');
  if (!box) return;
  const raw = document.getElementById('sc_actual_cash')?.value;
  const sysCash = Number(window._scSys?.cash || 0);
  if (raw === '' || raw === null || raw === undefined) {
    box.className = 'font-bold text-slate-600';
    box.textContent = 'Nhập số tiền mặt thực đếm để kiểm tra khớp két.';
    return;
  }
  const actual = Number(raw || 0);
  const diff = actual - sysCash;
  if (diff === 0) {
    box.className = 'font-extrabold text-emerald-700';
    box.textContent = `✓ KHỚP KÉT 100% (Thực đếm ${fmtVndTn(actual)} = Hệ thống ${fmtVndTn(sysCash)})`;
  } else if (diff > 0) {
    box.className = 'font-extrabold text-[#0F4C81]';
    box.textContent = `ℹ THỪA KÉT +${fmtVndTn(diff)} (Thực đếm ${fmtVndTn(actual)} / Hệ thống ${fmtVndTn(sysCash)})`;
  } else {
    box.className = 'font-extrabold text-rose-700';
    box.textContent = `⚠ THIẾU KÉT -${fmtVndTn(Math.abs(diff))} (Thực đếm ${fmtVndTn(actual)} / Hệ thống ${fmtVndTn(sysCash)})`;
  }
}

function printShiftClosingReport() {
  const sys = window._scSys || { cash: 0, bank: 0, total: 0 };
  const actual = Number(document.getElementById('sc_actual_cash')?.value || 0);
  const diff = actual - sys.cash;
  const shift = document.getElementById('sc_shift')?.value || 'Ca trực';
  const note = document.getElementById('sc_note')?.value || 'Không có ghi chú thêm.';
  const u = (() => { try { return JSON.parse(localStorage.getItem('medicore_user') || '{}'); } catch (_) { return {}; } })();
  const w = window.open('', '_blank', 'width=820,height=780');
  if (!w) return toast('Trình duyệt chặn popup, hãy cho phép popup để in biên bản', false);
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Bien_Ban_Chot_Ca_Thu_Ngan</title>
  <style>@page{size:A4;margin:15mm}body{font-family:"Times New Roman",serif;font-size:13.5px;line-height:1.55;color:#111}h2{text-align:center;color:#0F4C81;margin:8px 0}table{width:100%;border-collapse:collapse;margin:12px 0}th,td{border:1px solid #94A3B8;padding:7px 9px}th{background:#F1F5F9;text-align:left}.r{text-align:right}</style></head><body>
  <div style="text-align:center"><strong>BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT</strong></div>
  <h2>BIÊN BẢN CHỐT CA &amp; BÀN GIAO KÉT TIỀN THU NGÂN</h2>
  <div><strong>Ngày:</strong> ${new Date().toLocaleString('vi-VN')} • <strong>Ca trực:</strong> ${shift}</div>
  <div><strong>Thu ngân bàn giao:</strong> ${u.ho_ten || u.email || 'Thu ngân'} (${u.sdt || ''})</div>
  <table>
    <thead><tr><th>Hạng mục đối chiếu</th><th class="r">Số tiền</th></tr></thead>
    <tbody>
      <tr><td>Tiền mặt hệ thống đã thu trong ngày</td><td class="r"><strong>${fmtVndTn(sys.cash)}</strong></td></tr>
      <tr><td>Chuyển khoản / VietQR / PayOS hệ thống</td><td class="r">${fmtVndTn(sys.bank)}</td></tr>
      <tr><td>Tổng doanh thu thực thu hôm nay</td><td class="r"><strong>${fmtVndTn(sys.total)}</strong></td></tr>
      <tr><td>Tiền mặt thực đếm tại két</td><td class="r"><strong>${fmtVndTn(actual)}</strong></td></tr>
      <tr><td><strong>Chênh lệch két tiền (Thực đếm - Hệ thống)</strong></td><td class="r"><strong>${diff === 0 ? '0 đ (Khớp 100%)' : (diff > 0 ? '+' : '-') + fmtVndTn(Math.abs(diff))}</strong></td></tr>
    </tbody>
  </table>
  <div><strong>Ghi chú bàn giao:</strong> ${note}</div>
  <div style="display:flex;justify-content:space-between;margin-top:34px;text-align:center">
    <div style="width:45%"><strong>Thu ngân bàn giao</strong><div style="font-style:italic;font-size:11.5px">(Ký, ghi rõ họ tên)</div></div>
    <div style="width:45%"><strong>Kế toán / Người nhận ca</strong><div style="font-style:italic;font-size:11.5px">(Ký, ghi rõ họ tên)</div></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

setTimeout(() => {
  if (localStorage.getItem('medicore_token')) {
    loadTnHistoryInvoices();
    loadTnRefunds();
    refreshShiftCloseStats();
  }
}, 600);
</script>
@endsection
