@extends('layouts.admin')

@section('title', 'Metode Pembayaran')
@section('page_title', 'Manajemen Metode Pembayaran')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-8 border-b border-slate-50 flex items-center justify-between">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">Daftar Metode Tersedia</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                        <tr>
                            <th class="px-8 py-5">Metode</th>
                            <th class="px-8 py-5">Detail Akun</th>
                            <th class="px-8 py-5 text-center">Status</th>
                            <th class="px-8 py-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-sm">
                        @forelse($data as $metode)
                        <tr class="hover:bg-slate-50/50 transition duration-150">
                            <td class="px-8 py-5">
                                <div class="inline-flex items-center px-3 py-1 bg-indigo-50 text-indigo-600 rounded-lg text-[10px] font-black uppercase mb-1">
                                    {{ $metode->jenis }}
                                </div>
                                <div class="font-black text-slate-800 text-base">{{ $metode->nama }}</div>
                            </td>
                            <td class="px-8 py-5">
                                <div class="text-sm font-bold text-slate-700 tracking-tight">{{ $metode->nomor }}</div>
                                <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">A/N: {{ $metode->pemilik }}</div>
                            </td>
                            <td class="px-8 py-5 text-center">
                                <span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] font-black uppercase">AKTIF</span>
                            </td>
                            <td class="px-8 py-5 text-center">
                                <form action="{{ route('metode-pembayaran.delete', $metode->id) }}" method="POST" onsubmit="return confirm('Hapus metode ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 rounded-lg text-rose-400 hover:bg-rose-50 transition"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-8 py-20 text-center text-slate-400 font-medium italic">Belum ada metode pembayaran terdaftar.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8">
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest mb-8">Tambah Metode Baru</h3>
            <form action="{{ route('metode-pembayaran.store') }}" method="POST" class="space-y-6">
                @csrf
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Jenis Layanan</label>
                    <select name="jenis" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" required>
                        <option value="Transfer">Transfer Bank</option>
                        <option value="E-Wallet">E-Wallet (Dana/OVO/dst)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nama Bank / Wallet</label>
                    <input type="text" name="nama" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="Misal: Bank Mandiri" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nomor Rekening / HP</label>
                    <input type="text" name="nomor" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="000123456" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nama Pemilik (A/N)</label>
                    <input type="text" name="pemilik" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="Bendahara Desa" required>
                </div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-indigo-600 text-white font-black py-4 rounded-2xl shadow-xl shadow-slate-100 transition-all active:scale-95 text-[10px] uppercase tracking-widest">
                    SIMPAN METODE
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
