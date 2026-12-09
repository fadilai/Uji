@extends('layouts.app')

@section('title', 'Kelola Perangkat Daerah')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Kelola Perangkat Daerah</h1>
        <a class="btn btn-primary" href="{{ route('admin.perangkat-daerah.create') }}">Tambah perangkat daerah</a>
    </div>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr><th>Nama</th><th>Kode</th><th>Jenis</th><th>Pengguna</th><th>Permintaan</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($perangkatDaerah as $perangkat)
                    <tr>
                        <td>{{ $perangkat->nama }}</td>
                        <td>{{ $perangkat->kode }}</td>
                        <td class="text-capitalize">{{ $perangkat->jenis }}</td>
                        <td>{{ $perangkat->users_count }}</td>
                        <td>{{ $perangkat->permintaan_count }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="{{ route('admin.perangkat-daerah.edit', $perangkat) }}">Ubah</a>
                                <form method="POST"
                                    action="{{ route('admin.perangkat-daerah.destroy', $perangkat) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit"
                                        onclick="return confirm('Nonaktifkan perangkat daerah ini?')">
                                        Nonaktifkan
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada perangkat daerah aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
