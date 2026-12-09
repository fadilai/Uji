<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Permintaan Pengembangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="card shadow-sm w-100" style="max-width: 420px">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Masuk</h1>
                <p class="text-secondary">Sistem Permintaan Pengembangan Aplikasi</p>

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

                <form method="POST" action="{{ route('login.store') }}" data-client-validation>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control @error('username') is-invalid @enderror" id="username"
                            name="username" value="{{ old('username') }}" autocomplete="username"
                            required autofocus>
                        <div class="invalid-feedback">Username wajib diisi.</div>
                        @error('username')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password"
                            name="password" type="password" autocomplete="current-password" required>
                        <div class="invalid-feedback">Password wajib diisi.</div>
                        @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Masuk</button>
                </form>
            </div>
        </div>
    </main>
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
