<form method="POST" action="{{ $action }}" data-client-validation class="modern-form">
    @csrf
    @isset($perangkatDaerah)
        @method('PUT')
    @endisset

    <div class="mb-3">
        <label class="form-label" for="nama">Nama perangkat daerah <span class="field-required" aria-hidden="true">*</span></label>
        <input class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama"
            value="{{ old('nama', $perangkatDaerah->nama ?? '') }}" maxlength="255" required
            placeholder="Dinas Komunikasi dan Informatika" aria-describedby="nama-perangkat-hint">
        <div class="form-text" id="nama-perangkat-hint">Nama resmi perangkat daerah. Harus unik; maksimal 255 karakter.</div>
        <div class="invalid-feedback">Nama wajib diisi.</div>
        @error('nama')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-grid-2">
        <div class="mb-3">
            <label class="form-label" for="kode">Kode <span class="field-required" aria-hidden="true">*</span></label>
            <input class="form-control @error('kode') is-invalid @enderror" id="kode" name="kode"
                value="{{ old('kode', $perangkatDaerah->kode ?? '') }}" maxlength="30" required
                placeholder="DKI-001" aria-describedby="kode-hint">
            <div class="form-text" id="kode-hint">Kode singkat unik. Maksimal 30 karakter.</div>
            <div class="invalid-feedback">Kode wajib diisi.</div>
            @error('kode')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="jenis">Jenis <span class="field-required" aria-hidden="true">*</span></label>
            <select class="form-select @error('jenis') is-invalid @enderror" id="jenis" name="jenis" required
                aria-describedby="jenis-perangkat-hint">
                <option value="">Pilih jenis</option>
                @foreach (['dinas', 'badan', 'kecamatan'] as $jenis)
                    <option value="{{ $jenis }}"
                        @selected(old('jenis', $perangkatDaerah->jenis ?? '') === $jenis)>
                        {{ ucfirst($jenis) }}
                    </option>
                @endforeach
            </select>
            <div class="form-text" id="jenis-perangkat-hint">Dinas, badan, atau kecamatan.</div>
            <div class="invalid-feedback">Pilih jenis perangkat daerah.</div>
            @error('jenis')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i><span>{{ $submitLabel }}</span></button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.perangkat-daerah.index') }}">Batal</a>
    </div>
</form>
