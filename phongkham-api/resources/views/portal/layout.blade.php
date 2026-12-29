<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Bệnh viện MediCore')</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex text-slate-800 overflow-x-hidden">
  <!-- Mobile/Tablet Sidebar Backdrop -->
  <div id="sidebarBackdrop" onclick="togglePortalSidebar(false)" class="hidden fixed inset-0 bg-slate-900/50 z-40 lg:hidden"></div>
  <!-- Global Loading Overlay -->
  <div id="globalLoadingOverlay" class="hidden fixed inset-0 bg-slate-900/30 backdrop-blur-[1px] z-[9998] flex items-center justify-center">
    <div class="bg-white rounded-2xl px-5 py-4 shadow-xl border border-slate-200 flex items-center gap-3">
      <div class="w-5 h-5 border-2 border-[#0F4C81] border-t-transparent rounded-full animate-spin"></div>
      <span class="text-xs font-bold text-slate-700" id="globalLoadingText">Đang xử lý...</span>
    </div>
  </div>
  <!-- Floating Toast Notification (High Contrast Top-Center) -->
  <div id="toastMsg" class="hidden fixed bottom-5 right-5 z-[10000] min-w-[260px] max-w-[92vw] sm:max-w-lg px-5 py-3 rounded-2xl text-sm font-bold shadow-2xl border flex items-center gap-2.5"></div>
  <!-- Sidebar (Responsive Drawer on < lg, Sticky on lg+) -->
  <aside id="portalSidebar" class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 h-screen bg-white border-r border-slate-200 flex flex-col shrink-0 transition-transform duration-200 ease-out shadow-xl lg:shadow-none">
    <div class="bg-gradient-to-br from-[#0F4C81] to-[#0D9488] text-white p-4 sm:p-5">
      <div class="flex items-center justify-between gap-2">
        <div class="font-extrabold text-sm sm:text-base tracking-wide whitespace-nowrap">Bệnh viện MediCore</div>
        <button type="button" onclick="togglePortalSidebar(false)" class="lg:hidden px-2 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-bold">✕</button>
      </div>
      <div class="mt-3 flex items-center gap-3">
        <img id="sidebarAvatar" src="/uploads/avatars/avatar_1.svg" alt="Avatar" class="w-11 h-11 rounded-full object-cover border-2 border-white/60 bg-white shrink-0">
        <div class="min-w-0">
          <div class="inline-block px-2 py-0.5 rounded-full bg-white/20 text-[11px] font-semibold" id="roleBadge">@yield('role_label')</div>
          <div class="text-xs font-semibold text-white mt-0.5 truncate" id="sidebarName">...</div>
          <div class="text-[11px] text-white/80 truncate" id="userEmail">...</div>
        </div>
      </div>
    </div>
    <nav id="portalNav" class="flex-1 p-3 space-y-1 overflow-y-auto text-sm">
      <a href="/portal/admin" data-role="admin" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Quản trị (Admin)</a>
      <a href="/portal/le-tan" data-role="checkin,nhanvien,receptionist" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Lễ tân &amp; Tiếp nhận</a>
      <a href="/portal/bac-si" data-role="bacsi" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Bác sĩ Khám bệnh</a>
      <a href="/portal/y-ta" data-role="yta" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Y tá & Điều dưỡng</a>
      <a href="/portal/duoc-si" data-role="duocsi" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Dược sĩ (Kho FEFO)</a>
      <a href="/portal/ktv-xn" data-role="ktv_xn" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">KTV Xét nghiệm</a>
      <a href="/portal/ktv-cdha" data-role="ktv_cdha" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">KTV CĐHA</a>
      <a href="/portal/thu-ngan" data-role="thungan" class="nav-link block px-3 py-2 rounded-xl hover:bg-slate-100 font-medium">Thu ngân & BHYT</a>
      <div id="roleSidebarMenu" class="hidden pt-2 mt-2 border-t border-slate-100 space-y-1">
        <div class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Chức năng chính</div>
        <div id="roleSidebarItems" class="space-y-1"></div>
      </div>
    </nav>
    <div class="p-3 border-t border-slate-200">
      <button onclick="logout()" class="w-full py-2 px-3 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-sm font-semibold">
        Đăng xuất
      </button>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="flex-1 flex flex-col min-w-0 w-full">
    <header class="sticky top-0 z-30 min-h-[56px] bg-white border-b border-slate-200 px-3 sm:px-5 py-2 flex flex-wrap items-center justify-between gap-2 shadow-xs">
      <div class="flex items-center gap-2 min-w-0">
        <button type="button" id="btnToggleSidebar" onclick="togglePortalSidebar()" aria-label="Mở menu" class="lg:hidden p-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="font-bold text-slate-800 text-sm md:text-base truncate">@yield('page_title', 'Trang làm việc')</h1>
      </div>
      <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
        <button id="btnNotifBell" onclick="openNotifDrawer()" title="Thông báo của tôi" class="relative px-2 sm:px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 text-xs font-bold flex items-center gap-1.5 whitespace-nowrap">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
          <span class="hidden sm:inline">Thông báo</span>
          <span id="notifBadge" class="hidden -top-1.5 -right-1.5 absolute min-w-[20px] h-5 px-1 rounded-full bg-red-600 text-white text-[11px] font-extrabold flex items-center justify-center shadow">0</span>
        </button>
        <button id="btnMyHrModal" onclick="openMyHrModal()" title="Lịch sử Công & Bảng lương" class="px-2 sm:px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-xs font-semibold whitespace-nowrap"><span class="hidden xl:inline">Lịch sử Công &amp; Bảng lương</span><span class="xl:hidden">Công &amp; Lương</span></button>
        <button onclick="openProfileModal()" title="Hồ sơ cá nhân" class="flex items-center gap-1.5 px-2 sm:px-2.5 py-1.5 rounded-lg bg-sky-50 text-[#0F4C81] hover:bg-sky-100 border border-sky-200 text-xs font-semibold whitespace-nowrap">
          <img id="headerAvatar" src="/uploads/avatars/avatar_1.svg" alt="Avatar" class="w-5 h-5 rounded-full object-cover bg-white shrink-0">
          <span class="hidden sm:inline">Hồ sơ</span>
        </button>
        <button onclick="document.getElementById('flowGuide').classList.toggle('hidden')" class="hidden md:inline-flex px-2.5 py-1.5 rounded-lg bg-teal-50 text-teal-700 hover:bg-teal-100 border border-teal-200 text-xs font-semibold whitespace-nowrap">Quy trình (7 bước)</button>
        <button onclick="window.location.reload()" title="Làm mới trang" class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold whitespace-nowrap">Làm mới</button>
        <button onclick="logout()" title="Đăng xuất tài khoản" class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-xs whitespace-nowrap">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
          <span class="hidden sm:inline">Đăng xuất</span>
        </button>
      </div>
    </header>
    <div id="flowGuide" class="hidden bg-gradient-to-r from-sky-50 to-teal-50 border-b border-slate-200 px-4 sm:px-6 py-3 text-xs text-slate-700">
      <div class="font-bold text-[#0F4C81] mb-1.5">Quy trình khám chữa bệnh chuẩn tại Bệnh viện MediCore:</div>
      <div class="flex flex-wrap items-center gap-1.5">
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">1. Lễ tân: Tiếp nhận / Điều phối STT</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">2. Y tá: Đo sinh hiệu</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">3. Bác sĩ: Khám & Chỉ định CLS</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">4. KTV XN/CĐHA: Trả kết quả</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">5. Bác sĩ: Kết luận & Ký (ICD-10)</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">6. Thu ngân: BHYT & Thu tiền</span>
        <span class="text-slate-400">→</span>
        <span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-medium">7. Dược sĩ: Phát thuốc FEFO</span>
      </div>
    </div>
    <main class="flex-1 p-3 sm:p-4 lg:p-5 overflow-y-auto min-w-0">
      @yield('content')
    </main>
  </div>

  <!-- Thông báo TO nổi bật khi có thông báo mới (Realtime cho mọi actor) -->
  <div id="bigNotifAlert" class="hidden fixed bottom-5 right-5 z-[9999] max-w-md w-[92vw] bg-white rounded-2xl shadow-2xl border-2 border-[#0F4C81] p-4 transition-all">
    <div class="flex items-start gap-3">
      <div id="bigNotifIconBox" class="w-12 h-12 rounded-2xl bg-[#0F4C81] text-white flex items-center justify-center shrink-0 animate-bounce">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
      </div>
      <div class="flex-1 min-w-0">
        <div class="text-[11px] uppercase tracking-wider font-extrabold text-[#0F4C81]" id="bigNotifTag">THÔNG BÁO MỚI</div>
        <div id="bigNotifTitle" class="text-base font-extrabold text-slate-900 mt-0.5 leading-snug"></div>
        <div id="bigNotifBody" class="text-sm text-slate-700 mt-1 leading-relaxed"></div>
        <div class="flex items-center gap-2 mt-3">
          <button onclick="dismissBigNotif(); openNotifDrawer();" class="px-3.5 py-1.5 rounded-xl bg-[#0F4C81] text-white text-xs font-bold hover:opacity-95">Xem tất cả thông báo</button>
          <button onclick="dismissBigNotif()" class="px-3 py-1.5 rounded-xl border border-slate-300 text-slate-600 text-xs font-semibold hover:bg-slate-50">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Danh sách Thông báo của tôi -->
  <div id="notifDrawerModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full max-h-[85vh] flex flex-col shadow-2xl overflow-hidden">
      <div class="px-5 py-4 border-b flex items-center justify-between gap-2 bg-slate-50">
        <div>
          <h3 class="font-extrabold text-base text-[#0F4C81]">Danh sách Thông báo của tôi</h3>
          <p class="text-xs text-slate-500">Cập nhật tự động mỗi 5 giây cho mọi vai trò.</p>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="markAllNotifsRead()" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Đọc tất cả</button>
          <button onclick="closeNotifDrawer()" class="px-3 py-1.5 rounded-lg border bg-white text-xs font-semibold">Đóng</button>
        </div>
      </div>
      <div id="notifListBox" class="p-4 space-y-2.5 overflow-y-auto flex-1 text-sm">
        <p class="text-slate-500 text-xs">Đang tải thông báo...</p>
      </div>
    </div>
  </div>

  <!-- Modal Hồ sơ cá nhân & Ảnh đại diện (chỉ chỉnh sửa khi Admin mở) -->
  <div id="profileModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 space-y-4 text-sm shadow-xl">
      <div class="flex items-center justify-between border-b pb-3">
        <h3 class="font-bold text-base text-slate-800">Hồ sơ cá nhân &amp; Ảnh đại diện</h3>
        <button onclick="document.getElementById('profileModal').classList.add('hidden')" class="px-3 py-1 rounded-lg border text-xs">Đóng</button>
      </div>
      <div id="prof_perm_banner" class="text-xs px-3 py-2 rounded-xl border"></div>
      <div class="flex items-center gap-4">
        <img id="prof_avatar_preview" src="/uploads/avatars/avatar_1.svg" alt="Avatar" class="w-20 h-20 rounded-full object-cover border-2 border-slate-200 bg-slate-50 shrink-0">
        <div class="flex-1 space-y-2 text-xs">
          <label class="block font-semibold text-slate-600">Tải ảnh đại diện mới (JPG/PNG/WEBP)</label>
          <input id="prof_avatar_file" type="file" accept="image/*" class="w-full text-xs">
          <input id="prof_avatar_url" placeholder="Hoặc dán URL ảnh..." class="w-full px-3 py-1.5 rounded-lg border">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3 text-xs">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Họ</label>
          <input id="prof_ho" class="prof-input w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Tên</label>
          <input id="prof_ten" class="prof-input w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Email</label>
          <input id="prof_email" class="prof-input w-full px-3 py-2 rounded-xl border">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Số điện thoại</label>
          <input id="prof_sdt" disabled class="w-full px-3 py-2 rounded-xl border bg-slate-100 text-slate-500">
        </div>
      </div>
      <div id="prof_doctor_fields" class="hidden grid grid-cols-2 gap-3 text-xs border-t pt-3">
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Chuyên khoa</label>
          <input id="prof_chuyenkhoa" disabled class="w-full px-3 py-2 rounded-xl border bg-slate-100 text-slate-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-600 mb-1">Bằng cấp</label>
          <input id="prof_bangcap" class="prof-input w-full px-3 py-2 rounded-xl border">
        </div>
        <div class="col-span-2">
          <label class="block font-semibold text-slate-600 mb-1">Kinh nghiệm</label>
          <input id="prof_kinhnghiem" class="prof-input w-full px-3 py-2 rounded-xl border">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2 border-t">
        <button onclick="document.getElementById('profileModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border text-xs font-semibold">Đóng</button>
        <button id="prof_save_btn" onclick="saveMyProfile()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white text-xs font-semibold">Lưu thông tin</button>
      </div>
    </div>
  </div>

<script>
const token = localStorage.getItem('medicore_token');
const user = JSON.parse(localStorage.getItem('medicore_user') || 'null');
if (!token || !user) {
  window.location.href = '/portal/login';
}

const currentRole = (user?.VaiTro || '').toLowerCase();
document.getElementById('userEmail').textContent = user?.email || user?.sdt || '';

function portalUrlByRole(r) {
  if (r === 'admin') return '/portal/admin';
  if (['checkin', 'nhanvien', 'receptionist'].includes(r)) return '/portal/le-tan';
  if (r === 'bacsi') return '/portal/bac-si';
  if (r === 'yta') return '/portal/y-ta';
  if (r === 'duocsi') return '/portal/duoc-si';
  if (r === 'ktv_xn') return '/portal/ktv-xn';
  if (r === 'ktv_cdha') return '/portal/ktv-cdha';
  if (r === 'thungan') return '/portal/thu-ngan';
  return '/portal/login';
}

// Highlight current link, filter sidebar by role, and guard direct URL access
const currentPath = window.location.pathname;
let isCurrentPathAllowed = false;
document.querySelectorAll('.nav-link').forEach(a => {
  const allowed = (a.dataset.role || '').split(',');
  const href = a.getAttribute('href');
  if (!allowed.includes(currentRole)) {
    a.classList.add('hidden');
  } else if (href === currentPath) {
    isCurrentPathAllowed = true;
  }
  if (href === currentPath) {
    a.classList.add('bg-[#0F4C81]', 'text-white');
    a.classList.remove('hover:bg-slate-100');
  }
});

if (!isCurrentPathAllowed && currentPath !== '/portal/app') {
  window.location.href = portalUrlByRole(currentRole);
}
const ROLE_SIDEBAR_MENUS = {
  '/portal/admin': [
    ['overview', 'Quản trị hệ thống'],
    ['staff', 'Quản trị nhân viên'],
    ['hr', 'Chấm công & Lương KPI'],
    ['finance', 'Tài chính, Hoàn tiền & Đánh giá'],
    ['marketing', 'Gói khám, Banner & GPS'],
  ],
  '/portal/bac-si': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-queue', 'Lịch khám hôm nay'],
    ['sec-exam', 'Khám, Kê đơn & Chỉ định CLS'],
    ['sec-patients', 'Tìm kiếm Bệnh nhân'],
    ['sec-book', 'Sổ khám bệnh'],
    ['sec-inpatient', 'Nội trú & Cấp cứu'],
    ['sec-tuvan', 'Tư vấn Bệnh nhân'],
    ['sec-attendance', 'Lịch sử Chấm công'],
    ['sec-kpi', 'KPI & Đánh giá'],
    ['sec-leave', 'Nghỉ phép & Đổi ca'],
    ['sec-dept-zone', 'Khu & Phòng bệnh Khoa'],
    ['sec-chief', 'Quản lý Khoa (Trưởng khoa)'],
  ],
  '/portal/le-tan': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-lt-checkin', 'Tiếp nhận & Điều phối STT'],
    ['sec-lt-walkin', 'Đặt lịch tại quầy'],
    ['sec-lt-admit', 'Nhập viện & Phân giường'],
    ['sec-lt-emergency', 'Tiếp nhận Cấp cứu'],
  ],
  '/portal/y-ta': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-yt-emergency', 'Cấp cứu (Sinh hiệu & Chăm sóc)'],
    ['sec-yt-wait', 'Danh sách chờ đo sinh hiệu'],
    ['sec-yt-vitals', 'Nhập sinh hiệu (BMI & Cảnh báo)'],
    ['sec-yt-orders', 'Y lệnh Nội trú'],
    ['sec-yt-inpatients', 'Theo dõi Nội trú & Chăm sóc'],
    ['sec-yt-bed', 'Vệ sinh giường bệnh'],
    ['sec-yt-duty', 'Lịch trực 24/7 Điều dưỡng'],
  ],
  '/portal/duoc-si': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-ds-dispense', 'Đơn thuốc Ngoại trú (FEFO)'],
    ['sec-ds-inpatient', 'Y lệnh thuốc Nội trú (FEFO)'],
    ['sec-ds-import', 'Nhập lô thuốc mới'],
    ['sec-ds-warn', 'Cảnh báo Tồn kho & Cận hạn'],
    ['sec-ds-batches', 'Quản lý Lô thuốc kho'],
    ['sec-ds-history', 'Quản lý Nhập - Xuất kho'],
  ],
  '/portal/ktv-xn': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-xn-pending', 'Phiếu XN chờ & Tiếp nhận mẫu'],
    ['sec-xn-input', 'Nhập kết quả XN'],
    ['sec-xn-history', 'Lịch sử XN & Critical Value'],
    ['sec-xn-schedule', 'Lịch làm việc của tôi'],
  ],
  '/portal/ktv-cdha': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-cd-pending', 'Phiếu CĐHA chờ chụp'],
    ['sec-cd-upload', 'Thực hiện & Upload phim CĐHA'],
    ['sec-cd-history', 'Lịch sử & Chờ BS đọc phim'],
    ['sec-cd-schedule', 'Lịch làm việc của tôi'],
  ],
  '/portal/thu-ngan': [
    ['sec-dashboard', 'Dashboard (Tổng quan)'],
    ['sec-tn-invoices', 'Hóa đơn chưa thu'],
    ['sec-tn-history', 'Lịch sử Hóa đơn & CSV'],
    ['sec-tn-refunds', 'Hoàn tiền & Chốt ca'],
    ['sec-tn-inpatient', 'Tạm ứng & Quyết toán Nội trú'],
    ['sec-tn-bhyt', 'Kiểm tra & Áp BHYT'],
    ['sec-tn-xml', 'Xuất XML Quyết toán'],
    ['sec-tn-payroll', 'Kế toán Lương & Chi trả'],
  ],
};

if (currentRole === 'admin') {
  document.getElementById('btnMyHrModal')?.classList.add('hidden');
}
const menuItems = ROLE_SIDEBAR_MENUS[currentPath];
if (menuItems) {
  const wrap = document.getElementById('roleSidebarMenu');
  const box = document.getElementById('roleSidebarItems');
  if (wrap && box) {
    box.innerHTML = menuItems.map(([id, label], idx) =>
      `<button type="button" data-sec="${id}" onclick="navRoleSection('${id}', this)" class="role-nav-btn w-full text-left block px-3 py-2 rounded-xl ${idx === 0 ? 'bg-sky-50 text-[#0F4C81] font-semibold' : 'hover:bg-slate-100 text-slate-700 font-medium'}">${label}</button>`
    ).join('');
    wrap.classList.remove('hidden');
  }
}

function togglePortalSidebar(force) {
  const sb = document.getElementById('portalSidebar');
  const bd = document.getElementById('sidebarBackdrop');
  if (!sb) return;
  const isOpen = !sb.classList.contains('-translate-x-full');
  const next = typeof force === 'boolean' ? force : !isOpen;
  sb.classList.toggle('-translate-x-full', !next);
  if (bd) bd.classList.toggle('hidden', !next);
}

function navRoleSection(id, btn) {
  togglePortalSidebar(false);
  if (!btn) {
    btn = document.querySelector(`.role-nav-btn[data-sec="${id}"]`);
  }
  document.querySelectorAll('.role-nav-btn').forEach(b => {
    b.classList.remove('bg-sky-50', 'text-[#0F4C81]', 'font-semibold');
    b.classList.add('hover:bg-slate-100', 'text-slate-700', 'font-medium');
  });
  if (btn) {
    btn.classList.add('bg-sky-50', 'text-[#0F4C81]', 'font-semibold');
    btn.classList.remove('hover:bg-slate-100', 'text-slate-700', 'font-medium');
  }
  if (typeof switchAdminTab === 'function') {
    switchAdminTab(id);
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }
  const panels = document.querySelectorAll('.role-panel');
  if (panels.length > 0) {
    panels.forEach(p => p.classList.toggle('hidden', p.id !== id));
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } else {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  if (typeof window.onRoleSectionActivated === 'function') {
    window.onRoleSectionActivated(id);
  }
}

function escHtml(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
window.escHtml = escHtml;
function safeUrl(u) {
  const s = String(u ?? '').trim();
  if (!s) return '#';
  return /^(https?:\/\/|\/)/i.test(s) ? escHtml(s) : '#';
}
window.safeUrl = safeUrl;

let _toastTimer = null;
function toast(msg, ok = true) {
  if (!msg) return;
  const el = document.getElementById('toastMsg');
  const icon = ok ? '✓' : '⚠';
  el.innerHTML = `<span class="text-base leading-none">${icon}</span><span class="flex-1">${escHtml(msg)}</span><button type="button" onclick="this.parentElement.classList.add('hidden')" class="opacity-80 hover:opacity-100 text-xs ml-2">✕</button>`;
  el.className = `fixed bottom-5 right-5 z-[10000] min-w-[280px] max-w-[92vw] sm:max-w-lg px-5 py-3 rounded-2xl text-sm font-bold shadow-2xl border flex items-center gap-2.5 ${ok ? 'bg-emerald-600 text-white border-emerald-700' : 'bg-rose-600 text-white border-rose-700'}`;
  el.classList.remove('hidden');
  if (_toastTimer) clearTimeout(_toastTimer);
  _toastTimer = setTimeout(() => el.classList.add('hidden'), 4500);
}

let _loadingCount = 0;
function showGlobalLoading(text = 'Đang xử lý...') {
  _loadingCount++;
  const el = document.getElementById('globalLoadingOverlay');
  const txt = document.getElementById('globalLoadingText');
  if (txt) txt.textContent = text;
  el?.classList.remove('hidden');
}
function hideGlobalLoading() {
  _loadingCount = Math.max(0, _loadingCount - 1);
  if (_loadingCount === 0) {
    document.getElementById('globalLoadingOverlay')?.classList.add('hidden');
  }
}

window._isLoggingOut = false;
let _refreshTokenPromise = null;
async function refreshAccessTokenOnce() {
  if (window._isLoggingOut) return null;
  if (_refreshTokenPromise) return _refreshTokenPromise;
  const rt = localStorage.getItem('medicore_refresh_token');
  if (!rt) return null;
  _refreshTokenPromise = (async () => {
    try {
      const r2 = await fetch('/refresh-token', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ refresh_token: rt })
      });
      const d2 = await r2.json().catch(() => null);
      if (r2.ok && d2?.success && d2?.data?.token) {
        localStorage.setItem('medicore_token', d2.data.token);
        if (d2.data.refresh_token) localStorage.setItem('medicore_refresh_token', d2.data.refresh_token);
        return d2.data.token;
      }
      return null;
    } catch (_) {
      return null;
    } finally {
      _refreshTokenPromise = null;
    }
  })();
  return _refreshTokenPromise;
}

async function api(path, method = 'GET', body = null, raw = false) {
  if (window._isLoggingOut) return null;
  const currentToken = localStorage.getItem('medicore_token');
  if (!currentToken) return null;
  const isMutation = method.toUpperCase() !== 'GET';
  if (isMutation) showGlobalLoading();
  try {
    const opts = {
      method,
      headers: {
        'Accept': raw ? 'application/xml' : 'application/json',
        'Authorization': 'Bearer ' + currentToken
      }
    };
    if (body) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    let res = await fetch(path, opts);
    if (res.status === 401) {
      const newToken = await refreshAccessTokenOnce();
      if (newToken) {
        opts.headers['Authorization'] = 'Bearer ' + newToken;
        res = await fetch(path, opts);
      } else {
        localStorage.clear();
        window.location.href = '/portal/login';
        return null;
      }
    }
    const text = await res.text();
    if (raw) return text;
    try {
      const parsed = JSON.parse(text);
      if (parsed && typeof parsed === 'object' && !Array.isArray(parsed) && !res.ok && parsed.success === undefined) {
        parsed.success = false;
      }
      return parsed;
    } catch (_) {
      return { success: false, message: 'HTTP ' + res.status };
    }
  } catch (_) {
    if (isMutation) toast('Lỗi kết nối máy chủ', false);
    return { success: false, message: 'Lỗi kết nối máy chủ' };
  } finally {
    if (isMutation) hideGlobalLoading();
  }
}

async function apiUpload(path, formData) {
  if (window._isLoggingOut) return null;
  const currentToken = localStorage.getItem('medicore_token');
  if (!currentToken) return null;
  showGlobalLoading('Đang tải lên...');
  try {
    const res = await fetch(path, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer ' + currentToken
      },
      body: formData
    });
    const text = await res.text();
    try { return JSON.parse(text); } catch (_) { return { success: false, message: 'HTTP ' + res.status }; }
  } catch (_) {
    toast('Lỗi kết nối khi tải tệp', false);
    return { success: false, message: 'Lỗi kết nối' };
  } finally {
    hideGlobalLoading();
  }
}

window._myProfile = null;
async function loadMyProfile() {
  try {
    const r = await api('/portal/me');
    if (r?.success && r.data) {
      window._myProfile = r.data;
      const av = r.data.avatar || `/uploads/avatars/avatar_${r.data.MaTaiKhoan}.svg`;
      document.getElementById('sidebarAvatar').src = av;
      document.getElementById('headerAvatar').src = av;
      const roleLabels = { admin: 'Quản trị viên', bacsi: 'Bác sĩ', yta: 'Y tá / Điều dưỡng', checkin: 'Lễ tân', letan: 'Lễ tân', duocsi: 'Dược sĩ', ktv_xn: 'KTV Xét nghiệm', ktv_cdha: 'KTV CĐHA', thungan: 'Thu ngân' };
      const fullName = `${r.data.ho || ''} ${r.data.ten || ''}`.trim() || r.data.ho_ten || roleLabels[(r.data.VaiTro || '').toLowerCase()] || r.data.sdt || 'Nhân viên';
      document.getElementById('sidebarName').textContent = fullName;
      document.getElementById('userEmail').textContent = r.data.email || r.data.sdt || '';
    }
  } catch (_) {}
}

function openProfileModal() {
  const p = window._myProfile || {};
  const canEdit = (p.VaiTro || '').toLowerCase() === 'admin' || !!p.cho_phep_chinh_sua;
  const av = p.avatar || `/uploads/avatars/avatar_${p.MaTaiKhoan || 1}.svg`;
  document.getElementById('prof_avatar_preview').src = av;
  document.getElementById('prof_avatar_url').value = p.avatar || '';
  document.getElementById('prof_avatar_file').value = '';
  document.getElementById('prof_ho').value = p.ho || '';
  document.getElementById('prof_ten').value = p.ten || '';
  document.getElementById('prof_email').value = p.email || '';
  document.getElementById('prof_sdt').value = p.sdt || '';

  const isDoc = (p.VaiTro || '').toLowerCase() === 'bacsi';
  document.getElementById('prof_doctor_fields').classList.toggle('hidden', !isDoc);
  if (isDoc) {
    document.getElementById('prof_chuyenkhoa').value = p.ChuyenKhoa || '';
    document.getElementById('prof_bangcap').value = p.BangCap || '';
    document.getElementById('prof_kinhnghiem').value = p.KinhNghiem || '';
  }

  const banner = document.getElementById('prof_perm_banner');
  const saveBtn = document.getElementById('prof_save_btn');
  saveBtn.classList.remove('hidden');
  if (canEdit) {
    banner.className = 'text-xs px-3 py-2 rounded-xl border bg-emerald-50 border-emerald-200 text-emerald-800';
    banner.textContent = 'Quyền chỉnh sửa đang MỞ — bạn có thể cập nhật thông tin và ảnh đại diện.';
  } else {
    banner.className = 'text-xs px-3 py-2 rounded-xl border bg-sky-50 border-sky-200 text-sky-800';
    banner.textContent = 'Bạn luôn có thể đổi ảnh đại diện. Các trường định danh đang khóa (chỉ Admin mới mở quyền sửa).';
  }

  document.querySelectorAll('.prof-input').forEach(el => {
    el.disabled = !canEdit;
    el.classList.toggle('bg-slate-100', !canEdit);
  });
  document.getElementById('prof_avatar_file').disabled = false;
  document.getElementById('prof_avatar_url').disabled = false;

  document.getElementById('profileModal').classList.remove('hidden');
}

document.getElementById('prof_avatar_file')?.addEventListener('change', function (e) {
  const f = e.target.files?.[0];
  if (f) {
    document.getElementById('prof_avatar_preview').src = URL.createObjectURL(f);
  }
});

async function saveMyProfile() {
  const p = window._myProfile || {};
  const canEdit = (p.VaiTro || '').toLowerCase() === 'admin' || !!p.cho_phep_chinh_sua;
  const fd = new FormData();
  const fileEl = document.getElementById('prof_avatar_file');
  const avatarUrlVal = document.getElementById('prof_avatar_url').value.trim();

  if (fileEl.files && fileEl.files[0]) {
    fd.append('avatar_file', fileEl.files[0]);
  } else if (avatarUrlVal) {
    fd.append('avatar', avatarUrlVal);
  } else if (!canEdit) {
    toast('Vui lòng chọn ảnh đại diện mới để tải lên', false);
    return;
  }

  if (canEdit) {
    fd.append('ho', document.getElementById('prof_ho').value.trim());
    fd.append('ten', document.getElementById('prof_ten').value.trim());
    fd.append('email', document.getElementById('prof_email').value.trim());
    if ((p.VaiTro || '').toLowerCase() === 'bacsi') {
      fd.append('BangCap', document.getElementById('prof_bangcap').value.trim());
      fd.append('KinhNghiem', document.getElementById('prof_kinhnghiem').value.trim());
    }
  }
  const r = await apiUpload('/portal/me/update', fd);
  toast(r.success ? 'Đã cập nhật thông tin cá nhân' : (r.message || 'Cập nhật thất bại'), !!r.success);
  if (r.success) {
    await loadMyProfile();
    document.getElementById('profileModal').classList.add('hidden');
  }
}

loadMyProfile();
</script>

<!-- Modal Xem Lịch Sử Chấm Công & Phiếu Lương Cá Nhân (Dùng chung cho toàn bộ 7 vai trò nhân viên — Chỉ xem & đối chiếu) -->
<div id="myHrModal" class="hidden fixed inset-0 bg-slate-900/55 z-50 flex items-center justify-center p-2.5 sm:p-4">
  <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200 text-xs">
    <!-- Header Banner -->
    <div class="px-4 sm:px-5 py-3.5 bg-gradient-to-r from-[#0F4C81] via-[#0D9488] to-emerald-700 text-white flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="text-[10px] uppercase tracking-wider font-extrabold text-white/80">Hồ sơ Nhân sự Cá nhân • Đồng bộ Maker–Checker</div>
        <h3 class="font-extrabold text-base mt-0.5">Lịch sử Chấm công GPS &amp; Bảng lương Cá nhân</h3>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" onclick="loadMyHrData()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-bold">Làm mới</button>
        <button type="button" onclick="closeMyHrModal()" class="px-3 py-1.5 rounded-xl bg-white text-slate-800 hover:bg-slate-100 font-extrabold">Đóng ✕</button>
      </div>
    </div>

    <!-- Thanh chuyển 2 Tab + Lưu ý quy trình -->
    <div class="px-4 sm:px-5 pt-3 pb-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
      <div class="inline-flex rounded-xl bg-slate-200/80 p-1 gap-1">
        <button type="button" id="myHrTabBtn_pay" onclick="switchMyHrTab('pay')" class="px-3.5 py-1.5 rounded-lg bg-white text-[#0F4C81] font-extrabold shadow-xs">📋 Phiếu lương cá nhân (<span id="myHr_payCnt">0</span>)</button>
        <button type="button" id="myHrTabBtn_att" onclick="switchMyHrTab('att')" class="px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-bold">🕒 Lịch sử Chấm công (<span id="myHr_attCnt">0</span>)</button>
      </div>
      <div class="text-[11px] text-slate-600">📱 Chấm công quét khuôn mặt chỉ thực hiện bằng camera trên <strong>App điện thoại</strong> • Web chỉ xem &amp; đối chiếu</div>
    </div>

    <!-- Nội dung cuộn -->
    <div class="p-4 sm:p-5 overflow-y-auto flex-1 space-y-4">
      <!-- TAB 1: PHIẾU LƯƠNG CÁ NHÂN -->
      <div id="myHrPanel_pay" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
          <div class="p-3 rounded-xl border border-sky-200 bg-sky-50/50">
            <div class="text-[11px] text-[#0F4C81] font-semibold">Tổng số kỳ lương</div>
            <div id="myHr_kpiPayTotal" class="text-xl font-extrabold text-[#0F4C81] mt-0.5">0</div>
            <div class="text-[10px] text-slate-500">Đã chi trả: <strong id="myHr_kpiPayPaid" class="text-emerald-700">0</strong> kỳ</div>
          </div>
          <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/50">
            <div class="text-[11px] text-emerald-900 font-semibold">Thực nhận kỳ gần nhất</div>
            <div id="myHr_kpiPayLatestAmt" class="text-xl font-extrabold text-emerald-700 mt-0.5">0 đ</div>
            <div id="myHr_kpiPayLatestPeriod" class="text-[10px] text-slate-500">—</div>
          </div>
          <div class="p-3 rounded-xl border border-purple-200 bg-purple-50/50">
            <div class="text-[11px] text-purple-900 font-semibold">Trạng thái kỳ gần nhất</div>
            <div id="myHr_kpiPayLatestStatus" class="mt-1">—</div>
            <div class="text-[10px] text-slate-500 mt-0.5">HR tổng hợp → Kế toán duyệt &amp; chi trả</div>
          </div>
        </div>
        <div id="myHrPayBox" class="space-y-3">Đang tải phiếu lương...</div>
      </div>

      <!-- TAB 2: LỊCH SỬ CHẤM CÔNG GPS -->
      <div id="myHrPanel_att" class="hidden space-y-4">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <div class="p-2.5 rounded-xl border border-slate-200 bg-slate-50"><div class="text-[10px] text-slate-500 font-semibold">Tổng lượt chấm công</div><div id="myHr_attTot" class="text-lg font-extrabold text-[#0F4C81]">0</div></div>
          <div class="p-2.5 rounded-xl border border-emerald-200 bg-emerald-50/50"><div class="text-[10px] text-emerald-800 font-semibold">Đúng giờ</div><div id="myHr_attOnTime" class="text-lg font-extrabold text-emerald-700">0</div></div>
          <div class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/50"><div class="text-[10px] text-amber-800 font-semibold">Đi trễ / Về sớm</div><div id="myHr_attLate" class="text-lg font-extrabold text-amber-700">0</div></div>
          <div class="p-2.5 rounded-xl border border-teal-200 bg-teal-50/50"><div class="text-[10px] text-teal-800 font-semibold">Đã duyệt công</div><div id="myHr_attApproved" class="text-lg font-extrabold text-teal-700">0</div></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
          <div class="sm:col-span-3">
            <select id="myHr_attMonth" onchange="loadMyHrAttendance()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
              <option value="">Tất cả các tháng gần đây</option>
              <option value="1">Tháng 1</option><option value="2">Tháng 2</option><option value="3">Tháng 3</option>
              <option value="4">Tháng 4</option><option value="5">Tháng 5</option><option value="6">Tháng 6</option>
              <option value="7">Tháng 7</option><option value="8">Tháng 8</option><option value="9">Tháng 9</option>
              <option value="10">Tháng 10</option><option value="11">Tháng 11</option><option value="12">Tháng 12</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <select id="myHr_attYear" onchange="loadMyHrAttendance()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
              <option value="2025">2025</option>
              <option value="2026" selected>2026</option>
              <option value="2027">2027</option>
            </select>
          </div>
          <div class="sm:col-span-5">
            <select id="myHr_attFilter" onchange="renderMyHrAttendanceTable()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-medium">
              <option value="all">Tất cả trạng thái chấm công</option>
              <option value="dung_gio">Chỉ đúng giờ</option>
              <option value="di_tre">Đi trễ / Về sớm</option>
              <option value="da_duyet">✓ Đã duyệt công</option>
              <option value="cho_duyet">⏳ Chờ duyệt công</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <button type="button" onclick="document.getElementById('myHr_attMonth').value=''; document.getElementById('myHr_attFilter').value='all'; loadMyHrAttendance();" class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Xóa lọc</button>
          </div>
        </div>

        <div class="border border-slate-200 rounded-xl overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs min-w-[660px]">
              <thead>
                <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
                  <th class="p-2 text-left w-[125px]">Ngày &amp; Ca làm</th>
                  <th class="p-2 text-left w-[150px]">Giờ vào / Giờ ra</th>
                  <th class="p-2 text-left w-[135px]">GPS &amp; Xác thực</th>
                  <th class="p-2 text-left w-[105px]">Trạng thái giờ</th>
                  <th class="p-2 text-left w-[145px]">Duyệt công</th>
                </tr>
              </thead>
              <tbody id="myHrAttBox">
                <tr><td colspan="5" class="p-5 text-center text-slate-400">Đang tải lịch sử chấm công...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
window._myHrAttRows = [];
window._myHrPayRows = [];

function escMyHr(v) {
  return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function myHrPayStatusBadge(st) {
  if (st === 'da_chi_tra') return '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-[10px]">✅ Đã chi trả</span>';
  if (st === 'da_duyet') return '<span class="px-2 py-0.5 rounded-full bg-sky-100 text-[#0F4C81] font-extrabold text-[10px]">✓ Đã duyệt chi</span>';
  if (st === 'cho_ketoan_duyet') return '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-extrabold text-[10px]">⏳ Chờ Kế toán duyệt</span>';
  return '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-extrabold text-[10px]">📝 Nháp HR</span>';
}

function switchMyHrTab(tab) {
  const isPay = tab === 'pay';
  document.getElementById('myHrPanel_pay')?.classList.toggle('hidden', !isPay);
  document.getElementById('myHrPanel_att')?.classList.toggle('hidden', isPay);
  const bPay = document.getElementById('myHrTabBtn_pay');
  const bAtt = document.getElementById('myHrTabBtn_att');
  if (bPay && bAtt) {
    bPay.className = isPay ? 'px-3.5 py-1.5 rounded-lg bg-white text-[#0F4C81] font-extrabold shadow-xs' : 'px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-bold';
    bAtt.className = !isPay ? 'px-3.5 py-1.5 rounded-lg bg-white text-[#0F4C81] font-extrabold shadow-xs' : 'px-3.5 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-bold';
  }
}

function closeMyHrModal() {
  document.getElementById('myHrModal').classList.add('hidden');
}

async function openMyHrModal(defaultTab = 'pay') {
  document.getElementById('myHrModal').classList.remove('hidden');
  switchMyHrTab(defaultTab);
  await loadMyHrData();
}

async function loadMyHrData() {
  await Promise.all([loadMyHrPayslips(), loadMyHrAttendance()]);
}

async function loadMyHrPayslips() {
  const payRes = await api('/nhan-vien/phieu-luong');
  const pays = payRes?.data || [];
  window._myHrPayRows = pays;

  const setT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
  setT('myHr_payCnt', pays.length);
  setT('myHr_kpiPayTotal', pays.length);
  setT('myHr_kpiPayPaid', pays.filter(p => p.trang_thai === 'da_chi_tra').length);

  const latest = pays[0] || null;
  setT('myHr_kpiPayLatestAmt', latest ? Number(latest.tong_thu_nhap || 0).toLocaleString('vi-VN') + ' đ' : '0 đ');
  setT('myHr_kpiPayLatestPeriod', latest ? `Tháng ${latest.thang}/${latest.nam} • Công: ${latest.so_ngay_cong}` : 'Chưa có kỳ lương');
  const stEl = document.getElementById('myHr_kpiPayLatestStatus');
  if (stEl) stEl.innerHTML = latest ? myHrPayStatusBadge(latest.trang_thai) : '<span class="text-slate-400">—</span>';

  const box = document.getElementById('myHrPayBox');
  if (!box) return;
  if (!pays.length) {
    box.innerHTML = '<div class="p-6 text-center rounded-xl border border-dashed text-slate-400">Chưa có phiếu lương nào được HR tổng hợp cho tài khoản của bạn.</div>';
    return;
  }

  box.innerHTML = pays.map((p, idx) => {
    const trucTot = Number(p.so_ca_truc_thuong || 0) + Number(p.so_ca_truc_cuoi_tuan || 0) + Number(p.so_ca_truc_le || 0);
    return `
      <div class="rounded-2xl border ${p.trang_thai === 'da_chi_tra' ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-white'} p-4 space-y-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
          <div class="flex flex-wrap items-center gap-2">
            <strong class="text-sm text-[#0F4C81]">Phiếu lương Tháng ${p.thang}/${p.nam}</strong>
            ${myHrPayStatusBadge(p.trang_thai)}
          </div>
          <div class="flex items-center gap-2">
            <span class="text-base font-extrabold text-emerald-700">${Number(p.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</span>
            <button type="button" onclick="printMyOwnPayslip(${idx})" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-[#0F4C81] border border-sky-200 font-bold text-[11px]">🖨️ In Phiếu (A5)</button>
          </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
          <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-[10px] text-slate-500">Lương cơ bản</div>
            <div class="font-bold text-slate-800">${Number(p.luong_co_ban || 0).toLocaleString('vi-VN')} đ</div>
          </div>
          <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-[10px] text-slate-500">Tổng phụ cấp</div>
            <div class="font-bold text-slate-800">+ ${Number(p.tong_phu_cap || 0).toLocaleString('vi-VN')} đ</div>
          </div>
          <div class="p-2 rounded-xl bg-teal-50/60 border border-teal-100">
            <div class="text-[10px] text-teal-800">Thù lao KPI</div>
            <div class="font-bold text-teal-700">+ ${Number(p.thu_lao_kpi || 0).toLocaleString('vi-VN')} đ</div>
          </div>
          <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-[10px] text-slate-500">Công &amp; Trực 24/7</div>
            <div class="font-bold text-slate-800">${Number(p.so_ngay_cong || 0)} công • ${trucTot} trực</div>
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 text-[10.5px] text-slate-500">
          <span>Chi tiết trực: <strong>${Number(p.so_ca_truc_thuong || 0)}</strong> thường / <strong>${Number(p.so_ca_truc_cuoi_tuan || 0)}</strong> cuối tuần / <strong>${Number(p.so_ca_truc_le || 0)}</strong> lễ • Khám: <strong>${Number(p.so_ca_kham_hoan_thanh || 0)}</strong> ca • CLS: <strong>${Number(p.so_phieu_cls || 0)}</strong> phiếu</span>
          <span>${p.NguoiDuyet ? `Duyệt bởi: <strong>${escMyHr(p.NguoiDuyet)}</strong> (${escMyHr(String(p.ngay_duyet || '').slice(0, 16))})` : 'Chưa chốt duyệt chi'}</span>
        </div>
        ${p.ghi_chu ? `<div class="text-[11px] px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900"><strong>Ghi chú HR / Kế toán:</strong> ${escMyHr(p.ghi_chu)}</div>` : ''}
      </div>`;
  }).join('');
}

async function loadMyHrAttendance() {
  const m = document.getElementById('myHr_attMonth')?.value || '';
  const y = document.getElementById('myHr_attYear')?.value || '';
  const qs = m ? `?thang=${encodeURIComponent(m)}&nam=${encodeURIComponent(y)}` : '';
  const attRes = await api('/nhan-vien/cham-cong/hom-nay' + qs);
  const hist = attRes?.data?.history || [];
  const s = attRes?.data?.summary || {};
  window._myHrAttRows = hist;

  const setT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
  setT('myHr_attCnt', hist.length);
  setT('myHr_attTot', Number(s.total ?? hist.length));
  setT('myHr_attOnTime', Number(s.dung_gio || 0));
  setT('myHr_attLate', Number(s.di_tre || 0));
  setT('myHr_attApproved', Number(s.da_duyet || 0));

  renderMyHrAttendanceTable();
}

function renderMyHrAttendanceTable() {
  const tbody = document.getElementById('myHrAttBox');
  if (!tbody) return;
  const f = document.getElementById('myHr_attFilter')?.value || 'all';
  const rows = (window._myHrAttRows || []).filter(h => {
    if (f === 'dung_gio' && !['dung_gio', 'hoan_thanh'].includes(h.trang_thai)) return false;
    if (f === 'di_tre' && !['di_tre', 'di_muon', 've_som'].includes(h.trang_thai)) return false;
    if (f === 'da_duyet' && h.trang_thai_duyet !== 'da_duyet') return false;
    if (f === 'cho_duyet' && h.trang_thai_duyet !== 'cho_duyet') return false;
    return true;
  });

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-slate-400">Chưa có dữ liệu chấm công phù hợp bộ lọc.</td></tr>';
    return;
  }

  const caMap = { hanh_chinh: 'Hành chính', truc_dem: 'Trực đêm 24/7', truc_cuoi_tuan: 'Trực cuối tuần', truc_le: 'Trực lễ' };
  const stMap = {
    dung_gio: '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Đúng giờ</span>',
    hoan_thanh: '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Hoàn thành ca</span>',
    di_tre: '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">⚠️ Đi trễ</span>',
    di_muon: '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">⚠️ Đi muộn</span>',
    ve_som: '<span class="px-2 py-0.5 rounded bg-orange-100 text-orange-800 font-bold text-[10px]">⚠️ Về sớm</span>',
  };
  const duyetMap = {
    da_duyet: '<span class="px-2 py-0.5 rounded bg-teal-100 text-teal-800 font-bold text-[10px]">✓ Đã duyệt công</span>',
    tu_choi: '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">✕ Từ chối</span>',
    cho_duyet: '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">⏳ Chờ duyệt</span>',
  };

  tbody.innerHTML = rows.map(h => `
    <tr class="border-b last:border-0 hover:bg-slate-50/70">
      <td class="p-2">
        <div class="font-bold text-slate-900">${escMyHr(h.ngay)}</div>
        <div class="text-[10px] text-slate-500">${escMyHr(h.TenCa || caMap[h.loai_ca] || h.loai_ca || 'Hành chính')}</div>
      </td>
      <td class="p-2">
        <div>Vào: <strong class="text-[#0F4C81]">${escMyHr(String(h.gio_checkin || '—').slice(11, 16) || h.gio_checkin || '—')}</strong></div>
        <div>Ra: <strong class="text-slate-700">${escMyHr(String(h.gio_checkout || '').slice(11, 16) || (h.gio_checkout ? h.gio_checkout : 'Chưa ra ca'))}</strong></div>
      </td>
      <td class="p-2">
        <div class="text-[10.5px]">${h.trong_pham_vi ? '<span class="text-emerald-700 font-semibold">📍 Trong BV</span>' : '<span class="text-amber-700 font-semibold">⚠️ Ngoài phạm vi</span>'}${h.khoang_cach_m != null ? ` (${Math.round(Number(h.khoang_cach_m))}m)` : ''}</div>
        <div class="text-[10px] text-slate-500">${h.da_xac_thuc_khuon_mat ? '✓ Đã xác thực khuôn mặt' : 'Chấm công GPS'}${h.checkout_ngoai_vi_tri ? ' • <span class="text-amber-700 font-semibold">Ra ngoài VT</span>' : ''}</div>
      </td>
      <td class="p-2">${stMap[h.trang_thai] || `<span class="font-bold text-slate-700">${escMyHr(h.trang_thai)}</span>`}</td>
      <td class="p-2">
        <div>${duyetMap[h.trang_thai_duyet] || duyetMap.cho_duyet}</div>
        ${h.NguoiDuyetCong ? `<div class="text-[10px] text-slate-500 mt-0.5">Bởi: ${escMyHr(h.NguoiDuyetCong)}</div>` : ''}
      </td>
    </tr>`).join('');
}

function printMyOwnPayslip(idx) {
  const p = (window._myHrPayRows || [])[idx];
  if (!p) return;
  const w = window.open('', '_blank', 'width=760,height=720');
  if (!w) return toast('Trình duyệt đã chặn popup. Hãy cho phép popup để in', false);
  w.document.write(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phieu_Luong_T${p.thang}_${p.nam}</title>
  <style>@page{size:A5 landscape;margin:12mm}body{font-family:"Times New Roman",serif;font-size:13px;color:#0f172a;line-height:1.45}
  h2{text-align:center;color:#0F4C81;margin:4px 0 10px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #94a3b8;padding:6px 8px}.num{text-align:right;font-weight:700}</style></head><body>
  <h2>PHIẾU LƯƠNG CÁ NHÂN — THÁNG ${p.thang}/${p.nam}</h2>
  <div><strong>Họ tên:</strong> ${escMyHr(p.HoTen || '')} • <strong>Email:</strong> ${escMyHr(p.email || '')}${p.TenKhoa ? ' • <strong>Khoa:</strong> ' + escMyHr(p.TenKhoa) : ''}</div>
  <table style="margin-top:10px"><thead><tr><th>Khoản mục</th><th class="num">Chi tiết / Số tiền</th></tr></thead><tbody>
    <tr><td>Ngày công &amp; Trực 24/7</td><td class="num">${Number(p.so_ngay_cong || 0)} công • ${Number(p.so_ca_truc_thuong || 0)}T / ${Number(p.so_ca_truc_cuoi_tuan || 0)}CT / ${Number(p.so_ca_truc_le || 0)}L</td></tr>
    <tr><td>Lương cơ bản</td><td class="num">${Number(p.luong_co_ban || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr><td>Tổng phụ cấp</td><td class="num">+ ${Number(p.tong_phu_cap || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr><td>Thù lao KPI (${Number(p.so_ca_kham_hoan_thanh || 0)} khám, ${Number(p.so_phieu_cls || 0)} CLS)</td><td class="num">+ ${Number(p.thu_lao_kpi || 0).toLocaleString('vi-VN')} đ</td></tr>
    <tr style="background:#f8fafc"><td><strong>TỔNG THỰC NHẬN</strong></td><td class="num" style="color:#0F4C81;font-size:15px">${Number(p.tong_thu_nhap || 0).toLocaleString('vi-VN')} đ</td></tr>
  </tbody></table>
  <div style="margin-top:10px;font-size:12px"><strong>Trạng thái:</strong> ${escMyHr(p.trang_thai)} ${p.NguoiDuyet ? `• <strong>Duyệt bởi:</strong> ${escMyHr(p.NguoiDuyet)}` : ''}</div>
  <script>window.onload=function(){setTimeout(function(){window.print();},250);};<\/script></body></html>`);
  w.document.close();
}

async function logout() {
  window._isLoggingOut = true;
  const tok = localStorage.getItem('medicore_token');
  localStorage.clear();
  if (tok) {
    try {
      await fetch('/logout', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + tok }
      });
    } catch (_) {}
  }
  window.location.href = '/portal/login';
}

window._globalNotifs = [];
window._lastSeenNotifId = 0;
window._notifInitialized = false;
window._bigNotifTimer = null;

function playNotifBellSound() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(880, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(1174, ctx.currentTime + 0.14);
    gain.gain.setValueAtTime(0.14, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.45);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.46);
  } catch (_) {}
}

function showBigNotificationAlert(item) {
  const box = document.getElementById('bigNotifAlert');
  if (!box || !item) return;
  const urgent = !!(item.la_khan_cap === 1 || item.la_khan_cap === true);
  box.classList.toggle('border-red-600', urgent);
  box.classList.toggle('border-[#0F4C81]', !urgent);
  const iconBox = document.getElementById('bigNotifIconBox');
  if (iconBox) {
    iconBox.className = `w-12 h-12 rounded-2xl ${urgent ? 'bg-red-600' : 'bg-[#0F4C81]'} text-white flex items-center justify-center shrink-0 animate-bounce`;
  }
  const tag = document.getElementById('bigNotifTag');
  if (tag) {
    tag.textContent = urgent ? 'CẢNH BÁO KHẨN CẤP' : 'THÔNG BÁO MỚI';
    tag.className = `text-[11px] uppercase tracking-wider font-extrabold ${urgent ? 'text-red-600' : 'text-[#0F4C81]'}`;
  }
  document.getElementById('bigNotifTitle').textContent = item.tieu_de || 'Bạn có thông báo mới';
  document.getElementById('bigNotifBody').textContent = item.noi_dung || '';
  box.classList.remove('hidden');
  playNotifBellSound();
  if (window._bigNotifTimer) clearTimeout(window._bigNotifTimer);
  window._bigNotifTimer = setTimeout(dismissBigNotif, 9000);
}

function dismissBigNotif() {
  document.getElementById('bigNotifAlert')?.classList.add('hidden');
}

function openNotifDrawer() {
  document.getElementById('notifDrawerModal')?.classList.remove('hidden');
  renderNotifList();
  pollGlobalNotifications(true);
}

function closeNotifDrawer() {
  document.getElementById('notifDrawerModal')?.classList.add('hidden');
}

function renderNotifList() {
  const box = document.getElementById('notifListBox');
  if (!box) return;
  const list = window._globalNotifs || [];
  if (list.length === 0) {
    box.innerHTML = '<div class="text-center py-10 text-slate-400 text-sm">Bạn chưa có thông báo nào.</div>';
    return;
  }
  box.innerHTML = list.map(n => {
    const unread = n.trang_thai !== 'da_doc';
    const urgent = !!(n.la_khan_cap === 1 || n.la_khan_cap === true);
    return `
      <div class="p-3.5 rounded-xl border ${urgent ? 'bg-red-50 border-red-200' : (unread ? 'bg-sky-50/80 border-sky-200' : 'bg-white border-slate-200')} flex items-start justify-between gap-3">
        <div class="space-y-1 flex-1">
          <div class="flex items-center gap-2">
            ${unread ? '<span class="w-2.5 h-2.5 rounded-full bg-[#0F4C81] shrink-0"></span>' : ''}
            <strong class="text-slate-900">${n.tieu_de || 'Thông báo'}</strong>
          </div>
          <div class="text-xs text-slate-700 leading-relaxed">${n.noi_dung || ''}</div>
          <div class="text-[11px] text-slate-400">${n.created_at || ''}</div>
        </div>
        ${unread
          ? `<button onclick="markOneNotifRead(${n.id})" class="px-2.5 py-1 rounded-lg bg-white border border-sky-300 text-[#0F4C81] text-xs font-semibold hover:bg-sky-100 shrink-0">Đã đọc</button>`
          : '<span class="text-[11px] text-emerald-600 font-semibold shrink-0">Đã đọc</span>'}
      </div>`;
  }).join('');
}

async function markOneNotifRead(id) {
  const r = await api(`/thong-bao/${id}/da-doc`, 'POST');
  if (r?.success) pollGlobalNotifications(true);
}

async function markAllNotifsRead() {
  const r = await api('/thong-bao/da-doc-tat-ca', 'POST');
  toast(r?.message || 'Đã đánh dấu đọc tất cả', !!r?.success);
  if (r?.success) pollGlobalNotifications(true);
}

async function pollGlobalNotifications(forceRender = false) {
  if (window._isLoggingOut || !localStorage.getItem('medicore_token')) return;
  try {
    const drawerOpen = !document.getElementById('notifDrawerModal')?.classList.contains('hidden');
    const needFull = forceRender || drawerOpen;
    const r = await api(needFull ? '/thong-bao' : '/thong-bao?limit=5');
    if (!r?.success) return;
    const rows = r.data || [];
    if (needFull) {
      window._globalNotifs = rows;
    }
    const unreadCount = Number(r.unread_count ?? rows.filter(x => x.trang_thai !== 'da_doc').length);
    const badge = document.getElementById('notifBadge');
    if (badge) {
      if (unreadCount > 0) {
        badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
        badge.classList.remove('hidden');
      } else {
        badge.classList.add('hidden');
      }
    }

    const maxId = rows.length > 0 ? Math.max(...rows.map(x => Number(x.id || 0))) : 0;
    if (!window._notifInitialized) {
      window._lastSeenNotifId = maxId;
      window._notifInitialized = true;
    } else if (maxId > window._lastSeenNotifId) {
      const newest = rows.find(x => Number(x.id) > window._lastSeenNotifId && x.trang_thai !== 'da_doc');
      window._lastSeenNotifId = maxId;
      if (newest) showBigNotificationAlert(newest);
    }

    if (needFull) {
      renderNotifList();
    }
  } catch (_) {}
}

// ==================== LOA ĐỌC TIẾNG VIỆT CHUẨN (CHO MỌI PORTAL) ====================
window._mediCoreTtsAudio = null;
window.mediCoreStopSpeak = function() {
  try {
    if (window._mediCoreTtsAudio) {
      window._mediCoreTtsAudio.pause();
      window._mediCoreTtsAudio.currentTime = 0;
      window._mediCoreTtsAudio = null;
    }
  } catch (_) {}
  try {
    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
  } catch (_) {}
};

window.mediCoreSpeakVi = function(text, opts = {}) {
  const cleanText = String(text || '').replace(/\s+/g, ' ').trim();
  if (!cleanText) return;

  window.mediCoreStopSpeak();

  const fallbackViSpeech = () => {
    if (!('speechSynthesis' in window)) return;
    try {
      const voices = window.speechSynthesis.getVoices() || [];
      const viVoice = voices.find(v =>
        (v.lang || '').toLowerCase().startsWith('vi') ||
        (v.name || '').toLowerCase().includes('viet')
      );
      // Tuyệt đối không fallback sang giọng tiếng Anh khi máy chưa cài gói giọng vi-VN
      if (!viVoice) {
        if (typeof toast === 'function') {
          toast('Không phát được loa tiếng Việt (kiểm tra kết nối mạng hoặc âm lượng trình duyệt)', false);
        }
        return;
      }
      window.speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(cleanText);
      u.voice = viVoice;
      u.lang = viVoice.lang || 'vi-VN';
      u.rate = opts.rate || 0.95;
      window.speechSynthesis.speak(u);
    } catch (_) {}
  };

  try {
    const audio = new Audio(`/tts/vi?text=${encodeURIComponent(cleanText)}`);
    audio.preload = 'auto';
    audio.playbackRate = opts.rate || 1.0;
    window._mediCoreTtsAudio = audio;
    audio.onerror = () => {
      if (window._mediCoreTtsAudio === audio) window._mediCoreTtsAudio = null;
      fallbackViSpeech();
    };
    audio.onended = () => {
      if (window._mediCoreTtsAudio === audio) window._mediCoreTtsAudio = null;
    };
    const p = audio.play();
    if (p && typeof p.catch === 'function') {
      p.catch(() => {
        if (window._mediCoreTtsAudio === audio) window._mediCoreTtsAudio = null;
        fallbackViSpeech();
      });
    }
  } catch (_) {
    fallbackViSpeech();
  }
};

// ==================== LỊCH LÀM VIỆC / CA TRỰC DÙNG CHUNG (KTV & NHÂN SỰ) ====================
window.loadMyShiftSchedule = async function({ listElId, statsElId, dateInputId, badgeElId } = {}) {
  const listEl = document.getElementById(listElId);
  if (!listEl) return;
  const d = dateInputId ? (document.getElementById(dateInputId)?.value || '') : '';
  const r = await api('/noi-tru/lich-truc?mine=1' + (d ? '&ngay=' + encodeURIComponent(d) : ''));
  const rows = r?.data || [];
  const total = rows.length;
  const confirmed = rows.filter(x => x.da_xac_nhan == 1 || x.da_xac_nhan === true).length;
  const pending = total - confirmed;

  if (badgeElId) {
    const b = document.getElementById(badgeElId);
    if (b) b.textContent = String(pending);
  }
  if (statsElId) {
    const st = document.getElementById(statsElId);
    if (st) {
      st.innerHTML = `
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200"><div class="text-[11px] text-slate-500 font-semibold">Tổng ca được phân</div><div class="text-2xl font-extrabold text-[#0F4C81] mt-1">${total}</div></div>
        <div class="bg-white p-3.5 rounded-2xl border border-amber-200"><div class="text-[11px] text-amber-800 font-semibold">Chờ xác nhận</div><div class="text-2xl font-extrabold text-amber-600 mt-1">${pending}</div></div>
        <div class="bg-white p-3.5 rounded-2xl border border-emerald-200"><div class="text-[11px] text-emerald-800 font-semibold">Đã xác nhận nhận ca</div><div class="text-2xl font-extrabold text-emerald-700 mt-1">${confirmed}</div></div>`;
    }
  }

  if (rows.length === 0) {
    listEl.innerHTML = '<div class="p-6 text-center text-slate-400 rounded-xl border border-dashed">Chưa có ca làm việc nào được Admin phân công.</div>';
    return;
  }
  const typeMap = { thuong: 'Ngày thường', cuoi_tuan: 'Cuối tuần', ngay_le: 'Ngày lễ' };
  listEl.innerHTML = rows.map(row => {
    const ok = row.da_xac_nhan == 1 || row.da_xac_nhan === true;
    const gio = row.GioBatDau ? `${String(row.GioBatDau).slice(0,5)} - ${String(row.GioKetThuc || '').slice(0,5)}` : '';
    return `
      <div class="p-3.5 rounded-xl border ${ok ? 'bg-emerald-50/40 border-emerald-200' : 'bg-amber-50/40 border-amber-200'} flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5">
          <div class="font-bold text-slate-800">${row.ngay} • ${row.TenCa || ('Ca #' + row.MaCa)} ${gio ? `<span class="text-slate-500 font-normal">(${gio})</span>` : ''}</div>
          <div class="text-[11px] text-slate-600">Đơn vị: <strong>${row.TenKhoa || 'Khoa Cận lâm sàng / Toàn viện'}</strong> • Loại ca: <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200">${typeMap[row.loai_truc] || row.loai_truc}</span></div>
        </div>
        <div>
          ${ok
            ? `<span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-[11px]">✓ Đã xác nhận</span>`
            : `<button type="button" onclick="window.confirmMyShift(${row.id}, ${JSON.stringify({ listElId, statsElId, dateInputId, badgeElId }).replace(/"/g, '&quot;')})" class="px-3 py-1.5 rounded-lg bg-[#0F4C81] hover:bg-[#0c3c66] text-white font-bold text-[11px]">Xác nhận nhận ca</button>`}
        </div>
      </div>`;
  }).join('');
};

window.confirmMyShift = async function(id, opts) {
  const r = await api(`/noi-tru/lich-truc/${id}/xac-nhan`, 'POST');
  if (typeof toast === 'function') toast(r?.message || 'Đã xác nhận ca làm việc', !!r?.success);
  if (r?.success) window.loadMyShiftSchedule(opts || {});
};

// ==================== XEM ẢNH CHẤM CÔNG 3 BƯỚC (ADMIN & TRƯỞNG KHOA) ====================
(function initAttPhotoLightbox() {
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  const safeImg = (u) => {
    const s = String(u || '').trim();
    if (!s) return '';
    if (s.startsWith('/') || s.startsWith('http://') || s.startsWith('https://')) return s;
    return '';
  };
  const fmtTime = (t) => {
    if (!t) return '—';
    const str = String(t);
    return str.length >= 16 ? str.slice(11, 16) : str;
  };
  const fmtPct = (v) => {
    if (v === null || v === undefined || v === '') return '';
    const n = Number(v);
    if (!Number.isFinite(n)) return '';
    const pct = n <= 1.01 ? Math.round(n * 100) : Math.round(n);
    return `${pct}%`;
  };

  window.renderAttPhotoStrip = function(rec, idx, storeKey) {
    const refUrl = safeImg(rec?.anh_chuan_url);
    const inUrl = safeImg(rec?.anh_checkin);
    const outUrl = safeImg(rec?.anh_checkout);
    const keySafe = esc(storeKey || '');
    const slot = (url, label, borderCls, emptyText) => {
      if (url) {
        return `
          <button type="button" onclick="window.openAttPhotoModalByKey('${keySafe}', ${Number(idx)})" title="Xem phóng to: ${esc(label)}"
            class="group flex flex-col items-center gap-0.5 focus:outline-none">
            <div class="w-12 h-12 rounded-lg overflow-hidden border-2 ${borderCls} bg-slate-100 shadow-sm group-hover:scale-105 group-hover:ring-2 group-hover:ring-[#0F4C81]/30 transition">
              <img src="${esc(url)}" alt="${esc(label)}" loading="lazy" class="w-full h-full object-cover">
            </div>
            <span class="text-[9px] font-bold text-slate-600 leading-none">${esc(label)}</span>
          </button>`;
      }
      return `
        <button type="button" onclick="window.openAttPhotoModalByKey('${keySafe}', ${Number(idx)})" title="${esc(label)}: ${esc(emptyText)}"
          class="flex flex-col items-center gap-0.5 opacity-60 hover:opacity-90 transition focus:outline-none">
          <div class="w-12 h-12 rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-[9px] text-slate-400 text-center px-1 leading-tight">${esc(emptyText)}</div>
          <span class="text-[9px] font-semibold text-slate-400 leading-none">${esc(label)}</span>
        </button>`;
    };
    return `
      <div class="inline-flex items-center gap-1.5 shrink-0">
        ${slot(refUrl, 'Mặt gốc', 'border-sky-300', 'Chưa ĐK')}
        ${slot(inUrl, 'Vào ca', 'border-emerald-400', 'Chưa có')}
        ${slot(outUrl, 'Ra ca', 'border-indigo-400', 'Chưa ra')}
      </div>`;
  };

  window.openAttPhotoModalByKey = function(storeKey, idx) {
    const arr = window[storeKey];
    if (!Array.isArray(arr) || !arr[idx]) return;
    window.openAttPhotoModal(arr[idx]);
  };

  window.closeAttPhotoLightbox = function() {
    const lb = document.getElementById('attPhotoLightboxModal');
    if (lb) lb.classList.add('hidden');
  };

  window.openAttPhotoLightbox = function(url, title) {
    if (!url) return;
    let lb = document.getElementById('attPhotoLightboxModal');
    if (!lb) {
      lb = document.createElement('div');
      lb.id = 'attPhotoLightboxModal';
      lb.className = 'fixed inset-0 z-[10000] hidden flex items-center justify-center bg-slate-950/90 backdrop-blur-sm p-4';
      lb.addEventListener('click', (e) => {
        if (e.target === lb) window.closeAttPhotoLightbox();
      });
      document.body.appendChild(lb);
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !lb.classList.contains('hidden')) window.closeAttPhotoLightbox();
      });
    }
    lb.innerHTML = `
      <div class="relative max-w-4xl w-full flex flex-col items-center gap-3">
        <div class="w-full flex items-center justify-between gap-3 bg-slate-900/90 border border-white/15 rounded-2xl px-4 py-2.5 text-white">
          <div class="font-bold text-sm truncate">${esc(title || 'Ảnh chấm công')}</div>
          <div class="flex items-center gap-2 shrink-0">
            <a href="${esc(url)}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold">Mở tab mới ↗</a>
            <button type="button" onclick="window.closeAttPhotoLightbox()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs flex items-center gap-1 shadow">✕ Đóng</button>
          </div>
        </div>
        <img src="${esc(url)}" alt="${esc(title || 'Ảnh chấm công')}" class="max-h-[82vh] max-w-full rounded-2xl border border-white/20 shadow-2xl object-contain bg-black">
      </div>`;
    lb.classList.remove('hidden');
  };

  window.closeAttPhotoModal = function() {
    window.closeAttPhotoLightbox();
    const modal = document.getElementById('attPhotoCompareModal');
    if (modal) modal.classList.add('hidden');
  };

  window.openAttPhotoModal = function(rec) {
    if (!rec) return;
    let modal = document.getElementById('attPhotoCompareModal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'attPhotoCompareModal';
      modal.className = 'fixed inset-0 z-[9999] hidden flex items-center justify-center bg-slate-900/75 backdrop-blur-sm p-4';
      modal.addEventListener('click', (e) => {
        if (e.target === modal) window.closeAttPhotoModal();
      });
      document.body.appendChild(modal);
      document.addEventListener('keydown', (e) => {
        const lb = document.getElementById('attPhotoLightboxModal');
        if (lb && !lb.classList.contains('hidden')) return;
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) window.closeAttPhotoModal();
      });
    }

    const roleMap = {admin:'Admin',bacsi:'Bác sĩ',yta:'Y tá',checkin:'Lễ tân',thungan:'Thu ngân',duocsi:'Dược sĩ',ktv_xn:'KTV XN',ktv_cdha:'KTV CĐHA'};
    const name = rec.HoTen || rec.email || ('TK #' + (rec.MaTaiKhoan || ''));
    const roleLabel = roleMap[rec.VaiTro] || rec.VaiTro || '';
    const refUrl = safeImg(rec.anh_chuan_url);
    const inUrl = safeImg(rec.anh_checkin);
    const outUrl = safeImg(rec.anh_checkout);
    const simIn = fmtPct(rec.diem_tuong_dong_checkin);
    const simOut = fmtPct(rec.diem_tuong_dong_checkout);

    const card = (title, badgeCls, url, metaLines, emptyMsg) => `
      <div class="rounded-2xl border border-slate-200 bg-slate-50/70 overflow-hidden flex flex-col">
        <div class="px-3.5 py-2.5 bg-white border-b border-slate-200 flex items-center justify-between gap-2">
          <span class="px-2 py-0.5 rounded-md text-[11px] font-bold ${badgeCls}">${esc(title)}</span>
          ${url ? `<button type="button" onclick="window.openAttPhotoLightbox('${esc(url)}', '${esc(title)} — ${esc(name)}')" class="text-[11px] font-semibold text-[#0F4C81] hover:underline">Phóng to ⤢</button>` : ''}
        </div>
        <div class="p-3 flex-1 flex flex-col gap-2">
          ${url
            ? `<button type="button" onclick="window.openAttPhotoLightbox('${esc(url)}', '${esc(title)} — ${esc(name)}')" class="block w-full text-left rounded-xl overflow-hidden border border-slate-200 bg-slate-900/5 aspect-[3/4] max-h-72 cursor-zoom-in">
                 <img src="${esc(url)}" alt="${esc(title)}" class="w-full h-full object-cover hover:scale-[1.02] transition">
               </button>`
            : `<div class="rounded-xl border border-dashed border-slate-300 bg-white aspect-[3/4] max-h-72 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                 <div class="text-2xl mb-1 opacity-50">📷</div>
                 <div>${esc(emptyMsg)}</div>
               </div>`}
          <div class="text-[11px] text-slate-600 space-y-0.5">${metaLines}</div>
        </div>
      </div>`;

    const refMeta = `
      <div>Đăng ký: <strong>${esc(rec.anh_chuan_luc || 'Chưa có dữ liệu')}</strong></div>
      <div class="text-slate-400">Ảnh khuôn mặt chuẩn dùng để đối chiếu FaceID</div>`;
    const inMeta = `
      <div>Giờ vào: <strong>${esc(rec.gio_checkin || '—')}</strong>${simIn ? ` • <span class="text-emerald-700 font-bold">Khớp ${esc(simIn)}</span>` : ''}</div>
      <div>Vị trí: <strong>${rec.khoang_cach_m != null ? Math.round(Number(rec.khoang_cach_m)) + 'm' : '—'}</strong> ${Number(rec.trong_pham_vi ?? 1) === 0 ? '<span class="text-rose-600 font-semibold">(Ngoài phạm vi)</span>' : '<span class="text-emerald-600">(Trong phạm vi)</span>'}</div>`;
    const outMeta = `
      <div>Giờ ra: <strong>${esc(rec.gio_checkout || 'Chưa ra ca')}</strong>${simOut ? ` • <span class="text-indigo-700 font-bold">Khớp ${esc(simOut)}</span>` : ''}</div>
      ${Number(rec.checkout_ngoai_vi_tri ?? 0) === 1
        ? `<div class="text-amber-700">Ngoài vị trí (${Math.round(Number(rec.khoang_cach_checkout_m || 0))}m) • Lý do: <strong>${esc(rec.ly_do_ra_ngoai || '-')}</strong></div>`
        : `<div class="text-slate-400">${rec.gio_checkout ? 'Đã hoàn thành chấm công ra ca' : 'Nhân viên chưa thực hiện ra ca'}</div>`}`;

    modal.innerHTML = `
      <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3 sticky top-0 bg-white z-10">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="font-extrabold text-base text-slate-900">Ảnh chấm công — ${esc(name)}</h3>
              ${roleLabel ? `<span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#0F4C81] border border-sky-200 text-[11px] font-bold">${esc(roleLabel)}</span>` : ''}
            </div>
            <div class="text-xs text-slate-500 mt-0.5">
              Ngày <strong>${esc(rec.ngay || '—')}</strong> • Vào: <strong>${esc(fmtTime(rec.gio_checkin))}</strong> → Ra: <strong>${esc(rec.gio_checkout ? fmtTime(rec.gio_checkout) : 'Chưa ra')}</strong>${rec.email ? ' • ' + esc(rec.email) : ''}
            </div>
          </div>
          <button type="button" onclick="window.closeAttPhotoModal()" class="shrink-0 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm">✕ Đóng</button>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
          ${card('1. Ảnh mặt chuẩn (Lần đầu)', 'bg-sky-100 text-sky-800', refUrl, refMeta, 'Chưa đăng ký khuôn mặt chuẩn')}
          ${card('2. Ảnh chấm công vào ca', 'bg-emerald-100 text-emerald-800', inUrl, inMeta, 'Chưa có ảnh vào ca')}
          ${card('3. Ảnh chấm công ra ca', 'bg-indigo-100 text-indigo-800', outUrl, outMeta, 'Chưa có ảnh ra ca')}
        </div>
        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex justify-end">
          <button type="button" onclick="window.closeAttPhotoModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs">✕ Đóng cửa sổ</button>
        </div>
      </div>`;

    modal.classList.remove('hidden');
  };

  // ==================== SHARED MODAL: CHI TIẾT DÒNG TIỀN 1 LẦN KHÁM (ADMIN & THU NGÂN) ====================
  function ensureCashflowModal() {
    let m = document.getElementById('globalCashflowModal');
    if (m) return m;
    m = document.createElement('div');
    m.id = 'globalCashflowModal';
    m.className = 'hidden fixed inset-0 z-[95] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4';
    m.addEventListener('click', (e) => { if (e.target === m) window.closeCashflowModal(); });
    document.body.appendChild(m);
    return m;
  }
  window.closeCashflowModal = function() {
    document.getElementById('globalCashflowModal')?.classList.add('hidden');
  };
  window.openCashflowModal = async function(maHoaDon) {
    const modal = ensureCashflowModal();
    modal.innerHTML = '<div class="bg-white rounded-3xl p-8 text-sm font-semibold text-slate-600 shadow-2xl">Đang tải chi tiết dòng tiền Hóa đơn #' + Number(maHoaDon) + '...</div>';
    modal.classList.remove('hidden');
    const res = await api('/tai-chinh/hoa-don/' + Number(maHoaDon) + '/dong-tien').catch(() => null);
    if (!res || !res.success || !res.data) {
      modal.innerHTML = '<div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-3 text-center"><div class="font-bold text-rose-700">' + esc(res?.message || 'Không tải được chi tiết dòng tiền') + '</div><button onclick="window.closeCashflowModal()" class="px-4 py-2 rounded-xl bg-slate-100 font-semibold text-xs">Đóng</button></div>';
      return;
    }
    const { invoice: inv, items = [], by_category: cats = [], payments = [], refunds = [], cashflow: cf = {} } = res.data;
    const fvnd = (v) => Number(v || 0).toLocaleString('vi-VN') + ' đ';
    const pmMap = { tien_mat: 'Tiền mặt', chuyen_khoan: 'Chuyển khoản / VietQR', payos: 'PayOS VietQR', vnpay: 'VNPay', bhyt: 'BHYT', the: 'Thẻ ngân hàng' };
    window._lastCashflowData = res.data;

    modal.innerHTML = `
      <div class="bg-white rounded-3xl max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200 text-xs">
        <div class="sticky top-0 z-10 bg-gradient-to-r from-[#0F4C81] to-teal-700 text-white px-6 py-4 flex flex-wrap items-center justify-between gap-3">
          <div>
            <div class="text-[11px] uppercase tracking-wider text-white/80 font-semibold">Chi tiết Dòng tiền &amp; Hạng mục 1 lần khám</div>
            <h3 class="font-extrabold text-lg">Hóa đơn #${inv.MaHoaDon}${inv.MaLichKham ? ' • Lịch khám #' + inv.MaLichKham : ''}</h3>
            <div class="text-white/90 mt-0.5">BN: <strong>${esc(inv.TenBenhNhan || '-')}</strong> (${esc(inv.SdtBenhNhan || '-')})${inv.SoBHYT ? ' • BHYT: <strong>' + esc(inv.SoBHYT) + '</strong>' : ''}${inv.TenBacSi ? ' • BS. ' + esc(inv.TenBacSi) : ''}${inv.TenKhoa ? ' (' + esc(inv.TenKhoa) + ')' : ''}</div>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" onclick="window.printCashflowDetail()" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold">In bảng kê</button>
            <button type="button" onclick="window.closeCashflowModal()" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold flex items-center justify-center">✕</button>
          </div>
        </div>

        <div class="p-5 space-y-5">
          <!-- 1. Tóm tắt cân đối dòng tiền -->
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-[10px] text-slate-500 font-semibold">Tổng tiền gốc</div><div class="font-extrabold text-sm text-slate-900 mt-0.5">${fvnd(cf.tong_tien_goc)}</div></div>
            <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200"><div class="text-[10px] text-indigo-700 font-semibold">Quỹ BHYT chi trả</div><div class="font-extrabold text-sm text-indigo-800 mt-0.5">${Number(cf.bhyt_chi_tra || 0) > 0 ? '-' : ''}${fvnd(cf.bhyt_chi_tra)}</div></div>
            <div class="p-3 rounded-xl bg-sky-50 border border-sky-200"><div class="text-[10px] text-[#0F4C81] font-semibold">BN phải trả</div><div class="font-extrabold text-sm text-[#0F4C81] mt-0.5">${fvnd(cf.benh_nhan_phai_tra)}</div></div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-[10px] text-amber-800 font-semibold">Đã đặt cọc</div><div class="font-extrabold text-sm text-amber-900 mt-0.5">${fvnd(cf.da_dat_coc)}</div></div>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-[10px] text-emerald-700 font-semibold">Đã thanh toán</div><div class="font-extrabold text-sm text-emerald-800 mt-0.5">${fvnd(cf.da_thanh_toan)}</div></div>
            <div class="p-3 rounded-xl ${Number(cf.con_phai_thu || 0) > 0 ? 'bg-rose-50 border-rose-200' : 'bg-teal-50 border-teal-200'} border"><div class="text-[10px] ${Number(cf.con_phai_thu || 0) > 0 ? 'text-rose-700' : 'text-teal-700'} font-semibold">Còn phải thu</div><div class="font-extrabold text-sm ${Number(cf.con_phai_thu || 0) > 0 ? 'text-rose-800' : 'text-teal-800'} mt-0.5">${fvnd(cf.con_phai_thu)}</div></div>
          </div>

          <!-- 2. Phân loại theo từng loại tiền trong 1 lần khám -->
          ${cats.length ? `
          <div>
            <div class="font-bold text-slate-800 mb-2">Phân bổ theo từng loại chi phí trong lần khám</div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
              ${cats.map(c => `<div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                <div><div class="font-bold text-slate-800">${esc(c.ten_nhom)}</div><div class="text-[10px] text-slate-500">${c.so_muc} hạng mục${c.bhyt_du_dieu_kien > 0 ? ' • BHYT hỗ trợ: ' + fvnd(c.bhyt_du_dieu_kien) : ''}</div></div>
                <strong class="text-[#0F4C81] shrink-0">${fvnd(c.tong_tien)}</strong>
              </div>`).join('')}
            </div>
          </div>` : ''}

          <!-- 3. Bảng chi tiết từng dịch vụ / giá khám / thuốc -->
          <div>
            <div class="font-bold text-slate-800 mb-2">Bảng kê chi tiết Dịch vụ, Giá khám &amp; Thuốc (${items.length} mục)</div>
            ${items.length === 0 ? '<p class="text-slate-500 p-3 rounded-xl border border-dashed text-center">Hóa đơn này chưa có dòng chi tiết từng hạng mục.</p>' : `
            <div class="overflow-x-auto rounded-xl border border-slate-200">
              <table class="w-full text-left border-collapse">
                <thead><tr class="bg-slate-50 border-b text-slate-600">
                  <th class="p-2">#</th><th class="p-2">Hạng mục / Dịch vụ / Thuốc</th><th class="p-2">Nhóm tiền</th>
                  <th class="p-2 text-center">SL</th><th class="p-2 text-right">Đơn giá</th><th class="p-2 text-right">Thành tiền</th><th class="p-2 text-center">BHYT</th>
                </tr></thead>
                <tbody>${items.map((it, i) => `
                  <tr class="border-b hover:bg-slate-50">
                    <td class="p-2 text-slate-400">${i + 1}</td>
                    <td class="p-2 font-semibold text-slate-900">${esc(it.TenHienThi || '-')}${it.ma_dvkt ? ` <span class="text-[10px] text-slate-400">(${esc(it.ma_dvkt)})</span>` : ''}</td>
                    <td class="p-2"><span class="px-2 py-0.5 rounded bg-sky-50 text-[#0F4C81] font-semibold text-[10px]">${esc(it.ten_nhom)}</span></td>
                    <td class="p-2 text-center">${it.SoLuong ?? 1}</td>
                    <td class="p-2 text-right">${fvnd(it.DonGia)}</td>
                    <td class="p-2 text-right font-bold text-slate-900">${fvnd(it.ThanhTien)}</td>
                    <td class="p-2 text-center">${it.duoc_bhyt_chi_tra ? '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">Có BHYT</span>' : '<span class="text-slate-400 text-[10px]">Tự trả</span>'}</td>
                  </tr>`).join('')}</tbody>
              </table>
            </div>`}
          </div>

          <!-- 4. Lịch sử giao dịch thu tiền & hoàn tiền -->
          <div class="grid md:grid-cols-2 gap-4">
            <div>
              <div class="font-bold text-slate-800 mb-2">Lịch sử giao dịch thu tiền (${payments.length})</div>
              <div class="space-y-1.5">${payments.length === 0 ? '<p class="text-slate-400 p-2.5 rounded-xl border border-dashed">Chưa có giao dịch thu tiền.</p>' : payments.map(p => `
                <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200 flex items-center justify-between gap-2">
                  <div><div class="font-bold text-emerald-900">${esc(pmMap[p.PhuongThuc] || p.PhuongThuc || 'Tiền mặt')} • ${fvnd(p.SoTien)}</div><div class="text-[10px] text-slate-600">Thu ngân: ${esc(p.TenThuNgan || '-')} • ${esc(String(p.ThoiDiem || '').slice(0, 16))}</div></div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${['success','completed','paid'].includes(p.TrangThai) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${esc(({success:'Thành công',completed:'Thành công',paid:'Đã thanh toán',pending:'Chờ xử lý',failed:'Thất bại'}[p.TrangThai] || p.TrangThai))}</span>
                </div>`).join('')}</div>
            </div>
            <div>
              <div class="font-bold text-slate-800 mb-2">Yêu cầu hoàn tiền liên quan (${refunds.length})</div>
              <div class="space-y-1.5">${refunds.length === 0 ? '<p class="text-slate-400 p-2.5 rounded-xl border border-dashed">Không có giao dịch hoàn tiền.</p>' : refunds.map(r => `
                <div class="p-2.5 rounded-xl bg-rose-50/60 border border-rose-200 flex items-center justify-between gap-2">
                  <div><div class="font-bold text-rose-900">#${r.id} • ${fvnd(r.so_tien)}</div><div class="text-[10px] text-slate-600">${esc(r.ly_do || '-')}</div></div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border">${esc(({da_hoan:'Đã hoàn',completed:'Đã hoàn',cho_duyet:'Chờ duyệt',tu_choi:'Từ chối'}[r.trang_thai] || r.trang_thai))}</span>
                </div>`).join('')}</div>
            </div>
          </div>
        </div>
      </div>`;
  };
  window.printCashflowDetail = function() {
    const d = window._lastCashflowData;
    if (!d) return;
    const { invoice: inv, items = [], cashflow: cf = {} } = d;
    const fvnd = (v) => Number(v || 0).toLocaleString('vi-VN') + ' đ';
    const w = window.open('', '_blank', 'width=850,height=850');
    if (!w) return;
    w.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Dong_Tien_HD_${inv.MaHoaDon}</title><style>body{font-family:Arial,sans-serif;font-size:12px;padding:18px;color:#111}h2{text-align:center;color:#0F4C81;margin:0 0 4px}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{border:1px solid #cbd5e1;padding:6px 8px}th{background:#f1f5f9}.r{text-align:right}</style></head><body><h2>BẢNG KÊ CHI TIẾT DÒNG TIỀN LẦN KHÁM — HÓA ĐƠN #${inv.MaHoaDon}</h2><p style="text-align:center">BN: <b>${inv.TenBenhNhan || '-'}</b> (${inv.SdtBenhNhan || '-'}) • BS: ${inv.TenBacSi || '-'} • Khoa: ${inv.TenKhoa || '-'}</p><table><thead><tr><th>#</th><th>Dịch vụ / Giá khám / Thuốc</th><th>Nhóm</th><th>SL</th><th class="r">Đơn giá</th><th class="r">Thành tiền</th></tr></thead><tbody>${items.map((it,i)=>`<tr><td>${i+1}</td><td>${it.TenHienThi||'-'}</td><td>${it.ten_nhom}</td><td>${it.SoLuong??1}</td><td class="r">${fvnd(it.DonGia)}</td><td class="r"><b>${fvnd(it.ThanhTien)}</b></td></tr>`).join('')}</tbody></table><p style="margin-top:12px"><b>Tổng tiền gốc:</b> ${fvnd(cf.tong_tien_goc)} | <b>BHYT chi trả:</b> -${fvnd(cf.bhyt_chi_tra)} | <b>BN phải trả:</b> ${fvnd(cf.benh_nhan_phai_tra)} | <b>Đã cọc:</b> ${fvnd(cf.da_dat_coc)} | <b>Đã thanh toán:</b> ${fvnd(cf.da_thanh_toan)} | <b>Còn phải thu:</b> ${fvnd(cf.con_phai_thu)}</p><script>window.onload=function(){window.print();};<\/script></body></html>`);
    w.document.close();
  };
})();

window._debounceTimers = window._debounceTimers || {};
window.debounceCall = function(key, fn, delay = 280) {
  clearTimeout(window._debounceTimers[key]);
  window._debounceTimers[key] = setTimeout(() => { try { fn(); } catch (_) {} }, delay);
};
window.isPortalModalOpen = function() {
  return !!document.querySelector('.fixed.inset-0:not(.hidden)');
};

if (localStorage.getItem('medicore_token')) pollGlobalNotifications();
setInterval(() => {
  if (!document.hidden && !window._isLoggingOut && localStorage.getItem('medicore_token')) pollGlobalNotifications();
}, 15000);
</script>
@yield('scripts')
</body>
</html>
