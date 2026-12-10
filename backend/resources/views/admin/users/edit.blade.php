@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Ubah Pengguna</h1>
            <p class="page-subtitle">Perbarui data akun {{ $user->nama }}.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('admin.users._form', [
                'action' => route('admin.users.update', $user),
                'submitLabel' => 'Simpan perubahan',
                'user' => $user,
            ])
        </div>
    </div>
@endsection
