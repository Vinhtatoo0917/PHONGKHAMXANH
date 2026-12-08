<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nhapvien', function (Blueprint $table) {
            if (!Schema::hasColumn('nhapvien', 'nguon_nhap_vien')) {
                $table->string('nguon_nhap_vien', 30)->default('ngoai_tru');
            }
            if (!Schema::hasColumn('nhapvien', 'ma_icd10_chinh')) {
                $table->string('ma_icd10_chinh', 20)->nullable();
            }
        });

        Schema::table('xuatvien', function (Blueprint $table) {
            if (!Schema::hasColumn('xuatvien', 'kieu_xuat_vien')) {
                $table->string('kieu_xuat_vien', 30)->default('khoi_phuc');
            }
        });

        if (!Schema::hasTable('y_lenh')) {
            Schema::create('y_lenh', function (Blueprint $table) {
                $table->id();
                $table->integer('MaNhapVien')->index();
                $table->integer('MaBacSi')->nullable();
                $table->string('loai_y_lenh', 50); // thuoc | xet_nghiem | che_do_an | theo_doi | vat_ly_tri_lieu | han_che
                $table->text('noi_dung');
                $table->string('muc_uu_tien', 20)->default('thuong'); // thuong | khan | ngay
                $table->string('trang_thai', 30)->default('chua_thuc_hien'); // chua_thuc_hien | da_thuc_hien
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('y_lenh');

        Schema::table('xuatvien', function (Blueprint $table) {
            if (Schema::hasColumn('xuatvien', 'kieu_xuat_vien')) {
                $table->dropColumn('kieu_xuat_vien');
            }
        });

        Schema::table('nhapvien', function (Blueprint $table) {
            $cols = array_filter(['nguon_nhap_vien', 'ma_icd10_chinh'], fn ($c) => Schema::hasColumn('nhapvien', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};
