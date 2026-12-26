<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonThuoc extends Model
{
    use SoftDeletes;
    protected $table = 'donthuoc';
    protected $primaryKey = 'MaDonThuoc';
    public $timestamps = false;

    protected $fillable = [
        'MaLichKham',
        'MaBacSi',
        'NgayKe',
        'trang_thai',
        'nguon_cap_thuoc',
    ];

    public function chiTiet()
    {
        return $this->hasMany(CtDonThuoc::class, 'MaDonThuoc', 'MaDonThuoc');
    }
}
