@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<div class="login-wrap">
    <section class="login-aside" aria-hidden="true">
        <div class="d-flex align-items-center gap-3">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-text"><strong>SIMA</strong><small>Sistem Informasi Manajemen Akademik</small></span>
        </div>
        <div>
            <h2>Kelola akademik sekolah dalam satu tempat.</h2>
            <p>Absensi, nilai, kesiswaan, dan pengambilan keputusan tersaji rapi untuk admin, guru, wali kelas, guru BK, dan siswa.</p>
            <ul class="login-points">
                <li><i class="bi bi-geo-alt"></i><span>Absensi guru berbasis lokasi GPS dan foto kamera</span></li>
                <li><i class="bi bi-journal-text"></i><span>Nilai, prestasi, pelanggaran, dan konseling siswa</span></li>
                <li><i class="bi bi-calculator"></i><span>Rekomendasi pendukung keputusan dengan metode SAW</span></li>
            </ul>
        </div>
        <small class="login-copy">&copy; {{ date('Y') }} Copyright by NIC</small>
    </section>

    <section class="login-panel">
        <div class="login-box">
            <div class="login-brand-mobile text-white">
                <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="brand-text"><strong>SIMA</strong><small>Sistem Informasi Manajemen Akademik</small></span>
            </div>
            <div class="card login-card shadow-lg">
                <div class="card-body">
                    <h1 class="h4 mb-1">Selamat datang</h1>
                    <p class="text-muted small mb-4">Masuk dengan akun SIMA Anda untuk melanjutkan.</p>
                    @if($errors->any())
                        <div class="alert alert-danger py-2 small" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ route('login.attempt') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control" required autofocus autocomplete="username"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Kata Sandi</label>
                            <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="bi bi-eye"></i></button></div>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                            <label class="form-check-label small" for="remember">Ingat saya</label>
                        </div>
                        <button class="btn btn-primary w-100 py-2" type="submit"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
