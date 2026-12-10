@extends('layouts.app')

@section('title', 'Buat Permintaan')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Permintaan</p>
            <h1 class="page-title">Buat Permintaan</h1>
            <p class="page-subtitle">Ajukan permintaan pengembangan aplikasi perangkat daerah.</p>
        </div>
    </div>

    <div class="card form-card">
        <div class="card-body p-4">
            @include('permintaan._form', [
                'action' => route('permintaan.store'),
                'submitLabel' => 'Ajukan permintaan',
            ])
        </div>
    </div>
@endsection
