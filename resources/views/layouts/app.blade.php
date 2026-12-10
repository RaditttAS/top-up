<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sistem Top Up Game')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container flex-wrap gap-2">
            <a class="navbar-brand fw-semibold" href="{{ route('home') }}">SkinKu</a>

            @if (request()->is('admin/*') && auth()->check())
                <div class="d-flex flex-wrap align-items-center gap-3 ms-auto">
                    <a class="nav-link text-white {{ request()->routeIs('pemesanan.*') ? 'fw-bold' : '' }}"
                       href="{{ route('pemesanan.index') }}">Pemesanan</a>
                    <a class="nav-link text-white {{ request()->routeIs('pelanggan.*') ? 'fw-bold' : '' }}"
                       href="{{ route('pelanggan.index') }}">Pelanggan</a>
                    <a class="nav-link text-white {{ request()->routeIs('produk-topup.*') ? 'fw-bold' : '' }}"
                       href="{{ route('produk-topup.index') }}">Produk Top Up</a>

                    <span class="navbar-text text-white small">{{ auth()->user()->name }}</span>

                    <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
                    </form>
                </div>
            @else
                <a class="btn btn-sm btn-outline-light ms-auto" href="{{ route('admin.login') }}">
                    Login Admin
                </a>
            @endif
        </div>
    </nav>

    <main class="container py-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert-info alert-dismissible fade show" role="status">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any() && !request()->routeIs('admin.login'))
            <div class="alert alert-danger" role="alert">
                <p class="fw-semibold mb-1">Data belum dapat disimpan:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
