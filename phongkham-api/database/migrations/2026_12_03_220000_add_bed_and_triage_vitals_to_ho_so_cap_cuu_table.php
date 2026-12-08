<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ho_so_cap_cuu', function (Blueprint $table) {
            if (!Schema::hasColumn('ho_so_cap_cuu', 'MaGiuong')) {
                $table->integer('MaGiuong')->nullable()->after('MaBacSi');
            }
            if (!Schema::hasColumn('ho_so_cap_cuu', 'nhip_tho')) {
                $table->integer('nhip_tho')->nullable()->after('spo2');
            }
            if (!Schema::hasColumn('ho_so_cap_cuu', 'hinh_thuc_den')) {
                $table->string('hinh_thuc_den', 60)->nullable()->after('nhip_tho');
            }
            if (!Schema::hasColumn('ho_so_cap_cuu', 'ghi_chu_nhan_dang')) {
                $table->string('ghi_chu_nhan_dang', 255)->nullable()->after('hinh_thuc_den');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ho_so_cap_cuu', function (Blueprint $table) {
            foreach (['MaGiuong', 'nhip_tho', 'hinh_thuc_den', 'ghi_chu_nhan_dang'] as $col) {
                if (Schema::hasColumn('ho_so_cap_cuu', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
