@extends('layouts.app')
@section('title', 'Rekap Nilai')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print"><h3 class="page-title mb-0">Rekap Nilai</h3>
    @if($data)<button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</button>@endif</div>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="GET" class="row g-2">
        <div class="col-md-4"><select name="class_id" class="form-select" required><option value="">— pilih kelas —</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><select name="subject_id" class="form-select"><option value="">Semua mata pelajaran</option>@foreach($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-search"></i> Tampilkan</button></div>
    </form>
</div></div>
@if($data)
<div class="card mb-3"><div class="card-header">Kelas {{ $data['class']->name }} — Semester {{ $sem->label }}</div><div class="card-body">
    <div class="table-responsive"><table class="table table-sm table-hover align-middle">
        <thead><tr><th>#</th><th>NIS</th><th>Nama</th>
            @if($data['subjectId']) @foreach($types as $l)<th>{{ $l }}</th>@endforeach <th>Nilai Akhir</th><th>Predikat</th>
            @else @foreach($data['subjects'] as $sub)<th title="{{ $sub->name }}">{{ $sub->code }}</th>@endforeach <th>Rata-rata</th>@endif
            <th>Peringkat</th></tr></thead>
        <tbody>
        @foreach($data['rows'] as $row)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $row['student']->nis }}</td><td>{{ $row['student']->name }}</td>
                @if($data['subjectId'])
                    @php($f = $row['per'][$data['subjectId']] ?? null)
                    @foreach($types as $k => $l)<td>{{ $f['by_type'][$k] ?? '-' }}</td>@endforeach
                    <td class="fw-semibold">{{ $f['final'] ?? '-' }}</td><td>{{ \App\Services\GradeCalculator::predicate($f['final'] ?? null) }}</td>
                @else
                    @foreach($data['subjects'] as $sub)<td>{{ $row['per'][$sub->id]['final'] ?? '-' }}</td>@endforeach
                    <td class="fw-semibold">{{ $row['avg'] ?? '-' }}</td>
                @endif
                <td>{{ $row['rank'] ?? '-' }}</td></tr>
        @endforeach
        </tbody></table></div>
    <div class="small text-muted">Nilai akhir = rata-rata per jenis komponen × bobot (diatur admin). Jenis komponen yang belum memiliki nilai tidak dihitung 0; bobot dinormalisasi ulang. Peringkat memakai pola 1,2,2,4 untuk nilai sama.</div>
</div></div>
<div class="card no-print"><div class="card-header">Grafik Rata-rata Kelas per Mata Pelajaran</div><div class="card-body"><div class="chart-box"><canvas id="avgChart"></canvas></div></div></div>
@endif
@endsection
@push('scripts')
@if($data)
<script>
new Chart(document.getElementById('avgChart'), {type: 'bar',
  data: {labels: @json(array_keys($data['classAvg'])), datasets: [{label: 'Rata-rata kelas', data: @json(array_values($data['classAvg'])), backgroundColor: window.SIMA_COLORS.blue, maxBarThickness: 40}]},
  options: {scales: {y: {min: 0, max: 100}, x: {grid: {display: false}}}, plugins: {legend: {display: false}}}});
</script>
@endif
@endpush
