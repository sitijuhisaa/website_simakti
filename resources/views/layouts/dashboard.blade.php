<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIMAKTI - Dashboard')</title>

    <!-- Google Fonts - Open Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Viga&display=swap" rel="stylesheet">


    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Navbar CSS -->
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <!-- Monitor Standar CSS -->
    <link rel="stylesheet" href="{{ asset('css/monitor-standar/monitor-standar.css') }}">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Global Font Override - Open Sans -->
    <style>
        /* Global Font Family Override - EXCLUDE Font Awesome Icons */
        *:not([class*="fa-"]):not(.fa):not(.fas):not(.far):not(.fab):not(.fal):not(.fad):not(.fass):not(.font-viga) {
            font-family: 'Open Sans', sans-serif !important;
        }


        body, html {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 400;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Headings */
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 600;
        }

        /* Navigation */
        .navbar-brand {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 700;
        }

        .nav-link {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 500;
        }

        /* Form Elements */
        input:not([class*="fa-"]),
        select:not([class*="fa-"]),
        textarea:not([class*="fa-"]),
        button:not([class*="fa-"]) {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 400;
        }

        /* Bootstrap Components */
        .btn {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 500;
        }

        .card-title, .card-header {
            font-family: 'Open Sans', sans-serif !important;
            font-weight: 600;
        }

        /* Table */
        table, th, td {
            font-family: 'Open Sans', sans-serif !important;
        }

        /* Alerts & Badges */
        .alert, .badge {
            font-family: 'Open Sans', sans-serif !important;
        }

        /* Dropdown */
        .dropdown-menu {
            font-family: 'Open Sans', sans-serif !important;
        }

        /* SweetAlert2 Override */
        .swal2-popup {
            font-family: 'Open Sans', sans-serif !important;
        }

        /* PRESERVE Font Awesome Icons */
        .fa, .fas, .far, .fab, .fal, .fad, .fass,
        [class*="fa-"]::before,
        [class^="fa-"]::before,
        i[class*="fa"],
        i[class^="fa"] {
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Pro", "Font Awesome 6 Brands", "FontAwesome" !important;
            font-weight: inherit !important;
        }

        /* Text utilities */
        .fw-bold, .font-weight-bold {
            font-weight: 700 !important;
        }

        .fw-semibold {
            font-weight: 600 !important;
        }

        .fw-medium {
            font-weight: 500 !important;
        }

        .fw-normal, .font-weight-normal {
            font-weight: 400 !important;
        }

        .fw-light {
            font-weight: 300 !important;
        }
    </style>

    <!-- Custom CSS Stack -->
    @stack('styles')
</head>
<body class="bg-light">
    <!-- Navbar Horizontal - NOW STICKY -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow">
        <div class="container-fluid">
            <!-- Logo dan Brand -->
            <a class="navbar-brand d-flex align-items-center" href="{{ route('dashboard') }}">
                <img src="{{ asset('logo.png') }}" alt="Logo UNRI" class="me-2" style="width: 20px; height: 20px; object-fit: contain;">
                <span class="font-viga" style="color: #282b37; font-weight: bold;">SIMAKTI</span>
            </a>

            <!-- Toggle button untuk mobile -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Menu -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    {{-- Menu Dashboard - Tersedia untuk semua role --}}
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                           href="{{ route('dashboard') }}">
                            STANDAR
                        </a>
                    </li>

                    {{-- Menu khusus Koordinator Prodi --}}
                    @if(auth()->user()->role == 'koordinator_prodi')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dokumen*') ? 'active' : '' }}"
                              href="/dokumen">Dokumen
                            </a>
                        </li>
                    @endif

                    {{-- Menu khusus Dosen --}}
                    @if(auth()->user()->role == 'ketua_tim_akreditasi')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dokumen*') ? 'active' : '' }}"
                              href="/dokumen">Dokumen
                            </a>
                        </li>
                    @endif

                     @if(auth()->user()->role == 'anggota_tim_akreditasi')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dokumen*') ? 'active' : '' }}"
                               href="/dokumen">Dokumen
                            </a>
                        </li>
                    @endif
                </ul>

                <!-- User Dropdown -->
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <button class="nav-link dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown" style="background: none; border: none; color: #282b37; cursor: pointer;">
                            <i></i>AKUN
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text">
                                    <strong>{{ auth()->user()->name }}</strong><br>
                                    <small class="text-muted">({{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }})</small>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>

                            <!-- Ubah Password - HANYA UNTUK USER (koordinator_prodi & dosen), TIDAK UNTUK ADMIN -->
                            @if(auth()->user()->role !== 'admin')
                                <li>
                                    <a class="dropdown-item" href="{{ route('change.password') }}">
                                        <i></i>Ubah Password
                                    </a>
                                </li>

                                <li><hr class="dropdown-divider"></li>
                            @endif

                            <li>
                                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content - Adjusted for sticky navbar -->
    <div class="container-fluid mt-4">

        <!-- Page Header (optional, untuk halaman dengan title khusus) -->
        @hasSection('page-header')
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">@yield('page-title', 'Dashboard')</h1>
                    @hasSection('page-subtitle')
                        <p class="text-muted mb-0">@yield('page-subtitle')</p>
                    @endif
                </div>
                <div>
                    @yield('page-actions')
                </div>
            </div>
        @endif

        <!-- Main Content -->
        @yield('content')
    </div>

    <!-- Footer - Fixed alignment -->
    <footer class="footer">
        <div class="footer-inner">
            <span>Dikembangkan oleh Mahasiswa Teknik Informatika UNRI (<strong>Siti Juhisa</strong>)</span>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom JS Stack -->
    @stack('scripts')
</body>
</html>


