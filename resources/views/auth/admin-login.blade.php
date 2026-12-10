@extends('layouts.app')

@section('title', 'Login Admin')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="badge text-bg-dark mb-3">PANEL ADMIN</span>
                    <h1 class="h3 fw-bold mb-2">Login Administrator</h1>
                    <p class="text-secondary mb-0">Masuk untuk mengelola data SkinKu.</p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.process') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Admin</label>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="Masukkan email admin"
                            autocomplete="username"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2">
                        Masuk sebagai Admin
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('home') }}" class="small text-decoration-none">
                        Kembali ke halaman pemesanan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
