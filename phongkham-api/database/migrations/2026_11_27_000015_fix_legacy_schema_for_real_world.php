<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        return !empty($rows);
    }

    public function up(): void
    {
        // 1. taikhoan.sdt: INT -> VARCHAR(15) + UNIQUE
        DB::statement("ALTER TABLE `taikhoan` MODIFY `sdt` VARCHAR(15) NOT NULL");
        if (!$this->hasIndex('taikhoan', 'taikhoan_sdt_unique')) {
            Schema::table('taikhoan', function (Blueprint $table) {
                $table->unique('sdt', 'taikhoan_sdt_unique');
            });
        }

        // 2. bacsi.MaKhoa & phongkham.MaKhoa (nullable INT + index), backfill bacsi.MaKhoa
        if (!Schema::hasColumn('bacsi', 'MaKhoa')) {
            Schema::table('bacsi', function (Blueprint $table) {
                $table->integer('MaKhoa')->nullable()->after('ChuyenKhoa');
                $table->index('MaKhoa', 'bacsi_makhoa_idx');
            });
        }
        DB::statement("
            UPDATE `bacsi` b
            INNER JOIN `khoa` k ON TRIM(b.`ChuyenKhoa`) = TRIM(k.`TenKhoa`)
            SET b.`MaKhoa` = k.`MaKhoa`
            WHERE b.`MaKhoa` IS NULL
        ");

        if (!Schema::hasColumn('phongkham', 'MaKhoa')) {
            Schema::table('phongkham', function (Blueprint $table) {
                $table->integer('MaKhoa')->nullable()->after('TenPhong');
                $table->index('MaKhoa', 'phongkham_makhoa_idx');
            });
        }

        // 3. lichkham.TongTien: DECIMAL(10,2) -> DECIMAL(18,2)
        DB::statement("ALTER TABLE `lichkham` MODIFY `TongTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00");

        // 4. benhnhan: add sdt_lien_he + index cccd (non-unique to preserve legacy rows)
        if (!Schema::hasColumn('benhnhan', 'sdt_lien_he')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->string('sdt_lien_he', 15)->nullable()->after('cccd');
            });
        }
        if (!$this->hasIndex('benhnhan', 'benhnhan_cccd_idx')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->index('cccd', 'benhnhan_cccd_idx');
            });
        }

        // 5. lichlamviec: UNIQUE (MaBacSi, Ngay, MaCa)
        if (!$this->hasIndex('lichlamviec', 'lichlamviec_bacsi_ngay_ca_unique')) {
            Schema::table('lichlamviec', function (Blueprint $table) {
                $table->unique(['MaBacSi', 'Ngay', 'MaCa'], 'lichlamviec_bacsi_ngay_ca_unique');
            });
        }

        // 6. thanhtoan: add loai_giao_dich & khoa_idempotency
        Schema::table('thanhtoan', function (Blueprint $table) {
            if (!Schema::hasColumn('thanhtoan', 'loai_giao_dich')) {
                $table->string('loai_giao_dich', 30)->default('thanh_toan')->after('TrangThai');
            }
            if (!Schema::hasColumn('thanhtoan', 'khoa_idempotency')) {
                $table->string('khoa_idempotency', 64)->nullable()->after('loai_giao_dich');
                $table->unique('khoa_idempotency', 'thanhtoan_idempotency_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('thanhtoan', function (Blueprint $table) {
            if ($this->hasIndex('thanhtoan', 'thanhtoan_idempotency_unique')) {
                $table->dropUnique('thanhtoan_idempotency_unique');
            }
            if (Schema::hasColumn('thanhtoan', 'khoa_idempotency')) {
                $table->dropColumn('khoa_idempotency');
            }
            if (Schema::hasColumn('thanhtoan', 'loai_giao_dich')) {
                $table->dropColumn('loai_giao_dich');
            }
        });

        if ($this->hasIndex('lichlamviec', 'lichlamviec_bacsi_ngay_ca_unique')) {
            Schema::table('lichlamviec', function (Blueprint $table) {
                $table->dropUnique('lichlamviec_bacsi_ngay_ca_unique');
            });
        }

        if ($this->hasIndex('benhnhan', 'benhnhan_cccd_idx')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->dropIndex('benhnhan_cccd_idx');
            });
        }
        if (Schema::hasColumn('benhnhan', 'sdt_lien_he')) {
            Schema::table('benhnhan', function (Blueprint $table) {
                $table->dropColumn('sdt_lien_he');
            });
        }

        DB::statement("ALTER TABLE `lichkham` MODIFY `TongTien` DECIMAL(10,2) NOT NULL DEFAULT 0.00");

        if (Schema::hasColumn('phongkham', 'MaKhoa')) {
            Schema::table('phongkham', function (Blueprint $table) {
                if ($this->hasIndex('phongkham', 'phongkham_makhoa_idx')) {
                    $table->dropIndex('phongkham_makhoa_idx');
                }
                $table->dropColumn('MaKhoa');
            });
        }

        if (Schema::hasColumn('bacsi', 'MaKhoa')) {
            Schema::table('bacsi', function (Blueprint $table) {
                if ($this->hasIndex('bacsi', 'bacsi_makhoa_idx')) {
                    $table->dropIndex('bacsi_makhoa_idx');
                }
                $table->dropColumn('MaKhoa');
            });
        }

        if ($this->hasIndex('taikhoan', 'taikhoan_sdt_unique')) {
            Schema::table('taikhoan', function (Blueprint $table) {
                $table->dropUnique('taikhoan_sdt_unique');
            });
        }
    }
};
