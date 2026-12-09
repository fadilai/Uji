@extends('layouts.app')

@section('title', 'Tambah Perangkat Daerah')

@section('content')
    <h1 class="h3 mb-3">Tambah Perangkat Daerah</h1>
    @include('admin.perangkat-daerah._form', [
        'action' => route('admin.perangkat-daerah.store'),
        'submitLabel' => 'Simpan perangkat daerah',
    ])
@endsection
