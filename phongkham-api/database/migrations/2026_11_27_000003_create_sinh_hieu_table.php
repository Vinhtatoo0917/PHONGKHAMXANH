<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sinh_hieu')) {
            Schema::create('sinh_hieu', function (Blueprint $table) {
                $table->id();
                $table->integer('MaLichKham')->unique();
                $table->integer('ma_tai_khoan_yta')->nullable()->index();
                $table->decimal('nhiet_do', 4, 1)->nullable();
                $table->smallInteger('huyet_ap_tam_thu')->nullable();
                $table->smallInteger('huyet_ap_tam_truong')->nullable();
                $table->smallInteger('nhip_tim')->nullable();
                $table->smallInteger('nhip_tho')->nullable();
                $table->unsignedTinyInteger('spo2')->nullable();
                $table->decimal('can_nang', 5, 2)->nullable();
                $table->decimal('chieu_cao', 5, 1)->nullable();
                $table->decimal('bmi', 4, 1)->nullable();
                $table->unsignedTinyInteger('diem_dau')->nullable();
                $table->text('di_ung')->nullable();
                $table->text('ly_do_kham')->nullable();
                $table->text('ghi_chu')->nullable();
                $table->timestamp('thoi_diem_do')->useCurrent();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sinh_hieu');
    }
};
