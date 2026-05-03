<?php

use App\Http\Controllers\WebController;
use App\Http\Controllers\SettingController;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/



Route::get('/', function () {
    return redirect()->route('login');
});

// Auth Routes
Route::get('/login', [WebController::class, 'login'])->name('login');
Route::post('/login', [WebController::class, 'authenticate']);
Route::post('/logout', [WebController::class, 'logout'])->name('logout');

// Protected Admin Routes
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [WebController::class, 'dashboard'])->name('dashboard');
    
    // Wajib Pajak
    Route::get('/wajib-pajak', [WebController::class, 'wajibPajak'])->name('wajib-pajak.index');
    Route::post('/wajib-pajak', [WebController::class, 'storeWajibPajak'])->name('wajib-pajak.store');
    Route::put('/wajib-pajak/{id}', [WebController::class, 'updateWajibPajak'])->name('wajib-pajak.update');
    Route::delete('/wajib-pajak/{id}', [WebController::class, 'destroyWajibPajak'])->name('wajib-pajak.destroy');
    Route::post('/wajib-pajak/import', [WebController::class, 'importWajibPajak'])->name('wajib-pajak.import');

    // Dusun
    Route::get('/dusun', [WebController::class, 'dusun'])->name('dusun.index');

    // Kepala Dusun (Kadus)
    Route::get('/kadus', [WebController::class, 'kadus'])->name('kadus.index');
    Route::post('/kadus', [WebController::class, 'storeKadus'])->name('kadus.store');
    Route::delete('/kadus/{id}', [WebController::class, 'deleteKadus'])->name('kadus.delete');

    // Penagihan & Verifikasi
    Route::get('/penagihan', [WebController::class, 'penagihan'])->name('penagihan.index');
    Route::get('/verifikasi-lunas', [WebController::class, 'verifikasiLunas'])->name('penagihan.pending');
    Route::post('/penagihan/{id}/verifikasi', [WebController::class, 'verifikasiTransaksi'])->name('penagihan.verifikasi');
    Route::post('/penagihan/{id}/reject', [WebController::class, 'rejectTransaksi'])->name('penagihan.reject');

    // Laporan
    Route::get('/laporan', [WebController::class, 'laporan'])->name('laporan.index');
    Route::get('/laporan/cetak', [WebController::class, 'cetakLaporan'])->name('laporan.cetak');
    Route::get('/laporan/export', [WebController::class, 'exportLaporan'])->name('laporan.export');
    Route::get('/performa', [WebController::class, 'performa'])->name('admin.performa');

    // Metode Pembayaran
    Route::get('/metode-pembayaran', [WebController::class, 'metodePembayaran'])->name('metode-pembayaran.index');
    Route::post('/metode-pembayaran', [WebController::class, 'storeMetodePembayaran'])->name('metode-pembayaran.store');
    Route::delete('/metode-pembayaran/{id}', [WebController::class, 'deleteMetodePembayaran'])->name('metode-pembayaran.delete');

    // Pengaturan
    Route::get('/settings/mobile', [SettingController::class, 'mobile'])->name('admin.settings.mobile');
    Route::put('/settings/mobile', [SettingController::class, 'updateMobile'])->name('admin.settings.mobile.update');

    // Notifikasi
    Route::get('/notifications', [WebController::class, 'notifications'])->name('admin.notifications');
    Route::get('/notifications/count', [WebController::class, 'notificationCount'])->name('admin.notifications.count');
    Route::post('/notifications/{id}/read', [WebController::class, 'markNotificationAsRead'])->name('admin.notifications.read');
});

// Authenticated Routes (Any Role)
Route::middleware('auth')->group(function () {
    // Secure private file serving
    Route::get('/private-file/{path}', function ($path) {
        $fullPath = storage_path('app/' . $path);
        if (!file_exists($fullPath)) {
            abort(404);
        }
        return response()->file($fullPath);
    })->where('path', '.*')->name('private.file');

    // Kwitansi PDF
    Route::get('/kwitansi/{id}/download', function($id) {
        $transaksi = Transaksi::with(['wajibPajak', 'user'])->findOrFail($id);
        
        // P0-4 Fix: Otorisasi Kwitansi
        if (Auth::user()->role !== 'admin' && $transaksi->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke kwitansi ini.');
        }

        // Ambil Pengaturan
        $settings = \App\Models\Setting::where('group', 'mobile')->pluck('value', 'key');
        $namaDesa = $settings['nama_desa'] ?? 'PEMERINTAH DESA';
        $logoBase64 = null;

        if (isset($settings['app_logo']) && file_exists(storage_path('app/public/' . $settings['app_logo']))) {
            $logoPath = storage_path('app/public/' . $settings['app_logo']);
            $logoExt = pathinfo($logoPath, PATHINFO_EXTENSION);
            $logoMime = strtolower($logoExt) === 'jpg' ? 'jpeg' : $logoExt;
            $logoBase64 = 'data:image/' . $logoMime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }

        $wpExt = $transaksi->tanda_tangan_wp ? pathinfo($transaksi->tanda_tangan_wp, PATHINFO_EXTENSION) : 'png';
        $wpMime = strtolower($wpExt) === 'jpg' ? 'jpeg' : $wpExt;
        $ttdWpBase64 = file_exists(storage_path('app/' . $transaksi->tanda_tangan_wp))
            ? 'data:image/' . $wpMime . ';base64,' . base64_encode(file_get_contents(storage_path('app/' . $transaksi->tanda_tangan_wp)))
            : null;

        $kadusExt = $transaksi->tanda_tangan_kadus ? pathinfo($transaksi->tanda_tangan_kadus, PATHINFO_EXTENSION) : 'png';
        $kadusMime = strtolower($kadusExt) === 'jpg' ? 'jpeg' : $kadusExt;
        $ttdKadusBase64 = file_exists(storage_path('app/' . $transaksi->tanda_tangan_kadus))
            ? 'data:image/' . $kadusMime . ';base64,' . base64_encode(file_get_contents(storage_path('app/' . $transaksi->tanda_tangan_kadus)))
            : null;
        $verifyUrl  = url('/kwitansi/verify/' . $transaksi->nomor_dokumen);
        $qrImage    = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(1)->generate($verifyUrl);
        $qrBase64   = 'data:image/svg+xml;base64,' . base64_encode($qrImage);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.kwitansi', [
            'transaksi'       => $transaksi,
            'wp'              => $transaksi->wajibPajak,
            'petugas'         => $transaksi->user,
            'ttdWpBase64'     => $ttdWpBase64,
            'ttdKadusBase64'  => $ttdKadusBase64,
            'verifyUrl'       => $verifyUrl,
            'qrBase64'        => $qrBase64,
            'tahun'           => date('Y', strtotime($transaksi->created_at)),
            'namaDesa'        => $namaDesa,
            'logoBase64'      => $logoBase64,
        ])->setPaper('A5', 'portrait');
        return $pdf->stream('kwitansi-' . $transaksi->nomor_dokumen . '.pdf');
    })->name('kwitansi.download');
});


// ─── Public: Halaman verifikasi QR kwitansi (tanpa login) ───────────────────
Route::get('/kwitansi/verify/{nomor}', function($nomor) {
    $transaksi = Transaksi::with(['wajibPajak', 'user'])
        ->where('nomor_dokumen', $nomor)
        ->first();

    // Ambil Pengaturan
    $settings = \App\Models\Setting::where('group', 'mobile')->pluck('value', 'key');
    $namaDesa = $settings['nama_desa'] ?? 'PEMERINTAH DESA';
    $logoUrl = isset($settings['app_logo']) ? asset('storage/' . $settings['app_logo']) : null;

    return view('pdf.kwitansi_verify', compact('transaksi', 'nomor', 'namaDesa', 'logoUrl'));
})->name('kwitansi.verify');
