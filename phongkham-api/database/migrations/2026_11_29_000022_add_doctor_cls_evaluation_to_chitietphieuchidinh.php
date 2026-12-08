<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('chitietphieuchidinh')) {
            Schema::table('chitietphieuchidinh', function (Blueprint $table) {
                if (!Schema::hasColumn('chitietphieuchidinh', 'muc_do_danh_gia')) {
                    $table->string('muc_do_danh_gia', 30)->nullable()->after('danh_gia');
                }
                if (!Schema::hasColumn('chitietphieuchidinh', 'danh_gia_bs')) {
                    $table->text('danh_gia_bs')->nullable()->after('muc_do_danh_gia');
                }
                if (!Schema::hasColumn('chitietphieuchidinh', 'danh_gia_luc')) {
                    $table->dateTime('danh_gia_luc')->nullable()->after('danh_gia_bs');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chitietphieuchidinh')) {
            Schema::table('chitietphieuchidinh', function (Blueprint $table) {
                foreach (['muc_do_danh_gia', 'danh_gia_bs', 'danh_gia_luc'] as $col) {
                    if (Schema::hasColumn('chitietphieuchidinh', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
