@extends('layouts.app')
@section('title', 'SPK SAW')
@section('content')
<h3 class="page-title mb-1">Sistem Pendukung Keputusan — Metode SAW</h3>
<div class="alert alert-info small">Hasil SPK adalah <strong>rekomendasi pendukung keputusan</strong>, bukan keputusan atau sanksi otomatis. Setiap hasil perlu ditinjau dan disetujui pejabat berwenang.</div>
<div class="row g-3 mb-3">
@foreach($schemes as $s)
    <div class="col-lg-4"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center">{{ $s->name }}
        <a href="{{ route('spk.kriteria', $s) }}" class="btn btn-sm btn-outline-secondary" title="Atur bobot"><i class="bi bi-sliders"></i></a></div>
        <div class="card-body"><p class="small text-muted">{{ $s->description }}</p>
            <table class="table table-sm mb-0"><thead><tr><th>Kriteria</th><th class="text-end">Bobot</th></tr></thead><tbody>
            @foreach($criteria[$s->id] ?? [] as $c)<tr><td>{{ $c->name }} <small class="text-muted">({{ $c->type }})</small></td><td class="text-end">{{ rtrim(rtrim(number_format($c->weight * 100, 2), '0'), '.') }}%</td></tr>@endforeach
            </tbody></table></div></div></div>
@endforeach
</div>
<div class="row g-3">
    <div class="col-lg-8"><div class="card"><div class="card-header">Periode Penilaian</div><div class="card-body">
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Periode</th><th>Skema</th><th>Status</th><th>Run</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($periods as $p)
                <tr><td>{{ $p->name }}</td><td>{{ $p->scheme->name }}</td><td>@include('partials.status-badge', ['s' => $p->status])</td><td>{{ $p->runs->count() }}</td>
                    <td class="text-end"><a href="{{ route('spk.periode.show', $p) }}" class="btn btn-sm btn-primary"><i class="bi bi-eye"></i> Buka</a></td></tr>
            @empty<tr><td colspan="5" class="text-center text-muted py-3">Belum ada periode.</td></tr>@endforelse
            </tbody></table></div>
    </div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-header">Buat Periode Baru</div><div class="card-body">
        <form method="POST" action="{{ route('spk.periode.store') }}" class="row g-2">@csrf
            <div class="col-12"><label class="form-label small">Skema</label><select name="spk_scheme_id" class="form-select" required>@foreach($schemes as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label small">Semester</label><select name="semester_id" class="form-select" required>@foreach($semesters as $sm)<option value="{{ $sm->id }}" @selected($sm->is_active)>{{ $sm->label }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label small">Nama (opsional)</label><input name="name" class="form-control" maxlength="255"></div>
            <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Buat Periode</button></div>
        </form></div></div></div>
</div>
@endsection
