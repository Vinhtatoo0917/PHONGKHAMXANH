<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('chuyen_khoa_chuyen_vien')) {
            Schema::table('chuyen_khoa_chuyen_vien', function (Blueprint $table) {
                if (!Schema::hasColumn('chuyen_khoa_chuyen_vien', 'benh_vien_chuyen_den')) {
                    $table->string('benh_vien_chuyen_den', 255)->nullable()->after('den_bac_si_id');
                }
                if (!Schema::hasColumn('chuyen_khoa_chuyen_vien', 'khoa_ngoai_vien')) {
                    $table->string('khoa_ngoai_vien', 150)->nullable()->after('benh_vien_chuyen_den');
                }
                if (!Schema::hasColumn('chuyen_khoa_chuyen_vien', 'phuong_tien_van_chuyen')) {
                    $table->string('phuong_tien_van_chuyen', 100)->nullable()->after('khoa_ngoai_vien');
                }
                if (!Schema::hasColumn('chuyen_khoa_chuyen_vien', 'tom_tat_lam_sang')) {
                    $table->text('tom_tat_lam_sang')->nullable()->after('ly_do');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chuyen_khoa_chuyen_vien')) {
            Schema::table('chuyen_khoa_chuyen_vien', function (Blueprint $table) {
                foreach (['benh_vien_chuyen_den', 'khoa_ngoai_vien', 'phuong_tien_van_chuyen', 'tom_tat_lam_sang'] as $col) {
                    if (Schema::hasColumn('chuyen_khoa_chuyen_vien', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
