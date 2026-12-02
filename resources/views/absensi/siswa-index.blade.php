@extends('layouts.app')
@section('title', 'Absensi Siswa')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="page-title mb-0">Absensi Siswa</h3>
    <form method="GET" class="d-flex gap-2"><input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control" onchange="this.form.submit()"></form>
</div>
<p class="text-muted">Jadwal Anda pada {{ $date->translatedFormat('l, d F Y') }}. Absensi siswa diisi oleh guru; siswa tidak perlu perangkat.</p>
<div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Jam</th><th>Kelas</th><th>Mapel</th><th>Status Pengisian</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($schedules as $s)
            <tr>
                <td>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</td><td>{{ $s->schoolClass->name }}</td><td>{{ $s->subject->name }}</td>
                <td>@if(($filled[$s->id] ?? 0) > 0)<span class="badge bg-success">Sudah diisi ({{ $filled[$s->id] }} siswa)</span>@else<span class="badge bg-danger">Belum diisi</span>@endif</td>
                <td class="text-end"><a class="btn btn-sm btn-primary" href="{{ route('absensi-siswa.form', ['schedule' => $s->id, 'date' => $date->toDateString()]) }}"><i class="bi bi-pencil-square"></i> {{ ($filled[$s->id] ?? 0) > 0 ? 'Lihat/Ubah' : 'Isi Absensi' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada jadwal pada hari ini.</td></tr>
        @endforelse
        </tbody></table></div>
</div></div>
@endsection
