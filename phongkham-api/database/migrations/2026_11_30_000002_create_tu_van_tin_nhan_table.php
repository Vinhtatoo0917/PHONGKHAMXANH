<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tu_van_tin_nhan')) {
            Schema::create('tu_van_tin_nhan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tu_van_id')->index();
                $table->enum('nguoi_gui_loai', ['benh_nhan', 'bac_si']);
                $table->unsignedInteger('nguoi_gui_id')->nullable();
                $table->text('noi_dung');
                $table->boolean('da_doc')->default(false);
                $table->timestamps();

                $table->index(['tu_van_id', 'id'], 'idx_tvtn_tuvan_id');
            });
        }

        // Chuyển dữ liệu câu hỏi/trả lời hiện có sang dạng tin nhắn chat để hiển thị ngay
        if (DB::table('tu_van_tin_nhan')->count() === 0) {
            $rows = DB::table('tu_van_truc_tuyen')->orderBy('id')->get();
            foreach ($rows as $r) {
                $patAccId = DB::table('benhnhan')->where('MaBenhNhan', $r->MaBenhNhan)->value('MaTaiKhoan');
                if (!empty($r->cau_hoi)) {
                    DB::table('tu_van_tin_nhan')->insert([
                        'tu_van_id' => $r->id,
                        'nguoi_gui_loai' => 'benh_nhan',
                        'nguoi_gui_id' => $patAccId,
                        'noi_dung' => $r->cau_hoi,
                        'da_doc' => $r->trang_thai === 'da_tra_loi',
                        'created_at' => $r->created_at ?? now(),
                        'updated_at' => $r->created_at ?? now(),
                    ]);
                }
                if (!empty($r->tra_loi)) {
                    $docAccId = $r->MaBacSi ? DB::table('bacsi')->where('MaBacSi', $r->MaBacSi)->value('MaTaiKhoan') : null;
                    DB::table('tu_van_tin_nhan')->insert([
                        'tu_van_id' => $r->id,
                        'nguoi_gui_loai' => 'bac_si',
                        'nguoi_gui_id' => $docAccId,
                        'noi_dung' => $r->tra_loi,
                        'da_doc' => true,
                        'created_at' => $r->updated_at ?? now(),
                        'updated_at' => $r->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tu_van_tin_nhan');
    }
};
