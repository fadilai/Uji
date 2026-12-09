@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Kelola Pengguna</h1>
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Tambah pengguna</a>
    </div>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Perangkat Daerah</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->nama }}</td>
                        <td>{{ $user->username }}</td>
                        <td>{{ $user->email }}</td>
                        <td class="text-capitalize">{{ $user->peran->value }}</td>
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
                    <tr><td colspan="6">Belum ada pengguna aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
