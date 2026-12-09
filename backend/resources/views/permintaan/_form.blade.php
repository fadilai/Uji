<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @isset($permintaan)
        @method('PUT')
    @endisset

    <div class="mb-3">
        <label class="form-label" for="judul">Judul</label>
        <input class="form-control" id="judul" name="judul" maxlength="255"
            value="{{ old('judul', $permintaan->judul ?? '') }}" required>
    </div>

    <div class="mb-3">
        <label class="form-label" for="jenis">Jenis permintaan</label>
        <select class="form-select" id="jenis" name="jenis" required>
            <option value="">Pilih jenis</option>
            @foreach ($jenisPermintaan as $jenis)
                <option value="{{ $jenis->value }}"
                    @selected(old('jenis', $permintaan->jenis->value ?? '') === $jenis->value)>
                    {{ str_replace('_', ' ', ucfirst($jenis->value)) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label" for="deskripsi">Deskripsi</label>
        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required>{{ old('deskripsi', $permintaan->deskripsi ?? '') }}</textarea>
    </div>

    <div class="mb-3">
        <label class="form-label" for="target_tanggal">Target tanggal (opsional)</label>
        <input class="form-control" id="target_tanggal" name="target_tanggal" type="date"
            min="{{ now()->toDateString() }}"
            value="{{ old('target_tanggal', isset($permintaan) ? $permintaan->target_tanggal?->toDateString() : '') }}">
    </div>

    <div class="mb-3">
        <label class="form-label" for="lampiran">Lampiran (PDF/JPG/PNG, maks. 2 MB)</label>
        <input class="form-control" id="lampiran" name="lampiran" type="file"
            accept=".pdf,.jpg,.jpeg,.png">
    </div>

    <button class="btn btn-primary" type="submit">{{ $submitLabel }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('permintaan.index') }}">Batal</a>
</form>
