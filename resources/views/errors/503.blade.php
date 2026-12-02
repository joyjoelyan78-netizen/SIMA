@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', '503')
@section('content')
<div class="error-wrap">
    <div class="code">503</div>
    <h3 class="mt-2">Layanan Sedang Pemeliharaan</h3>
    <p class="text-muted maxw-480">{{ $exception->getMessage() ?: 'Sistem sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.' }}</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Kembali</a>
</div>
@endsection
