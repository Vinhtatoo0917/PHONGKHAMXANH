<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mau_chi_dinh_bac_si')) {
            Schema::create('mau_chi_dinh_bac_si', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('MaBacSi');
                $table->enum('loai', ['don_thuoc', 'cls']);
                $table->string('ten_mau', 160);
                $table->unsignedInteger('MaBenh')->nullable();
                $table->json('chi_tiet');
                $table->timestamps();

                $table->index(['MaBacSi', 'loai'], 'idx_mau_bs_loai');
            });
        }

        if (!Schema::hasTable('don_xin_nghi_doi_ca')) {
            Schema::create('don_xin_nghi_doi_ca', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('MaTaiKhoan');
                $table->enum('loai', ['nghi_phep', 'doi_ca']);
                $table->date('tu_ngay');
                $table->date('den_ngay');
                $table->unsignedBigInteger('phan_cong_truc_id')->nullable();
                $table->unsignedInteger('nguoi_nhan_thay_id')->nullable();
                $table->text('ly_do');
                $table->enum('trang_thai', ['cho_duyet', 'da_duyet', 'tu_choi'])->default('cho_duyet');
                $table->unsignedInteger('nguoi_duyet_id')->nullable();
                $table->string('ghi_chu_duyet', 255)->nullable();
                $table->timestamps();

                $table->index(['MaTaiKhoan', 'trang_thai'], 'idx_nghi_tk_tt');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('don_xin_nghi_doi_ca');
        Schema::dropIfExists('mau_chi_dinh_bac_si');
    }
};
