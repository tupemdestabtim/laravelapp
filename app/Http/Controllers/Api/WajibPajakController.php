<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WajibPajak;
use Illuminate\Http\Request;

class WajibPajakController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = WajibPajak::with(['dusun:id,nama_dusun', 'latestTransaksi']);

            // P0-2 Fix: Enforce scoping by dusun_id for non-admins
            if ($user->role !== 'admin') {
                $query->where('dusun_id', $user->dusun_id);
            } elseif ($request->filled('dusun_id')) {
                $query->where('dusun_id', $request->dusun_id);
            }

            $paginator = $query->latest()->paginate(20);
            
            $items = [];
            foreach ($paginator->items() as $wp) {
                $items[] = [
                    'id' => (int) $wp->id,
                    'id_client' => (string) $wp->id_client,
                    'nama' => (string) ($wp->nama ?? ''),
                    'nop' => (string) ($wp->nop ?? ''),
                    'nominal_pajak' => (string) ($wp->nominal_pajak ?? '0'),
                    'denda' => (string) ($wp->denda ?? '0'),
                    'total' => (string) ($wp->total ?? '0'),
                    'status_pembayaran' => (string) ($wp->status_pembayaran ?? 'Belum Bayar'),
                    'tahun' => (string) ($wp->tahun ?? ''),
                    'dusun' => $wp->dusun ? [
                        'id' => (int) $wp->dusun->id,
                        'nama_dusun' => (string) $wp->dusun->nama_dusun
                    ] : null,
                    'latest_transaksi' => $wp->latestTransaksi ? [
                        'status' => $wp->latestTransaksi->status,
                        'catatan_verifikasi' => $wp->latestTransaksi->catatan_verifikasi
                    ] : null
                ];
            }

            return response()->json([
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'data' => $items
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Server Error. Please try again later.'], 500);
        }
    }

    public function search(Request $request)
    {
        $request->validate(['nop' => 'required']);
        $user = $request->user();
        
        $query = WajibPajak::where('nop', $request->nop)->with(['dusun', 'latestTransaksi']);

        // P0-2 Fix: Enforce scoping by dusu_id for non-admins
        if ($user->role !== 'admin') {
            $query->where('dusun_id', $user->dusun_id);
        }

        $wajibPajak = $query->firstOrFail();
        return response()->json($wajibPajak);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $query = WajibPajak::with(['dusun', 'latestTransaksi']);

        // P0-2 Fix: Enforce scoping by dusun_id for non-admins
        if ($user->role !== 'admin') {
            $query->where('dusun_id', $user->dusun_id);
        }

        $wajibPajak = $query->findOrFail($id);
        return response()->json($wajibPajak);
    }
}
