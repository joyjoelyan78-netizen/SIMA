@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', '404')
@section('content')
<div class="error-wrap">
    <div class="code">404</div>
    <h3 class="mt-2">Halaman Tidak Ditemukan</h3>
    <p class="text-muted maxw-480">Halaman atau data yang Anda cari tidak ada.</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Kembali</a>
</div>
@endsection
