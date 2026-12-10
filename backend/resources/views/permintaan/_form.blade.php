<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="modern-form">
    @csrf
    @isset($permintaan)
        @method('PUT')
    @endisset

    <div class="mb-3">
        <label class="form-label" for="judul">Judul <span class="field-required" aria-hidden="true">*</span></label>
        <input class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" maxlength="255"
            value="{{ old('judul', $permintaan->judul ?? '') }}" required
            placeholder="Mis. Pengembangan aplikasi layanan pengaduan" aria-describedby="judul-hint">
        <div class="form-text" id="judul-hint">Tulis kebutuhan secara singkat. Maksimal 255 karakter.</div>
        <div class="invalid-feedback">Judul wajib diisi (maksimal 255 karakter).</div>
        @error('judul')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-grid-2">
        <div class="mb-3">
            <label class="form-label" for="jenis">Jenis permintaan <span class="field-required" aria-hidden="true">*</span></label>
            <select class="form-select @error('jenis') is-invalid @enderror" id="jenis" name="jenis" required
                aria-describedby="jenis-hint">
                <option value="">Pilih jenis</option>
                @foreach ($jenisPermintaan as $jenis)
                    <option value="{{ $jenis->value }}"
                        @selected(old('jenis', $permintaan->jenis->value ?? '') === $jenis->value)>
                        {{ str_replace('_', ' ', ucfirst($jenis->value)) }}
                    </option>
                @endforeach
            </select>
            <div class="form-text" id="jenis-hint">Aplikasi baru, pengembangan fitur, atau perbaikan bug.</div>
            <div class="invalid-feedback">Pilih jenis permintaan yang valid.</div>
            @error('jenis')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="target_tanggal">Target tanggal <span class="field-optional">(opsional)</span></label>
            <input class="form-control @error('target_tanggal') is-invalid @enderror" id="target_tanggal"
                name="target_tanggal" type="date" min="{{ now()->toDateString() }}"
                value="{{ old('target_tanggal', isset($permintaan) ? $permintaan->target_tanggal?->toDateString() : '') }}"
                aria-describedby="target-tanggal-hint">
            <div class="form-text" id="target-tanggal-hint">Kosongkan jika tidak ada target. Tanggal tidak boleh di masa lalu.</div>
            <div class="invalid-feedback">Tanggal harus valid dan tidak boleh di masa lalu.</div>
            @error('target_tanggal')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="deskripsi">Deskripsi <span class="field-required" aria-hidden="true">*</span></label>
        <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi"
            rows="5" required placeholder="Jelaskan kebutuhan, latar belakang, dan hasil yang diharapkan."
            aria-describedby="deskripsi-hint">{{ old('deskripsi', $permintaan->deskripsi ?? '') }}</textarea>
        <div class="form-text" id="deskripsi-hint">Jelaskan latar belakang, ruang lingkup, pengguna, dan hasil yang diharapkan agar pemeriksaan lebih tepat.</div>
        <div class="invalid-feedback">Deskripsi wajib diisi.</div>
        @error('deskripsi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="lampiran">Lampiran <span class="field-optional">(opsional)</span></label>
        <input class="form-control @error('lampiran') is-invalid @enderror" id="lampiran" name="lampiran" type="file"
            accept=".pdf,.jpg,.jpeg,.png" data-file-validation aria-describedby="lampiran-hint">
        <div class="form-text" id="lampiran-hint">
            PDF, JPG, atau PNG; maksimal 2 MB.
            @isset($permintaan)Lampiran baru ditambahkan tanpa menghapus lampiran sebelumnya.@endisset
        </div>
        <div class="invalid-feedback">Pilih PDF/JPG/PNG berukuran maksimal 2 MB.</div>
        @error('lampiran')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i><span>{{ $submitLabel }}</span></button>
        <a class="btn btn-outline-secondary" href="{{ route('permintaan.index') }}">Batal</a>
    </div>
</form>
