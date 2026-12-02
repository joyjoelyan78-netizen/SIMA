@extends('layouts.app')
@section('title', 'Riwayat Absensi Guru')
@section('content')
<h3 class="page-title mb-3">Riwayat Absensi Guru</h3>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        @if(auth()->user()->isAdmin())
        <div class="col-md-3"><select name="teacher_id" class="form-select" data-autosubmit><option value="">Semua guru</option>@foreach($teachers as $id => $n)<option value="{{ $id }}" @selected(request('teacher_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="col-md-2"><select name="status" class="form-select" data-autosubmit><option value="">Semua status</option>@foreach(['hadir','terlambat','izin','sakit','alfa'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr><th>Tanggal</th><th>Guru</th><th>Kelas/Mapel</th><th>Jam</th><th>Status</th><th>Jarak</th><th>Akurasi</th><th>Lokasi</th><th>Foto</th></tr></thead>
        <tbody>
        @forelse($items as $a)
            <tr>
                <td>{{ $a->date->format('d/m/Y') }}</td><td>{{ $a->teacher->name }}</td>
                <td>{{ $a->schedule->schoolClass->name }}<br><small class="text-muted">{{ $a->schedule->subject->name }}</small></td>
                <td>{{ $a->checked_in_at->format('H:i') }} @if($a->late_minutes)<small class="text-danger">(+{{ $a->late_minutes }}m)</small>@endif</td>
                <td>@include('partials.status-badge', ['s' => $a->status]) @if($a->is_demo)<span class="badge bg-dark">DEMO</span>@endif</td>
                <td>{{ number_format($a->distance_m, 0) }} m</td>
                <td>{{ $a->gps_accuracy_m !== null ? '±'.round($a->gps_accuracy_m).' m' : '-' }}</td>
                <td><small>{{ number_format($a->latitude, 5) }}, {{ number_format($a->longitude, 5) }}</small></td>
                <td><a href="{{ route('absensi-guru.foto', $a) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-image"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $items->links() }}
</div></div>
@endsection
