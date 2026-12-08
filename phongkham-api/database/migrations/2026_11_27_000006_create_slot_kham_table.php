<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lichlamviec', function (Blueprint $table) {
            if (!Schema::hasColumn('lichlamviec', 'trang_thai')) {
                $table->string('trang_thai', 30)->default('hoat_dong')->index();
            }
            if (!Schema::hasColumn('lichlamviec', 'ghi_chu')) {
                $table->string('ghi_chu', 255)->nullable();
            }
        });

        if (!Schema::hasTable('slot_kham')) {
            Schema::create('slot_kham', function (Blueprint $table) {
                $table->id();
                $table->integer('MaLichLamViec')->index();
                $table->time('gio_bat_dau');
                $table->time('gio_ket_thuc');
                $table->string('kenh', 20)->default('online')->index(); // online | quay
                $table->string('trang_thai', 20)->default('trong')->index(); // trong | dang_giu | da_dat | bi_khoa | da_qua
                $table->integer('khoa_boi')->nullable(); // MaBenhNhan
                $table->dateTime('het_han_khoa')->nullable()->index();
                $table->integer('MaLichKham')->nullable()->index();
                $table->dateTime('mo_cho_online_luc')->nullable();
                $table->timestamps();

                $table->unique(['MaLichLamViec', 'gio_bat_dau']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_kham');

        Schema::table('lichlamviec', function (Blueprint $table) {
            $cols = array_filter(
                ['trang_thai', 'ghi_chu'],
                fn ($c) => Schema::hasColumn('lichlamviec', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
