<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $softDeleteTables = [
        'lichkham',
        'ketluankham',
        'donthuoc',
        'phieuchidinh',
        'hoadon',
        'benhnhan',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('audit_log')) {
            Schema::create('audit_log', function (Blueprint $table) {
                $table->id();
                $table->integer('ma_tai_khoan')->nullable()->index();
                $table->string('vai_tro', 50)->nullable();
                $table->string('hanh_dong', 100)->index();
                $table->string('bang_du_lieu', 100)->index();
                $table->string('ban_ghi_id', 64)->nullable()->index();
                $table->json('du_lieu_cu')->nullable();
                $table->json('du_lieu_moi')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        foreach ($this->softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('deleted_at')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('deleted_at');
                });
            }
        }

        Schema::dropIfExists('audit_log');
    }
};
