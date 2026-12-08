<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. bacsi.la_truong_khoa (PHẦN 2 & 8.5)
        if (!Schema::hasColumn('bacsi', 'la_truong_khoa')) {
            Schema::table('bacsi', function (Blueprint $table) {
                $table->boolean('la_truong_khoa')->default(false)->after('MaKhoa');
            });
        }

        // 2. ketluankham.la_nhay_cam (RULE-05)
        if (!Schema::hasColumn('ketluankham', 'la_nhay_cam')) {
            Schema::table('ketluankham', function (Blueprint $table) {
                $table->boolean('la_nhay_cam')->default(false);
            });
        }

        // 3. icd10_phu_cua_dot_kham (PHẦN 7.4 & 17.3)
        if (!Schema::hasTable('icd10_phu_cua_dot_kham')) {
            Schema::create('icd10_phu_cua_dot_kham', function (Blueprint $table) {
                $table->id();
                $table->integer('MaKetLuanKham')->index();
                $table->string('ma_icd10', 20)->index();
                $table->string('ten_benh', 255)->nullable();
                $table->timestamps();
                $table->unique(['MaKetLuanKham', 'ma_icd10'], 'icd10_phu_unique');
            });
        }

        // 4. chuyen_khoa_chuyen_vien (PHẦN 7.5)
        if (!Schema::hasTable('chuyen_khoa_chuyen_vien')) {
            Schema::create('chuyen_khoa_chuyen_vien', function (Blueprint $table) {
                $table->id();
                $table->integer('MaLichKham')->index();
                $table->integer('tu_khoa_id')->nullable();
                $table->integer('den_khoa_id')->nullable();
                $table->integer('tu_bac_si_id')->nullable();
                $table->integer('den_bac_si_id')->nullable();
                $table->string('ly_do', 255);
                $table->string('loai', 30)->default('chuyen_khoa'); // chuyen_khoa | chuyen_vien
                $table->string('trang_thai', 30)->default('da_chuyen');
                $table->timestamps();
            });
        }

        // 5. tuong_tac_thuoc & ct_donthuoc.ly_do_override (PHẦN 9.1)
        if (!Schema::hasTable('tuong_tac_thuoc')) {
            Schema::create('tuong_tac_thuoc', function (Blueprint $table) {
                $table->id();
                $table->integer('thuoc_a_id')->index();
                $table->integer('thuoc_b_id')->index();
                $table->string('muc_do', 20)->default('trung_binh'); // nhe | trung_binh | nghiem_trong
                $table->string('mo_ta', 255);
                $table->timestamps();
            });
        }
        if (!Schema::hasColumn('ct_donthuoc', 'ly_do_override')) {
            Schema::table('ct_donthuoc', function (Blueprint $table) {
                $table->string('ly_do_override', 255)->nullable();
            });
        }

        // 6. Quota online/quay, mau_lich_tuan, ngay_nghi_le (PHẦN 3.4 & 3.5)
        Schema::table('lichlamviec', function (Blueprint $table) {
            if (!Schema::hasColumn('lichlamviec', 'quota_online')) {
                $table->unsignedInteger('quota_online')->default(20);
            }
            if (!Schema::hasColumn('lichlamviec', 'quota_quay')) {
                $table->unsignedInteger('quota_quay')->default(10);
            }
            if (!Schema::hasColumn('lichlamviec', 'la_truc_le')) {
                $table->boolean('la_truc_le')->default(false);
            }
        });
        Schema::table('slot_kham', function (Blueprint $table) {
            if (!Schema::hasColumn('slot_kham', 'kenh')) {
                $table->string('kenh', 20)->default('online'); // online | quay
            }
            if (!Schema::hasColumn('slot_kham', 'mo_cho_online_luc')) {
                $table->dateTime('mo_cho_online_luc')->nullable();
            }
        });
        if (!Schema::hasTable('mau_lich_tuan')) {
            Schema::create('mau_lich_tuan', function (Blueprint $table) {
                $table->id();
                $table->integer('MaBacSi')->index();
                $table->unsignedTinyInteger('thu_trong_tuan'); // 1 (Mon) .. 7 (Sun)
                $table->integer('MaCa');
                $table->integer('MaPhong');
                $table->unsignedInteger('quota_online')->default(20);
                $table->unsignedInteger('quota_quay')->default(10);
                $table->boolean('kich_hoat')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('ngay_nghi_le')) {
            Schema::create('ngay_nghi_le', function (Blueprint $table) {
                $table->id();
                $table->date('ngay')->unique();
                $table->string('ten_ngay_le', 150);
                $table->boolean('cho_phep_truc_le')->default(false);
                $table->timestamps();
            });
        }

        // 7. phan_cong_truc 24/7 (PHẦN 10.3)
        if (!Schema::hasTable('phan_cong_truc')) {
            Schema::create('phan_cong_truc', function (Blueprint $table) {
                $table->id();
                $table->integer('MaTaiKhoan')->index();
                $table->integer('MaKhoa')->nullable()->index();
                $table->date('ngay')->index();
                $table->integer('MaCa');
                $table->string('loai_truc', 30)->default('thuong'); // thuong | cuoi_tuan | ngay_le
                $table->boolean('da_xac_nhan')->default(false);
                $table->dateTime('xac_nhan_luc')->nullable();
                $table->timestamps();
                $table->unique(['MaTaiKhoan', 'ngay', 'MaCa'], 'phan_cong_truc_unique');
            });
        }

        // 8. Critical value escalation (PHẦN 8.5) & ma_dvkt TT39 (PHẦN 11.1)
        Schema::table('chitietphieuchidinh', function (Blueprint $table) {
            if (!Schema::hasColumn('chitietphieuchidinh', 'da_escalate_truong_khoa')) {
                $table->boolean('da_escalate_truong_khoa')->default(false);
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'escalate_luc')) {
                $table->dateTime('escalate_luc')->nullable();
            }
        });
        if (!Schema::hasColumn('ct_hoadon', 'ma_dvkt')) {
            Schema::table('ct_hoadon', function (Blueprint $table) {
                $table->string('ma_dvkt', 50)->nullable();
            });
        }

        // Seed 1 trưởng khoa mặc định nếu chưa có
        DB::table('bacsi')->where('MaBacSi', 3)->update(['la_truong_khoa' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('phan_cong_truc');
        Schema::dropIfExists('ngay_nghi_le');
        Schema::dropIfExists('mau_lich_tuan');
        Schema::dropIfExists('tuong_tac_thuoc');
        Schema::dropIfExists('chuyen_khoa_chuyen_vien');
        Schema::dropIfExists('icd10_phu_cua_dot_kham');

        if (Schema::hasColumn('ct_hoadon', 'ma_dvkt')) {
            Schema::table('ct_hoadon', fn (Blueprint $t) => $t->dropColumn('ma_dvkt'));
        }
        Schema::table('chitietphieuchidinh', function (Blueprint $t) {
            foreach (['da_escalate_truong_khoa', 'escalate_luc'] as $col) {
                if (Schema::hasColumn('chitietphieuchidinh', $col)) $t->dropColumn($col);
            }
        });
        Schema::table('slot_kham', function (Blueprint $t) {
            foreach (['kenh', 'mo_cho_online_luc'] as $col) {
                if (Schema::hasColumn('slot_kham', $col)) $t->dropColumn($col);
            }
        });
        Schema::table('lichlamviec', function (Blueprint $t) {
            foreach (['quota_online', 'quota_quay', 'la_truc_le'] as $col) {
                if (Schema::hasColumn('lichlamviec', $col)) $t->dropColumn($col);
            }
        });
        if (Schema::hasColumn('ct_donthuoc', 'ly_do_override')) {
            Schema::table('ct_donthuoc', fn (Blueprint $t) => $t->dropColumn('ly_do_override'));
        }
        if (Schema::hasColumn('ketluankham', 'la_nhay_cam')) {
            Schema::table('ketluankham', fn (Blueprint $t) => $t->dropColumn('la_nhay_cam'));
        }
        if (Schema::hasColumn('bacsi', 'la_truong_khoa')) {
            Schema::table('bacsi', fn (Blueprint $t) => $t->dropColumn('la_truong_khoa'));
        }
    }
};
