@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Kelola Pengguna</h1>
            <p class="page-subtitle">Atur akun, peran, dan akses perangkat daerah.</p>
        </div>
        <div class="page-header-actions">
            <a class="btn btn-primary" href="{{ route('admin.users.create') }}">
                <i class="bi bi-person-plus"></i><span>Tambah pengguna</span>
            </a>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Perangkat Daerah</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="app-avatar">{{ strtoupper(substr(trim($user->nama), 0, 1)) }}</span>
                                    <span class="fw-semibold">{{ $user->nama }}</span>
                                </div>
                            </td>
                            <td>{{ $user->username }}</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge text-bg-primary text-capitalize">{{ $user->peran->value }}</span></td>
                            <td>{{ $user->perangkatDaerah?->nama ?? '—' }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('admin.users.edit', $user) }}">Ubah</a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"
                                                onclick="return confirm('Nonaktifkan pengguna ini?')">
                                                Nonaktifkan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada pengguna aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
