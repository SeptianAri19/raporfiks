<!DOCTYPE html>
<html lang="id" class="light">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>E-Raport Tahfidz</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f9f9ff; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .report-card { box-shadow: 0px 4px 20px rgba(0,0,0,0.03); border: 1px solid #e5e7eb; }
        /* Paksa semua elemen berlatar primary agar teksnya putih */
        .bg-primary { color: #ffffff !important; }
        /* Matikan efek hover underline secara global */
        .hover\:underline:hover { text-decoration: none !important; }
        a:hover, button:hover { text-decoration: none !important; }
        .admin-table-wrap { width: 100%; overflow-x: auto; }
        .admin-table { width: 100%; min-width: 680px; border-collapse: collapse; background: #fff; font-size: 12px; line-height: 1.4; }
        .admin-table th, .admin-table td { border: 1px solid #d9e3df; padding: 9px 11px; vertical-align: middle; }
        .admin-table thead th { background: #eef2f1; color: #3c4a42; font-size: 11px; font-weight: 700; letter-spacing: .035em; text-transform: uppercase; }
        .admin-table tbody td { background: #fff; color: #121c2a; font-weight: 400; }
        .admin-table tbody tr:hover td { background: #f8faf9; }
        .admin-table .admin-table-number { width: 48px; text-align: center; white-space: nowrap; }
        .admin-table .admin-table-actions { width: 92px; text-align: center; white-space: nowrap; }
        .admin-action-group { display: flex; align-items: center; justify-content: center; gap: 6px; }
        .admin-icon-action { display: inline-flex; width: 32px; height: 32px; flex: 0 0 32px; align-items: center; justify-content: center; border: 0; border-radius: 7px; color: #fff !important; transition: opacity .15s ease, background-color .15s ease; }
        .admin-icon-action:hover { opacity: .86; }
        .admin-icon-action:focus-visible, .admin-btn:focus-visible { outline: 2px solid #006c49; outline-offset: 2px; }
        .admin-icon-action-edit { background: #006c49; }
        .admin-icon-action-reset { background: #2563eb; }
        .admin-icon-action-delete { background: #ba1a1a; }
        .admin-icon-action .material-symbols-outlined { color: #fff; font-size: 17px; }
        .admin-btn { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; gap: 7px; border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 700; line-height: 1.2; transition: opacity .15s ease, background-color .15s ease; }
        .admin-btn:hover { opacity: .88; }
        .admin-btn-primary { border: 1px solid #006c49; background: #006c49; color: #fff !important; }
        .admin-btn-secondary { border: 1px solid #bbcabf; background: #fff; color: #121c2a !important; }
        .admin-credential-note { display: flex; align-items: flex-start; gap: 8px; border: 1px solid #c9ded5; border-radius: 9px; background: #f1f8f5; padding: 10px 12px; color: #31463d; font-size: 13px; line-height: 1.45; }
        @media (max-width: 767px) {
            .admin-table .admin-table-actions { position: sticky; right: 0; z-index: 1; box-shadow: -5px 0 8px rgba(18, 28, 42, .05); }
            .admin-table thead .admin-table-actions { z-index: 2; background: #eef2f1; }
            .admin-table tbody .admin-table-actions { background: #fff; }
            .admin-table tbody tr:hover .admin-table-actions { background: #f8faf9; }
        }
    </style>
    @include('partials.responsive-styles')
</head>
<body class="bg-background text-on-background min-h-screen flex">
    <!-- SideNavBar -->
    <aside id="sidebar" class="app-sidebar flex flex-col h-full py-6 px-4 gap-4 bg-surface-container-lowest h-screen w-64 fixed left-0 top-0 border-r border-outline-variant z-50" aria-label="Navigasi admin">
        <div class="h-20 flex items-center px-6 border-b border-outline-variant">
            <div class="flex items-center gap-3">
                <img src="{{ asset('logo.png') }}" alt="Logo" class="w-10 h-10 object-contain">
                <div>
                    <h1 class="text-lg font-bold text-primary leading-tight">E-Raport MIMPA</h1>
                    <p class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">Portal Akademik</p>
                </div>
            </div>
        </div>
        <nav class="flex-1 py-4 space-y-1">
            <a href="{{ route('admin.students.index') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('admin.students.*') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('admin.students.*') ? 'text-primary' : 'text-on-surface-variant' }}">group</span>
                Data Siswa
            </a>
            <a href="{{ route('admin.teachers.index') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('admin.teachers.*') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('admin.teachers.*') ? 'text-primary' : 'text-on-surface-variant' }}">school</span>
                Data Guru
            </a>
            <a href="{{ route('admin.student-placements.index') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('admin.student-placements.*') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('admin.student-placements.*') ? 'text-primary' : 'text-on-surface-variant' }}">assignment_ind</span>
                Penempatan Siswa
            </a>
            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-6 py-3 text-sm transition-colors {{ request()->routeIs('admin.settings.*') ? 'bg-primary/10 text-primary font-bold border-r-4 border-primary' : 'text-on-surface-variant hover:bg-surface-container-low font-semibold' }}">
                <span class="material-symbols-outlined {{ request()->routeIs('admin.settings.*') ? 'text-primary' : 'text-on-surface-variant' }}">settings</span>
                Pengaturan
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

    <!-- Main Content Area -->
    <main class="app-main md:ml-64 flex-1 flex flex-col min-h-screen">
        <!-- TopAppBar -->
        <header class="app-topbar sticky top-0 z-30 flex justify-between items-center px-6 py-2 w-full bg-surface border-b border-outline-variant">
            <div class="flex min-w-0 items-center gap-3 md:gap-4">
                <button id="mobileMenuBtn" type="button" class="block shrink-0 md:hidden p-2 text-on-surface hover:bg-surface-container-low rounded-lg transition-colors" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="app-topbar-title font-bold text-on-surface md:text-xl"><span class="md:hidden">E-Raport MIMPA</span><span class="hidden md:inline">E-Raport Tahfidz MIM Al-Akbar Pandeyan</span></h2>
            </div>
            <div class="flex shrink-0 items-center gap-1 sm:gap-4">
                    <button class="hidden cursor-pointer active:opacity-80 hover:bg-surface-container-low p-2 rounded-full transition-colors sm:block">
                        <span class="material-symbols-outlined text-primary">notifications</span>
                    </button>
                    <div class="flex items-center gap-2 cursor-pointer hover:bg-surface-container-low p-1 rounded-lg transition-colors">
                        <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <span class="hidden text-sm text-on-surface font-semibold sm:inline">{{ auth()->user()->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                        @csrf
                        <button type="submit" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-error hover:bg-error-container" aria-label="Logout" title="Logout">
                            <span class="material-symbols-outlined">logout</span>
                        </button>
                    </form>
            </div>
        </header>

        <!-- Dynamic Content -->
        @yield('content')

        <!-- Footer -->
        <footer class="bg-white border-t border-outline-variant p-4 text-center mt-auto w-full">
            <p class="text-sm font-semibold text-on-surface-variant">E-Raport Tahfidz &copy; {{ date('Y') }} MIM Al-Akbar Pandeyan.</p>
        </footer>
    </main>

    @stack('scripts')
    @include('partials.responsive-drawer-script')
</body>
</html>
