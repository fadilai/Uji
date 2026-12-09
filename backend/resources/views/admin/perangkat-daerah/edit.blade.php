@extends('layouts.app')

@section('title', 'Ubah Perangkat Daerah')

@section('content')
    <h1 class="h3 mb-3">Ubah Perangkat Daerah</h1>
    @include('admin.perangkat-daerah._form', [
        'action' => route('admin.perangkat-daerah.update', $perangkatDaerah),
        'submitLabel' => 'Simpan perubahan',
        'perangkatDaerah' => $perangkatDaerah,
    ])
@endsection
