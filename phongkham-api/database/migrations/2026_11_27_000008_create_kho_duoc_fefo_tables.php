<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('thuoc', function (Blueprint $table) {
            if (!Schema::hasColumn('thuoc', 'SoLuongTon')) {
                $table->integer('SoLuongTon')->default(0);
            }
            if (!Schema::hasColumn('thuoc', 'muc_canh_bao')) {
                $table->integer('muc_canh_bao')->default(20);
            }
        });

        Schema::table('donthuoc', function (Blueprint $table) {
            if (!Schema::hasColumn('donthuoc', 'trang_thai')) {
                $table->string('trang_thai', 30)->default('da_ky')->index();
            }
            if (!Schema::hasColumn('donthuoc', 'ly_do_override')) {
                $table->text('ly_do_override')->nullable();
            }
        });

        Schema::table('ct_donthuoc', function (Blueprint $table) {
            if (!Schema::hasColumn('ct_donthuoc', 'duong_dung')) {
                $table->string('duong_dung', 100)->nullable();
            }
            if (!Schema::hasColumn('ct_donthuoc', 'so_ngay_dung')) {
                $table->smallInteger('so_ngay_dung')->nullable();
            }
            if (!Schema::hasColumn('ct_donthuoc', 'huong_dan')) {
                $table->string('huong_dan', 255)->nullable();
            }
        });

        if (!Schema::hasTable('lo_thuoc')) {
            Schema::create('lo_thuoc', function (Blueprint $table) {
                $table->id();
                $table->integer('MaThuoc')->index();
                $table->string('so_lo', 100);
                $table->string('nha_cung_cap', 255)->nullable();
                $table->date('ngay_san_xuat')->nullable();
                $table->date('ngay_het_han')->index();
                $table->integer('so_don_vi_nhap');
                $table->integer('so_don_vi_ton')->index();
                $table->decimal('gia_nhap', 18, 2)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('xuat_kho_thuoc')) {
            Schema::create('xuat_kho_thuoc', function (Blueprint $table) {
                $table->id();
                $table->integer('MaDonThuoc')->index();
                $table->integer('MaThuoc')->index();
                $table->unsignedBigInteger('lo_thuoc_id')->index();
                $table->integer('so_luong');
                $table->integer('nguoi_xuat')->nullable();
                $table->timestamp('ngay_xuat')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('xuat_kho_thuoc');
        Schema::dropIfExists('lo_thuoc');

        Schema::table('ct_donthuoc', function (Blueprint $table) {
            $cols = array_filter(['duong_dung', 'so_ngay_dung', 'huong_dan'], fn ($c) => Schema::hasColumn('ct_donthuoc', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('donthuoc', function (Blueprint $table) {
            $cols = array_filter(['trang_thai', 'ly_do_override'], fn ($c) => Schema::hasColumn('donthuoc', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('thuoc', function (Blueprint $table) {
            $cols = array_filter(['SoLuongTon', 'muc_canh_bao'], fn ($c) => Schema::hasColumn('thuoc', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};
