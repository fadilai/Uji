<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Permintaan Pengembangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/meteoric.css') }}" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-shell">
        <aside class="login-aside d-none d-md-flex">
            <div>
                <a class="app-brand" href="{{ route('login') }}">
                    <span class="app-brand-mark">P</span>
                    <span>
                        Permintaan Aplikasi
                        <span class="app-brand-text"><small>Diskominfo</small></span>
                    </span>
                </a>
                <h2>Sistem Permintaan Pengembangan Aplikasi</h2>
                <p>Kelola pengajuan, pemantauan, penugasan, dan penyelesaian permintaan pengembangan aplikasi perangkat daerah dalam satu tempat.</p>
            </div>
            <ul class="login-feature-list">
                <li><i class="bi bi-kanban"></i><span>Alur status permintaan yang transparan</span></li>
                <li><i class="bi bi-shield-check"></i><span>Akses berbasis peran dan perangkat daerah</span></li>
                <li><i class="bi bi-paperclip"></i><span>Lampiran privat dan riwayat aktivitas</span></li>
                <li><i class="bi bi-clock-history"></i><span>Pemantauan progres hingga penyelesaian</span></li>
            </ul>
        </aside>

        <div class="login-panel">
            <div class="app-brand d-md-none">
                <span class="app-brand-mark">M</span>
                <span>
                    Meteoric
                    <span class="app-brand-text"><small>CMS · Diskominfo</small></span>
                </span>
            </div>

            <h1>Masuk</h1>
            <p class="page-subtitle">Sistem Permintaan Pengembangan Aplikasi</p>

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

            <form method="POST" action="{{ route('login.store') }}" data-client-validation class="modern-form">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="username">Username <span class="field-required" aria-hidden="true">*</span></label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-transparent"><i class="bi bi-person"></i></span>
                        <input class="form-control @error('username') is-invalid @enderror" id="username"
                            name="username" value="{{ old('username') }}" autocomplete="username"
                            required autofocus aria-describedby="username-hint">
                        <div class="invalid-feedback">Username wajib diisi.</div>
                    </div>
                    <div class="form-text" id="username-hint">Masukkan username akun yang diberikan admin.</div>
                    @error('username')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password <span class="field-required" aria-hidden="true">*</span></label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-transparent"><i class="bi bi-lock"></i></span>
                        <input class="form-control @error('password') is-invalid @enderror" id="password"
                            name="password" type="password" autocomplete="current-password" required
                            aria-describedby="password-hint">
                        <div class="invalid-feedback">Password wajib diisi.</div>
                    </div>
                    <div class="form-text" id="password-hint">Masukkan password akun Anda. Perhatikan huruf besar/kecil.</div>
                    @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary w-100 mt-2" type="submit">
                    <i class="bi bi-box-arrow-in-right"></i><span>Masuk</span>
                </button>
            </form>
        </div>
    </main>
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
