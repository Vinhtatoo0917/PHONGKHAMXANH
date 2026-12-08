<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KetLuanKham extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ketluankham';
    protected $primaryKey = 'MaKetLuanKham';
    public $timestamps = false;

    protected $fillable = [
        'MaLichKham',
        'MaBacSi',
        'MaBenh',
        'ChanDoan',
        'TinhTrang',
        'HuongDieuTri',
        'NgayKetLuan',
        'trang_thai',
        'ma_icd10_chinh',
        'dang_chinh_sua_boi',
        'khoa_chinh_sua_luc',
        'ky_luc',
    ];

    public function lichKham()
    {
        return $this->belongsTo(LichKham::class, 'MaLichKham', 'MaLichKham');
    }

    public function bacSi()
    {
        return $this->belongsTo(BacSi::class, 'MaBacSi', 'MaBacSi');
    }

    public function benh()
    {
        return $this->belongsTo(Benh::class, 'MaBenh', 'MaBenh');
    }
}
