<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nhan_vien_khuon_mat')) {
            Schema::create('nhan_vien_khuon_mat', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('MaTaiKhoan')->unique();
                $table->string('anh_chuan_url', 500)->nullable();
                // Vector đặc trưng khuôn mặt chuẩn (L2-normalized JSON array) - có thể mã hóa bằng DataCipher ở tầng ứng dụng
                $table->text('face_descriptor');
                $table->unsignedInteger('so_chieu')->default(0);
                $table->timestamp('dang_ky_luc')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'diem_tuong_dong_checkin')) {
                $table->decimal('diem_tuong_dong_checkin', 5, 4)->nullable()->after('da_xac_thuc_khuon_mat');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'diem_tuong_dong_checkout')) {
                $table->decimal('diem_tuong_dong_checkout', 5, 4)->nullable()->after('anh_checkout');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'da_xac_thuc_khuon_mat_checkout')) {
                $table->boolean('da_xac_thuc_khuon_mat_checkout')->default(false)->after('diem_tuong_dong_checkout');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            foreach (['diem_tuong_dong_checkin', 'diem_tuong_dong_checkout', 'da_xac_thuc_khuon_mat_checkout'] as $col) {
                if (Schema::hasColumn('cham_cong_nhan_vien', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('nhan_vien_khuon_mat');
    }
};
