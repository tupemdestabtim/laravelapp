<?php

namespace App\Exports;

use App\Models\Transaksi;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class TransaksiExport implements FromQuery, WithMapping, WithHeadings, ShouldAutoSize
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function query()
    {
        $query = Transaksi::with(['wajibPajak', 'user', 'verifier', 'wajibPajak.dusun'])->where('status', 'lunas');

        if ($this->request->filled('start_date')) {
            $query->whereDate('verified_at', '>=', $this->request->start_date);
        }
        if ($this->request->filled('end_date')) {
            $query->whereDate('verified_at', '<=', $this->request->end_date);
        }
        if ($this->request->filled('dusun_id')) {
            $query->whereHas('wajibPajak', function($q) {
                $q->where('dusun_id', $this->request->dusun_id);
            });
        }
        if ($this->request->filled('user_id')) {
            $query->where('user_id', $this->request->user_id);
        }

        return $query->latest('verified_at');
    }

    public function headings(): array
    {
        return [
            'Nomor Dokumen',
            'Tanggal Verifikasi',
            'Nama Wajib Pajak',
            'NOP',
            'Dusun',
            'Nominal Bayar',
            'Metode Pembayaran',
            'Nama Kadus (Petugas)',
            'Diverifikasi Oleh',
            'Koordinat (Lat, Long)',
            'Status Setoran',
            'Catatan'
        ];
    }

    public function map($trx): array
    {
        return [
            $trx->nomor_dokumen,
            $trx->verified_at ? $trx->verified_at->format('d/m/Y H:i') : '-',
            $trx->wajibPajak->nama,
            $trx->wajibPajak->nop,
            $trx->wajibPajak->dusun->nama_dusun,
            $trx->nominal_bayar,
            $trx->metode_pembayaran,
            $trx->user->name,
            $trx->verifier->name ?? '-',
            $trx->latitude . ',' . $trx->longitude,
            $trx->status_setoran,
            $trx->catatan_verifikasi
        ];
    }
}
