<!DOCTYPE html>
<html lang="id" class="light">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>@yield('title', 'Penilaian') - Portal Guru</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f9f9ff; }
        .font-arabic, [dir="rtl"] { font-family: "DejaVu Sans", Arial, Tahoma, "Segoe UI", sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .bg-primary { color: #ffffff !important; }
        .hover\:underline:hover { text-decoration: none !important; }
        a:hover, button:hover { text-decoration: none !important; }
        .detail-field { text-align: left; }
        .arabic-value { display: inline-block; direction: rtl; unicode-bidi: isolate; text-align: left; margin: 0; }
        .guru-dashboard-table { width: 100%; min-width: 720px; border-collapse: collapse; font-size: 13px; }
        .guru-dashboard-table th, .guru-dashboard-table td { border: 1px solid #d9e3df; padding: 11px 13px; vertical-align: middle; }
        .guru-dashboard-table thead th { background: #eef2f1; color: #3c4a42; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .guru-dashboard-table tbody td { background: #fff; color: #121c2a; font-weight: 400; }
        .guru-dashboard-table tbody tr:hover td { background: #f8faf9; }
        .guru-dashboard-number { width: 52px; text-align: center; }
        .guru-dashboard-nis { width: 155px; text-align: center; }
        .guru-dashboard-name { min-width: 260px; text-align: left; }
        .guru-dashboard-class { width: 160px; text-align: center; }
        .guru-dashboard-action { width: 100px; min-width: 100px; text-align: center; }
        .guru-dashboard-view { display: inline-flex; width: 34px; height: 34px; align-items: center; justify-content: center; border-radius: 8px; background: #006c49; color: #fff !important; transition: opacity .15s ease; }
        .guru-dashboard-view:hover { opacity: .86; }
        .guru-dashboard-view .material-symbols-outlined { font-size: 18px; }
        .guru-dashboard-empty { padding: 40px 20px !important; text-align: center; color: #3c4a42 !important; }
        @media (max-width: 767px) {
            .guru-dashboard-action { position: sticky; right: 0; z-index: 1; box-shadow: -5px 0 8px rgba(18, 28, 42, .05); }
            .guru-dashboard-table thead .guru-dashboard-action { z-index: 2; background: #eef2f1; }
            .guru-dashboard-table tbody .guru-dashboard-action { background: #fff; }
            .guru-dashboard-table tbody tr:hover .guru-dashboard-action { background: #f8faf9; }
        }
    </style>
    @include('partials.responsive-styles')
</head>
<body class="bg-background text-on-background min-h-screen flex">
    <aside id="sidebar" class="app-sidebar flex flex-col h-full py-6 px-4 gap-4 bg-surface-container-lowest h-screen w-64 fixed left-0 top-0 border-r border-outline-variant z-50" aria-label="Navigasi guru">
        <div class="h-20 flex items-center px-6 border-b border-outline-variant">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo.png') }}" alt="Logo" class="w-10 h-10 object-contain">
                <div>
                    <h1 class="text-lg font-bold text-primary leading-tight">E-Raport MIMPA</h1>
                    <p class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">Portal Guru</p>
                </div>
            </div>
        </div>
        <nav class="flex-1 py-4 space-y-1">
            <a href="{{ route('guru.dashboard') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('guru.dashboard') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('guru.dashboard') ? 'text-primary' : 'text-on-surface-variant' }}">dashboard</span>
                Dashboard
            </a>
            <a href="{{ route('guru.assessments.materials') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('guru.assessments.*') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('guru.assessments.*') ? 'text-primary' : 'text-on-surface-variant' }}">edit_document</span>
                Penilaian
            </a>
        </nav>
        <div class="mt-auto flex flex-col gap-1 px-4 pb-6">
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="w-full flex items-center gap-4 py-2 px-4 transition-all text-sm font-semibold text-on-surface-variant hover:text-error">
                    <span class="material-symbols-outlined">logout</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>
    <button id="sidebarOverlay" type="button" class="app-drawer-overlay" aria-label="Tutup menu" aria-hidden="true"></button>

    <main class="app-main md:ml-64 flex-1 flex flex-col min-h-screen">
        <header class="app-topbar sticky top-0 z-30 flex justify-between items-center px-6 py-2 w-full bg-surface border-b border-outline-variant">
            <div class="flex min-w-0 items-center gap-3 md:gap-4">
                <button id="mobileMenuBtn" type="button" class="block shrink-0 md:hidden p-2 text-on-surface hover:bg-surface-container-low rounded-lg transition-colors" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="app-topbar-title font-bold text-on-surface md:text-xl">@yield('page_title', 'Penilaian')</h2>
            </div>
            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                <span class="hidden text-sm text-on-surface font-semibold sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                    @csrf
                    <button type="submit" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-error hover:bg-error-container" aria-label="Logout" title="Logout">
                        <span class="material-symbols-outlined">logout</span>
                    </button>
                </form>
            </div>
        </header>

        @yield('content')

        <footer class="bg-white border-t border-outline-variant p-4 text-center mt-auto w-full">
            <p class="text-sm font-semibold text-on-surface-variant">E-Raport Tahfidz &copy; {{ date('Y') }} MIM Al-Akbar Pandeyan.</p>
        </footer>
    </main>

    @stack('scripts')
    @include('partials.responsive-drawer-script')
</body>
</html>
