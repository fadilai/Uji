@extends('layouts.app')

@section('title', $permintaan->nomor)

@section('content')
    <a href="{{ route('permintaan.index') }}" class="btn btn-link px-0">&larr; Kembali ke daftar</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h1 class="h3">{{ $permintaan->judul }}</h1>
            <p class="text-secondary mb-0">{{ $permintaan->nomor }}</p>
            @php
                $warnaStatus = match ($permintaan->status->value) {
                    'diajukan' => 'primary',
                    'diverifikasi' => 'info',
                    'ditolak' => 'danger',
                    'disetujui' => 'success',
                    'dikerjakan' => 'warning',
                    'selesai' => 'secondary',
                };
            @endphp
            <span class="badge text-bg-{{ $warnaStatus }}" id="status-permintaan">
                {{ ucfirst($permintaan->status->value) }}
            </span>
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

    <div class="alert d-none" id="aksi-ajax-message" role="status" aria-live="polite"></div>
    <section class="mb-4" id="status-actions">
        <h2 class="h5">Aksi status</h2>
        @if ($permintaan->status->value === 'diajukan' && auth()->user()->peran->value === 'admin')
            <form method="POST" action="{{ route('permintaan.verify', $permintaan) }}"
                class="mb-3" data-ajax-form>
                @csrf
                @method('PATCH')
                <label class="form-label" for="catatan-verifikasi">Catatan verifikasi (opsional)</label>
                <textarea class="form-control mb-2" id="catatan-verifikasi" name="catatan" rows="2"></textarea>
                <button class="btn btn-primary" type="submit">Verifikasi</button>
            </form>
            <form method="POST" action="{{ route('permintaan.reject', $permintaan) }}"
                class="mb-3" data-ajax-form data-client-validation>
                @csrf
                @method('PATCH')
                <label class="form-label" for="alasan-penolakan">Alasan penolakan</label>
                <textarea class="form-control mb-2" id="alasan-penolakan" name="alasan_penolakan"
                    rows="2" required></textarea>
                <div class="invalid-feedback mb-2">Alasan penolakan wajib diisi.</div>
                <button class="btn btn-outline-danger" type="submit">Tolak</button>
            </form>
        @elseif ($permintaan->status->value === 'diverifikasi' && auth()->user()->peran->value === 'admin')
            <form method="POST" action="{{ route('permintaan.approve', $permintaan) }}"
                class="row g-2 mb-3" data-ajax-form data-client-validation>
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
                    <div class="invalid-feedback">Pilih prioritas.</div>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="developer_id">Developer</label>
                    <select class="form-select" id="developer_id" name="developer_id" required>
                        <option value="">Pilih developer</option>
                        @foreach ($developers as $developer)
                            <option value="{{ $developer->id }}">{{ $developer->nama }}</option>
                        @endforeach
                    </select>
                    <div class="invalid-feedback">Pilih developer.</div>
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
                <form method="POST" action="{{ route('permintaan.start-work', $permintaan) }}"
                    class="mb-3" data-ajax-form>
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-primary" type="submit">Mulai kerjakan</button>
                </form>
            @endcan
        @elseif ($permintaan->status->value === 'dikerjakan' && auth()->user()->peran->value === 'developer')
            @can('addProgress', $permintaan)
                <form method="POST" action="{{ route('permintaan.progress', $permintaan) }}"
                    class="mb-3" data-ajax-form data-client-validation>
                    @csrf
                    <label class="form-label" for="catatan-progres">Catatan progres</label>
                    <textarea class="form-control mb-2" id="catatan-progres" name="catatan" rows="2" required></textarea>
                    <div class="invalid-feedback mb-2">Catatan progres wajib diisi.</div>
                    <button class="btn btn-outline-primary" type="submit">Tambah catatan</button>
                </form>
            @endcan
            @can('complete', $permintaan)
                <form method="POST" action="{{ route('permintaan.complete', $permintaan) }}"
                    class="mb-3" data-ajax-form data-client-validation>
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="catatan-selesai">Catatan penyelesaian</label>
                    <textarea class="form-control mb-2" id="catatan-selesai" name="catatan" rows="2" required></textarea>
                    <div class="invalid-feedback mb-2">Catatan penyelesaian wajib diisi.</div>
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
                <tbody id="riwayat-timeline">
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

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const statusColors = {
                diajukan: 'primary',
                diverifikasi: 'info',
                ditolak: 'danger',
                disetujui: 'success',
                dikerjakan: 'warning',
                selesai: 'secondary',
            };
            const message = document.querySelector('#aksi-ajax-message');

            document.querySelectorAll('[data-ajax-form]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (!form.checkValidity()) {
                        form.classList.add('was-validated');
                        return;
                    }

                    const button = form.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;
                    message.className = 'alert alert-info';
                    message.textContent = 'Menyimpan perubahan...';

                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        if (!csrfToken) {
                            throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
                        }

                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            credentials: 'same-origin',
                            body: new FormData(form),
                        });
                        const result = await response.json();

                        if (!response.ok) {
                            const firstError = Object.values(result.errors || {}).flat()[0];
                            throw new Error(response.status === 403
                                ? 'Anda tidak memiliki izin untuk aksi ini.'
                                : firstError || result.message || `Permintaan gagal (${response.status}).`);
                        }

                        message.className = 'alert alert-success';
                        message.textContent = result.message;

                        const status = document.querySelector('#status-permintaan');
                        status.textContent = result.data.status_label;
                        status.className = `badge text-bg-${statusColors[result.data.status] || 'secondary'}`;

                        const row = result.data.riwayat;
                        const tableBody = document.querySelector('#riwayat-timeline');
                        if (tableBody) {
                            const emptyRow = tableBody.querySelector('[data-empty-row]');
                            if (emptyRow) emptyRow.remove();
                            const tr = document.createElement('tr');
                            [
                                row.waktu,
                                `${row.status_dari} → ${row.status_ke}`,
                                row.pelaku,
                                row.catatan,
                            ].forEach((value) => {
                                const cell = document.createElement('td');
                                cell.textContent = value;
                                tr.append(cell);
                            });
                            tableBody.append(tr);
                        }

                        if (row.status_dari !== row.status_ke) {
                            document.querySelectorAll('#status-actions form').forEach((action) => {
                                action.hidden = true;
                            });
                            message.textContent += ' Muat ulang halaman untuk menampilkan aksi berikutnya.';
                        } else {
                            form.reset();
                            form.classList.remove('was-validated');
                        }
                    } catch (error) {
                        message.className = 'alert alert-danger';
                        message.textContent = error.message || 'Terjadi kesalahan. Silakan coba lagi.';
                    } finally {
                        if (button) button.disabled = false;
                    }
                });
            });
        });
    </script>
@endpush
