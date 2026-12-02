@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h3 class="page-title mb-1">Dashboard Wali Kelas</h3>
<p class="text-muted">Kelas: {{ $classes->pluck('name')->implode(', ') ?: '-' }} · Semester {{ $sem?->name }}</p>
<div class="row g-3 mb-3">
    @include('partials.stat-card', ['icon' => 'bi-people', 'label' => 'Jumlah Siswa', 'value' => $studentCount, 'tone' => 'blue'])
    @include('partials.stat-card', ['icon' => 'bi-clipboard-check', 'label' => 'Kehadiran Kelas (semester)', 'value' => $attPct !== null ? $attPct.'%' : '-', 'tone' => 'green'])
    @include('partials.stat-card', ['icon' => 'bi-journal-text', 'label' => 'Rata-rata Nilai Kelas', 'value' => $classAvg ?? '-', 'tone' => 'purple'])
    @include('partials.stat-card', ['icon' => 'bi-exclamation-triangle', 'label' => 'Siswa Perlu Perhatian', 'value' => $problem->count(), 'sub' => 'kehadiran < 85%', 'tone' => 'orange'])
</div>
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Siswa dengan Masalah Kehadiran</div><ul class="list-group list-group-flush">
        @forelse($problem as $p)<li class="list-group-item d-flex justify-content-between small">{{ $p->name }}<span><span class="badge bg-danger">{{ $p->pct }}%</span> <small class="text-muted">alfa {{ $p->alfa }}</small></span></li>
        @empty<li class="list-group-item text-muted">Tidak ada siswa bermasalah.</li>@endforelse</ul></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">5 Nilai Rata-rata Tertinggi</div><ul class="list-group list-group-flush">
        @forelse($top as $t)<li class="list-group-item d-flex justify-content-between small">{{ $t->name }}<span class="badge bg-primary">{{ $t->avg }}</span></li>
        @empty<li class="list-group-item text-muted">Belum ada nilai.</li>@endforelse</ul>
        <div class="card-footer"><a href="{{ route('wali.kelas') }}">Lihat kelas saya →</a></div></div></div>
</div>
<h5 class="page-title mt-4 mb-3">Mengajar</h5>
@include('dashboard._guru')
@endsection
