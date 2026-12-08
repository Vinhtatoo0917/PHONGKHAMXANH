<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhieuChiDinh extends Model
{
    use SoftDeletes;
    protected $table = 'phieuchidinh';
    protected $primaryKey = 'MaPhieu';
    public $timestamps = false; // Based on SQL structure NgayChiDinh has default CURRENT_TIMESTAMP

    protected $fillable = [
        'MaLichKham',
        'MaBacSi',
        'ma_bac_si_chi_dinh',
        'muc_uu_tien',
        'la_gia_tri_nguy_hiem',
        'bs_da_nhan_luc',
        'NgayChiDinh',
        'TrangThai',
        'GhiChu'
    ];

    public function lichKham()
    {
        return $this->belongsTo(LichKham::class, 'MaLichKham', 'MaLichKham');
    }

    public function bacSi()
    {
        return $this->belongsTo(BacSi::class, 'MaBacSi', 'MaBacSi');
    }

    public function chiTiet()
    {
        return $this->hasMany(ChiTietPhieuChiDinh::class, 'MaPhieu', 'MaPhieu');
    }
}
