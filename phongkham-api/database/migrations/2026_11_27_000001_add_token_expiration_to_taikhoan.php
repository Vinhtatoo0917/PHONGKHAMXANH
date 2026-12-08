<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            if (!Schema::hasColumn('taikhoan', 'token_expires_at')) {
                $table->dateTime('token_expires_at')->nullable()->after('AccessToken');
            }
            if (!Schema::hasColumn('taikhoan', 'refresh_token')) {
                $table->string('refresh_token', 255)->nullable()->after('token_expires_at');
            }
            if (!Schema::hasColumn('taikhoan', 'refresh_token_expires_at')) {
                $table->dateTime('refresh_token_expires_at')->nullable()->after('refresh_token');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            $columns = array_filter(
                ['token_expires_at', 'refresh_token', 'refresh_token_expires_at'],
                fn ($col) => Schema::hasColumn('taikhoan', $col)
            );
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
