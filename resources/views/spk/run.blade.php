@extends('layouts.app')
@section('title', 'Hasil SPK')
@section('content')
@php($scheme = $run->period->scheme)
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div><h3 class="page-title mb-0">{{ $run->period->name }} — Run #{{ $run->run_number }}</h3>
        <span class="text-muted small">Dihitung {{ $run->calculated_at->format('d/m/Y H:i') }} oleh {{ $run->calculator->name }}</span> @include('partials.status-badge', ['s' => $run->status])</div>
    <div class="d-flex gap-2 no-print">
        <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>
        <a href="{{ route('spk.periode.show', $run->period) }}" class="btn btn-outline-secondary">Periode</a>
        @if($canManage && in_array($run->status, ['calculated', 'rejected']))
            <form method="POST" action="{{ route('spk.ajukan', $run) }}" data-confirm="Ajukan hasil ini untuk persetujuan?">@csrf<button class="btn btn-warning"><i class="bi bi-send"></i> Ajukan Persetujuan</button></form>
        @endif
    </div>
</div>
<div class="alert alert-info small">Rekomendasi pendukung keputusan — bukan keputusan atau sanksi otomatis. Nilai seri diberi peringkat yang sama (1,2,2,4) dan ditandai.</div>

@if($canApprove && $run->status === 'pending_approval')
<div class="card mb-3 border-warning no-print"><div class="card-body">
    <form method="POST" action="{{ route('spk.putusan', $run) }}" class="row g-2 align-items-end">@csrf
        <div class="col-md-6"><label class="form-label">Catatan persetujuan</label><input name="note" class="form-control" maxlength="500"></div>
        <div class="col-auto"><button name="decision" value="approved" class="btn btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
            <button name="decision" value="rejected" class="btn btn-danger"><i class="bi bi-x-lg"></i> Tolak</button></div>
    </form></div></div>
@endif

<div class="card mb-3"><div class="card-header">Kriteria & Bobot (snapshot saat perhitungan)</div><div class="card-body p-0">
    <table class="table table-sm mb-0"><thead><tr>@foreach($criteria as $c)<th>{{ $c->name }}</th>@endforeach</tr></thead>
    <tbody><tr>@foreach($criteria as $c)<td>{{ $c->weight * 100 }}% · {{ $c->type }}</td>@endforeach</tr>
    <tr class="text-muted small">@foreach($criteria as $c)<td>Max {{ $stats[$c->id]['max'] ?? '-' }} · Min {{ $stats[$c->id]['min'] ?? '-' }}</td>@endforeach</tr></tbody></table></div></div>

<div class="card mb-3"><div class="card-header">Peringkat ({{ $complete->count() }} kandidat lengkap)</div><div class="card-body">
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Rank</th><th>Kandidat</th><th>Nilai Preferensi (V)</th>@if($isCounseling)<th>Skor Risiko (0–100)</th>@endif<th></th></tr></thead>
        <tbody>
        @foreach($complete as $r)
            <tr><td><span class="badge bg-{{ $r->rank <= 3 ? 'primary' : 'secondary' }}">{{ $r->rank }}</span> @if($r->is_tied)<span class="badge bg-warning text-dark" title="Nilai seri">seri</span>@endif</td>
                <td>{{ $r->alternative->label }}</td><td>{{ number_format($r->preference, 4) }}</td>
                @if($isCounseling)@php($w = $weightedRisk[$r->id])<td><span class="badge bg-{{ $w >= 50 ? 'danger' : ($w >= 25 ? 'warning text-dark' : 'success') }}">{{ $w }}</span></td>@endif
                <td class="text-end"><a href="{{ route('spk.hasil', $r) }}" class="btn btn-sm btn-outline-primary">Detail</a></td></tr>
        @endforeach
        </tbody></table></div>
    @if($isCounseling)<div class="small text-muted">Skor risiko = Σ(bobot × skor kriteria 0–100). Interpretasi: ≥50 tinggi, 25–49 sedang, &lt;25 rendah — sebagai panduan awal, bukan vonis.</div>@endif
</div></div>

@if($incomplete->count())
<div class="card mb-3"><div class="card-header text-danger">Kandidat Tidak Lengkap ({{ $incomplete->count() }}) — tidak dihitung</div><div class="card-body">
    <ul class="mb-0 small">@foreach($incomplete as $r)<li><a href="{{ route('spk.hasil', $r) }}">{{ $r->alternative->label }}</a> — {{ $r->missing_note }}</li>@endforeach</ul></div></div>
@endif

<div class="card mb-3 no-print"><div class="card-header">Grafik Nilai Preferensi (10 teratas)</div><div class="card-body"><div class="chart-box tall"><canvas id="spkChart"></canvas></div></div></div>

<div class="card mb-3"><div class="card-header">Matriks Keputusan (X), Normalisasi (R), dan Perkalian Bobot (W×R)</div><div class="card-body">
    <div class="table-responsive"><table class="table table-sm table-bordered align-middle">
        <thead class="table-light"><tr><th rowspan="2">Kandidat</th><th colspan="{{ $criteria->count() }}" class="text-center">X (nilai mentah)</th><th colspan="{{ $criteria->count() }}" class="text-center">R (normalisasi)</th><th colspan="{{ $criteria->count() }}" class="text-center">W × R</th><th rowspan="2">V</th></tr>
            <tr>@for($i = 0; $i < 3; $i++)@foreach($criteria as $c)<th class="small">{{ \Illuminate\Support\Str::limit($c->name, 10, '') }}</th>@endforeach @endfor</tr></thead>
        <tbody>
        @foreach($complete as $r)
            <tr><td class="text-nowrap">{{ $r->alternative->label }}</td>
                @foreach($criteria as $c)<td>{{ rtrim(rtrim(number_format($r->details->firstWhere('spk_run_criterion_id', $c->id)->raw_value, 2), '0'), '.') }}</td>@endforeach
                @foreach($criteria as $c)<td>{{ number_format($r->details->firstWhere('spk_run_criterion_id', $c->id)->normalized, 4) }}</td>@endforeach
                @foreach($criteria as $c)<td>{{ number_format($r->details->firstWhere('spk_run_criterion_id', $c->id)->weighted, 4) }}</td>@endforeach
                <td class="fw-semibold">{{ number_format($r->preference, 4) }}</td></tr>
        @endforeach
        </tbody></table></div>
</div></div>

<div class="card"><div class="card-header">Riwayat Persetujuan</div><ul class="list-group list-group-flush">
    @forelse($run->approvals->sortBy('decided_at') as $a)<li class="list-group-item small">{{ $a->decided_at->format('d/m/Y H:i') }} — <strong>{{ $a->user->name }}</strong>: {{ ['submitted' => 'mengajukan', 'approved' => 'menyetujui', 'rejected' => 'menolak'][$a->decision] }} @if($a->note)— “{{ $a->note }}”@endif</li>
    @empty<li class="list-group-item text-muted small">Belum ada proses persetujuan.</li>@endforelse</ul></div>
@endsection
@push('scripts')
<script>
@php($top = $complete->take(10))
new Chart(document.getElementById('spkChart'), {type: 'bar',
  data: {labels: @json($top->map(fn ($r) => '#'.$r->rank.' '.$r->alternative->label)->values()), datasets: [{label: 'Nilai preferensi (V)', data: @json($top->pluck('preference')->values()), backgroundColor: window.SIMA_COLORS.blue, maxBarThickness: 28}]},
  options: {indexAxis: 'y', scales: {y: {grid: {display: false}}}, plugins: {legend: {display: false}}}});
</script>
@endpush
