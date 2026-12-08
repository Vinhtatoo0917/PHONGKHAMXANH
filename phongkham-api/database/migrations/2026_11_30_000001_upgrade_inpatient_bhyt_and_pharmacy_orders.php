<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lich_su_chuyen_giuong')) {
            Schema::create('lich_su_chuyen_giuong', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('MaNhapVien')->index();
                $table->unsignedInteger('MaGiuong');
                $table->unsignedInteger('MaPhong')->nullable();
                $table->decimal('don_gia_ngay', 18, 2)->default(0);
                $table->dateTime('tu_luc');
                $table->dateTime('den_luc')->nullable();
                $table->string('ly_do', 255)->nullable();
                $table->unsignedInteger('chuyen_boi')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('y_lenh', function (Blueprint $table) {
            if (!Schema::hasColumn('y_lenh', 'MaThuoc')) {
                $table->unsignedInteger('MaThuoc')->nullable()->index()->after('loai_y_lenh');
            }
            if (!Schema::hasColumn('y_lenh', 'so_luong')) {
                $table->unsignedInteger('so_luong')->nullable()->after('MaThuoc');
            }
            if (!Schema::hasColumn('y_lenh', 'trang_thai_duoc')) {
                $table->string('trang_thai_duoc', 30)->nullable()->after('trang_thai');
            }
            if (!Schema::hasColumn('y_lenh', 'duoc_duyet_luc')) {
                $table->timestamp('duoc_duyet_luc')->nullable()->after('trang_thai_duoc');
            }
        });

        foreach (['dichvu', 'thuoc', 'phongbenh', 'ct_hoadon'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                if (!Schema::hasColumn($tbl, 'duoc_bhyt_chi_tra')) {
                    $table->boolean('duoc_bhyt_chi_tra')->default(true);
                }
            });
        }

        // Phòng VIP mặc định là dịch vụ yêu cầu (không hưởng BHYT)
        DB::table('phongbenh')
            ->where(function ($q) {
                $q->where('LoaiPhong', 'like', '%VIP%')
                  ->orWhere('TenPhong', 'like', '%VIP%');
            })
            ->update(['duoc_bhyt_chi_tra' => false]);

        // Khởi tạo chặng giường ban đầu cho các hồ sơ nhập viện hiện có
        if (DB::table('lich_su_chuyen_giuong')->count() === 0) {
            $admissions = DB::table('nhapvien as nv')
                ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
                ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
                ->leftJoin('xuatvien as xv', 'nv.MaNhapVien', '=', 'xv.MaNhapVien')
                ->select('nv.MaNhapVien', 'nv.MaGiuong', 'nv.NgayNhap', 'gb.MaPhong', 'pb.GiaPhong', 'xv.NgayXuatVien')
                ->get();

            foreach ($admissions as $a) {
                if (!$a->MaGiuong) {
                    continue;
                }
                DB::table('lich_su_chuyen_giuong')->insert([
                    'MaNhapVien' => $a->MaNhapVien,
                    'MaGiuong' => $a->MaGiuong,
                    'MaPhong' => $a->MaPhong,
                    'don_gia_ngay' => $a->GiaPhong ?? 0,
                    'tu_luc' => $a->NgayNhap ?? now(),
                    'den_luc' => $a->NgayXuatVien,
                    'ly_do' => 'Phân giường lúc nhập viện',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['dichvu', 'thuoc', 'phongbenh', 'ct_hoadon'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                if (Schema::hasColumn($tbl, 'duoc_bhyt_chi_tra')) {
                    $table->dropColumn('duoc_bhyt_chi_tra');
                }
            });
        }
        Schema::table('y_lenh', function (Blueprint $table) {
            foreach (['duoc_duyet_luc', 'trang_thai_duoc', 'so_luong', 'MaThuoc'] as $col) {
                if (Schema::hasColumn('y_lenh', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('lich_su_chuyen_giuong');
    }
};
