<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\WajibPajakController;
use App\Http\Controllers\SettingController;
use App\Models\MetodePembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/app-settings', [SettingController::class, 'apiIndex']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Wajib Pajak
    Route::get('/wajib-pajak', [WajibPajakController::class, 'index']);
    Route::get('/wajib-pajak/search', [WajibPajakController::class, 'search']);
    Route::get('/wajib-pajak/{id}', [WajibPajakController::class, 'show']);

    // Transaksi
    Route::get('/transaksi/my', [TransaksiController::class, 'myTransactions']);
    Route::get('/transaksi/performance', [TransaksiController::class, 'performance']);
    Route::post('/transaksi', [TransaksiController::class, 'store']);
    Route::get('/transaksi/{id}/kwitansi', [TransaksiController::class, 'kwitansi']);

    // Notifikasi
    Route::get('/notifications', function(Request $request) {
        return response()->json($request->user()->notifications()->paginate(20));
    });
    Route::post('/notifications/{id}/read', function(Request $request, $id) {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        return response()->json(['message' => 'Read']);
    });

    // Master Data untuk Mobile
    Route::get('/metode-pembayaran', function() {
        return response()->json(MetodePembayaran::where('is_active', true)->get());
    });
});
