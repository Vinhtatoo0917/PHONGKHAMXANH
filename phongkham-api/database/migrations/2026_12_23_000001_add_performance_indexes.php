<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) {
                return;
            }
        }
        $exists = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        if (!empty($exists)) {
            return;
        }
        $colSql = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
        DB::statement("CREATE INDEX `{$indexName}` ON `{$table}` ({$colSql})");
    }

    public function up(): void
    {
        $this->addIndexIfMissing('thanhtoan', 'idx_tt_trangthai_thoidiem', ['TrangThai', 'ThoiDiem']);
        $this->addIndexIfMissing('hoadon', 'idx_hd_trangthai_ngaytao', ['TrangThai', 'NgayTao']);
        $this->addIndexIfMissing('audit_log', 'idx_audit_created_at', ['created_at']);
        $this->addIndexIfMissing('yeu_cau_hoan_tien', 'idx_hoantien_trangthai_created', ['trang_thai', 'created_at']);
        $this->addIndexIfMissing('y_lenh', 'idx_ylenh_trangthai_uutien', ['trang_thai', 'muc_uu_tien']);
    }

    public function down(): void
    {
        $drops = [
            ['thanhtoan', 'idx_tt_trangthai_thoidiem'],
            ['hoadon', 'idx_hd_trangthai_ngaytao'],
            ['audit_log', 'idx_audit_created_at'],
            ['yeu_cau_hoan_tien', 'idx_hoantien_trangthai_created'],
            ['y_lenh', 'idx_ylenh_trangthai_uutien'],
        ];
        foreach ($drops as [$table, $indexName]) {
            if (Schema::hasTable($table)) {
                $exists = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
                if (!empty($exists)) {
                    DB::statement("DROP INDEX `{$indexName}` ON `{$table}`");
                }
            }
        }
    }
};
