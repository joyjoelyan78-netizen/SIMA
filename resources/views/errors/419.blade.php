@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', '419')
@section('content')
<div class="error-wrap">
    <div class="code">419</div>
    <h3 class="mt-2">Sesi Kedaluwarsa</h3>
    <p class="text-muted maxw-480">Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Kembali</a>
</div>
@endsection
