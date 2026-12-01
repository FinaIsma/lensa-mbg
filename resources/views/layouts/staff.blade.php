<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Staff SPPG') - Lensa MBG</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite([
        'resources/css/app.css',
        'resources/css/KepalaSPPG/sidebar-navbar.css',
        'resources/css/KepalaSPPG/profile-modals.css',
        'resources/css/staff/sidebar-navbar.css',
        'resources/css/staff/menu-resep.css',
        'resources/css/staff/purchases.css',
        'resources/css/staff/riwayat.css',
        'resources/css/staff/lots.css',
        'resources/css/staff/pemasok.css',
        'resources/css/staff/bahan.css',
        'resources/css/staff/tujuan.css',
        'resources/css/staff/produksi.css',
        'resources/css/staff/hasil.css',
        'resources/css/staff/limbah.css',
        'resources/css/staff/pengiriman.css',
        'resources/js/app.js',
        'resources/js/staff/menu-resep.js',
        'resources/js/staff/riwayat.js',
        'resources/js/staff/lots.js',
        'resources/js/staff/pemasok.js',
        'resources/js/staff/bahan.js',
        'resources/js/staff/hasil.js',
        'resources/js/staff/limbah.js',
        'resources/js/staff/tujuan.js',
        'resources/js/staff/pengiriman.js',
        'resources/js/KepalaSPPG/profile-modals.js',
    ])

    @stack('styles')
</head>
<body>

    <div class="admin-container">
        @include('staff.partials.sidebar')

        <div class="main-wrapper">
            @include('staff.partials.navbar')

            <main class="content-body">
                @if (session('success'))
                    <div class="alert alert-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-error">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <div>
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @include('KepalaSPPG.partials.profile-modals')

    @yield('modals')

    @stack('scripts')
</body>
</html>
