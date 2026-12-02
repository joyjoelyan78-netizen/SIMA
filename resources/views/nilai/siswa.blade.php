@extends('layouts.app')
@section('title', 'Nilai Siswa')
@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 no-print"><h3 class="page-title mb-0">Nilai — {{ $student->name }}</h3><button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak Laporan</button></div>
<p class="text-muted">NIS {{ $student->nis }} · Semester {{ $sem->label }}</p>
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-header">Nilai Akhir per Mata Pelajaran</div><div class="card-body">
        <div class="table-responsive"><table class="table table-sm align-middle">
            <thead><tr><th>Mapel</th><th>KKM</th><th>Tugas</th><th>Kuis</th><th>UH</th><th>UTS</th><th>UAS</th><th>Akhir</th><th>Predikat</th></tr></thead>
            <tbody>
            @forelse($subjects as $s)
                @php($f = $finals[$s->id] ?? null)
                <tr><td>{{ $s->name }}</td><td>{{ $s->kkm }}</td>
                    @foreach(array_keys(\App\Services\GradeCalculator::TYPES) as $t)<td>{{ $f['by_type'][$t] ?? '-' }}</td>@endforeach
                    <td class="fw-semibold {{ ($f['final'] ?? 100) < $s->kkm ? 'text-danger' : '' }}">{{ $f['final'] ?? '-' }}</td><td>{{ \App\Services\GradeCalculator::predicate($f['final'] ?? null) }}</td></tr>
            @empty<tr><td colspan="9" class="text-center text-muted py-3">Belum ada nilai.</td></tr>@endforelse
            </tbody></table></div>
    </div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-header">Perkembangan Nilai</div><div class="card-body"><div class="chart-box"><canvas id="trend"></canvas></div></div></div></div>
</div>
@endsection
@push('scripts')
<script>
new Chart(document.getElementById('trend'), {type: 'line',
  data: {labels: @json($timeline->pluck('label')), datasets: [{label: 'Nilai', data: @json($timeline->pluck('score')), borderColor: window.SIMA_COLORS.blue, backgroundColor: 'rgba(29,95,209,.10)', fill: true, tension: .3}]},
  options: {scales: {y: {min: 50, max: 100}}, plugins: {legend: {display: false}}}});
</script>
@endpush
