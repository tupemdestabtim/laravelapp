@extends('layouts.admin')

@section('title', 'Laporan')
@section('page_title', 'Laporan Realisasi PBB')

@section('content')
<div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 mb-8">
    <form action="{{ route('laporan.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700">
        </div>
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700">
        </div>
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Wilayah Dusun</label>
            <select name="dusun_id" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700">
                <option value="">Semua Wilayah</option>
                @foreach($dusuns as $ds)
                    <option value="{{ $ds->id }}" {{ request('dusun_id') == $ds->id ? 'selected' : '' }}>{{ $ds->nama_dusun }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-grow bg-slate-900 text-white font-black py-3.5 rounded-2xl shadow-lg shadow-slate-100 text-[10px] uppercase tracking-widest hover:bg-indigo-600 transition active:scale-95">
                Cari Data
            </button>
            <a href="{{ route('laporan.cetak', request()->all()) }}" target="_blank" class="w-12 bg-rose-500 text-white flex items-center justify-center rounded-2xl shadow-lg shadow-rose-100 hover:bg-rose-600 transition active:scale-95" title="Cetak PDF">
                <i class="fas fa-file-pdf"></i>
            </a>
            <a href="{{ route('laporan.export', request()->all()) }}" class="w-12 bg-emerald-500 text-white flex items-center justify-center rounded-2xl shadow-lg shadow-emerald-100 hover:bg-emerald-600 transition active:scale-95" title="Ekspor Excel">
                <i class="fas fa-file-excel"></i>
            </a>
        </div>
    </form>
</div>

<div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="p-8 border-b border-slate-50 flex items-center justify-between">
        <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest">Hasil Filter Laporan</h4>
        <div class="text-right">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Realisasi Terpilih</p>
            <p class="text-xl font-black text-emerald-600 tracking-tighter">Rp {{ number_format($data->sum(fn($trx) => $trx->wajibPajak->total ?? 0), 0, ',', '.') }}</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                <tr>
                    <th class="px-6 py-5">Tgl Lunas</th>
                    <th class="px-6 py-5">NOP</th>
                    <th class="px-6 py-5">Wajib Pajak</th>
                    <th class="px-6 py-5">Dusun</th>
                    <th class="px-6 py-5">Petugas</th>
                    <th class="px-6 py-5 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-sm">
                @forelse($data as $trx)
                <tr class="hover:bg-slate-50/50 transition duration-150">
                    <td class="px-6 py-5 font-bold text-slate-500 text-xs">{{ date('d/m/Y', strtotime($trx->verified_at)) }}</td>
                    <td class="px-6 py-5 font-mono text-xs font-bold text-indigo-600">{{ $trx->wajibPajak->nop }}</td>
                    <td class="px-6 py-5 font-bold text-slate-800">{{ $trx->wajibPajak->nama }}</td>
                    <td class="px-6 py-5 text-xs text-slate-500 font-medium italic">{{ $trx->wajibPajak->dusun->nama_dusun ?? '-' }}</td>
                    <td class="px-6 py-5 text-xs font-bold text-slate-600">{{ $trx->user->name }}</td>
                    <td class="px-6 py-5 text-right font-black text-slate-900 text-xs">Rp {{ number_format($trx->wajibPajak->total, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-20 text-center text-slate-400 font-bold uppercase text-[10px] tracking-[0.2em]">Tidak ada data penagihan lunas ditemukan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
