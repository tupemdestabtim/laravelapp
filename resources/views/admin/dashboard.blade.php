@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Sistem')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 group hover:border-indigo-500 transition duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-xl group-hover:bg-indigo-600 group-hover:text-white transition duration-300">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>
        <p class="text-slate-500 text-xs font-bold uppercase tracking-wider">Total Target Pajak</p>
        <h3 class="text-2xl font-black text-slate-800 mt-1">Rp {{ number_format($stats['total_target'], 0, ',', '.') }}</h3>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 group hover:border-emerald-500 transition duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <p class="text-slate-500 text-xs font-bold uppercase tracking-wider">Realisasi (Lunas)</p>
        <h3 class="text-2xl font-black text-slate-800 mt-1">Rp {{ number_format($stats['total_realisasi'], 0, ',', '.') }}</h3>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 group hover:border-amber-500 transition duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl group-hover:bg-amber-600 group-hover:text-white transition duration-300">
                <i class="fas fa-hourglass-half"></i>
            </div>
        </div>
        <p class="text-slate-500 text-xs font-bold uppercase tracking-wider">Transaksi Proses</p>
        <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $stats['transaksi_proses'] }} <span class="text-sm font-bold text-slate-400">TRX</span></h3>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 group hover:border-violet-500 transition duration-300">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 bg-violet-50 text-violet-600 rounded-xl flex items-center justify-center text-xl group-hover:bg-violet-600 group-hover:text-white transition duration-300">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <p class="text-slate-500 text-xs font-bold uppercase tracking-wider">Total Wajib Pajak</p>
        <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $stats['total_wp'] }} <span class="text-sm font-bold text-slate-400">NOP</span></h3>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-50 flex items-center justify-between bg-white">
            <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest">Transaksi Terbaru</h4>
            <a href="#" class="text-[10px] font-black text-indigo-600 uppercase tracking-tighter hover:text-indigo-800 transition">Lihat Semua <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 text-slate-400 text-[10px] uppercase font-black tracking-widest">
                    <tr>
                        <th class="px-6 py-4">Wajib Pajak</th>
                        <th class="px-6 py-4">Kadus</th>
                        <th class="px-6 py-4">Nominal</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 text-sm">
                    @forelse($recent_transactions as $trx)
                    <tr class="hover:bg-slate-50/50 transition duration-200">
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-800">{{ $trx->wajibPajak->nama }}</div>
                            <div class="text-[10px] text-slate-400 font-mono">{{ $trx->wajibPajak->nop }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-slate-600">{{ $trx->user->name }}</td>
                        <td class="px-6 py-4 font-bold text-slate-800 text-xs">Rp {{ number_format($trx->wajibPajak->nominal_pajak, 0, ',', '.') }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 bg-amber-100 text-amber-700 rounded-md text-[9px] font-black uppercase tracking-tighter">{{ $trx->status }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-inbox text-slate-200 text-4xl mb-4"></i>
                                <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Belum ada transaksi</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest mb-8">Realisasi Per Dusun</h4>
        <div class="space-y-8">
            @forelse($dusun_stats as $ds)
            <div>
                <div class="flex items-center justify-between text-xs mb-3">
                    <span class="text-slate-600 font-bold">{{ $ds->nama_dusun }}</span>
                    <span class="font-black text-indigo-600">{{ $ds->persentase }}%</span>
                </div>
                <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                    <div class="bg-indigo-500 h-full rounded-full shadow-[0_0_10px_rgba(79,70,229,0.4)]" style="width: {{ $ds->persentase }}%"></div>
                </div>
            </div>
            @empty
            <div class="text-center py-8">
                <p class="text-slate-300 text-xs font-bold uppercase">Data belum tersedia</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
