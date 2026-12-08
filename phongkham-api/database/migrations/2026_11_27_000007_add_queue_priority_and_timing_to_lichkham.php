<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lichkham', function (Blueprint $table) {
            if (!Schema::hasColumn('lichkham', 'la_uu_tien')) {
                $table->boolean('la_uu_tien')->default(false)->index();
            }
            if (!Schema::hasColumn('lichkham', 'doi_tuong_uu_tien')) {
                $table->string('doi_tuong_uu_tien', 50)->nullable();
            }
            if (!Schema::hasColumn('lichkham', 'den_tre')) {
                $table->boolean('den_tre')->default(false);
            }
            if (!Schema::hasColumn('lichkham', 'bat_dau_kham_luc')) {
                $table->dateTime('bat_dau_kham_luc')->nullable();
            }
            if (!Schema::hasColumn('lichkham', 'hoan_thanh_luc')) {
                $table->dateTime('hoan_thanh_luc')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('lichkham', function (Blueprint $table) {
            $cols = array_filter(
                ['la_uu_tien', 'doi_tuong_uu_tien', 'den_tre', 'bat_dau_kham_luc', 'hoan_thanh_luc'],
                fn ($c) => Schema::hasColumn('lichkham', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
