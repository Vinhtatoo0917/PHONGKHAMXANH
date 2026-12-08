<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function hasIndex(string $table, string $index): bool
    {
        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]);
        return count($rows) > 0;
    }

    public function up(): void
    {
        if (!$this->hasIndex('taikhoan', 'tk_vaitro_status_idx')) {
            Schema::table('taikhoan', function (Blueprint $table) {
                $table->index(['VaiTro', 'trangthaihoatdong'], 'tk_vaitro_status_idx');
            });
        }
        if (Schema::hasTable('bacsi') && !$this->hasIndex('bacsi', 'bs_matk_idx')) {
            Schema::table('bacsi', function (Blueprint $table) {
                $table->index('MaTaiKhoan', 'bs_matk_idx');
            });
        }
        if (Schema::hasTable('nhanviencheckin') && !$this->hasIndex('nhanviencheckin', 'nvc_matk_idx')) {
            Schema::table('nhanviencheckin', function (Blueprint $table) {
                $table->index('MaTaiKhoan', 'nvc_matk_idx');
            });
        }
        if (Schema::hasTable('nhanvienthungan') && !$this->hasIndex('nhanvienthungan', 'nvt_matk_idx')) {
            Schema::table('nhanvienthungan', function (Blueprint $table) {
                $table->index('MaTaiKhoan', 'nvt_matk_idx');
            });
        }
        if (Schema::hasTable('bang_luong_thang') && !$this->hasIndex('bang_luong_thang', 'bl_thang_nam_status_idx')) {
            Schema::table('bang_luong_thang', function (Blueprint $table) {
                $table->index(['thang', 'nam', 'trang_thai'], 'bl_thang_nam_status_idx');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive indexes
    }
};
