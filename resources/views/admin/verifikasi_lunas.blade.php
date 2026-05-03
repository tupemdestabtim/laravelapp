@extends('layouts.admin')

@section('title', 'Verifikasi Lunas')
@section('page_title', 'Menunggu Verifikasi')

@section('content')
<div class="mb-8">
    <div class="inline-flex items-center gap-4 bg-white p-2 pr-6 rounded-2xl border border-slate-100 shadow-sm">
        <div class="w-12 h-12 bg-amber-500 rounded-xl flex items-center justify-center text-white shadow-lg shadow-amber-200">
            <i class="fas fa-clock text-lg"></i>
        </div>
        <div>
            <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Antrean Verifikasi</p>
            <p class="text-xl font-black text-slate-800 tracking-tighter">{{ $data->total() }} Laporan</p>
        </div>
    </div>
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
                    <th class="px-6 py-5">Wajib Pajak</th>
                    <th class="px-6 py-5">Kadus Penagih</th>
                    <th class="px-6 py-5 text-center">Bukti</th>
                    <th class="px-6 py-5 text-center">Catatan</th>
                    <th class="px-6 py-5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-sm">
                @forelse($data as $trx)
                <tr class="hover:bg-slate-50/50 transition duration-150 group">
                    <td class="px-6 py-5">
                        <div class="font-bold text-slate-800 text-sm tracking-tight">{{ $trx->wajibPajak->nama }}</div>
                        <div class="text-[10px] text-slate-400 font-mono tracking-tighter uppercase">{{ $trx->wajibPajak->nop }}</div>
                    </td>
                    <td class="px-6 py-5">
                        <div class="font-bold text-slate-600 text-xs">{{ $trx->user->name }}</div>
                        <div class="text-[9px] text-slate-400 uppercase font-black tracking-widest">{{ $trx->user->dusun->nama_dusun ?? '-' }}</div>
                    </td>
                    <td class="px-6 py-5 text-center">
                        <button onclick="showPhoto('{{ route('private.file', $trx->foto_bukti) }}')" class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden border border-slate-200 hover:scale-110 transition mx-auto shadow-sm">
                            <img src="{{ route('private.file', $trx->foto_bukti) }}" class="w-full h-full object-cover">
                        </button>
                    </td>
                    <td class="px-6 py-5 text-center">
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $trx->latitude }},{{ $trx->longitude }}" target="_blank" class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center hover:bg-indigo-600 hover:text-white transition mx-auto shadow-sm">
                            <i class="fas fa-map-marker-alt text-[10px]"></i>
                        </a>
                    </td>
                    <td class="px-6 py-5">
                        <textarea name="catatan" form="form-verif-{{ $trx->id }}" class="w-full min-w-[150px] p-2 text-[10px] border border-slate-100 rounded-lg focus:ring-1 focus:ring-indigo-500 outline-none" placeholder="Tambahkan catatan..."></textarea>
                        <textarea name="catatan" form="form-reject-{{ $trx->id }}" class="hidden"></textarea>
                    </td>
                    <td class="px-6 py-5 text-center">
                        <div class="flex flex-col gap-2 items-center">
                            <form id="form-verif-{{ $trx->id }}" action="{{ route('penagihan.verifikasi', $trx->id) }}" method="POST" onsubmit="return confirm('Konfirmasi pelunasan untuk WP ini?')">
                                @csrf
                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg shadow-lg shadow-emerald-100 transition active:scale-95 font-black text-[8px] uppercase tracking-widest">
                                    VERIFIKASI
                                </button>
                            </form>
                            
                            <form id="form-reject-{{ $trx->id }}" action="{{ route('penagihan.reject', $trx->id) }}" method="POST" onsubmit="return handleReject(this, '{{ $trx->id }}')">
                                @csrf
                                <button type="submit" class="w-full bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white px-3 py-2 rounded-lg transition active:scale-95 font-black text-[8px] uppercase tracking-widest border border-rose-100">
                                    TOLAK
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-24 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-check-double text-emerald-500 text-3xl"></i>
                            </div>
                            <p class="text-slate-800 text-sm font-black uppercase tracking-widest">Semua Laporan Selesai!</p>
                            <p class="text-slate-400 text-xs mt-2 font-medium">Tidak ada laporan penagihan yang perlu diverifikasi saat ini.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($data->hasPages())
    <div class="px-8 py-6 bg-slate-50/30 border-t border-slate-50">
        {{ $data->links() }}
    </div>
    @endif
</div>

<!-- Photo Modal (Re-use logic from penagihan) -->
<div id="photoModal" class="fixed inset-0 bg-slate-900/90 backdrop-blur-md hidden items-center justify-center z-[200] p-8" onclick="closePhoto()">
    <button class="absolute top-8 right-8 text-white text-3xl hover:scale-110 transition"><i class="fas fa-times"></i></button>
    <img id="modalImg" src="" class="max-w-full max-h-full rounded-2xl shadow-2xl transform transition duration-500 scale-95" onclick="event.stopPropagation()">
</div>

<script>
    function showPhoto(url) {
        document.getElementById('modalImg').src = url;
        const modal = document.getElementById('photoModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            document.getElementById('modalImg').classList.remove('scale-95');
            document.getElementById('modalImg').classList.add('scale-100');
        }, 10);
    }
    function closePhoto() {
        document.getElementById('modalImg').classList.remove('scale-100');
        document.getElementById('modalImg').classList.add('scale-95');
        setTimeout(() => {
            document.getElementById('photoModal').classList.add('hidden');
            document.getElementById('photoModal').classList.remove('flex');
        }, 300);
    }

    function handleReject(form, id) {
        const note = document.querySelector(`textarea[form="form-verif-${id}"]`).value;
        if (!note || note.trim() === "") {
            alert("Harap isi catatan untuk alasan penolakan.");
            return false;
        }
        document.querySelector(`textarea[form="form-reject-${id}"]`).value = note;
        return confirm('Tolak laporan penagihan ini?');
    }
</script>
@endsection
