@extends('layouts.app')
@section('title', 'Jadwal Pelajaran')
@section('content')
<h3 class="page-title mb-3">Jadwal Pelajaran {{ $class?->name }}</h3>
<div class="row g-3">
@forelse(\App\Models\TeachingSchedule::DAYS as $d => $name)
    <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header">{{ $name }}</div><ul class="list-group list-group-flush">
        @forelse($schedules[$d] ?? [] as $s)<li class="list-group-item small"><strong>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</strong> {{ $s->subject->name }}<br><span class="text-muted">{{ $s->teacher->name }}</span></li>
        @empty<li class="list-group-item text-muted small">Tidak ada pelajaran.</li>@endforelse</ul></div></div>
@empty @endforelse
</div>
@endsection
