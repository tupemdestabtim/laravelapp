@extends('layouts.admin')

@section('title', 'Performa Kadus')
@section('page_title', 'Peringkat & Performa Petugas')

@section('content')
<!-- Filter Section -->
<div class="mb-8 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
    <form action="{{ route('admin.performa') }}" method="GET" class="flex flex-wrap items-end gap-4">
        <div class="flex-grow min-w-[200px]">
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Rentang Waktu</label>
            <select name="range" id="rangeSelect" class="w-full bg-slate-50 border-none rounded-xl text-sm font-bold text-slate-700 focus:ring-2 focus:ring-indigo-500 transition-all">
                <option value="all" {{ $range == 'all' ? 'selected' : '' }}>Semua Waktu</option>
                <option value="today" {{ $range == 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="3days" {{ $range == '3days' ? 'selected' : '' }}>3 Hari Terakhir</option>
                <option value="7days" {{ $range == '7days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                <option value="30days" {{ $range == '30days' ? 'selected' : '' }}>30 Hari Terakhir</option>
                <option value="year" {{ $range == 'year' ? 'selected' : '' }}>Tahun Ini</option>
                <option value="custom" {{ $range == 'custom' ? 'selected' : '' }}>Kustom Tanggal</option>
            </select>
        </div>

        <div id="customDateFields" class="{{ $range == 'custom' ? 'flex' : 'hidden' }} flex-wrap gap-4 flex-grow">
            <div class="flex-grow">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Mulai</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full bg-slate-50 border-none rounded-xl text-sm font-bold text-slate-700 focus:ring-2 focus:ring-indigo-500 transition-all">
            </div>
            <div class="flex-grow">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Sampai</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full bg-slate-50 border-none rounded-xl text-sm font-bold text-slate-700 focus:ring-2 focus:ring-indigo-500 transition-all">
            </div>
        </div>

        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-xl font-black text-xs uppercase tracking-widest shadow-lg shadow-indigo-100 transition-all active:scale-95">
            Terapkan
        </button>
    </form>
</div>

<div class="mb-8 grid grid-cols-1 md:grid-cols-3 gap-6">
    @php $top = $kadus->first(); @endphp
    @if($top && $top->realisasi > 0)
    <div class="md:col-span-3 bg-gradient-to-r from-indigo-600 to-violet-700 rounded-3xl p-8 text-white shadow-xl shadow-indigo-100 flex items-center justify-between overflow-hidden relative">
        <div class="relative z-10">
            <div class="inline-flex items-center px-3 py-1 bg-white/20 rounded-full text-[10px] font-black uppercase tracking-widest mb-4">
                <i class="fas fa-crown mr-2 text-amber-300"></i> Petugas Terbaik ({{ $range == 'all' ? 'Semua Waktu' : strtoupper($range) }})
            </div>
            <h2 class="text-3xl font-black tracking-tighter mb-1">{{ $top->name }}</h2>
            <p class="text-white/70 text-sm font-medium italic">Wilayah: {{ $top->dusun->nama_dusun ?? '-' }}</p>
            <div class="mt-6 flex items-baseline gap-2">
                <span class="text-5xl font-black tracking-tighter">{{ $top->persentase }}%</span>
                <span class="text-white/60 text-xs font-bold uppercase tracking-widest">Realisasi</span>
            </div>
        </div>
        <div class="absolute -right-10 -bottom-10 opacity-10 transform rotate-12">
            <i class="fas fa-award text-[200px]"></i>
        </div>
    </div>
    @else
    <div class="md:col-span-3 bg-slate-100 rounded-3xl p-8 text-slate-400 text-center font-bold">
        Belum ada data realisasi untuk periode ini.
    </div>
    @endif
</div>

<div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="p-8 border-b border-slate-50 flex items-center justify-between">
        <h4 class="font-black text-slate-800 uppercase text-xs tracking-widest">Peringkat Penagihan</h4>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-50">
                <tr>
                    <th class="px-6 py-5 text-center">Rank</th>
                    <th class="px-6 py-5">Nama Kadus</th>
                    <th class="px-6 py-5">Wilayah</th>
                    <th class="px-6 py-5 text-center">WP Lunas</th>
                    <th class="px-6 py-5 text-right">Target</th>
                    <th class="px-6 py-5 text-right">Realisasi</th>
                    <th class="px-6 py-5">Progres</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 text-sm">
                @foreach($kadus as $index => $u)
                <tr class="hover:bg-slate-50/50 transition duration-150">
                    <td class="px-6 py-5 text-center">
                        @if($index == 0 && $u->realisasi > 0)
                            <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto font-black shadow-sm">1</div>
                        @elseif($index == 1 && $u->realisasi > 0)
                            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto font-black shadow-sm">2</div>
                        @else
                            <div class="text-slate-400 font-bold">{{ $index + 1 }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-5">
                        <div class="font-bold text-slate-800">{{ $u->name }}</div>
                        <div class="text-[10px] text-slate-400">{{ $u->email }}</div>
                    </td>
                    <td class="px-6 py-5 font-bold text-slate-500 text-xs uppercase">{{ $u->dusun->nama_dusun ?? '-' }}</td>
                    <td class="px-6 py-5 text-center">
                        <span class="font-black text-slate-800">{{ $u->lunas_wp }}</span>
                        <span class="text-slate-300 mx-1">/</span>
                        <span class="text-slate-400 text-xs font-medium">{{ $u->total_wp }}</span>
                    </td>
                    <td class="px-6 py-5 text-right text-xs font-bold text-slate-400">Rp {{ number_format($u->target, 0, ',', '.') }}</td>
                    <td class="px-6 py-5 text-right text-xs font-black text-emerald-600">Rp {{ number_format($u->realisasi, 0, ',', '.') }}</td>
                    <td class="px-6 py-5 min-w-[150px]">
                        <div class="flex items-center gap-3">
                            <div class="flex-grow h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $u->persentase }}%"></div>
                            </div>
                            <span class="text-[10px] font-black text-indigo-600 w-10">{{ $u->persentase }}%</span>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
    document.getElementById('rangeSelect').addEventListener('change', function() {
        const customDateFields = document.getElementById('customDateFields');
        if (this.value === 'custom') {
            customDateFields.classList.remove('hidden');
            customDateFields.classList.add('flex');
        } else {
            customDateFields.classList.add('hidden');
            customDateFields.classList.remove('flex');
        }
    });
</script>
@endsection
