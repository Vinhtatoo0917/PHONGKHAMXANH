<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('so_kham_benh')) {
            Schema::create('so_kham_benh', function (Blueprint $table) {
                $table->id();
                $table->integer('MaBenhNhan')->unique();
                $table->string('ma_so_kham', 30)->unique();
                $table->date('ngay_cap');
                $table->string('nhom_mau', 10)->nullable();
                $table->text('tien_su_benh')->nullable();
                $table->text('tien_su_di_ung')->nullable();
                $table->string('nguoi_lien_he_khan', 100)->nullable();
                $table->string('sdt_khan_cap', 20)->nullable();
                $table->text('ghi_chu')->nullable();
                $table->string('trang_thai', 20)->default('hoat_dong');
                $table->timestamps();
            });
        }

        // Cấp sổ khám bệnh tự động cho tất cả bệnh nhân hiện có chưa có sổ
        $patients = DB::table('benhnhan')->pluck('MaBenhNhan');
        $today = now()->toDateString();
        $now = now();
        foreach ($patients as $maBn) {
            $exists = DB::table('so_kham_benh')->where('MaBenhNhan', $maBn)->exists();
            if (!$exists) {
                DB::table('so_kham_benh')->insert([
                    'MaBenhNhan' => $maBn,
                    'ma_so_kham' => 'SKB-' . str_pad((string) $maBn, 6, '0', STR_PAD_LEFT),
                    'ngay_cap' => $today,
                    'trang_thai' => 'hoat_dong',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('so_kham_benh');
    }
};
