<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TodayDemoSeeder extends Seeder
{
    public function run(): void
    {
        $today = today()->toDateString();
        $now = now();

        $docs = DB::table('bacsi')->orderBy('MaBacSi')->limit(3)->get();
        $patients = DB::table('benhnhan')->whereNull('deleted_at')->orderBy('MaBenhNhan')->limit(6)->get();
        $phongId = DB::table('phongkham')->value('MaPhong') ?? 1;
        $caSang = DB::table('cakham')->orderBy('MaCa')->value('MaCa') ?? 1;
        $benhId = DB::table('benh')->value('MaBenh') ?? 1;
        $thuocIds = DB::table('thuoc')->limit(3)->pluck('MaThuoc')->toArray();
        $xnSvc = DB::table('dichvu')->where('loai_dich_vu', 'xet_nghiem')->value('MaDichVu')
            ?? DB::table('dichvu')->value('MaDichVu');
        $cdhaSvc = DB::table('dichvu')->where('loai_dich_vu', 'cdha')->value('MaDichVu')
            ?? $xnSvc;

        if ($docs->isEmpty() || $patients->isEmpty()) {
            return;
        }

        // 1. Đảm bảo các bác sĩ đều có lịch làm việc hôm nay
        $llvIds = [];
        foreach ($docs as $idx => $doc) {
            $existing = DB::table('lichlamviec')
                ->where('MaBacSi', $doc->MaBacSi)
                ->whereDate('Ngay', $today)
                ->where('MaCa', $caSang)
                ->first();

            if ($existing) {
                $llvIds[$doc->MaBacSi] = $existing->MaLichLamViec;
            } else {
                $llvIds[$doc->MaBacSi] = DB::table('lichlamviec')->insertGetId([
                    'MaBacSi' => $doc->MaBacSi,
                    'Ngay' => $today,
                    'MaCa' => $caSang,
                    'MaPhong' => $phongId + $idx,
                    'trang_thai' => 'hoat_dong',
                    'quota_online' => 25,
                    'quota_quay' => 10,
                    'la_truc_le' => 0,
                ]);
            }
        }

        $doc1 = $docs->first();
        $llv1 = $llvIds[$doc1->MaBacSi];

        // Tránh trùng lặp nếu đã seed hôm nay
        $alreadyToday = DB::table('lichkham')
            ->where('MaLichLamViec', $llv1)
            ->whereNull('deleted_at')
            ->count();

        if ($alreadyToday === 0) {
            $baseStt = 101;
            $cases = [
                // Case 1: Đã check-in + đo sinh hiệu -> sẵn sàng cho Bác sĩ bấm "Gọi số tiếp theo (Phát loa)"
                ['trang_thai' => 'confirmed', 'checkin' => true, 'uu_tien' => 0, 'sinh_hieu' => true, 'cls' => false, 'ket_luan' => false],
                // Case 2: Ưu tiên -> sẵn sàng test hàng đợi ưu tiên 1:2
                ['trang_thai' => 'confirmed', 'checkin' => true, 'uu_tien' => 1, 'sinh_hieu' => true, 'cls' => false, 'ket_luan' => false],
                // Case 3: Đang khám -> sẵn sàng để Bác sĩ nhập chẩn đoán / kê đơn / chỉ định CLS
                ['trang_thai' => 'examining', 'checkin' => true, 'uu_tien' => 0, 'sinh_hieu' => true, 'cls' => false, 'ket_luan' => false],
                // Case 4: Chờ KQ CLS -> có sẵn phiếu XN & CĐHA để KTV nhập kết quả
                ['trang_thai' => 'cho_ket_qua_xn', 'checkin' => true, 'uu_tien' => 0, 'sinh_hieu' => true, 'cls' => true, 'ket_luan' => false],
                // Case 5: Chưa check-in -> sẵn sàng cho Lễ tân check-in & Y tá đo sinh hiệu
                ['trang_thai' => 'confirmed', 'checkin' => false, 'uu_tien' => 0, 'sinh_hieu' => false, 'cls' => false, 'ket_luan' => false],
                // Case 6: Đã có kết luận nháp + đơn thuốc + hóa đơn chưa thu -> sẵn sàng test Khóa/Ký/In PDF, Thu ngân & Dược sĩ
                ['trang_thai' => 'examining', 'checkin' => true, 'uu_tien' => 0, 'sinh_hieu' => true, 'cls' => false, 'ket_luan' => true],
            ];

            foreach ($cases as $idx => $c) {
                $bn = $patients[$idx % $patients->count()];
                $lkId = DB::table('lichkham')->insertGetId([
                    'MaBenhNhan' => $bn->MaBenhNhan,
                    'MaLichLamViec' => $llv1,
                    'SoThuTu' => $c['checkin'] ? ($baseStt + $idx) : null,
                    'TrangThai' => $c['trang_thai'],
                    'la_uu_tien' => $c['uu_tien'],
                    'doi_tuong_uu_tien' => $c['uu_tien'] ? 'nguoi_cao_tuoi' : null,
                    'ThoiDiemCheckIn' => $c['checkin'] ? $now->copy()->subMinutes(40 - $idx * 5) : null,
                    'bat_dau_kham_luc' => $c['trang_thai'] === 'examining' ? $now->copy()->subMinutes(10) : null,
                ]);

                if ($c['sinh_hieu']) {
                    DB::table('sinh_hieu')->insert([
                        'MaLichKham' => $lkId,
                        'nhiet_do' => 36.8 + ($idx * 0.2),
                        'huyet_ap_tam_thu' => 118 + $idx * 2,
                        'huyet_ap_tam_truong' => 76 + $idx,
                        'nhip_tim' => 78 + $idx * 2,
                        'spo2' => 98,
                        'chieu_cao' => 168,
                        'can_nang' => 64,
                        'bmi' => 22.7,
                        'ly_do_kham' => 'Khám kiểm tra sức khỏe & triệu chứng hô hấp',
                        'thoi_diem_do' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if ($c['cls'] && $xnSvc) {
                    $phieuId = DB::table('phieuchidinh')->insertGetId([
                        'MaLichKham' => $lkId,
                        'MaBacSi' => $doc1->MaBacSi,
                        'NgayChiDinh' => $now->copy()->subMinutes(15),
                        'TrangThai' => 'ChoThucHien',
                        'GhiChu' => 'Kiểm tra công thức máu & X-Quang ngực thẳng',
                    ]);
                    DB::table('chitietphieuchidinh')->insert([
                        ['MaPhieu' => $phieuId, 'MaDichVu' => $xnSvc, 'TrangThai' => 'pending', 'trang_thai_ket_qua' => 'cho_thuc_hien'],
                        ['MaPhieu' => $phieuId, 'MaDichVu' => $cdhaSvc, 'TrangThai' => 'pending', 'trang_thai_ket_qua' => 'cho_thuc_hien'],
                    ]);
                }

                if ($c['ket_luan']) {
                    DB::table('ketluankham')->insert([
                        'MaLichKham' => $lkId,
                        'MaBacSi' => $doc1->MaBacSi,
                        'MaBenh' => $benhId,
                        'ChanDoan' => 'Viêm mũi họng cấp (J00)',
                        'TinhTrang' => 'Tỉnh táo, sinh hiệu ổn định, họng đỏ nhẹ',
                        'HuongDieuTri' => 'Ngoại trú - Kê đơn thuốc',
                        'NgayKetLuan' => $now,
                        'trang_thai' => 'nhap',
                        'ma_icd10_chinh' => 'J00',
                    ]);

                    if (!empty($thuocIds)) {
                        $donId = DB::table('donthuoc')->insertGetId([
                            'MaLichKham' => $lkId,
                            'MaBacSi' => $doc1->MaBacSi,
                            'NgayKe' => $now,
                        ]);
                        DB::table('ct_donthuoc')->insert([
                            'MaDonThuoc' => $donId,
                            'MaThuoc' => $thuocIds[0],
                            'SoLuong' => 10,
                            'LieuDung' => 'Sáng 1 viên, Tối 1 viên sau ăn',
                            'duong_dung' => 'uong',
                            'so_ngay_dung' => 5,
                        ]);
                    }

                    DB::table('hoadon')->insert([
                        'MaLichKham' => $lkId,
                        'MaBenhNhan' => $bn->MaBenhNhan,
                        'TongTien' => 250000,
                        'SoTienPhaiTra' => 250000,
                        'TrangThai' => 'unpaid',
                        'NgayTao' => $now,
                    ]);
                }
            }
        }

        // 2. Chấm công mẫu hôm nay (2026-11-29) tại ĐH Thủ Dầu Một cho toàn bộ nhân viên
        $this->call(HrPayrollDemoSeeder::class);
    }
}
