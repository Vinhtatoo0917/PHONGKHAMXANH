@extends('portal.layout')
@section('title', 'Y tá & Điều dưỡng - Bệnh viện MediCore')
@section('role_label', 'Y tá & Điều dưỡng')
@section('page_title', 'Trang Điều dưỡng: Cấp cứu · Đo sinh hiệu · Y lệnh Nội trú · Chăm sóc & Giường bệnh')

@section('content')
<!-- ==================== 0. DASHBOARD TỔNG QUAN ĐIỀU DƯỠNG ==================== -->
<section id="sec-dashboard" class="role-panel space-y-5">
  <div class="bg-gradient-to-r from-[#0284C7] to-[#0D9488] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-xs uppercase tracking-wider text-white/80 font-semibold">Cổng Điều dưỡng &amp; Y tá lâm sàng</div>
      <h2 class="text-xl font-extrabold mt-0.5">Điều phối Đo sinh hiệu, Cấp cứu &amp; Chăm sóc Nội trú hôm nay</h2>
      <div id="ytZoneAssignmentBadge" class="inline-flex flex-wrap items-center gap-2 mt-1.5 px-3 py-1 rounded-xl bg-white/15 border border-white/25 text-xs font-semibold text-white">Đang tải khu điều trị phụ trách...</div>
      <p class="text-xs text-white/85 mt-1">Đồng bộ thời gian thực theo luồng: Đặt lịch cấp STT trực tiếp → Y tá đo sinh hiệu/sàng lọc → Bác sĩ khám &amp; ra y lệnh → Dược xuất FEFO → Điều dưỡng thực hiện &amp; vệ sinh giường.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-yt-emergency')" class="px-3.5 py-2 rounded-xl bg-red-600 text-white text-xs font-bold hover:bg-red-700 shadow-sm">Cấp cứu trực tiếp (<span id="yt_btn_er_cnt">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-yt-wait')" class="px-3.5 py-2 rounded-xl bg-white text-[#0284C7] text-xs font-bold hover:bg-slate-100">Chờ đo sinh hiệu (<span id="yt_btn_wait_cnt">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-yt-orders')" class="px-3.5 py-2 rounded-xl bg-white/15 border border-white/30 text-white text-xs font-bold hover:bg-white/25">Y lệnh Nội trú (<span id="yt_btn_order_cnt">0</span>)</button>
    </div>
  </div>

  <!-- 6 KPI Cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 text-xs">
    <div onclick="navRoleSection('sec-yt-wait')" class="cursor-pointer bg-white p-4 rounded-2xl border border-slate-200 hover:border-sky-300 shadow-sm space-y-1">
      <div class="text-slate-500 font-semibold">Lịch khám hôm nay</div>
      <div id="yt_kpi_total" class="text-2xl font-extrabold text-[#0F4C81]">0</div>
      <div class="text-[11px] text-slate-500">Đã cấp STT (App &amp; Quầy)</div>
    </div>
    <div onclick="navRoleSection('sec-yt-wait')" class="cursor-pointer bg-amber-50/70 p-4 rounded-2xl border border-amber-200 hover:border-amber-400 shadow-sm space-y-1">
      <div class="text-amber-800 font-semibold">Chờ đo sinh hiệu</div>
      <div id="yt_kpi_wait" class="text-2xl font-extrabold text-amber-700">0</div>
      <div class="text-[11px] text-amber-700">Cần sàng lọc trước khám</div>
    </div>
    <div onclick="navRoleSection('sec-yt-wait')" class="cursor-pointer bg-emerald-50/70 p-4 rounded-2xl border border-emerald-200 hover:border-emerald-400 shadow-sm space-y-1">
      <div class="text-emerald-800 font-semibold">Đã đo sinh hiệu</div>
      <div id="yt_kpi_done" class="text-2xl font-extrabold text-emerald-700">0</div>
      <div class="text-[11px] text-emerald-700">Đã đẩy sang Bác sĩ</div>
    </div>
    <div onclick="navRoleSection('sec-yt-emergency')" class="cursor-pointer bg-rose-50/70 p-4 rounded-2xl border border-rose-200 hover:border-rose-400 shadow-sm space-y-1">
      <div class="text-rose-800 font-semibold">Ca Cấp cứu theo dõi</div>
      <div id="yt_kpi_er" class="text-2xl font-extrabold text-rose-700">0</div>
      <div class="text-[11px] text-rose-700">Ưu tiên Triage Đỏ/Vàng</div>
    </div>
    <div onclick="navRoleSection('sec-yt-orders')" class="cursor-pointer bg-indigo-50/70 p-4 rounded-2xl border border-indigo-200 hover:border-indigo-400 shadow-sm space-y-1">
      <div class="text-indigo-800 font-semibold">Y lệnh chờ thực hiện</div>
      <div id="yt_kpi_orders" class="text-2xl font-extrabold text-indigo-800">0</div>
      <div class="text-[11px] text-indigo-700">KHẨN xếp ưu tiên đầu</div>
    </div>
    <div onclick="navRoleSection('sec-yt-bed')" class="cursor-pointer bg-teal-50/70 p-4 rounded-2xl border border-teal-200 hover:border-teal-400 shadow-sm space-y-1">
      <div class="text-teal-800 font-semibold">Giường chờ vệ sinh</div>
      <div id="yt_kpi_clean" class="text-2xl font-extrabold text-teal-800">0</div>
      <div class="text-[11px] text-teal-700">Cần dọn sạch để nhận BN</div>
    </div>
  </div>

  <!-- Luồng công việc nhanh trên Dashboard -->
  <div class="grid lg:grid-cols-2 gap-5 text-xs">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
      <div class="flex items-center justify-between">
        <div>
          <div class="font-bold text-sm text-[#0F4C81]">Bệnh nhân kế tiếp chờ đo sinh hiệu</div>
          <div class="text-[11px] text-slate-500">Ưu tiên đối tượng ưu tiên &amp; thứ tự STT</div>
        </div>
        <button type="button" onclick="navRoleSection('sec-yt-wait')" class="px-2.5 py-1 rounded-lg bg-sky-50 text-[#0F4C81] font-bold hover:bg-sky-100">Xem tất cả →</button>
      </div>
      <div id="ytDashWaitPreview" class="space-y-2">Đang tải...</div>
    </div>

    <div class="bg-white rounded-2xl border border-rose-200 p-4 space-y-3">
      <div class="flex items-center justify-between">
        <div>
          <div class="font-bold text-sm text-rose-700">Cấp cứu &amp; Y lệnh KHẨN cần chú ý ngay</div>
          <div class="text-[11px] text-slate-500">Tự động gom các ca Cấp cứu đang theo dõi &amp; Y lệnh Khẩn</div>
        </div>
        <button type="button" onclick="navRoleSection('sec-yt-emergency')" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold hover:bg-rose-100">Mở Cấp cứu →</button>
      </div>
      <div id="ytDashUrgentPreview" class="space-y-2">Đang tải...</div>
    </div>
  </div>
</section>

<!-- ==================== 1. CẤP CỨU TRỰC TIẾP (SINH HIỆU & CHĂM SÓC) ==================== -->
<section id="sec-yt-emergency" class="role-panel hidden bg-white rounded-2xl border border-rose-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-rose-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-rose-700">1. Cấp cứu trực tiếp — Theo dõi Sinh hiệu, Glasgow &amp; Chăm sóc Điều dưỡng</h2>
      <p class="text-xs text-slate-500 mt-0.5">Nhận ngay hồ sơ từ Lễ tân tiếp nhận cấp cứu. Ca ĐỎ nguy kịch xếp trên cùng; cập nhật sinh hiệu &amp; ghi nhận chăm sóc đồng bộ tức thì sang Bác sĩ trực.</p>
    </div>
    <button type="button" onclick="loadNurseEmergency()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700">Làm mới</button>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3">
      <div class="text-[11px] font-semibold text-rose-700 uppercase">Đỏ — Nguy kịch</div>
      <div id="yt_er_red" class="text-2xl font-black text-rose-700 mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
      <div class="text-[11px] font-semibold text-amber-800 uppercase">Vàng — Khẩn cấp</div>
      <div id="yt_er_yellow" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3">
      <div class="text-[11px] font-semibold text-sky-800 uppercase">Tổng đang cấp cứu</div>
      <div id="yt_er_active" class="text-2xl font-black text-sky-700 mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-3">
      <div class="text-[11px] font-semibold text-purple-800 uppercase">Thiếu sinh hiệu cơ bản</div>
      <div id="yt_er_missing" class="text-2xl font-black text-purple-700 mt-0.5">0</div>
    </div>
  </div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-5">
      <input id="yt_er_q" oninput="renderNurseEmergency()" placeholder="Tìm tên BN, mã CC, giường, SĐT, mô tả ban đầu..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-3">
      <select id="yt_er_triage" onchange="renderNurseEmergency()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả màu Triage</option>
        <option value="do">Đỏ - Nguy kịch</option>
        <option value="vang">Vàng - Khẩn cấp</option>
        <option value="xanh">Xanh - Ổn định</option>
        <option value="den">Đen - Ngưng tuần hoàn</option>
      </select>
    </div>
    <div class="sm:col-span-3">
      <select id="yt_er_status" onchange="renderNurseEmergency()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="dang_cap_cuu">Đang cấp cứu</option>
        <option value="all">Tất cả trạng thái</option>
      </select>
    </div>
    <div class="sm:col-span-1">
      <button type="button" onclick="resetYtErFilters()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa</button>
    </div>
  </div>

  <div id="ytEmergencyBox" class="space-y-3">Đang tải danh sách cấp cứu...</div>
</section>

<!-- ==================== 2. DANH SÁCH CHỜ ĐO SINH HIỆU ==================== -->
<section id="sec-yt-wait" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">2. Danh sách Bệnh nhân Chờ / Đã đo Sinh hiệu</h2>
      <p class="text-xs text-slate-500 mt-0.5">Hiển thị đầy đủ danh tính (SKB, BHYT, SĐT, nhóm máu, dị ứng), phòng/bác sĩ khám và cảnh báo chỉ số bất thường. Bấm "Đo sinh hiệu" để nhập đủ 13 thông số.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <input id="yt_wait_date" type="date" onchange="loadWaitingList()" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      <button type="button" onclick="document.getElementById('yt_wait_date').value=getTodayStr(); loadWaitingList()" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Hôm nay</button>
      <button type="button" onclick="exportYtVitalsCsv()" class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold">Xuất Excel (CSV)</button>
      <button type="button" onclick="loadWaitingList()" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-5">
      <input id="yt_wait_q" oninput="renderWaitingList()" placeholder="Tìm theo tên BN, SĐT, SKB, BHYT, phòng khám, bác sĩ..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-3">
      <select id="yt_wait_status" onchange="renderWaitingList()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả (Chờ đo + Đã đo)</option>
        <option value="pending">Chưa đo sinh hiệu</option>
        <option value="done">Đã đo sinh hiệu</option>
        <option value="abnormal">Có cảnh báo bất thường</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <select id="yt_wait_room" onchange="renderWaitingList()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả phòng</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <button type="button" onclick="resetWaitFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
    </div>
  </div>

  <div id="waitBox" class="space-y-3">Đang tải danh sách bệnh nhân...</div>
</section>

<!-- ==================== 3. NHẬP DẤU HIỆU SINH TỒN (ĐỦ 13 TRƯỜNG + BMI + CẢNH BÁO) ==================== -->
<section id="sec-yt-vitals" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">3. Nhập Dấu hiệu Sinh tồn &amp; Sàng lọc ban đầu (Chuẩn bệnh viện)</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tự động tính BMI + phân loại thể trạng, cảnh báo sinh hiệu bất thường và đồng bộ tiền sử dị ứng sang Sổ khám bệnh &amp; màn hình Bác sĩ.</p>
    </div>
    <button type="button" onclick="navRoleSection('sec-yt-wait')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 font-semibold">← Chọn bệnh nhân khác</button>
  </div>

  <!-- Thanh chọn nhanh bệnh nhân & Thẻ định danh an toàn -->
  <div class="grid lg:grid-cols-12 gap-3 bg-sky-50/60 border border-sky-200 rounded-2xl p-3.5">
    <div class="lg:col-span-5">
      <label class="block text-[11px] font-bold text-[#0F4C81] mb-1">Chọn nhanh bệnh nhân hôm nay (Đã cấp STT)</label>
      <select id="sh_patient_picker" onchange="onPickVitalFromSelect()" class="w-full px-3 py-2 rounded-xl border border-sky-300 bg-white font-semibold text-slate-800">
        <option value="">-- Chọn bệnh nhân để đo / cập nhật sinh hiệu --</option>
      </select>
    </div>
    <div id="selectedPatientCard" class="lg:col-span-7 p-2.5 rounded-xl bg-white border border-sky-100 text-slate-600 flex items-center">
      Chưa chọn bệnh nhân — hãy chọn từ danh sách bên trái hoặc bấm "Đo sinh hiệu" tại mục Danh sách chờ đo.
    </div>
  </div>

  <!-- Cảnh báo sinh hiệu bất thường realtime -->
  <div id="vitalAlertBanner" class="hidden p-3 rounded-xl border-2 border-rose-300 bg-rose-50 text-rose-800 font-semibold space-y-1"></div>

  <input type="hidden" id="sh_lk" value="">

  <!-- Nhóm 1: Chỉ số sinh tồn cốt lõi -->
  <div class="border border-slate-200 rounded-2xl p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="font-bold text-sm text-slate-800">A. Chỉ số sinh tồn cốt lõi</div>
      <div id="sh_bmi_live" class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-xs">BMI: —</div>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Nhiệt độ (°C) <span class="text-[11px] font-normal text-slate-400">(30–45)</span></label>
        <input id="sh_temp" type="number" min="30" max="45" step="0.1" oninput="updateLiveVitalsCalc()" placeholder="VD: 36.8 (30–45)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Mạch / Nhịp tim <span class="text-[11px] font-normal text-slate-400">(20–250 l/p)</span></label>
        <input id="sh_hr" type="number" min="20" max="250" oninput="updateLiveVitalsCalc()" placeholder="VD: 78 (20–250)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Nhịp thở <span class="text-[11px] font-normal text-slate-400">(5–80 l/p)</span></label>
        <input id="sh_rr" type="number" min="5" max="80" oninput="updateLiveVitalsCalc()" placeholder="VD: 18 (5–80)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">SpO2 (%) <span class="text-[11px] font-normal text-slate-400">(50–100)</span></label>
        <input id="sh_spo2" type="number" min="50" max="100" oninput="updateLiveVitalsCalc()" placeholder="VD: 98 (50–100)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Huyết áp tâm thu <span class="text-[11px] font-normal text-slate-400">(40–300 mmHg)</span></label>
        <input id="sh_sys" type="number" min="40" max="300" oninput="updateLiveVitalsCalc()" placeholder="VD: 120 (40–300)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Huyết áp tâm trương <span class="text-[11px] font-normal text-slate-400">(20–200 mmHg)</span></label>
        <input id="sh_dia" type="number" min="20" max="200" oninput="updateLiveVitalsCalc()" placeholder="VD: 80 (20–200)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Cân nặng (kg) <span class="text-[11px] font-normal text-slate-400">(1–350)</span></label>
        <input id="sh_kg" type="number" min="1" max="350" step="0.1" oninput="updateLiveVitalsCalc()" placeholder="VD: 60 (1–350)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Chiều cao (cm) <span class="text-[11px] font-normal text-slate-400">(30–250)</span></label>
        <input id="sh_cm" type="number" min="30" max="250" step="0.5" oninput="updateLiveVitalsCalc()" placeholder="VD: 168 (30–250)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
    </div>
  </div>

  <!-- Nhóm 2: Sàng lọc đau, dị ứng & lý do khám -->
  <div class="border border-slate-200 rounded-2xl p-4 space-y-3">
    <div class="font-bold text-sm text-slate-800">B. Sàng lọc Đau (VAS), Tiền sử Dị ứng &amp; Ghi nhận Điều dưỡng</div>
    <div class="grid md:grid-cols-12 gap-3">
      <div class="md:col-span-3">
        <label class="block font-semibold text-slate-600 mb-1">Thang điểm đau VAS (0–10)</label>
        <select id="sh_pain" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
          <option value="">-- Chưa đánh giá --</option>
          <option value="0">0 — Không đau</option>
          <option value="1">1 — Rất nhẹ</option>
          <option value="2">2 — Đau nhẹ</option>
          <option value="3">3 — Đau nhẹ - vừa</option>
          <option value="4">4 — Đau vừa</option>
          <option value="5">5 — Đau vừa nhiều</option>
          <option value="6">6 — Đau khá nhiều</option>
          <option value="7">7 — Đau nặng</option>
          <option value="8">8 — Đau rất nặng</option>
          <option value="9">9 — Đau dữ dội</option>
          <option value="10">10 — Đau không chịu nổi</option>
        </select>
      </div>
      <div class="md:col-span-9">
        <label class="block font-semibold text-slate-600 mb-1">Tiền sử dị ứng (Thuốc / Thức ăn / Thời tiết)</label>
        <input id="sh_allergy" placeholder="VD: Không ghi nhận / Dị ứng Penicillin, Hải sản..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div class="md:col-span-6">
        <label class="block font-semibold text-slate-600 mb-1">Lý do khám / Triệu chứng chính</label>
        <input id="sh_reason" placeholder="VD: Sốt nhẹ 2 ngày, ho khan, đau đầu..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div class="md:col-span-6">
        <label class="block font-semibold text-slate-600 mb-1">Ghi chú điều dưỡng gửi Bác sĩ</label>
        <input id="sh_note" placeholder="VD: BN mệt nhiều, đề nghị ưu tiên khám sớm..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
      <div class="flex flex-wrap gap-1.5 text-[11px]">
        <button type="button" onclick="fillNormalVitalsPreset()" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-semibold">Điền nhanh chỉ số bình thường</button>
        <button type="button" onclick="clearVitalForm()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Xóa trắng form</button>
      </div>
      <button type="button" onclick="saveVitals()" class="px-6 py-2.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold shadow-sm">Lưu dấu hiệu sinh tồn &amp; Chuyển Bác sĩ</button>
    </div>
  </div>
</section>

<!-- ==================== 4. Y LỆNH NỘI TRÚ TỪ BÁC SĨ ==================== -->
<section id="sec-yt-orders" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">4. Thực hiện Y lệnh Nội trú từ Bác sĩ</h2>
      <p class="text-xs text-slate-500 mt-0.5">Kiểm tra rõ danh tính bệnh nhân, cảnh báo dị ứng, tên thuốc/số lượng và trạng thái xuất kho FEFO từ Dược trước khi xác nhận đã thực hiện tại giường.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" onclick="exportYtOrdersCsv()" class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold">Xuất Excel (CSV)</button>
      <button type="button" onclick="loadNurseOrders()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <div id="ytOrderKpiCards" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-5">
      <input id="yt_ord_q" oninput="renderNurseOrders()" placeholder="Tìm theo tên BN, SKB, phòng, giường, thuốc, nội dung, BS..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-2">
      <select id="yt_ord_type" onchange="renderNurseOrders()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả loại</option>
        <option value="thuoc">Y lệnh Thuốc</option>
        <option value="cham_soc">Chăm sóc</option>
        <option value="theo_doi">Theo dõi</option>
        <option value="xet_nghiem">Xét nghiệm</option>
        <option value="khac">Khác</option>
      </select>
    </div>
    <div class="sm:col-span-3">
      <select id="yt_ord_status" onchange="renderNurseOrders()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="pending">Chưa thực hiện</option>
        <option value="urgent">Chỉ Y lệnh KHẨN</option>
        <option value="done">Đã thực hiện</option>
        <option value="all">Tất cả trạng thái</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <button type="button" onclick="resetOrderFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
    </div>
  </div>

  <div id="nurseOrdersBox" class="space-y-2.5">Đang tải y lệnh nội trú...</div>
</section>

<!-- ==================== 5. THEO DÕI NỘI TRÚ & GHI DIỄN BIẾN CHĂM SÓC (MỚI) ==================== -->
<section id="sec-yt-inpatients" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">5. Theo dõi Bệnh nhân Nội trú &amp; Ghi Nhật ký Chăm sóc Điều dưỡng</h2>
      <p class="text-xs text-slate-500 mt-0.5">Theo dõi toàn bộ bệnh nhân đang nằm điều trị nội trú theo Khu · Tầng · Phòng · Giường, xem y lệnh và ghi diễn biến chăm sóc / sinh hiệu tại giường đồng bộ sang Bác sĩ.</p>
    </div>
    <button type="button" onclick="loadNurseInpatients()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
  </div>

  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
    <div class="sm:col-span-6">
      <input id="yt_inp_q" oninput="renderNurseInpatients()" placeholder="Tìm theo tên BN, SKB, SĐT, BHYT, phòng/giường, lý do nhập viện..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
    </div>
    <div class="sm:col-span-4">
      <select id="yt_inp_dept" onchange="renderNurseInpatients()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả Khoa điều trị</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <button type="button" onclick="document.getElementById('yt_inp_q').value=''; document.getElementById('yt_inp_dept').value='all'; renderNurseInpatients()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
    </div>
  </div>

  <div id="ytInpatientsBox" class="space-y-3">Đang tải danh sách bệnh nhân nội trú...</div>
</section>

<!-- ==================== 6. VỆ SINH GIƯỜNG BỆNH ==================== -->
<section id="sec-yt-bed" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">6. Vệ sinh &amp; Bàn giao Giường bệnh Sẵn sàng</h2>
      <p class="text-xs text-slate-500 mt-0.5">Hoàn tất khử khuẩn &amp; dọn sạch giường sau xuất viện / kết thúc cấp cứu (<code>bao_tri</code> → <code>trong</code>) để Lễ tân &amp; Bác sĩ phân giường mới ngay.</p>
    </div>
    <button type="button" onclick="loadCleaningBeds()" class="px-3.5 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Làm mới</button>
  </div>

  <div id="ytBedKpiCards" class="grid grid-cols-2 md:grid-cols-3 gap-3"></div>

  <div id="ytCleaningBedsGrid" class="grid md:grid-cols-2 gap-3">Đang tải danh sách giường chờ vệ sinh...</div>

  <div class="flex flex-wrap gap-2 pt-3 border-t border-slate-100">
    <input id="bed_id" type="number" placeholder="Hoặc nhập trực tiếp Mã Giường cần xác nhận sạch..." class="flex-1 min-w-[220px] px-3 py-2 rounded-xl border border-slate-300">
    <button type="button" onclick="cleanBed()" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">Xác nhận giường sạch</button>
  </div>
</section>

<!-- ==================== 7. LỊCH TRỰC 24/7 ĐIỀU DƯỠNG (MỚI) ==================== -->
<section id="sec-yt-duty" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
  <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-extrabold text-base text-[#0F4C81]">7. Lịch trực 24/7 &amp; Kíp trực Điều dưỡng / Bác sĩ</h2>
      <p class="text-xs text-slate-500 mt-0.5">Xem ca trực cá nhân, bấm xác nhận nhận ca trực và tra cứu SĐT bác sĩ trực các khoa khi cần báo cáo diễn biến bệnh nhân.</p>
    </div>
    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-0.5">
      <button type="button" id="ytDutyMineBtn" onclick="setYtDutyMode('mine')" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">Ca trực của tôi</button>
      <button type="button" id="ytDutyAllBtn" onclick="setYtDutyMode('all')" class="px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white font-semibold">Toàn kíp trực 24/7</button>
    </div>
  </div>
  <div id="ytDutyListBox" class="space-y-2.5">Đang tải lịch trực...</div>
</section>

<!-- ==================== MODAL 1: CẬP NHẬT SINH HIỆU & CHĂM SÓC CẤP CỨU ==================== -->
<div id="ytErModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full p-5 shadow-xl text-xs space-y-3 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between border-b pb-2.5">
      <div>
        <h3 id="ytErModalTitle" class="font-bold text-base text-rose-700">Cập nhật Sinh hiệu &amp; Chăm sóc Cấp cứu</h3>
        <p id="ytErModalSub" class="text-[11px] text-slate-500 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeYtErModal()" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <input type="hidden" id="yt_er_id" value="">

    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Phân loại Triage</label>
        <select id="yt_er_m_triage" class="w-full px-2.5 py-2 rounded-xl border bg-white font-semibold">
          <option value="do">ĐỎ — Nguy kịch</option>
          <option value="vang">VÀNG — Khẩn cấp</option>
          <option value="xanh">XANH — Ổn định</option>
          <option value="den">ĐEN — Ngưng tuần hoàn</option>
        </select>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Mạch (lần/phút)</label>
        <input id="yt_er_m_hr" type="number" class="w-full px-2.5 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">SpO2 (%)</label>
        <input id="yt_er_m_spo2" type="number" class="w-full px-2.5 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">HA Tâm thu (mmHg)</label>
        <input id="yt_er_m_sbp" type="number" class="w-full px-2.5 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">HA Tâm trương (mmHg)</label>
        <input id="yt_er_m_dbp" type="number" class="w-full px-2.5 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Nhiệt độ (°C) / Nhịp thở</label>
        <div class="grid grid-cols-2 gap-1.5">
          <input id="yt_er_m_temp" type="number" step="0.1" placeholder="°C" class="w-full px-2 py-2 rounded-xl border">
          <input id="yt_er_m_rr" type="number" placeholder="l/p" class="w-full px-2 py-2 rounded-xl border">
        </div>
      </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
      <div class="flex items-center justify-between">
        <span class="font-bold text-slate-700">Đánh giá lại Thang điểm Glasgow (GCS)</span>
        <span id="ytErGcsBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">GCS: 15/15</span>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <select id="yt_er_m_e" onchange="updateYtErGcs()" class="px-2 py-1.5 rounded-lg border bg-white">
          <option value="4">E4 - Mở tự nhiên</option>
          <option value="3">E3 - Mở khi gọi</option>
          <option value="2">E2 - Mở khi đau</option>
          <option value="1">E1 - Không mở</option>
        </select>
        <select id="yt_er_m_v" onchange="updateYtErGcs()" class="px-2 py-1.5 rounded-lg border bg-white">
          <option value="5">V5 - Đúng, rõ</option>
          <option value="4">V4 - Lú lẫn</option>
          <option value="3">V3 - Từ vô nghĩa</option>
          <option value="2">V2 - Rên rỉ</option>
          <option value="1">V1 - Không nói</option>
        </select>
        <select id="yt_er_m_m" onchange="updateYtErGcs()" class="px-2 py-1.5 rounded-lg border bg-white">
          <option value="6">M6 - Đúng lệnh</option>
          <option value="5">M5 - Gạt đúng chỗ đau</option>
          <option value="4">M4 - Co rút chi</option>
          <option value="3">M3 - Gấp cứng</option>
          <option value="2">M2 - Duỗi cứng</option>
          <option value="1">M1 - Không cử động</option>
        </select>
      </div>
    </div>

    <div>
      <label class="block font-semibold text-slate-600 mb-1">Ghi nhận chăm sóc điều dưỡng (tự ghi mốc giờ &amp; đẩy sang Bác sĩ)</label>
      <textarea id="yt_er_m_note" rows="2" placeholder="VD: Đã cho thở Oxy 5L/p, thiết lập đường truyền NaCl 0.9%, mắc monitor..." class="w-full px-3 py-2 rounded-xl border"></textarea>
      <div class="flex flex-wrap gap-1 mt-1.5 text-[11px]">
        <button type="button" onclick="appendYtErNote('Cho thở Oxy 5L/phút qua mask')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200">+ Thở Oxy 5L/p</button>
        <button type="button" onclick="appendYtErNote('Thiết lập đường truyền tĩnh mạch NaCl 0.9%')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200">+ Truyền dịch</button>
        <button type="button" onclick="appendYtErNote('Mắc Monitor theo dõi sinh hiệu liên tục')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200">+ Mắc Monitor</button>
        <button type="button" onclick="appendYtErNote('Băng ép cầm máu, chăm sóc vết thương')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200">+ Băng ép cầm máu</button>
        <button type="button" onclick="appendYtErNote('Đã báo Bác sĩ trực cấp cứu khám ngay')" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-200 text-rose-700 font-semibold">+ Đã báo BS trực</button>
      </div>
    </div>

    <div class="flex justify-end gap-2 pt-2 border-t">
      <button type="button" onclick="closeYtErModal()" class="px-4 py-2 rounded-xl border font-semibold">Hủy</button>
      <button type="button" onclick="submitYtErModal()" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold">Lưu sinh hiệu &amp; Chăm sóc</button>
    </div>
  </div>
</div>

<!-- ==================== MODAL 2: NHẬT KÝ CHĂM SÓC ĐIỀU DƯỠNG NỘI TRÚ ==================== -->
<div id="ytCareModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full p-5 shadow-xl text-xs space-y-4 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between border-b pb-2.5">
      <div>
        <h3 id="ytCareModalTitle" class="font-bold text-base text-[#0F4C81]">Nhật ký Chăm sóc Điều dưỡng &amp; Y lệnh</h3>
        <p id="ytCareModalSub" class="text-[11px] text-slate-500 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeYtCareModal()" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <input type="hidden" id="yt_care_nv_id" value="">

    <div class="rounded-xl border border-sky-200 bg-sky-50/50 p-3.5 space-y-2.5">
      <div class="font-bold text-[#0F4C81]">Ghi diễn biến chăm sóc điều dưỡng tại giường</div>
      <textarea id="yt_care_status" rows="2" placeholder="VD: BN tỉnh, tiếp xúc tốt, Mạch 78 l/p, HA 120/80 mmHg, T 36.8°C, SpO2 98%, ăn uống được..." class="w-full px-3 py-2 rounded-xl border bg-white"></textarea>
      <input id="yt_care_note" placeholder="Ghi chú thêm / Bàn giao ca trực sau (tùy chọn)..." class="w-full px-3 py-1.5 rounded-xl border bg-white">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-1 text-[10px]">
          <button type="button" onclick="appendCareText('BN tỉnh, tiếp xúc tốt, sinh hiệu ổn định (M 78, HA 120/80, T 36.8°C, SpO2 98%)')" class="px-2 py-0.5 rounded bg-white border hover:bg-sky-50">+ Sinh hiệu ổn</button>
          <button type="button" onclick="appendCareText('Đã thay băng vết mổ vô khuẩn, vết mổ khô sạch')" class="px-2 py-0.5 rounded bg-white border hover:bg-sky-50">+ Thay băng</button>
          <button type="button" onclick="appendCareText('Đã thực hiện y lệnh thuốc sáng/chiều đầy đủ, không phản ứng bất thường')" class="px-2 py-0.5 rounded bg-white border hover:bg-sky-50">+ Đã phát thuốc</button>
        </div>
        <button type="button" onclick="submitYtCareNote()" class="px-4 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Lưu diễn biến</button>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-3">
      <div class="space-y-1.5">
        <div class="font-bold text-slate-700">Lịch sử diễn biến điều trị</div>
        <div id="ytCareNotesList" class="space-y-1.5 max-h-60 overflow-y-auto"></div>
      </div>
      <div class="space-y-1.5">
        <div class="font-bold text-slate-700">Y lệnh hiện tại của bệnh nhân</div>
        <div id="ytCareOrdersList" class="space-y-1.5 max-h-60 overflow-y-auto"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
window._ytWaitingList = [];
window._ytEmergencyCases = [];
window._ytOrdersList = [];
window._ytCleaningBeds = [];
window._ytFreeBeds = [];
window._ytInpatients = [];
window._ytDutyRows = [];
window._ytDutyMode = 'mine';
window._ytLoadedTabs = {};

function escYt(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function getTodayStr() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function calcYtAge(dob) {
  if (!dob) return '';
  const d = new Date(dob);
  if (isNaN(d.getTime())) return '';
  return Math.max(0, new Date().getFullYear() - d.getFullYear()) + ' tuổi';
}

function setYtTxt(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = String(val);
}

// ==================== INITIAL LOAD (CORE DASHBOARD ONLY) ====================
async function initDashboard() {
  const dateEl = document.getElementById('yt_wait_date');
  if (dateEl && !dateEl.value) dateEl.value = getTodayStr();
  const ngay = dateEl?.value || getTodayStr();

  const [waitRes, erRes, ordRes, bedRes, zoneRes] = await Promise.all([
    api(`/yta/danh-sach-cho?ngay=${encodeURIComponent(ngay)}`),
    api('/cap-cuu/danh-sach'),
    api('/yta/y-lenh-noi-tru'),
    api('/noi-tru/giuong-trong'),
    api('/yta/thong-tin-khu'),
  ]);

  const zProf = zoneRes?.data?.profile;
  const zBadge = document.getElementById('ytZoneAssignmentBadge');
  if (zBadge && zProf) {
    zBadge.innerHTML = `👩‍⚕️ <strong>${escYt(zProf.HoTen || zProf.email)}</strong> • 🏥 <strong>${escYt(zProf.ten_khu || 'Chưa phân khu')}${zProf.tang ? ' (' + escYt(zProf.tang) + ')' : ''}</strong> • ${escYt(zProf.TenKhoa || '')}${zProf.TenTruongKhoa ? ' • ★ Trưởng khoa xếp lịch: <strong>BS. ' + escYt(zProf.TenTruongKhoa) + '</strong>' : ''}`;
  }

  window._ytWaitingList = waitRes?.data || [];
  window._ytEmergencyCases = erRes?.data || [];
  window._ytOrdersList = ordRes?.data || [];
  window._ytCleaningBeds = bedRes?.cleaning_beds || [];
  window._ytFreeBeds = bedRes?.data || [];

  updateDashboardSummary();
  populateVitalPicker();
  renderWaitingList();
  renderNurseEmergency();
  renderNurseOrders();
  renderCleaningBeds();
}

function updateDashboardSummary() {
  const waitList = window._ytWaitingList || [];
  const doneCnt = waitList.filter(p => !!p.sinh_hieu_id).length;
  const pendingWait = waitList.length - doneCnt;
  const activeEr = (window._ytEmergencyCases || []).filter(c => c.ket_qua_dieu_tri === 'dang_cap_cuu');
  const pendingOrders = (window._ytOrdersList || []).filter(o => o.trang_thai !== 'hoan_thanh');
  const cleaningCnt = (window._ytCleaningBeds || []).length;

  setYtTxt('yt_kpi_total', waitList.length);
  setYtTxt('yt_kpi_wait', pendingWait);
  setYtTxt('yt_kpi_done', doneCnt);
  setYtTxt('yt_kpi_er', activeEr.length);
  setYtTxt('yt_kpi_orders', pendingOrders.length);
  setYtTxt('yt_kpi_clean', cleaningCnt);
  setYtTxt('yt_btn_er_cnt', activeEr.length);
  setYtTxt('yt_btn_wait_cnt', pendingWait);
  setYtTxt('yt_btn_order_cnt', pendingOrders.length);

  // Dashboard preview: next waiting patients
  const wPrev = document.getElementById('ytDashWaitPreview');
  if (wPrev) {
    const nextPending = waitList.filter(p => !p.sinh_hieu_id).slice(0, 5);
    wPrev.innerHTML = !nextPending.length
      ? '<div class="p-4 text-center rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">✓ Tất cả bệnh nhân hôm nay đều đã được đo sinh hiệu!</div>'
      : nextPending.map(p => `
        <div class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between gap-2 hover:border-sky-300">
          <div class="min-w-0">
            <div class="font-bold text-slate-900 truncate">STT #${p.SoThuTu ?? '-'} • ${escYt(p.TenBenhNhan)} ${p.la_uu_tien ? '<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px]">Ưu tiên</span>' : ''}</div>
            <div class="text-[11px] text-slate-500 truncate">${escYt(p.TenPhong || '')} • BS. ${escYt(p.TenBacSi || '')} • ${escYt(p.ma_so_kham || '')}</div>
          </div>
          <button type="button" onclick="pickPatient(${Number(p.MaLichKham)})" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold shrink-0">Đo ngay</button>
        </div>`).join('');
  }

  // Dashboard preview: urgent ER + urgent orders
  const uPrev = document.getElementById('ytDashUrgentPreview');
  if (uPrev) {
    const urgentOrders = pendingOrders.filter(o => o.muc_uu_tien === 'khan').slice(0, 3);
    const topEr = activeEr.slice(0, 3);
    const cards = [];
    topEr.forEach(c => {
      cards.push(`<div class="p-2.5 rounded-xl border border-rose-200 bg-rose-50/50 flex items-center justify-between gap-2">
        <div class="min-w-0"><strong class="text-rose-800">#CC-${c.id} • ${escYt(c.TenBenhNhan || 'BN cấp cứu')}</strong><div class="text-[11px] text-slate-600 truncate">SpO2 ${c.spo2 ?? '-'}% • Mạch ${c.nhip_tim ?? '-'} • ${c.MaGiuong ? 'Giường #' + c.MaGiuong : 'Băng ca'}</div></div>
        <button type="button" onclick="openYtErModal(${c.id})" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold shrink-0">Chăm sóc</button>
      </div>`);
    });
    urgentOrders.forEach(o => {
      cards.push(`<div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/50 flex items-center justify-between gap-2">
        <div class="min-w-0"><strong class="text-amber-900">[Y LỆNH KHẨN] ${escYt(o.TenBenhNhan)} • Giường ${o.MaGiuong}</strong><div class="text-[11px] text-slate-600 truncate">${escYt(o.noi_dung)}</div></div>
        <button type="button" onclick="navRoleSection('sec-yt-orders')" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold shrink-0">Xem</button>
      </div>`);
    });
    uPrev.innerHTML = cards.length ? cards.join('') : '<div class="p-4 text-center rounded-xl bg-slate-50 border text-slate-500">Hiện không có ca cấp cứu hay y lệnh khẩn nào đang chờ.</div>';
  }
}

window.onRoleSectionActivated = function(sectionId) {
  if (sectionId === 'sec-yt-inpatients' && !window._ytLoadedTabs.inpatients) {
    window._ytLoadedTabs.inpatients = true;
    loadNurseInpatients();
  } else if (sectionId === 'sec-yt-duty' && !window._ytLoadedTabs.duty) {
    window._ytLoadedTabs.duty = true;
    loadYtDutyRoster();
  }
};

// ==================== 1. CẤP CỨU TRỰC TIẾP ====================
function resetYtErFilters() {
  if (document.getElementById('yt_er_q')) document.getElementById('yt_er_q').value = '';
  if (document.getElementById('yt_er_triage')) document.getElementById('yt_er_triage').value = 'all';
  if (document.getElementById('yt_er_status')) document.getElementById('yt_er_status').value = 'dang_cap_cuu';
  renderNurseEmergency();
}

async function loadNurseEmergency() {
  const erRes = await api('/cap-cuu/danh-sach');
  window._ytEmergencyCases = erRes?.data || [];
  updateDashboardSummary();
  renderNurseEmergency();
}

function renderNurseEmergency() {
  const box = document.getElementById('ytEmergencyBox');
  if (!box) return;
  const activeEr = (window._ytEmergencyCases || []).filter(c => c.ket_qua_dieu_tri === 'dang_cap_cuu');
  setYtTxt('yt_er_red', activeEr.filter(c => c.mau_triage === 'do').length);
  setYtTxt('yt_er_yellow', activeEr.filter(c => c.mau_triage === 'vang').length);
  setYtTxt('yt_er_active', activeEr.length);
  setYtTxt('yt_er_missing', activeEr.filter(c => !c.nhip_tim || !c.spo2 || !c.huyet_ap_tam_thu).length);

  const fTriage = document.getElementById('yt_er_triage')?.value || 'all';
  const fStatus = document.getElementById('yt_er_status')?.value || 'dang_cap_cuu';
  const q = (document.getElementById('yt_er_q')?.value || '').trim().toLowerCase();

  const rows = (window._ytEmergencyCases || []).filter(c => {
    if (fTriage !== 'all' && c.mau_triage !== fTriage) return false;
    if (fStatus !== 'all' && c.ket_qua_dieu_tri !== fStatus) return false;
    if (q) {
      const hay = `${c.id} ${c.TenBenhNhan || ''} ${c.TenPhong || ''} ${c.MaGiuong || ''} ${c.mo_ta_ban_dau || ''} ${c.sdt || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-5 rounded-xl border border-dashed text-center text-slate-400">Không có ca cấp cứu nào phù hợp bộ lọc.</div>';
    return;
  }

  const triMeta = {
    do: ['ĐỎ — NGUY KỊCH', 'bg-rose-600 text-white', 'border-rose-300 bg-rose-50/40'],
    vang: ['VÀNG — KHẨN CẤP', 'bg-amber-500 text-white', 'border-amber-300 bg-amber-50/30'],
    xanh: ['XANH — ỔN ĐỊNH', 'bg-emerald-600 text-white', 'border-slate-200 bg-white'],
    den: ['ĐEN — NGƯNG TUẦN HOÀN', 'bg-slate-800 text-white', 'border-slate-300 bg-slate-50'],
  };
  const stMap = { dang_cap_cuu: 'Đang cấp cứu', nhap_vien: 'Đã chuyển Nội trú', cho_ve: 'Đã cho về', chuyen_vien: 'Chuyển viện', tu_vong: 'Tử vong' };

  box.innerHTML = rows.map(c => {
    const [tLbl, tBadge, cardCls] = triMeta[c.mau_triage] || ['PHÂN LOẠI', 'bg-slate-500 text-white', 'border-slate-200 bg-white'];
    const critical = (c.spo2 && c.spo2 < 92) || (c.huyet_ap_tam_thu && (c.huyet_ap_tam_thu < 90 || c.huyet_ap_tam_thu >= 180)) || (c.diem_glasgow && c.diem_glasgow <= 8);
    return `
      <div class="p-4 rounded-2xl border-2 ${cardCls} space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="font-extrabold text-sm text-[#0F4C81]">#CC-${c.id} • ${escYt(c.TenBenhNhan || 'BN chưa rõ')}</span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${tBadge}">${tLbl}</span>
              ${c.la_benh_nhan_chua_ro ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Vô danh</span>' : ''}
              <span class="px-2 py-0.5 rounded bg-white border text-slate-700 font-semibold text-[10px]">${stMap[c.ket_qua_dieu_tri] || c.ket_qua_dieu_tri}</span>
            </div>
            <div class="text-[11px] text-slate-600 mt-0.5 flex flex-wrap gap-x-3">
              <span>Tiếp nhận: <strong>${escYt(String(c.thoi_diem_tiep_nhan || '').slice(0, 16))}</strong> (${escYt(c.hinh_thuc_den || 'Cấp cứu')})</span>
              <span>${c.MaGiuong ? `🛏 <strong>Giường #${c.MaGiuong} (${escYt(c.TenPhong || '')})</strong>` : '🛏 Băng ca Cấp cứu'}</span>
              ${c.TenBacSi ? `<span>BS trực: <strong>BS. ${escYt(c.TenBacSi)}</strong></span>` : ''}
            </div>
          </div>
          ${c.ket_qua_dieu_tri === 'dang_cap_cuu' ? `<button type="button" onclick="openYtErModal(${c.id})" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shrink-0">Đo lại sinh hiệu / Chăm sóc</button>` : ''}
        </div>
        <div class="grid md:grid-cols-2 gap-2.5 bg-white/90 rounded-xl p-3 border border-slate-200/80">
          <div class="space-y-1">
            <div class="font-semibold text-slate-500 uppercase text-[10px]">Sinh hiệu &amp; Glasgow hiện tại</div>
            <div class="${critical ? 'text-rose-700 font-bold' : 'text-slate-800 font-semibold'}">
              Mạch ${c.nhip_tim ?? '-'} l/p • SpO2 ${c.spo2 ?? '-'}% • HA ${c.huyet_ap_tam_thu ?? '-'}/${c.huyet_ap_tam_truong ?? '-'} • T ${c.nhiet_do ?? '-'}°C • NT ${c.nhip_tho ?? '-'} l/p
            </div>
            ${c.diem_glasgow ? `<div class="font-semibold ${c.diem_glasgow <= 8 ? 'text-rose-700' : 'text-slate-700'}">Glasgow: ${c.diem_glasgow}/15 (E${c.glasgow_mo_mat}V${c.glasgow_loi_noi}M${c.glasgow_van_dong})</div>` : ''}
            ${c.tien_su_di_ung ? `<div class="text-rose-700 font-bold">⚠ Dị ứng: ${escYt(c.tien_su_di_ung)}</div>` : ''}
          </div>
          <div class="space-y-1">
            <div><span class="font-semibold text-slate-500">Tình trạng vào viện:</span> <span class="text-slate-800">${escYt(c.mo_ta_ban_dau || '-')}</span></div>
            ${c.xu_tri_ban_dau ? `<div class="whitespace-pre-line text-teal-800"><span class="font-semibold text-slate-500">Diễn biến &amp; Xử trí:</span> ${escYt(c.xu_tri_ban_dau)}</div>` : ''}
          </div>
        </div>
      </div>`;
  }).join('');
}

function openYtErModal(caseId) {
  const c = (window._ytEmergencyCases || []).find(x => x.id === caseId);
  if (!c) return;
  document.getElementById('yt_er_id').value = c.id;
  document.getElementById('ytErModalTitle').textContent = `Cập nhật Sinh hiệu & Chăm sóc — #CC-${c.id} (${c.TenBenhNhan || ''})`;
  document.getElementById('ytErModalSub').textContent = `${c.MaGiuong ? 'Giường #' + c.MaGiuong + ' • ' + (c.TenPhong || '') : 'Băng ca Cấp cứu'} • Tiếp nhận: ${String(c.thoi_diem_tiep_nhan || '').slice(0, 16)}`;
  document.getElementById('yt_er_m_triage').value = c.mau_triage || 'do';
  document.getElementById('yt_er_m_hr').value = c.nhip_tim ?? '';
  document.getElementById('yt_er_m_spo2').value = c.spo2 ?? '';
  document.getElementById('yt_er_m_sbp').value = c.huyet_ap_tam_thu ?? '';
  document.getElementById('yt_er_m_dbp').value = c.huyet_ap_tam_truong ?? '';
  document.getElementById('yt_er_m_temp').value = c.nhiet_do ?? '';
  document.getElementById('yt_er_m_rr').value = c.nhip_tho ?? '';
  document.getElementById('yt_er_m_e').value = c.glasgow_mo_mat || 4;
  document.getElementById('yt_er_m_v').value = c.glasgow_loi_noi || 5;
  document.getElementById('yt_er_m_m').value = c.glasgow_van_dong || 6;
  document.getElementById('yt_er_m_note').value = '';
  updateYtErGcs();
  document.getElementById('ytErModal').classList.remove('hidden');
}

function closeYtErModal() {
  document.getElementById('ytErModal')?.classList.add('hidden');
}

function updateYtErGcs() {
  const gcs = (+document.getElementById('yt_er_m_e').value || 4) + (+document.getElementById('yt_er_m_v').value || 5) + (+document.getElementById('yt_er_m_m').value || 6);
  const badge = document.getElementById('ytErGcsBadge');
  if (!badge) return;
  badge.textContent = `GCS: ${gcs}/15`;
  badge.className = gcs <= 8 ? 'px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-bold' : (gcs <= 12 ? 'px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold' : 'px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold');
}

function appendYtErNote(txt) {
  const el = document.getElementById('yt_er_m_note');
  if (!el) return;
  const cur = el.value.trim();
  if (!cur.toLowerCase().includes(txt.toLowerCase())) {
    el.value = cur ? `${cur}; ${txt}` : txt;
  }
}

async function submitYtErModal() {
  const id = +document.getElementById('yt_er_id').value;
  if (!id) return;
  const payload = {
    mau_triage: document.getElementById('yt_er_m_triage').value,
    glasgow_mo_mat: +document.getElementById('yt_er_m_e').value,
    glasgow_loi_noi: +document.getElementById('yt_er_m_v').value,
    glasgow_van_dong: +document.getElementById('yt_er_m_m').value,
    ghi_chu_cham_soc: document.getElementById('yt_er_m_note').value.trim() || null,
  };
  const hr = +document.getElementById('yt_er_m_hr').value;
  const spo2 = +document.getElementById('yt_er_m_spo2').value;
  const sbp = +document.getElementById('yt_er_m_sbp').value;
  const dbp = +document.getElementById('yt_er_m_dbp').value;
  const temp = parseFloat(document.getElementById('yt_er_m_temp').value);
  const rr = +document.getElementById('yt_er_m_rr').value;
  if (hr) payload.nhip_tim = hr;
  if (spo2) payload.spo2 = spo2;
  if (sbp) payload.huyet_ap_tam_thu = sbp;
  if (dbp) payload.huyet_ap_tam_truong = dbp;
  if (!Number.isNaN(temp)) payload.nhiet_do = temp;
  if (rr) payload.nhip_tho = rr;

  const r = await api(`/cap-cuu/${id}/sinh-hieu`, 'PATCH', payload);
  toast(r?.message || 'Đã cập nhật cấp cứu', !!r?.success);
  if (r?.success) {
    closeYtErModal();
    await loadNurseEmergency();
  }
}

// ==================== 2. DANH SÁCH CHỜ ĐO SINH HIỆU ====================
async function loadWaitingList() {
  const ngay = document.getElementById('yt_wait_date')?.value || getTodayStr();
  const res = await api(`/yta/danh-sach-cho?ngay=${encodeURIComponent(ngay)}`);
  window._ytWaitingList = res?.data || [];
  updateDashboardSummary();
  populateVitalPicker();
  renderWaitingList();
}

function resetWaitFilters() {
  if (document.getElementById('yt_wait_q')) document.getElementById('yt_wait_q').value = '';
  if (document.getElementById('yt_wait_status')) document.getElementById('yt_wait_status').value = 'all';
  if (document.getElementById('yt_wait_room')) document.getElementById('yt_wait_room').value = 'all';
  renderWaitingList();
}

function renderWaitingList() {
  const box = document.getElementById('waitBox');
  if (!box) return;
  const all = window._ytWaitingList || [];

  // Populate room filter dropdown
  const rSel = document.getElementById('yt_wait_room');
  if (rSel) {
    const prev = rSel.value || 'all';
    const rooms = [...new Set(all.map(p => p.TenPhong).filter(Boolean))].sort();
    rSel.innerHTML = '<option value="all">Tất cả phòng (' + rooms.length + ')</option>' +
      rooms.map(rm => `<option value="${escYt(rm)}">${escYt(rm)}</option>`).join('');
    if (rooms.includes(prev)) rSel.value = prev;
  }

  const q = (document.getElementById('yt_wait_q')?.value || '').trim().toLowerCase();
  const stF = document.getElementById('yt_wait_status')?.value || 'all';
  const rmF = document.getElementById('yt_wait_room')?.value || 'all';

  const rows = all.filter(p => {
    if (stF === 'pending' && p.sinh_hieu_id) return false;
    if (stF === 'done' && !p.sinh_hieu_id) return false;
    if (stF === 'abnormal' && !p.canh_bao_bat_thuong) return false;
    if (rmF !== 'all' && p.TenPhong !== rmF) return false;
    if (q) {
      const hay = [p.TenBenhNhan, p.sdt, p.ma_so_kham, p.BHYT, p.TenPhong, p.TenBacSi, p.TenKhoa, p.ly_do_kham, p.ly_do_dat_lich, 'stt ' + p.SoThuTu].join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-6 rounded-xl border border-dashed text-center text-slate-400">Không có bệnh nhân nào phù hợp bộ lọc trong ngày này.</div>';
    return;
  }

  box.innerHTML = rows.map(p => {
    const measured = !!p.sinh_hieu_id;
    const abnormal = !!p.canh_bao_bat_thuong;
    const ageStr = calcYtAge(p.ngaysinh);
    const allergy = p.di_ung || p.tien_su_di_ung || '';
    const borderCls = abnormal ? 'border-rose-300 bg-rose-50/40' : (measured ? 'border-emerald-200 bg-emerald-50/20' : 'border-amber-200 bg-amber-50/20');
    return `
      <div class="p-4 rounded-2xl border-2 ${borderCls} space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded-lg bg-[#0F4C81] text-white font-extrabold">STT #${p.SoThuTu ?? '-'}</span>
              <strong class="text-sm text-slate-900">${escYt(p.TenBenhNhan)}</strong>
              <span class="text-[11px] text-slate-500">(${escYt(p.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
              ${p.ma_so_kham ? `<span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escYt(p.ma_so_kham)}</span>` : ''}
              ${p.la_uu_tien ? `<span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">★ Ưu tiên${p.doi_tuong_uu_tien ? ': ' + escYt(p.doi_tuong_uu_tien) : ''}</span>` : ''}
              ${measured ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Đã đo sinh hiệu</span>' : '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Chờ đo sinh hiệu</span>'}
              ${abnormal ? '<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-extrabold text-[10px]">⚠ Sinh hiệu bất thường</span>' : ''}
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3 gap-y-0.5">
              <span>📞 ${escYt(p.sdt || '—')}</span>
              <span>${p.BHYT ? '🏥 BHYT: ' + escYt(p.BHYT) : 'Dịch vụ'}</span>
              ${p.nhom_mau ? `<span>🩸 Nhóm máu: <strong>${escYt(p.nhom_mau)}</strong></span>` : ''}
              <span>📍 <strong>${escYt(p.TenPhong || '—')}</strong> (${escYt(p.TenKhoa || p.ChuyenKhoa || '')} • ${escYt(p.TenCa || '')})</span>
              <span>👨‍⚕️ BS. <strong>${escYt(p.TenBacSi || '—')}</strong></span>
              <span>${p.ThoiDiemCheckIn ? '🕒 Tiếp nhận: ' + escYt(String(p.ThoiDiemCheckIn).slice(11, 16)) : '✓ Đã cấp STT trực tiếp'}</span>
            </div>
            ${allergy ? `<div class="text-[11px] font-bold text-rose-700">⚠ Dị ứng: ${escYt(allergy)}</div>` : ''}
          </div>
          <button type="button" onclick="pickPatient(${Number(p.MaLichKham)})" class="px-3.5 py-2 rounded-xl ${measured ? 'bg-sky-600 hover:bg-sky-700' : 'bg-teal-600 hover:bg-teal-700'} text-white font-bold shrink-0">${measured ? 'Cập nhật sinh hiệu' : 'Đo sinh hiệu ngay'}</button>
        </div>

        ${measured ? `
          <div class="grid sm:grid-cols-3 gap-2 p-2.5 rounded-xl bg-white border border-slate-200/80 text-[11px]">
            <div><span class="text-slate-400 block">Nhiệt độ / Mạch / NT / SpO2</span><strong class="${abnormal ? 'text-rose-700' : 'text-slate-800'}">${p.nhiet_do ?? '-'}°C • M ${p.nhip_tim ?? '-'} • NT ${p.nhip_tho ?? '-'} • SpO2 ${p.spo2 ?? '-'}%</strong></div>
            <div><span class="text-slate-400 block">Huyết áp / Cân nặng / BMI</span><strong class="text-slate-800">HA ${p.huyet_ap_tam_thu ?? '-'}/${p.huyet_ap_tam_truong ?? '-'} • ${p.can_nang ?? '-'}kg/${p.chieu_cao ?? '-'}cm (BMI ${p.bmi ?? '-'})</strong></div>
            <div><span class="text-slate-400 block">Đau VAS / Lý do / Ghi chú</span><span class="text-slate-700">${p.diem_dau != null ? `VAS ${p.diem_dau}/10 • ` : ''}${escYt(p.ly_do_kham || p.ly_do_dat_lich || '—')}${p.ghi_chu ? ' • ' + escYt(p.ghi_chu) : ''}</span></div>
          </div>
        ` : (p.ly_do_dat_lich ? `<div class="text-[11px] text-slate-600 bg-white px-3 py-1.5 rounded-lg border">Lý do đăng ký khám: <strong>${escYt(p.ly_do_dat_lich)}</strong></div>` : '')}
      </div>`;
  }).join('');
}

// ==================== 3. NHẬP DẤU HIỆU SINH TỒN ====================
function populateVitalPicker() {
  const sel = document.getElementById('sh_patient_picker');
  if (!sel) return;
  const cur = sel.value || document.getElementById('sh_lk')?.value || '';
  const list = window._ytWaitingList || [];
  sel.innerHTML = '<option value="">-- Chọn bệnh nhân để đo / cập nhật sinh hiệu --</option>' +
    list.map(p => `<option value="${p.MaLichKham}">STT #${p.SoThuTu ?? '-'} — ${escYt(p.TenBenhNhan)} (${escYt(p.ma_so_kham || '#LK ' + p.MaLichKham)}) ${p.sinh_hieu_id ? '[Đã đo]' : '[Chờ đo]'}</option>`).join('');
  if (cur) sel.value = String(cur);
}

function onPickVitalFromSelect() {
  const id = Number(document.getElementById('sh_patient_picker')?.value || 0);
  if (id) pickPatient(id, false);
}

function pickPatient(maLichKham, switchTab = true) {
  const p = (window._ytWaitingList || []).find(x => Number(x.MaLichKham) === Number(maLichKham));
  document.getElementById('sh_lk').value = maLichKham;
  const picker = document.getElementById('sh_patient_picker');
  if (picker) picker.value = String(maLichKham);

  const card = document.getElementById('selectedPatientCard');
  if (card && p) {
    const ageStr = calcYtAge(p.ngaysinh);
    const oldAllergy = p.di_ung || p.tien_su_di_ung || '';
    card.innerHTML = `
      <div class="space-y-0.5 w-full">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="px-2 py-0.5 rounded bg-[#0F4C81] text-white font-bold">STT #${p.SoThuTu ?? '-'}</span>
          <strong class="text-sm text-slate-900">${escYt(p.TenBenhNhan)}</strong>
          <span class="text-[11px] text-slate-500">(${escYt(p.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
          ${p.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escYt(p.ma_so_kham)}</span>` : ''}
        </div>
        <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
          <span>📞 ${escYt(p.sdt || '—')}</span>
          <span>${p.BHYT ? 'BHYT: ' + escYt(p.BHYT) : 'Dịch vụ'}</span>
          <span>Phòng: <strong>${escYt(p.TenPhong || '—')}</strong> • BS. <strong>${escYt(p.TenBacSi || '—')}</strong></span>
        </div>
        ${oldAllergy ? `<div class="text-[11px] font-bold text-rose-700">⚠ Tiền sử dị ứng: ${escYt(oldAllergy)}</div>` : ''}
      </div>`;
  }

  // Pre-fill all 13 fields from existing record (or clear cleanly for new patient)
  document.getElementById('sh_temp').value = p?.nhiet_do ?? '';
  document.getElementById('sh_hr').value = p?.nhip_tim ?? '';
  document.getElementById('sh_rr').value = p?.nhip_tho ?? '';
  document.getElementById('sh_spo2').value = p?.spo2 ?? '';
  document.getElementById('sh_sys').value = p?.huyet_ap_tam_thu ?? '';
  document.getElementById('sh_dia').value = p?.huyet_ap_tam_truong ?? '';
  document.getElementById('sh_kg').value = p?.can_nang ?? '';
  document.getElementById('sh_cm').value = p?.chieu_cao ?? '';
  document.getElementById('sh_pain').value = p?.diem_dau != null ? String(p.diem_dau) : '';
  document.getElementById('sh_allergy').value = p?.di_ung || p?.tien_su_di_ung || '';
  document.getElementById('sh_reason').value = p?.ly_do_kham || p?.ly_do_dat_lich || '';
  document.getElementById('sh_note').value = p?.ghi_chu ?? '';

  updateLiveVitalsCalc();
  if (switchTab) navRoleSection('sec-yt-vitals');
}

function fillNormalVitalsPreset() {
  document.getElementById('sh_temp').value = '36.8';
  document.getElementById('sh_hr').value = '78';
  document.getElementById('sh_rr').value = '18';
  document.getElementById('sh_spo2').value = '98';
  document.getElementById('sh_sys').value = '120';
  document.getElementById('sh_dia').value = '80';
  if (!document.getElementById('sh_pain').value) document.getElementById('sh_pain').value = '0';
  updateLiveVitalsCalc();
}

function clearVitalForm() {
  ['sh_temp','sh_hr','sh_rr','sh_spo2','sh_sys','sh_dia','sh_kg','sh_cm','sh_pain','sh_allergy','sh_reason','sh_note'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  updateLiveVitalsCalc();
}

function updateLiveVitalsCalc() {
  const kg = parseFloat(document.getElementById('sh_kg')?.value);
  const cm = parseFloat(document.getElementById('sh_cm')?.value);
  const bmiEl = document.getElementById('sh_bmi_live');
  if (bmiEl) {
    if (kg > 0 && cm > 0) {
      const bmi = +(kg / ((cm / 100) * (cm / 100))).toFixed(1);
      let cat = 'Bình thường', cls = 'bg-emerald-100 text-emerald-800';
      if (bmi < 18.5) { cat = 'Thiếu cân'; cls = 'bg-sky-100 text-sky-800'; }
      else if (bmi >= 25 && bmi < 30) { cat = 'Thừa cân'; cls = 'bg-amber-100 text-amber-800'; }
      else if (bmi >= 30) { cat = 'Béo phì'; cls = 'bg-rose-100 text-rose-800'; }
      bmiEl.textContent = `BMI: ${bmi} (${cat})`;
      bmiEl.className = `px-3 py-1 rounded-full font-bold text-xs ${cls}`;
    } else {
      bmiEl.textContent = 'BMI: —';
      bmiEl.className = 'px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-xs';
    }
  }

  // Real-time abnormal vital flags
  const flags = [];
  const temp = parseFloat(document.getElementById('sh_temp')?.value);
  const hr = parseInt(document.getElementById('sh_hr')?.value, 10);
  const rr = parseInt(document.getElementById('sh_rr')?.value, 10);
  const spo2 = parseInt(document.getElementById('sh_spo2')?.value, 10);
  const sys = parseInt(document.getElementById('sh_sys')?.value, 10);
  const dia = parseInt(document.getElementById('sh_dia')?.value, 10);

  if (spo2 && spo2 < 94) flags.push(`SpO2 thấp nguy hiểm (${spo2}% < 94%)`);
  if (temp && temp >= 38.0) flags.push(`Sốt cao (${temp}°C ≥ 38.0°C)`);
  if (temp && temp < 35.5) flags.push(`Hạ thân nhiệt (${temp}°C)`);
  if (sys && sys >= 140) flags.push(`Tăng huyết áp tâm thu (${sys} mmHg)`);
  if (sys && sys < 90) flags.push(`Tụt huyết áp (${sys} mmHg < 90)`);
  if (dia && dia >= 90) flags.push(`Huyết áp tâm trương cao (${dia} mmHg)`);
  if (hr && (hr > 110 || hr < 50)) flags.push(`Nhịp tim bất thường (${hr} lần/phút)`);
  if (rr && (rr > 24 || rr < 12)) flags.push(`Nhịp thở bất thường (${rr} lần/phút)`);

  const alertEl = document.getElementById('vitalAlertBanner');
  if (alertEl) {
    if (flags.length) {
      alertEl.classList.remove('hidden');
      alertEl.innerHTML = `<div>⚠ CẢNH BÁO SINH HIỆU BẤT THƯỜNG — Đề nghị báo Bác sĩ ưu tiên khám sớm:</div><div class="text-[11px] font-normal">• ${flags.join(' • ')}</div>`;
    } else {
      alertEl.classList.add('hidden');
    }
  }
}

async function saveVitals() {
  const lkId = Number(document.getElementById('sh_lk')?.value || 0);
  if (!lkId) return toast('Vui lòng chọn bệnh nhân trước khi lưu sinh hiệu', false);

  const painVal = document.getElementById('sh_pain')?.value;
  const payload = {
    MaLichKham: lkId,
    nhiet_do: parseFloat(document.getElementById('sh_temp').value) || null,
    nhip_tim: parseInt(document.getElementById('sh_hr').value, 10) || null,
    nhip_tho: parseInt(document.getElementById('sh_rr').value, 10) || null,
    spo2: parseInt(document.getElementById('sh_spo2').value, 10) || null,
    huyet_ap_tam_thu: parseInt(document.getElementById('sh_sys').value, 10) || null,
    huyet_ap_tam_truong: parseInt(document.getElementById('sh_dia').value, 10) || null,
    can_nang: parseFloat(document.getElementById('sh_kg').value) || null,
    chieu_cao: parseFloat(document.getElementById('sh_cm').value) || null,
    diem_dau: painVal !== '' ? parseInt(painVal, 10) : null,
    di_ung: document.getElementById('sh_allergy').value.trim() || null,
    ly_do_kham: document.getElementById('sh_reason').value.trim() || null,
    ghi_chu: document.getElementById('sh_note').value.trim() || null,
  };

  const r = await api('/yta/sinh-hieu', 'POST', payload);
  toast(r?.message || 'Đã lưu sinh hiệu', !!r?.success);
  if (r?.success) {
    await loadWaitingList();
  }
}

// ==================== 4. Y LỆNH NỘI TRÚ ====================
async function loadNurseOrders() {
  const r = await api('/yta/y-lenh-noi-tru');
  window._ytOrdersList = r?.data || [];
  updateDashboardSummary();
  renderNurseOrders();
}

function resetOrderFilters() {
  if (document.getElementById('yt_ord_q')) document.getElementById('yt_ord_q').value = '';
  if (document.getElementById('yt_ord_type')) document.getElementById('yt_ord_type').value = 'all';
  if (document.getElementById('yt_ord_status')) document.getElementById('yt_ord_status').value = 'pending';
  renderNurseOrders();
}

function renderNurseOrders() {
  const all = window._ytOrdersList || [];
  const kpiEl = document.getElementById('ytOrderKpiCards');
  const pending = all.filter(o => o.trang_thai !== 'hoan_thanh');
  const urgentPending = pending.filter(o => o.muc_uu_tien === 'khan');
  const waitingPharm = pending.filter(o => o.loai_y_lenh === 'thuoc' && o.MaThuoc && o.trang_thai_duoc !== 'da_xuat_kho');
  const done = all.filter(o => o.trang_thai === 'hoan_thanh');

  if (kpiEl) {
    kpiEl.innerHTML = `
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">Tổng Y lệnh</div><div class="text-xl font-extrabold text-[#0F4C81]">${all.length}</div></div>
      <div class="p-3 rounded-xl bg-rose-50 border border-rose-200"><div class="text-rose-700 font-semibold">Y lệnh KHẨN chưa làm</div><div class="text-xl font-extrabold text-rose-700">${urgentPending.length}</div></div>
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-amber-800 font-semibold">Chờ Dược xuất FEFO</div><div class="text-xl font-extrabold text-amber-700">${waitingPharm.length}</div></div>
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-emerald-700 font-semibold">Đã thực hiện</div><div class="text-xl font-extrabold text-emerald-700">${done.length}</div></div>`;
  }

  const box = document.getElementById('nurseOrdersBox');
  if (!box) return;
  const q = (document.getElementById('yt_ord_q')?.value || '').trim().toLowerCase();
  const tF = document.getElementById('yt_ord_type')?.value || 'all';
  const sF = document.getElementById('yt_ord_status')?.value || 'pending';

  const rows = all.filter(o => {
    const isDone = o.trang_thai === 'hoan_thanh';
    if (sF === 'pending' && isDone) return false;
    if (sF === 'done' && !isDone) return false;
    if (sF === 'urgent' && (isDone || o.muc_uu_tien !== 'khan')) return false;
    if (tF !== 'all' && o.loai_y_lenh !== tF) return false;
    if (q) {
      const hay = [o.TenBenhNhan, o.ma_so_kham, o.TenPhong, 'giường ' + o.MaGiuong, o.TenKhoa, o.ten_khu, o.TenThuoc, o.noi_dung, o.TenBacSi].join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed text-slate-400">Không có y lệnh nội trú nào phù hợp bộ lọc.</div>';
    return;
  }

  const typeMap = { thuoc: 'Thuốc', xet_nghiem: 'Xét nghiệm', cham_soc: 'Chăm sóc', theo_doi: 'Theo dõi', khac: 'Khác' };
  box.innerHTML = rows.map(o => {
    const isDone = o.trang_thai === 'hoan_thanh';
    const urgent = o.muc_uu_tien === 'khan';
    const waitPharm = o.loai_y_lenh === 'thuoc' && o.MaThuoc && o.trang_thai_duoc !== 'da_xuat_kho';
    const ageStr = calcYtAge(o.ngaysinh);
    return `
      <div class="p-4 rounded-2xl border-2 ${isDone ? 'bg-slate-50 border-slate-200 opacity-80' : (urgent ? 'bg-rose-50/60 border-rose-300' : 'bg-white border-sky-200')} space-y-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              ${urgent && !isDone ? '<span class="px-2 py-0.5 rounded bg-rose-600 text-white font-extrabold text-[10px]">KHẨN</span>' : ''}
              <span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">${typeMap[o.loai_y_lenh] || o.loai_y_lenh}</span>
              <strong class="text-sm text-slate-900">${escYt(o.TenBenhNhan || 'Bệnh nhân')}</strong>
              <span class="text-[11px] text-slate-500">(${escYt(o.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
              ${o.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escYt(o.ma_so_kham)}</span>` : ''}
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
              <span>🛏 <strong>Giường #${o.MaGiuong} • ${escYt(o.TenPhong || '')}</strong> (${escYt(o.ten_khu || o.TenKhoa || '')}${o.tang ? ' • ' + escYt(o.tang) : ''})</span>
              <span>👨‍⚕️ BS. <strong>${escYt(o.TenBacSi || '—')}</strong></span>
              <span>🕒 ${escYt(o.created_at || '')}</span>
            </div>
            ${o.tien_su_di_ung ? `<div class="text-[11px] font-bold text-rose-700">⚠ CẢNH BÁO DỊ ỨNG: ${escYt(o.tien_su_di_ung)}</div>` : ''}
          </div>

          <div class="shrink-0">
            ${isDone
              ? '<span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-800 font-bold">✓ Đã thực hiện</span>'
              : (waitPharm
                ? '<span class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 font-bold border border-amber-200">⏳ Chờ Dược xuất kho FEFO</span>'
                : `<button type="button" onclick="completeNurseOrder(${o.id})" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Đánh dấu đã thực hiện</button>`)}
          </div>
        </div>

        <div class="p-2.5 rounded-xl bg-white border border-slate-200/80 space-y-1">
          ${o.TenThuoc ? `<div class="font-bold text-indigo-800">💊 Thuốc: ${escYt(o.TenThuoc)} — SL: ${Number(o.so_luong || 1)} ${escYt(o.DonViTinh || '')}</div>` : ''}
          <div class="text-slate-800"><strong>Nội dung y lệnh:</strong> ${escYt(o.noi_dung || '—')}</div>
          ${o.ChanDoanNhapVien ? `<div class="text-[11px] text-slate-500">Chẩn đoán nhập viện: ${o.ma_icd10_chinh ? '[' + escYt(o.ma_icd10_chinh) + '] ' : ''}${escYt(o.ChanDoanNhapVien)}</div>` : ''}
        </div>
      </div>`;
  }).join('');
}

async function completeNurseOrder(id) {
  const r = await api(`/yta/y-lenh/${id}/thuc-hien`, 'POST');
  toast(r?.message || 'Đã cập nhật y lệnh', !!r?.success);
  if (r?.success) loadNurseOrders();
}

// ==================== 5. THEO DÕI NỘI TRÚ & CHĂM SÓC ĐIỀU DƯỠNG ====================
async function loadNurseInpatients() {
  const box = document.getElementById('ytInpatientsBox');
  if (box) box.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tải danh sách bệnh nhân nội trú...</div>';
  const r = await api('/noi-tru/danh-sach');
  window._ytInpatients = r?.data || [];

  const deptSel = document.getElementById('yt_inp_dept');
  if (deptSel) {
    const prev = deptSel.value || 'all';
    const depts = [...new Set(window._ytInpatients.map(n => n.TenKhoa).filter(Boolean))].sort();
    deptSel.innerHTML = '<option value="all">Tất cả Khoa (' + depts.length + ')</option>' +
      depts.map(d => `<option value="${escYt(d)}">${escYt(d)}</option>`).join('');
    if (depts.includes(prev)) deptSel.value = prev;
  }
  renderNurseInpatients();
}

function renderNurseInpatients() {
  const box = document.getElementById('ytInpatientsBox');
  if (!box) return;
  const all = window._ytInpatients || [];
  const q = (document.getElementById('yt_inp_q')?.value || '').trim().toLowerCase();
  const dF = document.getElementById('yt_inp_dept')?.value || 'all';

  const rows = all.filter(n => {
    if (dF !== 'all' && n.TenKhoa !== dF) return false;
    if (q) {
      const hay = [n.TenBenhNhan, n.ma_so_kham, n.sdt, n.BHYT, n.TenPhong, 'giường ' + n.MaGiuong, n.TenKhoa, n.ten_khu, n.LyDo, n.ma_icd10_chinh].join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed text-slate-400">Không có bệnh nhân nội trú nào phù hợp bộ lọc.</div>';
    return;
  }

  box.innerHTML = rows.map(n => {
    const safeName = escYt(n.TenBenhNhan || 'Bệnh nhân').replace(/'/g, '&#39;');
    const safeSub = escYt(`Giường #${n.MaGiuong} • ${n.TenPhong || ''} (${n.ten_khu || n.TenKhoa || ''})`).replace(/'/g, '&#39;');
    return `
      <div class="p-4 rounded-2xl border border-slate-200 hover:border-sky-300 bg-white space-y-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded bg-rose-600 text-white font-bold text-[10px]">Giường #${n.MaGiuong}</span>
              <strong class="text-sm text-slate-900">${escYt(n.TenBenhNhan || 'Bệnh nhân')}</strong>
              ${n.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escYt(n.ma_so_kham)}</span>` : ''}
              <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-800 border border-sky-200 font-semibold text-[10px]">${escYt(n.TenKhoa || 'Nội trú')}</span>
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
              <span>📍 <strong>${escYt(n.TenPhong || '')}</strong> (${escYt(n.ten_khu || '')}${n.tang ? ' • ' + escYt(n.tang) : ''})</span>
              <span>📅 Nhập: <strong>${escYt(String(n.NgayNhap || '').slice(0, 16))}</strong></span>
              ${n.BHYT ? `<span>🏥 BHYT: ${escYt(n.BHYT)}</span>` : '<span>Dịch vụ</span>'}
              ${n.sdt ? `<span>📞 ${escYt(n.sdt)}</span>` : ''}
            </div>
          </div>
          <button type="button" onclick="openYtCareModal(${Number(n.MaNhapVien)}, '${safeName}', '${safeSub}')" class="px-3.5 py-1.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold shrink-0">Ghi chăm sóc / Xem y lệnh</button>
        </div>
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px] text-slate-700">
          <strong>Lý do / Chẩn đoán:</strong> ${n.ma_icd10_chinh ? `[${escYt(n.ma_icd10_chinh)}] ` : ''}${escYt(n.LyDo || 'Đang theo dõi điều trị nội trú')}
        </div>
      </div>`;
  }).join('');
}

async function openYtCareModal(maNhapVien, tenBn, subText) {
  document.getElementById('yt_care_nv_id').value = maNhapVien;
  document.getElementById('ytCareModalTitle').textContent = `Nhật ký Chăm sóc — ${tenBn}`;
  document.getElementById('ytCareModalSub').textContent = subText || '';
  document.getElementById('yt_care_status').value = '';
  document.getElementById('yt_care_note').value = '';
  document.getElementById('ytCareModal').classList.remove('hidden');
  await refreshYtCareJournal(maNhapVien);
}

function closeYtCareModal() {
  document.getElementById('ytCareModal')?.classList.add('hidden');
}

function appendCareText(txt) {
  const el = document.getElementById('yt_care_status');
  if (!el) return;
  const cur = el.value.trim();
  el.value = cur ? `${cur}; ${txt}` : txt;
}

async function refreshYtCareJournal(maNhapVien) {
  const r = await api(`/noi-tru/${maNhapVien}/nhat-ky`);
  const { notes = [], orders = [] } = r?.data || {};
  document.getElementById('ytCareNotesList').innerHTML = !notes.length
    ? '<p class="text-slate-400">Chưa có diễn biến nào.</p>'
    : notes.map(n => `<div class="p-2 rounded-lg border bg-slate-50"><div class="font-semibold text-slate-800">${escYt(n.NgayGio || '')} • ${escYt(n.TenBacSi || 'Điều dưỡng')}</div><div class="text-slate-700">${escYt(n.TinhTrang || '')}</div>${n.GhiChu ? `<div class="text-slate-500 italic">${escYt(n.GhiChu)}</div>` : ''}</div>`).join('');
  document.getElementById('ytCareOrdersList').innerHTML = !orders.length
    ? '<p class="text-slate-400">Chưa có y lệnh nào.</p>'
    : orders.map(o => `<div class="p-2 rounded-lg border ${o.trang_thai === 'hoan_thanh' ? 'bg-emerald-50/50 border-emerald-200' : (o.muc_uu_tien === 'khan' ? 'bg-rose-50 border-rose-200' : 'bg-sky-50/40 border-sky-200')}"><div class="flex justify-between font-semibold"><span>[${({thuoc:'Thuốc',xet_nghiem:'Xét nghiệm',cham_soc:'Chăm sóc',theo_doi:'Theo dõi',khac:'Khác'}[o.loai_y_lenh]||escYt(o.loai_y_lenh))}] ${o.muc_uu_tien === 'khan' ? 'KHẨN • ' : ''}${escYt(o.created_at || '')}</span><span class="px-1.5 py-0.5 rounded text-[10px] ${o.trang_thai === 'hoan_thanh' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${o.trang_thai === 'hoan_thanh' ? 'Đã xong' : 'Chờ ĐD'}</span></div><div>${escYt(o.noi_dung || '')}</div></div>`).join('');
}

async function submitYtCareNote() {
  const maNhapVien = Number(document.getElementById('yt_care_nv_id')?.value || 0);
  const tinhTrang = document.getElementById('yt_care_status')?.value.trim();
  const ghiChu = document.getElementById('yt_care_note')?.value.trim();
  if (!maNhapVien || !tinhTrang) return toast('Vui lòng nhập diễn biến chăm sóc', false);
  const r = await api(`/noi-tru/${maNhapVien}/theo-doi`, 'POST', { TinhTrang: tinhTrang, GhiChu: ghiChu || null });
  toast(r?.message || 'Đã lưu diễn biến chăm sóc', !!r?.success);
  if (r?.success) {
    document.getElementById('yt_care_status').value = '';
    document.getElementById('yt_care_note').value = '';
    await refreshYtCareJournal(maNhapVien);
  }
}

// ==================== 6. VỆ SINH GIƯỜNG BỆNH ====================
async function loadCleaningBeds() {
  const bedRes = await api('/noi-tru/giuong-trong');
  window._ytCleaningBeds = bedRes?.cleaning_beds || [];
  window._ytFreeBeds = bedRes?.data || [];
  updateDashboardSummary();
  renderCleaningBeds();
}

function renderCleaningBeds() {
  const list = window._ytCleaningBeds || [];
  const free = window._ytFreeBeds || [];
  const kpi = document.getElementById('ytBedKpiCards');
  if (kpi) {
    kpi.innerHTML = `
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-amber-800 font-semibold">Giường đang chờ vệ sinh</div><div class="text-xl font-extrabold text-amber-700">${list.length} giường</div></div>
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-emerald-800 font-semibold">Giường trống sẵn sàng</div><div class="text-xl font-extrabold text-emerald-700">${free.length} giường</div></div>
      <div class="p-3 rounded-xl bg-sky-50 border border-sky-200"><div class="text-sky-800 font-semibold">Tổng khả dụng sau dọn</div><div class="text-xl font-extrabold text-[#0F4C81]">${list.length + free.length} giường</div></div>`;
  }

  const box = document.getElementById('ytCleaningBedsGrid');
  if (!box) return;
  if (!list.length) {
    box.innerHTML = '<div class="col-span-full p-5 rounded-xl border border-dashed bg-emerald-50/40 text-center text-emerald-700 font-semibold">✓ Hiện không có giường nào đang chờ vệ sinh!</div>';
    return;
  }
  box.innerHTML = list.map(b => `
    <div class="p-3.5 rounded-2xl border-2 border-amber-300 bg-amber-50/60 flex items-center justify-between gap-3">
      <div class="space-y-0.5">
        <div class="font-extrabold text-amber-950 text-sm">🧹 Giường #${b.MaGiuong} — ${escYt(b.TenPhong || '')}</div>
        <div class="text-[11px] text-amber-800">${escYt(b.ten_khu || 'Nội trú')}${b.tang ? ' • ' + escYt(b.tang) : ''} • ${escYt(b.TenKhoa || '')}</div>
        <div class="text-[11px] text-slate-600">${escYt(b.LoaiPhong || 'Tiêu chuẩn')}${b.GiaPhong ? ' • ' + Number(b.GiaPhong).toLocaleString('vi-VN') + ' đ/ngày' : ''}</div>
      </div>
      <button type="button" onclick="cleanBed(${b.MaGiuong})" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold shrink-0">Đã vệ sinh sạch</button>
    </div>`).join('');
}

async function cleanBed(bedId) {
  const id = bedId || +document.getElementById('bed_id').value;
  if (!id) return toast('Vui lòng chọn hoặc nhập Mã Giường', false);
  const r = await api(`/noi-tru/giuong/${id}/hoan-tat-ve-sinh`, 'POST');
  toast(r?.message || 'Đã xác nhận vệ sinh giường', !!r?.success);
  if (r?.success) {
    if (document.getElementById('bed_id')) document.getElementById('bed_id').value = '';
    await loadCleaningBeds();
  }
}

// ==================== 7. LỊCH TRỰC 24/7 ĐIỀU DƯỠNG ====================
function setYtDutyMode(mode) {
  window._ytDutyMode = mode;
  const bMine = document.getElementById('ytDutyMineBtn');
  const bAll = document.getElementById('ytDutyAllBtn');
  if (bMine && bAll) {
    bMine.className = mode === 'mine' ? 'px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold' : 'px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white font-semibold';
    bAll.className = mode === 'all' ? 'px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold' : 'px-3 py-1.5 rounded-lg text-slate-700 hover:bg-white font-semibold';
  }
  loadYtDutyRoster();
}

async function loadYtDutyRoster() {
  const box = document.getElementById('ytDutyListBox');
  if (box) box.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tải lịch trực 24/7...</div>';
  const url = window._ytDutyMode === 'mine' ? '/noi-tru/lich-truc?mine=1' : '/noi-tru/lich-truc';
  const r = await api(url);
  window._ytDutyRows = r?.data || [];
  if (!box) return;
  if (!window._ytDutyRows.length) {
    box.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed text-slate-400">Chưa có ca trực nào trong danh sách này. Thử chuyển sang <strong>Toàn kíp trực 24/7</strong> để xem SĐT bác sĩ trực các khoa.</div>';
    return;
  }
  const typeMeta = { thuong: 'Trực thường', cuoi_tuan: 'Cuối tuần', ngay_le: 'Ngày lễ' };
  box.innerHTML = window._ytDutyRows.map(row => `
    <div class="p-3.5 rounded-xl border ${row.da_xac_nhan ? 'border-emerald-200 bg-emerald-50/30' : 'border-amber-200 bg-amber-50/30'} flex flex-wrap items-center justify-between gap-2">
      <div class="space-y-0.5">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="px-2 py-0.5 rounded bg-[#0F4C81] text-white font-bold">📅 ${escYt(row.ngay)}</span>
          <strong class="text-slate-900">${escYt(row.TenCa || 'Ca #' + row.MaCa)}</strong>
          <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]">${typeMeta[row.loai_truc] || row.loai_truc}</span>
          ${row.is_mine ? '<span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold text-[10px]">Ca của tôi</span>' : ''}
        </div>
        <div class="text-[11px] text-slate-600">
          <strong>${escYt(row.HoTen || row.email)}</strong> (${escYt(({admin:'Quản trị viên',bacsi:'Bác sĩ',yta:'Y tá / Điều dưỡng',checkin:'Lễ tân',letan:'Lễ tân',duocsi:'Dược sĩ',ktv_xn:'KTV Xét nghiệm',ktv_cdha:'KTV CĐHA',thungan:'Thu ngân'})[String(row.VaiTro || '').toLowerCase()] || row.VaiTro || 'Nhân viên')}) • 📞 <strong>${escYt(row.sdt || '—')}</strong> • ${escYt(row.TenKhoa || '—')}${row.ten_khu ? ' (' + escYt(row.ten_khu) + ')' : ''}
        </div>
      </div>
      <div>
        ${row.da_xac_nhan
          ? '<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold">✓ Đã xác nhận</span>'
          : (row.is_mine
            ? `<button type="button" onclick="confirmYtDuty(${row.id})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">Xác nhận nhận ca</button>`
            : '<span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 font-semibold">Chờ xác nhận</span>')}
      </div>
    </div>`).join('');
}

async function confirmYtDuty(id) {
  const r = await api(`/noi-tru/lich-truc/${id}/xac-nhan`, 'POST');
  toast(r?.message || 'Đã xác nhận ca trực', !!r?.success);
  if (r?.success) loadYtDutyRoster();
}

function exportYtVitalsCsv() {
  const rows = window._ytWaitingList || [];
  if (!rows.length) return toast('Chưa có bệnh nhân nào trong danh sách để xuất Excel', false);
  const ngay = document.getElementById('yt_wait_date')?.value || getTodayStr();
  const headers = ['STT', 'MaLK', 'HoTen', 'SDT', 'MaSoKham', 'BHYT', 'PhongKham', 'BacSi', 'TrangThaiDo', 'NhietDo', 'Mach', 'NhipTho', 'SpO2', 'HATamThu', 'HATamTruong', 'CanNang', 'ChieuCao', 'BMI', 'DiemDauVAS', 'DiUng', 'CanhBaoBatThuong', 'GhiChu'];
  const csvEsc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [headers.join(',')];
  for (const p of rows) {
    lines.push([
      p.SoThuTu ?? '',
      p.MaLichKham ?? '',
      p.TenBenhNhan ?? '',
      p.sdt ?? '',
      p.ma_so_kham ?? '',
      p.BHYT ?? 'Dịch vụ',
      p.TenPhong ?? '',
      p.TenBacSi ?? '',
      p.sinh_hieu_id ? 'Đã đo' : 'Chờ đo',
      p.nhiet_do ?? '',
      p.nhip_tim ?? '',
      p.nhip_tho ?? '',
      p.spo2 ?? '',
      p.huyet_ap_tam_thu ?? '',
      p.huyet_ap_tam_truong ?? '',
      p.can_nang ?? '',
      p.chieu_cao ?? '',
      p.bmi ?? '',
      p.diem_dau ?? '',
      p.di_ung || p.tien_su_di_ung || '',
      p.canh_bao_bat_thuong ? 'Bất thường' : 'Bình thường',
      p.ghi_chu ?? '',
    ].map(csvEsc).join(','));
  }
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `sinh_hieu_ngoai_tru_${ngay}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
  toast(`Đã xuất ${rows.length} hồ sơ sinh hiệu ra file CSV`, true);
}

function exportYtOrdersCsv() {
  const rows = window._ytOrdersList || [];
  if (!rows.length) return toast('Chưa có y lệnh nội trú nào để xuất Excel', false);
  const ngay = getTodayStr();
  const typeMap = { thuoc: 'Thuốc', xet_nghiem: 'Xét nghiệm', cham_soc: 'Chăm sóc', theo_doi: 'Theo dõi', khac: 'Khác' };
  const headers = ['MaYLenh', 'Loai', 'MucUuTien', 'BenhNhan', 'MaSoKham', 'Giuong', 'Phong', 'KhoaKhu', 'BacSiRaLenh', 'Thuoc', 'SoLuong', 'NoiDung', 'TrangThaiDuoc', 'TrangThaiThucHien', 'ThoiGian'];
  const csvEsc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [headers.join(',')];
  for (const o of rows) {
    lines.push([
      o.id ?? '',
      typeMap[o.loai_y_lenh] || o.loai_y_lenh || '',
      o.muc_uu_tien === 'khan' ? 'KHẨN' : 'Thường',
      o.TenBenhNhan ?? '',
      o.ma_so_kham ?? '',
      o.MaGiuong ?? '',
      o.TenPhong ?? '',
      o.ten_khu || o.TenKhoa || '',
      o.TenBacSi ?? '',
      o.TenThuoc ?? '',
      o.TenThuoc ? `${Number(o.so_luong || 1)} ${o.DonViTinh || ''}`.trim() : '',
      o.noi_dung ?? '',
      o.trang_thai_duoc ?? '',
      o.trang_thai === 'hoan_thanh' ? 'Đã thực hiện' : 'Chưa thực hiện',
      o.created_at ?? '',
    ].map(csvEsc).join(','));
  }
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `y_lenh_noi_tru_${ngay}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
  toast(`Đã xuất ${rows.length} y lệnh nội trú ra file CSV`, true);
}

initDashboard();
// Làm mới nhẹ mỗi 30 giây khi tab đang mở và không gõ dữ liệu
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) {
    initDashboard();
  }
}, 30000);
</script>
@endsection
