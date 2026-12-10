@extends('layouts.app')

@section('title', 'Ubah Perangkat Daerah')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administrasi</p>
            <h1 class="page-title">Ubah Perangkat Daerah</h1>
            <p class="page-subtitle">Perbarui data {{ $perangkatDaerah->nama }}.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('admin.perangkat-daerah._form', [
                'action' => route('admin.perangkat-daerah.update', $perangkatDaerah),
                'submitLabel' => 'Simpan perubahan',
                'perangkatDaerah' => $perangkatDaerah,
            ])
        </div>
    </div>
@endsection
