@extends('layouts.app')

@section('title', 'Kelola Perangkat Daerah')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Kelola Perangkat Daerah</h1>
            <p class="page-subtitle">Kelola dinas, badan, dan kecamatan yang dapat mengajukan permintaan.</p>
        </div>
        <div class="page-header-actions">
            <a class="btn btn-primary" href="{{ route('admin.perangkat-daerah.create') }}">
                <i class="bi bi-plus-lg"></i><span>Tambah perangkat daerah</span>
            </a>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr><th>Nama</th><th>Kode</th><th>Jenis</th><th>Pengguna</th><th>Permintaan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($perangkatDaerah as $perangkat)
                        <tr>
                            <td class="fw-semibold">{{ $perangkat->nama }}</td>
                            <td><span class="badge text-bg-secondary">{{ $perangkat->kode }}</span></td>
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
                        <tr><td colspan="6" class="empty-state">Belum ada perangkat daerah aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
