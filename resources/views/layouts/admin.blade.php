<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Sistem PBB Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-white flex-shrink-0 hidden md:flex flex-col">
            <div class="p-6 border-b border-slate-800">
                <h1 class="text-xl font-bold flex items-center">
                    <i class="fas fa-landmark mr-3 text-indigo-400"></i>
                    PBB DIGITAL
                </h1>
            </div>
            <nav class="flex-grow p-4 space-y-1 mt-4">
                <a href="{{ route('dashboard') }}" class="flex items-center p-3 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-th-large w-6 text-center mr-3"></i>
                    Dashboard
                </a>

                @if(auth()->user()->role === 'admin')
                <div class="text-[10px] font-bold text-slate-500 uppercase px-3 pt-6 pb-2 tracking-wider">Manajemen Data</div>
                <a href="{{ route('wajib-pajak.index') }}" class="flex items-center p-3 {{ request()->routeIs('wajib-pajak.*') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-users w-6 text-center mr-3"></i>
                    Wajib Pajak
                </a>
                <a href="{{ route('dusun.index') }}" class="flex items-center p-3 {{ request()->routeIs('dusun.index') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-map-marker-alt w-6 text-center mr-3"></i>
                    Data Dusun
                </a>
                <a href="{{ route('kadus.index') }}" class="flex items-center p-3 {{ request()->routeIs('kadus.index') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-user-shield w-6 text-center mr-3"></i>
                    Kepala Dusun
                </a>
                <a href="{{ route('metode-pembayaran.index') }}" class="flex items-center p-3 {{ request()->routeIs('metode-pembayaran.*') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-credit-card w-6 text-center mr-3"></i>
                    Metode Pembayaran
                </a>
                @endif
                
                <div class="text-[10px] font-bold text-slate-500 uppercase px-3 pt-6 pb-2 tracking-wider">Transaksi</div>
                <a href="{{ route('penagihan.index') }}" class="flex items-center p-3 {{ request()->routeIs('penagihan.*') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-receipt w-6 text-center mr-3"></i>
                    Semua Penagihan
                </a>
                @if(auth()->user()->role === 'admin')
                <a href="{{ route('penagihan.pending') }}" class="flex items-center p-3 {{ request()->routeIs('penagihan.pending') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-check-double w-6 text-center mr-3"></i>
                    Verifikasi Lunas
                </a>
                @endif

                <div class="text-[10px] font-bold text-slate-500 uppercase px-3 pt-6 pb-2 tracking-wider">Laporan</div>
                <a href="{{ route('laporan.index') }}" class="flex items-center p-3 {{ request()->routeIs('laporan.*') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-file-export w-6 text-center mr-3"></i>
                    Laporan Audit
                </a>
                @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.performa') }}" class="flex items-center p-3 {{ request()->routeIs('admin.performa') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-chart-line w-6 text-center mr-3"></i>
                    Performa Kadus
                </a>
                @endif

                <div class="text-[10px] font-bold text-slate-500 uppercase px-3 pt-6 pb-2 tracking-wider">Pengaturan</div>
                <a href="{{ route('admin.settings.mobile') }}" class="flex items-center p-3 {{ request()->routeIs('admin.settings.mobile') ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }} rounded-lg transition">
                    <i class="fas fa-mobile-alt w-6 text-center mr-3"></i>
                    Mobile App
                </a>
            </nav>
            <div class="p-4 border-t border-slate-800">
                <div class="flex items-center p-2 bg-slate-800 rounded-xl">
                    <div class="w-9 h-9 rounded-lg bg-indigo-500 flex items-center justify-center text-sm font-bold mr-3 uppercase">
                        {{ substr(auth()->user()->name, 0, 2) }}
                    </div>
                    <div class="flex-grow overflow-hidden">
                        <p class="text-xs font-bold truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="ml-2">
                        @csrf
                        <button type="submit" class="text-slate-400 hover:text-rose-400 transition">
                            <i class="fas fa-power-off"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-grow flex flex-col min-w-0">
            <!-- Header -->
            <header class="bg-white border-b h-16 flex items-center justify-between px-8 flex-shrink-0 shadow-sm z-10">
                <div class="flex items-center">
                    <button class="md:hidden text-slate-600 mr-4">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h2 class="text-lg font-bold text-slate-800 tracking-tight">@yield('page_title', 'Dashboard')</h2>
                </div>
                <div class="flex items-center space-x-6">
                    <a href="{{ route('admin.notifications') }}" class="relative text-slate-400 hover:text-indigo-600 transition">
                        <i class="fas fa-bell text-xl"></i>
                        @php $unreadCount = auth()->user()->unreadNotifications->count(); @endphp
                        <span id="notification-badge" class="absolute -top-1 -right-1 bg-rose-500 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center border-2 border-white {{ $unreadCount > 0 ? '' : 'hidden' }}">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    </a>

                    <script>
                        // Polling notifikasi setiap 30 detik
                        setInterval(function() {
                            fetch('{{ route('admin.notifications.count') }}')
                                .then(response => response.json())
                                .then(data => {
                                    const badge = document.getElementById('notification-badge');
                                    if (data.count > 0) {
                                        badge.innerText = data.count > 9 ? '9+' : data.count;
                                        badge.classList.remove('hidden');
                                    } else {
                                        badge.classList.add('hidden');
                                    }
                                });
                        }, 30000);
                    </script>
                    <div class="hidden sm:flex flex-col items-end">
                        <span class="text-xs font-bold text-slate-800">{{ now()->translatedFormat('l, d F Y') }}</span>
                        <span class="text-[10px] text-slate-400 uppercase tracking-widest">Server Online</span>
                    </div>
                </div>
            </header>

            <!-- Content Area -->
            <div class="p-8 overflow-y-auto flex-grow bg-slate-50">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
