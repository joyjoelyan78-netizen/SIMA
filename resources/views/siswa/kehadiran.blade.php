@extends('layouts.app')
@section('title', 'Riwayat Kehadiran')
@section('content')
<h3 class="page-title mb-3">Riwayat Kehadiran</h3>
<div class="row g-3 mb-3">
    @foreach(['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alfa' => 'Alfa'] as $k => $l)
        <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="text-muted small">{{ $l }}</div><div class="fs-4 fw-bold">{{ $summary[$k] ?? 0 }}</div></div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Tanggal</th><th>Mapel</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
    @forelse($items as $a)<tr><td>{{ $a->date->format('d/m/Y') }}</td><td>{{ $a->schedule->subject->name }}</td><td>@include('partials.status-badge', ['s' => $a->status]) @if($a->is_late)<span class="badge bg-warning text-dark">Terlambat</span>@endif</td><td>{{ $a->note ?? '-' }}</td></tr>
    @empty<tr><td colspan="4" class="text-center text-muted py-3">Belum ada data.</td></tr>@endforelse</tbody></table></div>{{ $items->links() }}</div></div>
@endsection
