@extends('layouts.admin')

@section('title', 'Wajib Pajak')
@section('page_title', 'Data Wajib Pajak')

@section('content')
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
    <div class="flex items-center gap-3">
        <button onclick="openModal('addModal')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl flex items-center shadow-lg shadow-indigo-200 transition-all active:scale-95 font-bold text-sm">
            <i class="fas fa-plus mr-2 text-indigo-200"></i>
            TAMBAH WP
        </button>
        <button onclick="openModal('importModal')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl flex items-center shadow-lg shadow-emerald-200 transition-all active:scale-95 font-bold text-sm">
            <i class="fas fa-file-upload mr-2 text-emerald-200"></i>
            IMPORT EXCEL
        </button>
    </div>
    
    <form action="" method="GET" class="relative w-full md:w-96">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NOP atau Nama WP..." class="w-full pl-12 pr-4 py-3 bg-white border border-slate-100 rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-50 shadow-sm text-sm font-medium">
        <i class="fas fa-search absolute left-4 top-3.5 text-slate-300"></i>
    </form>
</div>

@if(session('success'))
<div class="mb-8 bg-emerald-50 border border-emerald-100 text-emerald-700 px-6 py-4 rounded-2xl flex items-center shadow-sm animate-fade-in">
    <i class="fas fa-check-circle mr-3 text-lg"></i>
    <span class="font-bold text-sm">{{ session('success') }}</span>
</div>
@endif

<div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                <tr>
                    <th class="px-6 py-5 text-center">Aksi</th>
                    <th class="px-6 py-5">NOP</th>
                    <th class="px-6 py-5">Nama Lengkap</th>
                    <th class="px-6 py-5">Dusun</th>
                    <th class="px-6 py-5">Pokok + Denda</th>
                    <th class="px-6 py-5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-sm">
                @forelse($data as $wp)
                <tr class="hover:bg-slate-50/50 transition duration-150 group">
                    <td class="px-6 py-5 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <a href="{{ $wp->bapeda_url }}" target="_blank" class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center hover:bg-indigo-600 hover:text-white transition shadow-sm" title="Info Bapeda">
                                <i class="fas fa-external-link-alt text-[10px]"></i>
                            </a>
                            <button onclick="openEditModal({{ json_encode($wp) }})" class="w-8 h-8 rounded-lg bg-slate-50 text-slate-400 flex items-center justify-center hover:bg-slate-900 hover:text-white transition shadow-sm">
                                <i class="fas fa-edit text-[10px]"></i>
                            </button>
                            <form action="{{ route('wajib-pajak.destroy', $wp->id) }}" method="POST" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-400 flex items-center justify-center hover:bg-rose-600 hover:text-white transition shadow-sm">
                                    <i class="fas fa-trash-alt text-[10px]"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                    <td class="px-6 py-5">
                        <span class="font-mono text-indigo-600 font-bold bg-indigo-50 px-2 py-1 rounded text-xs tracking-tighter">{{ $wp->nop }}</span>
                    </td>
                    <td class="px-6 py-5 font-bold text-slate-800 tracking-tight">{{ $wp->nama }}</td>
                    <td class="px-6 py-5 text-slate-500 font-medium italic text-xs">{{ $wp->dusun->nama_dusun ?? '-' }}</td>
                    <td class="px-6 py-5">
                        <div class="font-black text-slate-900">Rp {{ number_format($wp->total, 0, ',', '.') }}</div>
                        <div class="text-[9px] text-slate-400 font-bold">P: {{ number_format($wp->nominal_pajak, 0, ',', '.') }} | D: {{ number_format($wp->denda, 0, ',', '.') }}</div>
                    </td>
                    <td class="px-6 py-5 text-center">
                        @if($wp->status_pembayaran == 'Lunas')
                            <span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] font-black uppercase tracking-tighter">LUNAS</span>
                        @else
                            <span class="px-3 py-1.5 bg-rose-50 text-rose-600 rounded-full text-[9px] font-black uppercase tracking-tighter">BELUM BAYAR</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-20 text-center">
                        <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Data Tidak Ditemukan</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($data->hasPages())
    <div class="px-8 py-6 bg-slate-50/30 border-t border-slate-50">
        {{ $data->appends(request()->query())->links() }}
    </div>
    @endif
</div>

<!-- Add Modal -->
<div id="addModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="p-8 border-b border-slate-50 flex items-center justify-between">
            <h3 class="text-lg font-black text-slate-800 tracking-tight uppercase">Tambah Wajib Pajak</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('wajib-pajak.store') }}" method="POST" class="p-8 space-y-5">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">NOP (Nomor Objek Pajak)</label>
                    <input type="text" name="nop" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" placeholder="75.02..." required>
                </div>
                <div class="col-span-2">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nama Lengkap</label>
                    <input type="text" name="nama" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Dusun</label>
                    <select name="dusun_id" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                        @foreach($dusuns as $ds) <option value="{{ $ds->id }}">{{ $ds->nama_dusun }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Tahun</label>
                    <input type="number" name="tahun" value="{{ date('Y') }}" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Pokok PBB (Rp)</label>
                    <input type="number" name="nominal_pajak" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Denda (Rp)</label>
                    <input type="number" name="denda" value="0" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold">
                </div>
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white font-black py-4 rounded-2xl shadow-lg shadow-indigo-100 text-xs uppercase tracking-widest mt-4">SIMPAN DATA</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="p-8 border-b border-slate-50 flex items-center justify-between">
            <h3 class="text-lg font-black text-slate-800 tracking-tight uppercase">Edit Wajib Pajak</h3>
            <button onclick="closeModal('editModal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <form id="editForm" method="POST" class="p-8 space-y-5">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2 opacity-50">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">NOP (Tidak bisa diubah)</label>
                    <input type="text" id="edit_nop" class="w-full px-5 py-3 bg-slate-100 border-none rounded-2xl text-sm font-bold" readonly>
                </div>
                <div class="col-span-2">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Nama Lengkap</label>
                    <input type="text" name="nama" id="edit_nama" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Dusun</label>
                    <select name="dusun_id" id="edit_dusun_id" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                        @foreach($dusuns as $ds) <option value="{{ $ds->id }}">{{ $ds->nama_dusun }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Status</label>
                    <select name="status_pembayaran" id="edit_status" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold">
                        <option value="Belum Bayar">Belum Bayar</option>
                        <option value="Lunas">Lunas</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Pokok PBB</label>
                    <input type="number" name="nominal_pajak" id="edit_pokok" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold" required>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Denda</label>
                    <input type="number" name="denda" id="edit_denda" class="w-full px-5 py-3 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold">
                </div>
            </div>
            <button type="submit" class="w-full bg-slate-900 text-white font-black py-4 rounded-2xl shadow-xl shadow-slate-100 text-xs uppercase tracking-widest mt-4">SIMPAN PERUBAHAN</button>
        </form>
    </div>
</div>

<!-- Import Modal (Tetap Ada) -->
<div id="importModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-[100] p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="p-8 border-b border-slate-50 flex items-center justify-between">
            <h3 class="text-lg font-black text-slate-800 uppercase tracking-tight">Import Data</h3>
            <button onclick="closeModal('importModal')" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('wajib-pajak.import') }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
            @csrf
            <input type="file" name="file" class="w-full text-sm font-bold text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-black file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer" required>
            <button type="submit" class="w-full bg-indigo-600 text-white font-black py-4 rounded-2xl text-xs uppercase tracking-widest shadow-lg shadow-indigo-100">PROSES SEKARANG</button>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        document.getElementById(id).classList.remove('hidden');
        document.getElementById(id).classList.add('flex');
    }
    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
        document.getElementById(id).classList.remove('flex');
    }
    function openEditModal(wp) {
        document.getElementById('editForm').action = '/wajib-pajak/' + wp.id;
        document.getElementById('edit_nop').value = wp.nop;
        document.getElementById('edit_nama').value = wp.nama;
        document.getElementById('edit_dusun_id').value = wp.dusun_id;
        document.getElementById('edit_status').value = wp.status_pembayaran;
        document.getElementById('edit_pokok').value = wp.nominal_pajak;
        document.getElementById('edit_denda').value = wp.denda;
        openModal('editModal');
    }
</script>
@endsection
