<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chinh_sach_dat_lich')) {
            Schema::create('chinh_sach_dat_lich', function (Blueprint $table) {
                $table->id();
                $table->string('pham_vi', 20)->default('toan_vien'); // toan_vien | khoa | bac_si
                $table->integer('pham_vi_id')->nullable();
                $table->boolean('yeu_cau_coc')->default(false);
                $table->decimal('so_tien_coc', 18, 2)->default(0);
                $table->integer('hoan_coc_truoc_gio')->default(24);
                $table->timestamps();

                $table->unique(['pham_vi', 'pham_vi_id']);
            });
        }

        Schema::table('lichkham', function (Blueprint $table) {
            if (!Schema::hasColumn('lichkham', 'loai_kham')) {
                $table->string('loai_kham', 30)->default('moi'); // moi | tai_kham
            }
            if (!Schema::hasColumn('lichkham', 'lich_hen_goc_id')) {
                $table->integer('lich_hen_goc_id')->nullable()->index();
            }
            if (!Schema::hasColumn('lichkham', 'tien_coc')) {
                $table->decimal('tien_coc', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('lichkham', 'trang_thai_coc')) {
                $table->string('trang_thai_coc', 30)->nullable();
            }
            if (!Schema::hasColumn('lichkham', 'khoa_idempotency_coc')) {
                $table->string('khoa_idempotency_coc', 64)->nullable()->unique();
            }
            if (!Schema::hasColumn('lichkham', 'ly_do_huy')) {
                $table->string('ly_do_huy', 255)->nullable();
            }
            if (!Schema::hasColumn('lichkham', 'nguoi_huy')) {
                $table->integer('nguoi_huy')->nullable();
            }
        });

        Schema::table('ketluankham', function (Blueprint $table) {
            if (!Schema::hasColumn('ketluankham', 'ngay_tai_kham')) {
                $table->date('ngay_tai_kham')->nullable()->index();
            }
        });

        Schema::table('hoadon', function (Blueprint $table) {
            if (!Schema::hasColumn('hoadon', 'da_coc')) {
                $table->decimal('da_coc', 18, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('hoadon', function (Blueprint $table) {
            if (Schema::hasColumn('hoadon', 'da_coc')) $table->dropColumn('da_coc');
        });
        Schema::table('ketluankham', function (Blueprint $table) {
            if (Schema::hasColumn('ketluankham', 'ngay_tai_kham')) $table->dropColumn('ngay_tai_kham');
        });
        Schema::table('lichkham', function (Blueprint $table) {
            $cols = array_filter(
                ['loai_kham', 'lich_hen_goc_id', 'tien_coc', 'trang_thai_coc', 'khoa_idempotency_coc', 'ly_do_huy', 'nguoi_huy'],
                fn ($c) => Schema::hasColumn('lichkham', $c)
            );
            if ($cols) $table->dropColumn($cols);
        });
        Schema::dropIfExists('chinh_sach_dat_lich');
    }
};
