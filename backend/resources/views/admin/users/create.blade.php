@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Tambah Pengguna</h1>
            <p class="page-subtitle">Buat akun baru untuk admin, developer, atau operator.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('admin.users._form', [
                'action' => route('admin.users.store'),
                'submitLabel' => 'Simpan pengguna',
            ])
        </div>
    </div>
@endsection
