@extends('layouts.app')

@section('title', $permintaan->nomor)

@section('content')
    <a href="{{ route('permintaan.index') }}" class="back-link">
        <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
    </a>

    <div class="page-header">
        <div>
            <p class="page-eyebrow">{{ $permintaan->nomor }}</p>
            <h1 class="page-title">{{ $permintaan->judul }}</h1>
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
            <div class="mt-2">
                <span class="badge text-bg-{{ $warnaStatus }}" id="status-permintaan">
                    {{ ucfirst($permintaan->status->value) }}
                </span>
            </div>
        </div>
        @can('update', $permintaan)
            <div class="page-header-actions">
                <a class="btn btn-outline-primary" href="{{ route('permintaan.edit', $permintaan) }}">
                    <i class="bi bi-pencil"></i><span>Ubah</span>
                </a>
            </div>
        @endcan
    </div>

    <div class="card detail-card">
        <div class="card-header">
            <i class="bi bi-info-circle"></i><span>Informasi permintaan</span>
        </div>
        <div class="card-body">
            <dl class="detail-list">
                <dt>Perangkat Daerah</dt>
                <dd>{{ $permintaan->perangkatDaerah->nama }}</dd>
                <dt>Pemohon</dt>
                <dd>{{ $permintaan->pemohon->nama }}</dd>
                <dt>Jenis</dt>
                <dd>{{ str_replace('_', ' ', $permintaan->jenis->value) }}</dd>
                <dt>Prioritas</dt>
                <dd>{{ $permintaan->prioritas?->value ?? 'Belum ditentukan' }}</dd>
                <dt>Developer</dt>
                <dd>{{ $permintaan->developer?->nama ?? 'Belum ditugaskan' }}</dd>
                <dt>Target tanggal</dt>
                <dd>{{ $permintaan->target_tanggal?->format('d-m-Y') ?? 'Tidak ditentukan' }}</dd>
                <dt>Deskripsi</dt>
                <dd>{{ $permintaan->deskripsi }}</dd>
                @if ($permintaan->alasan_penolakan)
                    <dt>Alasan penolakan</dt>
                    <dd>{{ $permintaan->alasan_penolakan }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @can('delete', $permintaan)
        <form method="POST" action="{{ route('permintaan.destroy', $permintaan) }}" class="mb-4">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit"
                onclick="return confirm('Hapus permintaan ini? Riwayat status tetap disimpan.')">
                <i class="bi bi-trash"></i><span>Hapus permintaan</span>
            </button>
        </form>
    @endcan

    <div class="alert d-none" id="aksi-ajax-message" role="status" aria-live="polite"></div>

    <section class="card detail-card" id="status-actions">
        <div class="card-header"><h2 class="h6 mb-0">Aksi status</h2></div>
        <div class="card-body status-actions-grid">
            @if ($permintaan->status->value === 'diajukan' && auth()->user()->peran->value === 'admin')
                <form method="POST" action="{{ route('permintaan.verify', $permintaan) }}"
                    class="action-panel mb-0" data-ajax-form>
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="catatan-verifikasi">Catatan verifikasi <span class="field-optional">(opsional)</span></label>
                    <textarea class="form-control mb-1" id="catatan-verifikasi" name="catatan" rows="2"
                        aria-describedby="catatan-verifikasi-hint"></textarea>
                    <div class="form-text mb-2" id="catatan-verifikasi-hint">Catatan disimpan pada riwayat. Kosongkan jika tidak perlu.</div>
                    <button class="btn btn-primary" type="submit">Verifikasi</button>
                </form>
                <form method="POST" action="{{ route('permintaan.reject', $permintaan) }}"
                    class="action-panel mb-0" data-ajax-form data-client-validation>
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="alasan-penolakan">Alasan penolakan <span class="field-required" aria-hidden="true">*</span></label>
                    <textarea class="form-control mb-1" id="alasan-penolakan" name="alasan_penolakan"
                        rows="2" required aria-describedby="alasan-penolakan-hint"></textarea>
                    <div class="form-text mb-1" id="alasan-penolakan-hint">Jelaskan alasan penolakan yang jelas untuk pemohon.</div>
                    <div class="invalid-feedback mb-2">Alasan penolakan wajib diisi.</div>
                    <button class="btn btn-outline-danger" type="submit">Tolak</button>
                </form>
            @elseif ($permintaan->status->value === 'diverifikasi' && auth()->user()->peran->value === 'admin')
                <form method="POST" action="{{ route('permintaan.approve', $permintaan) }}"
                    class="action-panel row g-2 mb-0" data-ajax-form data-client-validation>
                    @csrf
                    @method('PATCH')
                    <div class="col-md-4">
                        <label class="form-label" for="prioritas">Prioritas <span class="field-required" aria-hidden="true">*</span></label>
                        <select class="form-select" id="prioritas" name="prioritas" required
                            aria-describedby="prioritas-hint">
                            <option value="">Pilih prioritas</option>
                            @foreach ($prioritas as $pilihan)
                                <option value="{{ $pilihan->value }}">{{ ucfirst($pilihan->value) }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="prioritas-hint">Rendah, sedang, atau tinggi.</div>
                        <div class="invalid-feedback">Pilih prioritas.</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="developer_id">Developer <span class="field-required" aria-hidden="true">*</span></label>
                        <select class="form-select" id="developer_id" name="developer_id" required
                            aria-describedby="developer-hint">
                            <option value="">Pilih developer</option>
                            @foreach ($developers as $developer)
                                <option value="{{ $developer->id }}">{{ $developer->nama }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="developer-hint">Pilih anggota developer yang akan mengerjakan.</div>
                        <div class="invalid-feedback">Pilih developer.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="catatan-setuju">Catatan <span class="field-optional">(opsional)</span></label>
                        <textarea class="form-control mb-1" id="catatan-setuju" name="catatan" rows="2"
                            aria-describedby="catatan-setuju-hint"></textarea>
                        <div class="form-text" id="catatan-setuju-hint">Catatan keputusan atau ruang lingkup; kosongkan jika tidak perlu.</div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">Setujui dan tugaskan</button>
                    </div>
                </form>
            @elseif ($permintaan->status->value === 'disetujui' && auth()->user()->peran->value === 'developer')
                @can('startWork', $permintaan)
                    <form method="POST" action="{{ route('permintaan.start-work', $permintaan) }}"
                        class="action-panel mb-0" data-ajax-form>
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-primary" type="submit">Mulai kerjakan</button>
                    </form>
                @endcan
            @elseif ($permintaan->status->value === 'dikerjakan' && auth()->user()->peran->value === 'developer')
                @can('addProgress', $permintaan)
                    <form method="POST" action="{{ route('permintaan.progress', $permintaan) }}"
                        class="action-panel mb-0" data-ajax-form data-client-validation>
                        @csrf
                        <label class="form-label" for="catatan-progres">Catatan progres <span class="field-required" aria-hidden="true">*</span></label>
                        <textarea class="form-control mb-1" id="catatan-progres" name="catatan" rows="2" required
                            aria-describedby="catatan-progres-hint"></textarea>
                        <div class="form-text mb-1" id="catatan-progres-hint">Jelaskan pekerjaan selesai, temuan, atau hambatan.</div>
                        <div class="invalid-feedback mb-2">Catatan progres wajib diisi.</div>
                        <button class="btn btn-outline-primary" type="submit">Tambah catatan</button>
                    </form>
                @endcan
                @can('complete', $permintaan)
                    <form method="POST" action="{{ route('permintaan.complete', $permintaan) }}"
                        class="action-panel mb-0" data-ajax-form data-client-validation>
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="catatan-selesai">Catatan penyelesaian <span class="field-required" aria-hidden="true">*</span></label>
                        <textarea class="form-control mb-1" id="catatan-selesai" name="catatan" rows="2" required
                            aria-describedby="catatan-selesai-hint"></textarea>
                        <div class="form-text mb-1" id="catatan-selesai-hint">Ringkas hasil, hal yang diuji, dan artefak yang diserahkan.</div>
                        <div class="invalid-feedback mb-2">Catatan penyelesaian wajib diisi.</div>
                        <button class="btn btn-success" type="submit">Selesaikan</button>
                    </form>
                @endcan
            @else
                <div class="empty-state py-2">
                    <i class="bi bi-hourglass-split"></i>
                    <p class="mb-0">Belum ada aksi untuk Anda pada status ini.</p>
                </div>
            @endif
        </div>
    </section>

    <div class="row g-4">
        <section class="col-12 col-lg-6" aria-labelledby="lampiran-heading">
            <div class="card detail-card h-100">
                <div class="card-header"><h2 class="h6 mb-0" id="lampiran-heading">Lampiran</h2></div>
                <div class="card-body">
                    @if ($permintaan->lampiran->isNotEmpty())
                        <ul class="attachment-list">
                            @foreach ($permintaan->lampiran as $lampiran)
                                <li class="attachment-item">
                                    <span class="text-truncate">
                                        <i class="bi bi-paperclip"></i>{{ $lampiran->nama_file }}
                                    </span>
                                    <span class="d-flex align-items-center gap-2">
                                        <span class="attachment-meta">{{ number_format($lampiran->ukuran / 1024, 1) }} KB</span>
                                        <a class="btn btn-sm btn-outline-primary"
                                            href="{{ route('lampiran.download', $lampiran) }}">Unduh</a>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="empty-state py-2">
                            <i class="bi bi-paperclip"></i>
                            <p class="mb-0">Tidak ada lampiran.</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <section class="card detail-card mt-4" aria-labelledby="riwayat-heading">
        <div class="card-header"><h2 class="h6 mb-0" id="riwayat-heading">Riwayat dan catatan</h2></div>
        <div class="card-body p-0">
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
