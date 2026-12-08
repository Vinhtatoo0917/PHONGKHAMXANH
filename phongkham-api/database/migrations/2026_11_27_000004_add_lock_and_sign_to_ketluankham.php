<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ketluankham', function (Blueprint $table) {
            if (!Schema::hasColumn('ketluankham', 'trang_thai')) {
                $table->string('trang_thai', 30)->default('nhap')->index();
            }
            if (!Schema::hasColumn('ketluankham', 'ma_icd10_chinh')) {
                $table->string('ma_icd10_chinh', 20)->nullable()->index();
            }
            if (!Schema::hasColumn('ketluankham', 'dang_chinh_sua_boi')) {
                $table->integer('dang_chinh_sua_boi')->nullable();
            }
            if (!Schema::hasColumn('ketluankham', 'khoa_chinh_sua_luc')) {
                $table->dateTime('khoa_chinh_sua_luc')->nullable();
            }
            if (!Schema::hasColumn('ketluankham', 'ky_luc')) {
                $table->dateTime('ky_luc')->nullable();
            }
        });

        if (!Schema::hasTable('ghi_chu_bo_sung')) {
            Schema::create('ghi_chu_bo_sung', function (Blueprint $table) {
                $table->id();
                $table->integer('MaKetLuanKham')->index();
                $table->integer('MaBacSi')->nullable();
                $table->text('noi_dung');
                $table->timestamp('ky_luc')->useCurrent();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ghi_chu_bo_sung');

        Schema::table('ketluankham', function (Blueprint $table) {
            $cols = array_filter(
                ['trang_thai', 'ma_icd10_chinh', 'dang_chinh_sua_boi', 'khoa_chinh_sua_luc', 'ky_luc'],
                fn ($c) => Schema::hasColumn('ketluankham', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
