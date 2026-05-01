<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use App\Models\Transaksi;
use App\Models\WajibPajak;
use App\Models\User;
use App\Models\MetodePembayaran;
use App\Imports\WajibPajakImport;
use App\Exports\TransaksiExport;
use App\Notifications\TransactionStatusNotification;
use Illuminate\Support\Facades\Notification;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class WebController extends Controller
{
    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->intended('dashboard');
        }

        return back()->withErrors([
            'email' => 'Kredensial tidak ditemukan dalam sistem kami.',
        ])->onlyInput('email');
    }

    public function dashboard()
    {
        $user = Auth::user();

        // JIKA ADMIN: Tampilkan Statistik Global
        if ($user->role === 'admin') {
            $totalTarget = WajibPajak::selectRaw('SUM(nominal_pajak + denda) as total')->value('total') ?? 0;
            $totalRealisasi = Transaksi::where('status', 'lunas')
                ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id')
                ->selectRaw('SUM(wajib_pajak.nominal_pajak + wajib_pajak.denda) as total')
                ->value('total') ?? 0;

            $stats = [
                'total_target' => $totalTarget,
                'total_realisasi' => $totalRealisasi,
                'transaksi_proses' => Transaksi::where('status', 'proses')->count(),
                'total_wp' => WajibPajak::count(),
            ];

            $recent_transactions = Transaksi::with(['wajibPajak', 'user'])
                ->where('status', 'proses')
                ->latest()
                ->take(5)
                ->get();

            $dusun_stats = Dusun::all()->map(function ($dusun) {
                $target = WajibPajak::where('dusun_id', $dusun->id)->sum('total');
                $realisasi = Transaksi::where('transaksi.status', 'lunas')
                    ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id')
                    ->where('wajib_pajak.dusun_id', $dusun->id)
                    ->sum('wajib_pajak.total');
                
                $dusun->persentase = $target > 0 ? round(($realisasi / $target) * 100) : 0;
                $dusun->wajib_pajak_count = WajibPajak::where('dusun_id', $dusun->id)->count();
                return $dusun;
            });

            return view('admin.dashboard', compact('stats', 'recent_transactions', 'dusun_stats'));
        } 
        
        // JIKA KADUS: Tampilkan Statistik Pribadi
        else {
            $myDusunId = $user->dusun_id;
            $myTarget = WajibPajak::where('dusun_id', $myDusunId)->sum('total');
            $myRealisasi = Transaksi::where('user_id', $user->id)
                ->where('status', 'lunas')
                ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id')
                ->sum('wajib_pajak.total');

            $stats = [
                'target' => $myTarget,
                'realisasi' => $myRealisasi,
                'persentase' => $myTarget > 0 ? round(($myRealisasi / $myTarget) * 100, 1) : 0,
                'wp_total' => WajibPajak::where('dusun_id', $myDusunId)->count(),
                'wp_lunas' => Transaksi::where('user_id', $user->id)->where('status', 'lunas')->count(),
                'wp_proses' => Transaksi::where('user_id', $user->id)->where('status', 'proses')->count(),
            ];

            $my_recent_transactions = Transaksi::with('wajibPajak')
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get();

            return view('admin.dashboard_kadus', compact('stats', 'my_recent_transactions'));
        }
    }

    public function performa(Request $request)
    {
        $range = $request->query('range', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        if ($range !== 'all' || ($startDate && $endDate)) {
            $dates = $this->getDateRange($range, $startDate, $endDate);
            $startDate = $dates['start'];
            $endDate = $dates['end'];
        }

        $kadus = User::where('role', 'kadus')->with('dusun')->get()->map(function($user) use ($startDate, $endDate) {
            $targetQuery = WajibPajak::where('dusun_id', $user->dusun_id);
            $realisasiQuery = Transaksi::where('user_id', $user->id)->where('status', 'lunas')
                ->join('wajib_pajak', 'transaksi.wajib_pajak_id', '=', 'wajib_pajak.id');

            if ($startDate && $endDate) {
                // Filter realisasi berdasarkan tanggal transaksi
                $realisasiQuery->whereBetween('transaksi.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }

            $target = $targetQuery->sum('wajib_pajak.total');
            $realisasi = $realisasiQuery->sum('wajib_pajak.total');

            $user->total_wp = $targetQuery->count();
            $user->lunas_wp = Transaksi::where('user_id', $user->id)
                ->where('status', 'lunas')
                ->when($startDate && $endDate, function($q) use ($startDate, $endDate) {
                    return $q->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                })
                ->count();

            $user->target = $target;
            $user->realisasi = $realisasi;
            $user->persentase = $target > 0 ? round(($realisasi / $target) * 100, 1) : 0;
            return $user;
        })->sortByDesc('persentase');

        return view('admin.performa', compact('kadus', 'range', 'startDate', 'endDate'));
    }

    private function getDateRange($range, $start = null, $end = null)
    {
        $now = now();
        switch ($range) {
            case 'today':
                return ['start' => $now->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '3days':
                return ['start' => $now->copy()->subDays(2)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '7days':
                return ['start' => $now->copy()->subDays(6)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case '30days':
                return ['start' => $now->copy()->subDays(29)->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case 'year':
                return ['start' => $now->copy()->startOfYear()->format('Y-m-d'), 'end' => $now->format('Y-m-d')];
            case 'custom':
                return ['start' => $start, 'end' => $end];
            default:
                return ['start' => null, 'end' => null];
        }
    }
    public function wajibPajak()
    {
        $data = WajibPajak::with('dusun')->latest()->paginate(20);
        $dusuns = Dusun::all();
        return view('admin.wajib_pajak', compact('data', 'dusuns'));
    }

    public function storeWajibPajak(Request $request)
    {
        $request->validate([
            'nop' => 'required|unique:wajib_pajak,nop',
            'nama' => 'required',
            'dusun_id' => 'required|exists:dusun,id',
            'nominal_pajak' => 'required|numeric',
            'denda' => 'nullable|numeric',
            'tahun' => 'required',
        ]);

        WajibPajak::create([
            'nop' => $request->nop,
            'nama' => $request->nama,
            'dusun_id' => $request->dusun_id,
            'nominal_pajak' => $request->nominal_pajak,
            'denda' => $request->denda ?? 0,
            'total' => $request->nominal_pajak + ($request->denda ?? 0),
            'tahun' => $request->tahun,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        return back()->with('success', 'Data Wajib Pajak berhasil ditambahkan!');
    }

    public function updateWajibPajak(Request $request, $id)
    {
        $wp = WajibPajak::findOrFail($id);
        $wp->update([
            'nama' => $request->nama,
            'dusun_id' => $request->dusun_id,
            'nominal_pajak' => $request->nominal_pajak,
            'denda' => $request->denda ?? 0,
            'total' => $request->nominal_pajak + ($request->denda ?? 0),
            'tahun' => $request->tahun,
            'status_pembayaran' => $request->status_pembayaran,
        ]);

        return back()->with('success', 'Data Wajib Pajak berhasil diperbarui!');
    }

    public function destroyWajibPajak($id)
    {
        WajibPajak::findOrFail($id)->delete();
        return back()->with('success', 'Data Wajib Pajak berhasil dihapus!');
    }

    public function importWajibPajak(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            // P0-3 Fix: Use upsert strategy (updateOrCreate) instead of truncate 
            // to maintain data integrity and avoid orphan records in transaksi table.
            Excel::import(new WajibPajakImport, $request->file('file'));
            
            return back()->with('success', 'Data Berhasil Diimport! Total NOP saat ini: ' . WajibPajak::count());
        } catch (\Exception $e) {
            return back()->withErrors(['file' => 'Gagal import: ' . $e->getMessage()]);
        }
    }

    public function dusun()
    {
        $data = Dusun::withCount('wajibPajak')->get();
        return view('admin.dusun', compact('data'));
    }

    public function kadus()
    {
        $data = User::where('role', 'kadus')->with('dusun')->get();
        $dusuns = Dusun::all();
        return view('admin.kadus', compact('data', 'dusuns'));
    }

    public function storeKadus(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'dusun_id' => 'required|exists:dusun,id'
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'kadus',
            'dusun_id' => $request->dusun_id
        ]);

        return back()->with('success', 'Kepala Dusun berhasil ditambahkan!');
    }

    public function deleteKadus($id)
    {
        $user = User::findOrFail($id);
        if ($user->id == Auth::id()) {
            return back()->withErrors(['error' => 'Tidak bisa menghapus diri sendiri!']);
        }
        $user->delete();
        return back()->with('success', 'Akun Kadus berhasil dihapus.');
    }

    public function penagihan()
    {
        $data = Transaksi::with(['wajibPajak', 'user', 'verifier'])
            ->latest()
            ->paginate(15);
        return view('admin.penagihan', compact('data'));
    }

    public function verifikasiLunas()
    {
        // Hanya ambil yang statusnya 'proses'
        $data = Transaksi::with(['wajibPajak', 'user'])
            ->where('status', 'proses')
            ->latest()
            ->paginate(15);
        return view('admin.verifikasi_lunas', compact('data'));
    }

    public function verifikasiTransaksi(Request $request, $id)
    {
        $trx = Transaksi::findOrFail($id);
        
        DB::transaction(function () use ($trx, $request) {
            $trx->update([
                'status' => 'lunas',
                'catatan_verifikasi' => $request->catatan,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $trx->wajibPajak->update([
                'status_pembayaran' => 'Lunas'
            ]);
        });

        // Notify Kadus
        $trx->user->notify(new TransactionStatusNotification($trx, 'lunas'));

        return back()->with('success', 'Transaksi berhasil diverifikasi! Status WP kini Lunas.');
    }

    public function rejectTransaksi(Request $request, $id)
    {
        $request->validate([
            'catatan' => 'required|string'
        ]);

        $trx = Transaksi::findOrFail($id);
        
        $trx->update([
            'status' => 'ditolak',
            'catatan_verifikasi' => $request->catatan,
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
        ]);

        // Notify Kadus
        $trx->user->notify(new TransactionStatusNotification($trx, 'ditolak'));

        return back()->with('success', 'Transaksi telah ditolak.');
    }

    public function laporan(Request $request)
    {
        $dusuns = Dusun::all();
        $kadus = User::where('role', 'kadus')->get();

        $query = Transaksi::with(['wajibPajak', 'user'])->where('status', 'lunas');

        if ($request->filled('start_date')) {
            $query->whereDate('verified_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('verified_at', '<=', $request->end_date);
        }
        if ($request->filled('dusun_id')) {
            $query->whereHas('wajibPajak', function($q) use ($request) {
                $q->where('dusun_id', $request->dusun_id);
            });
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $data = $query->latest()->get();

        return view('admin.laporan', compact('data', 'dusuns', 'kadus'));
    }

    public function cetakLaporan(Request $request)
    {
        $query = Transaksi::with(['wajibPajak', 'user'])->where('status', 'lunas');

        if ($request->filled('start_date')) {
            $query->whereDate('verified_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('verified_at', '<=', $request->end_date);
        }
        if ($request->filled('dusun_id')) {
            $query->whereHas('wajibPajak', function($q) use ($request) {
                $q->where('dusun_id', $request->dusun_id);
            });
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $data = $query->latest()->get();
        $total = $data->sum(function($item) {
            return $item->wajibPajak->total;
        });

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.laporan_pdf', [
            'data' => $data,
            'total' => $total,
            'filter' => $request->all()
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan_PBB_' . now()->format('YmdHis') . '.pdf');
    }

    // Manajemen Metode Pembayaran
    public function metodePembayaran()
    {
        $data = MetodePembayaran::latest()->get();
        return view('admin.metode_pembayaran', compact('data'));
    }

    public function storeMetodePembayaran(Request $request)
    {
        $request->validate([
            'nama' => 'required|string',
            'jenis' => 'required|in:Transfer,E-Wallet',
            'nomor' => 'required',
            'pemilik' => 'required'
        ]);

        // P1-3 Fix: Avoid mass assignment from $request->all()
        MetodePembayaran::create($request->only(['nama', 'jenis', 'nomor', 'pemilik']));

        return back()->with('success', 'Metode Pembayaran berhasil ditambahkan!');
    }

    public function deleteMetodePembayaran($id)
    {
        MetodePembayaran::findOrFail($id)->delete();
        return back()->with('success', 'Metode Pembayaran berhasil dihapus.');
    }

    public function exportLaporan(Request $request)
    {
        return Excel::download(new TransaksiExport($request), 'Laporan_PBB_' . now()->format('YmdHis') . '.xlsx');
    }

    public function notifications()
    {
        $notifications = Auth::user()->notifications()->paginate(20);
        return view('admin.notifications', compact('notifications'));
    }

    public function notificationCount()
    {
        return response()->json(['count' => Auth::user()->unreadNotifications->count()]);
    }

    public function markNotificationAsRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        return back();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
