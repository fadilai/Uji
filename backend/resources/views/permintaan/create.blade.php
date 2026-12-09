@extends('layouts.app')

@section('title', 'Buat Permintaan')

@section('content')
    <h1 class="h3 mb-3">Buat Permintaan</h1>
    @include('permintaan._form', [
        'action' => route('permintaan.store'),
        'submitLabel' => 'Ajukan permintaan',
    ])
@endsection
