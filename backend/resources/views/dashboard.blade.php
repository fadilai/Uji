@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Ringkasan</p>
            <h1 class="page-title">Dashboard {{ $peran }}</h1>
            <p class="page-subtitle">Ringkasan {{ $total }} permintaan yang dapat Anda akses.</p>
        </div>
        <div class="page-header-actions">
            <a class="btn btn-primary" href="{{ route('permintaan.index') }}">
                <i class="bi bi-collection"></i><span>Lihat daftar permintaan</span>
            </a>
        </div>
    </div>

    <section aria-labelledby="status-heading">
        <div class="section-heading">
            <h2 id="status-heading">Permintaan per status</h2>
        </div>
        <div class="stat-grid">
            @foreach ($statusCounts as $status => $jumlah)
                @php
                    $warna = match ($status) {
                        'diajukan' => 'primary',
                        'diverifikasi' => 'info',
                        'ditolak' => 'danger',
                        'disetujui' => 'success',
                        'dikerjakan' => 'warning',
                        'selesai' => 'secondary',
                    };
                    $icon = match ($status) {
                        'diajukan' => 'bi-send',
                        'diverifikasi' => 'bi-shield-check',
                        'ditolak' => 'bi-x-circle',
                        'disetujui' => 'bi-check-circle',
                        'dikerjakan' => 'bi-gear',
                        'selesai' => 'bi-flag',
                    };
                @endphp
                <div class="stat-card stat-tone-{{ $warna }}">
                    <div class="stat-card-top">
                        <span class="stat-card-label">{{ str_replace('_', ' ', $status) }}</span>
                        <span class="stat-card-icon"><i class="bi {{ $icon }}"></i></span>
                    </div>
                    <p class="stat-card-value">{{ $jumlah }}</p>
                </div>
            @endforeach
        </div>
    </section>

    @isset($perangkatCounts)
        <div class="row g-4">
            <section class="col-12 col-lg-8" aria-labelledby="perangkat-heading">
                <div class="card">
                    <div class="card-header">
                        <h2 class="h6 mb-0" id="perangkat-heading">Ringkasan per perangkat daerah</h2>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Perangkat Daerah</th><th>Jumlah Permintaan</th></tr></thead>
                                <tbody>
                                    @forelse ($perangkatCounts as $perangkat)
                                        <tr><td>{{ $perangkat->nama }}</td><td>{{ $perangkat->jumlah }}</td></tr>
                                    @empty
                                        <tr><td colspan="2" class="empty-state">Belum ada permintaan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section class="col-12 col-lg-4" aria-labelledby="prioritas-heading">
                <div class="card">
                    <div class="card-header">
                        <h2 class="h6 mb-0" id="prioritas-heading">Ringkasan per prioritas</h2>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead><tr><th>Prioritas</th><th>Jumlah</th></tr></thead>
                                <tbody>
                                    @foreach ($prioritasCounts as $prioritas => $jumlah)
                                        <tr><td class="text-capitalize">{{ $prioritas }}</td><td>{{ $jumlah }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    @endisset
@endsection
