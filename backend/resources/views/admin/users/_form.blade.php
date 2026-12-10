<form method="POST" action="{{ $action }}" data-client-validation data-user-form class="modern-form">
    @csrf
    @isset($user)
        @method('PUT')
    @endisset

    <div class="form-grid-2">
        <div class="mb-3">
            <label class="form-label" for="nama">Nama <span class="field-required" aria-hidden="true">*</span></label>
            <input class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama"
                value="{{ old('nama', $user->nama ?? '') }}" maxlength="255" required
                placeholder="Nama lengkap" aria-describedby="nama-hint">
            <div class="form-text" id="nama-hint">Nama lengkap yang ditampilkan di sistem. Maksimal 255 karakter.</div>
            <div class="invalid-feedback">Nama wajib diisi.</div>
            @error('nama')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="username">Username <span class="field-required" aria-hidden="true">*</span></label>
            <input class="form-control @error('username') is-invalid @enderror" id="username" name="username"
                value="{{ old('username', $user->username ?? '') }}" maxlength="255" required
                placeholder="nama.pengguna" aria-describedby="username-hint">
            <div class="form-text" id="username-hint">Digunakan untuk masuk; harus unik. Maksimal 255 karakter.</div>
            <div class="invalid-feedback">Username wajib diisi.</div>
            @error('username')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="email">Email <span class="field-required" aria-hidden="true">*</span></label>
        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
            value="{{ old('email', $user->email ?? '') }}" maxlength="255" required
            placeholder="nama@example.go.id" aria-describedby="email-hint">
        <div class="form-text" id="email-hint">Email aktif dan unik. Maksimal 255 karakter.</div>
        <div class="invalid-feedback">Masukkan email yang valid.</div>
        @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-grid-2">
        <div class="mb-3">
            <label class="form-label" for="peran">Peran <span class="field-required" aria-hidden="true">*</span></label>
            <select class="form-select @error('peran') is-invalid @enderror" id="peran" name="peran" required
                aria-describedby="peran-hint">
                <option value="">Pilih peran</option>
                @foreach ($peran as $pilihan)
                    <option value="{{ $pilihan->value }}"
                        @selected(old('peran', $user->peran->value ?? '') === $pilihan->value)>
                        {{ ucfirst($pilihan->value) }}
                    </option>
                @endforeach
            </select>
            <div class="form-text" id="peran-hint">Admin, developer, atau operator. Operator perlu perangkat daerah.</div>
            <div class="invalid-feedback">Pilih peran yang valid.</div>
            @error('peran')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="perangkat_daerah_id">
                Perangkat Daerah
                <span class="field-required perangkat-required-marker" aria-hidden="true" hidden>*</span>
            </label>
            <select class="form-select @error('perangkat_daerah_id') is-invalid @enderror"
                id="perangkat_daerah_id" name="perangkat_daerah_id" data-device-select
                aria-describedby="perangkat-daerah-hint">
                <option value="">Tidak ditentukan</option>
                @foreach ($perangkatDaerah as $perangkat)
                    <option value="{{ $perangkat->id }}"
                        @selected((string) old('perangkat_daerah_id', $user->perangkat_daerah_id ?? '') === (string) $perangkat->id)>
                        {{ $perangkat->nama }}
                    </option>
                @endforeach
            </select>
            <div class="form-text" id="perangkat-daerah-hint">Wajib untuk operator; boleh kosong untuk admin/developer.</div>
            <div class="invalid-feedback">Pilih perangkat daerah untuk operator.</div>
            @error('perangkat_daerah_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">
            Password
            @if (isset($user))
                <span class="field-optional">(kosongkan jika tidak diubah)</span>
            @else
                <span class="field-required" aria-hidden="true">*</span>
            @endif
        </label>
        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
            type="password" minlength="8" @empty($user) required @endempty autocomplete="new-password"
            aria-describedby="password-hint">
        <div class="form-text" id="password-hint">
            Minimal 8 karakter.
            @isset($user)Kosongkan jika password lama tidak diubah.@else Gunakan kombinasi yang kuat dan mudah diingat pemilik akun.@endisset
        </div>
        <div class="invalid-feedback">Password minimal 8 karakter.</div>
        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i><span>{{ $submitLabel }}</span></button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Batal</a>
    </div>
</form>
