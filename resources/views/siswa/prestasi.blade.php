@extends('layouts.app')
@section('title', 'Prestasi')
@section('content')
<h3 class="page-title mb-3">Prestasi Saya</h3>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Tanggal</th><th>Prestasi</th><th>Jenis</th><th>Tingkat</th><th>Poin</th></tr></thead><tbody>
    @forelse($items as $a)<tr><td>{{ $a->date->format('d/m/Y') }}</td><td>{{ $a->title }}</td><td>{{ $a->type->name }}</td><td>{{ ucfirst($a->level) }}</td><td>{{ $a->points }}</td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-3">Belum ada prestasi tercatat.</td></tr>@endforelse</tbody></table></div></div></div>
@endsection
