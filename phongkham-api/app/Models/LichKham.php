<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LichKham extends Model
{
    use SoftDeletes;
    protected $table = 'lichkham';
    protected $primaryKey = 'MaLichKham';
    public $timestamps = false;

    protected $fillable = [
        'MaBenhNhan',
        'SoThuTu',
        'TrangThai',
        'TrangThaiThanhToan',
        'TongTien',
        'la_uu_tien',
        'doi_tuong_uu_tien',
        'den_tre',
        'bat_dau_kham_luc',
        'hoan_thanh_luc',
        'ThoiDiemCheckIn',
        'ThoiDiemCheckOut',
        'MaNhanVienCheckIn',
        'MaLichLamViec',
        'loai_kham',
        'lich_hen_goc_id',
        'tien_coc',
        'trang_thai_coc',
        'khoa_idempotency_coc',
        'ly_do_kham',
        'MAOTP'
    ];

    protected $casts = [
        'ThoiDiemCheckIn' => 'datetime',
        'ThoiDiemCheckOut' => 'datetime',
    ];

    public function benhNhan(): BelongsTo
    {
        return $this->belongsTo(BenhNhan::class, 'MaBenhNhan', 'MaBenhNhan');
    }

    public function lichLamViec(): BelongsTo
    {
        return $this->belongsTo(LichLamViec::class, 'MaLichLamViec', 'MaLichLamViec');
    }

    public function chiTietLichKham(): HasMany
    {
        return $this->hasMany(ChiTietLichKham::class, 'MaLichKham', 'MaLichKham');
    }

    public function ketLuanKham()
    {
        return $this->hasOne(KetLuanKham::class, 'MaLichKham', 'MaLichKham');
    }

    /**
     * Cấp số thứ tự kế tiếp riêng cho từng ca khám (MaLichLamViec),
     * bỏ qua lịch đã hủy hoặc đã xóa mềm.
     */
    public static function nextQueueNumber(int $maLichLamViec, ?int $excludeMaLichKham = null): int
    {
        $query = static::query()
            ->where('MaLichLamViec', $maLichLamViec)
            ->whereNotNull('SoThuTu')
            ->whereNotIn('TrangThai', ['cancelled', 'huy']);

        if ($excludeMaLichKham !== null) {
            $query->where('MaLichKham', '!=', $excludeMaLichKham);
        }

        $maxStt = $query->lockForUpdate()->max('SoThuTu');

        return ((int) $maxStt) + 1;
    }

    public function donThuoc()
    {
        return $this->hasOne(DonThuoc::class, 'MaLichKham', 'MaLichKham');
    }

    public function phieuChiDinh()
    {
        return $this->hasMany(PhieuChiDinh::class, 'MaLichKham', 'MaLichKham');
    }
}
