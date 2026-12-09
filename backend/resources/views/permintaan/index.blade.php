@extends('layouts.app')

@section('title', 'Daftar Permintaan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Daftar Permintaan</h1>
        @if ($bolehMembuat)
            <a class="btn btn-primary" href="{{ route('permintaan.create') }}">Buat permintaan</a>
        @endif
    </div>

    @if ($permintaan->isEmpty())
        <div class="alert alert-info">Belum ada permintaan yang dapat ditampilkan.</div>
    @else
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Judul</th>
                        <th>Perangkat Daerah</th>
                        <th>Status</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($permintaan as $item)
                        <tr>
                            <td>{{ $item->nomor }}</td>
                            <td>{{ $item->judul }}</td>
                            <td>{{ $item->perangkatDaerah->nama }}</td>
                            <td>{{ $item->status->value }}</td>
                            <td><a href="{{ route('permintaan.show', $item) }}">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
