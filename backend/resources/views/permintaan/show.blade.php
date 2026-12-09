@extends('layouts.app')

@section('title', $permintaan->nomor)

@section('content')
    <a href="{{ route('permintaan.index') }}" class="btn btn-link px-0">&larr; Kembali ke daftar</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h1 class="h3">{{ $permintaan->judul }}</h1>
            <p class="text-secondary">{{ $permintaan->nomor }} · {{ $permintaan->status->value }}</p>
        </div>
        @can('update', $permintaan)
            <a class="btn btn-outline-primary" href="{{ route('permintaan.edit', $permintaan) }}">Ubah</a>
        @endcan
    </div>

    <dl class="row">
        <dt class="col-sm-3">Perangkat Daerah</dt>
        <dd class="col-sm-9">{{ $permintaan->perangkatDaerah->nama }}</dd>
        <dt class="col-sm-3">Pemohon</dt>
        <dd class="col-sm-9">{{ $permintaan->pemohon->nama }}</dd>
        <dt class="col-sm-3">Jenis</dt>
        <dd class="col-sm-9">{{ str_replace('_', ' ', $permintaan->jenis->value) }}</dd>
        <dt class="col-sm-3">Prioritas</dt>
        <dd class="col-sm-9">{{ $permintaan->prioritas?->value ?? 'Belum ditentukan' }}</dd>
        <dt class="col-sm-3">Developer</dt>
        <dd class="col-sm-9">{{ $permintaan->developer?->nama ?? 'Belum ditugaskan' }}</dd>
        <dt class="col-sm-3">Target tanggal</dt>
        <dd class="col-sm-9">{{ $permintaan->target_tanggal?->format('d-m-Y') ?? 'Tidak ditentukan' }}</dd>
        <dt class="col-sm-3">Deskripsi</dt>
        <dd class="col-sm-9">{{ $permintaan->deskripsi }}</dd>
        @if ($permintaan->alasan_penolakan)
            <dt class="col-sm-3">Alasan penolakan</dt>
            <dd class="col-sm-9">{{ $permintaan->alasan_penolakan }}</dd>
        @endif
    </dl>

    @can('delete', $permintaan)
        <form method="POST" action="{{ route('permintaan.destroy', $permintaan) }}" class="mb-4">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit"
                onclick="return confirm('Hapus permintaan ini? Riwayat status tetap disimpan.')">
                Hapus permintaan
            </button>
        </form>
    @endcan

    <section class="mb-4">
        <h2 class="h5">Aksi status</h2>
        @if ($permintaan->status->value === 'diajukan' && auth()->user()->peran->value === 'admin')
            <form method="POST" action="{{ route('permintaan.verify', $permintaan) }}" class="mb-3">
                @csrf
                @method('PATCH')
                <label class="form-label" for="catatan-verifikasi">Catatan verifikasi (opsional)</label>
                <textarea class="form-control mb-2" id="catatan-verifikasi" name="catatan" rows="2"></textarea>
                <button class="btn btn-primary" type="submit">Verifikasi</button>
            </form>
            <form method="POST" action="{{ route('permintaan.reject', $permintaan) }}" class="mb-3">
                @csrf
                @method('PATCH')
                <label class="form-label" for="alasan-penolakan">Alasan penolakan</label>
                <textarea class="form-control mb-2" id="alasan-penolakan" name="alasan_penolakan"
                    rows="2" required></textarea>
                <button class="btn btn-outline-danger" type="submit">Tolak</button>
            </form>
        @elseif ($permintaan->status->value === 'diverifikasi' && auth()->user()->peran->value === 'admin')
            <form method="POST" action="{{ route('permintaan.approve', $permintaan) }}" class="row g-2 mb-3">
                @csrf
                @method('PATCH')
                <div class="col-md-4">
                    <label class="form-label" for="prioritas">Prioritas</label>
                    <select class="form-select" id="prioritas" name="prioritas" required>
                        <option value="">Pilih prioritas</option>
                        @foreach ($prioritas as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ ucfirst($pilihan->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="developer_id">Developer</label>
                    <select class="form-select" id="developer_id" name="developer_id" required>
                        <option value="">Pilih developer</option>
                        @foreach ($developers as $developer)
                            <option value="{{ $developer->id }}">{{ $developer->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="catatan-setuju">Catatan (opsional)</label>
                    <textarea class="form-control" id="catatan-setuju" name="catatan" rows="2"></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Setujui dan tugaskan</button>
                </div>
            </form>
        @elseif ($permintaan->status->value === 'disetujui' && auth()->user()->peran->value === 'developer')
            @can('startWork', $permintaan)
                <form method="POST" action="{{ route('permintaan.start-work', $permintaan) }}" class="mb-3">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-primary" type="submit">Mulai kerjakan</button>
                </form>
            @endcan
        @elseif ($permintaan->status->value === 'dikerjakan' && auth()->user()->peran->value === 'developer')
            @can('addProgress', $permintaan)
                <form method="POST" action="{{ route('permintaan.progress', $permintaan) }}" class="mb-3">
                    @csrf
                    <label class="form-label" for="catatan-progres">Catatan progres</label>
                    <textarea class="form-control mb-2" id="catatan-progres" name="catatan" rows="2" required></textarea>
                    <button class="btn btn-outline-primary" type="submit">Tambah catatan</button>
                </form>
            @endcan
            @can('complete', $permintaan)
                <form method="POST" action="{{ route('permintaan.complete', $permintaan) }}" class="mb-3">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="catatan-selesai">Catatan penyelesaian</label>
                    <textarea class="form-control mb-2" id="catatan-selesai" name="catatan" rows="2" required></textarea>
                    <button class="btn btn-success" type="submit">Selesaikan</button>
                </form>
            @endcan
        @endif
    </section>

    <section class="mb-4">
        <h2 class="h5">Lampiran</h2>
        @forelse ($permintaan->lampiran as $lampiran)
            <p>
                <a href="{{ route('lampiran.download', $lampiran) }}">{{ $lampiran->nama_file }}</a>
                ({{ number_format($lampiran->ukuran / 1024, 1) }} KB)
            </p>
        @empty
            <p class="text-secondary">Tidak ada lampiran.</p>
        @endforelse
    </section>

    <section>
        <h2 class="h5">Riwayat dan catatan</h2>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr><th>Waktu</th><th>Status</th><th>Pelaku</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                    @foreach ($permintaan->riwayatStatus->sortBy('waktu') as $riwayat)
                        <tr>
                            <td>{{ $riwayat->waktu->format('d-m-Y H:i') }}</td>
                            <td>{{ $riwayat->status_dari?->value ?? 'baru' }} → {{ $riwayat->status_ke->value }}</td>
                            <td>{{ $riwayat->user->nama }}</td>
                            <td>{{ $riwayat->catatan ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
