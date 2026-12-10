<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Permintaan Pengembangan') - Diskominfo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/meteoric.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="app-body">
    @php
        $user = auth()->user();
        $peran = $user->peran->value;
        $namaUser = $user->nama;
        $inisial = strtoupper(substr(trim($namaUser), 0, 1));
    @endphp

    <div class="app-shell">
        <aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebarMenu"
            aria-labelledby="sidebarMenuLabel">
            <div class="offcanvas-header d-lg-none px-3 py-3 justify-content-end">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                    aria-label="Tutup menu"></button>
            </div>

            <div class="offcanvas-body app-sidebar-inner">
                <a class="app-brand" id="sidebarMenuLabel" href="{{ route('permintaan.index') }}">
                    <span class="app-brand-mark">P</span>
                    <span>
                        Permintaan Aplikasi
                        <span class="app-brand-text"><small>Diskominfo</small></span>
                    </span>
                </a>

                <nav class="app-nav" aria-label="Menu utama">
                    @if ($peran === 'admin')
                        <div class="app-nav-section">Administrasi</div>
                        <a class="app-nav-link @if (request()->routeIs('dashboard.admin')) active @endif"
                            href="{{ route('dashboard.admin') }}">
                            <i class="bi bi-speedometer2"></i><span>Beranda Admin</span>
                        </a>
                        <a class="app-nav-link @if (request()->routeIs('permintaan.*')) active @endif"
                            href="{{ route('permintaan.index') }}">
                            <i class="bi bi-collection"></i><span>Semua Permintaan</span>
                        </a>
                        <a class="app-nav-link @if (request()->routeIs('admin.users.*')) active @endif"
                            href="{{ route('admin.users.index') }}">
                            <i class="bi bi-people"></i><span>Pengguna</span>
                        </a>
                        <a class="app-nav-link @if (request()->routeIs('admin.perangkat-daerah.*')) active @endif"
                            href="{{ route('admin.perangkat-daerah.index') }}">
                            <i class="bi bi-building"></i><span>Perangkat Daerah</span>
                        </a>
                    @elseif ($peran === 'developer')
                        <div class="app-nav-section">Ruang Kerja</div>
                        <a class="app-nav-link @if (request()->routeIs('dashboard.developer')) active @endif"
                            href="{{ route('dashboard.developer') }}">
                            <i class="bi bi-speedometer2"></i><span>Beranda Developer</span>
                        </a>
                        <a class="app-nav-link @if (request()->routeIs('permintaan.*')) active @endif"
                            href="{{ route('permintaan.index') }}">
                            <i class="bi bi-kanban"></i><span>Tugas Saya</span>
                        </a>
                    @else
                        <div class="app-nav-section">Ruang Kerja</div>
                        <a class="app-nav-link @if (request()->routeIs('dashboard.operator')) active @endif"
                            href="{{ route('dashboard.operator') }}">
                            <i class="bi bi-speedometer2"></i><span>Beranda Operator</span>
                        </a>
                        <a class="app-nav-link @if (request()->routeIs('permintaan.*')) active @endif"
                            href="{{ route('permintaan.index') }}">
                            <i class="bi bi-inbox"></i><span>Permintaan Saya</span>
                        </a>
                    @endif
                </nav>

                <div class="app-sidebar-footer">
                    <div class="app-user-chip">
                        <span class="app-avatar">{{ $inisial }}</span>
                        <div class="app-user-meta">
                            <strong>{{ $namaUser }}</strong>
                            <span>{{ $peran }}</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary w-100" type="submit">
                            <i class="bi bi-box-arrow-right"></i><span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <button class="app-topbar-toggle" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="Buka menu navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <div class="app-topbar-titles">
                    <p class="app-topbar-title">@yield('title', 'Permintaan Pengembangan')</p>
                    <p class="app-topbar-subtitle d-none d-sm-block">Sistem Permintaan Pengembangan Aplikasi Perangkat Daerah</p>
                </div>
                <div class="app-topbar-actions">
                    <span class="app-user-name">{{ $namaUser }}</span>
                    <span class="app-avatar">{{ $inisial }}</span>
                </div>
            </header>

            <main class="app-content">
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
