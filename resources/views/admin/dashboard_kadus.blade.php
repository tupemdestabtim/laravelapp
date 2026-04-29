@extends('layouts.admin')

@section('title', 'Dashboard Kadus')
@section('page_title', 'Performa Saya')

@section('content')
<div class="mb-10 grid grid-cols-1 md:grid-cols-4 gap-6">
    <div class="md:col-span-2 bg-indigo-600 rounded-3xl p-8 text-white shadow-xl shadow-indigo-100 flex flex-col justify-between relative overflow-hidden">
        <div class="relative z-10">
            <h2 class="text-xs font-black uppercase tracking-[0.2em] opacity-60 mb-1">Capaian Realisasi</h2>
            <div class="flex items-baseline gap-2 mb-8">
                <span class="text-4xl font-black tracking-tighter">Rp {{ number_format($stats['realisasi'], 0, ',', '.') }}</span>
                <span class="text-white/40 text-[10px] font-bold uppercase tracking-widest">/ Rp {{ number_format($stats['target'], 0, ',', '.') }}</span>
            </div>
            
            <div class="w-full h-3 bg-white/10 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-white rounded-full" style="width: {{ $stats['persentase'] }}%"></div>
            </div>
            <div class="flex justify-between items-center text-[10px] font-black uppercase tracking-widest">
                <span>Progres Penagihan</span>
                <span>{{ $stats['persentase'] }}%</span>
            </div>
        </div>
        <div class="absolute -right-4 -bottom-4 opacity-10">
            <i class="fas fa-chart-line text-[120px]"></i>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm flex flex-col justify-center">
        <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-4">Wajib Pajak Lunas</p>
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center text-xl">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <h3 class="text-2xl font-black text-slate-800 tracking-tighter">{{ $stats['wp_lunas'] }}</h3>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">WP SELESAI</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm flex flex-col justify-center">
        <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-4">Sisa Belum Lunas</p>
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center text-xl">
                <i class="fas fa-user-clock"></i>
            </div>
            <div>
                <h3 class="text-2xl font-black text-slate-800 tracking-tighter">{{ $stats['wp_total'] - $stats['wp_lunas'] }}</h3>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">WP TERSISA</p>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-8 border-b border-slate-50 flex items-center justify-between">
            <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest">Riwayat Penagihan Terbaru</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest">
                    <tr>
                        <th class="px-8 py-4">Wajib Pajak</th>
                        <th class="px-8 py-4">Status</th>
                        <th class="px-8 py-4 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($my_recent_transactions as $trx)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-8 py-5">
                            <div class="font-bold text-slate-800 text-sm tracking-tight">{{ $trx->wajibPajak->nama }}</div>
                            <div class="text-[10px] text-slate-400 font-mono">{{ $trx->wajibPajak->nop }}</div>
                        </td>
                        <td class="px-8 py-5">
                            @if($trx->status == 'lunas')
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 rounded text-[9px] font-black uppercase">Lunas</span>
                            @elseif($trx->status == 'ditolak')
                                <span class="px-2 py-1 bg-rose-100 text-rose-700 rounded text-[9px] font-black uppercase">Ditolak</span>
                            @else
                                <span class="px-2 py-1 bg-amber-100 text-amber-700 rounded text-[9px] font-black uppercase">Proses</span>
                            @endif
                        </td>
                        <td class="px-8 py-5 text-right font-black text-slate-900 text-sm">
                            Rp {{ number_format($trx->nominal_bayar, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-8 py-20 text-center text-slate-300 font-black uppercase text-[10px] tracking-widest">Belum ada transaksi</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm">
        <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest mb-8">Informasi Wilayah</h4>
        <div class="space-y-6">
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase">Dusun Anda</p>
                    <p class="text-sm font-black text-slate-800 uppercase tracking-tight">{{ Auth::user()->dusun->nama_dusun ?? '-' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase">Total Objek Pajak</p>
                    <p class="text-sm font-black text-slate-800 uppercase tracking-tight">{{ $stats['wp_total'] }} NOP</p>
                </div>
            </div>
            <hr class="border-slate-50">
            <div class="p-6 bg-slate-50 rounded-2xl">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Tips Audit</p>
                <p class="text-[10px] text-slate-500 leading-relaxed italic">"Pastikan foto bukti penagihan terlihat jelas dan GPS aktif agar laporan Anda mudah diverifikasi oleh admin."</p>
            </div>
        </div>
    </div>
</div>
@endsection
