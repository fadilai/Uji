@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <h1 class="h3 mb-3">Tambah Pengguna</h1>
    @include('admin.users._form', [
        'action' => route('admin.users.store'),
        'submitLabel' => 'Simpan pengguna',
    ])
@endsection
