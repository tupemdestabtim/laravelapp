<?php

namespace App\Imports;

use App\Models\Dusun;
use App\Models\WajibPajak;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\DB;

class WajibPajakImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        // Matikan foreign key check untuk truncate/bersihkan data jika diperlukan (dilakukan di controller)
        
        foreach ($rows as $row) 
        {
            // Abaikan jika NOP kosong atau tidak ada
            if (!isset($row['nop']) || empty(trim($row['nop']))) {
                continue;
            }

            // 1. Dusun
            $dusunName = trim($row['dusun'] ?? 'Default');
            $dusun = Dusun::firstOrCreate(['nama_dusun' => $dusunName]);

            // 2. Nominal (SESUAI PANDUAN: Target = Pokok + Denda)
            $pokok = $this->parseNumber($row['pokok_pbb'] ?? $row['pokok'] ?? 0);
            $denda = $this->parseNumber($row['denda'] ?? 0);
            $total = $pokok + $denda;

            // 3. Simpan Data
            // Gunakan updateOrCreate agar jika ada duplikat NOP di Excel tidak error, tapi mengupdate.
            // Jika Anda ingin 877 NOP, pastikan di Excel memang ada 877 NOP UNIK.
            WajibPajak::updateOrCreate(
                ['nop' => trim($row['nop'])],
                [
                    'nama'              => trim($row['nama']),
                    'dusun_id'          => $dusun->id,
                    'tahun'             => $row['tahun'] ?? date('Y'),
                    'nominal_pajak'     => $pokok,
                    'denda'             => $denda,
                    'total'             => $total,
                    'status_pembayaran' => 'Belum Bayar', // SESUAI PANDUAN: Default awal adalah Belum Bayar
                ]
            );
        }
    }

    private function parseNumber($value)
    {
        if (is_numeric($value)) return (float) $value;
        if (empty($value)) return 0;
        
        // Pembersihan angka yang lebih agresif
        $value = str_replace([' ', 'Rp', 'rp'], '', $value);
        
        // Kasus format Indonesia: 1.000,00
        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
            $value = str_replace('.', '', $value); // Hapus titik ribuan
            $value = str_replace(',', '.', $value); // Ganti koma ke titik desimal
        } 
        // Kasus format: 1,000.00 (Internasional) atau hanya ribuan: 1.000
        elseif (strpos($value, ',') !== false) {
            $value = str_replace(',', '', $value);
        }

        return (float) $value;
    }
}
