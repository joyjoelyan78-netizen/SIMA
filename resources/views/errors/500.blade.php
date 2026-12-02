@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', '500')
@section('content')
<div class="error-wrap">
    <div class="code">500</div>
    <h3 class="mt-2">Terjadi Kesalahan Server</h3>
    <p class="text-muted maxw-480">Terjadi kesalahan pada server. Silakan coba lagi nanti.</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Kembali</a>
</div>
@endsection
