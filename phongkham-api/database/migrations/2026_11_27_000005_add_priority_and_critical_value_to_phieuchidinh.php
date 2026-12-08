<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phieuchidinh', function (Blueprint $table) {
            if (!Schema::hasColumn('phieuchidinh', 'ma_bac_si_chi_dinh')) {
                $table->integer('ma_bac_si_chi_dinh')->nullable()->index();
            }
            if (!Schema::hasColumn('phieuchidinh', 'muc_uu_tien')) {
                $table->string('muc_uu_tien', 20)->default('thuong')->index();
            }
            if (!Schema::hasColumn('phieuchidinh', 'la_gia_tri_nguy_hiem')) {
                $table->boolean('la_gia_tri_nguy_hiem')->default(false)->index();
            }
            if (!Schema::hasColumn('phieuchidinh', 'bs_da_nhan_luc')) {
                $table->dateTime('bs_da_nhan_luc')->nullable();
            }
        });

        Schema::table('chitietphieuchidinh', function (Blueprint $table) {
            if (!Schema::hasColumn('chitietphieuchidinh', 'la_gia_tri_nguy_hiem')) {
                $table->boolean('la_gia_tri_nguy_hiem')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('chitietphieuchidinh', function (Blueprint $table) {
            if (Schema::hasColumn('chitietphieuchidinh', 'la_gia_tri_nguy_hiem')) {
                $table->dropColumn('la_gia_tri_nguy_hiem');
            }
        });

        Schema::table('phieuchidinh', function (Blueprint $table) {
            $cols = array_filter(
                ['ma_bac_si_chi_dinh', 'muc_uu_tien', 'la_gia_tri_nguy_hiem', 'bs_da_nhan_luc'],
                fn ($c) => Schema::hasColumn('phieuchidinh', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
