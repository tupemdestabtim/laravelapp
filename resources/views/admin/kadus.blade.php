@extends('layouts.admin')

@section('title', 'Kepala Dusun')
@section('page_title', 'Manajemen Kepala Dusun (Kadus)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- List Kadus -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-8 border-b border-slate-50 flex items-center justify-between">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">Daftar Kadus Terdaftar</h3>
                <span class="px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-[10px] font-black">{{ $data->count() }} TOTAL</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                        <tr>
                            <th class="px-8 py-5">Nama</th>
                            <th class="px-8 py-5">Wilayah Tugas</th>
                            <th class="px-8 py-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-sm">
                        @forelse($data as $kadus)
                        <tr class="hover:bg-slate-50/50 transition duration-150">
                            <td class="px-8 py-5">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center mr-4 font-black text-slate-400 text-xs">
                                        {{ substr($kadus->name, 0, 2) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm tracking-tight">{{ $kadus->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-medium">{{ $kadus->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-8 py-5">
                                <div class="inline-flex items-center px-3 py-1.5 bg-emerald-50 text-emerald-700 rounded-lg text-[10px] font-black uppercase">
                                    <i class="fas fa-map-pin mr-2 opacity-50"></i>
                                    {{ $kadus->dusun->nama_dusun ?? 'Belum Diatur' }}
                                </div>
                            </td>
                            <td class="px-8 py-5 text-center">
                                <form action="{{ route('kadus.delete', $kadus->id) }}" method="POST" onsubmit="return confirm('Hapus akun kadus ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 rounded-lg text-rose-400 hover:bg-rose-50 hover:text-rose-600 transition">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-8 py-20 text-center text-slate-400 font-medium italic">
                                Belum ada data Kepala Dusun.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Form Tambah -->
    <div>
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8">
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest mb-8">Tambah Kadus Baru</h3>
            
            <form action="{{ route('kadus.store') }}" method="POST">
                @csrf
                <div class="space-y-6">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nama Lengkap</label>
                        <input type="text" name="name" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="Contoh: Nanang" required>
                    </div>
                    
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Email (Untuk Login)</label>
                        <input type="email" name="email" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="nanang@pbb.id" required>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Wilayah Dusun</label>
                        <select name="dusun_id" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 appearance-none" required>
                            <option value="">Pilih Dusun...</option>
                            @foreach($dusuns as $ds)
                                <option value="{{ $ds->id }}">{{ $ds->nama_dusun }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Password</label>
                        <input type="password" name="password" class="w-full px-5 py-3.5 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="w-full bg-slate-900 hover:bg-indigo-600 text-white font-black py-4 rounded-2xl shadow-xl shadow-slate-100 transition-all active:scale-95 text-[10px] uppercase tracking-widest">
                        SIMPAN DATA KADUS
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-8 bg-indigo-50 rounded-3xl p-6 border border-indigo-100">
            <div class="flex items-start gap-4">
                <i class="fas fa-shield-alt text-indigo-500 mt-1"></i>
                <p class="text-[10px] text-indigo-700 font-bold leading-relaxed uppercase tracking-tight">
                    Setiap Kadus yang terdaftar akan dapat login melalui aplikasi mobile dan secara otomatis tersinkronisasi hanya dengan data WP di dusun yang dipilih.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
