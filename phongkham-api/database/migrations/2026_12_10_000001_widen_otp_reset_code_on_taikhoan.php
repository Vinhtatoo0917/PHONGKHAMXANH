<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            $table->string('otp_reset_code', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            $table->string('otp_reset_code', 10)->nullable()->change();
        });
    }
};
