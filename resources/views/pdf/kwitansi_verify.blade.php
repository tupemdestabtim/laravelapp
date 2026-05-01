<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Kwitansi PBB</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .card {
            background: #fff;
            border-radius: 24px;
            max-width: 480px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,0.4);
        }

        .card-header {
            background: linear-gradient(135deg, #1e3a5f, #2563eb);
            padding: 28px 32px 20px;
            color: #fff;
            text-align: center;
        }

        .card-header .icon {
            font-size: 40px;
            margin-bottom: 8px;
        }

        .card-header h1 {
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 0.5px;
        }

        .card-header p {
            font-size: 12px;
            opacity: 0.75;
            margin-top: 4px;
        }

        .card-body {
            padding: 28px 32px;
        }

        .doc-badge {
            background: #eef2ff;
            color: #3730a3;
            border-radius: 8px;
            padding: 8px 14px;
            font-weight: 700;
            font-size: 13px;
            text-align: center;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        /* Valid state */
        .status-valid {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }

        .status-valid .badge-icon { font-size: 22px; }

        .status-valid .badge-text .title {
            font-weight: 700;
            color: #166534;
            font-size: 14px;
        }

        .status-valid .badge-text .sub {
            font-size: 11px;
            color: #4ade80;
        }

        /* Invalid state */
        .status-invalid {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fef2f2;
            border: 1.5px solid #fca5a5;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }

        .status-invalid .badge-icon { font-size: 22px; }

        .status-invalid .badge-text .title {
            font-weight: 700;
            color: #991b1b;
            font-size: 14px;
        }

        .status-invalid .badge-text .sub {
            font-size: 11px;
            color: #ef4444;
        }

        /* Detail rows */
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
            gap: 12px;
        }

        .detail-row:last-child { border-bottom: none; }

        .detail-row .label {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 600;
            min-width: 130px;
        }

        .detail-row .value {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            text-align: right;
        }

        .nominal-value {
            color: #15803d;
            font-size: 15px;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .pill-proses   { background: #fef3c7; color: #92400e; }
        .pill-lunas    { background: #d1fae5; color: #065f46; }
        .pill-kurang   { background: #fee2e2; color: #991b1b; }

        .footer-note {
            margin-top: 20px;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 10px;
            font-size: 10px;
            color: #64748b;
            line-height: 1.6;
            text-align: center;
        }

        .footer-note strong { color: #1e293b; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" style="width: 50px; height: 50px; object-fit: contain; margin-bottom: 12px; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));">
        @else
            <div class="icon">🏛️</div>
        @endif
        <h1 style="text-transform: uppercase; font-size: 16px; margin-bottom: 4px;">{{ $namaDesa }}</h1>
        <p>Verifikasi Kwitansi PBB Digital</p>
    </div>
    <div class="card-body">

        <div class="doc-badge">📄 {{ $nomor }}</div>

        @if($transaksi)
            <div class="status-valid">
                <div class="badge-icon">✅</div>
                <div class="badge-text">
                    <div class="title">Dokumen Valid & Terautentikasi</div>
                    <div class="sub">Kwitansi ini terdaftar dalam sistem resmi</div>
                </div>
            </div>

            <div class="detail-row">
                <span class="label">Nama Wajib Pajak</span>
                <span class="value">{{ $transaksi->wajibPajak->nama ?? '-' }}</span>
            </div>
            <div class="detail-row">
                <span class="label">NOP</span>
                <span class="value">{{ $transaksi->wajibPajak->nop ?? '-' }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Tahun Pajak</span>
                <span class="value">{{ date('Y', strtotime($transaksi->created_at)) }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Jumlah Dibayar</span>
                <span class="value nominal-value">Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Metode Pembayaran</span>
                <span class="value">{{ $transaksi->metode_pembayaran ?? 'Tunai' }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Tanggal Bayar</span>
                <span class="value">{{ \Carbon\Carbon::parse($transaksi->created_at)->locale('id')->isoFormat('D MMMM YYYY') }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Petugas</span>
                <span class="value">{{ $transaksi->user->name ?? '-' }}</span>
            </div>
            <div class="detail-row">
                <span class="label">Status</span>
                <span class="value">
                    @if($transaksi->is_kurang_bayar)
                        <span class="status-pill pill-kurang">KURANG BAYAR</span>
                    @elseif($transaksi->status === 'lunas')
                        <span class="status-pill pill-lunas">LUNAS</span>
                    @else
                        <span class="status-pill pill-proses">DALAM PROSES</span>
                    @endif
                </span>
            </div>

        @else
            <div class="status-invalid">
                <div class="badge-icon">❌</div>
                <div class="badge-text">
                    <div class="title">Dokumen Tidak Ditemukan</div>
                    <div class="sub">Nomor dokumen ini tidak terdaftar dalam sistem</div>
                </div>
            </div>
            <p style="font-size:12px; color:#64748b; text-align:center; margin-top:8px;">
                Kwitansi dengan nomor <strong>{{ $nomor }}</strong> tidak ada atau telah dihapus. Harap hubungi petugas desa untuk klarifikasi.
            </p>
        @endif

        <div class="footer-note">
            <strong>🔒 Sistem Resmi PBB</strong><br>
            Halaman ini dioperasikan oleh sistem informasi resmi pemerintah desa.
            Jika Anda mencurigai pemalsuan dokumen, segera laporkan ke kantor desa setempat.
        </div>
    </div>
</div>
</body>
</html>
