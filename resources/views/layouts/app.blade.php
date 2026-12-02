<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b2a5b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMA') — SIMA</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sima.css') }}">
    @stack('styles')
</head>
<body>
@php($notifications = \App\Support\Notifications::for(auth()->user()))
@php($initials = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
<aside class="sima-sidebar" id="simaSidebar" aria-label="Menu utama">
    <div class="brand">
        <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="brand-text"><strong>SIMA</strong><small>Sistem Informasi Manajemen Akademik</small></span>
        <button class="sidebar-close d-lg-none" id="sidebarClose" type="button" aria-label="Tutup menu"><i class="bi bi-x-lg"></i></button>
    </div>
    @include('partials.sidebar')
</aside>
<div class="sima-backdrop" id="simaBackdrop"></div>

<div class="sima-main">
    <header class="sima-topbar">
        <div class="topbar-left">
            <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Buka menu" aria-controls="simaSidebar" aria-expanded="false"><i class="bi bi-list"></i></button>
            <div class="topbar-school"><i class="bi bi-building"></i><span>{{ \App\Models\SchoolSetting::current()->school_name }}</span></div>
        </div>
        <div class="topbar-right">
            <div class="dropdown">
                <button class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" type="button" aria-label="Notifikasi" aria-expanded="false">
                    <i class="bi bi-bell"></i>
                    @if(count($notifications))<span class="notif-count">{{ count($notifications) }}</span>@endif
                </button>
                <ul class="dropdown-menu dropdown-menu-end dropdown-notif">
                    <li><h6 class="dropdown-header">Notifikasi</h6></li>
                    @forelse($notifications as $n)
                        <li><a class="dropdown-item small text-wrap" href="{{ $n['url'] }}">{{ $n['text'] }}</a></li>
                    @empty
                        <li><span class="dropdown-item-text small text-muted">Tidak ada notifikasi baru.</span></li>
                    @endforelse
                </ul>
            </div>
            <div class="dropdown">
                <button class="user-chip" data-bs-toggle="dropdown" type="button" aria-label="Menu akun" aria-expanded="false">
                    <span class="avatar">{{ $initials }}</span>
                    <span class="who d-none d-md-block"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role->label }}</small></span>
                    <i class="bi bi-chevron-down small text-muted d-none d-md-inline"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><div class="dropdown-user"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role->label }}</small></div></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('profil.edit') }}"><i class="bi bi-key me-2"></i>Profil & Kata Sandi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="sima-content">
        @unless(request()->routeIs('dashboard'))
            <nav aria-label="Breadcrumb" class="no-print">
                <ol class="sima-breadcrumb">
                    <li><a href="{{ route('dashboard') }}"><i class="bi bi-house-door"></i> Dashboard</a></li>
                    <li aria-current="page">@yield('title')</li>
                </ol>
            </nav>
        @endunless
        @include('partials.alerts')
        @yield('content')
    </main>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/sima.js') }}"></script>
@stack('scripts')
</body>
</html>
