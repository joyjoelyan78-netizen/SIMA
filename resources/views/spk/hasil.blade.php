@extends('layouts.app')
@section('title', 'Detail Perhitungan')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title mb-0">{{ $result->alternative->label }}</h3>
    <a href="{{ route('spk.run', $run) }}" class="btn btn-outline-secondary">Kembali ke hasil</a></div>
@if(! $result->is_complete)
    <div class="alert alert-warning">Kandidat ini <strong>tidak lengkap</strong> dan tidak dihitung. {{ $result->missing_note }}</div>
@else
    <div class="alert alert-primary">Peringkat <strong>{{ $result->rank }}</strong>@if($result->is_tied) (seri)@endif — Nilai preferensi V = <strong>{{ number_format($result->preference, 4) }}</strong></div>
@endif
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Kriteria</th><th>Tipe</th><th>Bobot</th><th>Nilai Mentah (X)</th><th>Normalisasi (R)</th><th>W × R</th><th>Alasan / Sumber Data</th></tr></thead>
    <tbody>
    @foreach($criteria as $c)
        @php($d = $result->details->firstWhere('spk_run_criterion_id', $c->id))
        @php($n = $notes[$c->id] ?? null)
        <tr><td>{{ $c->name }}</td><td>{{ $c->type }}</td><td>{{ $c->weight * 100 }}%</td>
            <td>{{ $n && $n->value !== null ? rtrim(rtrim(number_format($n->value, 2), '0'), '.') : 'kosong' }}</td>
            <td>{{ $d ? number_format($d->normalized, 4) : '-' }}</td><td>{{ $d ? number_format($d->weighted, 4) : '-' }}</td><td class="small">{{ $n?->source_note }}</td></tr>
    @endforeach
    </tbody></table></div>
    <div class="small text-muted">Benefit: R = X / Max(X). Cost: R = Min(X) / X. Preferensi: V = Σ (W × R).</div></div></div>
@endsection
