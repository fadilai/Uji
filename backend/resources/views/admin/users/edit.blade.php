@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <h1 class="h3 mb-3">Ubah Pengguna</h1>
    @include('admin.users._form', [
        'action' => route('admin.users.update', $user),
        'submitLabel' => 'Simpan perubahan',
        'user' => $user,
    ])
@endsection
