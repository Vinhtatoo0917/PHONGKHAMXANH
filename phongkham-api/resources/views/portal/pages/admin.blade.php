@extends('portal.layout')
@section('title', 'Dashboard Quản trị - Bệnh viện MediCore')
@section('role_label', 'Quản trị viên (Admin)')
@section('page_title', 'Trung tâm Điều hành Bệnh viện MediCore')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<!-- Hero Banner -->
<div class="bg-gradient-to-r from-[#0F4C81] via-[#0B6A88] to-[#0D9488] rounded-3xl p-6 text-white mb-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
  <div>
    <div class="text-xs uppercase tracking-widest text-white/75 font-semibold">Trung tâm Điều hành Bệnh viện</div>
    <h2 class="text-2xl font-extrabold mt-1">Điều phối Ca khám, Lịch trực, Nhân sự & Vận hành</h2>
    <p class="text-xs text-white/85 mt-1 max-w-2xl">Quản trị toàn diện hoạt động khám chữa bệnh: sắp xếp ca, mẫu lịch tuần, ngày nghỉ lễ, phân công trực 24/7, quản lý nhân sự và kiểm toán hệ thống.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <button onclick="printMonthlyExecutiveReport()" class="px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 text-xs font-extrabold shadow-sm">🖨️ Báo cáo Giao ban Tháng (A4)</button>
    <button onclick="switchAdminTab('staff')" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold backdrop-blur">Quản trị nhân viên</button>
    <button onclick="switchAdminTab('hr')" class="px-3.5 py-2 rounded-xl bg-white text-[#0F4C81] hover:bg-slate-100 text-xs font-bold">Chấm công &amp; Lương KPI</button>
  </div>
</div>

<!-- Tab Navigation -->
<div class="flex flex-wrap gap-2 mb-6 bg-white p-2 rounded-2xl border border-slate-200 shadow-sm">
  <button onclick="switchAdminTab('overview')" id="btn-tab-overview" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold bg-[#0F4C81] text-white">Tổng quan & Vận hành</button>
  <button onclick="switchAdminTab('schedule')" id="btn-tab-schedule" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Ca khám & Lịch làm việc</button>
  <button onclick="switchAdminTab('duty')" id="btn-tab-duty" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Lịch trực 24/7</button>
  <button onclick="switchAdminTab('staff')" id="btn-tab-staff" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Nhân sự toàn viện</button>
  <button onclick="switchAdminTab('hr')" id="btn-tab-hr" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Chấm công &amp; Lương KPI</button>
  <button onclick="switchAdminTab('clinical')" id="btn-tab-clinical" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Bác sĩ, BN &amp; Lịch khám</button>
  <button onclick="switchAdminTab('catalog')" id="btn-tab-catalog" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Danh mục &amp; Giường bệnh</button>
  <button onclick="switchAdminTab('policy')" id="btn-tab-policy" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Chính sách, Thông báo &amp; Audit</button>
  <button onclick="switchAdminTab('finance')" id="btn-tab-finance" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Tài chính, Hoàn tiền &amp; Đánh giá</button>
  <button onclick="switchAdminTab('marketing')" id="btn-tab-marketing" class="admin-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Gói khám, Banner &amp; GPS</button>
</div>

<!-- TAB 1: OVERVIEW -->
<section id="tab-overview" class="admin-tab-panel space-y-6">
  <div class="grid grid-cols-2 lg:grid-cols-6 gap-4" id="statsCards">
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 animate-pulse h-24"></div>
  </div>

  <div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="flex items-center justify-between mb-3">
        <div>
          <h3 class="font-bold text-base text-slate-800">Biểu đồ Doanh thu 7 ngày gần nhất</h3>
          <p class="text-xs text-slate-500">Tổng hợp từ các hóa đơn đã thanh toán (VNĐ)</p>
        </div>
        <span id="monthRevenueBadge" class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">Tháng này: 0 đ</span>
      </div>
      <div class="h-64"><canvas id="revenueChart"></canvas></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800">Trạng thái lịch khám trong tháng</h3>
      <p class="text-xs text-slate-500 mb-3">Phân bổ hoàn thành / đã xác nhận / hủy</p>
      <div class="h-64 flex items-center justify-center"><canvas id="statusChart"></canvas></div>
    </div>
  </div>

  <div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Top Bác sĩ có nhiều lượt khám nhất</h3>
      <div id="topDoctorsBox" class="space-y-2.5 text-sm">Đang tải...</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="flex items-center justify-between mb-3">
        <h3 class="font-bold text-base text-slate-800">Cảnh báo vận hành (Thuốc sắp hết & Giường trống)</h3>
        <span id="bedsBadge" class="px-2.5 py-1 rounded-full bg-sky-50 text-[#0F4C81] text-xs font-bold border border-sky-200">0 giường trống</span>
      </div>
      <div id="opsAlertBox" class="space-y-2 max-h-56 overflow-y-auto text-xs">Đang tải...</div>
    </div>
  </div>
</section>

<!-- TAB 2: SCHEDULE & SHIFTS -->
<section id="tab-schedule" class="admin-tab-panel hidden space-y-6">
  <!-- Bảng Lịch Tuần (Chế độ Chỉ xem cho Admin) -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
      <div>
        <h3 class="font-bold text-base text-slate-800">Danh sách Bác sĩ &amp; Lịch làm việc theo Tuần <span class="ml-1 px-2 py-0.5 rounded-full bg-sky-100 text-[#0F4C81] text-[11px] font-bold">Chỉ xem</span></h3>
        <p class="text-xs text-slate-500">Admin theo dõi tổng thể lịch làm việc toàn viện. Việc trực tiếp xếp lịch làm việc của bác sĩ &amp; y tá do <strong>Trưởng khoa từng khoa</strong> thực hiện.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <select id="wk_khoa" onchange="loadWeeklyBoard()" class="px-3 py-1.5 rounded-xl border">
          <option value="">Tất cả khoa</option>
        </select>
        <button onclick="shiftWeek(-7)" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">&lt; Tuần trước</button>
        <span id="wk_label" class="px-3 py-1.5 rounded-xl bg-sky-50 text-[#0F4C81] font-bold border border-sky-200">Tuần hiện tại</span>
        <button onclick="shiftWeek(7)" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tuần sau &gt;</button>
      </div>
    </div>

    <div class="mb-4 p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-900">
      ℹ <strong>Phân quyền điều phối:</strong> Admin chỉ xem danh sách bác sĩ và lịch làm việc tổng thể. Trưởng khoa trực tiếp xếp lịch làm việc cho bác sĩ cùng khoa, phân công y tá tại khu phụ trách và chia ca trực 24/7.
    </div>

    <!-- Ma trận 7 ngày x Ca khám -->
    <div id="weeklyMatrix" class="overflow-x-auto text-xs">Đang tải bảng lịch tuần...</div>
  </div>

  <!-- Tra cứu & Đánh giá Hiệu suất, Chấm công & Đánh giá từng Bác sĩ (Admin) -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h3 class="font-bold text-base text-[#0F4C81]">Tra cứu Hiệu suất Khám, Chấm công &amp; Đánh giá theo từng Bác sĩ</h3>
        <p class="text-xs text-slate-500">Tìm kiếm theo từng bác sĩ để kiểm tra chất lượng khám bệnh, số ca/giờ chấm công đã được Trưởng khoa duyệt và đánh giá thực tế từ bệnh nhân.</p>
      </div>
      <button type="button" onclick="loadAdminDoctorPerformance()" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] text-white text-xs font-semibold">Làm mới</button>
    </div>

    <div class="grid sm:grid-cols-12 gap-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
      <div class="sm:col-span-5">
        <input id="adm_dp_q" oninput="renderAdminDoctorPerformance()" placeholder="Tìm theo tên bác sĩ, khoa, chuyên khoa, SĐT, email..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
      </div>
      <div class="sm:col-span-3">
        <select id="adm_dp_khoa" onchange="renderAdminDoctorPerformance()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
          <option value="">Tất cả khoa</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <select id="adm_dp_eval" onchange="renderAdminDoctorPerformance()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
          <option value="all">Tất cả xếp loại</option>
          <option value="xuat_sac">Xuất sắc</option>
          <option value="dat_chuan">Đạt chuẩn</option>
          <option value="can_chu_y">Cần chú ý</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <button type="button" onclick="document.getElementById('adm_dp_q').value=''; document.getElementById('adm_dp_khoa').value=''; document.getElementById('adm_dp_eval').value='all'; renderAdminDoctorPerformance()" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
      </div>
    </div>

    <div id="adminDocPerfBox" class="grid md:grid-cols-2 gap-3 text-xs max-h-[520px] overflow-y-auto pr-1">Đang tải hiệu suất bác sĩ...</div>
  </div>

  <!-- Modal Chi tiết Hiệu suất, Chấm công & Đánh giá Bác sĩ (Admin) -->
  <div id="adminDocDetailModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto p-5 shadow-xl text-xs space-y-4">
      <div class="flex items-start justify-between border-b pb-3">
        <div>
          <h3 id="admDocDetailTitle" class="font-extrabold text-base text-[#0F4C81]">Hồ sơ Hiệu suất &amp; Chấm công Bác sĩ</h3>
          <p id="admDocDetailSub" class="text-[11px] text-slate-500 mt-0.5"></p>
        </div>
        <button type="button" onclick="document.getElementById('adminDocDetailModal').classList.add('hidden')" class="px-3 py-1 rounded-lg border font-semibold">Đóng</button>
      </div>
      <div class="grid md:grid-cols-2 gap-4">
        <div class="space-y-2">
          <div class="font-bold text-slate-800">Lịch sử Chấm công &amp; Giờ làm (30 lượt gần nhất)</div>
          <div id="admDocAttList" class="space-y-1.5 max-h-64 overflow-y-auto"></div>
        </div>
        <div class="space-y-2">
          <div class="font-bold text-slate-800">Đánh giá &amp; Nhận xét từ Bệnh nhân</div>
          <div id="admDocRevList" class="space-y-1.5 max-h-64 overflow-y-auto"></div>
        </div>
      </div>
      <div class="space-y-2 pt-2 border-t">
        <div class="font-bold text-slate-800">Lịch làm việc gần đây &amp; sắp tới</div>
        <div id="admDocSchedList" class="grid sm:grid-cols-2 gap-2 max-h-44 overflow-y-auto"></div>
      </div>
    </div>
  </div>

  <!-- Ca khám & Ngày nghỉ lễ -->
  <div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Khung Ca khám</h3>
      <div class="grid grid-cols-2 gap-2 text-xs mb-3">
        <input id="ca_ten" placeholder="Tên ca (VD: Ca Sáng)" class="px-3 py-2 rounded-xl border col-span-2">
        <input id="ca_start" type="time" value="07:30" class="px-3 py-2 rounded-xl border">
        <input id="ca_end" type="time" value="11:30" class="px-3 py-2 rounded-xl border">
        <input id="ca_max" type="number" value="20" placeholder="SL tối đa" class="px-3 py-2 rounded-xl border">
        <input id="ca_dur" type="number" value="15" placeholder="Phút/lượt" class="px-3 py-2 rounded-xl border">
      </div>
      <button onclick="addShift()" class="w-full py-2 rounded-xl bg-[#0F4C81] text-white text-xs font-semibold mb-3">Thêm ca khám</button>
      <div id="shiftList" class="space-y-2 text-xs">Đang tải...</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Ngày nghỉ lễ (Tự động né khi xếp lịch)</h3>
      <div class="grid grid-cols-3 gap-2 text-xs mb-3">
        <input id="hol_date" type="date" class="px-3 py-2 rounded-xl border">
        <input id="hol_name" placeholder="Tên ngày lễ" class="px-3 py-2 rounded-xl border col-span-2">
      </div>
      <button onclick="addHoliday()" class="w-full py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold mb-3">Thêm ngày nghỉ lễ</button>
      <div id="holList" class="text-xs text-slate-600 flex flex-wrap gap-2"></div>
    </div>
  </div>
</section>

<!-- TAB 3: DUTY ROSTER 24/7 & KTV/NHÂN SỰ -->
<section id="tab-duty" class="admin-tab-panel hidden space-y-6">
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
    <div>
      <h3 class="font-bold text-base text-slate-800">Phân công Ca làm việc / Ca trực (KTV XN, KTV CĐHA &amp; Nhân sự)</h3>
      <p class="text-xs text-slate-500">Admin trực tiếp sắp xếp ca làm việc cho KTV Xét nghiệm, KTV CĐHA và khối hỗ trợ; Bác sĩ &amp; Y tá có thể do Trưởng khoa hoặc Admin phân công.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
      <div class="lg:col-span-2">
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nhân sự / KTV</label>
        <select id="duty_user" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
      </div>
      <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Khoa (tùy chọn)</label>
        <select id="duty_khoa" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
      </div>
      <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ngày làm việc</label>
        <input id="duty_date" type="date" class="w-full px-3 py-2 rounded-xl border border-slate-300">
      </div>
      <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ca làm việc</label>
        <select id="duty_ca" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
      </div>
      <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Loại ca</label>
        <div class="flex gap-1.5">
          <select id="duty_type" class="flex-1 px-2.5 py-2 rounded-xl border border-slate-300 bg-white">
            <option value="thuong">Ngày thường</option>
            <option value="cuoi_tuan">Cuối tuần</option>
            <option value="ngay_le">Ngày lễ</option>
          </select>
          <button type="button" onclick="assignDuty()" class="px-3.5 py-2 rounded-xl bg-[#0F4C81] hover:bg-[#0c3c66] text-white font-bold shrink-0">Xếp ca</button>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
      <div>
        <h3 class="font-bold text-base text-slate-800">Danh sách Lịch làm việc &amp; Ca trực toàn viện</h3>
        <p class="text-xs text-slate-500">Theo dõi lịch đã phân công và trạng thái nhân sự xác nhận nhận ca.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <select id="duty_filter_role" onchange="loadDuties()" class="px-3 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả vai trò</option>
          <option value="ktv_xn">KTV Xét nghiệm</option>
          <option value="ktv_cdha">KTV CĐHA</option>
          <option value="bacsi">Bác sĩ</option>
          <option value="yta">Y tá</option>
          <option value="duocsi">Dược sĩ</option>
          <option value="thungan">Thu ngân</option>
          <option value="checkin">Lễ tân</option>
        </select>
        <input id="duty_filter_date" type="date" onchange="loadDuties()" class="px-3 py-1.5 rounded-xl border">
        <button type="button" onclick="document.getElementById('duty_filter_role').value=''; document.getElementById('duty_filter_date').value=''; loadDuties(true);" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Xem tất cả</button>
      </div>
    </div>
    <div id="dutyList" class="space-y-2 text-xs">Đang tải...</div>
  </div>
</section>

<!-- TAB 4: STAFF MANAGEMENT -->
<section id="tab-staff" class="admin-tab-panel hidden space-y-6">
  <div id="staffDashboardStats" class="grid grid-cols-2 md:grid-cols-5 gap-3"></div>
  <div id="staffRoleBreakdown" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2"></div>
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
      <h3 class="font-bold text-base text-slate-800">Quản lý Tài khoản Nhân sự toàn viện</h3>
      <div class="flex flex-wrap items-center gap-2">
        <button onclick="bulkEditPerm(true)" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">Mở sửa TT tất cả</button>
        <button onclick="bulkEditPerm(false)" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">Khóa sửa TT tất cả</button>
        <input id="staff_search" oninput="window.debounceCall('admin_staff', loadStaff, 280)" placeholder="Tìm tên / SĐT / Email..." class="px-3 py-1.5 rounded-xl border text-xs w-44">
        <select id="staff_filter_status" onchange="loadStaff()" class="px-3 py-1.5 rounded-xl border text-xs">
          <option value="">Tất cả trạng thái</option>
          <option value="active">Đang hoạt động</option>
          <option value="inactive">Đã khóa</option>
        </select>
        <select id="staff_filter_role" onchange="loadStaff()" class="px-3 py-1.5 rounded-xl border text-xs">
        <option value="">Tất cả vai trò</option>
        <option value="bacsi">Bác sĩ</option>
        <option value="yta">Y tá / Điều dưỡng</option>
        <option value="checkin">Lễ tân (Tiếp nhận)</option>
        <option value="thungan">Thu ngân</option>
        <option value="duocsi">Dược sĩ</option>
        <option value="ktv_xn">KTV Xét nghiệm</option>
        <option value="ktv_cdha">KTV CĐHA</option>
        <option value="admin">Quản trị viên</option>
      </select>
      </div>
    </div>
    <div class="grid md:grid-cols-6 gap-2 text-xs mb-4">
      <select id="stf_role" class="px-3 py-2 rounded-xl border">
        <option value="yta">Y tá</option>
        <option value="checkin">Lễ tân</option>
        <option value="thungan">Thu ngân</option>
        <option value="duocsi">Dược sĩ</option>
        <option value="ktv_xn">KTV Xét nghiệm</option>
        <option value="ktv_cdha">KTV CĐHA</option>
        <option value="admin">Admin</option>
      </select>
      <input id="stf_ho" placeholder="Họ" class="px-3 py-2 rounded-xl border">
      <input id="stf_ten" placeholder="Tên" class="px-3 py-2 rounded-xl border">
      <input id="stf_sdt" placeholder="Số điện thoại" class="px-3 py-2 rounded-xl border">
      <input id="stf_email" placeholder="Email" class="px-3 py-2 rounded-xl border">
      <input id="stf_pass" type="password" placeholder="Mật khẩu (>=6 ký tự)" class="px-3 py-2 rounded-xl border">
    </div>
    <button onclick="createStaff()" class="mb-4 px-4 py-2 rounded-xl bg-[#0F4C81] text-white text-xs font-semibold">Tạo tài khoản nhân viên</button>
    <div id="staffList" class="space-y-2 text-xs">Đang tải...</div>
  </div>
</section>

<!-- TAB 4B: HR TIMEKEEPING & PAYROLL KPI -->
<section id="tab-hr" class="admin-tab-panel hidden space-y-6">
  <div class="bg-gradient-to-r from-[#0F4C81] to-teal-600 rounded-2xl p-4 text-white flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-xs uppercase tracking-wider text-white/80 font-bold">Vị trí chấm công hợp lệ (Bán kính 500m)</div>
      <div class="font-extrabold text-base">Bệnh viện MediCore - ĐH Thủ Dầu Một</div>
      <div class="text-xs text-white/85">06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương (10.9805, 106.6745)</div>
    </div>
    <div class="text-xs text-white/90 font-semibold bg-white/15 px-3 py-2 rounded-xl">
      📱 Nhân viên chấm công GPS/Khuôn mặt trên App điện thoại
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">Duyệt chấm công Trưởng khoa tháng hiện tại (kèm ảnh xác thực khuôn mặt)</h3>
        <p class="text-[11px] text-slate-500">Mặc định chỉ hiển thị lượt chấm công của <strong>Trưởng khoa</strong> trong tháng hiện tại để Admin duyệt. Gõ tên vào ô tìm kiếm để tra cứu nhanh các bác sĩ / nhân sự khác.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <select id="hr_att_mode" onchange="toggleHrAttMode()" class="px-2.5 py-1.5 rounded-xl border bg-slate-50 font-semibold text-slate-700">
          <option value="month" selected>Xem theo tháng</option>
          <option value="day">Xem theo ngày</option>
        </select>
        <div id="hr_att_month_wrap" class="flex items-center gap-1.5">
          <select id="hr_att_month" onchange="syncHrMonthFromAtt()" class="px-2.5 py-1.5 rounded-xl border bg-white font-semibold">
            <option value="1">Tháng 1</option><option value="2">Tháng 2</option><option value="3">Tháng 3</option>
            <option value="4">Tháng 4</option><option value="5">Tháng 5</option><option value="6">Tháng 6</option>
            <option value="7">Tháng 7</option><option value="8">Tháng 8</option><option value="9">Tháng 9</option>
            <option value="10">Tháng 10</option><option value="11">Tháng 11</option><option value="12">Tháng 12</option>
          </select>
          <input type="number" id="hr_att_year" onchange="syncHrMonthFromAtt()" class="w-20 px-2.5 py-1.5 rounded-xl border bg-white" value="2026">
        </div>
        <input type="date" id="hr_att_date" onchange="loadHrData()" class="hidden px-3 py-1.5 rounded-xl border bg-white">
        <button onclick="loadHrData()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
        <button onclick="exportHrAttendanceCsv()" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Xuất Excel (CSV)</button>
        <button onclick="adminApproveAllAtt()" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Duyệt tất cả</button>
      </div>
    </div>

    <!-- Thanh Lọc thông minh Chấm công -->
    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
      <div class="grid sm:grid-cols-12 gap-2">
        <div class="sm:col-span-4 relative">
          <input type="text" id="hr_att_search" oninput="renderHrAttList()" placeholder="Tìm thông minh (không dấu): tên, SĐT, ngày 22/12, người duyệt..." class="w-full px-3 py-1.5 rounded-xl border border-slate-300 bg-white">
        </div>
        <div class="sm:col-span-3">
          <select id="hr_att_role" onchange="renderHrAttList()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="truong_khoa" selected>Trưởng khoa (Mặc định)</option>
            <option value="">Tất cả vai trò</option>
            <option value="bacsi">Bác sĩ</option>
            <option value="yta">Y tá / Điều dưỡng</option>
            <option value="checkin">Lễ tân</option>
            <option value="thungan">Thu ngân / Kế toán</option>
            <option value="duocsi">Dược sĩ</option>
            <option value="ktv_xn">KTV Xét nghiệm</option>
            <option value="ktv_cdha">KTV CĐHA</option>
          </select>
        </div>
        <div class="sm:col-span-3">
          <select id="hr_att_approval" onchange="renderHrAttList()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
            <option value="">Tất cả trạng thái duyệt</option>
            <option value="cho_admin">Chờ Admin duyệt</option>
            <option value="cho_truong_khoa">Chờ Trưởng khoa duyệt</option>
            <option value="da_duyet">Đã duyệt</option>
            <option value="tu_choi">Từ chối</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <select id="hr_att_status" onchange="renderHrAttList()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
            <option value="">Mọi tình trạng</option>
            <option value="dung_gio">Đúng giờ / HT</option>
            <option value="di_muon">Đi muộn</option>
            <option value="ve_som">Về sớm</option>
            <option value="ngoai_vi_tri">Ngoài vị trí</option>
          </select>
        </div>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div id="hrAttQuickChips" class="flex flex-wrap items-center gap-1.5"></div>
        <div class="flex items-center gap-2">
          <span id="hrAttCountBadge" class="text-[11px] font-semibold text-slate-500"></span>
          <button type="button" id="hrAttResetBtn" onclick="resetHrAttFilters()" class="hidden px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-[11px]">Xóa bộ lọc</button>
        </div>
      </div>
    </div>

    <div id="hrAttSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="hrAttList" class="space-y-2.5 text-xs max-h-[520px] overflow-y-auto pr-1"></div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">Bảng lương &amp; Thù lao KPI tự động</h3>
        <p class="text-xs text-slate-500">Tổng hợp từ Chấm công + Ca trực 24/7 + Số ca khám hoàn thành + Chỉ định CLS</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <select id="hr_month" onchange="loadPayroll()" class="px-3 py-1.5 rounded-xl border">
          <option value="1">Tháng 1</option><option value="2">Tháng 2</option><option value="3">Tháng 3</option>
          <option value="4">Tháng 4</option><option value="5">Tháng 5</option><option value="6">Tháng 6</option>
          <option value="7">Tháng 7</option><option value="8">Tháng 8</option><option value="9">Tháng 9</option>
          <option value="10">Tháng 10</option><option value="11">Tháng 11</option><option value="12">Tháng 12</option>
        </select>
        <input id="hr_year" type="number" onchange="loadPayroll()" class="w-20 px-2.5 py-1.5 rounded-xl border" value="2026">
        <button onclick="exportPayrollCsv()" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Xuất Excel (CSV)</button>
        <button onclick="calculatePayroll()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-bold">Tính lương tháng tự động</button>
      </div>
    </div>
    <!-- Lọc thông minh Bảng lương KPI -->
    <div class="grid sm:grid-cols-12 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
      <div class="sm:col-span-4">
        <input type="text" id="hr_pay_search" oninput="renderPayrollTable()" placeholder="Tìm nhân viên (không dấu)..." class="w-full px-3 py-1.5 rounded-xl border border-slate-300 bg-white">
      </div>
      <div class="sm:col-span-3">
        <select id="hr_pay_role" onchange="renderPayrollTable()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
          <option value="">Tất cả vai trò</option>
          <option value="bacsi">Bác sĩ</option>
          <option value="yta">Y tá / Điều dưỡng</option>
          <option value="checkin">Lễ tân</option>
          <option value="thungan">Thu ngân / Kế toán</option>
          <option value="duocsi">Dược sĩ</option>
          <option value="ktv_xn">KTV Xét nghiệm</option>
          <option value="ktv_cdha">KTV CĐHA</option>
        </select>
      </div>
      <div class="sm:col-span-3">
        <select id="hr_pay_status" onchange="renderPayrollTable()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
          <option value="">Mọi trạng thái phiếu</option>
          <option value="nhap">Nháp (Chưa gửi)</option>
          <option value="cho_ketoan_duyet">Chờ Kế toán duyệt</option>
          <option value="da_duyet">Kế toán đã duyệt</option>
          <option value="da_chi_tra">Đã chi trả</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <select id="hr_pay_sort" onchange="renderPayrollTable()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white">
          <option value="total_desc">Thu nhập ↓</option>
          <option value="kpi_desc">KPI ↓</option>
          <option value="days_desc">Ngày công ↓</option>
          <option value="name_asc">Tên A → Z</option>
        </select>
      </div>
    </div>
    <div id="hrPayrollSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="hrPayrollCount" class="text-[11px] font-semibold text-slate-500"></div>
    <div id="hrPayrollTable" class="overflow-x-auto text-xs"></div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
    <div class="flex items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">Duyệt đơn Nghỉ phép &amp; Đổi ca trực toàn viện</h3>
        <p class="text-xs text-slate-500">Xử lý đơn của Trưởng khoa và nhân sự các bộ phận khác.</p>
      </div>
      <button onclick="loadAdminLeaveRequests()" class="px-3 py-1.5 rounded-xl bg-slate-100 font-semibold text-xs">Tải lại</button>
    </div>
    <div id="adminLeaveList" class="space-y-2 text-xs max-h-72 overflow-y-auto">Đang tải...</div>
  </div>
</section>

<!-- TAB 5: DOCTORS, PATIENTS & APPOINTMENTS -->
<section id="tab-clinical" class="admin-tab-panel hidden space-y-6">
  <div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Danh sách Bác sĩ (Bổ nhiệm Trưởng khoa &amp; Khóa TK)</h3>
      <div id="doctorAdminList" class="space-y-2 text-xs max-h-96 overflow-y-auto">Đang tải...</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="flex items-center justify-between gap-2 mb-3">
        <h3 class="font-bold text-base text-slate-800">Quản lý Bệnh nhân</h3>
        <input id="bn_search" oninput="window.debounceCall('admin_patients', loadPatients, 280)" placeholder="Tìm tên / SĐT..." class="px-3 py-1.5 rounded-xl border text-xs w-44">
      </div>
      <div id="patientAdminList" class="space-y-2 text-xs max-h-96 overflow-y-auto">Đang tải...</div>
    </div>
  </div>
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
      <div>
        <h3 class="font-bold text-base text-slate-800">Lịch khám toàn viện</h3>
        <div id="apptAdminCount" class="text-[11px] text-slate-500">Hiển thị các lịch khám gần nhất</div>
      </div>
      <div class="flex items-center gap-2">
        <button onclick="resetAdminApptFilter()" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-600">Xóa lọc</button>
        <button onclick="loadAllAppointments()" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] hover:bg-[#0B3A63] text-white text-xs font-semibold">Lọc / Làm mới</button>
      </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-2 mb-3 text-xs">
      <input id="apptAdminSearch" type="text" placeholder="Tìm #mã lịch, tên BN, SĐT, bác sĩ..." onkeydown="if(event.key==='Enter') loadAllAppointments()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0F4C81]">
      <input id="apptAdminDate" type="date" onchange="loadAllAppointments()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0F4C81]">
      <select id="apptAdminStatus" onchange="loadAllAppointments()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0F4C81]">
        <option value="">-- Tất cả trạng thái --</option>
        <option value="pending">Chờ xác nhận (pending)</option>
        <option value="confirmed">Đã xác nhận (confirmed)</option>
        <option value="examining">Đang khám (examining)</option>
        <option value="cho_ket_qua_xn">Chờ kết quả CLS</option>
        <option value="completed">Hoàn thành (completed)</option>
        <option value="no-show">Quá giờ / Vắng mặt (no-show)</option>
        <option value="cancelled">Đã hủy (cancelled)</option>
      </select>
      <select id="apptAdminCoc" onchange="loadAllAppointments()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-[#0F4C81]">
        <option value="">-- Tất cả trạng thái cọc --</option>
        <option value="cho_coc">Chờ đóng cọc</option>
        <option value="da_coc">Đã đóng cọc</option>
        <option value="mat_coc">Mất cọc (trễ giờ)</option>
      </select>
    </div>
    <div id="apptAdminList" class="space-y-2 text-xs max-h-96 overflow-y-auto">Đang tải...</div>
  </div>
</section>

<!-- TAB 6: CATALOG & INPATIENT BEDS -->
<section id="tab-catalog" class="admin-tab-panel hidden space-y-6">
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-[#0F4C81]">Quản lý Khu điều trị theo Khoa, Trưởng khoa &amp; Giường bệnh</h3>
        <p class="text-xs text-slate-500">Chia rõ từng Khu theo Khoa, phân công 1 Trưởng khoa quản lý nhân sự trong khoa và theo dõi phòng/giường trống.</p>
      </div>
      <div class="flex items-center gap-2">
        <button onclick="printAdminZonesReport()" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-semibold">In Báo cáo Khu &amp; Giường PDF</button>
        <button onclick="loadAdminZonesOverview()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold">Làm mới Khu</button>
      </div>
    </div>
    <div class="grid md:grid-cols-5 gap-2 text-xs bg-slate-50 p-3 rounded-xl border">
      <input id="kz_id" type="hidden">
      <input id="kz_ten" placeholder="Tên khu (VD: Khu A - Nội khoa)" class="px-3 py-2 rounded-xl border bg-white">
      <input id="kz_tang" placeholder="Tầng (VD: Tầng 2)" class="px-3 py-2 rounded-xl border bg-white">
      <select id="kz_khoa" class="px-3 py-2 rounded-xl border bg-white"><option value="">-- Chọn Khoa --</option></select>
      <select id="kz_chief" class="px-3 py-2 rounded-xl border bg-white"><option value="">-- Trưởng khoa phụ trách --</option></select>
      <button onclick="saveAdminZone()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold hover:opacity-95">Lưu Khu &amp; Trưởng khoa</button>
    </div>
    <div id="adminZonesOverviewBox" class="space-y-3 text-xs">Đang tải khu điều trị...</div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <h3 class="font-bold text-base text-slate-800 mb-3">Phòng bệnh &amp; Giường nội trú</h3>
    <div class="grid md:grid-cols-5 gap-2 text-xs mb-4">
      <input id="pb_ten" placeholder="Tên phòng (VD: Phòng 201)" class="px-3 py-2 rounded-xl border">
      <input id="pb_loai" placeholder="Loại (Thường / VIP / ICU)" value="Thường" class="px-3 py-2 rounded-xl border">
      <input id="pb_gia" type="number" value="500000" placeholder="Giá/ngày (VNĐ)" class="px-3 py-2 rounded-xl border">
      <input id="pb_sogiuong" type="number" value="4" placeholder="Số giường tạo sẵn" class="px-3 py-2 rounded-xl border">
      <button onclick="createInpatientRoom()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm phòng bệnh</button>
    </div>
    <div id="inpatientRoomList" class="grid md:grid-cols-2 gap-3 text-xs">Đang tải...</div>
  </div>

  <div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Khoa chuyên môn</h3>
      <div class="flex gap-2 text-xs mb-3">
        <input id="kh_ten" placeholder="Tên khoa mới" class="flex-1 px-3 py-2 rounded-xl border">
        <button onclick="createKhoa()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm</button>
      </div>
      <div id="khoaCatalogList" class="space-y-1.5 text-xs max-h-64 overflow-y-auto"></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Phòng khám ngoại trú</h3>
      <div class="flex gap-2 text-xs mb-3">
        <input id="pk_ten" placeholder="Tên phòng" class="flex-1 px-3 py-2 rounded-xl border">
        <input id="pk_khu" placeholder="Khu" value="Khu A" class="w-20 px-2 py-2 rounded-xl border">
        <button onclick="createClinicRoom()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm</button>
      </div>
      <div id="clinicCatalogList" class="space-y-1.5 text-xs max-h-64 overflow-y-auto"></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h3 class="font-bold text-base text-slate-800">Bảng giá Dịch vụ y tế &amp; CLS</h3>
        <input id="dv_search" oninput="renderServiceCatalog()" placeholder="Tìm dịch vụ..." class="px-2.5 py-1 rounded-xl border text-xs w-36">
      </div>
      <div class="flex gap-2 text-xs mb-3">
        <input id="dv_ten" placeholder="Tên dịch vụ" class="flex-1 px-3 py-2 rounded-xl border">
        <input id="dv_gia" type="number" placeholder="Giá" value="150000" class="w-24 px-2 py-2 rounded-xl border">
        <button onclick="createService()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm</button>
      </div>
      <div id="serviceCatalogList" class="space-y-1.5 text-xs max-h-64 overflow-y-auto"></div>
    </div>
  </div>

  <div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <h3 class="font-bold text-base text-slate-800 mb-3">Danh mục Bệnh lý (ICD-10)</h3>
      <div class="flex gap-2 text-xs mb-3">
        <input id="bn_icd" placeholder="Mã ICD-10 (VD: J00)" class="w-28 px-2.5 py-2 rounded-xl border">
        <input id="bn_ten" placeholder="Tên bệnh lý" class="flex-1 px-3 py-2 rounded-xl border">
        <button onclick="createBenh()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm</button>
      </div>
      <div id="benhCatalogList" class="space-y-1.5 text-xs max-h-64 overflow-y-auto"></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h3 class="font-bold text-base text-slate-800">Bảng giá &amp; Danh mục Thuốc</h3>
        <input id="th_search" oninput="renderThuocCatalog()" placeholder="Tìm thuốc..." class="px-2.5 py-1 rounded-xl border text-xs w-36">
      </div>
      <div class="grid grid-cols-5 gap-2 text-xs mb-3">
        <input id="th_ten" placeholder="Tên thuốc" class="col-span-2 px-3 py-2 rounded-xl border">
        <input id="th_dvt" placeholder="ĐVT" value="Viên" class="px-2 py-2 rounded-xl border">
        <input id="th_gia" type="number" placeholder="Giá bán" value="10000" class="px-2 py-2 rounded-xl border">
        <button onclick="createThuoc()" class="px-3 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Thêm</button>
      </div>
      <div id="thuocCatalogList" class="space-y-1.5 text-xs max-h-64 overflow-y-auto"></div>
    </div>
  </div>

  <!-- Modal Sửa Giá Dịch vụ / Thuốc -->
  <div id="editCatalogModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-5 space-y-3 text-xs">
      <div class="flex items-center justify-between border-b pb-2">
        <h4 id="editCatTitle" class="font-bold text-sm text-[#0F4C81]">Cập nhật bảng giá</h4>
        <button type="button" onclick="document.getElementById('editCatalogModal').classList.add('hidden')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">✕</button>
      </div>
      <input type="hidden" id="ec_type"><input type="hidden" id="ec_id">
      <div class="space-y-2.5">
        <div><label class="block font-semibold text-slate-600 mb-1">Tên hạng mục</label><input id="ec_name" class="w-full px-3 py-2 rounded-xl border"></div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="block font-semibold text-slate-600 mb-1">Đơn giá (VNĐ)</label><input id="ec_price" type="number" min="0" class="w-full px-3 py-2 rounded-xl border font-bold text-[#0F4C81]"></div>
          <div id="ec_dvt_wrap"><label class="block font-semibold text-slate-600 mb-1">Đơn vị tính</label><input id="ec_dvt" class="w-full px-3 py-2 rounded-xl border"></div>
        </div>
        <div id="ec_warn_wrap"><label class="block font-semibold text-slate-600 mb-1">Ngưỡng cảnh báo tồn kho thấp</label><input id="ec_warn" type="number" min="0" class="w-full px-3 py-2 rounded-xl border"></div>
        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-sky-50 border border-sky-200 cursor-pointer"><input id="ec_bhyt" type="checkbox" class="rounded"> <span class="font-semibold text-[#0F4C81]">Được quỹ BHYT hỗ trợ chi trả</span></label>
      </div>
      <div class="flex justify-end gap-2 pt-2 border-t">
        <button type="button" onclick="document.getElementById('editCatalogModal').classList.add('hidden')" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Hủy</button>
        <button type="button" onclick="saveEditCatalogModal()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">Lưu cập nhật</button>
      </div>
    </div>
  </div>
</section>

<!-- Modal Xem trước Báo cáo Giao ban Tháng (A4) -->
<div id="monthlyReportModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3.5 bg-[#0F4C81] text-white">
      <div class="font-bold text-sm">🖨️ Xem trước Báo cáo Giao ban Vận hành Tháng (A4)</div>
      <div class="flex items-center gap-2">
        <button type="button" onclick="triggerPrintMonthlyReport()" class="px-3.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 text-xs font-extrabold">🖨️ In / Lưu PDF</button>
        <button type="button" onclick="document.getElementById('monthlyReportModal').classList.add('hidden')" class="px-2.5 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold">Đóng ✕</button>
      </div>
    </div>
    <div id="monthlyReportBody" class="p-6 overflow-y-auto text-xs space-y-4">Đang tổng hợp dữ liệu...</div>
  </div>
</div>

<!-- TAB 5: POLICY, BROADCAST & AUDIT -->
<section id="tab-policy" class="admin-tab-panel hidden space-y-6">
  <div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-sm shadow-sm">
      <h3 class="font-bold text-base text-slate-800">1. Cấu hình chính sách đặt lịch &amp; Tiền cọc (3 cấp)</h3>
      <div class="grid grid-cols-2 gap-2 text-xs">
        <select id="pol_scope" onchange="onPolicyScopeChange()" class="px-3 py-2 rounded-xl border bg-white">
          <option value="toan_vien">Toàn viện (mặc định)</option>
          <option value="khoa">Theo Khoa</option>
          <option value="bac_si">Theo Bác sĩ</option>
        </select>
        <select id="pol_scope_id" onchange="loadPolicyByScope()" class="px-3 py-2 rounded-xl border bg-white hidden"></select>
      </div>
      <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border"><input id="pol_req" type="checkbox"> <span>Yêu cầu đặt cọc khi đặt lịch online</span></label>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Số tiền cọc (VNĐ)</label>
          <input id="pol_amt" type="number" placeholder="100000" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-600 mb-1">Hoàn cọc trước (giờ)</label>
          <input id="pol_hrs" type="number" placeholder="24" class="w-full px-3 py-2 rounded-xl border">
        </div>
      </div>
      <button id="btn_save_policy" onclick="savePolicy()" class="w-full py-2.5 rounded-xl bg-[#0F4C81] text-white font-semibold hover:opacity-95">Lưu chính sách toàn viện</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-sm shadow-sm">
      <h3 class="font-bold text-base text-slate-800">2. Phát thông báo toàn viện</h3>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Tiêu đề thông báo</label>
        <input id="tb_title" placeholder="Ví dụ: Thông báo lịch nghỉ lễ" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Nội dung chi tiết</label>
        <textarea id="tb_body" rows="2" placeholder="Nội dung thông báo gửi tới người dùng..." class="w-full px-3 py-2 rounded-xl border"></textarea>
      </div>
      <button onclick="broadcastNotif()" class="w-full py-2.5 rounded-xl bg-teal-600 text-white font-semibold hover:bg-teal-700">Gửi thông báo</button>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">3. Nhật ký kiểm toán (Audit Log — Có bộ lọc thông minh)</h3>
        <p class="text-xs text-slate-500">Tra cứu theo người thao tác, bảng dữ liệu, hành động, IP hoặc khoảng thời gian.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <input id="audit_q" onkeydown="if(event.key==='Enter') loadAuditLogs()" placeholder="Tìm email, SĐT, hành động, IP..." class="px-3 py-1.5 rounded-xl border w-48">
        <input type="date" id="audit_from" onchange="loadAuditLogs()" class="px-2.5 py-1.5 rounded-xl border bg-white" title="Từ ngày">
        <input type="date" id="audit_to" onchange="loadAuditLogs()" class="px-2.5 py-1.5 rounded-xl border bg-white" title="Đến ngày">
        <button onclick="loadAuditLogs()" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] text-white font-semibold">Lọc</button>
      </div>
    </div>
    <div id="auditList" class="space-y-2 text-sm max-h-96 overflow-y-auto">Đang tải...</div>
  </div>
</section>

<!-- TAB 9: FINANCE, REFUNDS & PATIENT REVIEWS -->
<section id="tab-finance" class="admin-tab-panel hidden space-y-6">
  <!-- 1. Duyệt yêu cầu hoàn tiền -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">1. Duyệt yêu cầu Hoàn tiền Bệnh nhân</h3>
        <p class="text-xs text-slate-500">Xử lý các yêu cầu hoàn tiền tạm ứng / hủy lịch gửi từ App Bệnh nhân và tự động gửi thông báo.</p>
      </div>
      <button onclick="loadAdminRefunds()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold">Tải lại</button>
    </div>
    <div id="admRefundSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="admRefundList" class="space-y-2 text-xs max-h-80 overflow-y-auto">Đang tải...</div>
  </div>

  <!-- 2. Danh sách Hóa đơn toàn viện -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">2. Danh sách Hóa đơn toàn viện</h3>
        <p class="text-xs text-slate-500">Theo dõi chi tiết doanh thu, giảm trừ BHYT và công nợ chưa thanh toán.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <input id="fin_inv_q" oninput="renderAdminInvoices()" placeholder="Tìm tên BN, SĐT, #HĐ..." class="px-3 py-1.5 rounded-xl border w-44">
        <select id="fin_inv_status" onchange="loadAdminInvoices()" class="px-2.5 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả trạng thái</option>
          <option value="paid">Đã thanh toán</option>
          <option value="pending">Chờ thanh toán</option>
          <option value="cancelled">Đã hủy</option>
        </select>
        <input type="date" id="fin_inv_from" onchange="loadAdminInvoices()" class="px-2.5 py-1.5 rounded-xl border bg-white" title="Từ ngày">
        <input type="date" id="fin_inv_to" onchange="loadAdminInvoices()" class="px-2.5 py-1.5 rounded-xl border bg-white" title="Đến ngày">
        <button onclick="loadAdminInvoices(); loadAdminRevenueBreakdown();" class="px-3 py-1.5 rounded-xl bg-[#0F4C81] text-white font-semibold">Lọc</button>
        <button onclick="exportInvoicesCsv()" class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Xuất Excel (CSV)</button>
      </div>
    </div>
    <div id="admInvoiceSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="admInvoiceTable" class="overflow-x-auto text-xs max-h-96 overflow-y-auto">Đang tải...</div>
  </div>

  <!-- 2b. Báo cáo Doanh thu chi tiết theo PTTT, Khoa & Bác sĩ -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">2b. Báo cáo Doanh thu chi tiết theo Phương thức, Khoa &amp; Bác sĩ</h3>
        <p class="text-[11px] text-slate-500">Tự động tổng hợp theo khoảng ngày đang lọc ở mục Hóa đơn phía trên.</p>
      </div>
      <button onclick="loadAdminRevenueBreakdown()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Làm mới</button>
    </div>
    <div class="grid lg:grid-cols-3 gap-4">
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
        <div class="font-bold text-[#0F4C81]">Theo Phương thức thanh toán</div>
        <div id="revByMethodBox" class="space-y-1.5">Đang tải...</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
        <div class="font-bold text-teal-800">Theo Khoa chuyên môn</div>
        <div id="revByDeptBox" class="space-y-1.5 max-h-56 overflow-y-auto">Đang tải...</div>
      </div>
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
        <div class="font-bold text-indigo-800">Top Bác sĩ tạo doanh thu</div>
        <div id="revByDoctorBox" class="space-y-1.5 max-h-56 overflow-y-auto">Đang tải...</div>
      </div>
    </div>
  </div>

  <!-- 3. Chất lượng & Đánh giá Bệnh nhân -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">3. Quản trị Chất lượng &amp; Đánh giá Bệnh nhân</h3>
        <p class="text-xs text-slate-500">Tổng hợp điểm hài lòng theo bác sĩ và lọc nhanh đánh giá thấp (1–2 sao) để Ban Giám đốc xử lý.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <input id="rev_search" oninput="renderAdminReviews()" placeholder="Tìm bác sĩ, bệnh nhân, nhận xét..." class="px-3 py-1.5 rounded-xl border w-52">
        <select id="rev_star_filter" onchange="renderAdminReviews()" class="px-2.5 py-1.5 rounded-xl border bg-white font-semibold">
          <option value="">Tất cả số sao</option>
          <option value="low">⚠ Đánh giá thấp (1–2★)</option>
          <option value="3">3 sao</option>
          <option value="high">Tích cực (4–5★)</option>
        </select>
        <button onclick="loadAdminReviews()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
      </div>
    </div>
    <div id="admReviewSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs"></div>
    <div id="admReviewList" class="space-y-2 text-xs max-h-96 overflow-y-auto">Đang tải...</div>
  </div>

  <!-- 4. Duyệt giấy tờ BHYT / Chuyển tuyến -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">4. Duyệt Giấy tờ BHYT &amp; Giấy chuyển tuyến</h3>
        <p class="text-[11px] text-slate-500">Kiểm tra ảnh thẻ BHYT / giấy chuyển tuyến bệnh nhân tải lên từ App và phê duyệt áp dụng hưởng BHYT.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <select id="bhyt_doc_status" onchange="loadAdminBhytDocs()" class="px-2.5 py-1.5 rounded-xl border bg-white">
          <option value="">Tất cả trạng thái</option>
          <option value="cho_duyet">Chờ duyệt</option>
          <option value="da_duyet">Đã duyệt</option>
          <option value="tu_choi">Từ chối</option>
        </select>
        <button onclick="loadAdminBhytDocs()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
      </div>
    </div>
    <div id="admBhytDocsList" class="space-y-2 max-h-80 overflow-y-auto">Đang tải...</div>
  </div>
</section>

<!-- TAB 10: PACKAGES, BANNERS & HOSPITAL GPS/FACE CONFIG -->
<section id="tab-marketing" class="admin-tab-panel hidden space-y-6">
  <!-- 1. Cấu hình Bệnh viện, GPS chấm công & Đặt lại khuôn mặt -->
  <div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="font-bold text-base text-slate-800">1. Cấu hình Bệnh viện &amp; GPS Chấm công</h3>
          <p class="text-[11px] text-slate-500">Áp dụng tức thì cho App điện thoại (vị trí, bán kính, bật/tắt check vị trí).</p>
        </div>
        <button onclick="loadHospitalConfig()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
      </div>
      <div class="grid sm:grid-cols-2 gap-2.5">
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-600 mb-1">Tên Bệnh viện</label>
          <input id="cfg_h_name" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-600 mb-1">Địa chỉ cơ sở</label>
          <input id="cfg_h_addr" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Hotline hỗ trợ</label>
          <input id="cfg_h_hotline" placeholder="1900 6868" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Bán kính chấm công (mét)</label>
          <input id="cfg_h_radius" type="number" min="50" max="20000" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Vĩ độ (Latitude)</label>
          <input id="cfg_h_lat" type="number" step="0.000001" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Kinh độ (Longitude)</label>
          <input id="cfg_h_lng" type="number" step="0.000001" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Giờ vào ca chuẩn</label>
          <input id="cfg_h_start" type="time" value="08:00" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Giờ ra ca chuẩn</label>
          <input id="cfg_h_end" type="time" value="17:00" class="w-full px-3 py-2 rounded-xl border">
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-600 mb-1">Ngưỡng cho phép trễ (phút)</label>
          <input id="cfg_h_grace" type="number" min="0" max="120" value="15" class="w-full px-3 py-2 rounded-xl border">
        </div>
      </div>
      <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
        <input id="cfg_h_enforce_gps" type="checkbox" class="w-4 h-4">
        <span class="font-semibold text-amber-900">Bắt buộc kiểm tra vị trí GPS trong bán kính khi nhân viên chấm công</span>
      </label>
      <button onclick="saveHospitalConfig()" class="w-full py-2.5 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">Lưu cấu hình Bệnh viện &amp; GPS</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
      <div class="flex items-center justify-between gap-2">
        <div>
          <h3 class="font-bold text-base text-slate-800">2. Khuôn mặt chuẩn nhân viên (Reset 1 chạm)</h3>
          <p class="text-[11px] text-slate-500">Đặt lại khuôn mặt chuẩn khi nhân viên cần đăng ký lại mặt mới trên App.</p>
        </div>
        <input id="cfg_face_q" oninput="renderEnrolledFaces()" placeholder="Tìm nhân viên..." class="px-2.5 py-1.5 rounded-xl border w-36">
      </div>
      <div id="admEnrolledFacesList" class="space-y-2 max-h-80 overflow-y-auto">Đang tải...</div>
    </div>
  </div>

  <!-- 3. Quản lý Gói khám sức khỏe -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">3. Quản lý Gói khám sức khỏe</h3>
        <p class="text-[11px] text-slate-500">Thêm, bật/tắt gói khám hiển thị trên App Bệnh nhân và theo dõi lượt đăng ký.</p>
      </div>
      <button onclick="loadAdminPackages()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
    </div>
    <div class="grid sm:grid-cols-12 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
      <input id="pkg_ma" placeholder="Mã gói (VD: GOI_TONGQUAT)" class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="pkg_ten" placeholder="Tên gói khám..." class="sm:col-span-3 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="pkg_gia" type="number" placeholder="Giá gói (VNĐ)" class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="pkg_gia_goc" type="number" placeholder="Giá gốc (VNĐ)" class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="pkg_mota" placeholder="Mô tả ngắn..." class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <button onclick="createAdminPackage()" class="sm:col-span-1 px-3 py-1.5 rounded-lg bg-[#0F4C81] text-white font-bold">+ Thêm</button>
    </div>
    <div id="admPackagesList" class="grid md:grid-cols-2 gap-3">Đang tải...</div>
    <div>
      <div class="font-bold text-slate-700 mb-2">Lượt bệnh nhân đăng ký gói gần đây</div>
      <div id="admPackageBookingsList" class="space-y-1.5 max-h-56 overflow-y-auto"></div>
    </div>
  </div>

  <!-- 4. Quản lý Banner App Bệnh nhân -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h3 class="font-bold text-base text-slate-800">4. Quản lý Banner Trang chủ App Bệnh nhân</h3>
        <p class="text-[11px] text-slate-500">Thêm hoặc gỡ banner khuyến mãi / thông báo nổi bật trên App Bệnh nhân.</p>
      </div>
      <button onclick="loadAdminBanners()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold">Tải lại</button>
    </div>
    <div class="grid sm:grid-cols-12 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
      <input id="bn_tag" placeholder="Nhãn (VD: ƯU ĐÃI)" class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="bn_title" placeholder="Tiêu đề banner..." class="sm:col-span-3 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="bn_desc" placeholder="Mô tả ngắn..." class="sm:col-span-2 px-2.5 py-1.5 rounded-lg border bg-white">
      <input id="bn_file" type="file" accept="image/*" class="sm:col-span-2 text-[11px] px-1.5 py-1 rounded-lg border bg-white" title="Upload ảnh banner (tùy chọn)">
      <input id="bn_color" type="color" value="#0F4C81" class="sm:col-span-1 h-8 w-full rounded-lg border bg-white p-0.5" title="Màu nền">
      <select id="bn_action" class="sm:col-span-1 px-1.5 py-1.5 rounded-lg border bg-white">
        <option value="dat_lich">Đặt lịch</option>
        <option value="goi_kham">Gói khám</option>
        <option value="ai_tu_van">Trợ lý AI</option>
      </select>
      <button onclick="createAdminBanner()" class="sm:col-span-1 px-3 py-1.5 rounded-lg bg-teal-600 text-white font-bold">+ Thêm</button>
    </div>
    <div id="admBannersList" class="grid md:grid-cols-2 gap-3">Đang tải...</div>
  </div>
</section>

<!-- Modal Sửa Gói khám sức khỏe -->
<div id="editPkgModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-5 space-y-3 text-xs">
    <div class="flex items-center justify-between border-b pb-2.5">
      <h3 class="font-extrabold text-base text-[#0F4C81]">Sửa thông tin Gói khám</h3>
      <button type="button" onclick="closeEditPkgModal()" class="px-2 py-1 rounded-lg border text-slate-500 hover:bg-slate-100">✕</button>
    </div>
    <input type="hidden" id="edit_pkg_id">
    <div>
      <label class="block font-semibold text-slate-600 mb-1">Tên gói khám</label>
      <input id="edit_pkg_ten" class="w-full px-3 py-2 rounded-xl border">
    </div>
    <div class="grid grid-cols-2 gap-2.5">
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Giá gói (VNĐ)</label>
        <input id="edit_pkg_gia" type="number" min="0" class="w-full px-3 py-2 rounded-xl border">
      </div>
      <div>
        <label class="block font-semibold text-slate-600 mb-1">Giá gốc (VNĐ)</label>
        <input id="edit_pkg_gia_goc" type="number" min="0" class="w-full px-3 py-2 rounded-xl border">
      </div>
    </div>
    <div>
      <label class="block font-semibold text-slate-600 mb-1">Mô tả ngắn</label>
      <textarea id="edit_pkg_mota" rows="2" class="w-full px-3 py-2 rounded-xl border"></textarea>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="closeEditPkgModal()" class="px-4 py-2 rounded-xl border font-semibold text-slate-600">Hủy</button>
      <button type="button" onclick="saveEditPkgModal()" class="px-4 py-2 rounded-xl bg-[#0F4C81] hover:bg-blue-900 text-white font-bold">Lưu thay đổi</button>
    </div>
  </div>
</div>

<!-- Modal Chọn Bác sĩ & Phòng khám -->
<div id="doctorPickerModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden">
    <div class="bg-gradient-to-r from-[#0F4C81] to-[#0D9488] text-white px-6 py-4 flex items-center justify-between">
      <div>
        <div class="text-xs uppercase tracking-wider text-white/80 font-semibold" id="dp_subtitle">Xếp lịch làm việc</div>
        <h3 class="text-lg font-extrabold" id="dp_title">Chọn Bác sĩ &amp; Phòng khám</h3>
      </div>
      <button onclick="closeDoctorPicker()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center font-bold">✕</button>
    </div>
    <div class="p-5 space-y-4 text-xs">
      <div class="flex flex-wrap gap-3">
        <input id="dp_search" oninput="renderDoctorPickerCards()" placeholder="Tìm nhanh bác sĩ theo tên hoặc chuyên khoa..." class="flex-1 min-w-[200px] px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-[#0F4C81]">
        <div id="dp_room_wrap" class="w-56">
          <select id="dp_room" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-semibold"></select>
        </div>
      </div>
      <div id="dp_note_wrap" class="hidden">
        <input id="dp_note" placeholder="Ghi chú lý do đổi bác sĩ (tùy chọn)..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
      </div>
      <div id="dp_grid" class="grid sm:grid-cols-2 gap-2.5 max-h-72 overflow-y-auto pr-1"></div>
    </div>
    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
      <span id="dp_selected_label" class="text-xs text-slate-600 font-medium">Chưa chọn bác sĩ</span>
      <div class="flex gap-2">
        <button onclick="closeDoctorPicker()" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-100">Hủy</button>
        <button onclick="confirmDoctorPicker()" class="px-5 py-2 rounded-xl bg-[#0F4C81] text-white text-xs font-bold hover:opacity-95">Xác nhận</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
let revChartInstance = null;
let statusChartInstance = null;
let _cachedDocs = [];
let _cachedShifts = [];
let _cachedRooms = [];
let _cachedHolidays = [];
let _weekStart = getMonday(new Date());
const DAY_NAMES = {1:'Thứ 2',2:'Thứ 3',3:'Thứ 4',4:'Thứ 5',5:'Thứ 6',6:'Thứ 7',7:'Chủ nhật'};
const ROLE_LABELS = {admin:'Admin',bacsi:'Bác sĩ',yta:'Y tá',checkin:'Lễ tân',thungan:'Thu ngân',duocsi:'Dược sĩ',ktv_xn:'KTV XN',ktv_cdha:'KTV CĐHA'};

function getMonday(d) {
  const dt = new Date(d);
  const day = dt.getDay();
  const diff = dt.getDate() - day + (day === 0 ? -6 : 1);
  dt.setDate(diff);
  dt.setHours(0, 0, 0, 0);
  return dt;
}
function isoDate(d) {
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function fmtMoney(v) { return Number(v || 0).toLocaleString('vi-VN') + ' đ'; }

let _loadedTabs = { overview: true };
function switchAdminTab(name) {
  document.querySelectorAll('.admin-tab-panel').forEach(p => p.classList.add('hidden'));
  document.querySelectorAll('.admin-tab-btn').forEach(b => {
    b.classList.remove('bg-[#0F4C81]', 'text-white');
    b.classList.add('text-slate-600', 'hover:bg-slate-100');
  });
  document.getElementById('tab-' + name).classList.remove('hidden');
  const btn = document.getElementById('btn-tab-' + name);
  btn.classList.add('bg-[#0F4C81]', 'text-white');
  btn.classList.remove('text-slate-600', 'hover:bg-slate-100');
  if (!_loadedTabs[name]) {
    _loadedTabs[name] = true;
    if (name === 'hr') loadHrData();
    if (name === 'staff') loadStaff();
    if (name === 'finance') { loadAdminRefunds(); loadAdminInvoices(); loadAdminRevenueBreakdown(); loadAdminReviews(); loadAdminBhytDocs(); }
    if (name === 'marketing') { loadHospitalConfig(); loadAdminPackages(); loadAdminBanners(); }
  }
}

async function init() {
  const today = isoDate(new Date());
  const nextWeek = isoDate(new Date(Date.now() + 6 * 86400000));
  if (document.getElementById('bulk_from')) document.getElementById('bulk_from').value = today;
  if (document.getElementById('bulk_to')) document.getElementById('bulk_to').value = nextWeek;
  if (document.getElementById('duty_date')) document.getElementById('duty_date').value = today;

  const safeApi = (url) => api(url).catch(() => null);
  const [st, statsRes, pol, logs, hol, bedsRes, drugRes, docsRes, shiftsRes, roomsRes, khoaRes] = await Promise.all([
    safeApi('/admin/dashboard-stats'),
    safeApi('/admin/statistics'),
    safeApi('/chinh-sach-dat-lich'),
    safeApi('/admin/audit-logs?limit=30'),
    safeApi('/admin/ngay-le'),
    safeApi('/noi-tru/giuong-trong'),
    safeApi('/duoc/canh-bao-ton-kho'),
    safeApi('/admin/bac-si'),
    safeApi('/admin/ca-kham'),
    safeApi('/admin/phong-kham'),
    safeApi('/admin/khoa'),
  ]);

  const s = st?.data || {};
  const ov = statsRes?.data?.overview || {};
  const lowDrugs = drugRes?.data?.thuoc_sap_het || [];
  const freeBeds = bedsRes?.data || [];

  document.getElementById('statsCards').innerHTML = `
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Tổng bệnh nhân</div><div class="text-2xl font-extrabold text-[#0F4C81] mt-1">${s.total_patients ?? 0}</div><div class="text-[11px] text-emerald-600 mt-1">+${ov.newPatients ?? 0} mới tháng này</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Tổng bác sĩ</div><div class="text-2xl font-extrabold text-teal-600 mt-1">${s.total_doctors ?? 0}</div><div class="text-[11px] text-slate-500 mt-1">${s.bacSiTruc ?? 0} BS trực hôm nay</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Lịch khám hôm nay</div><div class="text-2xl font-extrabold text-amber-600 mt-1">${s.today_appointments ?? 0}</div><div class="text-[11px] text-slate-500 mt-1">Tháng: ${ov.totalAppointments ?? 0} lượt</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Doanh thu hôm nay</div><div class="text-xl font-extrabold text-emerald-700 mt-1">${fmtMoney(s.revenue)}</div><div class="text-[11px] text-slate-500 mt-1">Đã thu: ${ov.paidCount ?? 0} HĐ</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Giường trống</div><div class="text-2xl font-extrabold text-sky-700 mt-1">${freeBeds.length}</div><div class="text-[11px] text-slate-500 mt-1">Sẵn sàng nội trú</div></div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500 font-medium">Thuốc dưới ngưỡng</div><div class="text-2xl font-extrabold ${lowDrugs.length > 0 ? 'text-red-600' : 'text-slate-700'} mt-1">${lowDrugs.length}</div><div class="text-[11px] text-slate-500 mt-1">Cần nhập kho FEFO</div></div>`;

  document.getElementById('monthRevenueBadge').textContent = 'Tháng này: ' + fmtMoney(ov.revenue);

  const revDays = statsRes?.data?.revenueByDay || [];
  if (typeof Chart !== 'undefined') {
    if (revChartInstance) revChartInstance.destroy();
    revChartInstance = new Chart(document.getElementById('revenueChart'), {
      type: 'line',
      data: { labels: revDays.map(d => (d.date || '').slice(5)), datasets: [{ label: 'Doanh thu (VNĐ)', data: revDays.map(d => d.revenue), borderColor: '#0F4C81', backgroundColor: 'rgba(13, 148, 136, 0.14)', fill: true, tension: 0.35, pointRadius: 4, pointBackgroundColor: '#0D9488' }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    const stMap = statsRes?.data?.appointmentsByStatus || {};
    const stValues = [stMap.completed || 0, stMap.confirmed || 0, stMap.checked_in || 0, stMap.pending || 0, stMap.cancelled || 0];
    const hasAny = stValues.some(v => v > 0);
    if (statusChartInstance) statusChartInstance.destroy();
    statusChartInstance = new Chart(document.getElementById('statusChart'), {
      type: 'doughnut',
      data: { labels: ['Hoàn thành', 'Đã xác nhận', 'Đã tiếp nhận', 'Chờ xử lý', 'Đã hủy'], datasets: [{ data: hasAny ? stValues : [1], backgroundColor: hasAny ? ['#0D9488', '#0F4C81', '#0284C7', '#F59E0B', '#EF4444'] : ['#E2E8F0'] }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
    });
  }

  const topDocs = statsRes?.data?.topDoctors || [];
  document.getElementById('topDoctorsBox').innerHTML = topDocs.length === 0
    ? '<p class="text-slate-500 text-xs">Chưa có dữ liệu khám trong tháng.</p>'
    : topDocs.map((d, idx) => `<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between"><div class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-[#0F4C81] text-white text-xs font-bold flex items-center justify-center">${idx + 1}</span><div><div class="font-semibold text-slate-800">${d.tenBacSi}</div><div class="text-xs text-slate-500">${d.ChuyenKhoa ?? 'Đa khoa'}</div></div></div><span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-bold">${d.soLichKham} lượt</span></div>`).join('');

  document.getElementById('bedsBadge').textContent = `${freeBeds.length} giường trống`;
  document.getElementById('opsAlertBox').innerHTML = lowDrugs.length === 0
    ? '<p class="text-emerald-700 bg-emerald-50 p-3 rounded-xl border border-emerald-200">Tồn kho thuốc ổn định, chưa có thuốc dưới ngưỡng cảnh báo.</p>'
    : lowDrugs.slice(0, 10).map(t => `<div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex justify-between items-center"><span class="font-semibold text-amber-900">${t.TenThuoc}</span><span class="text-amber-800">Tồn: <strong>${t.SoLuongTon}</strong> / ${t.muc_canh_bao}</span></div>`).join('');

  // Populate dropdowns
  const docs = docsRes?.data || [];
  const shifts = shiftsRes?.data || [];
  const rooms = roomsRes?.data || [];
  const khoas = khoaRes?.data || [];
  _cachedDocs = docs;
  _cachedShifts = shifts;
  _cachedRooms = rooms;
  _cachedHolidays = hol?.data || [];

  if (document.getElementById('wk_khoa')) {
    document.getElementById('wk_khoa').innerHTML = '<option value="">Tất cả khoa</option>' + khoas.map(k => `<option value="${k.MaKhoa}">${k.TenKhoa}</option>`).join('');
  }
  if (document.getElementById('adm_dp_khoa')) {
    document.getElementById('adm_dp_khoa').innerHTML = '<option value="">Tất cả khoa</option>' + khoas.map(k => `<option value="${k.TenKhoa}">${k.TenKhoa}</option>`).join('');
  }

  const docOpts = docs.map(d => `<option value="${d.MaBacSi}">${d.HoTen || (d.ho + ' ' + d.ten)} (${d.ChuyenKhoa || ''})</option>`).join('');
  if (document.getElementById('bulk_doc')) document.getElementById('bulk_doc').innerHTML = docOpts;

  const shiftOpts = shifts.map(c => `<option value="${c.MaCa}">${c.TenCa} (${c.GioBatDau?.slice(0,5)}-${c.GioKetThuc?.slice(0,5)})</option>`).join('');
  if (document.getElementById('duty_ca')) document.getElementById('duty_ca').innerHTML = shiftOpts;
  if (document.getElementById('bulk_shifts')) {
    document.getElementById('bulk_shifts').innerHTML = shifts.map(c => `
      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border cursor-pointer">
        <input type="checkbox" value="${c.MaCa}" checked> ${c.TenCa} (${c.GioBatDau?.slice(0,5)}-${c.GioKetThuc?.slice(0,5)})
      </label>`).join('');
  }

  const roomOpts = rooms.map(r => `<option value="${r.MaPhong}">${r.TenPhong} (${r.Khu || ''})</option>`).join('');
  if (document.getElementById('bulk_room')) document.getElementById('bulk_room').innerHTML = roomOpts;

  if (document.getElementById('duty_khoa')) {
    document.getElementById('duty_khoa').innerHTML = '<option value="">-- Chọn Khoa --</option>' + khoas.map(k => `<option value="${k.MaKhoa}">${k.TenKhoa}</option>`).join('');
  }

  document.getElementById('shiftList').innerHTML = shifts.map(c => `
    <div class="p-3 rounded-xl border bg-slate-50 flex items-center justify-between">
      <div><div class="font-bold text-slate-800">${c.TenCa}</div><div class="text-slate-500">${c.GioBatDau?.slice(0,5)} - ${c.GioKetThuc?.slice(0,5)} • Tối đa ${c.SoLuongToiDa} BN</div></div>
      <button onclick="deleteShift(${c.MaCa})" class="px-2 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-semibold">Xóa</button>
    </div>`).join('');

  // Holidays
  const hols = hol?.data || [];
  document.getElementById('holList').innerHTML = hols.length === 0
    ? 'Chưa cấu hình ngày nghỉ lễ.'
    : hols.map(h => `<span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 inline-flex items-center gap-1.5">${h.ngay}: ${h.ten_ngay_le} <button onclick="deleteHoliday(${h.id})" class="text-red-600 font-bold">×</button></span>`).join('');

  // Policy & Audit
  const p = pol?.data || {};
  document.getElementById('pol_req').checked = !!(p.yeu_cau_coc == 1 || p.yeu_cau_coc === true);
  document.getElementById('pol_amt').value = p.so_tien_coc ?? 0;
  document.getElementById('pol_hrs').value = p.hoan_coc_truoc_gio ?? 24;

  const l = logs?.data || [];
  renderAuditLogsList(l);

  await Promise.allSettled([loadWeeklyBoard(), loadAdminDoctorPerformance(), loadStaff(), loadDuties(true), loadClinicalTab(), loadCatalogTab()]);
}

async function loadClinicalTab() {
  document.getElementById('doctorAdminList').innerHTML = _cachedDocs.map(d => {
    const isHead = d.la_truong_khoa == 1 || d.la_truong_khoa === true;
    const active = (d.trangthaihoatdong || 'active') === 'active';
    const canEdit = d.cho_phep_chinh_sua == 1 || d.cho_phep_chinh_sua === true;
    const photo = d.hinh_anh || d.avatar || `/uploads/avatars/avatar_${d.MaTaiKhoan}.svg`;
    return `<div class="p-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <img src="${photo}" alt="BS" class="w-10 h-10 rounded-full object-cover border bg-slate-50 shrink-0">
        <div><strong>BS. ${d.HoTen || (d.ho + ' ' + d.ten)}</strong> ${isHead ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">Trưởng khoa</span>' : ''}<div class="text-slate-500">${d.ChuyenKhoa || 'Đa khoa'} • ${d.sdt || ''}</div></div>
      </div>
      <div class="flex flex-wrap gap-1">
        <button onclick="changeDocPhoto(${d.MaBacSi})" class="px-2 py-1 rounded-lg bg-sky-50 text-[#0F4C81] font-semibold">Đổi ảnh</button>
        <button onclick="toggleEditPerm(${d.MaTaiKhoan}, ${canEdit ? 'false' : 'true'})" class="px-2 py-1 rounded-lg ${canEdit ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'} font-semibold">${canEdit ? 'Đang mở sửa' : 'Mở sửa TT'}</button>
        <button onclick="toggleHeadDoc(${d.MaBacSi})" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700 font-semibold">${isHead ? 'Gỡ TK' : 'Trưởng khoa'}</button>
        <button onclick="toggleDocStatus(${d.MaBacSi}, '${active ? 'inactive' : 'active'}')" class="px-2 py-1 rounded-lg bg-slate-100 font-semibold">${active ? 'Khóa' : 'Mở'}</button>
      </div>
    </div>`;
  }).join('');
  await Promise.all([loadPatients(), loadAllAppointments()]);
}

async function toggleHeadDoc(id) {
  const r = await api(`/admin/bac-si/${id}/truong-khoa`, 'PATCH', {});
  toast(r.message, r.success); if (r.success) init();
}
async function toggleDocStatus(id, st) {
  const r = await api(`/admin/bac-si/${id}/trang-thai`, 'PATCH', { trangthaihoatdong: st });
  toast(r.message, r.success); if (r.success) init();
}

async function loadPatients() {
  const q = document.getElementById('bn_search').value.trim();
  const res = await api('/admin/benh-nhan' + (q ? '?search=' + encodeURIComponent(q) : ''));
  const rows = res?.data || [];
  document.getElementById('patientAdminList').innerHTML = rows.slice(0, 30).map(p => {
    const active = (p.trangthaihoatdong || 'active') === 'active';
    return `<div class="p-2.5 rounded-xl border flex items-center justify-between gap-2">
      <div><strong>${escHtml(p.HoTen || ((p.ho || '') + ' ' + (p.ten || '')))}</strong><div class="text-slate-500">${escHtml(p.sdt || '')} • ${escHtml(p.email || '')}</div></div>
      <button onclick="togglePatient(${p.MaBenhNhan}, '${active ? 'inactive' : 'active'}')" class="px-2 py-1 rounded-lg ${active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'} font-semibold">${active ? 'Khóa' : 'Mở'}</button>
    </div>`;
  }).join('');
}
async function togglePatient(id, st) {
  const r = await api(`/admin/benh-nhan/${id}/trang-thai`, 'PATCH', { trangthaihoatdong: st });
  toast(r.message, r.success); loadPatients();
}

function resetAdminApptFilter() {
  const s = document.getElementById('apptAdminSearch');
  const d = document.getElementById('apptAdminDate');
  const st = document.getElementById('apptAdminStatus');
  const c = document.getElementById('apptAdminCoc');
  if (s) s.value = '';
  if (d) d.value = '';
  if (st) st.value = '';
  if (c) c.value = '';
  loadAllAppointments();
}

async function loadAllAppointments() {
  const params = new URLSearchParams({ per_page: '50' });
  const kw = (document.getElementById('apptAdminSearch')?.value || '').trim();
  const ngay = (document.getElementById('apptAdminDate')?.value || '').trim();
  const status = (document.getElementById('apptAdminStatus')?.value || '').trim();
  const coc = (document.getElementById('apptAdminCoc')?.value || '').trim();
  if (kw) params.set('search', kw);
  if (ngay) params.set('ngay', ngay);
  if (status) params.set('trang_thai', status);
  if (coc) params.set('trang_thai_coc', coc);

  const res = await api('/admin/lich-kham?' + params.toString());
  const rows = res?.data || [];
  const total = res?.pagination?.total ?? rows.length;
  const cntEl = document.getElementById('apptAdminCount');
  if (cntEl) cntEl.textContent = `Hiển thị ${rows.length} / Tổng ${total} lịch khám phù hợp`;
  const listEl = document.getElementById('apptAdminList');
  if (!rows.length) {
    listEl.innerHTML = '<div class="p-4 text-center text-slate-400">Không tìm thấy lịch khám nào khớp bộ lọc.</div>';
    return;
  }
  listEl.innerHTML = rows.slice(0, 50).map(a => {
    const patientName = a.BenhNhan?.HoTen || a.TenBenhNhan || 'BN';
    const doctorName = a.BacSi?.HoTen || a.TenBacSi || 'BS';
    const ngay = a.LichLamViec?.Ngay || a.Ngay || '';
    const ca = a.LichLamViec?.TenCa || a.TenCa || '';
    const isMatCoc = a.trang_thai_coc === 'mat_coc';
    const isNoShow = a.TrangThai === 'no-show' || a.TrangThai === 'vang_mat';
    const stBadge = isNoShow
      ? `<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold ml-1">Quá giờ / Vắng mặt</span>`
      : `<span class="px-2 py-0.5 rounded bg-slate-100 ml-1">${a.TrangThai}</span>`;
    const cocAmtText = Number(a.tien_coc || 0).toLocaleString('vi-VN');
    const cocBadge = isMatCoc
      ? `<span class="px-2 py-0.5 rounded bg-red-600 text-white font-bold ml-1 text-[11px]">Mất cọc ${cocAmtText}đ</span>`
      : (a.trang_thai_coc === 'da_coc' || a.trang_thai_coc === 'da_thu') && Number(a.tien_coc || 0) > 0
        ? `<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold ml-1 text-[11px]">Đã cọc ${cocAmtText}đ</span>`
        : a.trang_thai_coc === 'cho_coc' && Number(a.tien_coc || 0) > 0
          ? `<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-700 font-bold ml-1 text-[11px]">Chờ cọc ${cocAmtText}đ</span>`
          : '';
    return `
    <div class="p-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2">
      <div><strong>#${a.MaLichKham}</strong> • ${patientName} → <strong>${doctorName}</strong> (${ngay} ${ca}) ${stBadge}${cocBadge}</div>
      ${['cancelled', 'completed', 'examining', 'cho_ket_qua_xn', 'no-show'].includes(a.TrangThai) ? '' : `<button onclick="cancelApptAdmin(${a.MaLichKham})" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 font-semibold">Hủy lịch</button>`}
    </div>`;
  }).join('');
}
async function cancelApptAdmin(id) {
  const r = await api(`/admin/lich-kham/${id}/status`, 'PATCH', { trang_thai: 'cancelled' });
  toast(r.message, r.success); loadAllAppointments();
}

async function loadCatalogTab() {
  const [pbRes, khRes, dvRes, benhRes, thuocRes] = await Promise.all([
    api('/admin/phong-benh'),
    api('/admin/khoa'),
    api('/admin/dich-vu'),
    api('/admin/benh'),
    api('/admin/thuoc')
  ]);
  const pbs = pbRes?.data || [];
  document.getElementById('inpatientRoomList').innerHTML = pbs.length === 0 ? '<p class="text-slate-500">Chưa có phòng bệnh nội trú.</p>' : pbs.map(r => `
    <div class="p-3 rounded-xl border bg-slate-50">
      <div class="flex items-center justify-between mb-2">
        <div><strong>${r.TenPhong}</strong> (${r.LoaiPhong || 'Thường'}) • ${fmtMoney(r.GiaPhong)}/ngày</div>
        <button onclick="addBed(${r.MaPhong})" class="px-2 py-1 rounded-lg bg-[#0F4C81] text-white font-semibold">+ Giường</button>
      </div>
      <div class="flex flex-wrap gap-1.5">
        ${(r.giuong || []).map(g => {
          const bedLbl = { trong: 'Trống', co_benh_nhan: 'Có bệnh nhân', dang_su_dung: 'Có bệnh nhân', bao_tri: 'Chờ vệ sinh' }[g.TrangThai] || g.TrangThai;
          return `<button onclick="toggleBed(${g.MaGiuong}, '${g.TrangThai}')" class="px-2 py-1 rounded-lg border text-[11px] font-semibold ${g.TrangThai === 'trong' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : ['co_benh_nhan', 'dang_su_dung'].includes(g.TrangThai) ? 'bg-sky-50 border-sky-200 text-sky-700' : 'bg-amber-50 border-amber-200 text-amber-700'}">G#${g.MaGiuong}: ${bedLbl}</button>`;
        }).join('')}
      </div>
    </div>`).join('');

  document.getElementById('khoaCatalogList').innerHTML = (khRes?.data || []).map(k => `<div class="p-2 rounded-lg border flex justify-between"><span>${k.TenKhoa}</span><button onclick="delKhoa(${k.MaKhoa})" class="text-red-600 font-semibold">Xóa</button></div>`).join('');
  document.getElementById('clinicCatalogList').innerHTML = _cachedRooms.map(p => `<div class="p-2 rounded-lg border flex justify-between"><span>${p.TenPhong} (${p.Khu || ''})</span><button onclick="delClinic(${p.MaPhong})" class="text-red-600 font-semibold">Xóa</button></div>`).join('');
  window._catalogServices = dvRes?.data || [];
  window._catalogThuoc = thuocRes?.data || [];
  renderServiceCatalog();
  document.getElementById('benhCatalogList').innerHTML = (benhRes?.data || []).slice(0, 40).map(b => `<div class="p-2 rounded-lg border flex justify-between"><span><strong>${b.mabenhly || b.MaICD10 || b.MaBenh}</strong> • ${b.TenBenh}</span><button onclick="delBenh(${b.MaBenh})" class="text-red-600 font-semibold">Xóa</button></div>`).join('');
  renderThuocCatalog();
}

function renderServiceCatalog() {
  const box = document.getElementById('serviceCatalogList');
  if (!box) return;
  const q = normVi(document.getElementById('dv_search')?.value || '');
  const list = (window._catalogServices || []).filter(d => !q || normVi(`${d.TenDichVu} ${d.madichvuyte || ''}`).includes(q));
  box.innerHTML = list.length === 0
    ? '<p class="text-slate-400 py-3 text-center">Không có dịch vụ phù hợp.</p>'
    : list.map(d => `<div class="p-2 rounded-lg border flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-semibold text-slate-800 truncate">${escHtml(d.TenDichVu)} ${d.duoc_bhyt_chi_tra ? '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">BHYT</span>' : ''}</div>
          <div class="text-[11px] font-bold text-[#0F4C81]">${fmtMoney(d.Gia ?? d.GiaTien ?? 0)}</div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button onclick="openEditCatalog('service', ${d.MaDichVu})" class="px-2 py-0.5 rounded bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Sửa giá</button>
          <button onclick="delService(${d.MaDichVu})" class="text-red-600 font-semibold">Xóa</button>
        </div>
      </div>`).join('');
}

function renderThuocCatalog() {
  const box = document.getElementById('thuocCatalogList');
  if (!box) return;
  const q = normVi(document.getElementById('th_search')?.value || '');
  const list = (window._catalogThuoc || []).filter(t => !q || normVi(`${t.TenThuoc} ${t.HamLuong || ''}`).includes(q));
  box.innerHTML = list.length === 0
    ? '<p class="text-slate-400 py-3 text-center">Không có thuốc phù hợp.</p>'
    : list.slice(0, 60).map(t => `<div class="p-2 rounded-lg border flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-semibold text-slate-800 truncate">${escHtml(t.TenThuoc)} <span class="text-slate-400 font-normal">(${escHtml(t.DonViTinh || 'Viên')})</span> ${t.duoc_bhyt_chi_tra ? '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">BHYT</span>' : ''}</div>
          <div class="text-[11px] text-slate-600"><strong class="text-[#0F4C81]">${fmtMoney(t.Gia ?? 0)}</strong> • Tồn: <b>${t.SoLuongTon ?? 0}</b> (Cảnh báo &lt;${t.muc_canh_bao ?? 20})</div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button onclick="openEditCatalog('thuoc', ${t.MaThuoc})" class="px-2 py-0.5 rounded bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold">Sửa giá</button>
          <button onclick="delThuoc(${t.MaThuoc})" class="text-red-600 font-semibold">Xóa</button>
        </div>
      </div>`).join('');
}

function openEditCatalog(type, id) {
  const item = type === 'service'
    ? (window._catalogServices || []).find(x => Number(x.MaDichVu) === Number(id))
    : (window._catalogThuoc || []).find(x => Number(x.MaThuoc) === Number(id));
  if (!item) return;
  document.getElementById('ec_type').value = type;
  document.getElementById('ec_id').value = id;
  document.getElementById('editCatTitle').textContent = type === 'service' ? `Cập nhật Bảng giá Dịch vụ #${id}` : `Cập nhật Bảng giá Thuốc #${id}`;
  document.getElementById('ec_name').value = type === 'service' ? (item.TenDichVu || '') : (item.TenThuoc || '');
  document.getElementById('ec_price').value = Number(item.Gia ?? item.GiaTien ?? 0);
  document.getElementById('ec_dvt').value = item.DonViTinh || 'Viên';
  document.getElementById('ec_warn').value = Number(item.muc_canh_bao ?? 20);
  document.getElementById('ec_bhyt').checked = !!(item.duoc_bhyt_chi_tra == 1 || item.duoc_bhyt_chi_tra === true);
  document.getElementById('ec_dvt_wrap').classList.toggle('hidden', type === 'service');
  document.getElementById('ec_warn_wrap').classList.toggle('hidden', type === 'service');
  document.getElementById('editCatalogModal').classList.remove('hidden');
}

async function saveEditCatalogModal() {
  const type = document.getElementById('ec_type').value;
  const id = Number(document.getElementById('ec_id').value);
  const name = (document.getElementById('ec_name').value || '').trim();
  const price = Number(document.getElementById('ec_price').value || 0);
  const bhyt = document.getElementById('ec_bhyt').checked;
  if (!name) return toast('Tên hạng mục không được để trống', false);
  let r;
  if (type === 'service') {
    r = await api(`/admin/dich-vu/${id}`, 'PUT', { TenDichVu: name, Gia: price, duoc_bhyt_chi_tra: bhyt });
  } else {
    const dvt = (document.getElementById('ec_dvt').value || '').trim() || 'Viên';
    const warn = Number(document.getElementById('ec_warn').value || 20);
    r = await api(`/admin/thuoc/${id}`, 'PUT', { TenThuoc: name, DonViTinh: dvt, Gia: price, muc_canh_bao: warn, duoc_bhyt_chi_tra: bhyt });
  }
  toast(r.message || (r.success ? 'Đã cập nhật bảng giá' : 'Lỗi cập nhật'), !!r.success);
  if (r.success) {
    document.getElementById('editCatalogModal').classList.add('hidden');
    loadCatalogTab();
  }
}

async function printMonthlyExecutiveReport() {
  const now = new Date();
  const m = now.getMonth() + 1;
  const y = now.getFullYear();
  const modal = document.getElementById('monthlyReportModal');
  const body = document.getElementById('monthlyReportBody');
  if (modal && body) {
    body.innerHTML = '<div class="py-10 text-center text-slate-500">Đang tổng hợp dữ liệu Báo cáo Giao ban Tháng...</div>';
    modal.classList.remove('hidden');
  }
  const [dashRes, statRes, drugRes, revRes, payRes] = await Promise.all([
    api('/admin/dashboard-stats'),
    api('/admin/statistics'),
    api('/duoc/canh-bao-ton-kho'),
    api('/admin/tai-chinh/doanh-thu-chi-tiet'),
    api(`/admin/luong/bang-luong?thang=${m}&nam=${y}`),
  ]);
  const dash = dashRes?.data || {};
  const ov = statRes?.data?.overview || {};
  const rev = revRes?.data || {};
  const payData = payRes?.data || {};
  const payRows = payData.records || payData.rows || (Array.isArray(payData) ? payData : []);
  const totalPayroll = Number(payData.total_payroll ?? 0);
  const byDept = rev.by_department || [];
  const topDocs = rev.by_doctor || [];
  const lowStock = drugRes?.data?.thuoc_sap_het || [];
  const html = `
    <div class="text-center border-b pb-3">
      <h2 class="text-lg font-extrabold text-[#0F4C81]">BÁO CÁO GIAO BAN VẬN HÀNH BỆNH VIỆN MEDICORE — THÁNG ${m}/${y}</h2>
      <div class="text-slate-500 mt-0.5">Ngày xuất báo cáo: ${now.toLocaleString('vi-VN')}</div>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
      <div class="p-3 rounded-xl bg-slate-50 border"><div class="text-slate-500">Tổng bệnh nhân</div><div class="text-lg font-extrabold text-[#0F4C81]">${dash.total_patients ?? 0}</div></div>
      <div class="p-3 rounded-xl bg-slate-50 border"><div class="text-slate-500">Lượt khám tháng ${m}</div><div class="text-lg font-extrabold text-[#0F4C81]">${ov.totalAppointments ?? 0}</div></div>
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-emerald-700">Doanh thu tháng ${m}</div><div class="text-lg font-extrabold text-emerald-700">${fmtMoney(ov.revenue ?? 0)}</div></div>
      <div class="p-3 rounded-xl bg-sky-50 border border-sky-200"><div class="text-[#0F4C81]">Quỹ lương KPI (${payRows.length} NV)</div><div class="text-lg font-extrabold text-[#0F4C81]">${fmtMoney(totalPayroll)}</div></div>
    </div>
    <div>
      <h3 class="font-bold text-sm text-[#0F4C81] mb-2">1. Doanh thu theo Chuyên khoa (${byDept.length} khoa)</h3>
      <table class="w-full border-collapse border border-slate-200"><thead><tr class="bg-slate-50"><th class="p-2 border text-left">#</th><th class="p-2 border text-left">Khoa / Chuyên khoa</th><th class="p-2 border text-right">Số HĐ</th><th class="p-2 border text-right">Doanh thu</th></tr></thead><tbody>
        ${byDept.length ? byDept.map((d, i) => `<tr><td class="p-2 border">${i+1}</td><td class="p-2 border font-semibold">${escHtml(d.ten_khoa || d.TenKhoa || 'Đa khoa')}</td><td class="p-2 border text-right">${d.so_hoa_don ?? d.so_luot ?? 0}</td><td class="p-2 border text-right font-bold text-[#0F4C81]">${fmtMoney(d.doanh_thu)}</td></tr>`).join('') : '<tr><td colspan="4" class="p-3 text-center text-slate-400">Chưa có dữ liệu doanh thu theo khoa.</td></tr>'}
      </tbody></table>
    </div>
    <div>
      <h3 class="font-bold text-sm text-[#0F4C81] mb-2">2. Top Bác sĩ nổi bật (${topDocs.length} BS)</h3>
      <table class="w-full border-collapse border border-slate-200"><thead><tr class="bg-slate-50"><th class="p-2 border text-left">#</th><th class="p-2 border text-left">Bác sĩ</th><th class="p-2 border text-right">Số HĐ</th><th class="p-2 border text-right">Doanh thu</th></tr></thead><tbody>
        ${topDocs.slice(0, 8).map((d, i) => `<tr><td class="p-2 border">${i+1}</td><td class="p-2 border font-semibold">BS. ${escHtml(d.ten_bac_si || d.TenBacSi || '-')}</td><td class="p-2 border text-right">${d.so_hoa_don ?? d.so_luot ?? 0}</td><td class="p-2 border text-right font-bold text-[#0F4C81]">${fmtMoney(d.doanh_thu)}</td></tr>`).join('') || '<tr><td colspan="4" class="p-3 text-center text-slate-400">Chưa có dữ liệu.</td></tr>'}
      </tbody></table>
    </div>
    <div>
      <h3 class="font-bold text-sm text-[#0F4C81] mb-2">3. Cảnh báo Thuốc tồn kho thấp (${lowStock.length} mặt hàng)</h3>
      <table class="w-full border-collapse border border-slate-200"><thead><tr class="bg-slate-50"><th class="p-2 border text-left">#</th><th class="p-2 border text-left">Tên thuốc</th><th class="p-2 border text-right">Tồn hiện tại</th><th class="p-2 border text-right">Ngưỡng cảnh báo</th></tr></thead><tbody>
        ${lowStock.slice(0, 15).map((t, i) => `<tr><td class="p-2 border">${i+1}</td><td class="p-2 border font-semibold">${escHtml(t.TenThuoc || '-')}</td><td class="p-2 border text-right font-bold text-rose-700">${t.SoLuongTon ?? 0}</td><td class="p-2 border text-right">${t.muc_canh_bao ?? 20}</td></tr>`).join('') || '<tr><td colspan="4" class="p-3 text-center text-emerald-700">Tồn kho thuốc ổn định.</td></tr>'}
      </tbody></table>
    </div>`;
  window._lastMonthlyReportHtml = html;
  if (body) body.innerHTML = html;
  toast('Đã tổng hợp Báo cáo Giao ban Tháng', true);
}

function triggerPrintMonthlyReport() {
  const html = window._lastMonthlyReportHtml || '';
  if (!html) return;
  const w = window.open('', '_blank', 'width=920,height=900');
  if (!w) return toast('Vui lòng cho phép popup để in báo cáo', false);
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Bao_Cao_Giao_Ban_Thang</title><style>body{font-family:Arial,sans-serif;font-size:12px;padding:24px;color:#0f172a}table{width:100%;border-collapse:collapse;margin-top:6px}th,td{border:1px solid #cbd5e1;padding:6px 8px}th{background:#f1f5f9}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:12px 0}</style></head><body>${html}<script>window.onload=function(){window.print();};<\/script></body></html>`);
  w.document.close();
}

async function createBenh() {
  const ten = (document.getElementById('bn_ten').value || '').trim();
  const ma = (document.getElementById('bn_icd').value || '').trim() || ('BL' + Date.now().toString().slice(-6));
  const r = await api('/admin/benh', 'POST', { TenBenh: ten, mabenhly: ma });
  toast(r.message, r.success); if (r.success) loadCatalogTab();
}
async function delBenh(id) {
  const r = await api('/admin/benh/' + id, 'DELETE');
  toast(r.message, r.success); loadCatalogTab();
}
async function createThuoc() {
  const ten = (document.getElementById('th_ten').value || '').trim();
  const dvt = (document.getElementById('th_dvt').value || '').trim() || 'Viên';
  const gia = Number(document.getElementById('th_gia')?.value || 10000);
  const r = await api('/admin/thuoc', 'POST', { TenThuoc: ten, DonViTinh: dvt, Gia: gia });
  toast(r.message, r.success); if (r.success) loadCatalogTab();
}
async function delThuoc(id) {
  const r = await api('/admin/thuoc/' + id, 'DELETE');
  toast(r.message, r.success); loadCatalogTab();
}

async function createInpatientRoom() {
  const r = await api('/admin/phong-benh', 'POST', {
    TenPhong: document.getElementById('pb_ten').value,
    LoaiPhong: document.getElementById('pb_loai').value,
    GiaPhong: +document.getElementById('pb_gia').value || 500000,
    so_giuong: +document.getElementById('pb_sogiuong').value || 0,
  });
  toast(r.message, r.success); if (r.success) loadCatalogTab();
}
async function addBed(maPhong) {
  const r = await api(`/admin/phong-benh/${maPhong}/giuong`, 'POST', {});
  toast(r.message, r.success); loadCatalogTab();
}
async function toggleBed(id, cur) {
  if (['co_benh_nhan', 'dang_su_dung'].includes(cur)) return toast('Giường đang có bệnh nhân nằm', false);
  const r = await api(`/admin/giuong-benh/${id}/trang-thai`, 'PATCH', { TrangThai: cur === 'trong' ? 'bao_tri' : 'trong' });
  toast(r.message, r.success); loadCatalogTab();
}
async function createKhoa() {
  const inp = document.getElementById('kh_ten');
  const ten = (inp.value || '').trim();
  const ma = 'KH' + Date.now().toString().slice(-6);
  const r = await api('/admin/khoa', 'POST', { TenKhoa: ten, machuyenkhoa: ma });
  toast(r.message, r.success);
  if (r.success) {
    inp.value = '';
    await Promise.all([init(), loadCatalogTab()]);
  }
}
async function delKhoa(id) {
  const r = await api('/admin/khoa/' + id, 'DELETE');
  toast(r.message, r.success);
  if (r.success) await Promise.all([init(), loadCatalogTab()]);
}
async function createClinicRoom() {
  const inp = document.getElementById('pk_ten');
  const r = await api('/admin/phong-kham', 'POST', { TenPhong: inp.value, Khu: document.getElementById('pk_khu').value });
  toast(r.message, r.success);
  if (r.success) {
    inp.value = '';
    await Promise.all([init(), loadCatalogTab()]);
  }
}
async function delClinic(id) {
  const r = await api('/admin/phong-kham/' + id, 'DELETE');
  toast(r.message, r.success);
  if (r.success) await Promise.all([init(), loadCatalogTab()]);
}
async function createService() {
  const ten = (document.getElementById('dv_ten').value || '').trim();
  const gia = +document.getElementById('dv_gia').value || 0;
  const ma = 'DV' + Date.now().toString().slice(-6);
  const r = await api('/admin/dich-vu', 'POST', { TenDichVu: ten, Gia: gia, madichvuyte: ma });
  toast(r.message, r.success); if (r.success) loadCatalogTab();
}
async function delService(id) {
  const r = await api('/admin/dich-vu/' + id, 'DELETE');
  toast(r.message, r.success); loadCatalogTab();
}

function shiftWeek(days) {
  _weekStart = new Date(_weekStart.getTime() + days * 86400000);
  loadWeeklyBoard();
}

let _adminDocPerfCache = [];

async function loadAdminDoctorPerformance() {
  const box = document.getElementById('adminDocPerfBox');
  if (box) box.innerHTML = '<div class="col-span-full p-4 text-center text-slate-400">Đang tải dữ liệu hiệu suất bác sĩ...</div>';
  const r = await api('/admin/bac-si-hieu-suat');
  _adminDocPerfCache = r?.data || [];
  renderAdminDoctorPerformance();
}

function renderAdminDoctorPerformance() {
  const box = document.getElementById('adminDocPerfBox');
  if (!box) return;
  const q = (document.getElementById('adm_dp_q')?.value || '').trim().toLowerCase();
  const kF = document.getElementById('adm_dp_khoa')?.value || '';
  const eF = document.getElementById('adm_dp_eval')?.value || 'all';

  const rows = (_adminDocPerfCache || []).filter(d => {
    if (kF && d.TenKhoa !== kF) return false;
    if (eF !== 'all' && d.eval_status !== eF) return false;
    if (q) {
      const hay = `${d.HoTen || ''} ${d.TenKhoa || ''} ${d.ChuyenKhoa || ''} ${d.sdt || ''} ${d.email || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  if (!rows.length) {
    box.innerHTML = '<div class="col-span-full p-5 text-center rounded-xl border border-dashed text-slate-400">Không tìm thấy bác sĩ nào phù hợp bộ lọc.</div>';
    return;
  }

  const evalBadge = {
    xuat_sac: ['Xuất sắc', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    dat_chuan: ['Đạt chuẩn (OK)', 'bg-sky-100 text-sky-800 border-sky-200'],
    can_chu_y: ['Cần chú ý', 'bg-rose-100 text-rose-800 border-rose-200'],
  };

  box.innerHTML = rows.map(d => {
    const [eLbl, eCls] = evalBadge[d.eval_status] || evalBadge.dat_chuan;
    return `
      <div class="p-3.5 rounded-xl border border-slate-200 hover:border-sky-300 bg-white space-y-2.5">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <strong class="text-sm text-slate-900">${d.BangCap ? escHtml(d.BangCap) + ' ' : ''}${/bs/i.test(d.BangCap || '') ? '' : 'BS. '}${escHtml(d.HoTen)}</strong>
              ${d.la_truong_khoa ? '<span class="px-1.5 py-0.5 rounded bg-[#0F4C81] text-white font-bold text-[10px]">★ Trưởng khoa</span>' : ''}
            </div>
            <div class="text-[11px] text-slate-500">${d.TenKhoa || '—'} • 📞 ${d.sdt || '—'}</div>
          </div>
          <span class="px-2 py-0.5 rounded-full border font-bold text-[10px] shrink-0 ${eCls}">${eLbl}</span>
        </div>

        <div class="grid grid-cols-3 gap-2 text-[11px]">
          <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
            <div class="text-slate-400">Khám tháng</div>
            <div class="font-bold text-[#0F4C81]">${d.month_completed}/${d.month_total} ca (${d.month_rate}%)</div>
            <div class="text-[10px] text-slate-500">Tích lũy: ${d.total_completed} ca</div>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
            <div class="text-slate-400">Chấm công &amp; Giờ</div>
            <div class="font-bold text-emerald-700">${d.att_count} ca • ${d.total_hours}h</div>
            <div class="text-[10px] text-slate-500">Duyệt: ${d.att_approved} • Muộn: ${d.att_late}</div>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 border border-slate-100">
            <div class="text-slate-400">Đánh giá BN</div>
            <div class="font-bold text-amber-700">${d.avg_stars ? d.avg_stars + ' ★' : '— ★'} (${d.total_reviews})</div>
            <div class="text-[10px] text-slate-500">Trực 24/7: ${d.duty_shifts_month} ca</div>
          </div>
        </div>

        <div class="flex justify-end">
          <button type="button" onclick="openAdminDoctorDetail(${d.MaBacSi})" class="px-3 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[11px]">Xem chi tiết chấm công &amp; đánh giá</button>
        </div>
      </div>`;
  }).join('');
}

async function openAdminDoctorDetail(maBacSi) {
  document.getElementById('adminDocDetailModal')?.classList.remove('hidden');
  document.getElementById('admDocAttList').innerHTML = '<div class="p-3 text-slate-400">Đang tải...</div>';
  document.getElementById('admDocRevList').innerHTML = '<div class="p-3 text-slate-400">Đang tải...</div>';
  document.getElementById('admDocSchedList').innerHTML = '<div class="p-3 text-slate-400">Đang tải...</div>';

  const r = await api(`/admin/bac-si/${maBacSi}/hieu-suat`);
  if (!r?.success || !r.data) return;
  const { doctor, attendance = [], reviews = [], schedules = [] } = r.data;

  document.getElementById('admDocDetailTitle').textContent = `Hồ sơ Hiệu suất & Chấm công — BS. ${doctor.HoTen}`;
  document.getElementById('admDocDetailSub').textContent = `${doctor.TenKhoa || ''} • ${doctor.BangCap || ''} • 📞 ${doctor.sdt || '—'} • 📧 ${doctor.email || '—'}`;

  const appMap = { da_duyet: ['✓ Đã duyệt', 'bg-emerald-100 text-emerald-800'], cho_duyet: ['Chờ TK duyệt', 'bg-amber-100 text-amber-800'], tu_choi: ['Từ chối', 'bg-rose-100 text-rose-800'] };
  document.getElementById('admDocAttList').innerHTML = !attendance.length
    ? '<div class="p-3 rounded-lg border border-dashed text-slate-400">Chưa có dữ liệu chấm công.</div>'
    : attendance.map(a => {
      const [lbl, cls] = appMap[a.trang_thai_duyet || 'cho_duyet'] || appMap.cho_duyet;
      return `<div class="p-2.5 rounded-lg border bg-slate-50 flex items-center justify-between gap-2">
        <div>
          <div class="font-bold text-slate-800">${a.ngay} • ${a.gio_checkin || '—'} → ${a.gio_checkout || 'Chưa ra'} ${a.so_gio_lam != null ? `(${a.so_gio_lam}h)` : ''}</div>
          <div class="text-[10px] text-slate-500">TT: ${a.trang_thai || '—'} • ${a.da_xac_thuc_khuon_mat ? '✓ FaceID' : 'Chưa FaceID'} • ${Number(a.trong_pham_vi ?? 1) === 1 ? '✓ Trong viện' : '⚠ Ngoài viện'}</div>
        </div>
        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] shrink-0 ${cls}">${lbl}</span>
      </div>`;
    }).join('');

  document.getElementById('admDocRevList').innerHTML = !reviews.length
    ? '<div class="p-3 rounded-lg border border-dashed text-slate-400">Chưa có đánh giá nào từ bệnh nhân.</div>'
    : reviews.map(rv => `
      <div class="p-2.5 rounded-lg border bg-amber-50/40 space-y-1">
        <div class="flex justify-between font-bold"><span>${escHtml(rv.TenBenhNhan || 'Bệnh nhân')}</span><span class="text-amber-600">${'★'.repeat(Number(rv.so_sao || 5))} (${escHtml(rv.so_sao)}/5)</span></div>
        <div class="text-slate-700">${rv.nhan_xet ? escHtml(rv.nhan_xet) : '<em class="text-slate-400">Không có nhận xét</em>'}</div>
        <div class="text-[10px] text-slate-400">LK #${rv.MaLichKham} • ${rv.created_at || ''}</div>
      </div>`).join('');

  document.getElementById('admDocSchedList').innerHTML = !schedules.length
    ? '<div class="col-span-full p-3 rounded-lg border border-dashed text-slate-400">Chưa có lịch làm việc sắp tới.</div>'
    : schedules.map(sc => `
      <div class="p-2 rounded-lg border bg-sky-50/40 flex items-center justify-between">
        <div><strong>${sc.Ngay}</strong> • ${sc.TenCa || ''} (${sc.TenPhong || ''})</div>
        <span class="text-[10px] font-bold ${sc.trang_thai === 'da_huy' ? 'text-rose-600' : 'text-emerald-700'}">${sc.trang_thai === 'da_huy' ? 'Đã khóa' : 'Hoạt động'}</span>
      </div>`).join('');
}

async function loadWeeklyBoard() {
  const startStr = isoDate(_weekStart);
  const endDt = new Date(_weekStart.getTime() + 6 * 86400000);
  const endStr = isoDate(endDt);
  const maKhoa = document.getElementById('wk_khoa').value;
  document.getElementById('wk_label').textContent = `${startStr.slice(8,10)}/${startStr.slice(5,7)} - ${endStr.slice(8,10)}/${endStr.slice(5,7)}/${endStr.slice(0,4)}`;

  const res = await api(`/admin/lich-lam-viec?tu_ngay=${startStr}&den_ngay=${endStr}${maKhoa ? '&MaKhoa=' + maKhoa : ''}`);
  const rows = res?.data || [];
  const holMap = {};
  _cachedHolidays.forEach(h => { holMap[h.ngay] = h.ten_ngay_le; });

  const days = [];
  for (let i = 0; i < 7; i++) {
    const d = new Date(_weekStart.getTime() + i * 86400000);
    days.push({ idx: i + 1, date: isoDate(d), label: `${DAY_NAMES[i + 1]} (${d.getDate()}/${d.getMonth() + 1})` });
  }

  let html = '<table class="w-full border-collapse min-w-[740px] table-fixed text-xs"><thead><tr class="bg-slate-100 text-slate-700">';
  html += '<th class="border p-2 text-left w-28">Ca khám</th>';
  days.forEach(d => {
    const hol = holMap[d.date];
    html += `<th class="border p-2.5 text-center ${hol ? 'bg-amber-50 text-amber-800' : ''}">${d.label}${hol ? `<div class="text-[10px] font-normal text-amber-700">${hol}</div>` : ''}</th>`;
  });
  html += '</tr></thead><tbody>';

  _cachedShifts.forEach(ca => {
    html += `<tr><td class="border p-2.5 bg-slate-50 align-top"><div class="font-bold text-slate-800">${ca.TenCa}</div><div class="text-[11px] text-slate-500">${ca.GioBatDau?.slice(0,5)} - ${ca.GioKetThuc?.slice(0,5)}</div></td>`;
    days.forEach(d => {
      const cellRows = rows.filter(r => String(r.Ngay || '').slice(0, 10) === d.date && Number(r.MaCa) === Number(ca.MaCa));
      const hol = holMap[d.date];
      html += `<td class="border p-2 align-top ${hol ? 'bg-amber-50/40' : 'bg-white'}">`;
      cellRows.forEach(l => {
        const isBlocked = l.trang_thai === 'da_huy';
        html += `<div class="mb-1.5 p-2 rounded-xl border ${isBlocked ? 'bg-red-50 border-red-200' : 'bg-sky-50/60 border-sky-200'}">
          <div class="font-bold text-slate-800 truncate">${l.TenBacSi}</div>
          <div class="text-[11px] text-slate-600">${l.TenPhong} • Đặt: <strong>${l.da_dat ?? 0}/${l.tong_slot ?? l.SoLuongToiDa}</strong></div>
          ${isBlocked ? `<div class="text-[10px] text-red-600 font-semibold">Đã khóa${l.ghi_chu ? ': ' + l.ghi_chu : ''}</div>` : ''}
        </div>`;
      });
      if (!cellRows.length && !hol) {
        html += `<div class="text-[11px] text-slate-400 italic text-center py-2">Trống</div>`;
      }
      html += '</td>';
    });
    html += '</tr>';
  });

  html += '</tbody></table>';
  document.getElementById('weeklyMatrix').innerHTML = html;
}

let _dpState = { mode: 'assign', ngay: null, maCa: null, lichId: null, selectedDocId: null };

function quickAssignCell(ngay, maCa) {
  const ca = _cachedShifts.find(c => c.MaCa === maCa);
  _dpState = { mode: 'assign', ngay, maCa, lichId: null, selectedDocId: _cachedDocs[0]?.MaBacSi || null };
  document.getElementById('dp_subtitle').textContent = `Ngày ${ngay} • ${ca ? ca.TenCa + ' (' + ca.GioBatDau?.slice(0,5) + '-' + ca.GioKetThuc?.slice(0,5) + ')' : ''}`;
  document.getElementById('dp_title').textContent = 'Chọn Bác sĩ & Phòng khám';
  document.getElementById('dp_room_wrap').classList.remove('hidden');
  document.getElementById('dp_note_wrap').classList.add('hidden');
  document.getElementById('dp_room').innerHTML = _cachedRooms.map(r => `<option value="${r.MaPhong}">${r.TenPhong} (${r.Khu || ''})</option>`).join('');
  document.getElementById('dp_search').value = '';
  renderDoctorPickerCards();
  document.getElementById('doctorPickerModal').classList.remove('hidden');
}

function swapDoctor(id) {
  _dpState = { mode: 'swap', ngay: null, maCa: null, lichId: id, selectedDocId: null };
  document.getElementById('dp_subtitle').textContent = 'Giữ nguyên toàn bộ slot & lịch hẹn bệnh nhân';
  document.getElementById('dp_title').textContent = 'Chọn Bác sĩ khám thay thế';
  document.getElementById('dp_room_wrap').classList.add('hidden');
  document.getElementById('dp_note_wrap').classList.remove('hidden');
  document.getElementById('dp_note').value = 'Đổi bác sĩ thay thế';
  document.getElementById('dp_search').value = '';
  renderDoctorPickerCards();
  document.getElementById('doctorPickerModal').classList.remove('hidden');
}

function closeDoctorPicker() {
  document.getElementById('doctorPickerModal').classList.add('hidden');
}

function selectPickerDoctor(id) {
  _dpState.selectedDocId = id;
  renderDoctorPickerCards();
}

function renderDoctorPickerCards() {
  const q = (document.getElementById('dp_search').value || '').toLowerCase().trim();
  const list = _cachedDocs.filter(d => {
    const name = (d.HoTen || `${d.ho || ''} ${d.ten || ''}`).toLowerCase();
    const spec = (d.ChuyenKhoa || '').toLowerCase();
    return !q || name.includes(q) || spec.includes(q);
  });

  const sel = _cachedDocs.find(d => d.MaBacSi === _dpState.selectedDocId);
  document.getElementById('dp_selected_label').textContent = sel
    ? `Đã chọn: BS. ${sel.HoTen || (sel.ho + ' ' + sel.ten)} (${sel.ChuyenKhoa || 'Đa khoa'})`
    : 'Chưa chọn bác sĩ';

  document.getElementById('dp_grid').innerHTML = list.length === 0
    ? '<p class="text-slate-500 col-span-2 text-center py-6">Không tìm thấy bác sĩ phù hợp.</p>'
    : list.map(d => {
      const fullName = d.HoTen || `${d.ho || ''} ${d.ten || ''}`.trim();
      const initials = fullName.split(' ').slice(-2).map(w => w[0] || '').join('').toUpperCase() || 'BS';
      const active = d.MaBacSi === _dpState.selectedDocId;
      return `<button type="button" onclick="selectPickerDoctor(${d.MaBacSi})" class="text-left p-3 rounded-2xl border transition flex items-center gap-3 ${active ? 'border-[#0F4C81] bg-sky-50 ring-2 ring-[#0F4C81]/20' : 'border-slate-200 hover:border-slate-300 bg-white'}">
        <div class="w-10 h-10 rounded-xl ${active ? 'bg-[#0F4C81] text-white' : 'bg-teal-50 text-teal-700'} font-bold flex items-center justify-center shrink-0">${initials}</div>
        <div class="min-w-0 flex-1">
          <div class="font-bold text-slate-800 truncate">BS. ${fullName}</div>
          <div class="text-[11px] text-slate-500 truncate">${d.ChuyenKhoa || 'Đa khoa'}${d.BangCap ? ' • ' + d.BangCap : ''}</div>
        </div>
        ${active ? '<span class="text-[#0F4C81] font-bold">✓</span>' : ''}
      </button>`;
    }).join('');
}

async function confirmDoctorPicker() {
  if (!_dpState.selectedDocId) return toast('Vui lòng chọn bác sĩ', false);
  if (_dpState.mode === 'assign') {
    const maPhong = +document.getElementById('dp_room').value;
    const r = await api('/admin/lich-lam-viec', 'POST', {
      MaBacSi: +_dpState.selectedDocId,
      Ngay: _dpState.ngay,
      MaCa: +_dpState.maCa,
      MaPhong: maPhong,
    });
    toast(r.message, r.success);
    if (r.success) {
      closeDoctorPicker();
      loadWeeklyBoard();
    }
  } else {
    const r = await api(`/admin/lich-lam-viec/${_dpState.lichId}/doi-bac-si`, 'PATCH', {
      MaBacSi: +_dpState.selectedDocId,
      ghi_chu: document.getElementById('dp_note').value || 'Đổi bác sĩ thay thế',
    });
    toast(r.message, r.success);
    if (r.success) {
      closeDoctorPicker();
      loadWeeklyBoard();
    }
  }
}

async function copyLastWeek() {
  const dstStr = isoDate(_weekStart);
  const srcStr = isoDate(new Date(_weekStart.getTime() - 7 * 86400000));
  const maKhoa = document.getElementById('wk_khoa').value;
  const r = await api('/admin/lich-lam-viec/sao-chep-tuan', 'POST', {
    tu_ngay_nguon: srcStr,
    tu_ngay_dich: dstStr,
    MaKhoa: maKhoa ? +maKhoa : null,
  });
  toast(r.message, r.success);
  if (r.success) loadWeeklyBoard();
}

async function submitBulkSchedule() {
  const days = [...document.querySelectorAll('#bulk_days input:checked')].map(i => +i.value);
  const shifts = [...document.querySelectorAll('#bulk_shifts input:checked')].map(i => +i.value);
  if (shifts.length === 0) return toast('Vui lòng chọn ít nhất 1 ca khám', false);
  const r = await api('/admin/lich-lam-viec/tao-nhanh', 'POST', {
    MaBacSi: +document.getElementById('bulk_doc').value,
    MaPhong: +document.getElementById('bulk_room').value,
    tu_ngay: document.getElementById('bulk_from').value,
    den_ngay: document.getElementById('bulk_to').value,
    thu_trong_tuan: days,
    ca_ids: shifts,
  });
  toast(r.message, r.success);
  if (r.success) loadWeeklyBoard();
}

async function addShift() {
  const r = await api('/admin/ca-kham', 'POST', {
    TenCa: document.getElementById('ca_ten').value,
    GioBatDau: document.getElementById('ca_start').value + ':00',
    GioKetThuc: document.getElementById('ca_end').value + ':00',
    SoLuongToiDa: +document.getElementById('ca_max').value || 20,
    ThoiLuongKham: +document.getElementById('ca_dur').value || 15,
    TrangThai: 'active'
  });
  toast(r.message, r.success); if (r.success) init();
}
async function deleteShift(id) {
  const r = await api('/admin/ca-kham/' + id, 'DELETE');
  toast(r.message, r.success); if (r.success) init();
}

async function loadWeeklyTemplates() {
  const res = await api('/admin/mau-lich-tuan');
  const rows = res?.data || [];
  document.getElementById('weeklyTplList').innerHTML = rows.length === 0 ? '<p class="text-slate-500">Chưa có mẫu lịch tuần.</p>' : rows.map(m => `
    <div class="p-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2 ${m.kich_hoat ? 'bg-white' : 'bg-slate-50 opacity-70'}">
      <div><strong>${DAY_NAMES[m.thu_trong_tuan] || 'Thứ ' + m.thu_trong_tuan}</strong> • ${m.TenBacSi} • ${m.TenCa} (${m.TenPhong}) <span class="text-slate-500">| Online: ${m.quota_online}, Quầy: ${m.quota_quay}</span></div>
      <div class="flex gap-1.5">
        <button onclick="toggleWeeklyTemplate(${m.id})" class="px-2.5 py-1 rounded-lg ${m.kich_hoat ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'} font-semibold">${m.kich_hoat ? 'Tạm dừng' : 'Bật lại'}</button>
        <button onclick="deleteWeeklyTemplate(${m.id})" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 font-semibold">Xóa</button>
      </div>
    </div>`).join('');
}
async function addWeeklyTemplate() {
  const r = await api('/admin/mau-lich-tuan', 'POST', {
    MaBacSi: +document.getElementById('tpl_doc').value,
    thu_trong_tuan: +document.getElementById('tpl_day').value,
    MaCa: +document.getElementById('tpl_ca').value,
    MaPhong: +document.getElementById('tpl_room').value,
    quota_online: +document.getElementById('tpl_q_online').value || 20,
    quota_quay: 10
  });
  toast(r.message, r.success); if (r.success) loadWeeklyTemplates();
}
async function toggleWeeklyTemplate(id) {
  const r = await api(`/admin/mau-lich-tuan/${id}/toggle`, 'PATCH');
  toast(r.message, r.success); loadWeeklyTemplates();
}
async function deleteWeeklyTemplate(id) {
  const r = await api(`/admin/mau-lich-tuan/${id}`, 'DELETE');
  toast(r.message, r.success); loadWeeklyTemplates();
}

async function loadSchedulesByDate() {
  const d = document.getElementById('llv_filter_date').value;
  const res = await api('/admin/lich-lam-viec' + (d ? '?ngay=' + d : ''));
  const rows = res?.data || [];
  document.getElementById('scheduleList').innerHTML = rows.length === 0 ? '<p class="text-slate-500">Không có lịch làm việc cho ngày này.</p>' : rows.map(l => {
    const isBlocked = l.trang_thai === 'da_huy';
    return `
    <div class="p-3 rounded-xl border flex flex-wrap items-center justify-between gap-2 ${isBlocked ? 'bg-red-50/50 border-red-200' : ''}">
      <div>
        <span class="px-2 py-0.5 rounded font-semibold mr-2 ${isBlocked ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700'}">${isBlocked ? 'Đã khóa' : 'Hoạt động'}</span>
        <strong>${l.TenBacSi}</strong> • ${l.TenCa} (${l.GioBatDau?.slice(0,5)}-${l.GioKetThuc?.slice(0,5)}) • ${l.TenPhong}
        ${isBlocked && l.ghi_chu ? `<span class="text-red-600 ml-1">(${l.ghi_chu})</span>` : ''}
      </div>
      <div class="flex gap-1.5">
        ${isBlocked ? '' : `<button onclick="blockSchedule(${l.MaLichLamViec})" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 font-semibold">Khóa ca</button>`}
        <button onclick="deleteSchedule(${l.MaLichLamViec})" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 font-semibold">Xóa</button>
      </div>
    </div>`;
  }).join('');
}
async function addSchedule() {
  const r = await api('/admin/lich-lam-viec', 'POST', {
    MaBacSi: +document.getElementById('llv_doc').value,
    Ngay: document.getElementById('llv_date').value,
    MaCa: +document.getElementById('llv_ca').value,
    MaPhong: +document.getElementById('llv_room').value
  });
  toast(r.message, r.success); if (r.success) loadSchedulesByDate();
}
async function genSlot(id) {
  const r = await api(`/admin/lich-lam-viec/${id}/sinh-slot`, 'POST', {});
  toast(r.message, r.success);
}
async function blockSchedule(id) {
  const reason = prompt('Nhập lý do khóa/hủy ca đột xuất (VD: Bác sĩ nghỉ phép):', 'Bác sĩ báo nghỉ đột xuất');
  if (!reason) return;
  const r = await api(`/admin/lich-lam-viec/${id}/block`, 'POST', { ghi_chu: reason });
  toast(r.message, r.success); loadWeeklyBoard();
}
async function deleteSchedule(id) {
  const r = await api('/admin/lich-lam-viec/' + id, 'DELETE');
  toast(r.message, r.success); loadWeeklyBoard();
}

async function loadStaff() {
  const role = document.getElementById('staff_filter_role').value;
  const status = document.getElementById('staff_filter_status')?.value || '';
  const search = document.getElementById('staff_search')?.value?.trim() || '';
  const params = new URLSearchParams({ include_doctors: '1' });
  if (role) params.set('role', role);
  if (status) params.set('status', status);
  if (search) params.set('search', search);

  const [dashRes, staffRes, docsRes] = await Promise.all([
    api('/admin/nhan-vien/dashboard'),
    api('/admin/nhan-vien?' + params.toString()),
    api('/admin/bac-si')
  ]);

  const dash = dashRes?.data || {};
  const sum = dash.summary || {};
  const byRole = dash.by_role || [];
  const statsEl = document.getElementById('staffDashboardStats');
  if (statsEl) {
    statsEl.innerHTML = [
      { label: 'Tổng nhân viên', val: sum.total_staff ?? 0, cls: 'text-[#0F4C81] bg-sky-50 border-sky-200' },
      { label: 'Đang hoạt động', val: sum.active_staff ?? 0, cls: 'text-emerald-700 bg-emerald-50 border-emerald-200' },
      { label: 'Đã khóa', val: sum.inactive_staff ?? 0, cls: 'text-rose-700 bg-rose-50 border-rose-200' },
      { label: 'Đăng nhập hôm nay', val: sum.active_today ?? 0, cls: 'text-indigo-700 bg-indigo-50 border-indigo-200' },
      { label: 'Được phép sửa TT', val: sum.editable_staff ?? 0, cls: 'text-amber-700 bg-amber-50 border-amber-200' },
    ].map(c => `<div class="rounded-2xl border p-3.5 ${c.cls}"><div class="text-xl font-extrabold">${c.val}</div><div class="text-[11px] font-semibold opacity-85">${c.label}</div></div>`).join('');
  }
  const roleEl = document.getElementById('staffRoleBreakdown');
  if (roleEl) {
    roleEl.innerHTML = byRole.map(r => `<button onclick="document.getElementById('staff_filter_role').value='${r.role}';loadStaff();" class="text-left bg-white hover:bg-sky-50 border border-slate-200 rounded-xl p-2.5 transition">
      <div class="text-xs font-bold text-slate-800 truncate">${r.label}</div>
      <div class="text-[11px] text-slate-500 mt-0.5"><strong class="text-[#0F4C81]">${r.active}</strong>/${r.total} hoạt động</div>
    </button>`).join('');
  }

  const staff = staffRes?.data || [];
  const docs = docsRes?.data || [];

  // Populate duty user dropdown (ưu tiên KTV XN, KTV CĐHA, nhân sự hỗ trợ, Y tá, Bác sĩ)
  const ktvAndSupport = staff
    .filter(s => ['ktv_xn', 'ktv_cdha', 'duocsi', 'thungan', 'checkin', 'yta'].includes((s.VaiTro || '').toLowerCase()) && (s.trangthaihoatdong || 'active') === 'active')
    .sort((a, b) => {
      const rank = { ktv_xn: 1, ktv_cdha: 2, yta: 3, duocsi: 4, thungan: 5, checkin: 6 };
      return (rank[(a.VaiTro || '').toLowerCase()] || 9) - (rank[(b.VaiTro || '').toLowerCase()] || 9);
    })
    .map(s => ({
      MaTaiKhoan: s.MaTaiKhoan,
      label: `[${ROLE_LABELS[s.VaiTro] || s.VaiTro}] ${s.HoTen?.trim() || s.email} (${s.sdt || ''})`
    }));
  const dutyUsers = [
    ...ktvAndSupport,
    ...docs.map(d => ({ MaTaiKhoan: d.MaTaiKhoan, label: `[Bác sĩ] ${d.HoTen || (d.ho + ' ' + d.ten)}` }))
  ].filter(u => u.MaTaiKhoan);
  const dutyUserEl = document.getElementById('duty_user');
  if (dutyUserEl) {
    dutyUserEl.innerHTML = dutyUsers.map(u => `<option value="${u.MaTaiKhoan}">${u.label}</option>`).join('');
  }

  document.getElementById('staffList').innerHTML = staff.length === 0 ? '<p class="text-slate-500">Chưa có nhân viên.</p>' : staff.map(s => {
    const canEdit = s.cho_phep_chinh_sua == 1 || s.cho_phep_chinh_sua === true;
    const av = s.avatar || `/uploads/avatars/avatar_${s.MaTaiKhoan}.svg`;
    const isActive = (s.trangthaihoatdong || 'active') === 'active';
    return `<div class="p-3 rounded-xl border flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <img src="${av}" alt="Avatar" class="w-9 h-9 rounded-full object-cover border bg-slate-50 shrink-0">
        <div>
          <span class="px-2 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-bold mr-2">${ROLE_LABELS[s.VaiTro] || s.VaiTro}</span>
          <strong>${s.HoTen?.trim() || s.email}</strong> • ${s.sdt} • ${s.email}
          ${s.ChuyenKhoa ? `<span class="text-teal-700 ml-1">(${s.ChuyenKhoa})</span>` : ''}
          <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold ${isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'}">${isActive ? 'Hoạt động' : 'Đã khóa'}</span>
        </div>
      </div>
      <div class="flex flex-wrap gap-1.5">
        <button onclick="toggleEditPerm(${s.MaTaiKhoan}, ${canEdit ? 'false' : 'true'})" class="px-2.5 py-1 rounded-lg ${canEdit ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600'} font-semibold">${canEdit ? 'Đang mở sửa TT' : 'Mở sửa TT'}</button>
        ${Number(s.MaTaiKhoan) === Number(window._myProfile?.MaTaiKhoan)
          ? '<span class="px-2.5 py-1 rounded-lg bg-sky-50 text-[#0F4C81] font-semibold">Đang đăng nhập</span>'
          : `<button onclick="toggleStaff(${s.MaTaiKhoan}, '${isActive ? 'inactive' : 'active'}')" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 font-semibold">${isActive ? 'Khóa' : 'Mở khóa'}</button>
             <button onclick="revokeStaffSessionAdmin(${s.MaTaiKhoan}, '${escHtml(s.HoTen?.trim() || s.email)}')" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold" title="Thu hồi toàn bộ token đăng nhập trên điện thoại/web">Buộc đăng xuất</button>`}
        <button onclick="resetStaffPass(${s.MaTaiKhoan})" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">Reset MK</button>
      </div>
    </div>`;
  }).join('');
}
async function createStaff() {
  const r = await api('/admin/nhan-vien', 'POST', {
    vai_tro: document.getElementById('stf_role').value,
    ho: document.getElementById('stf_ho').value,
    ten: document.getElementById('stf_ten').value,
    sdt: document.getElementById('stf_sdt').value,
    email: document.getElementById('stf_email').value,
    mat_khau: document.getElementById('stf_pass').value,
  });
  toast(r.message, r.success); if (r.success) loadStaff();
}
async function toggleStaff(id, status) {
  const r = await api(`/admin/nhan-vien/${id}/trang-thai`, 'PATCH', { trangthaihoatdong: status });
  toast(r.message, r.success); loadStaff();
}
async function toggleEditPerm(maTaiKhoan, allow) {
  const r = await api(`/admin/tai-khoan/${maTaiKhoan}/quyen-chinh-sua`, 'PATCH', { cho_phep_chinh_sua: allow });
  toast(r.message, r.success);
  if (r.success) init();
}
async function bulkEditPerm(allow) {
  const r = await api('/admin/tai-khoan/quyen-chinh-sua-hang-loat', 'POST', { cho_phep_chinh_sua: allow });
  toast(r.message, r.success);
  if (r.success) init();
}
function changeDocPhoto(maBacSi) {
  const input = document.createElement('input');
  input.type = 'file';
  input.accept = 'image/*';
  input.onchange = async () => {
    if (!input.files || !input.files[0]) return;
    const fd = new FormData();
    fd.append('photo', input.files[0]);
    const r = await apiUpload(`/admin/bac-si/${maBacSi}/anh`, fd);
    toast(r.message, r.success);
    if (r.success) init();
  };
  input.click();
}
async function resetStaffPass(id) {
  const pw = prompt('Nhập mật khẩu mới (>= 6 ký tự):', '123456');
  if (!pw) return;
  const r = await api(`/admin/nhan-vien/${id}/reset-mat-khau`, 'PATCH', { mat_khau: pw });
  toast(r.message, r.success);
}

async function loadDuties(all = false) {
  const d = all ? '' : (document.getElementById('duty_filter_date')?.value || '');
  const role = all ? '' : (document.getElementById('duty_filter_role')?.value || '');
  const qs = new URLSearchParams();
  if (d) qs.set('ngay', d);
  if (role) qs.set('vai_tro', role);
  const res = await api('/noi-tru/lich-truc' + (qs.toString() ? '?' + qs.toString() : ''));
  const rows = res?.data || [];
  document.getElementById('dutyList').innerHTML = rows.length === 0 ? '<p class="text-slate-500">Chưa có lịch trực / ca làm việc.</p>' : rows.map(r => `
    <div class="p-3 rounded-xl border flex flex-wrap items-center justify-between gap-2">
      <div><strong>${r.ngay}</strong> • <strong>${r.HoTen || r.email}</strong> <span class="px-1.5 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-semibold">${ROLE_LABELS[r.VaiTro] || r.VaiTro}</span> • ${r.TenCa || 'Ca #' + r.MaCa}${r.GioBatDau ? ' (' + String(r.GioBatDau).slice(0,5) + '-' + String(r.GioKetThuc || '').slice(0,5) + ')' : ''} • ${r.TenKhoa || 'Toàn viện / CLS'}${r.ten_khu ? ' (' + r.ten_khu + ')' : ''} <span class="px-2 py-0.5 rounded bg-slate-100 ml-1">${r.loai_truc}</span></div>
      <div class="flex items-center gap-2">
        <span class="text-xs font-semibold ${r.da_xac_nhan ? 'text-emerald-600' : 'text-amber-600'}">${r.da_xac_nhan ? '✓ Đã xác nhận' : 'Chờ xác nhận'}</span>
        <button type="button" onclick="deleteDuty(${r.id})" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 font-semibold">Xóa</button>
      </div>
    </div>`).join('');
}
async function assignDuty() {
  const khoa = document.getElementById('duty_khoa').value;
  const r = await api('/noi-tru/lich-truc', 'POST', {
    MaTaiKhoan: +document.getElementById('duty_user').value,
    MaKhoa: khoa ? +khoa : null,
    ngay: document.getElementById('duty_date').value,
    MaCa: +document.getElementById('duty_ca').value,
    loai_truc: document.getElementById('duty_type').value,
  });
  toast(r.message, r.success); if (r.success) loadDuties(true);
}
async function deleteDuty(id) {
  const r = await api('/noi-tru/lich-truc/' + id, 'DELETE');
  toast(r.message, r.success); loadDuties(true);
}

async function onPolicyScopeChange() {
  const scope = document.getElementById('pol_scope').value;
  const sel = document.getElementById('pol_scope_id');
  const btn = document.getElementById('btn_save_policy');
  if (scope === 'toan_vien') {
    sel.classList.add('hidden');
    sel.innerHTML = '';
    if (btn) btn.textContent = 'Lưu chính sách toàn viện';
  } else if (scope === 'khoa') {
    const kh = await api('/admin/khoa');
    sel.innerHTML = (kh?.data || []).map(k => `<option value="${k.MaKhoa}">${k.TenKhoa}</option>`).join('');
    sel.classList.remove('hidden');
    if (btn) btn.textContent = 'Lưu chính sách theo Khoa';
  } else {
    if (!Array.isArray(_cachedDocs) || _cachedDocs.length === 0) {
      const dRes = await api('/admin/bac-si');
      _cachedDocs = dRes?.data || [];
    }
    sel.innerHTML = _cachedDocs.map(d => `<option value="${d.MaBacSi}">BS. ${d.HoTen || ((d.ho || '') + ' ' + (d.ten || '')).trim()}</option>`).join('');
    sel.classList.remove('hidden');
    if (btn) btn.textContent = 'Lưu chính sách theo Bác sĩ';
  }
  loadPolicyByScope();
}
async function loadPolicyByScope() {
  const scope = document.getElementById('pol_scope').value;
  const id = document.getElementById('pol_scope_id').value;
  const q = scope === 'khoa' ? `?ma_khoa=${id}` : (scope === 'bac_si' ? `?ma_bac_si=${id}` : '');
  const pol = await api('/chinh-sach-dat-lich' + q);
  const p = pol?.data || {};
  document.getElementById('pol_req').checked = !!(p.yeu_cau_coc == 1 || p.yeu_cau_coc === true);
  document.getElementById('pol_amt').value = p.so_tien_coc ?? 0;
  document.getElementById('pol_hrs').value = p.hoan_coc_truoc_gio ?? 24;
}
async function savePolicy() {
  const scope = document.getElementById('pol_scope').value;
  const scopeId = scope === 'toan_vien' ? null : (+document.getElementById('pol_scope_id').value || null);
  const r = await api('/admin/chinh-sach-dat-lich', 'POST', {
    pham_vi: scope,
    pham_vi_id: scopeId,
    yeu_cau_coc: document.getElementById('pol_req').checked,
    so_tien_coc: +document.getElementById('pol_amt').value || 0,
    hoan_coc_truoc_gio: +document.getElementById('pol_hrs').value || 24
  });
  toast(r.message, r.success);
}
async function broadcastNotif() {
  const r = await api('/admin/thong-bao/phat', 'POST', {
    tieu_de: document.getElementById('tb_title').value,
    noi_dung: document.getElementById('tb_body').value
  });
  toast(r.message, r.success);
}
async function addHoliday() {
  const r = await api('/admin/ngay-le', 'POST', {
    ngay: document.getElementById('hol_date').value,
    ten_ngay_le: document.getElementById('hol_name').value
  });
  toast(r.message, r.success); init();
}
async function deleteHoliday(id) {
  const r = await api('/admin/ngay-le/' + id, 'DELETE');
  toast(r.message, r.success); init();
}
async function genWeekly() {
  const r = await api('/admin/sinh-lich-tuan', 'POST', { weeks: 4 });
  toast(r.message, r.success);
}


function normVi(str) {
  return String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
}
function fmtDateVi(raw) {
  const s = String(raw || '').slice(0, 10);
  const p = s.split('-');
  return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : s;
}
function toggleHrAttMode() {
  const mode = document.getElementById('hr_att_mode')?.value || 'month';
  document.getElementById('hr_att_month_wrap')?.classList.toggle('hidden', mode !== 'month');
  document.getElementById('hr_att_date')?.classList.toggle('hidden', mode !== 'day');
  loadHrData();
}
function syncHrMonthFromAtt() {
  const m = document.getElementById('hr_att_month')?.value;
  const y = document.getElementById('hr_att_year')?.value;
  const pm = document.getElementById('hr_month');
  const py = document.getElementById('hr_year');
  if (pm && m) pm.value = m;
  if (py && y) py.value = y;
  loadHrData();
}
function setHrQuickChip(preset) {
  const roleEl = document.getElementById('hr_att_role');
  const apEl = document.getElementById('hr_att_approval');
  const stEl = document.getElementById('hr_att_status');
  if (roleEl) roleEl.value = '';
  if (apEl) apEl.value = '';
  if (stEl) stEl.value = '';
  if (preset === 'cho_admin' && apEl) apEl.value = 'cho_admin';
  else if (preset === 'truong_khoa' && roleEl) roleEl.value = 'truong_khoa';
  else if (preset === 'cho_truong_khoa' && apEl) apEl.value = 'cho_truong_khoa';
  else if (preset === 'da_duyet' && apEl) apEl.value = 'da_duyet';
  else if (preset === 'di_muon' && stEl) stEl.value = 'di_muon';
  renderHrAttList();
}
function resetHrAttFilters() {
  ['hr_att_search', 'hr_att_approval', 'hr_att_status'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  const roleEl = document.getElementById('hr_att_role');
  if (roleEl) roleEl.value = 'truong_khoa';
  renderHrAttList();
}

async function loadHrData() {
  const now = new Date();
  const mode = document.getElementById('hr_att_mode')?.value || 'month';
  const mEl = document.getElementById('hr_att_month');
  const yEl = document.getElementById('hr_att_year');
  const dateEl = document.getElementById('hr_att_date');
  if (mEl && !mEl.dataset.init) { mEl.value = String(now.getMonth() + 1); mEl.dataset.init = '1'; }
  if (yEl && !yEl.dataset.init) { yEl.value = String(now.getFullYear()); yEl.dataset.init = '1'; }
  if (dateEl && !dateEl.value) dateEl.value = isoDate(now);

  const query = mode === 'day'
    ? `?ngay=${encodeURIComponent(dateEl?.value || isoDate(now))}`
    : `?thang=${encodeURIComponent(mEl?.value || (now.getMonth() + 1))}&nam=${encodeURIComponent(yEl?.value || now.getFullYear())}`;

  const res = await api('/admin/cham-cong' + query);
  const sum = res?.data?.summary || {};
  window._adminAttAllRows = res?.data?.records || [];
  const sumEl = document.getElementById('hrAttSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: mode === 'day' ? 'Lượt chấm công ngày' : `Lượt chấm công T${mEl?.value || (now.getMonth() + 1)}`, v: sum.total ?? 0, c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Đúng giờ / HT', v: sum.dung_gio ?? 0, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Đi muộn', v: sum.di_muon ?? 0, c: 'bg-amber-50 text-amber-700 border-amber-200' },
      { l: 'Trong phạm vi TDMU', v: sum.trong_pham_vi ?? 0, c: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-lg font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  renderHrAttList();
  loadPayroll();
}

function renderHrAttList() {
  const listEl = document.getElementById('hrAttList');
  if (!listEl) return;
  const all = window._adminAttAllRows || [];
  const qRaw = (document.getElementById('hr_att_search')?.value || '').trim();
  const q = normVi(qRaw);
  const roleF = document.getElementById('hr_att_role')?.value || '';
  const apF = document.getElementById('hr_att_approval')?.value || '';
  const stF = document.getElementById('hr_att_status')?.value || '';

  // Render smart quick chips với bộ đếm thực tế
  const chipsEl = document.getElementById('hrAttQuickChips');
  if (chipsEl) {
    const cntAdminWait = all.filter(r => (r.trang_thai_duyet || 'cho_duyet') === 'cho_duyet' && !r.approved_by_chief_only).length;
    const cntChiefRows = all.filter(r => !!r.la_truong_khoa).length;
    const cntChiefWait = all.filter(r => (r.trang_thai_duyet || 'cho_duyet') === 'cho_duyet' && !!r.approved_by_chief_only).length;
    const cntLate = all.filter(r => r.trang_thai === 'di_muon').length;
    const cntApproved = all.filter(r => r.trang_thai_duyet === 'da_duyet').length;
    const chip = (id, label, active) =>
      `<button type="button" onclick="setHrQuickChip('${id}')" class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition ${active ? 'bg-[#0F4C81] text-white border-[#0F4C81]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'}">${label}</button>`;
    chipsEl.innerHTML = [
      chip('truong_khoa', `Trưởng khoa (${cntChiefRows})`, roleF === 'truong_khoa' && !q && !apF && !stF),
      chip('all', `Tất cả nhân sự (${all.length})`, !roleF && !apF && !stF),
      chip('cho_admin', `Chờ Admin duyệt (${cntAdminWait})`, apF === 'cho_admin'),
      chip('cho_truong_khoa', `Chờ Trưởng khoa (${cntChiefWait})`, apF === 'cho_truong_khoa'),
      chip('di_muon', `Đi muộn (${cntLate})`, stF === 'di_muon'),
      chip('da_duyet', `Đã duyệt (${cntApproved})`, apF === 'da_duyet'),
    ].join('');
  }

  // Khi Admin gõ tìm kiếm ở chế độ mặc định (Trưởng khoa), tự động tìm rộng trên toàn bộ bác sĩ/nhân sự trong tháng
  const autoExpandSearch = !!(q && roleF === 'truong_khoa');

  const rows = all.filter(r => {
    const ap = r.trang_thai_duyet || 'cho_duyet';
    const chiefOnly = !!r.approved_by_chief_only;
    if (!autoExpandSearch && roleF === 'truong_khoa' && !r.la_truong_khoa) return false;
    if (roleF && roleF !== 'truong_khoa' && String(r.VaiTro || '').toLowerCase() !== roleF) return false;
    if (apF === 'cho_admin' && !(ap === 'cho_duyet' && !chiefOnly)) return false;
    if (apF === 'cho_truong_khoa' && !(ap === 'cho_duyet' && chiefOnly)) return false;
    if (apF === 'da_duyet' && ap !== 'da_duyet') return false;
    if (apF === 'tu_choi' && ap !== 'tu_choi') return false;
    if (stF === 'dung_gio' && !['dung_gio', 'hoan_thanh'].includes(r.trang_thai)) return false;
    if (stF === 'di_muon' && r.trang_thai !== 'di_muon') return false;
    if (stF === 've_som' && r.trang_thai !== 've_som') return false;
    if (stF === 'ngoai_vi_tri' && !(Number(r.trong_pham_vi ?? 1) === 0 || Number(r.checkout_ngoai_vi_tri ?? 0) === 1)) return false;
    if (q) {
      const hay = normVi([
        r.HoTen, r.email, r.sdt, r.VaiTro, ROLE_LABELS[r.VaiTro] || '',
        r.la_truong_khoa ? 'truong khoa' : '',
        r.ngay, fmtDateVi(r.ngay), r.nguoi_duyet_ten || '', r.trang_thai,
      ].join(' '));
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  const hasNonDefaultFilter = !!(q || roleF !== 'truong_khoa' || apF || stF);
  const resetBtn = document.getElementById('hrAttResetBtn');
  if (resetBtn) {
    resetBtn.classList.toggle('hidden', !hasNonDefaultFilter);
    resetBtn.textContent = 'Về mặc định (Trưởng khoa)';
  }
  // Cập nhật 4 thẻ thống kê chấm công khớp theo bộ lọc hiện tại
  const sumEl = document.getElementById('hrAttSummary');
  if (sumEl) {
    const mode = document.getElementById('hr_att_mode')?.value || 'month';
    const mEl = document.getElementById('hr_att_month');
    const isFiltered = rows.length !== all.length;
    const fDungGio = rows.filter(r => ['dung_gio', 'hoan_thanh'].includes(r.trang_thai)).length;
    const fDiMuon = rows.filter(r => r.trang_thai === 'di_muon').length;
    const fInRange = rows.filter(r => Number(r.trong_pham_vi ?? 1) === 1).length;
    const scopeSuffix = isFiltered ? ` (lọc/${all.length})` : '';
    sumEl.innerHTML = [
      { l: (mode === 'day' ? 'Lượt chấm công ngày' : `Lượt chấm công T${mEl?.value || (new Date().getMonth() + 1)}`) + scopeSuffix, v: rows.length, c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Đúng giờ / HT', v: fDungGio, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Đi muộn', v: fDiMuon, c: 'bg-amber-50 text-amber-700 border-amber-200' },
      { l: 'Trong phạm vi TDMU', v: fInRange, c: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-lg font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }

  const countEl = document.getElementById('hrAttCountBadge');
  if (countEl) {
    countEl.textContent = autoExpandSearch
      ? `Tìm toàn viện: ${rows.length} / ${all.length} lượt`
      : roleF === 'truong_khoa' && !apF && !stF
        ? `Đang hiện Trưởng khoa: ${rows.length} lượt (Tổng tháng: ${all.length})`
        : `Hiển thị ${rows.length} / ${all.length} lượt chấm công`;
  }

  window._adminAttRows = rows;
  const statusMap = { dung_gio: 'Đúng giờ', hoan_thanh: 'Hoàn thành', di_muon: 'Đi muộn', ve_som: 'Về sớm', vang: 'Vắng' };
  const fmtSim = (v) => {
    if (v === null || v === undefined || v === '') return '';
    const n = Number(v);
    if (!Number.isFinite(n)) return '';
    return `${n <= 1.01 ? Math.round(n * 100) : Math.round(n)}%`;
  };
  listEl.innerHTML = rows.length === 0 ? '<p class="text-slate-500 py-6 text-center rounded-xl border border-dashed">Không có lượt chấm công nào khớp bộ lọc.</p>' : rows.map((r, idx) => {
    const simIn = fmtSim(r.diem_tuong_dong_checkin);
    const simOut = fmtSim(r.diem_tuong_dong_checkout);
    const hasAnyPhoto = !!(r.anh_chuan_url || r.anh_checkin || r.anh_checkout);
    const ap = r.trang_thai_duyet || 'cho_duyet';
    const chiefOnly = !!r.approved_by_chief_only;
    const apBadge = ap === 'da_duyet'
      ? `<span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Đã duyệt${r.nguoi_duyet_ten ? ' • ' + escHtml(r.nguoi_duyet_ten) : ''}</span>`
      : ap === 'tu_choi'
        ? `<span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-rose-50 text-rose-700 border border-rose-200">✕ Từ chối</span>`
        : chiefOnly
          ? `<span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-amber-50 text-amber-800 border border-amber-200">⏳ Chờ Trưởng khoa duyệt</span>`
          : `<span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-sky-50 text-[#0F4C81] border border-sky-200">${r.la_truong_khoa ? 'Chờ Admin duyệt (Trưởng khoa)' : 'Chờ Admin duyệt'}</span>`;
    return `
      <div class="p-3.5 rounded-xl border border-slate-200 hover:border-sky-300 bg-white transition flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 min-w-0 flex-1">
          ${window.renderAttPhotoStrip(r, idx, '_adminAttRows')}
          <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[11px]">${escHtml(fmtDateVi(r.ngay))}</span>
              <span class="px-2 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-bold text-[11px]">${escHtml(ROLE_LABELS[r.VaiTro] || r.VaiTro)}${r.la_truong_khoa ? ' (Trưởng khoa)' : ''}</span>
              <strong class="text-sm text-slate-900">${escHtml(r.HoTen || r.email)}</strong>
              <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${r.trang_thai === 'di_muon' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">${escHtml(statusMap[r.trang_thai] || r.trang_thai || '—')}</span>
              ${apBadge}
            </div>
            <div class="text-slate-600">
              Vào: <strong class="text-slate-900">${escHtml(r.gio_checkin || '-')}</strong>${simIn ? ` <span class="text-emerald-700 font-semibold">(Khớp ${simIn})</span>` : ''}
              • Ra: <strong class="text-slate-900">${escHtml(r.gio_checkout || 'Chưa ra')}</strong>${simOut ? ` <span class="text-indigo-700 font-semibold">(Khớp ${simOut})</span>` : ''}
              <span class="text-slate-400 ml-1">(${Math.round(Number(r.khoang_cach_m ?? 0))}m)</span>
            </div>
            ${r.checkout_ngoai_vi_tri ? `<div class="text-[11px] text-amber-700">Ra ngoài vị trí (${escHtml(r.khoang_cach_checkout_m ?? 0)}m) • Lý do: <strong>${escHtml(r.ly_do_ra_ngoai || '-')}</strong></div>` : ''}
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          ${ap !== 'da_duyet' && !chiefOnly ? `<button type="button" onclick="adminApproveOneAtt(${r.id}, 'da_duyet')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px]">Duyệt công</button>` : ''}
          ${ap !== 'tu_choi' && !chiefOnly ? `<button type="button" onclick="adminApproveOneAtt(${r.id}, 'tu_choi')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-[11px]">Từ chối</button>` : ''}
          ${hasAnyPhoto ? `<button type="button" onclick="window.openAttPhotoModalByKey('_adminAttRows', ${idx})" class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-semibold text-[11px]">Xem ảnh đối chiếu</button>` : ''}
        </div>
      </div>`;
  }).join('');
}
async function adminApproveOneAtt(id, status) {
  const r = await api(`/admin/cham-cong/${id}/duyet`, 'POST', { trang_thai_duyet: status });
  toast(r.message || (r.success ? 'Đã duyệt công' : 'Không thể duyệt'), r.success);
  if (r.success) await loadHrData();
}
async function calculatePayroll() {
  const m = document.getElementById('hr_month')?.value || (new Date().getMonth() + 1);
  const y = document.getElementById('hr_year')?.value || new Date().getFullYear();
  const r = await api('/admin/luong/tinh-bang-luong', 'POST', { thang: Number(m), nam: Number(y) });
  toast(r.message, r.success);
  if (r.success) loadPayroll();
}
async function loadPayroll() {
  const now = new Date();
  const mEl = document.getElementById('hr_month');
  const yEl = document.getElementById('hr_year');
  if (mEl && !mEl.dataset.init) { mEl.value = String(now.getMonth() + 1); mEl.dataset.init = '1'; }
  if (yEl && !yEl.dataset.init) { yEl.value = String(now.getFullYear()); yEl.dataset.init = '1'; }
  const m = mEl?.value || (now.getMonth() + 1);
  const y = yEl?.value || now.getFullYear();
  const res = await api(`/admin/luong/bang-luong?thang=${m}&nam=${y}`);
  const d = res?.data || {};
  window._adminPayrollAllRows = d.rows || [];
  const sumEl = document.getElementById('hrPayrollSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Tổng quỹ lương', v: fmtMoney(d.total_payroll), c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Tổng thù lao KPI', v: fmtMoney(d.total_kpi), c: 'bg-teal-50 text-teal-700 border-teal-200' },
      { l: 'Đã duyệt', v: d.approved_count ?? 0, c: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
      { l: 'Đã chi trả', v: d.paid_count ?? 0, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  renderPayrollTable();
}
function renderPayrollTable() {
  const tbl = document.getElementById('hrPayrollTable');
  if (!tbl) return;
  const all = window._adminPayrollAllRows || [];
  const q = normVi(document.getElementById('hr_pay_search')?.value || '');
  const roleF = document.getElementById('hr_pay_role')?.value || '';
  const stF = document.getElementById('hr_pay_status')?.value || '';
  const sortBy = document.getElementById('hr_pay_sort')?.value || 'total_desc';

  let rows = all.filter(r => {
    if (roleF && String(r.VaiTro || '').toLowerCase() !== roleF) return false;
    if (stF && r.trang_thai !== stF) return false;
    if (q) {
      const hay = normVi([r.HoTen, r.email, r.VaiTro, ROLE_LABELS[r.VaiTro] || ''].join(' '));
      if (!hay.includes(q)) return false;
    }
    return true;
  });

  rows = [...rows].sort((a, b) => {
    if (sortBy === 'kpi_desc') return Number(b.thu_lao_kpi || 0) - Number(a.thu_lao_kpi || 0);
    if (sortBy === 'days_desc') return Number(b.so_ngay_cong || 0) - Number(a.so_ngay_cong || 0);
    if (sortBy === 'name_asc') return String(a.HoTen || '').localeCompare(String(b.HoTen || ''), 'vi');
    return Number(b.tong_thu_nhap || 0) - Number(a.tong_thu_nhap || 0);
  });

  const cntEl = document.getElementById('hrPayrollCount');
  if (cntEl) cntEl.textContent = all.length ? `Đang hiển thị ${rows.length} / ${all.length} nhân sự` : '';

  tbl.innerHTML = all.length === 0
    ? '<p class="text-slate-500">Chưa có bảng lương tháng này. Bấm "Tính lương tháng tự động" để tạo.</p>'
    : rows.length === 0
      ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Không có nhân sự nào khớp bộ lọc bảng lương.</p>'
      : `
      <table class="w-full text-left border-collapse">
        <thead><tr class="border-b bg-slate-50 text-slate-600">
          <th class="p-2">Nhân viên</th><th class="p-2">Công</th><th class="p-2">Trực</th><th class="p-2">Ca khám / CLS</th>
          <th class="p-2">Lương CB</th><th class="p-2">Phụ cấp</th><th class="p-2">KPI</th><th class="p-2">Tổng thu nhập</th><th class="p-2">Thao tác</th>
        </tr></thead>
        <tbody>${rows.map(r => `
          <tr class="border-b hover:bg-slate-50">
            <td class="p-2"><strong>${escHtml(r.HoTen)}</strong><div class="text-[10px] text-slate-400">${escHtml(ROLE_LABELS[r.VaiTro] || r.VaiTro)}</div></td>
            <td class="p-2">${r.so_ngay_cong}</td>
            <td class="p-2">${Number(r.so_ca_truc_thuong) + Number(r.so_ca_truc_cuoi_tuan) + Number(r.so_ca_truc_le)}</td>
            <td class="p-2">${r.so_ca_kham_hoan_thanh} / ${r.so_phieu_cls}</td>
            <td class="p-2">${fmtMoney(r.luong_co_ban)}</td>
            <td class="p-2">${fmtMoney(r.tong_phu_cap)}</td>
            <td class="p-2 text-teal-700 font-semibold">${fmtMoney(r.thu_lao_kpi)}</td>
            <td class="p-2 font-extrabold text-[#0F4C81]">${fmtMoney(r.tong_thu_nhap)}</td>
            <td class="p-2 space-x-1">
              ${r.trang_thai === 'nhap' ? `<button onclick="setPayrollStatus(${r.id},'cho_ketoan_duyet')" class="px-2 py-1 rounded bg-sky-50 text-[#0F4C81] font-semibold">Gửi Kế toán duyệt</button>` : ''}
              ${r.trang_thai === 'cho_ketoan_duyet' ? `<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold">Chờ Kế toán duyệt</span>` : ''}
              ${r.trang_thai === 'da_duyet' ? `<span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold">Kế toán đã duyệt</span>` : ''}
              ${r.trang_thai === 'da_chi_tra' ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold">Đã chi trả</span>` : ''}
            </td>
          </tr>`).join('')}</tbody>
      </table>`;
}
async function setPayrollStatus(id, status) {
  const r = await api(`/admin/luong/bang-luong/${id}/trang-thai`, 'PATCH', { trang_thai: status });
  toast(r.message, r.success);
  if (r.success) loadPayroll();
}

async function loadAdminZonesOverview() {
  const box = document.getElementById('adminZonesOverviewBox');
  if (!box) return;
  const r = await api('/khu-dieu-tri');
  if (!r?.success || !r.data) return;
  const { zones, khoas, doctors, unassigned_rooms: unassigned } = r.data;
  window._adminZonesData = zones || [];
  const kSel = document.getElementById('kz_khoa');
  if (kSel && khoas) {
    kSel.innerHTML = '<option value="">-- Chọn Khoa --</option>' +
      khoas.map(k => `<option value="${k.MaKhoa}">${k.TenKhoa}</option>`).join('');
  }
  const cSel = document.getElementById('kz_chief');
  if (cSel && doctors) {
    cSel.innerHTML = '<option value="">-- Trưởng khoa phụ trách --</option>' +
      doctors.map(d => `<option value="${d.MaBacSi}">${d.ho ?? ''} ${d.ten ?? ''} (${d.ChuyenKhoa ?? ''})</option>`).join('');
  }
  let html = (zones || []).map(z => `
    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <strong class="text-sm text-[#0F4C81]">${z.ten_khu}</strong> ${z.tang ? `<span class="text-slate-500">(${z.tang})</span>` : ''}
          <div class="text-slate-600">Khoa: <strong>${z.TenKhoa || 'Chưa gán'}</strong> • Trưởng khoa quản lý: <strong class="text-emerald-700">${z.TenTruongKhoa || 'Chưa phân công'}</strong></div>
        </div>
        <div class="flex flex-wrap gap-1.5 font-bold">
          <span class="px-2 py-1 rounded bg-white border">${z.so_phong} phòng</span>
          <span class="px-2 py-1 rounded bg-emerald-100 text-emerald-800">${z.giuong_trong} giường trống</span>
          <span class="px-2 py-1 rounded bg-rose-100 text-rose-800">${z.giuong_dang_nam} đang nằm</span>
        </div>
      </div>
      <div class="text-[11px] text-slate-600">
        <strong>Bác sĩ trực thuộc khoa (${(z.bac_si_trong_khoa || []).length}):</strong>
        ${(z.bac_si_trong_khoa || []).map(b => `${b.la_truong_khoa ? '★ ' : ''}${b.HoTen}`).join(', ') || 'Chưa có bác sĩ'}
      </div>
      <div class="flex flex-wrap gap-1.5">
        ${(z.phong || []).map(rm => `<span class="px-2 py-1 rounded bg-white border text-[11px]">${rm.TenPhong}: <strong>${rm.giuong_trong}/${rm.tong_giuong} trống</strong></span>`).join('')}
      </div>
    </div>`).join('');

  if (unassigned && unassigned.length > 0 && zones && zones.length > 0) {
    html += `<div class="p-3 rounded-xl border border-amber-200 bg-amber-50/50 space-y-1.5">
      <div class="font-bold text-amber-800">Phòng chưa gán vào Khu (${unassigned.length}):</div>
      <div class="flex flex-wrap gap-2">${unassigned.map(rm => `
        <div class="flex items-center gap-1 bg-white px-2 py-1 rounded border">
          <span>${rm.TenPhong}</span>
          <select onchange="assignRoomToZone(${rm.MaPhong}, this.value)" class="border rounded px-1 py-0.5 text-[11px]">
            <option value="">-- Gán khu --</option>
            ${zones.map(z => `<option value="${z.id}">${z.ten_khu}</option>`).join('')}
          </select>
        </div>`).join('')}
      </div>
    </div>`;
  }
  box.innerHTML = html || '<p class="text-slate-500">Chưa có Khu điều trị nào.</p>';
}

async function saveAdminZone() {
  const payload = {
    id: +document.getElementById('kz_id').value || null,
    ten_khu: document.getElementById('kz_ten').value.trim(),
    tang: document.getElementById('kz_tang').value.trim() || null,
    MaKhoa: +document.getElementById('kz_khoa').value,
    truong_khoa_id: +document.getElementById('kz_chief').value || null,
  };
  if (!payload.ten_khu || !payload.MaKhoa) return toast('Vui lòng nhập Tên khu và chọn Khoa', false);
  const r = await api('/admin/khu-dieu-tri', 'POST', payload);
  toast(r.message, r.success);
  if (r.success) {
    document.getElementById('kz_id').value = '';
    document.getElementById('kz_ten').value = '';
    document.getElementById('kz_tang').value = '';
    loadAdminZonesOverview();
  }
}

async function assignRoomToZone(maPhong, maKhu) {
  if (!maKhu) return;
  const r = await api(`/admin/phong-benh/${maPhong}/khu`, 'PATCH', { MaKhu: +maKhu });
  toast(r.message, r.success);
  if (r.success) loadAdminZonesOverview();
}

init();
loadAdminZonesOverview();
loadAdminLeaveRequests();

async function adminApproveAllAtt() {
  const mode = document.getElementById('hr_att_mode')?.value || 'month';
  const now = new Date();
  const payload = mode === 'day'
    ? { ngay: document.getElementById('hr_att_date')?.value || isoDate(now) }
    : {
        thang: Number(document.getElementById('hr_att_month')?.value || (now.getMonth() + 1)),
        nam: Number(document.getElementById('hr_att_year')?.value || now.getFullYear()),
      };
  const r = await api('/admin/cham-cong/duyet-tat-ca', 'POST', payload);
  toast(r.message, r.success);
  if (r.success) await loadHrData();
}

async function loadAdminLeaveRequests() {
  const box = document.getElementById('adminLeaveList');
  if (!box) return;
  const r = await api('/admin/nghi-phep-doi-ca');
  const rows = r?.data || [];
  if (rows.length === 0) {
    box.innerHTML = '<p class="text-slate-500">Chưa có đơn nghỉ phép / đổi ca nào.</p>';
    return;
  }
  const stMap = { cho_duyet: ['Chờ duyệt', 'bg-amber-100 text-amber-800'], da_duyet: ['Đã duyệt', 'bg-emerald-100 text-emerald-800'], tu_choi: ['Từ chối', 'bg-red-100 text-red-800'] };
  box.innerHTML = rows.map(x => {
    const [lbl, cls] = stMap[x.trang_thai] || [x.trang_thai, 'bg-slate-100 text-slate-700'];
    return `<div class="p-3 rounded-xl border flex flex-wrap items-center justify-between gap-2">
      <div>
        <strong>${x.EmailNguoiGui}</strong> (${x.VaiTro}) • <span class="font-semibold">${x.loai === 'doi_ca' ? 'Đổi ca trực' : 'Xin nghỉ phép'}</span> (${x.tu_ngay} → ${x.den_ngay})
        <div class="text-slate-600">${x.ly_do}${x.EmailNguoiNhanThay ? ` • Nhận thay: ${x.EmailNguoiNhanThay}` : ''}</div>
      </div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 rounded-full font-semibold ${cls}">${lbl}</span>
        ${x.trang_thai === 'cho_duyet' ? `<button onclick="adminProcessLeave(${x.id}, 'da_duyet')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold">Duyệt</button><button onclick="adminProcessLeave(${x.id}, 'tu_choi')" class="px-2.5 py-1 rounded-lg border border-red-300 text-red-700 font-semibold">Từ chối</button>` : ''}
      </div>
    </div>`;
  }).join('');
}

async function adminProcessLeave(id, status) {
  const r = await api(`/admin/nghi-phep-doi-ca/${id}/duyet`, 'POST', { trang_thai: status, ghi_chu_duyet: 'Admin xử lý' });
  toast(r.message, r.success);
  if (r.success) loadAdminLeaveRequests();
}

function printAdminZonesReport() {
  const zones = window._adminZonesData || [];
  if (zones.length === 0) return toast('Chưa có dữ liệu Khu điều trị để in báo cáo', false);
  const w = window.open('', '_blank', 'width=900,height=850');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  const totalRooms = zones.reduce((s, z) => s + Number(z.so_phong || 0), 0);
  const totalBeds = zones.reduce((s, z) => s + Number(z.tong_giuong || 0), 0);
  const totalOcc = zones.reduce((s, z) => s + Number(z.giuong_dang_nam || 0), 0);
  const occRate = totalBeds > 0 ? Math.round((totalOcc / totalBeds) * 100) : 0;
  w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Bao_Cao_Khu_Giuong_Benh</title>
  <style>
    @page { size: A4; margin: 14mm; }
    body { font-family: "Times New Roman", Times, serif; font-size: 13px; color: #111827; }
    h2 { text-align: center; color: #0F4C81; text-transform: uppercase; margin-bottom: 4px; }
    .sub { text-align: center; font-size: 12px; color: #475569; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #94A3B8; padding: 6px 8px; text-align: left; }
    th { background: #F1F5F9; }
  </style></head><body>
  <h2>BÁO CÁO CÔNG SUẤT GIƯỜNG BỆNH &amp; NHÂN SỰ THEO KHU / KHOA</h2>
  <div class="sub">Ngày xuất: ${new Date().toLocaleString('vi-VN')} • Tổng: ${zones.length} Khu • ${totalRooms} Phòng • ${totalOcc}/${totalBeds} giường đang sử dụng (${occRate}%)</div>
  <table>
    <thead><tr><th>Khu / Tầng</th><th>Khoa</th><th>Trưởng khoa quản lý</th><th>Số phòng</th><th>Giường trống</th><th>Đang nằm</th><th>Công suất</th></tr></thead>
    <tbody>${zones.map(z => {
      const rate = z.tong_giuong > 0 ? Math.round((z.giuong_dang_nam / z.tong_giuong) * 100) : 0;
      return `<tr><td><strong>${z.ten_khu}</strong>${z.tang ? ` (${z.tang})` : ''}</td><td>${z.TenKhoa || '-'}</td><td>${z.TenTruongKhoa || 'Chưa phân công'} (${(z.bac_si_trong_khoa || []).length} BS)</td><td>${z.so_phong}</td><td>${z.giuong_trong}</td><td>${z.giuong_dang_nam}</td><td><strong>${rate}%</strong></td></tr>`;
    }).join('')}</tbody>
  </table>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}
// ==================== NHÓM 1: TÀI CHÍNH, HOÀN TIỀN, ĐÁNH GIÁ, GÓI KHÁM, BANNER & GPS/FACE ====================
async function loadAdminRefunds() {
  const res = await api('/admin/tai-chinh/hoan-tien');
  const d = res?.data || {};
  const s = d.summary || {};
  const rows = d.rows || [];
  const sumEl = document.getElementById('admRefundSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Chờ duyệt hoàn', v: s.cho_duyet ?? 0, c: 'bg-amber-50 text-amber-800 border-amber-200' },
      { l: 'Tổng tiền chờ hoàn', v: fmtMoney(s.tong_tien_cho), c: 'bg-rose-50 text-rose-700 border-rose-200' },
      { l: 'Đã hoàn tiền', v: s.da_hoan ?? 0, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Đã từ chối', v: s.tu_choi ?? 0, c: 'bg-slate-50 text-slate-700 border-slate-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  const listEl = document.getElementById('admRefundList');
  if (!listEl) return;
  listEl.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Hiện chưa có yêu cầu hoàn tiền nào từ bệnh nhân.</p>'
    : rows.map(r => {
      const badge = r.trang_thai === 'da_hoan'
        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">✓ Đã hoàn</span>'
        : r.trang_thai === 'tu_choi'
          ? '<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">✕ Từ chối</span>'
          : '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">⏳ Chờ duyệt</span>';
      return `<div class="p-3 rounded-xl border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5">
          <div class="flex flex-wrap items-center gap-1.5">
            <strong class="text-slate-900">#${r.id} • ${escHtml(r.TenBenhNhan || 'Bệnh nhân')}</strong>
            <span class="text-slate-500">(${escHtml(r.SdtBenhNhan || '-')})</span>
            <span class="font-extrabold text-rose-700">${fmtMoney(r.so_tien)}</span>
            ${badge}
          </div>
          <div class="text-slate-600">Lý do: ${escHtml(r.ly_do || '-')} • NH: <strong>${escHtml(r.ngan_hang || '-')}</strong> (${escHtml(r.so_tai_khoan || '-')} - ${escHtml(r.ten_chu_tk || '-')})</div>
          ${r.ghi_chu_thu_ngan ? `<div class="text-[11px] text-slate-500">Ghi chú xử lý: ${escHtml(r.ghi_chu_thu_ngan)}</div>` : ''}
        </div>
        <div class="flex items-center gap-1.5">
          ${r.trang_thai === 'cho_duyet' ? `
            <button onclick="processAdminRefund(${r.id}, 'da_hoan')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Duyệt hoàn</button>
            <button onclick="processAdminRefund(${r.id}, 'tu_choi')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold">Từ chối</button>
          ` : ''}
        </div>
      </div>`;
    }).join('');
}

async function processAdminRefund(id, status) {
  const note = status === 'tu_choi' ? (prompt('Nhập lý do từ chối hoàn tiền:') || 'Không đủ điều kiện hoàn tiền') : 'Admin đã duyệt hoàn tiền';
  const r = await api(`/admin/tai-chinh/hoan-tien/${id}/duyet`, 'POST', { trang_thai: status, ghi_chu_thu_ngan: note });
  toast(r.message || (r.success ? 'Đã xử lý hoàn tiền' : 'Lỗi xử lý'), r.success);
  if (r.success) loadAdminRefunds();
}

async function loadAdminInvoices() {
  const st = document.getElementById('fin_inv_status')?.value || '';
  const from = document.getElementById('fin_inv_from')?.value || '';
  const to = document.getElementById('fin_inv_to')?.value || '';
  const qs = new URLSearchParams();
  if (st) qs.set('trang_thai', st);
  if (from) qs.set('tu_ngay', from);
  if (to) qs.set('den_ngay', to);
  const res = await api('/admin/tai-chinh/hoa-don' + (qs.toString() ? '?' + qs.toString() : ''));
  const d = res?.data || {};
  const s = d.summary || {};
  window._adminInvoicesAll = d.rows || [];
  const sumEl = document.getElementById('admInvoiceSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Tổng số hóa đơn', v: s.total_count ?? 0, c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Đã thu thực tế', v: fmtMoney(s.paid_total), c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
      { l: 'Chưa thu / Công nợ', v: fmtMoney(s.pending_total), c: 'bg-amber-50 text-amber-800 border-amber-200' },
      { l: 'Quỹ BHYT chi trả', v: fmtMoney(s.bhyt_total), c: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  renderAdminInvoices();
}

function renderAdminInvoices() {
  const tbl = document.getElementById('admInvoiceTable');
  if (!tbl) return;
  const all = window._adminInvoicesAll || [];
  const q = normVi(document.getElementById('fin_inv_q')?.value || '');
  const rows = all.filter(r => !q || normVi([r.MaHoaDon, r.TenBenhNhan, r.SdtBenhNhan, r.LoaiHoaDon, r.TrangThai].join(' ')).includes(q));
  tbl.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Không có hóa đơn phù hợp.</p>'
    : `<table class="w-full text-left border-collapse">
      <thead><tr class="border-b bg-slate-50 text-slate-600">
        <th class="p-2">Mã HĐ</th><th class="p-2">Bệnh nhân</th><th class="p-2">Loại</th><th class="p-2">Tổng tiền</th>
        <th class="p-2">Giảm BHYT</th><th class="p-2">Phải thu</th><th class="p-2">Trạng thái</th><th class="p-2">Ngày tạo</th><th class="p-2">Chi tiết</th>
      </tr></thead>
      <tbody>${rows.map(r => `
        <tr class="border-b hover:bg-slate-50">
          <td class="p-2 font-bold text-[#0F4C81]">#${r.MaHoaDon}</td>
          <td class="p-2"><strong>${escHtml(r.TenBenhNhan || '-')}</strong><div class="text-[10px] text-slate-400">${escHtml(r.SdtBenhNhan || '')}</div></td>
          <td class="p-2">${escHtml(({kham_benh:'Khám bệnh','khám_ngoại_trú':'Khám ngoại trú',kham_ngoai_tru:'Khám ngoại trú',ngoai_tru:'Ngoại trú',dat_coc:'Đặt cọc',can_lam_sang:'Cận lâm sàng',goi_kham:'Gói khám',noi_tru:'Nội trú',don_thuoc:'Đơn thuốc',thuoc:'Thuốc',tam_ung:'Tạm ứng'}[r.LoaiHoaDon] || r.LoaiHoaDon || 'Khám bệnh'))}</td>
          <td class="p-2">${fmtMoney(r.TongTien)}</td>
          <td class="p-2 text-indigo-700">${fmtMoney(r.GiamBHYT)}</td>
          <td class="p-2 font-extrabold text-slate-900">${fmtMoney(r.SoTienPhaiTra)}</td>
          <td class="p-2">${r.TrangThai === 'paid' ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Đã thu</span>' : r.TrangThai === 'cancelled' ? '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-bold">Đã hủy</span>' : '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold">Chờ thu</span>'}</td>
          <td class="p-2 text-slate-500">${escHtml(String(r.NgayTao || '').slice(0, 16))}</td>
          <td class="p-2"><button type="button" onclick="window.openCashflowModal(${r.MaHoaDon})" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[11px] whitespace-nowrap">Dòng tiền</button></td>
        </tr>`).join('')}</tbody>
    </table>`;
}

async function loadAdminReviews() {
  const res = await api('/admin/danh-gia');
  const d = res?.data || {};
  const st = d.stats || {};
  window._adminReviewsAll = d.list || d.reviews || [];
  const sumEl = document.getElementById('admReviewSummary');
  if (sumEl) {
    sumEl.innerHTML = [
      { l: 'Điểm hài lòng TB', v: `${st.avg_stars ?? d.trung_binh ?? 0} ★`, c: 'bg-amber-50 text-amber-800 border-amber-200' },
      { l: 'Tổng lượt đánh giá', v: st.total ?? d.tong_luot ?? 0, c: 'bg-sky-50 text-[#0F4C81] border-sky-200' },
      { l: 'Đánh giá thấp (1–2★)', v: st.low_count ?? d.so_luot_thap ?? 0, c: 'bg-rose-50 text-rose-700 border-rose-200' },
      { l: 'Bác sĩ có đánh giá', v: (d.by_doctor || d.theo_bac_si || []).length, c: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    ].map(x => `<div class="p-3 rounded-xl border ${x.c}"><div class="text-base font-extrabold">${x.v}</div><div class="font-semibold">${x.l}</div></div>`).join('');
  }
  renderAdminReviews();
}

function renderAdminReviews() {
  const box = document.getElementById('admReviewList');
  if (!box) return;
  const all = window._adminReviewsAll || [];
  const q = normVi(document.getElementById('rev_search')?.value || '');
  const sf = document.getElementById('rev_star_filter')?.value || '';
  const rows = all.filter(r => {
    const s = Number(r.so_sao || 0);
    if (sf === 'low' && s > 2) return false;
    if (sf === '3' && s !== 3) return false;
    if (sf === 'high' && s < 4) return false;
    if (q && !normVi([r.TenBacSi, r.ChuyenKhoa, r.TenBenhNhan, r.nhan_xet].join(' ')).includes(q)) return false;
    return true;
  });
  box.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Chưa có đánh giá nào khớp bộ lọc.</p>'
    : rows.map(r => {
      const s = Number(r.so_sao || 0);
      const cls = s <= 2 ? 'bg-rose-50 text-rose-700 border-rose-200' : s === 3 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200';
      return `<div class="p-3 rounded-xl border border-slate-200 bg-white flex flex-wrap items-start justify-between gap-2">
        <div class="space-y-1">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2 py-0.5 rounded-full border font-extrabold ${cls}">${'★'.repeat(Math.max(1, s))} (${s}/5)</span>
            <strong class="text-slate-900">BS. ${escHtml(r.TenBacSi || '-')}</strong>
            <span class="text-slate-500">(${escHtml(r.ChuyenKhoa || '-')})</span>
            <span class="text-slate-400">• BN: ${escHtml(r.TenBenhNhan || '-')}</span>
          </div>
          <div class="text-slate-700">${escHtml(r.nhan_xet || 'Không có nhận xét chi tiết.')}</div>
        </div>
        <div class="text-[11px] text-slate-400">${escHtml(String(r.created_at || '').slice(0, 16))}</div>
      </div>`;
    }).join('');
}

async function loadHospitalConfig() {
  const res = await api('/admin/cau-hinh-benh-vien');
  const h = res?.data?.hospital || {};
  window._adminEnrolledFaces = res?.data?.faces || [];
  if (document.getElementById('cfg_h_name')) document.getElementById('cfg_h_name').value = h.name || '';
  if (document.getElementById('cfg_h_addr')) document.getElementById('cfg_h_addr').value = h.address || '';
  if (document.getElementById('cfg_h_hotline')) document.getElementById('cfg_h_hotline').value = h.hotline || '1900 6868';
  if (document.getElementById('cfg_h_radius')) document.getElementById('cfg_h_radius').value = h.checkin_radius_meters ?? 500;
  if (document.getElementById('cfg_h_lat')) document.getElementById('cfg_h_lat').value = h.latitude ?? 10.9805;
  if (document.getElementById('cfg_h_lng')) document.getElementById('cfg_h_lng').value = h.longitude ?? 106.6745;
  if (document.getElementById('cfg_h_start')) document.getElementById('cfg_h_start').value = h.work_start || '08:00';
  if (document.getElementById('cfg_h_end')) document.getElementById('cfg_h_end').value = h.work_end || '17:00';
  if (document.getElementById('cfg_h_grace')) document.getElementById('cfg_h_grace').value = h.late_grace_minutes ?? 15;
  if (document.getElementById('cfg_h_enforce_gps')) document.getElementById('cfg_h_enforce_gps').checked = !!h.enforce_location_check;
  renderEnrolledFaces();
}

async function saveHospitalConfig() {
  const payload = {
    name: document.getElementById('cfg_h_name')?.value?.trim() || '',
    address: document.getElementById('cfg_h_addr')?.value?.trim() || '',
    hotline: document.getElementById('cfg_h_hotline')?.value?.trim() || '1900 6868',
    checkin_radius_meters: Number(document.getElementById('cfg_h_radius')?.value || 500),
    latitude: Number(document.getElementById('cfg_h_lat')?.value || 10.9805),
    longitude: Number(document.getElementById('cfg_h_lng')?.value || 106.6745),
    work_start: document.getElementById('cfg_h_start')?.value || '08:00',
    work_end: document.getElementById('cfg_h_end')?.value || '17:00',
    late_grace_minutes: Number(document.getElementById('cfg_h_grace')?.value ?? 15),
    enforce_location_check: !!document.getElementById('cfg_h_enforce_gps')?.checked,
  };
  const r = await api('/admin/cau-hinh-benh-vien', 'PUT', payload);
  toast(r.message || (r.success ? 'Đã lưu cấu hình' : 'Lỗi lưu cấu hình'), r.success);
}

function renderEnrolledFaces() {
  const box = document.getElementById('admEnrolledFacesList');
  if (!box) return;
  const all = window._adminEnrolledFaces || [];
  const q = normVi(document.getElementById('cfg_face_q')?.value || '');
  const rows = all.filter(r => !q || normVi([r.HoTen, r.email, r.sdt, r.VaiTro, ROLE_LABELS[r.VaiTro] || ''].join(' ')).includes(q));
  box.innerHTML = rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Chưa có nhân viên nào đăng ký khuôn mặt chuẩn.</p>'
    : rows.map(r => `
      <div class="p-2.5 rounded-xl border border-slate-200 bg-white flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
          ${r.anh_chuan_url ? `<img src="${escHtml(r.anh_chuan_url)}" onerror="this.onerror=null;this.outerHTML='<div class=&quot;w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 text-xs&quot;>👤</div>'" class="w-10 h-10 rounded-lg object-cover border" alt="face">` : '<div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400">👤</div>'}
          <div class="min-w-0">
            <div class="font-bold text-slate-900 truncate">${escHtml(r.HoTen || r.email)}</div>
            <div class="text-[11px] text-slate-500">${escHtml(ROLE_LABELS[r.VaiTro] || r.VaiTro)}${r.la_truong_khoa ? ' (Trưởng khoa)' : ''} • ĐK: ${escHtml(String(r.dang_ky_luc || '').slice(0, 16))}</div>
          </div>
        </div>
        <button onclick="resetStaffFaceAdmin(${r.MaTaiKhoan}, '${escHtml(r.HoTen || r.email)}')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold shrink-0">Đặt lại mặt</button>
      </div>`).join('');
}

async function resetStaffFaceAdmin(maTaiKhoan, name) {
  if (!confirm(`Xác nhận xóa khuôn mặt chuẩn của ${name} để đăng ký lại?`)) return;
  const r = await api(`/admin/khuon-mat/${maTaiKhoan}`, 'DELETE');
  toast(r.message || (r.success ? 'Đã đặt lại khuôn mặt' : 'Lỗi đặt lại'), r.success);
  if (r.success) loadHospitalConfig();
}

async function loadAdminPackages() {
  const res = await api('/admin/goi-kham');
  const pkgs = res?.data?.packages || [];
  const bookings = res?.data?.bookings || [];
  window._adminPackagesCache = pkgs;
  const pBox = document.getElementById('admPackagesList');
  if (pBox) {
    pBox.innerHTML = pkgs.length === 0
      ? '<p class="text-slate-500">Chưa có gói khám nào.</p>'
      : pkgs.map(p => `
        <div class="p-3.5 rounded-xl border border-slate-200 bg-white flex items-start justify-between gap-3">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-bold">${escHtml(p.ma_goi)}</span>
              <strong class="text-slate-900">${escHtml(p.ten_goi)}</strong>
              <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${p.kich_hoat ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'}">${p.kich_hoat ? 'Đang mở' : 'Tạm ẩn'}</span>
            </div>
            <div class="text-slate-600">${escHtml(p.mo_ta || '')}</div>
            <div class="font-extrabold text-[#0F4C81]">${fmtMoney(p.gia_goi)} ${p.gia_goc > p.gia_goi ? `<span class="line-through text-slate-400 font-normal ml-1">${fmtMoney(p.gia_goc)}</span>` : ''} <span class="text-slate-500 font-normal ml-2">• ${p.so_luot_dang_ky || 0} lượt ĐK</span></div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button onclick="editAdminPackage(${p.id})" class="px-2.5 py-1.5 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-[#0F4C81] font-semibold">Sửa</button>
            <button onclick="toggleAdminPackage(${p.id})" class="px-2.5 py-1.5 rounded-lg border font-semibold ${p.kich_hoat ? 'border-amber-300 text-amber-800 bg-amber-50' : 'border-emerald-300 text-emerald-700 bg-emerald-50'}">${p.kich_hoat ? 'Tạm ẩn' : 'Mở lại'}</button>
          </div>
        </div>`).join('');
  }
  const bBox = document.getElementById('admPackageBookingsList');
  if (bBox) {
    bBox.innerHTML = bookings.length === 0
      ? '<p class="text-slate-400">Chưa có bệnh nhân đăng ký gói nào.</p>'
      : bookings.map(b => `
        <div class="p-2.5 rounded-xl border border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
          <div><strong>#${b.id} • ${escHtml(b.TenBenhNhan || '-')}</strong> (${escHtml(b.SdtBenhNhan || '-')}) — <span class="text-[#0F4C81] font-semibold">${escHtml(b.ten_goi)}</span> • Ngày khám: ${escHtml(fmtDateVi(b.ngay_kham_du_kien))}</div>
          <div class="flex items-center gap-2"><strong class="text-slate-800">${fmtMoney(b.tong_tien)}</strong><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${b.trang_thai === 'da_thanh_toan' ? 'bg-emerald-50 text-emerald-700' : b.trang_thai === 'da_huy' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800'}">${escHtml(({da_thanh_toan:'Đã thanh toán',cho_thanh_toan:'Chờ thanh toán',da_huy:'Đã hủy',hoan_thanh:'Hoàn thành'}[b.trang_thai] || b.trang_thai))}</span></div>
        </div>`).join('');
  }
}

async function createAdminPackage() {
  const ma_goi = document.getElementById('pkg_ma')?.value?.trim() || '';
  const ten_goi = document.getElementById('pkg_ten')?.value?.trim() || '';
  const gia_goi = Number(document.getElementById('pkg_gia')?.value || 0);
  const gia_goc = Number(document.getElementById('pkg_gia_goc')?.value || gia_goi);
  const mo_ta = document.getElementById('pkg_mota')?.value?.trim() || '';
  if (!ma_goi || !ten_goi) return toast('Nhập Mã gói và Tên gói khám', false);
  const r = await api('/admin/goi-kham', 'POST', { ma_goi, ten_goi, gia_goi, gia_goc, mo_ta, kich_hoat: true });
  toast(r.message || (r.success ? 'Đã thêm gói khám' : 'Lỗi tạo gói'), r.success);
  if (r.success) {
    ['pkg_ma', 'pkg_ten', 'pkg_gia', 'pkg_gia_goc', 'pkg_mota'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    loadAdminPackages();
  }
}

async function toggleAdminPackage(id) {
  const r = await api(`/admin/goi-kham/${id}/toggle`, 'PATCH');
  toast(r.message, r.success);
  if (r.success) loadAdminPackages();
}

async function loadAdminBanners() {
  const res = await api('/admin/banners');
  const rows = res?.data || [];
  const box = document.getElementById('admBannersList');
  if (!box) return;
  box.innerHTML = rows.length === 0
    ? '<p class="text-slate-500">Chưa có banner nào.</p>'
    : rows.map(b => `
      <div class="p-3.5 rounded-xl border border-slate-200 bg-white flex items-start justify-between gap-3">
        <div class="space-y-1">
          <div class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded text-white font-bold text-[10px]" style="background:${escHtml(b.mau_nen || '#0F4C81')}">${escHtml(b.tag || 'ƯU ĐÃI')}</span>
            <strong class="text-slate-900">${escHtml(b.tieu_de || '')}</strong>
          </div>
          <div class="text-slate-600">${escHtml(b.mo_ta || '')}</div>
          <div class="text-[11px] text-slate-400">Hành động: ${escHtml(({dat_lich:'Đặt lịch khám',bang_gia:'Bảng giá dịch vụ',ai_tu_van:'Trợ lý AI',goi_kham:'Gói khám sức khỏe',none:'Chỉ hiển thị'}[b.hanh_dong] || b.hanh_dong || 'Đặt lịch khám'))} • Thứ tự: ${b.thu_tu ?? 1}</div>
        </div>
        <button onclick="deleteAdminBanner(${b.id})" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold shrink-0">Xóa</button>
      </div>`).join('');
}

async function createAdminBanner() {
  const tag = document.getElementById('bn_tag')?.value?.trim() || 'ƯU ĐÃI';
  const tieu_de = document.getElementById('bn_title')?.value?.trim() || '';
  const mo_ta = document.getElementById('bn_desc')?.value?.trim() || '';
  const mau_nen = document.getElementById('bn_color')?.value || '#0F4C81';
  const hanh_dong = document.getElementById('bn_action')?.value || 'dat_lich';
  const fileEl = document.getElementById('bn_file');
  if (!tieu_de) return toast('Nhập tiêu đề banner', false);
  let r;
  if (fileEl && fileEl.files && fileEl.files[0]) {
    const fd = new FormData();
    fd.append('tag', tag);
    fd.append('tieu_de', tieu_de);
    fd.append('mo_ta', mo_ta);
    fd.append('mau_nen', mau_nen);
    fd.append('hanh_dong', hanh_dong);
    fd.append('trang_thai', '1');
    fd.append('image_file', fileEl.files[0]);
    const tok = localStorage.getItem('medicore_token') || '';
    const resp = await fetch('/admin/banners', {
      method: 'POST',
      headers: { 'Authorization': 'Bearer ' + tok, 'Accept': 'application/json' },
      body: fd,
    });
    r = await resp.json().catch(() => ({ success: false, message: 'Lỗi upload banner' }));
  } else {
    r = await api('/admin/banners', 'POST', { tag, tieu_de, mo_ta, mau_nen, hanh_dong, trang_thai: true });
  }
  toast(r.message || (r.success ? 'Đã thêm banner' : 'Lỗi tạo banner'), r.success);
  if (r.success) {
    ['bn_tag', 'bn_title', 'bn_desc'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    if (fileEl) fileEl.value = '';
    loadAdminBanners();
  }
}

function editAdminPackage(id) {
  const pkg = (window._adminPackagesCache || []).find(x => Number(x.id) === Number(id));
  if (!pkg) return;
  document.getElementById('edit_pkg_id').value = pkg.id;
  document.getElementById('edit_pkg_ten').value = pkg.ten_goi || '';
  document.getElementById('edit_pkg_gia').value = Math.round(Number(pkg.gia_goi || 0));
  document.getElementById('edit_pkg_gia_goc').value = Math.round(Number(pkg.gia_goc || pkg.gia_goi || 0));
  document.getElementById('edit_pkg_mota').value = pkg.mo_ta || '';
  document.getElementById('editPkgModal')?.classList.remove('hidden');
}
function closeEditPkgModal() {
  document.getElementById('editPkgModal')?.classList.add('hidden');
}
async function saveEditPkgModal() {
  const id = document.getElementById('edit_pkg_id')?.value;
  const ten_goi = document.getElementById('edit_pkg_ten')?.value?.trim() || '';
  const gia_goi = Number(document.getElementById('edit_pkg_gia')?.value || 0);
  const gia_goc = Number(document.getElementById('edit_pkg_gia_goc')?.value || gia_goi);
  const mo_ta = document.getElementById('edit_pkg_mota')?.value?.trim() || '';
  if (!id || !ten_goi) return toast('Nhập tên gói khám hợp lệ', false);
  const r = await api(`/admin/goi-kham/${id}`, 'PUT', { ten_goi, gia_goi, gia_goc, mo_ta });
  toast(r.message || (r.success ? 'Đã cập nhật gói khám' : 'Lỗi cập nhật'), r.success);
  if (r.success) {
    closeEditPkgModal();
    loadAdminPackages();
  }
}

// ==================== NHÓM 2: XUẤT EXCEL/CSV, DOANH THU CHI TIẾT, DUYỆT BHYT, REVOKE TOKEN & LỌC AUDIT ====================
function exportCsvVi(filename, headers, rows) {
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

function exportHrAttendanceCsv() {
  const rows = window._adminAttRows || window._adminAttAllRows || [];
  if (!rows.length) return toast('Không có dữ liệu chấm công để xuất', false);
  exportCsvVi(
    `cham_cong_${isoDate(new Date())}.csv`,
    ['Ngày', 'Họ tên', 'Vai trò', 'Trưởng khoa', 'Giờ vào', 'Giờ ra', 'Tình trạng', 'Trạng thái duyệt', 'Người duyệt', 'Khoảng cách (m)'],
    rows.map(r => [
      fmtDateVi(r.ngay), r.HoTen || r.email, ROLE_LABELS[r.VaiTro] || r.VaiTro,
      r.la_truong_khoa ? 'Có' : 'Không', r.gio_checkin || '', r.gio_checkout || '',
      r.trang_thai || '', r.trang_thai_duyet || 'cho_duyet', r.nguoi_duyet_ten || '', Math.round(Number(r.khoang_cach_m ?? 0)),
    ])
  );
}

function exportPayrollCsv() {
  const rows = window._adminPayrollAllRows || [];
  if (!rows.length) return toast('Chưa có bảng lương để xuất', false);
  const m = document.getElementById('hr_month')?.value || (new Date().getMonth() + 1);
  const y = document.getElementById('hr_year')?.value || new Date().getFullYear();
  exportCsvVi(
    `bang_luong_T${m}_${y}.csv`,
    ['Nhân viên', 'Vai trò', 'Ngày công', 'Ca trực', 'Ca khám', 'CLS', 'Lương CB', 'Phụ cấp', 'Thù lao KPI', 'Tổng thu nhập', 'Trạng thái'],
    rows.map(r => [
      r.HoTen, ROLE_LABELS[r.VaiTro] || r.VaiTro, r.so_ngay_cong,
      Number(r.so_ca_truc_thuong || 0) + Number(r.so_ca_truc_cuoi_tuan || 0) + Number(r.so_ca_truc_le || 0),
      r.so_ca_kham_hoan_thanh, r.so_phieu_cls, r.luong_co_ban, r.tong_phu_cap, r.thu_lao_kpi, r.tong_thu_nhap, r.trang_thai,
    ])
  );
}

function exportInvoicesCsv() {
  const rows = window._adminInvoicesAll || [];
  if (!rows.length) return toast('Không có hóa đơn để xuất', false);
  exportCsvVi(
    `hoa_don_toan_vien_${isoDate(new Date())}.csv`,
    ['Mã HĐ', 'Bệnh nhân', 'SĐT', 'Loại', 'Tổng tiền', 'Giảm BHYT', 'Phải thu', 'Trạng thái', 'Ngày tạo'],
    rows.map(r => [r.MaHoaDon, r.TenBenhNhan || '', r.SdtBenhNhan || '', r.LoaiHoaDon || '', r.TongTien, r.GiamBHYT, r.SoTienPhaiTra, r.TrangThai, r.NgayTao])
  );
}

async function loadAdminRevenueBreakdown() {
  const from = document.getElementById('fin_inv_from')?.value || '';
  const to = document.getElementById('fin_inv_to')?.value || '';
  const qs = new URLSearchParams();
  if (from) qs.set('tu_ngay', from);
  if (to) qs.set('den_ngay', to);
  const res = await api('/admin/tai-chinh/doanh-thu-chi-tiet' + (qs.toString() ? '?' + qs.toString() : ''));
  const d = res?.data || {};
  const mLabels = { tien_mat: 'Tiền mặt', chuyen_khoan: 'Chuyển khoản / VietQR', payos: 'PayOS VietQR', vnpay: 'VNPay', bhyt: 'BHYT', the: 'Thẻ ngân hàng' };
  const mBox = document.getElementById('revByMethodBox');
  if (mBox) {
    const arr = d.by_method || [];
    mBox.innerHTML = arr.length === 0 ? '<p class="text-slate-400">Chưa có giao dịch.</p>' : arr.map(x => `
      <div class="p-2 rounded-lg bg-white border flex items-center justify-between">
        <div><strong>${escHtml(mLabels[x.phuong_thuc] || x.phuong_thuc)}</strong> <span class="text-slate-400">(${x.so_giao_dich} GD)</span></div>
        <strong class="text-[#0F4C81]">${fmtMoney(x.tong_tien)}</strong>
      </div>`).join('');
  }
  const dBox = document.getElementById('revByDeptBox');
  if (dBox) {
    const arr = d.by_department || [];
    dBox.innerHTML = arr.length === 0 ? '<p class="text-slate-400">Chưa có dữ liệu.</p>' : arr.map(x => `
      <div class="p-2 rounded-lg bg-white border flex items-center justify-between gap-2">
        <div class="truncate"><strong>${escHtml(x.ten_khoa)}</strong> <span class="text-slate-400">(${x.so_hoa_don} HĐ)</span></div>
        <strong class="text-teal-700 shrink-0">${fmtMoney(x.doanh_thu)}</strong>
      </div>`).join('');
  }
  const docBox = document.getElementById('revByDoctorBox');
  if (docBox) {
    const arr = d.by_doctor || [];
    docBox.innerHTML = arr.length === 0 ? '<p class="text-slate-400">Chưa có dữ liệu.</p>' : arr.map(x => `
      <div class="p-2 rounded-lg bg-white border flex items-center justify-between gap-2">
        <div class="truncate"><strong>BS. ${escHtml(x.ten_bac_si)}</strong> <span class="text-[10px] text-slate-400">(${x.so_hoa_don} HĐ)</span></div>
        <strong class="text-indigo-700 shrink-0">${fmtMoney(x.doanh_thu)}</strong>
      </div>`).join('');
  }
}

async function loadAdminBhytDocs() {
  const st = document.getElementById('bhyt_doc_status')?.value || '';
  const res = await api('/admin/giay-to-bhyt' + (st ? '?trang_thai=' + encodeURIComponent(st) : ''));
  const rows = res?.data?.rows || res?.data || [];
  const box = document.getElementById('admBhytDocsList');
  if (!box) return;
  box.innerHTML = !Array.isArray(rows) || rows.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Chưa có hồ sơ giấy tờ BHYT / chuyển tuyến nào.</p>'
    : rows.map(r => {
      const badge = r.trang_thai === 'da_duyet'
        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">✓ Đã duyệt</span>'
        : r.trang_thai === 'tu_choi'
          ? '<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold">✕ Từ chối</span>'
          : '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold">⏳ Chờ duyệt</span>';
      return `<div class="p-3 rounded-xl border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5">
          <div class="flex flex-wrap items-center gap-1.5">
            <strong>#${r.id} • ${escHtml(r.TenBenhNhan || '-')}</strong>
            <span class="px-2 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-semibold">${escHtml(({the_bhyt:'Thẻ BHYT',cccd:'CCCD / CMND',giay_chuyen_tuyen:'Giấy chuyển tuyến',giay_hen_tai_kham:'Giấy hẹn tái khám'}[r.loai_giay_to] || r.loai_giay_to || 'Thẻ BHYT'))}</span>
            ${badge}
          </div>
          <div class="text-slate-600">Số thẻ/giấy: <strong>${escHtml(r.so_the_hoac_so_giay || r.so_giay_to || r.bn_bhyt || '-')}</strong> • SĐT: ${escHtml(r.sdt || '-')} ${(r.duong_dan_file || r.duong_dan_tep) ? `• <a href="${escHtml(r.duong_dan_file || r.duong_dan_tep)}" target="_blank" class="text-[#0F4C81] underline font-semibold">Xem ảnh giấy tờ</a>` : '• <span class="text-slate-400 italic">Chưa đính kèm ảnh</span>'}</div>
        </div>
        <div class="flex items-center gap-1.5">
          ${r.trang_thai === 'cho_duyet' ? `
            <button onclick="approveAdminBhytDoc(${r.id}, 'da_duyet')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Duyệt</button>
            <button onclick="approveAdminBhytDoc(${r.id}, 'tu_choi')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-semibold">Từ chối</button>
          ` : ''}
        </div>
      </div>`;
    }).join('');
}

async function approveAdminBhytDoc(id, status) {
  const note = status === 'tu_choi' ? (prompt('Nhập lý do từ chối giấy tờ BHYT:') || 'Ảnh mờ / thông tin chưa khớp') : 'Admin đã xác thực hợp lệ';
  const r = await api(`/admin/giay-to-bhyt/${id}/duyet`, 'PATCH', { trang_thai: status, ghi_chu_duyet: note });
  toast(r.message || (r.success ? 'Đã cập nhật giấy tờ BHYT' : 'Lỗi duyệt'), r.success);
  if (r.success) loadAdminBhytDocs();
}

async function revokeStaffSessionAdmin(maTaiKhoan, name) {
  if (!confirm(`Buộc đăng xuất từ xa tài khoản "${name}" trên tất cả thiết bị?`)) return;
  const r = await api(`/admin/nhan-vien/${maTaiKhoan}/dang-xuat-tu-xa`, 'POST');
  toast(r.message || (r.success ? 'Đã buộc đăng xuất từ xa' : 'Lỗi thu hồi phiên'), r.success);
}

function renderAuditLogsList(l) {
  const box = document.getElementById('auditList');
  if (!box) return;
  const actMap = {
    cap_nhat_cau_hinh_benh_vien: 'Cập nhật cấu hình bệnh viện',
    duyet_cham_cong: 'Duyệt chấm công',
    tu_choi_cham_cong: 'Từ chối chấm công',
    duyet_hoan_tien: 'Duyệt hoàn tiền',
    tu_choi_hoan_tien: 'Từ chối hoàn tiền',
    duyet_giay_to_bhyt: 'Duyệt giấy tờ BHYT',
    reset_face: 'Đặt lại khuôn mặt',
    force_logout: 'Buộc đăng xuất',
    buoc_dang_xuat_tu_xa: 'Buộc đăng xuất từ xa',
    login: 'Đăng nhập',
    logout: 'Đăng xuất',
    create: 'Tạo mới',
    update: 'Cập nhật',
    delete: 'Xóa dữ liệu',
    pay: 'Thu tiền hóa đơn',
    dispense: 'Phát thuốc FEFO',
  };
  const tblMap = {
    hospital_settings: 'Cấu hình bệnh viện',
    cham_cong_nhan_vien: 'Chấm công nhân sự',
    taikhoan: 'Tài khoản',
    hoadon: 'Hóa đơn',
    thanhtoan: 'Thanh toán',
    lichkham: 'Lịch khám',
    goi_kham: 'Gói khám',
    banner: 'Banner',
    yeu_cau_hoan_tien: 'Hoàn tiền',
    ho_so_giay_to_bhyt: 'Giấy tờ BHYT',
    sinh_hieu: 'Sinh hiệu',
    y_lenh: 'Y lệnh nội trú',
  };
  box.innerHTML = !Array.isArray(l) || l.length === 0
    ? '<p class="text-slate-500 py-4 text-center rounded-xl border border-dashed">Không có nhật ký kiểm toán khớp bộ lọc.</p>'
    : l.map(a => `<div class="p-2.5 rounded-xl bg-slate-50 border flex flex-wrap justify-between gap-2 text-xs">
        <div><strong class="text-[#0F4C81]">${escHtml(actMap[a.hanh_dong] || a.hanh_dong)}</strong> • <span>${escHtml(tblMap[a.bang_du_lieu] || a.bang_du_lieu || '-')} #${a.ban_ghi_id ?? '-'}</span> • <span class="text-slate-600">${escHtml(a.email || a.sdt || a.vai_tro || 'Hệ thống')}</span>${a.ip_address ? ` <span class="text-slate-400">(${escHtml(a.ip_address)})</span>` : ''}</div>
        <span class="text-slate-400">${escHtml(String(a.created_at || '').slice(0, 19))}</span>
      </div>`).join('');
}

async function loadAuditLogs() {
  const q = document.getElementById('audit_q')?.value?.trim() || '';
  const from = document.getElementById('audit_from')?.value || '';
  const to = document.getElementById('audit_to')?.value || '';
  const qs = new URLSearchParams();
  if (q) qs.set('q', q);
  if (from) qs.set('tu_ngay', from);
  if (to) qs.set('den_ngay', to);
  qs.set('limit', '80');
  const res = await api('/admin/audit-logs?' + qs.toString());
  renderAuditLogsList(res?.data || []);
}

async function deleteAdminBanner(id) {
  if (!confirm('Xác nhận xóa banner này?')) return;
  const r = await api(`/admin/banners/${id}`, 'DELETE');
  toast(r.message, r.success);
  if (r.success) loadAdminBanners();
}

setInterval(() => {
  if (document.hidden || window._isLoggingOut || !localStorage.getItem('medicore_token')) return;
  if (window.isPortalModalOpen?.() || ['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) return;
  if (!document.getElementById('tab-schedule')?.classList.contains('hidden')) loadWeeklyBoard();
  if (!document.getElementById('tab-clinical')?.classList.contains('hidden')) loadAllAppointments();
}, 20000);
</script>
@endsection
