<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );
        return !empty($rows);
    }

    public function up(): void
    {
        if (!$this->indexExists('taikhoan', 'idx_taikhoan_access_token')) {
            DB::statement('CREATE INDEX idx_taikhoan_access_token ON taikhoan (AccessToken)');
        }
        if (!$this->indexExists('taikhoan', 'idx_taikhoan_refresh_token')) {
            DB::statement('CREATE INDEX idx_taikhoan_refresh_token ON taikhoan (refresh_token)');
        }
        if (!$this->indexExists('chitietphieuchidinh', 'idx_ct_phieu_tt')) {
            DB::statement('CREATE INDEX idx_ct_phieu_tt ON chitietphieuchidinh (MaPhieu, trang_thai_ket_qua)');
        }
    }

    public function down(): void
    {
        if ($this->indexExists('taikhoan', 'idx_taikhoan_access_token')) {
            DB::statement('DROP INDEX idx_taikhoan_access_token ON taikhoan');
        }
        if ($this->indexExists('taikhoan', 'idx_taikhoan_refresh_token')) {
            DB::statement('DROP INDEX idx_taikhoan_refresh_token ON taikhoan');
        }
        if ($this->indexExists('chitietphieuchidinh', 'idx_ct_phieu_tt')) {
            DB::statement('DROP INDEX idx_ct_phieu_tt ON chitietphieuchidinh');
        }
    }
};
