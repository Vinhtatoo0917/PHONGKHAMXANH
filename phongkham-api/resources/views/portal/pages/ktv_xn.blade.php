@extends('portal.layout')
@section('title', 'KTV Xét nghiệm - Bệnh viện MediCore')
@section('role_label', 'KTV Xét nghiệm (Lab)')
@section('page_title', 'Trang KTV Xét nghiệm: Danh sách chờ · Nhập kết quả · Critical Value')

@section('content')
<!-- ==================== DASHBOARD KTV XÉT NGHIỆM (TỔNG QUAN PHÒNG LAB) ==================== -->
<section id="sec-dashboard" class="role-panel space-y-5 text-xs">
  <!-- Hero Banner -->
  <div class="bg-gradient-to-r from-[#B45309] via-[#D97706] to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">🧪 Dashboard Khoa Xét nghiệm (Lab) • Đồng bộ Realtime</div>
      <h2 class="text-lg sm:text-xl font-extrabold mt-0.5">Tổng quan Hàng đợi Mẫu, Tiến độ Xử lý &amp; Cảnh báo Critical Value</h2>
      <p class="text-xs text-white/90 mt-1">Ưu tiên xử lý phiếu Cấp cứu (STAT) &amp; Khẩn; tự động đối chiếu khoảng tham chiếu (H/L) và gửi cảnh báo đỏ realtime tới Bác sĩ chỉ định.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="openXnWalkinModal()" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">➕ Nhận BN XN riêng</button>
      <button type="button" onclick="navRoleSection('sec-xn-pending')" class="px-3.5 py-2 rounded-xl bg-white text-[#B45309] text-xs font-extrabold hover:bg-amber-50 shadow-xs">Hàng đợi chờ (<span id="xn_btn_pending">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-xn-input')" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Nhập kết quả XN</button>
      <button type="button" onclick="navRoleSection('sec-xn-schedule'); loadMyXnSchedule();" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">📅 Lịch làm việc (<span id="xn_btn_sched">0</span>)</button>
      <button type="button" onclick="loadPendingXn()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Làm mới</button>
    </div>
  </div>

  <!-- 6 thẻ KPI Tổng quan -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
    <button type="button" onclick="navRoleSection('sec-xn-pending')" class="text-left bg-white p-3.5 rounded-2xl border border-sky-200 hover:border-[#0F4C81] shadow-xs transition">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Phiếu XN chờ xử lý</div>
      <div id="xn_kpi_total" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Nội trú: <strong id="xn_kpi_inp" class="text-indigo-700">0</strong> phiếu</div>
    </button>
    <button type="button" onclick="navRoleSection('sec-xn-pending')" class="text-left bg-white p-3.5 rounded-2xl border border-rose-200 hover:border-rose-400 shadow-xs transition">
      <div class="text-[11px] text-rose-800 font-semibold">Cấp cứu (STAT)</div>
      <div id="xn_kpi_stat" class="text-2xl font-extrabold text-rose-600 mt-1">0</div>
      <div class="text-[10.5px] text-rose-700 mt-0.5">Ưu tiên thực hiện ngay</div>
    </button>
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-900 font-semibold">Mức Khẩn</div>
      <div id="xn_kpi_khan" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Thường: <strong id="xn_kpi_thuong" class="text-teal-700">0</strong> phiếu</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-indigo-200 shadow-xs">
      <div class="text-[11px] text-indigo-800 font-semibold">Đang chạy máy</div>
      <div id="xn_kpi_proc" class="text-2xl font-extrabold text-indigo-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Mẫu đang phân tích</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">Đã trả kết quả</div>
      <div id="xn_kpi_done" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Hôm nay: <strong id="xn_kpi_done_today" class="text-emerald-700">0</strong> phiếu</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-red-300 bg-red-50/30 shadow-xs">
      <div class="text-[11px] text-red-800 font-semibold">Giá trị nguy hiểm</div>
      <div id="xn_kpi_crit" class="text-2xl font-extrabold text-red-700 mt-1">0</div>
      <div class="text-[10.5px] text-red-700 mt-0.5">Bất thường H/L: <strong id="xn_kpi_abn">0</strong></div>
    </div>
  </div>

  <!-- Khối giữa 2 cột: Phân bổ tải xét nghiệm + Hàng đợi ưu tiên -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Trái: Cơ cấu độ ưu tiên & tiến độ phòng Lab -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3.5 shadow-xs">
      <div class="border-b border-slate-100 pb-2.5">
        <h3 class="font-extrabold text-sm text-[#0F4C81]">Phân bổ Độ ưu tiên &amp; Tiến độ Phòng Lab</h3>
        <p class="text-[11px] text-slate-500">Theo dõi tỷ trọng STAT / Khẩn / Thường và tiến độ trả kết quả cho Bác sĩ.</p>
      </div>
      <div id="xnDashPriorityBox" class="space-y-3">
        <div class="text-center text-slate-400 py-4">Đang tải thống kê phòng xét nghiệm...</div>
      </div>
      <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200 text-[11px] text-amber-950 space-y-1">
        <div class="font-bold">⚡ Quy trình đồng bộ Khoa Xét nghiệm:</div>
        <div>1. Bác sĩ chỉ định XN (Ngoại trú / Nội trú) → Hiện ngay tại hàng đợi</div>
        <div>2. KTV nhập chỉ số → Tự đánh giá <strong>Thấp (L) / Bình thường / Cao (H)</strong></div>
        <div>3. Bật <strong>Critical Value</strong> → Đẩy cảnh báo đỏ realtime tới Bác sĩ &amp; lưu AuditLog</div>
      </div>
    </div>

    <!-- Phải: Hàng đợi XN ưu tiên (thao tác nhập kết quả ngay) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
        <div>
          <h3 class="font-extrabold text-sm text-[#B45309]">Hàng đợi Xét nghiệm Ưu tiên (STAT → Khẩn → Đang chạy máy)</h3>
          <p class="text-[11px] text-slate-500">Bấm <strong>Nhập KQ →</strong> để mở trực tiếp màn hình nhập chỉ số kèm khoảng tham chiếu.</p>
        </div>
        <button type="button" onclick="navRoleSection('sec-xn-pending')" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-bold">Xem tất cả →</button>
      </div>
      <div id="xnDashPriorityQueue" class="space-y-2 max-h-[320px] overflow-y-auto pr-1">Đang tải hàng đợi xét nghiệm...</div>
    </div>
  </div>

  <!-- Khối dưới: Lịch sử Kết quả XN đã trả & Cảnh báo Critical Value -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div>
        <h3 class="font-extrabold text-sm text-slate-800">Kết quả Xét nghiệm Đã trả gần đây &amp; In phiếu (A4)</h3>
        <p class="text-[11px] text-slate-500">Tra cứu nhanh các xét nghiệm đã hoàn thành, lọc kết quả bất thường (H/L) hoặc Critical Value và in lại phiếu trả kết quả.</p>
      </div>
      <button type="button" onclick="loadPendingXn()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Làm mới</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 lg:col-span-6">
        <input id="xn_dash_q" oninput="renderDashCompletedXn()" placeholder="🔍 Tìm mã phiếu #..., tên bệnh nhân, tên xét nghiệm, bác sĩ, khoa..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="lg:col-span-4">
        <select id="xn_dash_flag" onchange="renderDashCompletedXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả kết quả đã trả</option>
          <option value="critical">🔴 Giá trị nguy hiểm (Critical Value)</option>
          <option value="abnormal">⚠️ Bất thường (Cao H / Thấp L)</option>
          <option value="normal">✓ Trong ngưỡng bình thường</option>
        </select>
      </div>
      <div class="sm:col-span-2 lg:col-span-2">
        <button type="button" onclick="document.getElementById('xn_dash_q').value=''; document.getElementById('xn_dash_flag').value='all'; renderDashCompletedXn();" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[780px]">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[112px]">Mã phiếu &amp; Lúc</th>
              <th class="p-2 text-left min-w-[165px]">Bệnh nhân &amp; Nguồn</th>
              <th class="p-2 text-left w-[175px]">Tên Xét nghiệm</th>
              <th class="p-2 text-left w-[145px]">Bác sĩ / Khoa</th>
              <th class="p-2 text-right w-[135px]">Kết quả &amp; Tham chiếu</th>
              <th class="p-2 text-center w-[110px]">Đánh giá</th>
              <th class="p-2 text-center w-[88px]">Phiếu KQ</th>
            </tr>
          </thead>
          <tbody id="xnDashCompletedTbody">
            <tr><td colspan="7" class="p-5 text-center text-slate-400">Đang tải lịch sử kết quả xét nghiệm...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 1. PHIẾU XÉT NGHIỆM CHỜ & TIẾP NHẬN MẪU ==================== -->
<section id="sec-xn-pending" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-teal-700 via-cyan-700 to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">🧪 Nhận Yêu cầu XN (Bác sĩ chỉ định &amp; BN tự yêu cầu) • Tiếp nhận Bệnh phẩm (LIS)</div>
      <h2 class="text-lg font-extrabold mt-0.5">1. Phiếu Xét nghiệm chờ &amp; Quản lý Ống mẫu (Barcode)</h2>
      <p class="text-xs text-white/90 mt-1">Hiển thị rõ từng <strong>Ca khám (#LK)</strong>, <strong>Bệnh nhân</strong>, <strong>Bác sĩ chỉ định</strong> (hoặc <strong>BN tự đăng ký XN riêng</strong>), trạng thái thanh toán, cấp Barcode mẫu &amp; chuyển chạy máy.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="openXnWalkinModal()" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">➕ Tiếp nhận BN XN riêng</button>
      <button type="button" onclick="navRoleSection('sec-xn-input')" class="px-3.5 py-2 rounded-xl bg-white text-teal-800 text-xs font-extrabold hover:bg-teal-50">Chạy máy &amp; Nhập KQ →</button>
      <button type="button" onclick="loadPendingXn()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Làm mới</button>
    </div>
  </div>

  <!-- 4 KPI Hàng đợi mẫu -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-800 font-semibold">Chờ lấy / nhận mẫu</div>
      <div id="xn_p_kpi_wait" class="text-2xl font-extrabold text-amber-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Chưa gán ống mẫu Barcode</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-sky-200 shadow-xs">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Đang chạy máy</div>
      <div id="xn_p_kpi_proc" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã tiếp nhận &amp; có mã mẫu</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-rose-200 shadow-xs">
      <div class="text-[11px] text-rose-800 font-semibold">Cấp cứu (STAT) / Khẩn</div>
      <div id="xn_p_kpi_urgent" class="text-2xl font-extrabold text-rose-600 mt-1">0</div>
      <div class="text-[10.5px] text-rose-700 mt-0.5">Ưu tiên chạy ngay không chờ</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">Đủ điều kiện làm XN</div>
      <div id="xn_p_kpi_ready" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã thu phí hoặc STAT/Nội trú</div>
    </div>
  </div>

  <!-- Bộ lọc hàng đợi -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 xl:col-span-4">
        <input id="xn_p_q" oninput="renderPendingTableXn()" placeholder="🔍 Tìm #phiếu, mã mẫu, tên BN, SĐT, tên XN, bác sĩ..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <select id="xn_p_prio" onchange="renderPendingTableXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi độ ưu tiên</option>
          <option value="stat">🔴 Cấp cứu (STAT)</option>
          <option value="khan">🟠 Mức Khẩn</option>
          <option value="thuong">Mức Thường</option>
        </select>
      </div>
      <div class="xl:col-span-3">
        <select id="xn_p_status" onchange="renderPendingTableXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi trạng thái mẫu</option>
          <option value="pending">Chờ tiếp nhận mẫu</option>
          <option value="processing">Đang chạy máy</option>
          <option value="rejected">🔁 Đang chờ lấy lại mẫu</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="xn_p_src" onchange="renderPendingTableXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả nguồn yêu cầu</option>
          <option value="bs">👨‍⚕️ Bác sĩ chỉ định</option>
          <option value="walkin">🧑 BN Xét nghiệm riêng</option>
          <option value="out">Ngoại trú</option>
          <option value="in">Nội trú</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetPendingFiltersXn()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2.5 text-left w-[142px]">Ca khám · Phiếu · Nguồn</th>
              <th class="p-2.5 text-left min-w-[170px]">Bệnh nhân &amp; SĐT / BHYT</th>
              <th class="p-2.5 text-left min-w-[180px]">Xét nghiệm &amp; Tham chiếu</th>
              <th class="p-2.5 text-left w-[160px]">Bác sĩ yêu cầu / Lâm sàng</th>
              <th class="p-2.5 text-center w-[112px]">Thanh toán</th>
              <th class="p-2.5 text-left w-[150px]">Mẫu &amp; Barcode</th>
              <th class="p-2.5 text-right w-[185px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="xnPendingTbody">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải danh sách phiếu xét nghiệm chờ...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 2. NHẬP KẾT QUẢ XÉT NGHIỆM (ĐỊNH LƯỢNG & ĐỊNH TÍNH) ==================== -->
<section id="sec-xn-input" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-[#0F4C81] via-indigo-700 to-slate-800 rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">🔬 Phân tích &amp; Xác nhận Kết quả Xét nghiệm (Analytical LIS)</div>
      <h2 class="text-lg font-extrabold mt-0.5">2. Nhập Kết quả Xét nghiệm (Định lượng số &amp; Định tính)</h2>
      <p class="text-xs text-white/90 mt-1">Tự động đối chiếu khoảng tham chiếu (L/H) trực tiếp khi nhập, hỗ trợ xét nghiệm định tính (Âm tính / Dương tính), ký tên KTV &amp; đồng bộ ngay tới Bác sĩ và Bệnh nhân.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-xn-pending')" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">← Về Hàng đợi mẫu</button>
      <button type="button" onclick="navRoleSection('sec-xn-history')" class="px-3 py-2 rounded-xl bg-white text-[#0F4C81] text-xs font-extrabold hover:bg-sky-50">Lịch sử đã trả</button>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Cột trái: Chọn phiếu & Thông tin bệnh phẩm -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3.5 shadow-xs">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn phiếu xét nghiệm đang chờ <span class="text-rose-600">*</span></label>
        <select id="xn_id_select" onchange="onSelectXnOrder(this.value)" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold text-slate-800">
          <option value="">-- Chọn phiếu xét nghiệm cần nhập kết quả --</option>
        </select>
        <input id="xn_id" type="hidden">
      </div>

      <div id="xnSelectedCard" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
        <div class="text-slate-500 text-center py-4">Hãy chọn một phiếu xét nghiệm từ danh sách phía trên hoặc bấm <strong>Nhập KQ →</strong> từ Hàng đợi.</div>
      </div>

      <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200 text-[11px] text-sky-950 space-y-1">
        <div class="font-bold">💡 Quy tắc đồng bộ khi bấm Lưu &amp; Ký:</div>
        <div>• Tự lưu mã tài khoản KTV thực hiện &amp; ghi nhật ký hệ thống.</div>
        <div>• Gửi thông báo realtime cho <strong>Bác sĩ chỉ định</strong> (cảnh báo đỏ nếu Critical Value) và <strong>Bệnh nhân</strong>.</div>
      </div>
    </div>

    <!-- Cột phải: Form nhập kết quả -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
          <h3 class="font-extrabold text-sm text-[#0F4C81]">Nhập chỉ số &amp; Đánh giá chuyên môn</h3>
          <p id="xnRefInfo" class="text-[11px] text-teal-700 font-semibold mt-0.5">Chưa chọn phiếu xét nghiệm.</p>
        </div>
        <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
          <button type="button" id="xnModeNumBtn" onclick="setXnInputMode('numeric')" class="px-3 py-1 rounded-lg text-[11px] font-bold bg-[#0F4C81] text-white">Định lượng (Số)</button>
          <button type="button" id="xnModeQualBtn" onclick="setXnInputMode('qualitative')" class="px-3 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:text-slate-900">Định tính (Âm/Dương)</button>
        </div>
      </div>

      <!-- Chọn Máy xét nghiệm / Phương pháp chạy -->
      <div class="space-y-1.5">
        <label class="block text-xs font-bold text-slate-700">Máy xét nghiệm / Thiết bị chạy mẫu</label>
        <select id="xn_machine" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
          <option value="Máy Sinh hóa tự động Cobas c501">Máy Sinh hóa tự động Cobas c501</option>
          <option value="Máy Huyết học tự động Sysmex XN-1000">Máy Huyết học tự động Sysmex XN-1000</option>
          <option value="Máy Miễn dịch tự động Architect i1000">Máy Miễn dịch tự động Architect i1000</option>
          <option value="Máy Phân tích nước tiểu Urilyzer 100">Máy Phân tích nước tiểu Urilyzer 100</option>
          <option value="Máy Đông máu tự động ACL Top 350">Máy Đông máu tự động ACL Top 350</option>
          <option value="Test nhanh / Kỹ thuật thủ công">Test nhanh / Kỹ thuật thủ công</option>
        </select>
      </div>

      <!-- Chế độ Định lượng -->
      <div id="xnNumericBox" class="space-y-2">
        <label class="block text-xs font-bold text-slate-700">Giá trị số đo được <span id="xnUnitBadge" class="ml-1 text-teal-700 font-extrabold"></span></label>
        <div class="flex flex-wrap items-center gap-2">
          <input id="xn_val" type="number" step="0.01" oninput="updateXnLivePreview()" placeholder="Ví dụ: 5.8" class="flex-1 min-w-[180px] px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-900 focus:border-[#0F4C81] outline-none">
          <div id="xnLiveEvalBadge" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-500 font-bold text-xs min-w-[165px] text-center border border-slate-200">Chờ nhập chỉ số...</div>
        </div>
      </div>

      <!-- Chế độ Định tính -->
      <div id="xnQualitativeBox" class="hidden space-y-2">
        <label class="block text-xs font-bold text-slate-700">Kết quả định tính (HBsAg / HIV / Test nhanh / Nước tiểu...)</label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
          <button type="button" onclick="pickQualResult('Âm tính (Negative)')" class="xn-qual-btn px-3 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-800 font-bold hover:bg-emerald-100">✓ Âm tính (Negative)</button>
          <button type="button" onclick="pickQualResult('Dương tính (Positive)')" class="xn-qual-btn px-3 py-2.5 rounded-xl border border-rose-300 bg-rose-50 text-rose-800 font-bold hover:bg-rose-100">⚠️ Dương tính (Positive)</button>
          <button type="button" onclick="pickQualResult('Nghi ngờ (Borderline)')" class="xn-qual-btn px-3 py-2.5 rounded-xl border border-amber-300 bg-amber-50 text-amber-800 font-bold hover:bg-amber-100">? Nghi ngờ (Borderline)</button>
        </div>
        <input id="xn_qual" oninput="updateXnLivePreview()" placeholder="Hoặc nhập kết quả định tính khác (VD: Bạch cầu ++, Hồng cầu âm tính)..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
      </div>

      <!-- Nhận xét nhanh KTV -->
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <label class="text-xs font-bold text-slate-700">Nhận xét &amp; Ghi chú Kỹ thuật viên</label>
          <select id="xn_note_preset" onchange="if(this.value){document.getElementById('xn_note').value=this.value; this.value='';}" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-slate-50 text-[11px] font-semibold text-slate-700">
            <option value="">+ Chọn mẫu nhận xét nhanh...</option>
            <option value="Mẫu đạt chuẩn, chạy nội kiểm QC đạt yêu cầu.">Mẫu đạt chuẩn, chạy nội kiểm QC đạt</option>
            <option value="Đã chạy lặp lại lần 2 trên máy phân tích để xác nhận kết quả.">Đã chạy lặp lại lần 2 xác nhận</option>
            <option value="Kết quả bất thường, đã kiểm tra lại mẫu bệnh phẩm và đối chiếu mã vạch.">KQ bất thường, đã kiểm tra lại mẫu</option>
            <option value="Đã gọi điện báo trực tiếp giá trị nguy hiểm (Critical Value) cho Bác sĩ điều trị.">Đã báo trực tiếp Critical Value cho BS</option>
          </select>
        </div>
        <textarea id="xn_note" rows="2" placeholder="Ví dụ: Mẫu đạt chuẩn, chạy kiểm tra 2 lần..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
      </div>

      <!-- Critical Value -->
      <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-900 cursor-pointer hover:bg-red-100/70 transition">
        <input id="xn_crit" type="checkbox" class="mt-0.5 w-4 h-4 accent-red-600">
        <div>
          <div class="font-extrabold text-xs">🔴 Đánh dấu Giá trị nguy hiểm (Critical Value)</div>
          <div class="text-[11px] text-red-800/90 mt-0.5">Hệ thống sẽ đẩy cảnh báo đỏ khẩn cấp ngay lập tức tới Bác sĩ chỉ định để can thiệp lâm sàng kịp thời.</div>
        </div>
      </label>

      <!-- Action buttons -->
      <div class="flex flex-wrap items-center gap-2 pt-1">
        <button type="button" onclick="saveXn()" class="flex-1 min-w-[200px] py-2.5 px-4 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-extrabold text-xs shadow-xs">✓ Lưu kết quả &amp; Gửi ngược về Bác sĩ kiểm tra</button>
        <button type="button" id="btnPrintLastXn" onclick="if(window._lastSavedXnId) printLabResultA4(window._lastSavedXnId)" class="hidden py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs">🖨️ In Phiếu KQ (A4)</button>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 3. LỊCH SỬ XÉT NGHIỆM ĐÃ TRẢ & CẢNH BÁO CRITICAL VALUE ==================== -->
<section id="sec-xn-history" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-slate-800 via-[#0F4C81] to-rose-700 rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">📋 Sổ Lưu trữ Kết quả Xét nghiệm (Post-Analytical LIS) &amp; Giám sát Critical Value</div>
      <h2 class="text-lg font-extrabold mt-0.5">3. Lịch sử Xét nghiệm đã trả &amp; Cảnh báo Critical Value</h2>
      <p class="text-xs text-white/90 mt-1">Theo dõi khép kín kết quả đã ký trả, đối chiếu xác nhận của Bác sĩ, gửi nhắc khẩn Critical Value tới Bác sĩ/Trưởng khoa, xuất Excel &amp; in Phiếu A4.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="exportLabHistoryCsv()" class="px-3 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">📥 Xuất Excel (CSV)</button>
      <button type="button" onclick="printLabHistoryLedgerA4()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">🖨️ In Sổ XN (A4)</button>
      <button type="button" onclick="loadPendingXn()" class="px-3 py-2 rounded-xl bg-white text-slate-800 text-xs font-extrabold hover:bg-slate-100">Làm mới</button>
    </div>
  </div>

  <!-- 4 KPI Tổng hợp Lịch sử & Critical Value -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">Tổng phiếu đã trả</div>
      <div id="xn_h_kpi_done" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Hôm nay: <strong id="xn_h_kpi_today" class="text-[#0F4C81]">0</strong> phiếu</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-red-300 bg-red-50/30 shadow-xs">
      <div class="text-[11px] text-red-800 font-semibold">🔴 Critical Value (Nguy hiểm)</div>
      <div id="xn_h_kpi_crit" class="text-2xl font-extrabold text-red-700 mt-1">0</div>
      <div class="text-[10.5px] text-red-700 mt-0.5">Chờ BS xác nhận: <strong id="xn_h_kpi_unacked">0</strong> ca</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-900 font-semibold">⚠️ Kết quả bất thường (H/L)</div>
      <div id="xn_h_kpi_abn" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Ngoài khoảng tham chiếu</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-sky-200 shadow-xs">
      <div class="text-[11px] text-[#0F4C81] font-semibold">✓ Bác sĩ đã kiểm tra</div>
      <div id="xn_h_kpi_reviewed" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã đồng bộ sang Hồ sơ BA</div>
    </div>
  </div>

  <!-- Hộp Cảnh báo Critical Value Chờ Bác sĩ xác nhận (hiện nổi bật khi có ca Critical) -->
  <div id="xnCriticalAlertBox" class="hidden bg-red-50 rounded-2xl border-2 border-red-300 p-4 space-y-2.5 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-extrabold text-sm text-red-800">🚨 Cảnh báo Giá trị Nguy hiểm (Critical Value) cần Bác sĩ xác nhận ngay</h3>
        <p class="text-[11px] text-red-700">Các phiếu dưới đây có chỉ số nguy hiểm nhưng chưa ghi nhận phản hồi/đánh giá từ Bác sĩ điều trị. KTV có thể bấm nhắc khẩn &amp; báo Trưởng khoa.</p>
      </div>
      <span id="xnCriticalUnackedBadge" class="px-2.5 py-1 rounded-full bg-red-600 text-white font-extrabold text-[11px]">0 ca chờ</span>
    </div>
    <div id="xnCriticalAlertList" class="space-y-2"></div>
  </div>

  <!-- Quick Pill Tabs + Bộ lọc đầy đủ + Bảng 7 cột -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div class="flex flex-wrap gap-1.5" id="xnHistoryPills">
        <button type="button" data-pill="all" onclick="setXnHistoryPill('all')" class="xn-h-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#0F4C81] text-white">📋 Tất cả đã trả</button>
        <button type="button" data-pill="critical" onclick="setXnHistoryPill('critical')" class="xn-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100">🔴 Critical Value</button>
        <button type="button" data-pill="abnormal" onclick="setXnHistoryPill('abnormal')" class="xn-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200 hover:bg-amber-100">⚠️ Bất thường (H/L)</button>
        <button type="button" data-pill="pending_doc" onclick="setXnHistoryPill('pending_doc')" class="xn-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200">⏳ Chờ BS kiểm tra</button>
      </div>
      <div class="text-[11px] text-slate-500 font-semibold">Đang hiển thị: <strong id="xn_h_showing" class="text-[#0F4C81]">0</strong> phiếu</div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 xl:col-span-3">
        <input id="xn_h_q" oninput="renderHistoryTableXn()" placeholder="🔍 Tìm Ca#, #phiếu, mã mẫu, BN, XN, máy, BS, KTV..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <input id="xn_h_from" type="date" onchange="renderHistoryTableXn()" title="Từ ngày trả KQ" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <input id="xn_h_to" type="date" onchange="renderHistoryTableXn()" title="Đến ngày trả KQ" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <select id="xn_h_flag" onchange="renderHistoryTableXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi đánh giá</option>
          <option value="critical">🔴 Critical Value</option>
          <option value="abnormal">⚠️ Bất thường (H/L)</option>
          <option value="normal">✓ Bình thường</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="xn_h_src" onchange="renderHistoryTableXn()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi nguồn / Trạng thái</option>
          <option value="bs">👨‍⚕️ BS Chỉ định</option>
          <option value="walkin">🧑 BN XN riêng</option>
          <option value="in">🏥 Nội trú</option>
          <option value="doc_done">✓ BS đã kiểm tra</option>
          <option value="doc_wait">⏳ Chờ BS kiểm tra</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetHistoryFiltersXn()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2.5 text-left w-[142px]">Ca khám · Phiếu · Trả lúc</th>
              <th class="p-2.5 text-left min-w-[165px]">Bệnh nhân &amp; Mã mẫu</th>
              <th class="p-2.5 text-left min-w-[175px]">Xét nghiệm &amp; Máy chạy</th>
              <th class="p-2.5 text-left w-[165px]">BS chỉ định · KTV · Phản hồi BS</th>
              <th class="p-2.5 text-right w-[135px]">Kết quả &amp; Tham chiếu</th>
              <th class="p-2.5 text-center w-[112px]">Đánh giá</th>
              <th class="p-2.5 text-right w-[145px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="xnHistoryTbody">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải lịch sử xét nghiệm...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 4. LỊCH LÀM VIỆC CỦA TÔI (ADMIN PHÂN CÔNG) ==================== -->
<section id="sec-xn-schedule" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <div>
        <h3 class="font-extrabold text-sm text-[#0F4C81]">Lịch làm việc &amp; Ca trực của tôi (KTV Xét nghiệm)</h3>
        <p class="text-[11px] text-slate-500">Ca làm việc do Quản trị viên (Admin) phân công. Vui lòng bấm xác nhận nhận ca trước khi vào ca.</p>
      </div>
      <div class="flex items-center gap-2">
        <input id="xn_sched_date" type="date" onchange="loadMyXnSchedule()" class="px-3 py-1.5 rounded-xl border border-slate-300">
        <button type="button" onclick="document.getElementById('xn_sched_date').value=''; loadMyXnSchedule();" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tất cả</button>
      </div>
    </div>
    <div id="xnSchedStats" class="grid grid-cols-1 sm:grid-cols-3 gap-3"></div>
    <div id="xnSchedList" class="space-y-2">Đang tải lịch làm việc...</div>
  </div>
</section>

<!-- Modal Chi tiết Phiếu Kết quả XN & Giám sát Critical Value -->
<div id="xnHistoryDetailModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-gradient-to-r from-slate-800 to-[#0F4C81] text-white flex items-center justify-between shrink-0">
      <div>
        <h3 class="font-extrabold text-sm">🔬 Chi tiết Phiếu Kết quả Xét nghiệm &amp; Đồng bộ Bác sĩ</h3>
        <p id="xnDetailSub" class="text-[11px] text-white/80 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeXnHistoryDetailModal()" class="px-2.5 py-1 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div id="xnDetailBody" class="p-5 space-y-3.5 overflow-y-auto flex-1"></div>
    <div id="xnDetailFooter" class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-end gap-2 shrink-0"></div>
  </div>
</div>

<!-- Modal Tiếp nhận mẫu & Cấp Barcode -->
<div id="xnSampleModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-teal-700 text-white flex items-center justify-between">
      <h3 class="font-extrabold text-sm">🧪 Tiếp nhận Mẫu &amp; Cấp Mã vạch (Barcode)</h3>
      <button type="button" onclick="closeXnSampleModal()" class="px-2 py-0.5 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div class="p-5 space-y-3">
      <div id="xnSampleInfo" class="p-3 rounded-xl bg-teal-50 border border-teal-200 text-teal-950"></div>
      <input type="hidden" id="xnSampleId">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Loại bệnh phẩm</label>
        <select id="xnSampleType" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
          <option value="Máu toàn phần (EDTA)">Máu toàn phần (Ống EDTA tím)</option>
          <option value="Huyết thanh (Serum)">Huyết thanh (Ống nắp đỏ / vàng SST)</option>
          <option value="Huyết tương (Citrate/Heparin)">Huyết tương (Ống Citrate xanh / Heparin)</option>
          <option value="Nước tiểu giữa dòng">Nước tiểu giữa dòng (Lọ vô khuẩn)</option>
          <option value="Dịch tỵ hầu / Phết họng">Dịch tỵ hầu / Phết họng</option>
          <option value="Phân / Đàm / Dịch cơ thể">Phân / Đàm / Dịch cơ thể</option>
        </select>
      </div>
      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
        🏷️ <strong>Mã ống mẫu (Barcode)</strong> sẽ được hệ thống <strong>tự động sinh chuẩn LIS</strong> ngay khi xác nhận để in tem dán trực tiếp lên ống nghiệm.
      </div>
      <div class="flex flex-wrap justify-end gap-2 pt-2">
        <button type="button" onclick="closeXnSampleModal()" class="px-3 py-2 rounded-xl border border-slate-300 font-semibold">Hủy</button>
        <button type="button" onclick="submitAcceptSampleXn(false)" class="px-3.5 py-2 rounded-xl border border-teal-600 text-teal-800 bg-teal-50 hover:bg-teal-100 font-bold">✓ Chỉ xác nhận</button>
        <button type="button" onclick="submitAcceptSampleXn(true)" class="px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-extrabold">🏷️ Xác nhận &amp; In tem dán ống</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Yêu cầu lấy lại mẫu Nội trú không đạt chuẩn -->
<div id="xnRejectModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-amber-600 text-white flex items-center justify-between">
      <h3 class="font-extrabold text-sm">🔁 Yêu cầu lấy lại mẫu (Bệnh phẩm Nội trú hỏng)</h3>
      <button type="button" onclick="closeXnRejectModal()" class="px-2 py-0.5 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div class="p-5 space-y-3">
      <div id="xnRejectInfo" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-950"></div>
      <input type="hidden" id="xnRejectId">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Lý do cần lấy lại ống mẫu mới</label>
        <select id="xnRejectPreset" onchange="if(this.value) document.getElementById('xnRejectReason').value=this.value" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold mb-2">
          <option value="">-- Chọn tình trạng ống mẫu --</option>
          <option value="Mẫu máu bị vỡ hồng cầu (Hemolysis)">Mẫu máu bị vỡ hồng cầu (Hemolysis)</option>
          <option value="Mẫu bị đông cục trong ống chống đông EDTA">Mẫu bị đông cục trong ống chống đông EDTA</option>
          <option value="Thiếu thể tích bệnh phẩm không đủ chạy máy">Thiếu thể tích bệnh phẩm không đủ chạy máy</option>
          <option value="Sai hoặc mờ thông tin nhãn bệnh nhân trên ống mẫu">Sai hoặc mờ thông tin nhãn bệnh nhân</option>
          <option value="Bệnh phẩm quá thời gian bảo quản quy định">Bệnh phẩm quá thời gian bảo quản</option>
        </select>
        <input id="xnRejectReason" placeholder="Nhập hoặc chỉnh sửa lý do chi tiết..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeXnRejectModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold">Hủy</button>
        <button type="button" onclick="submitRejectSampleXn()" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-extrabold">🔁 Gửi yêu cầu lấy lại mẫu</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tiếp nhận Bệnh nhân Xét nghiệm riêng (Walk-in Lab) -->
<div id="xnWalkinModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-700 text-white flex items-center justify-between shrink-0">
      <div>
        <h3 class="font-extrabold text-sm">➕ Tiếp nhận Yêu cầu Xét nghiệm riêng (Bệnh nhân tự đăng ký)</h3>
        <p class="text-[11px] text-white/90 mt-0.5">Tạo phiếu XN riêng không cần qua BS khám trước — tự đồng bộ Hóa đơn sang Thu ngân &amp; hiện ngay trên hàng đợi Lab.</p>
      </div>
      <button type="button" onclick="closeXnWalkinModal()" class="px-2.5 py-1 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div class="p-5 space-y-3.5 overflow-y-auto flex-1">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">1. Chọn Bệnh nhân <span class="text-rose-600">*</span></label>
          <select id="xn_wk_patient" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="">Đang tải danh sách bệnh nhân...</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">2. Độ ưu tiên</label>
          <select id="xn_wk_prio" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="thuong">Thường (Theo thứ tự)</option>
            <option value="khan">🟠 Khẩn (Ưu tiên)</option>
            <option value="stat">🔴 Cấp cứu (STAT - Làm ngay)</option>
          </select>
        </div>
      </div>

      <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
          <label class="font-bold text-slate-700">3. Chọn các chỉ số Xét nghiệm yêu cầu <span class="text-rose-600">*</span></label>
          <span class="font-extrabold text-emerald-700">Tổng dự kiến: <span id="xn_wk_total">0</span>đ</span>
        </div>
        <div id="xn_wk_services" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-52 overflow-y-auto p-2.5 rounded-xl bg-slate-50 border border-slate-200">
          Đang tải danh mục xét nghiệm...
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">4. Bác sĩ phụ trách / Đọc kết quả (Tùy chọn)</label>
          <select id="xn_wk_doctor" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="">-- Mặc định BS trực Khoa Xét nghiệm --</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">5. Yêu cầu / Triệu chứng ghi chú</label>
          <input id="xn_wk_note" placeholder="VD: BN kiểm tra đường huyết & mỡ máu định kỳ..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
      </div>
    </div>
    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
      <button type="button" onclick="closeXnWalkinModal()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white font-semibold">Hủy</button>
      <button type="button" onclick="submitXnWalkin()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold">✓ Tạo Phiếu XN riêng &amp; Chuyển Thu ngân</button>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
window._xnSummary = {};
window._xnPendingRows = [];
window._xnCompletedRows = [];
window._xnInputMode = 'numeric';
window._lastSavedXnId = null;

function escXn(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function setXnTxt(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = String(val);
}

function priorityBadgeXn(p) {
  if (p === 'stat') return '<span class="px-2 py-0.5 rounded bg-red-600 text-white font-extrabold text-[10px]">🔴 STAT</span>';
  if (p === 'khan') return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold text-[10px]">🟠 KHẨN</span>';
  return '<span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">THƯỜNG</span>';
}

function sourceBadgeXn(r) {
  if (r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau') {
    return '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9.5px] font-extrabold">🧑 BN XN riêng</span>';
  }
  return '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] text-[9.5px] font-bold">👨‍⚕️ BS Chỉ định</span>';
}

function suggestMachineXn(testName = '') {
  const t = String(testName).toLowerCase();
  if (t.includes('công thức máu') || t.includes('huyết học')) return 'Máy Huyết học tự động Sysmex XN-1000';
  if (t.includes('nước tiểu')) return 'Máy Phân tích nước tiểu Urilyzer 100';
  if (t.includes('đông máu') || t.includes('pt') || t.includes('aptt')) return 'Máy Đông máu tự động ACL Top 350';
  if (t.includes('hbsag') || t.includes('hiv') || t.includes('viêm gan') || t.includes('miễn dịch') || t.includes('covid')) return 'Máy Miễn dịch tự động Architect i1000';
  return 'Máy Sinh hóa tự động Cobas c501';
}

function docReviewBadgeXn(r) {
  const map = {
    binh_thuong: ['✓ BS đã kiểm tra: Bình thường', 'bg-emerald-100 text-emerald-800'],
    theo_doi: ['👁️ BS đã kiểm tra: Theo dõi', 'bg-amber-100 text-amber-900'],
    bat_thuong: ['⚠️ BS đã kiểm tra: Bất thường', 'bg-rose-100 text-rose-800'],
    can_lam_lai: ['🔁 BS đề nghị làm lại', 'bg-red-100 text-red-800'],
  };
  if (r.muc_do_danh_gia && map[r.muc_do_danh_gia]) {
    const [lbl, cls] = map[r.muc_do_danh_gia];
    return `<span class="inline-block mt-1 px-1.5 py-0.5 rounded ${cls} text-[9.5px] font-bold">${lbl}</span>`;
  }
  return '<span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px] font-semibold">⏳ Chờ BS kiểm tra</span>';
}

function evalBadgeXn(r) {
  if (Number(r.la_gia_tri_nguy_hiem) === 1) return '<span class="px-2 py-0.5 rounded bg-red-600 text-white font-extrabold text-[10px]">🔴 NGUY HIỂM</span>';
  if (r.danh_gia === 'high') return '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-extrabold text-[10px]">↑ Cao (H)</span>';
  if (r.danh_gia === 'low') return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-extrabold text-[10px]">↓ Thấp (L)</span>';
  return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Bình thường</span>';
}

function payStatusBadgeXn(r) {
  const st = String(r.TrangThaiHoaDon || 'unpaid').toLowerCase();
  if (['paid', 'completed', 'da_thanh_toan', 'thanh_cong'].includes(st)) {
    return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] whitespace-nowrap">✓ Đã thu phí</span>';
  }
  if (r.muc_uu_tien === 'stat' || Number(r.la_noi_tru) === 1) {
    return '<span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px] whitespace-nowrap">Miễn trước (NT/STAT)</span>';
  }
  return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px] whitespace-nowrap">⏳ Chưa thu phí</span>';
}

function refRangeTextXn(r) {
  if (r.don_vi_ket_qua === 'Định tính') return 'Định tính (Âm / Dương)';
  if (r.gia_tri_tham_chieu_min != null || r.gia_tri_tham_chieu_max != null) {
    return `${r.gia_tri_tham_chieu_min ?? '—'} ~ ${r.gia_tri_tham_chieu_max ?? '—'} ${r.don_vi_ket_qua || ''}`.trim();
  }
  return r.don_vi_ket_qua ? `Đơn vị: ${r.don_vi_ket_qua}` : 'Chưa cấu hình TC';
}

async function loadPendingXn() {
  const res = await api('/can-lam-sang/xn/tong-quan');
  const d = res?.data || {};
  const s = d.summary || {};
  const pending = d.pending || [];
  const completed = d.completed || [];

  window._xnSummary = s;
  window._xnPendingRows = pending;
  window._xnCompletedRows = completed;

  // Dashboard 6 KPI cards
  setXnTxt('xn_kpi_total', Number(s.pending_total || 0));
  setXnTxt('xn_btn_pending', Number(s.pending_total || 0));
  setXnTxt('xn_kpi_inp', Number(s.inpatient_pending || 0));
  setXnTxt('xn_kpi_stat', Number(s.stat_count || 0));
  setXnTxt('xn_kpi_khan', Number(s.khan_count || 0));
  setXnTxt('xn_kpi_thuong', Number(s.thuong_count || 0));
  setXnTxt('xn_kpi_proc', Number(s.processing_count || 0));
  setXnTxt('xn_kpi_done', Number(s.completed_total || 0));
  setXnTxt('xn_kpi_done_today', Number(s.completed_today || 0));
  setXnTxt('xn_kpi_crit', Number(s.critical_count || 0));
  setXnTxt('xn_kpi_abn', Number(s.abnormal_count || 0));

  // Tab 1 KPIs
  const waitCnt = pending.filter(r => r.TrangThai !== 'processing').length;
  const procCnt = pending.filter(r => r.TrangThai === 'processing').length;
  const urgentCnt = pending.filter(r => ['stat', 'khan'].includes(r.muc_uu_tien)).length;
  const readyCnt = pending.filter(r => ['paid', 'completed', 'da_thanh_toan', 'thanh_cong'].includes(String(r.TrangThaiHoaDon || '').toLowerCase()) || r.muc_uu_tien === 'stat' || Number(r.la_noi_tru) === 1).length;
  setXnTxt('xn_p_kpi_wait', waitCnt);
  setXnTxt('xn_p_kpi_proc', procCnt);
  setXnTxt('xn_p_kpi_urgent', urgentCnt);
  setXnTxt('xn_p_kpi_ready', readyCnt);

  // Tab 3 KPIs
  setXnTxt('xn_h_kpi_done', Number(s.completed_total || 0));
  setXnTxt('xn_h_kpi_today', Number(s.completed_today || 0));
  setXnTxt('xn_h_kpi_crit', Number(s.critical_completed_count ?? s.critical_count ?? 0));
  setXnTxt('xn_h_kpi_unacked', Number(s.critical_unacked_count || 0));
  setXnTxt('xn_h_kpi_abn', Number(s.abnormal_count || 0));
  setXnTxt('xn_h_kpi_reviewed', Number(s.doc_reviewed_count || 0));

  renderDashPriorityStats();
  renderDashPriorityQueue();
  renderDashCompletedXn();
  renderPendingTableXn();
  populateXnOrderSelect();
  renderCriticalAlertBannerXn();
  renderHistoryTableXn();
}

function renderDashPriorityStats() {
  const box = document.getElementById('xnDashPriorityBox');
  if (!box) return;
  const s = window._xnSummary || {};
  const pendTot = Math.max(1, Number(s.pending_total || 0));
  const allTot = Math.max(1, Number(s.pending_total || 0) + Number(s.completed_total || 0));
  const donePct = Math.round((Number(s.completed_total || 0) / allTot) * 100);
  const outPending = Math.max(0, Number(s.pending_total || 0) - Number(s.inpatient_pending || 0));

  const bars = [
    { label: 'Cấp cứu (STAT)', cnt: Number(s.stat_count || 0), bar: 'bg-red-600', txt: 'text-red-700' },
    { label: 'Mức Khẩn', cnt: Number(s.khan_count || 0), bar: 'bg-amber-500', txt: 'text-amber-700' },
    { label: 'Mức Thường', cnt: Number(s.thuong_count || 0), bar: 'bg-[#0F4C81]', txt: 'text-[#0F4C81]' },
  ];

  box.innerHTML = bars.map(b => {
    const pct = Number(s.pending_total || 0) > 0 ? Math.round((b.cnt / pendTot) * 100) : 0;
    return `
      <div class="space-y-1">
        <div class="flex justify-between items-center text-[11px]">
          <span class="font-semibold text-slate-700">${b.label}</span>
          <span class="font-extrabold ${b.txt}">${b.cnt} phiếu <span class="text-slate-400 font-semibold">(${pct}%)</span></span>
        </div>
        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
          <div class="h-full ${b.bar} rounded-full" style="width:${pct}%"></div>
        </div>
      </div>`;
  }).join('') + `
    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-[11px]">
      <div class="p-2 rounded-xl bg-teal-50 border border-teal-100">
        <div class="text-[10px] text-teal-800">Chờ Ngoại trú</div>
        <div class="font-extrabold text-teal-700 text-sm">${outPending}</div>
      </div>
      <div class="p-2 rounded-xl bg-indigo-50 border border-indigo-100">
        <div class="text-[10px] text-indigo-800">Chờ Nội trú</div>
        <div class="font-extrabold text-indigo-700 text-sm">${Number(s.inpatient_pending || 0)}</div>
      </div>
      <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-100">
        <div class="text-[10px] text-emerald-800">Tỷ lệ trả KQ</div>
        <div class="font-extrabold text-emerald-700 text-sm">${donePct}%</div>
      </div>
    </div>`;
}

function renderDashPriorityQueue() {
  const box = document.getElementById('xnDashPriorityQueue');
  if (!box) return;
  const rows = window._xnPendingRows || [];
  if (!rows.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed text-emerald-700 font-semibold">✓ Tuyệt vời! Không còn phiếu xét nghiệm nào đang chờ xử lý.</div>';
    return;
  }
  box.innerHTML = rows.slice(0, 6).map(r => `
      <div class="p-3 rounded-xl border ${r.muc_uu_tien === 'stat' ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/40'} flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0 space-y-0.5">
          <div class="flex flex-wrap items-center gap-1.5">
            ${priorityBadgeXn(r.muc_uu_tien)}
            <strong class="text-slate-900">#${r.MaChiTietPhieu} • ${escXn(r.TenBenhNhan)}</strong>
            ${r.la_noi_tru ? '<span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[9px] font-bold">Nội trú</span>' : '<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[9px] font-bold">Ngoại trú</span>'}
            ${r.TrangThai === 'processing' ? `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] text-[9px] font-bold">Đang chạy máy${r.ma_mau ? ' • ' + escXn(r.ma_mau) : ''}</span>` : ''}
          </div>
          <div class="font-bold text-[#0F4C81]">${escXn(r.TenDichVu)} <span class="font-normal text-slate-500 text-[10.5px]">(${escXn(refRangeTextXn(r))})</span></div>
          <div class="text-[10.5px] text-slate-500">${r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—'}${r.TenKhoa ? ' • ' + escXn(r.TenKhoa) : ''} • ${escXn(String(r.NgayTao || '').slice(0, 16))}</div>
        </div>
        <button type="button" onclick="pickXn(${r.MaChiTietPhieu})" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-[11px] shrink-0">Nhập KQ →</button>
      </div>`).join('');
}

function resetPendingFiltersXn() {
  ['xn_p_q'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
  ['xn_p_prio', 'xn_p_status', 'xn_p_src'].forEach(id => { const el = document.getElementById(id); if (el) el.value = 'all'; });
  renderPendingTableXn();
}

function renderPendingTableXn() {
  const tbody = document.getElementById('xnPendingTbody');
  if (!tbody) return;
  const q = (document.getElementById('xn_p_q')?.value || '').trim().toLowerCase();
  const prio = document.getElementById('xn_p_prio')?.value || 'all';
  const st = document.getElementById('xn_p_status')?.value || 'all';
  const src = document.getElementById('xn_p_src')?.value || 'all';

  const rows = (window._xnPendingRows || []).filter(r => {
    if (prio !== 'all') {
      const p = r.muc_uu_tien || 'thuong';
      if (prio === 'thuong' ? ['stat', 'khan'].includes(p) : p !== prio) return false;
    }
    if (st === 'pending' && r.TrangThai === 'processing') return false;
    if (st === 'processing' && r.TrangThai !== 'processing') return false;
    if (st === 'rejected' && !r.ly_do_tu_choi_mau) return false;
    if (src === 'bs' && r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'walkin' && r.nguon_yeu_cau !== 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'in' && Number(r.la_noi_tru) !== 1) return false;
    if (src === 'out' && Number(r.la_noi_tru) === 1) return false;
    if (q) {
      const hay = [`#${r.MaChiTietPhieu}`, `#${r.MaLichKham}`, `#${r.MaPhieu}`, r.ma_mau, r.TenBenhNhan, r.SdtBenhNhan, r.TenDichVu, r.TenBacSi, r.TenKhoa, r.thong_tin_lam_sang, r.ly_do_kham].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có phiếu xét nghiệm chờ nào khớp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => `
    <tr class="border-b last:border-0 ${r.muc_uu_tien === 'stat' ? 'bg-red-50/40' : 'hover:bg-slate-50/80'}">
      <td class="p-2.5 align-top">
        <div class="font-extrabold text-[#0F4C81]">Ca #${r.MaLichKham} <span class="text-slate-400 font-normal">• P#${r.MaPhieu}</span></div>
        <div class="text-[10px] text-slate-500">Chi tiết #${r.MaChiTietPhieu}${r.SoThuTu ? ' • STT ' + r.SoThuTu : ''}</div>
        <div class="flex flex-wrap gap-1 mt-1">${priorityBadgeXn(r.muc_uu_tien)} ${sourceBadgeXn(r)}</div>
        <div class="text-[10px] text-slate-500 mt-1">${escXn(String(r.NgayTao || '').slice(0, 16))}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-900">${escXn(r.TenBenhNhan)} <span class="text-[10px] text-slate-400 font-normal">(BN #${r.MaBenhNhan})</span></div>
        <div class="text-[10.5px] text-slate-500 mt-0.5">${r.gioitinh ? escXn(r.gioitinh) + ' • ' : ''}${r.ngaysinh ? escXn(String(r.ngaysinh).slice(0, 4)) + ' • ' : ''}${r.SdtBenhNhan ? '📞 ' + escXn(r.SdtBenhNhan) : ''}</div>
        <div class="flex flex-wrap gap-1 mt-1">
          ${Number(r.la_noi_tru) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[9.5px] font-bold">Nội trú</span>' : '<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[9.5px] font-bold">Ngoại trú</span>'}
          ${r.BHYT ? `<span class="px-1.5 py-0.5 rounded bg-cyan-50 text-cyan-800 text-[9.5px] font-semibold">BHYT</span>` : ''}
          ${r.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px]">${escXn(r.ma_so_kham)}</span>` : ''}
        </div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-900">${escXn(r.TenDichVu)}</div>
        <div class="text-[10.5px] text-teal-700 font-semibold mt-0.5">TC: ${escXn(refRangeTextXn(r))}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-semibold text-slate-800">${r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? '🧑 BN tự đăng ký XN riêng' : (r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—')}</div>
        <div class="text-[10px] text-slate-500">${escXn(r.TenKhoa || (r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? 'Khoa Xét nghiệm' : ''))}</div>
        ${r.thong_tin_lam_sang ? `<div class="text-[10px] text-slate-600 mt-0.5 line-clamp-2" title="${escXn(r.thong_tin_lam_sang)}">LS: ${escXn(r.thong_tin_lam_sang)}</div>` : (r.ly_do_kham ? `<div class="text-[10px] text-slate-600 mt-0.5 line-clamp-2">Lý do: ${escXn(r.ly_do_kham)}</div>` : '')}
      </td>
      <td class="p-2.5 align-top text-center">${payStatusBadgeXn(r)}</td>
      <td class="p-2.5 align-top">
        ${r.TrangThai === 'processing'
          ? `<span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-extrabold text-[10px]">⚙️ Đang chạy máy</span>
             <div class="font-mono text-[10.5px] font-bold text-slate-800 mt-1">${escXn(r.ma_mau || '—')}</div>
             <div class="text-[10px] text-slate-500">${escXn(r.loai_benh_pham || '')}</div>`
          : `<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">⏳ Chờ nhận mẫu</span>`}
        ${r.ly_do_tu_choi_mau ? `<div class="mt-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-semibold">🔁 Lấy lại mẫu: ${escXn(r.ly_do_tu_choi_mau)}</div>` : ''}
      </td>
      <td class="p-2.5 align-top text-right">
        <div class="flex flex-wrap justify-end gap-1">
          ${r.TrangThai !== 'processing'
            ? `<button type="button" onclick="openXnSampleModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[10.5px]">🧪 Nhận mẫu</button>`
            : `<button type="button" onclick="printSampleBarcode(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold text-[10.5px]">🏷️ In tem</button>`}
          ${Number(r.la_noi_tru) === 1 && r.TrangThai === 'processing'
            ? `<button type="button" onclick="openXnRejectModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold text-[10.5px]" title="Yêu cầu Điều dưỡng Nội trú lấy lại mẫu hỏng">🔁 Lấy lại mẫu</button>`
            : ''}
          <button type="button" onclick="pickXn(${r.MaChiTietPhieu})" class="px-2.5 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold text-[10.5px]">Nhập KQ →</button>
        </div>
      </td>
    </tr>`).join('');
}

function openXnSampleModal(id) {
  const r = (window._xnPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  document.getElementById('xnSampleId').value = r.MaChiTietPhieu;
  document.getElementById('xnSampleInfo').innerHTML = `<strong>Ca #${r.MaLichKham} • Phiếu #${r.MaPhieu} (#${r.MaChiTietPhieu})</strong><div>${escXn(r.TenBenhNhan)} — ${escXn(r.TenDichVu)}</div>`;
  document.getElementById('xnSampleModal').classList.remove('hidden');
}
function closeXnSampleModal() { document.getElementById('xnSampleModal')?.classList.add('hidden'); }

async function submitAcceptSampleXn(autoPrint = false) {
  const id = +document.getElementById('xnSampleId').value;
  if (!id) return;
  const r = await api(`/can-lam-sang/xn/${id}/tiep-nhan-mau`, 'POST', {
    loai_benh_pham: document.getElementById('xnSampleType').value,
  });
  toast(r.message || 'Đã tiếp nhận mẫu', !!r.success);
  if (r.success) {
    closeXnSampleModal();
    await loadPendingXn();
    if (+document.getElementById('xn_id').value === id) onSelectXnOrder(id);
    if (autoPrint) printSampleBarcode(id);
  }
}

function openXnRejectModal(id) {
  const r = (window._xnPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  document.getElementById('xnRejectId').value = r.MaChiTietPhieu;
  document.getElementById('xnRejectPreset').value = '';
  document.getElementById('xnRejectReason').value = '';
  document.getElementById('xnRejectInfo').innerHTML = `<strong>Phiếu #${r.MaChiTietPhieu} • ${escXn(r.TenBenhNhan)}</strong><div class="mt-0.5">${escXn(r.TenDichVu)}</div>`;
  document.getElementById('xnRejectModal').classList.remove('hidden');
}
function closeXnRejectModal() { document.getElementById('xnRejectModal')?.classList.add('hidden'); }

async function submitRejectSampleXn() {
  const id = +document.getElementById('xnRejectId').value;
  const reason = document.getElementById('xnRejectReason').value.trim();
  if (!reason) return toast('Vui lòng chọn hoặc nhập lý do từ chối mẫu', false);
  const r = await api(`/can-lam-sang/xn/${id}/tu-choi-mau`, 'POST', { ly_do: reason });
  toast(r.message || 'Đã từ chối mẫu', !!r.success);
  if (r.success) {
    closeXnRejectModal();
    await loadPendingXn();
  }
}

function buildBarcodeSvg(code) {
  let x = 4;
  const bars = [];
  const s = String(code || 'MAU');
  for (let i = 0; i < s.length; i++) {
    const ch = s.charCodeAt(i);
    for (let b = 0; b < 5; b++) {
      const bit = (ch >> b) & 1;
      const w = bit ? 2.2 : 1.1;
      if (b % 2 === 0) bars.push(`<rect x="${x.toFixed(1)}" y="0" width="${w}" height="28" fill="#000"/>`);
      x += w + 1.1;
    }
  }
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${Math.ceil(x + 4)} 28" style="width:100%;height:26px;display:block">${bars.join('')}</svg>`;
}

function printSampleBarcode(id) {
  const r = (window._xnPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id))
         || (window._xnCompletedRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  const code = r.ma_mau || `MAU-${r.MaChiTietPhieu}`;
  const birthYr = r.ngaysinh ? String(r.ngaysinh).slice(0, 4) : '';
  const timeStr = String(r.thoi_diem_lay_mau || r.NgayTao || '').slice(0, 16);
  const w = window.open('', '_blank', 'width=440,height=320');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in tem dán ống nghiệm', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Tem_Ong_Mau_${escXn(code)}</title>
  <style>@page{size:60mm 35mm;margin:1.5mm}body{font-family:Arial,sans-serif;font-size:9.5px;margin:0;padding:4px;color:#000}
  .hdr{display:flex;justify-content:space-between;font-weight:bold;border-bottom:1px solid #000;padding-bottom:2px;margin-bottom:3px}
  .code{font-family:monospace;font-size:12px;letter-spacing:1.5px;font-weight:bold;text-align:center;margin-top:2px}</style></head><body>
  <div class="hdr"><span>MEDICORE LAB • Ca #${r.MaLichKham || '-'}</span><span>${r.muc_uu_tien === 'stat' ? '[STAT]' : '#' + r.MaChiTietPhieu}</span></div>
  <div><strong>${escXn(r.TenBenhNhan)}</strong>${birthYr ? ' (' + birthYr + ')' : ''}${r.gioitinh ? ' • ' + escXn(r.gioitinh) : ''}</div>
  <div style="margin:3px 0">${buildBarcodeSvg(code)}<div class="code">${escXn(code)}</div></div>
  <div style="font-weight:bold;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${escXn(r.TenDichVu)}</div>
  <div style="font-size:8.5px;color:#333">${escXn(r.loai_benh_pham || 'Bệnh phẩm')} • ${escXn(timeStr)}</div>
  <script>window.onload=function(){setTimeout(function(){window.print();},200);};<\/script></body></html>`);
  w.document.close();
}

function populateXnOrderSelect() {
  const sel = document.getElementById('xn_id_select');
  if (!sel) return;
  const curVal = sel.value || document.getElementById('xn_id')?.value || '';
  const rows = window._xnPendingRows || [];
  sel.innerHTML = '<option value="">-- Chọn phiếu xét nghiệm cần nhập kết quả (' + rows.length + ' phiếu chờ) --</option>' +
    rows.map(r => `<option value="${r.MaChiTietPhieu}">#${r.MaChiTietPhieu} • ${escXn(r.TenBenhNhan)} — ${escXn(r.TenDichVu)} (${r.muc_uu_tien === 'stat' ? 'STAT' : (r.muc_uu_tien === 'khan' ? 'KHẨN' : 'Thường')})</option>`).join('');
  if (curVal && rows.some(x => String(x.MaChiTietPhieu) === String(curVal))) {
    sel.value = curVal;
  }
}

function setXnInputMode(mode) {
  window._xnInputMode = mode;
  const isNum = mode === 'numeric';
  document.getElementById('xnNumericBox')?.classList.toggle('hidden', !isNum);
  document.getElementById('xnQualitativeBox')?.classList.toggle('hidden', isNum);
  const bNum = document.getElementById('xnModeNumBtn');
  const bQual = document.getElementById('xnModeQualBtn');
  if (bNum && bQual) {
    bNum.className = `px-3 py-1 rounded-lg text-[11px] font-bold ${isNum ? 'bg-[#0F4C81] text-white' : 'text-slate-600 hover:text-slate-900'}`;
    bQual.className = `px-3 py-1 rounded-lg text-[11px] font-bold ${!isNum ? 'bg-[#0F4C81] text-white' : 'text-slate-600 hover:text-slate-900'}`;
  }
  updateXnLivePreview();
}

function pickQualResult(val) {
  const el = document.getElementById('xn_qual');
  if (el) el.value = val;
  document.querySelectorAll('.xn-qual-btn').forEach(btn => {
    const active = btn.textContent.includes(val.split(' ')[0]);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-[#0F4C81]', active);
    btn.classList.toggle('shadow-sm', active);
  });
  updateXnLivePreview();
}

function onSelectXnOrder(id) {
  const r = (window._xnPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  document.getElementById('xn_id').value = r ? r.MaChiTietPhieu : '';
  const card = document.getElementById('xnSelectedCard');
  const refInfo = document.getElementById('xnRefInfo');
  const unitBadge = document.getElementById('xnUnitBadge');
  if (!r) {
    if (card) card.innerHTML = '<div class="text-slate-500 text-center py-4">Hãy chọn một phiếu xét nghiệm từ danh sách phía trên.</div>';
    if (refInfo) refInfo.textContent = 'Chưa chọn phiếu xét nghiệm.';
    if (unitBadge) unitBadge.textContent = '';
    updateXnLivePreview();
    return;
  }

  if (refInfo) refInfo.textContent = `${r.TenDichVu} • Khoảng tham chiếu: ${refRangeTextXn(r)}`;
  if (unitBadge) unitBadge.textContent = (r.don_vi_ket_qua && r.don_vi_ket_qua !== 'Định tính') ? `(${r.don_vi_ket_qua})` : '';
  const machEl = document.getElementById('xn_machine');
  if (machEl) machEl.value = r.may_xet_nghiem || suggestMachineXn(r.TenDichVu);
  setXnInputMode(r.don_vi_ket_qua === 'Định tính' ? 'qualitative' : 'numeric');

  if (card) {
    card.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-slate-200 pb-2">
        <div>
          <div class="font-extrabold text-[#0F4C81] text-sm">Ca khám #${r.MaLichKham} • Phiếu #${r.MaPhieu}</div>
          <div class="text-[10.5px] text-slate-500">Chi tiết #${r.MaChiTietPhieu} • ${escXn(String(r.NgayTao || '').slice(0, 16))}</div>
        </div>
        <div class="flex flex-wrap gap-1">${priorityBadgeXn(r.muc_uu_tien)} ${sourceBadgeXn(r)}</div>
      </div>
      <div class="grid grid-cols-2 gap-2 text-[11px]">
        <div><span class="text-slate-500">Bệnh nhân:</span><div class="font-bold text-slate-900">${escXn(r.TenBenhNhan)} (BN #${r.MaBenhNhan})</div><div class="text-[10px] text-slate-500">${r.gioitinh ? escXn(r.gioitinh) + ' • ' : ''}${r.ngaysinh ? escXn(String(r.ngaysinh).slice(0, 4)) + ' • ' : ''}${escXn(r.SdtBenhNhan || '—')}</div></div>
        <div><span class="text-slate-500">BHYT / Sổ khám:</span><div class="font-semibold text-slate-800">${escXn(r.BHYT || 'Không BHYT')}</div><div class="text-[10px] text-slate-500">${escXn(r.ma_so_kham || '—')}</div></div>
        <div><span class="text-slate-500">Xét nghiệm:</span><div class="font-bold text-slate-900">${escXn(r.TenDichVu)}</div></div>
        <div><span class="text-slate-500">Tham chiếu:</span><div class="font-bold text-teal-700">${escXn(refRangeTextXn(r))}</div></div>
        <div><span class="text-slate-500">Người yêu cầu:</span><div class="font-semibold text-slate-800">${r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? '🧑 BN tự đăng ký' : (r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—')}</div><div class="text-[10px] text-slate-500">${escXn(r.TenKhoa || 'Khoa Xét nghiệm')}</div></div>
        <div><span class="text-slate-500">Thanh toán:</span><div class="mt-0.5">${payStatusBadgeXn(r)}</div></div>
        <div><span class="text-slate-500">Mã ống mẫu:</span><div class="font-mono font-bold text-slate-800">${escXn(r.ma_mau || 'Chưa tiếp nhận')}</div></div>
        <div><span class="text-slate-500">Bệnh phẩm:</span><div class="font-semibold text-slate-700">${escXn(r.loai_benh_pham || '—')}</div></div>
      </div>
      ${r.thong_tin_lam_sang ? `<div class="p-2 rounded-lg bg-white border border-slate-200 text-[11px]"><span class="font-bold text-slate-600">Lâm sàng / Yêu cầu:</span> ${escXn(r.thong_tin_lam_sang)}</div>` : ''}
      ${r.TrangThai !== 'processing'
        ? `<button type="button" onclick="openXnSampleModal(${r.MaChiTietPhieu})" class="w-full py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[11px]">🧪 Tiếp nhận mẫu &amp; Tự sinh Barcode ngay</button>`
        : `<button type="button" onclick="printSampleBarcode(${r.MaChiTietPhieu})" class="w-full py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[11px]">🏷️ In tem mã ống mẫu (${escXn(r.ma_mau || 'Barcode')}) dán ống nghiệm</button>`}
    `;
  }
  updateXnLivePreview();
}

function updateXnLivePreview() {
  const badge = document.getElementById('xnLiveEvalBadge');
  if (!badge) return;
  const id = +document.getElementById('xn_id').value;
  const r = (window._xnPendingRows || []).find(x => Number(x.MaChiTietPhieu) === id);
  const raw = document.getElementById('xn_val')?.value;
  if (!r || raw === '' || raw === null || isNaN(Number(raw))) {
    badge.className = 'px-3 py-2 rounded-xl bg-slate-100 text-slate-500 font-bold text-xs min-w-[165px] text-center border border-slate-200';
    badge.textContent = 'Chờ nhập chỉ số...';
    return;
  }
  const v = Number(raw);
  const minV = r.gia_tri_tham_chieu_min != null ? Number(r.gia_tri_tham_chieu_min) : null;
  const maxV = r.gia_tri_tham_chieu_max != null ? Number(r.gia_tri_tham_chieu_max) : null;
  if (minV !== null && v < minV) {
    badge.className = 'px-3 py-2 rounded-xl bg-amber-100 text-amber-900 font-extrabold text-xs min-w-[165px] text-center border border-amber-300';
    badge.textContent = `↓ Thấp (L) < ${minV}`;
  } else if (maxV !== null && v > maxV) {
    badge.className = 'px-3 py-2 rounded-xl bg-rose-100 text-rose-800 font-extrabold text-xs min-w-[165px] text-center border border-rose-300';
    badge.textContent = `↑ Cao (H) > ${maxV}`;
  } else {
    badge.className = 'px-3 py-2 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-xs min-w-[165px] text-center border border-emerald-300';
    badge.textContent = '✓ Trong ngưỡng bình thường';
  }
}

function pickXn(id) {
  const sel = document.getElementById('xn_id_select');
  if (sel) sel.value = String(id);
  onSelectXnOrder(id);
  navRoleSection('sec-xn-input');
}

window._savingXn = false;
async function saveXn() {
  if (window._savingXn) return;
  const id = +document.getElementById('xn_id').value;
  if (!id) return toast('Vui lòng chọn phiếu xét nghiệm trước khi lưu', false);

  const payload = {
    may_xet_nghiem: document.getElementById('xn_machine')?.value || null,
    ket_qua_text: document.getElementById('xn_note').value.trim(),
    la_gia_tri_nguy_hiem: document.getElementById('xn_crit').checked,
  };

  if (window._xnInputMode === 'qualitative') {
    const qVal = document.getElementById('xn_qual').value.trim();
    if (!qVal) return toast('Vui lòng chọn hoặc nhập Kết quả định tính (Âm tính / Dương tính)', false);
    payload.ket_qua_dinh_tinh = qVal;
  } else {
    const numStr = document.getElementById('xn_val').value;
    if (numStr === '' || isNaN(Number(numStr))) return toast('Vui lòng nhập Giá trị số đo được', false);
    payload.gia_tri_so = Number(numStr);
  }

  window._savingXn = true;
  try {
    const r = await api(`/can-lam-sang/xn/${id}/nhap-ket-qua`, 'POST', payload);
    toast(r.message || 'Đã lưu kết quả XN', !!r.success);
    if (r.success) {
      window._lastSavedXnId = id;
      document.getElementById('btnPrintLastXn')?.classList.remove('hidden');
      document.getElementById('xn_val').value = '';
      document.getElementById('xn_qual').value = '';
      document.getElementById('xn_note').value = '';
      document.getElementById('xn_crit').checked = false;
      document.querySelectorAll('.xn-qual-btn').forEach(btn => btn.classList.remove('ring-2', 'ring-[#0F4C81]', 'shadow-sm'));
      await loadPendingXn();
      onSelectXnOrder('');
    }
  } finally {
    window._savingXn = false;
  }
}

function renderDashCompletedXn() {
  const tbody = document.getElementById('xnDashCompletedTbody');
  if (!tbody) return;
  const q = (document.getElementById('xn_dash_q')?.value || '').trim().toLowerCase();
  const flag = document.getElementById('xn_dash_flag')?.value || 'all';

  const rows = (window._xnCompletedRows || []).filter(r => {
    if (flag === 'critical' && Number(r.la_gia_tri_nguy_hiem) !== 1) return false;
    if (flag === 'abnormal' && !['high', 'low'].includes(r.danh_gia)) return false;
    if (flag === 'normal' && (Number(r.la_gia_tri_nguy_hiem) === 1 || ['high', 'low'].includes(r.danh_gia))) return false;
    if (q) {
      const hay = [`#${r.MaChiTietPhieu}`, r.MaPhieu, r.TenBenhNhan, r.TenDichVu, r.TenBacSi, r.TenKhoa, r.ChiSo, r.KetQua].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-5 text-center text-slate-400">Chưa có kết quả xét nghiệm đã trả nào phù hợp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.slice(0, 10).map(r => `
    <tr class="border-b last:border-0 ${Number(r.la_gia_tri_nguy_hiem) === 1 ? 'bg-red-50/40' : 'hover:bg-slate-50/70'}">
      <td class="p-2">
        <div class="font-bold text-[#0F4C81]">#${r.MaChiTietPhieu}</div>
        <div class="text-[10px] text-slate-500">${escXn(String(r.NgayCoKetQua || r.NgayTao || '—').slice(0, 16))}</div>
      </td>
      <td class="p-2">
        <div class="font-bold text-slate-900">${escXn(r.TenBenhNhan)}</div>
        <div class="text-[10px] text-slate-500">${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'}${r.ma_so_kham ? ' • ' + escXn(r.ma_so_kham) : ''}</div>
      </td>
      <td class="p-2 font-semibold text-slate-800">${escXn(r.TenDichVu)}</td>
      <td class="p-2">
        <div class="font-medium text-slate-800">${r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—'}</div>
        <div class="text-[10px] text-slate-500">${escXn(r.TenKhoa || '')}</div>
      </td>
      <td class="p-2 text-right whitespace-nowrap">
        <div class="font-extrabold text-[#0F4C81]">${escXn(r.ChiSo || r.KetQua || '—')}</div>
        <div class="text-[10px] text-slate-500">TC: ${escXn(refRangeTextXn(r))}</div>
      </td>
      <td class="p-2 text-center">${evalBadgeXn(r)}</td>
      <td class="p-2 text-center">
        <button type="button" onclick="printLabResultA4(${r.MaChiTietPhieu})" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-[10.5px]">🖨️ In</button>
      </td>
    </tr>`).join('');
}

window._xnHistoryPill = 'all';

function setXnHistoryPill(pill) {
  window._xnHistoryPill = pill;
  document.querySelectorAll('.xn-h-pill').forEach(btn => {
    const active = btn.dataset.pill === pill;
    btn.classList.toggle('bg-[#0F4C81]', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('font-extrabold', active);
    if (!active) {
      btn.classList.remove('bg-[#0F4C81]', 'text-white');
    }
  });
  if (pill === 'critical') document.getElementById('xn_h_flag').value = 'critical';
  else if (pill === 'abnormal') document.getElementById('xn_h_flag').value = 'abnormal';
  else document.getElementById('xn_h_flag').value = 'all';

  if (pill === 'pending_doc') document.getElementById('xn_h_src').value = 'doc_wait';
  else if (document.getElementById('xn_h_src').value === 'doc_wait') document.getElementById('xn_h_src').value = 'all';

  renderHistoryTableXn();
}

function resetHistoryFiltersXn() {
  ['xn_h_q', 'xn_h_from', 'xn_h_to'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
  ['xn_h_flag', 'xn_h_src'].forEach(id => { const el = document.getElementById(id); if (el) el.value = 'all'; });
  setXnHistoryPill('all');
}

function renderCriticalAlertBannerXn() {
  const box = document.getElementById('xnCriticalAlertBox');
  const list = document.getElementById('xnCriticalAlertList');
  if (!box || !list) return;
  const unacked = (window._xnCompletedRows || []).filter(r =>
    Number(r.la_gia_tri_nguy_hiem) === 1 && !r.bs_da_nhan_luc && !r.muc_do_danh_gia
  );
  if (!unacked.length) {
    box.classList.add('hidden');
    return;
  }
  box.classList.remove('hidden');
  setXnTxt('xnCriticalUnackedBadge', `${unacked.length} ca chờ BS xác nhận`);
  list.innerHTML = unacked.map(r => `
    <div class="p-3 rounded-xl bg-white border border-red-200 flex flex-wrap items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="font-extrabold text-red-800">
          🔴 Ca #${r.MaLichKham} • ${escXn(r.TenBenhNhan)} — ${escXn(r.TenDichVu)}: <span class="underline">${escXn(r.ChiSo || r.KetQua || '—')}</span>
        </div>
        <div class="text-[10.5px] text-slate-600 mt-0.5">
          BS: ${r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—'}${r.TenKhoa ? ' (' + escXn(r.TenKhoa) + ')' : ''} • Trả lúc: ${escXn(String(r.NgayCoKetQua || '').slice(0, 16))}
          ${Number(r.da_escalate_truong_khoa) === 1 ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-bold">Đã nhắc lúc ${escXn(String(r.escalate_luc || '').slice(11, 16))}</span>` : ''}
        </div>
      </div>
      <div class="flex flex-wrap gap-1.5 shrink-0">
        <button type="button" onclick="openXnHistoryDetailModal(${r.MaChiTietPhieu})" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-[11px]">👁️ Chi tiết</button>
        <button type="button" onclick="escalateCriticalXn(${r.MaChiTietPhieu})" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-extrabold text-[11px]">🔔 Nhắc BS / Báo Trưởng khoa</button>
      </div>
    </div>`).join('');
}

function getFilteredHistoryRowsXn() {
  const q = (document.getElementById('xn_h_q')?.value || '').trim().toLowerCase();
  const fromD = document.getElementById('xn_h_from')?.value || '';
  const toD = document.getElementById('xn_h_to')?.value || '';
  const flag = document.getElementById('xn_h_flag')?.value || 'all';
  const src = document.getElementById('xn_h_src')?.value || 'all';

  return (window._xnCompletedRows || []).filter(r => {
    if (flag === 'critical' && Number(r.la_gia_tri_nguy_hiem) !== 1) return false;
    if (flag === 'abnormal' && !['high', 'low'].includes(r.danh_gia)) return false;
    if (flag === 'normal' && (Number(r.la_gia_tri_nguy_hiem) === 1 || ['high', 'low'].includes(r.danh_gia))) return false;
    if (src === 'bs' && r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'walkin' && r.nguon_yeu_cau !== 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'in' && Number(r.la_noi_tru) !== 1) return false;
    if (src === 'doc_done' && !r.muc_do_danh_gia && !r.bs_da_nhan_luc) return false;
    if (src === 'doc_wait' && (r.muc_do_danh_gia || r.bs_da_nhan_luc)) return false;
    const dt = String(r.NgayCoKetQua || r.NgayTao || '').slice(0, 10);
    if (fromD && dt && dt < fromD) return false;
    if (toD && dt && dt > toD) return false;
    if (q) {
      const hay = [`#${r.MaChiTietPhieu}`, `#${r.MaLichKham}`, `#${r.MaPhieu}`, r.ma_mau, r.TenBenhNhan, r.TenDichVu, r.may_xet_nghiem, r.TenBacSi, r.TenKhoa, r.NguoiThucHien, r.ChiSo, r.KetQua].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderHistoryTableXn() {
  const tbody = document.getElementById('xnHistoryTbody');
  if (!tbody) return;
  const rows = getFilteredHistoryRowsXn();
  setXnTxt('xn_h_showing', rows.length);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có lịch sử xét nghiệm nào phù hợp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const isCritUnacked = Number(r.la_gia_tri_nguy_hiem) === 1 && !r.bs_da_nhan_luc && !r.muc_do_danh_gia;
    return `
    <tr class="border-b last:border-0 ${Number(r.la_gia_tri_nguy_hiem) === 1 ? 'bg-red-50/40' : 'hover:bg-slate-50/70'}">
      <td class="p-2.5 align-top">
        <div class="font-extrabold text-[#0F4C81]">Ca #${r.MaLichKham} <span class="text-slate-400 font-normal">• P#${r.MaPhieu}</span></div>
        <div class="text-[10px] text-slate-500">Chi tiết #${r.MaChiTietPhieu} • ${escXn(String(r.NgayCoKetQua || r.NgayTao || '—').slice(0, 16))}</div>
        <div class="mt-0.5">${sourceBadgeXn(r)}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-900">${escXn(r.TenBenhNhan)}</div>
        <div class="text-[10px] text-slate-500">${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'}${r.ma_so_kham ? ' • ' + escXn(r.ma_so_kham) : ''}</div>
        ${r.ma_mau ? `<div class="font-mono text-[10px] font-bold text-teal-800 mt-0.5">🏷️ ${escXn(r.ma_mau)}</div>` : ''}
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-800">${escXn(r.TenDichVu)}</div>
        ${r.may_xet_nghiem ? `<div class="text-[10px] text-indigo-700 font-medium mt-0.5">⚙️ ${escXn(r.may_xet_nghiem)}</div>` : ''}
        ${r.KetQua && r.KetQua !== r.ChiSo ? `<div class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">${escXn(r.KetQua)}</div>` : ''}
      </td>
      <td class="p-2.5 align-top">
        <div class="font-medium text-slate-800">${r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? '🧑 BN XN riêng' : (r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—')}</div>
        <div class="text-[10px] text-teal-700 font-semibold mt-0.5">KTV: ${escXn(r.NguoiThucHien || 'KTV Lab')}</div>
        ${docReviewBadgeXn(r)}
        ${Number(r.da_escalate_truong_khoa) === 1 ? '<div class="text-[9.5px] text-amber-800 font-bold mt-0.5">🔔 Đã báo Trưởng khoa</div>' : ''}
      </td>
      <td class="p-2.5 align-top text-right whitespace-nowrap">
        <div class="font-extrabold text-[#0F4C81]">${escXn(r.ChiSo || r.KetQua || '—')}</div>
        <div class="text-[10px] text-slate-500">TC: ${escXn(refRangeTextXn(r))}</div>
      </td>
      <td class="p-2.5 align-top text-center">${evalBadgeXn(r)}</td>
      <td class="p-2.5 align-top text-right">
        <div class="flex flex-wrap justify-end gap-1">
          <button type="button" onclick="openXnHistoryDetailModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10.5px]">👁️ Chi tiết</button>
          <button type="button" onclick="printLabResultA4(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-[10.5px]">🖨️ A4</button>
          ${isCritUnacked ? `<button type="button" onclick="escalateCriticalXn(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold text-[10.5px]" title="Nhắc khẩn Bác sĩ & Báo Trưởng khoa">🔔 Nhắc BS</button>` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');
}

function openXnHistoryDetailModal(id) {
  const r = (window._xnCompletedRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  setXnTxt('xnDetailSub', `Ca khám #${r.MaLichKham} • Phiếu #${r.MaPhieu} • Chi tiết #${r.MaChiTietPhieu} • Trả lúc ${String(r.NgayCoKetQua || '—').slice(0, 16)}`);
  const isCritUnacked = Number(r.la_gia_tri_nguy_hiem) === 1 && !r.bs_da_nhan_luc && !r.muc_do_danh_gia;
  document.getElementById('xnDetailBody').innerHTML = `
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="font-extrabold text-[#0F4C81] border-b border-slate-200 pb-1">1. Thông tin Bệnh nhân &amp; Ca khám</div>
        <div><strong>Bệnh nhân:</strong> ${escXn(r.TenBenhNhan)} (BN #${r.MaBenhNhan})</div>
        <div><strong>Giới tính / Năm sinh:</strong> ${escXn(r.gioitinh || '—')} • ${r.ngaysinh ? escXn(String(r.ngaysinh).slice(0, 4)) : '—'}</div>
        <div><strong>SĐT / BHYT:</strong> ${escXn(r.SdtBenhNhan || '—')} • ${escXn(r.BHYT || 'Không BHYT')}</div>
        <div><strong>Nguồn &amp; Sổ khám:</strong> ${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'} • ${escXn(r.ma_so_kham || '—')} ${sourceBadgeXn(r)}</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="font-extrabold text-teal-800 border-b border-slate-200 pb-1">2. Bệnh phẩm &amp; Thiết bị phân tích</div>
        <div><strong>Mã ống mẫu (Barcode):</strong> <span class="font-mono font-bold">${escXn(r.ma_mau || '—')}</span></div>
        <div><strong>Loại bệnh phẩm:</strong> ${escXn(r.loai_benh_pham || '—')}</div>
        <div><strong>Thời điểm lấy mẫu:</strong> ${escXn(String(r.thoi_diem_lay_mau || '—').slice(0, 16))}</div>
        <div><strong>Máy XN thực hiện:</strong> ${escXn(r.may_xet_nghiem || '—')}</div>
      </div>
    </div>

    <div class="p-3.5 rounded-xl border ${Number(r.la_gia_tri_nguy_hiem) === 1 ? 'bg-red-50 border-red-300' : 'bg-sky-50/50 border-sky-200'} space-y-1.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <strong class="text-sm text-slate-900">${escXn(r.TenDichVu)}</strong>
        ${evalBadgeXn(r)}
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
        <div class="p-2 rounded-lg bg-white border"><div class="text-[10px] text-slate-500">Chỉ số kết quả</div><div class="text-base font-extrabold text-[#0F4C81]">${escXn(r.ChiSo || r.KetQua || '—')}</div></div>
        <div class="p-2 rounded-lg bg-white border"><div class="text-[10px] text-slate-500">Khoảng tham chiếu</div><div class="font-bold text-teal-700">${escXn(refRangeTextXn(r))}</div></div>
        <div class="p-2 rounded-lg bg-white border"><div class="text-[10px] text-slate-500">KTV ký xác nhận</div><div class="font-bold text-slate-800">${escXn(r.NguoiThucHien || 'KTV Lab')}</div></div>
      </div>
      ${r.KetQua ? `<div class="pt-1"><strong>Nhận xét KTV:</strong> ${escXn(r.KetQua)}</div>` : ''}
    </div>

    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-1">
      <div class="font-extrabold text-slate-800 border-b border-slate-100 pb-1">3. Phản hồi &amp; Xác nhận của Bác sĩ (Đồng bộ 2 chiều)</div>
      <div><strong>Bác sĩ chỉ định:</strong> ${r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—'}${r.TenKhoa ? ' • ' + escXn(r.TenKhoa) : ''}</div>
      <div><strong>Trạng thái kiểm tra:</strong> ${docReviewBadgeXn(r)}${r.bs_da_nhan_luc ? ` <span class="text-[10.5px] text-emerald-700">(BS xác nhận Critical lúc ${escXn(String(r.bs_da_nhan_luc).slice(0, 16))})</span>` : ''}</div>
      ${r.danh_gia_bs ? `<div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-950"><strong>Nhận xét lâm sàng của BS:</strong> ${escXn(r.danh_gia_bs)}</div>` : ''}
      ${Number(r.da_escalate_truong_khoa) === 1 ? `<div class="text-amber-800 font-semibold">🔔 Đã gửi nhắc khẩn Critical Value tới BS &amp; Trưởng khoa lúc ${escXn(String(r.escalate_luc || '').slice(0, 16))}</div>` : ''}
    </div>
  `;
  document.getElementById('xnDetailFooter').innerHTML = `
    <button type="button" onclick="closeXnHistoryDetailModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white font-semibold">Đóng</button>
    ${r.ma_mau ? `<button type="button" onclick="printSampleBarcode(${r.MaChiTietPhieu})" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 font-bold">🏷️ In lại tem ống</button>` : ''}
    ${isCritUnacked ? `<button type="button" onclick="escalateCriticalXn(${r.MaChiTietPhieu})" class="px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold">🔔 Nhắc BS / Báo Trưởng khoa</button>` : ''}
    <button type="button" onclick="printLabResultA4(${r.MaChiTietPhieu})" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-extrabold">🖨️ In Phiếu KQ (A4)</button>
  `;
  document.getElementById('xnHistoryDetailModal')?.classList.remove('hidden');
}

function closeXnHistoryDetailModal() {
  document.getElementById('xnHistoryDetailModal')?.classList.add('hidden');
}

async function escalateCriticalXn(id) {
  const res = await api(`/can-lam-sang/xn/${id}/nhac-critical`, 'POST', {
    ghi_chu: 'KTV Lab gửi nhắc khẩn Critical Value chờ Bác sĩ xác nhận xử trí.'
  });
  toast(res.message || 'Đã gửi nhắc khẩn Critical Value', !!res.success);
  if (res.success) {
    await loadPendingXn();
    if (!document.getElementById('xnHistoryDetailModal')?.classList.contains('hidden')) {
      openXnHistoryDetailModal(id);
    }
  }
}

function exportLabHistoryCsv() {
  const rows = getFilteredHistoryRowsXn();
  if (!rows.length) return toast('Không có dữ liệu lịch sử xét nghiệm để xuất', false);
  const headers = ['Ca kham', 'Ma phieu', 'Ma chi tiet', 'Ngay tra KQ', 'Nguon', 'Benh nhan', 'Ma mau', 'Ten xet nghiem', 'May XN', 'Ket qua', 'Tham chieu', 'Danh gia', 'Critical', 'Bac si', 'KTV ky', 'Trang thai BS'];
  const csvEsc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [headers.map(csvEsc).join(',')];
  rows.forEach(r => {
    lines.push([
      r.MaLichKham, r.MaPhieu, r.MaChiTietPhieu, String(r.NgayCoKetQua || '').slice(0, 16),
      r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? 'BN XN rieng' : 'BS chi dinh',
      r.TenBenhNhan, r.ma_mau || '', r.TenDichVu, r.may_xet_nghiem || '',
      r.ChiSo || r.KetQua || '', refRangeTextXn(r), r.danh_gia || 'normal',
      Number(r.la_gia_tri_nguy_hiem) === 1 ? 'CO' : 'KHONG',
      r.TenBacSi || '', r.NguoiThucHien || '', r.muc_do_danh_gia || 'Cho BS kiem tra'
    ].map(csvEsc).join(','));
  });
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `So_Lich_Su_Xet_Nghiem_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(a.href);
  toast(`Đã xuất ${rows.length} dòng Sổ Lịch sử Xét nghiệm (CSV)`, true);
}

function printLabHistoryLedgerA4() {
  const rows = getFilteredHistoryRowsXn();
  if (!rows.length) return toast('Không có dữ liệu để in Sổ Xét nghiệm', false);
  const w = window.open('', '_blank', 'width=960,height=780');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  const trs = rows.map((r, i) => `<tr>
    <td>${i + 1}</td><td>Ca #${r.MaLichKham}<br>#${r.MaChiTietPhieu}</td>
    <td><strong>${escXn(r.TenBenhNhan)}</strong><br>${escXn(r.ma_mau || '')}</td>
    <td>${escXn(r.TenDichVu)}<br><small>${escXn(r.may_xet_nghiem || '')}</small></td>
    <td><strong>${escXn(r.ChiSo || r.KetQua || '—')}</strong><br><small>TC: ${escXn(refRangeTextXn(r))}</small></td>
    <td>${Number(r.la_gia_tri_nguy_hiem) === 1 ? '<strong style="color:#b91c1c">CRITICAL</strong>' : escXn(r.danh_gia || 'normal')}</td>
    <td>${escXn(r.NguoiThucHien || 'KTV')}<br><small>${escXn(String(r.NgayCoKetQua || '').slice(0, 16))}</small></td>
  </tr>`).join('');
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>So_Lich_Su_Xet_Nghiem</title>
  <style>@page{size:A4 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:12px;color:#0f172a}
  h2{text-align:center;color:#0F4C81;margin:6px 0}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{border:1px solid #94a3b8;padding:5px 6px;vertical-align:top}th{background:#f1f5f9}</style></head><body>
  <div><strong>KHOA XÉT NGHIỆM — BỆNH VIỆN MEDICORE</strong> • Ngày in: ${new Date().toLocaleString('vi-VN')}</div>
  <h2>SỔ LỊCH SỬ XÉT NGHIỆM ĐÃ TRẢ &amp; GIÁM SÁT CRITICAL VALUE (${rows.length} phiếu)</h2>
  <table><thead><tr><th>STT</th><th>Ca / Phiếu</th><th>Bệnh nhân / Mã mẫu</th><th>Tên XN / Máy</th><th>Kết quả / TC</th><th>Đánh giá</th><th>KTV &amp; Giờ trả</th></tr></thead><tbody>${trs}</tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

window._xnWalkinMeta = null;
async function openXnWalkinModal() {
  document.getElementById('xnWalkinModal')?.classList.remove('hidden');
  if (!window._xnWalkinMeta) {
    const res = await api('/can-lam-sang/xn/danh-muc-tao-phieu');
    window._xnWalkinMeta = res?.data || { patients: [], services: [], doctors: [] };
  }
  const meta = window._xnWalkinMeta;
  const pSel = document.getElementById('xn_wk_patient');
  if (pSel) {
    pSel.innerHTML = '<option value="">-- Chọn Bệnh nhân đăng ký XN riêng --</option>' +
      (meta.patients || []).map(p => `<option value="${p.MaBenhNhan}">#${p.MaBenhNhan} • ${escXn(p.TenBenhNhan)} ${p.SdtBenhNhan ? '(' + escXn(p.SdtBenhNhan) + ')' : ''} ${p.BHYT ? '• BHYT' : ''}</option>`).join('');
  }
  const dSel = document.getElementById('xn_wk_doctor');
  if (dSel) {
    dSel.innerHTML = '<option value="">-- Mặc định BS trực Khoa Xét nghiệm --</option>' +
      (meta.doctors || []).map(d => `<option value="${d.MaBacSi}">BS. ${escXn(d.TenBacSi)}${d.TenKhoa ? ' (' + escXn(d.TenKhoa) + ')' : ''}</option>`).join('');
  }
  const sBox = document.getElementById('xn_wk_services');
  if (sBox) {
    sBox.innerHTML = (meta.services || []).map(s => `
      <label class="flex items-start gap-2 p-2 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 cursor-pointer">
        <input type="checkbox" class="xn-wk-svc mt-0.5 accent-emerald-600" value="${s.MaDichVu}" data-gia="${Number(s.Gia || 0)}" onchange="updateXnWalkinTotal()">
        <div class="min-w-0 flex-1">
          <div class="font-bold text-slate-800">${escXn(s.TenDichVu)}</div>
          <div class="text-[10px] text-slate-500">${Number(s.Gia || 0).toLocaleString('vi-VN')}đ • TC: ${escXn(refRangeTextXn(s))}</div>
        </div>
      </label>`).join('');
  }
  document.getElementById('xn_wk_note').value = '';
  document.getElementById('xn_wk_prio').value = 'thuong';
  updateXnWalkinTotal();
}

function closeXnWalkinModal() {
  document.getElementById('xnWalkinModal')?.classList.add('hidden');
}

function updateXnWalkinTotal() {
  let sum = 0;
  document.querySelectorAll('.xn-wk-svc:checked').forEach(cb => { sum += Number(cb.dataset.gia || 0); });
  setXnTxt('xn_wk_total', sum.toLocaleString('vi-VN'));
}

async function submitXnWalkin() {
  const maBenhNhan = +document.getElementById('xn_wk_patient')?.value;
  const dichVuIds = Array.from(document.querySelectorAll('.xn-wk-svc:checked')).map(cb => +cb.value);
  if (!maBenhNhan) return toast('Vui lòng chọn Bệnh nhân đăng ký xét nghiệm riêng', false);
  if (!dichVuIds.length) return toast('Vui lòng tick chọn ít nhất 1 chỉ số xét nghiệm', false);
  const res = await api('/can-lam-sang/xn/tao-phieu-rieng', 'POST', {
    ma_benh_nhan: maBenhNhan,
    dich_vu_ids: dichVuIds,
    muc_uu_tien: document.getElementById('xn_wk_prio')?.value || 'thuong',
    ma_bac_si_doc_kq: +document.getElementById('xn_wk_doctor')?.value || null,
    ghi_chu: document.getElementById('xn_wk_note')?.value.trim() || null,
  });
  toast(res.message || 'Đã tạo phiếu xét nghiệm riêng', !!res.success);
  if (res.success) {
    closeXnWalkinModal();
    await loadPendingXn();
    navRoleSection('sec-xn-pending');
  }
}

function printLabResultA4(maChiTiet) {
  const r = (window._xnCompletedRows || []).find(x => Number(x.MaChiTietPhieu) === Number(maChiTiet));
  if (!r) return toast('Chưa tìm thấy dữ liệu phiếu kết quả để in', false);
  const w = window.open('', '_blank', 'width=820,height=780');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_Ket_Qua_XN_${r.MaChiTietPhieu}</title>
  <style>@page{size:A4;margin:14mm}body{font-family:"Times New Roman",serif;font-size:13px;color:#0f172a;line-height:1.5}
  h2{text-align:center;color:#0F4C81;margin:8px 0}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #94a3b8;padding:7px 8px}th{background:#f1f5f9}</style></head><body>
  <div style="display:flex;justify-content:space-between;border-bottom:2px solid #0F4C81;padding-bottom:6px">
    <div><strong>KHOA XÉT NGHIỆM — BỆNH VIỆN MEDICORE</strong></div><div>Phiếu #${r.MaChiTietPhieu} • Ngày trả: ${escXn(String(r.NgayCoKetQua || '').slice(0, 16))}</div>
  </div>
  <h2>PHIẾU TRẢ KẾT QUẢ XÉT NGHIỆM</h2>
  <div><strong>Bệnh nhân:</strong> ${escXn(r.TenBenhNhan)} • <strong>Mã sổ:</strong> ${escXn(r.ma_so_kham || '—')} • <strong>BHYT:</strong> ${escXn(r.BHYT || 'Không')}</div>
  <div><strong>Bác sĩ chỉ định:</strong> ${r.TenBacSi ? 'BS. ' + escXn(r.TenBacSi) : '—'} • <strong>Khoa:</strong> ${escXn(r.TenKhoa || '—')} • <strong>Mã mẫu:</strong> ${escXn(r.ma_mau || '—')}</div>
  <table><thead><tr><th>Tên Xét nghiệm</th><th>Kết quả</th><th>Khoảng tham chiếu</th><th>Đơn vị</th><th>Đánh giá</th></tr></thead><tbody>
    <tr><td><strong>${escXn(r.TenDichVu)}</strong></td><td><strong>${escXn(r.ChiSo || r.KetQua || '—')}</strong></td><td>${r.gia_tri_tham_chieu_min ?? '—'} ~ ${r.gia_tri_tham_chieu_max ?? '—'}</td><td>${escXn(r.don_vi_ket_qua || '—')}</td><td><strong>${Number(r.la_gia_tri_nguy_hiem) === 1 ? 'NGUY HIỂM (CRITICAL)' : (r.danh_gia || 'normal')}</strong></td></tr>
  </tbody></table>
  ${r.KetQua ? `<div style="margin-top:10px"><strong>Nhận xét KTV:</strong> ${escXn(r.KetQua)}</div>` : ''}
  <div style="margin-top:24px;display:flex;justify-content:flex-end"><div style="text-align:center"><strong>KỸ THUẬT VIÊN XÉT NGHIỆM</strong><div style="margin-top:36px"><strong>${escXn(r.NguoiThucHien || 'KTV Phòng Lab')}</strong></div></div></div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

function loadMyXnSchedule() {
  if (typeof window.loadMyShiftSchedule === 'function') {
    window.loadMyShiftSchedule({
      listElId: 'xnSchedList',
      statsElId: 'xnSchedStats',
      dateInputId: 'xn_sched_date',
      badgeElId: 'xn_btn_sched',
    });
  }
}

loadPendingXn();
loadMyXnSchedule();
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) loadPendingXn();
}, 15000);
</script>
@endsection
