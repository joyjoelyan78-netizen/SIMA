@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h3 class="page-title mb-1">Halo, {{ $student->name }}</h3>
<p class="text-muted">NIS {{ $student->nis }} · Kelas {{ $class?->name ?? '-' }}</p>
<div class="row g-3 mb-3">
    @include('partials.stat-card', ['icon' => 'bi-clipboard-check', 'label' => 'Kehadiran', 'value' => $attPct !== null ? $attPct.'%' : '-', 'tone' => 'green'])
    @include('partials.stat-card', ['icon' => 'bi-journal-text', 'label' => 'Rata-rata Nilai', 'value' => $gradeAvg ?? '-', 'tone' => 'blue'])
    @include('partials.stat-card', ['icon' => 'bi-trophy', 'label' => 'Prestasi', 'value' => $achievements, 'tone' => 'orange'])
    @include('partials.stat-card', ['icon' => 'bi-exclamation-octagon', 'label' => 'Poin Pelanggaran', 'value' => $violationPoints, 'tone' => 'red'])
</div>
<div class="row g-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Jadwal Hari Ini — {{ $today->translatedFormat('l, d F Y') }}</div><ul class="list-group list-group-flush">
        @forelse($schedule as $s)<li class="list-group-item d-flex justify-content-between"><span>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }} · <strong>{{ $s->subject->name }}</strong></span><small class="text-muted">{{ $s->teacher->name }}</small></li>
        @empty<li class="list-group-item text-muted">Tidak ada pelajaran hari ini.</li>@endforelse</ul></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Rekap Kehadiran</div><div class="card-body">
        @foreach(['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alfa' => 'Alfa'] as $k => $l)<div class="d-flex justify-content-between align-items-center py-1"><span>@include('partials.status-badge', ['s' => $k])</span><strong>{{ $att[$k] ?? 0 }}</strong></div>@endforeach
        <hr><h6>Prestasi Terbaru</h6>@forelse($recentAch as $a)<div class="small">{{ $a->title }} <span class="text-muted">({{ $a->date->format('d/m/Y') }})</span></div>@empty<div class="small text-muted">Belum ada.</div>@endforelse
    </div></div></div>
</div>
@endsection
