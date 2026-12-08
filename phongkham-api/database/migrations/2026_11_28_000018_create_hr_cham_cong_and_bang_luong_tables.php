<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('cau_hinh_luong_nhan_vien')) {
            Schema::create('cau_hinh_luong_nhan_vien', function (Blueprint $table) {
                $table->id();
                $table->integer('MaTaiKhoan')->unique();
                $table->decimal('luong_co_ban', 15, 2)->default(10000000);
                $table->decimal('phu_cap_chuc_vu', 15, 2)->default(0);
                $table->decimal('phu_cap_truc_dem', 15, 2)->default(250000);
                $table->decimal('phu_cap_truc_le', 15, 2)->default(500000);
                $table->decimal('don_gia_ca_kham', 15, 2)->default(30000);
                $table->decimal('don_gia_chi_dinh_cls', 15, 2)->default(15000);
                $table->integer('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cham_cong_nhan_vien')) {
            Schema::create('cham_cong_nhan_vien', function (Blueprint $table) {
                $table->id();
                $table->integer('MaTaiKhoan')->index();
                $table->date('ngay')->index();
                $table->integer('MaCa')->nullable();
                $table->string('loai_ca', 30)->default('hanh_chinh'); // kham | truc | hanh_chinh
                $table->dateTime('gio_checkin')->nullable();
                $table->dateTime('gio_checkout')->nullable();
                $table->double('vi_do')->nullable();
                $table->double('kinh_do')->nullable();
                $table->double('khoang_cach_m')->nullable();
                $table->boolean('trong_pham_vi')->default(true);
                $table->string('trang_thai', 30)->default('dung_gio'); // dung_gio | di_muon | ve_som | hoan_thanh
                $table->string('ghi_chu', 255)->nullable();
                $table->integer('duyet_boi')->nullable();
                $table->timestamps();
                $table->unique(['MaTaiKhoan', 'ngay', 'loai_ca'], 'cham_cong_unique_ngay_loai');
            });
        }

        if (!Schema::hasTable('bang_luong_thang')) {
            Schema::create('bang_luong_thang', function (Blueprint $table) {
                $table->id();
                $table->integer('MaTaiKhoan')->index();
                $table->unsignedTinyInteger('thang');
                $table->unsignedSmallInteger('nam');
                $table->unsignedInteger('so_ngay_cong')->default(0);
                $table->unsignedInteger('so_ca_truc_thuong')->default(0);
                $table->unsignedInteger('so_ca_truc_cuoi_tuan')->default(0);
                $table->unsignedInteger('so_ca_truc_le')->default(0);
                $table->unsignedInteger('so_ca_kham_hoan_thanh')->default(0);
                $table->unsignedInteger('so_phieu_cls')->default(0);
                $table->decimal('luong_co_ban', 15, 2)->default(0);
                $table->decimal('tong_phu_cap', 15, 2)->default(0);
                $table->decimal('thu_lao_kpi', 15, 2)->default(0);
                $table->decimal('tong_thu_nhap', 15, 2)->default(0);
                $table->string('trang_thai', 30)->default('nhap'); // nhap | da_duyet | da_chi_tra
                $table->dateTime('ngay_duyet')->nullable();
                $table->integer('duyet_boi')->nullable();
                $table->string('ghi_chu', 255)->nullable();
                $table->timestamps();
                $table->unique(['MaTaiKhoan', 'thang', 'nam'], 'bang_luong_unique_thang');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bang_luong_thang');
        Schema::dropIfExists('cham_cong_nhan_vien');
        Schema::dropIfExists('cau_hinh_luong_nhan_vien');
    }
};
