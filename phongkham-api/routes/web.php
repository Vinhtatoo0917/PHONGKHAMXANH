<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalProfileController;
use App\Http\Controllers\benhnhan\LichKhamController as BenhNhanLichKhamController;
use App\Http\Controllers\Admin\BacSiController;
use App\Http\Controllers\Admin\LichKhamController as AdminLichKhamController;
use App\Http\Controllers\Admin\CaKhamController;
use App\Http\Controllers\Admin\LichLamViecController;
use App\Http\Controllers\Admin\PhongKhamController;
use App\Http\Controllers\Admin\KhoaController;
use App\Http\Controllers\Admin\BenhController;
use App\Http\Controllers\Admin\DichVuController;
use App\Http\Controllers\Admin\ThuocController;
use App\Http\Controllers\benhnhan\ProfileController;
use App\Http\Controllers\benhnhan\ProfileController as BenhNhanProfileController;
use App\Http\Controllers\benhnhan\AiTriageController;
use App\Http\Controllers\benhnhan\PatientExtrasController;
use App\Http\Controllers\benhnhan\PatientHospitalFeaturesController;
use App\Http\Controllers\benhnhan\PatientJourneyController;
use App\Http\Controllers\cashier\HoaDonController;
use App\Http\Controllers\cashier\BHYTController;
use App\Http\Controllers\cashier\VNPayController;
use App\Http\Controllers\cashier\PayOSController;
use App\Http\Controllers\bacsi\LichKhamController as BacSiLichKhamController;
use App\Http\Controllers\bacsi\HoSoBenhAnController;
use App\Http\Controllers\bacsi\BacSiFeatureController;
use App\Http\Controllers\DepartmentZoneController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BenhNhanController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\ThuNganController;
use App\Http\Controllers\Admin\NhanVienController;
use App\Http\Controllers\Admin\ChamCongLuongController;
use App\Http\Controllers\Admin\PhongBenhController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AdminOperationsController;
use App\Http\Controllers\YTa\SinhHieuController;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\DuocSi\KhoDuocController;
use App\Http\Controllers\CanLamSangController;
use App\Http\Controllers\NoiTruController;
use App\Http\Controllers\ChinhSachVaTaiKhamController;
use App\Http\Controllers\ThongBaoController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\CapCuuController;
use App\Http\Controllers\SoKhamBenhController;
use App\Http\Controllers\LeTanController;
use App\Http\Controllers\TtsController;

Route::get('/', function () {
    return redirect('/portal/login');
});

// ==================== WEB PORTAL LARAVEL (CHO ACTOR BỆNH VIỆN) ====================
Route::prefix('portal')->group(function () {
    Route::get('/', fn () => redirect('/portal/login'));
    Route::get('/login', fn () => view('portal.login'));
    Route::get('/app', fn () => view('portal.app'));
    Route::get('/admin', fn () => view('portal.pages.admin'));
    Route::get('/le-tan', fn () => view('portal.pages.le_tan'));
    Route::get('/bac-si', fn () => view('portal.pages.bac_si'));
    Route::get('/y-ta', fn () => view('portal.pages.y_ta'));
    Route::get('/duoc-si', fn () => view('portal.pages.duoc_si'));
    Route::get('/ktv-xn', fn () => view('portal.pages.ktv_xn'));
    Route::get('/ktv-cdha', fn () => view('portal.pages.ktv_cdha'));
    Route::get('/thu-ngan', fn () => view('portal.pages.thu_ngan'));
});

Route::middleware('throttle:15,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register/send-otp', [AuthController::class, 'sendRegisterOtp']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/refresh-token', [AuthController::class, 'refreshToken']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// ==================== LỊCH KHÁM (PUBLIC) ====================
Route::get('/lich-kham/available', [BenhNhanLichKhamController::class, 'getAvailableSchedules']);
Route::get('/lich-kham/slots/{maLichLamViec}', [SlotController::class, 'listBySchedule']);
Route::get('/hang-doi/bac-si/{maBacSi}', [QueueController::class, 'waitingRoom']);
Route::get('/chinh-sach-dat-lich', [ChinhSachVaTaiKhamController::class, 'getPolicy']);
Route::get('/dich-vu/bang-gia', [PatientExtrasController::class, 'bangGiaDichVu']);
Route::get('/danh-muc/khoa', [KhoaController::class, 'index']);
Route::get('/danh-muc/dich-vu', [DichVuController::class, 'index']);
Route::get('/danh-muc/bac-si', [BacSiController::class, 'index']);
Route::get('/danh-muc/benh', [BenhController::class, 'index']);
Route::get('/danh-muc/benh/{id}', [BenhController::class, 'show']);
Route::get('/banners', [BannerController::class, 'publicIndex']);
Route::get('/banners/file/{filename}', [BannerController::class, 'serveFile']);
Route::get('/media/{category}/{filename}', [MediaController::class, 'serve']);
Route::get('/tts/vi', [TtsController::class, 'speakVi'])->middleware('throttle:30,1');

// ==================== APP AUTO-UPDATE (PUBLIC) ====================
Route::get('/app/version', function (\Illuminate\Http\Request $request) {
    $metaPath = storage_path('app/app_version.json');
    $meta = file_exists($metaPath)
        ? (json_decode((string) file_get_contents($metaPath), true) ?: [])
        : [];
    $proto = $request->header('X-Forwarded-Proto') ?: $request->getScheme();
    $host = $request->header('X-Forwarded-Host') ?: $request->getHttpHost();
    $baseUrl = rtrim("{$proto}://{$host}", '/');

    $customApkUrl = trim((string) ($meta['apk_url'] ?? ''));

    return response()->json([
        'success' => true,
        'data' => [
            'version' => (string) ($meta['version'] ?? '1.0.0'),
            'build_number' => (int) ($meta['build_number'] ?? 1),
            'force_update' => (bool) ($meta['force_update'] ?? false),
            'release_notes' => (string) ($meta['release_notes'] ?? 'Phiên bản cập nhật mới.'),
            'apk_url' => $customApkUrl !== '' ? $customApkUrl : "{$baseUrl}/app/download-apk",
        ],
    ]);
});

Route::get('/app/download-apk', function () {
    $candidates = [
        public_path('downloads/app-release.apk'),
        base_path('../phongkhamfy/build/app/outputs/flutter-apk/app-release.apk'),
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) {
            return response()->download($path, 'BenhVienMediCore.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }
    }
    $metaPath = storage_path('app/app_version.json');
    $meta = file_exists($metaPath) ? (json_decode((string) file_get_contents($metaPath), true) ?: []) : [];
    $customApkUrl = trim((string) ($meta['apk_url'] ?? ''));
    if ($customApkUrl !== '') {
        return redirect()->away($customApkUrl);
    }
    return response()->json(['success' => false, 'message' => 'Chưa có file APK trên server'], 404);
});

// ==================== AUTHENTICATED ROUTES (MỌI VAI TRÒ) ====================
Route::middleware('auth.token')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/portal/me', [PortalProfileController::class, 'me']);
    Route::post('/portal/me/update', [PortalProfileController::class, 'updateMe']);
    Route::post('/portal/me/avatar', [PortalProfileController::class, 'uploadAvatar']);
    Route::get('/benhnhan/ho-so', [BenhNhanProfileController::class, 'familyProfiles']);
    Route::post('/benhnhan/ho-so', [BenhNhanProfileController::class, 'createFamilyProfile']);
    Route::put('/benhnhan/ho-so/{maBenhNhan}', [BenhNhanProfileController::class, 'updateFamilyProfile']);
    Route::delete('/benhnhan/ho-so/{maBenhNhan}', [BenhNhanProfileController::class, 'deleteFamilyProfile']);
    Route::post('/benhnhan/lien-ket-ho-so', [BenhNhanProfileController::class, 'linkExistingProfile'])->middleware('throttle:10,1');
    Route::patch('/benhnhan/ho-so/{maBenhNhan}/mac-dinh', [BenhNhanProfileController::class, 'setDefaultProfile']);
    Route::post('/change-password', [BenhNhanProfileController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::get('/benhnhan/ket-qua-cls', [PatientExtrasController::class, 'ketQuaCls']);
    Route::get('/benhnhan/home-summary', [PatientExtrasController::class, 'homeSummary']);
    Route::get('/benhnhan/nhac-uong-thuoc', [PatientExtrasController::class, 'nhacUongThuoc']);
    Route::get('/benhnhan/danh-gia', [PatientExtrasController::class, 'danhGiaIndex']);
    Route::post('/benhnhan/danh-gia', [PatientExtrasController::class, 'danhGiaStore']);
    Route::get('/benhnhan/tu-van', [PatientExtrasController::class, 'tuVanIndex']);
    Route::post('/benhnhan/tu-van', [PatientExtrasController::class, 'tuVanStore']);
    Route::get('/tu-van/{id}/tin-nhan', [PatientExtrasController::class, 'tuVanMessagesIndex']);
    Route::post('/tu-van/{id}/tin-nhan', [PatientExtrasController::class, 'tuVanMessagesStore']);
    Route::get('/benhnhan/ket-qua-kham', [PatientExtrasController::class, 'ketQuaKhamList']);
    Route::get('/benhnhan/ket-qua-kham/{maLichKham}', [PatientExtrasController::class, 'ketQuaKhamDetail']);
    Route::post('/benhnhan/ai-tu-van', [AiTriageController::class, 'chat']);
    Route::get('/benhnhan/ai-tu-van/lich-su', [AiTriageController::class, 'sessions']);
    Route::get('/benhnhan/ai-tu-van/lich-su/{sessionId}', [AiTriageController::class, 'sessionMessages']);
    Route::delete('/benhnhan/ai-tu-van/lich-su/{sessionId}', [AiTriageController::class, 'deleteSession']);
    Route::delete('/benhnhan/ai-tu-van/lich-su', [AiTriageController::class, 'clearHistory']);
    Route::post('/lich-kham/{maLichKham}/doi-lich', [PatientJourneyController::class, 'reschedule']);
    Route::get('/benhnhan/lo-trinh-kham/{maLichKham}', [PatientJourneyController::class, 'journeyTracker']);
    Route::get('/benhnhan/noi-tru-cua-toi', [PatientJourneyController::class, 'myInpatientStays']);
    Route::get('/benhnhan/ho-so/{maLichKham}/giay-to', [PatientJourneyController::class, 'medicalDocuments']);

    // Nghiệp vụ Bệnh viện lớn cho Bệnh nhân (Live Queue, PDF, BHYT Upload, Gói khám, Hoàn tiền, Tạm ứng, Biểu đồ, VietQR)
    Route::get('/benhnhan/hang-doi-cua-toi', [PatientHospitalFeaturesController::class, 'myLiveQueue']);
    Route::get('/benhnhan/xuat-tai-lieu/{loai}/{id}', [PatientHospitalFeaturesController::class, 'exportPrintableDocument']);
    Route::get('/benhnhan/giay-to-bhyt', [PatientHospitalFeaturesController::class, 'bhytDocumentsIndex']);
    Route::post('/benhnhan/giay-to-bhyt', [PatientHospitalFeaturesController::class, 'bhytDocumentsStore']);
    Route::delete('/benhnhan/giay-to-bhyt/{id}', [PatientHospitalFeaturesController::class, 'bhytDocumentsDestroy']);
    Route::get('/goi-kham', [PatientHospitalFeaturesController::class, 'packagesIndex']);
    Route::get('/benhnhan/goi-kham/dang-ky', [PatientHospitalFeaturesController::class, 'myPackageBookings']);
    Route::post('/benhnhan/goi-kham/dang-ky', [PatientHospitalFeaturesController::class, 'registerPackage']);
    Route::post('/benhnhan/goi-kham/dang-ky/{id}/huy', [PatientHospitalFeaturesController::class, 'cancelPackageBooking']);
    Route::get('/benhnhan/hoan-tien', [PatientHospitalFeaturesController::class, 'refundIndex']);
    Route::post('/benhnhan/hoan-tien', [PatientHospitalFeaturesController::class, 'refundStore']);
    Route::get('/benhnhan/noi-tru/tam-ung', [PatientHospitalFeaturesController::class, 'inpatientAdvancesIndex']);
    Route::post('/benhnhan/noi-tru/tam-ung', [PatientHospitalFeaturesController::class, 'inpatientAdvanceStore']);
    Route::get('/benhnhan/bieu-do-suc-khoe', [PatientHospitalFeaturesController::class, 'healthTrends']);
    Route::post('/benhnhan/vietqr/tao-ma', [PatientHospitalFeaturesController::class, 'generateVietQr']);

    // Lịch khám bệnh nhân
    Route::get('/lich-kham/my-appointments', [BenhNhanLichKhamController::class, 'getMyAppointments']);
    Route::post('/benhnhan/auto-checkin-gps', [BenhNhanLichKhamController::class, 'autoCheckInByGps']);
    Route::post('/lich-kham/book', [BenhNhanLichKhamController::class, 'bookAppointment']);
    Route::post('/lich-kham/slots/{slotId}/lock', [SlotController::class, 'lockSlot']);
    Route::post('/lich-kham/slots/{slotId}/unlock', [SlotController::class, 'unlockSlot']);
    Route::post('/lich-kham/{maLichKham}/dat-coc', [ChinhSachVaTaiKhamController::class, 'payDeposit']);
    Route::post('/lich-kham/{maLichKham}/huy-co-chinh-sach', [ChinhSachVaTaiKhamController::class, 'cancelWithPolicy']);
    Route::get('/benhnhan/nhac-tai-kham', [ChinhSachVaTaiKhamController::class, 'followUpReminders']);
    Route::get('/thong-bao', [ThongBaoController::class, 'index']);
    Route::post('/thong-bao/{id}/da-doc', [ThongBaoController::class, 'markRead']);
    Route::post('/thong-bao/da-doc-tat-ca', [ThongBaoController::class, 'markAllRead']);
    Route::delete('/thong-bao/{id}', [ThongBaoController::class, 'destroy']);
    Route::get('/thong-bao/cai-dat', [ThongBaoController::class, 'getSettings']);
    Route::post('/thong-bao/cai-dat', [ThongBaoController::class, 'updateSetting']);
    Route::post('/device-tokens', [\App\Http\Controllers\DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens', [\App\Http\Controllers\DeviceTokenController::class, 'destroy']);
    Route::post('/device-tokens/test', [\App\Http\Controllers\DeviceTokenController::class, 'testPush']);
    Route::get('/so-kham-benh/cua-toi', [SoKhamBenhController::class, 'myBook']);
    Route::get('/so-kham-benh/benh-nhan/{maBenhNhan}', [SoKhamBenhController::class, 'showByPatient']);
    Route::put('/so-kham-benh/benh-nhan/{maBenhNhan}', [SoKhamBenhController::class, 'updateBook']);
    Route::delete('/lich-kham/{maLichKham}/cancel', [BenhNhanLichKhamController::class, 'cancelAppointment']);
    Route::get('/lich-kham/{maLichKham}/hoa-don', [BenhNhanLichKhamController::class, 'getHoaDon']);
    Route::get('/lich-kham/{maLichKham}/sinh-hieu', [SinhHieuController::class, 'showByAppointment']);
    Route::get('/benhnhan/my-invoices', [BenhNhanLichKhamController::class, 'getMyInvoices']);

    // Thông tin cá nhân
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile/update', [ProfileController::class, 'update'])->middleware('throttle:10,1');
    Route::post('/bhyt/kiem-tra-the', [BHYTController::class, 'validateCard']);

    // Danh mục dùng chung cho đặt lịch (bệnh nhân & nhân viên đều xem được)
    Route::get('/admin/dich-vu', [DichVuController::class, 'index']);
    Route::get('/admin/dich-vu/{id}', [DichVuController::class, 'show']);
    Route::get('/admin/dich-vu/khoa/{maKhoa}', [DichVuController::class, 'getByKhoa']);
    Route::get('/admin/dich-vu/benh/{maBenh}', [DichVuController::class, 'getByBenh']);
    Route::get('/admin/khoa', [KhoaController::class, 'index']);
    Route::get('/admin/khoa/{id}', [KhoaController::class, 'show']);
    Route::get('/admin/bac-si', [BacSiController::class, 'index']);
    Route::get('/admin/bac-si/{id}', [BacSiController::class, 'show']);
    Route::get('/admin/ca-kham', [CaKhamController::class, 'index']);
    Route::get('/admin/ca-kham/active', [CaKhamController::class, 'getActive']);
    Route::get('/admin/ca-kham/{id}', [CaKhamController::class, 'show']);
});

// ==================== CHECK-IN / CHECK-OUT ====================
Route::middleware('auth.token:admin,checkin,yta,nhanvien,receptionist')->group(function () {
    Route::get('/admin/lich-kham-hom-nay', [BenhNhanLichKhamController::class, 'getLichKhamHomNay']);
    Route::get('/le-tan/tra-cuu-check-in', [LeTanController::class, 'lookupForCheckIn']);
    Route::post('/admin/lich-kham/{maLichKham}/check-in', [BenhNhanLichKhamController::class, 'checkIn']);
    Route::post('/le-tan/bhyt/luu-the', [BHYTController::class, 'saveCardForPatient']);
    Route::get('/le-tan/benh-nhan', [LeTanController::class, 'searchPatient']);
    Route::post('/le-tan/benh-nhan', [LeTanController::class, 'createPatient']);
    Route::patch('/le-tan/benh-nhan/{id}/dinh-danh', [PatientExtrasController::class, 'adminUpdatePatientIdentity']);
    Route::post('/le-tan/benh-nhan/{id}/cap-tai-khoan', [LeTanController::class, 'provisionAppAccount']);
    Route::post('/le-tan/benh-nhan/{id}/so-kham-benh', [LeTanController::class, 'registerMedicalBook']);
    Route::post('/le-tan/giay-to-bhyt', [PatientHospitalFeaturesController::class, 'bhytDocumentsDeskStore']);
    Route::post('/le-tan/dat-lich-quay', [LeTanController::class, 'bookWalkIn']);
    Route::patch('/le-tan/lich-kham/{maLichKham}/uu-tien', [LeTanController::class, 'setPriority']);
    Route::patch('/le-tan/lich-kham/{maLichKham}/doi-lich', [LeTanController::class, 'rescheduleWalkIn']);
    Route::post('/le-tan/lich-kham/{maLichKham}/huy', [LeTanController::class, 'cancelAtDesk']);
    Route::get('/admin/giay-to-bhyt', [PatientHospitalFeaturesController::class, 'bhytDocumentsAdminIndex']);
    Route::patch('/admin/giay-to-bhyt/{id}/duyet', [PatientHospitalFeaturesController::class, 'bhytDocumentsReview']);
    Route::patch('/admin/lich-kham/{maLichKham}/check-out', [BenhNhanLichKhamController::class, 'checkOut']);
    Route::post('/admin/lich-kham/{maLichKham}/den-tre', [QueueController::class, 'markLate']);
    Route::post('/admin/lich-kham/{maLichKham}/generate-otp', [BenhNhanLichKhamController::class, 'generateOtp']);
    Route::post('/admin/lich-kham/{maLichKham}/verify-otp', [BenhNhanLichKhamController::class, 'verifyOtp']);
});

Route::prefix('admin')->middleware('auth.token:admin')->group(function () {
    Route::get('/banners', [BannerController::class, 'index']);
    // ==================== QUẢN LÝ LỊCH KHÁM ====================
    Route::get('/lich-kham', [AdminLichKhamController::class, 'index']);
    Route::patch('/lich-kham/{maLichKham}/status', [AdminLichKhamController::class, 'updateStatus']);

    // ==================== QUẢN LÝ KHOA ====================
    Route::post('/khoa', [KhoaController::class, 'store']);
    Route::put('/khoa/{id}', [KhoaController::class, 'update']);
    Route::delete('/khoa/{id}', [KhoaController::class, 'destroy']);

    // ==================== QUẢN LÝ BỆNH ====================
    Route::get('/benh', [BenhController::class, 'index']);
    Route::get('/benh/{id}', [BenhController::class, 'show']);
    Route::post('/benh', [BenhController::class, 'store']);
    Route::put('/benh/{id}', [BenhController::class, 'update']);
    Route::delete('/benh/{id}', [BenhController::class, 'destroy']);
    Route::post('/benh/{id}/dich-vu', [BenhController::class, 'linkService']);
    Route::delete('/benh/{id}/dich-vu/{maDichVu}', [BenhController::class, 'unlinkService']);

    // ==================== QUẢN LÝ DỊCH VỤ ====================
    Route::post('/dich-vu', [DichVuController::class, 'store']);
    Route::put('/dich-vu/{id}', [DichVuController::class, 'update']);
    Route::delete('/dich-vu/{id}', [DichVuController::class, 'destroy']);

    // ==================== QUẢN LÝ THUỐC ====================
    Route::get('/thuoc', [ThuocController::class, 'index']);
    Route::get('/thuoc/{id}', [ThuocController::class, 'show']);
    Route::post('/thuoc', [ThuocController::class, 'store']);
    Route::put('/thuoc/{id}', [ThuocController::class, 'update']);
    Route::delete('/thuoc/{id}', [ThuocController::class, 'destroy']);

    // ==================== QUẢN LÝ BÁC SĨ ====================
    Route::post('/bac-si', [BacSiController::class, 'store']);
    Route::put('/bac-si/{id}', [BacSiController::class, 'update']);
    Route::delete('/bac-si/{id}', [BacSiController::class, 'destroy']);
    Route::patch('/bac-si/{id}/trang-thai', [BacSiController::class, 'updateStatus']);
    Route::patch('/bac-si/{id}/truong-khoa', [BacSiController::class, 'toggleHeadDoctor']);

    // ==================== QUẢN LÝ CA KHÁM ====================
    Route::post('/ca-kham', [CaKhamController::class, 'store']);
    Route::put('/ca-kham/{id}', [CaKhamController::class, 'update']);
    Route::delete('/ca-kham/{id}', [CaKhamController::class, 'destroy']);

    // ==================== QUẢN LÝ LỊCH LÀM VIỆC ====================
    Route::get('/lich-lam-viec', [LichLamViecController::class, 'index']);
    Route::get('/lich-lam-viec/{id}', [LichLamViecController::class, 'show']);
    Route::post('/lich-lam-viec', [LichLamViecController::class, 'store']);
    Route::post('/lich-lam-viec/tao-nhanh', [LichLamViecController::class, 'storeBulk']);
    Route::post('/lich-lam-viec/sao-chep-tuan', [LichLamViecController::class, 'copyWeek']);
    Route::patch('/lich-lam-viec/{id}/doi-bac-si', [LichLamViecController::class, 'swapDoctor']);
    Route::put('/lich-lam-viec/{id}', [LichLamViecController::class, 'update']);
    Route::delete('/lich-lam-viec/{id}', [LichLamViecController::class, 'destroy']);
    Route::post('/lich-lam-viec/{id}/sinh-slot', [SlotController::class, 'generate']);
    Route::post('/lich-lam-viec/{id}/block', [SlotController::class, 'blockSchedule']);
    Route::get('/lich-lam-viec/bac-si/{MaBacSi}', [LichLamViecController::class, 'getLichBacSi']);
    Route::get('/lich-lam-viec/ngay/{ngay}', [LichLamViecController::class, 'getLichNgay']);
    Route::get('/lich-lam-viec/ca/{maCa}', [LichLamViecController::class, 'getLichCa']);

    // ==================== PHÒNG KHÁM ====================
    Route::get('/phong-kham', [PhongKhamController::class, 'index']);
    Route::get('/phong-kham/danh-sach', [PhongKhamController::class, 'getAll']);
    Route::get('/phong-kham/khu/danh-sach', [PhongKhamController::class, 'getKhuList']);
    Route::post('/phong-kham/khu/tao-moi', [PhongKhamController::class, 'createKhu']);
    Route::get('/phong-kham/thong-ke', [PhongKhamController::class, 'getStatistics']);
    Route::get('/phong-kham/trong', [PhongKhamController::class, 'getPhongTrong']);
    Route::get('/phong-kham/dang-su-dung', [PhongKhamController::class, 'getPhongDangSuDung']);
    Route::get('/phong-kham/khu/{khu}', [PhongKhamController::class, 'getPhongTheoKhu']);
    Route::get('/phong-kham/{id}', [PhongKhamController::class, 'show']);
    Route::get('/phong-kham/{id}/lich-su', [PhongKhamController::class, 'getLichSu']);
    Route::get('/phong-kham/{id}/trang-thai', [PhongKhamController::class, 'checkStatus']);
    Route::post('/phong-kham', [PhongKhamController::class, 'store']);
    Route::put('/phong-kham/{id}', [PhongKhamController::class, 'update']);
    Route::delete('/phong-kham/{id}', [PhongKhamController::class, 'destroy']);

    // ==================== QUẢN LÝ PHÒNG BỆNH & GIƯỜNG NỘI TRÚ ====================
    Route::get('/phong-benh', [PhongBenhController::class, 'index']);
    Route::post('/phong-benh', [PhongBenhController::class, 'store']);
    Route::post('/phong-benh/{maPhong}/giuong', [PhongBenhController::class, 'addBed']);
    Route::patch('/giuong-benh/{maGiuong}/trang-thai', [PhongBenhController::class, 'updateBedStatus']);

    // ==================== DASHBOARD ====================
    Route::get('/dashboard-stats', [DashboardController::class, 'dashboardStats']);
    Route::get('/doctor-schedules', [DashboardController::class, 'doctorSchedules']);

    // ==================== QUẢN LÝ BỆNH NHÂN ====================
    Route::get('/benh-nhan', [BenhNhanController::class, 'index']);
    Route::patch('/benh-nhan/{id}/dinh-danh', [PatientExtrasController::class, 'adminUpdatePatientIdentity']);
    Route::get('/danh-gia', [PatientExtrasController::class, 'adminDanhGiaIndex']);
    Route::get('/tu-van', [PatientExtrasController::class, 'adminTuVanIndex']);
    Route::post('/tu-van/tu-dong-phan-bo', [PatientExtrasController::class, 'adminTuVanAutoDistribute']);
    Route::patch('/tu-van/{id}/phan-cong', [PatientExtrasController::class, 'adminTuVanAssign']);
    Route::post('/banners', [BannerController::class, 'store']);
    Route::post('/banners/{id}', [BannerController::class, 'update']);
    Route::delete('/banners/{id}', [BannerController::class, 'destroy']);
    Route::get('/nghi-phep-doi-ca', [BacSiFeatureController::class, 'adminLeaveIndex']);
    Route::post('/nghi-phep-doi-ca/{id}/duyet', [BacSiFeatureController::class, 'adminLeaveApprove']);
    Route::post('/khu-dieu-tri', [DepartmentZoneController::class, 'saveZone']);
    Route::patch('/phong-benh/{maPhong}/khu', [DepartmentZoneController::class, 'assignRoomZone']);
    Route::patch('/y-ta/{maTaiKhoan}/phan-khu', [DepartmentZoneController::class, 'adminAssignNurseZone']);
    Route::get('/bac-si-hieu-suat', [DepartmentZoneController::class, 'adminDoctorsPerformanceIndex']);
    Route::get('/bac-si/{maBacSi}/hieu-suat', [DepartmentZoneController::class, 'adminDoctorPerformanceDetail']);
    Route::get('/benh-nhan/{id}', [BenhNhanController::class, 'show']);
    Route::patch('/benh-nhan/{id}/trang-thai', [BenhNhanController::class, 'updateStatus']);
    Route::delete('/benh-nhan/{id}', [BenhNhanController::class, 'destroy']);

    // ==================== THỐNG KÊ BÁO CÁO ====================
    Route::get('/statistics', [StatisticsController::class, 'overview']);
    Route::get('/audit-logs', [AuditLogController::class, 'index']);

    // ==================== VẬN HÀNH ADMIN: TÀI CHÍNH, HOÀN TIỀN, GÓI KHÁM, CẤU HÌNH GPS & KHUÔN MẶT ====================
    Route::get('/tai-chinh/hoa-don', [AdminOperationsController::class, 'invoices']);
    Route::get('/tai-chinh/doanh-thu-chi-tiet', [AdminOperationsController::class, 'revenueBreakdown']);
    Route::get('/tai-chinh/hoan-tien', [AdminOperationsController::class, 'refunds']);
    Route::post('/tai-chinh/hoan-tien/{id}/duyet', [AdminOperationsController::class, 'approveRefund']);
    Route::post('/nhan-vien/{maTaiKhoan}/dang-xuat-tu-xa', [AdminOperationsController::class, 'revokeStaffSession']);
    Route::get('/goi-kham', [AdminOperationsController::class, 'packagesIndex']);
    Route::post('/goi-kham', [AdminOperationsController::class, 'packageStore']);
    Route::put('/goi-kham/{id}', [AdminOperationsController::class, 'packageUpdate']);
    Route::patch('/goi-kham/{id}/toggle', [AdminOperationsController::class, 'packageToggle']);
    Route::get('/cau-hinh-benh-vien', [AdminOperationsController::class, 'hospitalConfigShow']);
    Route::put('/cau-hinh-benh-vien', [AdminOperationsController::class, 'hospitalConfigUpdate']);
    Route::delete('/khuon-mat/{maTaiKhoan}', [AdminOperationsController::class, 'resetStaffFace']);
    Route::post('/chinh-sach-dat-lich', [ChinhSachVaTaiKhamController::class, 'upsertPolicy']);
    Route::post('/thong-bao/phat', [ThongBaoController::class, 'broadcast']);

    // ==================== QUẢN LÝ THU NGÂN ====================
    Route::get('/thu-ngan', [ThuNganController::class, 'index']);
    Route::post('/thu-ngan', [ThuNganController::class, 'store']);
    Route::get('/thu-ngan/{id}', [ThuNganController::class, 'show']);
    Route::put('/thu-ngan/{id}', [ThuNganController::class, 'update']);
    Route::patch('/thu-ngan/{id}/trang-thai', [ThuNganController::class, 'updateStatus']);
    Route::delete('/thu-ngan/{id}', [ThuNganController::class, 'destroy']);
    Route::patch('/thu-ngan/{id}/reset-mat-khau', [ThuNganController::class, 'resetPassword']);

    // ==================== QUẢN LÝ NHÂN SỰ TOÀN VIỆN ====================
    Route::get('/nhan-vien/dashboard', [NhanVienController::class, 'dashboard']);
    Route::get('/nhan-vien', [NhanVienController::class, 'index']);
    Route::post('/nhan-vien', [NhanVienController::class, 'store']);
    Route::put('/nhan-vien/{maTaiKhoan}', [NhanVienController::class, 'update']);
    Route::patch('/nhan-vien/{maTaiKhoan}/trang-thai', [NhanVienController::class, 'updateStatus']);
    Route::patch('/nhan-vien/{maTaiKhoan}/reset-mat-khau', [NhanVienController::class, 'resetPassword']);
    Route::patch('/tai-khoan/{maTaiKhoan}/quyen-chinh-sua', [PortalProfileController::class, 'toggleEditPermission']);
    Route::post('/tai-khoan/quyen-chinh-sua-hang-loat', [PortalProfileController::class, 'bulkEditPermission']);
    Route::post('/bac-si/{maBacSi}/anh', [PortalProfileController::class, 'uploadDoctorPhoto']);

    // ==================== CHẤM CÔNG & BẢNG LƯƠNG KPI ====================
    Route::get('/cham-cong', [ChamCongLuongController::class, 'adminAttendance']);
    Route::post('/cham-cong/duyet-tat-ca', [ChamCongLuongController::class, 'adminApproveAllAttendance']);
    Route::post('/cham-cong/{id}/duyet', [ChamCongLuongController::class, 'adminApproveAttendance']);
    Route::get('/luong/cau-hinh', [ChamCongLuongController::class, 'salaryConfigs']);
    Route::put('/luong/cau-hinh/{maTaiKhoan}', [ChamCongLuongController::class, 'updateSalaryConfig']);
    Route::post('/luong/tinh-bang-luong', [ChamCongLuongController::class, 'calculatePayroll']);
    Route::get('/luong/bang-luong', [ChamCongLuongController::class, 'payrollList']);
    Route::patch('/luong/bang-luong/{id}/trang-thai', [ChamCongLuongController::class, 'updatePayrollStatus']);

    // ==================== NGÀY LỄ & MẪU LỊCH TUẦN ====================
    Route::get('/ngay-le', [SlotController::class, 'holidays']);
    Route::post('/ngay-le', [SlotController::class, 'storeHoliday']);
    Route::delete('/ngay-le/{id}', [SlotController::class, 'deleteHoliday']);
    Route::get('/mau-lich-tuan', [SlotController::class, 'weeklyTemplates']);
    Route::post('/mau-lich-tuan', [SlotController::class, 'storeWeeklyTemplate']);
    Route::patch('/mau-lich-tuan/{id}/toggle', [SlotController::class, 'toggleWeeklyTemplate']);
    Route::delete('/mau-lich-tuan/{id}', [SlotController::class, 'deleteWeeklyTemplate']);
    Route::post('/sinh-lich-tuan', [SlotController::class, 'generateWeekly']);
});

Route::get('/hospital/location', [ChamCongLuongController::class, 'hospitalLocation']);

Route::prefix('nhan-vien')->middleware('auth.token:admin,bacsi,yta,checkin,duocsi,ktv_xn,ktv_cdha,thungan')->group(function () {
    Route::get('/khuon-mat/trang-thai', [ChamCongLuongController::class, 'faceStatus']);
    Route::post('/khuon-mat/dang-ky', [ChamCongLuongController::class, 'enrollFace']);
    Route::post('/cham-cong/check-in', [ChamCongLuongController::class, 'checkIn']);
    Route::post('/cham-cong/check-out', [ChamCongLuongController::class, 'checkOut']);
    Route::get('/cham-cong/hom-nay', [ChamCongLuongController::class, 'myAttendance']);
    Route::get('/phieu-luong', [ChamCongLuongController::class, 'myPayslips']);
});

Route::prefix('bacsi')->middleware('auth.token:bacsi')->group(function () {
    Route::post('/hang-doi/goi-tiep-theo', [QueueController::class, 'callNext']);
    Route::post('/hang-doi/{maLichKham}/vang-mat', [QueueController::class, 'markNoShow']);
    Route::get('/lich-kham', [BacSiLichKhamController::class, 'index']);
    Route::patch('/lich-kham/{maLichKham}/status', [BacSiLichKhamController::class, 'updateStatus']);
    Route::patch('/lich-kham/{maLichKham}/tiep-nhan', [BacSiLichKhamController::class, 'tiepNhanBenhNhan']);
    Route::get('/lich-kham/{maLichKham}/tiep-nhan-status', [BacSiLichKhamController::class, 'getTiepNhanStatus']);
    Route::get('/benh', [BacSiLichKhamController::class, 'getBenhList']);
    Route::get('/benh-nhan', [BacSiLichKhamController::class, 'searchPatients']);
    Route::get('/benh-nhan/{maBenhNhan}/tong-hop', [BacSiLichKhamController::class, 'patientProfile360']);
    Route::get('/benh/{maBenh}/dich-vu', [BacSiLichKhamController::class, 'getServicesByBenh']);
    Route::post('/ket-luan', [BacSiLichKhamController::class, 'ketLuanKham']);
    Route::post('/ho-so/{maLichKham}/lock', [HoSoBenhAnController::class, 'lock']);
    Route::post('/ho-so/{maLichKham}/unlock', [HoSoBenhAnController::class, 'unlock']);
    Route::post('/ho-so/{maLichKham}/ky', [HoSoBenhAnController::class, 'sign']);
    Route::post('/ho-so/{maLichKham}/bo-sung', [HoSoBenhAnController::class, 'addAddendum']);
    Route::get('/ho-so/{maLichKham}/bo-sung', [HoSoBenhAnController::class, 'listAddendums']);
    Route::get('/thuoc', [ThuocController::class, 'index']);

    // ==================== HOÁ ĐƠN ====================
    Route::get('/hoa-don/{maLichKham}', [BacSiLichKhamController::class, 'getHoaDon']);
    Route::get('/invoices-today', [BacSiLichKhamController::class, 'getAllInvoicesToday']);

    // ==================== PHIẾU CHỈ ĐỊNH ====================
    Route::get('/testing-doctors/{maLichKham}', [BacSiLichKhamController::class, 'getTestingDoctors']);
    Route::get('/all-services', [BacSiLichKhamController::class, 'getAllServices']);
    Route::post('/tao-phieu-chi-dinh', [BacSiLichKhamController::class, 'taoPhieuChiDinh']);
    Route::get('/phieu-chi-dinh-cua-toi', [BacSiLichKhamController::class, 'phieuChiDinhCuaToi']);
    Route::patch('/phieu-chi-dinh/{maPhieu}/tiep-nhan', [BacSiLichKhamController::class, 'tiepNhanPhieuChiDinh']);
    Route::post('/phieu-chi-dinh/{maPhieu}/hoan-tat', [BacSiLichKhamController::class, 'hoanTatPhieuChiDinh']);
    Route::post('/phieu-chi-dinh/{maPhieu}/acknowledge', [BacSiLichKhamController::class, 'acknowledgeCritical']);
    Route::get('/critical-alerts', [BacSiLichKhamController::class, 'criticalAlerts']);
    Route::get('/cls-updates', [BacSiLichKhamController::class, 'clsUpdates']);
    Route::post('/phieu-chi-dinh/{maChiTietPhieu}/danh-gia', [BacSiLichKhamController::class, 'evaluateClsResult']);
    Route::patch('/lich-kham/{maLichKham}/tiep-tuc-kham', [BacSiLichKhamController::class, 'tiepTucKhamSauXn']);
    Route::get('/ho-so/{maLichKham}', [HoSoBenhAnController::class, 'showRecord']);
    Route::get('/ho-so/{maLichKham}/in-benh-an', [HoSoBenhAnController::class, 'printData']);
    Route::get('/khoa', [HoSoBenhAnController::class, 'departments']);
    Route::post('/ho-so/{maLichKham}/chuyen-khoa', [HoSoBenhAnController::class, 'transferDepartment']);
    Route::get('/mau-nhanh', [BacSiFeatureController::class, 'templatesIndex']);
    Route::post('/mau-nhanh', [BacSiFeatureController::class, 'templatesStore']);
    Route::delete('/mau-nhanh/{id}', [BacSiFeatureController::class, 'templatesDestroy']);
    Route::post('/cdss/kiem-tra-don', [BacSiFeatureController::class, 'checkPrescriptionSafety']);
    Route::get('/benh-nhan/{maBenhNhan}/lich-su-chuyen-mon', [BacSiFeatureController::class, 'patientClinicalHistory']);
    Route::get('/thong-ke-ca-nhan', [BacSiFeatureController::class, 'personalStats']);
    Route::get('/nghi-phep-doi-ca', [BacSiFeatureController::class, 'leaveRequestsIndex']);
    Route::get('/nghi-phep-doi-ca/benh-nhan-anh-huong', [BacSiFeatureController::class, 'leaveAffectedPatients']);
    Route::post('/nghi-phep-doi-ca', [BacSiFeatureController::class, 'leaveRequestsStore']);
    Route::delete('/nghi-phep-doi-ca/{id}', [BacSiFeatureController::class, 'leaveRequestsDestroy']);
    Route::get('/truong-khoa/cham-cong', [DepartmentZoneController::class, 'chiefAttendanceIndex']);
    Route::post('/truong-khoa/cham-cong/duyet-tat-ca', [DepartmentZoneController::class, 'chiefApproveAllAttendance']);
    Route::post('/truong-khoa/cham-cong/{id}/duyet', [DepartmentZoneController::class, 'chiefApproveAttendance']);
    Route::post('/truong-khoa/nghi-phep/{id}/duyet', [DepartmentZoneController::class, 'chiefApproveLeave']);
    Route::post('/truong-khoa/lich-truc/chia-deu', [DepartmentZoneController::class, 'chiefAutoBalanceDuty']);
    Route::post('/truong-khoa/lich-truc', [DepartmentZoneController::class, 'chiefAssignDuty']);
    Route::delete('/truong-khoa/lich-truc/{id}', [DepartmentZoneController::class, 'chiefDeleteDuty']);
    Route::get('/truong-khoa/lich-lam-viec', [DepartmentZoneController::class, 'chiefWorkSchedulesIndex']);
    Route::post('/truong-khoa/lich-lam-viec', [DepartmentZoneController::class, 'chiefWorkScheduleStore']);
    Route::post('/truong-khoa/lich-lam-viec/tao-nhanh', [DepartmentZoneController::class, 'chiefWorkScheduleBulk']);
    Route::post('/truong-khoa/lich-lam-viec/sao-chep-tuan', [DepartmentZoneController::class, 'chiefWorkScheduleCopyWeek']);
    Route::patch('/truong-khoa/lich-lam-viec/{id}/doi-bac-si', [DepartmentZoneController::class, 'chiefWorkScheduleSwapDoctor']);
    Route::post('/truong-khoa/lich-lam-viec/{id}/block', [DepartmentZoneController::class, 'chiefWorkScheduleBlock']);
    Route::delete('/truong-khoa/lich-lam-viec/{id}', [DepartmentZoneController::class, 'chiefWorkScheduleDestroy']);
});

Route::middleware('auth.token:bacsi,admin')->group(function () {
    Route::get('/lich-kham/doctor-schedule', [BenhNhanLichKhamController::class, 'getDoctorSchedule']);
    Route::get('/bacsi/tu-van', [PatientExtrasController::class, 'doctorTuVanIndex']);
    Route::post('/bacsi/tu-van/{id}/tra-loi', [PatientExtrasController::class, 'doctorTuVanReply']);
});

Route::get('/khu-dieu-tri', [DepartmentZoneController::class, 'zonesOverview'])
    ->middleware('auth.token:admin,bacsi,yta');

Route::prefix('yta')->middleware('auth.token:yta')->group(function () {
    Route::get('/thong-tin-khu', [DepartmentZoneController::class, 'nurseMyZoneInfo']);
    Route::get('/danh-sach-cho', [SinhHieuController::class, 'waitingList']);
    Route::post('/sinh-hieu', [SinhHieuController::class, 'upsert']);
    Route::get('/y-lenh-noi-tru', [DepartmentZoneController::class, 'nurseOrdersIndex']);
    Route::post('/y-lenh/{id}/thuc-hien', [DepartmentZoneController::class, 'nurseCompleteOrder']);
});

Route::prefix('duoc')->group(function () {
    Route::get('/thuoc', [KhoDuocController::class, 'danhMucThuoc'])->middleware('auth.token:duocsi,admin');
    Route::get('/don-thuoc-cho', [KhoDuocController::class, 'donThuocCho'])->middleware('auth.token:duocsi');
    Route::post('/nhap-kho', [KhoDuocController::class, 'nhapKho'])->middleware('auth.token:duocsi');
    Route::post('/nhap-kho-phieu', [KhoDuocController::class, 'nhapKhoPhieu'])->middleware('auth.token:duocsi');
    Route::get('/lo-thuoc', [KhoDuocController::class, 'danhSachLo'])->middleware('auth.token:duocsi');
    Route::put('/lo-thuoc/{id}', [KhoDuocController::class, 'capNhatLo'])->middleware('auth.token:duocsi');
    Route::post('/lo-thuoc/{id}/huy-het-han', [KhoDuocController::class, 'huyLoHetHan'])->middleware('auth.token:duocsi');
    Route::get('/canh-bao-ton-kho', [KhoDuocController::class, 'canhBaoTonKho'])->middleware('auth.token:duocsi,admin');
    Route::post('/don-thuoc/{maDonThuoc}/phat-thuoc', [KhoDuocController::class, 'phatThuoc'])->middleware('auth.token:duocsi');
    Route::post('/don-thuoc/{maDonThuoc}/goi-nhan-thuoc', [KhoDuocController::class, 'goiNhanThuoc'])->middleware('auth.token:duocsi');
    Route::post('/don-thuoc/{maDonThuoc}/phan-hoi-bac-si', [KhoDuocController::class, 'phanHoiBacSi'])->middleware('auth.token:duocsi');
    Route::get('/lich-su-xuat-kho', [KhoDuocController::class, 'lichSuXuatKho'])->middleware('auth.token:duocsi,admin');
    Route::get('/don-thuoc/{maDonThuoc}/chi-tiet', [DepartmentZoneController::class, 'pharmacyPrescriptionDetail'])->middleware('auth.token:duocsi');
    Route::get('/y-lenh-noi-tru', [DepartmentZoneController::class, 'pharmacyInpatientOrders'])->middleware('auth.token:duocsi');
    Route::post('/y-lenh-noi-tru/{id}/duyet-xuat', [DepartmentZoneController::class, 'pharmacyApproveInpatientOrder'])->middleware('auth.token:duocsi');
});

Route::prefix('can-lam-sang')->group(function () {
    Route::get('/danh-sach', [CanLamSangController::class, 'danhSachCho'])
        ->middleware('auth.token:ktv_xn,ktv_cdha,bacsi');
    Route::get('/xn/tong-quan', [CanLamSangController::class, 'xnTongQuan'])
        ->middleware('auth.token:ktv_xn,bacsi,admin');
    Route::get('/xn/danh-muc-tao-phieu', [CanLamSangController::class, 'danhMucTaoPhieuXn'])
        ->middleware('auth.token:ktv_xn,checkin,bacsi,admin');
    Route::post('/xn/tao-phieu-rieng', [CanLamSangController::class, 'taoPhieuXetNghiemRieng'])
        ->middleware('auth.token:ktv_xn,checkin,bacsi,admin');
    Route::post('/xn/{maChiTietPhieu}/tiep-nhan-mau', [CanLamSangController::class, 'tiepNhanMau'])
        ->middleware('auth.token:ktv_xn,bacsi');
    Route::post('/xn/{maChiTietPhieu}/tu-choi-mau', [CanLamSangController::class, 'tuChoiMau'])
        ->middleware('auth.token:ktv_xn,bacsi');
    Route::post('/xn/{maChiTietPhieu}/nhap-ket-qua', [CanLamSangController::class, 'nhapKetQuaXn'])
        ->middleware('auth.token:ktv_xn,bacsi');
    Route::post('/xn/{maChiTietPhieu}/nhac-critical', [CanLamSangController::class, 'nhacCriticalValue'])
        ->middleware('auth.token:ktv_xn,bacsi,admin');
    Route::get('/cdha/tong-quan', [CanLamSangController::class, 'cdhaTongQuan'])
        ->middleware('auth.token:ktv_cdha,bacsi,admin');
    Route::get('/cdha/danh-muc-tao-phieu', [CanLamSangController::class, 'danhMucTaoPhieuCdha'])
        ->middleware('auth.token:ktv_cdha,checkin,bacsi,admin');
    Route::post('/cdha/tao-phieu-rieng', [CanLamSangController::class, 'taoPhieuCdhaRieng'])
        ->middleware('auth.token:ktv_cdha,checkin,bacsi,admin');
    Route::post('/cdha/{maChiTietPhieu}/tiep-nhan-chup', [CanLamSangController::class, 'tiepNhanChupCdha'])
        ->middleware('auth.token:ktv_cdha,bacsi');
    Route::post('/cdha/{maChiTietPhieu}/goi-benh-nhan', [CanLamSangController::class, 'goiBenhNhanCdha'])
        ->middleware('auth.token:ktv_cdha,bacsi');
    Route::post('/cdha/{maChiTietPhieu}/upload-ket-qua', [CanLamSangController::class, 'uploadCdha'])
        ->middleware('auth.token:ktv_cdha,bacsi');
    Route::post('/cdha/{maChiTietPhieu}/nhac-doc-phim', [CanLamSangController::class, 'nhacBsDocPhimCdha'])
        ->middleware('auth.token:ktv_cdha,bacsi,admin');
    Route::post('/cdha/{maChiTietPhieu}/ky-doc-phim', [CanLamSangController::class, 'kyDocPhimCdha'])
        ->middleware('auth.token:bacsi');
});

Route::prefix('noi-tru')->group(function () {
    Route::get('/giuong-trong', [NoiTruController::class, 'availableBeds'])
        ->middleware('auth.token:admin,checkin,yta,bacsi');
    Route::get('/danh-sach', [NoiTruController::class, 'index'])
        ->middleware('auth.token:checkin,yta,bacsi,thungan');
    Route::get('/bang-ke-tam-ung', [NoiTruController::class, 'advanceBillingSummary'])
        ->middleware('auth.token:thungan,admin,checkin');
    Route::post('/nhap-vien', [NoiTruController::class, 'admit'])
        ->middleware('auth.token:checkin,bacsi');
    Route::post('/{maNhapVien}/y-lenh', [NoiTruController::class, 'addOrder'])
        ->middleware('auth.token:bacsi');
    Route::post('/{maNhapVien}/theo-doi', [NoiTruController::class, 'addMonitoringNote'])
        ->middleware('auth.token:yta,bacsi');
    Route::post('/{maNhapVien}/xuat-vien', [NoiTruController::class, 'discharge'])
        ->middleware('auth.token:bacsi');
    Route::post('/{maNhapVien}/chuyen-giuong', [NoiTruController::class, 'transferBed'])
        ->middleware('auth.token:bacsi,yta');
    Route::post('/giuong/{maGiuong}/hoan-tat-ve-sinh', [NoiTruController::class, 'markBedReady'])
        ->middleware('auth.token:yta,checkin');
    Route::get('/lich-truc', [NoiTruController::class, 'dutyRoster'])
        ->middleware('auth.token:admin,bacsi,yta,ktv_xn,ktv_cdha,duocsi,thungan,checkin');
    Route::post('/lich-truc', [NoiTruController::class, 'assignDuty'])
        ->middleware('auth.token:admin,bacsi');
    Route::post('/lich-truc/{id}/xac-nhan', [NoiTruController::class, 'confirmDuty'])
        ->middleware('auth.token:bacsi,yta,ktv_xn,ktv_cdha,duocsi,thungan,checkin');
    Route::delete('/lich-truc/{id}', [NoiTruController::class, 'deleteDuty'])
        ->middleware('auth.token:admin');
    Route::post('/{maNhapVien}/tam-ung', [NoiTruController::class, 'addAdvancePayment'])
        ->middleware('auth.token:thungan,checkin');
    Route::post('/{maNhapVien}/quyet-toan', [NoiTruController::class, 'settleInpatient'])
        ->middleware('auth.token:thungan');
    Route::get('/{maNhapVien}/nhat-ky', [BacSiFeatureController::class, 'inpatientNotesIndex'])
        ->middleware('auth.token:bacsi,yta');
    Route::post('/{maNhapVien}/nhat-ky', [BacSiFeatureController::class, 'inpatientNotesStore'])
        ->middleware('auth.token:bacsi');
});

Route::prefix('cap-cuu')->group(function () {
    Route::get('/danh-sach', [CapCuuController::class, 'index'])
        ->middleware('auth.token:yta,bacsi,checkin');
    Route::post('/tiep-nhan', [CapCuuController::class, 'intake'])
        ->middleware('auth.token:yta,bacsi,checkin');
    Route::patch('/{id}/bo-sung-danh-tinh', [CapCuuController::class, 'identifyPatient'])
        ->middleware('auth.token:yta,bacsi,checkin');
    Route::patch('/{id}/sinh-hieu', [CapCuuController::class, 'updateVitalsAndCare'])
        ->middleware('auth.token:yta,bacsi');
    Route::post('/{id}/xu-tri', [CapCuuController::class, 'updateOutcome'])
        ->middleware('auth.token:bacsi');
});

Route::get('/tai-chinh/hoa-don/{maHoaDon}/dong-tien', [AdminOperationsController::class, 'invoiceCashflowDetail'])
    ->middleware('auth.token:admin,thungan');

Route::prefix('cashier')->middleware('auth.token:thungan')->group(function () {
    Route::get('/unpaid-invoices', [HoaDonController::class, 'getUnpaidInvoices']);
    Route::get('/today-statistics', [HoaDonController::class, 'getTodayStatistics']);
    Route::get('/all-invoices', [HoaDonController::class, 'getAllInvoices']);
    Route::get('/invoices/{maHoaDon}/chi-tiet', [DepartmentZoneController::class, 'cashierInvoiceDetail']);
    Route::get('/luong/bang-luong', [ChamCongLuongController::class, 'payrollList']);
    Route::get('/luong/cau-hinh', [ChamCongLuongController::class, 'salaryConfigs']);
    Route::put('/luong/cau-hinh/{maTaiKhoan}', [ChamCongLuongController::class, 'updateSalaryConfig']);
    Route::patch('/luong/bang-luong/{id}/trang-thai', [ChamCongLuongController::class, 'cashierUpdatePayrollStatus']);
    Route::post('/invoices/{maHoaDon}/mark-paid', [HoaDonController::class, 'markInvoicePaid']);
    Route::post('/invoices/{maHoaDon}/ap-dung-bhyt', [BHYTController::class, 'applyToInvoice']);
    Route::get('/bhyt/quyet-toan-preview', [BHYTController::class, 'previewXml']);
    Route::get('/bhyt/quyet-toan-xml', [BHYTController::class, 'exportXml']);
    Route::get('/hoa-don-lich-su', [AdminOperationsController::class, 'invoices']);
    Route::get('/hoan-tien', [AdminOperationsController::class, 'refunds']);
    Route::post('/hoan-tien/{id}/duyet', [AdminOperationsController::class, 'approveRefund']);
});

Route::prefix('vnpay')->group(function () {
    Route::post('/create-payment', [VNPayController::class, 'createPayment'])->middleware('auth.token');
    Route::get('/return', [VNPayController::class, 'handleReturn']);
    Route::match(['get', 'post'], '/ipn', [VNPayController::class, 'handleIPN']);
    Route::post('/verify-payment', [VNPayController::class, 'verifyPayment'])->middleware('auth.token');
});

Route::prefix('payos')->group(function () {
    Route::post('/create-payment', [PayOSController::class, 'createPayment'])->middleware('auth.token');
    Route::post('/verify-payment', [PayOSController::class, 'verifyPayment'])->middleware('auth.token');
    Route::get('/return', [PayOSController::class, 'handleReturn']);
    Route::get('/cancel', [PayOSController::class, 'handleCancel']);
    Route::post('/webhook', [PayOSController::class, 'handleWebhook']);
    Route::get('/sandbox/{orderCode}', [PayOSController::class, 'sandboxCheckout']);
    Route::post('/sandbox/{orderCode}/confirm', [PayOSController::class, 'sandboxConfirm']);
});
