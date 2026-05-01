@extends('layouts.admin')

@section('title', 'Notifikasi')
@section('page_title', 'Pusat Notifikasi')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center">
            <h3 class="font-bold text-slate-800">Semua Notifikasi</h3>
            <span class="text-xs font-medium text-slate-400">{{ $notifications->total() }} Notifikasi</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($notifications as $notification)
                <div class="p-6 hover:bg-slate-50 transition {{ $notification->read_at ? 'opacity-60' : 'bg-indigo-50/30' }}">
                    <div class="flex items-start">
                        <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center {{ $notification->data['type'] === 'incoming' ? 'bg-emerald-100 text-emerald-600' : 'bg-indigo-100 text-indigo-600' }}">
                            <i class="fas {{ $notification->data['type'] === 'incoming' ? 'fa-arrow-down' : 'fa-info-circle' }}"></i>
                        </div>
                        <div class="ml-4 flex-grow">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">{{ $notification->data['title'] }}</h4>
                                    <p class="text-sm text-slate-600 mt-1">{{ $notification->data['message'] }}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 font-medium whitespace-nowrap ml-4">
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>
                            </div>
                            
                            <div class="mt-3 flex items-center space-x-4">
                                @if(!$notification->read_at)
                                <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                                        Tandai Dibaca
                                    </button>
                                </form>
                                @endif
                                
                                @if(isset($notification->data['transaksi_id']))
                                <a href="{{ route('penagihan.index', ['search' => $notification->data['nomor_dokumen']]) }}" class="text-xs font-bold text-slate-400 hover:text-slate-600">
                                    Lihat Transaksi
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center">
                    <div class="w-16 h-16 bg-slate-100 text-slate-300 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <p class="text-slate-500 font-medium">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
        <div class="p-6 bg-slate-50 border-t border-slate-100">
            {{ $notifications->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
