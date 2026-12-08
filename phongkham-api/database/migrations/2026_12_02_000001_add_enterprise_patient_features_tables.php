<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ho_so_giay_to_bhyt')) {
            Schema::create('ho_so_giay_to_bhyt', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('MaLichKham')->nullable()->index();
                $table->string('loai_giay_to', 40)->default('the_bhyt'); // the_bhyt, giay_chuyen_tuyen, cccd
                $table->string('so_the_bhyt', 40)->nullable();
                $table->string('noi_dk_kcb', 150)->nullable();
                $table->string('duong_dan_file', 255);
                $table->string('trang_thai', 30)->default('cho_duyet'); // cho_duyet, da_duyet, tu_choi
                $table->string('ghi_chu_duyet', 255)->nullable();
                $table->unsignedBigInteger('nguoi_duyet_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('goi_kham')) {
            Schema::create('goi_kham', function (Blueprint $table) {
                $table->id();
                $table->string('ma_goi', 40)->unique();
                $table->string('ten_goi', 180);
                $table->string('loai_goi', 40)->default('tong_quat'); // tong_quat, tam_soat, tiem_chung, thai_san
                $table->text('mo_ta')->nullable();
                $table->json('danh_sach_dich_vu')->nullable();
                $table->decimal('gia_goi', 12, 2)->default(0);
                $table->decimal('gia_goc', 12, 2)->default(0);
                $table->boolean('kich_hoat')->default(true);
                $table->timestamps();
            });

            DB::table('goi_kham')->insert([
                [
                    'ma_goi' => 'GOI-TQ-01',
                    'ten_goi' => 'Gói Khám Sức Khỏe Tổng Quát Tiêu Chuẩn',
                    'loai_goi' => 'tong_quat',
                    'mo_ta' => 'Kiểm tra toàn diện chức năng gan, thận, mỡ máu, đường huyết, tổng phân tích nước tiểu, X-quang phổi và siêu âm ổ bụng.',
                    'danh_sach_dich_vu' => json_encode(['Khám Nội tổng quát', 'Công thức máu (CBC)', 'Đường huyết đói', 'Men gan AST/ALT', 'Siêu âm ổ bụng tổng quát', 'X-quang ngực thẳng']),
                    'gia_goi' => 1450000,
                    'gia_goc' => 1850000,
                    'kich_hoat' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ma_goi' => 'GOI-TS-02',
                    'ten_goi' => 'Gói Tầm Soát Tim Mạch & Tiểu Đường Chuyên Sâu',
                    'loai_goi' => 'tam_soat',
                    'mo_ta' => 'Đánh giá nguy cơ đột quỵ, rối loạn lipid máu, HbA1c, điện tâm đồ và siêu âm tim Doppler màu.',
                    'danh_sach_dich_vu' => json_encode(['Khám Tim mạch', 'Định lượng HbA1c', 'Bộ mỡ máu 4 chỉ số', 'Điện tâm đồ (ECG)', 'Siêu âm tim Doppler']),
                    'gia_goi' => 1950000,
                    'gia_goc' => 2400000,
                    'kich_hoat' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ma_goi' => 'GOI-TC-03',
                    'ten_goi' => 'Gói Tiêm Chủng Phòng Bệnh Người Lớn',
                    'loai_goi' => 'tiem_chung',
                    'mo_ta' => 'Khám sàng lọc trước tiêm, tiêm vắc-xin Cúm tứ giá + Viêm gan B và theo dõi sau tiêm 30 phút.',
                    'danh_sach_dich_vu' => json_encode(['Khám sàng lọc tiêm chủng', 'Vắc-xin Cúm tứ giá', 'Vắc-xin Viêm gan B', 'Sổ theo dõi tiêm chủng điện tử']),
                    'gia_goi' => 790000,
                    'gia_goc' => 950000,
                    'kich_hoat' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ma_goi' => 'GOI-THAI-04',
                    'ten_goi' => 'Gói Khám Thai Định Kỳ Tam Cá Nguyệt',
                    'loai_goi' => 'thai_san',
                    'mo_ta' => 'Theo dõi sức khỏe mẹ và bé với siêu âm thai 4D, xét nghiệm máu, nước tiểu và tư vấn dinh dưỡng sản khoa.',
                    'danh_sach_dich_vu' => json_encode(['Khám Sản khoa', 'Siêu âm thai 4D', 'Tổng phân tích nước tiểu', 'Xét nghiệm sắt & canxi']),
                    'gia_goi' => 1250000,
                    'gia_goc' => 1550000,
                    'kich_hoat' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (!Schema::hasTable('dang_ky_goi_kham')) {
            Schema::create('dang_ky_goi_kham', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('goi_kham_id')->index();
                $table->date('ngay_kham_du_kien');
                $table->string('ghi_chu', 255)->nullable();
                $table->decimal('tong_tien', 12, 2)->default(0);
                $table->string('trang_thai', 30)->default('cho_thanh_toan'); // cho_thanh_toan, da_xac_nhan, hoan_thanh, da_huy
                $table->unsignedBigInteger('MaHoaDon')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('yeu_cau_hoan_tien')) {
            Schema::create('yeu_cau_hoan_tien', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('MaLichKham')->nullable()->index();
                $table->unsignedBigInteger('MaHoaDon')->nullable()->index();
                $table->decimal('so_tien', 12, 2)->default(0);
                $table->string('ly_do', 255)->nullable();
                $table->string('ngan_hang', 100);
                $table->string('so_tai_khoan', 50);
                $table->string('ten_chu_tk', 120);
                $table->string('trang_thai', 30)->default('cho_xu_ly'); // cho_xu_ly, dang_xu_ly, da_hoan_tien, tu_choi
                $table->string('ghi_chu_thu_ngan', 255)->nullable();
                $table->timestamp('thoi_diem_hoan')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('don_giao_thuoc')) {
            Schema::create('don_giao_thuoc', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('MaLichKham')->nullable()->index();
                $table->unsignedBigInteger('MaToaThuoc')->index();
                $table->string('hinh_thuc', 30)->default('nhan_tai_quay'); // nhan_tai_quay, giao_tan_nha
                $table->string('dia_chi_giao', 255)->nullable();
                $table->string('sdt_nhan', 20)->nullable();
                $table->string('quay_nhan', 50)->nullable();
                $table->string('trang_thai', 30)->default('cho_soan'); // cho_soan, dang_soan, san_sang_tai_quay, dang_giao, da_nhan, da_huy
                $table->decimal('phi_giao_hang', 10, 2)->default(0);
                $table->string('ghi_chu', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('lich_tu_van_video')) {
            Schema::create('lich_tu_van_video', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('MaBacSi')->index();
                $table->date('ngay_hen');
                $table->string('gio_bat_dau', 10);
                $table->string('ly_do_kham', 500)->nullable();
                $table->string('room_code', 80)->unique();
                $table->string('join_url', 255);
                $table->string('trang_thai', 30)->default('san_sang'); // cho_xac_nhan, san_sang, dang_goi, hoan_thanh, da_huy
                $table->text('ket_luan_bs')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tam_ung_noi_tru')) {
            Schema::create('tam_ung_noi_tru', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('MaBenhNhan')->index();
                $table->unsignedBigInteger('ma_nhap_vien')->index();
                $table->decimal('so_tien', 12, 2);
                $table->string('phuong_thuc', 30)->default('vietqr'); // vnpay, vietqr, cash
                $table->string('trang_thai', 30)->default('pending'); // pending, paid, cancelled
                $table->unsignedBigInteger('MaHoaDon')->nullable()->index();
                $table->string('ghi_chu', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tam_ung_noi_tru');
        Schema::dropIfExists('lich_tu_van_video');
        Schema::dropIfExists('don_giao_thuoc');
        Schema::dropIfExists('yeu_cau_hoan_tien');
        Schema::dropIfExists('dang_ky_goi_kham');
        Schema::dropIfExists('goi_kham');
        Schema::dropIfExists('ho_so_giay_to_bhyt');
    }
};
