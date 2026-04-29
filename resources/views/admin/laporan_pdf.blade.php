<!DOCTYPE html>
<html>
<head>
    <title>Laporan Realisasi PBB</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h2 { margin: 0; text-transform: uppercase; }
        .header p { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #f2f2f2; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; font-size: 9px; }
        td { padding: 8px; border: 1px solid #ddd; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer-table { margin-top: 50px; border: none; }
        .footer-table td { border: none; width: 33%; text-align: center; }
        .total-row { background: #f9f9f9; font-weight: bold; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Laporan Realisasi Pembayaran PBB</h2>
        <p>Pemerintah Desa - Sistem Informasi PBB Digital</p>
        <p style="font-size: 9px;">
            Periode: {{ $filter['start_date'] ?? 'Awal' }} s/d {{ $filter['end_date'] ?? 'Sekarang' }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">Tgl Lunas</th>
                <th width="18%">NOP</th>
                <th>Nama Wajib Pajak</th>
                <th width="15%">Dusun</th>
                <th width="15%">Petugas (Kadus)</th>
                <th width="15%">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($data as $item)
            <tr>
                <td class="text-center">{{ $no++ }}</td>
                <td class="text-center">{{ date('d/m/Y', strtotime($item->verified_at)) }}</td>
                <td class="text-center">{{ $item->wajibPajak->nop }}</td>
                <td>{{ $item->wajibPajak->nama }}</td>
                <td class="text-center">{{ $item->wajibPajak->dusun->nama_dusun ?? '-' }}</td>
                <td class="text-center">{{ $item->user->name }}</td>
                <td class="text-right">{{ number_format($item->wajibPajak->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="6" class="text-right">TOTAL REALISASI TERKUMPUL</td>
                <td class="text-right">Rp {{ number_format($total, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="footer-table">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Kepala Desa</strong>
                <br><br><br><br>
                ( ........................... )
            </td>
            <td></td>
            <td>
                Dicetak pada: {{ date('d/m/Y H:i') }}<br>
                <strong>Bendahara Desa</strong>
                <br><br><br><br>
                ( ........................... )
            </td>
        </tr>
    </table>
</body>
</html>
