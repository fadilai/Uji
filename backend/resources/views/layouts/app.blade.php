<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Permintaan Pengembangan') - Diskominfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    @stack('styles')
    <style>
        html, body { max-width: 100%; }
        .dataTables_wrapper, .table-responsive { max-width: 100%; }
        .dataTables_filter input { max-width: 100%; width: min(14rem, 55vw); }
        .dataTables_wrapper .row { margin-right: 0; margin-left: 0; }
        td, th { overflow-wrap: anywhere; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand text-wrap" href="{{ route('permintaan.index') }}">Permintaan Aplikasi</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuUtama">
                <ul class="navbar-nav me-auto">
                    @if (auth()->user()->peran->value === 'admin')
                        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard.admin') }}">Beranda Admin</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('permintaan.index') }}">Semua Permintaan</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.index') }}">Pengguna</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.perangkat-daerah.index') }}">Perangkat Daerah</a></li>
                    @elseif (auth()->user()->peran->value === 'developer')
                        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard.developer') }}">Beranda Developer</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('permintaan.index') }}">Tugas Saya</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard.operator') }}">Beranda Operator</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('permintaan.index') }}">Permintaan Saya</a></li>
                    @endif
                </ul>
                <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-2 text-white">
                    <span>{{ auth()->user()->nama }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light btn-sm" type="submit">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4">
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
