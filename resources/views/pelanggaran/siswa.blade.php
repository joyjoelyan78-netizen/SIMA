@extends('layouts.app')
@section('title', 'Riwayat Pelanggaran')
@section('content')
<h3 class="page-title mb-1">Riwayat Pelanggaran — {{ $student->name }}</h3>
<p class="text-muted">NIS {{ $student->nis }} · Total poin: <strong>{{ $total }}</strong></p>
<div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Tanggal</th><th>Pelanggaran</th><th>Kategori</th><th>Poin</th><th>Keterangan</th></tr></thead>
        <tbody>
        @forelse($items as $v)
            <tr><td>{{ $v->date->format('d/m/Y') }}</td><td>{{ $v->type->name }}</td><td>@include('partials.status-badge', ['s' => $v->type->category])</td><td>{{ $v->points }}</td><td>{{ $v->description ?? '-' }}</td></tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-4"><i class="bi bi-emoji-smile"></i> Tidak ada catatan pelanggaran.</td></tr>@endforelse
        </tbody></table></div>
</div></div>
@endsection
