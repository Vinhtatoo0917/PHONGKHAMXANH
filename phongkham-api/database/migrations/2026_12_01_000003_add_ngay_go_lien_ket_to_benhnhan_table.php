<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('benhnhan') && !Schema::hasColumn('benhnhan', 'ngay_go_lien_ket')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->timestamp('ngay_go_lien_ket')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('benhnhan') && Schema::hasColumn('benhnhan', 'ngay_go_lien_ket')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->dropColumn('ngay_go_lien_ket');
            });
        }
    }
};
