<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hoadon', function (Blueprint $table) {
            if (!Schema::hasColumn('hoadon', 'tuyen_kcb')) {
                $table->string('tuyen_kcb', 30)->nullable();
            }
            if (!Schema::hasColumn('hoadon', 'he_so_tuyen')) {
                $table->decimal('he_so_tuyen', 4, 2)->default(1.00);
            }
            if (!Schema::hasColumn('hoadon', 'da_quyet_toan_bhyt')) {
                $table->boolean('da_quyet_toan_bhyt')->default(false)->index();
            }
            if (!Schema::hasColumn('hoadon', 'ngay_quyet_toan_bhyt')) {
                $table->dateTime('ngay_quyet_toan_bhyt')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('hoadon', function (Blueprint $table) {
            $cols = array_filter(
                ['tuyen_kcb', 'he_so_tuyen', 'da_quyet_toan_bhyt', 'ngay_quyet_toan_bhyt'],
                fn ($c) => Schema::hasColumn('hoadon', $c)
            );
            if ($cols) $table->dropColumn($cols);
        });
    }
};
