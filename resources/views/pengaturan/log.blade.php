@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
<h3 class="page-title mb-3">Log Aktivitas</h3>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari pengguna/deskripsi"></div>
        <div class="col-md-2"><select name="module" class="form-select" data-autosubmit><option value="">Semua modul</option>@foreach($modules as $m)<option @selected(request('module') === $m)>{{ $m }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="action" class="form-select" data-autosubmit><option value="">Semua aksi</option>@foreach($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
    </form>
    <div class="table-responsive"><table class="table table-sm table-hover align-middle">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Modul</th><th>Deskripsi</th><th>IP</th></tr></thead><tbody>
        @forelse($items as $l)<tr><td class="text-nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $l->user?->name ?? 'Sistem' }}</td><td><span class="badge bg-secondary">{{ $l->action }}</span></td><td>{{ $l->module }}</td><td>{{ $l->description }}</td><td>{{ $l->ip_address }}</td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-3">Belum ada log.</td></tr>@endforelse</tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
