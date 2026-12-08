<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bệnh viện MediCore - Web Portal</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex text-slate-800">
  <!-- Sidebar -->
  <aside class="w-64 bg-white border-r border-slate-200 flex flex-col shrink-0">
    <div class="bg-gradient-to-br from-[#0F4C81] to-[#0D9488] text-white p-5">
      <div class="font-extrabold text-lg tracking-wide">Bệnh viện MediCore</div>
      <div class="mt-2 inline-block px-2.5 py-0.5 rounded-full bg-white/20 text-xs font-semibold" id="roleBadge">...</div>
      <div class="text-xs text-white/80 mt-1 truncate" id="userEmail">...</div>
    </div>
    <nav id="sidebarNav" class="flex-1 p-3 space-y-1 overflow-y-auto"></nav>
    <div class="p-3 border-t border-slate-200">
      <button onclick="logout()" class="w-full py-2 px-3 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-sm font-semibold">
        Đăng xuất
      </button>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="flex-1 flex flex-col min-w-0">
    <header class="h-14 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <h1 id="pageTitle" class="font-bold text-slate-800">Trang làm việc</h1>
      </div>
      <div class="flex items-center gap-3">
        <span id="toastMsg" class="hidden text-xs px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-medium"></span>
        <button onclick="reloadActiveTab()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold">Làm mới</button>
      </div>
    </header>
    <main id="mainContent" class="flex-1 p-6 overflow-y-auto"></main>
  </div>

<script>
const token = localStorage.getItem('medicore_token');
const user = JSON.parse(localStorage.getItem('medicore_user') || 'null');
if (!token || !user) {
  window.location.href = '/portal/login';
}

const role = (user?.VaiTro || '').toLowerCase();
document.getElementById('roleBadge').textContent = user?.VaiTro || 'User';
document.getElementById('userEmail').textContent = user?.email || user?.sdt || '';

function toast(msg, ok = true) {
  const el = document.getElementById('toastMsg');
  el.textContent = msg;
  el.className = `text-xs px-3 py-1 rounded-full font-medium ${ok ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}`;
  el.classList.remove('hidden');
  setTimeout(() => el.classList.add('hidden'), 3500);
}

async function api(path, method = 'GET', body = null, raw = false) {
  const opts = {
    method,
    headers: {
      'Accept': raw ? 'application/xml' : 'application/json',
      'Authorization': 'Bearer ' + localStorage.getItem('medicore_token')
    }
  };
  if (body) {
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(body);
  }
  let res = await fetch(path, opts);
  if (res.status === 401 && localStorage.getItem('medicore_refresh_token')) {
    const r2 = await fetch('/refresh-token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ refresh_token: localStorage.getItem('medicore_refresh_token') })
    });
    const d2 = await r2.json();
    if (r2.ok && d2.success) {
      localStorage.setItem('medicore_token', d2.data.token);
      opts.headers['Authorization'] = 'Bearer ' + d2.data.token;
      res = await fetch(path, opts);
    } else {
      localStorage.clear();
      window.location.href = '/portal/login';
      return null;
    }
  }
  if (raw) return await res.text();
  return await res.json();
}

async function logout() {
  try { await api('/logout', 'POST'); } catch (_) {}
  localStorage.clear();
  window.location.href = '/portal/login';
}

const MENUS = [
  { id: 'checkin', label: 'Check-in & Hàng đợi', roles: ['admin', 'checkin', 'nhanvien', 'receptionist'] },
  { id: 'vitals', label: 'Y tá - Đo sinh hiệu', roles: ['admin', 'yta'] },
  { id: 'doctor', label: 'Bác sĩ - Khám & Ký HS', roles: ['admin', 'bacsi'] },
  { id: 'pharmacy', label: 'Dược sĩ - Kho FEFO', roles: ['admin', 'duocsi'] },
  { id: 'lab', label: 'KTV XN & CĐHA', roles: ['admin', 'ktv_xn', 'ktv_cdha', 'bacsi'] },
  { id: 'inpatient', label: 'Nội trú & Giường bệnh', roles: ['admin', 'checkin', 'yta', 'bacsi'] },
  { id: 'emergency', label: 'Cấp cứu Triage', roles: ['admin', 'checkin', 'yta', 'bacsi'] },
  { id: 'cashier', label: 'Thu ngân & BHYT XML', roles: ['admin', 'thungan'] },
  { id: 'admin', label: 'Quản trị & Audit Log', roles: ['admin'] },
];

const visibleMenus = MENUS.filter(m => m.roles.includes(role));
let activeTab = visibleMenus[0]?.id || 'checkin';

function renderSidebar() {
  const nav = document.getElementById('sidebarNav');
  nav.innerHTML = visibleMenus.map(m => `
    <button onclick="switchTab('${m.id}')"
      class="w-full text-left px-3 py-2.5 rounded-xl text-sm font-medium transition ${activeTab === m.id ? 'bg-[#0F4C81] text-white' : 'text-slate-700 hover:bg-slate-100'}">
      ${m.label}
    </button>
  `).join('');
}

function switchTab(id) {
  activeTab = id;
  document.getElementById('pageTitle').textContent = visibleMenus.find(m => m.id === id)?.label || '';
  renderSidebar();
  reloadActiveTab();
}

async function reloadActiveTab() {
  const main = document.getElementById('mainContent');
  main.innerHTML = '<div class="text-sm text-slate-500">Đang tải dữ liệu...</div>';

  if (activeTab === 'checkin') await renderCheckin(main);
  else if (activeTab === 'vitals') await renderVitals(main);
  else if (activeTab === 'doctor') await renderDoctor(main);
  else if (activeTab === 'pharmacy') await renderPharmacy(main);
  else if (activeTab === 'lab') renderLab(main);
  else if (activeTab === 'inpatient') await renderInpatient(main);
  else if (activeTab === 'emergency') await renderEmergency(main);
  else if (activeTab === 'cashier') await renderCashier(main);
  else if (activeTab === 'admin') await renderAdmin(main);
}

async function renderCheckin(el) {
  const res = await api('/admin/lich-kham-hom-nay');
  const list = res?.data || [];
  el.innerHTML = `
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
      <h2 class="font-bold text-base mb-4">Lịch khám hôm nay (${list.length})</h2>
      ${list.length === 0 ? '<p class="text-sm text-slate-500">Chưa có lịch khám hôm nay.</p>' : `
      <div class="overflow-x-auto"><table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-slate-600"><tr>
          <th class="p-3">STT</th><th class="p-3">Bệnh nhân</th><th class="p-3">Bác sĩ</th><th class="p-3">Trạng thái</th><th class="p-3">Thao tác</th>
        </tr></thead>
        <tbody class="divide-y">${list.map(i => `
          <tr>
            <td class="p-3 font-bold">#${i.SoThuTu ?? '--'}</td>
            <td class="p-3">${i.TenBenhNhan ?? ''}</td>
            <td class="p-3">${i.TenBacSi ?? ''}</td>
            <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-xs font-semibold">${i.TrangThai}</span></td>
            <td class="p-3 space-x-2">
              ${!i.ThoiDiemCheckIn
                ? `<button onclick="doCheckIn(${i.MaLichKham})" class="px-3 py-1 rounded-lg bg-[#0F4C81] text-white text-xs font-semibold">Check-in</button>`
                : `<button onclick="doLate(${i.MaLichKham})" class="px-3 py-1 rounded-lg border text-xs font-semibold">Đến trễ</button>
                   <button onclick="doCheckOut(${i.MaLichKham})" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Check-out</button>`}
            </td>
          </tr>`).join('')}
        </tbody>
      </table></div>`}
    </div>`;
}
async function doCheckIn(id) { const r = await api(`/admin/lich-kham/${id}/check-in`, 'POST'); toast(r.message, r.success); reloadActiveTab(); }
async function doLate(id) { const r = await api(`/admin/lich-kham/${id}/den-tre`, 'POST'); toast(r.message, r.success); reloadActiveTab(); }
async function doCheckOut(id) { const r = await api(`/admin/lich-kham/${id}/check-out`, 'PATCH'); toast(r.message, r.success); reloadActiveTab(); }

async function renderVitals(el) {
  const res = await api('/yta/danh-sach-cho');
  const list = res?.data || [];
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-base mb-3">Bệnh nhân đã check-in (${list.length})</h2>
        <div class="space-y-2">${list.length === 0 ? '<p class="text-sm text-slate-500">Chưa có bệnh nhân check-in hôm nay.</p>' : list.map(p => `
          <div class="p-3 rounded-xl border flex items-center justify-between">
            <div>
              <div class="font-semibold text-sm">STT #${p.SoThuTu ?? '-'} • ${p.TenBenhNhan}</div>
              <div class="text-xs text-slate-500">${p.sinh_hieu_id ? `Nhiệt độ: ${p.nhiet_do ?? '-'}°C | SpO2: ${p.spo2 ?? '-'}% | BMI: ${p.bmi ?? '-'}` : 'Chưa đo sinh hiệu'}</div>
            </div>
            <button onclick="document.getElementById('sh_lk').value=${p.MaLichKham}" class="px-3 py-1 rounded-lg bg-teal-600 text-white text-xs font-semibold">Chọn</button>
          </div>`).join('')}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-base mb-3">Nhập dấu hiệu sinh tồn</h2>
        <div class="grid grid-cols-2 gap-3 text-sm">
          <input id="sh_lk" placeholder="Mã Lịch khám" class="col-span-2 px-3 py-2 rounded-xl border">
          <input id="sh_temp" placeholder="Nhiệt độ (°C)" class="px-3 py-2 rounded-xl border">
          <input id="sh_spo2" placeholder="SpO2 (%)" class="px-3 py-2 rounded-xl border">
          <input id="sh_sys" placeholder="HA tâm thu" class="px-3 py-2 rounded-xl border">
          <input id="sh_dia" placeholder="HA tâm trương" class="px-3 py-2 rounded-xl border">
          <input id="sh_kg" placeholder="Cân nặng (kg)" class="px-3 py-2 rounded-xl border">
          <input id="sh_cm" placeholder="Chiều cao (cm)" class="px-3 py-2 rounded-xl border">
          <input id="sh_allergy" placeholder="Dị ứng thuốc/thức ăn" class="col-span-2 px-3 py-2 rounded-xl border">
          <button onclick="saveVitals()" class="col-span-2 py-2.5 rounded-xl bg-[#0F4C81] text-white font-semibold">Lưu sinh hiệu</button>
        </div>
      </div>
    </div>`;
}
async function saveVitals() {
  const r = await api('/yta/sinh-hieu', 'POST', {
    MaLichKham: +document.getElementById('sh_lk').value,
    nhiet_do: +document.getElementById('sh_temp').value || null,
    spo2: +document.getElementById('sh_spo2').value || null,
    huyet_ap_tam_thu: +document.getElementById('sh_sys').value || null,
    huyet_ap_tam_truong: +document.getElementById('sh_dia').value || null,
    can_nang: +document.getElementById('sh_kg').value || null,
    chieu_cao: +document.getElementById('sh_cm').value || null,
    di_ung: document.getElementById('sh_allergy').value || null
  });
  toast(r.message, r.success);
  if (r.success) reloadActiveTab();
}

async function renderDoctor(el) {
  const alertsRes = await api('/bacsi/critical-alerts');
  const alerts = alertsRes?.data || [];
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="font-bold text-base">Hàng đợi & Cảnh báo Critical</h2>
          <button onclick="callNextPatient()" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold">Gọi bệnh nhân tiếp theo (1:2)</button>
        </div>
        <div class="space-y-2">${alerts.length === 0 ? '<p class="text-sm text-slate-500">Không có cảnh báo giá trị nguy hiểm.</p>' : alerts.map(a => `
          <div class="p-3 rounded-xl bg-red-50 border border-red-200 flex items-center justify-between">
            <div class="text-sm"><strong class="text-red-700">${a.TenBenhNhan}</strong> • Phiếu #${a.MaPhieu} (${a.muc_uu_tien})</div>
            <button onclick="ackCritical(${a.MaPhieu})" class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold">ACK</button>
          </div>`).join('')}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-sm">
        <h2 class="font-bold text-base">Khóa / Ký Hồ sơ & Ghi chú bổ sung</h2>
        <input id="bs_lk" placeholder="Mã Lịch khám" class="w-full px-3 py-2 rounded-xl border">
        <input id="bs_icd" value="J00" placeholder="Mã ICD-10 chính" class="w-full px-3 py-2 rounded-xl border">
        <div class="flex gap-2">
          <button onclick="lockRecord()" class="flex-1 py-2 rounded-xl border font-semibold">Khóa HS</button>
          <button onclick="signRecord()" class="flex-1 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Ký điện tử</button>
        </div>
        <input id="bs_note" placeholder="Ghi chú bổ sung sau khi ký" class="w-full px-3 py-2 rounded-xl border">
        <button onclick="addAddendum()" class="w-full py-2 rounded-xl bg-slate-800 text-white font-semibold">Thêm ghi chú bổ sung</button>
      </div>
    </div>`;
}
async function callNextPatient() { const r = await api('/bacsi/hang-doi/goi-tiep-theo', 'POST'); toast(r.message, r.success); }
async function ackCritical(id) { const r = await api(`/bacsi/phieu-chi-dinh/${id}/acknowledge`, 'POST'); toast(r.message, r.success); reloadActiveTab(); }
async function lockRecord() { const id = +document.getElementById('bs_lk').value; const r = await api(`/bacsi/ho-so/${id}/lock`, 'POST'); toast(r.message, r.success); }
async function signRecord() { const id = +document.getElementById('bs_lk').value; const r = await api(`/bacsi/ho-so/${id}/ky`, 'POST', { ma_icd10_chinh: document.getElementById('bs_icd').value }); toast(r.message, r.success); }
async function addAddendum() { const id = +document.getElementById('bs_lk').value; const r = await api(`/bacsi/ho-so/${id}/bo-sung`, 'POST', { noi_dung: document.getElementById('bs_note').value }); toast(r.message, r.success); }

async function renderPharmacy(el) {
  const [loRes, cbRes] = await Promise.all([api('/duoc/lo-thuoc'), api('/duoc/canh-bao-ton-kho')]);
  const batches = loRes?.data || [];
  const sapHet = cbRes?.data?.thuoc_sap_het || [];
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-sm">
        <h2 class="font-bold text-base">Phát thuốc theo đơn (FEFO)</h2>
        <input id="duoc_don" placeholder="Mã đơn thuốc (MaDonThuoc)" class="w-full px-3 py-2 rounded-xl border">
        <label class="flex items-center gap-2"><input id="duoc_manual" type="checkbox"> Xác nhận thủ công (bỏ qua check hóa đơn)</label>
        <button onclick="dispenseFefo()" class="w-full py-2.5 rounded-xl bg-purple-700 text-white font-semibold">Xuất kho FEFO & Phát thuốc</button>
        <hr class="my-3">
        <h3 class="font-bold">Nhập lô thuốc mới</h3>
        <div class="grid grid-cols-2 gap-2">
          <input id="lo_thuoc_id" placeholder="MaThuoc" class="px-3 py-2 rounded-xl border">
          <input id="lo_code" placeholder="Số lô" class="px-3 py-2 rounded-xl border">
          <input id="lo_hsd" value="2027-12-31" placeholder="HSD YYYY-MM-DD" class="px-3 py-2 rounded-xl border">
          <input id="lo_qty" value="100" placeholder="Số lượng" class="px-3 py-2 rounded-xl border">
        </div>
        <button onclick="importBatch()" class="w-full py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Nhập kho</button>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-base mb-3">Thuốc dưới ngưỡng cảnh báo (${sapHet.length}) • Lô trong kho (${batches.length})</h2>
        <div class="space-y-2 max-h-96 overflow-y-auto">${sapHet.slice(0, 20).map(t => `
          <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs flex justify-between">
            <span><strong>${t.TenThuoc}</strong></span>
            <span>Tồn: ${t.SoLuongTon} / Ngưỡng: ${t.muc_canh_bao}</span>
          </div>`).join('')}
        </div>
      </div>
    </div>`;
}
async function dispenseFefo() {
  const id = +document.getElementById('duoc_don').value;
  const r = await api(`/duoc/don-thuoc/${id}/phat-thuoc`, 'POST', { xac_nhan_thu_cong: document.getElementById('duoc_manual').checked });
  toast(r.message, r.success); if (r.success) reloadActiveTab();
}
async function importBatch() {
  const r = await api('/duoc/nhap-kho', 'POST', {
    MaThuoc: +document.getElementById('lo_thuoc_id').value,
    so_lo: document.getElementById('lo_code').value,
    ngay_het_han: document.getElementById('lo_hsd').value,
    so_luong: +document.getElementById('lo_qty').value
  });
  toast(r.message, r.success); if (r.success) reloadActiveTab();
}

function renderLab(el) {
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6 text-sm">
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-bold text-base">KTV Xét nghiệm: Nhập kết quả số</h2>
        <input id="xn_id" placeholder="MaChiTietPhieu" class="w-full px-3 py-2 rounded-xl border">
        <input id="xn_val" placeholder="Giá trị số" class="w-full px-3 py-2 rounded-xl border">
        <label class="flex items-center gap-2"><input id="xn_crit" type="checkbox"> Đánh dấu Giá trị nguy hiểm (Critical)</label>
        <button onclick="saveXn()" class="w-full py-2.5 rounded-xl bg-[#0F4C81] text-white font-semibold">Lưu & Ký kết quả XN</button>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-bold text-base">KTV CĐHA: Upload ảnh & Mô tả sơ bộ</h2>
        <input id="cdha_id" placeholder="MaChiTietPhieu" class="w-full px-3 py-2 rounded-xl border">
        <input id="cdha_file" placeholder="URL / đường dẫn ảnh DICOM/JPEG" class="w-full px-3 py-2 rounded-xl border">
        <textarea id="cdha_desc" placeholder="Mô tả sơ bộ của KTV" class="w-full px-3 py-2 rounded-xl border"></textarea>
        <button onclick="saveCdha()" class="w-full py-2.5 rounded-xl bg-teal-600 text-white font-semibold">Upload kết quả CĐHA</button>
      </div>
    </div>`;
}
async function saveXn() {
  const id = +document.getElementById('xn_id').value;
  const r = await api(`/can-lam-sang/xn/${id}/nhap-ket-qua`, 'POST', { gia_tri_so: +document.getElementById('xn_val').value, la_gia_tri_nguy_hiem: document.getElementById('xn_crit').checked });
  toast(r.message, r.success);
}
async function saveCdha() {
  const id = +document.getElementById('cdha_id').value;
  const r = await api(`/can-lam-sang/cdha/${id}/upload-ket-qua`, 'POST', { file_ket_qua: document.getElementById('cdha_file').value, mo_ta_cdha: document.getElementById('cdha_desc').value });
  toast(r.message, r.success);
}

async function renderInpatient(el) {
  const [listRes, bedsRes] = await Promise.all([api('/noi-tru/danh-sach'), api('/noi-tru/giuong-trong')]);
  const list = listRes?.data || [];
  const beds = bedsRes?.data || [];
  el.innerHTML = `
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
      <div class="flex items-center justify-between mb-4">
        <h2 class="font-bold text-base">Bệnh nhân nội trú (${list.length}) • Giường trống (${beds.length})</h2>
        <div class="flex gap-2">
          <input id="bed_clean_id" placeholder="Mã giường cần vệ sinh" class="px-3 py-1.5 rounded-xl border text-xs">
          <button onclick="cleanBed()" class="px-3 py-1.5 rounded-xl bg-teal-600 text-white text-xs font-semibold">Hoàn tất vệ sinh</button>
        </div>
      </div>
      ${list.length === 0 ? '<p class="text-sm text-slate-500">Hiện không có bệnh nhân nội trú.</p>' : list.map(n => `
        <div class="p-3 rounded-xl border mb-2 flex items-center justify-between text-sm">
          <div><strong>${n.TenBenhNhan}</strong> • ${n.TenPhong ?? ''} (Giường ${n.MaGiuong}) — ${n.LyDo ?? ''}</div>
          <button onclick="dischargePatient(${n.MaNhapVien})" class="px-3 py-1 rounded-lg bg-[#0F4C81] text-white text-xs font-semibold">Xuất viện</button>
        </div>`).join('')}
    </div>`;
}
async function cleanBed() { const id = +document.getElementById('bed_clean_id').value; const r = await api(`/noi-tru/giuong/${id}/hoan-tat-ve-sinh`, 'POST'); toast(r.message, r.success); reloadActiveTab(); }
async function dischargePatient(id) { const r = await api(`/noi-tru/${id}/xuat-vien`, 'POST', { TinhTrangRaVien: 'Ổn định', kieu_xuat_vien: 'khoi_phuc' }); toast(r.message, r.success); reloadActiveTab(); }

async function renderEmergency(el) {
  const res = await api('/cap-cuu/danh-sach');
  const list = res?.data || [];
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-sm">
        <h2 class="font-bold text-base text-red-600">Tiếp nhận Cấp cứu Triage</h2>
        <input id="cc_bn" placeholder="Mã Bệnh nhân (trống nếu chưa rõ danh tính)" class="w-full px-3 py-2 rounded-xl border">
        <select id="cc_mau" class="w-full px-3 py-2 rounded-xl border">
          <option value="do">Đỏ - Nguy kịch</option><option value="vang">Vàng - Nguy hiểm</option><option value="xanh">Xanh - Ổn định</option><option value="den">Đen</option>
        </select>
        <div class="grid grid-cols-3 gap-2">
          <input id="cc_e" value="4" placeholder="Mắt (1-4)" class="px-3 py-2 rounded-xl border">
          <input id="cc_v" value="5" placeholder="Lời (1-5)" class="px-3 py-2 rounded-xl border">
          <input id="cc_m" value="6" placeholder="Vận động (1-6)" class="px-3 py-2 rounded-xl border">
        </div>
        <textarea id="cc_desc" placeholder="Mô tả ban đầu" class="w-full px-3 py-2 rounded-xl border"></textarea>
        <button onclick="intakeEmergency()" class="w-full py-2.5 rounded-xl bg-red-600 text-white font-semibold">Tiếp nhận cấp cứu ngay</button>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-base mb-3">Danh sách Cấp cứu (${list.length})</h2>
        <div class="space-y-2">${list.length === 0 ? '<p class="text-sm text-slate-500">Chưa có ca cấp cứu nào.</p>' : list.map(c => `
          <div class="p-3 rounded-xl border text-sm flex justify-between items-center">
            <div><span class="uppercase font-bold text-red-600">[${c.mau_triage}]</span> ${c.TenBenhNhan} • Glasgow ${c.diem_glasgow ?? '-'}/15</div>
            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100">${c.ket_qua_dieu_tri}</span>
          </div>`).join('')}
        </div>
      </div>
    </div>`;
}
async function intakeEmergency() {
  const bn = +document.getElementById('cc_bn').value;
  const r = await api('/cap-cuu/tiep-nhan', 'POST', {
    ...(bn ? { MaBenhNhan: bn } : {}),
    mau_triage: document.getElementById('cc_mau').value,
    glasgow_mo_mat: +document.getElementById('cc_e').value,
    glasgow_loi_noi: +document.getElementById('cc_v').value,
    glasgow_van_dong: +document.getElementById('cc_m').value,
    mo_ta_ban_dau: document.getElementById('cc_desc').value
  });
  toast(r.message, r.success); if (r.success) reloadActiveTab();
}

async function renderCashier(el) {
  const res = await api('/cashier/unpaid-invoices');
  const list = res?.data || [];
  el.innerHTML = `
    <div class="grid md:grid-cols-2 gap-6 text-sm">
      <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-base mb-3">Hóa đơn chưa thanh toán (${list.length})</h2>
        <div class="space-y-2">${list.length === 0 ? '<p class="text-sm text-slate-500">Không có hóa đơn chờ thu.</p>' : list.map(hd => `
          <div class="p-3 rounded-xl border flex justify-between items-center">
            <div><strong>#${hd.MaHoaDon}</strong> • ${hd.TenBenhNhan ?? ''} — ${hd.SoTienPhaiTra} đ</div>
            <button onclick="markPaid(${hd.MaHoaDon})" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Thu tiền</button>
          </div>`).join('')}
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-bold text-base">BHYT & Xuất XML Quyết toán</h2>
        <div class="flex gap-2">
          <input id="bhyt_card" value="TE1012024123456" class="flex-1 px-3 py-2 rounded-xl border">
          <button onclick="checkBhyt()" class="px-4 py-2 rounded-xl bg-teal-600 text-white font-semibold">Check thẻ</button>
        </div>
        <div class="flex gap-2">
          <input id="bhyt_month" value="2026-11" class="flex-1 px-3 py-2 rounded-xl border">
          <button onclick="exportXml()" class="px-4 py-2 rounded-xl bg-[#0F4C81] text-white font-semibold">Xuất XML</button>
        </div>
        <pre id="xmlBox" class="hidden p-3 rounded-xl bg-slate-100 text-xs overflow-x-auto max-h-56"></pre>
      </div>
    </div>`;
}
async function markPaid(id) { const r = await api(`/cashier/invoices/${id}/mark-paid`, 'POST', { payment_method: 'cash' }); toast(r.message, r.success); reloadActiveTab(); }
async function checkBhyt() { const r = await api('/bhyt/kiem-tra-the', 'POST', { so_the_bhyt: document.getElementById('bhyt_card').value }); toast(`${r.message} (${r.data?.muc_huong_phan_tram ?? '-'}%)`, r.success); }
async function exportXml() { const m = document.getElementById('bhyt_month').value; const xml = await api(`/cashier/bhyt/quyet-toan-xml?thang=${m}`, 'GET', null, true); const box = document.getElementById('xmlBox'); box.textContent = xml; box.classList.remove('hidden'); }

async function renderAdmin(el) {
  const res = await api('/admin/audit-logs?limit=20');
  const logs = res?.data || [];
  el.innerHTML = `
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
      <h2 class="font-bold text-base mb-4">Nhật ký Kiểm toán (Audit Log - 20 bản ghi gần nhất)</h2>
      <div class="space-y-2">${logs.length === 0 ? '<p class="text-sm text-slate-500">Chưa có audit log.</p>' : logs.map(l => `
        <div class="p-3 rounded-xl border text-sm flex justify-between">
          <div><strong>${l.hanh_dong}</strong> • ${l.bang_du_lieu} (#${l.ban_ghi_id ?? '-'})</div>
          <div class="text-xs text-slate-500">${l.vai_tro ?? '-'} • ${l.created_at ?? ''}</div>
        </div>`).join('')}
      </div>
    </div>`;
}

switchTab(activeTab);
</script>
</body>
</html>
