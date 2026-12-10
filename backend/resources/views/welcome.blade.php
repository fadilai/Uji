<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Permintaan Pengembangan') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <link href="{{ asset('css/meteoric.css') }}" rel="stylesheet">
    </head>
    <body class="welcome-page">
        <section class="welcome-hero">
            <div class="d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
                <a class="app-brand p-0 text-dark" href="{{ url('/') }}">
                    <span class="app-brand-mark">P</span>
                    <span>
                        Permintaan Pengembangan
                        <span class="app-brand-text"><small>Diskominfo</small></span>
                    </span>
                </a>
                @if (Route::has('login'))
                    <div class="d-flex gap-2">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn btn-primary">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary">
                                <i class="bi bi-box-arrow-in-right"></i><span>Masuk</span>
                            </a>
                        @endauth
                    </div>
                @endif
            </div>

            <p class="page-eyebrow">Sistem permintaan pengembangan</p>
            <h1>Kelola permintaan pengembangan aplikasi perangkat daerah dengan lebih tertib.</h1>
            <p>
                Ajukan kebutuhan, verifikasi prioritas, tugaskan developer, pantau progres, dan simpan riwayat hingga penyelesaian dalam satu alur kerja yang modern.
            </p>

            <div class="welcome-actions">
                @if (Route::has('login'))
                    <a class="btn btn-primary btn-lg" href="{{ route('login') }}">Mulai masuk</a>
                @endif
            </div>

            <div class="welcome-grid">
                <div class="welcome-card">
                    <i class="bi bi-kanban"></i>
                    <h3>Alur status transparan</h3>
                    <p>Diajukan, diverifikasi, disetujui, dikerjakan, selesai, atau ditolak dengan jejak waktu.</p>
                </div>
                <div class="welcome-card">
                    <i class="bi bi-people"></i>
                    <h3>Peran dan akses aman</h3>
                    <p>Admin, developer, dan operator bekerja sesuai kewenangan dan perangkat daerah.</p>
                </div>
                <div class="welcome-card">
                    <i class="bi bi-paperclip"></i>
                    <h3>Lampiran privat</h3>
                    <p>Dokumen PDF/JPG/PNG disajikan melalui unduhan berpolicy, bukan akses publik.</p>
                </div>
                <div class="welcome-card">
                    <i class="bi bi-graph-up"></i>
                    <h3>Ringkasan real-time</h3>
                    <p>Pantau jumlah permintaan per status, prioritas, dan perangkat daerah.</p>
                </div>
            </div>
        </section>
    </body>
</html>
