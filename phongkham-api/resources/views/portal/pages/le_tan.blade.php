@extends('portal.layout')
@section('title', 'Lễ tân - Bệnh viện MediCore')
@section('role_label', 'Lễ tân & Tiếp nhận')
@section('page_title', 'Trang Lễ tân: Tiếp nhận · Điều phối STT · Nhập viện · Cấp cứu')

@section('content')
<section id="sec-dashboard" class="role-panel space-y-6">
  <div class="bg-gradient-to-r from-[#0F4C81] to-[#2563EB] rounded-2xl p-5 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="text-xs uppercase tracking-wider text-white/75 font-semibold">Dashboard Lễ tân</div>
      <h2 class="text-xl font-extrabold mt-0.5">Tổng quan Tiếp nhận &amp; Điều phối STT hôm nay</h2>
      <p class="text-xs text-white/85 mt-1">Theo dõi bệnh nhân đã cấp STT trực tiếp, số giường trống và điều phối phòng khám qua menu bên trái.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button onclick="openLobbyTvMode()" class="px-4 py-2 rounded-xl bg-amber-400 text-slate-900 text-xs font-extrabold hover:bg-amber-300 shadow-sm">Mở Màn hình TV Sảnh chờ</button>
      <button onclick="navRoleSection('sec-lt-checkin')" class="px-4 py-2 rounded-xl bg-white text-[#0F4C81] text-xs font-bold hover:bg-slate-100">Mở Tiếp nhận &amp; STT</button>
    </div>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Lịch khám hôm nay</div><div id="lt_kpi_total" class="text-2xl font-extrabold text-[#0F4C81] mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Chờ khám (Đã cấp STT)</div><div id="lt_kpi_wait" class="text-2xl font-extrabold text-amber-600 mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Đã tiếp nhận / Khám</div><div id="lt_kpi_ci" class="text-2xl font-extrabold text-teal-600 mt-1">0</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Giường trống nội trú</div><div id="lt_kpi_bed" class="text-2xl font-extrabold text-sky-700 mt-1">0</div></div>
  </div>
</section>

<div id="sec-lt-checkin" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 mb-6">
  <div class="mb-4 pb-4 border-b border-slate-100">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-bold text-base text-[#0F4C81]">Tra cứu &amp; Xác nhận đến khám (Bệnh nhân đặt trên App / Tại quầy)</h2>
        <p class="text-xs text-slate-500">Tìm lịch đặt bằng SĐT, CCCD hoặc #Mã lịch khám (bệnh nhân đặt online đã được cấp sẵn STT &amp; giờ dự kiến).</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <input id="qr_input" placeholder="Nhập SĐT, CCCD hoặc #Mã lịch khám..." class="px-3 py-2 rounded-xl border text-xs w-64" onkeydown="if(event.key==='Enter') lookupCheckInPortal()">
        <button onclick="lookupCheckInPortal()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white text-xs font-bold hover:bg-blue-900">Tìm lịch đặt</button>
      </div>
    </div>
    <div id="checkinLookupBox" class="hidden mt-3 p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 text-xs"></div>
  </div>

  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <div>
      <h2 class="font-bold text-base text-slate-800">1. Danh sách ca khám &amp; Điều phối STT theo Phòng / Ca</h2>
      <p class="text-[11px] text-slate-500">Hiển thị rõ từng Phòng · Ca khám, đang khám tới STT bao nhiêu, vị trí chờ của từng bệnh nhân và trạng thái tiếp nhận.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
      <input id="lt_date" type="date" onchange="init()" class="px-2.5 py-1.5 rounded-xl border bg-white" title="Chọn ngày khám">
      <input id="lt_search" oninput="renderTodayTable()" placeholder="Tìm tên, SĐT, CCCD, BHYT, Mã Sổ, BS..." class="px-3 py-1.5 rounded-xl border w-52">
      <select id="lt_shift" onchange="renderTodayTable()" class="px-2.5 py-1.5 rounded-xl border bg-white">
        <option value="">Tất cả ca khám</option>
      </select>
      <select id="lt_doctor" onchange="renderTodayTable()" class="px-2.5 py-1.5 rounded-xl border bg-white">
        <option value="">Tất cả phòng / BS</option>
      </select>
      <select id="lt_filter" onchange="renderTodayTable()" class="px-2.5 py-1.5 rounded-xl border bg-white">
        <option value="all">Tất cả trạng thái</option>
        <option value="wait">Đã cấp STT • Chờ khám</option>
        <option value="ci">Đã tiếp nhận • Chờ khám</option>
        <option value="examining">Đang khám / Chờ CLS</option>
        <option value="completed">Hoàn thành</option>
        <option value="priority">Đối tượng ưu tiên</option>
        <option value="vang_mat">Vắng mặt</option>
      </select>
      <button onclick="exportLtAppointmentsCsv()" class="px-3 py-1.5 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-800 font-bold hover:bg-emerald-100 whitespace-nowrap" title="Xuất danh sách tiếp nhận ra file Excel (CSV)">Xuất Excel (CSV)</button>
    </div>
  </div>
  <div id="ltSummaryBar" class="grid grid-cols-3 md:grid-cols-6 gap-2 mb-3 text-xs"></div>
  <div id="ltRoomQueueStrip" class="grid md:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4 text-xs"></div>
  <div id="todayBox" class="w-full text-xs space-y-4">Đang tải...</div>

  <div class="mt-8 pt-6 border-t-2 border-slate-200 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h3 class="font-bold text-base text-[#0F4C81]">1c. Tra cứu &amp; Duyệt thẻ BHYT / Chuyển tuyến (Chuẩn BHXH)</h3>
        <p class="text-xs text-slate-500 mt-0.5">
          <strong>Mục đích:</strong> Xác thực quyền lợi BHYT (đối tượng, hạn thẻ, mức hưởng 80%/95%/100%, đúng/trái tuyến hoặc giấy chuyển tuyến) để <strong>đồng bộ sang Thu ngân áp giảm trừ BHYT</strong> và <strong>xuất XML quyết toán BHXH</strong> không bị xuất toán.
        </p>
      </div>
      <div class="flex flex-wrap gap-2 text-xs">
        <button onclick="openBhytDeskModal()" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">+ Tiếp nhận BHYT hộ BN</button>
        <button onclick="loadBhytDocs()" class="px-3 py-2 rounded-xl border font-semibold hover:bg-slate-50">Làm mới danh sách</button>
      </div>
    </div>

    <!-- Quy trình 3 bước BHYT -->
    <div class="grid md:grid-cols-3 gap-2 text-[11.5px]">
      <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200"><strong class="text-sky-900">Bước 1 · Tra cứu thẻ 15 ký tự:</strong> Kiểm tra mã đối tượng, quyền lợi, tỉnh cấp, hạn thẻ &amp; tuyến KCB.</div>
      <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200"><strong class="text-amber-900">Bước 2 · Đối chiếu &amp; Duyệt:</strong> Kiểm tra ảnh thẻ / giấy chuyển tuyến từ App BN → Duyệt đồng bộ bảng <code>bhyt</code> hoặc Từ chối kèm lý do.</div>
      <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200"><strong class="text-emerald-900">Bước 3 · Đồng bộ Thu ngân:</strong> Hồ sơ đã duyệt tự hiển thị ở quầy Check-in &amp; Thu ngân để áp giảm trừ viện phí.</div>
    </div>

    <!-- Khối A: Tra cứu thẻ BHYT chuẩn BHXH -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5 text-xs">
      <div class="font-bold text-slate-800">A. Tra cứu &amp; Xác thực thẻ BHYT (15 ký tự hoặc chuỗi QR thẻ)</div>
      <div class="grid md:grid-cols-6 gap-2">
        <input id="bhyt_check_code" placeholder="Số thẻ BHYT (VD: DN4792026000001)" class="md:col-span-2 px-3 py-2 rounded-xl border bg-white" onkeydown="if(event.key==='Enter') checkBhytCardPortal()">
        <input id="bhyt_noi_dk" placeholder="Nơi ĐKKCB ban đầu (tùy chọn)" class="px-3 py-2 rounded-xl border bg-white">
        <input id="bhyt_tu_ngay" type="date" title="Ngày bắt đầu hiệu lực" class="px-2.5 py-2 rounded-xl border bg-white">
        <input id="bhyt_den_ngay" type="date" title="Ngày hết hạn thẻ" class="px-2.5 py-2 rounded-xl border bg-white">
        <select id="bhyt_tuyen" class="px-2.5 py-2 rounded-xl border bg-white">
          <option value="dung_tuyen">Đúng tuyến / Chuyển tuyến (100%)</option>
          <option value="thong_tuyen_huyen">Thông tuyến huyện (100%)</option>
          <option value="trai_tuyen_huyen">Trái tuyến huyện (70%)</option>
          <option value="trai_tuyen_tinh">Trái tuyến tỉnh (60%)</option>
          <option value="trai_tuyen_tw">Trái tuyến TW (40%)</option>
        </select>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-[11px] text-slate-500">Gợi ý thử nhanh: <button type="button" onclick="document.getElementById('bhyt_check_code').value='DN4792026000001';checkBhytCardPortal()" class="underline text-sky-700">DN479 (80%)</button> · <button type="button" onclick="document.getElementById('bhyt_check_code').value='HT3792026000002';checkBhytCardPortal()" class="underline text-sky-700">HT379 (95%)</button> · <button type="button" onclick="document.getElementById('bhyt_check_code').value='TE1792026000003';checkBhytCardPortal()" class="underline text-sky-700">TE179 (100%)</button></span>
        <button onclick="checkBhytCardPortal()" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold">Kiểm tra &amp; Giải mã thẻ</button>
      </div>
      <div id="bhytCheckResult" class="text-xs"></div>
    </div>

    <!-- Khối B: Danh sách hồ sơ BHYT & Giấy chuyển tuyến -->
    <div class="space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="font-bold text-slate-800" id="bhytDocsTitle">B. Hồ sơ BHYT &amp; Giấy chuyển tuyến từ App / Quầy</div>
        <div class="flex flex-wrap gap-2">
          <input id="bhyt_doc_search" oninput="renderBhytDocsTable()" placeholder="Tìm tên BN, SĐT, CCCD, số thẻ..." class="px-3 py-1.5 rounded-xl border w-52">
          <select id="bhyt_doc_status" onchange="renderBhytDocsTable()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="all">Tất cả trạng thái</option>
            <option value="cho_duyet">Chờ duyệt</option>
            <option value="da_duyet">Đã duyệt</option>
            <option value="tu_choi">Từ chối</option>
          </select>
          <select id="bhyt_doc_type" onchange="renderBhytDocsTable()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="all">Tất cả loại giấy tờ</option>
            <option value="the_bhyt">Thẻ BHYT</option>
            <option value="giay_chuyen_tuyen">Giấy chuyển tuyến</option>
            <option value="cccd">CCCD đối chiếu</option>
          </select>
        </div>
      </div>
      <div id="bhytDocsBox" class="w-full text-xs overflow-x-auto">Đang tải hồ sơ BHYT...</div>
    </div>
  </div>
</div>

<div id="sec-lt-walkin" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 mb-6 text-sm space-y-4">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
    <div>
      <h2 class="font-bold text-base text-[#0F4C81]">1b. Tiếp nhận &amp; Đặt lịch tại quầy (Quy trình 4 bước chuẩn Bệnh viện)</h2>
      <p class="text-xs text-slate-500">Đồng bộ trực tiếp với CSDL: Hồ sơ &amp; Sổ khám bệnh → Triệu chứng &amp; Khoa/Dịch vụ → Chọn Phòng/Bác sĩ còn chỗ → Cấp STT &amp; In phiếu chỉ đường.</p>
    </div>
    <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
      <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#0F4C81] border border-blue-200">1. BN &amp; Sổ khám</span>
      <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#0F4C81] border border-blue-200">2. Triệu chứng · Khoa · Dịch vụ</span>
      <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#0F4C81] border border-blue-200">3. Phòng khám · Bác sĩ</span>
      <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">4. STT &amp; In lộ trình</span>
    </div>
  </div>

  <!-- BƯỚC 1: BỆNH NHÂN & SỔ KHÁM BỆNH -->
  <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="font-bold text-slate-800">BƯỚC 1: TIẾP NHẬN BỆNH NHÂN &amp; KIỂM TRA / CẤP SỔ KHÁM BỆNH</div>
      <div class="flex gap-1.5">
        <button onclick="provisionAppAccountPortal()" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">Cấp TK App</button>
        <button onclick="editIdentityPortal()" class="px-2.5 py-1.5 rounded-lg border bg-white font-semibold hover:bg-slate-100">Sửa CCCD</button>
      </div>
    </div>
    <div class="grid md:grid-cols-4 gap-2">
      <input id="wk_search" placeholder="Tìm SĐT, CCCD, Họ tên, Mã BN, Mã Sổ..." class="md:col-span-2 px-3 py-2 rounded-xl border bg-white" onkeydown="if(event.key==='Enter') searchWalkinPatient()">
      <button onclick="searchWalkinPatient()" class="px-3 py-2 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">Tìm bệnh nhân</button>
      <select id="wk_patient" onchange="onSelectWalkinPatient()" class="px-3 py-2 rounded-xl border bg-white"><option value="">-- Chọn bệnh nhân --</option></select>
    </div>

    <!-- Thẻ hồ sơ bệnh nhân & Sổ khám bệnh (hiện khi chọn BN) -->
    <div id="wk_book_box" class="hidden p-3 rounded-xl bg-white border border-slate-200 space-y-2.5"></div>

    <!-- Tạo hồ sơ BN mới đầy đủ trường -->
    <details class="rounded-xl bg-white border border-slate-200 p-3">
      <summary class="cursor-pointer font-bold text-teal-700 select-none">+ Bệnh nhân mới chưa có hồ sơ? Mở form tạo hồ sơ đầy đủ</summary>
      <div class="mt-3 space-y-2">
        <div class="flex gap-2">
          <input id="new_cccd_qr" placeholder="Dán chuỗi QR CCCD gắn chip (079...|...|Họ Tên|DDMMYYYY|Nam|Địa chỉ|...)" class="flex-1 px-2.5 py-1.5 rounded-lg border bg-slate-50">
          <button type="button" onclick="parseNewPatientCccdQr()" class="px-3 py-1.5 rounded-lg border border-teal-300 text-teal-700 font-semibold hover:bg-teal-50">Tách QR CCCD</button>
        </div>
        <div class="grid md:grid-cols-4 gap-2">
          <input id="new_ho" placeholder="Họ *" class="px-2.5 py-2 rounded-xl border bg-white">
          <input id="new_ten" placeholder="Tên *" class="px-2.5 py-2 rounded-xl border bg-white">
          <input id="new_sdt" placeholder="Số điện thoại *" class="px-2.5 py-2 rounded-xl border bg-white">
          <input id="new_cccd" placeholder="Số CCCD (12 số)" class="px-2.5 py-2 rounded-xl border bg-white">
          <input id="new_ngaysinh" type="date" title="Ngày sinh" class="px-2.5 py-2 rounded-xl border bg-white">
          <select id="new_gioitinh" class="px-2.5 py-2 rounded-xl border bg-white">
            <option value="Nam">Giới tính: Nam</option>
            <option value="Nữ">Giới tính: Nữ</option>
            <option value="Khác">Giới tính: Khác</option>
          </select>
          <input id="new_bhyt" placeholder="Số thẻ BHYT (15 ký tự nếu có)" class="px-2.5 py-2 rounded-xl border bg-white">
          <input id="new_diachi" placeholder="Địa chỉ thường trú" class="px-2.5 py-2 rounded-xl border bg-white">
        </div>
        <div class="flex justify-end">
          <button onclick="createWalkinPatient()" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">+ Tạo hồ sơ bệnh nhân mới</button>
        </div>
      </div>
    </details>
  </div>

  <!-- BƯỚC 2: TRIỆU CHỨNG, HÌNH THỨC KHÁM, CHỌN KHOA & DỊCH VỤ -->
  <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
    <div class="font-bold text-slate-800">BƯỚC 2: TRIỆU CHỨNG BỆNH NHÂN, CHỌN HÌNH THỨC KHÁM, KHOA &amp; DỊCH VỤ</div>

    <!-- 2a. Triệu chứng + gợi ý khoa 1 chạm -->
    <div>
      <label class="block font-semibold text-slate-700 mb-1">1. Bệnh nhân tới với triệu chứng / lý do gì? <span class="text-red-600">*</span></label>
      <div class="flex flex-wrap gap-1.5 mb-2 text-[11px]">
        <button type="button" onclick="pickSymptom('Khám sức khỏe tổng quát định kỳ', 'Khoa Khám bệnh')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Khám tổng quát → Khám bệnh</button>
        <button type="button" onclick="pickSymptom('Sốt, ho, đau họng, mệt mỏi', 'Khoa Nội tổng quát')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Sốt / Ho / Mệt → Nội tổng quát</button>
        <button type="button" onclick="pickSymptom('Đau tức ngực, hồi hộp, tăng huyết áp', 'Khoa Tim mạch')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Đau ngực / Huyết áp → Tim mạch</button>
        <button type="button" onclick="pickSymptom('Trẻ em sốt, ho, phát ban nhẹ', 'Khoa Nhi')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Trẻ sốt / Ho → Khoa Nhi</button>
        <button type="button" onclick="pickSymptom('Đau dạ dày, ợ chua, rối loạn tiêu hóa', 'Khoa Tiêu hóa - Gan mật')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Đau dạ dày → Tiêu hóa</button>
        <button type="button" onclick="pickSymptom('Viêm họng, nghẹt mũi, ù tai', 'Khoa Tai Mũi Họng')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Nghẹt mũi / Ù tai → Tai Mũi Họng</button>
        <button type="button" onclick="pickSymptom('Đau đầu, chóng mặt, mất ngủ kéo dài', 'Khoa Thần kinh')" class="px-2.5 py-1 rounded-lg bg-white border hover:bg-blue-50 hover:border-blue-300">Đau đầu / Mất ngủ → Thần kinh</button>
      </div>
      <textarea id="wk_reason" rows="2" oninput="renderWalkinSummary()" placeholder="Mô tả triệu chứng chính / lý do đến khám (VD: Sốt 38.5°C, ho khan 2 ngày, đau rát họng...)" class="w-full px-3 py-2 rounded-xl border bg-white"></textarea>
    </div>

    <!-- 2b. Hình thức khám & Dịch vụ -->
    <div class="grid md:grid-cols-2 gap-3">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">2. Hình thức khám</label>
        <select id="wk_hinh_thuc" onchange="renderWalkinSummary()" class="w-full px-3 py-2 rounded-xl border bg-white">
          <option value="dich_vu">Khám Dịch vụ (Thu phí trực tiếp)</option>
          <option value="bhyt">Khám BHYT (Áp dụng thẻ BHYT đã đối chiếu)</option>
          <option value="theo_yeu_cau">Khám Theo yêu cầu / Chuyên gia</option>
        </select>
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">3. Chọn dịch vụ khám (Đồng bộ bảng giá DB)</label>
        <select id="wk_service" onchange="renderWalkinSummary()" class="w-full px-3 py-2 rounded-xl border bg-white">
          <option value="">-- Khám lâm sàng tiêu chuẩn --</option>
        </select>
      </div>
    </div>

    <!-- 2c. Chọn Khoa khám dạng chip trực quan -->
    <div>
      <div class="flex items-center justify-between mb-1">
        <label class="font-semibold text-slate-700">4. Chọn Chuyên khoa khám (lọc phòng trống bên dưới)</label>
        <select id="wk_specialty" onchange="onSelectWalkinSpecialty(this.value)" class="px-2.5 py-1 rounded-lg border bg-white text-[11px]">
          <option value="">-- Tất cả chuyên khoa --</option>
        </select>
      </div>
      <div id="wk_specialty_chips" class="flex flex-wrap gap-1.5"></div>
    </div>
  </div>

  <!-- BƯỚC 3: CHỈ ĐỊNH PHÒNG KHÁM, BÁC SĨ, CA KHÁM & XÁC NHẬN -->
  <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-bold text-slate-800">BƯỚC 3: CHỌN PHÒNG KHÁM, BÁC SĨ, CA KHÁM &amp; XÁC NHẬN</div>
        <div class="text-[11px] text-slate-500">Chỉ dùng cho khách vãng lai chưa đặt lịch. Khách đã đặt trên App giữ nguyên bác sĩ đã chọn ở mục Check-in.</div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <input id="wk_date" type="date" onchange="loadWalkinSchedules()" class="px-2.5 py-1.5 rounded-xl border bg-white">
        <select id="wk_shift_filter" onchange="filterWalkinSchedules()" class="px-2.5 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả ca</option>
          <option value="Ca Sáng">Ca Sáng</option>
          <option value="Ca Chiều">Ca Chiều</option>
          <option value="Ca Tối">Ca Tối</option>
        </select>
      </div>
    </div>

    <!-- Lưới thẻ chọn Phòng khám & Bác sĩ -->
    <input type="hidden" id="wk_schedule">
    <div id="wk_room_grid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-2 max-h-64 overflow-y-auto pr-1"></div>

    <!-- Tùy chọn Ưu tiên & Check-in -->
    <div class="grid md:grid-cols-2 gap-2 pt-1">
      <select id="wk_priority" onchange="renderWalkinSummary()" class="px-3 py-2 rounded-xl border bg-white">
        <option value="">Đối tượng thường</option>
        <option value="Người cao tuổi">Ưu tiên: Người cao tuổi (>= 80 tuổi)</option>
        <option value="Phụ nữ mang thai">Ưu tiên: Phụ nữ mang thai</option>
        <option value="Trẻ em (< 6 tuổi)">Ưu tiên: Trẻ em (&lt; 6 tuổi)</option>
        <option value="Người khuyết tật">Ưu tiên: Người khuyết tật</option>
        <option value="Thương binh / Chính sách">Ưu tiên: Thương binh / Chính sách</option>
      </select>
      <label class="flex items-center gap-2 px-3 py-2 rounded-xl bg-white border cursor-pointer">
        <input id="wk_auto_checkin" type="checkbox" checked onchange="renderWalkinSummary()">
        <span class="font-semibold text-slate-700">Xác nhận bệnh nhân đã có mặt tại quầy (Check-in ngay)</span>
      </label>
    </div>

    <!-- Tóm tắt phiếu tiếp nhận trước khi xác nhận -->
    <div id="wk_summary_box" class="p-3 rounded-xl bg-blue-50/80 border border-blue-200 text-slate-800"></div>

    <div class="flex justify-end gap-2">
      <button type="button" onclick="resetWalkinForm()" class="px-4 py-2.5 rounded-xl border bg-white font-semibold hover:bg-slate-100">Làm mới form</button>
      <button onclick="bookWalkIn()" class="px-6 py-2.5 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">
        Xác nhận đặt lịch &amp; Tạo phiếu chỉ đường
      </button>
    </div>
  </div>

  <!-- BƯỚC 4: KẾT QUẢ & LỘ TRÌNH HƯỚNG DẪN + NÚT IN -->
  <div id="walkinResult" class="hidden p-4 rounded-xl bg-emerald-50 border-2 border-emerald-300 text-xs"></div>
</div>

  <div id="sec-lt-admit" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5 text-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <div>
        <h2 class="font-bold text-base text-[#0F4C81]">2. Nhập viện &amp; Phân giường nội trú (Hỗ trợ Nhập viện Đột xuất / Cấp cứu)</h2>
        <p class="text-xs text-slate-500">Tiếp nhận nhập viện ngay cho cả bệnh nhân đột xuất (không cần lịch khám trước) hoặc bệnh nhân từ phòng khám ngoại trú, đồng bộ trực tiếp bảng giường, Sổ khám &amp; Thu ngân tạm ứng.</p>
      </div>
      <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
        <span class="px-2.5 py-1 rounded-full bg-red-50 text-red-700 border border-red-200">1. BN &amp; Liên hệ khẩn</span>
        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#0F4C81] border border-blue-200">2. Nguồn · ICD-10 · Tạm ứng</span>
        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">3. Chọn Phòng/Giường &amp; In phiếu</span>
      </div>
    </div>

    <!-- KPI giường nội trú -->
    <div id="nvStatsBar" class="grid grid-cols-2 md:grid-cols-4 gap-2.5 text-xs"></div>

    <!-- BƯỚC 1: CHỌN BỆNH NHÂN (ĐỘT XUẤT HOẶC TỪ CA KHÁM) -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-slate-800">BƯỚC 1: CHỌN BỆNH NHÂN NHẬP VIỆN &amp; NGƯỜI NHÀ LIÊN HỆ KHẨN</div>
        <div class="flex gap-1.5">
          <button type="button" id="nvModeDirectBtn" onclick="setAdmitMode('direct')" class="px-3 py-1.5 rounded-lg bg-red-600 text-white font-bold">Nhập viện Đột xuất (Không cần LK)</button>
          <button type="button" id="nvModeVisitBtn" onclick="setAdmitMode('visit')" class="px-3 py-1.5 rounded-lg bg-white border font-semibold text-slate-700">Từ ca khám hôm nay</button>
        </div>
      </div>

      <!-- Chế độ 1: Nhập viện đột xuất theo bệnh nhân -->
      <div id="nvDirectBox" class="space-y-2">
        <div class="grid md:grid-cols-4 gap-2">
          <input id="nv_bn_search" placeholder="Tìm BN theo SĐT / CCCD / Tên / Mã BN..." class="md:col-span-2 px-3 py-2 rounded-xl border bg-white" onkeydown="if(event.key==='Enter') searchAdmitPatient()">
          <button type="button" onclick="searchAdmitPatient()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-bold">Tìm bệnh nhân</button>
          <select id="nv_bn_select" onchange="onSelectAdmitPatient()" class="px-3 py-2 rounded-xl border bg-white"><option value="">-- Chọn bệnh nhân --</option></select>
        </div>
        <div id="nvPatientCard" class="hidden p-2.5 rounded-xl bg-white border border-slate-200"></div>
      </div>

      <!-- Chế độ 2: Nhập viện từ ca khám hôm nay -->
      <div id="nvVisitBox" class="hidden space-y-2">
        <div class="grid md:grid-cols-3 gap-2">
          <select id="nv_lk_select" onchange="onSelectAdmitVisit()" class="md:col-span-2 px-3 py-2 rounded-xl border bg-white"><option value="">-- Chọn ca khám hôm nay --</option></select>
          <input id="nv_lk" type="number" oninput="renderAdmitSummary()" placeholder="Hoặc nhập Mã Lịch khám..." class="px-3 py-2 rounded-xl border bg-white">
        </div>
      </div>

      <div class="grid md:grid-cols-2 gap-2 pt-1">
        <input id="nv_contact_name" placeholder="Họ tên người nhà liên hệ khẩn cấp (nếu có)" class="px-3 py-2 rounded-xl border bg-white">
        <input id="nv_contact_phone" placeholder="SĐT người nhà liên hệ khẩn cấp" class="px-3 py-2 rounded-xl border bg-white">
      </div>
    </div>

    <!-- BƯỚC 2: NGUỒN NHẬP VIỆN, CHẨN ĐOÁN SƠ BỘ, LÝ DO & TẠM ỨNG -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
      <div class="font-bold text-slate-800">BƯỚC 2: THÔNG TIN CHUYÊN MÔN &amp; TẠM ỨNG VIỆN PHÍ</div>
      <div class="grid md:grid-cols-3 gap-2">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Nguồn nhập viện *</label>
          <select id="nv_source" onchange="renderAdmitSummary()" class="w-full px-3 py-2 rounded-xl border bg-white">
            <option value="cap_cuu">Đột xuất / Cấp cứu (Nhập viện ngay)</option>
            <option value="ngoai_tru">Từ phòng khám ngoại trú</option>
            <option value="chuyen_vien">Chuyển viện từ tuyến dưới</option>
            <option value="ke_hoach">Nhập viện điều trị theo kế hoạch</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Chẩn đoán sơ bộ (Mã ICD-10)</label>
          <input id="nv_icd" list="nv_icd_list" oninput="renderAdmitSummary()" placeholder="VD: J18.9, I10, A97..." class="w-full px-3 py-2 rounded-xl border bg-white">
          <datalist id="nv_icd_list">
            <option value="J18.9">J18.9 - Viêm phổi</option>
            <option value="I10">I10 - Tăng huyết áp cấp cứu</option>
            <option value="A97">A97 - Sốt xuất huyết Dengue</option>
            <option value="K35">K35 - Viêm ruột thừa cấp</option>
            <option value="E11">E11 - Đái tháo đường biến chứng</option>
            <option value="K29.7">K29.7 - Viêm loét dạ dày cấp</option>
            <option value="N39.0">N39.0 - Nhiễm khuẩn tiết niệu</option>
          </datalist>
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Tạm ứng ban đầu gửi Thu ngân (VNĐ)</label>
          <input id="nv_advance" type="number" min="0" step="100000" value="0" oninput="renderAdmitSummary()" class="w-full px-3 py-2 rounded-xl border bg-white" placeholder="Nhập số tiền tạm ứng...">
          <div class="flex flex-wrap gap-1 mt-1 text-[10.5px]">
            <button type="button" onclick="document.getElementById('nv_advance').value=0;renderAdmitSummary()" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 font-semibold">0đ</button>
            <button type="button" onclick="document.getElementById('nv_advance').value=500000;renderAdmitSummary()" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 font-semibold">500k</button>
            <button type="button" onclick="document.getElementById('nv_advance').value=3000000;renderAdmitSummary()" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 font-semibold">3tr</button>
            <button type="button" onclick="document.getElementById('nv_advance').value=5000000;renderAdmitSummary()" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 font-semibold">5tr</button>
            <button type="button" onclick="document.getElementById('nv_advance').value=10000000;renderAdmitSummary()" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 font-semibold">10tr</button>
          </div>
        </div>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Lý do nhập viện / Tình trạng lúc vào viện *</label>
        <div class="flex flex-wrap gap-1.5 mb-1.5 text-[11px]">
          <button type="button" onclick="setAdmitReason('Sốt cao kéo dài, nghi sốt xuất huyết, cần theo dõi nội trú', 'A97')" class="px-2 py-1 rounded-lg bg-white border hover:bg-blue-50">Sốt cao / Sốt xuất huyết</button>
          <button type="button" onclick="setAdmitReason('Khó thở, đau tức ngực, cần theo dõi sát tại khoa', 'J18.9')" class="px-2 py-1 rounded-lg bg-white border hover:bg-blue-50">Khó thở / Viêm phổi</button>
          <button type="button" onclick="setAdmitReason('Tăng huyết áp kịch phát, đau đầu dữ dội, nhập viện theo dõi', 'I10')" class="px-2 py-1 rounded-lg bg-white border hover:bg-blue-50">Tăng huyết áp kịch phát</button>
          <button type="button" onclick="setAdmitReason('Đau bụng cấp vùng hố chậu phải, cần theo dõi ngoại khoa', 'K35')" class="px-2 py-1 rounded-lg bg-white border hover:bg-blue-50">Đau bụng cấp</button>
        </div>
        <textarea id="nv_reason" rows="2" oninput="renderAdmitSummary()" placeholder="Mô tả chi tiết tình trạng bệnh nhân cần nhập viện..." class="w-full px-3 py-2 rounded-xl border bg-white"></textarea>
      </div>
    </div>

    <!-- BƯỚC 3: CHỌN KHOA, LOẠI PHÒNG & GIƯỜNG TRỐNG TRỰC QUAN -->
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-slate-800">BƯỚC 3: CHỌN KHOA, LOẠI PHÒNG &amp; GIƯỜNG TRỐNG (<span id="bedsInfo" class="text-emerald-700">Đang tải...</span>)</div>
        <div class="flex flex-wrap gap-2">
          <select id="nv_khoa_filter" onchange="renderAdmitBedsGrid()" class="px-2.5 py-1.5 rounded-xl border bg-white"><option value="">Tất cả khoa</option></select>
          <select id="nv_roomtype_filter" onchange="renderAdmitBedsGrid()" class="px-2.5 py-1.5 rounded-xl border bg-white"><option value="">Tất cả loại phòng</option></select>
        </div>
      </div>
      <input type="hidden" id="nv_bed">
      <div id="nvBedGrid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-2 max-h-64 overflow-y-auto pr-1"></div>
      <div id="nvSummaryBox" class="p-3 rounded-xl bg-blue-50/80 border border-blue-200 text-slate-800"></div>
      <div class="flex justify-end">
        <button onclick="admit()" class="px-6 py-2.5 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">
          Xác nhận Nhập viện &amp; Phân giường ngay
        </button>
      </div>
    </div>

    <!-- Kết quả nhập viện & Nút In phiếu nhập viện -->
    <div id="admitResultBox" class="hidden p-4 rounded-xl bg-emerald-50 border-2 border-emerald-300 text-xs"></div>

    <!-- 2b. Giường đang chờ vệ sinh (1 chạm mở khóa) -->
    <div class="pt-4 border-t border-slate-200 space-y-2 text-xs">
      <div class="font-bold text-slate-800">2b. Giường chờ vệ sinh sau xuất viện (Mở khóa 1 chạm: bảo trì → trống)</div>
      <div id="cleaningBedsGrid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-2"></div>
    </div>

    <!-- 2c. Danh sách bệnh nhân đang điều trị nội trú -->
    <div class="pt-4 border-t border-slate-200 space-y-2 text-xs">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-slate-800" id="activeInpatientsTitle">2c. Danh sách bệnh nhân đang điều trị nội trú</div>
        <input id="nv_active_search" oninput="renderActiveInpatients()" placeholder="Tìm tên BN, SĐT, Phòng, Giường..." class="px-3 py-1.5 rounded-xl border w-56">
      </div>
      <div id="activeInpatientsBox" class="w-full overflow-x-auto">Đang tải...</div>
    </div>
  </div>

  <div id="sec-lt-emergency" class="role-panel hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-5 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <div>
        <h2 class="font-bold text-base text-red-700">3. Tiếp nhận Cấp cứu (Phân loại Triage · Sinh tồn · Glasgow · Xếp giường)</h2>
        <p class="text-xs text-slate-500 mt-0.5">Hỗ trợ tiếp nhận khẩn cấp cả bệnh nhân đã có hồ sơ, bệnh nhân mới và bệnh nhân chưa rõ danh tính (vô danh).</p>
      </div>
      <button onclick="init()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">Làm mới danh sách</button>
    </div>

    <!-- 4 thẻ KPI Cấp cứu -->
    <div id="erStatsBar" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="rounded-xl border border-red-200 bg-red-50/70 p-3">
        <div class="text-[11px] font-semibold text-red-700 uppercase">Đỏ — Nguy kịch (Đang xử lý)</div>
        <div id="er_kpi_red" class="text-2xl font-black text-red-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
        <div class="text-[11px] font-semibold text-amber-800 uppercase">Vàng — Khẩn cấp (Đang xử lý)</div>
        <div id="er_kpi_yellow" class="text-2xl font-black text-amber-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3">
        <div class="text-[11px] font-semibold text-sky-800 uppercase">Tổng ca đang cấp cứu</div>
        <div id="er_kpi_active" class="text-2xl font-black text-sky-700 mt-0.5">0</div>
      </div>
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
        <div class="text-[11px] font-semibold text-emerald-800 uppercase">Giường ICU / Cấp cứu trống</div>
        <div id="er_kpi_icu" class="text-2xl font-black text-emerald-700 mt-0.5">0</div>
      </div>
    </div>

    <!-- Form 3 bước Tiếp nhận Cấp cứu -->
    <div class="rounded-2xl border border-red-200 bg-red-50/20 p-4 space-y-4">
      <!-- BƯỚC 1: BỆNH NHÂN & HÌNH THỨC ĐẾN -->
      <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="font-bold text-sm text-red-800">Bước 1. Xác định bệnh nhân &amp; Hình thức vào viện</div>
          <div class="inline-flex rounded-xl bg-white border border-slate-200 p-0.5 text-xs">
            <button type="button" id="erModeExisting" onclick="setErPatientMode('existing')" class="px-3 py-1.5 rounded-lg font-bold bg-red-600 text-white">Tìm BN có sẵn</button>
            <button type="button" id="erModeNew" onclick="setErPatientMode('new')" class="px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100">Tạo nhanh BN mới</button>
            <button type="button" id="erModeUnknown" onclick="setErPatientMode('unknown')" class="px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100">Chưa rõ danh tính</button>
          </div>
        </div>

        <!-- Mode A: Tìm BN có sẵn -->
        <div id="erExistingBox" class="space-y-2">
          <div class="flex gap-2">
            <input id="cc_pt_q" placeholder="Tìm BN theo SĐT / CCCD / Họ tên / Mã BN..." class="flex-1 px-3 py-2 rounded-xl border bg-white text-xs" onkeydown="if(event.key==='Enter') searchErPatient()">
            <button type="button" onclick="searchErPatient()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white text-xs font-bold">Tìm bệnh nhân</button>
          </div>
          <div id="erPtResults" class="hidden max-h-44 overflow-y-auto rounded-xl border border-slate-200 bg-white divide-y divide-slate-100 text-xs"></div>
          <div id="erSelectedPtCard" class="hidden rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs"></div>
          <input type="hidden" id="cc_bn" value="">
        </div>

        <!-- Mode B: Tạo nhanh BN mới -->
        <div id="erNewPtBox" class="hidden grid md:grid-cols-5 gap-2 bg-white p-3 rounded-xl border border-slate-200 text-xs">
          <div class="md:col-span-2">
            <label class="block font-semibold text-slate-600 mb-1">Họ và tên bệnh nhân *</label>
            <input id="cc_new_name" placeholder="Ví dụ: Trần Văn Hùng" class="w-full px-3 py-2 rounded-xl border" oninput="updateErSummary()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Giới tính</label>
            <select id="cc_new_gender" class="w-full px-3 py-2 rounded-xl border bg-white">
              <option value="Nam">Nam</option>
              <option value="Nữ">Nữ</option>
              <option value="Khác">Khác</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Ngày sinh</label>
            <input id="cc_new_dob" type="date" class="w-full px-3 py-2 rounded-xl border">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">CCCD / Thẻ BHYT</label>
            <input id="cc_new_cccd" placeholder="Số CCCD hoặc BHYT" class="w-full px-3 py-2 rounded-xl border">
          </div>
        </div>

        <!-- Mode C: Bệnh nhân vô danh -->
        <div id="erUnknownBox" class="hidden rounded-xl border border-amber-300 bg-amber-50 p-3 space-y-2 text-xs">
          <div class="font-bold text-amber-900">Bệnh nhân chưa rõ danh tính (Vô danh) — Hệ thống tự cấp mã tạm để cấp cứu ngay, có thể bổ sung danh tính sau</div>
          <div class="grid md:grid-cols-3 gap-2">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Giới tính ước lượng</label>
              <select id="cc_unk_gender" class="w-full px-3 py-2 rounded-xl border bg-white">
                <option value="Nam">Nam</option>
                <option value="Nữ">Nữ</option>
                <option value="Chưa xác định">Chưa xác định</option>
              </select>
            </div>
            <div class="md:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Đặc điểm nhận dạng *</label>
              <input id="cc_ident" placeholder="VD: Nam ~40 tuổi, áo sơ mi trắng, quần jean xanh, vết sẹo cằm, tai nạn ngã tư Nguyễn Trãi..." class="w-full px-3 py-2 rounded-xl border bg-white" oninput="updateErSummary()">
            </div>
          </div>
        </div>

        <!-- Hình thức vào viện & Liên hệ khẩn cấp -->
        <div class="grid md:grid-cols-3 gap-2 text-xs">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Hình thức vào viện *</label>
            <select id="cc_arrival" class="w-full px-3 py-2 rounded-xl border bg-white" onchange="updateErSummary()">
              <option value="Xe cấp cứu 115">Xe cấp cứu 115</option>
              <option value="Người nhà đưa">Người nhà đưa đến</option>
              <option value="Công an / Người đi đường">Công an / Người đi đường đưa</option>
              <option value="Chuyển viện tuyến dưới">Chuyển viện tuyến dưới</option>
              <option value="Tự đến">Bệnh nhân tự đến</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Người đưa đến / Liên hệ khẩn cấp</label>
            <input id="cc_contact_name" placeholder="Họ tên người nhà / người đưa đến" class="w-full px-3 py-2 rounded-xl border bg-white">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">SĐT liên hệ khẩn cấp</label>
            <input id="cc_contact_phone" placeholder="Số điện thoại người liên hệ" class="w-full px-3 py-2 rounded-xl border bg-white">
          </div>
        </div>
      </div>

      <!-- BƯỚC 2: PHÂN LOẠI TRIAGE, SINH HIỆU & GLASGOW -->
      <div class="space-y-3 pt-3 border-t border-red-200/70">
        <div class="font-bold text-sm text-red-800">Bước 2. Phân loại Triage, Dấu hiệu sinh tồn &amp; Thang điểm Glasgow (GCS)</div>
        <input type="hidden" id="cc_mau" value="do">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 text-xs">
          <button type="button" data-triage="do" onclick="selectTriage('do')" class="er-triage-btn text-left p-2.5 rounded-xl border-2 border-red-600 bg-red-600 text-white shadow-sm">
            <div class="font-black text-sm">ĐỎ — Nguy kịch</div>
            <div class="text-[11px] opacity-90">Cấp cứu ngay lập tức (0 phút)</div>
          </button>
          <button type="button" data-triage="vang" onclick="selectTriage('vang')" class="er-triage-btn text-left p-2.5 rounded-xl border-2 border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100">
            <div class="font-black text-sm">VÀNG — Khẩn cấp</div>
            <div class="text-[11px] opacity-80">Ưu tiên xử trí sớm (≤ 10 phút)</div>
          </button>
          <button type="button" data-triage="xanh" onclick="selectTriage('xanh')" class="er-triage-btn text-left p-2.5 rounded-xl border-2 border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100">
            <div class="font-black text-sm">XANH — Ổn định</div>
            <div class="text-[11px] opacity-80">Có thể chờ theo lượt (≤ 60 phút)</div>
          </button>
          <button type="button" data-triage="den" onclick="selectTriage('den')" class="er-triage-btn text-left p-2.5 rounded-xl border-2 border-slate-400 bg-slate-100 text-slate-900 hover:bg-slate-200">
            <div class="font-black text-sm">ĐEN — Ngưng tuần hoàn</div>
            <div class="text-[11px] opacity-80">Ngưng tim phổi / Tử vong ngoại viện</div>
          </button>
        </div>

        <!-- 6 chỉ số sinh tồn -->
        <div class="grid grid-cols-2 md:grid-cols-6 gap-2 text-xs">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Mạch (l/p)</label>
            <input id="cc_hr" type="number" placeholder="VD: 110" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">SpO2 (%)</label>
            <input id="cc_spo2" type="number" placeholder="VD: 92" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">HA Tâm thu</label>
            <input id="cc_sbp" type="number" placeholder="VD: 90" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">HA Tâm trương</label>
            <input id="cc_dbp" type="number" placeholder="VD: 60" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Nhiệt độ (°C)</label>
            <input id="cc_temp" type="number" step="0.1" placeholder="VD: 37.5" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Nhịp thở (l/p)</label>
            <input id="cc_rr" type="number" placeholder="VD: 24" class="w-full px-2.5 py-2 rounded-xl border bg-white" oninput="evaluateErVitals()">
          </div>
        </div>
        <div id="erVitalAlert" class="hidden rounded-xl border border-red-300 bg-red-100/90 px-3 py-2 text-xs font-semibold text-red-800"></div>

        <!-- Thang điểm Glasgow (E + V + M) -->
        <div class="bg-white rounded-xl border border-slate-200 p-3 space-y-2 text-xs">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold text-slate-700">Đánh giá tri giác — Thang điểm Glasgow (GCS)</span>
            <span id="erGcsBadge" class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold">GCS: 15/15 — Tỉnh táo</span>
          </div>
          <div class="grid md:grid-cols-3 gap-2">
            <div>
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Mở mắt (E: 1–4)</label>
              <select id="cc_gcs_e" class="w-full px-2.5 py-1.5 rounded-lg border bg-white" onchange="evaluateErVitals()">
                <option value="4" selected>4 - Mở mắt tự nhiên</option>
                <option value="3">3 - Mở mắt khi gọi</option>
                <option value="2">2 - Mở mắt khi kích thích đau</option>
                <option value="1">1 - Không mở mắt</option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Đáp ứng lời nói (V: 1–5)</label>
              <select id="cc_gcs_v" class="w-full px-2.5 py-1.5 rounded-lg border bg-white" onchange="evaluateErVitals()">
                <option value="5" selected>5 - Trả lời đúng, định hướng tốt</option>
                <option value="4">4 - Lú lẫn, trả lời chậm</option>
                <option value="3">3 - Nói từ không phù hợp</option>
                <option value="2">2 - Phát âm vô nghĩa / rên rỉ</option>
                <option value="1">1 - Không đáp ứng lời nói</option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-500 mb-1">Đáp ứng vận động (M: 1–6)</label>
              <select id="cc_gcs_m" class="w-full px-2.5 py-1.5 rounded-lg border bg-white" onchange="evaluateErVitals()">
                <option value="6" selected>6 - Làm đúng theo lệnh</option>
                <option value="5">5 - Đáp ứng chính xác khi đau</option>
                <option value="4">4 - Co rút chi khi đau</option>
                <option value="3">3 - Gấp cứng bất thường (mất vỏ)</option>
                <option value="2">2 - Duỗi cứng bất thường (mất não)</option>
                <option value="1">1 - Không đáp ứng vận động</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- BƯỚC 3: TÌNH TRẠNG, XỬ TRÍ BAN ĐẦU, BS TRỰC & GIƯỜNG -->
      <div class="space-y-3 pt-3 border-t border-red-200/70">
        <div class="font-bold text-sm text-red-800">Bước 3. Tình trạng ban đầu, Xử trí, Bác sĩ trực &amp; Xếp giường</div>

        <div class="space-y-1.5">
          <div class="text-[11px] font-semibold text-slate-600">Chọn nhanh tình huống cấp cứu thường gặp:</div>
          <div class="flex flex-wrap gap-1.5 text-[11px]">
            <button type="button" onclick="applyErPreset('Tai nạn giao thông, đa chấn thương vùng đầu/chi, chảy máu ngoài', 'Băng ép cầm máu, cố định cột sống cổ, thiết lập đường truyền tĩnh mạch', 'do')" class="px-2.5 py-1 rounded-full bg-red-100 hover:bg-red-200 text-red-800 font-semibold">Tai nạn GT / Đa chấn thương</button>
            <button type="button" onclick="applyErPreset('Đột ngột yếu liệt nửa người, nói đớ, nghi đột quỵ cấp', 'Thở Oxy, theo dõi Monitor, đo đường huyết mao mạch, báo kíp Đột quỵ', 'do')" class="px-2.5 py-1 rounded-full bg-red-100 hover:bg-red-200 text-red-800 font-semibold">Nghi Đột quỵ cấp</button>
            <button type="button" onclick="applyErPreset('Đau thắt ngực trái dữ dội lan vai, vã mồ hôi, khó thở — nghi NMCT', 'Thở Oxy 4L/p, mắc Monitor ECG, thiết lập đường truyền, gọi BS Tim mạch', 'do')" class="px-2.5 py-1 rounded-full bg-red-100 hover:bg-red-200 text-red-800 font-semibold">Đau ngực dữ dội / NMCT</button>
            <button type="button" onclick="applyErPreset('Khó thở cấp, co kéo cơ hô hấp phụ, SpO2 giảm', 'Nằm đầu cao 45°, thở Oxy qua mask, mắc Monitor theo dõi SpO2', 'do')" class="px-2.5 py-1 rounded-full bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold">Khó thở cấp / Suy hô hấp</button>
            <button type="button" onclick="applyErPreset('Sốt cao liên tục kèm co giật / li bì', 'Nới lỏng quần áo, lau mát, đặt nằm nghiêng an toàn, theo dõi sinh hiệu', 'vang')" class="px-2.5 py-1 rounded-full bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold">Sốt cao co giật</button>
            <button type="button" onclick="applyErPreset('Nổi mề đay toàn thân, sưng môi, tức ngực sau ăn/tiêm — nghi sốc phản vệ', 'Đặt nằm đầu thấp, thở Oxy, chuẩn bị Adrenalin theo phác đồ phản vệ', 'do')" class="px-2.5 py-1 rounded-full bg-red-100 hover:bg-red-200 text-red-800 font-semibold">Sốc phản vệ / Ngộ độc</button>
          </div>
        </div>

        <div class="grid md:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Mô tả tình trạng lúc vào viện *</label>
            <textarea id="cc_desc" rows="2" placeholder="Triệu chứng chính, cơ chế chấn thương, thời điểm khởi phát..." class="w-full px-3 py-2 rounded-xl border bg-white" oninput="updateErSummary()"></textarea>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Xử trí ban đầu tại khu tiếp nhận</label>
            <textarea id="cc_treatment" rows="2" placeholder="Thở Oxy, băng ép cầm máu, đặt đường truyền, mắc monitor..." class="w-full px-3 py-2 rounded-xl border bg-white"></textarea>
            <div class="flex flex-wrap gap-1 mt-1 text-[11px]">
              <button type="button" onclick="appendErTreatment('Thở Oxy')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700">+ Thở Oxy</button>
              <button type="button" onclick="appendErTreatment('Đặt đường truyền tĩnh mạch')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700">+ Đường truyền</button>
              <button type="button" onclick="appendErTreatment('Mắc Monitor theo dõi')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700">+ Monitor</button>
              <button type="button" onclick="appendErTreatment('Băng ép cầm máu')" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700">+ Cầm máu</button>
            </div>
          </div>
        </div>

        <div class="grid md:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Giường cấp cứu / Hồi sức (ưu tiên ICU)</label>
            <select id="cc_bed" class="w-full px-3 py-2 rounded-xl border bg-white" onchange="updateErSummary()">
              <option value="">-- Chưa xếp giường (Theo dõi tại băng ca) --</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-slate-600 mb-1">Bác sĩ trực tiếp nhận (tùy chọn)</label>
            <select id="cc_doctor" class="w-full px-3 py-2 rounded-xl border bg-white" onchange="updateErSummary()">
              <option value="">-- Chờ Bác sĩ trực Cấp cứu nhận ca --</option>
            </select>
          </div>
        </div>

        <!-- Hộp tóm tắt đối chiếu trước khi xác nhận -->
        <div id="erSummaryBox" class="rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-700"></div>

        <button type="button" onclick="intakeEmergency()" class="w-full py-3 rounded-xl bg-red-600 text-white font-bold text-sm hover:bg-red-700 shadow-sm">
          Xác nhận Tiếp nhận Cấp cứu ngay
        </button>

        <div id="erResultBox" class="hidden rounded-xl border-2 border-emerald-300 bg-emerald-50 p-3.5 text-xs space-y-2"></div>
      </div>
    </div>

    <!-- DANH SÁCH CA CẤP CỨU TRỰC TIẾP -->
    <div class="space-y-3 pt-2">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-sm text-[#0F4C81]">3b. Danh sách ca Cấp cứu trực tiếp (<span id="erListCount">0</span> ca)</h3>
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <select id="er_filter_triage" onchange="renderEmergencyList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="all">Tất cả màu Triage</option>
            <option value="do">Đỏ - Nguy kịch</option>
            <option value="vang">Vàng - Khẩn cấp</option>
            <option value="xanh">Xanh - Ổn định</option>
            <option value="den">Đen - Ngưng tuần hoàn</option>
          </select>
          <select id="er_filter_status" onchange="renderEmergencyList()" class="px-2.5 py-1.5 rounded-xl border bg-white">
            <option value="dang_cap_cuu">Đang cấp cứu</option>
            <option value="all">Tất cả trạng thái</option>
          </select>
          <input id="er_filter_q" oninput="renderEmergencyList()" placeholder="Tìm tên, mã CC, nhận dạng..." class="px-3 py-1.5 rounded-xl border w-48">
        </div>
      </div>
      <div id="erActiveListBox" class="overflow-x-auto rounded-xl border border-slate-200"></div>
    </div>
  </div>

<!-- Modal Bổ sung danh tính cho BN cấp cứu chưa rõ danh tính -->
<div id="erIdentifyModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-xl text-xs space-y-3">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-base text-[#0F4C81]" id="erIdTitle">Bổ sung danh tính bệnh nhân cấp cứu</h3>
      <button onclick="document.getElementById('erIdentifyModal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <input type="hidden" id="er_id_case_id" value="">
    <div class="grid grid-cols-2 gap-2">
      <div class="col-span-2">
        <label class="block font-semibold text-slate-600 mb-1">Họ và tên thật *</label>
        <input id="er_id_name" placeholder="Nhập họ và tên bệnh nhân" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Giới tính</label>
        <select id="er_id_gender" class="w-full px-3 py-2 rounded-xl border bg-white">
          <option value="Nam">Nam</option>
          <option value="Nữ">Nữ</option>
          <option value="Khác">Khác</option>
        </select>
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Ngày sinh</label>
        <input id="er_id_dob" type="date" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Số CCCD</label>
        <input id="er_id_cccd" placeholder="Số CCCD" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Số thẻ BHYT</label>
        <input id="er_id_bhyt" placeholder="15 ký tự (nếu có)" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Người liên hệ khẩn cấp</label>
        <input id="er_id_contact" placeholder="Họ tên người nhà" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">SĐT liên hệ</label>
        <input id="er_id_phone" placeholder="Số điện thoại" class="w-full px-3 py-2 rounded-xl border">
      </div>
    </div>
    <div class="flex justify-end gap-2 pt-2 border-t">
      <button onclick="document.getElementById('erIdentifyModal').classList.add('hidden')" class="px-3 py-2 rounded-xl border font-semibold">Hủy</button>
      <button onclick="submitErIdentify()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Lưu danh tính</button>
    </div>
  </div>
</div>

<!-- Modal Đối chiếu & Duyệt hồ sơ BHYT / Chuyển tuyến -->
<div id="bhytApproveModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-xl text-xs space-y-3">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-base text-[#0F4C81]" id="baTitle">Đối chiếu &amp; Duyệt hồ sơ BHYT</h3>
      <button onclick="document.getElementById('bhytApproveModal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <input type="hidden" id="ba_id">
    <div class="space-y-2">
      <div><label class="block font-semibold text-slate-600 mb-1">Số thẻ BHYT (15 ký tự)</label><input id="ba_card" class="w-full px-3 py-2 rounded-xl border"></div>
      <div><label class="block font-semibold text-slate-600 mb-1">Nơi ĐKKCB ban đầu / Cơ sở chuyển đến</label><input id="ba_noidk" class="w-full px-3 py-2 rounded-xl border"></div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="block font-semibold text-slate-600 mb-1">Từ ngày hiệu lực</label><input id="ba_tu" type="date" class="w-full px-3 py-2 rounded-xl border"></div>
        <div><label class="block font-semibold text-slate-600 mb-1">Ngày hết hạn thẻ</label><input id="ba_den" type="date" class="w-full px-3 py-2 rounded-xl border"></div>
      </div>
      <div><label class="block font-semibold text-slate-600 mb-1">Ghi chú đối chiếu</label><input id="ba_note" value="Lễ tân đã đối chiếu hợp lệ với cổng BHXH" class="w-full px-3 py-2 rounded-xl border"></div>
    </div>
    <div class="flex justify-end gap-2 pt-2 border-t">
      <button onclick="document.getElementById('bhytApproveModal').classList.add('hidden')" class="px-3 py-2 rounded-xl border font-semibold">Hủy</button>
      <button onclick="submitBhytApproveModal()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Xác nhận Duyệt &amp; Đồng bộ</button>
    </div>
  </div>
</div>

<!-- Modal Tiếp nhận BHYT / Chuyển tuyến hộ BN tại quầy -->
<div id="bhytDeskModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-xl text-xs space-y-3">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-base text-[#0F4C81]">Tiếp nhận BHYT / Giấy chuyển tuyến hộ BN tại quầy</h3>
      <button onclick="document.getElementById('bhytDeskModal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg border font-semibold">Đóng</button>
    </div>
    <div class="space-y-2">
      <div class="flex gap-2">
        <input id="bd_q" placeholder="Tìm BN theo SĐT / CCCD / Tên..." class="flex-1 px-3 py-2 rounded-xl border" onkeydown="if(event.key==='Enter') searchBhytDeskPatient()">
        <button onclick="searchBhytDeskPatient()" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tìm BN</button>
      </div>
      <select id="bd_bn" class="w-full px-3 py-2 rounded-xl border bg-white"><option value="">-- Chọn bệnh nhân --</option></select>
      <select id="bd_type" class="w-full px-3 py-2 rounded-xl border bg-white">
        <option value="the_bhyt">Thẻ BHYT</option>
        <option value="giay_chuyen_tuyen">Giấy chuyển tuyến</option>
        <option value="cccd">CCCD đối chiếu</option>
      </select>
      <input id="bd_card" placeholder="Số thẻ BHYT (15 ký tự)" class="w-full px-3 py-2 rounded-xl border">
      <input id="bd_noidk" placeholder="Nơi ĐKKCB ban đầu / Cơ sở chuyển tuyến" class="w-full px-3 py-2 rounded-xl border">
      <div class="grid grid-cols-2 gap-2">
        <input id="bd_tu" type="date" title="Từ ngày" class="px-3 py-2 rounded-xl border">
        <input id="bd_den" type="date" title="Hết hạn" class="px-3 py-2 rounded-xl border">
      </div>
    </div>
    <div class="flex justify-end gap-2 pt-2 border-t">
      <button onclick="document.getElementById('bhytDeskModal').classList.add('hidden')" class="px-3 py-2 rounded-xl border font-semibold">Hủy</button>
      <button onclick="submitBhytDeskModal()" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold">Lưu &amp; Duyệt ngay</button>
    </div>
  </div>
</div>

<!-- Modal Chi tiết đầy đủ 1 ca khám -->
<div id="visitDetailModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-2xl w-full p-5 shadow-xl max-h-[90vh] overflow-y-auto text-xs space-y-3">
    <div class="flex items-center justify-between border-b pb-2.5">
      <h3 class="font-bold text-base text-[#0F4C81]" id="vdTitle">Chi tiết ca khám</h3>
      <button onclick="document.getElementById('visitDetailModal').classList.add('hidden')" class="px-3 py-1 rounded-lg border font-semibold hover:bg-slate-50">Đóng</button>
    </div>
    <div id="vdBody" class="space-y-3"></div>
  </div>
</div>

<!-- Màn hình TV Sảnh chờ Toàn màn hình -->
<div id="lobbyTvOverlay" class="hidden fixed inset-0 z-50 bg-[#0B2545] text-white p-6 flex flex-col gap-5 overflow-y-auto">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/20 pb-4">
    <div>
      <div class="text-sm uppercase tracking-widest text-sky-300 font-bold">BỆNH VIỆN MEDICORE — BẢNG GỌI SỐ KHÁM BỆNH</div>
      <div id="tvClock" class="text-2xl font-extrabold text-amber-300 mt-0.5">--:--:--</div>
    </div>
    <div class="flex items-center gap-3">
      <button onclick="speakCurrentCalling()" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm">Đọc loa gọi số</button>
      <button onclick="closeLobbyTvMode()" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-sm">Đóng màn hình TV</button>
    </div>
  </div>
  <div class="grid lg:grid-cols-2 gap-6 flex-1">
    <div class="bg-white/10 rounded-3xl p-5 border border-white/15 space-y-4">
      <div class="text-xl font-extrabold text-emerald-300 uppercase tracking-wide">ĐANG MỜI VÀO KHÁM</div>
      <div id="tvExaminingList" class="space-y-3"></div>
    </div>
    <div class="bg-white/10 rounded-3xl p-5 border border-white/15 space-y-4">
      <div class="text-xl font-extrabold text-amber-300 uppercase tracking-wide">CHUẨN BỊ ĐẾN LƯỢT</div>
      <div id="tvWaitingList" class="space-y-3"></div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
function localDateStr(offsetDays = 0) {
  const d = new Date(Date.now() + offsetDays * 86400000);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
async function init() {
  const dateEl = document.getElementById('lt_date');
  const todayStr = localDateStr(0);
  if (dateEl && !dateEl.value) dateEl.value = todayStr;
  const selDate = dateEl?.value || todayStr;
  const lkUrl = selDate === todayStr ? '/admin/lich-kham-hom-nay' : `/admin/lich-kham-hom-nay?ngay=${selDate}`;

  const [today, beds, inpatients, emergency] = await Promise.all([
    api(lkUrl),
    api('/noi-tru/giuong-trong'),
    api('/noi-tru/danh-sach'),
    api('/cap-cuu/danh-sach'),
  ]);
  const list = today?.data || [];
  window._todayAppointments = list;
  window._availableBeds = beds?.data || [];
  window._cleaningBeds = beds?.cleaning_beds || [];
  window._activeInpatients = inpatients?.data || [];
  window._emergencyCases = emergency?.data || [];
  window._emergencyDoctors = emergency?.doctors || [];

  const shiftEl = document.getElementById('lt_shift');
  if (shiftEl) {
    const prevShift = shiftEl.value;
    const shifts = [...new Set(list.map(i => i.TenCa).filter(Boolean))];
    shiftEl.innerHTML = '<option value="">Tất cả ca khám (' + shifts.length + ')</option>' +
      shifts.map(s => `<option value="${s}">${s}</option>`).join('');
    if (prevShift && shifts.includes(prevShift)) shiftEl.value = prevShift;
  }

  const docEl = document.getElementById('lt_doctor');
  if (docEl) {
    const prevDoc = docEl.value;
    const docs = [...new Map(list.filter(i => i.TenBacSi).map(i => [
      String(i.MaBacSi || i.TenBacSi),
      `${i.TenPhong || 'Phòng khám'} · BS. ${i.TenBacSi}`
    ])).entries()];
    docEl.innerHTML = '<option value="">Tất cả phòng / BS (' + docs.length + ')</option>' +
      docs.map(([id, label]) => `<option value="${id}">${label}</option>`).join('');
    if (prevDoc && Array.from(docEl.options).some(o => o.value === prevDoc)) docEl.value = prevDoc;
  }

  renderLobbyTv();
  renderTodayTable();
  loadBhytDocs();

  const bedList = window._availableBeds || [];
  document.getElementById('lt_kpi_total').textContent = list.length;
  document.getElementById('lt_kpi_wait').textContent = list.filter(i => !i.ThoiDiemCheckIn).length;
  document.getElementById('lt_kpi_ci').textContent = list.filter(i => !!i.ThoiDiemCheckIn).length;
  document.getElementById('lt_kpi_bed').textContent = bedList.length;

  initAdmitSection();
  initEmergencySection();
  await loadWalkinSchedules();
}
function visitStatusMeta(st, checkedIn) {
  switch (st) {
    case 'pending': return { label: 'Chờ xác nhận', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
    case 'confirmed': return checkedIn
      ? { label: 'Đã tiếp nhận • Chờ khám', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' }
      : { label: 'Đã cấp STT • Chờ khám', cls: 'bg-amber-50 text-amber-800 border-amber-200' };
    case 'examining': return { label: 'Đang khám', cls: 'bg-blue-50 text-blue-700 border-blue-200' };
    case 'cho_ket_qua_xn': return { label: 'Chờ kết quả CLS', cls: 'bg-purple-50 text-purple-700 border-purple-200' };
    case 'completed': return { label: 'Hoàn thành', cls: 'bg-teal-50 text-teal-800 border-teal-200' };
    case 'vang_mat': return { label: 'Vắng mặt', cls: 'bg-red-50 text-red-700 border-red-200' };
    case 'no-show': return { label: 'Không đến', cls: 'bg-red-50 text-red-700 border-red-200' };
    case 'cancelled': return { label: 'Đã hủy', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
    default: return { label: st || '-', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
  }
}

function shiftBadgeCls(tenCa) {
  const s = String(tenCa || '').toLowerCase();
  if (s.includes('sáng')) return 'bg-sky-100 text-sky-800 border-sky-200';
  if (s.includes('chiều')) return 'bg-amber-100 text-amber-800 border-amber-200';
  if (s.includes('tối')) return 'bg-purple-100 text-purple-800 border-purple-200';
  return 'bg-slate-100 text-slate-700 border-slate-200';
}

function quickFilterRoomShift(docKey, shiftName) {
  const docEl = document.getElementById('lt_doctor');
  const shiftEl = document.getElementById('lt_shift');
  if (!docEl || !shiftEl) return;
  if (docEl.value === docKey && shiftEl.value === shiftName) {
    docEl.value = '';
    shiftEl.value = '';
  } else {
    docEl.value = docKey;
    shiftEl.value = shiftName;
  }
  renderTodayTable();
}

function renderTodayTable() {
  const raw = window._todayAppointments || [];
  const q = (document.getElementById('lt_search')?.value || '').trim().toLowerCase();
  const f = document.getElementById('lt_filter')?.value || 'all';
  const docF = document.getElementById('lt_doctor')?.value || '';
  const shiftF = document.getElementById('lt_shift')?.value || '';

  const cntWait = raw.filter(i => !i.ThoiDiemCheckIn && i.TrangThai !== 'completed').length;
  const cntCi = raw.filter(i => !!i.ThoiDiemCheckIn && (i.TrangThai === 'confirmed' || i.TrangThai === 'vang_mat')).length;
  const cntEx = raw.filter(i => i.TrangThai === 'examining' || i.TrangThai === 'cho_ket_qua_xn').length;
  const cntDone = raw.filter(i => i.TrangThai === 'completed' || !!i.ThoiDiemCheckOut).length;
  const cntPrio = raw.filter(i => i.la_uu_tien == 1 || i.la_uu_tien === true).length;

  const bar = document.getElementById('ltSummaryBar');
  if (bar) {
    bar.innerHTML = `
      <div class="p-2 rounded-xl bg-slate-50 border text-center"><div class="text-[11px] text-slate-500">Tổng ca</div><div class="font-extrabold text-sm text-[#0F4C81]">${raw.length}</div></div>
      <div class="p-2 rounded-xl bg-amber-50 border border-amber-200 text-center"><div class="text-[11px] text-amber-700">Đã cấp STT • Chờ</div><div class="font-extrabold text-sm text-amber-700">${cntWait}</div></div>
      <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-200 text-center"><div class="text-[11px] text-emerald-700">Đã tiếp nhận</div><div class="font-extrabold text-sm text-emerald-700">${cntCi}</div></div>
      <div class="p-2 rounded-xl bg-blue-50 border border-blue-200 text-center"><div class="text-[11px] text-blue-700">Đang khám / CLS</div><div class="font-extrabold text-sm text-blue-700">${cntEx}</div></div>
      <div class="p-2 rounded-xl bg-teal-50 border border-teal-200 text-center"><div class="text-[11px] text-teal-700">Hoàn thành</div><div class="font-extrabold text-sm text-teal-700">${cntDone}</div></div>
      <div class="p-2 rounded-xl bg-orange-50 border border-orange-200 text-center"><div class="text-[11px] text-orange-700">Ưu tiên</div><div class="font-extrabold text-sm text-orange-700">${cntPrio}</div></div>`;
  }

  // Tính trạng thái hàng đợi trực tiếp theo từng Phòng · Bác sĩ · Ca khám (trên toàn bộ dữ liệu ngày)
  const roomMetaMap = new Map();
  for (const item of raw) {
    const docKey = String(item.MaBacSi || item.TenBacSi || '0');
    const shiftName = item.TenCa || 'Ca mặc định';
    const gKey = `${docKey}__${shiftName}`;
    if (!roomMetaMap.has(gKey)) {
      roomMetaMap.set(gKey, {
        gKey,
        docKey,
        phong: item.TenPhong || 'Chờ phân phòng',
        bacSi: item.TenBacSi || '-',
        chuyenKhoa: item.ChuyenKhoa || 'Đa khoa',
        tenCa: shiftName,
        gio: `${(item.GioBatDau || '').slice(0,5)} - ${(item.GioKetThuc || '').slice(0,5)}`,
        items: [],
      });
    }
    roomMetaMap.get(gKey).items.push(item);
  }

  for (const g of roomMetaMap.values()) {
    const examining = g.items.find(x => x.TrangThai === 'examining');
    const waitingCi = g.items
      .filter(x => x.SoThuTu != null && (x.TrangThai === 'confirmed' || x.TrangThai === 'pending'))
      .sort((a, b) => (a.SoThuTu || 9999) - (b.SoThuTu || 9999));
    const completedStts = g.items
      .filter(x => x.TrangThai === 'completed' && x.SoThuTu != null)
      .map(x => Number(x.SoThuTu));
    const issuedStts = g.items
      .filter(x => x.SoThuTu != null)
      .map(x => Number(x.SoThuTu));

    g.currentStt = examining?.SoThuTu ?? null;
    g.currentPatient = examining?.TenBenhNhan ?? null;
    g.nextStt = waitingCi.length > 0 ? waitingCi[0].SoThuTu : null;
    g.lastDoneStt = completedStts.length > 0 ? Math.max(...completedStts) : null;
    g.maxStt = issuedStts.length > 0 ? Math.max(...issuedStts) : 0;
    g.waitingOrdered = waitingCi;
    g.checkedInCount = g.items.filter(x => !!x.ThoiDiemCheckIn).length;
    g.notCheckedInCount = g.items.filter(x => !x.ThoiDiemCheckIn && x.TrangThai !== 'completed').length;
  }

  // Hiển thị thanh theo dõi hàng đợi trực tiếp theo từng Phòng & Ca khám
  const strip = document.getElementById('ltRoomQueueStrip');
  if (strip) {
    const groupsAll = [...roomMetaMap.values()];
    strip.innerHTML = groupsAll.length === 0 ? '' : groupsAll.map(g => {
      const isSelected = docF === g.docKey && shiftF === g.tenCa;
      const nowTxt = g.currentStt != null
        ? `<span class="text-blue-700 font-extrabold">Đang khám STT #${g.currentStt}</span>`
        : (g.lastDoneStt != null
            ? `<span class="text-teal-700 font-bold">Vừa xong STT #${g.lastDoneStt}</span>`
            : '<span class="text-slate-500 font-semibold">Chưa gọi số</span>');
      return `<button type="button" onclick="quickFilterRoomShift('${g.docKey.replace(/'/g, "\\'")}', '${g.tenCa.replace(/'/g, "\\'")}')"
        class="text-left p-3 rounded-xl border transition ${isSelected ? 'bg-blue-50 border-[#0F4C81] ring-1 ring-[#0F4C81]' : 'bg-white border-slate-200 hover:border-blue-300'}">
        <div class="flex items-center justify-between gap-2 mb-1">
          <span class="font-extrabold text-[#0F4C81] text-xs">${g.phong} · BS. ${g.bacSi}</span>
          <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${shiftBadgeCls(g.tenCa)}">${g.tenCa} (${g.gio})</span>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
          <div>${nowTxt} ${g.nextStt != null ? `• <span class="text-emerald-700 font-bold">Kế tiếp: #${g.nextStt}</span>` : ''}</div>
          <div class="text-slate-600">Đã cấp đến: <b>#${g.maxStt}</b></div>
        </div>
        <div class="mt-1 flex items-center gap-2 text-[11px]">
          <span class="text-emerald-700 font-semibold">Đã check-in: ${g.checkedInCount}</span>
          <span class="text-slate-300">|</span>
          <span class="text-amber-700 font-semibold">Chưa check-in: ${g.notCheckedInCount}</span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">Tổng: ${g.items.length}</span>
        </div>
      </button>`;
    }).join('');
  }

  const list = raw.filter(i => {
    if (docF && String(i.MaBacSi || i.TenBacSi) !== docF) return false;
    if (shiftF && (i.TenCa || '') !== shiftF) return false;
    if (f === 'wait' && (i.ThoiDiemCheckIn || i.TrangThai === 'completed')) return false;
    if (f === 'ci' && (!i.ThoiDiemCheckIn || (i.TrangThai !== 'confirmed' && i.TrangThai !== 'vang_mat'))) return false;
    if (f === 'examining' && i.TrangThai !== 'examining' && i.TrangThai !== 'cho_ket_qua_xn') return false;
    if (f === 'completed' && i.TrangThai !== 'completed' && !i.ThoiDiemCheckOut) return false;
    if (f === 'priority' && !(i.la_uu_tien == 1 || i.la_uu_tien === true)) return false;
    if (f === 'vang_mat' && i.TrangThai !== 'vang_mat') return false;
    if (!q) return true;
    const text = `${i.TenBenhNhan || ''} ${i.TenBacSi || ''} ${i.TenPhong || ''} ${i.TenCa || ''} ${i.sdt || ''} ${i.cccd || ''} ${i.BHYT || ''} ${i.ma_so_kham || ''} ${i.MaLichKham || ''} ${i.SoThuTu || ''}`.toLowerCase();
    return text.includes(q);
  });

  if (list.length === 0) {
    document.getElementById('todayBox').innerHTML = '<p class="text-slate-500 py-6 text-center bg-slate-50 rounded-xl border">Không có ca khám phù hợp với bộ lọc hiện tại.</p>';
    return;
  }

  // Nhóm danh sách đã lọc theo từng Phòng · Bác sĩ · Ca khám để STT không bị lẫn giữa các phòng/ca
  const filteredGroups = new Map();
  for (const item of list) {
    const gKey = `${String(item.MaBacSi || item.TenBacSi || '0')}__${item.TenCa || 'Ca mặc định'}`;
    if (!filteredGroups.has(gKey)) {
      filteredGroups.set(gKey, { meta: roomMetaMap.get(gKey), rows: [] });
    }
    filteredGroups.get(gKey).rows.push(item);
  }

  const orderRank = (i) => {
    if (i.TrangThai === 'examining') return 0;
    if (i.ThoiDiemCheckIn && i.TrangThai === 'confirmed') return 1;
    if (i.TrangThai === 'cho_ket_qua_xn') return 2;
    if (i.TrangThai === 'vang_mat') return 3;
    if (!i.ThoiDiemCheckIn && i.TrangThai !== 'completed') return 4;
    return 5;
  };

  document.getElementById('todayBox').innerHTML = [...filteredGroups.values()].map(({ meta: g, rows }) => {
    rows.sort((a, b) => {
      const rDiff = orderRank(a) - orderRank(b);
      if (rDiff !== 0) return rDiff;
      return (a.SoThuTu || 9999) - (b.SoThuTu || 9999);
    });

    const nowBanner = g.currentStt != null
      ? `<span class="px-2.5 py-1 rounded-lg bg-blue-600 text-white font-bold">Đang khám: STT #${g.currentStt} (${g.currentPatient || ''})</span>`
      : (g.lastDoneStt != null
          ? `<span class="px-2.5 py-1 rounded-lg bg-teal-600 text-white font-bold">Vừa khám xong: STT #${g.lastDoneStt}</span>`
          : `<span class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-semibold">Chưa gọi số</span>`);

    const nextBanner = g.nextStt != null
      ? `<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold">STT tiếp theo: #${g.nextStt}</span>`
      : '';

    const rowsHtml = rows.map(i => {
      const stMeta = visitStatusMeta(i.TrangThai, !!i.ThoiDiemCheckIn);
      const isCheckedIn = !!i.ThoiDiemCheckIn;
      const ciTime = isCheckedIn ? String(i.ThoiDiemCheckIn).slice(11, 16) : null;
      const coTime = i.ThoiDiemCheckOut ? String(i.ThoiDiemCheckOut).slice(11, 16) : null;
      const qhNorm = String(i.quan_he || '').trim().toLowerCase();
      const isRelative = qhNorm && !['ban_than', 'bản thân', 'ban than'].includes(qhNorm);

      // Tính vị trí chờ thực tế của bệnh nhân trong hàng đợi của phòng này
      const sttLabel = i.SoThuTu != null ? `STT #${i.SoThuTu}` : 'Nội trú / Đột xuất';
      let queuePosHtml = '';
      if (i.SoThuTu == null && !isCheckedIn) {
        queuePosHtml = `<div class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-extrabold">CHƯA CHECK-IN</div>
          <div class="text-[10px] text-amber-700 mt-0.5">Chưa cấp STT</div>`;
      } else if (i.TrangThai === 'examining') {
        queuePosHtml = `<div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-blue-600 text-white font-extrabold text-sm">${sttLabel}</div>
          <div class="text-[10px] font-bold text-blue-700 mt-0.5">ĐANG TRONG PHÒNG</div>`;
      } else if (i.TrangThai === 'completed') {
        queuePosHtml = `<div class="inline-flex items-center px-2 py-0.5 rounded-lg bg-teal-100 text-teal-800 font-extrabold text-sm">${sttLabel}</div>
          <div class="text-[10px] font-semibold text-teal-700 mt-0.5">Đã khám xong</div>`;
      } else if (i.TrangThai === 'cho_ket_qua_xn') {
        queuePosHtml = `<div class="inline-flex items-center px-2 py-0.5 rounded-lg bg-purple-100 text-purple-800 font-extrabold text-sm">${sttLabel}</div>
          <div class="text-[10px] font-semibold text-purple-700 mt-0.5">Đang chờ KQ CLS</div>`;
      } else if (i.TrangThai === 'vang_mat' || i.TrangThai === 'no-show') {
        queuePosHtml = `<div class="inline-flex items-center px-2 py-0.5 rounded-lg bg-red-100 text-red-800 font-extrabold text-sm">${sttLabel}</div>
          <div class="text-[10px] font-bold text-red-600 mt-0.5">${i.TrangThai === 'no-show' ? 'Quá giờ / Vắng mặt' : 'Gọi vắng mặt'}</div>`;
      } else {
        const idxInQueue = g.waitingOrdered.findIndex(w => w.MaLichKham === i.MaLichKham);
        const ahead = idxInQueue >= 0 ? idxInQueue : 0;
        const waitDesc = ahead === 0
          ? '<span class="text-emerald-700 font-bold">Lượt kế tiếp vào phòng!</span>'
          : `<span class="text-slate-600">Còn <b>${ahead}</b> người trước</span>`;
        queuePosHtml = `<div class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-extrabold text-sm">${sttLabel}</div>
          <div class="text-[10px] mt-0.5">${waitDesc}</div>`;
      }

      const payLabel = i.TrangThaiThanhToan === 'paid'
        ? '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">Đã TT</span>'
        : (i.trang_thai_coc === 'mat_coc'
            ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold border border-rose-200">Mất cọc ${Number(i.tien_coc || 0).toLocaleString('vi-VN')}đ</span>`
            : (i.trang_thai_coc === 'da_thu' || i.trang_thai_coc === 'da_coc'
                ? `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-semibold">Cọc ${Number(i.tien_coc || 0).toLocaleString('vi-VN')}đ</span>`
                : '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">Chưa TT</span>'));

      return `<tr class="align-top ${!isCheckedIn ? 'bg-amber-50/40 hover:bg-amber-50/70' : (i.TrangThai === 'examining' ? 'bg-blue-50/40 hover:bg-blue-50/70' : 'hover:bg-slate-50/70')}">
        <td class="p-2 whitespace-nowrap">
          ${queuePosHtml}
          <div class="text-[10px] text-slate-500 mt-1">LK #${i.MaLichKham} • <span class="${i.ma_so_kham ? 'text-teal-700 font-semibold' : 'text-amber-600'}">${i.ma_so_kham || 'Chưa cấp sổ'}</span></div>
        </td>
        <td class="p-2">
          <div class="font-bold text-slate-900">${i.TenBenhNhan ?? ''}</div>
          <div class="text-[11px] text-slate-600">${i.ngaysinh || '-'} • ${i.gioitinh || '-'}</div>
          <div class="text-[11px] text-slate-600">SĐT: <b>${i.sdt || '-'}</b> • CCCD: ${i.cccd || 'Chưa có'}</div>
          <div class="flex flex-wrap gap-1 mt-1">
            ${(i.la_uu_tien == 1) ? `<span class="px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 text-[10px] font-bold">ƯU TIÊN: ${i.doi_tuong_uu_tien || 'Ưu tiên'}</span>` : ''}
            ${isRelative ? `<span class="px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 text-[10px] font-bold">Người thân (${i.quan_he})</span>` : ''}
          </div>
        </td>
        <td class="p-2">
          ${i.BHYT
            ? `<div class="font-bold text-emerald-700">${i.BHYT}</div>
               <div class="text-[11px] text-slate-600">Hưởng: <b>${i.MucHuongBHYT ?? 80}%</b></div>
               <div class="text-[11px] text-slate-500 truncate max-w-[140px]" title="${i.NoiDangKyKCB || ''}">${i.NoiDangKyKCB || 'Chưa rõ ĐKKCB'}</div>
               ${i.co_giay_chuyen_tuyen ? '<span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold">Chuyển tuyến</span>' : ''}`
            : '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">Dịch vụ</span>'}
        </td>
        <td class="p-2 whitespace-nowrap">
          <div class="text-[11px] font-bold ${isCheckedIn ? 'text-emerald-700' : 'text-sky-700'}">
            ${isCheckedIn ? '✓ Đã tiếp nhận: ' + ciTime : '✓ Đã cấp STT trực tiếp'}
          </div>
          ${coTime ? `<div class="text-[11px] text-slate-500">Hoàn tất: ${coTime}</div>` : ''}
          <div class="text-[10px] text-slate-500 mt-0.5">${g.tenCa} (${g.gio})</div>
        </td>
        <td class="p-2 max-w-[180px]">
          <div class="text-slate-800 line-clamp-2" title="${escHtml(i.ly_do_kham || '')}">${i.ly_do_kham ? escHtml(i.ly_do_kham) : '<span class="text-slate-400">Chưa ghi nhận</span>'}</div>
          <div class="mt-1 flex flex-wrap gap-1 items-center text-[10px]">
            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">Trực tiếp</span>
            ${payLabel}
          </div>
          ${Number(i.TongTien || 0) > 0 ? `<div class="text-[11px] font-bold text-slate-700 mt-0.5">Phí: ${Number(i.TongTien).toLocaleString('vi-VN')}đ</div>` : ''}
        </td>
        <td class="p-2 whitespace-nowrap">
          <span class="inline-block px-2 py-1 rounded-full border text-[11px] font-bold ${stMeta.cls}">${stMeta.label}</span>
        </td>
        <td class="p-2">
          <div class="flex flex-wrap gap-1">
            <button onclick="openVisitDetail(${i.MaLichKham})" class="px-2 py-1 rounded border border-slate-300 text-slate-700 text-[11px] font-semibold hover:bg-slate-100">Chi tiết</button>
            <button onclick="printSlip(${i.MaLichKham})" class="px-2.5 py-1 rounded bg-[#0F4C81] text-white text-[11px] font-bold hover:bg-blue-900">In phiếu STT</button>
            ${i.TrangThai !== 'completed' && i.TrangThai !== 'cancelled' ? `<button onclick="late(${i.MaLichKham})" class="px-2 py-1 rounded border text-[11px]">${i.TrangThai === 'vang_mat' ? 'Xếp lại' : 'Đến trễ'}</button>` : ''}
            <button onclick="togglePriority(${i.MaLichKham}, ${i.la_uu_tien == 1 ? 1 : 0})" class="px-2 py-1 rounded border border-orange-300 text-orange-700 text-[11px]">${i.la_uu_tien == 1 ? 'Bỏ ƯT' : 'Ưu tiên'}</button>
            ${(i.TrangThai !== 'completed' && i.TrangThai !== 'cancelled') ? `<button onclick="rescheduleDesk(${i.MaLichKham})" class="px-2 py-1 rounded border border-sky-300 text-sky-700 text-[11px]">Đổi</button><button onclick="cancelDesk(${i.MaLichKham})" class="px-2 py-1 rounded border border-red-200 text-red-700 text-[11px]">Hủy</button>` : ''}
            <button onclick="selectAdmitLk(${i.MaLichKham})" class="px-2 py-1 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[11px]">Nhập viện</button>
          </div>
        </td>
      </tr>`;
    }).join('');

    return `<div class="w-full rounded-2xl border border-slate-200 overflow-hidden bg-white shadow-sm">
      <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-extrabold text-sm text-[#0F4C81]">${g.phong}</span>
          <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold ${shiftBadgeCls(g.tenCa)}">${g.tenCa} (${g.gio})</span>
          <span class="font-semibold text-slate-800">BS. ${g.bacSi}</span>
          <span class="text-slate-500">(${g.chuyenKhoa})</span>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
          ${nowBanner}
          ${nextBanner}
          <span class="px-2 py-1 rounded-lg bg-white border text-slate-700">Tổng ca: <b class="text-[#0F4C81]">${g.items.length}</b> • Đã tiếp nhận: <b class="text-emerald-700">${g.checkedInCount}</b></span>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse table-auto">
          <thead class="bg-slate-100/70 text-[10.5px] uppercase text-slate-600">
            <tr>
              <th class="p-2 border-b">STT &amp; Vị trí chờ</th>
              <th class="p-2 border-b">Bệnh nhân &amp; Định danh</th>
              <th class="p-2 border-b">BHYT / Đối tượng</th>
              <th class="p-2 border-b">Tiếp nhận &amp; Ca</th>
              <th class="p-2 border-b">Lý do &amp; Tài chính</th>
              <th class="p-2 border-b">Trạng thái</th>
              <th class="p-2 border-b">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
        </table>
      </div>
    </div>`;
  }).join('');
}

function openVisitDetail(maLk) {
  const i = (window._todayAppointments || []).find(x => x.MaLichKham === maLk);
  if (!i) return;
  const meta = visitStatusMeta(i.TrangThai, !!i.ThoiDiemCheckIn);
  document.getElementById('vdTitle').textContent = `Chi tiết ca khám #${i.MaLichKham} — STT #${i.SoThuTu ?? '--'}`;
  document.getElementById('vdBody').innerHTML = `
    <div class="grid md:grid-cols-2 gap-3">
      <div class="p-3 rounded-xl bg-slate-50 border space-y-1">
        <div class="font-bold text-[#0F4C81] mb-1">1. THÔNG TIN BỆNH NHÂN</div>
        <div><b>Họ tên:</b> ${i.TenBenhNhan || '-'}</div>
        <div><b>Mã BN / Sổ khám:</b> #${i.MaBenhNhan || '-'} • <b>${i.ma_so_kham || 'Chưa cấp sổ'}</b></div>
        <div><b>Ngày sinh / Giới tính:</b> ${i.ngaysinh || '-'} • ${i.gioitinh || '-'}</div>
        <div><b>SĐT / CCCD:</b> ${i.sdt || '-'} • ${i.cccd || 'Chưa có'}</div>
        <div><b>Địa chỉ:</b> ${i.diachi || '-'}</div>
        <div><b>Quan hệ:</b> ${i.quan_he || 'Bản thân'}</div>
      </div>
      <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-1">
        <div class="font-bold text-emerald-800 mb-1">2. BHYT &amp; ĐỐI TƯỢNG</div>
        <div><b>Số thẻ BHYT:</b> ${i.BHYT || 'Không có (Khám dịch vụ)'}</div>
        <div><b>Mức hưởng:</b> ${i.BHYT ? (i.MucHuongBHYT ?? 80) + '%' : '-'}</div>
        <div><b>Nơi ĐKKCB ban đầu:</b> ${i.NoiDangKyKCB || '-'}</div>
        <div><b>Hạn thẻ BHYT:</b> ${i.NgayHetHanBHYT || '-'}</div>
        <div><b>Giấy chuyển tuyến:</b> ${i.co_giay_chuyen_tuyen ? 'Đã duyệt hợp lệ' : 'Không có'}</div>
        <div><b>Đối tượng ưu tiên:</b> ${i.la_uu_tien == 1 ? (i.doi_tuong_uu_tien || 'Ưu tiên') : 'Thường'}</div>
      </div>
      <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-200 space-y-1">
        <div class="font-bold text-[#0F4C81] mb-1">3. PHÒNG KHÁM, BÁC SĨ &amp; THỜI GIAN</div>
        <div><b>Phòng khám:</b> ${i.TenPhong || 'Chờ phân phòng'}</div>
        <div><b>Bác sĩ / Chuyên khoa:</b> BS. ${i.TenBacSi || '-'} (${i.ChuyenKhoa || '-'})</div>
        <div><b>Ngày / Ca khám:</b> ${i.Ngay || '-'} • ${i.TenCa || '-'} (${i.GioBatDau || ''} - ${i.GioKetThuc || ''})</div>
        <div><b>Check-in / Check-out:</b> ${i.ThoiDiemCheckIn || 'Chưa check-in'} / ${i.ThoiDiemCheckOut || '-'}</div>
        <div><b>Bắt đầu / Hoàn tất khám:</b> ${i.bat_dau_kham_luc || '-'} / ${i.hoan_thanh_luc || '-'}</div>
      </div>
      <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200 space-y-1">
        <div class="font-bold text-amber-900 mb-1">4. LÝ DO KHÁM, TÀI CHÍNH &amp; TRẠNG THÁI</div>
        <div><b>Trạng thái:</b> <span class="px-2 py-0.5 rounded-full border font-bold ${meta.cls}">${meta.label}</span></div>
        <div><b>Hình thức:</b> Khám trực tiếp</div>
        <div><b>Lý do khám:</b> ${escHtml(i.ly_do_kham || 'Chưa ghi nhận')}</div>
        <div><b>Thanh toán:</b> ${i.TrangThaiThanhToan === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán'}</div>
        <div><b>Tiền cọc:</b> ${Number(i.tien_coc || 0).toLocaleString('vi-VN')}đ (${i.trang_thai_coc || 'chua_thu'})</div>
        <div><b>Tổng phí dự kiến:</b> ${Number(i.TongTien || 0).toLocaleString('vi-VN')}đ</div>
      </div>
    </div>
    <div class="flex justify-end gap-2 pt-2 border-t">
      <button onclick="printFullMedicalBook(${i.MaBenhNhan})" class="px-4 py-2 rounded-xl border border-teal-400 text-teal-700 font-bold hover:bg-teal-50">In Sổ khám bệnh</button>
      <button onclick="printSlip(${i.MaLichKham})" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold">In phiếu STT &amp; Lộ trình</button>
    </div>`;
  document.getElementById('visitDetailModal').classList.remove('hidden');
}
async function togglePriority(id, cur) {
  const label = cur ? null : (prompt('Nhập đối tượng ưu tiên (Người cao tuổi / Phụ nữ mang thai / Khuyết tật):', 'Người cao tuổi') || 'Ưu tiên');
  const r = await api(`/le-tan/lich-kham/${id}/uu-tien`, 'PATCH', { la_uu_tien: !cur, doi_tuong_uu_tien: label });
  toast(r.message, r.success);
  if (r.success) init();
}
async function rescheduleDesk(id) {
  const d = new Date().toISOString().slice(0, 10);
  const avail = await api(`/lich-kham/available?ngay_bat_dau=${d}&ngay_ket_thuc=${d}&kenh=quay`);
  const list = avail?.data || [];
  if (list.length === 0) return toast('Hôm nay không còn ca khám trống để đổi', false);
  const hint = list.map(s => `${s.MaLichLamViec}: BS.${s.TenBacSi} (${s.TenCa})`).join('\n');
  const chosen = prompt(`Nhập Mã lịch làm việc muốn đổi cho lịch #${id}:\n${hint}`, String(list[0].MaLichLamViec));
  if (!chosen) return;
  const r = await api(`/le-tan/lich-kham/${id}/doi-lich`, 'PATCH', { ma_lich_lam_viec: +chosen });
  toast(r.message, r.success);
  if (r.success) init();
}
async function cancelDesk(id) {
  const reason = prompt('Nhập lý do hủy lịch tại quầy:', 'Bệnh nhân yêu cầu hủy tại quầy');
  if (reason === null) return;
  const r = await api(`/le-tan/lich-kham/${id}/huy`, 'POST', { ly_do_huy: reason });
  toast(r.message, r.success);
  if (r.success) init();
}
let _bhytDocsAll = [];
let _lastCheckedBhyt = null;

async function loadBhytDocs() {
  const res = await api('/admin/giay-to-bhyt');
  _bhytDocsAll = res?.data || [];
  renderBhytDocsTable();
}

function bhytTypeMeta(type) {
  switch (type) {
    case 'the_bhyt': return { label: 'Thẻ BHYT', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' };
    case 'giay_chuyen_tuyen': return { label: 'Giấy chuyển tuyến', cls: 'bg-blue-100 text-blue-800 border-blue-200' };
    case 'cccd': return { label: 'CCCD đối chiếu', cls: 'bg-indigo-100 text-indigo-800 border-indigo-200' };
    default: return { label: type || '-', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
  }
}

function renderBhytDocsTable() {
  const box = document.getElementById('bhytDocsBox');
  if (!box) return;
  const q = (document.getElementById('bhyt_doc_search')?.value || '').trim().toLowerCase();
  const stF = document.getElementById('bhyt_doc_status')?.value || 'all';
  const tpF = document.getElementById('bhyt_doc_type')?.value || 'all';

  const pendingCnt = _bhytDocsAll.filter(d => d.trang_thai === 'cho_duyet').length;
  const titleEl = document.getElementById('bhytDocsTitle');
  if (titleEl) titleEl.innerHTML = `B. Hồ sơ BHYT &amp; Giấy chuyển tuyến (<span class="text-amber-700">${pendingCnt} chờ duyệt</span> / ${_bhytDocsAll.length} tổng)`;

  const list = _bhytDocsAll.filter(d => {
    if (stF !== 'all' && d.trang_thai !== stF) return false;
    if (tpF !== 'all' && d.loai_giay_to !== tpF) return false;
    if (!q) return true;
    const text = `${d.TenBenhNhan || ''} ${d.sdt || ''} ${d.cccd || ''} ${d.so_the_bhyt || ''} ${d.noi_dk_kcb || ''}`.toLowerCase();
    return text.includes(q);
  });

  if (list.length === 0) {
    box.innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border text-center text-slate-500">Không có hồ sơ BHYT / Chuyển tuyến phù hợp.</div>';
    return;
  }

  box.innerHTML = `<table class="w-full text-left border-collapse table-auto">
    <thead class="bg-slate-100 text-[10.5px] uppercase text-slate-600">
      <tr>
        <th class="p-2 border-b">Bệnh nhân</th>
        <th class="p-2 border-b">Loại giấy tờ</th>
        <th class="p-2 border-b">Số thẻ BHYT &amp; Nơi ĐKKCB / Chuyển đến</th>
        <th class="p-2 border-b">Chứng từ</th>
        <th class="p-2 border-b">Trạng thái &amp; Ghi chú</th>
        <th class="p-2 border-b">Thao tác</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">${list.map(d => {
      const tm = bhytTypeMeta(d.loai_giay_to);
      const stBadge = d.trang_thai === 'da_duyet'
        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Đã duyệt</span>'
        : (d.trang_thai === 'tu_choi'
            ? '<span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-bold">Từ chối</span>'
            : '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Chờ duyệt</span>');
      return `<tr class="hover:bg-slate-50/70 align-top ${d.trang_thai === 'cho_duyet' ? 'bg-amber-50/30' : ''}">
        <td class="p-2">
          <div class="font-bold text-slate-900">${d.TenBenhNhan || ''}</div>
          <div class="text-[11px] text-slate-600">SĐT: <b>${d.sdt || '-'}</b> • CCCD: ${d.cccd || '-'}</div>
          <div class="text-[10.5px] text-slate-500">${d.ngaysinh || '-'} • ${d.gioitinh || '-'}</div>
        </td>
        <td class="p-2 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full border text-[11px] font-bold ${tm.cls}">${tm.label}</span></td>
        <td class="p-2">
          <div class="font-bold text-[#0F4C81]">${d.so_the_bhyt || '-'}</div>
          <div class="text-[11px] text-slate-600">${d.noi_dk_kcb || 'Chưa ghi nơi ĐKKCB'}</div>
        </td>
        <td class="p-2 whitespace-nowrap">
          ${d.duong_dan_file
            ? `<a href="${d.duong_dan_file}" target="_blank" class="px-2.5 py-1 rounded-lg border border-sky-300 text-sky-700 font-semibold hover:bg-sky-50 inline-block">Xem chứng từ</a>`
            : '<span class="text-slate-400">Đối chiếu tại quầy</span>'}
        </td>
        <td class="p-2 max-w-[210px]">
          <div>${stBadge}</div>
          ${d.ghi_chu_duyet ? `<div class="text-[11px] text-slate-600 mt-1">${escHtml(d.ghi_chu_duyet)}</div>` : ''}
        </td>
        <td class="p-2 whitespace-nowrap">
          ${d.trang_thai === 'cho_duyet'
            ? `<div class="flex flex-wrap gap-1">
                 <button onclick="openBhytApproveModal(${d.id})" class="px-2.5 py-1 rounded-lg bg-[#0F4C81] text-white font-semibold">Đối chiếu &amp; Duyệt</button>
                 <button onclick="reviewBhyt(${d.id}, 'da_duyet')" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-semibold">Duyệt nhanh</button>
                 <button onclick="reviewBhyt(${d.id}, 'tu_choi')" class="px-2 py-1 rounded-lg border border-red-300 text-red-600 font-semibold">Từ chối</button>
               </div>`
            : '<span class="text-slate-400">Đã xử lý</span>'}
        </td>
      </tr>`;
    }).join('')}</tbody>
  </table>`;
}

function openBhytApproveModal(id) {
  const d = _bhytDocsAll.find(x => x.id === id);
  if (!d) return;
  document.getElementById('ba_id').value = id;
  document.getElementById('baTitle').textContent = `Đối chiếu & Duyệt — ${d.TenBenhNhan || ''}`;
  document.getElementById('ba_card').value = d.so_the_bhyt || '';
  document.getElementById('ba_noidk').value = d.noi_dk_kcb || '';
  document.getElementById('ba_tu').value = '';
  document.getElementById('ba_den').value = '';
  document.getElementById('ba_note').value = 'Lễ tân đã đối chiếu hợp lệ với cổng BHXH';
  document.getElementById('bhytApproveModal').classList.remove('hidden');
}

async function submitBhytApproveModal() {
  const id = +document.getElementById('ba_id').value;
  const payload = {
    trang_thai: 'da_duyet',
    ghi_chu_duyet: document.getElementById('ba_note').value.trim() || 'Lễ tân đã đối chiếu hợp lệ',
  };
  const card = document.getElementById('ba_card').value.trim();
  const noiDk = document.getElementById('ba_noidk').value.trim();
  const tu = document.getElementById('ba_tu').value;
  const den = document.getElementById('ba_den').value;
  if (card) payload.so_the_bhyt = card;
  if (noiDk) payload.noi_dk_kcb = noiDk;
  if (tu) payload.ngay_bat_dau = tu;
  if (den) payload.ngay_het_han = den;

  const r = await api(`/admin/giay-to-bhyt/${id}/duyet`, 'PATCH', payload);
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    document.getElementById('bhytApproveModal').classList.add('hidden');
    loadBhytDocs();
    init();
  }
}

function openBhytDeskModal() {
  document.getElementById('bhytDeskModal').classList.remove('hidden');
}

async function searchBhytDeskPatient() {
  const q = document.getElementById('bd_q').value.trim();
  const r = await api('/le-tan/benh-nhan?q=' + encodeURIComponent(q));
  const list = r?.data || [];
  document.getElementById('bd_bn').innerHTML = list.length === 0
    ? '<option value="">-- Không tìm thấy bệnh nhân --</option>'
    : list.map(p => `<option value="${p.MaBenhNhan}">#${p.MaBenhNhan} - ${p.HoTen} (${p.sdt || ''})</option>`).join('');
}

async function submitBhytDeskModal() {
  const bnId = +document.getElementById('bd_bn').value;
  if (!bnId) return toast('Vui lòng tìm và chọn bệnh nhân', false);
  const payload = {
    ma_benh_nhan: bnId,
    loai_giay_to: document.getElementById('bd_type').value,
  };
  const card = document.getElementById('bd_card').value.trim();
  const noiDk = document.getElementById('bd_noidk').value.trim();
  const tu = document.getElementById('bd_tu').value;
  const den = document.getElementById('bd_den').value;
  if (card) payload.so_the_bhyt = card;
  if (noiDk) payload.noi_dk_kcb = noiDk;
  if (tu) payload.ngay_bat_dau = tu;
  if (den) payload.ngay_het_han = den;

  const r = await api('/le-tan/giay-to-bhyt', 'POST', payload);
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    document.getElementById('bhytDeskModal').classList.add('hidden');
    loadBhytDocs();
    init();
  }
}

async function reviewBhyt(id, st) {
  let note = 'Lễ tân đã đối chiếu hợp lệ với cổng BHXH';
  if (st === 'tu_choi') {
    const input = prompt('Nhập lý do từ chối gửi cho Bệnh nhân:\n(VD: Ảnh chụp mờ / Thẻ hết hạn / Thiếu dấu chuyển tuyến)', 'Ảnh chụp mờ / không đọc được số thẻ BHYT');
    if (input === null) return;
    note = input.trim() || 'Thông tin giấy tờ chưa hợp lệ';
  }
  const r = await api(`/admin/giay-to-bhyt/${id}/duyet`, 'PATCH', { trang_thai: st, ghi_chu_duyet: note });
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) { loadBhytDocs(); init(); }
}

async function checkBhytCardPortal() {
  const code = document.getElementById('bhyt_check_code').value.trim();
  const noiDk = document.getElementById('bhyt_noi_dk')?.value.trim() || '';
  const tuNgay = document.getElementById('bhyt_tu_ngay')?.value || '';
  const denNgay = document.getElementById('bhyt_den_ngay')?.value || '';
  const tuyen = document.getElementById('bhyt_tuyen')?.value || 'dung_tuyen';
  if (!code) return toast('Nhập số thẻ BHYT 15 ký tự', false);
  const payload = { so_the_bhyt: code, tuyen_kcb: tuyen };
  if (noiDk) payload.noi_dk_kcb = noiDk;
  if (tuNgay) payload.ngay_bat_dau = tuNgay;
  if (denNgay) payload.ngay_het_han = denNgay;

  const r = await api('/bhyt/kiem-tra-the', 'POST', payload);
  const el = document.getElementById('bhytCheckResult');
  if (r.success && r.data) {
    _lastCheckedBhyt = r.data;
    const d = r.data;
    el.innerHTML = `<div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-sm">✓ Thẻ hợp lệ (${d.so_the_bhyt}) • Mức hưởng: ${d.muc_huong_phan_tram ?? 80}% • Thực chi theo tuyến: ${d.ty_le_chi_tra_thuc_te ?? d.muc_huong_phan_tram}%</div>
        <button onclick="saveCheckedBhytToPatient()" class="px-3 py-1 rounded-lg bg-emerald-700 text-white font-bold text-[11px]">Lưu thẻ vào hồ sơ BN</button>
      </div>
      <div>• <b>Đối tượng (${d.ma_doi_tuong || ''}):</b> ${d.ten_doi_tuong || '-'}</div>
      <div>• <b>Quyền lợi (mã ${d.ma_quyen_loi || ''}):</b> ${d.mo_ta_quyen_loi || '-'}</div>
      <div>• <b>Tỉnh/TP cấp thẻ:</b> ${d.ten_tinh || d.ma_tinh || '-'} (Mã ${d.ma_tinh || '-'}) • <b>Mã BHXH cá nhân:</b> ${d.ma_bhxh || '-'}</div>
    </div>`;
  } else {
    _lastCheckedBhyt = null;
    el.innerHTML = `<div class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 font-semibold">✕ ${r.message || 'Thẻ không hợp lệ'}</div>`;
  }
  toast(r.message, r.success);
}

async function saveCheckedBhytToPatient() {
  if (!_lastCheckedBhyt) return;
  const bnIdStr = prompt('Nhập Mã Bệnh Nhân cần lưu & đồng bộ thẻ BHYT ' + _lastCheckedBhyt.so_the_bhyt + ':');
  if (!bnIdStr || !+bnIdStr) return;
  const r = await api('/le-tan/bhyt/luu-the', 'POST', {
    ma_benh_nhan: +bnIdStr,
    so_the_bhyt: _lastCheckedBhyt.so_the_bhyt,
    noi_dk_kcb: document.getElementById('bhyt_noi_dk')?.value.trim() || null,
    ngay_bat_dau: document.getElementById('bhyt_tu_ngay')?.value || null,
    ngay_het_han: document.getElementById('bhyt_den_ngay')?.value || null,
  });
  toast(r.message, r.success);
  if (r.success) init();
}
async function provisionAppAccountPortal() {
  const bnId = +document.getElementById('wk_patient').value;
  if (!bnId) return toast('Hãy tìm và chọn bệnh nhân trước', false);
  const r = await api(`/le-tan/benh-nhan/${bnId}/cap-tai-khoan`, 'POST', {});
  toast(r.message, r.success);
}
async function editIdentityPortal() {
  const bnId = +document.getElementById('wk_patient').value;
  if (!bnId) return toast('Hãy tìm và chọn bệnh nhân trước', false);
  const ho = prompt('Họ bệnh nhân:');
  const ten = prompt('Tên bệnh nhân:');
  const cccd = prompt('Số CCCD mới:');
  const reason = prompt('Lý do điều chỉnh định danh:', 'Đối chiếu CCCD tại quầy');
  if (!ho || !ten || !cccd || !reason) return;
  const r = await api(`/le-tan/benh-nhan/${bnId}/dinh-danh`, 'PATCH', { ho, ten, cccd, ly_do_dieu_chinh: reason });
  toast(r.message, r.success);
}
function printSlip(maLk) {
  const item = (window._todayAppointments || []).find(x => x.MaLichKham === maLk);
  if (!item) return;
  _lastBookedWalkin = {
    ...item,
    lo_trinh_kham: [
      { buoc: 1, dia_diem: 'Quầy Lễ tân', noi_dung: `Nhận Sổ khám bệnh & Phiếu STT #${item.SoThuTu ?? '-'}` },
      { buoc: 2, dia_diem: 'Bàn Điều dưỡng / Sinh hiệu', noi_dung: 'Đo huyết áp, nhiệt độ, mạch, SpO2 trước khi vào khám' },
      { buoc: 3, dia_diem: item.TenPhong || 'Phòng khám', noi_dung: `Chờ gọi số #${item.SoThuTu ?? '-'} và vào khám với BS. ${item.TenBacSi || ''}` },
      { buoc: 4, dia_diem: 'Khu Cận lâm sàng (nếu có)', noi_dung: `Thực hiện XN / CĐHA theo chỉ định rồi quay lại ${item.TenPhong || 'phòng khám'}` },
      { buoc: 5, dia_diem: 'Quầy Thu ngân', noi_dung: item.BHYT ? 'Đối chiếu BHYT & thanh toán phần đồng chi trả' : 'Thanh toán viện phí / dịch vụ & nhận biên lai' },
      { buoc: 6, dia_diem: 'Quầy Dược', noi_dung: 'Nộp toa thuốc để nhận thuốc và nghe hướng dẫn sử dụng' },
    ],
  };
  printWalkinGuide();
}
function selectAdmitLk(maLk) {
  setAdmitMode('visit');
  document.getElementById('nv_lk').value = maLk;
  const sel = document.getElementById('nv_lk_select');
  if (sel && Array.from(sel.options).some(o => o.value === String(maLk))) sel.value = String(maLk);
  document.getElementById('nv_source').value = 'ngoai_tru';
  renderAdmitSummary();
  if (typeof navRoleSection === 'function') navRoleSection('sec-lt-admit');
  toast(`Đã chọn lịch khám #${maLk} để làm thủ tục nhập viện`, true);
}

async function lookupCheckInPortal() {
  const q = document.getElementById('qr_input').value.trim();
  const box = document.getElementById('checkinLookupBox');
  if (!q) return toast('Nhập SĐT, CCCD hoặc #Mã LK', false);
  const r = await api('/le-tan/tra-cuu-check-in?q=' + encodeURIComponent(q));
  const list = r?.data || [];
  box.classList.remove('hidden');
  if (!r.success || list.length === 0) {
    box.innerHTML = `<div class="text-amber-800 font-semibold">${r.message || 'Không tìm thấy lịch đặt phù hợp.'} — Nếu là bệnh nhân vãng lai chưa đặt trước, hãy chuyển sang mục <strong>1b. Đặt lịch tại quầy</strong>.</div>`;
    return;
  }
  box.innerHTML = `<div class="font-bold text-[#0F4C81] mb-2">Tìm thấy ${list.length} lịch đặt — Bệnh nhân đã được cấp STT trực tiếp, có thể vào thẳng phòng khám:</div>` +
    list.map(item => `
      <div class="p-3 rounded-xl bg-white border border-blue-200 mb-2">
        ${!item.is_today ? `<div class="mb-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold">Lưu ý: Lịch này thuộc ngày ${item.Ngay}, không phải hôm nay!</div>` : ''}
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="font-bold text-sm text-slate-900">${item.TenBenhNhan || ''} <span class="text-xs font-normal text-slate-500">(#LK ${item.MaLichKham})</span> ${item.SoThuTu != null ? `<span class="ml-1 px-2.5 py-0.5 rounded-lg bg-[#0F4C81] text-white font-extrabold text-xs">STT #${item.SoThuTu}</span>` : ''}</div>
            <div class="text-slate-600">SĐT: <b>${item.sdt || '-'}</b> • CCCD: <b>${item.cccd || 'Chưa có'}</b> • BHYT: <b>${item.BHYT || 'Không'}</b> ${item.co_giay_chuyen_tuyen ? '<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-bold">Chuyển tuyến</span>' : ''}</div>
            <div class="text-slate-700">Phòng: <b>${item.TenPhong || 'Chờ phòng'}</b> • BS. <b>${item.TenBacSi || ''}</b> (${item.ChuyenKhoa || ''}) • Ca: <b>${item.TenCa || ''}</b> (${item.Ngay || ''})</div>
            <div class="text-slate-600">Lý do: ${escHtml(item.ly_do_kham || '-')} • Thanh toán: <b>${item.TrangThaiThanhToan === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán'}</b>${item.trang_thai_coc === 'da_thu' ? ' (Đã cọc ' + Number(item.tien_coc || 0).toLocaleString('vi-VN') + 'đ)' : ''}</div>
          </div>
          <div class="flex flex-wrap gap-1.5 items-center">
            <button onclick="printSlip(${item.MaLichKham})" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">In phiếu STT</button>
            <button onclick="printFullMedicalBook(${item.MaBenhNhan})" class="px-3 py-2 rounded-xl border border-teal-400 text-teal-700 font-semibold hover:bg-teal-50">In Sổ khám</button>
          </div>
        </div>
      </div>`).join('');
}

async function confirmLookupCheckIn(maLk) {
  const r = await api(`/admin/lich-kham/${maLk}/check-in`, 'POST');
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    document.getElementById('qr_input').value = '';
    document.getElementById('checkinLookupBox').classList.add('hidden');
    await init();
    printSlip(maLk);
  }
}
let _wkPatients = [];
let _wkSchedules = [];
let _wkServices = [];
let _lastBookedWalkin = null;

function pickSymptom(text, suggestedSpecialty) {
  document.getElementById('wk_reason').value = text;
  const specs = [...new Set(_wkSchedules.map(s => s.ChuyenKhoa).filter(Boolean))];
  if (suggestedSpecialty && specs.includes(suggestedSpecialty)) {
    onSelectWalkinSpecialty(suggestedSpecialty);
  }
  renderWalkinSummary();
}

function parseNewPatientCccdQr() {
  const raw = (document.getElementById('new_cccd_qr')?.value || '').trim();
  const parts = raw.split('|');
  if (parts.length < 6) return toast('Chuỗi QR CCCD không đúng chuẩn (cần phân tách bởi dấu |)', false);
  document.getElementById('new_cccd').value = parts[0].trim();
  const tokens = parts[2].trim().split(/\s+/).filter(Boolean);
  if (tokens.length >= 2) {
    document.getElementById('new_ten').value = tokens[tokens.length - 1];
    document.getElementById('new_ho').value = tokens.slice(0, -1).join(' ');
  } else if (tokens.length === 1) {
    document.getElementById('new_ten').value = tokens[0];
  }
  const dob = parts[3].trim();
  if (/^\d{8}$/.test(dob)) {
    document.getElementById('new_ngaysinh').value = `${dob.slice(4,8)}-${dob.slice(2,4)}-${dob.slice(0,2)}`;
  }
  if (['Nam', 'Nữ', 'Khác'].includes(parts[4].trim())) {
    document.getElementById('new_gioitinh').value = parts[4].trim();
  }
  document.getElementById('new_diachi').value = parts[5].trim();
  toast('Đã tách thông tin từ QR CCCD!', true);
}

async function loadWalkinSchedules() {
  const dateEl = document.getElementById('wk_date');
  const today = new Date().toISOString().slice(0, 10);
  if (!dateEl.value) dateEl.value = today;
  let d = dateEl.value;
  let res = await api(`/lich-kham/available?ngay_bat_dau=${d}&ngay_ket_thuc=${d}&kenh=quay`);
  let list = res?.data || [];
  if (list.length === 0 && d === today) {
    const tmr = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
    const res2 = await api(`/lich-kham/available?ngay_bat_dau=${tmr}&ngay_ket_thuc=${tmr}&kenh=quay`);
    if ((res2?.data || []).length > 0) {
      dateEl.value = tmr;
      list = res2.data;
      const autoEl = document.getElementById('wk_auto_checkin');
      if (autoEl) autoEl.checked = false;
    }
  }
  _wkSchedules = list;

  // Tải dịch vụ khám từ DB (ưu tiên loai=kham)
  if (_wkServices.length === 0) {
    let svRes = await api('/dich-vu/bang-gia?loai=kham');
    let svList = svRes?.data || [];
    if (svList.length === 0) {
      svRes = await api('/dich-vu/bang-gia');
      svList = svRes?.data || [];
    }
    _wkServices = svList;
  }

  // Xây dựng danh sách chuyên khoa kèm số phòng đang mở
  const specCounts = {};
  for (const s of list) {
    if (s.ChuyenKhoa) specCounts[s.ChuyenKhoa] = (specCounts[s.ChuyenKhoa] || 0) + 1;
  }
  const specs = Object.keys(specCounts);
  const specEl = document.getElementById('wk_specialty');
  const prevSpec = specEl.value;
  specEl.innerHTML = `<option value="">-- Tất cả chuyên khoa (${specs.length}) --</option>` +
    specs.map(sp => `<option value="${sp}">${sp} (${specCounts[sp]} ca)</option>`).join('');
  if (prevSpec && specs.includes(prevSpec)) specEl.value = prevSpec;

  renderWalkinSpecialtyChips(specCounts);
  renderWalkinServicesDropdown(specEl.value);
  filterWalkinSchedules();
}

function renderWalkinSpecialtyChips(specCounts) {
  const box = document.getElementById('wk_specialty_chips');
  if (!box) return;
  const cur = document.getElementById('wk_specialty')?.value || '';
  const entries = Object.entries(specCounts || {});
  box.innerHTML = `<button type="button" onclick="onSelectWalkinSpecialty('')" class="px-2.5 py-1 rounded-full border text-[11px] font-semibold ${!cur ? 'bg-[#0F4C81] text-white border-[#0F4C81]' : 'bg-white text-slate-700 hover:bg-blue-50'}">Tất cả (${_wkSchedules.length})</button>` +
    entries.map(([sp, cnt]) => {
      const active = cur === sp;
      return `<button type="button" onclick="onSelectWalkinSpecialty('${sp.replace(/'/g, "\\'")}')" class="px-2.5 py-1 rounded-full border text-[11px] font-semibold ${active ? 'bg-[#0F4C81] text-white border-[#0F4C81]' : 'bg-white text-slate-700 hover:bg-blue-50'}">${sp} (${cnt})</button>`;
    }).join('');
}

function onSelectWalkinSpecialty(sp) {
  const specEl = document.getElementById('wk_specialty');
  if (specEl) specEl.value = sp;
  const specCounts = {};
  for (const s of _wkSchedules) {
    if (s.ChuyenKhoa) specCounts[s.ChuyenKhoa] = (specCounts[s.ChuyenKhoa] || 0) + 1;
  }
  renderWalkinSpecialtyChips(specCounts);
  renderWalkinServicesDropdown(sp);
  filterWalkinSchedules();
}

function renderWalkinServicesDropdown(selectedSpec) {
  const svEl = document.getElementById('wk_service');
  if (!svEl) return;
  const prev = svEl.value;
  const matching = selectedSpec
    ? _wkServices.filter(sv => (sv.TenKhoa || '').toLowerCase() === selectedSpec.toLowerCase())
    : [];
  const ordered = matching.length > 0
    ? [...matching, ..._wkServices.filter(sv => !matching.includes(sv))]
    : _wkServices;
  svEl.innerHTML = '<option value="">-- Khám lâm sàng tiêu chuẩn --</option>' +
    ordered.map(sv => `<option value="${sv.MaDichVu}">${sv.TenDichVu} — ${Number(sv.Gia || 0).toLocaleString('vi-VN')}đ${sv.TenKhoa ? ' (' + sv.TenKhoa + ')' : ''}</option>`).join('');
  if (matching.length > 0) {
    svEl.value = String(matching[0].MaDichVu);
  } else if (prev && Array.from(svEl.options).some(o => o.value === prev)) {
    svEl.value = prev;
  }
}

function filterWalkinSchedules() {
  const sp = document.getElementById('wk_specialty')?.value || '';
  const sh = document.getElementById('wk_shift_filter')?.value || '';
  const list = _wkSchedules.filter(s => {
    if (sp && s.ChuyenKhoa !== sp) return false;
    if (sh && !(s.TenCa || '').includes(sh)) return false;
    return true;
  });

  const hiddenEl = document.getElementById('wk_schedule');
  const prevSch = hiddenEl.value;
  const selectedId = (prevSch && list.some(s => String(s.MaLichLamViec) === prevSch))
    ? prevSch
    : (list.length > 0 ? String(list[0].MaLichLamViec) : '');
  hiddenEl.value = selectedId;

  const grid = document.getElementById('wk_room_grid');
  if (!grid) return;
  if (list.length === 0) {
    grid.innerHTML = '<div class="md:col-span-3 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-semibold text-center">Không còn phòng khám trống cho bộ lọc hiện tại. Hãy chọn ngày hoặc chuyên khoa khác.</div>';
  } else {
    grid.innerHTML = list.map(s => {
      const active = String(s.MaLichLamViec) === selectedId;
      return `<button type="button" onclick="selectWalkinSchedule(${s.MaLichLamViec})"
        class="text-left p-3 rounded-xl border transition ${active ? 'bg-blue-50 border-[#0F4C81] ring-1 ring-[#0F4C81]' : 'bg-white border-slate-200 hover:border-blue-300'}">
        <div class="flex items-center justify-between gap-1 mb-1">
          <span class="font-extrabold text-[#0F4C81] text-xs">${s.TenPhong || 'Phòng khám'}</span>
          <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${shiftBadgeCls(s.TenCa)}">${s.TenCa}</span>
        </div>
        <div class="font-bold text-slate-800">BS. ${s.TenBacSi}</div>
        <div class="text-[11px] text-slate-600">${s.ChuyenKhoa || 'Đa khoa'}</div>
        <div class="mt-1 flex items-center justify-between text-[11px]">
          <span class="text-slate-500">${(s.GioBatDau || '').slice(0,5)} - ${(s.GioKetThuc || '').slice(0,5)}</span>
          <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Còn ${s.SoChoTrong} chỗ</span>
        </div>
      </button>`;
    }).join('');
  }
  renderWalkinSummary();
}

function selectWalkinSchedule(llvId) {
  document.getElementById('wk_schedule').value = String(llvId);
  filterWalkinSchedules();
}

function renderWalkinSummary() {
  const box = document.getElementById('wk_summary_box');
  if (!box) return;
  const bnId = +document.getElementById('wk_patient').value;
  const p = _wkPatients.find(x => x.MaBenhNhan == bnId);
  const llvId = +document.getElementById('wk_schedule').value;
  const s = _wkSchedules.find(x => x.MaLichLamViec == llvId);
  const svId = +document.getElementById('wk_service').value;
  const sv = _wkServices.find(x => x.MaDichVu == svId);
  const ht = document.getElementById('wk_hinh_thuc')?.value || 'dich_vu';
  const htLabel = ht === 'bhyt' ? 'Khám BHYT' : (ht === 'theo_yeu_cau' ? 'Khám Theo yêu cầu' : 'Khám Dịch vụ');
  const reason = (document.getElementById('wk_reason')?.value || '').trim();
  const prio = document.getElementById('wk_priority')?.value || 'Thường';

  box.innerHTML = `<div class="font-bold text-[#0F4C81] mb-1">TÓM TẮT PHIẾU TIẾP NHẬN (ĐỒNG BỘ DATABASE)</div>
    <div class="grid md:grid-cols-2 gap-x-4 gap-y-0.5 text-[11.5px]">
      <div>• <b>Bệnh nhân:</b> ${p ? p.HoTen + ' (' + (p.sdt || '-') + ')' : '<span class="text-amber-700">Chưa chọn bệnh nhân</span>'}</div>
      <div>• <b>Sổ khám bệnh:</b> ${p ? (p.ma_so_kham || 'Sẽ tự động cấp mới khi đặt') : '-'}</div>
      <div>• <b>Triệu chứng:</b> ${reason || '<span class="text-amber-700">Chưa nhập lý do khám</span>'}</div>
      <div>• <b>Hình thức / Ưu tiên:</b> ${htLabel} • ${prio}</div>
      <div>• <b>Khoa / Dịch vụ:</b> ${s?.ChuyenKhoa || '-'} • ${sv ? sv.TenDichVu + ' (' + Number(sv.Gia).toLocaleString('vi-VN') + 'đ)' : 'Khám lâm sàng tiêu chuẩn'}</div>
      <div>• <b>Phòng chỉ định:</b> ${s ? '<b class="text-[#0F4C81]">' + (s.TenPhong || 'Phòng khám') + '</b> · BS. ' + s.TenBacSi + ' (' + s.TenCa + ')' : '<span class="text-amber-700">Chưa chọn phòng</span>'}</div>
    </div>`;
}

async function searchWalkinPatient() {
  const q = document.getElementById('wk_search').value.trim();
  const res = await api('/le-tan/benh-nhan?q=' + encodeURIComponent(q));
  _wkPatients = res?.data || [];
  document.getElementById('wk_patient').innerHTML = _wkPatients.length === 0
    ? '<option value="">-- Không tìm thấy BN, hãy tạo mới bên dưới --</option>'
    : _wkPatients.map(p => `<option value="${p.MaBenhNhan}">#${p.MaBenhNhan} - ${p.HoTen} (${p.sdt || ''} ${p.cccd || ''})</option>`).join('');
  onSelectWalkinPatient();
}

function onSelectWalkinPatient() {
  const id = +document.getElementById('wk_patient').value;
  const box = document.getElementById('wk_book_box');
  const p = _wkPatients.find(x => x.MaBenhNhan == id);
  if (!p) { box.classList.add('hidden'); renderWalkinSummary(); return; }
  box.classList.remove('hidden');
  const hasBook = !!p.ma_so_kham;
  document.getElementById('wk_hinh_thuc').value = p.BHYT ? 'bhyt' : 'dich_vu';
  box.innerHTML = `
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div class="space-y-0.5">
        <div class="font-bold text-sm text-slate-900">${p.HoTen} <span class="text-xs font-normal text-slate-500">(#BN ${p.MaBenhNhan})</span></div>
        <div class="text-slate-600">Ngày sinh: <b>${p.ngaysinh || '-'}</b> • GT: <b>${p.gioitinh || '-'}</b> • SĐT: <b>${p.sdt || '-'}</b> • CCCD: <b>${p.cccd || 'Chưa có'}</b></div>
        <div class="text-slate-600">BHYT: <b class="${p.BHYT ? 'text-emerald-700' : 'text-slate-500'}">${p.BHYT || 'Không có (Dịch vụ)'}</b> • Địa chỉ: ${p.diachi || '-'}</div>
        <div class="${hasBook ? 'text-emerald-700' : 'text-amber-700'} font-bold mt-1">
          ${hasBook ? '✓ Đã có Sổ khám bệnh: ' + p.ma_so_kham + ' (Cấp ngày ' + (p.ngay_cap_so || '-') + ')' : '⚠ Chưa có Sổ khám bệnh — Cần tạo sổ mới (hoặc tự cấp khi đặt)'}
        </div>
      </div>
      <div class="flex flex-wrap gap-1.5">
        ${!hasBook
          ? `<button onclick="registerBookPortal(${p.MaBenhNhan}, false)" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold">Tạo Sổ khám bệnh mới</button>`
          : `<button onclick="registerBookPortal(${p.MaBenhNhan}, true)" class="px-3 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-semibold">Cấp lại sổ (mất sổ)</button>`}
        <button onclick="printFullMedicalBook(${p.MaBenhNhan})" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold">In Sổ khám bệnh</button>
        ${hasBook ? `<button onclick="printMedicalBookCover(${p.MaBenhNhan})" class="px-3 py-1.5 rounded-lg border font-semibold hover:bg-slate-50">In bìa Sổ</button>` : ''}
      </div>
    </div>
    <div class="grid md:grid-cols-4 gap-2 pt-2 border-t border-slate-100">
      <input id="wk_nhom_mau" value="${p.nhom_mau || ''}" placeholder="Nhóm máu (A/B/O/AB)" class="px-2.5 py-1.5 rounded-lg border bg-slate-50">
      <input id="wk_di_ung" value="${p.tien_su_di_ung || ''}" placeholder="Tiền sử dị ứng thuốc / thức ăn" class="px-2.5 py-1.5 rounded-lg border bg-slate-50">
      <input id="wk_tien_su" value="${p.tien_su_benh || ''}" placeholder="Bệnh nền / Tiền sử bệnh" class="px-2.5 py-1.5 rounded-lg border bg-slate-50">
      <button type="button" onclick="registerBookPortal(${p.MaBenhNhan}, false)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold hover:bg-slate-700">Lưu thông tin Sổ khám</button>
    </div>`;
  renderWalkinSummary();
}

async function registerBookPortal(bnId, isReissue = false) {
  let lyDo = null;
  if (isReissue) {
    lyDo = prompt('Nhập lý do cấp lại Sổ khám bệnh:', 'Bệnh nhân mất sổ / quên mang sổ');
    if (lyDo === null) return;
  }
  const payload = {
    nhom_mau: document.getElementById('wk_nhom_mau')?.value.trim() || null,
    tien_su_di_ung: document.getElementById('wk_di_ung')?.value.trim() || null,
    tien_su_benh: document.getElementById('wk_tien_su')?.value.trim() || null,
  };
  if (isReissue) {
    payload.cap_lai = true;
    payload.ly_do_cap_lai = lyDo;
  }
  const r = await api(`/le-tan/benh-nhan/${bnId}/so-kham-benh`, 'POST', payload);
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    const p = _wkPatients.find(x => x.MaBenhNhan == bnId);
    if (p && r.data) {
      p.ma_so_kham = r.data.ma_so_kham;
      p.ngay_cap_so = r.data.ngay_cap;
      p.nhom_mau = r.data.nhom_mau;
      p.tien_su_di_ung = r.data.tien_su_di_ung;
      p.tien_su_benh = r.data.tien_su_benh;
    }
    onSelectWalkinPatient();
  }
}

function resetWalkinForm() {
  document.getElementById('wk_reason').value = '';
  document.getElementById('wk_priority').value = '';
  document.getElementById('walkinResult').classList.add('hidden');
  renderWalkinSummary();
}

async function printFullMedicalBook(bnId) {
  if (!bnId) return toast('Chưa chọn bệnh nhân để in Sổ khám bệnh', false);
  const res = await api(`/so-kham-benh/benh-nhan/${bnId}`);
  if (!res?.success || !res?.data) {
    return toast(res?.message || 'Không tải được dữ liệu Sổ khám bệnh', false);
  }
  const { so_kham_benh: skb, benh_nhan: bn, lich_su_kham: visits = [] } = res.data;
  const fullName = `${bn?.ho || ''} ${bn?.ten || ''}`.trim();

  // Cập nhật lại trạng thái đã có sổ nếu vừa tự cấp
  const p = _wkPatients.find(x => x.MaBenhNhan == bnId);
  if (p && skb?.ma_so_kham) {
    p.ma_so_kham = skb.ma_so_kham;
    p.ngay_cap_so = skb.ngay_cap;
    onSelectWalkinPatient();
  }

  const visitsHtml = visits.length === 0
    ? '<tr><td colspan="5" style="text-align:center;color:#64748b;padding:12px">Chưa có lịch sử khám bệnh trước đây.</td></tr>'
    : visits.slice(0, 15).map((v, idx) => {
        const vitals = [
          v.nhiet_do ? `T: ${v.nhiet_do}°C` : '',
          v.huyet_ap_tam_thu ? `HA: ${v.huyet_ap_tam_thu}/${v.huyet_ap_tam_truong || '-'}` : '',
          v.nhip_tim ? `Mạch: ${v.nhip_tim}` : '',
          v.spo2 ? `SpO2: ${v.spo2}%` : '',
          v.bmi ? `BMI: ${v.bmi}` : '',
        ].filter(Boolean).join(' · ');
        const meds = (v.don_thuoc || []).map(m => `${m.TenThuoc} (SL: ${m.SoLuong} ${m.DonViTinh || ''}${m.LieuDung ? ' — ' + m.LieuDung : ''})`).join('<br>');
        const cls = (v.can_lam_sang || []).map(c => `${c.TenDichVu}: ${c.KetQua || c.ChiSo || 'Đang chờ'}`).join('<br>');
        return `<tr>
          <td>${idx + 1}</td>
          <td><strong>${(v.Ngay || '').slice(0, 10)}</strong><br><span style="color:#475569">${v.TenCa || ''} · LK #${v.MaLichKham}</span></td>
          <td><strong>${v.ChuyenKhoa || 'Đa khoa'}</strong><br>BS. ${v.TenBacSi || ''}${vitals ? '<br><span style="font-size:11px;color:#0f766e">' + vitals + '</span>' : ''}</td>
          <td>${v.ma_icd10_chinh ? '<strong>[' + v.ma_icd10_chinh + ']</strong> ' : ''}${v.ChanDoan || 'Chưa có kết luận'}${v.HuongDieuTri ? '<br><em>Hướng ĐT: ' + v.HuongDieuTri + '</em>' : ''}${v.ngay_tai_kham ? '<br>Tái khám: ' + v.ngay_tai_kham : ''}</td>
          <td>${cls ? '<div><strong>CLS:</strong><br>' + cls + '</div>' : ''}${meds ? '<div style="margin-top:4px"><strong>Đơn thuốc:</strong><br>' + meds + '</div>' : (!cls ? '-' : '')}</td>
        </tr>`;
      }).join('');

  const w = window.open('', '_blank', 'width=920,height=780');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in', false);
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Sổ Khám Bệnh - ${skb?.ma_so_kham || ''}</title>
    <style>
      body{font-family:Arial,sans-serif;padding:26px;color:#0f172a;font-size:13px;line-height:1.45}
      .header{text-align:center;border-bottom:2px solid #0F4C81;padding-bottom:10px;margin-bottom:14px}
      .header h1{margin:0;color:#0F4C81;font-size:20px;letter-spacing:.5px}
      .header h2{margin:4px 0 0;font-size:16px}
      .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px}
      .card{border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px}
      .card h3{margin:0 0 6px;font-size:12.5px;color:#0F4C81;text-transform:uppercase;border-bottom:1px solid #e2e8f0;padding-bottom:4px}
      .row{margin:3px 0}
      table{width:100%;border-collapse:collapse;font-size:12px;margin-top:8px}
      th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left;vertical-align:top}
      th{background:#f1f5f9;color:#334155}
      .sign{display:flex;justify-content:space-between;margin-top:24px;text-align:center;font-size:12px}
      @media print{body{padding:12px}}
    </style></head><body>
    <div class="header">
      <h1>BỆNH VIỆN ĐA KHOA MEDICORE</h1>
      <h2>SỔ KHÁM BỆNH ĐIỆN TỬ</h2>
      <div style="margin-top:4px;font-size:12px;color:#475569">Mã sổ: <strong>${skb?.ma_so_kham || ''}</strong> &nbsp;|&nbsp; Mã BN: <strong>#${bn?.MaBenhNhan || ''}</strong> &nbsp;|&nbsp; Ngày cấp: <strong>${skb?.ngay_cap || ''}</strong></div>
    </div>
    <div class="grid">
      <div class="card">
        <h3>1. Thông tin hành chính</h3>
        <div class="row"><strong>Họ và tên:</strong> ${fullName}</div>
        <div class="row"><strong>Ngày sinh / Giới tính:</strong> ${bn?.ngaysinh || '-'} / ${bn?.gioitinh || '-'}</div>
        <div class="row"><strong>Số CCCD:</strong> ${bn?.cccd || 'Chưa cập nhật'}</div>
        <div class="row"><strong>Số điện thoại:</strong> ${bn?.sdt || '-'}</div>
        <div class="row"><strong>Số thẻ BHYT:</strong> ${bn?.BHYT || 'Khám dịch vụ'}</div>
        <div class="row"><strong>Địa chỉ:</strong> ${bn?.diachi || '-'}</div>
      </div>
      <div class="card">
        <h3>2. Thông tin y khoa nền</h3>
        <div class="row"><strong>Nhóm máu:</strong> ${skb?.nhom_mau || 'Chưa xác định'}</div>
        <div class="row"><strong>Tiền sử dị ứng:</strong> ${skb?.tien_su_di_ung || 'Chưa ghi nhận'}</div>
        <div class="row"><strong>Bệnh nền / Tiền sử bệnh:</strong> ${skb?.tien_su_benh || 'Chưa ghi nhận'}</div>
        <div class="row"><strong>Liên hệ khẩn cấp:</strong> ${skb?.nguoi_lien_he_khan || '-'} ${skb?.sdt_khan_cap ? '(' + skb.sdt_khan_cap + ')' : ''}</div>
        ${skb?.ghi_chu ? `<div class="row"><strong>Ghi chú cấp/cấp lại sổ:</strong><br>${String(skb.ghi_chu).replace(/\n/g, '<br>')}</div>` : ''}
      </div>
    </div>
    <h3 style="margin:10px 0 4px;color:#0F4C81;font-size:13.5px;text-transform:uppercase">3. Lịch sử khám bệnh, Cận lâm sàng &amp; Đơn thuốc (${visits.length} lần)</h3>
    <table>
      <thead><tr><th style="width:32px">#</th><th style="width:110px">Ngày / Ca</th><th style="width:170px">Khoa · Bác sĩ · Sinh hiệu</th><th>Chẩn đoán &amp; Hướng điều trị</th><th>Cận lâm sàng &amp; Đơn thuốc</th></tr></thead>
      <tbody>${visitsHtml}</tbody>
    </table>
    <div class="sign">
      <div><strong>Bệnh nhân / Người nhà</strong><br><em>(Ký, ghi rõ họ tên)</em></div>
      <div><strong>Quầy Lễ tân Tiếp nhận</strong><br><em>In ngày ${new Date().toLocaleDateString('vi-VN')}</em></div>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

function printMedicalBookCover(bnId) {
  const p = _wkPatients.find(x => x.MaBenhNhan == bnId);
  if (!p) return;
  const w = window.open('', '_blank', 'width=640,height=520');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in', false);
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Bìa Sổ Khám Bệnh</title>
    <style>body{font-family:Arial,sans-serif;padding:32px;border:2px solid #0F4C81;margin:20px;border-radius:12px}h2{color:#0F4C81;text-align:center;margin-bottom:4px}.sub{text-align:center;color:#475569;margin-bottom:20px}.row{margin:8px 0;font-size:14px}</style>
    </head><body>
    <h2>BỆNH VIỆN ĐA KHOA MEDICORE</h2>
    <div class="sub"><strong>SỔ KHÁM BỆNH</strong> — Mã sổ: <strong>${p.ma_so_kham || ''}</strong></div>
    <div class="row"><strong>Họ và tên:</strong> ${p.HoTen || ''}</div>
    <div class="row"><strong>Ngày sinh / Giới tính:</strong> ${p.ngaysinh || '-'} / ${p.gioitinh || '-'}</div>
    <div class="row"><strong>Số CCCD:</strong> ${p.cccd || '-'} &nbsp;|&nbsp; <strong>SĐT:</strong> ${p.sdt || '-'}</div>
    <div class="row"><strong>Số thẻ BHYT:</strong> ${p.BHYT || 'Khám dịch vụ'}</div>
    <div class="row"><strong>Địa chỉ:</strong> ${p.diachi || '-'}</div>
    <div class="row"><strong>Ngày cấp / Cấp lại:</strong> ${p.ngay_cap_so || new Date().toISOString().slice(0,10)}</div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

async function createWalkinPatient() {
  const ho = document.getElementById('new_ho').value.trim();
  const ten = document.getElementById('new_ten').value.trim();
  const sdt = document.getElementById('new_sdt').value.trim();
  if (!ho || !ten || !sdt) return toast('Vui lòng nhập Họ, Tên và Số điện thoại', false);
  const r = await api('/le-tan/benh-nhan', 'POST', {
    ho,
    ten,
    sdt,
    cccd: document.getElementById('new_cccd').value.trim() || null,
    ngaysinh: document.getElementById('new_ngaysinh')?.value || null,
    gioitinh: document.getElementById('new_gioitinh')?.value || 'Nam',
    BHYT: document.getElementById('new_bhyt')?.value.trim() || null,
    diachi: document.getElementById('new_diachi')?.value.trim() || null,
  });
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    document.getElementById('wk_search').value = sdt;
    searchWalkinPatient();
  }
}

async function bookWalkIn() {
  const bnId = +document.getElementById('wk_patient').value;
  const llvId = +document.getElementById('wk_schedule').value;
  const reason = document.getElementById('wk_reason').value.trim();
  if (!bnId || !llvId || !reason) {
    toast('Vui lòng chọn bệnh nhân, phòng/bác sĩ và nhập lý do khám.', false);
    return;
  }
  const svId = document.getElementById('wk_service').value;
  const prio = document.getElementById('wk_priority').value;
  const r = await api('/le-tan/dat-lich-quay', 'POST', {
    ma_benh_nhan: bnId,
    ma_lich_lam_viec: llvId,
    ly_do_kham: reason,
    hinh_thuc_kham: document.getElementById('wk_hinh_thuc').value,
    ...(svId ? { ma_dich_vu: +svId } : {}),
    tu_dong_check_in: document.getElementById('wk_auto_checkin').checked,
    ...(prio ? { doi_tuong_uu_tien: prio } : {}),
  });
  toast(r.message, r.success);
  if (r.success && r.data) {
    _lastBookedWalkin = r.data;
    const d = r.data;
    const stepsHtml = (d.lo_trinh_kham || []).map(s =>
      `<li class="p-2 rounded-lg bg-white border border-emerald-200"><strong>Bước ${s.buoc} — ${s.dia_diem}:</strong> ${s.noi_dung}</li>`
    ).join('');
    const resBox = document.getElementById('walkinResult');
    resBox.classList.remove('hidden');
    resBox.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
        <div class="font-bold text-sm text-emerald-800">
          Tiếp nhận thành công • STT #${d.SoThuTu ?? '-'} • Phòng: ${d.TenPhong || '-'} (BS. ${d.TenBacSi || ''})
        </div>
        <button onclick="printWalkinGuide()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold">
          In phiếu hướng dẫn lộ trình
        </button>
      </div>
      <div class="mb-2 text-slate-700">
        Sổ khám bệnh: <strong>${d.ma_so_kham || '-'}</strong> • Mã LK: <strong>#${d.MaLichKham}</strong> • Ca: <strong>${d.TenCa || ''} (${d.gio_bat_dau || ''})</strong>
        ${d.TenDichVu ? ' • Dịch vụ: <strong>' + d.TenDichVu + ' (' + Number(d.TongTien || 0).toLocaleString('vi-VN') + 'đ)</strong>' : ''}
      </div>
      <ul class="grid md:grid-cols-2 gap-1.5">${stepsHtml}</ul>`;
    init();
  }
}

function printWalkinGuide() {
  const d = _lastBookedWalkin;
  if (!d) return;
  const rows = (d.lo_trinh_kham || []).map(s =>
    `<tr><td>Bước ${s.buoc}</td><td><strong>${s.dia_diem}</strong></td><td>${s.noi_dung}</td></tr>`
  ).join('');
  const w = window.open('', '_blank', 'width=820,height=700');
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Phiếu Hướng Dẫn Khám Bệnh</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;color:#111}h2{margin:0 0 8px;color:#0F4C81}.box{border:1px solid #cbd5e1;padding:12px;border-radius:8px;margin-bottom:14px}table{width:100%;border-collapse:collapse;font-size:13px}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left}th{background:#f1f5f9}</style>
    </head><body>
    <h2>BỆNH VIỆN MEDICORE — PHIẾU TIẾP NHẬN & LỘ TRÌNH KHÁM</h2>
    <div class="box">
      <div><strong>Số thứ tự:</strong> #${d.SoThuTu ?? '-'} &nbsp;|&nbsp; <strong>Sổ khám bệnh:</strong> ${d.ma_so_kham || '-'} &nbsp;|&nbsp; <strong>Mã lịch khám:</strong> #${d.MaLichKham}</div>
      <div><strong>Bệnh nhân:</strong> ${d.TenBenhNhan || ''} &nbsp;|&nbsp; <strong>SĐT:</strong> ${d.sdt || '-'} &nbsp;|&nbsp; <strong>BHYT:</strong> ${d.BHYT || 'Khám dịch vụ'}</div>
      <div><strong>Phòng khám cần đến:</strong> ${d.TenPhong || '-'} &nbsp;|&nbsp; <strong>Bác sĩ:</strong> BS. ${d.TenBacSi || ''} (${d.ChuyenKhoa || ''})</div>
      <div><strong>Ca khám:</strong> ${d.TenCa || ''} (${d.Ngay || ''} • ${d.gio_bat_dau || ''})</div>
    </div>
    <h3>Lộ trình hoàn thành việc khám</h3>
    <table><thead><tr><th>Bước</th><th>Địa điểm / Phòng</th><th>Nội dung cần thực hiện</th></tr></thead><tbody>${rows}</tbody></table>
    <p style="margin-top:12px;font-size:12px;color:#475569">Vui lòng giữ phiếu này cho đến khi hoàn tất nhận thuốc và ra về.</p>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}
async function ci(id) { const r = await api(`/admin/lich-kham/${id}/check-in`, 'POST'); toast(r.message, r.success); init(); }
async function late(id) { const r = await api(`/admin/lich-kham/${id}/den-tre`, 'POST'); toast(r.message, r.success); init(); }
async function co(id) { const r = await api(`/admin/lich-kham/${id}/check-out`, 'PATCH'); toast(r.message, r.success); init(); }
let _admitMode = 'direct'; // direct | visit
let _admitPatients = [];
let _lastAdmitResult = null;

function setAdmitMode(mode) {
  _admitMode = mode;
  document.getElementById('nvDirectBox')?.classList.toggle('hidden', mode !== 'direct');
  document.getElementById('nvVisitBox')?.classList.toggle('hidden', mode !== 'visit');
  const dBtn = document.getElementById('nvModeDirectBtn');
  const vBtn = document.getElementById('nvModeVisitBtn');
  if (dBtn && vBtn) {
    dBtn.className = mode === 'direct' ? 'px-3 py-1.5 rounded-lg bg-red-600 text-white font-bold' : 'px-3 py-1.5 rounded-lg bg-white border font-semibold text-slate-700';
    vBtn.className = mode === 'visit' ? 'px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold' : 'px-3 py-1.5 rounded-lg bg-white border font-semibold text-slate-700';
  }
  const src = document.getElementById('nv_source');
  if (src) src.value = mode === 'direct' ? 'cap_cuu' : 'ngoai_tru';
  renderAdmitSummary();
}

function setAdmitReason(text, icd) {
  document.getElementById('nv_reason').value = text;
  if (icd) document.getElementById('nv_icd').value = icd;
  renderAdmitSummary();
}

function initAdmitSection() {
  const beds = window._availableBeds || [];
  const cleaning = window._cleaningBeds || [];
  const inpatients = window._activeInpatients || [];
  const icuVip = beds.filter(b => /icu|vip/i.test(b.LoaiPhong || '')).length;

  const stats = document.getElementById('nvStatsBar');
  if (stats) {
    stats.innerHTML = `
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-[11px] text-emerald-700">Giường trống sẵn sàng</div><div class="text-xl font-extrabold text-emerald-700">${beds.length}</div></div>
      <div class="p-3 rounded-xl bg-blue-50 border border-blue-200"><div class="text-[11px] text-[#0F4C81]">Đang điều trị nội trú</div><div class="text-xl font-extrabold text-[#0F4C81]">${inpatients.length}</div></div>
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-[11px] text-amber-700">Giường chờ vệ sinh</div><div class="text-xl font-extrabold text-amber-700">${cleaning.length}</div></div>
      <div class="p-3 rounded-xl bg-purple-50 border border-purple-200"><div class="text-[11px] text-purple-700">Giường ICU / VIP trống</div><div class="text-xl font-extrabold text-purple-700">${icuVip}</div></div>`;
  }

  const info = document.getElementById('bedsInfo');
  if (info) info.textContent = `${beds.length} giường trống`;

  // Populate ca khám hôm nay cho chế độ nhập viện từ ca khám
  const lkSel = document.getElementById('nv_lk_select');
  if (lkSel) {
    const prev = lkSel.value;
    const appts = window._todayAppointments || [];
    lkSel.innerHTML = '<option value="">-- Chọn ca khám hôm nay --</option>' +
      appts.map(a => `<option value="${a.MaLichKham}">LK #${a.MaLichKham} • ${a.TenBenhNhan} (${a.TenPhong || ''} · BS. ${a.TenBacSi})</option>`).join('');
    if (prev && Array.from(lkSel.options).some(o => o.value === prev)) lkSel.value = prev;
  }

  // Populate bộ lọc Khoa & Loại phòng
  const khoas = [...new Set(beds.map(b => b.TenKhoa).filter(Boolean))];
  const kEl = document.getElementById('nv_khoa_filter');
  if (kEl) {
    const prevK = kEl.value;
    kEl.innerHTML = `<option value="">Tất cả khoa (${khoas.length})</option>` + khoas.map(k => `<option value="${k}">${k}</option>`).join('');
    if (prevK && khoas.includes(prevK)) kEl.value = prevK;
  }
  const types = [...new Set(beds.map(b => b.LoaiPhong).filter(Boolean))];
  const tEl = document.getElementById('nv_roomtype_filter');
  if (tEl) {
    const prevT = tEl.value;
    tEl.innerHTML = `<option value="">Tất cả loại phòng (${types.length})</option>` + types.map(t => `<option value="${t}">${t}</option>`).join('');
    if (prevT && types.includes(prevT)) tEl.value = prevT;
  }

  renderAdmitBedsGrid();
  renderCleaningBeds();
  renderActiveInpatients();
}

async function searchAdmitPatient() {
  const q = document.getElementById('nv_bn_search').value.trim();
  const r = await api('/le-tan/benh-nhan?q=' + encodeURIComponent(q));
  _admitPatients = r?.data || [];
  document.getElementById('nv_bn_select').innerHTML = _admitPatients.length === 0
    ? '<option value="">-- Không tìm thấy BN --</option>'
    : _admitPatients.map(p => `<option value="${p.MaBenhNhan}">#${p.MaBenhNhan} - ${p.HoTen} (${p.sdt || ''} ${p.cccd || ''})</option>`).join('');
  onSelectAdmitPatient();
}

function onSelectAdmitPatient() {
  const id = +document.getElementById('nv_bn_select').value;
  const card = document.getElementById('nvPatientCard');
  const p = _admitPatients.find(x => x.MaBenhNhan == id);
  if (!p) { card?.classList.add('hidden'); renderAdmitSummary(); return; }
  card?.classList.remove('hidden');
  card.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
      <div class="font-bold text-slate-900">${p.HoTen} <span class="font-normal text-slate-500">(#BN ${p.MaBenhNhan} • ${p.ma_so_kham || 'Sẽ tự cấp sổ khám'})</span></div>
      <div class="text-slate-600">NS: <b>${p.ngaysinh || '-'}</b> • GT: <b>${p.gioitinh || '-'}</b> • SĐT: <b>${p.sdt || '-'}</b> • CCCD: <b>${p.cccd || '-'}</b> • BHYT: <b class="${p.BHYT ? 'text-emerald-700' : ''}">${p.BHYT || 'Dịch vụ'}</b></div>
    </div>
    <button type="button" onclick="printFullMedicalBook(${p.MaBenhNhan})" class="px-2.5 py-1 rounded-lg border border-teal-300 text-teal-700 font-semibold">In Sổ khám</button>
  </div>`;
  renderAdmitSummary();
}

function onSelectAdmitVisit() {
  const val = document.getElementById('nv_lk_select')?.value || '';
  if (val) document.getElementById('nv_lk').value = val;
  renderAdmitSummary();
}

function renderAdmitBedsGrid() {
  const beds = window._availableBeds || [];
  const kF = document.getElementById('nv_khoa_filter')?.value || '';
  const tF = document.getElementById('nv_roomtype_filter')?.value || '';
  const list = beds.filter(b => {
    if (kF && (b.TenKhoa || '') !== kF) return false;
    if (tF && (b.LoaiPhong || '') !== tF) return false;
    return true;
  });

  const hidden = document.getElementById('nv_bed');
  const prev = hidden.value;
  const selId = (prev && list.some(b => String(b.MaGiuong) === prev))
    ? prev
    : (list.length > 0 ? String(list[0].MaGiuong) : '');
  hidden.value = selId;

  const grid = document.getElementById('nvBedGrid');
  if (!grid) return;
  if (list.length === 0) {
    grid.innerHTML = '<div class="md:col-span-3 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-center font-semibold">Không còn giường trống phù hợp bộ lọc.</div>';
  } else {
    grid.innerHTML = list.map(b => {
      const active = String(b.MaGiuong) === selId;
      const isBhyt = b.duoc_bhyt_chi_tra == 1 || b.duoc_bhyt_chi_tra === true;
      return `<button type="button" onclick="selectAdmitBed(${b.MaGiuong})"
        class="text-left p-3 rounded-xl border transition ${active ? 'bg-blue-50 border-[#0F4C81] ring-1 ring-[#0F4C81]' : 'bg-white border-slate-200 hover:border-blue-300'}">
        <div class="flex items-center justify-between gap-1 mb-1">
          <span class="font-extrabold text-[#0F4C81]">Giường #${b.MaGiuong}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${isBhyt ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800'}">${isBhyt ? 'BHYT hỗ trợ' : 'Dịch vụ / VIP'}</span>
        </div>
        <div class="font-bold text-slate-800">${b.TenPhong || 'Phòng bệnh'} <span class="font-normal text-slate-500">(${b.LoaiPhong || ''})</span></div>
        <div class="text-[11px] text-slate-600">${b.TenKhoa || 'Khoa Nội trú'}</div>
        <div class="mt-1 font-bold text-teal-700">${Number(b.GiaPhong || 0).toLocaleString('vi-VN')}đ / ngày</div>
      </button>`;
    }).join('');
  }
  renderAdmitSummary();
}

function selectAdmitBed(bedId) {
  document.getElementById('nv_bed').value = String(bedId);
  renderAdmitBedsGrid();
}

function renderAdmitSummary() {
  const box = document.getElementById('nvSummaryBox');
  if (!box) return;
  const bedId = +document.getElementById('nv_bed').value;
  const bed = (window._availableBeds || []).find(b => b.MaGiuong == bedId);
  const srcMap = { cap_cuu: 'Đột xuất / Cấp cứu', ngoai_tru: 'Từ phòng khám ngoại trú', chuyen_vien: 'Chuyển viện', ke_hoach: 'Theo kế hoạch' };
  const src = srcMap[document.getElementById('nv_source')?.value] || 'Đột xuất';
  const icd = (document.getElementById('nv_icd')?.value || '').trim();
  const reason = (document.getElementById('nv_reason')?.value || '').trim();
  const adv = +(document.getElementById('nv_advance')?.value || 0);

  let targetText = '<span class="text-amber-700">Chưa chọn bệnh nhân / ca khám</span>';
  if (_admitMode === 'direct') {
    const bnId = +document.getElementById('nv_bn_select').value;
    const p = _admitPatients.find(x => x.MaBenhNhan == bnId);
    if (p) targetText = `<b>${p.HoTen}</b> (#BN ${p.MaBenhNhan} • Nhập viện đột xuất không cần lịch trước)`;
  } else {
    const lkId = +document.getElementById('nv_lk').value;
    if (lkId) targetText = `Từ <b>Lịch khám #${lkId}</b>`;
  }

  box.innerHTML = `<div class="font-bold text-[#0F4C81] mb-1">TÓM TẮT THỦ TỤC NHẬP VIỆN</div>
    <div class="grid md:grid-cols-2 gap-x-4 gap-y-0.5 text-[11.5px]">
      <div>• <b>Bệnh nhân:</b> ${targetText}</div>
      <div>• <b>Nguồn / ICD-10:</b> ${src}${icd ? ' • [' + icd + ']' : ''}</div>
      <div>• <b>Giường phân bổ:</b> ${bed ? '<b class="text-[#0F4C81]">Giường #' + bed.MaGiuong + ' — ' + bed.TenPhong + '</b> (' + bed.LoaiPhong + ' • ' + Number(bed.GiaPhong || 0).toLocaleString('vi-VN') + 'đ/ngày)' : '<span class="text-amber-700">Chưa chọn giường</span>'}</div>
      <div>• <b>Tạm ứng ban đầu:</b> ${adv > 0 ? '<b class="text-teal-700">' + adv.toLocaleString('vi-VN') + 'đ</b> (Tự đẩy phiếu sang Thu ngân)' : 'Chưa yêu cầu (0đ)'}</div>
      <div class="md:col-span-2">• <b>Lý do nhập viện:</b> ${reason || '<span class="text-amber-700">Chưa nhập lý do</span>'}</div>
    </div>`;
}

function renderCleaningBeds() {
  const box = document.getElementById('cleaningBedsGrid');
  if (!box) return;
  const list = window._cleaningBeds || [];
  if (list.length === 0) {
    box.innerHTML = '<div class="text-slate-400">Không có giường nào đang chờ vệ sinh.</div>';
    return;
  }
  box.innerHTML = list.map(b => `
    <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between gap-2">
      <div>
        <div class="font-bold text-amber-900">Giường #${b.MaGiuong} — ${b.TenPhong || ''}</div>
        <div class="text-[11px] text-amber-700">${b.TenKhoa || ''} • ${b.LoaiPhong || ''}</div>
      </div>
      <button type="button" onclick="markBedClean(${b.MaGiuong})" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold whitespace-nowrap">Đã vệ sinh sạch</button>
    </div>`).join('');
}

async function markBedClean(bedId) {
  if (!bedId) return;
  const r = await api(`/noi-tru/giuong/${bedId}/hoan-tat-ve-sinh`, 'POST');
  toast(r.message, r.success);
  if (r.success) init();
}

function renderActiveInpatients() {
  const box = document.getElementById('activeInpatientsBox');
  if (!box) return;
  const raw = window._activeInpatients || [];
  const q = (document.getElementById('nv_active_search')?.value || '').trim().toLowerCase();
  const titleEl = document.getElementById('activeInpatientsTitle');
  if (titleEl) titleEl.textContent = `2c. Danh sách bệnh nhân đang điều trị nội trú (${raw.length} ca)`;

  const list = raw.filter(i => {
    if (!q) return true;
    const text = `${i.TenBenhNhan || ''} ${i.sdt || ''} ${i.TenPhong || ''} ${i.MaGiuong || ''} ${i.TenKhoa || ''} ${i.ma_so_kham || ''}`.toLowerCase();
    return text.includes(q);
  });

  if (list.length === 0) {
    box.innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border text-center text-slate-500">Không có bệnh nhân nội trú phù hợp.</div>';
    return;
  }
  const srcMap = { cap_cuu: 'Đột xuất / Cấp cứu', ngoai_tru: 'Ngoại trú', chuyen_vien: 'Chuyển viện', ke_hoach: 'Kế hoạch' };
  box.innerHTML = `<table class="w-full text-left border-collapse table-auto">
    <thead class="bg-slate-100 text-[10.5px] uppercase text-slate-600">
      <tr>
        <th class="p-2 border-b">Mã NV / Sổ</th>
        <th class="p-2 border-b">Bệnh nhân</th>
        <th class="p-2 border-b">Khoa · Phòng · Giường</th>
        <th class="p-2 border-b">Nguồn &amp; Chẩn đoán</th>
        <th class="p-2 border-b">Ngày nhập &amp; Lý do</th>
        <th class="p-2 border-b">Thao tác</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">${list.slice(0, 25).map(i => `
      <tr class="hover:bg-slate-50/70 align-top">
        <td class="p-2 whitespace-nowrap"><div class="font-bold text-[#0F4C81]">NV #${i.MaNhapVien}</div><div class="text-[11px] text-teal-700 font-semibold">${i.ma_so_kham || '-'}</div></td>
        <td class="p-2"><div class="font-bold text-slate-900">${i.TenBenhNhan || ''}</div><div class="text-[11px] text-slate-600">SĐT: ${i.sdt || '-'} • BHYT: ${i.BHYT || 'DV'}</div></td>
        <td class="p-2"><div class="font-bold text-[#0F4C81]">Giường #${i.MaGiuong || '-'} • ${i.TenPhong || ''}</div><div class="text-[11px] text-slate-600">${i.TenKhoa || ''} (${i.LoaiPhong || ''} · ${Number(i.GiaPhong || 0).toLocaleString('vi-VN')}đ/ngày)</div></td>
        <td class="p-2"><span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#0F4C81] font-bold text-[10.5px]">${srcMap[i.nguon_nhap_vien] || i.nguon_nhap_vien || 'Ngoại trú'}</span>${i.ma_icd10_chinh ? `<div class="text-[11px] font-bold mt-0.5">ICD-10: ${i.ma_icd10_chinh}</div>` : ''}</td>
        <td class="p-2 max-w-[210px]"><div class="text-[11px] font-semibold text-slate-700">${(i.NgayNhap || '').slice(0, 16)}</div><div class="text-[11px] text-slate-600 line-clamp-2">${i.LyDo || '-'}</div></td>
        <td class="p-2 whitespace-nowrap"><button onclick="printAdmissionSlipById(${i.MaNhapVien})" class="px-2.5 py-1 rounded-lg border font-semibold hover:bg-slate-100">In phiếu NV</button></td>
      </tr>`).join('')}</tbody>
  </table>`;
}

async function admit() {
  const bedId = +document.getElementById('nv_bed').value;
  const reason = document.getElementById('nv_reason').value.trim();
  if (!bedId || !reason) return toast('Vui lòng chọn giường trống và nhập lý do nhập viện', false);

  const payload = {
    MaGiuong: bedId,
    LyDo: reason,
    nguon_nhap_vien: document.getElementById('nv_source').value,
    ma_icd10_chinh: document.getElementById('nv_icd').value.trim() || null,
    nguoi_lien_he_khan: document.getElementById('nv_contact_name').value.trim() || null,
    sdt_khan_cap: document.getElementById('nv_contact_phone').value.trim() || null,
    so_tien_tam_ung: +(document.getElementById('nv_advance').value || 0),
  };

  if (_admitMode === 'direct') {
    const bnId = +document.getElementById('nv_bn_select').value;
    if (!bnId) return toast('Vui lòng tìm và chọn bệnh nhân nhập viện đột xuất', false);
    payload.MaBenhNhan = bnId;
  } else {
    const lkId = +document.getElementById('nv_lk').value;
    if (!lkId) return toast('Vui lòng chọn hoặc nhập Mã Lịch khám', false);
    payload.MaLichKham = lkId;
  }

  const r = await api('/noi-tru/nhap-vien', 'POST', payload);
  toast(r.message, r.success);
  if (r.success && r.data) {
    _lastAdmitResult = r.data;
    const d = r.data;
    const box = document.getElementById('admitResultBox');
    box.classList.remove('hidden');
    box.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="font-bold text-sm text-emerald-800">✓ Nhập viện thành công • Mã NV #${d.MaNhapVien} • Giường #${d.MaGiuong} (${d.TenPhong || ''} — ${d.TenKhoa || ''})</div>
        <div class="text-slate-700 mt-0.5">Bệnh nhân: <b>${d.TenBenhNhan || ''}</b> • Sổ khám: <b>${d.ma_so_kham || '-'}</b> • Giá giường: <b>${Number(d.GiaPhong || 0).toLocaleString('vi-VN')}đ/ngày</b>${d.so_tien_tam_ung > 0 ? ' • Phiếu tạm ứng: <b>' + Number(d.so_tien_tam_ung).toLocaleString('vi-VN') + 'đ</b> (đã gửi Thu ngân)' : ''}</div>
      </div>
      <button onclick="printAdmissionSlip(_lastAdmitResult)" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold">In Phiếu Nhập Viện &amp; Chỉ Đường</button>
    </div>`;
    document.getElementById('nv_reason').value = '';
    init();
  }
}

function printAdmissionSlipById(maNv) {
  const row = (window._activeInpatients || []).find(x => x.MaNhapVien == maNv);
  if (row) printAdmissionSlip(row);
}

function printAdmissionSlip(d) {
  if (!d) return;
  const w = window.open('', '_blank', 'width=820,height=680');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in', false);
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Phiếu Nhập Viện #${d.MaNhapVien}</title>
    <style>body{font-family:Arial,sans-serif;padding:28px;color:#0f172a;font-size:13.5px}h2{margin:0 0 6px;color:#0F4C81;text-align:center}.box{border:1px solid #cbd5e1;border-radius:10px;padding:14px;margin:12px 0}.row{margin:5px 0}</style>
    </head><body>
    <h2>BỆNH VIỆN ĐA KHOA MEDICORE — PHIẾU NHẬP VIỆN &amp; PHÂN GIƯỜNG</h2>
    <div style="text-align:center;color:#475569;font-size:12px">Mã nhập viện: <strong>#NV-${d.MaNhapVien}</strong> &nbsp;|&nbsp; Sổ khám: <strong>${d.ma_so_kham || '-'}</strong> &nbsp;|&nbsp; Ngày giờ: <strong>${d.NgayNhap || new Date().toLocaleString('vi-VN')}</strong></div>
    <div class="box">
      <div class="row"><strong>Họ tên bệnh nhân:</strong> ${d.TenBenhNhan || ''} &nbsp;|&nbsp; <strong>SĐT:</strong> ${d.sdt || '-'} &nbsp;|&nbsp; <strong>BHYT:</strong> ${d.BHYT || 'Dịch vụ'}</div>
      <div class="row"><strong>Khoa điều trị:</strong> ${d.TenKhoa || 'Khoa Nội trú'}</div>
      <div class="row"><strong>Phòng bệnh &amp; Giường chỉ định:</strong> <strong>${d.TenPhong || ''} — Giường #${d.MaGiuong || ''}</strong> (${d.LoaiPhong || ''} • ${Number(d.GiaPhong || 0).toLocaleString('vi-VN')}đ/ngày)</div>
      <div class="row"><strong>Chẩn đoán sơ bộ (ICD-10):</strong> ${d.ma_icd10_chinh || 'Theo dõi'}</div>
      <div class="row"><strong>Lý do nhập viện:</strong> ${d.LyDo || '-'}</div>
      ${d.so_tien_tam_ung > 0 ? `<div class="row"><strong>Tạm ứng viện phí ban đầu:</strong> ${Number(d.so_tien_tam_ung).toLocaleString('vi-VN')}đ (Vui lòng đóng tại Quầy Thu ngân)</div>` : ''}
    </div>
    <div class="box" style="background:#f8fafc">
      <strong>HƯỚNG DẪN NGƯỜI NHÀ &amp; BỆNH NHÂN:</strong>
      <ol style="margin:6px 0 0 18px;padding:0">
        <li>Nộp tạm ứng viện phí ban đầu tại <strong>Quầy Thu ngân</strong> (nếu có).</li>
        <li>Di chuyển lên <strong>${d.TenKhoa || 'Khoa Nội trú'} — ${d.TenPhong || ''} (Giường #${d.MaGiuong || ''})</strong> gặp Điều dưỡng trực khoa để nhận giường và bàn giao hồ sơ.</li>
      </ol>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}
let _erMode = 'existing';
let _erSelectedPatient = null;
let _lastEmergencyRecord = null;

function setErPatientMode(mode) {
  _erMode = mode;
  ['existing', 'new', 'unknown'].forEach(m => {
    const btn = document.getElementById('erMode' + m.charAt(0).toUpperCase() + m.slice(1));
    if (!btn) return;
    if (m === mode) {
      btn.className = 'px-3 py-1.5 rounded-lg font-bold bg-red-600 text-white';
    } else {
      btn.className = 'px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100';
    }
  });
  document.getElementById('erExistingBox')?.classList.toggle('hidden', mode !== 'existing');
  document.getElementById('erNewPtBox')?.classList.toggle('hidden', mode !== 'new');
  document.getElementById('erUnknownBox')?.classList.toggle('hidden', mode !== 'unknown');
  updateErSummary();
}

async function searchErPatient() {
  const q = (document.getElementById('cc_pt_q')?.value || '').trim();
  const box = document.getElementById('erPtResults');
  if (!box) return;
  if (!q) return toast('Nhập SĐT, CCCD, Tên hoặc Mã BN để tìm', false);
  box.classList.remove('hidden');
  box.innerHTML = '<div class="p-2.5 text-slate-400">Đang tìm kiếm...</div>';
  const r = await api('/le-tan/benh-nhan?q=' + encodeURIComponent(q));
  const list = r?.data || [];
  if (!list.length) {
    box.innerHTML = '<div class="p-2.5 text-amber-700">Không tìm thấy bệnh nhân. Bạn có thể chuyển sang tab <strong>Tạo nhanh BN mới</strong> hoặc <strong>Chưa rõ danh tính</strong>.</div>';
    return;
  }
  window._erSearchCache = list;
  box.innerHTML = list.slice(0, 20).map((p, idx) => `
    <div onclick="selectErPatient(${idx})" class="p-2.5 hover:bg-red-50 cursor-pointer flex items-center justify-between gap-2">
      <div>
        <div class="font-bold text-slate-800">${escHtml(p.HoTen || ((p.ho || '') + ' ' + (p.ten || '')).trim())} <span class="text-slate-400 font-normal">(#BN ${escHtml(p.MaBenhNhan)}${p.ma_so_kham ? ' • ' + escHtml(p.ma_so_kham) : ''})</span></div>
        <div class="text-[11px] text-slate-500">SĐT: ${escHtml(p.sdt || '-')} • CCCD: ${escHtml(p.cccd || '-')} • BHYT: ${escHtml(p.BHYT || 'Không')}</div>
      </div>
      <span class="px-2 py-1 rounded-lg bg-red-600 text-white text-[11px] font-bold shrink-0">Chọn</span>
    </div>`).join('');
}

function selectErPatient(idx) {
  const p = (window._erSearchCache || [])[idx];
  if (!p) return;
  _erSelectedPatient = p;
  document.getElementById('cc_bn').value = p.MaBenhNhan;
  document.getElementById('erPtResults')?.classList.add('hidden');
  const card = document.getElementById('erSelectedPtCard');
  if (card) {
    card.classList.remove('hidden');
    card.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="font-bold text-emerald-900">${p.HoTen || ((p.ho || '') + ' ' + (p.ten || '')).trim()} <span class="font-normal text-emerald-700">(#BN ${p.MaBenhNhan}${p.ma_so_kham ? ' • ' + p.ma_so_kham : ''})</span></div>
          <div class="text-[11px] text-slate-600 mt-0.5">NS: ${p.ngaysinh || '-'} • GT: ${p.gioitinh || '-'} • SĐT: ${p.sdt || '-'} • CCCD: ${p.cccd || '-'} • BHYT: ${p.BHYT || 'Dịch vụ'}</div>
          ${p.di_ung ? `<div class="text-[11px] text-red-700 font-semibold mt-0.5">⚠ Tiền sử dị ứng: ${p.di_ung}</div>` : ''}
        </div>
        <button type="button" onclick="clearErSelectedPatient()" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-[11px] font-semibold text-slate-600">Đổi BN</button>
      </div>`;
  }
  if (p.nguoi_lien_he_khan && !document.getElementById('cc_contact_name').value) {
    document.getElementById('cc_contact_name').value = p.nguoi_lien_he_khan;
  }
  if (p.sdt_khan_cap && !document.getElementById('cc_contact_phone').value) {
    document.getElementById('cc_contact_phone').value = p.sdt_khan_cap;
  }
  updateErSummary();
}

function clearErSelectedPatient() {
  _erSelectedPatient = null;
  document.getElementById('cc_bn').value = '';
  document.getElementById('erSelectedPtCard')?.classList.add('hidden');
  updateErSummary();
}

function selectTriage(code) {
  document.getElementById('cc_mau').value = code;
  const activeMap = {
    do: 'border-red-600 bg-red-600 text-white shadow-sm',
    vang: 'border-amber-500 bg-amber-500 text-white shadow-sm',
    xanh: 'border-emerald-600 bg-emerald-600 text-white shadow-sm',
    den: 'border-slate-800 bg-slate-800 text-white shadow-sm',
  };
  const idleMap = {
    do: 'border-red-300 bg-red-50 text-red-900 hover:bg-red-100',
    vang: 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100',
    xanh: 'border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100',
    den: 'border-slate-400 bg-slate-100 text-slate-900 hover:bg-slate-200',
  };
  document.querySelectorAll('.er-triage-btn').forEach(btn => {
    const c = btn.dataset.triage;
    btn.className = 'er-triage-btn text-left p-2.5 rounded-xl border-2 ' + (c === code ? activeMap[c] : idleMap[c]);
  });
  updateErSummary();
}

function evaluateErVitals() {
  const hr = +document.getElementById('cc_hr')?.value || 0;
  const spo2 = +document.getElementById('cc_spo2')?.value || 0;
  const sbp = +document.getElementById('cc_sbp')?.value || 0;
  const temp = parseFloat(document.getElementById('cc_temp')?.value);
  const rr = +document.getElementById('cc_rr')?.value || 0;
  const e = +document.getElementById('cc_gcs_e')?.value || 4;
  const v = +document.getElementById('cc_gcs_v')?.value || 5;
  const m = +document.getElementById('cc_gcs_m')?.value || 6;
  const gcs = e + v + m;

  const badge = document.getElementById('erGcsBadge');
  if (badge) {
    if (gcs <= 8) {
      badge.className = 'px-2.5 py-1 rounded-full bg-red-600 text-white font-bold';
      badge.textContent = `GCS: ${gcs}/15 — Hôn mê nặng (Nguy kịch)`;
    } else if (gcs <= 12) {
      badge.className = 'px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 font-bold';
      badge.textContent = `GCS: ${gcs}/15 — Lơ mơ / Rối loạn tri giác`;
    } else {
      badge.className = 'px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold';
      badge.textContent = `GCS: ${gcs}/15 — Tỉnh táo`;
    }
  }

  const alerts = [];
  if (spo2 > 0 && spo2 < 92) alerts.push(`SpO2 thấp nguy hiểm (${spo2}%)`);
  if (sbp > 0 && (sbp < 90 || sbp >= 180)) alerts.push(`Huyết áp bất thường (${sbp} mmHg)`);
  if (hr > 0 && (hr > 120 || hr < 50)) alerts.push(`Mạch bất thường (${hr} l/p)`);
  if (!Number.isNaN(temp) && (temp >= 39 || temp < 35.5)) alerts.push(`Nhiệt độ bất thường (${temp}°C)`);
  if (rr > 0 && (rr > 28 || rr < 10)) alerts.push(`Nhịp thở bất thường (${rr} l/p)`);
  if (gcs <= 8) alerts.push(`Glasgow rất thấp (${gcs}/15)`);

  const alertBox = document.getElementById('erVitalAlert');
  if (alertBox) {
    if (alerts.length) {
      alertBox.classList.remove('hidden');
      alertBox.innerHTML = `⚠ <strong>Cảnh báo sinh hiệu nguy kịch:</strong> ${alerts.join(' • ')} — Khuyến nghị phân loại <strong>ĐỎ (Cấp cứu ngay)</strong>.`;
    } else {
      alertBox.classList.add('hidden');
    }
  }
  updateErSummary();
}

function applyErPreset(desc, treatment, triage) {
  document.getElementById('cc_desc').value = desc;
  document.getElementById('cc_treatment').value = treatment;
  if (triage) selectTriage(triage);
  updateErSummary();
}

function appendErTreatment(txt) {
  const el = document.getElementById('cc_treatment');
  if (!el) return;
  const cur = el.value.trim();
  if (!cur.toLowerCase().includes(txt.toLowerCase())) {
    el.value = cur ? `${cur}, ${txt}` : txt;
  }
}

function updateErSummary() {
  const box = document.getElementById('erSummaryBox');
  if (!box) return;
  const triageMap = {
    do: '<span class="px-2 py-0.5 rounded bg-red-600 text-white font-bold">ĐỎ - NGUY KỊCH</span>',
    vang: '<span class="px-2 py-0.5 rounded bg-amber-500 text-white font-bold">VÀNG - KHẨN CẤP</span>',
    xanh: '<span class="px-2 py-0.5 rounded bg-emerald-600 text-white font-bold">XANH - ỔN ĐỊNH</span>',
    den: '<span class="px-2 py-0.5 rounded bg-slate-800 text-white font-bold">ĐEN - NGƯNG TUẦN HOÀN</span>',
  };
  const triage = document.getElementById('cc_mau')?.value || 'do';
  let ptLabel = 'Chưa chọn bệnh nhân';
  if (_erMode === 'existing') {
    ptLabel = _erSelectedPatient
      ? `${_erSelectedPatient.HoTen || ((_erSelectedPatient.ho || '') + ' ' + (_erSelectedPatient.ten || '')).trim()} (#BN ${_erSelectedPatient.MaBenhNhan})`
      : '<span class="text-amber-700">Chưa chọn BN (tìm ở Bước 1 hoặc đổi chế độ)</span>';
  } else if (_erMode === 'new') {
    const nm = (document.getElementById('cc_new_name')?.value || '').trim();
    ptLabel = nm ? `Tạo mới: <strong>${nm}</strong>` : '<span class="text-amber-700">Nhập họ tên BN mới ở Bước 1</span>';
  } else {
    const ident = (document.getElementById('cc_ident')?.value || '').trim();
    ptLabel = `<strong>Bệnh nhân chưa rõ danh tính</strong>${ident ? ' — ' + ident : ''}`;
  }
  const e = +document.getElementById('cc_gcs_e')?.value || 4;
  const v = +document.getElementById('cc_gcs_v')?.value || 5;
  const m = +document.getElementById('cc_gcs_m')?.value || 6;
  const bedSel = document.getElementById('cc_bed');
  const bedTxt = bedSel?.value ? bedSel.options[bedSel.selectedIndex]?.text : 'Chưa xếp giường (Theo dõi băng ca)';
  const docSel = document.getElementById('cc_doctor');
  const docTxt = docSel?.value ? docSel.options[docSel.selectedIndex]?.text : 'Chờ BS trực nhận ca';
  const arrival = document.getElementById('cc_arrival')?.value || '-';
  box.innerHTML = `
    <div class="font-bold text-slate-800 mb-1">Tóm tắt hồ sơ tiếp nhận cấp cứu:</div>
    <div class="grid md:grid-cols-2 gap-1.5">
      <div>• <strong>Bệnh nhân:</strong> ${ptLabel}</div>
      <div>• <strong>Phân loại Triage:</strong> ${triageMap[triage]} • <strong>GCS:</strong> ${e + v + m}/15</div>
      <div>• <strong>Hình thức đến:</strong> ${arrival}</div>
      <div>• <strong>Giường / BS trực:</strong> ${bedTxt} • ${docTxt}</div>
    </div>`;
}

function initEmergencySection() {
  const cases = window._emergencyCases || [];
  const beds = window._availableBeds || [];
  const docs = window._emergencyDoctors || [];

  const active = cases.filter(c => c.ket_qua_dieu_tri === 'dang_cap_cuu');
  const redCount = active.filter(c => c.mau_triage === 'do').length;
  const yelCount = active.filter(c => c.mau_triage === 'vang').length;
  const icuBeds = beds.filter(b => /icu|hồi sức|cấp cứu/i.test((b.LoaiPhong || '') + ' ' + (b.TenPhong || '')));

  const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
  setTxt('er_kpi_red', redCount);
  setTxt('er_kpi_yellow', yelCount);
  setTxt('er_kpi_active', active.length);
  setTxt('er_kpi_icu', icuBeds.length);

  const ccBed = document.getElementById('cc_bed');
  if (ccBed) {
    const prev = ccBed.value;
    const sortedBeds = [...beds].sort((a, b) => {
      const aIcu = /icu|hồi sức|cấp cứu/i.test((a.LoaiPhong || '') + ' ' + (a.TenPhong || '')) ? 0 : 1;
      const bIcu = /icu|hồi sức|cấp cứu/i.test((b.LoaiPhong || '') + ' ' + (b.TenPhong || '')) ? 0 : 1;
      return aIcu - bIcu || a.MaGiuong - b.MaGiuong;
    });
    ccBed.innerHTML = '<option value="">-- Chưa xếp giường (Theo dõi tại băng ca) --</option>' +
      sortedBeds.map(b => `<option value="${b.MaGiuong}">Giường #${b.MaGiuong} — ${b.TenPhong || ''} (${b.LoaiPhong || ''} • ${b.TenKhoa || 'Nội trú'})</option>`).join('');
    if (prev && Array.from(ccBed.options).some(o => o.value === prev)) ccBed.value = prev;
  }

  const ccDoc = document.getElementById('cc_doctor');
  if (ccDoc) {
    const prevD = ccDoc.value;
    ccDoc.innerHTML = '<option value="">-- Chờ Bác sĩ trực Cấp cứu nhận ca --</option>' +
      docs.map(d => `<option value="${d.MaBacSi}">BS. ${d.HoTen}${d.TenKhoa ? ' (' + d.TenKhoa + ')' : ''}</option>`).join('');
    if (prevD && Array.from(ccDoc.options).some(o => o.value === prevD)) ccDoc.value = prevD;
  }

  renderEmergencyList();
  updateErSummary();
}

function renderEmergencyList() {
  const box = document.getElementById('erActiveListBox');
  if (!box) return;
  const all = window._emergencyCases || [];
  const fTriage = document.getElementById('er_filter_triage')?.value || 'all';
  const fStatus = document.getElementById('er_filter_status')?.value || 'dang_cap_cuu';
  const q = (document.getElementById('er_filter_q')?.value || '').trim().toLowerCase();

  const rows = all.filter(c => {
    if (fTriage !== 'all' && c.mau_triage !== fTriage) return false;
    if (fStatus !== 'all' && c.ket_qua_dieu_tri !== fStatus) return false;
    if (q) {
      const hay = `${c.id} ${c.TenBenhNhan || ''} ${c.sdt || ''} ${c.ghi_chu_nhan_dang || ''} ${c.mo_ta_ban_dau || ''} ${c.TenPhong || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  const cntEl = document.getElementById('erListCount');
  if (cntEl) cntEl.textContent = rows.length;

  if (!rows.length) {
    box.innerHTML = '<div class="p-4 text-center text-xs text-slate-400">Không có ca cấp cứu nào phù hợp bộ lọc.</div>';
    return;
  }

  const triBadge = {
    do: '<span class="px-2 py-0.5 rounded-full bg-red-600 text-white font-bold text-[10px]">ĐỎ - NGUY KỊCH</span>',
    vang: '<span class="px-2 py-0.5 rounded-full bg-amber-500 text-white font-bold text-[10px]">VÀNG - KHẨN CẤP</span>',
    xanh: '<span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white font-bold text-[10px]">XANH - ỔN ĐỊNH</span>',
    den: '<span class="px-2 py-0.5 rounded-full bg-slate-800 text-white font-bold text-[10px]">ĐEN - NGƯNG TH</span>',
  };
  const stBadge = {
    dang_cap_cuu: '<span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 font-semibold text-[10px]">Đang cấp cứu</span>',
    nhap_vien: '<span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 font-semibold text-[10px]">Đã nhập viện</span>',
    cho_ve: '<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">Cho về</span>',
    chuyen_vien: '<span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 font-semibold text-[10px]">Chuyển viện</span>',
    tu_vong: '<span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 font-semibold text-[10px]">Tử vong</span>',
  };

  box.innerHTML = `
    <table class="w-full text-left text-xs">
      <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
        <tr>
          <th class="px-3 py-2.5">Mã CC &amp; Triage</th>
          <th class="px-3 py-2.5">Bệnh nhân &amp; Nhận dạng</th>
          <th class="px-3 py-2.5">Sinh hiệu &amp; GCS</th>
          <th class="px-3 py-2.5">Tình trạng &amp; Xử trí</th>
          <th class="px-3 py-2.5">Giường &amp; BS trực</th>
          <th class="px-3 py-2.5 text-right">Thao tác</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        ${rows.map(c => {
          const vitals = [
            c.nhip_tim ? `M:${c.nhip_tim}` : '',
            c.spo2 ? `SpO2:${c.spo2}%` : '',
            c.huyet_ap_tam_thu ? `HA:${c.huyet_ap_tam_thu}/${c.huyet_ap_tam_truong || '-'}` : '',
            c.nhiet_do ? `T:${c.nhiet_do}°C` : '',
            c.nhip_tho ? `NT:${c.nhip_tho}` : '',
          ].filter(Boolean).join(' • ');
          return `
          <tr class="hover:bg-slate-50/70 align-top">
            <td class="px-3 py-2.5 whitespace-nowrap">
              <div class="font-bold text-[#0F4C81]">#CC-${c.id}</div>
              <div class="mt-1">${triBadge[c.mau_triage] || c.mau_triage}</div>
              <div class="text-[10px] text-slate-400 mt-1">${String(c.thoi_diem_tiep_nhan || '').slice(0, 16)}</div>
            </td>
            <td class="px-3 py-2.5">
              <div class="font-bold text-slate-800">${c.TenBenhNhan || 'BN chưa rõ'} ${c.la_benh_nhan_chua_ro ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">Vô danh</span>' : ''}</div>
              <div class="text-[11px] text-slate-500">${c.ma_so_kham ? c.ma_so_kham + ' • ' : ''}${c.hinh_thuc_den || 'Cấp cứu'}</div>
              ${c.ghi_chu_nhan_dang ? `<div class="text-[11px] text-amber-800 mt-0.5">Nhận dạng: ${c.ghi_chu_nhan_dang}</div>` : ''}
              ${c.nguoi_lien_he_khan || c.sdt_khan_cap ? `<div class="text-[11px] text-slate-500">LH: ${c.nguoi_lien_he_khan || '-'} (${c.sdt_khan_cap || '-'})</div>` : ''}
            </td>
            <td class="px-3 py-2.5">
              <div class="text-[11px] text-slate-700">${vitals || '<span class="text-slate-400">Chưa đo</span>'}</div>
              <div class="text-[11px] font-semibold mt-0.5 ${(c.diem_glasgow && c.diem_glasgow <= 8) ? 'text-red-700' : 'text-slate-600'}">${c.diem_glasgow ? `Glasgow: ${c.diem_glasgow}/15 (E${c.glasgow_mo_mat}V${c.glasgow_loi_noi}M${c.glasgow_van_dong})` : ''}</div>
            </td>
            <td class="px-3 py-2.5 max-w-[230px]">
              <div class="text-slate-800">${escHtml(c.mo_ta_ban_dau || '-')}</div>
              ${c.xu_tri_ban_dau ? `<div class="text-[11px] text-teal-700 mt-0.5 whitespace-pre-line">Xử trí: ${c.xu_tri_ban_dau}</div>` : ''}
              ${c.ket_qua_dieu_tri === 'chuyen_vien' && c.benh_vien_chuyen_den ? `<div class="text-[11px] text-purple-800 font-semibold mt-1 bg-purple-50 border border-purple-200 rounded px-1.5 py-0.5">→ Chuyển viện: ${c.benh_vien_chuyen_den}${c.phuong_tien_van_chuyen ? ' (' + c.phuong_tien_van_chuyen + ')' : ''}</div>` : ''}
            </td>
            <td class="px-3 py-2.5 whitespace-nowrap">
              <div class="font-semibold text-slate-700">${c.MaGiuong ? `Giường #${c.MaGiuong}` : 'Băng ca CC'}</div>
              <div class="text-[11px] text-slate-500">${c.TenPhong || ''}${c.TenKhoa ? ' • ' + c.TenKhoa : ''}</div>
              <div class="text-[11px] text-slate-600">${c.TenBacSi ? 'BS. ' + c.TenBacSi : 'Chờ BS trực'}</div>
              <div class="mt-1">${stBadge[c.ket_qua_dieu_tri] || c.ket_qua_dieu_tri}</div>
            </td>
            <td class="px-3 py-2.5 text-right whitespace-nowrap space-y-1">
              <button type="button" onclick="printEmergencySlipById(${c.id})" class="block w-full px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">In phiếu CC</button>
              ${c.ket_qua_dieu_tri === 'chuyen_vien' ? `<button type="button" onclick="printReceptionReferralSlip(${c.id})" class="block w-full px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-semibold">In Giấy Chuyển Tuyến</button>` : ''}
              ${c.la_benh_nhan_chua_ro ? `<button type="button" onclick="openErIdentifyModal(${c.id})" class="block w-full px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold">Bổ sung danh tính</button>` : ''}
            </td>
          </tr>`;
        }).join('')}
      </tbody>
    </table>`;
}

async function intakeEmergency() {
  const payload = {
    mau_triage: document.getElementById('cc_mau').value,
    hinh_thuc_den: document.getElementById('cc_arrival').value,
    glasgow_mo_mat: +document.getElementById('cc_gcs_e').value,
    glasgow_loi_noi: +document.getElementById('cc_gcs_v').value,
    glasgow_van_dong: +document.getElementById('cc_gcs_m').value,
    mo_ta_ban_dau: document.getElementById('cc_desc').value.trim(),
    xu_tri_ban_dau: document.getElementById('cc_treatment').value.trim(),
  };

  if (!payload.mo_ta_ban_dau) {
    return toast('Vui lòng nhập Mô tả tình trạng lúc vào viện', false);
  }

  if (_erMode === 'existing') {
    const bn = +document.getElementById('cc_bn').value;
    if (!bn) return toast('Vui lòng tìm & chọn Bệnh nhân, hoặc chuyển sang tab Tạo nhanh / Vô danh', false);
    payload.MaBenhNhan = bn;
  } else if (_erMode === 'new') {
    const nm = document.getElementById('cc_new_name').value.trim();
    if (!nm) return toast('Vui lòng nhập Họ và tên bệnh nhân mới', false);
    payload.la_benh_nhan_chua_ro = false;
    payload.ho_ten_nhanh = nm;
    payload.gioi_tinh_nhanh = document.getElementById('cc_new_gender').value;
    const dob = document.getElementById('cc_new_dob').value;
    if (dob) payload.ngay_sinh_nhanh = dob;
    const idVal = document.getElementById('cc_new_cccd').value.trim();
    if (idVal) {
      if (idVal.length === 15) payload.bhyt_nhanh = idVal.toUpperCase();
      else payload.cccd_nhanh = idVal;
    }
  } else {
    payload.la_benh_nhan_chua_ro = true;
    payload.gioi_tinh_nhanh = document.getElementById('cc_unk_gender').value;
    const ident = document.getElementById('cc_ident').value.trim();
    if (!ident) return toast('Vui lòng nhập Đặc điểm nhận dạng cho bệnh nhân vô danh', false);
    payload.ghi_chu_nhan_dang = ident;
  }

  const contactName = document.getElementById('cc_contact_name').value.trim();
  const contactPhone = document.getElementById('cc_contact_phone').value.trim();
  if (contactName) payload.nguoi_lien_he_khan = contactName;
  if (contactPhone) payload.sdt_khan_cap = contactPhone;

  const bed = +document.getElementById('cc_bed').value;
  if (bed) payload.MaGiuong = bed;
  const doc = +document.getElementById('cc_doctor').value;
  if (doc) payload.MaBacSi = doc;

  const hr = +document.getElementById('cc_hr').value;
  const spo2 = +document.getElementById('cc_spo2').value;
  const sbp = +document.getElementById('cc_sbp').value;
  const dbp = +document.getElementById('cc_dbp').value;
  const temp = parseFloat(document.getElementById('cc_temp').value);
  const rr = +document.getElementById('cc_rr').value;
  if (hr) payload.nhip_tim = hr;
  if (spo2) payload.spo2 = spo2;
  if (sbp) payload.huyet_ap_tam_thu = sbp;
  if (dbp) payload.huyet_ap_tam_truong = dbp;
  if (!Number.isNaN(temp)) payload.nhiet_do = temp;
  if (rr) payload.nhip_tho = rr;

  const r = await api('/cap-cuu/tiep-nhan', 'POST', payload);
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    _lastEmergencyRecord = r.data;
    const resBox = document.getElementById('erResultBox');
    if (resBox) {
      resBox.classList.remove('hidden');
      resBox.innerHTML = `
        <div class="font-bold text-emerald-900 text-sm">✓ Tiếp nhận cấp cứu thành công • Mã #CC-${r.data.id} • ${r.data.TenBenhNhan || ''}</div>
        <div class="text-slate-700">
          Phân loại: <strong>${String(r.data.mau_triage || '').toUpperCase()}</strong> •
          Glasgow: <strong>${r.data.diem_glasgow || '-'}/15</strong> •
          Giường: <strong>${r.data.MaGiuong ? `Giường #${r.data.MaGiuong} (${r.data.TenPhong || ''})` : 'Băng ca Cấp cứu'}</strong>
          ${r.data.TenBacSi ? ` • BS trực: <strong>BS. ${r.data.TenBacSi}</strong>` : ''}
        </div>
        <div class="pt-1">
          <button type="button" onclick="printEmergencySlip(_lastEmergencyRecord)" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3d68] text-white font-bold">In Phiếu Tiếp Nhận Cấp Cứu</button>
        </div>`;
    }
    ['cc_hr','cc_spo2','cc_sbp','cc_dbp','cc_temp','cc_rr','cc_desc','cc_treatment','cc_ident','cc_new_name','cc_new_cccd','cc_contact_name','cc_contact_phone'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    document.getElementById('erVitalAlert')?.classList.add('hidden');
    await init();
  }
}

function openErIdentifyModal(caseId) {
  const c = (window._emergencyCases || []).find(x => x.id === caseId);
  document.getElementById('er_id_case_id').value = caseId;
  document.getElementById('erIdTitle').textContent = `Bổ sung danh tính ca cấp cứu #CC-${caseId}`;
  document.getElementById('er_id_name').value = '';
  document.getElementById('er_id_cccd').value = '';
  document.getElementById('er_id_bhyt').value = '';
  document.getElementById('er_id_contact').value = c?.nguoi_lien_he_khan || '';
  document.getElementById('er_id_phone').value = c?.sdt_khan_cap || '';
  document.getElementById('erIdentifyModal').classList.remove('hidden');
}

async function submitErIdentify() {
  const caseId = +document.getElementById('er_id_case_id').value;
  const hoTen = document.getElementById('er_id_name').value.trim();
  if (!hoTen) return toast('Vui lòng nhập họ và tên thật của bệnh nhân', false);
  const r = await api(`/cap-cuu/${caseId}/bo-sung-danh-tinh`, 'PATCH', {
    ho_ten: hoTen,
    gioitinh: document.getElementById('er_id_gender').value,
    ngaysinh: document.getElementById('er_id_dob').value || null,
    cccd: document.getElementById('er_id_cccd').value.trim() || null,
    BHYT: document.getElementById('er_id_bhyt').value.trim().toUpperCase() || null,
    nguoi_lien_he_khan: document.getElementById('er_id_contact').value.trim() || null,
    sdt_khan_cap: document.getElementById('er_id_phone').value.trim() || null,
  });
  toast(r?.message || 'Lỗi kết nối máy chủ, vui lòng thử lại', !!r?.success);
  if (r?.success) {
    document.getElementById('erIdentifyModal').classList.add('hidden');
    await init();
  }
}

function printEmergencySlipById(caseId) {
  const c = (window._emergencyCases || []).find(x => x.id === caseId);
  if (c) printEmergencySlip(c);
}

function printReceptionReferralSlip(caseId) {
  const d = (window._emergencyCases || []).find(x => x.id === caseId);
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
      <div><strong>2. CCCD:</strong> ${d.cccd || '-'} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Sổ khám:</strong> ${d.ma_so_kham || '-'} &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Thẻ BHYT:</strong> <strong>${d.BHYT || 'Tự chi trả'}</strong></div>
      <div><strong>3. Người liên hệ khẩn cấp:</strong> ${d.nguoi_lien_he_khan || '-'} — SĐT: ${d.sdt_khan_cap || '-'}</div>
      <div><strong>4. Tiếp nhận cấp cứu tại:</strong> Khoa Cấp cứu — BV Đa khoa MediCore (#CC-${d.id}, lúc ${d.thoi_diem_tiep_nhan || '-'})</div>
    </div>
    <div class="box">
      <div><strong>5. Tóm tắt dấu hiệu lâm sàng &amp; Sinh hiệu:</strong></div>
      <div style="margin:4px 0">Mạch: ${d.nhip_tim ?? '-'} l/p • SpO2: ${d.spo2 ?? '-'}% • HA: ${d.huyet_ap_tam_thu ?? '-'}/${d.huyet_ap_tam_truong ?? '-'} mmHg • T: ${d.nhiet_do ?? '-'}°C • Glasgow: ${d.diem_glasgow ?? '-'}/15</div>
      <div style="white-space:pre-line">${d.tom_tat_lam_sang || d.mo_ta_ban_dau || '-'}</div>
      <div style="margin-top:8px"><strong>6. Xử trí &amp; Thuốc đã sử dụng trước khi chuyển:</strong></div>
      <div style="white-space:pre-line">${d.xu_tri_ban_dau || '-'}</div>
      <div style="margin-top:8px"><strong>7. Lý do chuyển tuyến:</strong> <strong>${d.ly_do_chuyen_vien || 'Đủ điều kiện chuyển tuyến'}</strong></div>
      <div style="margin-top:6px"><strong>8. Phương tiện vận chuyển &amp; Kíp hộ tống:</strong> ${d.phuong_tien_van_chuyen || 'Xe cứu thương bệnh viện'}</div>
    </div>
    <div class="sig">
      <div><strong>BÁC SĨ ĐIỀU TRỊ</strong><br><em>(Ký, ghi rõ họ tên)</em><br><br><br><strong>${d.TenBacSi ? 'BS. ' + d.TenBacSi : ''}</strong></div>
      <div><strong>THỦ TRƯỞNG ĐƠN VỊ</strong><br><em>(Ký tên, đóng dấu)</em><br><br><br><strong>GIÁM ĐỐC / TRỰC LÃNH ĐẠO</strong></div>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}

function printEmergencySlip(d) {
  if (!d) return;
  const w = window.open('', '_blank', 'width=760,height=900');
  if (!w) return toast('Trình duyệt đang chặn cửa sổ in (popup)', false);
  const triMap = { do: 'ĐỎ - NGUY KỊCH (0 PHÚT)', vang: 'VÀNG - KHẨN CẤP (≤ 10 PHÚT)', xanh: 'XANH - ỔN ĐỊNH', den: 'ĐEN - NGƯNG TUẦN HOÀN' };
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Phiếu Tiếp Nhận Cấp Cứu #CC-${d.id}</title>
    <style>body{font-family:Arial,sans-serif;padding:22px;color:#0f172a;font-size:13px;line-height:1.5}
    .hdr{text-align:center;border-bottom:2px solid #b91c1c;padding-bottom:10px;margin-bottom:14px}
    .box{border:1px solid #cbd5e1;border-radius:8px;padding:10px 14px;margin-bottom:12px}
    .row{margin-bottom:4px}</style></head><body>
    <div class="hdr">
      <div style="font-weight:bold;font-size:14px">BỆNH VIỆN ĐA KHOA MEDICORE — KHOA CẤP CỨU</div>
      <div style="font-size:20px;font-weight:900;color:#b91c1c;margin-top:4px">PHIẾU TIẾP NHẬN &amp; PHÂN LOẠI CẤP CỨU (TRIAGE)</div>
      <div style="font-size:12px;color:#475569">Mã hồ sơ: <strong>#CC-${d.id}</strong> &nbsp;|&nbsp; Thời điểm tiếp nhận: <strong>${d.thoi_diem_tiep_nhan || new Date().toLocaleString('vi-VN')}</strong></div>
    </div>
    <div class="box">
      <div class="row"><strong>Mức độ Triage:</strong> <span style="color:#b91c1c;font-weight:bold">${triMap[d.mau_triage] || d.mau_triage}</span> &nbsp;|&nbsp; <strong>Hình thức đến:</strong> ${d.hinh_thuc_den || '-'}</div>
      <div class="row"><strong>Họ tên bệnh nhân:</strong> ${d.TenBenhNhan || ''} ${d.la_benh_nhan_chua_ro ? '(CHƯA RÕ DANH TÍNH)' : ''} &nbsp;|&nbsp; <strong>Sổ khám:</strong> ${d.ma_so_kham || '-'}</div>
      <div class="row"><strong>Giới tính / NS:</strong> ${d.gioitinh || '-'} / ${d.ngaysinh || '-'} &nbsp;|&nbsp; <strong>BHYT:</strong> ${d.BHYT || 'Chưa có'} &nbsp;|&nbsp; <strong>CCCD:</strong> ${d.cccd || '-'}</div>
      ${d.ghi_chu_nhan_dang ? `<div class="row"><strong>Đặc điểm nhận dạng:</strong> ${d.ghi_chu_nhan_dang}</div>` : ''}
      <div class="row"><strong>Người liên hệ khẩn cấp:</strong> ${d.nguoi_lien_he_khan || '-'} — SĐT: ${d.sdt_khan_cap || '-'}</div>
    </div>
    <div class="box">
      <div class="row"><strong>Dấu hiệu sinh tồn:</strong> Mạch: ${d.nhip_tim || '-'} l/p &nbsp;|&nbsp; SpO2: ${d.spo2 || '-'}% &nbsp;|&nbsp; HA: ${d.huyet_ap_tam_thu || '-'}/${d.huyet_ap_tam_truong || '-'} mmHg &nbsp;|&nbsp; Nhiệt độ: ${d.nhiet_do || '-'}°C &nbsp;|&nbsp; Nhịp thở: ${d.nhip_tho || '-'} l/p</div>
      <div class="row"><strong>Thang điểm Glasgow (GCS):</strong> ${d.diem_glasgow ? `${d.diem_glasgow}/15 (Mở mắt E${d.glasgow_mo_mat} • Lời nói V${d.glasgow_loi_noi} • Vận động M${d.glasgow_van_dong})` : 'Chưa đánh giá'}</div>
      <div class="row"><strong>Tình trạng lúc vào viện:</strong> ${d.mo_ta_ban_dau || '-'}</div>
      <div class="row"><strong>Xử trí ban đầu:</strong> ${d.xu_tri_ban_dau || '-'}</div>
      <div class="row"><strong>Giường / Bác sĩ trực:</strong> ${d.MaGiuong ? `Giường #${d.MaGiuong} — ${d.TenPhong || ''} (${d.TenKhoa || ''})` : 'Băng ca Cấp cứu'} &nbsp;|&nbsp; ${d.TenBacSi ? 'BS. ' + d.TenBacSi : 'Chờ BS trực'}</div>
    </div>
    <script>window.onload=function(){window.print();}<\/script></body></html>`);
  w.document.close();
}
function openLobbyTvMode() {
  document.getElementById('lobbyTvOverlay')?.classList.remove('hidden');
  renderLobbyTv();
}
function closeLobbyTvMode() {
  document.getElementById('lobbyTvOverlay')?.classList.add('hidden');
}
function renderLobbyTv() {
  const overlay = document.getElementById('lobbyTvOverlay');
  if (!overlay || overlay.classList.contains('hidden')) return;
  const clockEl = document.getElementById('tvClock');
  if (clockEl) clockEl.textContent = new Date().toLocaleString('vi-VN');
  const list = window._todayAppointments || [];
  const examining = list.filter(x => x.TrangThai === 'examining');
  const waiting = list.filter(x => x.SoThuTu != null && (x.TrangThai === 'confirmed' || x.TrangThai === 'pending')).sort((a, b) => (a.SoThuTu || 999) - (b.SoThuTu || 999));

  const exBox = document.getElementById('tvExaminingList');
  if (exBox) {
    exBox.innerHTML = examining.length === 0
      ? '<div class="text-white/60 text-lg">Chưa có bệnh nhân đang khám.</div>'
      : examining.slice(0, 6).map(i => `
        <div class="p-4 rounded-2xl bg-emerald-500/20 border-2 border-emerald-400 flex items-center justify-between gap-4">
          <div>
            <div class="text-3xl font-black text-white">${i.TenBenhNhan || 'Bệnh nhân'}</div>
            <div class="text-base text-emerald-200 mt-1">BS. ${i.TenBacSi || '-'} ${i.TenPhong ? '• ' + i.TenPhong : ''}</div>
          </div>
          <div class="text-5xl font-black text-amber-300 shrink-0">#${i.SoThuTu ?? '--'}</div>
        </div>`).join('');
  }
  const wtBox = document.getElementById('tvWaitingList');
  if (wtBox) {
    wtBox.innerHTML = waiting.length === 0
      ? '<div class="text-white/60 text-lg">Hiện không có bệnh nhân đang chờ.</div>'
      : waiting.slice(0, 8).map(i => `
        <div class="p-3.5 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-between gap-4">
          <div>
            <div class="text-2xl font-bold text-white">${i.TenBenhNhan || 'Bệnh nhân'}</div>
            <div class="text-sm text-sky-200">BS. ${i.TenBacSi || '-'} ${i.TenPhong ? '• ' + i.TenPhong : ''}</div>
          </div>
          <div class="text-3xl font-black text-amber-300 shrink-0">#${i.SoThuTu ?? '--'}</div>
        </div>`).join('');
  }
}
function speakCurrentCalling() {
  const examining = (window._todayAppointments || []).filter(x => x.TrangThai === 'examining');
  if (examining.length === 0) return toast('Hiện chưa có số nào đang gọi', false);
  const text = examining.slice(0, 3).map(i => `Xin mời bệnh nhân ${i.TenBenhNhan || ''}, số thứ tự ${i.SoThuTu || ''}, vào phòng khám của bác sĩ ${i.TenBacSi || ''}`).join('. ');
  if (typeof window.mediCoreSpeakVi === 'function') {
    window.mediCoreSpeakVi(text, { rate: 1.0 });
  } else {
    toast('Trình duyệt không hỗ trợ đọc giọng nói', false);
  }
}
setInterval(() => {
  const clockEl = document.getElementById('tvClock');
  if (clockEl && !document.getElementById('lobbyTvOverlay')?.classList.contains('hidden')) {
    clockEl.textContent = new Date().toLocaleString('vi-VN');
  }
}, 1000);
function exportLtAppointmentsCsv() {
  const rows = window._todayAppointments || [];
  if (!rows.length) return toast('Chưa có lịch khám nào để xuất Excel', false);
  const dateStr = document.getElementById('lt_date')?.value || new Date().toISOString().slice(0, 10);
  const headers = ['MaLK', 'STT', 'HoTen', 'SDT', 'CCCD', 'BHYT', 'PhongKham', 'BacSi', 'ChuyenKhoa', 'CaKham', 'UuTien', 'TrangThai', 'LyDoKham', 'TongTien'];
  const csvEsc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [headers.join(',')];
  for (const r of rows) {
    lines.push([
      r.MaLichKham,
      r.SoThuTu ?? '',
      r.TenBenhNhan ?? '',
      r.sdt ?? '',
      r.cccd ?? '',
      r.BHYT ?? 'Dịch vụ',
      r.TenPhong ?? '',
      r.TenBacSi ?? '',
      r.ChuyenKhoa ?? '',
      r.TenCa ?? '',
      (r.la_uu_tien == 1 || r.la_uu_tien === true) ? 'Có' : 'Không',
      visitStatusMeta(r.TrangThai, !!r.ThoiDiemCheckIn).label,
      r.ly_do_kham ?? '',
      Number(r.TongTien || 0),
    ].map(csvEsc).join(','));
  }
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `danh_sach_tiep_nhan_${dateStr}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
  toast(`Đã xuất ${rows.length} ca khám ra file CSV`, true);
}

init();
setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token') || window.isPortalModalOpen?.()) return;
  if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) init();
}, 15000);
</script>
@endsection
