@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h3 class="page-title mb-1">Dashboard Admin</h3>
<p class="text-muted"><i class="bi bi-calendar3 me-1"></i>{{ $ay?->name }} — Semester {{ $sem?->name }}</p>
<div class="row g-3 mb-3">
    @include('partials.stat-card', ['icon' => 'bi-people', 'label' => 'Total Siswa', 'value' => $totalStudents, 'tone' => 'blue', 'cols' => 'col-6 col-xl-4'])
    @include('partials.stat-card', ['icon' => 'bi-person-badge', 'label' => 'Total Guru', 'value' => $totalTeachers, 'tone' => 'purple', 'cols' => 'col-6 col-xl-4'])
    @include('partials.stat-card', ['icon' => 'bi-door-open', 'label' => 'Total Kelas', 'value' => $totalClasses, 'tone' => 'navy', 'cols' => 'col-6 col-xl-4'])
    @include('partials.stat-card', ['icon' => 'bi-exclamation-octagon', 'label' => 'Pelanggaran Semester', 'value' => $violationCount, 'sub' => $violationStudents.' siswa', 'tone' => 'red', 'cols' => 'col-6 col-xl-4'])
    @include('partials.stat-card', ['icon' => 'bi-geo-alt', 'label' => 'Kehadiran Guru Hari Ini', 'value' => $teacherPct !== null ? $teacherPct.'%' : '-', 'sub' => (int) $teacherToday->present.' dari '.(int) $teacherToday->total.' sesi', 'tone' => 'green', 'cols' => 'col-6 col-xl-4'])
    @include('partials.stat-card', ['icon' => 'bi-clipboard-check', 'label' => 'Kehadiran Siswa Hari Ini', 'value' => $studentPct !== null ? $studentPct.'%' : '-', 'sub' => (int) $studentToday->present.' dari '.(int) $studentToday->total.' catatan', 'tone' => 'cyan', 'cols' => 'col-6 col-xl-4'])
</div>
@if($pendingTeacherAttendance > 0)
    <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="fs-2">
                <i class="bi bi-bell-fill"></i>
            </div>

            <div>
                <div class="fw-bold">
                    Perlu Konfirmasi Absensi Guru
                </div>

                <div class="small">
                    Ada {{ $pendingTeacherAttendance }}
                    jadwal guru yang belum melakukan absensi
                    dan sudah melewati batas waktu.
                </div>
            </div>
        </div>

        <a href="{{ route('absensi-guru.monitoring') }}"
           class="btn btn-warning">
            <i class="bi bi-eye me-1"></i>
            Lihat Monitoring
        </a>
    </div>
@else
    <div class="alert alert-success d-flex align-items-center gap-3 mb-3">
        <i class="bi bi-check-circle-fill fs-4"></i>

        <div>
            <div class="fw-bold">Absensi Guru Terkendali</div>
            <div class="small">
                Tidak ada jadwal yang perlu dikonfirmasi saat ini.
            </div>
        </div>
    </div>
@endif
<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Grafik Kehadiran 7 Hari Terakhir (%)</div><div class="card-body"><div class="chart-box"><canvas id="attChart"></canvas></div></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Rata-rata Nilai per Kelas</div><div class="card-body"><div class="chart-box"><canvas id="gradeChart"></canvas></div></div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Aktivitas Terbaru</div>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead><tbody>
            @forelse($logs as $l)
                <tr>
                    <td class="text-nowrap text-muted small">{{ $l->created_at->format('d/m H:i') }}</td>
                    <td class="text-nowrap fw-semibold">{{ $l->user?->name ?? 'Sistem' }}</td>
                    <td><span class="badge bg-secondary me-1">{{ $l->module }}</span><span class="fw-medium">{{ $l->action }}</span> <span class="text-muted small">{{ \Illuminate\Support\Str::limit($l->description, 70) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr>
            @endforelse
            </tbody></table></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Ringkasan SPK</div><ul class="list-group list-group-flush">
        @forelse($periods as $p)<li class="list-group-item d-flex justify-content-between align-items-center small"><a href="{{ route('spk.periode.show', $p) }}">{{ $p->scheme->name }}</a> @include('partials.status-badge', ['s' => $p->status])</li>
        @empty<li class="list-group-item text-muted">Belum ada periode SPK.</li>@endforelse</ul></div></div>
</div>
@endsection
@push('scripts')
<script>
var C = window.SIMA_COLORS;
new Chart(document.getElementById('attChart'), {type: 'line', data: {labels: @json($chart['labels']), datasets: [
  {label: 'Siswa', data: @json($chart['siswa']), borderColor: C.blue, backgroundColor: 'rgba(29,95,209,.10)', fill: true, tension: .35, spanGaps: true},
  {label: 'Guru', data: @json($chart['guru']), borderColor: C.green, tension: .35, spanGaps: true}]},
  options: {interaction: {mode: 'index', intersect: false}, scales: {y: {min: 0, max: 100, ticks: {callback: function (v) { return v + '%'; }}}, x: {grid: {display: false}}}, plugins: {legend: {position: 'bottom'}}}});
new Chart(document.getElementById('gradeChart'), {type: 'bar', data: {labels: @json($gradeAvg->keys()), datasets: [{label: 'Rata-rata', data: @json($gradeAvg->values()), backgroundColor: C.sky, hoverBackgroundColor: C.blue, maxBarThickness: 36}]},
  options: {scales: {y: {min: 0, max: 100}, x: {grid: {display: false}}}, plugins: {legend: {display: false}}}});
</script>
@endpush
