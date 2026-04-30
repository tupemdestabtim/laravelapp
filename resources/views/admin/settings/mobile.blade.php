@extends('layouts.admin')

@section('title', 'Pengaturan Mobile App')
@section('page_title', 'Pengaturan Mobile App')

@section('content')
<div class="max-w-4xl mx-auto">
    @if(session('success'))
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-2xl flex items-center shadow-sm">
        <i class="fas fa-check-circle mr-3"></i>
        <span class="text-sm font-bold">{{ session('success') }}</span>
    </div>
    @endif

    <form action="{{ route('admin.settings.mobile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <!-- Branding Section -->
            <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex items-center justify-between bg-slate-50/50">
                    <div>
                        <h3 class="text-lg font-black text-slate-800 tracking-tighter">Branding Aplikasi</h3>
                        <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mt-1">Logo dan Identitas Desa</p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-50 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-paint-brush text-indigo-500 text-xl"></i>
                    </div>
                </div>
                <div class="p-8 space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                        <div class="col-span-1">
                            <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-4 ml-1 text-center md:text-left">Logo Aplikasi</label>
                            <div class="relative group mx-auto md:mx-0 w-32 h-32 bg-slate-50 rounded-[2rem] border-2 border-dashed border-slate-200 flex flex-col items-center justify-center overflow-hidden transition-all hover:border-indigo-300">
                                @if(isset($settings['app_logo']) && $settings['app_logo'])
                                    <img src="{{ asset('storage/' . $settings['app_logo']) }}" class="w-full h-full object-contain p-4">
                                @else
                                    <i class="fas fa-image text-slate-300 text-3xl mb-2"></i>
                                    <span class="text-[8px] font-bold text-slate-400 uppercase tracking-tighter text-center px-2">Klik untuk upload</span>
                                @endif
                                <input type="file" name="app_logo" class="absolute inset-0 opacity-0 cursor-pointer">
                            </div>
                            @error('app_logo')
                                <p class="text-rose-500 text-[10px] font-bold mt-2 text-center md:text-left">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="col-span-2">
                            <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Nama Desa / Instansi</label>
                            <div class="relative">
                                <input type="text" name="nama_desa" value="{{ old('nama_desa', $settings['nama_desa'] ?? '') }}" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 transition-all shadow-inner" placeholder="Masukkan nama desa...">
                                <i class="fas fa-map-marker-alt absolute left-4 top-4.5 text-slate-300"></i>
                            </div>
                            @error('nama_desa')
                                <p class="text-rose-500 text-[10px] font-bold mt-2 ml-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Update Section -->
            <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex items-center justify-between bg-slate-50/50">
                    <div>
                        <h3 class="text-lg font-black text-slate-800 tracking-tighter">Sistem Update Aplikasi</h3>
                        <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mt-1">Versi dan Paksa Update</p>
                    </div>
                    <div class="w-12 h-12 bg-rose-50 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-sync text-rose-500 text-xl"></i>
                    </div>
                </div>
                <div class="p-8 space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Kode Versi Terkini (Version Code)</label>
                            <div class="relative">
                                <input type="number" name="app_version_code" value="{{ old('app_version_code', $settings['app_version_code'] ?? '1') }}" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 transition-all shadow-inner">
                                <i class="fas fa-code-branch absolute left-4 top-4.5 text-slate-300"></i>
                            </div>
                            <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mt-2 ml-1">* Sesuai dengan version code di Android Studio</p>
                            @error('app_version_code')
                                <p class="text-rose-500 text-[10px] font-bold mt-2 ml-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Metode Update</label>
                            <div class="relative">
                                <select name="app_force_update" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 appearance-none transition-all shadow-inner">
                                    <option value="0" {{ (old('app_force_update', $settings['app_force_update'] ?? '0') == '0') ? 'selected' : '' }}>Opsional (User bisa abaikan)</option>
                                    <option value="1" {{ (old('app_force_update', $settings['app_force_update'] ?? '0') == '1') ? 'selected' : '' }}>Wajib (User harus update)</option>
                                </select>
                                <i class="fas fa-exclamation-triangle absolute left-4 top-4.5 text-slate-300"></i>
                                <i class="fas fa-chevron-down absolute right-4 top-4.5 text-slate-300 pointer-events-none"></i>
                            </div>
                            @error('app_force_update')
                                <p class="text-rose-500 text-[10px] font-bold mt-2 ml-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Link Download APK Terkini</label>
                        <div class="relative">
                            <input type="url" name="app_download_url" value="{{ old('app_download_url', $settings['app_download_url'] ?? '') }}" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 transition-all shadow-inner" placeholder="https://example.com/app.apk">
                            <i class="fas fa-download absolute left-4 top-4.5 text-slate-300"></i>
                        </div>
                        @error('app_download_url')
                            <p class="text-rose-500 text-[10px] font-bold mt-2 ml-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-black py-4 px-10 rounded-2xl shadow-xl shadow-indigo-100 transition-all active:scale-95 text-xs uppercase tracking-[0.2em] flex items-center">
                    <i class="fas fa-save mr-3"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
