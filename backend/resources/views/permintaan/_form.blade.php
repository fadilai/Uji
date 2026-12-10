<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="modern-form">
    @csrf
    @isset($permintaan)
        @method('PUT')
    @endisset

    <div class="mb-3">
        <label class="form-label" for="judul">Judul</label>
        <input class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" maxlength="255"
            value="{{ old('judul', $permintaan->judul ?? '') }}" required
            placeholder="Mis. Pengembangan aplikasi layanan pengaduan">
        <div class="invalid-feedback">Judul wajib diisi (maksimal 255 karakter).</div>
        @error('judul')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-grid-2">
        <div class="mb-3">
            <label class="form-label" for="jenis">Jenis permintaan</label>
            <select class="form-select @error('jenis') is-invalid @enderror" id="jenis" name="jenis" required>
                <option value="">Pilih jenis</option>
                @foreach ($jenisPermintaan as $jenis)
                    <option value="{{ $jenis->value }}"
                        @selected(old('jenis', $permintaan->jenis->value ?? '') === $jenis->value)>
                        {{ str_replace('_', ' ', ucfirst($jenis->value)) }}
                    </option>
                @endforeach
            </select>
            <div class="invalid-feedback">Pilih jenis permintaan yang valid.</div>
            @error('jenis')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="target_tanggal">Target tanggal (opsional)</label>
            <input class="form-control @error('target_tanggal') is-invalid @enderror" id="target_tanggal"
                name="target_tanggal" type="date" min="{{ now()->toDateString() }}"
                value="{{ old('target_tanggal', isset($permintaan) ? $permintaan->target_tanggal?->toDateString() : '') }}">
            <div class="invalid-feedback">Tanggal harus valid dan tidak boleh di masa lalu.</div>
            @error('target_tanggal')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="deskripsi">Deskripsi</label>
        <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi"
            rows="5" required placeholder="Jelaskan kebutuhan, latar belakang, dan hasil yang diharapkan.">{{ old('deskripsi', $permintaan->deskripsi ?? '') }}</textarea>
        <div class="invalid-feedback">Deskripsi wajib diisi.</div>
        @error('deskripsi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="lampiran">Lampiran (PDF/JPG/PNG, maks. 2 MB)</label>
        <input class="form-control @error('lampiran') is-invalid @enderror" id="lampiran" name="lampiran" type="file"
            accept=".pdf,.jpg,.jpeg,.png" data-file-validation>
        <div class="invalid-feedback">Pilih PDF/JPG/PNG berukuran maksimal 2 MB.</div>
        @error('lampiran')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i><span>{{ $submitLabel }}</span></button>
        <a class="btn btn-outline-secondary" href="{{ route('permintaan.index') }}">Batal</a>
    </div>
</form>
