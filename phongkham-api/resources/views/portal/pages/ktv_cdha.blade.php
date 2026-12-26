@extends('portal.layout')
@section('title', 'KTV CĐHA - Bệnh viện MediCore')
@section('role_label', 'KTV Chẩn đoán hình ảnh')
@section('page_title', 'Trang KTV CĐHA: Tiếp nhận chụp · Upload phim DICOM/JPEG · Chờ BS đọc phim')

@section('content')
<!-- ==================== DASHBOARD KTV CĐHA (TỔNG QUAN PHÒNG CHỤP) ==================== -->
<section id="sec-dashboard" class="role-panel space-y-5 text-xs">
  <div class="bg-gradient-to-r from-[#0891B2] via-[#0E7490] to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">📷 Dashboard Khoa Chẩn đoán Hình ảnh (RIS/PACS) • Đồng bộ Realtime</div>
      <h2 class="text-lg sm:text-xl font-extrabold mt-0.5">Tổng quan Hàng đợi Chụp, Upload Phim &amp; Tiến độ Bác sĩ Đọc phim</h2>
      <p class="text-xs text-white/90 mt-1">Ưu tiên ca Cấp cứu (STAT) &amp; Khẩn; KTV thực hiện chụp, upload ảnh/PDF + mô tả kỹ thuật và đẩy ngay sang Bác sĩ CĐHA đọc &amp; ký kết luận.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="openCdhaWalkinModal()" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">➕ Nhận BN CĐHA riêng</button>
      <button type="button" onclick="navRoleSection('sec-cd-pending')" class="px-3.5 py-2 rounded-xl bg-white text-[#0E7490] text-xs font-extrabold hover:bg-cyan-50 shadow-xs">Hàng đợi chờ (<span id="cd_btn_pending">0</span>)</button>
      <button type="button" onclick="navRoleSection('sec-cd-upload')" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Upload phim CĐHA</button>
      <button type="button" onclick="navRoleSection('sec-cd-schedule'); loadMyCdhaSchedule();" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">📅 Lịch làm việc (<span id="cd_btn_sched">0</span>)</button>
      <button type="button" onclick="loadPendingCdha()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Làm mới</button>
    </div>
  </div>

  <!-- 6 thẻ KPI Tổng quan -->
  <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
    <button type="button" onclick="navRoleSection('sec-cd-pending')" class="text-left bg-white p-3.5 rounded-2xl border border-cyan-200 hover:border-[#0891B2] shadow-xs transition">
      <div class="text-[11px] text-[#0E7490] font-semibold">Phiếu CĐHA chờ chụp</div>
      <div id="cd_kpi_total" class="text-2xl font-extrabold text-[#0E7490] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Nội trú: <strong id="cd_kpi_inp" class="text-indigo-700">0</strong> ca</div>
    </button>
    <button type="button" onclick="navRoleSection('sec-cd-pending')" class="text-left bg-white p-3.5 rounded-2xl border border-rose-200 hover:border-rose-400 shadow-xs transition">
      <div class="text-[11px] text-rose-800 font-semibold">Cấp cứu (STAT)</div>
      <div id="cd_kpi_stat" class="text-2xl font-extrabold text-rose-600 mt-1">0</div>
      <div class="text-[10.5px] text-rose-700 mt-0.5">Ưu tiên chụp ngay</div>
    </button>
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-900 font-semibold">Mức Khẩn</div>
      <div id="cd_kpi_khan" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Thường: <strong id="cd_kpi_thuong" class="text-teal-700">0</strong> ca</div>
    </div>
    <button type="button" onclick="navRoleSection('sec-cd-history'); setCdHistoryPill('waiting_doc');" class="text-left bg-white p-3.5 rounded-2xl border border-indigo-200 hover:border-indigo-400 shadow-xs transition">
      <div class="text-[11px] text-indigo-800 font-semibold">Chờ BS đọc phim</div>
      <div id="cd_kpi_wait_doc" class="text-2xl font-extrabold text-indigo-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã upload ảnh lên PACS</div>
    </button>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">BS đã ký kết luận</div>
      <div id="cd_kpi_done" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Hôm nay: <strong id="cd_kpi_done_today" class="text-emerald-700">0</strong> ca</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-red-300 bg-red-50/30 shadow-xs">
      <div class="text-[11px] text-red-800 font-semibold">Cảnh báo Critical</div>
      <div id="cd_kpi_crit" class="text-2xl font-extrabold text-red-700 mt-1">0</div>
      <div class="text-[10.5px] text-red-700 mt-0.5">Tổn thương cấp cần lưu ý</div>
    </div>
  </div>

  <!-- Khối giữa 2 cột -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3.5 shadow-xs">
      <div class="border-b border-slate-100 pb-2.5">
        <h3 class="font-extrabold text-sm text-[#0F4C81]">Phân bổ Độ ưu tiên &amp; Tiến độ Phòng Chụp</h3>
        <p class="text-[11px] text-slate-500">Theo dõi tỷ trọng STAT / Khẩn / Thường và tiến độ BS CĐHA đọc phim.</p>
      </div>
      <div id="cdDashStatsBox" class="space-y-3">Đang tải thống kê...</div>
      <div class="p-3 rounded-xl bg-cyan-50/70 border border-cyan-200 text-[11px] text-cyan-950 space-y-1">
        <div class="font-bold">⚡ Quy trình chuẩn Khoa CĐHA (Phân tách quyền KTV &amp; BS):</div>
        <div>1. KTV tiếp nhận bệnh nhân vào phòng chụp → tự sinh mã ca <code>CDHA-...</code></div>
        <div>2. KTV chụp &amp; upload ảnh phim + mô tả kỹ thuật sơ bộ (trạng thái <strong>Chờ BS đọc</strong>)</div>
        <div>3. Bác sĩ CĐHA đọc phim &amp; ký kết luận cuối cùng → đồng bộ về BS điều trị &amp; BN</div>
      </div>
    </div>

    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
        <div>
          <h3 class="font-extrabold text-sm text-[#0E7490]">Hàng đợi Chụp CĐHA Ưu tiên (STAT → Khẩn → Thường)</h3>
          <p class="text-[11px] text-slate-500">Bấm <strong>Upload phim →</strong> để mở trực tiếp màn hình tải ảnh &amp; mô tả kỹ thuật.</p>
        </div>
        <button type="button" onclick="navRoleSection('sec-cd-pending')" class="px-3 py-1.5 rounded-lg bg-cyan-50 hover:bg-cyan-100 text-cyan-900 border border-cyan-200 font-bold">Xem tất cả →</button>
      </div>
      <div id="cdDashQueueBox" class="space-y-2 max-h-[320px] overflow-y-auto pr-1">Đang tải hàng đợi CĐHA...</div>
    </div>
  </div>

  <!-- Khối dưới: Ca chụp gần đây -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div>
        <h3 class="font-extrabold text-sm text-slate-800">Ca CĐHA đã thực hiện gần đây &amp; Trạng thái Bác sĩ đọc phim</h3>
        <p class="text-[11px] text-slate-500">Xem nhanh phim đã upload, kết luận của Bác sĩ CĐHA và in phiếu trả kết quả A4.</p>
      </div>
      <button type="button" onclick="navRoleSection('sec-cd-history')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold">Mở Sổ Lịch sử →</button>
    </div>
    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs min-w-[780px]">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2 text-left w-[125px]">Ca khám · Phiếu</th>
              <th class="p-2 text-left min-w-[155px]">Bệnh nhân</th>
              <th class="p-2 text-left min-w-[175px]">Kỹ thuật CĐHA</th>
              <th class="p-2 text-left w-[155px]">BS chỉ định / Đọc phim</th>
              <th class="p-2 text-center w-[125px]">Trạng thái phim</th>
              <th class="p-2 text-right w-[130px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="cdDashHistoryTbody">
            <tr><td colspan="6" class="p-5 text-center text-slate-400">Đang tải...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 1. PHIẾU CĐHA CHỜ CHỤP & TIẾP NHẬN ==================== -->
<section id="sec-cd-pending" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-teal-700 via-[#0891B2] to-[#0F4C81] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">📷 Nhận Yêu cầu CĐHA (Bác sĩ chỉ định &amp; BN tự đăng ký) • Điều phối Phòng chụp</div>
      <h2 class="text-lg font-extrabold mt-0.5">1. Phiếu Chẩn đoán Hình ảnh chờ thực hiện</h2>
      <p class="text-xs text-white/90 mt-1">Hiển thị rõ từng <strong>Ca khám (#LK)</strong>, <strong>Bệnh nhân</strong>, <strong>Bác sĩ chỉ định</strong>, trạng thái thanh toán, tiếp nhận vào phòng chụp &amp; tự sinh mã ca chụp.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="openCdhaWalkinModal()" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">➕ Nhận BN CĐHA riêng</button>
      <button type="button" onclick="navRoleSection('sec-cd-upload')" class="px-3.5 py-2 rounded-xl bg-white text-teal-800 text-xs font-extrabold hover:bg-teal-50">Upload phim CĐHA →</button>
      <button type="button" onclick="navRoleSection('sec-cd-schedule'); loadMyCdhaSchedule();" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">📅 Lịch làm việc (<span id="cd_btn_sched_pending">0</span>)</button>
      <button type="button" onclick="loadPendingCdha()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">Làm mới</button>
    </div>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-800 font-semibold">Chờ vào phòng chụp</div>
      <div id="cd_p_kpi_wait" class="text-2xl font-extrabold text-amber-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Chưa tiếp nhận chụp</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-sky-200 shadow-xs">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Đang chụp / Chờ BS đọc</div>
      <div id="cd_p_kpi_proc" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã có mã ca chụp</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-rose-200 shadow-xs">
      <div class="text-[11px] text-rose-800 font-semibold">Cấp cứu (STAT) / Khẩn</div>
      <div id="cd_p_kpi_urgent" class="text-2xl font-extrabold text-rose-600 mt-1">0</div>
      <div class="text-[10.5px] text-rose-700 mt-0.5">Ưu tiên thực hiện trước</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">Đủ điều kiện chụp</div>
      <div id="cd_p_kpi_ready" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã thu phí hoặc STAT/Nội trú</div>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
    <!-- Quick Modality Pill Tabs (Phân theo phòng máy thực tế) -->
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div class="flex flex-wrap gap-1.5" id="cdModalityPills">
        <button type="button" data-mod="all" onclick="setCdModalityPill('all')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#0F4C81] text-white">📋 Tất cả (<span id="cd_mod_all">0</span>)</button>
        <button type="button" data-mod="xq" onclick="setCdModalityPill('xq')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200">🦴 X-Quang (<span id="cd_mod_xq">0</span>)</button>
        <button type="button" data-mod="sa" onclick="setCdModalityPill('sa')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-cyan-50 text-cyan-900 border border-cyan-200 hover:bg-cyan-100">🩻 Siêu âm (<span id="cd_mod_sa">0</span>)</button>
        <button type="button" data-mod="ct" onclick="setCdModalityPill('ct')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 hover:bg-indigo-100">🧠 CT / MRI (<span id="cd_mod_ct">0</span>)</button>
        <button type="button" data-mod="ns" onclick="setCdModalityPill('ns')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200 hover:bg-amber-100">🔬 Nội soi (<span id="cd_mod_ns">0</span>)</button>
        <button type="button" data-mod="ecg" onclick="setCdModalityPill('ecg')" class="cd-mod-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100">❤️ Điện tim ECG (<span id="cd_mod_ecg">0</span>)</button>
      </div>
      <div class="text-[11px] text-slate-500 font-semibold">Hiển thị: <strong id="cd_p_showing" class="text-[#0E7490]">0</strong> phiếu chờ</div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 xl:col-span-4">
        <input id="cd_p_q" oninput="renderPendingTableCdha()" placeholder="🔍 Tìm Ca#, #phiếu, mã ca chụp, BN, SĐT, X-Quang/Siêu âm/CT/MRI..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <select id="cd_p_prio" onchange="renderPendingTableCdha()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi độ ưu tiên</option>
          <option value="stat">🔴 Cấp cứu (STAT)</option>
          <option value="khan">🟠 Mức Khẩn</option>
          <option value="thuong">Mức Thường</option>
        </select>
      </div>
      <div class="xl:col-span-3">
        <select id="cd_p_status" onchange="renderPendingTableCdha()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi trạng thái</option>
          <option value="wait">⏳ Chờ vào phòng chụp</option>
          <option value="processing">📷 Đang chụp / Chờ BS đọc</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="cd_p_src" onchange="renderPendingTableCdha()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Tất cả nguồn</option>
          <option value="bs">👨‍⚕️ BS Chỉ định</option>
          <option value="walkin">🧑 BN CĐHA riêng</option>
          <option value="in">🏥 Nội trú</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetPendingFiltersCdha()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2.5 text-left w-[142px]">Ca khám · Phiếu · Nguồn</th>
              <th class="p-2.5 text-left min-w-[165px]">Bệnh nhân &amp; SĐT / BHYT</th>
              <th class="p-2.5 text-left min-w-[180px]">Kỹ thuật CĐHA</th>
              <th class="p-2.5 text-left w-[160px]">Bác sĩ yêu cầu / Lâm sàng</th>
              <th class="p-2.5 text-center w-[112px]">Thanh toán</th>
              <th class="p-2.5 text-left w-[150px]">Trạng thái &amp; Mã ca</th>
              <th class="p-2.5 text-right w-[180px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="cdPendingTbody">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải danh sách phiếu CĐHA chờ...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 2. THỰC HIỆN & UPLOAD PHIM CĐHA ==================== -->
<section id="sec-cd-upload" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-[#0F4C81] via-indigo-700 to-[#0891B2] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">📤 Thực hiện Kỹ thuật &amp; Tải ảnh Phim lên PACS (Chuyển BS CĐHA đọc)</div>
      <h2 class="text-lg font-extrabold mt-0.5">2. Thực hiện Chụp &amp; Upload Phim CĐHA</h2>
      <p class="text-xs text-white/90 mt-1">Chọn phiếu chờ, chọn máy chụp, tải trực tiếp ảnh phim (JPG/PNG/WEBP/PDF) kèm mô tả kỹ thuật sơ bộ và chuyển sang Bác sĩ CĐHA đọc &amp; ký kết luận.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="navRoleSection('sec-cd-pending')" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">← Về Hàng đợi chụp</button>
      <button type="button" onclick="navRoleSection('sec-cd-history')" class="px-3 py-2 rounded-xl bg-white text-[#0F4C81] text-xs font-extrabold hover:bg-sky-50">Lịch sử &amp; Chờ BS đọc</button>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Cột trái: Chọn phiếu & Thông tin chi tiết -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3.5 shadow-xs">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Chọn phiếu CĐHA cần upload phim <span class="text-rose-600">*</span></label>
        <select id="cd_id_select" onchange="onSelectCdhaOrder(this.value)" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold text-slate-800">
          <option value="">-- Chọn phiếu CĐHA đang chờ --</option>
        </select>
        <input id="cdha_id" type="hidden">
      </div>

      <div id="cdSelectedCard" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
        <div class="text-slate-500 text-center py-4">Hãy chọn một phiếu CĐHA từ danh sách phía trên hoặc bấm <strong>Upload phim →</strong> từ Hàng đợi.</div>
      </div>

      <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-amber-950 space-y-1">
        <div class="font-bold">🔒 Quy tắc phân quyền CĐHA (MediCore):</div>
        <div>• KTV CĐHA chịu trách nhiệm chụp, upload phim rõ nét &amp; mô tả kỹ thuật sơ bộ.</div>
        <div>• Hệ thống gửi thông báo ngay cho <strong>Bác sĩ CĐHA / Bác sĩ chỉ định</strong> đọc phim &amp; ký kết luận cuối cùng.</div>
      </div>
    </div>

    <!-- Cột phải: Form Upload ảnh & Mô tả kỹ thuật -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4 shadow-xs">
      <div class="border-b border-slate-100 pb-2.5">
        <h3 class="font-extrabold text-sm text-[#0F4C81]">Tải ảnh Phim / File kết quả &amp; Mô tả kỹ thuật</h3>
        <p id="cdUploadSub" class="text-[11px] text-teal-700 font-semibold mt-0.5">Chưa chọn phiếu CĐHA.</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-6">
          <label class="block text-xs font-bold text-slate-700 mb-1">Thiết bị / Máy CĐHA thực hiện</label>
          <select id="cd_machine" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
            <option value="Máy X-Quang kỹ thuật số DR">Máy X-Quang kỹ thuật số DR</option>
            <option value="Máy Siêu âm màu 4D Voluson">Máy Siêu âm màu 4D Voluson</option>
            <option value="Máy Siêu âm Doppler Tim mạch">Máy Siêu âm Doppler Tim mạch</option>
            <option value="Máy CT-Scanner 128 lát cắt">Máy CT-Scanner 128 lát cắt</option>
            <option value="Máy Cộng hưởng từ MRI 1.5 Tesla">Máy Cộng hưởng từ MRI 1.5 Tesla</option>
            <option value="Hệ thống Nội soi tiêu hóa Olympus">Hệ thống Nội soi tiêu hóa Olympus</option>
            <option value="Máy Điện tâm đồ 12 cần (ECG)">Máy Điện tâm đồ 12 cần (ECG)</option>
          </select>
        </div>
        <div class="sm:col-span-4">
          <label class="block text-xs font-bold text-slate-700 mb-1">Thuốc cản quang</label>
          <select id="cd_contrast" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-medium text-slate-800">
            <option value="Không dùng thuốc cản quang">Không dùng thuốc cản quang</option>
            <option value="Tiêm cản quang tĩnh mạch">Có tiêm cản quang tĩnh mạch</option>
            <option value="Uống thuốc cản quang">Có uống thuốc cản quang</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold text-slate-700 mb-1">Số phim</label>
          <input id="cd_film_count" type="number" min="1" max="50" value="1" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-center">
        </div>
      </div>

      <!-- Upload ảnh trực tiếp + Xem trước -->
      <div class="space-y-2 p-3.5 rounded-xl bg-slate-50 border border-dashed border-cyan-400">
        <label class="block text-xs font-bold text-[#0E7490]">1. Tải ảnh phim chụp từ máy tính (JPG / PNG / WEBP / PDF, tối đa 10MB)</label>
        <input id="cd_file_input" type="file" accept="image/*,.pdf" onchange="previewCdhaUploadFile(this)" class="w-full text-xs bg-white p-2 rounded-lg border border-slate-300">
        <div id="cd_img_preview_wrap" class="hidden pt-2">
          <img id="cd_img_preview" src="" alt="Preview phim CĐHA" class="max-h-48 rounded-xl border border-slate-300 bg-black/5 object-contain">
        </div>
        <div class="pt-1">
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hoặc dán đường dẫn / URL ảnh PACS (nếu đã lưu sẵn trên máy chủ)</label>
          <input id="cdha_file" placeholder="VD: /uploads/cdha/xq_phoi_001.jpg" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-mono">
        </div>
      </div>

      <!-- Mẫu mô tả kỹ thuật nhanh -->
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <label class="text-xs font-bold text-slate-700">2. Mô tả kỹ thuật &amp; Ghi nhận sơ bộ của KTV <span class="text-rose-600">*</span></label>
          <select id="cd_desc_preset" onchange="if(this.value){document.getElementById('cdha_desc').value=this.value; this.value='';}" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-slate-50 text-[11px] font-semibold text-slate-700">
            <option value="">+ Chọn mẫu mô tả nhanh...</option>
            <option value="Phim chụp X-Quang ngực thẳng tư thế đứng, hít sâu đạt chuẩn, thấy rõ 2 phế trường và bóng tim.">X-Quang ngực thẳng đạt chuẩn</option>
            <option value="Siêu âm ổ bụng tổng quát: đã ghi hình đầy đủ gan, túi mật, tụy, lách, 2 thận và bàng quang. Ảnh rõ nét.">Siêu âm ổ bụng tổng quát</option>
            <option value="Siêu âm thai 4D: đã đo các chỉ số sinh học thai nhi và ghi nhận hình ảnh rõ nét, chuyển BS đọc kết luận.">Siêu âm thai 4D</option>
            <option value="Chụp CT-Scanner lồng ngực không tiêm thuốc cản quang, lát cắt mỏng 1mm đạt chuẩn tái tạo 3D.">CT-Scanner lồng ngực</option>
            <option value="Chụp MRI cột sống cổ các chuỗi xung T1W, T2W, STIR theo mặt phẳng đứng dọc và cắt ngang, không nhiễu cử động.">MRI cột sống cổ</option>
            <option value="Nội soi tiêu hóa đã ghi nhận đầy đủ hình ảnh niêm mạc thực quản - dạ dày - tá tràng, chuyển BS kết luận.">Nội soi tiêu hóa</option>
            <option value="Đo điện tâm đồ 12 chuyển đạo chuẩn tốc độ 25mm/s, đường đẳng điện rõ, ít nhiễu cơ.">Điện tâm đồ 12 cần (ECG)</option>
          </select>
        </div>
        <textarea id="cdha_desc" rows="3" placeholder="Mô tả tư thế chụp, chất lượng phim, thuốc cản quang (nếu có)..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
      </div>

      <label class="flex items-start gap-2.5 p-3 rounded-xl bg-red-50 border border-red-200 text-red-900 cursor-pointer hover:bg-red-100/70 transition">
        <input id="cd_urgent_flag" type="checkbox" class="mt-0.5 w-4 h-4 accent-red-600">
        <div>
          <div class="font-extrabold text-xs">🚩 Báo Bác sĩ đọc gấp (Nghi ngờ dấu hiệu bất thường cấp cứu)</div>
          <div class="text-[11px] text-red-800/90 mt-0.5">KTV không tự kết luận, nhưng hệ thống sẽ đẩy cảnh báo đỏ khẩn cấp ngay tới Bác sĩ CĐHA &amp; Bác sĩ điều trị để ưu tiên đọc phim trước.</div>
        </div>
      </label>

      <button type="button" onclick="saveCdha()" class="w-full py-2.5 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-extrabold text-xs shadow-xs">📤 Upload Phim &amp; Chuyển Bác sĩ CĐHA đọc kết luận</button>
    </div>
  </div>
</section>

<!-- ==================== 3. LỊCH SỬ CĐHA & THEO DÕI BS ĐỌC PHIM ==================== -->
<section id="sec-cd-history" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-gradient-to-r from-slate-800 via-[#0F4C81] to-[#0891B2] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">📋 Sổ Lưu trữ Phim CĐHA &amp; Trạng thái Bác sĩ Đọc phim</div>
      <h2 class="text-lg font-extrabold mt-0.5">3. Lịch sử CĐHA &amp; Theo dõi Bác sĩ Đọc phim</h2>
      <p class="text-xs text-white/90 mt-1">Theo dõi các ca đã upload phim đang chờ Bác sĩ đọc và các ca đã ký kết luận, xem ảnh phim trực tiếp, xuất Excel &amp; in Phiếu CĐHA (A4).</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="button" onclick="exportCdhaHistoryCsv()" class="px-3 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs">📥 Xuất Excel (CSV)</button>
      <button type="button" onclick="printCdhaHistoryLedgerA4()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/30">🖨️ In Sổ CĐHA (A4)</button>
      <button type="button" onclick="loadPendingCdha()" class="px-3 py-2 rounded-xl bg-white text-slate-800 text-xs font-extrabold hover:bg-slate-100">Làm mới</button>
    </div>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white p-3.5 rounded-2xl border border-sky-200 shadow-xs">
      <div class="text-[11px] text-[#0F4C81] font-semibold">Tổng ca đã chụp</div>
      <div id="cd_h_kpi_all" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Đã có phim hoặc hoàn thành</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-amber-200 shadow-xs">
      <div class="text-[11px] text-amber-900 font-semibold">⏳ Chờ BS đọc &amp; ký phim</div>
      <div id="cd_h_kpi_wait" class="text-2xl font-extrabold text-amber-600 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">KTV đã upload, chờ kết luận</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 shadow-xs">
      <div class="text-[11px] text-emerald-800 font-semibold">✓ BS đã ký kết luận</div>
      <div id="cd_h_kpi_done" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div>
      <div class="text-[10.5px] text-slate-500 mt-0.5">Hôm nay: <strong id="cd_h_kpi_today" class="text-emerald-700">0</strong> ca</div>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-red-300 bg-red-50/30 shadow-xs">
      <div class="text-[11px] text-red-800 font-semibold">🔴 Cảnh báo Critical</div>
      <div id="cd_h_kpi_crit" class="text-2xl font-extrabold text-red-700 mt-1">0</div>
      <div class="text-[10.5px] text-red-700 mt-0.5">Ca có dấu hiệu nguy hiểm</div>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <div class="flex flex-wrap gap-1.5">
        <button type="button" data-pill="all" onclick="setCdHistoryPill('all')" class="cd-h-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#0F4C81] text-white">📋 Tất cả</button>
        <button type="button" data-pill="waiting_doc" onclick="setCdHistoryPill('waiting_doc')" class="cd-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200 hover:bg-amber-100">⏳ Chờ BS đọc phim</button>
        <button type="button" data-pill="signed" onclick="setCdHistoryPill('signed')" class="cd-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100">✓ BS đã ký kết luận</button>
        <button type="button" data-pill="critical" onclick="setCdHistoryPill('critical')" class="cd-h-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100">🔴 Critical</button>
      </div>
      <div class="text-[11px] text-slate-500 font-semibold">Đang hiển thị: <strong id="cd_h_showing" class="text-[#0F4C81]">0</strong> ca</div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
      <div class="sm:col-span-2 xl:col-span-3">
        <input id="cd_h_q" oninput="renderHistoryTableCdha()" placeholder="🔍 Tìm Ca#, #phiếu, mã ca, BN, kỹ thuật, BS..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <input id="cd_h_from" type="date" onchange="renderHistoryTableCdha()" title="Từ ngày" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <input id="cd_h_to" type="date" onchange="renderHistoryTableCdha()" title="Đến ngày" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="xl:col-span-2">
        <select id="cd_h_st" onchange="renderHistoryTableCdha()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi trạng thái</option>
          <option value="waiting_doc">⏳ Chờ BS đọc phim</option>
          <option value="signed">✓ BS đã ký kết luận</option>
          <option value="critical">🔴 Cảnh báo Critical</option>
        </select>
      </div>
      <div class="xl:col-span-2">
        <select id="cd_h_src" onchange="renderHistoryTableCdha()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
          <option value="all">Mọi nguồn</option>
          <option value="out">Ngoại trú</option>
          <option value="in">Nội trú</option>
        </select>
      </div>
      <div class="xl:col-span-1">
        <button type="button" onclick="resetHistoryFiltersCdha()" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div class="border border-slate-200 rounded-xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="p-2.5 text-left w-[140px]">Ca khám · Phiếu · Lúc</th>
              <th class="p-2.5 text-left min-w-[160px]">Bệnh nhân &amp; Mã ca</th>
              <th class="p-2.5 text-left min-w-[175px]">Kỹ thuật &amp; Máy chụp</th>
              <th class="p-2.5 text-left w-[160px]">BS chỉ định &amp; BS đọc phim</th>
              <th class="p-2.5 text-left min-w-[170px]">Mô tả / Kết luận</th>
              <th class="p-2.5 text-center w-[115px]">Trạng thái</th>
              <th class="p-2.5 text-right w-[135px]">Thao tác</th>
            </tr>
          </thead>
          <tbody id="cdHistoryTbody">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải lịch sử CĐHA...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- ==================== 4. LỊCH LÀM VIỆC CỦA TÔI (ADMIN PHÂN CÔNG) ==================== -->
<section id="sec-cd-schedule" class="role-panel hidden space-y-4 text-xs">
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <div>
        <h3 class="font-extrabold text-sm text-[#0E7490]">Lịch làm việc &amp; Ca trực của tôi (KTV CĐHA)</h3>
        <p class="text-[11px] text-slate-500">Ca làm việc do Quản trị viên (Admin) phân công. Vui lòng bấm xác nhận nhận ca trước khi vào ca.</p>
      </div>
      <div class="flex items-center gap-2">
        <input id="cd_sched_date" type="date" onchange="loadMyCdhaSchedule()" class="px-3 py-1.5 rounded-xl border border-slate-300">
        <button type="button" onclick="document.getElementById('cd_sched_date').value=''; loadMyCdhaSchedule();" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tất cả</button>
      </div>
    </div>
    <div id="cdSchedStats" class="grid grid-cols-1 sm:grid-cols-3 gap-3"></div>
    <div id="cdSchedList" class="space-y-2">Đang tải lịch làm việc...</div>
  </div>
</section>

<!-- Modal Chi tiết Ca CĐHA & Xem ảnh phim -->
<div id="cdhaDetailModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-gradient-to-r from-[#0E7490] to-[#0F4C81] text-white flex items-center justify-between shrink-0">
      <div>
        <h3 class="font-extrabold text-sm">📷 Chi tiết Ca Chẩn đoán Hình ảnh &amp; Xem phim</h3>
        <p id="cdDetailSub" class="text-[11px] text-white/80 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeCdhaDetailModal()" class="px-2.5 py-1 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div id="cdDetailBody" class="p-5 space-y-3.5 overflow-y-auto flex-1"></div>
    <div id="cdDetailFooter" class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-end gap-2 shrink-0"></div>
  </div>
</div>

<!-- Modal Tiếp nhận BN Chụp CĐHA riêng (Walk-in Imaging) -->
<div id="cdhaWalkinModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-gradient-to-r from-emerald-600 to-[#0891B2] text-white flex items-center justify-between shrink-0">
      <div>
        <h3 class="font-extrabold text-sm">➕ Tiếp nhận Yêu cầu CĐHA riêng (Bệnh nhân tự đăng ký)</h3>
        <p class="text-[11px] text-white/90 mt-0.5">Tạo phiếu Siêu âm / X-Quang / ECG riêng — tự đồng bộ Hóa đơn sang Thu ngân &amp; hiện ngay trên hàng đợi phòng chụp.</p>
      </div>
      <button type="button" onclick="closeCdhaWalkinModal()" class="px-2.5 py-1 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div class="p-5 space-y-3.5 overflow-y-auto flex-1">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">1. Chọn Bệnh nhân <span class="text-rose-600">*</span></label>
          <select id="cd_wk_patient" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="">Đang tải danh sách bệnh nhân...</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">2. Độ ưu tiên</label>
          <select id="cd_wk_prio" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="thuong">Thường (Theo thứ tự)</option>
            <option value="khan">🟠 Khẩn (Ưu tiên)</option>
            <option value="stat">🔴 Cấp cứu (STAT - Chụp ngay)</option>
          </select>
        </div>
      </div>

      <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
          <label class="font-bold text-slate-700">3. Chọn kỹ thuật CĐHA yêu cầu <span class="text-rose-600">*</span></label>
          <span class="font-extrabold text-emerald-700">Tổng dự kiến: <span id="cd_wk_total">0</span>đ</span>
        </div>
        <div id="cd_wk_services" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-52 overflow-y-auto p-2.5 rounded-xl bg-slate-50 border border-slate-200">
          Đang tải danh mục CĐHA...
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-700 mb-1">4. Bác sĩ đọc phim (Tùy chọn)</label>
          <select id="cd_wk_doctor" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="">-- Mặc định BS trực Khoa CĐHA --</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">5. Lý do / Vùng cần chụp</label>
          <input id="cd_wk_note" placeholder="VD: Siêu âm bụng kiểm tra sức khỏe định kỳ..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
      </div>
    </div>
    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
      <button type="button" onclick="closeCdhaWalkinModal()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white font-semibold">Hủy</button>
      <button type="button" onclick="submitCdhaWalkin()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold">✓ Tạo Phiếu CĐHA riêng &amp; Chuyển Thu ngân</button>
    </div>
  </div>
</div>

<!-- Modal Tiếp nhận vào Phòng chụp & Kiểm tra An toàn trước chụp -->
<div id="cdhaReceiveModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden text-xs">
    <div class="px-5 py-3.5 bg-gradient-to-r from-teal-700 to-[#0891B2] text-white flex items-center justify-between">
      <div>
        <h3 class="font-extrabold text-sm">📷 Tiếp nhận BN vào Phòng chụp &amp; Sàng lọc An toàn</h3>
        <p class="text-[11px] text-white/85 mt-0.5">Hệ thống sẽ tự động sinh mã ca chụp chuẩn RIS (<code>CDHA-...</code>) và gửi thông báo mời BN.</p>
      </div>
      <button type="button" onclick="closeCdhaReceiveModal()" class="px-2 py-0.5 rounded bg-white/20 hover:bg-white/30 font-bold">✕</button>
    </div>
    <div class="p-5 space-y-3.5">
      <div id="cdRecInfo" class="p-3 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-950 space-y-1"></div>
      <input type="hidden" id="cdRecId">
      <div>
        <label class="block font-bold text-slate-700 mb-1">Phòng chụp / Thiết bị thực hiện</label>
        <select id="cdRecMachine" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold text-slate-800">
          <option value="Máy X-Quang kỹ thuật số DR">Máy X-Quang kỹ thuật số DR</option>
          <option value="Máy Siêu âm màu 4D Voluson">Máy Siêu âm màu 4D Voluson</option>
          <option value="Máy Siêu âm Doppler Tim mạch">Máy Siêu âm Doppler Tim mạch</option>
          <option value="Máy CT-Scanner 128 lát cắt">Máy CT-Scanner 128 lát cắt</option>
          <option value="Máy Cộng hưởng từ MRI 1.5 Tesla">Máy Cộng hưởng từ MRI 1.5 Tesla</option>
          <option value="Hệ thống Nội soi tiêu hóa Olympus">Hệ thống Nội soi tiêu hóa Olympus</option>
          <option value="Máy Điện tâm đồ 12 cần (ECG)">Máy Điện tâm đồ 12 cần (ECG)</option>
        </select>
      </div>
      <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
        <div class="font-extrabold text-amber-950">🛡️ Bảng kiểm An toàn trước khi chụp (Pre-scan Checklist):</div>
        <label class="flex items-start gap-2 cursor-pointer text-slate-800">
          <input id="cdRecChkId" type="checkbox" checked class="mt-0.5 accent-teal-600">
          <span>Đã đối chiếu đúng <strong>Họ tên, Năm sinh, Mã BN</strong> và đúng <strong>vị trí / kỹ thuật</strong> chỉ định.</span>
        </label>
        <label class="flex items-start gap-2 cursor-pointer text-slate-800">
          <input id="cdRecChkSafe" type="checkbox" checked class="mt-0.5 accent-teal-600">
          <span>Đã sàng lọc an toàn: <strong>Không mang thai / Không dị vật kim loại / Không dị ứng cản quang</strong> (nếu có).</span>
        </label>
        <input id="cdRecSafetyNote" placeholder="Ghi chú an toàn bổ sung (VD: Đã tháo trang sức kim loại, nhịn ăn 6h...)" class="w-full px-2.5 py-1.5 rounded-lg border border-amber-300 bg-white text-[11px]">
      </div>
      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
        🏷️ <strong>Mã ca chụp (Study ID)</strong> tự động sinh chuẩn <code>CDHA-YYYYMMDD-XXXX</code> — không cần nhập tay.
      </div>
      <div class="flex flex-wrap justify-end gap-2 pt-1">
        <button type="button" onclick="closeCdhaReceiveModal()" class="px-3 py-2 rounded-xl border border-slate-300 font-semibold">Hủy</button>
        <button type="button" onclick="submitCdhaReceive('stay')" class="px-3 py-2 rounded-xl border border-teal-600 text-teal-800 bg-teal-50 hover:bg-teal-100 font-bold">✓ Chỉ tiếp nhận</button>
        <button type="button" onclick="submitCdhaReceive('print')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold">🏷️ Tiếp nhận &amp; In phiếu</button>
        <button type="button" onclick="submitCdhaReceive('upload')" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-extrabold">📤 Tiếp nhận &amp; Upload ngay</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
window._cdSummary = {};
window._cdPendingRows = [];
window._cdHistoryRows = [];
window._cdWalkinMeta = null;
window._cdModality = 'all';
window._savingCdha = false;

function getCdModality(name = '') {
  const t = String(name).toLowerCase();
  if (t.includes('x-quang') || t.includes('x quang')) return 'xq';
  if (t.includes('siêu âm')) return 'sa';
  if (t.includes('ct') || t.includes('mri') || t.includes('cộng hưởng')) return 'ct';
  if (t.includes('nội soi')) return 'ns';
  if (t.includes('điện tâm đồ') || t.includes('ecg')) return 'ecg';
  return 'other';
}

function modalityBadgeCd(name = '') {
  const m = getCdModality(name);
  const map = {
    xq: ['🦴 X-Quang', 'bg-slate-200 text-slate-800'],
    sa: ['🩻 Siêu âm', 'bg-cyan-100 text-cyan-900'],
    ct: ['🧠 CT / MRI', 'bg-indigo-100 text-indigo-800'],
    ns: ['🔬 Nội soi', 'bg-amber-100 text-amber-900'],
    ecg: ['❤️ ECG', 'bg-rose-100 text-rose-800'],
  };
  const [lbl, cls] = map[m] || ['📷 CĐHA', 'bg-slate-100 text-slate-700'];
  return `<span class="inline-block px-1.5 py-0.5 rounded ${cls} text-[9.5px] font-bold">${lbl}</span>`;
}

function escCd(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function setCdTxt(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = String(val);
}

function prioBadgeCd(p) {
  if (p === 'stat') return '<span class="px-2 py-0.5 rounded bg-red-600 text-white font-extrabold text-[10px]">🔴 STAT</span>';
  if (p === 'khan') return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold text-[10px]">🟠 KHẨN</span>';
  return '<span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">THƯỜNG</span>';
}

function srcBadgeCd(r) {
  if (r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau') {
    return '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9.5px] font-extrabold">🧑 BN CĐHA riêng</span>';
  }
  return '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] text-[9.5px] font-bold">👨‍⚕️ BS Chỉ định</span>';
}

function payBadgeCd(r) {
  const st = String(r.TrangThaiHoaDon || 'unpaid').toLowerCase();
  if (['paid', 'completed', 'da_thanh_toan', 'thanh_cong'].includes(st)) {
    return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] whitespace-nowrap">✓ Đã thu phí</span>';
  }
  if (r.muc_uu_tien === 'stat' || Number(r.la_noi_tru) === 1) {
    return '<span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px] whitespace-nowrap">Miễn trước (NT/STAT)</span>';
  }
  return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px] whitespace-nowrap">⏳ Chưa thu phí</span>';
}

function filmStatusBadgeCd(r) {
  if (Number(r.la_gia_tri_nguy_hiem) === 1) return '<span class="px-2 py-0.5 rounded bg-red-600 text-white font-extrabold text-[10px]">🔴 CRITICAL</span>';
  if (['completed', 'HoanThanh'].includes(r.TrangThai)) return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ BS đã ký</span>';
  if (r.FileKetQua) return '<span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-extrabold text-[10px]">⏳ Chờ BS đọc</span>';
  if (r.TrangThai === 'processing') return '<span class="px-2 py-0.5 rounded bg-cyan-100 text-cyan-900 font-bold text-[10px]">📷 Đang chụp</span>';
  return '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">⏳ Chờ chụp</span>';
}

function suggestCdMachine(name = '') {
  const t = String(name).toLowerCase();
  if (t.includes('x-quang') || t.includes('x quang')) return 'Máy X-Quang kỹ thuật số DR';
  if (t.includes('doppler') || t.includes('tim')) return 'Máy Siêu âm Doppler Tim mạch';
  if (t.includes('siêu âm')) return 'Máy Siêu âm màu 4D Voluson';
  if (t.includes('ct')) return 'Máy CT-Scanner 128 lát cắt';
  if (t.includes('mri')) return 'Máy Cộng hưởng từ MRI 1.5 Tesla';
  if (t.includes('nội soi')) return 'Hệ thống Nội soi tiêu hóa Olympus';
  if (t.includes('điện tâm đồ') || t.includes('ecg')) return 'Máy Điện tâm đồ 12 cần (ECG)';
  return 'Máy X-Quang kỹ thuật số DR';
}

async function loadPendingCdha() {
  const res = await api('/can-lam-sang/cdha/tong-quan');
  const d = res?.data || {};
  const s = d.summary || {};
  const pending = d.pending || [];
  const history = d.history || [];

  window._cdSummary = s;
  window._cdPendingRows = pending;
  window._cdHistoryRows = history;

  // Dashboard KPIs
  setCdTxt('cd_kpi_total', Number(s.pending_total || 0));
  setCdTxt('cd_btn_pending', Number(s.pending_total || 0));
  setCdTxt('cd_kpi_inp', Number(s.inpatient_pending || 0));
  setCdTxt('cd_kpi_stat', Number(s.stat_count || 0));
  setCdTxt('cd_kpi_khan', Number(s.khan_count || 0));
  setCdTxt('cd_kpi_thuong', Number(s.thuong_count || 0));
  setCdTxt('cd_kpi_wait_doc', Number(s.waiting_read_count || 0));
  setCdTxt('cd_kpi_done', Number(s.completed_total || 0));
  setCdTxt('cd_kpi_done_today', Number(s.completed_today || 0));
  setCdTxt('cd_kpi_crit', Number(s.critical_count || 0));

  // Tab 1 KPIs & Modality Pill Counts
  setCdTxt('cd_p_kpi_wait', pending.filter(r => r.TrangThai !== 'processing').length);
  setCdTxt('cd_p_kpi_proc', pending.filter(r => r.TrangThai === 'processing').length);
  setCdTxt('cd_p_kpi_urgent', pending.filter(r => ['stat', 'khan'].includes(r.muc_uu_tien)).length);
  setCdTxt('cd_p_kpi_ready', pending.filter(r => ['paid', 'completed', 'da_thanh_toan', 'thanh_cong'].includes(String(r.TrangThaiHoaDon || '').toLowerCase()) || r.muc_uu_tien === 'stat' || Number(r.la_noi_tru) === 1).length);
  setCdTxt('cd_mod_all', pending.length);
  setCdTxt('cd_mod_xq', pending.filter(r => getCdModality(r.TenDichVu) === 'xq').length);
  setCdTxt('cd_mod_sa', pending.filter(r => getCdModality(r.TenDichVu) === 'sa').length);
  setCdTxt('cd_mod_ct', pending.filter(r => getCdModality(r.TenDichVu) === 'ct').length);
  setCdTxt('cd_mod_ns', pending.filter(r => getCdModality(r.TenDichVu) === 'ns').length);
  setCdTxt('cd_mod_ecg', pending.filter(r => getCdModality(r.TenDichVu) === 'ecg').length);

  // Tab 3 KPIs
  setCdTxt('cd_h_kpi_all', history.length);
  setCdTxt('cd_h_kpi_wait', Number(s.waiting_read_count || 0));
  setCdTxt('cd_h_kpi_done', Number(s.completed_total || 0));
  setCdTxt('cd_h_kpi_today', Number(s.completed_today || 0));
  setCdTxt('cd_h_kpi_crit', Number(s.critical_count || 0));

  renderDashStatsCdha();
  renderDashQueueCdha();
  renderDashHistoryCdha();
  renderPendingTableCdha();
  populateCdhaSelect();
  renderHistoryTableCdha();
}

function renderDashStatsCdha() {
  const box = document.getElementById('cdDashStatsBox');
  if (!box) return;
  const s = window._cdSummary || {};
  const pendTot = Math.max(1, Number(s.pending_total || 0));
  const allTot = Math.max(1, Number(s.pending_total || 0) + Number(s.completed_total || 0));
  const donePct = Math.round((Number(s.completed_total || 0) / allTot) * 100);
  const outPend = Math.max(0, Number(s.pending_total || 0) - Number(s.inpatient_pending || 0));

  const bars = [
    { label: 'Cấp cứu (STAT)', cnt: Number(s.stat_count || 0), bar: 'bg-red-600', txt: 'text-red-700' },
    { label: 'Mức Khẩn', cnt: Number(s.khan_count || 0), bar: 'bg-amber-500', txt: 'text-amber-700' },
    { label: 'Mức Thường', cnt: Number(s.thuong_count || 0), bar: 'bg-[#0891B2]', txt: 'text-[#0E7490]' },
  ];
  box.innerHTML = bars.map(b => {
    const pct = Number(s.pending_total || 0) > 0 ? Math.round((b.cnt / pendTot) * 100) : 0;
    return `
      <div class="space-y-1">
        <div class="flex justify-between items-center text-[11px]">
          <span class="font-semibold text-slate-700">${b.label}</span>
          <span class="font-extrabold ${b.txt}">${b.cnt} ca <span class="text-slate-400 font-semibold">(${pct}%)</span></span>
        </div>
        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full ${b.bar} rounded-full" style="width:${pct}%"></div></div>
      </div>`;
  }).join('') + `
    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-[11px]">
      <div class="p-2 rounded-xl bg-teal-50 border border-teal-100"><div class="text-[10px] text-teal-800">Chờ Ngoại trú</div><div class="font-extrabold text-teal-700 text-sm">${outPend}</div></div>
      <div class="p-2 rounded-xl bg-indigo-50 border border-indigo-100"><div class="text-[10px] text-indigo-800">Chờ Nội trú</div><div class="font-extrabold text-indigo-700 text-sm">${Number(s.inpatient_pending || 0)}</div></div>
      <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-100"><div class="text-[10px] text-emerald-800">Tỷ lệ đã ký</div><div class="font-extrabold text-emerald-700 text-sm">${donePct}%</div></div>
    </div>`;
}

function renderDashQueueCdha() {
  const box = document.getElementById('cdDashQueueBox');
  if (!box) return;
  const rows = window._cdPendingRows || [];
  if (!rows.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed text-emerald-700 font-semibold">✓ Tuyệt vời! Không còn ca CĐHA nào đang chờ chụp.</div>';
    return;
  }
  box.innerHTML = rows.slice(0, 6).map(r => `
    <div class="p-3 rounded-xl border ${r.muc_uu_tien === 'stat' ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/40'} flex flex-wrap items-center justify-between gap-2">
      <div class="min-w-0 space-y-0.5">
        <div class="flex flex-wrap items-center gap-1.5">
          ${prioBadgeCd(r.muc_uu_tien)}
          <strong class="text-slate-900">Ca #${r.MaLichKham} • ${escCd(r.TenBenhNhan)}</strong>
          ${srcBadgeCd(r)}
          ${filmStatusBadgeCd(r)}
        </div>
        <div class="font-bold text-[#0E7490]">${escCd(r.TenDichVu)}</div>
        <div class="text-[10.5px] text-slate-500">${r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : '—'}${r.TenKhoa ? ' • ' + escCd(r.TenKhoa) : ''} • ${escCd(String(r.NgayTao || '').slice(0, 16))}</div>
      </div>
      <button type="button" onclick="pickCdha(${r.MaChiTietPhieu})" class="px-3 py-1.5 rounded-xl bg-[#0891B2] hover:bg-[#0E7490] text-white font-bold text-[11px] shrink-0">📤 Upload phim →</button>
    </div>`).join('');
}

function renderDashHistoryCdha() {
  const tbody = document.getElementById('cdDashHistoryTbody');
  if (!tbody) return;
  const rows = (window._cdHistoryRows || []).slice(0, 8);
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="p-5 text-center text-slate-400">Chưa có ca CĐHA nào hoàn thành.</td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r => `
    <tr class="border-b last:border-0 hover:bg-slate-50/70">
      <td class="p-2"><div class="font-bold text-[#0F4C81]">Ca #${r.MaLichKham} <span class="text-slate-400 font-normal">• #${r.MaChiTietPhieu}</span></div><div class="text-[10px] text-slate-500">${escCd(String(r.NgayCoKetQua || r.NgayTao || '—').slice(0, 16))}</div></td>
      <td class="p-2 font-bold text-slate-900">${escCd(r.TenBenhNhan)}<div class="text-[10px] text-slate-500 font-normal">${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'}${r.ma_mau ? ' • ' + escCd(r.ma_mau) : ''}</div></td>
      <td class="p-2 font-semibold text-slate-800">${escCd(r.TenDichVu)}</td>
      <td class="p-2"><div class="text-slate-800">${r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : '—'}</div>${r.BacSiDocPhim ? `<div class="text-[10px] text-emerald-700 font-semibold">Đọc: BS. ${escCd(r.BacSiDocPhim)}</div>` : ''}</td>
      <td class="p-2 text-center">${filmStatusBadgeCd(r)}</td>
      <td class="p-2 text-right whitespace-nowrap">
        <button type="button" onclick="openCdhaDetailModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10.5px]">👁️ Xem</button>
        <button type="button" onclick="printCdhaResultA4(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-[10.5px]">🖨️ In</button>
      </td>
    </tr>`).join('');
}

function setCdModalityPill(mod) {
  window._cdModality = mod;
  document.querySelectorAll('.cd-mod-pill').forEach(btn => {
    const active = btn.dataset.mod === mod;
    btn.classList.toggle('bg-[#0F4C81]', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('font-extrabold', active);
    if (!active) btn.classList.remove('bg-[#0F4C81]', 'text-white');
  });
  renderPendingTableCdha();
}

function resetPendingFiltersCdha() {
  document.getElementById('cd_p_q').value = '';
  ['cd_p_prio', 'cd_p_status', 'cd_p_src'].forEach(id => { document.getElementById(id).value = 'all'; });
  setCdModalityPill('all');
}

function renderPendingTableCdha() {
  const tbody = document.getElementById('cdPendingTbody');
  if (!tbody) return;
  const q = (document.getElementById('cd_p_q')?.value || '').trim().toLowerCase();
  const prio = document.getElementById('cd_p_prio')?.value || 'all';
  const st = document.getElementById('cd_p_status')?.value || 'all';
  const src = document.getElementById('cd_p_src')?.value || 'all';
  const mod = window._cdModality || 'all';

  const rows = (window._cdPendingRows || []).filter(r => {
    if (mod !== 'all' && getCdModality(r.TenDichVu) !== mod) return false;
    if (prio !== 'all') {
      const p = r.muc_uu_tien || 'thuong';
      if (prio === 'thuong' ? ['stat', 'khan'].includes(p) : p !== prio) return false;
    }
    if (st === 'wait' && r.TrangThai === 'processing') return false;
    if (st === 'processing' && r.TrangThai !== 'processing') return false;
    if (src === 'bs' && r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'walkin' && r.nguon_yeu_cau !== 'benh_nhan_tu_yeu_cau') return false;
    if (src === 'in' && Number(r.la_noi_tru) !== 1) return false;
    if (q) {
      const hay = [`#${r.MaChiTietPhieu}`, `#${r.MaLichKham}`, `#${r.MaPhieu}`, r.ma_mau, r.TenBenhNhan, r.SdtBenhNhan, r.TenDichVu, r.TenBacSi, r.TenKhoa, r.thong_tin_lam_sang, r.ly_do_kham].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  setCdTxt('cd_p_showing', rows.length);
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có phiếu CĐHA chờ nào khớp bộ lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => `
    <tr class="border-b last:border-0 ${r.muc_uu_tien === 'stat' ? 'bg-red-50/40' : 'hover:bg-slate-50/80'}">
      <td class="p-2.5 align-top">
        <div class="font-extrabold text-[#0F4C81]">Ca #${r.MaLichKham} <span class="text-slate-400 font-normal">• P#${r.MaPhieu}</span></div>
        <div class="text-[10px] text-slate-500">Chi tiết #${r.MaChiTietPhieu}${r.SoThuTu ? ' • STT ' + r.SoThuTu : ''}</div>
        <div class="flex flex-wrap gap-1 mt-1">${prioBadgeCd(r.muc_uu_tien)} ${srcBadgeCd(r)}</div>
        <div class="text-[10px] text-slate-500 mt-1">${escCd(String(r.NgayTao || '').slice(0, 16))}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-900">${escCd(r.TenBenhNhan)} <span class="text-[10px] text-slate-400 font-normal">(BN #${r.MaBenhNhan})</span></div>
        <div class="text-[10.5px] text-slate-500 mt-0.5">${r.gioitinh ? escCd(r.gioitinh) + ' • ' : ''}${r.ngaysinh ? escCd(String(r.ngaysinh).slice(0, 4)) + ' • ' : ''}${r.SdtBenhNhan ? '📞 ' + escCd(r.SdtBenhNhan) : ''}</div>
        <div class="flex flex-wrap gap-1 mt-1">
          ${Number(r.la_noi_tru) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[9.5px] font-bold">Nội trú</span>' : '<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[9.5px] font-bold">Ngoại trú</span>'}
          ${r.BHYT ? '<span class="px-1.5 py-0.5 rounded bg-cyan-50 text-cyan-800 text-[9.5px] font-semibold">BHYT</span>' : ''}
          ${r.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px]">${escCd(r.ma_so_kham)}</span>` : ''}
        </div>
      </td>
      <td class="p-2.5 align-top">
        <div class="mb-0.5">${modalityBadgeCd(r.TenDichVu)}</div>
        <div class="font-bold text-[#0E7490]">${escCd(r.TenDichVu)}</div>
        <div class="text-[10px] text-slate-500 mt-0.5">${Number(r.Gia || 0).toLocaleString('vi-VN')}đ</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-semibold text-slate-800">${r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? '🧑 BN tự đăng ký' : (r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : '—')}</div>
        <div class="text-[10px] text-slate-500">${escCd(r.TenKhoa || 'Khoa CĐHA')}</div>
        ${r.thong_tin_lam_sang ? `<div class="text-[10px] text-slate-600 mt-0.5 line-clamp-2" title="${escCd(r.thong_tin_lam_sang)}">LS: ${escCd(r.thong_tin_lam_sang)}</div>` : (r.ly_do_kham ? `<div class="text-[10px] text-slate-600 mt-0.5 line-clamp-2">Lý do: ${escCd(r.ly_do_kham)}</div>` : '')}
      </td>
      <td class="p-2.5 align-top text-center">${payBadgeCd(r)}</td>
      <td class="p-2.5 align-top">
        ${filmStatusBadgeCd(r)}
        ${r.ma_mau ? `<div class="font-mono text-[10px] font-bold text-slate-800 mt-1">${escCd(r.ma_mau)}</div>` : ''}
        ${r.may_xet_nghiem ? `<div class="text-[10px] text-slate-500">${escCd(r.may_xet_nghiem)}</div>` : ''}
      </td>
      <td class="p-2.5 align-top text-right">
        <div class="flex flex-wrap justify-end gap-1">
          <button type="button" onclick="callPatientCdha(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-[10.5px]" title="Phát loa & gửi thông báo mời BN vào phòng chụp">🔊 Gọi BN</button>
          ${r.TrangThai !== 'processing'
            ? `<button type="button" onclick="openCdhaReceiveModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[10.5px]">📷 Tiếp nhận</button>`
            : `<button type="button" onclick="printCdhaStudyTicket(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold text-[10.5px]">🏷️ In phiếu</button>`}
          <button type="button" onclick="pickCdha(${r.MaChiTietPhieu})" class="px-2.5 py-1 rounded-lg bg-[#0891B2] hover:bg-[#0E7490] text-white font-bold text-[10.5px]">📤 Upload phim →</button>
        </div>
      </td>
    </tr>`).join('');
}

async function callPatientCdha(id) {
  const r = (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  const res = await api(`/can-lam-sang/cdha/${id}/goi-benh-nhan`, 'POST');
  toast(res.message || 'Đã gọi bệnh nhân vào phòng chụp', !!res.success);
  if (res.success && r && typeof window.mediCoreSpeakVi === 'function') {
    window.mediCoreSpeakVi(`Xin mời bệnh nhân ${r.TenBenhNhan} vào phòng ${r.may_xet_nghiem || 'chẩn đoán hình ảnh'}.`, { rate: 1.0 });
  }
}

function openCdhaReceiveModal(id) {
  const r = (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  document.getElementById('cdRecId').value = r.MaChiTietPhieu;
  document.getElementById('cdRecMachine').value = r.may_xet_nghiem || suggestCdMachine(r.TenDichVu);
  document.getElementById('cdRecChkId').checked = true;
  document.getElementById('cdRecChkSafe').checked = true;
  document.getElementById('cdRecSafetyNote').value = '';
  document.getElementById('cdRecInfo').innerHTML = `
    <div class="flex flex-wrap items-center justify-between gap-1">
      <strong>Ca #${r.MaLichKham} • Phiếu #${r.MaPhieu} (#${r.MaChiTietPhieu})</strong>
      ${payBadgeCd(r)}
    </div>
    <div><strong>${escCd(r.TenBenhNhan)}</strong> (${escCd(r.gioitinh || '—')} • ${r.ngaysinh ? escCd(String(r.ngaysinh).slice(0, 4)) : '—'}) — <strong class="text-[#0E7490]">${escCd(r.TenDichVu)}</strong></div>
    <div class="text-[10.5px] text-cyan-900">BS yêu cầu: ${r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : 'BN tự đăng ký'}${r.thong_tin_lam_sang ? ' • LS: ' + escCd(r.thong_tin_lam_sang) : ''}</div>`;
  document.getElementById('cdhaReceiveModal')?.classList.remove('hidden');
}
function closeCdhaReceiveModal() { document.getElementById('cdhaReceiveModal')?.classList.add('hidden'); }

async function submitCdhaReceive(mode = 'stay') {
  const id = +document.getElementById('cdRecId').value;
  if (!id) return;
  if (!document.getElementById('cdRecChkId')?.checked) {
    return toast('Vui lòng xác nhận đã đối chiếu đúng họ tên & vị trí chụp của bệnh nhân', false);
  }
  const safeParts = ['Đã đối chiếu danh tính'];
  if (document.getElementById('cdRecChkSafe')?.checked) safeParts.push('Đạt sàng lọc an toàn');
  const extra = document.getElementById('cdRecSafetyNote')?.value.trim();
  if (extra) safeParts.push(extra);

  const res = await api(`/can-lam-sang/cdha/${id}/tiep-nhan-chup`, 'POST', {
    may_xet_nghiem: document.getElementById('cdRecMachine')?.value || '',
    ghi_chu_an_toan: safeParts.join(' • ').slice(0, 100),
  });
  toast(res.message || 'Đã tiếp nhận ca chụp', !!res.success);
  if (res.success) {
    closeCdhaReceiveModal();
    await loadPendingCdha();
    if (+document.getElementById('cdha_id').value === id) onSelectCdhaOrder(id);
    if (mode === 'print') printCdhaStudyTicket(id);
    if (mode === 'upload') pickCdha(id);
  }
}

function printCdhaStudyTicket(id) {
  const r = (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id))
         || (window._cdHistoryRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  const code = r.ma_mau || `CDHA-${r.MaChiTietPhieu}`;
  const w = window.open('', '_blank', 'width=520,height=420');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in phiếu chụp', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_Chup_${escCd(code)}</title>
  <style>@page{size:A5;margin:10mm}body{font-family:"Times New Roman",serif;font-size:13px;color:#0f172a;line-height:1.5}
  .code{font-family:monospace;font-size:16px;font-weight:bold;border:1.5px solid #0F4C81;padding:4px 10px;display:inline-block;margin:6px 0}</style></head><body>
  <div style="border-bottom:2px solid #0F4C81;padding-bottom:4px"><strong>KHOA CHẨN ĐOÁN HÌNH ẢNH — BỆNH VIỆN MEDICORE</strong></div>
  <h3 style="text-align:center;color:#0F4C81;margin:8px 0">PHIẾU TIẾP NHẬN CA CHỤP CĐHA</h3>
  <div style="text-align:center"><span class="code">${escCd(code)}</span></div>
  <div><strong>Ca khám:</strong> #${r.MaLichKham} • <strong>Phiếu:</strong> #${r.MaPhieu} (#${r.MaChiTietPhieu})</div>
  <div><strong>Bệnh nhân:</strong> ${escCd(r.TenBenhNhan)} (${escCd(r.gioitinh || '—')} • ${r.ngaysinh ? escCd(String(r.ngaysinh).slice(0, 4)) : '—'})</div>
  <div><strong>Kỹ thuật CĐHA:</strong> <strong>${escCd(r.TenDichVu)}</strong></div>
  <div><strong>Phòng / Thiết bị:</strong> ${escCd(r.may_xet_nghiem || '—')}</div>
  <div><strong>BS chỉ định:</strong> ${r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : 'BN tự đăng ký'} • <strong>Khoa:</strong> ${escCd(r.TenKhoa || '—')}</div>
  <div style="margin-top:8px;padding:6px;border:1px dashed #64748b"><strong>Kiểm tra an toàn:</strong> Đã đối chiếu danh tính &amp; sàng lọc an toàn trước chụp.</div>
  <script>window.onload=function(){setTimeout(function(){window.print();},200);};<\/script></body></html>`);
  w.document.close();
}

async function acceptCdhaScan(id) {
  openCdhaReceiveModal(id);
}

function populateCdhaSelect() {
  const sel = document.getElementById('cd_id_select');
  if (!sel) return;
  const cur = sel.value || document.getElementById('cdha_id')?.value || '';
  const pending = window._cdPendingRows || [];
  const waitingRead = (window._cdHistoryRows || []).filter(r => !['completed', 'HoanThanh'].includes(r.TrangThai));
  const combined = [...pending, ...waitingRead.filter(w => !pending.some(p => Number(p.MaChiTietPhieu) === Number(w.MaChiTietPhieu)))];
  sel.innerHTML = `<option value="">-- Chọn phiếu CĐHA cần upload / cập nhật phim (${combined.length} phiếu) --</option>` +
    combined.map(r => `<option value="${r.MaChiTietPhieu}">Ca #${r.MaLichKham} • #${r.MaChiTietPhieu} • ${escCd(r.TenBenhNhan)} — ${escCd(r.TenDichVu)}${r.FileKetQua ? ' [Upload lại]' : ''}</option>`).join('');
  if (cur && combined.some(x => String(x.MaChiTietPhieu) === String(cur))) sel.value = cur;
}

function pickCdha(id) {
  populateCdhaSelect();
  const sel = document.getElementById('cd_id_select');
  if (sel) sel.value = String(id);
  onSelectCdhaOrder(id);
  navRoleSection('sec-cd-upload');
}

function onSelectCdhaOrder(id) {
  const r = (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id))
         || (window._cdHistoryRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  document.getElementById('cdha_id').value = r ? r.MaChiTietPhieu : '';
  const card = document.getElementById('cdSelectedCard');
  const sub = document.getElementById('cdUploadSub');

  // Luôn xóa sạch dữ liệu cũ trên form khi đổi phiếu (tránh dính ảnh/mô tả BN trước)
  const fileIn = document.getElementById('cd_file_input');
  if (fileIn) fileIn.value = '';
  document.getElementById('cd_img_preview_wrap')?.classList.add('hidden');
  document.getElementById('cdha_file').value = '';
  document.getElementById('cdha_desc').value = '';
  const contEl = document.getElementById('cd_contrast');
  if (contEl) contEl.value = 'Không dùng thuốc cản quang';
  const cntEl = document.getElementById('cd_film_count');
  if (cntEl) cntEl.value = '1';
  const urgEl = document.getElementById('cd_urgent_flag');
  if (urgEl) urgEl.checked = false;

  if (!r) {
    if (card) card.innerHTML = '<div class="text-slate-500 text-center py-4">Hãy chọn một phiếu CĐHA từ danh sách phía trên.</div>';
    if (sub) sub.textContent = 'Chưa chọn phiếu CĐHA.';
    return;
  }
  if (sub) sub.textContent = `${r.TenDichVu} • BN: ${r.TenBenhNhan} (Ca #${r.MaLichKham})`;
  const mach = document.getElementById('cd_machine');
  if (mach) mach.value = r.may_xet_nghiem || suggestCdMachine(r.TenDichVu);
  if (r.FileKetQua) document.getElementById('cdha_file').value = r.FileKetQua;
  if (r.mo_ta_cdha) document.getElementById('cdha_desc').value = r.mo_ta_cdha;
  if (urgEl) urgEl.checked = Number(r.la_gia_tri_nguy_hiem) === 1;

  if (card) {
    card.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-slate-200 pb-2">
        <div>
          <div class="font-extrabold text-[#0F4C81] text-sm">Ca khám #${r.MaLichKham} • Phiếu #${r.MaPhieu}</div>
          <div class="text-[10.5px] text-slate-500">Chi tiết #${r.MaChiTietPhieu} • ${escCd(String(r.NgayTao || '').slice(0, 16))}</div>
        </div>
        <div class="flex flex-wrap gap-1">${prioBadgeCd(r.muc_uu_tien)} ${srcBadgeCd(r)}</div>
      </div>
      <div class="grid grid-cols-2 gap-2 text-[11px]">
        <div><span class="text-slate-500">Bệnh nhân:</span><div class="font-bold text-slate-900">${escCd(r.TenBenhNhan)} (BN #${r.MaBenhNhan})</div><div class="text-[10px] text-slate-500">${r.gioitinh ? escCd(r.gioitinh) + ' • ' : ''}${r.ngaysinh ? escCd(String(r.ngaysinh).slice(0, 4)) + ' • ' : ''}${escCd(r.SdtBenhNhan || '—')}</div></div>
        <div><span class="text-slate-500">BHYT / Sổ khám:</span><div class="font-semibold text-slate-800">${escCd(r.BHYT || 'Không BHYT')}</div><div class="text-[10px] text-slate-500">${escCd(r.ma_so_kham || '—')}</div></div>
        <div><span class="text-slate-500">Kỹ thuật CĐHA:</span><div class="font-bold text-[#0E7490]">${escCd(r.TenDichVu)}</div></div>
        <div><span class="text-slate-500">Thanh toán:</span><div class="mt-0.5">${payBadgeCd(r)}</div></div>
        <div><span class="text-slate-500">Người yêu cầu:</span><div class="font-semibold text-slate-800">${r.nguon_yeu_cau === 'benh_nhan_tu_yeu_cau' ? '🧑 BN tự đăng ký' : (r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : '—')}</div></div>
        <div><span class="text-slate-500">Mã ca chụp:</span><div class="font-mono font-bold text-slate-800">${escCd(r.ma_mau || 'Tự sinh khi chụp')}</div></div>
      </div>
      ${r.thong_tin_lam_sang ? `<div class="p-2 rounded-lg bg-white border border-slate-200 text-[11px]"><span class="font-bold text-slate-600">Lâm sàng:</span> ${escCd(r.thong_tin_lam_sang)}</div>` : ''}
      ${r.TrangThai !== 'processing' ? `<button type="button" onclick="acceptCdhaScan(${r.MaChiTietPhieu})" class="w-full py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-[11px]">📷 Tiếp nhận BN vào phòng chụp ngay</button>` : ''}
    `;
  }
}

function previewCdhaUploadFile(input) {
  const wrap = document.getElementById('cd_img_preview_wrap');
  const img = document.getElementById('cd_img_preview');
  const file = input?.files?.[0];
  if (!file || !file.type.startsWith('image/')) {
    wrap?.classList.add('hidden');
    return;
  }
  const reader = new FileReader();
  reader.onload = e => {
    if (img) img.src = e.target.result;
    wrap?.classList.remove('hidden');
  };
  reader.readAsDataURL(file);
}

async function saveCdha() {
  if (window._savingCdha) return;
  const id = +document.getElementById('cdha_id').value;
  if (!id) return toast('Vui lòng chọn phiếu CĐHA cần upload phim', false);
  const desc = document.getElementById('cdha_desc').value.trim();
  if (!desc) return toast('Vui lòng nhập mô tả kỹ thuật sơ bộ của KTV', false);

  const fileInput = document.getElementById('cd_file_input');
  const fileObj = fileInput?.files?.[0] || null;
  const fileUrl = document.getElementById('cdha_file').value.trim();
  if (!fileObj && !fileUrl) return toast('Vui lòng chọn tệp ảnh/PDF phim chụp hoặc nhập đường dẫn ảnh', false);

  const contrast = document.getElementById('cd_contrast')?.value || 'Không dùng thuốc cản quang';
  const filmCount = Math.max(1, +document.getElementById('cd_film_count')?.value || 1);
  const isUrgent = !!document.getElementById('cd_urgent_flag')?.checked;

  window._savingCdha = true;
  try {
    let r;
    if (fileObj) {
      showGlobalLoading('Đang tải ảnh phim CĐHA lên hệ thống...');
      const fd = new FormData();
      fd.append('file_anh', fileObj);
      fd.append('may_xet_nghiem', document.getElementById('cd_machine')?.value || '');
      fd.append('thuoc_can_quang', contrast);
      fd.append('so_luong_phim', String(filmCount));
      fd.append('bao_bs_doc_gap', isUrgent ? '1' : '0');
      fd.append('mo_ta_cdha', desc);
      const resp = await fetch(`/can-lam-sang/cdha/${id}/upload-ket-qua`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + localStorage.getItem('medicore_token') },
        body: fd,
      });
      r = await resp.json();
      hideGlobalLoading();
    } else {
      r = await api(`/can-lam-sang/cdha/${id}/upload-ket-qua`, 'POST', {
        file_ket_qua: fileUrl,
        may_xet_nghiem: document.getElementById('cd_machine')?.value || null,
        thuoc_can_quang: contrast,
        so_luong_phim: filmCount,
        bao_bs_doc_gap: isUrgent,
        mo_ta_cdha: desc,
      });
    }
    toast(r.message || 'Đã upload phim CĐHA', !!r.success);
    if (r.success) {
      if (fileInput) fileInput.value = '';
      document.getElementById('cd_img_preview_wrap')?.classList.add('hidden');
      document.getElementById('cdha_file').value = '';
      document.getElementById('cdha_desc').value = '';
      await loadPendingCdha();
      onSelectCdhaOrder('');
    }
  } finally {
    window._savingCdha = false;
  }
}

function setCdHistoryPill(pill) {
  document.querySelectorAll('.cd-h-pill').forEach(btn => {
    const active = btn.dataset.pill === pill;
    btn.classList.toggle('bg-[#0F4C81]', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('font-extrabold', active);
    if (!active) btn.classList.remove('bg-[#0F4C81]', 'text-white');
  });
  const stSel = document.getElementById('cd_h_st');
  if (stSel) stSel.value = pill;
  renderHistoryTableCdha();
}

function resetHistoryFiltersCdha() {
  ['cd_h_q', 'cd_h_from', 'cd_h_to'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
  document.getElementById('cd_h_src').value = 'all';
  setCdHistoryPill('all');
}

function getFilteredHistoryCdha() {
  const q = (document.getElementById('cd_h_q')?.value || '').trim().toLowerCase();
  const fromD = document.getElementById('cd_h_from')?.value || '';
  const toD = document.getElementById('cd_h_to')?.value || '';
  const st = document.getElementById('cd_h_st')?.value || 'all';
  const src = document.getElementById('cd_h_src')?.value || 'all';
  return (window._cdHistoryRows || []).filter(r => {
    const isDone = ['completed', 'HoanThanh'].includes(r.TrangThai);
    if (st === 'waiting_doc' && isDone) return false;
    if (st === 'signed' && !isDone) return false;
    if (st === 'critical' && Number(r.la_gia_tri_nguy_hiem) !== 1) return false;
    if (src === 'in' && Number(r.la_noi_tru) !== 1) return false;
    if (src === 'out' && Number(r.la_noi_tru) === 1) return false;
    const dt = String(r.NgayCoKetQua || r.NgayTao || '').slice(0, 10);
    if (fromD && dt && dt < fromD) return false;
    if (toD && dt && dt > toD) return false;
    if (q) {
      const hay = [`#${r.MaChiTietPhieu}`, `#${r.MaLichKham}`, r.ma_mau, r.TenBenhNhan, r.TenDichVu, r.may_xet_nghiem, r.TenBacSi, r.BacSiDocPhim, r.mo_ta_cdha, r.nhan_xet_bs_cdha].filter(Boolean).join(' ').toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderHistoryTableCdha() {
  const tbody = document.getElementById('cdHistoryTbody');
  if (!tbody) return;
  const rows = getFilteredHistoryCdha();
  setCdTxt('cd_h_showing', rows.length);
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có ca CĐHA nào khớp bộ lọc.</td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(r => {
    const isSigned = ['completed', 'HoanThanh'].includes(r.TrangThai);
    return `
    <tr class="border-b last:border-0 ${Number(r.la_gia_tri_nguy_hiem) === 1 ? 'bg-red-50/40' : 'hover:bg-slate-50/70'}">
      <td class="p-2.5 align-top">
        <div class="font-extrabold text-[#0F4C81]">Ca #${r.MaLichKham} <span class="text-slate-400 font-normal">• P#${r.MaPhieu}</span></div>
        <div class="text-[10px] text-slate-500">Chi tiết #${r.MaChiTietPhieu} • ${escCd(String(r.NgayCoKetQua || r.NgayTao || '—').slice(0, 16))}</div>
        <div class="mt-0.5">${srcBadgeCd(r)}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-slate-900">${escCd(r.TenBenhNhan)}</div>
        <div class="text-[10px] text-slate-500">${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'}${r.ma_mau ? ' • ' + escCd(r.ma_mau) : ''}</div>
      </td>
      <td class="p-2.5 align-top">
        <div class="font-bold text-[#0E7490]">${escCd(r.TenDichVu)}</div>
        ${r.may_xet_nghiem ? `<div class="text-[10px] text-indigo-700 mt-0.5">⚙️ ${escCd(r.may_xet_nghiem)}</div>` : ''}
      </td>
      <td class="p-2.5 align-top">
        <div class="font-medium text-slate-800">${r.TenBacSi ? 'CĐ: BS. ' + escCd(r.TenBacSi) : '—'}</div>
        ${r.BacSiDocPhim ? `<div class="text-[10px] text-emerald-700 font-semibold mt-0.5">Đọc: BS. ${escCd(r.BacSiDocPhim)}</div>` : (isSigned ? '<div class="text-[10px] text-emerald-700 font-semibold mt-0.5">✓ Đã ký kết luận</div>' : '<div class="text-[10px] text-amber-700 mt-0.5">⏳ Chờ BS đọc phim</div>')}
      </td>
      <td class="p-2.5 align-top">
        ${r.nhan_xet_bs_cdha ? `<div class="font-semibold text-slate-800 line-clamp-2">${escCd(r.nhan_xet_bs_cdha)}</div>` : (r.mo_ta_cdha ? `<div class="text-slate-600 line-clamp-2">KTV: ${escCd(r.mo_ta_cdha)}</div>` : '<span class="text-slate-400">—</span>')}
      </td>
      <td class="p-2.5 align-top text-center">${filmStatusBadgeCd(r)}</td>
      <td class="p-2.5 align-top text-right">
        <div class="flex flex-wrap justify-end gap-1">
          <button type="button" onclick="openCdhaDetailModal(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[10.5px]">👁️ Chi tiết</button>
          ${!isSigned ? `<button type="button" onclick="pickCdha(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 font-bold text-[10.5px]" title="Chụp lại / Upload bổ sung phim">🔄 Upload lại</button>` : ''}
          ${!isSigned ? `<button type="button" onclick="remindDoctorReadCdha(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-[10.5px]" title="Gửi nhắc Bác sĩ đọc phim">🔔 Nhắc BS</button>` : ''}
          <button type="button" onclick="printCdhaResultA4(${r.MaChiTietPhieu})" class="px-2 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-[10.5px]">🖨️ A4</button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

async function remindDoctorReadCdha(id) {
  const res = await api(`/can-lam-sang/cdha/${id}/nhac-doc-phim`, 'POST');
  toast(res.message || 'Đã gửi thông báo nhắc Bác sĩ đọc phim', !!res.success);
}

function printCdhaHistoryLedgerA4() {
  const rows = getFilteredHistoryCdha();
  if (!rows.length) return toast('Không có dữ liệu để in Sổ CĐHA', false);
  const w = window.open('', '_blank', 'width=960,height=780');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  const trs = rows.map((r, i) => `<tr>
    <td>${i + 1}</td><td>Ca #${r.MaLichKham}<br>#${r.MaChiTietPhieu}</td>
    <td><strong>${escCd(r.TenBenhNhan)}</strong><br>${escCd(r.ma_mau || '')}</td>
    <td>${escCd(r.TenDichVu)}<br><small>${escCd(r.may_xet_nghiem || '')}</small></td>
    <td>${escCd(r.nhan_xet_bs_cdha || r.mo_ta_cdha || '—')}</td>
    <td>${r.BacSiDocPhim ? 'BS. ' + escCd(r.BacSiDocPhim) : 'Chờ BS đọc'}<br><small>${escCd(String(r.NgayCoKetQua || r.NgayTao || '').slice(0, 16))}</small></td>
  </tr>`).join('');
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>So_Lich_Su_CDHA</title>
  <style>@page{size:A4 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:12px;color:#0f172a}
  h2{text-align:center;color:#0F4C81;margin:6px 0}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{border:1px solid #94a3b8;padding:5px 6px;vertical-align:top}th{background:#f1f5f9}</style></head><body>
  <div><strong>KHOA CHẨN ĐOÁN HÌNH ẢNH — BỆNH VIỆN MEDICORE</strong> • Ngày in: ${new Date().toLocaleString('vi-VN')}</div>
  <h2>SỔ LỊCH SỬ CHẨN ĐOÁN HÌNH ẢNH &amp; GIAO BAN KHOA (${rows.length} ca)</h2>
  <table><thead><tr><th>STT</th><th>Ca / Phiếu</th><th>Bệnh nhân / Mã ca</th><th>Kỹ thuật / Máy</th><th>Mô tả / Kết luận</th><th>BS đọc &amp; Thời gian</th></tr></thead><tbody>${trs}</tbody></table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

function openCdhaDetailModal(id) {
  const r = (window._cdHistoryRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id))
         || (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  setCdTxt('cdDetailSub', `Ca khám #${r.MaLichKham} • Phiếu #${r.MaPhieu} • Chi tiết #${r.MaChiTietPhieu} • Mã ca ${r.ma_mau || '—'}`);
  const isImg = r.FileKetQua && /\.(jpg|jpeg|png|webp|gif)$/i.test(r.FileKetQua);
  document.getElementById('cdDetailBody').innerHTML = `
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="font-extrabold text-[#0F4C81] border-b border-slate-200 pb-1">1. Bệnh nhân &amp; Ca khám</div>
        <div><strong>Bệnh nhân:</strong> ${escCd(r.TenBenhNhan)} (BN #${r.MaBenhNhan})</div>
        <div><strong>SĐT / BHYT:</strong> ${escCd(r.SdtBenhNhan || '—')} • ${escCd(r.BHYT || 'Không')}</div>
        <div><strong>Nguồn:</strong> ${r.la_noi_tru ? 'Nội trú' : 'Ngoại trú'} ${srcBadgeCd(r)}</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="font-extrabold text-teal-800 border-b border-slate-200 pb-1">2. Kỹ thuật &amp; Thiết bị</div>
        <div><strong>Kỹ thuật:</strong> ${escCd(r.TenDichVu)}</div>
        <div><strong>Máy chụp:</strong> ${escCd(r.may_xet_nghiem || '—')}</div>
        <div><strong>Trạng thái:</strong> ${filmStatusBadgeCd(r)}</div>
      </div>
    </div>
    ${r.FileKetQua ? `
      <div class="p-3 rounded-xl bg-slate-900 text-white space-y-2">
        <div class="flex items-center justify-between text-[11px]"><strong>🖼️ Phim / Ảnh CĐHA đã upload</strong><a href="${escCd(r.FileKetQua)}" target="_blank" class="underline text-cyan-300 font-bold">Mở tệp gốc ↗</a></div>
        ${isImg ? `<img src="${escCd(r.FileKetQua)}" alt="Phim CĐHA" class="max-h-64 mx-auto rounded-lg object-contain">` : `<div class="text-cyan-200 font-mono text-[11px]">${escCd(r.FileKetQua)}</div>`}
      </div>` : ''}
    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-1.5">
      <div><strong>Mô tả kỹ thuật (KTV):</strong> ${escCd(r.mo_ta_cdha || '—')}</div>
      <div><strong>Kết luận Bác sĩ CĐHA:</strong> <span class="text-[#0F4C81] font-bold">${escCd(r.nhan_xet_bs_cdha || r.KetQua || '⏳ Đang chờ Bác sĩ đọc & ký phim')}</span></div>
      ${r.de_nghi_bs_cdha ? `<div><strong>Đề nghị của BS CĐHA:</strong> ${escCd(r.de_nghi_bs_cdha)}</div>` : ''}
    </div>`;
  document.getElementById('cdDetailFooter').innerHTML = `
    <button type="button" onclick="closeCdhaDetailModal()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white font-semibold">Đóng</button>
    <button type="button" onclick="printCdhaResultA4(${r.MaChiTietPhieu})" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-extrabold">🖨️ In Phiếu CĐHA (A4)</button>`;
  document.getElementById('cdhaDetailModal')?.classList.remove('hidden');
}
function closeCdhaDetailModal() { document.getElementById('cdhaDetailModal')?.classList.add('hidden'); }

function printCdhaResultA4(id) {
  const r = (window._cdHistoryRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id))
         || (window._cdPendingRows || []).find(x => Number(x.MaChiTietPhieu) === Number(id));
  if (!r) return;
  const w = window.open('', '_blank', 'width=820,height=780');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_CDHA_${r.MaChiTietPhieu}</title>
  <style>@page{size:A4;margin:14mm}body{font-family:"Times New Roman",serif;font-size:13px;color:#0f172a;line-height:1.5}h2{text-align:center;color:#0F4C81;margin:8px 0}.box{border:1px solid #94a3b8;padding:10px;margin-top:10px}</style></head><body>
  <div style="display:flex;justify-content:space-between;border-bottom:2px solid #0F4C81;padding-bottom:6px">
    <div><strong>KHOA CHẨN ĐOÁN HÌNH ẢNH — BỆNH VIỆN MEDICORE</strong></div><div>Ca #${r.MaLichKham} • Mã ca: ${escCd(r.ma_mau || '#' + r.MaChiTietPhieu)}</div>
  </div>
  <h2>PHIẾU KẾT QUẢ CHẨN ĐOÁN HÌNH ẢNH</h2>
  <div><strong>Bệnh nhân:</strong> ${escCd(r.TenBenhNhan)} • <strong>SĐT:</strong> ${escCd(r.SdtBenhNhan || '—')} • <strong>BHYT:</strong> ${escCd(r.BHYT || 'Không')}</div>
  <div><strong>Kỹ thuật:</strong> ${escCd(r.TenDichVu)} • <strong>Thiết bị:</strong> ${escCd(r.may_xet_nghiem || '—')}</div>
  <div><strong>BS chỉ định:</strong> ${r.TenBacSi ? 'BS. ' + escCd(r.TenBacSi) : '—'} • <strong>Khoa:</strong> ${escCd(r.TenKhoa || '—')}</div>
  <div class="box"><strong>MÔ TẢ KỸ THUẬT:</strong><br>${escCd(r.mo_ta_cdha || '—')}</div>
  <div class="box"><strong>KẾT LUẬN BÁC SĨ CĐHA:</strong><br><strong>${escCd(r.nhan_xet_bs_cdha || r.KetQua || 'Đang chờ Bác sĩ đọc phim')}</strong>${r.de_nghi_bs_cdha ? '<br><em>Đề nghị: ' + escCd(r.de_nghi_bs_cdha) + '</em>' : ''}</div>
  <div style="margin-top:24px;display:flex;justify-content:flex-end"><div style="text-align:center"><strong>BÁC SĨ CHẨN ĐOÁN HÌNH ẢNH</strong><div style="margin-top:36px"><strong>${r.BacSiDocPhim ? 'BS. ' + escCd(r.BacSiDocPhim) : '................................'}</strong></div></div></div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

function exportCdhaHistoryCsv() {
  const rows = getFilteredHistoryCdha();
  if (!rows.length) return toast('Không có dữ liệu lịch sử CĐHA để xuất', false);
  const headers = ['Ca kham', 'Ma phieu', 'Ma chi tiet', 'Ma ca chup', 'Benh nhan', 'Ky thuat CDHA', 'May chup', 'BS chi dinh', 'BS doc phim', 'Mo ta KTV', 'Ket luan BS', 'Trang thai'];
  const csvEsc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [headers.map(csvEsc).join(',')];
  rows.forEach(r => lines.push([
    r.MaLichKham, r.MaPhieu, r.MaChiTietPhieu, r.ma_mau || '', r.TenBenhNhan, r.TenDichVu,
    r.may_xet_nghiem || '', r.TenBacSi || '', r.BacSiDocPhim || '', r.mo_ta_cdha || '',
    r.nhan_xet_bs_cdha || r.KetQua || '', r.TrangThai
  ].map(csvEsc).join(',')));
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `So_Lich_Su_CDHA_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(a.href);
  toast(`Đã xuất ${rows.length} ca CĐHA (CSV)`, true);
}

async function openCdhaWalkinModal() {
  document.getElementById('cdhaWalkinModal')?.classList.remove('hidden');
  if (!window._cdWalkinMeta) {
    const res = await api('/can-lam-sang/cdha/danh-muc-tao-phieu');
    window._cdWalkinMeta = res?.data || { patients: [], services: [], doctors: [] };
  }
  const m = window._cdWalkinMeta;
  document.getElementById('cd_wk_patient').innerHTML = '<option value="">-- Chọn Bệnh nhân đăng ký CĐHA riêng --</option>' +
    (m.patients || []).map(p => `<option value="${p.MaBenhNhan}">#${p.MaBenhNhan} • ${escCd(p.TenBenhNhan)} ${p.SdtBenhNhan ? '(' + escCd(p.SdtBenhNhan) + ')' : ''}</option>`).join('');
  document.getElementById('cd_wk_doctor').innerHTML = '<option value="">-- Mặc định BS trực Khoa CĐHA --</option>' +
    (m.doctors || []).map(d => `<option value="${d.MaBacSi}">BS. ${escCd(d.TenBacSi)}${d.TenKhoa ? ' (' + escCd(d.TenKhoa) + ')' : ''}</option>`).join('');
  document.getElementById('cd_wk_services').innerHTML = (m.services || []).map(s => `
    <label class="flex items-start gap-2 p-2 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 cursor-pointer">
      <input type="checkbox" class="cd-wk-svc mt-0.5 accent-emerald-600" value="${s.MaDichVu}" data-gia="${Number(s.Gia || 0)}" onchange="updateCdhaWalkinTotal()">
      <div class="min-w-0 flex-1"><div class="font-bold text-slate-800">${escCd(s.TenDichVu)}</div><div class="text-[10px] text-slate-500">${Number(s.Gia || 0).toLocaleString('vi-VN')}đ</div></div>
    </label>`).join('');
  document.getElementById('cd_wk_note').value = '';
  document.getElementById('cd_wk_prio').value = 'thuong';
  updateCdhaWalkinTotal();
}
function closeCdhaWalkinModal() { document.getElementById('cdhaWalkinModal')?.classList.add('hidden'); }
function updateCdhaWalkinTotal() {
  let sum = 0;
  document.querySelectorAll('.cd-wk-svc:checked').forEach(cb => { sum += Number(cb.dataset.gia || 0); });
  setCdTxt('cd_wk_total', sum.toLocaleString('vi-VN'));
}
async function submitCdhaWalkin() {
  const bnId = +document.getElementById('cd_wk_patient')?.value;
  const svIds = Array.from(document.querySelectorAll('.cd-wk-svc:checked')).map(cb => +cb.value);
  if (!bnId) return toast('Vui lòng chọn Bệnh nhân đăng ký CĐHA riêng', false);
  if (!svIds.length) return toast('Vui lòng tick chọn ít nhất 1 kỹ thuật CĐHA', false);
  const res = await api('/can-lam-sang/cdha/tao-phieu-rieng', 'POST', {
    ma_benh_nhan: bnId,
    dich_vu_ids: svIds,
    muc_uu_tien: document.getElementById('cd_wk_prio')?.value || 'thuong',
    ma_bac_si_doc_phim: +document.getElementById('cd_wk_doctor')?.value || null,
    ghi_chu: document.getElementById('cd_wk_note')?.value.trim() || null,
  });
  toast(res.message || 'Đã tạo phiếu CĐHA riêng', !!res.success);
  if (res.success) {
    closeCdhaWalkinModal();
    await loadPendingCdha();
    navRoleSection('sec-cd-pending');
  }
}

async function loadMyCdhaSchedule() {
  if (typeof window.loadMyShiftSchedule === 'function') {
    await window.loadMyShiftSchedule({
      listElId: 'cdSchedList',
      statsElId: 'cdSchedStats',
      dateInputId: 'cd_sched_date',
      badgeElId: 'cd_btn_sched',
    });
    const mainBadge = document.getElementById('cd_btn_sched');
    const pendingBadge = document.getElementById('cd_btn_sched_pending');
    if (mainBadge && pendingBadge) pendingBadge.textContent = mainBadge.textContent;
  }
}

loadPendingCdha();
loadMyCdhaSchedule();
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) loadPendingCdha();
}, 15000);
</script>
@endsection
