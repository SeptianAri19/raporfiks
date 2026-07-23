<!DOCTYPE html>
<html lang="id" class="light">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - E-Raport Tahfidz</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        body { font-family: 'Inter', sans-serif; }
        .login-card { box-shadow: 0px 4px 20px rgba(0,0,0,0.03); }
        input:focus { outline: none; box-shadow: 0 0 0 2px #10b981; }
    </style>
    @include('partials.responsive-styles')
</head>
<body class="bg-background text-on-background min-h-screen flex flex-col justify-center items-center p-4">

<div class="w-full max-w-md">
    <main class="login-card bg-surface-container-lowest border border-outline-variant rounded-lg p-6 space-y-6 sm:p-10">
        
        <header class="flex flex-col items-center text-center space-y-4">
            <div class="flex justify-center mb-6">
                <img src="{{ asset('logo.png') }}" alt="Logo MIMPA" class="w-24 h-24 object-contain">
            </div>
            <h2 class="text-2xl font-bold text-center text-primary mb-2">E-Raport MIMPA</h2>
            <p class="text-center text-on-surface-variant mb-8 text-sm font-semibold">Silakan masuk ke Portal Akademik</p>
        </header>

        @if($errors->any())
            <div class="bg-error-container text-on-error-container p-3 rounded text-sm mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf
            
            <div class="space-y-2">
                <label for="email" class="block text-sm font-semibold text-on-surface-variant">Email</label>
                <div class="relative group">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant opacity-50 group-focus-within:text-primary transition-colors">mail</span>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required placeholder="nama@sekolah.sch.id" 
                           class="w-full pl-11 pr-4 py-3 bg-surface border border-outline-variant rounded text-on-surface text-base placeholder:opacity-50 transition-all"/>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex justify-between items-center">
                    <label for="password" class="block text-sm font-semibold text-on-surface-variant">Kata Sandi</label>
                </div>
                <div class="relative group">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant opacity-50 group-focus-within:text-primary transition-colors">lock</span>
                    <input type="password" name="password" id="password" required placeholder="••••••••" 
                           class="w-full pl-11 pr-11 py-3 bg-surface border border-outline-variant rounded text-on-surface text-base placeholder:opacity-50 transition-all"/>
                    <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant opacity-50 hover:opacity-100 transition-opacity">
                        <span class="material-symbols-outlined">visibility</span>
                    </button>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded border-outline text-primary focus:ring-primary"/>
                <label for="remember" class="text-sm text-on-surface-variant">Ingat saya untuk sesi ini</label>
            </div>

            <button type="submit" class="w-full py-3 px-6 bg-primary text-on-primary text-sm font-semibold rounded hover:bg-on-primary-fixed-variant transition-all duration-150 flex justify-center items-center gap-2 shadow-sm">
                <span>Masuk</span>
                <span class="material-symbols-outlined text-[18px]">login</span>
            </button>
        </form>
    </main>

    <footer class="mt-10 flex flex-col items-center space-y-4 opacity-70">
        <p class="text-sm text-on-surface-variant text-center font-semibold">
            © {{ date('Y') }} E-Raport Tahfidz - Sistem Informasi Akademik Terintegrasi
        </p>
    </footer>
</div>

<script>
    const toggleBtn = document.querySelector('button[type="button"]');
    const passInput = document.getElementById('password');
    const toggleIcon = toggleBtn ? toggleBtn.querySelector('.material-symbols-outlined') : null;

    if (toggleBtn && passInput && toggleIcon) {
        toggleBtn.addEventListener('click', () => {
            const isPass = passInput.type === 'password';
            passInput.type = isPass ? 'text' : 'password';
            toggleIcon.textContent = isPass ? 'visibility_off' : 'visibility';
        });
    }

    // Ubah status tombol submit saat diklik untuk mencegah double-submit
    document.querySelector('form').addEventListener('submit', (e) => {
        const btn = e.target.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="material-symbols-outlined animate-spin">progress_activity</span> <span>Memproses...</span>';
        btn.classList.add('opacity-80', 'cursor-wait');
        btn.disabled = true;
    });
</script>
</body>
</html>
