@extends('layouts.app')

@section('title', 'Daftar Permintaan')

@push('styles')
    <link href="https://cdn.datatables.net/2.3.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Permintaan</p>
            <h1 class="page-title">Daftar Permintaan</h1>
            <p class="page-subtitle">Kelola, pantau, dan tindak lanjuti permintaan pengembangan aplikasi.</p>
        </div>
        @if ($bolehMembuat)
            <div class="page-header-actions">
                <a class="btn btn-primary" href="{{ route('permintaan.create') }}">
                    <i class="bi bi-plus-lg"></i><span>Buat permintaan</span>
                </a>
            </div>
        @endif
    </div>

    <div class="toolbar">
        <div class="toolbar-field">
            <label class="form-label" for="filter-status">Filter status</label>
            <select class="form-select" id="filter-status" aria-describedby="filter-status-hint">
                <option value="">Semua status yang dapat dilihat</option>
                <option value="diajukan">Diajukan</option>
                <option value="diverifikasi">Diverifikasi</option>
                <option value="ditolak">Ditolak</option>
                <option value="disetujui">Disetujui</option>
                <option value="dikerjakan">Dikerjakan</option>
                <option value="selesai">Selesai</option>
            </select>
            <div class="form-text" id="filter-status-hint">Batasi daftar berdasarkan status permintaan.</div>
        </div>
    </div>

    <div class="alert alert-danger d-none" id="tabel-error" role="alert"></div>
    <div class="card permintaan-table-card">
        <div class="table-responsive p-2">
            <table class="table table-striped table-hover align-middle w-100" id="permintaan-table"
                data-endpoint="{{ route('permintaan.data') }}">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Judul</th>
                        <th>Perangkat Daerah</th>
                        <th>Status</th>
                        <th>Prioritas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tableElement = document.querySelector('#permintaan-table');
            const filter = document.querySelector('#filter-status');
            const errorElement = document.querySelector('#tabel-error');
            let activeRequest;

            const table = new DataTable(tableElement, {
                processing: true,
                pageLength: 10,
                order: [],
                ajax: (_settings, callback) => {
                    activeRequest?.abort();
                    activeRequest = new AbortController();
                    const url = new URL(tableElement.dataset.endpoint, window.location.origin);
                    if (filter.value) url.searchParams.set('status', filter.value);

                    fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        signal: activeRequest.signal,
                    })
                        .then(async (response) => {
                            const result = await response.json();
                            if (!response.ok) {
                                const firstError = Object.values(result.errors || {}).flat()[0];
                                throw new Error(response.status === 403
                                    ? 'Anda tidak memiliki izin untuk melihat daftar ini.'
                                    : response.status === 401
                                        ? 'Sesi Anda berakhir. Silakan masuk kembali.'
                                        : firstError || result.message || 'Tidak dapat memuat permintaan.');
                            }
                            errorElement.classList.add('d-none');
                            callback({ data: result.data });
                        })
                        .catch((error) => {
                            if (error.name === 'AbortError') return;
                            errorElement.textContent = error.message || 'Terjadi kesalahan saat memuat data.';
                            errorElement.classList.remove('d-none');
                            callback({ data: [] });
                        });
                },
                columns: [
                    { data: 'nomor', render: DataTable.render.text() },
                    { data: 'judul', render: DataTable.render.text() },
                    { data: 'perangkat_daerah', render: DataTable.render.text() },
                    {
                        data: 'status',
                        render: (_data, type, row) => {
                            if (type !== 'display') return row.status_label;
                            const colors = {
                                diajukan: 'primary',
                                diverifikasi: 'info',
                                ditolak: 'danger',
                                disetujui: 'success',
                                dikerjakan: 'warning',
                                selesai: 'secondary',
                            };
                            const badge = document.createElement('span');
                            badge.className = `badge text-bg-${colors[row.status] || 'secondary'}`;
                            badge.textContent = row.status_label;
                            return badge;
                        },
                    },
                    { data: 'prioritas', render: DataTable.render.text() },
                    {
                        data: 'url',
                        orderable: false,
                        searchable: false,
                        render: (_url, type, row) => {
                            if (type !== 'display') return 'Detail';
                            const link = document.createElement('a');
                            link.href = row.url;
                            link.className = 'btn btn-sm btn-outline-primary';
                            link.textContent = 'Detail';
                            return link;
                        },
                    },
                ],
                language: {
                    emptyTable: 'Belum ada permintaan.',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ permintaan',
                    infoEmpty: 'Tidak ada permintaan',
                    infoFiltered: '(difilter dari _MAX_ permintaan)',
                    lengthMenu: 'Tampilkan _MENU_ permintaan',
                    loadingRecords: 'Memuat data...',
                    processing: 'Memproses...',
                    search: 'Cari:',
                    zeroRecords: 'Permintaan tidak ditemukan.',
                    paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' },
                    aria: {
                        orderable: ': aktifkan untuk mengurutkan kolom',
                        orderableReverse: ': aktifkan untuk mengurutkan kolom menurun',
                        orderableRemove: ': aktifkan untuk menghapus pengurutan kolom',
                        paginate: { first: 'Pertama', last: 'Terakhir', next: 'Selanjutnya', previous: 'Sebelumnya' },
                    },
                },
            });

            filter.addEventListener('change', () => table.ajax.reload());
        });
    </script>
@endpush
