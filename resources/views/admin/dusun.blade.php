@extends('layouts.admin')

@section('title', 'Data Dusun')
@section('page_title', 'Manajemen Wilayah (Dusun)')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
    <div class="md:col-span-2">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-8 border-b border-slate-50">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">Daftar Dusun Terdaftar</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                        <tr>
                            <th class="px-8 py-5">ID</th>
                            <th class="px-8 py-5">Nama Dusun</th>
                            <th class="px-8 py-5 text-center">Jumlah Wajib Pajak</th>
                            <th class="px-8 py-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-sm">
                        @forelse($data as $dusun)
                        <tr class="hover:bg-slate-50/50 transition duration-150">
                            <td class="px-8 py-5">
                                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center font-mono text-[10px] font-bold">
                                    #{{ $dusun->id }}
                                </span>
                            </td>
                            <td class="px-8 py-5">
                                <div class="font-bold text-slate-800 text-base tracking-tight uppercase">{{ $dusun->nama_dusun }}</div>
                            </td>
                            <td class="px-8 py-5 text-center">
                                <div class="inline-flex items-center px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-xs font-black">
                                    {{ number_format($dusun->wajib_pajak_count) }} <span class="ml-1 text-[10px] font-bold opacity-60">NOP</span>
                                </div>
                            </td>
                            <td class="px-8 py-5 text-center">
                                <button class="text-slate-400 hover:text-indigo-600 transition">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-8 py-20 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-map-marked-alt text-slate-100 text-5xl mb-4"></i>
                                    <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Belum ada wilayah terdaftar</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="space-y-8">
        <div class="bg-indigo-600 rounded-3xl p-8 text-white shadow-xl shadow-indigo-100 relative overflow-hidden">
            <div class="relative z-10">
                <h4 class="text-xs font-black uppercase tracking-widest opacity-60 mb-2">Total Wilayah</h4>
                <div class="text-4xl font-black tracking-tighter">{{ $data->count() }} Dusun</div>
                <p class="text-[10px] mt-4 font-bold leading-relaxed opacity-80">
                    Data dusun di bawah ini dihasilkan secara otomatis dari kolom "dusun" pada file excel yang Anda import.
                </p>
            </div>
            <i class="fas fa-map absolute -right-4 -bottom-4 text-8xl opacity-10 -rotate-12"></i>
        </div>

        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm">
            <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-6">Ringkasan Dusun</h4>
            <div class="space-y-4">
                @foreach($data->take(5) as $ds)
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500">{{ $ds->nama_dusun }}</span>
                    <span class="text-xs font-black text-slate-800">{{ $ds->wajib_pajak_count }} WP</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
