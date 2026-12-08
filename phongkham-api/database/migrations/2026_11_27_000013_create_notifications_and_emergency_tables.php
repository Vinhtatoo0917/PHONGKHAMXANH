<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('thong_bao')) {
            Schema::create('thong_bao', function (Blueprint $table) {
                $table->id();
                $table->integer('ma_tai_khoan')->index();
                $table->string('loai', 50)->index();
                $table->string('tieu_de', 255);
                $table->text('noi_dung');
                $table->string('kenh', 20)->default('app'); // app | sms | zalo | email
                $table->boolean('la_khan_cap')->default(false);
                $table->string('trang_thai', 20)->default('da_gui')->index(); // cho_gui | da_gui | da_doc | that_bai
                $table->dateTime('da_doc_luc')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('cai_dat_thong_bao')) {
            Schema::create('cai_dat_thong_bao', function (Blueprint $table) {
                $table->id();
                $table->integer('ma_tai_khoan');
                $table->string('loai', 50);
                $table->boolean('bat')->default(true);
                $table->timestamps();

                $table->unique(['ma_tai_khoan', 'loai']);
            });
        }

        Schema::table('benhnhan', function (Blueprint $table) {
            if (!Schema::hasColumn('benhnhan', 'la_benh_nhan_chua_ro')) {
                $table->boolean('la_benh_nhan_chua_ro')->default(false);
            }
        });

        if (!Schema::hasTable('ho_so_cap_cuu')) {
            Schema::create('ho_so_cap_cuu', function (Blueprint $table) {
                $table->id();
                $table->integer('MaBenhNhan')->index();
                $table->integer('ma_tai_khoan_tiep_nhan')->nullable();
                $table->integer('MaBacSi')->nullable();
                $table->string('mau_triage', 20)->index(); // do | vang | xanh | den
                $table->unsignedTinyInteger('glasgow_mo_mat')->nullable(); // 1-4
                $table->unsignedTinyInteger('glasgow_loi_noi')->nullable(); // 1-5
                $table->unsignedTinyInteger('glasgow_van_dong')->nullable(); // 1-6
                $table->unsignedTinyInteger('diem_glasgow')->nullable(); // 3-15
                $table->decimal('nhiet_do', 4, 1)->nullable();
                $table->smallInteger('huyet_ap_tam_thu')->nullable();
                $table->smallInteger('huyet_ap_tam_truong')->nullable();
                $table->smallInteger('nhip_tim')->nullable();
                $table->unsignedTinyInteger('spo2')->nullable();
                $table->text('mo_ta_ban_dau')->nullable();
                $table->text('xu_tri_ban_dau')->nullable();
                $table->string('ket_qua_dieu_tri', 30)->default('dang_cap_cuu')->index(); // dang_cap_cuu | cho_ve | nhap_vien | chuyen_vien | tu_vong
                $table->dateTime('thoi_diem_tiep_nhan');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ho_so_cap_cuu');
        Schema::table('benhnhan', function (Blueprint $table) {
            if (Schema::hasColumn('benhnhan', 'la_benh_nhan_chua_ro')) {
                $table->dropColumn('la_benh_nhan_chua_ro');
            }
        });
        Schema::dropIfExists('cai_dat_thong_bao');
        Schema::dropIfExists('thong_bao');
    }
};
