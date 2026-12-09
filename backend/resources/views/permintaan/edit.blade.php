@extends('layouts.app')

@section('title', 'Ubah Permintaan')

@section('content')
    <h1 class="h3 mb-3">Ubah Permintaan</h1>
    @include('permintaan._form', [
        'action' => route('permintaan.update', $permintaan),
        'submitLabel' => 'Simpan perubahan',
        'permintaan' => $permintaan,
    ])
@endsection
