<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập - Bệnh viện MediCore</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
  <div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl overflow-hidden grid md:grid-cols-2 border border-slate-200">
    <!-- Left brand panel -->
    <div class="bg-gradient-to-br from-[#0F4C81] to-[#0D9488] text-white p-8 flex flex-col justify-between">
      <div>
        <div class="inline-flex items-center gap-3 bg-white/15 px-4 py-2 rounded-xl mb-6">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
          </svg>
          <span class="font-bold tracking-wide">BỆNH VIỆN MEDICORE</span>
        </div>
        <h1 class="text-2xl font-bold mb-3">Cổng làm việc Nhân viên Y tế (Web PC)</h1>
        <p class="text-white/85 text-sm leading-relaxed">
          Hệ thống quản lý bệnh viện đa khoa dùng chung dữ liệu thời gian thực với ứng dụng di động Flutter.
        </p>
      </div>

      <div class="mt-8">
        <p class="text-xs uppercase tracking-wider text-white/75 mb-2 font-semibold">Điền nhanh tài khoản demo (MK: 123456)</p>
        <div class="flex flex-wrap gap-2" id="demoPills">
          <button type="button" onclick="fillDemo('967287418')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Admin</button>
          <button type="button" onclick="fillDemo('934567890')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Lễ tân</button>
          <button type="button" onclick="fillDemo('363455203')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Bác sĩ</button>
          <button type="button" onclick="fillDemo('911223344')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Y tá</button>
          <button type="button" onclick="fillDemo('922334455')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Dược sĩ</button>
          <button type="button" onclick="fillDemo('933445566')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">KTV XN</button>
          <button type="button" onclick="fillDemo('944556677')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">KTV CĐHA</button>
          <button type="button" onclick="fillDemo('945678901')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-medium">Thu ngân</button>
        </div>
      </div>
    </div>

    <!-- Right login form -->
    <div class="p-8 flex flex-col justify-center">
      <h2 class="text-xl font-bold text-slate-800 mb-1">Đăng nhập hệ thống</h2>
      <p class="text-sm text-slate-500 mb-6">Sử dụng số điện thoại (không có số 0 đầu) và mật khẩu</p>

      <div id="errorBox" class="hidden mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm"></div>

      <form id="loginForm" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Số điện thoại</label>
          <input id="sdt" type="text" required placeholder="VD: 967287418"
            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0F4C81]">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Mật khẩu</label>
          <input id="matKhau" type="password" required placeholder="••••••"
            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0F4C81]">
        </div>
        <button id="submitBtn" type="submit"
          class="w-full py-2.5 rounded-xl bg-[#0F4C81] hover:bg-[#0c3c66] text-white font-semibold transition">
          Đăng nhập
        </button>
      </form>
      <p class="text-xs text-slate-400 mt-6 text-center">© 2026 Bệnh viện MediCore • Laravel Web Portal</p>
    </div>
  </div>

  <script>
    function portalUrlByRole(vaiTro) {
      const r = (vaiTro || '').toLowerCase();
      if (r === 'admin') return '/portal/admin';
      if (['checkin', 'nhanvien', 'receptionist'].includes(r)) return '/portal/le-tan';
      if (r === 'bacsi') return '/portal/bac-si';
      if (r === 'yta') return '/portal/y-ta';
      if (r === 'duocsi') return '/portal/duoc-si';
      if (r === 'ktv_xn') return '/portal/ktv-xn';
      if (r === 'ktv_cdha') return '/portal/ktv-cdha';
      if (r === 'thungan') return '/portal/thu-ngan';
      return null;
    }

    const savedUser = JSON.parse(localStorage.getItem('medicore_user') || 'null');
    if (localStorage.getItem('medicore_token') && savedUser) {
      const target = portalUrlByRole(savedUser.VaiTro);
      if (target) window.location.href = target;
    }

    function fillDemo(sdt) {
      document.getElementById('sdt').value = sdt;
      document.getElementById('matKhau').value = '123456';
    }

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('errorBox');
      errBox.classList.add('hidden');
      const btn = document.getElementById('submitBtn');
      btn.disabled = true;
      btn.textContent = 'Đang đăng nhập...';

      try {
        const res = await fetch('/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({
            sdt: document.getElementById('sdt').value.trim(),
            MatKhau: document.getElementById('matKhau').value
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Đăng nhập thất bại');
        }
        const targetUrl = portalUrlByRole(data.data.user.VaiTro);
        if (!targetUrl) {
          throw new Error('Tài khoản Bệnh nhân vui lòng sử dụng ứng dụng di động Flutter MediCore.');
        }
        localStorage.setItem('medicore_token', data.data.token);
        if (data.data.refresh_token) {
          localStorage.setItem('medicore_refresh_token', data.data.refresh_token);
        }
        localStorage.setItem('medicore_user', JSON.stringify(data.data.user));
        window.location.href = targetUrl;
      } catch (err) {
        errBox.textContent = err.message;
        errBox.classList.remove('hidden');
        btn.disabled = false;
        btn.textContent = 'Đăng nhập';
      }
    });
  </script>
</body>
</html>
