@extends('layouts.app')
@section('title', $period->name)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div><h3 class="page-title mb-0">{{ $period->name }}</h3><span class="text-muted small">Semester {{ $period->semester->label }}</span> @include('partials.status-badge', ['s' => $period->status])</div>
    <div class="d-flex gap-2">
        <a href="{{ route('spk.index') }}" class="btn btn-outline-secondary">Kembali</a>
        @can('manage', $period)
        <form method="POST" action="{{ route('spk.hitung', $period) }}" data-confirm="Jalankan perhitungan SAW? Hasil lama tetap tersimpan sebagai riwayat.">@csrf
            <button class="btn btn-primary" @disabled(abs($weightSum - 1) > 0.0001)><i class="bi bi-calculator"></i> Hitung SAW</button></form>
        @endcan
    </div>
</div>
@if(abs($weightSum - 1) > 0.0001)<div class="alert alert-danger">Total bobot kriteria saat ini {{ round($weightSum * 100, 2) }}% — harus 100%. Perbaiki di menu atur bobot.</div>@endif
<div class="row g-3">
    <div class="col-lg-5"><div class="card"><div class="card-header">Kriteria & Bobot Saat Ini</div><div class="card-body">
        <table class="table table-sm"><thead><tr><th>Kriteria</th><th>Tipe</th><th class="text-end">Bobot</th></tr></thead><tbody>
        @foreach($criteria as $c)<tr><td>{{ $c->name }}<br><small class="text-muted">{{ $c->formula_note }}</small></td><td>{{ $c->type }}</td><td class="text-end">{{ $c->weight * 100 }}%</td></tr>@endforeach
        </tbody><tfoot><tr><th colspan="2">Total</th><th class="text-end">{{ round($weightSum * 100, 2) }}%</th></tr></tfoot></table>
        <div class="small text-muted">Bobot diubah tidak memengaruhi hasil lama: setiap perhitungan menyimpan snapshot kriteria & bobot.</div>
    </div></div></div>
    <div class="col-lg-7"><div class="card"><div class="card-header">Riwayat Perhitungan</div><div class="card-body">
        <table class="table align-middle"><thead><tr><th>Run</th><th>Waktu</th><th>Oleh</th><th>Lengkap/Tidak</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($period->runs->sortByDesc('run_number') as $r)
            <tr><td>#{{ $r->run_number }}</td><td>{{ $r->calculated_at->format('d/m/Y H:i') }}</td><td>{{ $r->calculator->name }}</td><td>{{ $r->complete_count }} / {{ $r->incomplete_count }}</td>
                <td>@include('partials.status-badge', ['s' => $r->status])</td><td class="text-end"><a href="{{ route('spk.run', $r) }}" class="btn btn-sm btn-outline-primary">Detail</a></td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-3">Belum pernah dihitung.</td></tr>@endforelse
        </tbody></table></div></div></div>
</div>
@endsection
