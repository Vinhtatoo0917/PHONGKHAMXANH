<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lichkham') && !Schema::hasColumn('lichkham', 'ly_do_kham')) {
            Schema::table('lichkham', function (Blueprint $table) {
                $table->string('ly_do_kham', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lichkham') && Schema::hasColumn('lichkham', 'ly_do_kham')) {
            Schema::table('lichkham', function (Blueprint $table) {
                $table->dropColumn('ly_do_kham');
            });
        }
    }
};
