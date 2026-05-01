<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kwitansi PBB - {{ $transaksi->nomor_dokumen }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #000;
            background: #fff;
            padding: 10px;
        }

        /* ─── HEADER ─────────────────────────────────── */
        .header {
            text-align: center;
            border-bottom: 3px double #1e3a5f;
            padding-bottom: 12px;
            margin-bottom: 16px;
            position: relative;
        }

        .header .logo-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 60px;
            height: 60px;
        }

        .header .logo-container img {
            max-width: 60px;
            max-height: 60px;
            object-fit: contain;
        }

        .header .village-name {
            font-size: 16px;
            font-weight: 900;
            color: #1e3a5f;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header .title {
            font-size: 17px;
            font-weight: bold;
            color: #1e3a5f;
            letter-spacing: 1px;
            margin: 4px 0 2px;
            text-transform: uppercase;
        }

        .header .subtitle {
            font-size: 10px;
            color: #555;
        }

        /* ─── NOMOR DOKUMEN BADGE ─────────────────────── */
        .doc-number-bar {
            background: #1e3a5f;
            color: #fff;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 10px;
            text-align: center;
            margin-bottom: 14px;
            letter-spacing: 1px;
        }

        /* ─── BODY TEXT ───────────────────────────────── */
        .receipt-body {
            border: 1px solid #ccc;
            padding: 10px;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .receipt-body p {
            font-size: 12px;
            color: #000;
        }

        /* ─── DETAIL TABLE ────────────────────────────── */
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 12px;
        }

        .detail-table th {
            background-color: #eee;
            color: #000;
            padding: 6px;
            text-align: left;
            border: 1px solid #ccc;
        }

        .detail-table td {
            padding: 6px;
            border: 1px solid #ccc;
        }

        .detail-table .label {
            color: #333;
            width: 40%;
        }

        .detail-table .value {
            font-weight: bold;
            color: #000;
        }

        .nominal-row td {
            font-size: 13px;
            font-weight: bold;
        }

        /* ─── STATUS BADGE ────────────────────────────── */
        .status-badge {
            font-weight: bold;
        }

        /* ─── SIGNATURES ──────────────────────────────── */
        .signatures {
            width: 100%;
            margin-bottom: 14px;
        }

        .sig-col {
            width: 45%;
            text-align: center;
            display: inline-block;
            vertical-align: top;
        }

        .sig-col-spacer {
            width: 10%;
            display: inline-block;
        }

        .sig-title {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a5f;
            margin-bottom: 4px;
        }

        .sig-box {
            border: 1px solid #ccc;
            height: 70px;
            text-align: center;
            vertical-align: middle;
            margin-bottom: 4px;
            padding-top: 2px;
        }

        .sig-box img {
            max-width: 100%;
            max-height: 68px;
            object-fit: contain;
        }

        .sig-name {
            font-size: 9px;
            color: #555;
            border-top: 1px solid #ccc;
            padding-top: 3px;
            margin-top: 3px;
        }

        /* ─── FOTO BUKTI ──────────────────────────────── */
        .foto-section {
            margin-bottom: 14px;
            text-align: center;
        }

        .foto-section .foto-title {
            font-size: 10px;
            font-weight: bold;
            color: #1e3a5f;
            margin-bottom: 4px;
        }

        .foto-section img {
            max-width: 180px;
            max-height: 130px;
            border: 1px solid #dde3ee;
            border-radius: 4px;
            object-fit: cover;
        }



        /* ─── WATERMARK (kurang bayar) ──────────────────── */
        .watermark {
            position: absolute;
            top: 40%;
            left: 20%;
            font-size: 40px;
            color: #ffdddd;
            font-weight: bold;
            z-index: -1;
        }
    </style>
</head>
<body>

@if($transaksi->is_kurang_bayar)
<div class="watermark">KURANG BAYAR</div>
@endif

{{-- ═══ HEADER ═══════════════════════════════════════ --}}
<div class="header">
    @if($logoBase64)
    <div class="logo-container">
        <img src="{{ $logoBase64 }}" alt="Logo">
    </div>
    @endif
    <div class="village-name">{{ $namaDesa }}</div>
    <div class="title">Kwitansi Pembayaran PBB {{ $tahun }}</div>
    <div class="subtitle">Pajak Bumi dan Bangunan Perdesaan dan Perkotaan (PBB-P2)</div>
</div>

{{-- ═══ NOMOR DOKUMEN ════════════════════════════════ --}}
<div class="doc-number-bar">
    No. Dokumen: <strong>{{ $transaksi->nomor_dokumen }}</strong>
    &nbsp;&nbsp;|&nbsp;&nbsp;
    Tanggal: {{ \Carbon\Carbon::parse($transaksi->created_at)->locale('id')->isoFormat('D MMMM YYYY') }}
</div>

{{-- ═══ BODY TEKS KWITANSI ═══════════════════════════ --}}
<div class="receipt-body">
    <p>
        Telah diterima dari <strong>{{ $wp->nama }}</strong>
        dengan NOP <strong>{{ $wp->nop }}</strong>
        sejumlah <strong>Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</strong>
        untuk pembayaran Pajak Bumi Bangunan (PBB) tahun <strong>{{ $tahun }}</strong>.
    </p>
</div>

{{-- ═══ TABEL DETAIL ══════════════════════════════════ --}}
<table class="detail-table">
    <tr>
        <th colspan="2">Detail Pembayaran</th>
    </tr>
    <tr>
        <td class="label">Nama Wajib Pajak</td>
        <td class="value">{{ $wp->nama }}</td>
    </tr>
    <tr>
        <td class="label">NOP</td>
        <td class="value">{{ $wp->nop }}</td>
    </tr>
    <tr>
        <td class="label">Tagihan PBB</td>
        <td class="value">Rp {{ number_format($wp->total, 0, ',', '.') }}</td>
    </tr>
    <tr class="nominal-row">
        <td class="label">Jumlah Dibayar</td>
        <td class="value">Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</td>
    </tr>
    <tr>
        <td class="label">Metode Pembayaran</td>
        <td class="value">{{ $transaksi->metode_pembayaran ?? 'Tunai' }}</td>
    </tr>
    <tr>
        <td class="label">Status</td>
        <td class="value">
            @if($transaksi->is_kurang_bayar)
                <span class="status-badge status-kurang">KURANG BAYAR</span>
            @else
                <span class="status-badge status-lunas">LUNAS</span>
            @endif
        </td>
    </tr>
    <tr>
        <td class="label">Petugas Pemungut</td>
        <td class="value">{{ $petugas->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Tahun Pajak</td>
        <td class="value">{{ $tahun }}</td>
    </tr>
</table>

{{-- ═══ TANDA TANGAN ══════════════════════════════════ --}}
<table class="signatures" style="width:100%">
    <tr>
        <td style="width:48%; text-align:center; vertical-align:bottom;">
            <div class="sig-title">Tanda Tangan Wajib Pajak</div>
            <div class="sig-box">
                @if($ttdWpBase64)
                    <img src="{{ $ttdWpBase64 }}" alt="TTD WP">
                @endif
            </div>
            <div class="sig-name">{{ $wp->nama }}</div>
        </td>
        <td style="width:4%"></td>
        <td style="width:48%; text-align:center; vertical-align:bottom;">
            <div class="sig-title">Tanda Tangan Petugas / Kadus</div>
            <div class="sig-box">
                @if($ttdKadusBase64)
                    <img src="{{ $ttdKadusBase64 }}" alt="TTD Kadus">
                @endif
            </div>
            <div class="sig-name">{{ $petugas->name ?? 'Kepala Dusun' }}</div>
        </td>
    </tr>
</table>

{{-- ═══ FOOTER + QR ═══════════════════════════════════ --}}
<table style="width: 100%; border-top: 1px solid #dde3ee; margin-top: 10px; padding-top: 10px;">
    <tr>
        <td style="width: 120px; text-align: center; vertical-align: top;">
            <img src="{{ $qrBase64 }}" alt="QR Verifikasi" style="width: 90px; height: 90px;">
            <div style="font-size: 8px; color: #777; margin-top: 3px;">Scan untuk verifikasi</div>
        </td>
        <td style="padding-left: 14px; vertical-align: top; font-size: 9px; color: #666; line-height: 1.6;">
            <strong style="display: block; font-size: 10px; color: #1e3a5f; margin-bottom: 4px;">🔒 Verifikasi Dokumen</strong>
            Kwitansi ini dapat diverifikasi keasliannya melalui sistem. Scan QR code atau kunjungi URL berikut:
            <div style="font-size: 8px; color: #1e3a5f; word-break: break-all; margin-top: 4px; background: #eef2ff; padding: 3px 5px; border-radius: 3px;">{{ $verifyUrl }}</div>
            <br>
            Dokumen ini diterbitkan secara otomatis oleh Sistem Informasi PBB dan sah tanpa tanda tangan basah tambahan.
            Nomor dokumen bersifat unik dan tidak dapat diduplikasi.
        </td>
    </tr>
</table>

</body>
</html>
