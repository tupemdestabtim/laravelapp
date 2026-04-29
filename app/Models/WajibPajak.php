<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WajibPajak extends Model
{
    use HasFactory;

    protected $table = 'wajib_pajak';

    protected $fillable = [
        'id_client',
        'nama',
        'nop',
        'alamat',
        'luas_tanah',
        'nominal_pajak',
        'denda',
        'total',
        'dusun_id',
        'tahun',
        'status_pembayaran',
    ];

    public function dusun()
    {
        return $this->belongsTo(Dusun::class);
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class);
    }

    public function latestTransaksi()
    {
        return $this->hasOne(Transaksi::class)->latestOfMany();
    }

    public function getBapedaUrlAttribute()
    {
        $formattedNop = "pbb/" . $this->nop;
        $base64Nop = base64_encode($formattedNop);
        return "https://terano.pendapatangtlokab.com/pdrd/info/" . $base64Nop;
    }
}
