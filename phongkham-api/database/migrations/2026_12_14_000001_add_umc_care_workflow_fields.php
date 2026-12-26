<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('donthuoc') && !Schema::hasColumn('donthuoc', 'nguon_cap_thuoc')) {
            Schema::table('donthuoc', function (Blueprint $table) {
                $table->string('nguon_cap_thuoc', 30)->default('tu_tuc_benh_vien')->after('trang_thai');
            });
        }

        if (Schema::hasTable('phongkham') && !Schema::hasColumn('phongkham', 'Tang')) {
            Schema::table('phongkham', function (Blueprint $table) {
                $table->string('Tang', 50)->nullable()->after('Khu');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('donthuoc') && Schema::hasColumn('donthuoc', 'nguon_cap_thuoc')) {
            Schema::table('donthuoc', function (Blueprint $table) {
                $table->dropColumn('nguon_cap_thuoc');
            });
        }

        if (Schema::hasTable('phongkham') && Schema::hasColumn('phongkham', 'Tang')) {
            Schema::table('phongkham', function (Blueprint $table) {
                $table->dropColumn('Tang');
            });
        }
    }
};
