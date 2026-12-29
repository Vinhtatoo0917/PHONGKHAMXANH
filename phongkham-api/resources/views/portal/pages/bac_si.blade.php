@extends('portal.layout')
@section('title', 'Bác sĩ - Bệnh viện MediCore')
@section('role_label', 'Bác sĩ Khám & Điều trị')
@section('page_title', 'Trang Bác sĩ: Khám bệnh · Kê đơn · Chỉ định CLS · Ký Hồ sơ · Nội trú · Cấp cứu')

@section('content')
<!-- TAB: DASHBOARD TỔNG QUAN -->
<section id="sec-dashboard" class="role-panel space-y-6">
  <div class="bg-gradient-to-r from-[#0F4C81] to-[#0D9488] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-xs uppercase tracking-wider text-white/75 font-semibold">Dashboard Bác sĩ</div>
      <h2 class="text-xl font-extrabold mt-0.5">Tổng quan công việc khám &amp; điều trị hôm nay</h2>
      <p class="text-xs text-white/85 mt-1">Theo dõi hàng đợi, cảnh báo Critical Value và truy cập nhanh các chức năng chuyên môn ở menu bên trái.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button onclick="callNext()" class="px-4 py-2 rounded-xl bg-white text-[#0F4C81] text-xs font-bold hover:bg-slate-100">Gọi số tiếp theo (Phát loa)</button>
      <button onclick="repeatLastVoice()" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold">Đọc lại loa</button>
      <button id="btnToggleTts" onclick="toggleTts()" class="px-3.5 py-2 rounded-xl bg-emerald-500/30 hover:bg-emerald-500/40 text-xs font-semibold">Loa: Đang BẬT</button>
      <button onclick="navRoleSection('sec-queue')" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold">Mở lịch khám</button>
    </div>
  </div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Lịch khám trong ngày</div><div id="bs_kpi_total" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Đang chờ khám</div><div id="bs_kpi_wait" class="text-2xl font-extrabold text-amber-600 mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Đang khám / Chờ CLS</div><div id="bs_kpi_active" class="text-2xl font-extrabold text-teal-600 mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Hoàn tất / Critical</div><div id="bs_kpi_done" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div></div>
  </div>

  <!-- Cảnh báo Critical Value -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5">
    <h2 class="font-bold text-base text-red-700 mb-3">Cảnh báo Giá trị nguy hiểm (Critical Value)</h2>
    <div id="alertsBox" class="space-y-2 text-sm">Đang tải...</div>
  </div>

  <!-- Kết quả CLS trả về Realtime -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-bold text-base text-[#0F4C81]">Kết quả Xét nghiệm &amp; CĐHA mới trả về</h2>
      <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>Realtime 5s
      </span>
    </div>
    <div id="clsRealtimeBox" class="space-y-2 text-sm">Đang theo dõi kết quả...</div>
  </div>
</section>

<!-- TAB: 1. LỊCH KHÁM & HÀNG ĐỢI HÔM NAY -->
<section id="sec-queue" class="role-panel hidden space-y-5 mb-6">
  <!-- A. THÔNG TIN CA TRỰC HÔM NAY (KHOA · KHU · PHÒNG · CA LÀM VIỆC) -->
  <div class="bg-gradient-to-r from-[#0F4C81] to-[#0D9488] rounded-2xl p-5 text-white shadow-sm space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <div class="text-[11px] uppercase tracking-wider text-white/80 font-bold">Lịch khám &amp; Phân công trực hôm nay</div>
        <h2 id="bsWorkHeaderTitle" class="text-xl font-extrabold mt-0.5">Đang tải thông tin phòng trực...</h2>
        <div id="bsWorkLocationMeta" class="flex flex-wrap items-center gap-2 mt-2 text-xs"></div>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <input type="date" id="filterDate" onchange="init()" class="px-3 py-2 rounded-xl border border-white/30 bg-white text-slate-800 font-semibold">
        <button onclick="callNext()" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold shadow-sm">Gọi số tiếp theo (Phát loa)</button>
        <button onclick="repeatLastVoice()" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold border border-white/25">Đọc lại loa</button>
      </div>
    </div>
    <div id="bsShiftCardsRow" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs"></div>
  </div>

  <!-- B. 2 THẺ TRỰC TIẾP: ĐANG KHÁM HIỆN TẠI & NGƯỜI TIẾP THEO -->
  <div id="bsLiveSpotlight" class="grid lg:grid-cols-2 gap-4">
    <div id="bsNowExaminingCard" class="rounded-2xl border-2 border-sky-300 bg-sky-50/60 p-4 text-xs">Đang tải...</div>
    <div id="bsNextUpCard" class="rounded-2xl border-2 border-amber-300 bg-amber-50/60 p-4 text-xs">Đang tải...</div>
  </div>

  <!-- C. 4 THẺ TIẾN ĐỘ KHÁM TRONG NGÀY -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-slate-500 uppercase">Tổng ca trong ngày</div>
      <div id="q_kpi_total" class="text-2xl font-black text-[#0F4C81] mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-sky-200 bg-sky-50/40 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-sky-700 uppercase">Đang khám / Chờ KQ CLS</div>
      <div id="q_kpi_active" class="text-2xl font-black text-sky-700 mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/40 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-amber-800 uppercase">Đang chờ khám (Đã / Chưa CI)</div>
      <div id="q_kpi_wait" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/40 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-emerald-700 uppercase">Đã khám xong hôm nay</div>
      <div id="q_kpi_done" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
    </div>
  </div>

  <!-- D. BỘ LỌC & DANH SÁCH LỊCH KHÁM PHÂN NHÓM CHI TIẾT -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
      <div>
        <h3 class="font-bold text-base text-[#0F4C81]">Danh sách chi tiết Bệnh nhân trong ngày</h3>
        <p class="text-xs text-slate-500 mt-0.5">Tự động tách rõ: <strong>Đang khám / Chờ KQ</strong> · <strong>Hàng đợi tiếp theo</strong> · <strong>Đã khám xong hôm nay</strong> (kèm chẩn đoán &amp; đơn thuốc).</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <input id="bs_queue_q" oninput="renderAppointments()" placeholder="Tìm tên BN, SĐT, SKB, STT..." class="px-3 py-1.5 rounded-xl border w-52">
        <select id="filterShift" onchange="renderAppointments()" class="px-3 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả ca khám</option>
        </select>
        <select id="filterStatus" onchange="renderAppointments()" class="px-3 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả trạng thái (Phân nhóm)</option>
          <option value="examining">Đang khám</option>
          <option value="cho_ket_qua_xn">Chờ kết quả CLS</option>
          <option value="confirmed">Đang chờ khám</option>
          <option value="completed">Đã khám xong hôm nay</option>
          <option value="no-show">Vắng mặt</option>
        </select>
      </div>
    </div>
    <div id="doctorQueueBox" class="space-y-5 text-xs">Đang tải...</div>
  </div>
</section>

<!-- TAB: KHÁM BỆNH · KÊ ĐƠN · CHỈ ĐỊNH CLS · KÝ HỒ SƠ -->
<section id="sec-exam" class="role-panel hidden space-y-5 mb-6">
  <!-- THANH ĐỊNH DANH BỆNH NHÂN CHUẨN AN TOÀN NGƯỜI BỆNH (CHỐNG CHỌN NHẦM) -->
  <div class="bg-white rounded-2xl border-2 border-[#0F4C81]/30 shadow-sm overflow-hidden">
    <div class="bg-gradient-to-r from-[#0F4C81] to-[#0D9488] px-5 py-3 text-white flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 rounded bg-white/20 text-[11px] font-bold uppercase">Hồ sơ đang khám</span>
        <h2 class="font-extrabold text-sm md:text-base">Khám bệnh · Kê đơn thuốc · Chỉ định Cận lâm sàng · Ký Hồ sơ</h2>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <select id="bs_patient_switcher" onchange="if(this.value) selectRecord(+this.value)" class="px-3 py-1.5 rounded-xl bg-white text-slate-800 font-bold max-w-[300px]">
          <option value="">-- Chọn nhanh Bệnh nhân hôm nay --</option>
        </select>
        <button type="button" onclick="viewFullRecord()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold border border-white/25">Xem toàn bộ hồ sơ</button>
        <button type="button" onclick="navRoleSection('sec-queue')" class="px-3 py-1.5 rounded-xl bg-white text-[#0F4C81] font-bold hover:bg-slate-100">← Lịch khám hôm nay</button>
      </div>
    </div>
    <input type="hidden" id="bs_lk" value="">
    <div id="selectedRecordBanner" class="p-4 text-xs bg-amber-50/60 text-amber-900">
      <div class="font-bold text-sm">⚠ Chưa chọn bệnh nhân để khám</div>
      <p class="mt-0.5 text-slate-600">Hãy chọn bệnh nhân từ dropdown <strong>"Chọn nhanh Bệnh nhân hôm nay"</strong> ở góc trên bên phải hoặc bấm <strong>Mở hồ sơ</strong> ở tab <strong>Lịch khám hôm nay</strong> để đảm bảo đúng người bệnh trước khi kê đơn / chỉ định CLS.</p>
    </div>
  </div>

  <div class="grid lg:grid-cols-3 gap-5 items-start">
    <!-- CỘT TRÁI (2/3): KHÁM LÂM SÀNG · CHẨN ĐOÁN · KÊ ĐƠN · KÝ HỒ SƠ -->
    <div id="recordSection" class="lg:col-span-2 space-y-5 text-sm">
      <!-- BƯỚC 1: KHÁM LÂM SÀNG & CHẨN ĐOÁN -->
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
          <div>
            <h3 class="font-extrabold text-sm text-[#0F4C81]">Bước 1. Khám lâm sàng &amp; Chẩn đoán (ICD-10)</h3>
            <p class="text-[11px] text-slate-500">Ghi nhận tình trạng thực thể, chẩn đoán xác định, mã bệnh ICD-10 và hướng xử trí.</p>
          </div>
          <span id="examPatientMiniTag" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">Chưa chọn BN</span>
        </div>

        <div class="grid md:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Nhóm bệnh lý (Danh mục bệnh viện) *</label>
            <select id="bs_benh" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
              <option value="">-- Chọn bệnh lý --</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Mã bệnh chính ICD-10 (Bắt buộc khi ký hồ sơ) *</label>
            <select id="bs_icd" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
              <option value="J00">J00 — Viêm mũi họng cấp (Cảm lạnh thông thường)</option>
              <option value="J02.9">J02.9 — Viêm họng cấp</option>
              <option value="J03.9">J03.9 — Viêm amidan cấp</option>
              <option value="J06.9">J06.9 — Nhiễm khuẩn đường hô hấp trên cấp</option>
              <option value="J18.9">J18.9 — Viêm phổi</option>
              <option value="J20.9">J20.9 — Viêm phế quản cấp</option>
              <option value="I10">I10 — Tăng huyết áp vô căn (nguyên phát)</option>
              <option value="E11">E11 — Đái tháo đường Type 2</option>
              <option value="E78.5">E78.5 — Rối loạn lipid máu</option>
              <option value="K21">K21 — Bệnh trào ngược dạ dày - thực quản (GERD)</option>
              <option value="K29">K29 — Viêm dạ dày và tá tràng</option>
              <option value="A09">A09 — Tiêu chảy và viêm dạ dày ruột</option>
              <option value="N39.0">N39.0 — Nhiễm khuẩn đường tiết niệu</option>
              <option value="M54.5">M54.5 — Đau thắt lưng</option>
              <option value="R50">R50 — Sốt không rõ nguyên nhân</option>
              <option value="R51">R51 — Đau đầu</option>
              <option value="L20">L20 — Viêm da cơ địa</option>
              <option value="Z00">Z00 — Khám sức khỏe tổng quát</option>
            </select>
          </div>
          <div id="bs_icd_phu_box" class="md:col-span-2 space-y-1.5">
            <label class="block font-semibold text-slate-700">Bệnh kèm theo (ICD-10 phụ — tùy chọn)</label>
            <div class="flex gap-2">
              <select id="bs_icd_phu_add" class="flex-1 px-3 py-1.5 rounded-xl border border-slate-300 bg-white"></select>
              <button id="btnAddIcdPhu" type="button" onclick="addSecondaryIcd()" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 font-semibold">+ Thêm bệnh kèm</button>
            </div>
            <div id="bs_icd_phu_tags" class="flex flex-wrap gap-1.5"></div>
          </div>
          <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Chẩn đoán lâm sàng chi tiết *</label>
            <input id="bs_chan_doan" placeholder="VD: Viêm họng cấp chưa biến chứng / Tăng huyết áp độ 2 đang kiểm soát..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
          </div>
          <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Tình trạng bệnh nhân &amp; Dặn dò bác sĩ</label>
            <textarea id="bs_tinh_trang" rows="2" placeholder="Tình trạng lúc khám (tỉnh táo, tiếp xúc tốt, họng sung huyết...) và lời dặn uống thuốc, nghỉ ngơi..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
          </div>
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Hướng điều trị *</label>
            <select id="bs_huong_dieu_tri" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
              <option value="Kê đơn thuốc">Kê đơn thuốc ngoại trú</option>
              <option value="Theo dõi ngoại trú">Theo dõi ngoại trú (chưa cần thuốc)</option>
              <option value="Chỉ định cận lâm sàng">Chờ kết quả Cận lâm sàng</option>
              <option value="Nhập viện điều trị">Chỉ định Nhập viện điều trị nội trú</option>
              <option value="Chuyển tuyến trên">Chuyển viện / Chuyển tuyến trên</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-700 mb-1">Ngày hẹn tái khám (tùy chọn)</label>
            <input id="bs_ngay_tai_kham" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
          </div>
        </div>
      </div>

      <!-- BƯỚC 2: KÊ ĐƠN THUỐC & KIỂM TRA AN TOÀN CDSS -->
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
          <div>
            <h3 class="font-extrabold text-sm text-[#0F4C81]">Bước 2. Kê đơn thuốc &amp; Cảnh báo tương tác (CDSS)</h3>
            <p class="text-[11px] text-slate-500">Chọn thuốc từ kho FEFO, ghi rõ số lượng &amp; liều dùng. Bấm Kiểm tra CDSS để soát tương tác thuốc và dị ứng.</p>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <select id="rxTemplateSelect" class="px-2 py-1.5 rounded-lg border bg-white max-w-[160px]">
              <option value="">-- Mẫu đơn thuốc --</option>
            </select>
            <button type="button" onclick="applyRxTemplate()" class="px-2.5 py-1.5 rounded-lg border bg-white hover:bg-slate-100 font-semibold">Áp dụng</button>
            <button type="button" onclick="saveRxTemplate()" class="px-2.5 py-1.5 rounded-lg border border-teal-300 bg-teal-50 text-teal-800 hover:bg-teal-100 font-semibold">Lưu mẫu</button>
            <button type="button" onclick="checkCdssSafety()" class="px-2.5 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 font-bold">Kiểm tra CDSS</button>
            <button type="button" onclick="addRxRow()" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold hover:opacity-95">+ Thêm thuốc</button>
          </div>
        </div>
        <div id="rxAllergyReminder" class="hidden rounded-xl border border-red-300 bg-red-50 px-3 py-2 text-xs text-red-800 font-bold"></div>
        <div id="rxRows" class="space-y-2 text-xs">
          <p class="text-slate-400">Chưa có thuốc nào trong đơn. Bấm "+ Thêm thuốc" để kê đơn.</p>
        </div>
        <div id="rxWarnings" class="hidden text-xs p-2.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-800"></div>

        <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
          <label for="bs_nguon_cap_thuoc" class="font-bold text-slate-700">Nguồn cấp thuốc (Phân luồng Nhà thuốc):</label>
          <select id="bs_nguon_cap_thuoc" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold text-slate-800">
            <option value="tu_tuc_benh_vien">Mua tự túc tại BV (Quầy Dịch vụ / Thanh toán App)</option>
            <option value="bhyt">Cấp theo BHYT (Quầy phát thuốc BHYT)</option>
            <option value="mua_ngoai">Mua ngoài (Chỉ xuất toa điện tử, không chờ kho BV)</option>
          </select>
        </div>

        <button id="btnSaveExam" onclick="saveExamInfo()" class="w-full py-3 rounded-xl bg-teal-600 text-white font-bold text-sm hover:bg-teal-700 shadow-sm disabled:opacity-40">
          Lưu Kết luận Khám &amp; Đơn thuốc
        </button>
      </div>

      <!-- LỊCH SỬ LÂM SÀNG CỦA BỆNH NHÂN -->
      <div id="patientClinicalHistoryBox" class="border border-sky-200 rounded-2xl p-4 bg-sky-50/40 space-y-2 text-xs hidden">
        <div class="font-bold text-[#0F4C81] text-sm">Lịch sử đơn thuốc &amp; Diễn biến CLS các lần khám trước</div>
        <div id="patientClinicalHistoryContent" class="space-y-2"></div>
      </div>

      <!-- BƯỚC 3: KÝ SỐ HỒ SƠ BỆNH ÁN & IN ẤN -->
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="border-b border-slate-100 pb-2">
          <h3 class="font-extrabold text-sm text-[#0F4C81]">Bước 3. Khóa, Ký số Hồ sơ bệnh án &amp; In phiếu giao bệnh nhân</h3>
        </div>
        <div id="emrStatusBadge" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-600 font-semibold">
          Trạng thái hồ sơ: Chưa chọn lượt khám
        </div>
        <div class="flex flex-wrap gap-2">
          <button id="btnLockHs" onclick="lockHs()" class="flex-1 min-w-[120px] py-2 rounded-xl border border-slate-300 font-bold hover:bg-slate-50 disabled:opacity-40">Bước A: Khóa rà soát</button>
          <button id="btnUnlockHs" onclick="unlockHs()" class="py-2 px-3 rounded-xl border border-slate-300 text-slate-600 font-semibold hover:bg-slate-50 disabled:opacity-40">Mở khóa</button>
          <button id="btnSignHs" onclick="signHs()" class="flex-1 min-w-[140px] py-2 rounded-xl bg-[#0F4C81] text-white font-bold hover:opacity-95 disabled:opacity-40">Bước B: Ký &amp; Niêm phong</button>
        </div>
        <div class="flex flex-wrap gap-2 pt-1">
          <button id="btnPrintRxPdf" onclick="printRxPdf()" class="px-4 py-2 rounded-xl bg-teal-600 text-white font-bold hover:bg-teal-700">In Đơn thuốc PDF</button>
          <button id="btnPrintSickLeavePdf" onclick="printSickLeavePdf()" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700">In Giấy nghỉ ốm</button>
          <button id="btnPrintEmrPdf" onclick="printEmrPdf()" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">In Hồ sơ bệnh án PDF</button>
        </div>
        <div class="pt-2 border-t border-slate-100">
          <label class="block font-semibold text-slate-600 mb-1">Ghi chú bổ sung (Addendum) sau khi đã ký niêm phong</label>
          <div class="flex gap-2">
            <input id="bs_note" placeholder="Nội dung bổ sung / đính chính y khoa..." class="flex-1 px-3 py-2 rounded-xl border border-slate-300">
            <button id="btnAddAddendum" onclick="addAddendum()" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold disabled:opacity-40">Lưu bổ sung</button>
          </div>
        </div>

        <!-- CHUYỂN KHOA / CHUYỂN VIỆN (GỌN TRONG DETAILS) -->
        <details class="border border-amber-200 rounded-xl p-3 bg-amber-50/40">
          <summary class="cursor-pointer font-bold text-amber-900">+ Chuyển khoa nội bộ / Chuyển viện tuyến trên (Thực hiện trước khi Ký hồ sơ)</summary>
          <div class="mt-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <label class="font-semibold text-amber-900">Loại chuyển</label>
              <select id="ck_loai" onchange="toggleTransferFields()" class="px-2.5 py-1.5 rounded-lg border bg-white font-semibold">
                <option value="chuyen_khoa">Chuyển khoa nội bộ</option>
                <option value="chuyen_vien">Chuyển viện / Chuyển tuyến</option>
              </select>
            </div>
            <div id="ck_khoa_wrap">
              <select id="ck_den_khoa" class="w-full px-3 py-2 rounded-xl border bg-white">
                <option value="">-- Chọn Khoa chuyển đến --</option>
              </select>
            </div>
            <div id="ck_bv_wrap" class="hidden space-y-2">
              <select id="ck_bv_ten" class="w-full px-3 py-2 rounded-xl border bg-white">
                <option value="">-- Chọn Bệnh viện chuyển đến * --</option>
                <option value="Bệnh viện Chợ Rẫy TP.HCM">Bệnh viện Chợ Rẫy TP.HCM</option>
                <option value="Bệnh viện Đại học Y Dược TP.HCM">Bệnh viện Đại học Y Dược TP.HCM</option>
                <option value="Bệnh viện Nhân dân 115">Bệnh viện Nhân dân 115</option>
                <option value="Bệnh viện Từ Dũ">Bệnh viện Từ Dũ</option>
                <option value="Bệnh viện Nhi Đồng 1">Bệnh viện Nhi Đồng 1</option>
                <option value="Bệnh viện Ung Bướu TP.HCM">Bệnh viện Ung Bướu TP.HCM</option>
                <option value="Bệnh viện Đa khoa tỉnh Bình Dương">Bệnh viện Đa khoa tỉnh Bình Dương</option>
              </select>
              <div class="grid grid-cols-2 gap-2">
                <select id="ck_khoa_ngoai" class="px-3 py-2 rounded-xl border bg-white">
                  <option value="">-- Chọn Khoa tiếp nhận --</option>
                  <option value="Cấp cứu">Khoa Cấp cứu</option>
                  <option value="Tim mạch can thiệp">Khoa Tim mạch can thiệp</option>
                  <option value="Hồi sức tích cực (ICU)">Khoa Hồi sức tích cực (ICU)</option>
                  <option value="Nội tổng hợp">Khoa Nội tổng hợp</option>
                  <option value="Ngoại tổng hợp">Khoa Ngoại tổng hợp</option>
                  <option value="Thần kinh">Khoa Thần kinh</option>
                  <option value="Sản - Phụ khoa">Khoa Sản - Phụ khoa</option>
                  <option value="Nhi">Khoa Nhi</option>
                </select>
                <select id="ck_phuong_tien" class="px-3 py-2 rounded-xl border bg-white">
                  <option value="tu_tuc">Tự túc di chuyển</option>
                  <option value="xe_cap_cuu">Xe cấp cứu bệnh viện</option>
                  <option value="xe_cap_cuu_co_nvyt">Xe cấp cứu có BS/ĐD hộ tống</option>
                </select>
              </div>
            </div>
            <input id="ck_reason" placeholder="Lý do chuyển khoa / chuyển viện *..." class="w-full px-3 py-2 rounded-xl border bg-white">
            <input id="ck_tom_tat" placeholder="Tóm tắt dấu hiệu lâm sàng, thuốc đã dùng (tùy chọn)..." class="w-full px-3 py-2 rounded-xl border bg-white">
            <div class="flex flex-wrap gap-2">
              <button id="btnTransferDept" onclick="transferDept()" class="px-3.5 py-2 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700 disabled:opacity-40">Xác nhận Chuyển</button>
              <button onclick="printTransferPdf()" class="px-3.5 py-2 rounded-xl border border-amber-400 text-amber-900 bg-white font-bold hover:bg-amber-50">In Giấy chuyển tuyến PDF</button>
            </div>
          </div>
        </details>
      </div>
    </div>

    <!-- CỘT PHẢI (1/3): CHỈ ĐỊNH CẬN LÂM SÀNG (XN / CĐHA) & KẾT QUẢ REALTIME -->
    <div class="bg-white rounded-2xl border-2 border-indigo-200/80 p-5 space-y-3 text-xs sticky top-16">
      <div class="border-b border-indigo-100 pb-2.5">
        <h3 class="font-extrabold text-sm text-[#0F4C81]">Chỉ định Xét nghiệm &amp; CĐHA (CLS)</h3>
        <div id="clsTargetPatientBadge" class="mt-1 px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-semibold">
          Chưa chọn bệnh nhân — chọn bệnh nhân phía trên trước khi chỉ định.
        </div>
      </div>
      <div id="clsLockedBanner" class="hidden px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold text-xs">
        🔒 Hồ sơ khám đã được ký &amp; niêm phong (RULE-08) — đã khóa hoàn toàn chức năng tạo chỉ định XN / CĐHA cho ca khám này.
      </div>
      <div id="clsOrderFormWrap" class="space-y-3">
      <div class="grid grid-cols-2 gap-2.5">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Bác sĩ / KTV thực hiện</label>
          <select id="cls_doctor" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="">-- Chọn bệnh nhân trước --</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Mức độ ưu tiên</label>
          <select id="cls_priority" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="thuong">Thường</option>
            <option value="khan">Khẩn</option>
            <option value="stat">Cấp cứu (STAT)</option>
          </select>
        </div>
      </div>
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-1.5">
          <label class="font-semibold text-slate-700">Chọn dịch vụ XN / CĐHA</label>
          <div class="flex items-center gap-1">
            <select id="clsTemplateSelect" class="px-2 py-1 rounded-lg border bg-white max-w-[130px]">
              <option value="">-- Mẫu CLS --</option>
            </select>
            <button id="btnApplyClsTpl" type="button" onclick="applyClsTemplate()" class="px-2 py-1 rounded-lg border bg-white hover:bg-slate-100 text-[11px] font-semibold">Áp dụng</button>
            <button id="btnSaveClsTpl" type="button" onclick="saveClsTemplate()" class="px-2 py-1 rounded-lg border border-sky-300 bg-sky-50 text-sky-800 hover:bg-sky-100 text-[11px] font-semibold">Lưu mẫu</button>
          </div>
        </div>
        <input id="cls_service_search" oninput="filterClsServices()" placeholder="Tìm nhanh: Công thức máu, Sinh hóa, Siêu âm, X-Quang..." class="w-full px-3 py-1.5 rounded-xl border border-slate-300 bg-white">
        <div id="clsServicesBox" class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50">Đang tải...</div>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Ghi chú / Yêu cầu lâm sàng cho phòng Lab/CĐHA</label>
        <input id="cls_note" placeholder="VD: Nghi sốt xuất huyết, kiểm tra tiểu cầu & men gan..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
      </div>
      <button id="btnCreateLabOrder" onclick="createLabOrder()" class="w-full py-2.5 rounded-xl bg-[#0F4C81] text-white font-bold text-xs hover:opacity-95 shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">Tạo phiếu chỉ định XN / CĐHA</button>
      </div>
      <div id="patientClsResults" class="space-y-2 pt-2 border-t border-slate-100">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-500">
          <div class="font-bold text-slate-700 mb-0.5">Kết quả XN &amp; CĐHA (Realtime 5s)</div>
          Chưa chọn ca khám. Chọn bệnh nhân để xem trạng thái kết quả XN/CĐHA.
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TAB: NỘI TRÚ & CẤP CỨU (FULL-WIDTH 2 TAB ĐẦY ĐỦ TRƯỜNG) -->
<section id="sec-inpatient" class="role-panel hidden space-y-4 mb-6">
  <!-- Thanh chuyển nhanh giữa Nội trú & Khoa Cấp cứu -->
  <div class="bg-white rounded-2xl border border-slate-200 p-2.5 flex flex-wrap items-center justify-between gap-2 shadow-xs">
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" id="bsTabInpBtn" onclick="switchInpatientErTab('inpatient')" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold text-xs flex items-center gap-2">
        <span>6. Quản lý Bệnh nhân Nội trú</span>
        <span id="bsTabInpCount" class="px-2 py-0.5 rounded-full bg-white/20 text-[11px]">0</span>
      </button>
      <button type="button" id="bsTabErBtn" onclick="switchInpatientErTab('emergency')" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-bold text-xs flex items-center gap-2">
        <span>7. Khoa Cấp cứu (Triage · Xử trí · Chuyển viện)</span>
        <span id="bsTabErCount" class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[11px]">0</span>
      </button>
    </div>
    <button type="button" onclick="init()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Làm mới dữ liệu</button>
  </div>

  <!-- PANE 1: QUẢN LÝ BỆNH NHÂN NỘI TRÚ -->
  <div id="bsPaneInpatient" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <div>
        <h2 class="font-bold text-base text-[#0F4C81]">6. Quản lý Bệnh nhân Nội trú (Theo dõi · Y lệnh · Chuyển giường · Xuất viện)</h2>
        <p class="text-xs text-slate-500 mt-0.5">Hiển thị đầy đủ Tầng, Khu, Khoa, Phòng/Giường, BHYT, Sổ khám, ICD-10 và liên kết trực tiếp Hồ sơ 360°.</p>
      </div>
    </div>

    <!-- 4 thẻ KPI Nội trú -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3">
        <div class="text-[11px] font-semibold text-sky-800 uppercase">Đang điều trị nội trú</div>
        <div id="bs_inp_kpi_active" class="text-2xl font-black text-[#0F4C81] mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
        <div class="text-[11px] font-semibold text-emerald-800 uppercase">Giường trống sẵn sàng</div>
        <div id="bs_inp_kpi_free" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-3">
        <div class="text-[11px] font-semibold text-purple-800 uppercase">Giường ICU / VIP trống</div>
        <div id="bs_inp_kpi_icu" class="text-2xl font-black text-purple-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
        <div class="text-[11px] font-semibold text-amber-800 uppercase">Giường chờ vệ sinh</div>
        <div id="bs_inp_kpi_clean" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
      </div>
    </div>

    <!-- Form Cho Bệnh nhân Nhập viện (xếp gọn, đủ trường) -->
    <details class="rounded-2xl border border-sky-200 bg-sky-50/40 p-4">
      <summary class="cursor-pointer font-bold text-sm text-[#0F4C81]">+ Chỉ định Nhập viện &amp; Phân giường mới cho bệnh nhân khám hôm nay</summary>
      <div class="mt-3 grid md:grid-cols-2 gap-3 text-xs">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Chọn bệnh nhân từ danh sách khám hôm nay *</label>
          <select id="nt_lk_select" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="">-- Chọn bệnh nhân --</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Chọn Phòng &amp; Giường còn trống (Tầng · Khoa · Giá) *</label>
          <select id="nt_bed" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="">-- Chọn giường trống --</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Nguồn nhập viện</label>
          <select id="nt_source" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="ngoai_tru">Từ phòng khám ngoại trú</option>
            <option value="cap_cuu">Cấp cứu / Đột xuất</option>
            <option value="chuyen_vien">Chuyển viện từ tuyến dưới</option>
            <option value="ke_hoach">Nhập viện theo kế hoạch</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Mã bệnh chính ICD-10 (tùy chọn)</label>
          <input id="nt_icd10" placeholder="VD: J18.9, A97, I10..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
        </div>
        <div class="md:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">Lý do nhập viện / Chẩn đoán ban đầu *</label>
          <input id="nt_reason" placeholder="Ví dụ: Sốt cao liên tục, nghi sốt xuất huyết, cần theo dõi truyền dịch nội trú..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
        </div>
        <div class="md:col-span-2 flex justify-end">
          <button type="button" onclick="admitPatient()" class="px-6 py-2.5 rounded-xl bg-[#0F4C81] text-white font-bold hover:opacity-95 shadow-sm">
            Xác nhận cho Nhập viện &amp; Phân giường
          </button>
        </div>
      </div>
    </details>

    <!-- Bộ lọc & Danh sách Bệnh nhân đang nằm viện -->
    <div class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-sm text-slate-800">Danh sách bệnh nhân đang điều trị nội trú (<span id="bsInpListCount">0</span> ca)</div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <input id="bs_inp_q" oninput="renderInpatientList()" placeholder="Tìm tên BN, SĐT, SKB, Phòng, Giường, ICD-10..." class="px-3 py-1.5 rounded-xl border w-60">
          <select id="bs_inp_dept" onchange="renderInpatientList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="">Tất cả Khoa</option>
          </select>
          <select id="bs_inp_source" onchange="renderInpatientList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="">Tất cả nguồn</option>
            <option value="cap_cuu">Cấp cứu / Đột xuất</option>
            <option value="ngoai_tru">Ngoại trú</option>
            <option value="chuyen_vien">Chuyển viện</option>
            <option value="ke_hoach">Kế hoạch</option>
          </select>
        </div>
      </div>
      <div id="inpatientBox" class="space-y-3 text-xs">Đang tải...</div>
    </div>
  </div>

  <!-- PANE 2: KHOA CẤP CỨU -->
  <div id="bsPaneEmergency" class="hidden bg-white rounded-2xl border-2 border-rose-200 p-5 space-y-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rose-100 pb-3">
      <div>
        <h2 class="font-bold text-lg text-rose-700">7. Khoa Cấp cứu (Phân loại · Theo dõi · Xử trí &amp; Kết thúc ca)</h2>
        <p class="text-xs text-slate-600 mt-0.5">Đồng bộ trực tiếp từ Lễ tân tiếp nhận &amp; Y tá cập nhật sinh hiệu. Ca Đỏ nguy kịch tự động xếp trên cùng.</p>
      </div>
      <button onclick="init()" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-100">Làm mới</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="rounded-xl border border-red-200 bg-red-50/70 p-3">
        <div class="text-[11px] font-semibold text-red-700 uppercase">Đỏ — Nguy kịch</div>
        <div id="bs_er_red" class="text-2xl font-black text-red-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
        <div class="text-[11px] font-semibold text-amber-800 uppercase">Vàng — Khẩn cấp</div>
        <div id="bs_er_yellow" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3">
        <div class="text-[11px] font-semibold text-sky-800 uppercase">Đang cấp cứu</div>
        <div id="bs_er_active" class="text-2xl font-black text-sky-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
        <div class="text-[11px] font-semibold text-emerald-800 uppercase">Đã kết thúc xử trí</div>
        <div id="bs_er_done" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
      </div>
    </div>

    <div class="space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-base text-slate-800">Danh sách ca cấp cứu cần Bác sĩ xử trí</div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <select id="bs_er_triage" onchange="renderDoctorEmergencyList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="all">Tất cả màu Triage</option>
            <option value="do">Đỏ - Nguy kịch</option>
            <option value="vang">Vàng - Khẩn cấp</option>
            <option value="xanh">Xanh - Ổn định</option>
            <option value="den">Đen - Ngưng tuần hoàn</option>
          </select>
          <select id="bs_er_status" onchange="renderDoctorEmergencyList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="dang_cap_cuu">Đang cấp cứu</option>
            <option value="all">Tất cả trạng thái</option>
          </select>
          <input id="bs_er_q" oninput="renderDoctorEmergencyList()" placeholder="Tìm tên BN, mã CC, giường..." class="px-3 py-1.5 rounded-xl border w-48">
        </div>
      </div>
      <div id="emergencyBox" class="space-y-3 max-h-[560px] overflow-y-auto">Đang tải...</div>
    </div>

    <details class="border border-rose-200 rounded-2xl p-3.5 bg-rose-50/40">
      <summary class="cursor-pointer font-bold text-sm text-rose-800">+ Tiếp nhận nhanh ca cấp cứu mới ngay tại phòng Bác sĩ</summary>
      <div class="mt-3 space-y-3">
        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mức độ nguy kịch (Triage)</label>
            <select id="cc_triage" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold">
              <option value="do">Đỏ — Nguy kịch (Xử trí ngay)</option>
              <option value="vang">Vàng — Khẩn cấp</option>
              <option value="xanh">Xanh — Ít khẩn / Nhẹ</option>
              <option value="den">Đen — Ngưng tim / Tử vong</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mã bệnh nhân (nếu có)</label>
            <input id="cc_bn" type="number" placeholder="Để trống nếu chưa rõ danh tính" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
          </div>
        </div>
        <div class="grid grid-cols-3 gap-2">
          <input id="cc_mach" type="number" placeholder="Mạch (l/p)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
          <input id="cc_ha_thu" type="number" placeholder="HA tâm thu (mmHg)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
          <input id="cc_spo2" type="number" placeholder="SpO2 (%)" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        </div>
        <input id="cc_mota" placeholder="Triệu chứng / Tình trạng lúc vào..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        <input id="cc_xutri" placeholder="Xử trí cấp cứu ban đầu..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        <button onclick="intakeEmergency()" class="w-full py-2.5 rounded-xl bg-rose-600 text-white font-bold text-xs hover:bg-rose-700 shadow-sm">Tiếp nhận Ca cấp cứu ngay</button>
      </div>
    </details>
  </div>
</section>

<!-- TAB: TÌM KIẾM BỆNH NHÂN (TRA CỨU ĐA TIÊU CHÍ & HỒ SƠ 360°) -->
<section id="sec-patients" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-bold text-base text-[#0F4C81]">Tra cứu Bệnh nhân &amp; Hồ sơ Y khoa 360°</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tìm chính xác theo Họ tên, SĐT, CCCD, Thẻ BHYT, Mã Sổ khám (SKB-...), Địa chỉ, Người liên hệ khẩn hoặc lọc theo nhóm đối tượng.</p>
    </div>
    <span id="bs_pt_count_badge" class="px-3 py-1 rounded-full bg-sky-50 text-[#0F4C81] border border-sky-200 text-xs font-bold">Đang tải...</span>
  </div>

  <!-- Thanh tìm kiếm & Bộ lọc nâng cao -->
  <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5 text-xs">
    <div class="flex flex-wrap gap-2">
      <input id="bs_patient_q" onkeydown="if(event.key==='Enter')searchDocPatients()" placeholder="Nhập Tên, SĐT, CCCD, Số thẻ BHYT, Mã Sổ khám (SKB-...), Mã BN, Địa chỉ hoặc Người liên hệ khẩn..." class="flex-1 min-w-[260px] px-3.5 py-2 rounded-xl border border-slate-300 bg-white">
      <button type="button" onclick="searchDocPatients()" class="px-5 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Tìm kiếm</button>
      <button type="button" onclick="resetDocPatientFilters()" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold">Xóa lọc</button>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <select id="bs_pt_gender" onchange="searchDocPatients()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
        <option value="">Tất cả giới tính</option>
        <option value="Nam">Nam</option>
        <option value="Nữ">Nữ</option>
        <option value="Khác">Khác</option>
      </select>
      <select id="bs_pt_bhyt" onchange="searchDocPatients()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
        <option value="">Tất cả đối tượng</option>
        <option value="1">Có thẻ BHYT</option>
        <option value="0">Khám dịch vụ (Không BHYT)</option>
      </select>
      <select id="bs_pt_blood" onchange="searchDocPatients()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
        <option value="">Tất cả nhóm máu</option>
        <option value="A+">Nhóm máu A+</option>
        <option value="A-">Nhóm máu A-</option>
        <option value="B+">Nhóm máu B+</option>
        <option value="B-">Nhóm máu B-</option>
        <option value="AB+">Nhóm máu AB+</option>
        <option value="AB-">Nhóm máu AB-</option>
        <option value="O+">Nhóm máu O+</option>
        <option value="O-">Nhóm máu O-</option>
      </select>
      <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-red-200 bg-red-50/70 text-red-800 font-semibold cursor-pointer">
        <input id="bs_pt_allergy" type="checkbox" onchange="searchDocPatients()" class="rounded">
        <span>Có tiền sử dị ứng</span>
      </label>
      <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-sky-200 bg-sky-50/70 text-sky-900 font-semibold cursor-pointer">
        <input id="bs_pt_inpatient" type="checkbox" onchange="searchDocPatients()" class="rounded">
        <span>Đang nằm nội trú</span>
      </label>
    </div>
  </div>

  <div id="docPatientsBox" class="space-y-3 text-xs">Đang tải...</div>
</section>

<!-- Modal Hồ sơ 360° Bệnh nhân (Tổng hợp Khám · Đơn thuốc · CLS · Nội trú · Cấp cứu · Chuyển tuyến) -->
<div id="patient360Modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden text-xs">
    <div class="bg-gradient-to-r from-[#0F4C81] to-[#0D9488] px-5 py-3.5 text-white flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] uppercase tracking-wider text-white/80 font-bold">Hồ sơ Y khoa Tổng hợp 360°</div>
        <h3 id="p360Title" class="font-extrabold text-base mt-0.5">Đang tải...</h3>
      </div>
      <button onclick="document.getElementById('patient360Modal').classList.add('hidden')" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold">Đóng</button>
    </div>
    <div id="p360HeaderCard" class="p-4 bg-slate-50 border-b border-slate-200"></div>
    <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap gap-1.5 bg-white">
      <button type="button" data-p360tab="visits" onclick="switchP360Tab('visits')" class="p360-tab px-3 py-2 rounded-t-xl font-bold bg-[#0F4C81] text-white">Khám &amp; Đơn thuốc</button>
      <button type="button" data-p360tab="cls" onclick="switchP360Tab('cls')" class="p360-tab px-3 py-2 rounded-t-xl font-semibold text-slate-600 hover:bg-slate-100">Kết quả CLS (XN/CĐHA)</button>
      <button type="button" data-p360tab="inpatient" onclick="switchP360Tab('inpatient')" class="p360-tab px-3 py-2 rounded-t-xl font-semibold text-slate-600 hover:bg-slate-100">Nội trú</button>
      <button type="button" data-p360tab="emergency" onclick="switchP360Tab('emergency')" class="p360-tab px-3 py-2 rounded-t-xl font-semibold text-slate-600 hover:bg-slate-100">Cấp cứu</button>
      <button type="button" data-p360tab="transfer" onclick="switchP360Tab('transfer')" class="p360-tab px-3 py-2 rounded-t-xl font-semibold text-slate-600 hover:bg-slate-100">Chuyển tuyến</button>
    </div>
    <div id="p360Body" class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-white">Đang tải...</div>
  </div>
</div>

<!-- TAB: SỔ KHÁM BỆNH ĐIỆN TỬ (ĐẦY ĐỦ TRƯỜNG · TÌM NHANH · IN SỔ) -->
<section id="sec-book" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-bold text-base text-[#0F4C81]">Sổ khám bệnh điện tử &amp; Lịch sử điều trị</h2>
      <p class="text-xs text-slate-500 mt-0.5">Tra cứu nhanh bệnh nhân, cập nhật đủ 6 trường nền y khoa (nhóm máu, dị ứng, bệnh nền, liên hệ khẩn, ghi chú), xem chi tiết khám/đơn thuốc/CLS và in Sổ.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
      <span id="skb_code" class="px-3 py-1 rounded-full bg-sky-50 text-[#0F4C81] font-extrabold border border-sky-200">Chưa chọn BN</span>
      <button type="button" id="btnSkb360" onclick="if(window._currentBookPatientId) openPatient360(window._currentBookPatientId)" class="hidden px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Hồ sơ 360°</button>
      <button type="button" id="btnSkbPrint" onclick="printDoctorMedicalBook()" class="hidden px-3 py-1.5 rounded-xl bg-[#0F4C81] hover:opacity-95 text-white font-bold">In Sổ khám bệnh (A4)</button>
    </div>
  </div>

  <!-- Thanh tìm nhanh bệnh nhân ngay trong Sổ khám bệnh -->
  <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3 space-y-2 text-xs">
    <div class="flex flex-wrap gap-2">
      <input id="skb_search_q" onkeydown="if(event.key==='Enter') searchBookPatients()" placeholder="Tìm nhanh bệnh nhân để mở Sổ: Tên, SĐT, CCCD, BHYT, Mã Sổ (SKB-...) hoặc Mã BN..." class="flex-1 min-w-[240px] px-3 py-2 rounded-xl border border-slate-300 bg-white">
      <button type="button" onclick="searchBookPatients()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Tìm bệnh nhân</button>
    </div>
    <div id="skb_search_results" class="hidden max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white divide-y divide-slate-100"></div>
  </div>

  <!-- Bìa Sổ khám bệnh & Thông tin hành chính đầy đủ -->
  <div id="skb_patient_info" class="p-4 rounded-2xl bg-sky-50/50 border border-sky-200 text-xs text-slate-600">
    Tìm bệnh nhân ở ô trên hoặc bấm <strong>Sổ khám</strong> từ tab <strong>Tìm kiếm Bệnh nhân</strong> để xem &amp; cập nhật Sổ khám bệnh.
  </div>

  <!-- Form cập nhật ĐẦY ĐỦ 6 trường nền của Sổ khám bệnh -->
  <div id="skb_edit_box" class="hidden space-y-3 text-xs border border-slate-200 rounded-2xl p-4 bg-white">
    <div class="font-bold text-sm text-[#0F4C81] border-b border-slate-100 pb-2">Cập nhật thông tin nền Y khoa &amp; Liên hệ khẩn cấp của Sổ khám bệnh</div>
    <div class="grid md:grid-cols-3 gap-3">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">Nhóm máu</label>
        <select id="skb_blood" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
          <option value="">-- Chưa xác định --</option>
          <option value="A+">A+</option>
          <option value="A-">A-</option>
          <option value="B+">B+</option>
          <option value="B-">B-</option>
          <option value="AB+">AB+</option>
          <option value="AB-">AB-</option>
          <option value="O+">O+</option>
          <option value="O-">O-</option>
        </select>
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">Người liên hệ khẩn cấp</label>
        <input id="skb_contact_name" placeholder="Họ tên người thân..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">SĐT liên hệ khẩn cấp</label>
        <input id="skb_contact_phone" placeholder="Số điện thoại người thân..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
      </div>
      <div class="md:col-span-3">
        <label class="block font-semibold text-red-700 mb-1">Tiền sử dị ứng (Thuốc, thức ăn, hóa chất...)</label>
        <input id="skb_allergy" placeholder="VD: Không / Dị ứng Penicillin, Hải sản..." class="w-full px-3 py-2 rounded-xl border border-red-200 bg-red-50/30">
      </div>
      <div class="md:col-span-3">
        <label class="block font-semibold text-slate-700 mb-1">Tiền sử bệnh lý / Bệnh nền mãn tính</label>
        <textarea id="skb_history" rows="2" placeholder="VD: Tăng huyết áp độ 2 từ 2021, Đái tháo đường Type 2..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
      </div>
      <div class="md:col-span-3">
        <label class="block font-semibold text-slate-700 mb-1">Ghi chú y khoa của bác sĩ</label>
        <textarea id="skb_note" rows="2" placeholder="Lưu ý đặc biệt khi điều trị, tiền sử phẫu thuật..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
      </div>
    </div>
    <div class="flex justify-end">
      <button type="button" onclick="saveMedicalBook()" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold shadow-sm">Lưu cập nhật Sổ khám bệnh</button>
    </div>
  </div>

  <!-- Lịch sử Khám · Đơn thuốc · Kết quả CLS -->
  <div id="skb_visits_wrap" class="hidden space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="font-bold text-sm text-[#0F4C81]">Lịch sử Khám bệnh, Đơn thuốc &amp; Cận lâm sàng (<span id="skb_visits_count">0</span> lượt)</h3>
      <input id="skb_visit_q" oninput="renderMedicalBookVisits()" placeholder="Lọc trong sổ: chẩn đoán, ICD-10, thuốc, BS..." class="px-3 py-1.5 rounded-xl border text-xs w-64">
    </div>
    <div id="skb_visits" class="space-y-2.5 text-xs"></div>
  </div>
</section>

<section id="sec-duty" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="text-base font-extrabold text-[#0F4C81]">Lịch trực 24/7 · Kíp trực Hội chẩn &amp; Phân chia ca Khoa</h2>
      <p class="text-xs text-slate-500 mt-0.5">Xem ca trực cá nhân, xác nhận nhận ca, tra cứu kíp trực toàn viện để gọi hội chẩn. Trưởng khoa có quyền chia ca trực đều cho bác sĩ trong khoa.</p>
    </div>
    <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 text-xs gap-0.5">
      <button type="button" id="dutyModeMine" onclick="setDutyViewMode('mine')" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">Ca trực của tôi</button>
      <button type="button" id="dutyModeDept" onclick="setDutyViewMode('dept')" class="px-3 py-1.5 rounded-lg text-slate-700 font-semibold hover:bg-white">Kíp trực Khoa tôi</button>
      <button type="button" id="dutyModeAll" onclick="setDutyViewMode('all')" class="px-3 py-1.5 rounded-lg text-slate-700 font-semibold hover:bg-white">Toàn kíp trực 24/7</button>
    </div>
  </div>

  <!-- Giải thích rõ Quy chế & Khung giờ trực 24/7 -->
  <div class="rounded-2xl border border-sky-200 bg-sky-50/50 p-3.5 text-xs space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="font-bold text-[#0F4C81]">Quy chế &amp; Khung giờ trực 24/7 của Bệnh viện</div>
      <span class="px-2 py-0.5 rounded-full bg-white border border-sky-200 text-[11px] font-semibold text-sky-800">Phủ trực liên tục 24/24 • Mỗi khoa 1 Trưởng khoa điều phối</span>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px]">
      <div class="p-2 rounded-lg bg-white border border-sky-100"><strong class="text-slate-800">Ca Sáng (07:00 – 11:30):</strong><div class="text-slate-500">Khám ngoại trú, giao ban &amp; đi buồng nội trú buổi sáng.</div></div>
      <div class="p-2 rounded-lg bg-white border border-sky-100"><strong class="text-slate-800">Ca Chiều (13:00 – 17:30):</strong><div class="text-slate-500">Khám ngoại trú, xử lý CLS &amp; thủ thuật buổi chiều.</div></div>
      <div class="p-2 rounded-lg bg-white border border-sky-100"><strong class="text-slate-800">Ca Tối (18:00 – 21:00):</strong><div class="text-slate-500">Trực ngoài giờ, theo dõi bệnh nhân nặng &amp; nhận nhập viện.</div></div>
      <div class="p-2 rounded-lg bg-white border border-sky-100"><strong class="text-slate-800">Ca Đêm (21:00 – 07:00):</strong><div class="text-slate-500">Trực xuyên đêm 24/7, xử trí cấp cứu &amp; bàn giao ca sáng.</div></div>
    </div>
    <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-4 gap-y-1">
      <span>• <strong>Phân loại phụ cấp:</strong> Trực thường (Thứ 2–6), Trực cuối tuần (Thứ 7–CN), Trực ngày lễ.</span>
      <span>• <strong>Nguyên tắc chia đều:</strong> Trưởng khoa chia luân phiên cân bằng số ca trong tháng, tự động né ngày nghỉ phép đã duyệt.</span>
      <span>• <strong>Xác nhận ca:</strong> Bác sĩ bấm <em>Xác nhận nhận ca</em> để hoàn tất cam kết trực; cần đổi ca hãy tạo đơn ở mục <em>Nghỉ phép &amp; Đổi ca</em>.</span>
    </div>
  </div>

  <!-- Lối tắt dành cho Trưởng khoa sang Tab 6 Quản lý Khoa -->
  <div id="chiefDutyShortcutBar" class="hidden rounded-2xl border border-indigo-200 bg-indigo-50/70 p-3 text-xs flex flex-wrap items-center justify-between gap-2">
    <div class="text-indigo-900 font-semibold">★ Bạn là <strong>Trưởng khoa</strong> — Chức năng Ma trận Xếp Lịch trực 24/7 &amp; Chia ca đều cho Bác sĩ và Y tá Khu đã được tích hợp tập trung trong mục <strong>Quản lý Khoa (Trưởng khoa)</strong>.</div>
    <button type="button" onclick="openChiefDutyTab()" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shrink-0">Mở Xếp Lịch trực 24/7 Khoa →</button>
  </div>

  <!-- 4 thẻ KPI Lịch trực -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3">
      <div class="text-[11px] font-semibold text-sky-800 uppercase">Tổng ca trực</div>
      <div id="duty_kpi_total" class="text-2xl font-black text-[#0F4C81] mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
      <div class="text-[11px] font-semibold text-emerald-800 uppercase">Đã xác nhận nhận ca</div>
      <div id="duty_kpi_done" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
      <div class="text-[11px] font-semibold text-amber-800 uppercase">Chờ xác nhận</div>
      <div id="duty_kpi_pending" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
    </div>
    <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-3">
      <div class="text-[11px] font-semibold text-purple-800 uppercase">Trực Cuối tuần / Lễ</div>
      <div id="duty_kpi_special" class="text-2xl font-black text-purple-700 mt-0.5">0</div>
    </div>
  </div>

  <!-- Thanh lọc đa tiêu chí -->
  <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3 flex flex-wrap items-center gap-2 text-xs">
    <input id="dutyFilterDate" type="date" onchange="loadDutyRoster()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
    <button type="button" onclick="document.getElementById('dutyFilterDate').value=getTodayStr(); loadDutyRoster()" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">Hôm nay</button>
    <button type="button" onclick="document.getElementById('dutyFilterDate').value=''; loadDutyRoster()" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Tất cả ngày</button>
    <select id="dutyFilterType" onchange="renderDutyRoster()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
      <option value="">Tất cả loại trực</option>
      <option value="thuong">Trực thường</option>
      <option value="cuoi_tuan">Trực cuối tuần</option>
      <option value="ngay_le">Trực ngày lễ</option>
    </select>
    <select id="dutyFilterConfirm" onchange="renderDutyRoster()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
      <option value="">Tất cả trạng thái</option>
      <option value="0">Chờ xác nhận</option>
      <option value="1">Đã xác nhận</option>
    </select>
    <input id="dutyFilterQ" oninput="renderDutyRoster()" placeholder="Tìm BS, Khoa, SĐT, Ca..." class="flex-1 min-w-[180px] px-3 py-1.5 rounded-xl border border-slate-300 bg-white">
    <button type="button" onclick="loadDutyRoster()" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] text-white font-semibold">Tải lại</button>
  </div>

  <div id="dutyRosterList" class="space-y-3 text-xs">
    <p class="text-slate-500">Đang tải lịch trực...</p>
  </div>
</section>

<section id="sec-tuvan" class="role-panel hidden space-y-4 mb-6">
  <!-- 4 thẻ KPI Tư vấn trực tuyến -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-slate-500 uppercase">Tổng hội thoại tư vấn</div>
      <div id="tv_kpi_total" class="text-2xl font-black text-[#0F4C81] mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/50 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-amber-800 uppercase">Đang chờ BS phản hồi</div>
      <div id="tv_kpi_wait" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-rose-700 uppercase">Tin nhắn chưa đọc</div>
      <div id="tv_kpi_unread" class="text-2xl font-black text-rose-700 mt-0.5">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-xs">
      <div class="text-[11px] font-semibold text-emerald-700 uppercase">Đã phản hồi</div>
      <div id="tv_kpi_done" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
    <div class="grid md:grid-cols-12 h-[660px]">
      <!-- Cột trái: Danh sách hội thoại bệnh nhân -->
      <div class="md:col-span-4 border-r border-slate-200 flex flex-col bg-slate-50/70 h-full overflow-hidden">
        <div class="p-3.5 border-b bg-white space-y-2">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-[#0F4C81]">Tư vấn Bệnh nhân</h2>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">
              <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Realtime
            </span>
          </div>
          <div class="flex gap-1.5 text-xs">
            <input id="tuvanSearchInput" oninput="renderTuVanList()" placeholder="Tìm tên, SĐT, SKB, chủ đề..." class="flex-1 px-2.5 py-1.5 rounded-xl border border-slate-300 bg-slate-50">
            <select id="tuvanFilterStatus" onchange="renderTuVanList()" class="px-2 py-1.5 rounded-xl border border-slate-300 bg-white">
              <option value="all">Tất cả</option>
              <option value="cho_tra_loi">Chờ trả lời</option>
              <option value="da_tra_loi">Đã trả lời</option>
            </select>
          </div>
        </div>
        <div id="tuvanList" class="flex-1 overflow-y-auto divide-y divide-slate-100">
          <p class="p-4 text-slate-500 text-xs">Đang tải danh sách hội thoại...</p>
        </div>
      </div>

      <!-- Cột phải: Thông tin bệnh nhân + Khung chat + Mẫu trả lời nhanh -->
      <div class="md:col-span-8 flex flex-col h-full bg-slate-100/60 overflow-hidden">
        <div id="tuvanChatHeader" class="px-4 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div class="text-sm text-slate-500">Chọn một bệnh nhân bên trái để xem hồ sơ y khoa &amp; bắt đầu tư vấn.</div>
        </div>
        <div id="tuvanPatientStrip" class="hidden px-4 py-2.5 bg-sky-50/70 border-b border-sky-200 text-[11px] text-slate-700"></div>
        <div id="tuvanChatMessages" class="flex-1 overflow-y-auto p-4 space-y-3">
          <div class="h-full flex flex-col items-center justify-center text-slate-400 text-sm">
            <div class="text-3xl mb-2">💬</div>
            <div>Chọn bệnh nhân ở danh sách bên trái để xem hồ sơ &amp; tin nhắn tư vấn</div>
          </div>
        </div>
        <div id="tuvanChatComposer" class="hidden p-3 bg-white border-t border-slate-200 space-y-2">
          <div class="flex flex-wrap gap-1.5 text-[11px]">
            <button type="button" onclick="insertTuVanQuickReply('Chào bạn, bạn tiếp tục dùng thuốc đúng liều bác sĩ đã kê, theo dõi triệu chứng thêm 2-3 ngày và tái khám nếu không đỡ nhé.')" class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-[#0F4C81] hover:bg-sky-100 font-semibold">+ Dùng thuốc đúng liều</button>
            <button type="button" onclick="insertTuVanQuickReply('Để đánh giá chính xác hơn, bạn nên đặt lịch đến bệnh viện khám trực tiếp và làm thêm xét nghiệm kiểm tra nhé.')" class="px-2.5 py-1 rounded-full bg-teal-50 border border-teal-200 text-teal-800 hover:bg-teal-100 font-semibold">+ Hẹn khám &amp; XN trực tiếp</button>
            <button type="button" onclick="insertTuVanQuickReply('Nếu có dấu hiệu bất thường như khó thở, đau ngực, sốt cao liên tục hoặc chóng mặt nhiều, bạn cần đến Khoa Cấp cứu ngay lập tức.')" class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-semibold">+ Cảnh báo dấu hiệu nặng</button>
          </div>
          <div class="flex items-end gap-2">
            <textarea id="tuvanMsgInput" rows="2" onkeydown="if(event.key==='Enter' && !event.shiftKey){ event.preventDefault(); sendTuVanChatMessage(); }" placeholder="Nhập nội dung tư vấn y khoa cho bệnh nhân... (Enter để gửi, Shift+Enter xuống dòng)" class="flex-1 px-3.5 py-2 rounded-2xl border border-slate-300 bg-slate-50 focus:bg-white text-sm resize-none"></textarea>
            <button type="button" onclick="sendTuVanChatMessage()" class="px-5 py-2.5 rounded-2xl bg-[#0F4C81] text-white font-bold text-sm hover:opacity-95 shrink-0">Gửi tư vấn</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="sec-attendance" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-sm mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="text-base font-bold text-[#0F4C81]">Lịch sử Chấm công · GPS · Xác thực khuôn mặt &amp; Duyệt công</h2>
      <p class="text-xs text-slate-500 mt-0.5">Theo dõi đầy đủ giờ vào/ra, tổng giờ làm, khoảng cách GPS, ảnh xác thực, lý do ngoài vị trí và trạng thái duyệt của HR.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
      <button type="button" onclick="openMyHrModal()" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 shadow-sm">Xem Bảng lương</button>
      <button type="button" onclick="loadDoctorAttendance()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Tải lại</button>
    </div>
  </div>

  <!-- Thanh trạng thái chấm công hôm nay -->
  <div id="attTodayBanner" class="rounded-2xl border border-sky-200 bg-sky-50/60 p-3.5 text-xs text-slate-700">Đang kiểm tra trạng thái chấm công hôm nay...</div>

  <!-- 4 thẻ KPI Chuyên cần -->
  <div id="doctorAttendanceSummary" class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs"></div>

  <!-- Thanh lọc đa tiêu chí -->
  <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3 flex flex-wrap items-center gap-2 text-xs">
    <select id="attFilterMonth" onchange="loadDoctorAttendance()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
      <option value="">Tất cả tháng (30 lần gần nhất)</option>
      <option value="1">Tháng 1</option><option value="2">Tháng 2</option><option value="3">Tháng 3</option>
      <option value="4">Tháng 4</option><option value="5">Tháng 5</option><option value="6">Tháng 6</option>
      <option value="7">Tháng 7</option><option value="8">Tháng 8</option><option value="9">Tháng 9</option>
      <option value="10">Tháng 10</option><option value="11">Tháng 11</option><option value="12">Tháng 12</option>
    </select>
    <input id="attFilterYear" type="number" min="2024" max="2035" onchange="loadDoctorAttendance()" class="w-24 px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white" placeholder="Năm">
    <select id="attFilterStatus" onchange="renderDoctorAttendance()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
      <option value="">Tất cả trạng thái công</option>
      <option value="dung_gio">Đúng giờ</option>
      <option value="hoan_thanh">Hoàn thành</option>
      <option value="di_tre">Đi trễ</option>
      <option value="ve_som">Về sớm</option>
      <option value="nghi_phep">Nghỉ phép</option>
    </select>
    <select id="attFilterApprove" onchange="renderDoctorAttendance()" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
      <option value="">Tất cả duyệt HR</option>
      <option value="da_duyet">Đã duyệt</option>
      <option value="cho_duyet">Chờ duyệt</option>
      <option value="tu_choi">Từ chối</option>
    </select>
    <input id="attFilterQ" oninput="renderDoctorAttendance()" placeholder="Tìm ngày, ghi chú, lý do..." class="flex-1 min-w-[160px] px-3 py-1.5 rounded-xl border border-slate-300 bg-white">
  </div>

  <div id="doctorAttendanceBody" class="space-y-3 text-xs">
    <div class="p-4 text-center text-slate-500">Đang tải lịch sử chấm công...</div>
  </div>
</section>

<section id="sec-kpi" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
  <!-- Header -->
  <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-lg font-extrabold text-[#0F4C81]">Thống kê Hiệu suất, Đánh giá &amp; Phiếu lương KPI</h2>
      <p id="kpiDoctorSubtitle" class="text-xs text-slate-500 mt-0.5">Theo dõi chỉ số khám chữa bệnh, phân bố hài lòng từ bệnh nhân, tra cứu hồ sơ bệnh nhân đánh giá và đối soát phiếu lương hằng tháng.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <button onclick="navRoleSection('sec-attendance')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200">Lịch sử Chấm công</button>
      <button onclick="loadDoctorKpiAndReviews()" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white text-xs font-semibold">Làm mới</button>
    </div>
  </div>

  <!-- Góc đánh giá Trưởng khoa: Tra cứu & So sánh KPI các Bác sĩ trong Khoa -->
  <div id="chiefKpiPeerPanel" class="hidden rounded-2xl border-2 border-indigo-200 bg-indigo-50/40 p-4 space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-extrabold text-sm text-indigo-900">★ Góc Đánh giá Trưởng khoa — Tra cứu &amp; So sánh KPI Bác sĩ trong Khoa</div>
        <div class="text-[11px] text-indigo-800/80">Tìm kiếm hoặc chọn bất kỳ bác sĩ nào thuộc khoa để xem chi tiết số ca khám, điểm hài lòng và nhận xét thực tế từ bệnh nhân nhằm đánh giá khách quan.</div>
      </div>
      <button id="kpiBackToSelfBtn" type="button" onclick="loadDoctorKpiAndReviews(null)" class="hidden px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold text-xs">Quay lại KPI của tôi</button>
    </div>
    <div class="grid sm:grid-cols-12 gap-2">
      <div class="sm:col-span-6">
        <input id="kpi_peer_search" type="text" oninput="renderChiefKpiPeers()" placeholder="Tìm bác sĩ trong khoa theo tên, học vị, chuyên khoa, SĐT..." class="w-full px-3 py-1.5 rounded-lg border border-indigo-200 bg-white">
      </div>
      <div class="sm:col-span-6">
        <select id="kpi_peer_select" onchange="onSelectChiefKpiPeer()" class="w-full px-3 py-1.5 rounded-lg border border-indigo-200 bg-white font-semibold text-slate-800"></select>
      </div>
    </div>
    <div id="kpiPeerCardsBox" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
  </div>

  <!-- Banner thông báo khi Trưởng khoa đang xem KPI của bác sĩ khác -->
  <div id="kpiViewingPeerBanner" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
    <div id="kpiViewingPeerText" class="font-semibold"></div>
    <button type="button" onclick="loadDoctorKpiAndReviews(null)" class="px-3 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs">Xem lại của tôi</button>
  </div>

  <!-- 6 KPI Summary Cards -->
  <div id="kpiPersonalCards" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 text-xs">
    <div class="col-span-full p-4 text-center text-slate-400">Đang tải dữ liệu hiệu suất...</div>
  </div>

  <!-- Analytics Grid: 7-day Volume + Star Distribution -->
  <div class="grid lg:grid-cols-2 gap-5">
    <div class="border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/40">
      <div class="flex items-center justify-between gap-2">
        <div>
          <div class="font-bold text-sm text-slate-800">Hiệu suất ca khám 7 ngày gần nhất</div>
          <div class="text-[11px] text-slate-500">So sánh số ca hoàn thành trên tổng số ca tiếp nhận từng ngày</div>
        </div>
        <div class="flex items-center gap-2 text-[10px] font-semibold">
          <span class="inline-flex items-center gap-1 text-emerald-700"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 inline-block"></span>Hoàn thành</span>
          <span class="inline-flex items-center gap-1 text-sky-700"><span class="w-2.5 h-2.5 rounded-sm bg-sky-200 inline-block"></span>Tổng tiếp nhận</span>
        </div>
      </div>
      <div id="kpi7DaysBox" class="space-y-2.5 text-xs"></div>
    </div>

    <div class="border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/40">
      <div class="flex items-center justify-between gap-2">
        <div>
          <div class="font-bold text-sm text-slate-800">Phân bố điểm đánh giá từ Bệnh nhân</div>
          <div class="text-[11px] text-slate-500">Nhấn vào từng mức sao để lọc nhanh danh sách nhận xét bên dưới</div>
        </div>
        <span id="kpiStarSummaryPill" class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-xs">— ★</span>
      </div>
      <div id="kpiStarBreakdownBox" class="space-y-2 text-xs"></div>
    </div>
  </div>

  <!-- Detailed Payslips & KPI Breakdown -->
  <div id="kpiPayslipsWrap" class="border border-slate-200 rounded-xl p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-bold text-sm text-slate-800">Phiếu lương &amp; Thù lao KPI chi tiết theo tháng</div>
        <div class="text-[11px] text-slate-500">Hiển thị đầy đủ ngày công, ca trực (thường/cuối tuần/lễ), ca khám hoàn thành, phiếu CLS, lương cơ bản, phụ cấp và thù lao KPI.</div>
      </div>
      <span class="text-[11px] px-2.5 py-1 rounded-lg bg-sky-50 text-sky-800 border border-sky-200 font-semibold">Chỉ xem &amp; In phiếu lương</span>
    </div>
    <div id="kpiPayslipsBox" class="space-y-3 text-xs"></div>
  </div>

  <!-- Patient Reviews with Search, Star Filter & Patient 360 / Book Actions -->
  <div class="border border-slate-200 rounded-xl p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-bold text-sm text-slate-800">Đánh giá &amp; Nhận xét từ Bệnh nhân</div>
        <div class="text-[11px] text-slate-500">Kèm đầy đủ thông tin bệnh nhân, mã sổ khám, chẩn đoán lượt khám và lối tắt mở Hồ sơ 360° / Sổ khám bệnh.</div>
      </div>
      <span id="kpiReviewCountBadge" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold text-xs">0 đánh giá</span>
    </div>

    <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
      <div class="sm:col-span-6">
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tìm kiếm bệnh nhân / chẩn đoán / nhận xét</label>
        <input id="kpi_review_search" type="text" oninput="renderDoctorKpiReviews()" placeholder="Nhập tên BN, SĐT, mã SKB, mã LK, chẩn đoán, ICD-10 hoặc nội dung..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#0F4C81]/30">
      </div>
      <div class="sm:col-span-4">
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Lọc theo mức sao</label>
        <select id="kpi_review_star" onchange="renderDoctorKpiReviews()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#0F4C81]/30">
          <option value="all">Tất cả mức đánh giá</option>
          <option value="5">5 sao (Rất hài lòng)</option>
          <option value="4">4 sao (Hài lòng)</option>
          <option value="3">3 sao (Bình thường)</option>
          <option value="low">≤ 3 sao (Cần chú ý / Phản hồi)</option>
        </select>
      </div>
      <div class="sm:col-span-2 flex items-end">
        <button onclick="resetKpiReviewFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div id="kpiReviewsBox" class="space-y-3 text-xs"></div>
  </div>
</section>

<section id="sec-leave" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
  <!-- Header -->
  <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-lg font-extrabold text-[#0F4C81]">Đăng ký Nghỉ phép &amp; Xin đổi ca trực</h2>
      <p class="text-xs text-slate-500 mt-0.5">Gửi đơn trực tiếp tới Trưởng khoa / Admin, tự động kiểm tra bệnh nhân bị ảnh hưởng để bàn giao an toàn và theo dõi trạng thái phê duyệt.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <button onclick="navRoleSection('sec-duty')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200">Xem Lịch trực 24/7</button>
      <button onclick="loadLeaveRequests()" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white text-xs font-semibold">Tải lại</button>
    </div>
  </div>

  <!-- Hướng dẫn thao tác nhanh 2 bước -->
  <div class="grid sm:grid-cols-2 gap-2.5 text-xs">
    <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200 flex items-start gap-2.5">
      <span class="w-6 h-6 rounded-full bg-[#0F4C81] text-white font-extrabold flex items-center justify-center shrink-0">1</span>
      <div>
        <div class="font-bold text-[#0F4C81]">Bước 1: Chọn loại đơn &amp; khoảng thời gian</div>
        <div class="text-[11px] text-slate-600">Chọn <strong>Xin nghỉ phép</strong> hoặc <strong>Xin đổi ca trực</strong> (chọn rõ ca trực muốn đổi &amp; bác sĩ cùng khoa nhận thay) và điền lý do.</div>
      </div>
    </div>
    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-start gap-2.5">
      <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-extrabold flex items-center justify-center shrink-0">2</span>
      <div>
        <div class="font-bold text-emerald-800">Bước 2: Kiểm tra bệnh nhân cần bàn giao &amp; Gửi duyệt</div>
        <div class="text-[11px] text-slate-600">Hệ thống tự động liệt kê các bệnh nhân đã đặt lịch trong khoảng ngày nghỉ để bạn mở <strong>Hồ sơ 360°</strong> bàn giao trước khi gửi Trưởng khoa phê duyệt.</div>
      </div>
    </div>
  </div>

  <!-- 4 KPI Cards -->
  <div id="leaveKpiCards" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
    <div class="col-span-full p-4 text-center text-slate-400">Đang tải dữ liệu nghỉ phép &amp; đổi ca...</div>
  </div>

  <!-- Main 2-Column Workspace: Create Form + Affected Patients Handover -->
  <div class="grid lg:grid-cols-12 gap-5">
    <!-- Left: Create Request Form -->
    <div class="lg:col-span-5 border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3.5 text-xs">
      <div class="flex items-center justify-between gap-2">
        <div class="font-bold text-sm text-slate-800">Tạo đơn mới</div>
        <span id="lv_days_badge" class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold text-[11px]">1 ngày</span>
      </div>

      <div class="grid grid-cols-2 gap-2.5">
        <div class="col-span-2 space-y-1.5">
          <label class="block font-semibold text-slate-600">Loại đơn <span class="text-rose-500">*</span></label>
          <input type="hidden" id="lv_loai" value="nghi_phep">
          <div class="grid grid-cols-2 gap-2">
            <button type="button" id="lvModeNghiBtn" onclick="setLeaveMode('nghi_phep')" class="px-3 py-2.5 rounded-xl border-2 border-[#0F4C81] bg-sky-50 text-[#0F4C81] font-extrabold text-left transition">
              <div>Xin nghỉ phép</div>
              <div class="text-[10px] font-normal text-slate-600">Phép năm · Việc riêng · Nghỉ ốm</div>
            </button>
            <button type="button" id="lvModeSwapBtn" onclick="setLeaveMode('doi_ca')" class="px-3 py-2.5 rounded-xl border-2 border-slate-200 bg-white hover:border-sky-300 text-slate-700 font-bold text-left transition">
              <div>Xin đổi ca trực</div>
              <div class="text-[10px] font-normal text-slate-500">Chọn ca &amp; bác sĩ nhận thay</div>
            </button>
          </div>
        </div>

        <div>
          <label class="block font-semibold text-slate-600 mb-1">Từ ngày <span class="text-rose-500">*</span></label>
          <input id="lv_tu_ngay" type="date" onchange="onLeaveDateChange()" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Đến ngày <span class="text-rose-500">*</span></label>
          <input id="lv_den_ngay" type="date" onchange="onLeaveDateChange()" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white">
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-[11px] text-slate-500">Chọn nhanh:</span>
        <button type="button" onclick="setLeaveQuickDates(0, 0)" class="px-2 py-0.5 rounded-md bg-white border border-slate-300 hover:bg-sky-50 text-[11px] font-semibold text-slate-700">Hôm nay</button>
        <button type="button" onclick="setLeaveQuickDates(1, 1)" class="px-2 py-0.5 rounded-md bg-white border border-slate-300 hover:bg-sky-50 text-[11px] font-semibold text-slate-700">Ngày mai</button>
        <button type="button" onclick="setLeaveQuickDates(1, 2)" class="px-2 py-0.5 rounded-md bg-white border border-slate-300 hover:bg-sky-50 text-[11px] font-semibold text-slate-700">2 ngày tới</button>
      </div>

      <div id="lvSwapFields" class="hidden space-y-2.5 p-3 rounded-xl bg-sky-50/70 border border-sky-200">
        <div class="font-bold text-sky-900 text-[11px] uppercase tracking-wide">Thông tin Đổi ca trực</div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Ca trực muốn đổi</label>
          <select id="lv_shift" onchange="onLeaveShiftChange()" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white"></select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Bác sĩ nhận thay (Ưu tiên cùng khoa)</label>
          <select id="lv_colleague" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 bg-white"></select>
        </div>
      </div>

      <div>
        <div class="flex items-center justify-between mb-1">
          <label class="font-semibold text-slate-600">Lý do chi tiết &amp; Ghi chú bàn giao <span class="text-rose-500">*</span></label>
        </div>
        <div class="flex flex-wrap gap-1 mb-1.5">
          <button type="button" onclick="fillLeaveReason('Xin nghỉ phép năm giải quyết việc gia đình, đã kiểm tra danh sách bệnh nhân cần bàn giao.')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[10px] text-slate-600">Việc gia đình</button>
          <button type="button" onclick="fillLeaveReason('Xin nghỉ tham dự hội thảo / tập huấn chuyên môn y khoa.')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[10px] text-slate-600">Hội thảo chuyên môn</button>
          <button type="button" onclick="fillLeaveReason('Xin nghỉ ốm / khám sức khỏe đột xuất, kính nhờ khoa sắp xếp bác sĩ trực thay.')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[10px] text-slate-600">Nghỉ ốm</button>
          <button type="button" onclick="fillLeaveReason('Đề xuất đổi ca trực theo thỏa thuận với đồng nghiệp cùng khoa, đã bàn giao hồ sơ bệnh nhân.')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[10px] text-slate-600">Đổi ca đồng nghiệp</button>
        </div>
        <textarea id="lv_ly_do" rows="3" placeholder="Nhập lý do nghỉ phép/đổi ca và các lưu ý bàn giao bệnh nhân (nếu có)..." class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#0F4C81]/30"></textarea>
      </div>

      <button onclick="submitLeaveRequest()" class="w-full py-2.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold shadow-sm transition">Gửi đơn phê duyệt</button>
    </div>

    <!-- Right: Affected Patients & Shifts Handover Inspector -->
    <div class="lg:col-span-7 border border-slate-200 rounded-xl p-4 space-y-3 text-xs flex flex-col">
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
          <div class="font-bold text-sm text-slate-800">Bệnh nhân &amp; Ca trực bị ảnh hưởng (Cần bàn giao)</div>
          <div id="lvAffectedRangeText" class="text-[11px] text-slate-500">Tự động tra cứu lịch hẹn &amp; ca trực trong khoảng ngày bạn chọn.</div>
        </div>
        <span id="lvAffectedSummaryBadge" class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-[11px]">0 BN • 0 ca trực</span>
      </div>

      <div id="lvAffectedShiftsBox" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-[11px] space-y-1"></div>

      <div class="flex items-center gap-2">
        <input id="lv_affected_search" type="text" oninput="renderLeaveAffectedPatients()" placeholder="Tìm nhanh bệnh nhân bị ảnh hưởng theo tên, SĐT, SKB, BHYT, lý do khám..." class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#0F4C81]/30">
        <button type="button" onclick="loadLeaveAffectedPatients()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 font-semibold text-slate-700 shrink-0">Kiểm tra lại</button>
      </div>

      <div id="lvAffectedPatientsBox" class="space-y-2 max-h-[360px] overflow-y-auto pr-1">
        <div class="p-4 text-center text-slate-400">Đang kiểm tra lịch hẹn bệnh nhân...</div>
      </div>
    </div>
  </div>

  <!-- Incoming Swap Requests (if any) -->
  <div id="leaveIncomingSwapsWrap" class="hidden border border-amber-200 bg-amber-50/40 rounded-xl p-4 space-y-2.5 text-xs">
    <div class="font-bold text-sm text-amber-900">Đề xuất đổi ca từ đồng nghiệp chỉ định bạn nhận thay</div>
    <div id="leaveIncomingSwapsList" class="space-y-2"></div>
  </div>

  <!-- Submitted Requests List with Filters -->
  <div class="border border-slate-200 rounded-xl p-4 space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-bold text-sm text-slate-800">Danh sách đơn đã gửi &amp; Trạng thái phê duyệt</div>
        <div class="text-[11px] text-slate-500">Theo dõi phản hồi từ Trưởng khoa / Admin, xem nhanh bệnh nhân bị ảnh hưởng hoặc hủy đơn đang chờ duyệt.</div>
      </div>
      <span id="lvReqCountBadge" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">0 đơn</span>
    </div>

    <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
      <div class="sm:col-span-5">
        <input id="lv_req_search" type="text" oninput="renderLeaveRequestsList()" placeholder="Tìm theo lý do, người nhận thay, ngày, phản hồi duyệt..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="sm:col-span-3">
        <select id="lv_req_type" onchange="renderLeaveRequestsList()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
          <option value="all">Tất cả loại đơn</option>
          <option value="nghi_phep">Xin nghỉ phép</option>
          <option value="doi_ca">Xin đổi ca trực</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <select id="lv_req_status" onchange="renderLeaveRequestsList()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
          <option value="all">Tất cả trạng thái</option>
          <option value="cho_duyet">Chờ duyệt</option>
          <option value="da_duyet">Đã duyệt</option>
          <option value="tu_choi">Từ chối</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <button type="button" onclick="resetLeaveReqFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold text-slate-700">Xóa lọc</button>
      </div>
    </div>

    <div id="leaveRequestsList" class="space-y-3"></div>
  </div>
</section>

<!-- TAB: KHU & PHÒNG BỆNH CỦA KHOA -->
<section id="sec-dept-zone" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
  <!-- Header -->
  <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-lg font-extrabold text-[#0F4C81]">Khu điều trị &amp; Tình trạng Phòng / Giường của Khoa</h2>
      <p class="text-xs text-slate-500 mt-0.5">Theo dõi công suất giường, giá phòng/BHYT, đội ngũ bác sĩ phụ trách và tra cứu nhanh hồ sơ bệnh nhân đang nằm điều trị.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
      <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5">
        <button id="dzScopeMineBtn" type="button" onclick="setDeptZoneScope(false)" class="px-2.5 py-1 rounded-md bg-[#0F4C81] text-white font-semibold">Khu của Khoa tôi</button>
        <button id="dzScopeAllBtn" type="button" onclick="setDeptZoneScope(true)" class="px-2.5 py-1 rounded-md text-slate-700 hover:bg-white font-semibold">Toàn bệnh viện</button>
      </div>
      <button type="button" onclick="navRoleSection('sec-inpatient')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold border border-slate-200">Nội trú &amp; Cấp cứu</button>
      <button type="button" onclick="loadDoctorDeptZones()" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold">Làm mới</button>
    </div>
  </div>

  <!-- 5 KPI Cards -->
  <div id="deptZoneKpiCards" class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
    <div class="col-span-full p-4 text-center text-slate-400">Đang tải thống kê khu điều trị...</div>
  </div>

  <!-- Filter Bar -->
  <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
    <div class="sm:col-span-5">
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tìm bệnh nhân / phòng / giường</label>
      <input id="dz_search" type="text" oninput="renderDoctorDeptZones()" placeholder="Tên BN, SĐT, SKB, BHYT, lý do, ICD-10, tên phòng, số giường..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-[#0F4C81]/30">
    </div>
    <div class="sm:col-span-3">
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Loại phòng</label>
      <select id="dz_room_type" onchange="renderDoctorDeptZones()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả loại phòng</option>
      </select>
    </div>
    <div class="sm:col-span-2">
      <label class="block text-[11px] font-semibold text-slate-600 mb-1">Trạng thái giường</label>
      <select id="dz_bed_status" onchange="renderDoctorDeptZones()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
        <option value="all">Tất cả giường</option>
        <option value="occupied">Đang nằm</option>
        <option value="trong">Giường trống</option>
        <option value="bao_tri">Cần vệ sinh / Bảo trì</option>
      </select>
    </div>
    <div class="sm:col-span-2 flex items-end">
      <button type="button" onclick="resetDeptZoneFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold">Xóa lọc</button>
    </div>
  </div>

  <div id="doctorDeptZonesBox" class="space-y-5 text-xs">
    <div class="p-4 text-center text-slate-400">Đang tải thông tin khu điều trị...</div>
  </div>
</section>

<!-- TAB: QUẢN LÝ KHOA (TRƯỞNG KHOA) -->
<section id="sec-chief" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
  <!-- Header -->
  <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-lg font-extrabold text-[#0F4C81] flex flex-wrap items-center gap-2">
        <span>Quản lý Khoa &amp; Điều hành Chuyên môn (Trưởng khoa)</span>
        <span id="chiefDeptNameBadge" class="px-2.5 py-0.5 rounded-full bg-sky-100 text-[#0F4C81] text-xs font-bold"></span>
      </h2>
      <p class="text-xs text-slate-500 mt-0.5">Duyệt chấm công cuối ngày, phê duyệt đơn nghỉ phép/đổi ca, giám sát khối lượng nhân sự và tra cứu toàn bộ bệnh nhân nội trú &amp; ngoại trú thuộc khoa.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
      <input id="chiefAttDate" type="date" onchange="loadChiefDashboard()" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
      <button type="button" onclick="setChiefDateToday()" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">Hôm nay</button>
      <button type="button" onclick="loadChiefDashboard()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 font-semibold text-slate-700">Tải lại</button>
      <button type="button" onclick="exportChiefAttendanceCsv()" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold">Xuất CSV Chấm công</button>
      <button type="button" onclick="chiefApproveAllToday()" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Duyệt tất cả chấm công</button>
    </div>
  </div>

  <div id="chiefNotAllowedBox" class="hidden p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
    Chức năng này dành riêng cho <strong>Trưởng khoa</strong>. Tài khoản của bạn hiện đang là bác sĩ điều trị trong khoa.
  </div>

  <div id="chiefMainContent" class="space-y-5 text-xs">
    <!-- 6 KPI Cards -->
    <div id="chiefKpiCards" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
      <div class="col-span-full p-4 text-center text-slate-400">Đang tải tổng quan khoa...</div>
    </div>

    <!-- 6 Sub-tabs Navigation -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
      <button type="button" id="chiefTabBtn-att" onclick="switchChiefTab('att')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-[#0F4C81] text-white">1. Chấm công Khoa <span id="chiefTabBadge-att" class="ml-1 px-1.5 py-0.5 rounded-full bg-white/20 text-[10px]">0</span></button>
      <button type="button" id="chiefTabBtn-leave" onclick="switchChiefTab('leave')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">2. Nghỉ phép &amp; Đổi ca <span id="chiefTabBadge-leave" class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-200 text-amber-900 text-[10px]">0</span></button>
      <button type="button" id="chiefTabBtn-patients" onclick="switchChiefTab('patients')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">3. Bệnh nhân Khoa <span id="chiefTabBadge-patients" class="ml-1 px-1.5 py-0.5 rounded-full bg-sky-200 text-sky-900 text-[10px]">0</span></button>
      <button type="button" id="chiefTabBtn-staff" onclick="switchChiefTab('staff')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">4. Nhân sự (BS &amp; Y tá) <span id="chiefTabBadge-staff" class="ml-1 px-1.5 py-0.5 rounded-full bg-slate-200 text-slate-800 text-[10px]">0</span></button>
      <button type="button" id="chiefTabBtn-schedule" onclick="switchChiefTab('schedule')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">5. Xếp Lịch làm việc</button>
      <button type="button" id="chiefTabBtn-duty" onclick="switchChiefTab('duty')" class="chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">6. Xếp Lịch trực 24/7</button>
    </div>

    <!-- TAB 1: CHẤM CÔNG KHOA -->
    <div id="chiefTabPanel-att" class="chief-tab-panel space-y-3">
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px]">
        ℹ <strong>Quy trình chấm công &amp; duyệt công cuối ngày:</strong> Bác sĩ &amp; Y tá chấm công đúng giờ trên App điện thoại trước khi vào ca; cuối ngày kết thúc ca, Trưởng khoa kiểm tra giờ vào/ra, tổng giờ làm, GPS/FaceID và bấm <strong>Duyệt</strong> hoặc <strong>Duyệt tất cả chấm công</strong>.
      </div>
      <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
        <div class="sm:col-span-6">
          <input id="chief_att_search" type="text" oninput="renderChiefAttendance()" placeholder="Tìm nhân sự theo tên, email, SĐT, ghi chú..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div class="sm:col-span-4">
          <select id="chief_att_status" onchange="renderChiefAttendance()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
            <option value="all">Tất cả trạng thái duyệt</option>
            <option value="cho_duyet">Chờ duyệt</option>
            <option value="da_duyet">Đã duyệt</option>
            <option value="tu_choi">Đã từ chối</option>
            <option value="offsite">Ngoài phạm vi bệnh viện (GPS)</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <button type="button" onclick="resetChiefAttFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold text-slate-700">Xóa lọc</button>
        </div>
      </div>
      <div id="chiefAttendanceBox" class="space-y-2.5">Đang tải...</div>
    </div>

    <!-- TAB 2: ĐƠN NGHỈ PHÉP & ĐỔI CA -->
    <div id="chiefTabPanel-leave" class="chief-tab-panel hidden space-y-3">
      <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
        <div class="sm:col-span-6">
          <input id="chief_leave_search" type="text" oninput="renderChiefLeaves()" placeholder="Tìm theo tên bác sĩ gửi, người nhận thay, lý do, ngày..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div class="sm:col-span-4">
          <select id="chief_leave_status" onchange="renderChiefLeaves()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
            <option value="all">Tất cả trạng thái đơn</option>
            <option value="cho_duyet">Chờ duyệt</option>
            <option value="da_duyet">Đã duyệt</option>
            <option value="tu_choi">Đã từ chối</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <button type="button" onclick="resetChiefLeaveFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold text-slate-700">Xóa lọc</button>
        </div>
      </div>
      <div id="chiefLeaveBox" class="space-y-3">Đang tải...</div>
    </div>

    <!-- TAB 3: BỆNH NHÂN TRONG KHOA (NỘI TRÚ + NGOẠI TRÚ) -->
    <div id="chiefTabPanel-patients" class="chief-tab-panel hidden space-y-3">
      <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200">
        <div class="sm:col-span-6">
          <input id="chief_pt_search" type="text" oninput="renderChiefPatients()" placeholder="Tìm bệnh nhân theo tên, SĐT, SKB, BHYT, ICD-10, chẩn đoán, phòng/giường, tên BS..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
        </div>
        <div class="sm:col-span-4">
          <select id="chief_pt_type" onchange="renderChiefPatients()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
            <option value="all">Tất cả bệnh nhân (Nội trú + Ngoại trú)</option>
            <option value="inpatient">Chỉ bệnh nhân Nội trú đang nằm</option>
            <option value="outpatient">Chỉ bệnh nhân Ngoại trú ngày chọn</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <button type="button" onclick="resetChiefPatientFilters()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold text-slate-700">Xóa lọc</button>
        </div>
      </div>
      <div id="chiefPatientsBox" class="space-y-3">Đang tải...</div>
    </div>

    <!-- TAB 4: NHÂN SỰ & KHỐI LƯỢNG (BÁC SĨ KHOA + Y TÁ KHU) -->
    <div id="chiefTabPanel-staff" class="chief-tab-panel hidden space-y-5">
      <div class="space-y-2">
        <div class="font-bold text-sm text-[#0F4C81]">A. Bác sĩ trực thuộc Khoa</div>
        <div id="chiefStaffBox" class="grid md:grid-cols-2 gap-3">Đang tải...</div>
      </div>
      <div class="space-y-2 pt-3 border-t border-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="font-bold text-sm text-teal-800">B. Y tá / Điều dưỡng được phân công tại Khu của Khoa</div>
          <button type="button" onclick="switchChiefTab('duty')" class="px-3 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-semibold text-[11px]">Mở Ma trận Xếp Lịch trực 24/7 →</button>
        </div>
        <div id="chiefNursesBox" class="grid md:grid-cols-3 gap-3">Đang tải...</div>
      </div>
    </div>

    <!-- TAB 5: TRƯỞNG KHOA TRỰC TIẾP XẾP LỊCH LÀM VIỆC THEO TUẦN (MA TRẬN 7 NGÀY + XẾP NHANH + SAO CHÉP TUẦN) -->
    <div id="chiefTabPanel-schedule" class="chief-tab-panel hidden space-y-4">
      <div class="rounded-2xl border border-sky-200 bg-sky-50/40 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="font-extrabold text-sm text-[#0F4C81]">Bảng Phân công Lịch làm việc theo Tuần (Trưởng khoa trực tiếp xếp ca)</div>
            <div class="text-[11px] text-slate-600">Bấm <strong>+ Xếp</strong> tại ô Ngày/Ca bất kỳ, dùng <strong>Sao chép tuần trước</strong> hoặc <strong>+ Xếp nhiều ngày</strong> cho bác sĩ cùng khoa. Có thể <strong>Đổi BS</strong> mà không mất lịch hẹn BN.</div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" onclick="shiftChiefWeek(-7)" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold">&lt; Tuần trước</button>
            <span id="chief_wk_label" class="px-3 py-1.5 rounded-lg bg-white border border-sky-200 text-[#0F4C81] font-bold">Tuần hiện tại</span>
            <button type="button" onclick="shiftChiefWeek(7)" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold">Tuần sau &gt;</button>
            <button type="button" onclick="chiefCopyLastWeek()" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold">Sao chép tuần trước</button>
            <button type="button" onclick="document.getElementById('chiefBulkBox').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">+ Xếp nhiều ngày</button>
            <button type="button" onclick="switchChiefTab('duty')" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Xếp Trực 24/7 →</button>
          </div>
        </div>

        <!-- Form xếp nhiều ngày (thu gọn) -->
        <div id="chiefBulkBox" class="hidden p-4 rounded-xl bg-white border border-sky-200 space-y-3">
          <div class="font-bold text-[#0F4C81]">Xếp nhanh nhiều ngày cho Bác sĩ cùng Khoa (Tự động né ngày nghỉ lễ)</div>
          <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Bác sĩ cùng Khoa</label><select id="chief_bulk_doc" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold"></select></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Phòng khám</label><select id="chief_bulk_room" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white"></select></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Từ ngày</label><input id="chief_bulk_from" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white"></div>
            <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Đến ngày</label><input id="chief_bulk_to" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white"></div>
          </div>
          <div class="grid lg:grid-cols-2 gap-2.5">
            <div id="chief_bulk_days" class="flex flex-wrap gap-1.5 items-center text-[11px]">
              <span class="font-semibold text-slate-700 mr-1">Thứ:</span>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="1" checked> T2</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="2" checked> T3</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="3" checked> T4</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="4" checked> T5</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="5" checked> T6</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="6"> T7</label>
              <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer"><input type="checkbox" value="7"> CN</label>
            </div>
            <div id="chief_bulk_shifts" class="flex flex-wrap gap-1.5 items-center text-[11px]"></div>
          </div>
          <div class="flex justify-end">
            <button type="button" onclick="submitChiefBulkSchedule()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Xếp lịch hàng loạt</button>
          </div>
        </div>

        <!-- Ma trận 7 ngày x Ca khám -->
        <div id="chiefWeeklyMatrix" class="overflow-x-auto bg-white rounded-xl border border-slate-200 p-2">Đang tải ma trận lịch tuần của khoa...</div>
      </div>
    </div>

    <!-- Modal Trưởng khoa chọn BS / Đổi BS trên ô lịch tuần -->
    <div id="chiefCellModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl space-y-3 text-xs">
        <div class="flex items-center justify-between border-b pb-2">
          <div>
            <h3 id="chiefCellTitle" class="font-bold text-sm text-[#0F4C81]">Xếp lịch làm việc</h3>
            <p id="chiefCellSub" class="text-[11px] text-slate-500"></p>
          </div>
          <button type="button" onclick="closeChiefCellModal()" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
        </div>
        <div class="space-y-2.5">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Chọn Bác sĩ cùng Khoa</label>
            <select id="chief_cell_doc" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold"></select>
          </div>
          <div id="chiefCellRoomWrap">
            <label class="block font-semibold text-slate-600 mb-1">Chọn Phòng khám</label>
            <select id="chief_cell_room" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
          </div>
          <div id="chiefCellNoteWrap" class="hidden">
            <label class="block font-semibold text-slate-600 mb-1">Lý do đổi bác sĩ</label>
            <input id="chief_cell_note" placeholder="VD: Đổi bác sĩ khám thay thế" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t">
          <button type="button" onclick="closeChiefCellModal()" class="px-3.5 py-1.5 rounded-lg border font-semibold">Hủy</button>
          <button type="button" onclick="confirmChiefCellModal()" class="px-4 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">Xác nhận</button>
        </div>
      </div>
    </div>

    <!-- TAB 6: TRƯỞNG KHOA XẾP LỊCH TRỰC 24/7 THEO MA TRẬN TUẦN (BS & Y TÁ KHU) -->
    <div id="chiefTabPanel-duty" class="chief-tab-panel hidden space-y-4">
      <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="font-extrabold text-sm text-indigo-900">Bảng Phân công Lịch trực 24/7 theo Tuần (Bác sĩ Khoa &amp; Y tá Khu)</div>
            <div class="text-[11px] text-slate-600">Bấm <strong>+ Xếp trực</strong> tại ô Ngày/Ca bất kỳ (Sáng/Chiều/Tối/Đêm), hoặc dùng <strong>Tự động chia đều</strong> để cân bằng số ca trực tháng cho Bác sĩ &amp; Y tá thuộc Khu Khoa.</div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" onclick="shiftChiefDutyWeek(-7)" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold">&lt; Tuần trước</button>
            <span id="chief_duty_wk_label" class="px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-indigo-900 font-bold">Tuần hiện tại</span>
            <button type="button" onclick="shiftChiefDutyWeek(7)" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold">Tuần sau &gt;</button>
            <button type="button" onclick="document.getElementById('chiefDutyAutoBox').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">⚡ Tự động chia đều</button>
            <button type="button" onclick="loadChiefDutyMatrix()" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold">Làm mới</button>
          </div>
        </div>

        <!-- Form tự động chia ca trực đều (thu gọn) -->
        <div id="chiefDutyAutoBox" class="hidden p-4 rounded-xl bg-white border border-indigo-200 space-y-3">
          <div class="font-bold text-indigo-900">Tự động chia ca trực đều (Tự né ngày nghỉ phép đã duyệt &amp; cân bằng số ca tháng)</div>
          <div class="grid sm:grid-cols-3 gap-2.5">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Đối tượng chia ca</label>
              <select id="chief_duty_role" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                <option value="bacsi">Bác sĩ thuộc Khoa</option>
                <option value="yta">Y tá / Điều dưỡng Khu Khoa</option>
                <option value="tat_ca">Cả Bác sĩ &amp; Y tá Khu</option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Từ ngày</label>
              <input id="chief_duty_from" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Đến ngày</label>
              <input id="chief_duty_to" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
            </div>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Chọn các ca trực cần phủ mỗi ngày</label>
            <div id="chiefDutyShiftCheckboxes" class="flex flex-wrap gap-2"></div>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 cursor-pointer">
              <input id="chief_duty_overwrite" type="checkbox" class="rounded border-slate-300">
              <span>Ghi đè lại các ca trực đã xếp trong khoảng ngày này</span>
            </label>
            <button type="button" onclick="chiefAutoBalanceDuty()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Chia ca trực đều ngay</button>
          </div>
        </div>

        <!-- Bảng công bằng số ca trực tháng của BS & Y tá Khu -->
        <div class="space-y-1.5">
          <div class="font-bold text-slate-700 text-[11px] uppercase tracking-wide">Thống kê công bằng số ca trực tháng này (Bác sĩ Khoa &amp; Y tá Khu)</div>
          <div id="dutyFairnessBox" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2"></div>
        </div>

        <!-- Ma trận 7 ngày x 4 ca trực 24/7 -->
        <div id="chiefDutyWeeklyMatrix" class="overflow-x-auto bg-white rounded-xl border border-slate-200 p-2">Đang tải ma trận lịch trực 24/7 của khoa...</div>
      </div>
    </div>

    <!-- Modal Trưởng khoa xếp 1 ca trực trên ô ma trận 24/7 -->
    <div id="chiefDutyCellModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl space-y-3 text-xs">
        <div class="flex items-center justify-between border-b pb-2">
          <div>
            <h3 class="font-bold text-sm text-indigo-900">Phân công Ca trực 24/7</h3>
            <p id="chiefDutyCellSub" class="text-[11px] text-slate-500"></p>
          </div>
          <button type="button" onclick="closeChiefDutyCellModal()" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
        </div>
        <div class="space-y-2.5">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Chọn Bác sĩ Khoa hoặc Y tá Khu</label>
            <select id="chief_duty_cell_user" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold"></select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Loại trực (Phụ cấp)</label>
            <select id="chief_duty_cell_type" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
              <option value="thuong">Trực thường (Thứ 2 – Thứ 6)</option>
              <option value="cuoi_tuan">Trực cuối tuần (Thứ 7 – Chủ nhật)</option>
              <option value="ngay_le">Trực ngày lễ</option>
            </select>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t">
          <button type="button" onclick="closeChiefDutyCellModal()" class="px-3.5 py-1.5 rounded-lg border font-semibold">Hủy</button>
          <button type="button" onclick="confirmChiefDutyCellModal()" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Xác nhận phân công</button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Modal Nhật ký điều trị nội trú -->
<div id="inpatientJournalModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-4 text-xs shadow-xl">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 id="ijModalTitle" class="font-bold text-base text-[#0F4C81]">Nhật ký điều trị nội trú &amp; Y lệnh</h3>
      <button onclick="closeInpatientJournalModal()" class="px-3 py-1 rounded-lg border">Đóng</button>
    </div>
    <input id="ij_ma_nhap_vien" type="hidden">
    <div class="border rounded-xl p-3 bg-slate-50 space-y-2">
      <div class="font-bold text-slate-700">Ghi diễn biến bệnh &amp; Y lệnh mới</div>
      <textarea id="ij_tinh_trang" rows="2" placeholder="Diễn biến lâm sàng hôm nay (sinh hiệu, triệu chứng, đáp ứng thuốc)..." class="w-full px-2.5 py-1.5 rounded-lg border bg-white"></textarea>
      <input id="ij_ghi_chu" placeholder="Ghi chú thêm (tùy chọn)..." class="w-full px-2.5 py-1.5 rounded-lg border bg-white">
      <div class="grid grid-cols-3 gap-2">
        <select id="ij_loai_yl" onchange="toggleInpatientDrugFields()" class="px-2 py-1.5 rounded-lg border bg-white">
          <option value="cham_soc">Chăm sóc</option>
          <option value="thuoc">Y lệnh thuốc (qua Dược FEFO)</option>
          <option value="xet_nghiem">Y lệnh XN</option>
          <option value="khac">Khác</option>
        </select>
        <select id="ij_uu_tien" class="px-2 py-1.5 rounded-lg border bg-white">
          <option value="thuong">Thường</option>
          <option value="khan">Khẩn</option>
        </select>
        <input id="ij_yl_noidung" placeholder="Nội dung / Liều dùng..." class="px-2 py-1.5 rounded-lg border bg-white">
      </div>
      <div id="ijDrugFields" class="hidden grid grid-cols-3 gap-2">
        <select id="ij_thuoc" class="col-span-2 px-2 py-1.5 rounded-lg border bg-white"><option value="">-- Chọn thuốc trong kho --</option></select>
        <input id="ij_so_luong" type="number" min="1" value="1" placeholder="Số lượng" class="px-2 py-1.5 rounded-lg border bg-white">
      </div>
      <button onclick="submitInpatientJournal()" class="px-4 py-1.5 rounded-lg bg-[#0F4C81] text-white font-semibold">Lưu diễn biến &amp; Y lệnh</button>
    </div>
    <div class="grid md:grid-cols-2 gap-3">
      <div class="space-y-1.5">
        <div class="font-bold text-slate-700">Diễn biến hằng ngày</div>
        <div id="ijNotesList" class="space-y-1.5 max-h-60 overflow-y-auto"></div>
      </div>
      <div class="space-y-1.5">
        <div class="font-bold text-slate-700">Danh sách Y lệnh</div>
        <div id="ijOrdersList" class="space-y-1.5 max-h-60 overflow-y-auto"></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Làm thủ tục Xuất viện -->
<div id="transferBedModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 text-sm shadow-xl">
    <div class="flex items-center justify-between border-b pb-3">
      <h3 id="tbModalTitle" class="font-bold text-lg text-[#0F4C81]">Chuyển giường / Chuyển phòng</h3>
      <button onclick="closeTransferBedModal()" class="px-3 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <input id="tb_ma_nhap_vien" type="hidden">
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Chọn Giường trống mới</label>
      <select id="tb_new_bed" class="w-full px-3 py-2.5 rounded-xl border bg-white"></select>
    </div>
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Lý do chuyển giường (VD: Chuyển từ ICU sang phòng thường)</label>
      <input id="tb_reason" placeholder="Nhập lý do chuyển..." class="w-full px-3 py-2.5 rounded-xl border bg-white">
    </div>
    <div class="flex gap-3 pt-1">
      <button onclick="closeTransferBedModal()" class="flex-1 py-2.5 rounded-xl border font-semibold">Hủy</button>
      <button onclick="submitTransferBedModal()" class="flex-1 py-2.5 rounded-xl bg-amber-500 text-white font-bold hover:bg-amber-600">Xác nhận chuyển</button>
    </div>
  </div>
</div>

<div id="dischargeModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 text-sm shadow-xl">
    <div class="flex items-center justify-between border-b pb-3">
      <h3 id="dcModalTitle" class="font-bold text-lg text-[#0F4C81]">Làm thủ tục Xuất viện</h3>
      <button onclick="closeDischargeModal()" class="px-3 py-1.5 rounded-lg border text-sm font-semibold">Đóng</button>
    </div>
    <input id="dc_ma_nhap_vien" type="hidden">
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Hình thức / Kết quả ra viện</label>
      <select id="dc_kieu" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white">
        <option value="khoi_phuc">Khỏi bệnh / Hồi phục hoàn toàn</option>
        <option value="on_dinh_ra_vien">Đỡ / Giảm bệnh, ổn định cho về</option>
        <option value="chuyen_vien">Chuyển tuyến / Chuyển bệnh viện khác</option>
        <option value="tu_xin_ra">Người nhà tự xin ra viện</option>
        <option value="trai_chi_dinh">Ra viện trái chỉ định</option>
        <option value="tu_vong">Tử vong</option>
      </select>
    </div>
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Tình trạng người bệnh lúc ra viện (bắt buộc)</label>
      <input id="dc_tinh_trang" value="Tỉnh táo, sinh hiệu ổn định" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white">
    </div>
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Lời dặn của bác sĩ &amp; Hẹn tái khám</label>
      <textarea id="dc_loi_dan" rows="3" placeholder="Uống thuốc đúng giờ, tái khám sau 7 ngày hoặc khi có dấu hiệu bất thường..." class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white"></textarea>
    </div>
    <div class="flex gap-3 pt-2">
      <button onclick="closeDischargeModal()" class="flex-1 py-2.5 rounded-xl border font-semibold">Hủy bỏ</button>
      <button onclick="submitDischargeModal()" class="flex-1 py-2.5 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">Xác nhận Xuất viện</button>
    </div>
  </div>
</div>

<!-- Modal Cập nhật Xử trí Cấp cứu -->
<div id="emergencyOutcomeModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-xl w-full p-5 space-y-3 text-xs shadow-xl max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between border-b pb-2.5">
      <h3 id="eoModalTitle" class="font-bold text-base text-rose-700">Cập nhật Xử trí &amp; Kết quả Cấp cứu</h3>
      <button onclick="closeEmergencyOutcomeModal()" class="px-3 py-1 rounded-lg border text-xs font-semibold">Đóng</button>
    </div>
    <input id="eo_id" type="hidden">
    <div id="eoCaseSummary" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1 text-slate-700"></div>
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Hướng xử trí tiếp theo / Kết quả cấp cứu *</label>
      <select id="eo_ket_qua" onchange="toggleEmergencyBedSelect()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold">
        <option value="dang_cap_cuu">Đang tiếp tục theo dõi &amp; cấp cứu</option>
        <option value="cho_ve">Đã ổn định — Cho bệnh nhân xuất viện về nhà</option>
        <option value="nhap_vien">Chuyển vào Khoa Nội trú điều trị tiếp</option>
        <option value="chuyen_vien">Chuyển lên bệnh viện tuyến trên</option>
        <option value="tu_vong">Tử vong</option>
      </select>
    </div>
    <div id="eo_bed_box" class="hidden p-3 rounded-xl bg-sky-50 border border-sky-200 space-y-1.5">
      <label class="block font-semibold text-[#0F4C81]">Chọn Phòng &amp; Giường để chuyển vào Nội trú ngay</label>
      <select id="eo_bed" class="w-full px-3 py-2 rounded-xl border border-sky-300 bg-white"></select>
    </div>
    <div id="eo_transfer_box" class="hidden p-3.5 rounded-xl bg-purple-50 border border-purple-200 space-y-2.5">
      <div class="font-bold text-purple-900">Thông tin Hồ sơ Chuyển tuyến / Chuyển bệnh viện (Chuẩn Bộ Y tế &amp; BHYT)</div>
      <div class="grid md:grid-cols-2 gap-2">
        <div>
          <label class="block font-semibold text-purple-900 mb-1">Bệnh viện tiếp nhận (tuyến trên) *</label>
          <input id="eo_transfer_hospital" placeholder="VD: Bệnh viện Chợ Rẫy" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white">
        </div>
        <div>
          <label class="block font-semibold text-purple-900 mb-1">Khoa tiếp nhận ngoại viện</label>
          <input id="eo_transfer_dept" value="Khoa Cấp cứu" placeholder="VD: Tim mạch Can thiệp / Ngoại Thần kinh" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white">
        </div>
      </div>
      <div class="flex flex-wrap gap-1 text-[11px]">
        <button type="button" onclick="setTransferHospital('Bệnh viện Chợ Rẫy', 'Khoa Cấp cứu / Hồi sức')" class="px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800 hover:bg-purple-100">BV Chợ Rẫy</button>
        <button type="button" onclick="setTransferHospital('Bệnh viện Nhân dân 115', 'Trung tâm Đột quỵ / Tim mạch')" class="px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800 hover:bg-purple-100">BV Nhân dân 115</button>
        <button type="button" onclick="setTransferHospital('Bệnh viện Đại học Y Dược TP.HCM', 'Khoa Cấp cứu / Tim mạch Can thiệp')" class="px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800 hover:bg-purple-100">BV Đại học Y Dược</button>
        <button type="button" onclick="setTransferHospital('Bệnh viện Nhi Đồng 1', 'Khoa Cấp cứu Nhi')" class="px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800 hover:bg-purple-100">BV Nhi Đồng 1</button>
        <button type="button" onclick="setTransferHospital('Bệnh viện Từ Dũ', 'Khoa Cấp cứu Sản')" class="px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800 hover:bg-purple-100">BV Từ Dũ</button>
      </div>
      <div class="grid md:grid-cols-2 gap-2">
        <div>
          <label class="block font-semibold text-purple-900 mb-1">Phương tiện vận chuyển &amp; Kíp hộ tống</label>
          <select id="eo_transfer_vehicle" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white">
            <option value="Xe cứu thương bệnh viện (có BS + ĐD hộ tống)">Xe cứu thương bệnh viện (có BS + ĐD hộ tống)</option>
            <option value="Xe cứu thương ICU có máy thở & Monitor">Xe cứu thương ICU có máy thở &amp; Monitor</option>
            <option value="Xe cấp cứu 115">Xe cấp cứu 115</option>
            <option value="Xe gia đình tự túc">Xe gia đình tự túc</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-purple-900 mb-1">Lý do chuyển tuyến (Chuẩn BHYT)</label>
          <select id="eo_transfer_reason" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white">
            <option value="Đủ điều kiện chuyển tuyến — Vượt khả năng chuyên môn kỹ thuật">Đủ điều kiện chuyển tuyến (Đúng tuyến BHYT)</option>
            <option value="Cần phẫu thuật / can thiệp kỹ thuật cao tuyến trên">Cần phẫu thuật / can thiệp kỹ thuật cao</option>
            <option value="Theo yêu cầu của người bệnh / gia đình">Theo yêu cầu của người bệnh / gia đình</option>
          </select>
        </div>
      </div>
      <div>
        <label class="block font-semibold text-purple-900 mb-1">Tóm tắt dấu hiệu lâm sàng &amp; Tình trạng lúc chuyển viện</label>
        <textarea id="eo_transfer_summary" rows="2" placeholder="Sinh hiệu, Glasgow, triệu chứng chính, thuốc đã tiêm/truyền trước khi chuyển..." class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white"></textarea>
      </div>
    </div>
    <div id="eo_release_notice" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-medium"></div>
    <div>
      <label class="block font-semibold text-slate-700 mb-1">Chẩn đoán, xử trí y khoa &amp; dặn dò của Bác sĩ *</label>
      <textarea id="eo_xu_tri" rows="3" placeholder="VD: Đã truyền dịch, xử lý vết thương, sinh hiệu ổn định (M 84, HA 120/80, SpO2 98%). Cho về kê đơn ngoại trú &amp; hẹn tái khám sau 3 ngày..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></textarea>
      <div class="flex flex-wrap gap-1 mt-1.5 text-[11px]">
        <button type="button" onclick="appendEoNote('Sinh hiệu đã ổn định, cho xuất viện về nhà, kê đơn ngoại trú & hẹn tái khám')" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800">+ Ổn định cho về</button>
        <button type="button" onclick="appendEoNote('Cần theo dõi sát & điều trị nội trú chuyên sâu, chuyển bàn giao Điều dưỡng khoa')" class="px-2 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-800">+ Chuyển Nội trú</button>
        <button type="button" onclick="appendEoNote('Tình trạng nặng vượt tuyến, đã ổn định bước đầu và chuyển bệnh viện tuyến trên')" class="px-2 py-0.5 rounded bg-purple-50 border border-purple-200 text-purple-800">+ Chuyển tuyến</button>
      </div>
    </div>
    <div class="flex gap-2.5 pt-2 border-t">
      <button onclick="closeEmergencyOutcomeModal()" class="flex-1 py-2.5 rounded-xl border font-semibold">Hủy bỏ</button>
      <button onclick="submitEmergencyOutcomeModal()" class="flex-1 py-2.5 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700">Lưu Xử trí &amp; Kết thúc ca</button>
    </div>
  </div>
</div>

<!-- Modal xem chi tiết hồ sơ -->
<div id="recordModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[85vh] overflow-y-auto p-6 space-y-3 text-sm">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-base">Chi tiết Hồ sơ bệnh án</h3>
      <button onclick="document.getElementById('recordModal').classList.add('hidden')" class="px-3 py-1 rounded-lg border text-xs">Đóng</button>
    </div>
    <div id="recordModalBody" class="space-y-3 text-xs"></div>
  </div>
</div>
@endsection

@section('scripts')
<script>
window._appointments = [];
window._appointmentsById = {};
window._diseasesLoaded = false;
window._medicines = [];
window._servicesLoaded = false;
window._rxCounter = 0;

function getTodayStr() {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

document.addEventListener('DOMContentLoaded', () => {
  const fd = document.getElementById('filterDate');
  if (fd && !fd.value) fd.value = getTodayStr();
});

async function loadStaticData() {
  if (!window._departmentsLoaded) {
    api('/bacsi/khoa').then(kr => {
      const kSel = document.getElementById('ck_den_khoa');
      const kRows = kr?.data || [];
      if (kSel && kRows.length > 0) {
        kSel.innerHTML = '<option value="">-- Chọn Khoa chuyển đến --</option>' +
          kRows.map(k => `<option value="${k.MaKhoa}">${k.TenKhoa}</option>`).join('');
        window._departmentsLoaded = true;
      }
    }).catch(() => {});
  }
  if (!window._diseasesLoaded) {
    const res = await api('/bacsi/benh');
    const rows = res?.data || [];
    const sel = document.getElementById('bs_benh');
    if (sel && rows.length > 0) {
      const cur = sel.value;
      sel.innerHTML = '<option value="">-- Chọn bệnh lý --</option>' +
        rows.map(b => `<option value="${b.MaBenh}">${b.TenBenh}</option>`).join('');
      if (cur) sel.value = cur;
      window._diseasesLoaded = true;
    }
  }
  if (window._medicines.length === 0) {
    const res = await api('/bacsi/thuoc');
    window._medicines = res?.data || [];
  }
  if (!window._servicesLoaded) {
    const res = await api('/bacsi/all-services');
    const rows = res?.data || [];
    const box = document.getElementById('clsServicesBox');
    if (box) {
      box.innerHTML = rows.length === 0 ? '<p class="text-slate-400">Không có dịch vụ CLS.</p>' : rows.map(s => `
        <label class="flex items-center justify-between gap-2 p-1.5 rounded hover:bg-white cursor-pointer">
          <span class="flex items-center gap-2"><input type="checkbox" name="cls_svc" value="${s.MaDichVu}"> ${s.TenDichVu}</span>
          <span class="text-slate-500">${Number(s.Gia || 0).toLocaleString('vi-VN')}đ</span>
        </label>`).join('');
      window._servicesLoaded = true;
    }
  }
}

async function init() {
  const dateEl = document.getElementById('filterDate');
  const selectedDate = (dateEl && dateEl.value) ? dateEl.value : getTodayStr();
  if (dateEl && !dateEl.value) dateEl.value = selectedDate;

  const [lk, al] = await Promise.all([
    api(`/bacsi/lich-kham?ngay_bat_dau=${selectedDate}&ngay_ket_thuc=${selectedDate}`),
    api('/bacsi/critical-alerts')
  ]);

  const schedules = lk?.data || [];
  window._doctorInfo = lk?.doctor_info || null;
  window._todaySchedules = schedules;
  window._appointments = schedules.flatMap(s =>
    (s.LichKham || []).map(item => ({
      ...item,
      TenCa: s.TenCa ?? '',
      GioBatDau: s.GioBatDau ?? '',
      GioKetThuc: s.GioKetThuc ?? '',
      TenPhong: s.TenPhong ?? '',
      KhuPhong: s.KhuPhong ?? '',
      TenKhoaPhong: s.TenKhoaPhong ?? ''
    }))
  );
  const statusOrder = { examining: 0, confirmed: 1, cho_ket_qua_xn: 2, completed: 3, 'no-show': 4, vang_mat: 4 };
  window._appointments.sort((a, b) => {
    const oa = statusOrder[a.TrangThai] ?? 9;
    const ob = statusOrder[b.TrangThai] ?? 9;
    if (oa !== ob) return oa - ob;
    return (a.SoThuTu ?? 9999) - (b.SoThuTu ?? 9999);
  });
  window._appointmentsById = Object.fromEntries(window._appointments.map(a => [a.MaLichKham, a]));
  renderAppointments();

  const alerts = al?.data || [];
  document.getElementById('bs_kpi_total').textContent = window._appointments.length;
  document.getElementById('bs_kpi_wait').textContent = window._appointments.filter(a => a.TrangThai === 'confirmed').length;
  document.getElementById('bs_kpi_active').textContent = window._appointments.filter(a => ['examining', 'cho_ket_qua_xn'].includes(a.TrangThai)).length;
  document.getElementById('bs_kpi_done').textContent = `${window._appointments.filter(a => a.TrangThai === 'completed').length} / ${alerts.length}`;
  document.getElementById('alertsBox').innerHTML = alerts.length === 0 ? '<p class="text-slate-500">Không có cảnh báo giá trị nguy hiểm.</p>' : alerts.map(a => `
    <div class="p-3 rounded-xl bg-red-50 border border-red-200 flex justify-between items-center">
      <span><strong>${a.TenBenhNhan}</strong> • Phiếu #${a.MaPhieu}</span>
      <button onclick="ack(${a.MaPhieu})" class="px-3 py-1 rounded bg-red-600 text-white text-xs">ACK (Đã xem)</button>
    </div>`).join('');

  const ntLkSel = document.getElementById('nt_lk_select');
  if (ntLkSel) {
    const curLk = ntLkSel.value || document.getElementById('bs_lk')?.value || '';
    ntLkSel.innerHTML = '<option value="">-- Chọn bệnh nhân khám hôm nay --</option>' +
      (window._appointments || []).map(a => `<option value="${a.MaLichKham}">STT #${a.SoThuTu ?? '--'} — ${a.TenBenhNhan || 'Bệnh nhân'} (${a.ma_so_kham || '#LK ' + a.MaLichKham})</option>`).join('');
    if (curLk) ntLkSel.value = String(curLk);
  }

  // Nếu đang mở sẵn tab Nội trú/Cấp cứu thì cập nhật lại luôn
  const inpSec = document.getElementById('sec-inpatient');
  if (inpSec && !inpSec.classList.contains('hidden')) {
    await loadInpatientAndEmergency();
  }
}

window._bsLoadedTabs = {};

async function ensureExamResourcesLoaded() {
  if (window._bsLoadedTabs.exam) return;
  window._bsLoadedTabs.exam = true;
  await Promise.all([
    loadStaticData(),
    loadDoctorTemplates()
  ]);
  initSecondaryIcdOptions();
  pollClsRealtime();
}

async function loadInpatientAndEmergency() {
  const [inp, beds, cc] = await Promise.all([
    api('/noi-tru/danh-sach'),
    api('/noi-tru/giuong-trong'),
    api('/cap-cuu/danh-sach')
  ]);

  const freeBeds = beds?.data || [];
  const bedSel = document.getElementById('nt_bed');
  if (bedSel) {
    const curBed = bedSel.value;
    bedSel.innerHTML = '<option value="">-- Chọn giường trống --</option>' +
      freeBeds.map(b => `<option value="${b.MaGiuong}">Giường #${b.MaGiuong} — ${b.TenPhong ?? 'Phòng'} (${b.tang ? b.tang + ' · ' : ''}${b.TenKhoa ?? 'Nội trú'} · ${b.LoaiPhong ?? ''} · ${Number(b.GiaPhong || 0).toLocaleString('vi-VN')}đ/ngày)</option>`).join('');
    if (curBed) bedSel.value = curBed;
  }

  const list = inp?.data || [];
  window._bsInpatients = list;
  const cleaningBeds = beds?.cleaning_beds || [];
  const icuVipFree = freeBeds.filter(b => /icu|hồi sức|vip|cấp cứu/i.test((b.LoaiPhong || '') + ' ' + (b.TenPhong || ''))).length;
  const setInpTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setInpTxt('bs_inp_kpi_active', list.length);
  setInpTxt('bs_inp_kpi_free', freeBeds.length);
  setInpTxt('bs_inp_kpi_icu', icuVipFree);
  setInpTxt('bs_inp_kpi_clean', cleaningBeds.length);
  setInpTxt('bsTabInpCount', list.length);

  const inpDeptSel = document.getElementById('bs_inp_dept');
  if (inpDeptSel) {
    const prevD = inpDeptSel.value;
    const depts = [...new Set(list.map(n => n.TenKhoa).filter(Boolean))].sort();
    inpDeptSel.innerHTML = '<option value="">Tất cả Khoa (' + depts.length + ')</option>' +
      depts.map(d => `<option value="${d}">${d}</option>`).join('');
    if (prevD && depts.includes(prevD)) inpDeptSel.value = prevD;
  }
  renderInpatientList();

  const ccList = cc?.data || [];
  const activeErCnt = ccList.filter(e => e.ket_qua_dieu_tri === 'dang_cap_cuu').length;
  setInpTxt('bsTabErCount', activeErCnt);
  window._bsEmergencyCases = ccList;
  const activeEr = ccList.filter(e => e.ket_qua_dieu_tri === 'dang_cap_cuu');
  const setErTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setErTxt('bs_er_red', activeEr.filter(e => e.mau_triage === 'do').length);
  setErTxt('bs_er_yellow', activeEr.filter(e => e.mau_triage === 'vang').length);
  setErTxt('bs_er_active', activeEr.length);
  setErTxt('bs_er_done', ccList.length - activeEr.length);
  renderDoctorEmergencyList();
}

window.onRoleSectionActivated = function(sectionId) {
  if (sectionId === 'sec-exam') {
    ensureExamResourcesLoaded();
  } else if (sectionId === 'sec-inpatient') {
    if (!window._bsLoadedTabs.inpatient) {
      window._bsLoadedTabs.inpatient = true;
      loadInpatientAndEmergency();
    }
  } else if (sectionId === 'sec-duty') {
    if (!window._bsLoadedTabs.duty) {
      window._bsLoadedTabs.duty = true;
      loadDutyRoster();
    }
  } else if (sectionId === 'sec-tuvan') {
    if (!window._bsLoadedTabs.tuvan) {
      window._bsLoadedTabs.tuvan = true;
      loadTuVanList();
    }
  } else if (sectionId === 'sec-attendance') {
    if (!window._bsLoadedTabs.attendance) {
      window._bsLoadedTabs.attendance = true;
      initDoctorAttendanceFilter();
      loadDoctorAttendance();
    }
  } else if (sectionId === 'sec-kpi') {
    if (!window._bsLoadedTabs.kpi) {
      window._bsLoadedTabs.kpi = true;
      loadDoctorKpiAndReviews();
    }
  } else if (sectionId === 'sec-leave') {
    if (!window._bsLoadedTabs.leave) {
      window._bsLoadedTabs.leave = true;
      loadLeaveRequests();
    }
  } else if (sectionId === 'sec-dept-zone') {
    if (!window._bsLoadedTabs.deptZone) {
      window._bsLoadedTabs.deptZone = true;
      loadDoctorDeptZones();
    }
  } else if (sectionId === 'sec-chief') {
    if (!window._bsLoadedTabs.chief) {
      window._bsLoadedTabs.chief = true;
      loadChiefDashboard();
    }
  }
};

function switchInpatientErTab(tab) {
  const inpPane = document.getElementById('bsPaneInpatient');
  const erPane = document.getElementById('bsPaneEmergency');
  const inpBtn = document.getElementById('bsTabInpBtn');
  const erBtn = document.getElementById('bsTabErBtn');
  if (!inpPane || !erPane) return;
  const isInp = tab === 'inpatient';
  inpPane.classList.toggle('hidden', !isInp);
  erPane.classList.toggle('hidden', isInp);
  if (inpBtn) {
    inpBtn.className = isInp
      ? 'px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold text-xs flex items-center gap-2'
      : 'px-4 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-xs flex items-center gap-2';
  }
  if (erBtn) {
    erBtn.className = !isInp
      ? 'px-4 py-2 rounded-xl bg-rose-600 text-white font-bold text-xs flex items-center gap-2'
      : 'px-4 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-bold text-xs flex items-center gap-2';
  }
}

function renderInpatientList() {
  const box = document.getElementById('inpatientBox');
  if (!box) return;
  const all = window._bsInpatients || [];
  const q = (document.getElementById('bs_inp_q')?.value || '').trim().toLowerCase();
  const dept = document.getElementById('bs_inp_dept')?.value || '';
  const src = document.getElementById('bs_inp_source')?.value || '';

  const rows = all.filter(n => {
    if (dept && n.TenKhoa !== dept) return false;
    if (src && n.nguon_nhap_vien !== src) return false;
    if (q) {
      const hay = `${n.MaNhapVien} ${n.TenBenhNhan || ''} ${n.sdt || ''} ${n.ma_so_kham || ''} ${n.BHYT || ''} ${n.TenPhong || ''} ${n.MaGiuong || ''} ${n.TenKhoa || ''} ${n.ma_icd10_chinh || ''} ${n.LyDo || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  const cntEl = document.getElementById('bsInpListCount');
  if (cntEl) cntEl.textContent = rows.length;

  if (!rows.length) {
    box.innerHTML = '<div class="p-6 text-center text-slate-400 rounded-xl border border-dashed">Không có bệnh nhân nội trú nào phù hợp bộ lọc.</div>';
    return;
  }

  const srcMap = { cap_cuu: ['Cấp cứu / Đột xuất', 'bg-red-100 text-red-800'], ngoai_tru: ['Ngoại trú', 'bg-sky-100 text-sky-800'], chuyen_vien: ['Chuyển viện', 'bg-purple-100 text-purple-800'], ke_hoach: ['Kế hoạch', 'bg-slate-100 text-slate-700'] };

  box.innerHTML = rows.map(n => {
    const [srcLbl, srcCls] = srcMap[n.nguon_nhap_vien] || ['Nội trú', 'bg-slate-100 text-slate-700'];
    const safeName = (n.TenBenhNhan || '').replace(/'/g, "\\'");
    return `
      <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 hover:border-sky-300 space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2 py-0.5 rounded-lg bg-[#0F4C81] text-white font-extrabold">#NV-${n.MaNhapVien}</span>
            <strong class="text-sm text-slate-900">${n.TenBenhNhan || 'Bệnh nhân'}</strong>
            ${n.ma_so_kham ? `<span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200 font-bold">${n.ma_so_kham}</span>` : ''}
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${srcCls}">${srcLbl}</span>
            ${n.ma_icd10_chinh ? `<span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 font-bold text-[10px]">ICD-10: ${n.ma_icd10_chinh}</span>` : ''}
            ${n.BHYT ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">BHYT: ${n.BHYT}</span>` : '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px]">Dịch vụ</span>'}
          </div>
          <div class="flex flex-wrap items-center gap-1.5 shrink-0">
            ${n.MaBenhNhan ? `<button type="button" onclick="openPatient360(${n.MaBenhNhan})" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Hồ sơ 360°</button>` : ''}
            ${n.MaBenhNhan ? `<button type="button" onclick="openMedicalBook(${n.MaBenhNhan})" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold">Sổ khám</button>` : ''}
            <button type="button" onclick="openInpatientJournalModal(${n.MaNhapVien}, '${safeName}')" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold hover:opacity-95">Diễn biến &amp; Y lệnh</button>
            <button type="button" onclick="openTransferBedModal(${n.MaNhapVien}, '${safeName}')" class="px-2.5 py-1.5 rounded-lg bg-amber-500 text-white font-bold hover:bg-amber-600">Chuyển giường</button>
            <button type="button" onclick="openDischargeModal(${n.MaNhapVien}, '${safeName}')" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Xuất viện</button>
          </div>
        </div>
        <div class="grid md:grid-cols-3 gap-2.5 bg-white rounded-xl p-2.5 border border-slate-200/80 text-[11px]">
          <div class="space-y-0.5 text-slate-700">
            <div><strong>Vị trí:</strong> ${n.tang ? n.tang + ' • ' : ''}${n.TenKhoa || 'Nội trú'}</div>
            <div><strong>Phòng / Giường:</strong> <strong class="text-[#0F4C81]">${n.TenPhong ?? 'Phòng'} — Giường #${n.MaGiuong}</strong></div>
            <div class="text-slate-500">${n.LoaiPhong || '-'} • ${Number(n.GiaPhong || 0).toLocaleString('vi-VN')}đ/ngày</div>
          </div>
          <div class="space-y-0.5 text-slate-700">
            <div><strong>Hành chính:</strong> ${n.gioitinh || '-'} • NS: ${n.ngaysinh || '-'}</div>
            <div><strong>SĐT:</strong> ${n.sdt || '-'} • <strong>CCCD:</strong> ${n.cccd || '-'}</div>
            <div class="text-slate-500"><strong>Ngày nhập:</strong> ${n.NgayNhap ? String(n.NgayNhap).slice(0, 16) : '-'}</div>
          </div>
          <div class="space-y-0.5 text-slate-700">
            <div><strong>Lý do / Chẩn đoán vào viện:</strong></div>
            <div class="text-slate-800">${n.LyDo || '-'}</div>
          </div>
        </div>
      </div>`;
  }).join('');
}

function renderDoctorEmergencyList() {
  const box = document.getElementById('emergencyBox');
  if (!box) return;
  const ccList = window._bsEmergencyCases || [];
  const fTriage = document.getElementById('bs_er_triage')?.value || 'all';
  const fStatus = document.getElementById('bs_er_status')?.value || 'dang_cap_cuu';
  const q = (document.getElementById('bs_er_q')?.value || '').trim().toLowerCase();

  const rows = ccList.filter(e => {
    if (fTriage !== 'all' && e.mau_triage !== fTriage) return false;
    if (fStatus !== 'all' && e.ket_qua_dieu_tri !== fStatus) return false;
    if (q) {
      const hay = `${e.id} ${e.TenBenhNhan || ''} ${e.TenPhong || ''} ${e.MaGiuong || ''} ${e.mo_ta_ban_dau || ''} ${e.xu_tri_ban_dau || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  const triageBadge = {
    do: ['ĐỎ — NGUY KỊCH', 'bg-red-600 text-white border-red-700'],
    vang: ['VÀNG — KHẨN CẤP', 'bg-amber-500 text-white border-amber-600'],
    xanh: ['XANH — ỔN ĐỊNH', 'bg-emerald-600 text-white border-emerald-700'],
    den: ['ĐEN — NGƯNG TUẦN HOÀN', 'bg-slate-800 text-white border-slate-900']
  };
  const outcomeLabel = {
    dang_cap_cuu: 'Đang cấp cứu',
    cho_ve: 'Đã xuất viện (Cho về)',
    nhap_vien: 'Đã chuyển Nội trú',
    chuyen_vien: 'Đã chuyển tuyến trên',
    tu_vong: 'Tử vong'
  };

  box.innerHTML = rows.length === 0 ? '<p class="text-slate-500 text-xs p-3 text-center">Không có ca cấp cứu nào phù hợp bộ lọc.</p>' : rows.map(e => {
    const [tLabel, tCls] = triageBadge[e.mau_triage] || ['PHÂN LOẠI', 'bg-slate-100 text-slate-700 border-slate-300'];
    const critical = (e.spo2 && e.spo2 < 92) || (e.huyet_ap_tam_thu && (e.huyet_ap_tam_thu < 90 || e.huyet_ap_tam_thu >= 180)) || (e.diem_glasgow && e.diem_glasgow <= 8);
    return `
    <div class="p-4 rounded-2xl border-2 ${e.mau_triage === 'do' && e.ket_qua_dieu_tri === 'dang_cap_cuu' ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-white'} space-y-2 text-xs">
      <div class="flex flex-wrap justify-between items-start gap-2">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <span class="font-extrabold text-sm text-[#0F4C81]">#CC-${e.id} • ${e.TenBenhNhan ?? 'Bệnh nhân'}</span>
            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${tCls}">${tLabel}</span>
            ${e.la_benh_nhan_chua_ro ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Vô danh</span>' : ''}
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">${outcomeLabel[e.ket_qua_dieu_tri] || e.ket_qua_dieu_tri}</span>
          </div>
          <div class="text-[11px] text-slate-500 mt-0.5">
            ${e.ma_so_kham ? e.ma_so_kham + ' • ' : ''}${e.hinh_thuc_den || 'Cấp cứu'} • Tiếp nhận: ${String(e.thoi_diem_tiep_nhan || '').slice(0, 16)}
            • ${e.MaGiuong ? `<strong>Giường #${e.MaGiuong} (${e.TenPhong || ''})</strong>` : 'Băng ca CC'}
            ${e.TenBacSi ? ` • BS: <strong>${e.TenBacSi}</strong>` : ''}
          </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          ${e.MaBenhNhan ? `<button onclick="openPatient360(${e.MaBenhNhan})" class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Hồ sơ 360°</button>` : ''}
          ${e.ket_qua_dieu_tri === 'chuyen_vien' ? `<button onclick="printDoctorReferralSlip(${e.id})" class="px-3 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold">In Giấy Chuyển Tuyến</button>` : ''}
          <button onclick="printDoctorEmergencySlip(${e.id})" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">In phiếu</button>
          <button onclick="openEmergencyOutcomeModal(${e.id})" class="px-3.5 py-1.5 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700">Xử trí &amp; Kết thúc ca</button>
        </div>
      </div>
      ${e.ket_qua_dieu_tri === 'chuyen_vien' && e.benh_vien_chuyen_den ? `
      <div class="rounded-xl border border-purple-200 bg-purple-50 px-3 py-2 text-purple-900">
        <strong>Chuyển viện (#CV-${e.ma_phieu_chuyen_vien || e.id}):</strong> Đến <strong>${e.benh_vien_chuyen_den}</strong>${e.khoa_ngoai_vien ? ' — ' + e.khoa_ngoai_vien : ''} • <strong>Phương tiện:</strong> ${e.phuong_tien_van_chuyen || '-'} • <strong>Lý do:</strong> ${e.ly_do_chuyen_vien || '-'}
      </div>` : ''}
      <div class="grid md:grid-cols-2 gap-2 bg-white/80 rounded-xl p-2.5 border border-slate-200/80">
        <div>
          <span class="font-semibold text-slate-600">Sinh hiệu:</span>
          <span class="${critical ? 'text-red-700 font-bold' : 'text-slate-800'}">
            Mạch ${e.nhip_tim ?? '-'} • SpO2 ${e.spo2 ?? '-'}% • HA ${e.huyet_ap_tam_thu ?? '-'}/${e.huyet_ap_tam_truong ?? '-'} • T ${e.nhiet_do ?? '-'}°C • NT ${e.nhip_tho ?? '-'}
          </span>
          ${e.diem_glasgow ? `<div class="mt-0.5 font-semibold ${e.diem_glasgow <= 8 ? 'text-red-700' : 'text-slate-700'}">Glasgow: ${e.diem_glasgow}/15 (E${e.glasgow_mo_mat}V${e.glasgow_loi_noi}M${e.glasgow_van_dong})</div>` : ''}
          ${e.tien_su_di_ung ? `<div class="text-red-700 font-semibold mt-0.5">⚠ Dị ứng: ${e.tien_su_di_ung}</div>` : ''}
        </div>
        <div>
          ${e.mo_ta_ban_dau ? `<div><span class="font-semibold text-slate-600">Triệu chứng:</span> ${e.mo_ta_ban_dau}</div>` : ''}
          ${e.xu_tri_ban_dau ? `<div class="mt-1 whitespace-pre-line text-teal-800"><span class="font-semibold text-slate-600">Diễn biến &amp; Xử trí:</span> ${e.xu_tri_ban_dau}</div>` : ''}
        </div>
      </div>
    </div>`;
  }).join('');
}

function bsVitalSummaryHtml(sh) {
  if (!sh) {
    return `<span class="inline-block px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold">Chưa đo sinh hiệu</span>`;
  }
  const alerts = [];
  if (sh.nhiet_do && (sh.nhiet_do >= 38.5 || sh.nhiet_do < 35.5)) alerts.push(`Nhiệt độ ${sh.nhiet_do}°C`);
  if (sh.spo2 && sh.spo2 < 94) alerts.push(`SpO2 ${sh.spo2}%`);
  if (sh.huyet_ap_tam_thu && (sh.huyet_ap_tam_thu >= 160 || sh.huyet_ap_tam_thu < 90)) alerts.push(`HA ${sh.huyet_ap_tam_thu}/${sh.huyet_ap_tam_truong ?? '-'}`);
  if (sh.nhip_tim && (sh.nhip_tim > 110 || sh.nhip_tim < 55)) alerts.push(`Mạch ${sh.nhip_tim}`);

  return `
    <div class="space-y-1">
      <div class="flex flex-wrap items-center gap-1">
        <span class="px-2 py-0.5 rounded-full ${alerts.length ? 'bg-red-100 text-red-800 border border-red-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'} text-[10px] font-bold">${alerts.length ? '⚠ Sinh hiệu bất thường' : '✓ Đã đo sinh hiệu'}</span>
        ${sh.bmi ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">BMI: ${sh.bmi}</span>` : ''}
      </div>
      <div class="text-[11px] ${alerts.length ? 'text-red-700 font-semibold' : 'text-slate-600'} leading-snug">
        T: ${sh.nhiet_do ?? '-'}°C • HA: ${sh.huyet_ap_tam_thu ?? '-'}/${sh.huyet_ap_tam_truong ?? '-'} • Mạch: ${sh.nhip_tim ?? '-'} • SpO2: ${sh.spo2 ?? '-'}%${sh.nhip_tho ? ` • NT: ${sh.nhip_tho}` : ''}${sh.can_nang ? ` • ${sh.can_nang}kg/${sh.chieu_cao ?? '-'}cm` : ''}
      </div>
    </div>`;
}

function fmtTimeLocal(ts) {
  if (!ts) return '';
  const s = String(ts).trim();
  if (/^\d{4}-\d{2}-\d{2}T/.test(s) || s.endsWith('Z')) {
    const d = new Date(s);
    if (!Number.isNaN(d.getTime())) {
      return d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', hour12: false });
    }
  }
  return s.length >= 16 ? s.slice(11, 16) : s;
}

function bsStatusMeta(st, checkedIn) {
  switch (st) {
    case 'examining': return { label: 'Đang khám', cls: 'bg-sky-600 text-white font-bold' };
    case 'cho_ket_qua_xn': return { label: 'Chờ kết quả CLS', cls: 'bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold' };
    case 'pending': return checkedIn
      ? { label: 'Đã tiếp nhận · Chờ gọi', cls: 'bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold' }
      : { label: 'Chờ xác nhận', cls: 'bg-amber-100 text-amber-800 border border-amber-200 font-semibold' };
    case 'confirmed': return checkedIn
      ? { label: 'Đã cấp STT · Chờ gọi', cls: 'bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold' }
      : { label: 'Đã cấp STT · Sẵn sàng', cls: 'bg-teal-100 text-teal-800 border border-teal-200 font-bold' };
    case 'completed': return { label: 'Đã khám xong', cls: 'bg-emerald-600 text-white font-bold' };
    case 'no-show':
    case 'vang_mat': return { label: 'Vắng mặt', cls: 'bg-slate-200 text-slate-700 font-semibold' };
    default: return { label: st || '-', cls: 'bg-slate-100 text-slate-700' };
  }
}

function renderAppointments() {
  const all = window._appointments || [];
  const schedules = window._todaySchedules || [];
  const doc = window._doctorInfo || {};
  const selectedDate = document.getElementById('filterDate')?.value || getTodayStr();

  // 1. Render Thông tin Phòng · Khu · Khoa · Ca làm việc hôm nay
  const hdrTitle = document.getElementById('bsWorkHeaderTitle');
  const locMeta = document.getElementById('bsWorkLocationMeta');
  const shiftCards = document.getElementById('bsShiftCardsRow');
  const shiftSel = document.getElementById('filterShift');

  const uniqueRooms = [...new Set(schedules.map(s => s.TenPhong).filter(Boolean))];
  const uniqueZones = [...new Set(schedules.map(s => s.KhuPhong).filter(Boolean))];
  const uniqueDepts = [...new Set(schedules.map(s => s.TenKhoaPhong).filter(Boolean))];
  const deptName = uniqueDepts[0] || doc.TenKhoa || 'Chưa phân khoa';
  const roomName = uniqueRooms.length ? uniqueRooms.join(', ') : 'Chưa có phòng trực ngày này';
  const zoneName = uniqueZones.length ? uniqueZones.join(' • ') : (doc.KhuDieuTri ? `${doc.KhuDieuTri} (${doc.TangKhu || ''})` : 'Khu Khám bệnh');

  if (hdrTitle) {
    hdrTitle.textContent = `${doc.BangCap ? doc.BangCap + ' ' : 'BS. '}${doc.HoTen || 'Bác sĩ trực'} — Ngày ${selectedDate}`;
  }
  if (locMeta) {
    locMeta.innerHTML = `
      <span class="px-2.5 py-1 rounded-lg bg-white/20 border border-white/25 font-bold">🏥 Khoa: ${deptName}</span>
      <span class="px-2.5 py-1 rounded-lg bg-white/20 border border-white/25 font-bold">📍 Khu: ${zoneName}</span>
      <span class="px-2.5 py-1 rounded-lg bg-amber-400/95 text-slate-950 font-extrabold">🚪 Phòng khám: ${roomName}</span>
      ${doc.KhuDieuTri ? `<span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/20">🛏 Khu Nội trú phụ trách: ${doc.KhuDieuTri} (${doc.TangKhu || ''})</span>` : ''}`;
  }
  if (shiftCards) {
    if (!schedules.length) {
      shiftCards.innerHTML = `<div class="col-span-full rounded-xl bg-white/10 border border-white/20 px-3 py-2 text-white/90">Ngày <strong>${selectedDate}</strong> chưa có ca làm việc được phân công.</div>`;
    } else {
      shiftCards.innerHTML = schedules.map(s => {
        const lkList = s.LichKham || [];
        const doneCnt = lkList.filter(x => x.TrangThai === 'completed').length;
        const waitCnt = lkList.filter(x => x.TrangThai === 'confirmed' || (x.TrangThai === 'pending' && x.SoThuTu != null)).length;
        return `
          <div class="rounded-xl bg-white/12 border border-white/20 px-3 py-2 flex items-center justify-between gap-2">
            <div>
              <div class="font-extrabold text-white">${s.TenCa || 'Ca khám'} <span class="font-normal text-white/80">(${String(s.GioBatDau || '').slice(0, 5)} – ${String(s.GioKetThuc || '').slice(0, 5)})</span></div>
              <div class="text-[11px] text-sky-100 mt-0.5">${s.TenPhong || '-'} • ${s.KhuPhong || zoneName} • ${s.TenKhoaPhong || deptName}</div>
            </div>
            <div class="text-right shrink-0">
              <div class="font-black text-amber-300 text-sm">${lkList.length} ca</div>
              <div class="text-[10px] text-white/80">Xong: ${doneCnt} · Chờ: ${waitCnt}</div>
            </div>
          </div>`;
      }).join('');
    }
  }
  if (shiftSel) {
    const prevS = shiftSel.value;
    const shiftNames = [...new Set(schedules.map(s => s.TenCa).filter(Boolean))];
    shiftSel.innerHTML = '<option value="">Tất cả ca khám (' + shiftNames.length + ')</option>' +
      shiftNames.map(sn => `<option value="${sn}">${sn}</option>`).join('');
    if (prevS && shiftNames.includes(prevS)) shiftSel.value = prevS;
  }

  // 2. Xác định ĐANG KHÁM HIỆN TẠI & NGƯỜI TIẾP THEO
  const examiningList = all.filter(a => a.TrangThai === 'examining');
  const nowPatient = examiningList[0] || null;
  const waitingSorted = all.filter(a => a.TrangThai === 'confirmed' || (a.TrangThai === 'pending' && a.SoThuTu != null)).sort((a, b) => {
    const prA = a.la_uu_tien ? 0 : 1;
    const prB = b.la_uu_tien ? 0 : 1;
    if (prA !== prB) return prA - prB;
    return (a.SoThuTu ?? 9999) - (b.SoThuTu ?? 9999);
  });
  const nextPatient = waitingSorted[0] || null;

  const nowCard = document.getElementById('bsNowExaminingCard');
  if (nowCard) {
    if (!nowPatient) {
      nowCard.innerHTML = `
        <div class="flex items-center justify-between gap-2 mb-1">
          <span class="px-2.5 py-0.5 rounded-full bg-sky-600 text-white font-bold text-[11px] uppercase">Đang khám hiện tại</span>
          <span class="text-slate-400">Phòng đang trống</span>
        </div>
        <div class="text-slate-600 mt-2">Hiện chưa có bệnh nhân nào trong phòng khám. ${nextPatient ? `Bệnh nhân tiếp theo là <strong>STT #${nextPatient.SoThuTu ?? '--'} — ${nextPatient.TenBenhNhan}</strong>.` : 'Hôm nay chưa có bệnh nhân chờ.'}</div>`;
    } else {
      const sh = nowPatient.SinhHieu;
      const allergy = nowPatient.tien_su_di_ung || sh?.di_ung || '';
      nowCard.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <span class="px-2.5 py-0.5 rounded-full bg-sky-600 text-white font-bold text-[11px] uppercase">● Đang khám hiện tại</span>
          <span class="font-black text-lg text-sky-800">STT #${nowPatient.SoThuTu ?? '--'}</span>
        </div>
        <div class="font-extrabold text-base text-slate-900">${nowPatient.TenBenhNhan} <span class="text-xs font-normal text-slate-500">(${nowPatient.ma_so_kham || '#LK ' + nowPatient.MaLichKham})</span></div>
        <div class="text-slate-600 mt-0.5">${nowPatient.GioiTinh || '-'} • ${nowPatient.Tuoi != null ? nowPatient.Tuoi + ' tuổi' : (nowPatient.NgaySinh || '-')} • SĐT: ${nowPatient.Sdt || '-'} • BHYT: <strong>${nowPatient.BHYT || 'Dịch vụ'}</strong></div>
        <div class="mt-1.5 text-slate-800"><strong>Lý do khám:</strong> ${nowPatient.ly_do_kham || 'Khám bệnh'} ${nowPatient.DichVuKham?.length ? `• <strong>DV:</strong> ${nowPatient.DichVuKham.join(', ')}` : ''}</div>
        ${allergy ? `<div class="mt-1 px-2 py-1 rounded-lg bg-red-100 text-red-800 font-bold">⚠ Tiền sử dị ứng: ${allergy}${nowPatient.nhom_mau ? ' • Nhóm máu: ' + nowPatient.nhom_mau : ''}</div>` : (nowPatient.nhom_mau ? `<div class="mt-1 text-slate-600">Nhóm máu: <strong>${nowPatient.nhom_mau}</strong></div>` : '')}
        <div class="mt-2 p-2 rounded-xl bg-white border border-sky-200">${bsVitalSummaryHtml(sh)}</div>
        <div class="mt-2.5 flex flex-wrap gap-2">
          <button onclick="selectRecord(${nowPatient.MaLichKham})" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">Mở hồ sơ khám bệnh ngay</button>
          <button onclick="viewFullRecord(${nowPatient.MaLichKham})" class="px-3 py-2 rounded-xl bg-white border border-sky-300 text-sky-900 font-semibold hover:bg-sky-100">Xem toàn bộ hồ sơ</button>
        </div>`;
    }
  }

  const nextCard = document.getElementById('bsNextUpCard');
  if (nextCard) {
    if (!nextPatient) {
      nextCard.innerHTML = `
        <div class="flex items-center justify-between gap-2 mb-1">
          <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white font-bold text-[11px] uppercase">Người tiếp theo</span>
          <span class="text-slate-400">Hết hàng đợi</span>
        </div>
        <div class="text-slate-600 mt-2">Hiện không còn bệnh nhân nào đang chờ khám trong ngày ${selectedDate}.</div>`;
    } else {
      const sh = nextPatient.SinhHieu;
      const allergy = nextPatient.tien_su_di_ung || sh?.di_ung || '';
      nextCard.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5">
            <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white font-bold text-[11px] uppercase">▶ Người tiếp theo</span>
            ${nextPatient.ThoiDiemCheckIn ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">Đã có mặt</span>' : '<span class="px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 font-bold text-[10px]">Đã cấp STT · Sẵn sàng gọi</span>'}
            ${nextPatient.la_uu_tien ? '<span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">Ưu tiên</span>' : ''}
          </div>
          <span class="font-black text-lg text-amber-800">STT #${nextPatient.SoThuTu ?? '--'}</span>
        </div>
        <div class="font-extrabold text-base text-slate-900">${nextPatient.TenBenhNhan} <span class="text-xs font-normal text-slate-500">(${nextPatient.ma_so_kham || '#LK ' + nextPatient.MaLichKham})</span></div>
        <div class="text-slate-600 mt-0.5">${nextPatient.GioiTinh || '-'} • ${nextPatient.Tuoi != null ? nextPatient.Tuoi + ' tuổi' : (nextPatient.NgaySinh || '-')} • SĐT: ${nextPatient.Sdt || '-'} • BHYT: <strong>${nextPatient.BHYT || 'Dịch vụ'}</strong></div>
        <div class="mt-1.5 text-slate-800"><strong>Lý do khám:</strong> ${nextPatient.ly_do_kham || 'Khám bệnh'} • <strong>Ca:</strong> ${nextPatient.TenCa || '-'} (${nextPatient.TenPhong || '-'})</div>
        ${allergy ? `<div class="mt-1 text-red-700 font-semibold">⚠ Dị ứng: ${allergy}</div>` : ''}
        <div class="mt-2 p-2 rounded-xl bg-white border border-amber-200">${bsVitalSummaryHtml(sh)}</div>
        <div class="mt-2.5 flex flex-wrap gap-2">
          <button onclick="startExam(${nextPatient.MaLichKham})" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">Mời vào khám ngay</button>
          <button onclick="selectRecord(${nextPatient.MaLichKham})" class="px-3 py-2 rounded-xl bg-white border border-amber-300 text-amber-900 font-semibold hover:bg-amber-100">Xem trước hồ sơ</button>
          <button onclick="markNoShow(${nextPatient.MaLichKham})" class="px-3 py-2 rounded-xl bg-white border border-slate-300 text-slate-600 font-semibold hover:bg-slate-50">Vắng mặt</button>
        </div>`;
    }
  }

  // 3. Cập nhật 4 thẻ KPI tiến độ trong ngày
  const totalCnt = all.length;
  const activeCnt = all.filter(a => ['examining', 'cho_ket_qua_xn'].includes(a.TrangThai)).length;
  const waitList = all.filter(a => a.TrangThai === 'confirmed' || (a.TrangThai === 'pending' && a.SoThuTu != null));
  const waitCheckedIn = waitList.filter(a => !!a.ThoiDiemCheckIn).length;
  const doneCnt = all.filter(a => a.TrangThai === 'completed').length;
  const setQ = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setQ('q_kpi_total', totalCnt);
  setQ('q_kpi_active', activeCnt);
  setQ('q_kpi_wait', `${waitList.length} (${waitCheckedIn}/${waitList.length - waitCheckedIn})`);
  setQ('q_kpi_done', doneCnt);

  const switcher = document.getElementById('bs_patient_switcher');
  if (switcher) {
    const curLk = document.getElementById('bs_lk')?.value || switcher.value;
    switcher.innerHTML = '<option value="">-- Chọn nhanh Bệnh nhân hôm nay (' + all.length + ') --</option>' +
      all.map(a => {
        const stM = bsStatusMeta(a.TrangThai, !!a.ThoiDiemCheckIn);
        return `<option value="${a.MaLichKham}">STT #${a.SoThuTu ?? '--'} • ${a.TenBenhNhan || ''} (${a.ma_so_kham || '#LK ' + a.MaLichKham}) — ${stM.label}</option>`;
      }).join('');
    if (curLk && all.some(a => String(a.MaLichKham) === String(curLk))) {
      switcher.value = String(curLk);
    }
  }

  // 4. Lọc danh sách theo trạng thái, ca khám, từ khóa
  const statusFilter = document.getElementById('filterStatus')?.value || '';
  const shiftFilter = document.getElementById('filterShift')?.value || '';
  const q = (document.getElementById('bs_queue_q')?.value || '').trim().toLowerCase();

  const filtered = all.filter(a => {
    if (statusFilter && a.TrangThai !== statusFilter) return false;
    if (shiftFilter && a.TenCa !== shiftFilter) return false;
    if (q) {
      const hay = `${a.SoThuTu ?? ''} ${a.MaLichKham} ${a.TenBenhNhan || ''} ${a.Sdt || ''} ${a.CCCD || ''} ${a.BHYT || ''} ${a.ma_so_kham || ''} ${a.ly_do_kham || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  const box = document.getElementById('doctorQueueBox');
  if (!box) return;
  if (!filtered.length) {
    box.innerHTML = '<div class="p-6 text-center text-slate-500 rounded-xl border border-dashed">Không có lịch khám nào phù hợp bộ lọc trong ngày này.</div>';
    return;
  }

  const hasRealAllergy = (val) => {
    const s = String(val || '').trim().toLowerCase();
    return s !== '' && !['không', 'khong', 'không có', 'khong co', 'none', 'no', '-'].includes(s);
  };

  const renderGroupTable = (title, badgeCls, borderCls, list, isCompletedGroup = false) => {
    if (!list.length) return '';
    return `
      <div class="rounded-2xl border ${borderCls} overflow-hidden bg-white">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <div class="font-extrabold text-slate-800 flex items-center gap-2 text-sm">
            <span>${title}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold ${badgeCls}">${list.length} ca</span>
          </div>
        </div>
        <div class="divide-y divide-slate-100">
          ${list.map(i => {
            const isNext = nextPatient && nextPatient.MaLichKham === i.MaLichKham;
            const sh = i.SinhHieu;
            const stMeta = bsStatusMeta(i.TrangThai, !!i.ThoiDiemCheckIn);
            const phieus = i.PhieuChiDinh || [];
            const allDetails = phieus.flatMap(p => p.ChiTiet || []);
            const doneCls = allDetails.filter(c => c.TrangThai === 'completed').length;
            const hasCrit = phieus.some(p => p.la_gia_tri_nguy_hiem) || allDetails.some(c => c.la_gia_tri_nguy_hiem);
            const clsBadge = allDetails.length === 0 ? '' : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${hasCrit ? 'bg-red-100 text-red-700' : (doneCls === allDetails.length ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200')}">CLS: ${doneCls}/${allDetails.length} có KQ${hasCrit ? ' • NGUY HIỂM' : ''}</span>`;
            const rawAllergy = i.tien_su_di_ung || sh?.di_ung || '';
            const realAllergy = hasRealAllergy(rawAllergy);
            const rxCount = i.DonThuoc?.ChiTiet?.length || 0;
            const kl = i.KetLuan;

            const actionBtns = [
              `<button onclick="selectRecord(${i.MaLichKham})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold hover:opacity-90">Mở hồ sơ</button>`,
              i.TrangThai === 'confirmed' ? `<button onclick="startExam(${i.MaLichKham})" class="px-3 py-1.5 rounded-lg bg-teal-600 text-white font-bold hover:bg-teal-700">Bắt đầu khám</button>` : '',
              i.TrangThai === 'cho_ket_qua_xn' ? `<button onclick="resumeAfterLab(${i.MaLichKham})" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold hover:bg-amber-700">Tiếp tục khám</button>` : '',
              allDetails.length > 0 ? `<button onclick="openVisitCls(${i.MaLichKham})" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-bold hover:bg-indigo-700">KQ CLS (${doneCls}/${allDetails.length})</button>` : '',
              i.TrangThai === 'confirmed' ? `<button onclick="markNoShow(${i.MaLichKham})" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-600 font-semibold hover:bg-slate-50">Vắng</button>` : ''
            ].filter(Boolean).join('');

            return `
              <div class="p-3.5 ${isNext ? 'bg-amber-50/70' : (i.TrangThai === 'examining' ? 'bg-sky-50/60' : 'hover:bg-slate-50/60')} space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-black text-xs">STT #${i.SoThuTu ?? '--'}</span>
                    <span class="font-extrabold text-sm text-slate-900">${i.TenBenhNhan || ''}</span>
                    <span class="text-[11px] text-slate-500 font-semibold">#LK ${i.MaLichKham}${i.ma_so_kham ? ' • ' + i.ma_so_kham : ''}</span>
                    ${isNext ? '<span class="px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-extrabold">▶ TIẾP THEO</span>' : ''}
                    ${i.la_uu_tien ? `<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Ưu tiên${i.doi_tuong_uu_tien ? ' (' + i.doi_tuong_uu_tien + ')' : ''}</span>` : ''}
                    <span class="px-2 py-0.5 rounded-full text-[10px] ${stMeta.cls}">${stMeta.label}</span>
                    ${i.ThoiDiemCheckIn ? `<span class="text-[10px] text-slate-500">CI: ${fmtTimeLocal(i.ThoiDiemCheckIn)}</span>` : ''}
                    ${clsBadge}
                  </div>
                  <div class="flex flex-wrap items-center gap-1.5 shrink-0">${actionBtns}</div>
                </div>
                <div class="grid md:grid-cols-3 gap-2.5 text-[11px] bg-white/80 rounded-xl p-2.5 border border-slate-200/80">
                  <div class="space-y-0.5">
                    <div class="text-slate-700"><strong>Hành chính:</strong> ${i.GioiTinh || '-'} • ${i.Tuoi != null ? i.Tuoi + ' tuổi' : (i.NgaySinh || '-')} • SĐT: ${i.Sdt || '-'}</div>
                    <div class="text-slate-600">${i.CCCD ? 'CCCD: ' + i.CCCD + ' • ' : ''}BHYT: <strong class="${i.BHYT ? 'text-emerald-700' : 'text-slate-600'}">${i.BHYT || 'Dịch vụ'}</strong></div>
                    ${i.DiaChi ? `<div class="text-slate-400">Đ/c: ${i.DiaChi}</div>` : ''}
                  </div>
                  <div class="space-y-0.5">
                    <div class="text-slate-700"><strong>Ca &amp; Phòng:</strong> ${i.TenCa || '-'} • ${i.TenPhong || '-'}${i.KhuPhong ? ' (' + i.KhuPhong + ')' : ''}</div>
                    <div class="text-slate-800"><strong>Lý do khám:</strong> ${i.ly_do_kham || 'Khám bệnh'}</div>
                    ${i.DichVuKham?.length ? `<div class="text-sky-700 font-semibold">Dịch vụ: ${i.DichVuKham.join(', ')}</div>` : ''}
                    ${isCompletedGroup ? `<div class="text-emerald-800 font-semibold pt-0.5">Chẩn đoán: ${kl?.ChanDoan || 'Chưa ghi chẩn đoán'}${rxCount > 0 ? ' • 💊 ' + rxCount + ' thuốc' : ''}</div>` : ''}
                  </div>
                  <div class="space-y-1">
                    ${bsVitalSummaryHtml(sh)}
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                      ${realAllergy ? `<span class="text-red-700 font-bold">⚠ Dị ứng: ${rawAllergy}</span>` : `<span class="text-slate-500">Dị ứng: Không</span>`}
                      ${i.nhom_mau ? `<span class="text-slate-600">• Nhóm máu: <strong>${i.nhom_mau}</strong></span>` : ''}
                    </div>
                  </div>
                </div>
              </div>`;
          }).join('')}
        </div>
      </div>`;
  };

  if (statusFilter) {
    const labelMap = { examining: 'Đang khám', cho_ket_qua_xn: 'Chờ kết quả CLS', confirmed: 'Đang chờ khám', completed: 'Đã khám xong hôm nay', 'no-show': 'Vắng mặt' };
    box.innerHTML = renderGroupTable(labelMap[statusFilter] || statusFilter, 'bg-sky-100 text-sky-800', 'border-slate-200', filtered, statusFilter === 'completed');
  } else {
    const gActive = filtered.filter(a => ['examining', 'cho_ket_qua_xn'].includes(a.TrangThai));
    const gWait = filtered.filter(a => a.TrangThai === 'confirmed' || (a.TrangThai === 'pending' && a.SoThuTu != null)).sort((a, b) => {
      return (a.SoThuTu ?? 9999) - (b.SoThuTu ?? 9999);
    });
    const gDone = filtered.filter(a => a.TrangThai === 'completed');
    const gAbsent = filtered.filter(a => ['no-show', 'vang_mat'].includes(a.TrangThai));

    box.innerHTML = [
      renderGroupTable('1. Đang khám & Chờ kết quả CLS', 'bg-sky-100 text-sky-800', 'border-sky-200', gActive, false),
      renderGroupTable('2. Hàng đợi chờ khám (Sắp xếp theo thứ tự gọi)', 'bg-amber-100 text-amber-800', 'border-amber-200', gWait, false),
      renderGroupTable('3. Đã khám xong hôm nay (Kèm chẩn đoán & đơn thuốc)', 'bg-emerald-100 text-emerald-800', 'border-emerald-200', gDone, true),
      renderGroupTable('4. Vắng mặt', 'bg-slate-200 text-slate-700', 'border-slate-200', gAbsent, false),
    ].filter(Boolean).join('');
  }
}

async function openVisitCls(id) {
  await selectRecord(id);
  setTimeout(() => {
    document.getElementById('patientClsResults')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, 120);
}

function filterClsServices() {
  const q = (document.getElementById('cls_service_search')?.value || '').trim().toLowerCase();
  const box = document.getElementById('clsServicesBox');
  if (!box) return;
  box.querySelectorAll('label').forEach(lbl => {
    const txt = (lbl.textContent || '').toLowerCase();
    lbl.classList.toggle('hidden', !!q && !txt.includes(q));
  });
}

async function selectRecord(id) {
  const item = window._appointmentsById[id];
  document.getElementById('bs_lk').value = id;
  const switcher = document.getElementById('bs_patient_switcher');
  if (switcher) switcher.value = String(id);
  document.getElementById('rxWarnings').classList.add('hidden');
  const banner = document.getElementById('selectedRecordBanner');
  const miniTag = document.getElementById('examPatientMiniTag');
  const clsBadge = document.getElementById('clsTargetPatientBadge');
  const rxAllergy = document.getElementById('rxAllergyReminder');

  const hasRealAllergy = (val) => {
    const s = String(val || '').trim().toLowerCase();
    return s !== '' && !['không', 'khong', 'không có', 'khong co', 'none', 'no', '-'].includes(s);
  };

  if (item && banner) {
    const sh = item.SinhHieu;
    const stMeta = bsStatusMeta(item.TrangThai, !!item.ThoiDiemCheckIn);
    const rawAllergy = item.tien_su_di_ung || sh?.di_ung || '';
    const realAllergy = hasRealAllergy(rawAllergy);

    banner.className = 'p-4 text-xs bg-sky-50/50 space-y-3';
    banner.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-sky-200/80">
        <div class="flex flex-wrap items-center gap-2">
          <span class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-black text-sm">STT #${item.SoThuTu ?? '--'}</span>
          <span class="font-extrabold text-base text-slate-900">${item.TenBenhNhan ?? ''}</span>
          <span class="px-2 py-0.5 rounded bg-teal-100 text-teal-800 font-bold">${item.ma_so_kham || 'Chưa có SKB'}</span>
          <span class="text-slate-500 font-semibold">#LK ${item.MaLichKham} • #BN ${item.MaBenhNhan ?? '-'}</span>
          <span class="px-2 py-0.5 rounded-full text-[11px] ${stMeta.cls}">${stMeta.label}</span>
          ${item.la_uu_tien ? `<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">Ưu tiên${item.doi_tuong_uu_tien ? ' (' + item.doi_tuong_uu_tien + ')' : ''}</span>` : ''}
        </div>
        <div class="text-[11px] text-slate-600 font-semibold">
          ${item.TenCa || '-'} • ${item.TenPhong || '-'}${item.KhuPhong ? ' (' + item.KhuPhong + ')' : ''}${item.ThoiDiemCheckIn ? ' • Check-in: ' + fmtTimeLocal(item.ThoiDiemCheckIn) : ''}
        </div>
      </div>
      <div class="grid md:grid-cols-3 gap-3">
        <div class="rounded-xl bg-white border border-slate-200 p-2.5 space-y-1">
          <div class="text-[10px] font-bold uppercase text-slate-400">1. Định danh &amp; BHYT (Đối chiếu chống nhầm)</div>
          <div class="text-slate-800"><strong>Giới tính / Tuổi:</strong> ${item.GioiTinh || '-'} • ${item.Tuoi != null ? item.Tuoi + ' tuổi' : '-'} (NS: ${item.NgaySinh || '-'})</div>
          <div class="text-slate-800"><strong>SĐT:</strong> ${item.Sdt || '-'} • <strong>CCCD:</strong> ${item.CCCD || '-'}</div>
          <div class="text-slate-800"><strong>Thẻ BHYT:</strong> <strong class="${item.BHYT ? 'text-emerald-700' : 'text-slate-600'}">${item.BHYT || 'Khám dịch vụ'}</strong></div>
          ${item.DiaChi ? `<div class="text-slate-500"><strong>Địa chỉ:</strong> ${item.DiaChi}</div>` : ''}
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-2.5 space-y-1">
          <div class="text-[10px] font-bold uppercase text-slate-400">2. Lý do khám &amp; Tiền sử y khoa</div>
          <div class="text-slate-900"><strong>Lý do khám:</strong> ${item.ly_do_kham || 'Khám bệnh'}</div>
          ${item.DichVuKham?.length ? `<div class="text-sky-700 font-semibold"><strong>Dịch vụ ĐK:</strong> ${item.DichVuKham.join(', ')}</div>` : ''}
          <div class="${realAllergy ? 'px-2 py-1 rounded-lg bg-red-100 text-red-800 font-bold' : 'text-slate-600'}">${realAllergy ? '⚠ DỊ ỨNG: ' + rawAllergy : 'Dị ứng: Không ghi nhận'}</div>
          <div class="text-slate-600"><strong>Nhóm máu:</strong> ${item.nhom_mau || 'Chưa rõ'}${item.tien_su_benh ? ' • <strong>Bệnh nền:</strong> ' + item.tien_su_benh : ''}</div>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-2.5 space-y-1">
          <div class="text-[10px] font-bold uppercase text-slate-400">3. Dấu hiệu sinh tồn (Y tá đo)</div>
          ${bsVitalSummaryHtml(sh)}
        </div>
      </div>`;

    if (miniTag) {
      miniTag.className = 'px-2.5 py-1 rounded-full bg-sky-100 text-[#0F4C81] text-[11px] font-bold';
      miniTag.textContent = `STT #${item.SoThuTu ?? '--'} • ${item.TenBenhNhan ?? ''} (${item.ma_so_kham || '#LK ' + item.MaLichKham})`;
    }
    if (clsBadge) {
      clsBadge.className = 'mt-1 px-2.5 py-1.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-900 font-bold';
      clsBadge.innerHTML = `Đang chỉ định CLS cho: <strong>${item.TenBenhNhan ?? ''}</strong> (STT #${item.SoThuTu ?? '--'} • ${item.ma_so_kham || '#LK ' + item.MaLichKham})`;
    }
    if (rxAllergy) {
      if (realAllergy) {
        rxAllergy.classList.remove('hidden');
        rxAllergy.textContent = `⚠ CẢNH BÁO DỊ ỨNG KHI KÊ ĐƠN: Bệnh nhân ${item.TenBenhNhan} có tiền sử dị ứng [${rawAllergy}] — Lưu ý kiểm tra kỹ hoạt chất & bấm Kiểm tra CDSS!`;
      } else {
        rxAllergy.classList.add('hidden');
      }
    }

    const kl = item.KetLuan;
    document.getElementById('bs_benh').value = kl?.MaBenh ? String(kl.MaBenh) : '';
    document.getElementById('bs_chan_doan').value = kl?.ChanDoan ?? '';
    document.getElementById('bs_tinh_trang').value = kl?.TinhTrang ?? '';
    if (kl?.HuongDieuTri) document.getElementById('bs_huong_dieu_tri').value = kl.HuongDieuTri;
    const tkEl = document.getElementById('bs_ngay_tai_kham');
    if (tkEl) tkEl.value = kl?.ngay_tai_kham ? String(kl.ngay_tai_kham).slice(0, 10) : '';
    if (kl?.ma_icd10_chinh) {
      const icdSel = document.getElementById('bs_icd');
      if (icdSel && ![...icdSel.options].some(o => o.value === kl.ma_icd10_chinh)) {
        const opt = document.createElement('option');
        opt.value = kl.ma_icd10_chinh;
        opt.textContent = kl.ma_icd10_chinh;
        icdSel.appendChild(opt);
      }
      if (icdSel) icdSel.value = kl.ma_icd10_chinh;
    }
    let secIcds = [];
    if (Array.isArray(kl?.icd10_phu)) secIcds = kl.icd10_phu;
    else if (typeof kl?.icd10_phu === 'string' && kl.icd10_phu.trim()) {
      try { secIcds = JSON.parse(kl.icd10_phu) || []; } catch (_) { secIcds = []; }
    }
    window._secondaryIcds = Array.isArray(secIcds) ? secIcds : [];
    renderSecondaryIcds();
    if (kl && !kl.icd10_phu) {
      api(`/bacsi/ho-so/${id}`).then(hsRes => {
        if (+document.getElementById('bs_lk').value === id && Array.isArray(hsRes?.data?.icd10_phu)) {
          window._secondaryIcds = hsRes.data.icd10_phu;
          renderSecondaryIcds();
        }
      });
    }

    // Render existing PhieuChiDinh results with Doctor Evaluation UI
    renderPatientClsResults(item);
    updateEmrControls(kl);
    if (item.MaBenhNhan) loadPatientClinicalHistory(item.MaBenhNhan);
  }
  loadTestingDoctors(id);
  navRoleSection('sec-exam');
}

function setStep3InputsDisabled(disabled, lockIcd = false) {
  ['bs_benh', 'bs_chan_doan', 'bs_tinh_trang', 'bs_huong_dieu_tri', 'bs_ngay_tai_kham', 'btnSaveExam'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.disabled = disabled;
  });
  const icdEl = document.getElementById('bs_icd');
  if (icdEl) icdEl.disabled = lockIcd;
  const icdPhuEl = document.getElementById('bs_icd_phu_add');
  if (icdPhuEl) icdPhuEl.disabled = lockIcd;
  const btnAddIcdPhu = document.getElementById('btnAddIcdPhu');
  if (btnAddIcdPhu) btnAddIcdPhu.disabled = lockIcd;
  window._lockSecondaryIcds = !!lockIcd;
  renderSecondaryIcds();
}

function setClsOrderingLocked(locked) {
  window._clsOrderingLocked = !!locked;
  const banner = document.getElementById('clsLockedBanner');
  if (banner) banner.classList.toggle('hidden', !locked);
  const wrap = document.getElementById('clsOrderFormWrap');
  if (wrap) {
    wrap.classList.toggle('opacity-50', !!locked);
    wrap.classList.toggle('pointer-events-none', !!locked);
    wrap.querySelectorAll('input, select, button, textarea').forEach(el => {
      el.disabled = !!locked;
    });
  }
}

function updateEmrControls(kl) {
  const badge = document.getElementById('emrStatusBadge');
  const btnLock = document.getElementById('btnLockHs');
  const btnUnlock = document.getElementById('btnUnlockHs');
  const btnSign = document.getElementById('btnSignHs');
  const btnAdd = document.getElementById('btnAddAddendum');
  const btnTransfer = document.getElementById('btnTransferDept');
  if (!badge) return;

  if (!kl) {
    setStep3InputsDisabled(false, false);
    setClsOrderingLocked(false);
    badge.className = 'text-xs px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-semibold';
    badge.textContent = 'Trạng thái hồ sơ: Chưa lưu kết luận khám — hãy bấm "Lưu thông tin khám & Đơn thuốc" trước khi Khóa/Ký.';
    if (btnLock) btnLock.disabled = true;
    if (btnUnlock) btnUnlock.disabled = true;
    if (btnSign) btnSign.disabled = true;
    if (btnAdd) btnAdd.disabled = true;
    if (btnTransfer) btnTransfer.disabled = false;
    return;
  }

  const st = kl.trang_thai || 'nhap';
  const isSigned = st === 'da_ky' || st === 'co_bo_sung';
  const isLocked = !!kl.dang_chinh_sua_boi;

  if (isSigned) {
    setStep3InputsDisabled(true, true);
    setClsOrderingLocked(true);
    badge.className = 'text-xs px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold';
    badge.textContent = `Trạng thái: ĐÃ KÝ & NIÊM PHONG (${kl.ma_icd10_chinh || ''}) lúc ${kl.ky_luc || ''}${st === 'co_bo_sung' ? ' • Có ghi chú bổ sung' : ''}`;
    if (btnLock) btnLock.disabled = true;
    if (btnUnlock) btnUnlock.disabled = true;
    if (btnSign) btnSign.disabled = true;
    if (btnAdd) btnAdd.disabled = false;
    if (btnTransfer) btnTransfer.disabled = true;
  } else if (isLocked) {
    setStep3InputsDisabled(true, false);
    setClsOrderingLocked(false);
    badge.className = 'text-xs px-3 py-2 rounded-xl bg-sky-50 border border-sky-200 text-[#0F4C81] font-semibold';
    badge.textContent = `Trạng thái: ĐÃ KHÓA ĐỂ RÀ SOÁT (BS #${kl.dang_chinh_sua_boi}) — các ô Bước 3 đã khóa tạm; bấm "Mở khóa" nếu cần sửa hoặc "Bước B: Ký hồ sơ".`;
    if (btnLock) btnLock.disabled = true;
    if (btnUnlock) btnUnlock.disabled = false;
    if (btnSign) btnSign.disabled = false;
    if (btnAdd) btnAdd.disabled = true;
    if (btnTransfer) btnTransfer.disabled = false;
  } else {
    setStep3InputsDisabled(false, false);
    setClsOrderingLocked(false);
    badge.className = 'text-xs px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 font-semibold';
    badge.textContent = 'Trạng thái: Đang mở (Nháp) — có thể sửa Bước 3, hoặc bấm "Bước A: Khóa" để rà soát trước khi Ký.';
    if (btnLock) btnLock.disabled = false;
    if (btnUnlock) btnUnlock.disabled = true;
    if (btnSign) btnSign.disabled = false;
    if (btnAdd) btnAdd.disabled = true;
    if (btnTransfer) btnTransfer.disabled = false;
  }
}

async function loadTestingDoctors(maLk) {
  const sel = document.getElementById('cls_doctor');
  if (!sel || !maLk) return;
  const res = await api(`/bacsi/testing-doctors/${maLk}`);
  const docs = res?.data || [];
  sel.innerHTML = docs.length === 0
    ? '<option value="">Không có BS/KTV CLS đang trong ca</option>'
    : docs.map(d => `<option value="${d.MaBacSi}">${d.ho ?? ''} ${d.ten ?? ''} (${d.ChuyenKhoa ?? 'CLS'}${d.TenCa ? ' • Đang trực ' + d.TenCa : ''})</option>`).join('');
}

function addRxRow() {
  const container = document.getElementById('rxRows');
  if (container.querySelector('p')) container.innerHTML = '';
  const rowId = ++window._rxCounter;
  const opts = '<option value="">-- Chọn thuốc --</option>' +
    window._medicines.map(m => `<option value="${m.MaThuoc}">${m.TenThuoc} ${m.HamLuong ?? ''} (${m.DonViTinh ?? ''}, Tồn: ${m.SoLuongTon ?? 0})</option>`).join('');
  const div = document.createElement('div');
  div.id = `rx_row_${rowId}`;
  div.className = 'grid grid-cols-12 gap-1.5 items-center';
  div.innerHTML = `
    <select class="rx-med col-span-5 px-2 py-1.5 rounded-lg border bg-white">${opts}</select>
    <input type="number" min="1" value="1" placeholder="SL" class="rx-qty col-span-2 px-2 py-1.5 rounded-lg border bg-white">
    <input type="text" placeholder="Liều dùng (VD: Sáng 1v, Tối 1v)" class="rx-dose col-span-4 px-2 py-1.5 rounded-lg border bg-white">
    <button type="button" onclick="document.getElementById('rx_row_${rowId}').remove()" class="col-span-1 py-1.5 rounded-lg border text-red-600 font-bold">×</button>
  `;
  container.appendChild(div);
}

async function saveExamInfo() {
  const maLk = +document.getElementById('bs_lk').value;
  const maBenh = +document.getElementById('bs_benh').value;
  const chanDoan = document.getElementById('bs_chan_doan').value.trim();
  const tinhTrang = document.getElementById('bs_tinh_trang').value.trim();
  const huongDieuTri = document.getElementById('bs_huong_dieu_tri').value;
  const icd = document.getElementById('bs_icd').value.trim();

  if (!maLk) { toast('Vui lòng chọn bệnh nhân hoặc nhập Mã Lịch khám', false); return; }
  if (!maBenh) { toast('Vui lòng chọn bệnh lý', false); return; }
  if (!chanDoan || !tinhTrang) { toast('Vui lòng nhập đầy đủ Chẩn đoán và Tình trạng', false); return; }

  const donThuoc = [];
  document.querySelectorAll('#rxRows > div').forEach(row => {
    const maThuoc = +row.querySelector('.rx-med').value;
    const soLuong = +row.querySelector('.rx-qty').value;
    const lieuDung = row.querySelector('.rx-dose').value.trim();
    if (maThuoc && soLuong > 0) {
      donThuoc.push({ ma_thuoc: maThuoc, so_luong: soLuong, lieu_dung: lieuDung || 'Theo chỉ định bác sĩ' });
    }
  });

  const payload = {
    ma_lich_kham: maLk,
    ma_benh: maBenh,
    chan_doan: chanDoan,
    tinh_trang: tinhTrang,
    huong_dieu_tri: huongDieuTri,
    ma_icd10_chinh: icd || null,
    ngay_tai_kham: document.getElementById('bs_ngay_tai_kham')?.value || null,
    nguon_cap_thuoc: document.getElementById('bs_nguon_cap_thuoc')?.value || 'tu_tuc_benh_vien'
  };
  if (donThuoc.length > 0) payload.don_thuoc = donThuoc;

  const r = await api('/bacsi/ket-luan', 'POST', payload);
  toast(r.message, r.success);
  const warnBox = document.getElementById('rxWarnings');
  if (r.canh_bao_ke_don && r.canh_bao_ke_don.length > 0) {
    warnBox.innerHTML = '<strong>Cảnh báo kê đơn:</strong><br>' + r.canh_bao_ke_don.join('<br>');
    warnBox.classList.remove('hidden');
  } else {
    warnBox.classList.add('hidden');
  }
  if (r.success) {
    await refreshQueueAndAlertsOnly();
    if (window._appointmentsById?.[maLk]) {
      selectRecord(maLk);
    } else {
      updateEmrControls(r.data?.ket_luan || { trang_thai: 'nhap', ma_icd10_chinh: icd });
    }
    if (huongDieuTri === 'Nhập viện điều trị') {
      const ntSel = document.getElementById('nt_lk_select');
      const ntReason = document.getElementById('nt_reason');
      if (ntSel) ntSel.value = String(maLk);
      if (ntReason) ntReason.value = chanDoan;
      navRoleSection('sec-inpatient');
      toast('Đã chuyển sang màn hình Nội trú — vui lòng chọn Giường trống để hoàn tất nhập viện');
    }
  }
}

async function viewFullRecord(maLkParam) {
  const maLk = +(maLkParam || document.getElementById('bs_lk').value);
  if (!maLk) { toast('Vui lòng chọn hồ sơ trước', false); return; }
  const [r, addRes] = await Promise.all([
    api(`/bacsi/ho-so/${maLk}`),
    api(`/bacsi/ho-so/${maLk}/bo-sung`),
  ]);
  if (!r || !r.success) { toast((r && r.message) ? r.message : 'Chưa có hồ sơ kết luận (vui lòng lưu Bước 1 & 2 trước).', false); return; }
  const d = r.data || {};
  const kl = d.ho_so || d.ket_luan || {};
  const addendums = (addRes && addRes.success && Array.isArray(addRes.data)) ? addRes.data : (d.bo_sung || []);
  document.getElementById('recordModalBody').innerHTML = `
    <div class="p-3 rounded-xl bg-slate-50 border"><strong>Mã LK #${maLk}</strong> • Trạng thái hồ sơ: <code>${({hoan_thanh:'Hoàn thành',dang_kham:'Đang khám',nhap:'Bản nháp',confirmed:'Đã xác nhận',completed:'Hoàn thành'}[kl.trang_thai] || kl.trang_thai || 'Chưa có')}</code> • ICD-10: <code>${kl.ma_icd10_chinh ?? '-'}</code></div>
    <div class="p-3 rounded-xl border"><strong>Chẩn đoán:</strong> ${kl.ChanDoan ?? 'Chưa có'}<br><strong>Tình trạng:</strong> ${kl.TinhTrang ?? '-'}<br><strong>Hướng điều trị:</strong> ${kl.HuongDieuTri ?? '-'}</div>
    <div class="p-3 rounded-xl border"><strong>Ghi chú bổ sung (${addendums.length}):</strong>${addendums.length === 0 ? ' Không có' : addendums.map(a => `<div class="mt-1 text-slate-600">• ${a.noi_dung} (${a.ky_luc || a.created_at || ''})</div>`).join('')}</div>
  `;
  document.getElementById('recordModal').classList.remove('hidden');
}

async function createLabOrder() {
  if (window._clsOrderingLocked) {
    toast('Hồ sơ khám đã ký & niêm phong (RULE-08), không thể tạo thêm chỉ định CLS.', false);
    return;
  }
  const maLk = +document.getElementById('bs_lk').value;
  const maBs = +document.getElementById('cls_doctor').value;
  const svcs = Array.from(document.querySelectorAll('input[name="cls_svc"]:checked')).map(el => ({ ma_dich_vu: +el.value }));
  if (!maLk) { toast('Vui lòng chọn bệnh nhân trước', false); return; }
  if (!maBs) { toast('Chưa chọn bác sĩ thực hiện CLS', false); return; }
  if (svcs.length === 0) { toast('Vui lòng chọn ít nhất 1 dịch vụ CLS', false); return; }
  const r = await api('/bacsi/tao-phieu-chi-dinh', 'POST', {
    ma_lich_kham: maLk,
    ma_bac_si_thuc_hien: maBs,
    muc_uu_tien: document.getElementById('cls_priority').value,
    ghi_chu: document.getElementById('cls_note').value.trim() || null,
    dich_vu: svcs
  });
  toast(r.message, r.success);
  if (r.success) {
    await refreshQueueAndAlertsOnly();
    if (window._appointmentsById?.[maLk]) selectRecord(maLk);
  }
}

let _ttsEnabled = true;
let _lastVoiceText = '';
function toggleTts() {
  _ttsEnabled = !_ttsEnabled;
  if (!_ttsEnabled && typeof window.mediCoreStopSpeak === 'function') window.mediCoreStopSpeak();
  const b = document.getElementById('btnToggleTts');
  if (b) b.textContent = _ttsEnabled ? 'Loa: Đang BẬT' : 'Loa: Đang TẮT';
  toast(_ttsEnabled ? 'Đã bật loa đọc số thứ tự' : 'Đã tắt loa đọc số thứ tự');
}
function speakTextVi(text) {
  _lastVoiceText = text;
  if (!_ttsEnabled) return;
  if (typeof window.mediCoreSpeakVi === 'function') {
    window.mediCoreSpeakVi(text, { rate: 1.0 });
  }
}
function repeatLastVoice() {
  if (!_lastVoiceText) { toast('Chưa có lượt gọi nào để đọc lại', false); return; }
  speakTextVi(_lastVoiceText);
}

async function startExam(id) {
  const r = await api(`/bacsi/lich-kham/${id}/tiep-nhan`, 'PATCH', { accept: true });
  toast(r.message, r.success);
  if (r.success) {
    const item = (window._appointments || []).find(a => a.MaLichKham == id);
    if (item) {
      const name = item.TenBenhNhan || `${item.ho || ''} ${item.ten || ''}`.trim();
      speakTextVi(`Xin mời bệnh nhân số thứ tự ${item.SoThuTu || ''}, ${name}, vào phòng khám.`);
    }
    await refreshQueueAndAlertsOnly();
    selectRecord(id);
  }
}
async function resumeAfterLab(id) {
  const r = await api(`/bacsi/lich-kham/${id}/tiep-tuc-kham`, 'PATCH');
  toast(r.message, r.success);
  if (r.success) {
    const item = (window._appointments || []).find(a => a.MaLichKham == id);
    if (item) {
      const name = item.TenBenhNhan || `${item.ho || ''} ${item.ten || ''}`.trim();
      speakTextVi(`Xin mời bệnh nhân ${name} quay lại phòng khám nhận kết quả cận lâm sàng.`);
    }
    await refreshQueueAndAlertsOnly();
    selectRecord(id);
  }
}
async function markNoShow(id) {
  const r = await api(`/bacsi/hang-doi/${id}/vang-mat`, 'POST');
  toast(r.message, r.success);
  refreshQueueAndAlertsOnly();
}
async function callNext() {
  const r = await api('/bacsi/hang-doi/goi-tiep-theo', 'POST');
  toast(r.message, r.success);
  if (r.success && r.data) {
    const stt = r.data.SoThuTu ?? '';
    const name = r.data.TenBenhNhan || 'quý khách';
    const room = r.data.TenPhong ? `phòng khám ${r.data.TenPhong}` : 'phòng khám';
    speakTextVi(`Xin mời bệnh nhân số thứ tự ${stt}, ${name}, vào ${room}.`);
    await refreshQueueAndAlertsOnly();
    if (r.data.MaLichKham) selectRecord(r.data.MaLichKham);
  }
}
async function ack(id) { const r = await api(`/bacsi/phieu-chi-dinh/${id}/acknowledge`, 'POST'); toast(r.message, r.success); refreshQueueAndAlertsOnly(); }
async function lockHs() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân trước khi khóa hồ sơ', false);
  const r = await api(`/bacsi/ho-so/${maLk}/lock`, 'POST');
  toast(r?.message || 'Đã khóa hồ sơ', !!r?.success);
  if (r?.success) { await refreshQueueAndAlertsOnly(); await selectRecord(maLk); }
}
async function unlockHs() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân trước khi mở khóa', false);
  const r = await api(`/bacsi/ho-so/${maLk}/unlock`, 'POST');
  toast(r.message, r.success);
  if (r.success) { await refreshQueueAndAlertsOnly(); selectRecord(maLk); }
}
async function signHs() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân trước khi ký hồ sơ', false);
  const r = await api(`/bacsi/ho-so/${maLk}/ky`, 'POST', {
    ma_icd10_chinh: document.getElementById('bs_icd').value,
    icd10_phu: window._secondaryIcds || [],
  });
  toast(r.message, r.success);
  if (r.success) { await refreshQueueAndAlertsOnly(); selectRecord(maLk); }
}
async function addAddendum() {
  const maLk = +document.getElementById('bs_lk').value;
  const note = document.getElementById('bs_note').value.trim();
  if (!maLk) return toast('Vui lòng chọn bệnh nhân trước', false);
  if (!note) return toast('Vui lòng nhập nội dung ghi chú bổ sung', false);
  const r = await api(`/bacsi/ho-so/${maLk}/bo-sung`, 'POST', { noi_dung: note });
  toast(r.message, r.success);
  if (r.success) { document.getElementById('bs_note').value = ''; await refreshQueueAndAlertsOnly(); selectRecord(maLk); }
}
function toggleTransferFields() {
  const loai = document.getElementById('ck_loai')?.value || 'chuyen_khoa';
  document.getElementById('ck_khoa_wrap')?.classList.toggle('hidden', loai !== 'chuyen_khoa');
  document.getElementById('ck_bv_wrap')?.classList.toggle('hidden', loai !== 'chuyen_vien');
}
async function transferDept() {
  const maLk = +document.getElementById('bs_lk').value;
  const loai = document.getElementById('ck_loai')?.value || 'chuyen_khoa';
  const reason = document.getElementById('ck_reason').value.trim();
  const denKhoa = +document.getElementById('ck_den_khoa')?.value || null;
  const bvTen = document.getElementById('ck_bv_ten')?.value.trim() || '';
  if (!maLk) return toast('Vui lòng chọn bệnh nhân trước', false);
  if (loai === 'chuyen_khoa' && !denKhoa) return toast('Vui lòng chọn Khoa chuyển đến', false);
  if (loai === 'chuyen_vien' && !bvTen) return toast('Vui lòng nhập Tên bệnh viện chuyển đến', false);
  if (!reason) return toast('Vui lòng nhập lý do chuyển khoa / chuyển viện', false);

  const r = await api(`/bacsi/ho-so/${maLk}/chuyen-khoa`, 'POST', {
    loai,
    den_khoa_id: loai === 'chuyen_khoa' ? denKhoa : null,
    benh_vien_chuyen_den: loai === 'chuyen_vien' ? bvTen : null,
    khoa_ngoai_vien: loai === 'chuyen_vien' ? (document.getElementById('ck_khoa_ngoai')?.value.trim() || null) : null,
    phuong_tien_van_chuyen: loai === 'chuyen_vien' ? (document.getElementById('ck_phuong_tien')?.value || 'tu_tuc') : null,
    ly_do: reason,
    tom_tat_lam_sang: document.getElementById('ck_tom_tat')?.value.trim() || null,
  });
  toast(r.message, r.success);
  if (r.success) refreshQueueAndAlertsOnly();
}
async function printTransferPdf() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân để in giấy chuyển tuyến', false);
  const res = await api(`/bacsi/ho-so/${maLk}/in-benh-an`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được dữ liệu', false);
  const { hospital: h, visit: v, ket_luan: kl, transfer: tr } = res.data;
  if (!tr) return toast('Lượt khám này chưa có phiếu chuyển khoa / chuyển viện. Hãy bấm Xác nhận Chuyển trước.', false);
  const w = window.open('', '_blank', 'width=850,height=900');
  if (!w) return toast('Trình duyệt đã chặn popup', false);
  const isHospital = tr.loai === 'chuyen_vien';
  const ptMap = { tu_tuc: 'Tự túc', xe_cap_cuu: 'Xe cấp cứu bệnh viện', xe_cap_cuu_co_nvyt: 'Xe cấp cứu có BS/ĐD hộ tống' };
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Giay_Chuyen_${v.MaLichKham}</title>
  <style>@page{size:A4;margin:16mm;}body{font-family:"Times New Roman",serif;font-size:14px;line-height:1.5;color:#111;}.head{display:flex;justify-content:space-between;border-bottom:2px solid #0F4C81;padding-bottom:8px;margin-bottom:14px;}.t{text-align:center;font-size:19px;font-weight:bold;text-transform:uppercase;margin:14px 0;}.row{margin-bottom:6px;}</style></head><body>
  <div class="head"><div><div>SỞ Y TẾ BÌNH DƯƠNG</div><div style="font-weight:bold;color:#0F4C81">${h?.name || 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT'}</div></div><div style="text-align:right"><div>Số hồ sơ: #${v.MaLichKham}</div><div>Ngày: ${v.NgayKham || ''}</div></div></div>
  <div class="t">${isHospital ? 'GIẤY CHUYỂN TUYẾN KHÁM BỆNH, CHỮA BỆNH' : 'PHIẾU CHUYỂN KHOA NỘI BỘ'}</div>
  <div class="row"><strong>Kính gửi:</strong> ${isHospital ? (tr.benh_vien_chuyen_den || '') + (tr.khoa_ngoai_vien ? ' — Khoa ' + tr.khoa_ngoai_vien : '') : ('Khoa ' + (tr.TenKhoaChuyenDen || ''))}</div>
  <div class="row"><strong>Họ tên người bệnh:</strong> ${v.TenBenhNhan || ''} • <strong>Giới tính:</strong> ${v.gioitinh || '-'} • <strong>Ngày sinh:</strong> ${v.ngaysinh || '-'}</div>
  <div class="row"><strong>Địa chỉ:</strong> ${v.diachi || '-'} • <strong>SĐT:</strong> ${v.SdtBenhNhan || '-'}</div>
  <div class="row"><strong>Chẩn đoán &amp; ICD-10:</strong> ${kl?.ChanDoan || '-'} (${kl?.ma_icd10_chinh || '-'})</div>
  <div class="row"><strong>Tóm tắt lâm sàng:</strong> ${tr.tom_tat_lam_sang || kl?.TinhTrang || '-'}</div>
  <div class="row"><strong>Lý do chuyển:</strong> ${tr.ly_do || '-'}</div>
  ${isHospital ? `<div class="row"><strong>Phương tiện vận chuyển:</strong> ${ptMap[tr.phuong_tien_van_chuyen] || tr.phuong_tien_van_chuyen || '-'}</div>` : ''}
  <div style="margin-top:32px;display:flex;justify-content:space-between;text-align:center">
    <div style="width:45%"><strong>Người bệnh / Người nhà</strong><br/><em>(Ký, ghi rõ họ tên)</em></div>
    <div style="width:45%"><strong>Bác sĩ điều trị</strong><br/><em>(Ký, ghi rõ họ tên)</em><br/><br/><br/><strong>${v.TenBacSi || ''}</strong></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}
async function printEmrPdf() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân để in hồ sơ PDF', false);
  const res = await api(`/bacsi/ho-so/${maLk}/in-benh-an`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được dữ liệu hồ sơ', false);

  const { hospital: h, visit: v, ket_luan: kl, sinh_hieu: sh, cls_items: cls, don_thuoc: rx, inpatient: inp, addendums: ads } = res.data;
  const w = window.open('', '_blank', 'width=900,height=950');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in PDF', false);

  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Ho_So_Benh_An_${v.MaLichKham}</title>
  <style>
    @page { size: A4; margin: 16mm; }
    body { font-family: "Times New Roman", Times, serif; color: #111827; font-size: 13.5px; line-height: 1.45; }
    .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0F4C81; padding-bottom: 8px; margin-bottom: 12px; }
    .h-left { font-size: 12.5px; } .h-org { font-weight: bold; color: #0F4C81; font-size: 14px; text-transform: uppercase; }
    .h-right { text-align: right; font-size: 12px; }
    .title { text-align: center; font-size: 19px; font-weight: bold; text-transform: uppercase; margin: 10px 0 14px; }
    .sec { margin-bottom: 12px; }
    .sec-t { font-weight: bold; text-transform: uppercase; font-size: 13px; color: #0F4C81; border-bottom: 1px solid #CBD5E1; padding-bottom: 2px; margin-bottom: 6px; }
    .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; }
    table { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 12.5px; }
    th, td { border: 1px solid #94A3B8; padding: 5px 7px; text-align: left; }
    th { background: #F1F5F9; }
    .stamp { margin-top: 18px; display: flex; justify-content: space-between; }
    .sign-box { text-align: center; width: 45%; }
    .seal { display: inline-block; margin-top: 6px; padding: 4px 10px; border: 1.5px solid #059669; color: #059669; font-weight: bold; font-size: 11px; border-radius: 4px; }
  </style></head><body>
  <div class="head">
    <div class="h-left"><div>SỞ Y TẾ BÌNH DƯƠNG</div><div class="h-org">${h?.name || 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT'}</div><div>${h?.address || '06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương'}</div></div>
    <div class="h-right"><div><strong>Mã Lượt Khám:</strong> #${v.MaLichKham}</div><div><strong>Mã BN:</strong> #${v.MaBenhNhan}</div><div><strong>Ngày khám:</strong> ${v.NgayKham || ''}</div></div>
  </div>
  <div class="title">HỒ SƠ BỆNH ÁN KHÁM BỆNH</div>
  <div class="sec"><div class="sec-t">I. Hành chính người bệnh</div><div class="grid2">
    <div><strong>Họ và tên:</strong> ${v.TenBenhNhan || ''}</div><div><strong>Giới tính / Ngày sinh:</strong> ${v.gioitinh || '-'} • ${v.ngaysinh || '-'}</div>
    <div><strong>Số điện thoại:</strong> ${v.SdtBenhNhan || '-'}</div><div><strong>Địa chỉ:</strong> ${v.diachi || '-'}</div>
    <div><strong>Phòng khám:</strong> ${v.TenPhong || '-'}</div><div><strong>Bác sĩ điều trị:</strong> ${v.BangCap ? v.BangCap + ' ' : ''}${v.TenBacSi || ''} (${v.ChuyenKhoa || ''})</div>
  </div></div>
  <div class="sec"><div class="sec-t">II. Sinh hiệu (Điều dưỡng ghi nhận)</div>
    ${sh ? `<div class="grid2"><div>Mạch: ${sh.nhip_tim ?? '-'} l/p • Nhiệt độ: ${sh.nhiet_do ?? '-'} °C</div><div>Huyết áp: ${sh.huyet_ap_tam_thu ?? '-'}/${sh.huyet_ap_tam_truong ?? '-'} mmHg • SpO2: ${sh.spo2 ?? '-'}% • BMI: ${sh.bmi ?? '-'}</div></div>` : '<div>Chưa ghi nhận sinh hiệu.</div>'}
  </div>
  <div class="sec"><div class="sec-t">III. Chẩn đoán &amp; Kết luận điều trị</div>
    ${kl ? `<div><strong>Mã bệnh chính ICD-10:</strong> ${kl.ma_icd10_chinh || '-'} ${kl.TenBenh ? '(' + kl.TenBenh + ')' : ''}</div>${(() => { let arr = []; if (Array.isArray(kl.icd10_phu)) arr = kl.icd10_phu; else if (typeof kl.icd10_phu === 'string' && kl.icd10_phu.trim()) { try { arr = JSON.parse(kl.icd10_phu) || []; } catch (_) {} } return arr.length ? `<div><strong>Bệnh kèm theo (ICD-10 phụ):</strong> ${arr.map(x => `${x.ma_icd10}${x.ten_benh ? ' (' + x.ten_benh + ')' : ''}`).join('; ')}</div>` : ''; })()}<div><strong>Chẩn đoán:</strong> ${kl.ChanDoan || '-'}</div><div><strong>Tình trạng:</strong> ${kl.TinhTrang || '-'}</div><div><strong>Hướng điều trị:</strong> ${kl.HuongDieuTri || '-'}</div>` : '<div>Chưa có kết luận khám.</div>'}
  </div>
  ${cls && cls.length ? `<div class="sec"><div class="sec-t">IV. Kết quả Cận lâm sàng (XN / CĐHA)</div><table><thead><tr><th>#Phiếu</th><th>Dịch vụ</th><th>Trạng thái</th><th>Kết quả / Nhận xét</th></tr></thead><tbody>${cls.map(c => `<tr><td>#${c.MaPhieu}</td><td>${c.TenDichVu || ''}</td><td>${({pending:'Chờ thực hiện',processing:'Đang thực hiện',completed:'Đã có kết quả',cancelled:'Đã hủy'}[c.TrangThai] || c.TrangThai || '')}</td><td>${c.KetQua || c.nhan_xet_bs_cdha || '-'}</td></tr>`).join('')}</tbody></table></div>` : ''}
  ${rx && rx.length ? `<div class="sec"><div class="sec-t">V. Đơn thuốc ngoại trú</div><table><thead><tr><th>Tên thuốc</th><th>SL</th><th>ĐVT</th><th>Liều dùng</th></tr></thead><tbody>${rx.map(r => `<tr><td>${r.TenThuoc || ''}</td><td>${r.SoLuong || 0}</td><td>${r.DonViTinh || ''}</td><td>${r.LieuDung || '-'}</td></tr>`).join('')}</tbody></table></div>` : ''}
  ${inp ? `<div class="sec"><div class="sec-t">VI. Điều trị nội trú &amp; Xuất viện</div><div><strong>Phòng / Giường:</strong> ${inp.TenPhongNoiTru || ''} - Giường ${inp.SoGiuong || ''} • <strong>Ngày nhập:</strong> ${inp.NgayNhap || ''}</div><div><strong>Trạng thái:</strong> ${inp.TrangThaiNoiTru} ${inp.NgayXuatVien ? `• <strong>Ngày ra viện:</strong> ${inp.NgayXuatVien}` : ''}</div>${inp.TinhTrangRaVien ? `<div><strong>Tình trạng ra viện:</strong> ${inp.TinhTrangRaVien} • <strong>Lời dặn:</strong> ${inp.LoiCanDan || '-'}</div>` : ''}</div>` : ''}
  ${ads && ads.length ? `<div class="sec"><div class="sec-t">VII. Ghi chú bổ sung sau khi ký (Addendum)</div>${ads.map(a => `<div>• [${a.ky_luc || ''}] ${a.TenBacSi || ''}: ${a.noi_dung}</div>`).join('')}</div>` : ''}
  <div class="stamp">
    <div class="sign-box"><div><strong>Người bệnh / Người nhà</strong></div><div style="font-style:italic;font-size:11.5px">(Ký, ghi rõ họ tên)</div></div>
    <div class="sign-box"><div><strong>Bác sĩ điều trị</strong></div><div style="font-style:italic;font-size:11.5px">(Đã ký điện tử)</div>${kl && (kl.trang_thai === 'da_ky' || kl.trang_thai === 'co_bo_sung') ? `<div class="seal">ĐÃ KÝ &amp; NIÊM PHONG EMR<br/>${kl.ky_luc || ''}</div>` : '<div style="margin-top:24px;color:#64748B">(Bản nháp chưa ký)</div>'}<div style="margin-top:6px;font-weight:bold">${v.TenBacSi || ''}</div></div>
  </div>
  <script>window.onload = function() { setTimeout(function(){ window.print(); }, 250); };<\/script>
  </body></html>`);
  w.document.close();
}
async function signCdha() {
  const idEl = document.getElementById('cdha_id');
  const nxEl = document.getElementById('cdha_nx');
  if (!idEl || !nxEl) return;
  const r = await api(`/can-lam-sang/cdha/${+idEl.value}/ky-doc-phim`, 'POST', { nhan_xet_bs_cdha: nxEl.value });
  toast(r.message, r.success);
  init();
}
async function admitPatient() {
  const maLk = +(document.getElementById('nt_lk_select')?.value || document.getElementById('bs_lk')?.value || 0);
  const maGiuong = +document.getElementById('nt_bed').value;
  const lyDo = document.getElementById('nt_reason').value.trim();
  const nguon = document.getElementById('nt_source')?.value || 'ngoai_tru';
  const icd10 = document.getElementById('nt_icd10')?.value.trim() || null;
  if (!maLk || !maGiuong || !lyDo) { toast('Vui lòng chọn Bệnh nhân, Giường trống và nhập Lý do nhập viện', false); return; }
  const r = await api('/noi-tru/nhap-vien', 'POST', {
    MaLichKham: maLk,
    MaGiuong: maGiuong,
    LyDo: lyDo,
    nguon_nhap_vien: nguon,
    ...(icd10 ? { ma_icd10_chinh: icd10 } : {}),
  });
  toast(r.message, r.success);
  if (r.success) {
    document.getElementById('nt_reason').value = '';
    if (document.getElementById('nt_icd10')) document.getElementById('nt_icd10').value = '';
    init();
  }
}
function openDischargeModal(maNhapVien, tenBn) {
  document.getElementById('dc_ma_nhap_vien').value = maNhapVien;
  document.getElementById('dcModalTitle').textContent = `Làm thủ tục Xuất viện — ${tenBn || '#' + maNhapVien}`;
  document.getElementById('dischargeModal').classList.remove('hidden');
}
function closeDischargeModal() {
  document.getElementById('dischargeModal').classList.add('hidden');
}
async function submitDischargeModal() {
  const id = +document.getElementById('dc_ma_nhap_vien').value;
  const tinhTrang = document.getElementById('dc_tinh_trang').value.trim();
  const kieu = document.getElementById('dc_kieu').value;
  const loiDan = document.getElementById('dc_loi_dan').value.trim();
  if (!id || !tinhTrang) return toast('Vui lòng nhập tình trạng lúc ra viện', false);
  const r = await api(`/noi-tru/${id}/xuat-vien`, 'POST', {
    TinhTrangRaVien: tinhTrang,
    kieu_xuat_vien: kieu,
    LoiCanDan: loiDan || null,
  });
  toast(r.message, r.success);
  if (r?.success) {
    closeDischargeModal();
    await init();
    if (typeof loadInpatient === 'function') await loadInpatient();
  }
}
async function intakeEmergency() {
  const maBn = +document.getElementById('cc_bn').value || null;
  const nhipTim = +document.getElementById('cc_mach')?.value || null;
  const haThu = +document.getElementById('cc_ha_thu')?.value || null;
  const spo2 = +document.getElementById('cc_spo2')?.value || null;
  const r = await api('/cap-cuu/tiep-nhan', 'POST', {
    MaBenhNhan: maBn,
    mau_triage: document.getElementById('cc_triage').value,
    nhip_tim: nhipTim,
    huyet_ap_tam_thu: haThu,
    spo2: spo2,
    mo_ta_ban_dau: document.getElementById('cc_mota').value.trim() || null,
    xu_tri_ban_dau: document.getElementById('cc_xutri').value.trim() || null
  });
  toast(r.message, r.success);
  if (r.success) {
    ['cc_bn', 'cc_mach', 'cc_ha_thu', 'cc_spo2', 'cc_mota', 'cc_xutri'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    init();
  }
}
let _activeEoCase = null;

function setTransferHospital(name, dept) {
  const h = document.getElementById('eo_transfer_hospital');
  const d = document.getElementById('eo_transfer_dept');
  if (h) h.value = name;
  if (d && dept) d.value = dept;
}

function toggleEmergencyBedSelect() {
  const kq = document.getElementById('eo_ket_qua')?.value;
  const box = document.getElementById('eo_bed_box');
  const trBox = document.getElementById('eo_transfer_box');
  const bedSel = document.getElementById('eo_bed');
  const mainBedSel = document.getElementById('nt_bed');
  const relBox = document.getElementById('eo_release_notice');
  if (!box) return;

  const showBed = kq === 'nhap_vien';
  box.classList.toggle('hidden', !showBed);
  if (showBed && bedSel) {
    let opts = '';
    if (_activeEoCase?.MaGiuong) {
      opts += `<option value="${_activeEoCase.MaGiuong}">★ Giữ nguyên giường hiện tại: Giường #${_activeEoCase.MaGiuong} — ${_activeEoCase.TenPhong || ''}</option>`;
    }
    if (mainBedSel) opts += mainBedSel.innerHTML;
    bedSel.innerHTML = opts || '<option value="">-- Không có giường trống --</option>';
  }

  const showTransfer = kq === 'chuyen_vien';
  if (trBox) {
    trBox.classList.toggle('hidden', !showTransfer);
    if (showTransfer && _activeEoCase) {
      const sumEl = document.getElementById('eo_transfer_summary');
      if (sumEl && !sumEl.value.trim()) {
        sumEl.value = `Sinh hiệu lúc chuyển: Mạch ${_activeEoCase.nhip_tim ?? '-'} l/p, SpO2 ${_activeEoCase.spo2 ?? '-'}%, HA ${_activeEoCase.huyet_ap_tam_thu ?? '-'}/${_activeEoCase.huyet_ap_tam_truong ?? '-'} mmHg, T ${_activeEoCase.nhiet_do ?? '-'}°C, Glasgow ${_activeEoCase.diem_glasgow ?? '-'}/15. Tình trạng vào viện: ${_activeEoCase.mo_ta_ban_dau || '-'}.`;
      }
    }
  }

  if (relBox) {
    if (['cho_ve', 'chuyen_vien', 'tu_vong'].includes(kq) && _activeEoCase?.MaGiuong) {
      relBox.classList.remove('hidden');
      relBox.textContent = `Lưu ý: Khi kết thúc ca cấp cứu, Giường #${_activeEoCase.MaGiuong} (${_activeEoCase.TenPhong || ''}) sẽ tự động chuyển sang trạng thái Chờ vệ sinh (bao_tri) để Y tá / Lễ tân vệ sinh mở khóa lại.` + (kq === 'chuyen_vien' ? ' Hệ thống đồng thời gửi thông báo cho Lễ tân đóng dấu Giấy chuyển tuyến BHYT & hỗ trợ điều xe.' : '');
    } else if (kq === 'chuyen_vien') {
      relBox.classList.remove('hidden');
      relBox.textContent = 'Hệ thống sẽ lưu hồ sơ Chuyển viện vào database, tạo Giấy chuyển tuyến chuẩn BHYT và gửi thông báo ngay cho Lễ tân hỗ trợ đóng dấu & điều xe.';
    } else {
      relBox.classList.add('hidden');
    }
  }
}

function appendEoNote(txt) {
  const el = document.getElementById('eo_xu_tri');
  if (!el) return;
  const cur = el.value.trim();
  if (!cur.toLowerCase().includes(txt.toLowerCase())) {
    el.value = cur ? `${cur}\n${txt}` : txt;
  }
}

function openEmergencyOutcomeModal(id) {
  const c = (window._bsEmergencyCases || []).find(x => x.id === id);
  _activeEoCase = c || null;
  document.getElementById('eo_id').value = id;
  document.getElementById('eoModalTitle').textContent = `Xử trí & Kết thúc Ca Cấp cứu — #CC-${id} (${c?.TenBenhNhan || ''})`;
  const sum = document.getElementById('eoCaseSummary');
  if (sum && c) {
    sum.innerHTML = `
      <div><strong>Bệnh nhân:</strong> ${c.TenBenhNhan || '-'} ${c.ma_so_kham ? `(${c.ma_so_kham})` : ''} • <strong>BHYT:</strong> ${c.BHYT || 'Chưa có'}</div>
      <div><strong>Sinh hiệu mới nhất:</strong> Mạch ${c.nhip_tim ?? '-'} • SpO2 ${c.spo2 ?? '-'}% • HA ${c.huyet_ap_tam_thu ?? '-'}/${c.huyet_ap_tam_truong ?? '-'} • T ${c.nhiet_do ?? '-'}°C • Glasgow ${c.diem_glasgow ?? '-'}/15</div>
      <div><strong>Giường hiện tại:</strong> ${c.MaGiuong ? `Giường #${c.MaGiuong} (${c.TenPhong || ''})` : 'Băng ca Cấp cứu'}</div>
      <div><strong>Triệu chứng ban đầu:</strong> ${c.mo_ta_ban_dau || '-'}</div>`;
  }
  document.getElementById('eo_ket_qua').value = c?.ket_qua_dieu_tri || 'dang_cap_cuu';
  document.getElementById('eo_xu_tri').value = c?.xu_tri_ban_dau || '';
  if (document.getElementById('eo_transfer_hospital')) document.getElementById('eo_transfer_hospital').value = c?.benh_vien_chuyen_den || '';
  if (document.getElementById('eo_transfer_dept')) document.getElementById('eo_transfer_dept').value = c?.khoa_ngoai_vien || 'Khoa Cấp cứu';
  if (document.getElementById('eo_transfer_summary')) document.getElementById('eo_transfer_summary').value = c?.tom_tat_lam_sang || '';
  toggleEmergencyBedSelect();
  document.getElementById('emergencyOutcomeModal').classList.remove('hidden');
}

function closeEmergencyOutcomeModal() {
  document.getElementById('emergencyOutcomeModal').classList.add('hidden');
}

async function submitEmergencyOutcomeModal() {
  const id = +document.getElementById('eo_id').value;
  const xuTri = document.getElementById('eo_xu_tri').value.trim();
  const kq = document.getElementById('eo_ket_qua').value;
  const maGiuong = +document.getElementById('eo_bed')?.value || null;
  if (!id || !xuTri) return toast('Vui lòng nhập nội dung xử trí cấp cứu', false);
  if (kq === 'nhap_vien' && !maGiuong) return toast('Vui lòng chọn Giường để chuyển bệnh nhân vào Nội trú', false);
  const payload = { xu_tri_ban_dau: xuTri, ket_qua_dieu_tri: kq };
  if (kq === 'nhap_vien' && maGiuong) payload.MaGiuong = maGiuong;
  if (kq === 'chuyen_vien') {
    const bv = (document.getElementById('eo_transfer_hospital')?.value || '').trim();
    if (!bv) return toast('Vui lòng nhập Tên Bệnh viện tuyến trên tiếp nhận', false);
    payload.benh_vien_chuyen_den = bv;
    payload.khoa_ngoai_vien = (document.getElementById('eo_transfer_dept')?.value || '').trim() || 'Khoa Cấp cứu';
    payload.phuong_tien_van_chuyen = document.getElementById('eo_transfer_vehicle')?.value || 'Xe cứu thương bệnh viện (có BS + ĐD hộ tống)';
    payload.ly_do_chuyen_vien = document.getElementById('eo_transfer_reason')?.value || 'Đủ điều kiện chuyển tuyến — Vượt khả năng chuyên môn kỹ thuật';
    payload.tom_tat_lam_sang = (document.getElementById('eo_transfer_summary')?.value || '').trim() || xuTri;
  }
  const r = await api(`/cap-cuu/${id}/xu-tri`, 'POST', payload);
  toast(r.message, r.success);
  if (r.success) {
    closeEmergencyOutcomeModal();
    await init();
  }
}

function printDoctorReferralSlip(caseId) {
  const d = (window._bsEmergencyCases || []).find(x => x.id === caseId);
  if (!d) return;
  const w = window.open('', '_blank', 'width=820,height=980');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in (popup)', false);
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Giấy Chuyển Tuyến #CV-${d.ma_phieu_chuyen_vien || d.id}</title>
    <style>body{font-family:'Times New Roman',serif;padding:28px;color:#0f172a;font-size:14px;line-height:1.55}
    .top{display:flex;justify-content:space-between;text-align:center;margin-bottom:14px}
    .title{text-align:center;font-size:19px;font-weight:bold;margin:10px 0 4px}
    .box{border:1px solid #475569;padding:10px 14px;margin-bottom:12px}
    .sig{display:flex;justify-content:space-between;text-align:center;margin-top:28px}</style></head><body>
    <div class="top">
      <div><strong>SỞ Y TẾ TP. HỒ CHÍ MINH</strong><br><strong>BỆNH VIỆN ĐA KHOA MEDICORE</strong><br>Số: #CV-${d.ma_phieu_chuyen_vien || d.id}/GCT-CC</div>
      <div><strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong><br><strong>Độc lập - Tự do - Hạnh phúc</strong><br><em>Ngày ${new Date().toLocaleDateString('vi-VN')}</em></div>
    </div>
    <div class="title">GIẤY CHUYỂN TUYẾN KHÁM BỆNH, CHỮA BỆNH BHYT</div>
    <div style="text-align:center;margin-bottom:14px"><strong>Kính gửi: ${d.benh_vien_chuyen_den || 'Bệnh viện tuyến trên'}</strong>${d.khoa_ngoai_vien ? ` (${d.khoa_ngoai_vien})` : ''}</div>
    <div class="box">
      <div><strong>1. Họ và tên người bệnh:</strong> ${d.TenBenhNhan || ''} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Giới tính:</strong> ${d.gioitinh || '-'} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Ngày sinh:</strong> ${d.ngaysinh || '-'}</div>
      <div><strong>2. Địa chỉ:</strong> ${d.diachi || '-'} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>CCCD:</strong> ${d.cccd || '-'} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Sổ khám:</strong> ${d.ma_so_kham || '-'}</div>
      <div><strong>3. Số thẻ BHYT:</strong> <strong>${d.BHYT || 'Không có / Tự chi trả'}</strong></div>
      <div><strong>4. Người liên hệ khẩn cấp:</strong> ${d.nguoi_lien_he_khan || '-'} — SĐT: ${d.sdt_khan_cap || '-'}</div>
      <div><strong>5. Đã được tiếp nhận cấp cứu tại:</strong> Khoa Cấp cứu — BV Đa khoa MediCore từ lúc ${d.thoi_diem_tiep_nhan || '-'} (Mã hồ sơ #CC-${d.id})</div>
    </div>
    <div class="box">
      <div><strong>6. Tóm tắt dấu hiệu lâm sàng &amp; Sinh hiệu lúc chuyển:</strong></div>
      <div style="margin:4px 0">Mạch: ${d.nhip_tim ?? '-'} l/p &nbsp;|&nbsp; SpO2: ${d.spo2 ?? '-'}% &nbsp;|&nbsp; HA: ${d.huyet_ap_tam_thu ?? '-'}/${d.huyet_ap_tam_truong ?? '-'} mmHg &nbsp;|&nbsp; Nhiệt độ: ${d.nhiet_do ?? '-'}°C &nbsp;|&nbsp; Nhịp thở: ${d.nhip_tho ?? '-'} l/p &nbsp;|&nbsp; Glasgow: ${d.diem_glasgow ?? '-'}/15</div>
      <div style="white-space:pre-line">${d.tom_tat_lam_sang || d.mo_ta_ban_dau || '-'}</div>
      <div style="margin-top:8px"><strong>7. Các phương pháp, kỹ thuật, thuốc đã sử dụng trước khi chuyển:</strong></div>
      <div style="white-space:pre-line">${d.xu_tri_ban_dau || '-'}</div>
      <div style="margin-top:8px"><strong>8. Lý do chuyển tuyến:</strong> <strong>${d.ly_do_chuyen_vien || 'Đủ điều kiện chuyển tuyến — Vượt khả năng chuyên môn'}</strong></div>
      <div style="margin-top:6px"><strong>9. Phương tiện vận chuyển &amp; Kíp hộ tống:</strong> ${d.phuong_tien_van_chuyen || 'Xe cứu thương bệnh viện (có BS + ĐD hộ tống)'}</div>
    </div>
    <div class="sig">
      <div><strong>BÁC SĨ ĐIỀU TRỊ</strong><br><em>(Ký, ghi rõ họ tên)</em><br><br><br><strong>${d.TenBacSi ? 'BS. ' + d.TenBacSi : ''}</strong></div>
      <div><strong>NGƯỜI CÓ THẨM QUYỀN CHUYỂN TUYẾN</strong><br><em>(Ký tên, đóng dấu)</em><br><br><br><strong>GIÁM ĐỐC / TRỰC LÃNH ĐẠO</strong></div>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

function printDoctorEmergencySlip(caseId) {
  const d = (window._bsEmergencyCases || []).find(x => x.id === caseId);
  if (!d) return;
  const w = window.open('', '_blank', 'width=760,height=900');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in (popup)', false);
  const outMap = { dang_cap_cuu: 'Đang theo dõi cấp cứu', cho_ve: 'Ổn định — Cho xuất viện về nhà', nhap_vien: 'Chuyển vào Khoa Nội trú điều trị tiếp', chuyen_vien: 'Chuyển tuyến trên', tu_vong: 'Tử vong' };
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Phiếu Xử trí Cấp cứu #CC-${d.id}</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;color:#0f172a;font-size:13px;line-height:1.55}
    .hdr{text-align:center;border-bottom:2px solid #be123c;padding-bottom:10px;margin-bottom:14px}
    .box{border:1px solid #cbd5e1;border-radius:8px;padding:10px 14px;margin-bottom:12px}</style></head><body>
    <div class="hdr">
      <div style="font-weight:bold">BỆNH VIỆN ĐA KHOA MEDICORE — KHOA CẤP CỨU</div>
      <div style="font-size:20px;font-weight:900;color:#be123c;margin-top:4px">PHIẾU XỬ TRÍ &amp; KẾT THÚC CẤP CỨU</div>
      <div style="font-size:12px;color:#475569">Mã hồ sơ: <strong>#CC-${d.id}</strong> &nbsp;|&nbsp; Tiếp nhận: ${d.thoi_diem_tiep_nhan || '-'}</div>
    </div>
    <div class="box">
      <div><strong>Họ tên bệnh nhân:</strong> ${d.TenBenhNhan || ''} &nbsp;|&nbsp; <strong>Sổ khám:</strong> ${d.ma_so_kham || '-'} &nbsp;|&nbsp; <strong>BHYT:</strong> ${d.BHYT || 'Chưa có'}</div>
      <div><strong>Kết quả xử trí:</strong> <strong style="color:#be123c">${outMap[d.ket_qua_dieu_tri] || d.ket_qua_dieu_tri}</strong></div>
      <div><strong>Giường / Phòng:</strong> ${d.MaGiuong ? `Giường #${d.MaGiuong} — ${d.TenPhong || ''}` : 'Băng ca Cấp cứu'} &nbsp;|&nbsp; <strong>Bác sĩ phụ trách:</strong> ${d.TenBacSi ? 'BS. ' + d.TenBacSi : '-'}</div>
    </div>
    <div class="box">
      <div><strong>Sinh hiệu mới nhất:</strong> Mạch ${d.nhip_tim ?? '-'} l/p • SpO2 ${d.spo2 ?? '-'}% • HA ${d.huyet_ap_tam_thu ?? '-'}/${d.huyet_ap_tam_truong ?? '-'} mmHg • Nhiệt độ ${d.nhiet_do ?? '-'}°C • Glasgow ${d.diem_glasgow ?? '-'}/15</div>
      <div style="margin-top:6px"><strong>Tình trạng lúc vào viện:</strong> ${d.mo_ta_ban_dau || '-'}</div>
      <div style="margin-top:6px;white-space:pre-line"><strong>Quá trình chăm sóc &amp; Xử trí của Bác sĩ:</strong>\n${d.xu_tri_ban_dau || '-'}</div>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

window._currentBookPatientId = null;

function resetDocPatientFilters() {
  ['bs_patient_q', 'bs_pt_gender', 'bs_pt_bhyt', 'bs_pt_blood'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  ['bs_pt_allergy', 'bs_pt_inpatient'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.checked = false;
  });
  searchDocPatients();
}

async function searchDocPatients() {
  const params = new URLSearchParams();
  const q = document.getElementById('bs_patient_q')?.value.trim() || '';
  const gt = document.getElementById('bs_pt_gender')?.value || '';
  const bhyt = document.getElementById('bs_pt_bhyt')?.value || '';
  const blood = document.getElementById('bs_pt_blood')?.value || '';
  const allergy = document.getElementById('bs_pt_allergy')?.checked ? '1' : '';
  const inp = document.getElementById('bs_pt_inpatient')?.checked ? '1' : '';
  if (q) params.set('q', q);
  if (gt) params.set('gioitinh', gt);
  if (bhyt) params.set('co_bhyt', bhyt);
  if (blood) params.set('nhom_mau', blood);
  if (allergy) params.set('co_di_ung', '1');
  if (inp) params.set('dang_noi_tru', '1');

  const res = await api('/bacsi/benh-nhan' + (params.toString() ? '?' + params.toString() : ''));
  const rows = res?.data || [];
  const total = res?.total_matched ?? rows.length;
  const badge = document.getElementById('bs_pt_count_badge');
  if (badge) badge.textContent = `Hiển thị ${rows.length} / ${total} bệnh nhân`;

  const hasRealVal = (v) => {
    const s = String(v || '').trim().toLowerCase();
    return s !== '' && !['không', 'khong', 'không có', 'khong co', 'none', 'no', '-'].includes(s);
  };

  document.getElementById('docPatientsBox').innerHTML = rows.length === 0
    ? '<div class="p-6 text-center text-slate-500 rounded-xl border border-dashed">Không tìm thấy bệnh nhân nào phù hợp với điều kiện lọc.</div>'
    : rows.map(p => {
      const realAllergy = hasRealVal(p.tien_su_di_ung);
      const realDisease = hasRealVal(p.benh_nen);
      const nv = p.noi_tru_hien_tai;
      const tv = p.lich_kham_hom_nay;
      return `
      <div class="p-4 rounded-2xl border ${nv ? 'border-sky-300 bg-sky-50/30' : 'border-slate-200 bg-white'} hover:border-slate-300 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2 py-0.5 rounded-lg bg-[#0F4C81] text-white font-extrabold">#BN ${p.MaBenhNhan}</span>
            <strong class="text-sm text-slate-900">${p.HoTen}</strong>
            <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200 font-bold">${p.ma_so_kham || 'Chưa cấp SKB'}</span>
            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">${p.gioitinh ?? '-'} • ${p.tuoi !== null && p.tuoi !== undefined ? p.tuoi + ' tuổi' : (p.ngaysinh ?? '-')}</span>
            ${p.nhom_mau ? `<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">Máu: ${p.nhom_mau}</span>` : ''}
            ${p.BHYT ? `<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">BHYT: ${p.BHYT}</span>` : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Dịch vụ</span>'}
            ${nv ? `<span class="px-2 py-0.5 rounded-full bg-sky-600 text-white font-bold">🛏 Đang nội trú: ${nv.TenPhong || ''} (Giường #${nv.MaGiuong})</span>` : ''}
            ${tv ? `<span class="px-2 py-0.5 rounded-full bg-amber-500 text-white font-bold">📅 Có lịch hôm nay (STT #${tv.SoThuTu ?? '--'})</span>` : ''}
          </div>
          <div class="flex flex-wrap items-center gap-1.5 shrink-0">
            <button type="button" onclick="openPatient360(${p.MaBenhNhan})" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Hồ sơ 360°</button>
            <button type="button" onclick="openMedicalBook(${p.MaBenhNhan})" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] hover:opacity-95 text-white font-semibold">Sổ khám</button>
            ${tv && window._appointmentsById?.[tv.MaLichKham] ? `<button type="button" onclick="selectRecord(${tv.MaLichKham})" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">Khám hôm nay</button>` : ''}
          </div>
        </div>
        <div class="grid md:grid-cols-2 gap-2.5 bg-slate-50/80 rounded-xl p-2.5 border border-slate-200/70">
          <div class="space-y-0.5 text-slate-700">
            <div><strong>SĐT:</strong> ${p.sdt ?? '-'} • <strong>CCCD:</strong> ${p.cccd ?? '-'} • <strong>NS:</strong> ${p.ngaysinh ?? '-'}</div>
            <div><strong>Email:</strong> ${p.email ?? '-'}</div>
            <div><strong>Địa chỉ:</strong> ${p.diachi ?? '-'}</div>
            <div><strong>Liên hệ khẩn cấp:</strong> ${p.nguoi_lien_he_khan || 'Chưa cập nhật'}${p.sdt_khan_cap ? ' — SĐT: ' + p.sdt_khan_cap : ''}</div>
          </div>
          <div class="space-y-1">
            <div class="flex flex-wrap gap-1.5 text-[11px]">
              <span class="px-2 py-0.5 rounded bg-white border font-semibold">Khám: <strong>${p.so_lan_kham ?? 0}</strong></span>
              <span class="px-2 py-0.5 rounded bg-white border font-semibold">Đơn thuốc: <strong>${p.so_don_thuoc ?? 0}</strong></span>
              <span class="px-2 py-0.5 rounded bg-white border font-semibold">Phiếu CLS: <strong>${p.so_phieu_cls ?? 0}</strong></span>
              ${p.so_ca_cap_cuu > 0 ? `<span class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 font-bold">Cấp cứu: ${p.so_ca_cap_cuu}</span>` : ''}
            </div>
            ${p.ngay_kham_gan_nhat ? `<div class="text-teal-900 bg-teal-50 border border-teal-200 rounded-lg px-2 py-1">Khám gần nhất (<strong>${p.ngay_kham_gan_nhat}</strong>${p.bac_si_gan_nhat ? ' • BS. ' + p.bac_si_gan_nhat : ''}): <strong>${p.chan_doan_gan_nhat || 'Chưa có chẩn đoán'}</strong>${p.icd10_gan_nhat ? ` (${p.icd10_gan_nhat})` : ''}</div>` : '<div class="text-slate-400">Chưa có lượt khám trước đây</div>'}
            ${realDisease ? `<div class="text-amber-800 font-semibold">Bệnh nền: ${p.benh_nen}</div>` : ''}
            ${realAllergy ? `<div class="text-red-700 font-bold">⚠ Tiền sử dị ứng: ${p.tien_su_di_ung}</div>` : ''}
          </div>
        </div>
      </div>`;
    }).join('');
}

let _p360Data = null;
async function openPatient360(maBenhNhan) {
  document.getElementById('patient360Modal').classList.remove('hidden');
  document.getElementById('p360Title').textContent = `Đang tải hồ sơ bệnh nhân #BN ${maBenhNhan}...`;
  document.getElementById('p360HeaderCard').innerHTML = '';
  document.getElementById('p360Body').innerHTML = '<div class="p-4 text-slate-400">Đang tổng hợp toàn bộ dữ liệu y khoa...</div>';

  const res = await api(`/bacsi/benh-nhan/${maBenhNhan}/tong-hop`);
  if (!res?.success || !res.data) {
    document.getElementById('p360Body').innerHTML = '<div class="p-4 text-red-600">Không tải được hồ sơ 360°.</div>';
    return;
  }
  _p360Data = res.data;
  const bn = _p360Data.benh_nhan || {};
  document.getElementById('p360Title').textContent = `${bn.HoTen || ''} (#BN ${bn.MaBenhNhan} • ${bn.ma_so_kham || 'Chưa có SKB'})`;
  document.getElementById('p360HeaderCard').innerHTML = `
    <div class="grid md:grid-cols-3 gap-2.5 text-xs">
      <div class="space-y-0.5">
        <div><strong>Giới tính / Tuổi:</strong> ${bn.gioitinh || '-'} • ${bn.tuoi ?? '-'} tuổi (NS: ${bn.ngaysinh || '-'})</div>
        <div><strong>SĐT:</strong> ${bn.sdt || '-'} • <strong>CCCD:</strong> ${bn.cccd || '-'}</div>
        <div><strong>Địa chỉ:</strong> ${bn.diachi || '-'}</div>
      </div>
      <div class="space-y-0.5">
        <div><strong>Thẻ BHYT:</strong> <strong class="text-emerald-700">${bn.BHYT || 'Khám dịch vụ'}</strong></div>
        <div><strong>Sổ khám bệnh:</strong> ${bn.ma_so_kham || 'Chưa cấp'} ${bn.ngay_cap ? '(Cấp: ' + bn.ngay_cap + ')' : ''}</div>
        <div><strong>Liên hệ khẩn:</strong> ${bn.nguoi_lien_he_khan || '-'} (${bn.sdt_khan_cap || '-'})</div>
      </div>
      <div class="space-y-0.5">
        <div><strong>Nhóm máu:</strong> <strong class="text-rose-700">${bn.nhom_mau || 'Chưa rõ'}</strong></div>
        <div><strong>Tiền sử dị ứng:</strong> <strong class="text-red-700">${bn.tien_su_di_ung || 'Không'}</strong></div>
        <div><strong>Tiền sử bệnh nền:</strong> ${bn.tien_su_benh || 'Không'}</div>
      </div>
    </div>`;

  const counts = {
    visits: (_p360Data.lich_su_kham || []).length,
    cls: (_p360Data.lich_su_cls || []).length,
    inpatient: (_p360Data.lich_su_noi_tru || []).length,
    emergency: (_p360Data.lich_su_cap_cuu || []).length,
    transfer: (_p360Data.lich_su_chuyen_vien || []).length,
  };
  const labels = {
    visits: `Khám & Đơn thuốc (${counts.visits})`,
    cls: `Kết quả CLS (${counts.cls})`,
    inpatient: `Nội trú (${counts.inpatient})`,
    emergency: `Cấp cứu (${counts.emergency})`,
    transfer: `Chuyển tuyến (${counts.transfer})`,
  };
  document.querySelectorAll('.p360-tab').forEach(btn => {
    btn.textContent = labels[btn.dataset.p360tab] || btn.textContent;
  });
  switchP360Tab('visits');
}

function switchP360Tab(tab) {
  document.querySelectorAll('.p360-tab').forEach(btn => {
    const active = btn.dataset.p360tab === tab;
    btn.className = 'p360-tab px-3 py-2 rounded-t-xl ' + (active ? 'font-bold bg-[#0F4C81] text-white' : 'font-semibold text-slate-600 hover:bg-slate-100');
  });
  const body = document.getElementById('p360Body');
  if (!body || !_p360Data) return;

  if (tab === 'visits') {
    const list = _p360Data.lich_su_kham || [];
    body.innerHTML = !list.length ? '<div class="p-4 text-slate-400">Chưa có lượt khám nào.</div>' : list.map(v => `
      <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 space-y-1">
        <div class="flex flex-wrap justify-between gap-2">
          <strong class="text-[#0F4C81]">${v.Ngay} (${v.TenCa || '-'}) • ${v.TenPhong || '-'} • BS. ${v.TenBacSi || '-'}</strong>
          <span class="px-2 py-0.5 rounded bg-white border font-semibold">${({pending:'Chờ xác nhận',confirmed:'Đã xác nhận',examining:'Đang khám',cho_ket_qua_xn:'Chờ kết quả CLS',completed:'Hoàn thành',cancelled:'Đã hủy',vang_mat:'Vắng mặt'}[v.TrangThai] || v.TrangThai)}</span>
        </div>
        ${v.ly_do_kham ? `<div><strong>Lý do khám:</strong> ${v.ly_do_kham}</div>` : ''}
        <div><strong>Chẩn đoán:</strong> ${v.ChanDoan || 'Chưa có'}${v.ma_icd10_chinh ? ' (ICD-10: ' + v.ma_icd10_chinh + ')' : ''} • <strong>Hướng ĐT:</strong> ${v.HuongDieuTri || '-'}</div>
        ${v.nhiet_do ? `<div class="text-slate-600">Sinh hiệu: ${v.nhiet_do}°C • HA ${v.huyet_ap_tam_thu ?? '-'}/${v.huyet_ap_tam_truong ?? '-'} • Mạch ${v.nhip_tim ?? '-'} • SpO2 ${v.spo2 ?? '-'}% • BMI ${v.bmi ?? '-'}</div>` : ''}
        ${v.don_thuoc?.length ? `<div class="text-teal-800 font-semibold">💊 Đơn thuốc: ${v.don_thuoc.map(t => `${t.TenThuoc} (x${t.SoLuong} — ${t.LieuDung || ''})`).join('; ')}</div>` : ''}
      </div>`).join('');
  } else if (tab === 'cls') {
    const list = _p360Data.lich_su_cls || [];
    body.innerHTML = !list.length ? '<div class="p-4 text-slate-400">Chưa có phiếu Cận lâm sàng nào.</div>' : list.map(c => {
      const rawFilm = String(c.FileKetQua || '').trim();
      const filmUrl = !rawFilm ? '' : ((rawFilm.startsWith('http://') || rawFilm.startsWith('https://') || rawFilm.startsWith('/')) ? rawFilm : ('/' + rawFilm));
      const hasFilm = !!filmUrl;
      const stLabel = (c.TrangThai === 'processing' && hasFilm)
        ? '📷 Đã chụp • Chờ BS đọc'
        : ({pending:'Chờ thực hiện',processing:'Đang thực hiện',completed:'Đã có kết quả',cancelled:'Đã hủy'}[c.TrangThai] || c.TrangThai);
      const isImg = hasFilm && !filmUrl.toLowerCase().endsWith('.pdf');
      return `
      <div class="p-3 rounded-xl border ${c.la_gia_tri_nguy_hiem ? 'border-red-300 bg-red-50/50' : 'border-slate-200 bg-slate-50/60'} space-y-1.5">
        <div class="flex justify-between gap-2">
          <strong class="text-slate-800">${c.TenDichVu || 'Dịch vụ CLS'} (#Phiếu ${c.MaPhieu}${c.ma_mau ? ' • ' + c.ma_mau : ''})</strong>
          <span class="text-slate-500">${String(c.NgayChiDinh || '').slice(0, 16)} • <strong>${stLabel}</strong></span>
        </div>
        <div><strong>Kết quả:</strong> ${c.KetQua || (hasFilm ? 'Đã có phim CĐHA — chờ bác sĩ đọc & ký' : 'Đang chờ')} ${c.ChiSo ? `(Chỉ số: ${c.ChiSo})` : ''} ${c.la_gia_tri_nguy_hiem ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-red-600 text-white font-bold">NGUY HIỂM</span>' : ''}</div>
        ${c.mo_ta_cdha ? `<div class="text-xs text-slate-600"><strong>Mô tả kỹ thuật:</strong> ${c.mo_ta_cdha}</div>` : ''}
        ${hasFilm ? `<div class="pt-1 flex flex-wrap items-center gap-3">
          ${isImg ? `<a href="${filmUrl}" target="_blank" rel="noopener"><img src="${filmUrl}" alt="Phim CĐHA" class="h-24 rounded-lg border border-slate-300 object-cover bg-slate-900 hover:opacity-90" onerror="this.style.display='none'"></a>` : ''}
          <a href="${filmUrl}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0B3A63] text-white text-xs font-semibold">🖼️ Xem phim / Tệp kết quả gốc</a>
        </div>` : ''}
        ${c.danh_gia_bs ? `<div class="text-indigo-800">Nhận xét BS: ${c.danh_gia_bs}</div>` : ''}
      </div>`;
    }).join('');
  } else if (tab === 'inpatient') {
    const list = _p360Data.lich_su_noi_tru || [];
    body.innerHTML = !list.length ? '<div class="p-4 text-slate-400">Chưa có lịch sử nhập viện nội trú.</div>' : list.map(n => `
      <div class="p-3 rounded-xl border border-sky-200 bg-sky-50/40 space-y-1">
        <div class="flex justify-between gap-2">
          <strong class="text-[#0F4C81]">#NV-${n.MaNhapVien} • ${n.TenKhoa || ''} — ${n.TenPhong || ''} (Giường #${n.MaGiuong})</strong>
          <span class="px-2 py-0.5 rounded bg-white border font-semibold">${({dang_dieu_tri:'Đang điều trị',da_xuat_vien:'Đã xuất viện',chuyen_vien:'Chuyển viện'}[n.TrangThai] || n.TrangThai)}</span>
        </div>
        <div><strong>Ngày nhập:</strong> ${n.NgayNhap} • <strong>ICD-10:</strong> ${n.ma_icd10_chinh || '-'} • <strong>Nguồn:</strong> ${n.nguon_nhap_vien || '-'}</div>
        <div><strong>Lý do:</strong> ${n.LyDo || '-'}</div>
      </div>`).join('');
  } else if (tab === 'emergency') {
    const list = _p360Data.lich_su_cap_cuu || [];
    body.innerHTML = !list.length ? '<div class="p-4 text-slate-400">Chưa có hồ sơ cấp cứu.</div>' : list.map(e => `
      <div class="p-3 rounded-xl border border-red-200 bg-red-50/40 space-y-1">
        <div class="flex justify-between gap-2">
          <strong class="text-red-700">#CC-${e.id} • Triage: ${String(e.mau_triage || '').toUpperCase()} • Glasgow: ${e.diem_glasgow ?? '-'}/15</strong>
          <span class="px-2 py-0.5 rounded bg-white border font-semibold">${e.ket_qua_dieu_tri}</span>
        </div>
        <div><strong>Tiếp nhận:</strong> ${e.thoi_diem_tiep_nhan} • ${e.TenPhong || 'Băng ca CC'} • BS: ${e.TenBacSi || '-'}</div>
        <div><strong>Tình trạng:</strong> ${e.mo_ta_ban_dau || '-'}</div>
        ${e.xu_tri_ban_dau ? `<div class="text-teal-800 whitespace-pre-line"><strong>Xử trí:</strong> ${e.xu_tri_ban_dau}</div>` : ''}
      </div>`).join('');
  } else {
    const list = _p360Data.lich_su_chuyen_vien || [];
    body.innerHTML = !list.length ? '<div class="p-4 text-slate-400">Chưa có lịch sử chuyển khoa / chuyển viện.</div>' : list.map(t => `
      <div class="p-3 rounded-xl border border-purple-200 bg-purple-50/40 space-y-1">
        <div class="flex justify-between gap-2">
          <strong class="text-purple-900">#CV-${t.id} • ${t.loai === 'chuyen_vien' ? 'Chuyển viện: ' + (t.benh_vien_chuyen_den || '') : 'Chuyển khoa: ' + (t.TenKhoaNoiBo || '')}</strong>
          <span class="text-slate-500">${String(t.created_at || '').slice(0, 16)}</span>
        </div>
        <div><strong>Lý do:</strong> ${t.ly_do || '-'}${t.phuong_tien_van_chuyen ? ' • <strong>Phương tiện:</strong> ' + t.phuong_tien_van_chuyen : ''}</div>
      </div>`).join('');
  }
}

window._currentBookData = null;

async function searchBookPatients() {
  const q = document.getElementById('skb_search_q')?.value.trim() || '';
  const box = document.getElementById('skb_search_results');
  if (!box) return;
  if (!q) return toast('Nhập Tên, SĐT, CCCD, BHYT hoặc Mã Sổ để tìm', false);
  box.classList.remove('hidden');
  box.innerHTML = '<div class="p-2.5 text-slate-400">Đang tìm bệnh nhân...</div>';
  const res = await api('/bacsi/benh-nhan?q=' + encodeURIComponent(q));
  const rows = res?.data || [];
  if (!rows.length) {
    box.innerHTML = '<div class="p-2.5 text-amber-700">Không tìm thấy bệnh nhân phù hợp.</div>';
    return;
  }
  box.innerHTML = rows.slice(0, 15).map(p => `
    <div onclick="openMedicalBook(${p.MaBenhNhan})" class="p-2.5 hover:bg-sky-50 cursor-pointer flex items-center justify-between gap-2">
      <div>
        <div class="font-bold text-slate-800">${p.HoTen} <span class="text-teal-700 font-semibold">(${p.ma_so_kham || '#BN ' + p.MaBenhNhan})</span></div>
        <div class="text-[11px] text-slate-500">${p.gioitinh || '-'} • ${p.ngaysinh || '-'} • SĐT: ${p.sdt || '-'} • CCCD: ${p.cccd || '-'} • BHYT: ${p.BHYT || 'Dịch vụ'}</div>
      </div>
      <span class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-bold shrink-0">Mở Sổ</span>
    </div>`).join('');
}

async function openMedicalBook(maBenhNhan) {
  window._currentBookPatientId = maBenhNhan;
  document.getElementById('skb_search_results')?.classList.add('hidden');
  const res = await api(`/so-kham-benh/benh-nhan/${maBenhNhan}`);
  if (!res?.success || !res.data) {
    toast(res?.message || 'Không tải được sổ khám bệnh', false);
    return;
  }
  window._currentBookData = res.data;
  const bn = res.data.benh_nhan || {};
  const book = res.data.so_kham_benh || {};
  const fullName = `${bn.ho ?? ''} ${bn.ten ?? ''}`.trim();
  const hasRealAllergy = (v) => {
    const s = String(v || '').trim().toLowerCase();
    return s !== '' && !['không', 'khong', 'không có', 'khong co', 'none', 'no', '-'].includes(s);
  };
  const realAllergy = hasRealAllergy(book.tien_su_di_ung);

  document.getElementById('skb_code').textContent = book.ma_so_kham || `BN #${maBenhNhan}`;
  document.getElementById('btnSkb360')?.classList.remove('hidden');
  document.getElementById('btnSkbPrint')?.classList.remove('hidden');

  document.getElementById('skb_patient_info').innerHTML = `
    <div class="grid md:grid-cols-3 gap-3">
      <div class="space-y-0.5">
        <div class="text-[10px] font-bold uppercase text-slate-400">Thông tin Sổ &amp; Định danh</div>
        <div class="font-extrabold text-sm text-[#0F4C81]">${fullName} <span class="text-xs font-normal text-slate-500">(#BN ${bn.MaBenhNhan})</span></div>
        <div><strong>Giới tính / NS:</strong> ${bn.gioitinh ?? '-'} • ${bn.ngaysinh ?? '-'}</div>
        <div><strong>Ngày cấp sổ:</strong> ${book.ngay_cap || '-'} • <strong>Trạng thái:</strong> <span class="text-emerald-700 font-bold">${({hoat_dong:'Đang hoạt động',active:'Đang hoạt động',tam_khoa:'Tạm khóa'}[book.trang_thai] || book.trang_thai || 'Đang hoạt động')}</span></div>
      </div>
      <div class="space-y-0.5">
        <div class="text-[10px] font-bold uppercase text-slate-400">Liên hệ &amp; BHYT</div>
        <div><strong>SĐT:</strong> ${bn.sdt ?? '-'} • <strong>CCCD:</strong> ${bn.cccd ?? '-'}</div>
        <div><strong>Thẻ BHYT:</strong> <strong class="${bn.BHYT ? 'text-emerald-700' : 'text-slate-600'}">${bn.BHYT || 'Khám dịch vụ'}</strong></div>
        <div><strong>Địa chỉ:</strong> ${bn.diachi ?? '-'}</div>
      </div>
      <div class="space-y-0.5">
        <div class="text-[10px] font-bold uppercase text-slate-400">Thông tin Y khoa nền</div>
        <div><strong>Nhóm máu:</strong> <strong class="text-rose-700">${book.nhom_mau || 'Chưa xác định'}</strong></div>
        <div class="${realAllergy ? 'text-red-700 font-bold' : 'text-slate-600'}">${realAllergy ? '⚠ Dị ứng: ' + book.tien_su_di_ung : 'Dị ứng: Không ghi nhận'}</div>
        <div><strong>Liên hệ khẩn:</strong> ${book.nguoi_lien_he_khan || '-'}${book.sdt_khan_cap ? ' (' + book.sdt_khan_cap + ')' : ''}</div>
      </div>
    </div>`;

  document.getElementById('skb_blood').value = book.nhom_mau || '';
  document.getElementById('skb_allergy').value = book.tien_su_di_ung || '';
  document.getElementById('skb_history').value = book.tien_su_benh || '';
  if (document.getElementById('skb_contact_name')) document.getElementById('skb_contact_name').value = book.nguoi_lien_he_khan || '';
  if (document.getElementById('skb_contact_phone')) document.getElementById('skb_contact_phone').value = book.sdt_khan_cap || '';
  if (document.getElementById('skb_note')) document.getElementById('skb_note').value = book.ghi_chu || '';
  document.getElementById('skb_edit_box').classList.remove('hidden');
  document.getElementById('skb_visits_wrap')?.classList.remove('hidden');

  renderMedicalBookVisits();
  navRoleSection('sec-book');
}

function renderMedicalBookVisits() {
  const visits = window._currentBookData?.lich_su_kham || [];
  const q = (document.getElementById('skb_visit_q')?.value || '').trim().toLowerCase();
  const rows = visits.filter(v => {
    if (!q) return true;
    const drugs = (v.don_thuoc || []).map(t => t.TenThuoc).join(' ');
    const cls = (v.can_lam_sang || []).map(c => c.TenDichVu + ' ' + (c.KetQua || '')).join(' ');
    const hay = `${v.Ngay} ${v.TenBacSi} ${v.ChanDoan || ''} ${v.ma_icd10_chinh || ''} ${v.ly_do_kham || ''} ${drugs} ${cls}`.toLowerCase();
    return hay.includes(q);
  });
  const cnt = document.getElementById('skb_visits_count');
  if (cnt) cnt.textContent = rows.length;

  document.getElementById('skb_visits').innerHTML = rows.length === 0
    ? '<div class="p-4 rounded-xl border border-dashed text-center text-slate-400">Không có lượt khám nào phù hợp trong sổ.</div>'
    : rows.map(v => `
      <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="font-bold text-[#0F4C81]">${v.Ngay} (${v.TenCa ?? '-'}) • ${v.TenPhong || 'Phòng khám'} • BS. ${v.TenBacSi}${v.ChuyenKhoa ? ' (' + v.ChuyenKhoa + ')' : ''}</div>
          <div class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded bg-white border text-slate-600">#LK ${v.MaLichKham}</span>
            <span class="px-2 py-0.5 rounded bg-white border font-semibold">${({pending:'Chờ xác nhận',confirmed:'Đã xác nhận',examining:'Đang khám',cho_ket_qua_xn:'Chờ kết quả CLS',completed:'Hoàn thành',cancelled:'Đã hủy',vang_mat:'Vắng mặt'}[v.TrangThai] || v.TrangThai)}</span>
            ${v.trang_thai_ho_so === 'da_ky' ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Đã ký số</span>' : ''}
          </div>
        </div>
        ${v.ly_do_kham ? `<div><strong>Lý do khám:</strong> ${v.ly_do_kham}</div>` : ''}
        <div><strong>Chẩn đoán:</strong> ${v.ChanDoan ?? 'Chưa có'} ${v.ma_icd10_chinh ? `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-900 font-bold">ICD-10: ${v.ma_icd10_chinh}</span>` : ''} ${v.HuongDieuTri ? `• <strong>Hướng ĐT:</strong> ${v.HuongDieuTri}` : ''} ${v.ngay_tai_kham ? `• <strong>Tái khám:</strong> ${v.ngay_tai_kham}` : ''}</div>
        ${v.TinhTrang ? `<div class="text-slate-600"><strong>Tình trạng &amp; Dặn dò:</strong> ${v.TinhTrang}</div>` : ''}
        ${v.nhiet_do || v.huyet_ap_tam_thu || v.spo2 ? `<div class="text-slate-600"><strong>Sinh hiệu:</strong> T ${v.nhiet_do ?? '-'}°C • HA ${v.huyet_ap_tam_thu ?? '-'}/${v.huyet_ap_tam_truong ?? '-'} • Mạch ${v.nhip_tim ?? '-'} • SpO2 ${v.spo2 ?? '-'}% • BMI ${v.bmi ?? '-'}</div>` : ''}
        ${(v.don_thuoc && v.don_thuoc.length) ? `<div class="rounded-lg bg-teal-50 border border-teal-200 px-2.5 py-1.5 text-teal-900"><strong>💊 Đơn thuốc:</strong> ${v.don_thuoc.map(t => `${t.TenThuoc} (x${t.SoLuong}${t.DonViTinh ? ' ' + t.DonViTinh : ''}${t.LieuDung ? ' — ' + t.LieuDung : ''})`).join('; ')}</div>` : ''}
        ${(v.can_lam_sang && v.can_lam_sang.length) ? `<div class="rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1.5 text-indigo-900"><strong>🔬 Cận lâm sàng:</strong> ${v.can_lam_sang.map(c => `${c.TenDichVu}: ${c.KetQua || 'Chờ KQ'}${c.ChiSo ? ' (' + c.ChiSo + ')' : ''}`).join(' • ')}</div>` : ''}
      </div>`).join('');
}

async function saveMedicalBook() {
  if (!window._currentBookPatientId) return;
  const r = await api(`/so-kham-benh/benh-nhan/${window._currentBookPatientId}`, 'PUT', {
    nhom_mau: document.getElementById('skb_blood').value.trim() || null,
    tien_su_di_ung: document.getElementById('skb_allergy').value.trim() || null,
    tien_su_benh: document.getElementById('skb_history').value.trim() || null,
    nguoi_lien_he_khan: document.getElementById('skb_contact_name')?.value.trim() || null,
    sdt_khan_cap: document.getElementById('skb_contact_phone')?.value.trim() || null,
    ghi_chu: document.getElementById('skb_note')?.value.trim() || null,
  });
  toast(r.message || 'Đã cập nhật sổ khám bệnh', r.success);
  if (r.success) {
    await openMedicalBook(window._currentBookPatientId);
    searchDocPatients();
  }
}

function printDoctorMedicalBook() {
  const d = window._currentBookData;
  if (!d) return toast('Chưa chọn bệnh nhân để in Sổ khám bệnh', false);
  const bn = d.benh_nhan || {};
  const book = d.so_kham_benh || {};
  const visits = d.lich_su_kham || [];
  const w = window.open('', '_blank', 'width=840,height=980');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in (popup)', false);
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Sổ Khám Bệnh ${book.ma_so_kham || ''}</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;color:#0f172a;font-size:13px;line-height:1.5}
    .hdr{text-align:center;border-bottom:2px solid #0F4C81;padding-bottom:10px;margin-bottom:14px}
    .box{border:1px solid #cbd5e1;border-radius:8px;padding:10px 14px;margin-bottom:12px}
    .visit{border:1px solid #e2e8f0;border-radius:6px;padding:8px 12px;margin-bottom:8px}</style></head><body>
    <div class="hdr">
      <div style="font-weight:bold">BỆNH VIỆN ĐA KHOA MEDICORE</div>
      <div style="font-size:20px;font-weight:900;color:#0F4C81;margin-top:4px">SỔ KHÁM BỆNH ĐIỆN TỬ</div>
      <div style="font-size:12px;color:#475569">Mã sổ: <strong>${book.ma_so_kham || '-'}</strong> &nbsp;|&nbsp; Ngày cấp: <strong>${book.ngay_cap || '-'}</strong></div>
    </div>
    <div class="box">
      <div><strong>Họ tên:</strong> ${bn.ho ?? ''} ${bn.ten ?? ''} &nbsp;|&nbsp; <strong>Giới tính:</strong> ${bn.gioitinh ?? '-'} &nbsp;|&nbsp; <strong>Ngày sinh:</strong> ${bn.ngaysinh ?? '-'}</div>
      <div><strong>SĐT:</strong> ${bn.sdt ?? '-'} &nbsp;|&nbsp; <strong>CCCD:</strong> ${bn.cccd ?? '-'} &nbsp;|&nbsp; <strong>Thẻ BHYT:</strong> ${bn.BHYT || 'Dịch vụ'}</div>
      <div><strong>Địa chỉ:</strong> ${bn.diachi ?? '-'}</div>
      <div><strong>Nhóm máu:</strong> ${book.nhom_mau || 'Chưa rõ'} &nbsp;|&nbsp; <strong>Tiền sử dị ứng:</strong> ${book.tien_su_di_ung || 'Không'} &nbsp;|&nbsp; <strong>Bệnh nền:</strong> ${book.tien_su_benh || 'Không'}</div>
      <div><strong>Người liên hệ khẩn:</strong> ${book.nguoi_lien_he_khan || '-'} — SĐT: ${book.sdt_khan_cap || '-'}</div>
      ${book.ghi_chu ? `<div><strong>Ghi chú y khoa:</strong> ${book.ghi_chu}</div>` : ''}
    </div>
    <h3 style="color:#0F4C81;margin:12px 0 8px">LỊCH SỬ KHÁM BỆNH &amp; ĐIỀU TRỊ (${visits.length} lượt)</h3>
    ${visits.map(v => `
      <div class="visit">
        <div><strong>${v.Ngay} (${v.TenCa || '-'})</strong> — BS. ${v.TenBacSi || '-'} — ${v.TenPhong || ''}</div>
        <div><strong>Chẩn đoán:</strong> ${v.ChanDoan || 'Chưa có'} ${v.ma_icd10_chinh ? '(ICD-10: ' + v.ma_icd10_chinh + ')' : ''}</div>
        ${v.don_thuoc?.length ? `<div><strong>Đơn thuốc:</strong> ${v.don_thuoc.map(t => `${t.TenThuoc} x${t.SoLuong}`).join(', ')}</div>` : ''}
        ${v.can_lam_sang?.length ? `<div><strong>CLS:</strong> ${v.can_lam_sang.map(c => `${c.TenDichVu}: ${c.KetQua || '-'}`).join('; ')}</div>` : ''}
      </div>`).join('') || '<div>Chưa có lượt khám nào.</div>'}
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

init();
searchDocPatients();
async function refreshQueueAndAlertsOnly() {
  const dateEl = document.getElementById('filterDate');
  const selectedDate = (dateEl && dateEl.value) ? dateEl.value : getTodayStr();
  const [lk, al] = await Promise.all([
    api(`/bacsi/lich-kham?ngay_bat_dau=${selectedDate}&ngay_ket_thuc=${selectedDate}`),
    api('/bacsi/critical-alerts'),
  ]);
  const schedules = lk?.data || [];
  window._doctorInfo = lk?.doctor_info || null;
  window._todaySchedules = schedules;
  window._appointments = schedules.flatMap(s =>
    (s.LichKham || []).map(item => ({
      ...item,
      TenCa: s.TenCa ?? '',
      GioBatDau: s.GioBatDau ?? '',
      GioKetThuc: s.GioKetThuc ?? '',
      TenPhong: s.TenPhong ?? '',
      KhuPhong: s.KhuPhong ?? '',
      TenKhoaPhong: s.TenKhoaPhong ?? ''
    }))
  );
  const statusOrder = { examining: 0, confirmed: 1, cho_ket_qua_xn: 2, completed: 3, 'no-show': 4, vang_mat: 4 };
  window._appointments.sort((a, b) => {
    const oa = statusOrder[a.TrangThai] ?? 9;
    const ob = statusOrder[b.TrangThai] ?? 9;
    if (oa !== ob) return oa - ob;
    return (a.SoThuTu || 0) - (b.SoThuTu || 0);
  });
  window._appointmentsById = Object.fromEntries(window._appointments.map(a => [a.MaLichKham, a]));
  renderAppointments();
  const alerts = al?.data || [];
  const alertsEl = document.getElementById('alertsBox');
  if (alertsEl) {
    alertsEl.innerHTML = alerts.length === 0 ? '<p class="text-slate-500">Không có cảnh báo nào.</p>' : alerts.map(a => `<div class="p-3 rounded-xl bg-red-50 border border-red-200 flex justify-between items-center"><div><strong>Phiếu #${a.MaPhieu}</strong> (${a.TenBenhNhan ?? ''}) - ${a.TenDichVu ?? ''}: <span class="text-red-700 font-semibold">${a.KetQua ?? ''}</span></div><button onclick="ack(${a.MaPhieu})" class="px-3 py-1 rounded bg-red-600 text-white text-xs">Đã xem</button></div>`).join('');
  }
}

let _knownClsIds = null;
function playClsChime() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    [880, 1174].forEach((freq, idx) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.frequency.value = freq;
      gain.gain.setValueAtTime(0.08, ctx.currentTime + idx * 0.14);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.14 + 0.25);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(ctx.currentTime + idx * 0.14);
      osc.stop(ctx.currentTime + idx * 0.14 + 0.26);
    });
  } catch (_) {}
}

function renderPatientClsResults(item) {
  const clsBox = document.getElementById('patientClsResults');
  if (!clsBox) return;
  const phieus = item?.PhieuChiDinh || [];
  if (phieus.length === 0) {
    clsBox.innerHTML = `
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600">
        <div class="flex items-center justify-between mb-1">
          <span class="font-bold text-slate-700">Kết quả XN &amp; CĐHA</span>
          <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Realtime 5s</span>
        </div>
        Chưa có kết quả (bệnh nhân chưa có phiếu chỉ định XN/CĐHA nào).
      </div>`;
    return;
  }
  const dgBadge = d => d === 'high' ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">Cao</span>'
    : (d === 'low' ? '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-bold">Thấp</span>'
    : (d === 'normal' ? '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Bình thường</span>' : ''));
  const allDetails = phieus.flatMap(p => p.ChiTiet || []);
  const doneCount = allDetails.filter(c => c.TrangThai === 'completed').length;
  const hasCompleted = doneCount > 0;
  clsBox.innerHTML = `
    <div class="flex items-center justify-between pt-1">
      <span class="font-bold text-slate-700">Kết quả CLS (${doneCount}/${allDetails.length} có KQ)</span>
      <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Realtime 5s</span>
    </div>
    ${doneCount < allDetails.length ? '<div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-medium">⏳ Chưa có đủ kết quả — đang chờ KTV trả kết quả, hệ thống sẽ tự cập nhật ngay khi có.</div>' : ''}
    ${hasCompleted ? `<button type="button" onclick="resumeAfterLab(${item.MaLichKham})" class="w-full py-1.5 rounded-lg bg-teal-600 text-white text-[11px] font-bold">Gọi BN đọc kết quả (Phát loa)</button>` : ''}` +
    phieus.map(p => `
      <div class="p-2.5 rounded-xl border bg-slate-50 space-y-2">
        <div class="flex items-center justify-between">
          <strong>Phiếu #${p.MaPhieu}</strong>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${p.TrangThai === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">${({pending:'Chờ thực hiện',processing:'Đang thực hiện',completed:'Đã có kết quả',cancelled:'Đã hủy'}[p.TrangThai] || p.TrangThai)}</span>
        </div>
        ${(p.ChiTiet || []).map(c => {
          const isDone = c.TrangThai === 'completed';
          const isCdha = String(c.loai_dich_vu || '').toLowerCase() === 'cdha' || !!c.ma_cdha || !!c.FileKetQua;
          const needsCdhaSign = isCdha && !!c.FileKetQua && c.trang_thai_ket_qua !== 'da_ky';
          const crit = c.la_gia_tri_nguy_hiem ? '<span class="px-1.5 py-0.5 rounded bg-red-600 text-white font-bold text-[10px]">NGUY HIỂM</span>' : '';
          const refRange = (c.gia_tri_tham_chieu_min != null || c.gia_tri_tham_chieu_max != null)
            ? `${c.gia_tri_tham_chieu_min ?? '—'} ~ ${c.gia_tri_tham_chieu_max ?? '—'} ${c.don_vi_ket_qua || ''}`.trim()
            : (c.don_vi_ket_qua || '');
          const mainVal = c.ChiSo || c.KetQua || (isDone ? 'Đã hoàn tất' : (needsCdhaSign ? '📷 Đã chụp • Chờ BS ký đọc phim' : (c.TrangThai === 'processing' ? (isCdha ? '📷 Đang chụp CĐHA...' : '⚙️ Đang chạy máy XN...') : '⏳ Đang chờ KTV tiếp nhận...')));
          return `
            <div class="p-2 rounded-lg bg-white border ${c.la_gia_tri_nguy_hiem ? 'border-red-300 bg-red-50/40' : 'border-slate-200'} space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-1">
                <span class="font-semibold text-slate-800">${c.TenDichVu || 'Dịch vụ'}</span>
                <div class="flex items-center gap-1">${crit} ${dgBadge(c.danh_gia)}</div>
              </div>
              <div class="text-slate-700">Kết quả: <strong class="text-[#0F4C81]">${mainVal}</strong>${refRange ? ` <span class="text-[11px] text-slate-500">(TC: ${refRange})</span>` : ''}</div>
              ${(c.ma_mau || c.may_xet_nghiem) ? `<div class="text-[11px] text-slate-500">${c.ma_mau ? '🏷️ Mẫu: <strong>' + c.ma_mau + '</strong>' : ''}${c.ma_mau && c.may_xet_nghiem ? ' • ' : ''}${c.may_xet_nghiem ? '⚙️ ' + c.may_xet_nghiem : ''}</div>` : ''}
              ${c.KetQua && c.ChiSo && c.KetQua !== c.ChiSo ? `<div class="text-[11px] text-slate-600">Nhận xét KTV: <em>${c.KetQua}</em></div>` : ''}
              ${c.ly_do_tu_choi_mau ? `<div class="p-1.5 rounded bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">⚠️ KTV từ chối mẫu: ${c.ly_do_tu_choi_mau}</div>` : ''}
              ${c.nhan_xet_bs_cdha ? `<div class="text-slate-600">Nhận xét CĐHA: <em>${c.nhan_xet_bs_cdha}</em></div>` : ''}
              ${c.FileKetQua ? `<div><a href="${c.FileKetQua}" target="_blank" class="text-[#0F4C81] underline font-semibold">Xem ảnh / file kết quả CĐHA</a></div>` : ''}
              ${needsCdhaSign ? `
                <div class="p-2 rounded-lg bg-violet-50 border border-violet-200 space-y-1.5">
                  <div class="text-[11px] font-bold text-violet-900">✍️ Ký đọc phim CĐHA</div>
                  <div class="flex gap-1.5">
                    <input id="cdha_sign_note_${c.MaChiTietPhieu}" value="${(c.nhan_xet_bs_cdha || '').replace(/"/g, '&quot;')}" placeholder="Nhập kết luận đọc phim CĐHA..." class="flex-1 px-2 py-1 rounded border bg-white text-[11px]">
                    <button type="button" onclick="signCdhaFilm(${c.MaChiTietPhieu})" class="px-2.5 py-1 rounded bg-violet-700 hover:bg-violet-800 text-white text-[11px] font-bold shrink-0">Ký đọc phim</button>
                  </div>
                </div>` : ''}
              ${isDone ? `
                <div class="pt-1 border-t border-slate-100 space-y-1">
                  <div class="flex gap-1">
                    <select id="cls_dg_lvl_${c.MaChiTietPhieu}" class="px-2 py-1 rounded border bg-white text-[11px] font-semibold">
                      <option value="binh_thuong" ${c.muc_do_danh_gia === 'binh_thuong' ? 'selected' : ''}>Đánh giá: Bình thường</option>
                      <option value="theo_doi" ${c.muc_do_danh_gia === 'theo_doi' ? 'selected' : ''}>Cần theo dõi</option>
                      <option value="bat_thuong" ${c.muc_do_danh_gia === 'bat_thuong' ? 'selected' : ''}>Bất thường - Cần xử trí</option>
                      <option value="can_lam_lai" ${c.muc_do_danh_gia === 'can_lam_lai' ? 'selected' : ''}>Đề nghị làm lại</option>
                    </select>
                    <button type="button" onclick="saveClsEvaluation(${c.MaChiTietPhieu})" class="px-2.5 py-1 rounded bg-[#0F4C81] text-white text-[11px] font-semibold shrink-0">Lưu đánh giá</button>
                  </div>
                  <input id="cls_dg_txt_${c.MaChiTietPhieu}" value="${(c.danh_gia_bs || '').replace(/"/g, '&quot;')}" placeholder="Nhận xét lâm sàng của bác sĩ..." class="w-full px-2 py-1 rounded border text-[11px]">
                </div>` : ''}
            </div>`;
        }).join('')}
      </div>`).join('');
}

async function saveClsEvaluation(maChiTiet) {
  const lvl = document.getElementById(`cls_dg_lvl_${maChiTiet}`)?.value || 'binh_thuong';
  const txt = document.getElementById(`cls_dg_txt_${maChiTiet}`)?.value.trim() || '';
  const r = await api(`/bacsi/phieu-chi-dinh/${maChiTiet}/danh-gia`, 'POST', {
    muc_do_danh_gia: lvl,
    danh_gia_bs: txt || null,
  });
  toast(r.message, r.success);
  if (r.success) refreshQueueAndAlertsOnly();
}

async function signCdhaFilm(maChiTiet) {
  const note = document.getElementById(`cdha_sign_note_${maChiTiet}`)?.value.trim() || '';
  if (!note) {
    toast('Vui lòng nhập nhận xét / kết luận đọc phim CĐHA trước khi ký', false);
    return;
  }
  const r = await api(`/can-lam-sang/cdha/${maChiTiet}/ky-doc-phim`, 'POST', {
    nhan_xet_bs_cdha: note,
  });
  toast(r?.message || 'Đã ký đọc phim CĐHA', !!r?.success);
  if (r?.success) {
    const maLk = +document.getElementById('bs_lk').value;
    await refreshQueueAndAlertsOnly();
    if (maLk) await selectRecord(maLk);
  }
}

async function pollClsRealtime() {
  if (document.hidden) return;
  try {
    const res = await api('/bacsi/cls-updates');
    const rows = res?.data || [];
    const firstRun = _knownClsIds === null;
    if (firstRun) _knownClsIds = new Set(rows.map(r => r.MaChiTietPhieu));

    const newItems = firstRun ? [] : rows.filter(r => !_knownClsIds.has(r.MaChiTietPhieu));
    rows.forEach(r => _knownClsIds.add(r.MaChiTietPhieu));

    const box = document.getElementById('clsRealtimeBox');
    if (box) {
      box.innerHTML = rows.length === 0
        ? '<p class="text-slate-500">Chưa có kết quả XN/CĐHA nào trả về hôm nay.</p>'
        : rows.slice(0, 8).map(r => `
          <div class="p-3 rounded-xl border ${r.la_gia_tri_nguy_hiem ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-200'} flex flex-wrap items-center justify-between gap-2">
            <div>
              <strong>${r.TenDichVu || 'CLS'}</strong> • BN <strong>${r.TenBenhNhan || ''}</strong> (Ca khám #${r.MaLichKham})
              <div class="text-xs text-slate-600">KQ: <strong class="text-[#0F4C81]">${r.ChiSo || r.KetQua || '-'}</strong>${r.may_xet_nghiem ? ` • ⚙️ ${r.may_xet_nghiem}` : ''}${r.ma_mau ? ` • Mẫu ${r.ma_mau}` : ''} • Lúc: ${r.NgayCoKetQua || ''} ${r.muc_do_danh_gia ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">✓ BS đã đánh giá</span>` : '<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">⏳ Chờ BS kiểm tra</span>'}</div>
            </div>
            <button onclick="selectRecord(${r.MaLichKham})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white text-xs font-semibold">Xem &amp; Kiểm tra</button>
          </div>`).join('');
    }

    if (newItems.length > 0) {
      const latest = newItems[0];
      playClsChime();
      toast(`🔔 Có kết quả mới: ${latest.TenDichVu || 'CLS'} — BN ${latest.TenBenhNhan || ''}`, !latest.la_gia_tri_nguy_hiem);
      await refreshQueueAndAlertsOnly();
      const openLk = +document.getElementById('bs_lk')?.value;
      if (openLk && newItems.some(x => Number(x.MaLichKham) === openLk) && window._appointmentsById?.[openLk]) {
        renderPatientClsResults(window._appointmentsById[openLk]);
      }
    }
  } catch (_) {}
}

setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token')) return;
  const examSec = document.getElementById('sec-exam');
  if (examSec && !examSec.classList.contains('hidden')) {
    pollClsRealtime();
  }
}, 5000);

setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) {
    refreshQueueAndAlertsOnly();
  }
}, 25000);

window._secondaryIcds = [];
window._lockSecondaryIcds = false;
window._tuvanList = [];

function initSecondaryIcdOptions() {
  const src = document.getElementById('bs_icd');
  const dst = document.getElementById('bs_icd_phu_add');
  if (!src || !dst || dst.options.length > 0) return;
  dst.innerHTML = '<option value="">-- Chọn bệnh kèm theo (ICD-10 phụ) --</option>' +
    [...src.options].map(o => `<option value="${o.value}">${o.textContent}</option>`).join('');
}

function addSecondaryIcd() {
  const sel = document.getElementById('bs_icd_phu_add');
  const code = sel?.value?.trim();
  if (!code) return;
  const mainCode = document.getElementById('bs_icd')?.value;
  if (code === mainCode) return toast('Mã này đã được chọn làm bệnh chính', false);
  window._secondaryIcds = window._secondaryIcds || [];
  if (window._secondaryIcds.some(x => x.ma_icd10 === code)) return toast('Bệnh kèm theo này đã có trong danh sách', false);
  const label = sel.options[sel.selectedIndex]?.textContent || code;
  const ten = label.includes('—') ? label.split('—').slice(1).join('—').trim() : label;
  window._secondaryIcds.push({ ma_icd10: code, ten_benh: ten });
  sel.value = '';
  renderSecondaryIcds();
}

function removeSecondaryIcd(code) {
  if (window._lockSecondaryIcds) return;
  window._secondaryIcds = (window._secondaryIcds || []).filter(x => x.ma_icd10 !== code);
  renderSecondaryIcds();
}

function renderSecondaryIcds() {
  const box = document.getElementById('bs_icd_phu_tags');
  if (!box) return;
  const list = window._secondaryIcds || [];
  if (list.length === 0) {
    box.innerHTML = '<span class="text-[11px] text-slate-400">Chưa chọn bệnh kèm theo.</span>';
    return;
  }
  box.innerHTML = list.map(x => `
    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-900 text-xs">
      <strong>${x.ma_icd10}</strong>${x.ten_benh ? `<span>— ${x.ten_benh}</span>` : ''}
      ${window._lockSecondaryIcds ? '' : `<button type="button" onclick="removeSecondaryIcd('${x.ma_icd10}')" class="ml-0.5 text-sky-600 hover:text-red-600 font-bold">&times;</button>`}
    </span>`).join('');
}

async function printRxPdf() {
  const maLk = +document.getElementById('bs_lk').value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân để in đơn thuốc', false);
  const res = await api(`/bacsi/ho-so/${maLk}/in-benh-an`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được dữ liệu đơn thuốc', false);
  const { hospital: h, visit: v, ket_luan: kl, don_thuoc: rx } = res.data;
  if (!rx || rx.length === 0) return toast('Lượt khám này chưa có đơn thuốc nào để in', false);

  const w = window.open('', '_blank', 'width=850,height=900');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in đơn thuốc', false);

  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Don_Thuoc_${v.MaLichKham}</title>
  <style>
    @page { size: A4; margin: 16mm; }
    body { font-family: "Times New Roman", Times, serif; color: #111827; font-size: 13.5px; line-height: 1.45; }
    .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0F4C81; padding-bottom: 8px; margin-bottom: 12px; }
    .h-org { font-weight: bold; color: #0F4C81; font-size: 14px; text-transform: uppercase; }
    .title { text-align: center; font-size: 20px; font-weight: bold; text-transform: uppercase; margin: 10px 0 14px; color: #0F4C81; }
    .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; font-size: 13px; }
    th, td { border: 1px solid #94A3B8; padding: 6px 8px; text-align: left; }
    th { background: #F1F5F9; }
    .note { padding: 8px 10px; border: 1px dashed #64748B; background: #F8FAFC; margin-bottom: 16px; }
    .sign { display: flex; justify-content: flex-end; margin-top: 20px; }
    .sign-box { text-align: center; width: 45%; }
  </style></head><body>
  <div class="head">
    <div><div>SỞ Y TẾ BÌNH DƯƠNG</div><div class="h-org">${h?.name || 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT'}</div><div>${h?.address || '06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương'}</div></div>
    <div style="text-align:right"><div><strong>Mã Lượt Khám:</strong> #${v.MaLichKham}</div><div><strong>Mã BN:</strong> #${v.MaBenhNhan}</div><div><strong>Ngày kê:</strong> ${v.NgayKham || ''}</div></div>
  </div>
  <div class="title">ĐƠN THUỐC</div>
  <div class="grid2">
    <div><strong>Họ và tên:</strong> ${v.TenBenhNhan || ''}</div><div><strong>Giới tính / Ngày sinh:</strong> ${v.gioitinh || '-'} • ${v.ngaysinh || '-'}</div>
    <div><strong>Số điện thoại:</strong> ${v.SdtBenhNhan || '-'}</div><div><strong>Địa chỉ:</strong> ${v.diachi || '-'}</div>
    <div style="grid-column:span 2"><strong>Chẩn đoán:</strong> ${kl?.ChanDoan || '-'}${kl?.ma_icd10_chinh ? ` (ICD-10: ${kl.ma_icd10_chinh})` : ''}</div>
  </div>
  <table>
    <thead><tr><th style="width:40px">STT</th><th>Tên thuốc</th><th style="width:70px">Số lượng</th><th style="width:70px">ĐVT</th><th>Cách dùng &amp; Liều dùng</th></tr></thead>
    <tbody>${rx.map((r, idx) => `<tr><td>${idx + 1}</td><td><strong>${r.TenThuoc || ''}</strong></td><td>${r.SoLuong || 0}</td><td>${r.DonViTinh || ''}</td><td>${r.LieuDung || '-'}</td></tr>`).join('')}</tbody>
  </table>
  <div class="note"><strong>Lời dặn của bác sĩ:</strong> ${kl?.HuongDieuTri || 'Uống thuốc đúng liều lượng, tái khám theo lịch hẹn hoặc ngay khi có dấu hiệu bất thường.'}${kl?.ngay_tai_kham ? `<div style="margin-top:4px"><strong>Hẹn tái khám ngày:</strong> ${String(kl.ngay_tai_kham).slice(0, 10)}</div>` : ''}</div>
  <div class="sign"><div class="sign-box"><div><em>Ngày ${v.NgayKham || ''}</em></div><div><strong>Bác sĩ kê đơn</strong></div><div style="margin-top:44px;font-weight:bold">${v.BangCap ? v.BangCap + ' ' : ''}${v.TenBacSi || ''}</div></div></div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script>
  </body></html>`);
  w.document.close();
}

let _dutyMode = 'mine';
window._dutyRows = [];
window._dutyMeta = null;

function setDutyViewMode(mode) {
  _dutyMode = mode;
  const activeCls = 'px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold';
  const idleCls = 'px-3 py-1.5 rounded-lg text-slate-700 font-semibold hover:bg-white';
  const bMine = document.getElementById('dutyModeMine');
  const bDept = document.getElementById('dutyModeDept');
  const bAll = document.getElementById('dutyModeAll');
  if (bMine) bMine.className = mode === 'mine' ? activeCls : idleCls;
  if (bDept) bDept.className = mode === 'dept' ? activeCls : idleCls;
  if (bAll) bAll.className = mode === 'all' ? activeCls : idleCls;
  loadDutyRoster();
}

function openChiefDutyTab() {
  navRoleSection('sec-chief');
  if (!window._bsLoadedTabs.chief) {
    window._bsLoadedTabs.chief = true;
    loadChiefDashboard().then(() => switchChiefTab('duty'));
  } else {
    switchChiefTab('duty');
  }
}

function renderChiefDutyScheduler() {
  const meta = window._dutyMeta;
  const bar = document.getElementById('chiefDutyShortcutBar');
  if (bar) {
    bar.classList.toggle('hidden', !meta?.is_chief);
  }
}

let _chiefDutyWeekStart = (() => {
  const d = new Date();
  const day = d.getDay();
  const diff = d.getDate() - day + (day === 0 ? -6 : 1);
  return new Date(d.getFullYear(), d.getMonth(), diff);
})();
let _chiefDutyCellState = { ngay: null, maCa: null };

function shiftChiefDutyWeek(deltaDays) {
  _chiefDutyWeekStart = new Date(_chiefDutyWeekStart.getFullYear(), _chiefDutyWeekStart.getMonth(), _chiefDutyWeekStart.getDate() + deltaDays);
  loadChiefDutyMatrix();
}

async function loadChiefDutyMatrix() {
  const matBox = document.getElementById('chiefDutyWeeklyMatrix');
  if (matBox) matBox.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tải ma trận lịch trực 24/7 của khoa...</div>';

  const startStr = fmtLocalIsoDate(_chiefDutyWeekStart);
  const endDate = new Date(_chiefDutyWeekStart.getFullYear(), _chiefDutyWeekStart.getMonth(), _chiefDutyWeekStart.getDate() + 6);
  const endStr = fmtLocalIsoDate(endDate);

  const lbl = document.getElementById('chief_duty_wk_label');
  if (lbl) {
    const f = d => `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}`;
    lbl.textContent = `${f(_chiefDutyWeekStart)} – ${f(endDate)}/${endDate.getFullYear()}`;
  }

  const fromEl = document.getElementById('chief_duty_from');
  const toEl = document.getElementById('chief_duty_to');
  if (fromEl) fromEl.value = startStr;
  if (toEl) toEl.value = endStr;

  const r = await api(`/noi-tru/lich-truc?dept_only=1&tu_ngay=${startStr}&den_ngay=${endStr}`);
  if (!r?.success) {
    if (matBox) matBox.innerHTML = `<div class="p-4 text-center text-rose-500">${escKpi(r?.message || 'Không tải được ma trận lịch trực')}</div>`;
    return;
  }

  const rows = r.data || [];
  const meta = r.meta || {};
  window._dutyMeta = meta;
  const shifts = meta.shifts_catalog || [];
  const fairness = meta.dept_fairness || [];

  // Auto-balance shift checkboxes
  const cbBox = document.getElementById('chiefDutyShiftCheckboxes');
  if (cbBox && !cbBox.dataset.initialized && shifts.length) {
    cbBox.dataset.initialized = '1';
    cbBox.innerHTML = shifts.map(s => {
      const hrs = `${String(s.GioBatDau || '').slice(0, 5)}–${String(s.GioKetThuc || '').slice(0, 5)}`;
      return `<label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50/40 cursor-pointer text-[11px] font-semibold text-slate-800">
        <input type="checkbox" class="chief-duty-ca-cb rounded border-slate-300" value="${s.MaCa}" checked>
        <span>${escKpi(s.TenCa)} <span class="text-slate-500 font-normal">(${hrs})</span></span>
      </label>`;
    }).join('');
  }

  // Fairness cards
  const fBox = document.getElementById('dutyFairnessBox');
  if (fBox) {
    if (!fairness.length) {
      fBox.innerHTML = '<div class="col-span-full text-slate-500">Chưa có bác sĩ / y tá nào trong khoa.</div>';
    } else {
      const maxTot = Math.max(1, ...fairness.map(x => Number(x.total || 0)));
      fBox.innerHTML = fairness.map(d => {
        const pct = Math.round((Number(d.total || 0) / maxTot) * 100);
        const isNurse = d.VaiTro === 'yta';
        const rolePill = isNurse
          ? '<span class="px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 font-bold text-[10px]">Y tá</span>'
          : `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-[#0F4C81] font-bold text-[10px]">${d.la_truong_khoa ? '★ TK' : 'BS'}</span>`;
        return `
          <div class="p-2.5 rounded-xl bg-white border ${isNurse ? 'border-teal-200' : 'border-indigo-200/80'} space-y-1">
            <div class="flex items-center justify-between gap-1">
              <div class="flex items-center gap-1 min-w-0">${rolePill}<strong class="text-slate-900 truncate text-[11px]">${escKpi(d.HoTen)}</strong></div>
              <span class="px-1.5 py-0.5 rounded-full ${isNurse ? 'bg-teal-100 text-teal-800' : 'bg-indigo-100 text-indigo-800'} font-extrabold text-[10px] shrink-0">${d.total} ca</span>
            </div>
            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full ${isNurse ? 'bg-teal-500' : 'bg-indigo-500'} rounded-full" style="width:${pct}%"></div>
            </div>
            <div class="text-[10px] text-slate-500 flex flex-wrap gap-x-2">
              <span>T: <strong>${d.thuong}</strong></span>
              <span>CT: <strong>${d.cuoi_tuan}</strong></span>
              <span>Lễ: <strong>${d.ngay_le}</strong></span>
              <span>XN: <strong class="text-emerald-700">${d.confirmed}</strong></span>
            </div>
          </div>`;
      }).join('');
    }
  }

  // Build 7-day x 4-shift 24/7 Duty Matrix
  const dayNames = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
  const days = [];
  for (let i = 0; i < 7; i++) {
    const dt = new Date(_chiefDutyWeekStart.getFullYear(), _chiefDutyWeekStart.getMonth(), _chiefDutyWeekStart.getDate() + i);
    days.push({
      date: fmtLocalIsoDate(dt),
      isWeekend: i >= 5,
      label: `${dayNames[i]} ${String(dt.getDate()).padStart(2,'0')}/${String(dt.getMonth()+1).padStart(2,'0')}`
    });
  }

  const typeMeta = { thuong: 'Thường', cuoi_tuan: 'Cuối tuần', ngay_le: 'Ngày lễ' };
  let html = '<table class="w-full border-collapse min-w-[840px] text-xs"><thead><tr class="bg-indigo-50 text-indigo-900">';
  html += '<th class="border p-2 text-left w-36">Ca trực 24/7</th>';
  days.forEach(d => {
    html += `<th class="border p-2 text-center ${d.isWeekend ? 'bg-purple-50 text-purple-800' : ''}">${d.label}${d.isWeekend ? '<div class="text-[10px] font-semibold">Cuối tuần</div>' : ''}</th>`;
  });
  html += '</tr></thead><tbody>';

  shifts.forEach(ca => {
    html += `<tr><td class="border p-2 bg-slate-50 font-bold text-indigo-900 align-top">${escKpi(ca.TenCa)}<div class="text-[10px] font-normal text-slate-500">${String(ca.GioBatDau || '').slice(0,5)}–${String(ca.GioKetThuc || '').slice(0,5)}</div></td>`;
    days.forEach(d => {
      const cellRows = rows.filter(x => x.ngay === d.date && Number(x.MaCa) === Number(ca.MaCa));
      html += `<td class="border p-1.5 align-top ${d.isWeekend ? 'bg-purple-50/20' : 'bg-white'}">`;
      cellRows.forEach(x => {
        const isNurse = x.VaiTro === 'yta';
        const confirmed = !!x.da_xac_nhan;
        html += `<div class="mb-1.5 p-2 rounded-xl border ${isNurse ? 'bg-teal-50/70 border-teal-200' : 'bg-sky-50/70 border-sky-200'} space-y-1">
          <div class="flex items-center justify-between gap-1">
            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${isNurse ? 'bg-teal-600 text-white' : 'bg-[#0F4C81] text-white'}">${isNurse ? 'Y tá' : 'BS'}</span>
            <span class="text-[9px] font-bold ${confirmed ? 'text-emerald-700' : 'text-amber-700'}">${confirmed ? '✓ Đã XN' : 'Chờ XN'}</span>
          </div>
          <div class="font-bold text-slate-900 truncate text-[11px]">${escKpi(x.HoTen || x.email)}</div>
          <div class="flex items-center justify-between gap-1 text-[10px] text-slate-500">
            <span>${typeMeta[x.loai_truc] || x.loai_truc}</span>
            <button type="button" onclick="chiefDeleteDuty(${x.id})" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-[10px]">Xóa</button>
          </div>
        </div>`;
      });
      html += `<button type="button" onclick="openChiefDutyCellModal('${d.date}', ${ca.MaCa}, '${escKpi(ca.TenCa)}', ${d.isWeekend ? 'true' : 'false'})" class="w-full py-1 rounded-lg border border-dashed border-indigo-300 text-indigo-700 hover:bg-indigo-50 text-[11px] font-semibold">+ Xếp trực</button>`;
      html += '</td>';
    });
    html += '</tr>';
  });

  html += '</tbody></table>';
  if (matBox) matBox.innerHTML = html;
}

function openChiefDutyCellModal(ngay, maCa, tenCa, isWeekend) {
  _chiefDutyCellState = { ngay, maCa };
  document.getElementById('chiefDutyCellSub').textContent = `Ngày ${ngay} • ${tenCa}`;
  const fairness = window._dutyMeta?.dept_fairness || [];
  document.getElementById('chief_duty_cell_user').innerHTML = fairness.map(d => {
    const prefix = d.VaiTro === 'yta' ? '[Y tá' + (d.ten_khu ? ' • ' + d.ten_khu.split('—')[0].trim() : '') + '] ' : (d.la_truong_khoa ? '★ [Trưởng khoa] BS. ' : '[BS] ');
    return `<option value="${d.MaTaiKhoan}">${prefix}${escKpi(d.HoTen)} (${d.total} ca tháng)</option>`;
  }).join('');
  document.getElementById('chief_duty_cell_type').value = isWeekend ? 'cuoi_tuan' : 'thuong';
  document.getElementById('chiefDutyCellModal').classList.remove('hidden');
}

function closeChiefDutyCellModal() {
  document.getElementById('chiefDutyCellModal')?.classList.add('hidden');
}

async function confirmChiefDutyCellModal() {
  const accId = Number(document.getElementById('chief_duty_cell_user')?.value || 0);
  const loaiTruc = document.getElementById('chief_duty_cell_type')?.value || 'thuong';
  if (!accId || !_chiefDutyCellState.ngay || !_chiefDutyCellState.maCa) {
    return toast('Vui lòng chọn nhân sự trực', false);
  }
  const r = await api('/bacsi/truong-khoa/lich-truc', 'POST', {
    MaTaiKhoan: accId,
    ngay: _chiefDutyCellState.ngay,
    MaCa: _chiefDutyCellState.maCa,
    loai_truc: loaiTruc
  });
  toast(r?.message || 'Đã phân công ca trực', !!r?.success);
  if (r?.success) {
    closeChiefDutyCellModal();
    loadChiefDutyMatrix();
  }
}

async function chiefAutoBalanceDuty() {
  const tuNgay = document.getElementById('chief_duty_from')?.value;
  const denNgay = document.getElementById('chief_duty_to')?.value;
  const doiTuong = document.getElementById('chief_duty_role')?.value || 'bacsi';
  const caIds = [...document.querySelectorAll('.chief-duty-ca-cb:checked')].map(el => Number(el.value));
  const ghiDe = !!document.getElementById('chief_duty_overwrite')?.checked;
  if (!tuNgay || !denNgay) return toast('Vui lòng chọn khoảng Từ ngày → Đến ngày', false);
  if (!caIds.length) return toast('Vui lòng chọn ít nhất 1 ca trực cần phủ', false);

  const r = await api('/bacsi/truong-khoa/lich-truc/chia-deu', 'POST', {
    tu_ngay: tuNgay,
    den_ngay: denNgay,
    doi_tuong: doiTuong,
    ca_ids: caIds,
    ghi_de: ghiDe
  });
  toast(r?.message || 'Đã chia ca trực', !!r?.success);
  if (r?.success) {
    document.getElementById('chiefDutyAutoBox')?.classList.add('hidden');
    loadChiefDutyMatrix();
  }
}

async function chiefDeleteDuty(id) {
  if (!confirm(`Bạn có chắc muốn xóa ca trực #${id} của khoa không?`)) return;
  const r = await api(`/bacsi/truong-khoa/lich-truc/${id}`, 'DELETE');
  toast(r?.message || 'Đã xóa ca trực', !!r?.success);
  if (r?.success) {
    if (!document.getElementById('chiefTabPanel-duty')?.classList.contains('hidden')) {
      loadChiefDutyMatrix();
    } else {
      loadDutyRoster();
    }
  }
}

function openWardPatientsFromDuty(tenKhoa) {
  navRoleSection('sec-inpatient');
  switchInpatientErTab('inpatient');
  const deptSel = document.getElementById('bs_inp_dept');
  if (deptSel && tenKhoa) {
    if ([...deptSel.options].some(o => o.value === tenKhoa)) {
      deptSel.value = tenKhoa;
    } else {
      deptSel.value = '';
    }
    renderInpatientList();
  }
}

async function loadDutyRoster() {
  const box = document.getElementById('dutyRosterList');
  if (!box) return;
  const ngay = document.getElementById('dutyFilterDate')?.value || '';
  const qs = new URLSearchParams();
  if (_dutyMode === 'mine') qs.set('mine', '1');
  else if (_dutyMode === 'dept') qs.set('dept_only', '1');
  if (ngay) qs.set('ngay', ngay);
  const r = await api('/noi-tru/lich-truc' + (qs.toString() ? '?' + qs.toString() : ''));
  if (!r?.success) {
    box.innerHTML = `<p class="text-red-600 text-xs">${r?.message || 'Không tải được lịch trực'}</p>`;
    return;
  }
  window._dutyRows = r.data || [];
  window._dutyMeta = r.meta || null;
  renderChiefDutyScheduler();
  renderDutyRoster();
}

function renderDutyRoster() {
  const box = document.getElementById('dutyRosterList');
  if (!box) return;
  const all = window._dutyRows || [];
  const fType = document.getElementById('dutyFilterType')?.value || '';
  const fConf = document.getElementById('dutyFilterConfirm')?.value || '';
  const q = (document.getElementById('dutyFilterQ')?.value || '').trim().toLowerCase();

  const setDT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setDT('duty_kpi_total', all.length);
  setDT('duty_kpi_done', all.filter(x => !!x.da_xac_nhan).length);
  setDT('duty_kpi_pending', all.filter(x => !x.da_xac_nhan).length);
  setDT('duty_kpi_special', all.filter(x => ['cuoi_tuan', 'ngay_le'].includes(x.loai_truc)).length);

  const rows = all.filter(row => {
    if (fType && row.loai_truc !== fType) return false;
    if (fConf === '1' && !row.da_xac_nhan) return false;
    if (fConf === '0' && !!row.da_xac_nhan) return false;
    if (q) {
      const hay = `${row.HoTen || ''} ${row.sdt || ''} ${row.TenKhoa || ''} ${row.ten_khu || ''} ${row.TenCa || ''} ${row.ngay || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (rows.length === 0) {
    box.innerHTML = '<div class="p-6 text-center text-slate-400 rounded-xl border border-dashed">Không có ca trực nào phù hợp bộ lọc.</div>';
    return;
  }

  const todayStr = getTodayStr();
  const typeMeta = {
    thuong: ['Trực thường', 'bg-slate-100 text-slate-700'],
    cuoi_tuan: ['Trực cuối tuần', 'bg-purple-100 text-purple-800'],
    ngay_le: ['Trực ngày lễ', 'bg-rose-100 text-rose-800'],
  };
  const roleLabel = { bacsi: 'Bác sĩ', yta: 'Điều dưỡng / Y tá', admin: 'Quản trị' };

  box.innerHTML = rows.map(row => {
    const confirmed = !!row.da_xac_nhan;
    const isToday = row.ngay === todayStr;
    const [tLbl, tCls] = typeMeta[row.loai_truc] || [row.loai_truc || 'Trực', 'bg-slate-100 text-slate-700'];
    const timeRange = (row.GioBatDau || row.GioKetThuc) ? ` (${String(row.GioBatDau || '').slice(0, 5)} – ${String(row.GioKetThuc || '').slice(0, 5)})` : '';
    const safeKhoa = (row.TenKhoa || '').replace(/'/g, "\\'");
    return `
      <div class="p-4 rounded-2xl border-2 ${isToday ? 'border-sky-300 bg-sky-50/40' : (confirmed ? 'border-emerald-200 bg-emerald-50/30' : 'border-amber-200 bg-amber-50/30')} space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-extrabold">📅 ${row.ngay || '-'}</span>
            ${isToday ? '<span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 font-black text-[10px]">HÔM NAY</span>' : ''}
            <span class="font-extrabold text-slate-900 text-sm">${row.TenCa || ('Ca #' + row.MaCa)}${timeRange}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${tCls}">${tLbl}</span>
            ${row.is_mine ? '<span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold text-[10px]">Ca của tôi</span>' : ''}
          </div>
          <div class="flex flex-wrap items-center gap-1.5">
            ${confirmed
              ? `<span class="px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-800 font-bold">✓ Đã xác nhận${row.xac_nhan_luc ? ' (' + String(row.xac_nhan_luc).slice(0, 16) + ')' : ''}</span>`
              : (row.is_mine
                ? `<button type="button" onclick="confirmDutyShift(${row.id})" class="px-3.5 py-1.5 rounded-xl bg-[#0F4C81] text-white font-bold hover:opacity-95">Xác nhận nhận ca trực</button>`
                : '<span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-800 font-semibold">Chưa xác nhận</span>')}
            ${row.can_manage ? `<button type="button" onclick="chiefDeleteDuty(${row.id})" class="px-2.5 py-1 rounded-xl border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold">Xóa ca</button>` : ''}
          </div>
        </div>
        <div class="grid md:grid-cols-3 gap-2.5 bg-white rounded-xl p-2.5 border border-slate-200/80 text-[11px]">
          <div class="space-y-0.5">
            <div class="text-slate-400 font-bold uppercase text-[10px]">Nhân sự trực &amp; Liên hệ hội chẩn</div>
            <div class="font-bold text-slate-900">${row.HoTen || row.email} <span class="font-normal text-slate-500">(${roleLabel[row.VaiTro] || row.VaiTro})</span></div>
            <div class="text-slate-600">SĐT: <strong>${row.sdt || '-'}</strong>${row.ChuyenKhoa ? ' • ' + row.ChuyenKhoa : ''}</div>
          </div>
          <div class="space-y-0.5">
            <div class="text-slate-400 font-bold uppercase text-[10px]">Khoa · Khu · Tầng phụ trách</div>
            <div class="font-bold text-[#0F4C81]">${row.TenKhoa || 'Trực chung toàn viện'}</div>
            <div class="text-slate-600">${row.ten_khu ? `${row.tang ? row.tang + ' • ' : ''}${row.ten_khu}` : 'Khu Khám bệnh / Cấp cứu'}</div>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <div class="text-slate-400 font-bold uppercase text-[10px]">Tình hình BN tại khoa</div>
              <div class="font-bold text-slate-800 mt-0.5">🛏 ${row.so_bn_noi_tru_khoa ?? 0} BN đang nằm nội trú</div>
            </div>
            <div class="flex flex-wrap gap-1">
              <button type="button" onclick="openWardPatientsFromDuty('${safeKhoa}')" class="px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-[#0F4C81] font-bold hover:bg-sky-100">Xem BN Khoa</button>
              <button type="button" onclick="navRoleSection('sec-inpatient'); switchInpatientErTab('emergency');" class="px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100">Cấp cứu</button>
            </div>
          </div>
        </div>
      </div>`;
  }).join('');
}

async function confirmDutyShift(id) {
  const r = await api(`/noi-tru/lich-truc/${id}/xac-nhan`, 'POST');
  toast(r.message, r.success);
  if (r.success) loadDutyRoster();
}

window._activeTuVanId = null;
window._tuVanMessages = [];
window._tuVanLastMsgId = 0;

async function loadTuVanList(silent = false) {
  const box = document.getElementById('tuvanList');
  if (!box) return;
  const r = await api('/bacsi/tu-van');
  if (!r?.success) {
    if (!silent) box.innerHTML = `<p class="p-4 text-red-600 text-xs">${r?.message || 'Không tải được danh sách tư vấn'}</p>`;
    return;
  }
  window._tuvanList = r.data || [];
  renderTuVanList();
  if (!window._activeTuVanId && window._tuvanList.length > 0 && !document.getElementById('sec-tuvan')?.classList.contains('hidden')) {
    selectTuVanChat(window._tuvanList[0].id);
  }
}

function insertTuVanQuickReply(txt) {
  const el = document.getElementById('tuvanMsgInput');
  if (!el) return;
  el.value = el.value.trim() ? `${el.value.trim()}\n${txt}` : txt;
  el.focus();
}

function renderTuVanList() {
  const box = document.getElementById('tuvanList');
  if (!box) return;
  const all = window._tuvanList || [];
  const setTv = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setTv('tv_kpi_total', all.length);
  setTv('tv_kpi_wait', all.filter(x => x.trang_thai === 'cho_tra_loi').length);
  setTv('tv_kpi_unread', all.reduce((sum, x) => sum + Number(x.so_tin_chua_doc || 0), 0));
  setTv('tv_kpi_done', all.filter(x => x.trang_thai === 'da_tra_loi').length);

  const filter = document.getElementById('tuvanFilterStatus')?.value || 'all';
  const q = (document.getElementById('tuvanSearchInput')?.value || '').trim().toLowerCase();
  const rows = all.filter(x => {
    if (filter !== 'all' && x.trang_thai !== filter) return false;
    if (q) {
      const hay = `${x.TenBenhNhan || ''} ${x.sdt || ''} ${x.ma_so_kham || ''} ${x.tieu_de || ''} ${x.tin_nhan_cuoi || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  if (rows.length === 0) {
    box.innerHTML = '<p class="p-4 text-slate-500 text-xs">Không có cuộc hội thoại nào phù hợp.</p>';
    return;
  }
  box.innerHTML = rows.map(row => {
    const active = Number(window._activeTuVanId) === Number(row.id);
    const name = row.TenBenhNhan || ('BN #' + row.MaBenhNhan);
    const initials = name.trim().split(/\s+/).slice(-1)[0]?.charAt(0)?.toUpperCase() || 'B';
    const unread = Number(row.so_tin_chua_doc || 0);
    const preview = (row.nguoi_gui_cuoi === 'bac_si' ? 'Bạn: ' : '') + (row.tin_nhan_cuoi || row.cau_hoi || '');
    const timeStr = row.thoi_gian_cuoi ? String(row.thoi_gian_cuoi).slice(11, 16) : '';
    const waiting = row.trang_thai === 'cho_tra_loi';
    return `
      <div onclick="selectTuVanChat(${row.id})" class="cursor-pointer px-3.5 py-3 flex items-start gap-2.5 transition ${active ? 'bg-sky-100/80 border-l-4 border-[#0F4C81]' : 'hover:bg-white'}">
        <div class="w-10 h-10 rounded-full ${active ? 'bg-[#0F4C81] text-white' : 'bg-sky-100 text-[#0F4C81]'} flex items-center justify-center font-extrabold text-sm shrink-0">${initials}</div>
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-1">
            <div class="font-bold text-xs text-slate-900 truncate">${name}</div>
            <span class="text-[10px] text-slate-400 shrink-0">${timeStr}</span>
          </div>
          <div class="text-[10px] text-slate-500 truncate">${row.ma_so_kham || '#BN ' + row.MaBenhNhan} • SĐT: ${row.sdt || '-'}</div>
          <div class="text-[11px] font-semibold text-[#0F4C81] truncate mt-0.5">${row.tieu_de || 'Tư vấn sức khỏe'}</div>
          <div class="flex items-center justify-between gap-1 mt-0.5">
            <div class="text-[11px] ${unread > 0 ? 'font-bold text-slate-900' : 'text-slate-500'} truncate">${preview}</div>
            <div class="flex items-center gap-1 shrink-0">
              ${waiting ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Chờ BS</span>' : ''}
              ${unread > 0 ? `<span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">${unread}</span>` : ''}
            </div>
          </div>
        </div>
      </div>`;
  }).join('');
}

async function selectTuVanChat(id) {
  window._activeTuVanId = id;
  window._tuVanLastMsgId = 0;
  window._tuVanMessages = [];
  const row = (window._tuvanList || []).find(x => Number(x.id) === Number(id));
  if (row) row.so_tin_chua_doc = 0;
  renderTuVanList();

  const header = document.getElementById('tuvanChatHeader');
  const strip = document.getElementById('tuvanPatientStrip');
  const composer = document.getElementById('tuvanChatComposer');
  const hasReal = (v) => {
    const s = String(v || '').trim().toLowerCase();
    return s !== '' && !['không', 'khong', 'không có', 'khong co', 'none', 'no', '-'].includes(s);
  };

  if (header && row) {
    const name = row.TenBenhNhan || ('BN #' + row.MaBenhNhan);
    const initials = name.trim().split(/\s+/).slice(-1)[0]?.charAt(0)?.toUpperCase() || 'B';
    header.innerHTML = `
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-10 h-10 rounded-full bg-[#0F4C81] text-white flex items-center justify-center font-extrabold shrink-0">${initials}</div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="font-extrabold text-sm text-slate-900">${name}</span>
            <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200 text-[10px] font-bold">${row.ma_so_kham || '#BN ' + row.MaBenhNhan}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${row.trang_thai === 'da_tra_loi' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${row.trang_thai === 'da_tra_loi' ? 'Đã phản hồi' : 'Đang chờ BS'}</span>
          </div>
          <div class="text-xs text-[#0F4C81] font-semibold truncate">Chủ đề: ${row.tieu_de || 'Tư vấn trực tuyến'}</div>
        </div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0 text-xs">
        <button type="button" onclick="openPatient360(${row.MaBenhNhan})" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Hồ sơ 360°</button>
        <button type="button" onclick="openMedicalBook(${row.MaBenhNhan})" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] hover:opacity-95 text-white font-semibold">Sổ khám</button>
      </div>`;

    if (strip) {
      const realAllergy = hasReal(row.tien_su_di_ung);
      const realDisease = hasReal(row.benh_nen);
      strip.classList.remove('hidden');
      strip.innerHTML = `
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
          <span><strong>Hành chính:</strong> ${row.gioitinh || '-'} • ${row.tuoi != null ? row.tuoi + ' tuổi' : (row.ngaysinh || '-')} • SĐT: <strong>${row.sdt || '-'}</strong> • BHYT: <strong class="text-emerald-700">${row.BHYT || 'Dịch vụ'}</strong></span>
          <span><strong>Nhóm máu:</strong> ${row.nhom_mau || 'Chưa rõ'} • <strong>Tổng lượt khám:</strong> ${row.so_lan_kham ?? 0}</span>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
          ${row.ngay_kham_gan_nhat ? `<span class="text-teal-900"><strong>Khám gần nhất (${row.ngay_kham_gan_nhat}):</strong> ${row.chan_doan_gan_nhat || 'Chưa ghi CĐ'}${row.icd10_gan_nhat ? ' (' + row.icd10_gan_nhat + ')' : ''}</span>` : ''}
          ${realDisease ? `<span class="text-amber-800 font-semibold">Bệnh nền: ${row.benh_nen}</span>` : ''}
          ${realAllergy ? `<span class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold">⚠ Dị ứng: ${row.tien_su_di_ung}</span>` : ''}
        </div>`;
    }
  }
  composer?.classList.remove('hidden');
  await fetchTuVanMessages(false);
}

async function fetchTuVanMessages(incremental = true) {
  const id = window._activeTuVanId;
  if (!id) return;
  const qs = incremental && window._tuVanLastMsgId > 0 ? `?after_id=${window._tuVanLastMsgId}` : '';
  const r = await api(`/tu-van/${id}/tin-nhan${qs}`);
  if (!r?.success) return;
  const newMsgs = r.data || [];
  if (incremental && newMsgs.length === 0) return;

  if (!incremental) {
    window._tuVanMessages = newMsgs;
  } else {
    const existingIds = new Set(window._tuVanMessages.map(m => m.id));
    let hasIncomingFromPatient = false;
    newMsgs.forEach(m => {
      if (!existingIds.has(m.id)) {
        window._tuVanMessages.push(m);
        if (m.nguoi_gui_loai === 'benh_nhan') hasIncomingFromPatient = true;
      }
    });
    if (hasIncomingFromPatient && typeof playClsChime === 'function') playClsChime();
  }
  if (window._tuVanMessages.length > 0) {
    window._tuVanLastMsgId = window._tuVanMessages[window._tuVanMessages.length - 1].id;
  }
  renderTuVanMessages();
}

function renderTuVanMessages() {
  const box = document.getElementById('tuvanChatMessages');
  if (!box) return;
  const msgs = window._tuVanMessages || [];
  if (msgs.length === 0) {
    box.innerHTML = '<div class="text-center text-slate-400 text-xs py-8">Chưa có tin nhắn nào trong hội thoại này.</div>';
    return;
  }
  box.innerHTML = msgs.map(m => {
    const isDoc = m.nguoi_gui_loai === 'bac_si';
    const t = m.created_at ? String(m.created_at).slice(11, 16) : '';
    return `
      <div class="flex ${isDoc ? 'justify-end' : 'justify-start'}">
        <div class="max-w-[78%] rounded-2xl px-3.5 py-2.5 text-sm shadow-sm ${isDoc ? 'bg-[#0F4C81] text-white rounded-br-sm' : 'bg-white text-slate-800 border border-slate-200 rounded-bl-sm'}">
          <div class="whitespace-pre-line break-words">${m.noi_dung || ''}</div>
          <div class="text-[10px] mt-1 text-right ${isDoc ? 'text-sky-200' : 'text-slate-400'}">${t}${isDoc ? (m.da_doc ? ' • Đã xem' : ' • Đã gửi') : ''}</div>
        </div>
      </div>`;
  }).join('');
  box.scrollTop = box.scrollHeight;
}

async function sendTuVanChatMessage() {
  const id = window._activeTuVanId;
  const input = document.getElementById('tuvanMsgInput');
  const text = input?.value?.trim();
  if (!id || !text) return;
  input.value = '';
  const r = await api(`/tu-van/${id}/tin-nhan`, 'POST', { noi_dung: text });
  if (!r?.success) {
    toast(r?.message || 'Gửi tin nhắn thất bại', false);
    input.value = text;
    return;
  }
  if (r.data) {
    window._tuVanMessages.push(r.data);
    window._tuVanLastMsgId = r.data.id;
    renderTuVanMessages();
  }
  loadTuVanList(true);
}

// Realtime polling mỗi 3 giây khi đang mở tab Tư vấn bệnh nhân
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) return;
  const sec = document.getElementById('sec-tuvan');
  if (sec && !sec.classList.contains('hidden')) {
    loadTuVanList(true);
    if (window._activeTuVanId) fetchTuVanMessages(true);
  }
}, 3000);

function initDoctorAttendanceFilter() {
  const yrEl = document.getElementById('attFilterYear');
  if (yrEl && !yrEl.value) yrEl.value = new Date().getFullYear();
}

window._docAttRows = [];
window._docAttToday = null;

async function loadDoctorAttendance() {
  const body = document.getElementById('doctorAttendanceBody');
  if (!body) return;
  const thang = document.getElementById('attFilterMonth')?.value || '';
  const nam = document.getElementById('attFilterYear')?.value || '';
  const qs = new URLSearchParams();
  if (thang) qs.set('thang', thang);
  if (thang && nam) qs.set('nam', nam);
  const url = '/nhan-vien/cham-cong/hom-nay' + (qs.toString() ? `?${qs.toString()}` : '');
  const r = await api(url);
  if (!r?.success) {
    body.innerHTML = `<div class="p-4 text-center text-red-600">${r?.message || 'Không tải được lịch sử chấm công'}</div>`;
    return;
  }
  window._docAttRows = r.data?.history || [];
  window._docAttToday = r.data?.today || null;
  renderDoctorAttendance();
}

function renderDoctorAttendance() {
  const body = document.getElementById('doctorAttendanceBody');
  const sumBox = document.getElementById('doctorAttendanceSummary');
  const todayBox = document.getElementById('attTodayBanner');
  if (!body) return;

  const all = window._docAttRows || [];
  const td = window._docAttToday;

  if (todayBox) {
    if (td && td.gio_checkin) {
      todayBox.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white font-bold text-[10px]">HÔM NAY ĐÃ CHECK-IN</span>
            <span class="ml-2 font-bold text-slate-900">Giờ vào: ${String(td.gio_checkin).slice(11, 16)}</span>
            ${td.gio_checkout ? ` • <span class="font-bold text-teal-700">Giờ ra: ${String(td.gio_checkout).slice(11, 16)}</span>` : ' • <span class="text-amber-700 font-semibold">Đang trong ca làm việc (Check-out trên App điện thoại)</span>'}
            ${td.khoang_cach_m != null ? ` • GPS: ${Math.round(td.khoang_cach_m)}m` : ''}
          </div>
          <span class="text-[11px] text-slate-500 font-semibold">📱 Chấm công trên App MediCore</span>
        </div>`;
    } else {
      todayBox.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div><span class="px-2 py-0.5 rounded-full bg-amber-500 text-white font-bold text-[10px]">HÔM NAY CHƯA CHECK-IN</span> <span class="ml-1.5 text-slate-700">Chấm công vào/ra (GPS &amp; Khuôn mặt) chỉ thực hiện trên <strong>App điện thoại MediCore</strong>.</span></div>
          <button type="button" onclick="openMyHrModal()" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Xem Bảng lương</button>
        </div>`;
    }
  }

  const calcHours = (inStr, outStr) => {
    if (!inStr || !outStr) return null;
    const t1 = new Date(String(inStr).replace(' ', 'T'));
    const t2 = new Date(String(outStr).replace(' ', 'T'));
    const diff = (t2 - t1) / 3600000;
    return diff > 0 && diff < 24 ? diff : null;
  };
  const totalHours = all.reduce((acc, h) => acc + (calcHours(h.gio_checkin, h.gio_checkout) || 0), 0);
  const okCount = all.filter(x => ['dung_gio', 'hoan_thanh'].includes(x.trang_thai)).length;
  const lateCount = all.filter(x => ['di_tre', 'di_muon', 've_som'].includes(x.trang_thai)).length;
  const approvedCount = all.filter(x => x.trang_thai_duyet === 'da_duyet').length;
  const outLocCount = all.filter(x => !!x.checkout_ngoai_vi_tri).length;

  if (sumBox) {
    sumBox.innerHTML = `
      <div class="p-3 rounded-xl bg-sky-50/70 border border-sky-200"><div class="text-sky-800 font-semibold uppercase text-[10px]">Tổng buổi / Giờ làm</div><div class="text-xl font-black text-[#0F4C81] mt-0.5">${all.length} buổi <span class="text-xs font-bold text-slate-500">(${totalHours.toFixed(1)}h)</span></div></div>
      <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200"><div class="text-emerald-800 font-semibold uppercase text-[10px]">Đúng giờ / Hoàn thành</div><div class="text-xl font-black text-emerald-700 mt-0.5">${okCount}</div></div>
      <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200"><div class="text-amber-800 font-semibold uppercase text-[10px]">Đi trễ / Về sớm</div><div class="text-xl font-black text-amber-700 mt-0.5">${lateCount}</div></div>
      <div class="p-3 rounded-xl bg-purple-50/70 border border-purple-200"><div class="text-purple-800 font-semibold uppercase text-[10px]">HR Đã duyệt / Ngoài VT</div><div class="text-xl font-black text-purple-700 mt-0.5">${approvedCount} <span class="text-xs font-bold text-slate-500">/ ${outLocCount} ngoài VT</span></div></div>`;
  }

  const fSt = document.getElementById('attFilterStatus')?.value || '';
  const fAp = document.getElementById('attFilterApprove')?.value || '';
  const q = (document.getElementById('attFilterQ')?.value || '').trim().toLowerCase();

  const rows = all.filter(h => {
    if (fSt && h.trang_thai !== fSt) return false;
    if (fAp && h.trang_thai_duyet !== fAp) return false;
    if (q) {
      const hay = `${h.ngay || ''} ${h.loai_ca || ''} ${h.ghi_chu || ''} ${h.ly_do_ra_ngoai || ''} ${h.ghi_chu_duyet || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (rows.length === 0) {
    body.innerHTML = '<div class="p-6 text-center text-slate-400 rounded-xl border border-dashed">Không có bản ghi chấm công nào phù hợp bộ lọc.</div>';
    return;
  }

  const statusMap = {
    dung_gio: ['Đúng giờ', 'bg-emerald-100 text-emerald-800'],
    hoan_thanh: ['Hoàn thành', 'bg-emerald-600 text-white'],
    di_tre: ['Đi trễ', 'bg-amber-100 text-amber-800'],
    di_muon: ['Đi muộn', 'bg-amber-100 text-amber-800'],
    ve_som: ['Về sớm', 'bg-orange-100 text-orange-800'],
    vang_mat: ['Vắng mặt', 'bg-red-100 text-red-700'],
    nghi_phep: ['Nghỉ phép', 'bg-slate-100 text-slate-700'],
  };
  const approveMap = {
    da_duyet: ['✓ HR Đã duyệt', 'bg-emerald-50 text-emerald-700 border border-emerald-200'],
    cho_duyet: ['Chờ HR duyệt', 'bg-amber-50 text-amber-800 border border-amber-200'],
    tu_choi: ['HR Từ chối', 'bg-red-50 text-red-700 border border-red-200'],
  };
  const shiftMap = { hanh_chinh: 'Ca Hành chính', kham: 'Ca Khám bệnh', truc: 'Ca Trực 24/7' };

  body.innerHTML = rows.map(h => {
    const [stLabel, stCls] = statusMap[h.trang_thai] || [h.trang_thai || '-', 'bg-slate-100 text-slate-700'];
    const [apLabel, apCls] = approveMap[h.trang_thai_duyet] || [h.trang_thai_duyet || 'Chờ duyệt', 'bg-slate-100 text-slate-600'];
    const hrs = calcHours(h.gio_checkin, h.gio_checkout);
    const distIn = (h.khoang_cach_m ?? h.khoang_cach_met) != null ? `${Math.round(h.khoang_cach_m ?? h.khoang_cach_met)} m` : '-';
    const distOut = h.khoang_cach_checkout_m != null ? `${Math.round(h.khoang_cach_checkout_m)} m` : '-';
    return `
      <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-extrabold">📅 ${h.ngay || '-'}</span>
            <span class="px-2 py-0.5 rounded bg-white border font-semibold text-slate-700">${shiftMap[h.loai_ca] || h.loai_ca || 'Ca làm việc'}</span>
            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${stCls}">${stLabel}</span>
            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${apCls}">${apLabel}</span>
            ${h.da_xac_thuc_khuon_mat ? '<span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200 font-bold text-[10px]">✓ FaceID</span>' : ''}
            ${h.checkout_ngoai_vi_tri ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">⚠ Check-out ngoài vị trí</span>' : ''}
          </div>
          ${hrs ? `<span class="font-extrabold text-[#0F4C81]">⏱ ${hrs.toFixed(1)} giờ làm</span>` : ''}
        </div>
        <div class="grid md:grid-cols-3 gap-2.5 bg-white rounded-xl p-2.5 border border-slate-200/80 text-[11px]">
          <div class="space-y-0.5">
            <div class="text-slate-400 font-bold uppercase text-[10px]">Check-in (Vào ca)</div>
            <div><strong>Giờ vào:</strong> ${h.gio_checkin || '-'}</div>
            <div><strong>GPS vào:</strong> ${distIn} ${h.trong_pham_vi ? '<span class="text-emerald-700 font-semibold">(Trong phạm vi)</span>' : ''}</div>
            ${h.anh_checkin ? `<div><a href="${h.anh_checkin}" target="_blank" class="text-[#0F4C81] underline font-semibold">Xem ảnh Check-in</a></div>` : ''}
          </div>
          <div class="space-y-0.5">
            <div class="text-slate-400 font-bold uppercase text-[10px]">Check-out (Tan ca)</div>
            <div><strong>Giờ ra:</strong> ${h.gio_checkout || '<span class="text-slate-400">Chưa check-out</span>'}</div>
            <div><strong>GPS ra:</strong> ${distOut}</div>
            ${h.anh_checkout ? `<div><a href="${h.anh_checkout}" target="_blank" class="text-[#0F4C81] underline font-semibold">Xem ảnh Check-out</a></div>` : ''}
          </div>
          <div class="space-y-0.5">
            <div class="text-slate-400 font-bold uppercase text-[10px]">Ghi chú &amp; Lý do / Duyệt HR</div>
            ${h.ly_do_ra_ngoai ? `<div class="text-amber-800 font-semibold">Lý do ngoài VT: ${h.ly_do_ra_ngoai}</div>` : ''}
            <div><strong>Ghi chú:</strong> ${h.ghi_chu || '-'}</div>
            ${h.ghi_chu_duyet ? `<div class="text-teal-800"><strong>HR duyệt:</strong> ${h.ghi_chu_duyet}${h.duyet_luc ? ' (' + String(h.duyet_luc).slice(0, 16) + ')' : ''}</div>` : ''}
          </div>
        </div>
      </div>`;
  }).join('');
}

window._doctorTemplates = [];
window._patientOldPrescriptions = [];

async function loadDoctorTemplates() {
  const r = await api('/bacsi/mau-nhanh');
  if (!r?.success) return;
  window._doctorTemplates = r.data || [];
  const rxSel = document.getElementById('rxTemplateSelect');
  const clsSel = document.getElementById('clsTemplateSelect');
  if (rxSel) {
    const rxList = window._doctorTemplates.filter(t => t.loai === 'don_thuoc');
    rxSel.innerHTML = '<option value="">-- Mẫu đơn thuốc --</option>' +
      rxList.map(t => `<option value="${t.id}">${t.ten_mau} (${(t.chi_tiet || []).length} thuốc)</option>`).join('');
  }
  if (clsSel) {
    const clsList = window._doctorTemplates.filter(t => t.loai === 'cls');
    clsSel.innerHTML = '<option value="">-- Mẫu CLS --</option>' +
      clsList.map(t => `<option value="${t.id}">${t.ten_mau} (${(t.chi_tiet || []).length} DV)</option>`).join('');
  }
}

async function saveRxTemplate() {
  const items = [];
  document.querySelectorAll('#rxRows > div').forEach(row => {
    const maThuoc = +row.querySelector('.rx-med')?.value;
    const soLuong = +row.querySelector('.rx-qty')?.value;
    const lieuDung = row.querySelector('.rx-dose')?.value?.trim() || 'Theo chỉ định';
    if (maThuoc && soLuong > 0) items.push({ ma_thuoc: maThuoc, so_luong: soLuong, lieu_dung: lieuDung });
  });
  if (items.length === 0) return toast('Vui lòng thêm ít nhất 1 thuốc trước khi lưu mẫu', false);
  const name = prompt('Nhập tên mẫu đơn thuốc (VD: Viêm họng cấp):');
  if (!name || !name.trim()) return;
  const r = await api('/bacsi/mau-nhanh', 'POST', {
    loai: 'don_thuoc',
    ten_mau: name.trim(),
    MaBenh: +document.getElementById('bs_benh')?.value || null,
    chi_tiet: items,
  });
  toast(r.message, r.success);
  if (r.success) loadDoctorTemplates();
}

function applyRxTemplate() {
  const id = +document.getElementById('rxTemplateSelect')?.value;
  if (!id) return toast('Hãy chọn mẫu đơn thuốc để áp dụng', false);
  const tpl = (window._doctorTemplates || []).find(t => Number(t.id) === id);
  if (!tpl || !Array.isArray(tpl.chi_tiet)) return;
  fillRxRows(tpl.chi_tiet);
  toast(`Đã áp dụng mẫu: ${tpl.ten_mau}`);
}

function fillRxRows(items) {
  const container = document.getElementById('rxRows');
  if (!container) return;
  container.innerHTML = '';
  (items || []).forEach(it => {
    addRxRow();
    const last = container.lastElementChild;
    if (!last) return;
    last.querySelector('.rx-med').value = String(it.ma_thuoc ?? it.MaThuoc ?? '');
    last.querySelector('.rx-qty').value = String(it.so_luong ?? it.SoLuong ?? 1);
    last.querySelector('.rx-dose').value = it.lieu_dung ?? it.LieuDung ?? '';
  });
  checkCdssSafety(true);
}

async function saveClsTemplate() {
  const ids = Array.from(document.querySelectorAll('input[name="cls_svc"]:checked')).map(el => +el.value);
  if (ids.length === 0) return toast('Hãy tick ít nhất 1 dịch vụ XN/CĐHA trước khi lưu mẫu', false);
  const name = prompt('Nhập tên gói chỉ định CLS (VD: Khám tổng quát cơ bản):');
  if (!name || !name.trim()) return;
  const r = await api('/bacsi/mau-nhanh', 'POST', {
    loai: 'cls',
    ten_mau: name.trim(),
    MaBenh: +document.getElementById('bs_benh')?.value || null,
    chi_tiet: ids,
  });
  toast(r.message, r.success);
  if (r.success) loadDoctorTemplates();
}

function applyClsTemplate() {
  const id = +document.getElementById('clsTemplateSelect')?.value;
  if (!id) return toast('Hãy chọn mẫu CLS để áp dụng', false);
  const tpl = (window._doctorTemplates || []).find(t => Number(t.id) === id);
  if (!tpl || !Array.isArray(tpl.chi_tiet)) return;
  const setIds = new Set(tpl.chi_tiet.map(Number));
  document.querySelectorAll('input[name="cls_svc"]').forEach(cb => {
    cb.checked = setIds.has(Number(cb.value));
  });
  toast(`Đã áp dụng mẫu CLS: ${tpl.ten_mau}`);
}

async function checkCdssSafety(silent = false) {
  const maLk = +document.getElementById('bs_lk')?.value;
  const box = document.getElementById('rxWarnings');
  if (!maLk || !box) {
    if (!silent) toast('Vui lòng chọn ca khám trước', false);
    return;
  }
  const thuocIds = [];
  document.querySelectorAll('#rxRows > div').forEach(row => {
    const mid = +row.querySelector('.rx-med')?.value;
    if (mid) thuocIds.push(mid);
  });
  if (thuocIds.length === 0) {
    box.classList.add('hidden');
    if (!silent) toast('Chưa có thuốc nào trong đơn để kiểm tra', false);
    return;
  }
  const r = await api('/bacsi/cdss/kiem-tra-don', 'POST', { ma_lich_kham: maLk, thuoc_ids: thuocIds });
  if (!r?.success) return;
  const warns = r.data?.warnings || [];
  if (warns.length === 0) {
    box.className = 'text-xs p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800';
    box.innerHTML = 'An toàn kê đơn (CDSS): Không phát hiện xung đột dị ứng hoặc tương tác thuốc.';
    box.classList.remove('hidden');
  } else {
    box.className = 'text-xs p-2.5 rounded-lg bg-red-50 border border-red-300 text-red-800 space-y-1';
    box.innerHTML = '<div class="font-bold">Cảnh báo An toàn kê đơn (CDSS):</div>' +
      warns.map(w => `<div>• ${w.message}</div>`).join('');
    box.classList.remove('hidden');
  }
}

async function loadPatientClinicalHistory(maBn) {
  const box = document.getElementById('patientClinicalHistoryBox');
  const content = document.getElementById('patientClinicalHistoryContent');
  if (!box || !content || !maBn) return;
  const r = await api(`/bacsi/benh-nhan/${maBn}/lich-su-chuyen-mon`);
  if (!r?.success) return;
  const rxs = r.data?.prescriptions || [];
  const cls = r.data?.cls_history || [];
  window._patientOldPrescriptions = rxs;

  if (rxs.length === 0 && cls.length === 0) {
    box.classList.add('hidden');
    return;
  }
  box.classList.remove('hidden');
  let html = '';
  if (rxs.length > 0) {
    html += `<div class="space-y-1.5"><div class="font-semibold text-slate-700">Đơn thuốc trước đây (bấm để kê lại):</div>` +
      rxs.slice(0, 3).map(rx => `
        <div class="p-2 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-2">
          <div>
            <strong>${rx.NgayKham || ''}</strong> • ${rx.ChanDoan || 'Khám bệnh'}
            <div class="text-[11px] text-slate-500">${(rx.items || []).map(i => `${i.TenThuoc} (${i.SoLuong})`).join(', ')}</div>
          </div>
          <button type="button" onclick="refillOldPrescription(${rx.MaDonThuoc})" class="px-2.5 py-1 rounded bg-[#0F4C81] text-white font-semibold shrink-0">Kê lại đơn</button>
        </div>`).join('') + `</div>`;
  }
  if (cls.length > 0) {
    html += `<div class="space-y-1"><div class="font-semibold text-slate-700">Diễn biến chỉ số CLS gần đây:</div>
      <div class="max-h-32 overflow-y-auto space-y-1">` +
      cls.slice(0, 8).map(c => `
        <div class="px-2 py-1 rounded bg-white border ${c.la_gia_tri_nguy_hiem ? 'border-red-300 text-red-800' : 'border-slate-200'} flex justify-between gap-2">
          <span><strong>${c.TenDichVu || 'CLS'}</strong>: ${c.KetQua || '-'}</span>
          <span class="text-[11px] text-slate-500">${c.NgayCoKetQua || ''}</span>
        </div>`).join('') + `</div></div>`;
  }
  content.innerHTML = html;
}

function refillOldPrescription(maDonThuoc) {
  const rx = (window._patientOldPrescriptions || []).find(x => Number(x.MaDonThuoc) === Number(maDonThuoc));
  if (!rx || !rx.items?.length) return toast('Đơn cũ không có chi tiết thuốc', false);
  fillRxRows(rx.items);
  toast('Đã nạp lại đơn thuốc cũ vào biểu mẫu hiện tại');
}

async function printSickLeavePdf() {
  const maLk = +document.getElementById('bs_lk')?.value;
  if (!maLk) return toast('Vui lòng chọn bệnh nhân để in giấy nghỉ ốm', false);
  const daysStr = prompt('Số ngày đề nghị nghỉ hưởng BHXH / nghỉ ngơi:', '3');
  if (daysStr === null) return;
  const days = Math.max(1, parseInt(daysStr, 10) || 1);
  const res = await api(`/bacsi/ho-so/${maLk}/in-benh-an`);
  if (!res?.success || !res.data) return toast(res?.message || 'Không tải được dữ liệu hồ sơ', false);
  const { hospital: h, visit: v, ket_luan: kl } = res.data;
  const w = window.open('', '_blank', 'width=800,height=750');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Giay_Nghi_Om_${v.MaLichKham}</title>
  <style>
    @page { size: A5 landscape; margin: 12mm; }
    body { font-family: "Times New Roman", Times, serif; color: #111827; font-size: 13.5px; line-height: 1.5; }
    .head { display: flex; justify-content: space-between; border-bottom: 1.5px solid #0F4C81; padding-bottom: 6px; margin-bottom: 10px; }
    .title { text-align: center; font-size: 17px; font-weight: bold; text-transform: uppercase; margin: 10px 0 12px; color: #0F4C81; }
    .sign { display: flex; justify-content: flex-end; margin-top: 22px; }
  </style></head><body>
  <div class="head">
    <div><div><strong>${h?.name || 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT'}</strong></div><div style="font-size:11.5px">${h?.address || ''}</div></div>
    <div style="text-align:right;font-size:12px"><div><strong>Mẫu:</strong> CT07 / BHXH</div><div><strong>Mã LK:</strong> #${v.MaLichKham}</div></div>
  </div>
  <div class="title">GIẤY CHỨNG NHẬN NGHỈ VIỆC HƯỞNG BHXH / XÁC NHẬN KHÁM BỆNH</div>
  <div><strong>Họ và tên người bệnh:</strong> ${v.TenBenhNhan || ''} &nbsp;&nbsp; <strong>Ngày sinh:</strong> ${v.ngaysinh || '-'} &nbsp;&nbsp; <strong>Giới tính:</strong> ${v.gioitinh || '-'}</div>
  <div><strong>Địa chỉ:</strong> ${v.diachi || '-'} &nbsp;&nbsp; <strong>SĐT:</strong> ${v.SdtBenhNhan || '-'}</div>
  <div><strong>Chẩn đoán:</strong> ${kl?.ChanDoan || '-'}${kl?.ma_icd10_chinh ? ` (ICD-10: ${kl.ma_icd10_chinh})` : ''}</div>
  <div><strong>Số ngày nghỉ được chỉ định:</strong> <strong>${days} ngày</strong> (kể từ ngày ${v.NgayKham || ''})</div>
  <div><strong>Lời dặn / Hướng điều trị:</strong> ${kl?.HuongDieuTri || 'Nghỉ ngơi, dùng thuốc theo đơn bác sĩ.'}</div>
  <div class="sign"><div style="text-align:center;width:45%"><div><em>Ngày ${v.NgayKham || ''}</em></div><div><strong>Bác sĩ khám bệnh</strong></div><div style="margin-top:38px;font-weight:bold">${v.BangCap ? v.BangCap + ' ' : ''}${v.TenBacSi || ''}</div></div></div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

let _kpiStatsCache = null;

function escKpi(val) {
  return String(val ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function fmtKpiMoney(v) {
  return Number(v || 0).toLocaleString('vi-VN') + ' đ';
}

function calcKpiAge(dob) {
  if (!dob) return '';
  const d = new Date(dob);
  if (isNaN(d.getTime())) return '';
  const age = Math.max(0, new Date().getFullYear() - d.getFullYear());
  return age + ' tuổi';
}

function fmtKpiWeekday(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr + 'T00:00:00');
  if (isNaN(d.getTime())) return dateStr;
  const days = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
  const dd = String(d.getDate()).padStart(2, '0');
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  return `${days[d.getDay()]} • ${dd}/${mm}/${d.getFullYear()}`;
}

function filterKpiReviewsByStar(star) {
  const sel = document.getElementById('kpi_review_star');
  if (sel) {
    sel.value = String(star);
    renderDoctorKpiReviews();
    document.getElementById('kpiReviewsBox')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
}

function resetKpiReviewFilters() {
  const q = document.getElementById('kpi_review_search');
  const s = document.getElementById('kpi_review_star');
  if (q) q.value = '';
  if (s) s.value = 'all';
  renderDoctorKpiReviews();
}

function renderDoctorKpiReviews() {
  const rBox = document.getElementById('kpiReviewsBox');
  const badge = document.getElementById('kpiReviewCountBadge');
  if (!rBox) return;
  const all = _kpiStatsCache?.reviews || [];
  const q = (document.getElementById('kpi_review_search')?.value || '').trim().toLowerCase();
  const starFilter = document.getElementById('kpi_review_star')?.value || 'all';

  const filtered = all.filter(rv => {
    const stars = Number(rv.so_sao || 0);
    if (starFilter === 'low' && stars > 3) return false;
    if (starFilter !== 'all' && starFilter !== 'low' && stars !== Number(starFilter)) return false;
    if (!q) return true;
    const hay = [
      rv.TenBenhNhan, rv.sdt, rv.ma_so_kham, rv.BHYT,
      rv.MaLichKham ? ('lk #' + rv.MaLichKham + ' ' + rv.MaLichKham) : '',
      rv.ChanDoan, rv.ma_icd10_chinh, rv.ly_do_kham, rv.nhan_xet, rv.ngay_kham
    ].join(' ').toLowerCase();
    return hay.includes(q);
  });

  if (badge) {
    badge.textContent = filtered.length === all.length
      ? `${all.length} đánh giá`
      : `Hiển thị ${filtered.length} / ${all.length} đánh giá`;
  }

  if (!filtered.length) {
    rBox.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed border-slate-300 text-slate-500">Không tìm thấy đánh giá nào phù hợp với bộ lọc hiện tại.</div>';
    return;
  }

  rBox.innerHTML = filtered.map(rv => {
    const stars = Number(rv.so_sao || 0);
    const starColor = stars >= 5 ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
      : stars === 4 ? 'bg-amber-50 text-amber-700 border-amber-200'
      : 'bg-rose-50 text-rose-700 border-rose-200';
    const ageStr = calcKpiAge(rv.ngaysinh);
    const caLabel = rv.ca_kham === 'sang' ? 'Ca Sáng' : (rv.ca_kham === 'chieu' ? 'Ca Chiều' : (rv.ca_kham || ''));
    const diagText = rv.ChanDoan
      ? `${rv.ma_icd10_chinh ? '[' + escKpi(rv.ma_icd10_chinh) + '] ' : ''}${escKpi(rv.ChanDoan)}`
      : '<span class="text-slate-400">Chưa ghi chẩn đoán</span>';

    return `
      <div class="p-4 rounded-xl border border-slate-200 bg-white hover:border-sky-300 transition space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <strong class="text-sm text-slate-900">${escKpi(rv.TenBenhNhan || 'Bệnh nhân')}</strong>
              <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[11px]">${escKpi(rv.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''}</span>
              ${rv.ma_so_kham ? `<span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[11px]">${escKpi(rv.ma_so_kham)}</span>` : ''}
              ${rv.BHYT ? `<span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 font-semibold text-[11px]">BHYT: ${escKpi(rv.BHYT)}</span>` : '<span class="px-2 py-0.5 rounded-full bg-slate-50 text-slate-500 border border-slate-200 text-[11px]">Dịch vụ</span>'}
              ${rv.tien_su_di_ung ? `<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px]">⚠ Dị ứng: ${escKpi(rv.tien_su_di_ung)}</span>` : ''}
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-500">
              <span>📞 SĐT: <strong class="text-slate-700">${escKpi(rv.sdt || 'Chưa cập nhật')}</strong></span>
              ${rv.nhom_mau ? `<span>🩸 Nhóm máu: <strong class="text-rose-700">${escKpi(rv.nhom_mau)}</strong></span>` : ''}
              <span>🕒 Đánh giá lúc: ${escKpi(rv.created_at || '—')}</span>
            </div>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <span class="px-2.5 py-1 rounded-lg border font-extrabold text-xs ${starColor}">${'★'.repeat(stars)}${'☆'.repeat(Math.max(0, 5 - stars))} (${stars}/5)</span>
          </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-100 text-[11px]">
          <div><span class="text-slate-400 block">Lượt khám</span><strong class="text-slate-800">LK #${escKpi(rv.MaLichKham || '—')}${rv.ngay_kham ? ' • ' + escKpi(rv.ngay_kham) : ''}${caLabel ? ' (' + caLabel + ')' : ''}</strong></div>
          <div><span class="text-slate-400 block">Chẩn đoán / ICD-10</span><strong class="text-[#0F4C81]">${diagText}</strong></div>
          <div><span class="text-slate-400 block">Lý do khám</span><span class="text-slate-700">${escKpi(rv.ly_do_kham || 'Khám tổng quát / tái khám')}</span></div>
        </div>

        <div class="p-3 rounded-lg bg-amber-50/50 border border-amber-100 text-slate-800 leading-relaxed">
          ${rv.nhan_xet ? `“${escKpi(rv.nhan_xet)}”` : '<em class="text-slate-400">Bệnh nhân chỉ chấm sao, không để lại nhận xét chi tiết.</em>'}
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
          ${rv.MaBenhNhan ? `
            <button onclick="openPatient360(${Number(rv.MaBenhNhan)})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold text-xs">Hồ sơ 360°</button>
            <button onclick="openMedicalBook(${Number(rv.MaBenhNhan)})" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs">Sổ khám bệnh</button>
          ` : ''}
        </div>
      </div>`;
  }).join('');
}

function printDoctorPayslip(index) {
  const payslips = _kpiStatsCache?.payslips || [];
  const doc = _kpiStatsCache?.doctor || {};
  const p = payslips[index];
  if (!p) return;

  const statusMap = {
    da_chi_tra: 'Đã chi trả',
    da_duyet: 'Đã duyệt',
    nhap: 'Bản nháp',
  };
  const stText = statusMap[p.trang_thai] || p.trang_thai || '—';

  const w = window.open('', '_blank', 'width=840,height=920');
  if (!w) {
    alert('Trình duyệt đang chặn cửa sổ pop-up. Vui lòng cho phép mở cửa sổ để in phiếu lương.');
    return;
  }
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phiếu lương Tháng ${p.thang}/${p.nam}</title>
  <style>
    body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:28px;font-size:13px;line-height:1.5}
    .hdr{display:flex;justify-content:space-between;border-bottom:2px solid #0F4C81;padding-bottom:12px;margin-bottom:18px}
    .title{font-size:18px;font-weight:700;color:#0F4C81;margin:0}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;background:#f8fafc;padding:12px;border:1px solid #cbd5e1;border-radius:8px}
    table{width:100%;border-collapse:collapse;margin-top:10px}
    th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left}
    th{background:#f1f5f9;color:#0F4C81}
    .num{text-align:right;font-weight:600}
    .total td{background:#e0f2fe;font-size:15px;font-weight:800;color:#0F4C81}
    .foot{margin-top:28px;display:flex;justify-content:space-between;text-align:center}
    @media print { .no-print{display:none} }
  </style></head><body>
  <div class="hdr">
    <div>
      <div style="font-weight:800;color:#0F4C81;font-size:15px">PHÒNG KHÁM ĐA KHOA XANH</div>
      <div style="font-size:11px;color:#475569">Hệ thống Quản lý Bệnh viện &amp; Phòng khám Đa khoa</div>
    </div>
    <div style="text-align:right">
      <div class="title">PHIẾU LƯƠNG &amp; THÙ LAO KPI</div>
      <div>Kỳ lương: <strong>Tháng ${p.thang}/${p.nam}</strong> • Trạng thái: <strong>${escKpi(stText)}</strong></div>
    </div>
  </div>
  <div class="grid">
    <div><strong>Họ và tên:</strong> BS. ${escKpi(doc.ho_ten || '—')}</div>
    <div><strong>Khoa / Chuyên khoa:</strong> ${escKpi(doc.ten_khoa || doc.ChuyenKhoa || '—')}</div>
    <div><strong>Ngày công thực tế:</strong> ${Number(p.so_ngay_cong || 0)} ngày</div>
    <div><strong>Ca trực:</strong> Thường: ${Number(p.so_ca_truc_thuong || 0)} • Cuối tuần: ${Number(p.so_ca_truc_cuoi_tuan || 0)} • Lễ: ${Number(p.so_ca_truc_le || 0)}</div>
    <div><strong>Ca khám hoàn thành:</strong> ${Number(p.so_ca_kham_hoan_thanh || 0)} ca</div>
    <div><strong>Phiếu CLS chỉ định:</strong> ${Number(p.so_phieu_cls || 0)} phiếu</div>
  </div>
  <table>
    <thead><tr><th>STT</th><th>Khoản mục thu nhập</th><th class="num">Số tiền (VNĐ)</th></tr></thead>
    <tbody>
      <tr><td>1</td><td>Lương cơ bản</td><td class="num">${fmtKpiMoney(p.luong_co_ban)}</td></tr>
      <tr><td>2</td><td>Tổng phụ cấp (chức vụ, trực, chuyên môn)</td><td class="num">${fmtKpiMoney(p.tong_phu_cap)}</td></tr>
      <tr><td>3</td><td>Thù lao KPI (ca khám hoàn thành &amp; chỉ định CLS)</td><td class="num">${fmtKpiMoney(p.thu_lao_kpi)}</td></tr>
      <tr class="total"><td colspan="2">TỔNG THU NHẬP THỰC NHẬN</td><td class="num">${fmtKpiMoney(p.tong_thu_nhap)}</td></tr>
    </tbody>
  </table>
  <div style="margin-top:12px;font-size:12px;color:#475569">
    <div><strong>Ngày duyệt:</strong> ${escKpi(p.ngay_duyet || 'Chưa duyệt')} ${p.nguoi_duyet_email ? '(' + escKpi(p.nguoi_duyet_email) + ')' : ''}</div>
    ${p.ghi_chu ? `<div><strong>Ghi chú:</strong> ${escKpi(p.ghi_chu)}</div>` : ''}
  </div>
  <div class="foot">
    <div><strong>Người lập phiếu / Kế toán</strong><br><span style="font-size:11px;color:#64748b">(Ký, ghi rõ họ tên)</span></div>
    <div><strong>Bác sĩ xác nhận</strong><br><span style="font-size:11px;color:#64748b">BS. ${escKpi(doc.ho_ten || '')}</span></div>
  </div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

let _kpiSelectedDoctorId = null;

function openDoctorKpiFromChief(maBacSi) {
  window._bsLoadedTabs.kpi = true;
  navRoleSection('sec-kpi');
  loadDoctorKpiAndReviews(maBacSi);
}

function onSelectChiefKpiPeer() {
  const val = document.getElementById('kpi_peer_select')?.value;
  loadDoctorKpiAndReviews(val ? Number(val) : null);
}

function renderChiefKpiPeers() {
  const data = _kpiStatsCache;
  const panel = document.getElementById('chiefKpiPeerPanel');
  const box = document.getElementById('kpiPeerCardsBox');
  const sel = document.getElementById('kpi_peer_select');
  const backBtn = document.getElementById('kpiBackToSelfBtn');
  if (!panel || !box) return;

  if (!data?.is_chief || !(data.dept_doctors || []).length) {
    panel.classList.add('hidden');
    return;
  }
  panel.classList.remove('hidden');
  if (backBtn) backBtn.classList.toggle('hidden', !!data.is_viewing_self);

  const curId = Number(data.doctor?.MaBacSi || 0);
  const peers = data.dept_doctors || [];

  if (sel) {
    sel.innerHTML = peers.map(d => `<option value="${d.MaBacSi}" ${Number(d.MaBacSi) === curId ? 'selected' : ''}>${d.is_self ? '[Tôi] ' : ''}${d.la_truong_khoa ? '★ ' : ''}BS. ${escKpi(d.HoTen)} — ${d.month_completed}/${d.month_total} ca (${d.month_rate}%) • ${d.avg_stars || '—'} ★</option>`).join('');
  }

  const q = (document.getElementById('kpi_peer_search')?.value || '').trim().toLowerCase();
  const filtered = peers.filter(d => {
    if (!q) return true;
    return [d.HoTen, d.BangCap, d.ChuyenKhoa, d.sdt].join(' ').toLowerCase().includes(q);
  });

  if (!filtered.length) {
    box.innerHTML = '<div class="col-span-full p-3 text-center text-slate-500 bg-white rounded-xl border border-dashed">Không tìm thấy bác sĩ phù hợp trong khoa.</div>';
    return;
  }

  box.innerHTML = filtered.map(d => {
    const isSelected = Number(d.MaBacSi) === curId;
    return `
      <div class="p-3 rounded-xl border-2 transition ${isSelected ? 'border-[#0F4C81] bg-sky-50/70' : 'border-slate-200 bg-white hover:border-indigo-300'} space-y-2">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="font-bold text-slate-900 truncate">${d.la_truong_khoa ? '★ ' : ''}BS. ${escKpi(d.HoTen)} ${d.is_self ? '<span class="text-[10px] text-[#0F4C81]">(Tôi)</span>' : ''}</div>
            <div class="text-[11px] text-slate-500 truncate">${escKpi(d.BangCap || d.ChuyenKhoa || '')}${d.sdt ? ' • 📞 ' + escKpi(d.sdt) : ''}</div>
          </div>
          <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] shrink-0">${d.avg_stars ? Number(d.avg_stars).toFixed(2) : '—'} ★ (${d.total_reviews})</span>
        </div>
        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
          <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-100">Tháng: <strong>${d.month_completed}/${d.month_total} ca</strong> (${d.month_rate}%)</div>
          <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-100">Trực tháng: <strong>${d.month_duty_count} ca</strong></div>
        </div>
        <div class="flex justify-end">
          <button type="button" onclick="loadDoctorKpiAndReviews(${d.MaBacSi})" class="px-2.5 py-1 rounded-lg font-bold text-[11px] ${isSelected ? 'bg-[#0F4C81] text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200'}">${isSelected ? 'Đang xem KPI' : 'Xem chi tiết KPI & Đánh giá'}</button>
        </div>
      </div>`;
  }).join('');
}

async function loadDoctorKpiAndReviews(targetDoctorId = undefined) {
  if (targetDoctorId !== undefined) {
    _kpiSelectedDoctorId = targetDoctorId;
  }
  const url = _kpiSelectedDoctorId
    ? `/bacsi/thong-ke-ca-nhan?ma_bac_si=${encodeURIComponent(_kpiSelectedDoctorId)}`
    : '/bacsi/thong-ke-ca-nhan';
  const r = await api(url);
  if (!r?.success || !r.data) return;
  _kpiStatsCache = r.data;
  const { doctor, kpi, last_7_days: days, reviews, payslips, is_viewing_self: isSelf } = r.data;

  renderChiefKpiPeers();

  const peerBanner = document.getElementById('kpiViewingPeerBanner');
  const peerText = document.getElementById('kpiViewingPeerText');
  const slipWrap = document.getElementById('kpiPayslipsWrap');
  if (peerBanner && peerText) {
    if (!isSelf && doctor) {
      peerBanner.classList.remove('hidden');
      peerText.textContent = `Đang xem đánh giá KPI khách quan của BS. ${doctor.ho_ten} (${doctor.ten_khoa || ''}). Phiếu lương cá nhân của đồng nghiệp được ẩn để đảm bảo bảo mật thu nhập.`;
    } else {
      peerBanner.classList.add('hidden');
    }
  }
  if (slipWrap) {
    slipWrap.classList.toggle('hidden', !isSelf);
  }

  const sub = document.getElementById('kpiDoctorSubtitle');
  if (sub && doctor) {
    const khoaStr = doctor.ten_khoa
      ? (doctor.ten_khoa.toLowerCase().startsWith('khoa') ? doctor.ten_khoa : `Khoa ${doctor.ten_khoa}`)
      : '';
    const ckStr = (doctor.ChuyenKhoa && doctor.ChuyenKhoa.trim().toLowerCase() !== (doctor.ten_khoa || '').trim().toLowerCase())
      ? doctor.ChuyenKhoa
      : '';
    const parts = [
      doctor.ho_ten ? `BS. ${doctor.ho_ten}` : '',
      doctor.BangCap || '',
      khoaStr,
      ckStr
    ].filter(Boolean);
    sub.textContent = parts.join(' • ') + ' — Theo dõi chỉ số khám chữa bệnh, phân bố đánh giá từ bệnh nhân và đối soát phiếu lương KPI.';
  }

  const latestSlip = (payslips || [])[0] || null;
  const slipStatusMap = {
    da_chi_tra: { label: 'Đã chi trả', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
    da_duyet: { label: 'Đã duyệt', cls: 'bg-sky-100 text-sky-800 border-sky-200' },
    nhap: { label: 'Bản nháp', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
  };

  const cards = document.getElementById('kpiPersonalCards');
  if (cards) {
    cards.innerHTML = `
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="text-slate-500 font-semibold">Khám hôm nay</div>
        <div class="text-xl font-extrabold text-[#0F4C81]">${kpi.today_completed ?? 0} / ${kpi.today_total ?? 0} <span class="text-xs font-semibold">ca</span></div>
        <div class="text-[11px] text-slate-500">Hoàn thành / Tổng lịch hôm nay</div>
      </div>
      <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-1">
        <div class="flex items-center justify-between"><span class="text-sky-700 font-semibold">Tháng này</span><span class="px-1.5 py-0.5 rounded bg-sky-200/80 text-sky-900 font-bold text-[10px]">${kpi.month_rate ?? 0}%</span></div>
        <div class="text-xl font-extrabold text-sky-900">${kpi.month_completed ?? 0} / ${kpi.month_total ?? 0} <span class="text-xs font-semibold">ca</span></div>
        <div class="text-[11px] text-sky-700">Tỉ lệ hoàn thành trong tháng</div>
      </div>
      <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1">
        <div class="text-emerald-700 font-semibold">Tổng ca tích lũy</div>
        <div class="text-xl font-extrabold text-emerald-800">${kpi.total_completed ?? 0} <span class="text-xs font-semibold">ca</span></div>
        <div class="text-[11px] text-emerald-700">Lượt khám đã hoàn tất toàn thời gian</div>
      </div>
      <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 space-y-1">
        <div class="text-indigo-700 font-semibold">Chuyên môn tháng</div>
        <div class="text-base font-extrabold text-indigo-900 leading-tight">${kpi.month_rx_count ?? 0} đơn • ${kpi.month_cls_count ?? 0} CLS</div>
        <div class="text-[11px] text-indigo-700">Cấp cứu xử trí: <strong>${kpi.month_er_count ?? 0} ca</strong></div>
      </div>
      <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
        <div class="text-amber-700 font-semibold">Điểm hài lòng</div>
        <div class="text-xl font-extrabold text-amber-800">${kpi.avg_stars ? Number(kpi.avg_stars).toFixed(2) : '—'} ★</div>
        <div class="text-[11px] text-amber-700">Trên tổng <strong>${kpi.total_reviews ?? 0}</strong> lượt đánh giá</div>
      </div>
      <div class="p-3.5 rounded-xl bg-teal-50 border border-teal-200 space-y-1">
        <div class="text-teal-700 font-semibold">Thu nhập kỳ gần nhất</div>
        <div class="text-lg font-extrabold text-teal-900">${latestSlip ? fmtKpiMoney(latestSlip.tong_thu_nhap) : 'Chưa có'}</div>
        <div class="text-[11px] text-teal-700">${latestSlip ? `Tháng ${latestSlip.thang}/${latestSlip.nam} • ${(slipStatusMap[latestSlip.trang_thai]?.label || latestSlip.trang_thai)}` : 'Chờ chốt kỳ lương'}</div>
      </div>`;
  }

  // 7-day chart
  const dBox = document.getElementById('kpi7DaysBox');
  if (dBox) {
    const maxVal = Math.max(1, ...(days || []).map(x => Number(x.total || 0)));
    dBox.innerHTML = !(days || []).length
      ? '<p class="text-slate-400">Chưa có dữ liệu 7 ngày gần nhất.</p>'
      : days.map(d => {
        const tot = Number(d.total || 0);
        const comp = Number(d.completed || 0);
        const totPct = Math.round((tot / maxVal) * 100);
        const compPct = Math.round((comp / maxVal) * 100);
        return `
          <div class="space-y-1">
            <div class="flex items-center justify-between gap-2">
              <span class="font-semibold text-slate-700">${fmtKpiWeekday(d.Ngay)}</span>
              <span class="text-slate-600"><strong class="text-emerald-700">${comp}</strong> / <strong>${tot}</strong> ca <span class="text-[11px] text-slate-400">(${d.rate || 0}%)</span></span>
            </div>
            <div class="h-2.5 rounded-full bg-slate-200/80 overflow-hidden relative">
              <div class="h-full bg-sky-200 rounded-full absolute left-0 top-0" style="width:${totPct}%"></div>
              <div class="h-full bg-emerald-500 rounded-full absolute left-0 top-0" style="width:${compPct}%"></div>
            </div>
          </div>`;
      }).join('');
  }

  // Star breakdown
  const starPill = document.getElementById('kpiStarSummaryPill');
  if (starPill) {
    starPill.textContent = `${kpi.avg_stars ? Number(kpi.avg_stars).toFixed(2) : '—'} ★ (${kpi.total_reviews || 0} lượt)`;
  }
  const sBox = document.getElementById('kpiStarBreakdownBox');
  if (sBox) {
    const totalRev = Math.max(1, Number(kpi.total_reviews || 0));
    const bd = kpi.star_breakdown || { '5': 0, '4': 0, '3': 0, '2': 0, '1': 0 };
    sBox.innerHTML = [5, 4, 3, 2, 1].map(star => {
      const cnt = Number(bd[String(star)] || 0);
      const pct = kpi.total_reviews ? Math.round((cnt / totalRev) * 100) : 0;
      const barCls = star >= 4 ? 'bg-amber-400' : (star === 3 ? 'bg-sky-400' : 'bg-rose-400');
      const filterArg = star <= 3 ? `'low'` : String(star);
      return `
        <button type="button" onclick="filterKpiReviewsByStar(${filterArg})" class="w-full text-left flex items-center gap-2.5 p-1.5 rounded-lg hover:bg-white transition">
          <span class="w-12 font-bold text-amber-700 shrink-0">${star} ★</span>
          <div class="flex-1 h-2.5 rounded-full bg-slate-200 overflow-hidden">
            <div class="h-full ${barCls} rounded-full" style="width:${pct}%"></div>
          </div>
          <span class="w-20 text-right font-semibold text-slate-700 shrink-0">${cnt} (${pct}%)</span>
        </button>`;
    }).join('');
  }

  // Payslips detailed cards
  const pBox = document.getElementById('kpiPayslipsBox');
  if (pBox) {
    pBox.innerHTML = !(payslips || []).length
      ? '<div class="p-4 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Chưa có phiếu lương nào được phát hành.</div>'
      : payslips.map((p, idx) => {
        const st = slipStatusMap[p.trang_thai] || { label: p.trang_thai || '—', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
        const totalShifts = Number(p.so_ca_truc_thuong || 0) + Number(p.so_ca_truc_cuoi_tuan || 0) + Number(p.so_ca_truc_le || 0);
        return `
          <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 grid lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-3 space-y-1">
              <div class="flex items-center gap-2 flex-wrap">
                <strong class="text-sm text-[#0F4C81]">Kỳ lương Tháng ${p.thang}/${p.nam}</strong>
                <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${st.cls}">${escKpi(st.label)}</span>
              </div>
              <div class="text-[11px] text-slate-500">Ngày duyệt: ${escKpi(p.ngay_duyet || 'Chưa duyệt')}</div>
              ${p.ghi_chu ? `<div class="text-[11px] text-slate-600 italic">Ghi chú: ${escKpi(p.ghi_chu)}</div>` : ''}
            </div>

            <div class="lg:col-span-4 grid grid-cols-2 gap-2 text-[11px]">
              <div class="p-2 rounded-lg bg-white border border-slate-200">
                <div class="text-slate-400">Ngày công</div>
                <div class="font-bold text-slate-800">${Number(p.so_ngay_cong || 0)} ngày</div>
              </div>
              <div class="p-2 rounded-lg bg-white border border-slate-200">
                <div class="text-slate-400">Ca trực (T/CT/Lễ)</div>
                <div class="font-bold text-slate-800">${totalShifts} ca (${Number(p.so_ca_truc_thuong||0)}/${Number(p.so_ca_truc_cuoi_tuan||0)}/${Number(p.so_ca_truc_le||0)})</div>
              </div>
              <div class="p-2 rounded-lg bg-white border border-slate-200">
                <div class="text-slate-400">Ca khám hoàn thành</div>
                <div class="font-bold text-emerald-700">${Number(p.so_ca_kham_hoan_thanh || 0)} ca</div>
              </div>
              <div class="p-2 rounded-lg bg-white border border-slate-200">
                <div class="text-slate-400">Phiếu CLS</div>
                <div class="font-bold text-sky-700">${Number(p.so_phieu_cls || 0)} phiếu</div>
              </div>
            </div>

            <div class="lg:col-span-3 space-y-1 text-[11px] bg-white p-2.5 rounded-lg border border-slate-200">
              <div class="flex justify-between"><span class="text-slate-500">Lương cơ bản:</span><strong>${fmtKpiMoney(p.luong_co_ban)}</strong></div>
              <div class="flex justify-between"><span class="text-slate-500">Tổng phụ cấp:</span><strong>${fmtKpiMoney(p.tong_phu_cap)}</strong></div>
              <div class="flex justify-between"><span class="text-slate-500">Thù lao KPI:</span><strong class="text-teal-700">+ ${fmtKpiMoney(p.thu_lao_kpi)}</strong></div>
            </div>

            <div class="lg:col-span-2 flex flex-col items-end justify-between gap-2">
              <div class="text-right">
                <div class="text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Tổng thực nhận</div>
                <div class="text-base font-extrabold text-[#0F4C81]">${fmtKpiMoney(p.tong_thu_nhap)}</div>
              </div>
              <button onclick="printDoctorPayslip(${idx})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold text-xs whitespace-nowrap">In Phiếu lương</button>
            </div>
          </div>`;
      }).join('');
  }

  renderDoctorKpiReviews();
}

let _leaveDataCache = null;
let _leaveAffectedCache = { outpatients: [], duty_shifts: [], tu_ngay: '', den_ngay: '' };

function setLeaveMode(mode) {
  const input = document.getElementById('lv_loai');
  if (input) input.value = mode;
  const bNghi = document.getElementById('lvModeNghiBtn');
  const bSwap = document.getElementById('lvModeSwapBtn');
  if (bNghi && bSwap) {
    const isSwap = mode === 'doi_ca';
    bNghi.className = !isSwap
      ? 'px-3 py-2.5 rounded-xl border-2 border-[#0F4C81] bg-sky-50 text-[#0F4C81] font-extrabold text-left transition'
      : 'px-3 py-2.5 rounded-xl border-2 border-slate-200 bg-white hover:border-sky-300 text-slate-700 font-bold text-left transition';
    bSwap.className = isSwap
      ? 'px-3 py-2.5 rounded-xl border-2 border-[#0F4C81] bg-sky-50 text-[#0F4C81] font-extrabold text-left transition'
      : 'px-3 py-2.5 rounded-xl border-2 border-slate-200 bg-white hover:border-sky-300 text-slate-700 font-bold text-left transition';
  }
  toggleLeaveSwapFields();
}

function toggleLeaveSwapFields() {
  const isSwap = document.getElementById('lv_loai')?.value === 'doi_ca';
  document.getElementById('lvSwapFields')?.classList.toggle('hidden', !isSwap);
}

function fmtLocalIsoDate(d) {
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
}

function setLeaveQuickDates(offsetStart, offsetEnd) {
  const now = new Date();
  const d1 = new Date(now.getFullYear(), now.getMonth(), now.getDate() + offsetStart);
  const d2 = new Date(now.getFullYear(), now.getMonth(), now.getDate() + offsetEnd);
  const tuEl = document.getElementById('lv_tu_ngay');
  const denEl = document.getElementById('lv_den_ngay');
  if (tuEl) tuEl.value = fmtLocalIsoDate(d1);
  if (denEl) denEl.value = fmtLocalIsoDate(d2);
  onLeaveDateChange();
}

function fillLeaveReason(text) {
  const el = document.getElementById('lv_ly_do');
  if (el) {
    el.value = text;
    el.focus();
  }
}

function onLeaveShiftChange() {
  const shId = Number(document.getElementById('lv_shift')?.value || 0);
  if (!shId) return;
  const shift = (_leaveDataCache?.my_shifts || []).find(s => Number(s.id) === shId);
  if (shift?.ngay) {
    const tuEl = document.getElementById('lv_tu_ngay');
    const denEl = document.getElementById('lv_den_ngay');
    if (tuEl) tuEl.value = shift.ngay;
    if (denEl) denEl.value = shift.ngay;
    onLeaveDateChange();
  }
}

function updateLeaveDaysBadge() {
  const tu = document.getElementById('lv_tu_ngay')?.value;
  const den = document.getElementById('lv_den_ngay')?.value || tu;
  const badge = document.getElementById('lv_days_badge');
  if (!badge || !tu) return;
  const d1 = new Date(tu + 'T00:00:00');
  const d2 = new Date((den || tu) + 'T00:00:00');
  const diff = Math.max(1, Math.round((d2 - d1) / 86400000) + 1);
  badge.textContent = `${diff} ngày`;
}

function onLeaveDateChange() {
  const tuEl = document.getElementById('lv_tu_ngay');
  const denEl = document.getElementById('lv_den_ngay');
  if (tuEl?.value && (!denEl?.value || denEl.value < tuEl.value)) {
    denEl.value = tuEl.value;
  }
  updateLeaveDaysBadge();
  loadLeaveAffectedPatients();
}

function inspectLeaveRange(tuNgay, denNgay) {
  const tuEl = document.getElementById('lv_tu_ngay');
  const denEl = document.getElementById('lv_den_ngay');
  if (tuEl) tuEl.value = tuNgay;
  if (denEl) denEl.value = denNgay || tuNgay;
  updateLeaveDaysBadge();
  loadLeaveAffectedPatients();
  document.getElementById('lvAffectedPatientsBox')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function loadLeaveAffectedPatients() {
  const tu = document.getElementById('lv_tu_ngay')?.value || fmtLocalIsoDate(new Date());
  const den = document.getElementById('lv_den_ngay')?.value || tu;
  const box = document.getElementById('lvAffectedPatientsBox');
  if (box) box.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tra cứu bệnh nhân &amp; ca trực bị ảnh hưởng...</div>';

  const r = await api(`/bacsi/nghi-phep-doi-ca/benh-nhan-anh-huong?tu_ngay=${encodeURIComponent(tu)}&den_ngay=${encodeURIComponent(den)}`);
  if (!r?.success || !r.data) {
    if (box) box.innerHTML = '<div class="p-4 text-center text-rose-500">Không tải được danh sách bệnh nhân bị ảnh hưởng.</div>';
    return;
  }
  _leaveAffectedCache = r.data;
  renderLeaveAffectedPatients();
}

function renderLeaveAffectedPatients() {
  const { outpatients = [], duty_shifts = [], tu_ngay, den_ngay } = _leaveAffectedCache || {};
  const rangeEl = document.getElementById('lvAffectedRangeText');
  if (rangeEl) {
    rangeEl.textContent = `Khoảng thời gian kiểm tra: ${tu_ngay || '—'} → ${den_ngay || '—'} (Nhấn Hồ sơ 360° hoặc Sổ khám để xem nhanh trước khi bàn giao).`;
  }
  const sumBadge = document.getElementById('lvAffectedSummaryBadge');
  if (sumBadge) {
    sumBadge.textContent = `${outpatients.length} BN • ${duty_shifts.length} ca trực`;
    sumBadge.className = outpatients.length > 0 || duty_shifts.length > 0
      ? 'px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-[11px]'
      : 'px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]';
  }

  const shBox = document.getElementById('lvAffectedShiftsBox');
  if (shBox) {
    if (duty_shifts.length) {
      shBox.classList.remove('hidden');
      shBox.innerHTML = `<div class="font-bold text-amber-900">⚠ Ca trực trùng khoảng ngày nghỉ (${duty_shifts.length} ca):</div>` +
        duty_shifts.map(s => `<div class="text-amber-800">• <strong>${escKpi(s.ngay)}</strong> — ${escKpi(s.TenCa || 'Ca trực')} (${escKpi((s.GioBatDau || '').slice(0,5))}–${escKpi((s.GioKetThuc || '').slice(0,5))}) • ${escKpi(s.TenKhoa || '')}</div>`).join('');
    } else {
      shBox.classList.add('hidden');
      shBox.innerHTML = '';
    }
  }

  const box = document.getElementById('lvAffectedPatientsBox');
  if (!box) return;
  const q = (document.getElementById('lv_affected_search')?.value || '').trim().toLowerCase();
  const filtered = outpatients.filter(p => {
    if (!q) return true;
    const hay = [p.TenBenhNhan, p.sdt, p.ma_so_kham, p.BHYT, p.ly_do_kham, p.TenPhong, p.TenCa, p.Ngay, 'lk #' + p.MaLichKham].join(' ').toLowerCase();
    return hay.includes(q);
  });

  if (!filtered.length) {
    box.innerHTML = outpatients.length === 0
      ? '<div class="p-5 text-center rounded-xl border border-dashed border-emerald-300 bg-emerald-50/40 text-emerald-700 font-medium">Không có lịch hẹn bệnh nhân nào bị ảnh hưởng trong khoảng ngày này.</div>'
      : '<div class="p-4 text-center rounded-xl border border-dashed border-slate-300 text-slate-500">Không tìm thấy bệnh nhân phù hợp với từ khóa lọc.</div>';
    return;
  }

  const visitStMap = {
    completed: ['Đã khám', 'bg-emerald-100 text-emerald-800'],
    in_progress: ['Đang khám', 'bg-sky-100 text-sky-800'],
    examining: ['Đang khám', 'bg-sky-100 text-sky-800'],
    checked_in: ['Đã tiếp nhận', 'bg-indigo-100 text-indigo-800'],
    waiting: ['Đang chờ khám', 'bg-indigo-100 text-indigo-800'],
    booked: ['Đã đặt lịch', 'bg-amber-100 text-amber-800'],
    confirmed: ['Đã xác nhận', 'bg-amber-100 text-amber-800'],
    vang_mat: ['Vắng mặt', 'bg-rose-100 text-rose-800'],
    no_show: ['Vắng mặt', 'bg-rose-100 text-rose-800'],
  };

  box.innerHTML = filtered.map(p => {
    const [stLbl, stCls] = visitStMap[p.TrangThai] || [p.TrangThai || '—', 'bg-slate-100 text-slate-700'];
    const ageStr = calcKpiAge(p.ngaysinh);
    return `
      <div class="p-3 rounded-xl border border-slate-200 bg-white hover:border-sky-300 transition space-y-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-1.5 py-0.5 rounded bg-[#0F4C81] text-white font-bold text-[10px]">STT ${escKpi(p.SoThuTu || '—')}</span>
              <strong class="text-slate-900">${escKpi(p.TenBenhNhan || 'Bệnh nhân')}</strong>
              <span class="text-[11px] text-slate-500">(${escKpi(p.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
              ${p.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escKpi(p.ma_so_kham)}</span>` : ''}
              ${p.tien_su_di_ung ? `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10px]">⚠ Dị ứng: ${escKpi(p.tien_su_di_ung)}</span>` : ''}
            </div>
            <div class="text-[11px] text-slate-500 flex flex-wrap gap-x-3 gap-y-0.5">
              <span>📅 <strong>${escKpi(p.Ngay)}</strong> • ${escKpi(p.TenCa || '')} • ${escKpi(p.TenPhong || '')}</span>
              <span>📞 ${escKpi(p.sdt || '—')}</span>
              ${p.BHYT ? `<span>🏥 BHYT: ${escKpi(p.BHYT)}</span>` : ''}
            </div>
            ${p.ly_do_kham ? `<div class="text-[11px] text-slate-600">Lý do khám: <strong>${escKpi(p.ly_do_kham)}</strong></div>` : ''}
          </div>
          <span class="px-2 py-0.5 rounded-full font-semibold text-[10px] shrink-0 ${stCls}">${stLbl}</span>
        </div>
        <div class="flex items-center justify-end gap-1.5">
          <button type="button" onclick="openPatient360(${Number(p.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold text-[11px]">Hồ sơ 360°</button>
          <button type="button" onclick="openMedicalBook(${Number(p.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-[11px]">Sổ khám</button>
        </div>
      </div>`;
  }).join('');
}

function resetLeaveReqFilters() {
  const q = document.getElementById('lv_req_search');
  const t = document.getElementById('lv_req_type');
  const s = document.getElementById('lv_req_status');
  if (q) q.value = '';
  if (t) t.value = 'all';
  if (s) s.value = 'all';
  renderLeaveRequestsList();
}

function renderLeaveRequestsList() {
  const listEl = document.getElementById('leaveRequestsList');
  const countBadge = document.getElementById('lvReqCountBadge');
  if (!listEl) return;

  const all = _leaveDataCache?.requests || [];
  const q = (document.getElementById('lv_req_search')?.value || '').trim().toLowerCase();
  const typeF = document.getElementById('lv_req_type')?.value || 'all';
  const stF = document.getElementById('lv_req_status')?.value || 'all';

  const filtered = all.filter(x => {
    if (typeF !== 'all' && x.loai !== typeF) return false;
    if (stF !== 'all' && x.trang_thai !== stF) return false;
    if (!q) return true;
    const hay = [
      x.ly_do, x.ghi_chu_duyet, x.tu_ngay, x.den_ngay,
      x.TenNguoiNhanThay, x.EmailNguoiNhanThay, x.TenCaTruc, x.TenKhoaTruc, x.EmailNguoiDuyet, '#' + x.id
    ].join(' ').toLowerCase();
    return hay.includes(q);
  });

  if (countBadge) {
    countBadge.textContent = filtered.length === all.length
      ? `${all.length} đơn`
      : `Hiển thị ${filtered.length} / ${all.length} đơn`;
  }

  if (!filtered.length) {
    listEl.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Không có đơn nghỉ phép / đổi ca nào phù hợp.</div>';
    return;
  }

  const stMap = {
    cho_duyet: ['Chờ duyệt', 'bg-amber-100 text-amber-800 border-amber-200'],
    da_duyet: ['Đã duyệt', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    tu_choi: ['Từ chối', 'bg-rose-100 text-rose-800 border-rose-200'],
  };

  listEl.innerHTML = filtered.map(x => {
    const [lbl, cls] = stMap[x.trang_thai] || [x.trang_thai || '—', 'bg-slate-100 text-slate-700 border-slate-200'];
    const isSwap = x.loai === 'doi_ca';
    const repName = x.TenNguoiNhanThay ? `BS. ${x.TenNguoiNhanThay}` : (x.EmailNguoiNhanThay || '');
    return `
      <div class="p-4 rounded-xl border border-slate-200 bg-white hover:border-sky-300 transition space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] ${isSwap ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-sky-50 text-sky-800 border border-sky-200'}">${isSwap ? 'Đổi ca trực' : 'Xin nghỉ phép'}</span>
            <strong class="text-sm text-slate-900">${escKpi(x.tu_ngay)} → ${escKpi(x.den_ngay)}</strong>
            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[11px]">${Number(x.so_ngay || 1)} ngày</span>
            <span class="text-[11px] text-slate-400">Đơn #${x.id} • Gửi lúc: ${escKpi(x.created_at || '—')}</span>
          </div>
          <span class="px-2.5 py-0.5 rounded-full border font-bold text-[11px] shrink-0 ${cls}">${lbl}</span>
        </div>

        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed">
          <span class="text-slate-400 font-semibold">Lý do: </span>${escKpi(x.ly_do)}
        </div>

        <div class="grid sm:grid-cols-3 gap-2 text-[11px]">
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Ca trực liên quan</span>
            <strong class="text-slate-800">${x.NgayTruc ? `${escKpi(x.NgayTruc)} • ${escKpi(x.TenCaTruc || '')} (${escKpi(x.TenKhoaTruc || '')})` : 'Không gắn ca trực cố định'}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Bác sĩ nhận thay</span>
            <strong class="text-sky-800">${repName ? `${escKpi(repName)}${x.SdtNguoiNhanThay ? ' • ' + escKpi(x.SdtNguoiNhanThay) : ''}` : 'Chưa chỉ định'}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Phản hồi phê duyệt</span>
            <strong class="text-slate-700">${x.ghi_chu_duyet ? escKpi(x.ghi_chu_duyet) : (x.trang_thai === 'cho_duyet' ? 'Đang chờ Trưởng khoa / Admin duyệt' : 'Không có ghi chú')}</strong>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <span class="text-[11px] font-semibold ${Number(x.affected_visits_count || 0) > 0 ? 'text-amber-700' : 'text-emerald-700'}">
            ${Number(x.affected_visits_count || 0) > 0 ? `⚠ Có ${x.affected_visits_count} lịch hẹn bệnh nhân trong khoảng ngày này` : '✓ Không có lịch hẹn bệnh nhân trùng khoảng ngày này'}
          </span>
          <div class="flex items-center gap-2">
            <button type="button" onclick="inspectLeaveRange('${escKpi(x.tu_ngay)}', '${escKpi(x.den_ngay)}')" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold text-[11px]">Xem BN ảnh hưởng</button>
            ${x.trang_thai === 'cho_duyet' ? `<button type="button" onclick="cancelLeaveRequest(${Number(x.id)})" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-[11px]">Hủy đơn</button>` : ''}
          </div>
        </div>
      </div>`;
  }).join('');
}

async function cancelLeaveRequest(id) {
  if (!confirm(`Bạn có chắc muốn hủy đơn #${id} đang chờ duyệt không?`)) return;
  const r = await api(`/bacsi/nghi-phep-doi-ca/${id}`, 'DELETE');
  toast(r?.message || (r?.success ? 'Đã hủy đơn' : 'Không thể hủy đơn'), !!r?.success);
  if (r?.success) loadLeaveRequests();
}

async function loadLeaveRequests() {
  const r = await api('/bacsi/nghi-phep-doi-ca');
  if (!r?.success || !r.data) return;
  _leaveDataCache = r.data;
  const { summary = {}, requests = [], incoming_swaps = [], my_shifts: shifts = [], colleagues = [] } = r.data;

  // Set default dates if empty
  const tuEl = document.getElementById('lv_tu_ngay');
  const denEl = document.getElementById('lv_den_ngay');
  const todayIso = fmtLocalIsoDate(new Date());
  if (tuEl && !tuEl.value) tuEl.value = todayIso;
  if (denEl && !denEl.value) denEl.value = tuEl?.value || todayIso;
  updateLeaveDaysBadge();

  // KPI cards
  const kpiEl = document.getElementById('leaveKpiCards');
  if (kpiEl) {
    kpiEl.innerHTML = `
      <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
        <div class="text-amber-700 font-semibold">Đơn chờ phê duyệt</div>
        <div class="text-xl font-extrabold text-amber-800">${summary.cho_duyet ?? 0} <span class="text-xs font-semibold">đơn</span></div>
        <div class="text-[11px] text-amber-700">Tổng số đơn đã gửi: <strong>${summary.total ?? 0}</strong></div>
      </div>
      <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1">
        <div class="text-emerald-700 font-semibold">Đã duyệt / Phép năm</div>
        <div class="text-xl font-extrabold text-emerald-800">${summary.da_duyet ?? 0} đơn <span class="text-xs font-semibold">(${summary.approved_leave_days_year ?? 0} ngày)</span></div>
        <div class="text-[11px] text-emerald-700">Từ chối: <strong>${summary.tu_choi ?? 0}</strong> đơn</div>
      </div>
      <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 space-y-1">
        <div class="text-indigo-700 font-semibold">Ca trực tháng này</div>
        <div class="text-xl font-extrabold text-indigo-800">${summary.total_month_shifts_count ?? 0} <span class="text-xs font-semibold">ca</span></div>
        <div class="text-[11px] text-indigo-700">Sắp tới: <strong>${summary.upcoming_shifts_count ?? 0}</strong> ca • Đổi ca tới bạn: <strong>${summary.incoming_swaps_count ?? 0}</strong></div>
      </div>
      <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-1">
        <div class="text-sky-700 font-semibold">Bệnh nhân 7 ngày tới</div>
        <div class="text-xl font-extrabold text-sky-900">${summary.upcoming_visits_7d ?? 0} <span class="text-xs font-semibold">lượt</span></div>
        <div class="text-[11px] text-sky-700">Cần kiểm tra bàn giao trước khi nghỉ</div>
      </div>`;
  }

  // Shifts select
  const sEl = document.getElementById('lv_shift');
  if (sEl) {
    sEl.innerHTML = '<option value="">-- Chọn ca trực muốn đổi --</option>' +
      shifts.map(s => {
        const hrs = (s.GioBatDau && s.GioKetThuc) ? ` (${String(s.GioBatDau).slice(0,5)}–${String(s.GioKetThuc).slice(0,5)})` : '';
        const tag = s.is_upcoming ? '' : ' [Đã qua]';
        return `<option value="${s.id}">${s.ngay} • ${s.TenCa || 'Ca'}${hrs} — ${s.TenKhoa || ''}${tag}</option>`;
      }).join('');
  }

  // Colleagues select
  const cEl = document.getElementById('lv_colleague');
  if (cEl) {
    cEl.innerHTML = '<option value="">-- Chọn bác sĩ nhận thay --</option>' +
      colleagues.map(c => `<option value="${c.MaTaiKhoan}">${c.same_dept ? '[Cùng khoa] ' : ''}BS. ${c.TenBacSi} (${c.ChuyenKhoa || c.TenKhoa || ''})${c.sdt ? ' • ' + c.sdt : ''}</option>`).join('');
  }

  // Incoming swaps
  const incWrap = document.getElementById('leaveIncomingSwapsWrap');
  const incList = document.getElementById('leaveIncomingSwapsList');
  if (incWrap && incList) {
    const incStMap = { cho_duyet: 'Chờ duyệt', da_duyet: 'Đã duyệt', tu_choi: 'Từ chối' };
    if (incoming_swaps.length) {
      incWrap.classList.remove('hidden');
      incList.innerHTML = incoming_swaps.map(s => `
        <div class="p-3 rounded-lg bg-white border border-amber-200 flex flex-wrap items-center justify-between gap-2">
          <div>
            <strong>BS. ${escKpi(s.TenNguoiGui || s.EmailNguoiGui)}</strong> đề xuất đổi ca <strong>${escKpi(s.NgayTruc || s.tu_ngay)} • ${escKpi(s.TenCaTruc || '')}</strong> (${escKpi(s.TenKhoaTruc || '')})
            <div class="text-[11px] text-slate-600 mt-0.5">Lý do: ${escKpi(s.ly_do)}</div>
          </div>
          <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[11px]">${escKpi(incStMap[s.trang_thai] || s.trang_thai)}</span>
        </div>`).join('');
    } else {
      incWrap.classList.add('hidden');
    }
  }

  renderLeaveRequestsList();
  loadLeaveAffectedPatients();
}

async function submitLeaveRequest() {
  const loai = document.getElementById('lv_loai').value;
  const tuNgay = document.getElementById('lv_tu_ngay').value;
  const denNgay = document.getElementById('lv_den_ngay').value || tuNgay;
  const lyDo = document.getElementById('lv_ly_do').value.trim();
  if (!tuNgay || !lyDo) return toast('Vui lòng chọn ngày và nhập lý do chi tiết', false);
  if (denNgay < tuNgay) return toast('Ngày kết thúc không được nhỏ hơn ngày bắt đầu', false);
  const payload = { loai, tu_ngay: tuNgay, den_ngay: denNgay, ly_do: lyDo };
  if (loai === 'doi_ca') {
    const sh = +document.getElementById('lv_shift').value;
    const col = +document.getElementById('lv_colleague').value;
    if (sh) payload.phan_cong_truc_id = sh;
    if (col) payload.nguoi_nhan_thay_id = col;
  }
  const r = await api('/bacsi/nghi-phep-doi-ca', 'POST', payload);
  toast(r?.message || 'Đã xử lý yêu cầu', !!r?.success);
  if (r?.success) {
    document.getElementById('lv_ly_do').value = '';
    loadLeaveRequests();
  }
}

async function openInpatientJournalModal(maNhapVien, tenBn) {
  document.getElementById('ij_ma_nhap_vien').value = maNhapVien;
  document.getElementById('ijModalTitle').textContent = `Nhật ký điều trị & Y lệnh — BN ${tenBn || '#' + maNhapVien}`;
  document.getElementById('inpatientJournalModal').classList.remove('hidden');
  await Promise.all([
    ensureExamResourcesLoaded(),
    refreshInpatientJournal(maNhapVien)
  ]);
}

function closeInpatientJournalModal() {
  document.getElementById('inpatientJournalModal').classList.add('hidden');
}

async function refreshInpatientJournal(maNhapVien) {
  const r = await api(`/noi-tru/${maNhapVien}/nhat-ky`);
  if (!r?.success || !r.data) return;
  const { notes, orders } = r.data;
  document.getElementById('ijNotesList').innerHTML = (notes || []).length === 0
    ? '<p class="text-slate-400">Chưa có diễn biến nào.</p>'
    : notes.map(n => `<div class="p-2 rounded-lg border bg-slate-50"><div class="font-semibold">${n.NgayGio || ''} • BS ${n.TenBacSi || ''}</div><div>${n.TinhTrang || ''}</div>${n.GhiChu ? `<div class="text-slate-500">${n.GhiChu}</div>` : ''}</div>`).join('');
  document.getElementById('ijOrdersList').innerHTML = (orders || []).length === 0
    ? '<p class="text-slate-400">Chưa có y lệnh nào.</p>'
    : orders.map(o => `<div class="p-2 rounded-lg border ${o.trang_thai === 'hoan_thanh' ? 'bg-emerald-50/50 border-emerald-200' : (o.muc_uu_tien === 'khan' ? 'bg-red-50 border-red-200' : 'bg-sky-50/40 border-sky-200')}"><div class="flex justify-between items-center font-semibold"><span>[${({thuoc:'Thuốc',xet_nghiem:'Xét nghiệm',cham_soc:'Chăm sóc',theo_doi:'Theo dõi',khac:'Khác'}[o.loai_y_lenh] || o.loai_y_lenh)}] ${o.muc_uu_tien === 'khan' ? 'KHẨN • ' : ''}${o.created_at || ''}</span><span class="px-1.5 py-0.5 rounded text-[10px] ${o.trang_thai === 'hoan_thanh' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${o.trang_thai === 'hoan_thanh' ? 'ĐD đã thực hiện' : 'Chờ ĐD'}</span></div><div>${o.noi_dung || ''}</div></div>`).join('');
}

async function submitInpatientJournal() {
  const maNhapVien = +document.getElementById('ij_ma_nhap_vien').value;
  const tinhTrang = document.getElementById('ij_tinh_trang').value.trim();
  if (!maNhapVien || !tinhTrang) return toast('Vui lòng nhập diễn biến lâm sàng', false);
  const loaiYl = document.getElementById('ij_loai_yl').value;
  const payload = {
    tinh_trang: tinhTrang,
    ghi_chu: document.getElementById('ij_ghi_chu').value.trim() || null,
    loai_y_lenh: loaiYl,
    muc_uu_tien: document.getElementById('ij_uu_tien').value,
    y_lenh_noi_dung: document.getElementById('ij_yl_noidung').value.trim() || null,
  };
  if (loaiYl === 'thuoc') {
    const maThuoc = +document.getElementById('ij_thuoc')?.value;
    const soLuong = +document.getElementById('ij_so_luong')?.value || 1;
    if (maThuoc) {
      payload.MaThuoc = maThuoc;
      payload.so_luong = soLuong;
    }
  }
  const r = await api(`/noi-tru/${maNhapVien}/nhat-ky`, 'POST', payload);
  toast(r.message, r.success);
  if (r.success) {
    document.getElementById('ij_tinh_trang').value = '';
    document.getElementById('ij_ghi_chu').value = '';
    document.getElementById('ij_yl_noidung').value = '';
    refreshInpatientJournal(maNhapVien);
  }
}

function toggleInpatientDrugFields() {
  const isDrug = document.getElementById('ij_loai_yl')?.value === 'thuoc';
  document.getElementById('ijDrugFields')?.classList.toggle('hidden', !isDrug);
  const sel = document.getElementById('ij_thuoc');
  if (isDrug && sel && sel.options.length <= 1 && window._medicines?.length) {
    sel.innerHTML = '<option value="">-- Chọn thuốc trong kho --</option>' +
      window._medicines.map(m => `<option value="${m.MaThuoc}">${m.TenThuoc} (${m.DonViTinh ?? ''}, Tồn: ${m.SoLuongTon ?? 0})</option>`).join('');
  }
}

function openTransferBedModal(maNhapVien, tenBn) {
  document.getElementById('tb_ma_nhap_vien').value = maNhapVien;
  document.getElementById('tbModalTitle').textContent = `Chuyển giường — ${tenBn || '#' + maNhapVien}`;
  const src = document.getElementById('nt_bed');
  const dst = document.getElementById('tb_new_bed');
  if (src && dst) dst.innerHTML = src.innerHTML;
  document.getElementById('transferBedModal').classList.remove('hidden');
}

function closeTransferBedModal() {
  document.getElementById('transferBedModal').classList.add('hidden');
}

async function submitTransferBedModal() {
  const id = +document.getElementById('tb_ma_nhap_vien').value;
  const newBed = +document.getElementById('tb_new_bed').value;
  const lyDo = document.getElementById('tb_reason').value.trim();
  if (!id || !newBed) return toast('Vui lòng chọn Giường trống mới', false);
  const r = await api(`/noi-tru/${id}/chuyen-giuong`, 'POST', { MaGiuongMoi: newBed, ly_do: lyDo || null });
  toast(r.message, r.success);
  if (r.success) {
    closeTransferBedModal();
    init();
  }
}

let _deptZonesCache = [];
let _deptZoneShowAll = false;

function setDeptZoneScope(showAll) {
  _deptZoneShowAll = !!showAll;
  const mineBtn = document.getElementById('dzScopeMineBtn');
  const allBtn = document.getElementById('dzScopeAllBtn');
  if (mineBtn && allBtn) {
    mineBtn.className = !_deptZoneShowAll
      ? 'px-2.5 py-1 rounded-md bg-[#0F4C81] text-white font-semibold'
      : 'px-2.5 py-1 rounded-md text-slate-700 hover:bg-white font-semibold';
    allBtn.className = _deptZoneShowAll
      ? 'px-2.5 py-1 rounded-md bg-[#0F4C81] text-white font-semibold'
      : 'px-2.5 py-1 rounded-md text-slate-700 hover:bg-white font-semibold';
  }
  loadDoctorDeptZones();
}

function resetDeptZoneFilters() {
  const s = document.getElementById('dz_search');
  const rt = document.getElementById('dz_room_type');
  const bs = document.getElementById('dz_bed_status');
  if (s) s.value = '';
  if (rt) rt.value = 'all';
  if (bs) bs.value = 'all';
  renderDoctorDeptZones();
}

function getBedNormStatus(b) {
  if (b.TrangThai === 'bao_tri') return 'bao_tri';
  if (b.benh_nhan || b.TrangThai === 'dang_su_dung' || b.TrangThai === 'co_benh_nhan') return 'occupied';
  return 'trong';
}

async function loadDoctorDeptZones() {
  const box = document.getElementById('doctorDeptZonesBox');
  if (box) box.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tải dữ liệu khu điều trị...</div>';
  const url = _deptZoneShowAll ? '/khu-dieu-tri?all=1' : '/khu-dieu-tri';
  const r = await api(url);
  if (!r?.success || !r.data) {
    if (box) box.innerHTML = `<p class="text-rose-600 text-xs">${escKpi(r?.message || 'Không tải được dữ liệu khu điều trị')}</p>`;
    return;
  }
  _deptZonesCache = r.data.zones || [];

  // Populate room type dropdown
  const rtSel = document.getElementById('dz_room_type');
  if (rtSel) {
    const prev = rtSel.value || 'all';
    const types = Array.from(new Set(
      _deptZonesCache.flatMap(z => (z.phong || []).map(rm => rm.LoaiPhong || 'Thường'))
    )).sort();
    rtSel.innerHTML = '<option value="all">Tất cả loại phòng</option>' +
      types.map(t => `<option value="${escKpi(t)}">${escKpi(t)}</option>`).join('');
    if (types.includes(prev)) rtSel.value = prev;
  }

  renderDoctorDeptZones();
}

function renderDoctorDeptZones() {
  const zones = _deptZonesCache || [];
  const kpiEl = document.getElementById('deptZoneKpiCards');
  const box = document.getElementById('doctorDeptZonesBox');
  if (!box) return;

  const totalZones = zones.length;
  const totalRooms = zones.reduce((s, z) => s + Number(z.so_phong || 0), 0);
  const totalBeds = zones.reduce((s, z) => s + Number(z.tong_giuong || 0), 0);
  const occupiedBeds = zones.reduce((s, z) => s + Number(z.giuong_dang_nam || 0), 0);
  const freeBeds = zones.reduce((s, z) => s + Number(z.giuong_trong || 0), 0);
  const maintBeds = zones.reduce((s, z) => s + Number(z.giuong_bao_tri || 0), 0);
  const occRate = totalBeds > 0 ? Math.round((occupiedBeds / totalBeds) * 100) : 0;

  if (kpiEl) {
    kpiEl.innerHTML = `
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="text-slate-500 font-semibold">Khu &amp; Phòng bệnh</div>
        <div class="text-xl font-extrabold text-[#0F4C81]">${totalZones} khu • ${totalRooms} phòng</div>
        <div class="text-[11px] text-slate-500">${_deptZoneShowAll ? 'Phạm vi: Toàn bệnh viện' : 'Phạm vi: Khoa phụ trách'}</div>
      </div>
      <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-1">
        <div class="text-sky-700 font-semibold">Tổng số giường</div>
        <div class="text-xl font-extrabold text-sky-900">${totalBeds} <span class="text-xs font-semibold">giường</span></div>
        <div class="text-[11px] text-sky-700">Công suất sử dụng: <strong>${occRate}%</strong></div>
      </div>
      <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-1">
        <div class="text-rose-700 font-semibold">Đang có bệnh nhân</div>
        <div class="text-xl font-extrabold text-rose-800">${occupiedBeds} <span class="text-xs font-semibold">giường</span></div>
        <div class="text-[11px] text-rose-700">Nhấn vào bệnh nhân để xem 360°</div>
      </div>
      <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1">
        <div class="text-emerald-700 font-semibold">Giường trống</div>
        <div class="text-xl font-extrabold text-emerald-800">${freeBeds} <span class="text-xs font-semibold">giường</span></div>
        <div class="text-[11px] text-emerald-700">Sẵn sàng tiếp nhận nhập viện</div>
      </div>
      <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
        <div class="text-amber-700 font-semibold">Vệ sinh / Bảo trì</div>
        <div class="text-xl font-extrabold text-amber-800">${maintBeds} <span class="text-xs font-semibold">giường</span></div>
        <div class="text-[11px] text-amber-700">Đang chờ Điều dưỡng dọn sạch</div>
      </div>`;
  }

  if (!zones.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed border-slate-300 text-slate-500">Khoa của bạn hiện chưa được gán khu điều trị nội trú nào. Hãy thử chuyển sang chế độ <strong>Toàn bệnh viện</strong>.</div>';
    return;
  }

  const q = (document.getElementById('dz_search')?.value || '').trim().toLowerCase();
  const rtFilter = document.getElementById('dz_room_type')?.value || 'all';
  const bsFilter = document.getElementById('dz_bed_status')?.value || 'all';

  const renderedZones = zones.map(z => {
    const filteredRooms = (z.phong || []).map(rm => {
      const rType = rm.LoaiPhong || 'Thường';
      if (rtFilter !== 'all' && rType !== rtFilter) return null;

      const filteredBeds = (rm.giuong || []).filter(b => {
        const st = getBedNormStatus(b);
        if (bsFilter !== 'all' && st !== bsFilter) return false;
        if (!q) return true;
        const bn = b.benh_nhan || {};
        const hay = [
          z.ten_khu, z.tang, z.TenKhoa,
          rm.TenPhong, rm.LoaiPhong,
          'giường ' + b.MaGiuong, String(b.MaGiuong),
          bn.TenBenhNhan, bn.sdt, bn.ma_so_kham, bn.BHYT,
          bn.LyDo, bn.ma_icd10_chinh, bn.TenBacSiPhuTrach, bn.tien_su_di_ung
        ].join(' ').toLowerCase();
        return hay.includes(q);
      });

      if (!filteredBeds.length) return null;
      return { ...rm, _filteredBeds: filteredBeds };
    }).filter(Boolean);

    if (!filteredRooms.length) return '';

    const zOcc = Number(z.tong_giuong || 0) > 0 ? Math.round((Number(z.giuong_dang_nam || 0) / Number(z.tong_giuong || 1)) * 100) : 0;
    const docs = z.bac_si_trong_khoa || [];

    return `
      <div class="border-2 border-slate-200 rounded-2xl p-4 space-y-4 bg-slate-50/40">
        <!-- Zone Header -->
        <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-200">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="font-extrabold text-base text-[#0F4C81]">${escKpi(z.ten_khu)}</h3>
              ${z.tang ? `<span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold text-[11px]">${escKpi(z.tang)}</span>` : ''}
              <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-semibold text-[11px]">Công suất ${zOcc}%</span>
            </div>
            <div class="text-xs text-slate-600 flex flex-wrap gap-x-3 gap-y-0.5">
              <span>Khoa: <strong>${escKpi(z.TenKhoa || '—')}</strong></span>
              <span>Trưởng khoa: <strong>${escKpi(z.TenTruongKhoa || 'Chưa phân công')}</strong>${z.EmailTruongKhoa ? ` (${escKpi(z.EmailTruongKhoa)})` : ''}</span>
            </div>
          </div>
          <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">${z.so_phong} phòng</span>
            <span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 border border-rose-200">${z.giuong_dang_nam} đang nằm</span>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">${z.giuong_trong} trống</span>
            ${Number(z.giuong_bao_tri || 0) > 0 ? `<span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 border border-amber-200">${z.giuong_bao_tri} bảo trì</span>` : ''}
          </div>
        </div>

        ${docs.length ? `
          <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-600 uppercase tracking-wide">Đội ngũ Bác sĩ trong Khoa (${docs.length})</div>
            <div class="flex flex-wrap gap-1.5">
              ${docs.map(d => `
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border text-[11px] ${d.la_truong_khoa ? 'bg-sky-50 border-sky-200 text-[#0F4C81] font-bold' : 'bg-white border-slate-200 text-slate-700'}">
                  ${d.la_truong_khoa ? '★ Trưởng khoa:' : 'BS.'} ${escKpi(d.HoTen)}${d.sdt ? ` • 📞 ${escKpi(d.sdt)}` : ''}
                </span>`).join('')}
            </div>
          </div>
        ` : ''}

        <!-- Rooms Grid -->
        <div class="grid xl:grid-cols-2 gap-4">
          ${filteredRooms.map(rm => {
            const occupiedInRm = rm._filteredBeds.filter(b => getBedNormStatus(b) === 'occupied');
            const freeInRm = rm._filteredBeds.filter(b => getBedNormStatus(b) === 'trong');
            const maintInRm = rm._filteredBeds.filter(b => getBedNormStatus(b) === 'bao_tri');
            const priceStr = rm.GiaPhong ? `${Number(rm.GiaPhong).toLocaleString('vi-VN')} đ/ngày` : 'Theo bảng giá';
            const roomTypeCls = /vip/i.test(rm.LoaiPhong || '') ? 'bg-purple-100 text-purple-800 border-purple-200'
              : /icu|hồi sức|cấp cứu/i.test(rm.LoaiPhong || '') ? 'bg-rose-100 text-rose-800 border-rose-200'
              : 'bg-slate-100 text-slate-700 border-slate-200';

            return `
              <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-sm space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2 pb-2 border-b border-slate-100">
                  <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <strong class="text-sm text-slate-900">${escKpi(rm.TenPhong)}</strong>
                      <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${roomTypeCls}">${escKpi(rm.LoaiPhong || 'Thường')}</span>
                      ${rm.duoc_bhyt_chi_tra ? '<span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold">BHYT chi trả</span>' : ''}
                    </div>
                    <div class="text-[11px] text-slate-500">Đơn giá: <strong class="text-slate-700">${priceStr}</strong></div>
                  </div>
                  <div class="text-right text-[11px] font-bold">
                    <span class="text-emerald-700">${rm.giuong_trong}/${rm.tong_giuong} trống</span>
                    ${Number(rm.giuong_bao_tri || 0) > 0 ? `<div class="text-amber-700 text-[10px]">${rm.giuong_bao_tri} cần vệ sinh</div>` : ''}
                  </div>
                </div>

                <!-- Occupied Beds (Detailed Patient Cards) -->
                ${occupiedInRm.length ? `
                  <div class="space-y-2">
                    ${occupiedInRm.map(b => {
                      const bn = b.benh_nhan;
                      if (!bn) {
                        return `<div class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 font-semibold">Giường #${b.MaGiuong} — Đang sử dụng (Chưa gắn hồ sơ BN)</div>`;
                      }
                      const ageStr = calcKpiAge(bn.ngaysinh);
                      const isEr = bn.loai_luu_tru === 'cap_cuu';
                      const triageLabels = { do: 'ĐỎ', vang: 'VÀNG', xanh: 'XANH', den: 'ĐEN' };
                      const triageText = bn.mau_triage ? (triageLabels[String(bn.mau_triage).toLowerCase()] || String(bn.mau_triage).toUpperCase()) : '';
                      const safeName = escKpi(bn.TenBenhNhan || 'Bệnh nhân').replace(/'/g, '&#39;');
                      return `
                        <div class="p-3 rounded-xl border ${isEr ? 'bg-amber-50/60 border-amber-300' : 'bg-rose-50/40 border-rose-200'} space-y-2">
                          <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="space-y-0.5 min-w-0">
                              <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-rose-600 text-white font-bold text-[10px]">Giường ${b.MaGiuong}</span>
                                <span class="px-1.5 py-0.5 rounded font-bold text-[10px] ${isEr ? 'bg-amber-200 text-amber-900' : 'bg-sky-100 text-sky-800'}">${isEr ? ('Cấp cứu' + (triageText ? ' • ' + escKpi(triageText) : '')) : ('Nội trú • Ngày thứ ' + Number(bn.so_ngay_nam || 1))}</span>
                                <strong class="text-slate-900">${escKpi(bn.TenBenhNhan || 'Bệnh nhân')}</strong>
                                <span class="text-[11px] text-slate-500">(${escKpi(bn.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
                              </div>
                              <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-slate-600">
                                ${bn.ma_so_kham ? `<span class="font-semibold text-teal-700">${escKpi(bn.ma_so_kham)}</span>` : ''}
                                <span>📞 ${escKpi(bn.sdt || '—')}</span>
                                <span>${bn.BHYT ? ('🏥 BHYT: ' + escKpi(bn.BHYT)) : 'Dịch vụ'}</span>
                                ${bn.nhom_mau ? `<span>🩸 ${escKpi(bn.nhom_mau)}</span>` : ''}
                              </div>
                              ${bn.tien_su_di_ung ? `<div class="text-[11px] font-bold text-rose-700">⚠ Dị ứng: ${escKpi(bn.tien_su_di_ung)}</div>` : ''}
                            </div>
                          </div>

                          <div class="p-2 rounded-lg bg-white/90 border border-slate-200/80 text-[11px] space-y-0.5">
                            <div><span class="text-slate-400">Lý do / Chẩn đoán:</span> <strong class="text-slate-800">${bn.ma_icd10_chinh ? `[${escKpi(bn.ma_icd10_chinh)}] ` : ''}${escKpi(bn.LyDo || 'Đang theo dõi điều trị')}</strong></div>
                            <div class="flex flex-wrap gap-x-3 text-slate-500">
                              <span>Nhập lúc: <strong>${escKpi(bn.NgayNhap || '—')}</strong></span>
                              ${bn.TenBacSiPhuTrach ? `<span>BS phụ trách: <strong>BS. ${escKpi(bn.TenBacSiPhuTrach)}</strong></span>` : ''}
                            </div>
                          </div>

                          <div class="flex flex-wrap items-center justify-end gap-1.5">
                            <button type="button" onclick="openPatient360(${Number(bn.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold text-[11px]">Hồ sơ 360°</button>
                            <button type="button" onclick="openMedicalBook(${Number(bn.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-[11px]">Sổ khám</button>
                            ${bn.MaNhapVien ? `<button type="button" onclick="openInpatientJournalModal(${Number(bn.MaNhapVien)}, '${safeName}')" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px]">Nhật ký / Y lệnh</button>` : ''}
                          </div>
                        </div>`;
                    }).join('')}
                  </div>
                ` : ''}

                <!-- Available & Maintenance Beds (Compact Pills) -->
                ${(freeInRm.length || maintInRm.length) ? `
                  <div class="flex flex-wrap gap-1.5 pt-1">
                    ${freeInRm.map(b => `<span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-[11px]">✓ Giường ${b.MaGiuong} (Trống)</span>`).join('')}
                    ${maintInRm.map(b => `<span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-dashed border-amber-300 text-amber-800 font-semibold text-[11px]">🧹 Giường ${b.MaGiuong} (Cần vệ sinh / Bảo trì)</span>`).join('')}
                  </div>
                ` : ''}
              </div>`;
          }).join('')}
        </div>
      </div>`;
  }).filter(Boolean).join('');

  box.innerHTML = renderedZones || '<div class="p-6 text-center rounded-xl border border-dashed border-slate-300 text-slate-500">Không tìm thấy phòng hoặc giường bệnh nào khớp với bộ lọc hiện tại.</div>';
}

let _chiefDataCache = null;
let _chiefActiveTab = 'att';

function setChiefDateToday() {
  const dateEl = document.getElementById('chiefAttDate');
  if (dateEl) dateEl.value = getTodayStr();
  loadChiefDashboard();
}

function switchChiefTab(tab) {
  _chiefActiveTab = tab;
  ['att', 'leave', 'patients', 'staff', 'schedule', 'duty'].forEach(t => {
    const panel = document.getElementById(`chiefTabPanel-${t}`);
    const btn = document.getElementById(`chiefTabBtn-${t}`);
    if (panel) panel.classList.toggle('hidden', t !== tab);
    if (btn) {
      btn.className = t === tab
        ? 'chief-tab-btn px-3 py-2 rounded-lg font-bold bg-[#0F4C81] text-white'
        : 'chief-tab-btn px-3 py-2 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200';
    }
  });
  if (tab === 'schedule') {
    loadChiefWorkSchedules();
  } else if (tab === 'duty') {
    loadChiefDutyMatrix();
  }
}

let _chiefWeekStart = (() => {
  const d = new Date();
  const day = d.getDay();
  const diff = d.getDate() - day + (day === 0 ? -6 : 1);
  return new Date(d.getFullYear(), d.getMonth(), diff);
})();
let _chiefWsMeta = { doctors: [], rooms: [], shifts: [], holidays: [] };
let _chiefCellState = { mode: 'assign', ngay: null, maCa: null, lichId: null };

function shiftChiefWeek(deltaDays) {
  _chiefWeekStart = new Date(_chiefWeekStart.getFullYear(), _chiefWeekStart.getMonth(), _chiefWeekStart.getDate() + deltaDays);
  loadChiefWorkSchedules();
}

async function loadChiefWorkSchedules() {
  const matBox = document.getElementById('chiefWeeklyMatrix');
  if (matBox) matBox.innerHTML = '<div class="p-4 text-center text-slate-400">Đang tải ma trận lịch tuần của khoa...</div>';

  const startStr = fmtLocalIsoDate(_chiefWeekStart);
  const endDate = new Date(_chiefWeekStart.getFullYear(), _chiefWeekStart.getMonth(), _chiefWeekStart.getDate() + 6);
  const endStr = fmtLocalIsoDate(endDate);

  const lbl = document.getElementById('chief_wk_label');
  if (lbl) {
    const f = d => `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}`;
    lbl.textContent = `${f(_chiefWeekStart)} – ${f(endDate)}/${endDate.getFullYear()}`;
  }

  const r = await api(`/bacsi/truong-khoa/lich-lam-viec?tu_ngay=${startStr}&den_ngay=${endStr}`);
  if (!r?.success || !r.data) {
    if (matBox) matBox.innerHTML = '<div class="p-4 text-center text-rose-500">Không tải được lịch làm việc khoa.</div>';
    return;
  }
  const { doctors = [], rooms = [], shifts = [], holidays = [], schedules = [] } = r.data;
  _chiefWsMeta = { doctors, rooms, shifts, holidays };

  // Populate Bulk form selects
  const bDoc = document.getElementById('chief_bulk_doc');
  if (bDoc) bDoc.innerHTML = doctors.map(d => `<option value="${d.MaBacSi}">${d.la_truong_khoa ? '★ ' : ''}BS. ${escKpi(d.HoTen)}</option>`).join('');
  const bRoom = document.getElementById('chief_bulk_room');
  if (bRoom) bRoom.innerHTML = rooms.map(rm => `<option value="${rm.MaPhong}">${escKpi(rm.TenPhong)}${rm.Khu ? ' (' + escKpi(rm.Khu) + ')' : ''}</option>`).join('');
  const bFrom = document.getElementById('chief_bulk_from');
  const bTo = document.getElementById('chief_bulk_to');
  if (bFrom && !bFrom.value) bFrom.value = startStr;
  if (bTo && !bTo.value) bTo.value = endStr;
  const bShifts = document.getElementById('chief_bulk_shifts');
  if (bShifts && !bShifts.dataset.init) {
    bShifts.dataset.init = '1';
    bShifts.innerHTML = '<span class="font-semibold text-slate-700 mr-1">Ca:</span>' + shifts.map(c => `
      <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border cursor-pointer">
        <input type="checkbox" value="${c.MaCa}" ${Number(c.MaCa) <= 2 ? 'checked' : ''}> ${escKpi(c.TenCa)}
      </label>`).join('');
  }

  // Build 7-day x Shift Matrix
  const dayNames = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
  const days = [];
  for (let i = 0; i < 7; i++) {
    const dt = new Date(_chiefWeekStart.getFullYear(), _chiefWeekStart.getMonth(), _chiefWeekStart.getDate() + i);
    days.push({
      date: fmtLocalIsoDate(dt),
      label: `${dayNames[i]} ${String(dt.getDate()).padStart(2,'0')}/${String(dt.getMonth()+1).padStart(2,'0')}`
    });
  }

  const holMap = Object.fromEntries((holidays || []).map(h => [h.ngay, h.ten_ngay_le]));
  let html = '<table class="w-full border-collapse min-w-[720px] table-fixed text-xs"><thead><tr class="bg-slate-100 text-slate-700">';
  html += '<th class="border p-2 text-left w-28">Ca khám</th>';
  days.forEach(d => {
    const hol = holMap[d.date];
    html += `<th class="border p-2 text-center ${hol ? 'bg-rose-50 text-rose-700' : ''}">${d.label}${hol ? `<div class="text-[10px] font-semibold">🎉 ${escKpi(hol)}</div>` : ''}</th>`;
  });
  html += '</tr></thead><tbody>';

  shifts.forEach(ca => {
    html += `<tr><td class="border p-2 bg-slate-50 font-bold text-[#0F4C81] align-top">${escKpi(ca.TenCa)}<div class="text-[10px] font-normal text-slate-500">${String(ca.GioBatDau || '').slice(0,5)}–${String(ca.GioKetThuc || '').slice(0,5)}</div></td>`;
    days.forEach(d => {
      const hol = holMap[d.date];
      const cellRows = schedules.filter(s => String(s.Ngay || '').slice(0, 10) === d.date && Number(s.MaCa) === Number(ca.MaCa));
      html += `<td class="border p-1.5 align-top ${hol ? 'bg-rose-50/40' : 'bg-white'}">`;
      cellRows.forEach(l => {
        const isBlocked = l.trang_thai === 'da_huy';
        html += `<div class="mb-1.5 p-2 rounded-xl border ${isBlocked ? 'bg-rose-50 border-rose-200' : 'bg-sky-50/70 border-sky-200'}">
          <div class="font-bold text-slate-800 truncate">BS. ${escKpi(l.TenBacSi)}</div>
          <div class="text-[10px] text-slate-600">${escKpi(l.TenPhong || '')} • Đặt: <strong>${Number(l.booked_count || 0)}/${Number(l.quota_online || 20) + Number(l.quota_quay || 8)}</strong></div>
          ${isBlocked ? `<div class="text-[10px] text-rose-600 font-semibold">Đã khóa${l.ghi_chu ? ': ' + escKpi(l.ghi_chu) : ''}</div>` : ''}
          <div class="flex flex-wrap gap-1 mt-1">
            ${isBlocked ? '' : `<button type="button" onclick="openChiefSwapModal(${l.MaLichLamViec}, '${escKpi(d.date)}', '${escKpi(ca.TenCa)}')" class="px-1.5 py-0.5 rounded bg-white border text-[10px] font-semibold text-[#0F4C81] hover:bg-sky-100">Đổi BS</button>`}
            ${isBlocked ? '' : `<button type="button" onclick="chiefBlockSchedule(${l.MaLichLamViec})" class="px-1.5 py-0.5 rounded bg-amber-100 text-[10px] font-semibold text-amber-800">Khóa</button>`}
            ${Number(l.booked_count || 0) === 0 ? `<button type="button" onclick="chiefDeleteWorkSchedule(${l.MaLichLamViec})" class="px-1.5 py-0.5 rounded bg-rose-100 text-[10px] font-semibold text-rose-700">Xóa</button>` : ''}
          </div>
        </div>`;
      });
      if (!hol) {
        html += `<button type="button" onclick="openChiefAssignModal('${d.date}', ${ca.MaCa}, '${escKpi(ca.TenCa)}')" class="w-full py-1 rounded-lg border border-dashed border-slate-300 text-slate-500 hover:border-[#0F4C81] hover:text-[#0F4C81] text-[11px] font-semibold">+ Xếp</button>`;
      }
      html += '</td>';
    });
    html += '</tr>';
  });

  html += '</tbody></table>';
  if (matBox) matBox.innerHTML = html;
}

function openChiefAssignModal(ngay, maCa, tenCa) {
  _chiefCellState = { mode: 'assign', ngay, maCa, lichId: null };
  document.getElementById('chiefCellTitle').textContent = 'Xếp lịch làm việc cho Bác sĩ cùng Khoa';
  document.getElementById('chiefCellSub').textContent = `Ngày ${ngay} • ${tenCa}`;
  document.getElementById('chiefCellRoomWrap').classList.remove('hidden');
  document.getElementById('chiefCellNoteWrap').classList.add('hidden');
  document.getElementById('chief_cell_doc').innerHTML = (_chiefWsMeta.doctors || []).map(d => `<option value="${d.MaBacSi}">${d.la_truong_khoa ? '★ ' : ''}BS. ${escKpi(d.HoTen)}</option>`).join('');
  document.getElementById('chief_cell_room').innerHTML = (_chiefWsMeta.rooms || []).map(rm => `<option value="${rm.MaPhong}">${escKpi(rm.TenPhong)}${rm.Khu ? ' (' + escKpi(rm.Khu) + ')' : ''}</option>`).join('');
  document.getElementById('chiefCellModal').classList.remove('hidden');
}

function openChiefSwapModal(lichId, ngay, tenCa) {
  _chiefCellState = { mode: 'swap', ngay, maCa: null, lichId };
  document.getElementById('chiefCellTitle').textContent = 'Đổi Bác sĩ khám thay thế (cùng Khoa)';
  document.getElementById('chiefCellSub').textContent = `Giữ nguyên toàn bộ lịch hẹn BN • ${ngay} • ${tenCa}`;
  document.getElementById('chiefCellRoomWrap').classList.add('hidden');
  document.getElementById('chiefCellNoteWrap').classList.remove('hidden');
  document.getElementById('chief_cell_note').value = 'Trưởng khoa điều chuyển bác sĩ';
  document.getElementById('chief_cell_doc').innerHTML = (_chiefWsMeta.doctors || []).map(d => `<option value="${d.MaBacSi}">${d.la_truong_khoa ? '★ ' : ''}BS. ${escKpi(d.HoTen)}</option>`).join('');
  document.getElementById('chiefCellModal').classList.remove('hidden');
}

function closeChiefCellModal() {
  document.getElementById('chiefCellModal')?.classList.add('hidden');
}

async function confirmChiefCellModal() {
  const maBacSi = Number(document.getElementById('chief_cell_doc')?.value || 0);
  if (!maBacSi) return toast('Vui lòng chọn bác sĩ', false);
  let r;
  if (_chiefCellState.mode === 'assign') {
    const maPhong = Number(document.getElementById('chief_cell_room')?.value || 0);
    r = await api('/bacsi/truong-khoa/lich-lam-viec', 'POST', {
      MaBacSi: maBacSi,
      Ngay: _chiefCellState.ngay,
      MaCa: _chiefCellState.maCa,
      MaPhong: maPhong
    });
  } else {
    r = await api(`/bacsi/truong-khoa/lich-lam-viec/${_chiefCellState.lichId}/doi-bac-si`, 'PATCH', {
      MaBacSi: maBacSi,
      ghi_chu: document.getElementById('chief_cell_note')?.value.trim() || 'Đổi bác sĩ'
    });
  }
  toast(r?.message || 'Đã cập nhật lịch', !!r?.success);
  if (r?.success) {
    closeChiefCellModal();
    loadChiefWorkSchedules();
  }
}

async function submitChiefBulkSchedule() {
  const thu = [...document.querySelectorAll('#chief_bulk_days input:checked')].map(i => Number(i.value));
  const caIds = [...document.querySelectorAll('#chief_bulk_shifts input:checked')].map(i => Number(i.value));
  const payload = {
    MaBacSi: Number(document.getElementById('chief_bulk_doc')?.value || 0),
    MaPhong: Number(document.getElementById('chief_bulk_room')?.value || 0),
    tu_ngay: document.getElementById('chief_bulk_from')?.value,
    den_ngay: document.getElementById('chief_bulk_to')?.value,
    thu,
    ca_ids: caIds,
  };
  if (!payload.MaBacSi || !payload.MaPhong || !payload.tu_ngay || !payload.den_ngay || !thu.length || !caIds.length) {
    return toast('Vui lòng điền đủ Bác sĩ, Phòng, Ngày, Thứ và Ca khám', false);
  }
  const r = await api('/bacsi/truong-khoa/lich-lam-viec/tao-nhanh', 'POST', payload);
  toast(r?.message || 'Đã xếp lịch hàng loạt', !!r?.success);
  if (r?.success) {
    document.getElementById('chiefBulkBox')?.classList.add('hidden');
    loadChiefWorkSchedules();
  }
}

async function chiefCopyLastWeek() {
  const targetStart = fmtLocalIsoDate(_chiefWeekStart);
  const r = await api('/bacsi/truong-khoa/lich-lam-viec/sao-chep-tuan', 'POST', { target_start: targetStart });
  toast(r?.message || 'Đã sao chép tuần trước', !!r?.success);
  if (r?.success) loadChiefWorkSchedules();
}

async function chiefBlockSchedule(id) {
  const reason = prompt('Nhập lý do khóa ca làm việc:', 'Trưởng khoa tạm khóa ca');
  if (reason === null) return;
  const r = await api(`/bacsi/truong-khoa/lich-lam-viec/${id}/block`, 'POST', { ghi_chu: reason });
  toast(r?.message || 'Đã khóa ca', !!r?.success);
  if (r?.success) loadChiefWorkSchedules();
}

async function chiefDeleteWorkSchedule(id) {
  if (!confirm(`Bạn có chắc muốn xóa lịch làm việc #${id} không?`)) return;
  const r = await api(`/bacsi/truong-khoa/lich-lam-viec/${id}`, 'DELETE');
  toast(r?.message || 'Đã xóa lịch làm việc', !!r?.success);
  if (r?.success) loadChiefWorkSchedules();
}

function resetChiefAttFilters() {
  const s = document.getElementById('chief_att_search');
  const st = document.getElementById('chief_att_status');
  if (s) s.value = '';
  if (st) st.value = 'all';
  renderChiefAttendance();
}

function resetChiefLeaveFilters() {
  const s = document.getElementById('chief_leave_search');
  const st = document.getElementById('chief_leave_status');
  if (s) s.value = '';
  if (st) st.value = 'all';
  renderChiefLeaves();
}

function resetChiefPatientFilters() {
  const s = document.getElementById('chief_pt_search');
  const t = document.getElementById('chief_pt_type');
  if (s) s.value = '';
  if (t) t.value = 'all';
  renderChiefPatients();
}

function viewDoctorPatientsInChief(docName) {
  switchChiefTab('patients');
  const s = document.getElementById('chief_pt_search');
  if (s) s.value = docName || '';
  renderChiefPatients();
}

function renderChiefAttendance() {
  const attBox = document.getElementById('chiefAttendanceBox');
  if (!attBox) return;
  const all = _chiefDataCache?.attendance || [];
  const q = (document.getElementById('chief_att_search')?.value || '').trim().toLowerCase();
  const stF = document.getElementById('chief_att_status')?.value || 'all';

  const rows = all.filter(a => {
    const appSt = a.trang_thai_duyet || 'cho_duyet';
    const isOffsite = Number(a.trong_pham_vi ?? 1) === 0 || Number(a.checkout_ngoai_vi_tri ?? 0) === 1;
    if (stF === 'offsite' && !isOffsite) return false;
    if (stF !== 'all' && stF !== 'offsite' && appSt !== stF) return false;
    if (!q) return true;
    return [a.HoTen, a.email, a.sdt, a.VaiTro, a.ghi_chu, a.ly_do_ra_ngoai, a.ghi_chu_duyet].join(' ').toLowerCase().includes(q);
  });

  if (!rows.length) {
    attBox.innerHTML = all.length === 0
      ? '<div class="p-5 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Chưa có lượt chấm công nào của nhân sự khoa trong ngày này.</div>'
      : '<div class="p-4 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Không tìm thấy lượt chấm công nào khớp với bộ lọc.</div>';
    return;
  }

  const stMap = {
    cho_duyet: ['Chờ duyệt', 'bg-amber-100 text-amber-800 border-amber-200'],
    da_duyet: ['Đã duyệt', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    tu_choi: ['Đã từ chối', 'bg-rose-100 text-rose-800 border-rose-200'],
  };
  const attStatusMap = {
    dung_gio: 'Đúng giờ',
    di_muon: 'Đi muộn',
    ve_som: 'Về sớm',
    vang: 'Vắng mặt',
  };

  window._chiefAttFilteredRows = rows;
  attBox.innerHTML = rows.map((a, idx) => {
    const appSt = a.trang_thai_duyet || 'cho_duyet';
    const [lbl, cls] = stMap[appSt] || ['Chờ duyệt', 'bg-amber-100 text-amber-800 border-amber-200'];
    const isOffsiteIn = Number(a.trong_pham_vi ?? 1) === 0;
    const isOffsiteOut = Number(a.checkout_ngoai_vi_tri ?? 0) === 1;
    const faceOk = Number(a.da_xac_thuc_khuon_mat ?? 0) === 1;
    const hasAnyPhoto = !!(a.anh_chuan_url || a.anh_checkin || a.anh_checkout);
    return `
      <div class="p-4 rounded-xl border border-slate-200 bg-white hover:border-sky-300 transition grid lg:grid-cols-12 gap-3 items-center">
        <div class="lg:col-span-3 space-y-1">
          <div class="flex flex-wrap items-center gap-1.5">
            <strong class="text-sm text-slate-900">${escKpi(a.HoTen || a.email)}</strong>
            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[10px]">${escKpi(a.VaiTro || '')}</span>
            <span class="px-2 py-0.5 rounded-full border font-bold text-[10px] ${cls}">${lbl}</span>
          </div>
          <div class="text-[11px] text-slate-500">📧 ${escKpi(a.email || '—')}${a.sdt ? ' • 📞 ' + escKpi(a.sdt) : ''}</div>
          ${a.ghi_chu_duyet ? `<div class="text-[11px] text-slate-600">Ghi chú duyệt: <strong>${escKpi(a.ghi_chu_duyet)}</strong></div>` : ''}
        </div>

        <div class="lg:col-span-4 grid grid-cols-2 gap-2 text-[11px]">
          <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
            <div class="text-slate-400">Giờ vào / Giờ ra</div>
            <div class="font-bold text-slate-800">${escKpi(a.gio_checkin || '—')} → ${escKpi(a.gio_checkout || 'Chưa ra')}</div>
            <div class="text-[10px] text-slate-500">${a.so_gio_lam != null ? `Tổng: ${a.so_gio_lam} giờ` : ''} • ${escKpi(attStatusMap[a.trang_thai] || a.trang_thai || '—')}</div>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 border border-slate-100 space-y-0.5">
            <div class="text-slate-400">GPS &amp; FaceID (App)</div>
            <div class="flex flex-wrap gap-1">
              <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${faceOk ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}">${faceOk ? '✓ FaceID' : 'Chưa FaceID'}</span>
              <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${(isOffsiteIn || isOffsiteOut) ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800'}">${(isOffsiteIn || isOffsiteOut) ? '⚠ Ngoài viện' : '✓ Trong viện'}</span>
            </div>
            ${a.khoang_cach_m != null ? `<div class="text-[10px] text-slate-500">Cách BV: ${Math.round(Number(a.khoang_cach_m))}m</div>` : ''}
            ${a.ly_do_ra_ngoai ? `<div class="text-[10px] text-rose-700">Lý do: ${escKpi(a.ly_do_ra_ngoai)}</div>` : ''}
          </div>
        </div>

        <div class="lg:col-span-3 flex items-center justify-start lg:justify-center">
          ${window.renderAttPhotoStrip(a, idx, '_chiefAttFilteredRows')}
        </div>

        <div class="lg:col-span-2 flex flex-wrap items-center justify-end gap-1.5">
          ${hasAnyPhoto ? `<button type="button" onclick="window.openAttPhotoModalByKey('_chiefAttFilteredRows', ${idx})" class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold text-[11px]">Xem ảnh</button>` : ''}
          ${Number(a.MaTaiKhoan) === Number((() => { try { return JSON.parse(localStorage.getItem('medicore_user') || '{}')?.MaTaiKhoan || 0; } catch(_) { return 0; } })())
            ? `<span class="px-2.5 py-1 rounded-lg bg-sky-50 text-[#0F4C81] border border-sky-200 font-semibold text-[11px]">${appSt === 'da_duyet' ? '✓ Admin đã duyệt' : 'Chờ Admin duyệt'}</span>`
            : `${appSt !== 'da_duyet' ? `<button type="button" onclick="chiefApproveAtt(${Number(a.id)}, 'da_duyet')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs">Duyệt</button>` : ''}
               ${appSt !== 'tu_choi' ? `<button type="button" onclick="chiefApproveAtt(${Number(a.id)}, 'tu_choi')" class="px-3 py-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs">Từ chối</button>` : ''}`}
        </div>
      </div>`;
  }).join('');
}

function renderChiefLeaves() {
  const lvBox = document.getElementById('chiefLeaveBox');
  if (!lvBox) return;
  const all = _chiefDataCache?.leave_requests || [];
  const q = (document.getElementById('chief_leave_search')?.value || '').trim().toLowerCase();
  const stF = document.getElementById('chief_leave_status')?.value || 'all';

  const rows = all.filter(x => {
    if (stF !== 'all' && x.trang_thai !== stF) return false;
    if (!q) return true;
    return [x.TenNguoiGui, x.email, x.SdtNguoiGui, x.TenNguoiNhanThay, x.EmailNguoiNhanThay, x.ly_do, x.tu_ngay, x.den_ngay, x.ghi_chu_duyet].join(' ').toLowerCase().includes(q);
  });

  if (!rows.length) {
    lvBox.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Không có đơn nghỉ phép / đổi ca nào phù hợp trong khoa.</div>';
    return;
  }

  const stMap = {
    cho_duyet: ['Chờ duyệt', 'bg-amber-100 text-amber-800 border-amber-200'],
    da_duyet: ['Đã duyệt', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    tu_choi: ['Đã từ chối', 'bg-rose-100 text-rose-800 border-rose-200'],
  };

  lvBox.innerHTML = rows.map(x => {
    const [lbl, cls] = stMap[x.trang_thai] || [x.trang_thai || '—', 'bg-slate-100 text-slate-700 border-slate-200'];
    const isSwap = x.loai === 'doi_ca';
    const repName = x.TenNguoiNhanThay ? `BS. ${x.TenNguoiNhanThay}` : (x.EmailNguoiNhanThay || '');
    return `
      <div class="p-4 rounded-xl border border-slate-200 bg-white hover:border-sky-300 transition space-y-2.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="flex flex-wrap items-center gap-2">
            <strong class="text-sm text-slate-900">BS. ${escKpi(x.TenNguoiGui || x.email)}</strong>
            ${x.SdtNguoiGui ? `<span class="text-[11px] text-slate-500">📞 ${escKpi(x.SdtNguoiGui)}</span>` : ''}
            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] ${isSwap ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-sky-50 text-sky-800 border border-sky-200'}">${isSwap ? 'Đổi ca trực' : 'Xin nghỉ phép'}</span>
            <span class="font-semibold text-slate-800">${escKpi(x.tu_ngay)} → ${escKpi(x.den_ngay)} (${Number(x.so_ngay || 1)} ngày)</span>
          </div>
          <span class="px-2.5 py-0.5 rounded-full border font-bold text-[11px] ${cls}">${lbl}</span>
        </div>

        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 text-slate-700">
          <span class="text-slate-400 font-semibold">Lý do: </span>${escKpi(x.ly_do)}
        </div>

        <div class="grid sm:grid-cols-3 gap-2 text-[11px]">
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Ca trực / Bác sĩ nhận thay</span>
            <strong class="text-slate-800">${x.NgayTruc ? `${escKpi(x.NgayTruc)} • ${escKpi(x.TenCaTruc || '')}` : 'Không gắn ca trực'}${repName ? ` → ${escKpi(repName)}` : ''}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Ảnh hưởng lịch hẹn BN</span>
            <strong class="${Number(x.affected_visits_count || 0) > 0 ? 'text-amber-700' : 'text-emerald-700'}">${Number(x.affected_visits_count || 0) > 0 ? `⚠ ${x.affected_visits_count} lượt khám trong khoảng ngày này` : '✓ Không ảnh hưởng lịch hẹn'}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50/70 border border-slate-100">
            <span class="text-slate-400 block">Ghi chú phê duyệt</span>
            <strong class="text-slate-700">${escKpi(x.ghi_chu_duyet || 'Chưa có ghi chú')}</strong>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
          ${x.trang_thai === 'cho_duyet' ? `
            <button type="button" onclick="chiefApproveLeave(${Number(x.id)}, 'da_duyet')" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs">Phê duyệt đơn</button>
            <button type="button" onclick="chiefApproveLeave(${Number(x.id)}, 'tu_choi')" class="px-3.5 py-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs">Từ chối</button>
          ` : `<span class="text-[11px] font-semibold text-slate-500">Đã xử lý (${lbl})</span>`}
        </div>
      </div>`;
  }).join('');
}

function renderChiefPatients() {
  const box = document.getElementById('chiefPatientsBox');
  if (!box) return;
  const inpatients = _chiefDataCache?.dept_inpatients || [];
  const outpatients = _chiefDataCache?.dept_outpatients || [];
  const q = (document.getElementById('chief_pt_search')?.value || '').trim().toLowerCase();
  const typeF = document.getElementById('chief_pt_type')?.value || 'all';

  const items = [];
  if (typeF === 'all' || typeF === 'inpatient') {
    inpatients.forEach(ip => items.push({ _kind: 'inpatient', ...ip }));
  }
  if (typeF === 'all' || typeF === 'outpatient') {
    outpatients.forEach(op => items.push({ _kind: 'outpatient', ...op }));
  }

  const filtered = items.filter(p => {
    if (!q) return true;
    const hay = [
      p.TenBenhNhan, p.sdt, p.ma_so_kham, p.BHYT, p.tien_su_di_ung,
      p.LyDo, p.ChanDoan, p.ly_do_kham, p.ma_icd10_chinh,
      p.TenPhong, p.ten_khu, p.MaGiuong ? ('giường ' + p.MaGiuong) : '',
      p.TenBacSiPhuTrach, p.TenBacSiKham, p.TenCa
    ].join(' ').toLowerCase();
    return hay.includes(q);
  });

  if (!filtered.length) {
    box.innerHTML = '<div class="p-5 text-center rounded-xl border border-dashed border-slate-300 text-slate-400">Không tìm thấy bệnh nhân nào trong khoa phù hợp với bộ lọc.</div>';
    return;
  }

  const opStMap = {
    completed: ['Đã khám', 'bg-emerald-100 text-emerald-800'],
    examining: ['Đang khám', 'bg-sky-100 text-sky-800'],
    in_progress: ['Đang khám', 'bg-sky-100 text-sky-800'],
    checked_in: ['Đã tiếp nhận', 'bg-indigo-100 text-indigo-800'],
    waiting: ['Đang chờ khám', 'bg-indigo-100 text-indigo-800'],
    booked: ['Đã đặt lịch', 'bg-amber-100 text-amber-800'],
    confirmed: ['Đã xác nhận', 'bg-amber-100 text-amber-800'],
    vang_mat: ['Vắng mặt', 'bg-rose-100 text-rose-800'],
  };

  box.innerHTML = filtered.map(p => {
    const isIp = p._kind === 'inpatient';
    const ageStr = calcKpiAge(p.ngaysinh);
    const safeName = escKpi(p.TenBenhNhan || 'Bệnh nhân').replace(/'/g, '&#39;');
    const [opLbl, opCls] = !isIp ? (opStMap[p.TrangThai] || [p.TrangThai || '—', 'bg-slate-100 text-slate-700']) : ['', ''];

    return `
      <div class="p-4 rounded-xl border ${isIp ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200 bg-white'} hover:border-sky-300 transition space-y-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded-md font-bold text-[10px] ${isIp ? 'bg-rose-600 text-white' : 'bg-[#0F4C81] text-white'}">${isIp ? `Nội trú • Giường ${p.MaGiuong}` : `Ngoại trú • STT ${p.SoThuTu || '—'}`}</span>
              <strong class="text-sm text-slate-900">${escKpi(p.TenBenhNhan || 'Bệnh nhân')}</strong>
              <span class="text-[11px] text-slate-500">(${escKpi(p.gioitinh || '—')}${ageStr ? ' • ' + ageStr : ''})</span>
              ${p.ma_so_kham ? `<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-semibold text-[10px]">${escKpi(p.ma_so_kham)}</span>` : ''}
              ${p.tien_su_di_ung ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">⚠ Dị ứng: ${escKpi(p.tien_su_di_ung)}</span>` : ''}
            </div>
            <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3 gap-y-0.5">
              <span>📞 ${escKpi(p.sdt || '—')}</span>
              <span>${p.BHYT ? '🏥 BHYT: ' + escKpi(p.BHYT) : 'Dịch vụ'}</span>
              ${p.nhom_mau ? `<span>🩸 Nhóm máu: <strong>${escKpi(p.nhom_mau)}</strong></span>` : ''}
              <span>📍 ${isIp ? `${escKpi(p.TenPhong || '')} (${escKpi(p.ten_khu || '')}${p.tang ? ' • ' + escKpi(p.tang) : ''})` : `${escKpi(p.TenPhong || '')} • ${escKpi(p.TenCa || '')}`}</span>
            </div>
          </div>
          <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] shrink-0 ${isIp ? 'bg-rose-100 text-rose-800' : opCls}">${isIp ? `Ngày thứ ${Number(p.so_ngay_nam || 1)}` : opLbl}</span>
        </div>

        <div class="p-2.5 rounded-lg bg-white border border-slate-200/80 text-[11px] flex flex-wrap items-center justify-between gap-2">
          <div>
            <span class="text-slate-400">${isIp ? 'Chẩn đoán / Lý do nhập viện:' : 'Chẩn đoán / Lý do khám:'}</span>
            <strong class="text-slate-800">${p.ma_icd10_chinh ? `[${escKpi(p.ma_icd10_chinh)}] ` : ''}${escKpi(isIp ? (p.LyDo || 'Đang điều trị nội trú') : (p.ChanDoan || p.ly_do_kham || 'Khám chuyên khoa'))}</strong>
          </div>
          <span class="text-slate-500">BS phụ trách: <strong class="text-[#0F4C81]">BS. ${escKpi(isIp ? (p.TenBacSiPhuTrach || '—') : (p.TenBacSiKham || '—'))}</strong></span>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-1.5">
          <button type="button" onclick="openPatient360(${Number(p.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-semibold text-[11px]">Hồ sơ 360°</button>
          <button type="button" onclick="openMedicalBook(${Number(p.MaBenhNhan)})" class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-[11px]">Sổ khám</button>
          ${isIp && p.MaNhapVien ? `<button type="button" onclick="openInpatientJournalModal(${Number(p.MaNhapVien)}, '${safeName}')" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px]">Nhật ký / Y lệnh</button>` : ''}
        </div>
      </div>`;
  }).join('');
}

async function loadChiefDashboard() {
  const dateEl = document.getElementById('chiefAttDate');
  if (dateEl && !dateEl.value) dateEl.value = getTodayStr();
  const ngay = dateEl?.value || getTodayStr();
  const r = await api(`/bacsi/truong-khoa/cham-cong?ngay=${encodeURIComponent(ngay)}`);
  const notAllowed = document.getElementById('chiefNotAllowedBox');
  const mainBox = document.getElementById('chiefMainContent');
  if (!r?.success) {
    notAllowed?.classList.remove('hidden');
    mainBox?.classList.add('hidden');
    return;
  }
  notAllowed?.classList.add('hidden');
  mainBox?.classList.remove('hidden');
  const d = r.data || {};
  _chiefDataCache = d;
  window._chiefAttendanceRows = d.attendance || [];
  window._chiefDeptName = d.TenKhoa || 'Khoa';

  const badge = document.getElementById('chiefDeptNameBadge');
  if (badge) badge.textContent = d.TenKhoa || '';

  const s = d.summary || {};
  const kpiEl = document.getElementById('chiefKpiCards');
  if (kpiEl) {
    kpiEl.innerHTML = `
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
        <div class="text-slate-500 font-semibold">Nhân sự Khoa</div>
        <div class="text-xl font-extrabold text-[#0F4C81]">${s.staff_count ?? 0} <span class="text-xs font-semibold">BS</span></div>
        <div class="text-[11px] text-slate-500">Bác sĩ trực thuộc khoa</div>
      </div>
      <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-1">
        <div class="text-emerald-700 font-semibold">Chấm công (${ngay})</div>
        <div class="text-xl font-extrabold text-emerald-800">${s.att_da_duyet ?? 0} / ${s.att_total ?? 0}</div>
        <div class="text-[11px] text-emerald-700">Chờ duyệt: <strong>${s.att_cho_duyet ?? 0}</strong>${Number(s.att_offsite || 0) > 0 ? ` • Ngoài viện: <strong>${s.att_offsite}</strong>` : ''}</div>
      </div>
      <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
        <div class="text-amber-700 font-semibold">Đơn nghỉ / đổi ca</div>
        <div class="text-xl font-extrabold text-amber-800">${s.leave_cho_duyet ?? 0} <span class="text-xs font-semibold">chờ duyệt</span></div>
        <div class="text-[11px] text-amber-700">Tổng trong khoa: <strong>${s.leave_total ?? 0}</strong> đơn</div>
      </div>
      <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-1">
        <div class="text-sky-700 font-semibold">Khám ngoại trú</div>
        <div class="text-xl font-extrabold text-sky-900">${s.today_visits_done ?? 0} / ${s.today_visits_total ?? 0}</div>
        <div class="text-[11px] text-sky-700">Đã xong / Tổng lịch ngày ${ngay}</div>
      </div>
      <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-1">
        <div class="text-rose-700 font-semibold">Nội trú đang nằm</div>
        <div class="text-xl font-extrabold text-rose-800">${s.active_inpatients_count ?? 0} <span class="text-xs font-semibold">BN</span></div>
        <div class="text-[11px] text-rose-700">Đang điều trị tại phòng bệnh khoa</div>
      </div>
      <div class="p-3.5 rounded-xl bg-teal-50 border border-teal-200 space-y-1">
        <div class="text-teal-700 font-semibold">Giường bệnh Khoa</div>
        <div class="text-xl font-extrabold text-teal-900">${s.beds_free ?? 0} / ${s.beds_total ?? 0} <span class="text-xs font-semibold">trống</span></div>
        <div class="text-[11px] text-teal-700">Cần vệ sinh / bảo trì: <strong>${s.beds_maint ?? 0}</strong></div>
      </div>`;
  }

  // Update tab badges
  const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
  setTxt('chiefTabBadge-att', s.att_total ?? 0);
  setTxt('chiefTabBadge-leave', s.leave_cho_duyet ?? 0);
  setTxt('chiefTabBadge-patients', (s.active_inpatients_count ?? 0) + (s.today_visits_total ?? 0));
  setTxt('chiefTabBadge-staff', (s.staff_count ?? 0) + (s.nurse_count ?? 0));

  // Render Zone Nurses belonging to this Department
  const nursesBox = document.getElementById('chiefNursesBox');
  if (nursesBox) {
    const nrs = d.dept_nurses || [];
    nursesBox.innerHTML = !nrs.length
      ? '<div class="col-span-full p-4 text-center rounded-xl border border-dashed text-slate-400">Chưa có Y tá / Điều dưỡng nào được phân công về khu của khoa này.</div>'
      : nrs.map(n => `
        <div class="p-3.5 rounded-xl border border-teal-200 bg-teal-50/40 space-y-2">
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="font-bold text-slate-900">👩‍⚕️ ĐD. ${escKpi(n.HoTen)}</div>
              <div class="text-[11px] text-slate-500">📧 ${escKpi(n.email || '—')} • 📞 ${escKpi(n.sdt || '—')}</div>
              <div class="text-[11px] text-teal-800 font-semibold mt-0.5">🏥 ${escKpi(n.ten_khu || 'Khu điều trị')}${n.tang ? ' (' + escKpi(n.tang) + ')' : ''}</div>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-teal-600 text-white font-bold text-[10px] shrink-0">Y tá Khu</span>
          </div>
          <div class="flex items-center justify-between text-[11px] bg-white p-2 rounded-lg border border-teal-100">
            <span>Trực tháng này: <strong class="text-teal-700">${Number(n.shifts_month_count || 0)} ca</strong></span>
            <span>${n.att_checkin ? '✓ Vào ' + escKpi(n.att_checkin) : 'Chưa chấm công'}</span>
          </div>
        </div>`).join('');
  }

  renderChiefAttendance();
  renderChiefLeaves();
  renderChiefPatients();

  // Render Staff & Workload
  const staffBox = document.getElementById('chiefStaffBox');
  if (staffBox) {
    const stf = d.staff || [];
    staffBox.innerHTML = stf.map(st => {
      const safeDoc = escKpi(st.HoTen || '').replace(/'/g, '&#39;');
      const attBadge = st.att_checkin
        ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Vào ${escKpi(st.att_checkin)}${st.att_checkout ? ' • Ra ' + escKpi(st.att_checkout) : ''}</span>`
        : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold text-[10px]">Chưa chấm công ngày này</span>';
      return `
        <div class="p-4 rounded-xl border ${st.la_truong_khoa ? 'bg-sky-50/60 border-sky-200' : 'bg-white border-slate-200'} space-y-2.5">
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="font-bold text-sm text-slate-900">${st.BangCap ? escKpi(st.BangCap) + ' ' : ''}${escKpi(st.HoTen)}</div>
              <div class="text-[11px] text-slate-500">📧 ${escKpi(st.email || '—')}${st.sdt ? ' • 📞 ' + escKpi(st.sdt) : ''}</div>
              <div class="text-[11px] text-slate-600 mt-0.5">${escKpi(st.ChuyenKhoa || '')}${st.KinhNghiem ? ` • Kinh nghiệm: ${escKpi(st.KinhNghiem)}` : ''}</div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 ${st.la_truong_khoa ? 'bg-[#0F4C81] text-white' : 'bg-slate-100 text-slate-700'}">${st.la_truong_khoa ? '★ Trưởng khoa' : 'Bác sĩ khoa'}</span>
          </div>

          <div class="flex flex-wrap items-center gap-1.5">${attBadge}</div>

          <div class="grid grid-cols-2 gap-2 text-[11px]">
            <div class="p-2 rounded-lg bg-white border border-slate-200">
              <div class="text-slate-400">Khám ngoại trú (${ngay})</div>
              <div class="font-bold text-[#0F4C81]">${st.visits_today_done ?? 0} / ${st.visits_today_total ?? 0} ca</div>
            </div>
            <div class="p-2 rounded-lg bg-white border border-slate-200">
              <div class="text-slate-400">Nội trú phụ trách</div>
              <div class="font-bold text-rose-700">${st.active_inpatients_count ?? 0} bệnh nhân</div>
            </div>
          </div>

          <div class="flex flex-wrap justify-end gap-1.5">
            <button type="button" onclick="openDoctorKpiFromChief(${Number(st.MaBacSi)})" class="px-3 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-semibold text-[11px]">Xem KPI &amp; Đánh giá BS</button>
            <button type="button" onclick="viewDoctorPatientsInChief('${safeDoc}')" class="px-3 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold text-[11px]">Xem bệnh nhân của BS</button>
            <button type="button" onclick="switchChiefTab('duty')" class="px-3 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-semibold text-[11px]">Xếp Lịch trực 24/7</button>
          </div>
        </div>`;
    }).join('');
  }
}

async function chiefApproveAtt(id, status) {
  let ghiChu = status === 'da_duyet' ? 'Trưởng khoa duyệt' : '';
  if (status === 'tu_choi') {
    const note = prompt('Nhập lý do từ chối chấm công (tùy chọn):', 'Sai vị trí / thiếu giờ ra');
    if (note === null) return;
    ghiChu = note;
  }
  const r = await api(`/bacsi/truong-khoa/cham-cong/${id}/duyet`, 'POST', { trang_thai_duyet: status, ghi_chu_duyet: ghiChu });
  toast(r?.message || 'Đã cập nhật', !!r?.success);
  if (r?.success) loadChiefDashboard();
}

async function chiefApproveAllToday() {
  const ngay = document.getElementById('chiefAttDate')?.value || getTodayStr();
  const r = await api('/bacsi/truong-khoa/cham-cong/duyet-tat-ca', 'POST', { ngay });
  toast(r?.message || 'Đã duyệt tất cả', !!r?.success);
  if (r?.success) loadChiefDashboard();
}

async function chiefApproveLeave(id, status) {
  let ghiChu = status === 'da_duyet' ? 'Trưởng khoa phê duyệt' : '';
  if (status === 'tu_choi') {
    const note = prompt('Nhập lý do từ chối đơn (tùy chọn):', 'Khoa đang thiếu nhân lực trực');
    if (note === null) return;
    ghiChu = note;
  }
  const r = await api(`/bacsi/truong-khoa/nghi-phep/${id}/duyet`, 'POST', { trang_thai: status, ghi_chu_duyet: ghiChu });
  toast(r?.message || 'Đã xử lý đơn', !!r?.success);
  if (r?.success) loadChiefDashboard();
}

function exportChiefAttendanceCsv() {
  const rows = window._chiefAttendanceRows || [];
  if (rows.length === 0) return toast('Chưa có dữ liệu chấm công để xuất CSV', false);
  const ngay = document.getElementById('chiefAttDate')?.value || getTodayStr();
  const headers = ['HoTen', 'Email', 'VaiTro', 'Ngay', 'GioVao', 'GioRa', 'TrangThai', 'TrangThaiDuyet'];
  const csvLines = [headers.join(',')].concat(rows.map(r => [
    `"${(r.HoTen || '').replace(/"/g, '""')}"`,
    `"${(r.email || '').replace(/"/g, '""')}"`,
    `"${r.VaiTro || ''}"`,
    `"${r.ngay || ngay}"`,
    `"${r.gio_checkin || ''}"`,
    `"${r.gio_checkout || ''}"`,
    `"${r.trang_thai || ''}"`,
    `"${r.trang_thai_duyet || 'cho_duyet'}"`,
  ].join(',')));
  const blob = new Blob(['\uFEFF' + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `ChamCong_${(window._chiefDeptName || 'Khoa').replace(/\s+/g, '_')}_${ngay}.csv`;
  a.click();
}
</script>
@endsection
