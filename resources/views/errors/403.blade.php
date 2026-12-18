@extends('layouts.app')

@section('title', '403 - Akses Ditolak')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 65vh;">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-4 p-md-5">
                <p class="display-1 fw-bold text-danger mb-0">403</p>
                <h1 class="h3 fw-bold mb-3">Akses Ditolak</h1>
                <p class="text-secondary mb-4">
                    Anda tidak memiliki hak akses untuk membuka halaman ini.
                </p>
                <a href="{{ route('home') }}" class="btn btn-dark">Kembali ke halaman utama</a>
            </div>
        </div>
    </div>
</div>
@endsection
