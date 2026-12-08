<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dichvu', function (Blueprint $table) {
            if (!Schema::hasColumn('dichvu', 'loai_dich_vu')) {
                $table->string('loai_dich_vu', 30)->default('xet_nghiem')->index(); // kham | xet_nghiem | cdha
            }
            if (!Schema::hasColumn('dichvu', 'don_vi_ket_qua')) {
                $table->string('don_vi_ket_qua', 50)->nullable();
            }
            if (!Schema::hasColumn('dichvu', 'gia_tri_tham_chieu_min')) {
                $table->decimal('gia_tri_tham_chieu_min', 10, 3)->nullable();
            }
            if (!Schema::hasColumn('dichvu', 'gia_tri_tham_chieu_max')) {
                $table->decimal('gia_tri_tham_chieu_max', 10, 3)->nullable();
            }
        });

        Schema::table('chitietphieuchidinh', function (Blueprint $table) {
            if (!Schema::hasColumn('chitietphieuchidinh', 'danh_gia')) {
                $table->string('danh_gia', 20)->nullable(); // normal | low | high
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'mo_ta_cdha')) {
                $table->text('mo_ta_cdha')->nullable();
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'nhan_xet_bs_cdha')) {
                $table->text('nhan_xet_bs_cdha')->nullable();
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'de_nghi_bs_cdha')) {
                $table->text('de_nghi_bs_cdha')->nullable();
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'xac_nhan_boi')) {
                $table->integer('xac_nhan_boi')->nullable(); // MaBacSi CĐHA
            }
            if (!Schema::hasColumn('chitietphieuchidinh', 'trang_thai_ket_qua')) {
                $table->string('trang_thai_ket_qua', 20)->default('nhap')->index(); // nhap | da_ky
            }
        });
    }

    public function down(): void
    {
        Schema::table('chitietphieuchidinh', function (Blueprint $table) {
            $cols = array_filter(
                ['danh_gia', 'mo_ta_cdha', 'nhan_xet_bs_cdha', 'de_nghi_bs_cdha', 'xac_nhan_boi', 'trang_thai_ket_qua'],
                fn ($c) => Schema::hasColumn('chitietphieuchidinh', $c)
            );
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('dichvu', function (Blueprint $table) {
            $cols = array_filter(
                ['loai_dich_vu', 'don_vi_ket_qua', 'gia_tri_tham_chieu_min', 'gia_tri_tham_chieu_max'],
                fn ($c) => Schema::hasColumn('dichvu', $c)
            );
            if ($cols) $table->dropColumn($cols);
        });
    }
};
