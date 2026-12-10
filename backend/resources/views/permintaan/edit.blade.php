@extends('layouts.app')

@section('title', 'Ubah Permintaan')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Permintaan</p>
            <h1 class="page-title">Ubah Permintaan</h1>
            <p class="page-subtitle">Perbarui informasi permintaan {{ $permintaan->nomor }}.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('permintaan._form', [
                'action' => route('permintaan.update', $permintaan),
                'submitLabel' => 'Simpan perubahan',
                'permintaan' => $permintaan,
            ])
        </div>
    </div>
@endsection
