<!DOCTYPE html>
<html lang="id" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Siswa - E-Raport Tahfidz</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-arabic, [dir="rtl"] { font-family: "DejaVu Sans", Arial, Tahoma, "Segoe UI", sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .report-card-hover { transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s cubic-bezier(0.4, 0, 0.2, 1); }
        .report-card-hover:hover { transform: translateY(-4px); box-shadow: 0px 4px 20px rgba(0,0,0,0.03); }
        .bg-primary { color: #ffffff !important; }
        .hover\:underline:hover { text-decoration: none !important; }
        a:hover, button:hover { text-decoration: none !important; }
        .student-report-table { width: 100%; min-width: 760px; border-collapse: collapse; font-size: 14px; }
        .student-report-table th, .student-report-table td { border: 1px solid #d9e3df; padding: 12px 14px; text-align: center; vertical-align: middle; }
        .student-report-table thead th { background: #eef2f1; color: #3c4a42; font-size: 12px; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; }
        .student-report-table tbody td { background: #fff; color: #121c2a; font-weight: 400; }
        .student-report-table tbody tr:hover td { background: #f8faf9; }
        .student-report-table td[colspan] { padding: 48px 20px; }
        .student-report-action { display: inline-flex; width: 40px; height: 40px; align-items: center; justify-content: center; border-radius: 10px; transition: opacity .15s ease, background-color .15s ease; }
        .student-report-action-preview { border: 1px solid #006c49; background: #fff; color: #006c49; }
        .student-report-action-download { border: 1px solid #006c49; background: #006c49; color: #fff !important; }
        .student-report-action:hover { opacity: .86; }
    </style>
    @include('partials.responsive-styles')
</head>
<body class="bg-surface text-on-surface antialiased min-h-screen flex flex-col">
    <header class="student-topbar sticky top-0 z-50 flex min-h-[72px] w-full items-center justify-between border-b border-outline-variant bg-white px-3 py-3 transition-all duration-300 sm:px-6" id="mainHeader">
        <div class="flex min-w-0 items-center gap-4 lg:gap-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo.png') }}" alt="Logo" class="h-11 w-11 shrink-0 object-contain sm:h-12 sm:w-12">
                <div class="hidden sm:block">
                    <h1 class="text-lg font-bold leading-tight text-primary sm:text-xl">E-Raport MIMPA</h1>
                    <p class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">Portal Akademik</p>
                </div>
            </div>
            <h2 class="text-xl font-bold text-on-surface hidden lg:block">E-Raport Tahfidz MIM Al-Akbar Pandeyan</h2>
        </div>
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-container font-bold text-on-primary sm:h-11 sm:w-11" aria-label="Profil {{ auth()->user()->name }}" title="{{ auth()->user()->name }}">
                {{ substr(auth()->user()->name, 0, 1) }}
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-error px-3 py-2 text-sm font-bold text-white transition hover:opacity-90" aria-label="Logout">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">logout</span>
                    <span class="hidden sm:inline">Logout</span>
                </button>
            </form>
        </div>
    </header>

    <main class="container mx-auto max-w-7xl flex-grow px-4 py-6 sm:px-6 sm:py-10">
        @yield('content')
    </main>

    <footer class="bg-white border-t border-outline-variant p-4 text-center mt-auto w-full">
        <p class="text-sm font-semibold text-on-surface-variant">E-Raport Tahfidz &copy; {{ date('Y') }} MIM Al-Akbar Pandeyan.</p>
    </footer>

    @stack('scripts')
    <script>
        window.addEventListener('scroll', () => {
            const header = document.getElementById('mainHeader');
            if (window.scrollY > 10) {
                header.classList.add('shadow-sm', 'bg-opacity-95', 'backdrop-blur-md');
            } else {
                header.classList.remove('shadow-sm', 'bg-opacity-95', 'backdrop-blur-md');
            }
        });
    </script>
</body>
</html>
