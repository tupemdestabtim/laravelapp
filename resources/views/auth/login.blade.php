<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PBB Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-[2.5rem] shadow-2xl overflow-hidden p-10 relative">
        <div class="absolute top-0 right-0 p-8">
            <div class="w-20 h-20 bg-indigo-50 rounded-full -mr-10 -mt-10 opacity-50"></div>
        </div>
        
        <div class="text-center mb-10 relative">
            <div class="w-16 h-16 bg-indigo-600 rounded-2xl shadow-xl shadow-indigo-200 mx-auto flex items-center justify-center mb-6 rotate-3">
                <i class="fas fa-landmark text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-black text-slate-800 tracking-tighter">PBB DIGITAL</h2>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-widest mt-2">Sistem Informasi Penagihan</p>
        </div>
        
        <form action="{{ route('login') }}" method="POST">
            @csrf
            <div class="mb-6">
                <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Email Administrator</label>
                <div class="relative">
                    <input type="email" name="email" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 transition-all @error('email') ring-4 ring-rose-50 @enderror" placeholder="admin@pbb.id" value="{{ old('email') }}" required>
                    <i class="fas fa-envelope absolute left-4 top-4.5 text-slate-300"></i>
                </div>
                @error('email')
                    <p class="text-rose-500 text-[10px] font-bold mt-2 ml-1 uppercase tracking-tighter">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-8">
                <label class="block text-slate-500 text-[10px] font-black uppercase tracking-widest mb-2 ml-1">Password</label>
                <div class="relative">
                    <input type="password" name="password" class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-50 text-sm font-bold text-slate-700 transition-all" placeholder="••••••••" required>
                    <i class="fas fa-lock absolute left-4 top-4.5 text-slate-300"></i>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-black py-4 rounded-2xl shadow-xl shadow-indigo-100 transition-all active:scale-95 text-xs uppercase tracking-[0.2em]">
                Masuk ke Panel <i class="fas fa-arrow-right ml-2"></i>
            </button>
        </form>
        
        <div class="mt-12 text-center">
            <p class="text-[10px] text-slate-300 font-bold uppercase tracking-widest">&copy; 2026 Pemerintah Desa</p>
        </div>
    </div>
</body>
</html>
