@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <h1 class="h3">Beranda {{ $peran }}</h1>
    <p class="text-secondary">Anda masuk sebagai {{ auth()->user()->nama }}.</p>
    <a class="btn btn-primary" href="{{ route('permintaan.index') }}">Lihat permintaan</a>
@endsection
