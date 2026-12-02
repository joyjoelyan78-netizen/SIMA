@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', '403')
@section('content')
<div class="error-wrap">
    <div class="code">403</div>
    <h3 class="mt-2">Akses Ditolak</h3>
    <p class="text-muted maxw-480">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.' }}</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Kembali</a>
</div>
@endsection
