@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Dashboard {{ $peran }}</h1>
            <p class="text-secondary mb-0">Ringkasan {{ $total }} permintaan yang dapat Anda akses.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('permintaan.index') }}">Lihat daftar permintaan</a>
    </div>

    <section aria-labelledby="status-heading">
        <h2 class="h5" id="status-heading">Permintaan per status</h2>
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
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
                @endphp
                <div class="col">
                    <div class="card h-100 border-{{ $warna }}">
                        <div class="card-body">
                            <p class="text-secondary text-capitalize mb-1">{{ str_replace('_', ' ', $status) }}</p>
                            <p class="h3 mb-0">{{ $jumlah }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @isset($perangkatCounts)
        <div class="row g-4">
            <section class="col-12 col-lg-8" aria-labelledby="perangkat-heading">
                <h2 class="h5" id="perangkat-heading">Ringkasan per perangkat daerah</h2>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead><tr><th>Perangkat Daerah</th><th>Jumlah Permintaan</th></tr></thead>
                        <tbody>
                            @forelse ($perangkatCounts as $perangkat)
                                <tr><td>{{ $perangkat->nama }}</td><td>{{ $perangkat->jumlah }}</td></tr>
                            @empty
                                <tr><td colspan="2">Belum ada permintaan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="col-12 col-lg-4" aria-labelledby="prioritas-heading">
                <h2 class="h5" id="prioritas-heading">Ringkasan per prioritas</h2>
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
            </section>
        </div>
    @endisset
@endsection
