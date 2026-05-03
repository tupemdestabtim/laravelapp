@extends('layouts.admin')

@section('title', 'Penagihan')
@section('page_title', 'Audit & Verifikasi Penagihan')

@section('content')
<div class="mb-8 flex items-center justify-between">
    <div class="flex items-center gap-4">
        <div class="p-4 bg-indigo-600 rounded-2xl text-white shadow-lg shadow-indigo-100 flex items-center gap-4">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center text-lg">
                <i class="fas fa-receipt"></i>
            </div>
            <div>
                <p class="text-[10px] font-black uppercase opacity-60 tracking-widest">Total Masuk</p>
                <p class="text-xl font-black tracking-tighter">{{ $data->total() }} Laporan</p>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
<div class="mb-8 bg-emerald-50 border border-emerald-100 text-emerald-700 px-6 py-4 rounded-2xl flex items-center shadow-sm">
    <i class="fas fa-check-circle mr-3 text-lg"></i>
    <span class="font-bold text-sm">{{ session('success') }}</span>
</div>
@endif

<div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                <tr>
                    <th class="px-6 py-5">Status</th>
                    <th class="px-6 py-5">Wajib Pajak</th>
                    <th class="px-6 py-5">Kadus Penagih</th>
                    <th class="px-6 py-5 text-center">Audit Lokasi/Bukti</th>
                    <th class="px-6 py-5">Catatan Audit</th>
                    <th class="px-6 py-5 text-center">Verifikator</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-sm">
                @forelse($data as $trx)
                <tr class="hover:bg-slate-50/50 transition duration-150">
                    <td class="px-6 py-5">
                        @if($trx->status == 'lunas')
                            <span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] font-black uppercase tracking-tighter">VERIFIED (LUNAS)</span>
                        @elseif($trx->status == 'ditolak')
                            <span class="px-3 py-1.5 bg-rose-100 text-rose-700 rounded-full text-[9px] font-black uppercase tracking-tighter">DITOLAK / REJECTED</span>
                        @else
                            <span class="px-3 py-1.5 bg-amber-100 text-amber-700 rounded-full text-[9px] font-black uppercase tracking-tighter italic animate-pulse">MENUNGGU AUDIT</span>
                        @endif
                    </td>
                    <td class="px-6 py-5">
                        <div class="font-bold text-slate-800 text-sm tracking-tight">{{ $trx->wajibPajak->nama }}</div>
                        <div class="text-[10px] text-slate-400 font-mono tracking-tighter">{{ $trx->wajibPajak->nop }}</div>
                    </td>
                    <td class="px-6 py-5">
                        <div class="font-bold text-slate-600 text-xs">{{ $trx->user->name }}</div>
                        <div class="text-[9px] text-slate-400 uppercase font-black tracking-widest">Wilayah: {{ $trx->user->dusun->nama_dusun ?? '-' }}</div>
                    </td>
                    <td class="px-6 py-5 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button onclick="showPhoto('{{ route('private.file', $trx->foto_bukti) }}')" class="w-10 h-10 rounded-lg bg-slate-100 overflow-hidden border border-slate-200 hover:ring-4 hover:ring-indigo-50 transition shadow-sm">
                                <img src="{{ route('private.file', $trx->foto_bukti) }}" class="w-full h-full object-cover">
                            </button>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $trx->latitude }},{{ $trx->longitude }}" target="_blank" class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center hover:bg-indigo-600 hover:text-white transition shadow-sm" title="Buka Peta">
                                <i class="fas fa-map-marker-alt text-[10px]"></i>
                            </a>
                        </div>
                    </td>
                    <td class="px-6 py-5">
                        @if($trx->catatan_verifikasi)
                            <div class="text-[10px] text-slate-500 italic max-w-[200px] leading-relaxed">
                                "{{ $trx->catatan_verifikasi }}"
                            </div>
                        @else
                            <span class="text-[10px] text-slate-300 italic">Tidak ada catatan</span>
                        @endif
                    </td>
                    <td class="px-6 py-5 text-center">
                        <div class="flex flex-col items-center gap-2">
                            <button onclick="showDetail({
                                id: '{{ $trx->id }}',
                                nomor_dokumen: '{{ $trx->nomor_dokumen }}',
                                wp_nama: '{{ $trx->wajibPajak->nama }}',
                                nop: '{{ $trx->wajibPajak->nop }}',
                                petugas: '{{ $trx->user->name }}',
                                nominal: '{{ number_format($trx->nominal_bayar, 0, ',', '.') }}',
                                metode: '{{ $trx->metode_pembayaran }}',
                                lat: '{{ $trx->latitude }}',
                                lng: '{{ $trx->longitude }}',
                                foto_bukti: '{{ route('private.file', $trx->foto_bukti) }}',
                                foto_transfer: '{{ $trx->bukti_transfer ? route('private.file', $trx->bukti_transfer) : '' }}',
                                ttd_wp: '{{ route('private.file', $trx->tanda_tangan_wp) }}',
                                ttd_kadus: '{{ route('private.file', $trx->tanda_tangan_kadus) }}',
                                status: '{{ $trx->status }}'
                            })" class="inline-block bg-slate-800 hover:bg-slate-900 text-white px-3 py-1.5 rounded-lg transition active:scale-95 font-black text-[9px] uppercase tracking-widest shadow-lg shadow-slate-100">
                                LIHAT DETAIL
                            </button>

                            @if($trx->status == 'lunas')
                                <div class="text-[9px] text-slate-400 font-bold uppercase leading-tight text-center">
                                    <span class="text-indigo-600">{{ $trx->verifier->name ?? 'System' }}</span> <br>
                                    <span class="opacity-50 text-[8px]">{{ $trx->verified_at }}</span>
                                </div>
                            @elseif($trx->status == 'ditolak')
                                <div class="text-[9px] text-rose-400 font-bold uppercase leading-tight text-center">
                                    <span class="text-rose-600">{{ $trx->rejectedBy->name ?? 'Admin' }}</span> <br>
                                    <span class="opacity-50 text-[8px]">{{ $trx->rejected_at }}</span>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-20 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-inbox text-slate-200 text-3xl"></i>
                            </div>
                            <p class="text-slate-400 text-xs font-black uppercase tracking-[0.2em]">Belum ada tagihan masuk</p>
                            <p class="text-[10px] text-slate-300 mt-2">Menunggu Kadus melakukan penagihan di lapangan</p>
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

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-[200] p-4 md:p-8" onclick="closeDetail()">
    <div class="bg-white w-full max-w-4xl max-h-[90vh] rounded-3xl shadow-2xl overflow-hidden flex flex-col" onclick="event.stopPropagation()">
        <!-- Header -->
        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="text-lg font-black text-slate-800 uppercase tracking-tight">Detail Transaksi Penagihan</h3>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest" id="detailDocNumber"></p>
            </div>
            <button onclick="closeDetail()" class="w-10 h-10 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-400 hover:text-rose-500 transition shadow-sm">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="flex-grow overflow-y-auto p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Info Section -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-[10px] font-black text-indigo-600 uppercase tracking-[0.2em] mb-4">Informasi Penagihan</h4>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center py-2 border-b border-slate-50">
                                <span class="text-xs text-slate-400 font-medium">Wajib Pajak</span>
                                <span class="text-xs text-slate-800 font-black" id="detailWpName"></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-50">
                                <span class="text-xs text-slate-400 font-medium">NOP</span>
                                <span class="text-xs text-slate-800 font-mono font-bold" id="detailNop"></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-50">
                                <span class="text-xs text-slate-400 font-medium">Petugas</span>
                                <span class="text-xs text-slate-800 font-bold" id="detailPetugas"></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-50">
                                <span class="text-xs text-slate-400 font-medium">Nominal Bayar</span>
                                <span class="text-sm text-emerald-600 font-black" id="detailNominal"></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-50">
                                <span class="text-xs text-slate-400 font-medium">Metode</span>
                                <span class="text-xs text-slate-800 font-bold" id="detailMetode"></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-[10px] font-black text-indigo-600 uppercase tracking-[0.2em] mb-4">Lokasi & Waktu</h4>
                        <div class="bg-slate-50 rounded-2xl p-4 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center text-indigo-600 shadow-sm border border-slate-100">
                                    <i class="fas fa-map-marked-alt"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Koordinat</p>
                                    <p class="text-[11px] text-slate-700 font-mono font-bold" id="detailCoords"></p>
                                </div>
                            </div>
                            <a id="detailMapLink" href="" target="_blank" class="px-4 py-2 bg-indigo-600 text-white text-[10px] font-black uppercase tracking-widest rounded-lg hover:bg-indigo-700 transition">
                                Buka Peta
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Media Section -->
                <div class="space-y-6">
                    <h4 class="text-[10px] font-black text-indigo-600 uppercase tracking-[0.2em] mb-4">Bukti Media</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2 text-center">
                            <div class="aspect-square bg-slate-50 rounded-2xl overflow-hidden border border-slate-100 shadow-inner group relative">
                                <img id="detailFotoBukti" src="" class="w-full h-full object-cover">
                            </div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Foto Lapangan</p>
                        </div>
                        <div class="space-y-2 text-center" id="detailTransferContainer">
                            <div class="aspect-square bg-slate-50 rounded-2xl overflow-hidden border border-slate-100 shadow-inner group relative">
                                <img id="detailFotoTransfer" src="" class="w-full h-full object-cover">
                            </div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Bukti Transfer</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2 text-center">
                            <div class="aspect-[4/3] bg-slate-50 rounded-2xl overflow-hidden border border-slate-100 shadow-inner p-2">
                                <img id="detailTtdWp" src="" class="w-full h-full object-contain mix-blend-multiply">
                            </div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">TTD Wajib Pajak</p>
                        </div>
                        <div class="space-y-2 text-center">
                            <div class="aspect-[4/3] bg-slate-50 rounded-2xl overflow-hidden border border-slate-100 shadow-inner p-2">
                                <img id="detailTtdKadus" src="" class="w-full h-full object-contain mix-blend-multiply">
                            </div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">TTD Petugas</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-6 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
            <div id="detailAuditInfo" class="flex items-center gap-3"></div>
            <div class="flex gap-3" id="detailActionButtons"></div>
        </div>
    </div>
</div>

<!-- Photo Modal -->
<div id="photoModal" class="fixed inset-0 bg-slate-900/90 backdrop-blur-md hidden items-center justify-center z-[250] p-8" onclick="closePhoto()">
    <button class="absolute top-8 right-8 text-white text-3xl hover:scale-110 transition"><i class="fas fa-times"></i></button>
    <img id="modalImg" src="" class="max-w-full max-h-full rounded-2xl shadow-2xl shadow-white/10 transform transition duration-500 scale-95" onclick="event.stopPropagation()">
</div>

<script>
    function showDetail(data) {
        document.getElementById('detailDocNumber').innerText = 'DOKUMEN: ' + data.nomor_dokumen;
        document.getElementById('detailWpName').innerText = data.wp_nama;
        document.getElementById('detailNop').innerText = data.nop;
        document.getElementById('detailPetugas').innerText = data.petugas;
        document.getElementById('detailNominal').innerText = 'Rp ' + data.nominal;
        document.getElementById('detailMetode').innerText = data.metode;
        document.getElementById('detailCoords').innerText = data.lat + ', ' + data.lng;
        document.getElementById('detailMapLink').href = 'https://www.google.com/maps/search/?api=1&query=' + data.lat + ',' + data.lng;
        
        document.getElementById('detailFotoBukti').src = data.foto_bukti;
        if (data.foto_transfer) {
            document.getElementById('detailFotoTransfer').src = data.foto_transfer;
            document.getElementById('detailTransferContainer').classList.remove('hidden');
        } else {
            document.getElementById('detailTransferContainer').classList.add('hidden');
        }
        
        document.getElementById('detailTtdWp').src = data.ttd_wp;
        document.getElementById('detailTtdKadus').src = data.ttd_kadus;

        const auditInfo = document.getElementById('detailAuditInfo');
        const actionButtons = document.getElementById('detailActionButtons');
        
        auditInfo.innerHTML = '';
        actionButtons.innerHTML = '';

        if (data.status === 'proses') {
            auditInfo.innerHTML = '<span class="px-3 py-1.5 bg-amber-100 text-amber-700 rounded-full text-[9px] font-black uppercase tracking-tighter italic animate-pulse">MENUNGGU AUDIT</span>';
            actionButtons.innerHTML = '<a href="{{ route('penagihan.pending') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-widest shadow-lg shadow-indigo-100 transition-all active:scale-95">Mulai Verifikasi</a>';
        } else if (data.status === 'lunas') {
            auditInfo.innerHTML = '<span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] font-black uppercase tracking-tighter italic">VERIFIED</span>';
            actionButtons.innerHTML = '<a href="/kwitansi/' + data.id + '/download" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-widest shadow-lg shadow-indigo-100 transition-all active:scale-95"><i class="fas fa-download mr-2"></i> Unduh Kwitansi</a>';
        } else {
            auditInfo.innerHTML = '<span class="px-3 py-1.5 bg-rose-100 text-rose-700 rounded-full text-[9px] font-black uppercase tracking-tighter italic">DITOLAK</span>';
        }

        const modal = document.getElementById('detailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDetail() {
        document.getElementById('detailModal').classList.add('hidden');
        document.getElementById('detailModal').classList.remove('flex');
    }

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
</script>
@endsection
