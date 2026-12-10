@extends('layouts.app')

@section('title', 'Tambah Perangkat Daerah')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Tambah Perangkat Daerah</h1>
            <p class="page-subtitle">Daftarkan perangkat daerah baru.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('admin.perangkat-daerah._form', [
                'action' => route('admin.perangkat-daerah.store'),
                'submitLabel' => 'Simpan perangkat daerah',
            ])
        </div>
    </div>
@endsection
