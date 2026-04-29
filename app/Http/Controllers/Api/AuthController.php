<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WajibPajak;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan salah.'],
            ]);
        }

        $stats = [
            'total_wp' => WajibPajak::where('dusun_id', $user->dusun_id)->count(),
            'lunas_wp' => Transaksi::where('user_id', $user->id)->where('status', 'lunas')->count(),
            'target_idr' => WajibPajak::where('dusun_id', $user->dusun_id)->sum('total'),
            'realisasi_idr' => Transaksi::where('user_id', $user->id)
                ->where('status', 'lunas')
                ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id')
                ->sum('wajib_pajak.total'),
        ];

        return response()->json([
            'token' => $user->createToken($request->device_name)->plainTextToken,
            'user' => $user->load('dusun'),
            'stats' => $stats
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('dusun');
        
        // Tambahkan statistik performa untuk mobile
        $stats = [
            'total_wp' => WajibPajak::where('dusun_id', $user->dusun_id)->count(),
            'lunas_wp' => Transaksi::where('user_id', $user->id)->where('status', 'lunas')->count(),
            'target_idr' => WajibPajak::where('dusun_id', $user->dusun_id)->sum('total'),
            'realisasi_idr' => Transaksi::where('user_id', $user->id)
                ->where('status', 'lunas')
                ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id')
                ->sum('wajib_pajak.total'),
        ];

        return response()->json([
            'user' => $user,
            'stats' => $stats
        ]);
    }
}
