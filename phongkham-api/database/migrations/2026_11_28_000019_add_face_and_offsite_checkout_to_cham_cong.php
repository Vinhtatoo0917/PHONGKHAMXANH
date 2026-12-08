<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'anh_checkin')) {
                $table->string('anh_checkin', 255)->nullable()->after('trong_pham_vi');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'da_xac_thuc_khuon_mat')) {
                $table->boolean('da_xac_thuc_khuon_mat')->default(false)->after('anh_checkin');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'vi_do_checkout')) {
                $table->double('vi_do_checkout')->nullable()->after('gio_checkout');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'kinh_do_checkout')) {
                $table->double('kinh_do_checkout')->nullable()->after('vi_do_checkout');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'khoang_cach_checkout_m')) {
                $table->double('khoang_cach_checkout_m')->nullable()->after('kinh_do_checkout');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'checkout_ngoai_vi_tri')) {
                $table->boolean('checkout_ngoai_vi_tri')->default(false)->after('khoang_cach_checkout_m');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'ly_do_ra_ngoai')) {
                $table->string('ly_do_ra_ngoai', 500)->nullable()->after('checkout_ngoai_vi_tri');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'anh_checkout')) {
                $table->string('anh_checkout', 255)->nullable()->after('ly_do_ra_ngoai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            $cols = ['anh_checkin', 'da_xac_thuc_khuon_mat', 'vi_do_checkout', 'kinh_do_checkout', 'khoang_cach_checkout_m', 'checkout_ngoai_vi_tri', 'ly_do_ra_ngoai', 'anh_checkout'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('cham_cong_nhan_vien', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
