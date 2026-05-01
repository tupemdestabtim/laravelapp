<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';

    protected $fillable = [
        'id_client',
        'nomor_dokumen',
        'wajib_pajak_id',
        'user_id',
        'nominal_bayar',
        'is_kurang_bayar',
        'metode_pembayaran',
        'foto_bukti',
        'bukti_transfer',
        'tanda_tangan_wp',
        'tanda_tangan_kadus',
        'latitude',
        'longitude',
        'status',
        'catatan_verifikasi',
        'status_setoran',
        'disetor_at',
        'verified_by',
        'verified_at',
        'rejected_by',
        'rejected_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
        'disetor_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($transaksi) {
            $nomor = 'KWT-' . date('Y') . '-' . str_pad($transaksi->id, 6, '0', STR_PAD_LEFT);
            $transaksi->update(['nomor_dokumen' => $nomor]);
        });
    }

    public function wajibPajak()
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

