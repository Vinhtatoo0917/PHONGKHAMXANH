<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('khu_dieu_tri')) {
            Schema::create('khu_dieu_tri', function (Blueprint $table) {
                $table->id();
                $table->string('ten_khu', 150);
                $table->string('tang', 50)->nullable();
                $table->unsignedInteger('MaKhoa')->nullable()->index();
                $table->unsignedInteger('truong_khoa_id')->nullable()->index();
                $table->string('mo_ta', 255)->nullable();
                $table->timestamps();
            });
        }

        Schema::table('phongbenh', function (Blueprint $table) {
            if (!Schema::hasColumn('phongbenh', 'MaKhu')) {
                $table->unsignedBigInteger('MaKhu')->nullable()->index()->after('MaPhong');
            }
            if (!Schema::hasColumn('phongbenh', 'MaKhoa')) {
                $table->unsignedInteger('MaKhoa')->nullable()->index()->after('MaKhu');
            }
        });

        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'trang_thai_duyet')) {
                $table->enum('trang_thai_duyet', ['cho_duyet', 'da_duyet', 'tu_choi'])
                    ->default('cho_duyet')
                    ->after('duyet_boi');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'duyet_luc')) {
                $table->timestamp('duyet_luc')->nullable()->after('trang_thai_duyet');
            }
            if (!Schema::hasColumn('cham_cong_nhan_vien', 'ghi_chu_duyet')) {
                $table->string('ghi_chu_duyet', 255)->nullable()->after('duyet_luc');
            }
        });

        // Khởi tạo mặc định 1 số Khu theo Khoa nếu chưa có dữ liệu khu_dieu_tri và gán phòng hiện có
        if (DB::table('khu_dieu_tri')->count() === 0) {
            $khoas = DB::table('khoa')->orderBy('MaKhoa')->limit(4)->get();
            $zones = [];
            foreach ($khoas as $idx => $k) {
                $chiefId = DB::table('bacsi')
                    ->where('MaKhoa', $k->MaKhoa)
                    ->orderByDesc('la_truong_khoa')
                    ->value('MaBacSi');

                if ($chiefId) {
                    DB::table('bacsi')->where('MaBacSi', $chiefId)->update(['la_truong_khoa' => 1]);
                }

                $zoneId = DB::table('khu_dieu_tri')->insertGetId([
                    'ten_khu' => 'Khu ' . chr(65 + $idx) . ' — ' . $k->TenKhoa,
                    'tang' => 'Tầng ' . ($idx + 2),
                    'MaKhoa' => $k->MaKhoa,
                    'truong_khoa_id' => $chiefId,
                    'mo_ta' => 'Khu điều trị trực thuộc ' . $k->TenKhoa,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $zones[] = ['id' => $zoneId, 'MaKhoa' => $k->MaKhoa];
            }

            if (!empty($zones)) {
                $rooms = DB::table('phongbenh')->orderBy('MaPhong')->get();
                foreach ($rooms as $rIdx => $rm) {
                    $z = $zones[$rIdx % count($zones)];
                    DB::table('phongbenh')->where('MaPhong', $rm->MaPhong)->update([
                        'MaKhu' => $z['id'],
                        'MaKhoa' => $z['MaKhoa'],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('cham_cong_nhan_vien', function (Blueprint $table) {
            foreach (['ghi_chu_duyet', 'duyet_luc', 'trang_thai_duyet'] as $col) {
                if (Schema::hasColumn('cham_cong_nhan_vien', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('phongbenh', function (Blueprint $table) {
            foreach (['MaKhoa', 'MaKhu'] as $col) {
                if (Schema::hasColumn('phongbenh', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('khu_dieu_tri');
    }
};
